<?php

namespace App\Services\Images;

use App\Models\EncounteredWord;
use App\Models\Phrase;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class VocabularyImageService
{
    // Vocabulary images are small. Anything bigger than this is almost
    // certainly not an image a user wants on a word or phrase.
    private const MAX_DOWNLOAD_BYTES = 10 * 1024 * 1024;

    private const MAX_REDIRECTS = 5;

    // One budget for the whole download, redirects included, not a
    // fresh budget per hop.
    private const DOWNLOAD_TIMEOUT_SECONDS = 10;

    private const MAX_REPLACE_ATTEMPTS = 3;

    private const MAX_HEADER_BYTES = 64 * 1024;

    public function __construct()
    {
        //
    }

    public function setImageFromUrl(EncounteredWord|Phrase $model, User $user, string $url): string
    {
        if ($model->user_id !== $user->id) {
            throw new \Exception('Image does not belong to this user.', 401);
        }

        // Download first: a failed download must leave the current
        // image exactly as it was.
        $image = $this->downloadImage($url);

        // The extension comes from the downloaded bytes, never from
        // the URL: a URL ending in .png can return anything, and a
        // real image can live at a URL with no extension at all.
        $extension = $this->detectedImageExtension($image);
        $type = ($model instanceof EncounteredWord) ? 'words' : 'phrases';
        $directory = '/images/word_images/' . $type . '/' . $user->id . '/';
        $fileName = $this->uniqueImageFileName($model, $extension, $directory);

        try {
            $stored = Storage::put($directory . $fileName, $image);
        } catch (\Throwable $exception) {
            $this->deleteStoredImage($directory, $fileName);
            throw $exception;
        }
        if ($stored === false) {
            $this->deleteStoredImage($directory, $fileName);
            throw new \Exception('Could not download image from URL.', 422);
        }

        $this->replaceStoredImage($model, $user, $type, $fileName);

        return $fileName;
    }

    /**
     * Extension for the actual image format in $image, detected from
     * the bytes themselves. Anything that is not a supported raster
     * image is rejected, whatever the URL or response claimed.
     */
    protected function detectedImageExtension(string $image): string
    {
        return $this->extensionForImageInfo(
            @getimagesizefromstring($image),
            'Downloaded file is not a supported image.'
        );
    }

    /**
     * @param array<int, mixed>|false $info result of getimagesize()
     *                                       or getimagesizefromstring()
     */
    protected function extensionForImageInfo(array|false $info, string $errorMessage): string
    {
        $extensions = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_BMP => 'bmp',
        ];
        if (defined('IMAGETYPE_AVIF')) {
            $extensions[IMAGETYPE_AVIF] = 'avif';
        }

        if (!is_array($info)
            || empty($info[0])
            || empty($info[1])
            || !isset($extensions[$info[2] ?? null])) {
            throw new \Exception($errorMessage, 422);
        }

        return $extensions[$info[2]];
    }

    /**
     * A fresh file name for one write. The random part means two
     * writes in the same second never share a name, so one request
     * cannot overwrite or delete another request's image.
     */
    protected function imageFileName(EncounteredWord|Phrase $model, string $extension): string
    {
        $timestamp = Carbon::now()->format('YmdHis');

        return $model->id . '_' . $timestamp . '_'
            . bin2hex(random_bytes(8)) . '.' . $extension;
    }

    private function uniqueImageFileName(
        EncounteredWord|Phrase $model,
        string $extension,
        string $directory
    ): string {
        do {
            $fileName = $this->imageFileName($model, $extension);
        } while (Storage::exists($directory . $fileName));

        return $fileName;
    }

    private function deleteStoredImage(string $directory, string $fileName): void
    {
        try {
            Storage::delete($directory . $fileName);
        } catch (\Throwable) {
            // Best effort cleanup of a file nothing points at.
        }
    }

    /**
     * Point the model at an already stored new image.
     *
     * The row is only updated while it still holds the image name
     * that was just read from the database, so a concurrent request
     * that saved its own image in the meantime is never silently
     * overwritten or deleted: this request re-reads and retries a
     * few times, and if it still cannot win, its own file is
     * removed and the image that did win stays in place. The image
     * being replaced is only removed after the update succeeds, so
     * a failed save leaves the previous image exactly as it was.
     */
    private function replaceStoredImage(
        EncounteredWord|Phrase $model,
        User $user,
        string $type,
        string $fileName
    ): void {
        $directory = '/images/word_images/' . $type . '/' . $user->id . '/';
        $replacedImage = null;
        $applied = false;

        try {
            for ($attempt = 0; $attempt < self::MAX_REPLACE_ATTEMPTS; $attempt++) {
                $currentImage = $this->currentImageName($model, $user);
                if ($currentImage === $fileName) {
                    $replacedImage = null;
                    $applied = true;
                    break;
                }

                $replacedImage = $currentImage;
                $updated = $this->updateImageIfCurrent(
                    $model,
                    $user,
                    $currentImage,
                    $fileName
                );
                if ($updated === 1) {
                    $applied = true;
                    break;
                }
                // Another request changed the image first. Loop to
                // re-read it and try against the new value.
            }

            if (!$applied) {
                throw new \Exception(
                    'Image was changed by another request. Please try again.',
                    409
                );
            }
        } catch (\Throwable $exception) {
            if (!$applied) {
                // A database error can surface after the update was
                // applied. Only remove the new file once the row is
                // known not to point at it; if that cannot be read,
                // a leftover file is safer than deleting the image
                // the row may now use.
                try {
                    $applied = $this->currentImageName($model, $user) === $fileName;
                } catch (\Throwable) {
                    throw $exception;
                }
                if (!$applied) {
                    $this->deleteStoredImage($directory, $fileName);
                    throw $exception;
                }
            }
        }

        $model->image = $fileName;

        if ($replacedImage !== null && $replacedImage !== ''
            && $replacedImage !== $fileName) {
            // The new image is already saved. An orphaned old file
            // must not turn that into a failed request.
            $this->deleteStoredImage($directory, $replacedImage);
        }
    }

    private function currentImageName(EncounteredWord|Phrase $model, User $user): ?string
    {
        $row = $model->newQuery()
            ->whereKey($model->getKey())
            ->where('user_id', $user->id)
            ->first(['image']);
        if ($row === null) {
            throw new \Exception('This word or phrase does not exist.', 404);
        }

        return $row->image;
    }

    private function updateImageIfCurrent(
        EncounteredWord|Phrase $model,
        User $user,
        ?string $currentImage,
        string $fileName
    ): int {
        $query = $model->newQuery()
            ->whereKey($model->getKey())
            ->where('user_id', $user->id);

        if ($currentImage === null || $currentImage === '') {
            $query->where(function ($query) {
                $query->whereNull('image')->orWhere('image', '');
            });
        } else {
            $query->where('image', $currentImage);
        }

        return $query->update(['image' => $fileName]);
    }

    /**
     * Download an image from a user supplied URL.
     *
     * The URL is fully user controlled, so this must not become a way
     * to read local files or reach services on the server's own
     * network: only http/https, only hosts that resolve to public
     * addresses, and every redirect target is checked again before
     * it is followed.
     *
     * Checking DNS answers is not enough on its own. If PHP then
     * resolved the host name again for the request, the second
     * lookup could return a different address than the one that was
     * checked. So the connection is opened to one of the checked
     * addresses directly, while the request still uses the original
     * host name for the Host header and, for https, for standard TLS
     * certificate verification and SNI. The checked destination and
     * the connected destination are therefore the same.
     */
    protected function downloadImage(string $url): string
    {
        $currentUrl = $url;

        // One deadline for the whole download: every redirect hop
        // and host lookup spends from the same budget instead of
        // starting a fresh one.
        $deadline = microtime(true) + self::DOWNLOAD_TIMEOUT_SECONDS;

        for ($redirect = 0; $redirect <= self::MAX_REDIRECTS; $redirect++) {
            $target = $this->validatedImageUrl($currentUrl, $deadline);
            $response = $this->fetchImageUrl($target, $deadline);

            $location = $response['headers']['location'][0] ?? null;
            if (in_array($response['status'], [301, 302, 303, 307, 308], true)
                && $location !== null) {
                if ($redirect === self::MAX_REDIRECTS) {
                    throw new \Exception('Image URL redirected too many times.', 422);
                }
                $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);
                continue;
            }

            if ($response['status'] !== 200 || $response['body'] === '') {
                throw new \Exception('Could not download image from URL.', 422);
            }

            return $response['body'];
        }

        throw new \Exception('Image URL redirected too many times.', 422);
    }

    /**
     * Validate a user supplied URL and return everything needed to
     * connect to it without resolving the host name a second time.
     *
     * @return array{scheme: string, host: string, port: int,
     *     target: string, addresses: string[]}
     */
    protected function validatedImageUrl(string $url, ?float $deadline = null): array
    {
        $this->assertWithinDeadline($deadline);
        if (preg_match('/[\x00-\x20\x7F]/', $url) === 1) {
            throw new \Exception('Image URL is not valid.', 422);
        }

        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme'])) {
            throw new \Exception('Image URL is not valid.', 422);
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw new \Exception('Only http and https image URLs are allowed.', 422);
        }

        if (empty($parts['host'])) {
            throw new \Exception('Image URL is not valid.', 422);
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \Exception('Image URL must not contain credentials.', 422);
        }

        $host = trim($parts['host'], '[]');
        $host = rtrim($host, '.');
        if ($host === '') {
            throw new \Exception('Image URL is not valid.', 422);
        }

        // Reject numeric host forms that different resolvers read in
        // different ways (2130706433, 0x7f000001, 0177.0.0.1, ...).
        // A plain dotted IPv4 address is fine, it is checked below.
        if (preg_match('/^[0-9a-fx.]+$/i', $host) === 1
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw new \Exception('Image URL host is not valid.', 422);
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && $host !== long2ip(ip2long($host))) {
            throw new \Exception('Image URL host is not valid.', 422);
        }

        // The host name used for DNS, the Host header and TLS
        // verification is the ASCII form, so all three agree.
        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            if (preg_match('/[^\x00-\x7F]/', $host) === 1) {
                if (!function_exists('idn_to_ascii')) {
                    throw new \Exception('Image URL host is not valid.', 422);
                }
                $asciiHost = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
                if ($asciiHost === false) {
                    throw new \Exception('Image URL host is not valid.', 422);
                }
                $host = $asciiHost;
            }
            $host = strtolower($host);
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            throw new \Exception('Image URL is not valid.', 422);
        }

        $addresses = $this->resolveHost($host);
        // Host lookup itself is a blocking system call that cannot
        // be interrupted, so it is checked against the deadline on
        // both sides: a slow lookup spends the download budget and
        // fails here instead of extending it.
        $this->assertWithinDeadline($deadline);
        foreach ($addresses as $address) {
            if (!$this->isPublicAddress($address)) {
                throw new \Exception('Image URL host is not allowed.', 422);
            }
        }

        $target = ($parts['path'] ?? '') === '' ? '/' : $parts['path'];
        if (isset($parts['query'])) {
            $target .= '?' . $parts['query'];
        }

        return [
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'target' => $target,
            'addresses' => $addresses,
        ];
    }

    /**
     * Reject anything that is not an http/https URL pointing at a
     * public address.
     */
    protected function assertPublicHttpUrl(string $url): void
    {
        $this->validatedImageUrl($url);
    }

    protected function socketAddress(string $address, int $port): string
    {
        $host = str_contains($address, ':') ? '[' . $address . ']' : $address;

        return 'tcp://' . $host . ':' . $port;
    }

    protected function hostHeader(array $target): string
    {
        $host = str_contains($target['host'], ':')
            ? '[' . $target['host'] . ']'
            : $target['host'];
        $defaultPort = $target['scheme'] === 'https' ? 443 : 80;

        return $target['port'] === $defaultPort
            ? $host
            : $host . ':' . $target['port'];
    }

    /**
     * Fetch one validated URL. No redirect is followed here.
     *
     * @return array{status: int, headers: array<string, string[]>, body: string}
     */
    protected function fetchImageUrl(array $target, float $deadline): array
    {
        $stream = $this->connectToValidatedAddress($target, $deadline);

        try {
            $request = 'GET ' . $target['target'] . " HTTP/1.1\r\n"
                . 'Host: ' . $this->hostHeader($target) . "\r\n"
                . 'User-Agent: Mozilla/5.0 (Windows NT 10.0; WOW64) '
                . "AppleWebKit/537.36 (KHTML, like Gecko) "
                . "Chrome/50.0.2661.102 Safari/537.36\r\n"
                . "Accept: */*\r\n"
                . "Connection: close\r\n"
                . "\r\n";
            $this->writeAll($stream, $request, $deadline);

            return $this->readImageResponse($stream, $deadline);
        } finally {
            fclose($stream);
        }
    }

    /**
     * Open a connection to one of the addresses that was checked
     * for this URL. The host name is never resolved again here.
     *
     * For https, TLS is started on that connection with the
     * original host name as the peer name, so certificate chain and
     * host name verification stay the standard ones, and SNI sends
     * the host name (not the address) for named hosts.
     *
     * @return resource
     */
    protected function connectToValidatedAddress(array $target, float $deadline)
    {
        $isIpHost = filter_var($target['host'], FILTER_VALIDATE_IP) !== false;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $target['host'],
                'SNI_enabled' => !$isIpHost,
                'disable_compression' => true,
                'alpn_protocols' => 'http/1.1',
                'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
                    | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
            ],
        ]);

        foreach ($target['addresses'] as $address) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                break;
            }

            $errorCode = 0;
            $errorMessage = '';
            $stream = @stream_socket_client(
                $this->socketAddress($address, $target['port']),
                $errorCode,
                $errorMessage,
                $remaining,
                STREAM_CLIENT_CONNECT,
                $context
            );
            if ($stream === false) {
                continue;
            }

            stream_set_blocking($stream, true);
            $this->applyDeadline($stream, $deadline);

            if ($target['scheme'] === 'https') {
                $crypto = @stream_socket_enable_crypto(
                    $stream,
                    true,
                    STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
                        | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
                );
                if ($crypto !== true) {
                    fclose($stream);
                    continue;
                }
            }

            return $stream;
        }

        throw new \Exception('Could not download image from URL.', 422);
    }

    /**
     * Read one HTTP response. Only a 200 body is read; redirect and
     * error bodies are not needed and are left unread.
     *
     * @param resource $stream
     * @return array{status: int, headers: array<string, string[]>, body: string}
     */
    protected function readImageResponse($stream, float $deadline): array
    {
        for ($interim = 0; ; $interim++) {
            $statusLine = $this->readLine($stream, $deadline);
            if (preg_match('#^HTTP/1\.[01] (\d{3})(?:\s|$)#', $statusLine, $matches) !== 1) {
                throw new \Exception('Could not download image from URL.', 422);
            }
            $status = (int) $matches[1];
            $headers = $this->readHeaders($stream, $deadline);

            // 1xx responses are followed by the real response.
            if ($status >= 100 && $status < 200) {
                if ($status === 101 || $interim >= 5) {
                    throw new \Exception('Could not download image from URL.', 422);
                }
                continue;
            }

            $body = $status === 200
                ? $this->readBody($stream, $headers, $deadline)
                : '';

            return ['status' => $status, 'headers' => $headers, 'body' => $body];
        }
    }

    /**
     * @param resource $stream
     * @return array<string, string[]>
     */
    protected function readHeaders($stream, float $deadline): array
    {
        $headers = [];
        $totalBytes = 0;

        while (true) {
            $line = $this->readLine($stream, $deadline);
            $totalBytes += strlen($line) + 2;
            if ($totalBytes > self::MAX_HEADER_BYTES) {
                throw new \Exception('Could not download image from URL.', 422);
            }
            if ($line === '') {
                return $headers;
            }
            if (preg_match('/^([A-Za-z0-9!#$%&\'*+\-.^_`|~]+):[ \t]*(.*)$/', $line, $matches) !== 1) {
                throw new \Exception('Could not download image from URL.', 422);
            }
            $headers[strtolower($matches[1])][] = trim($matches[2]);
        }
    }

    /**
     * @param resource $stream
     * @param array<string, string[]> $headers
     */
    protected function readBody($stream, array $headers, float $deadline): string
    {
        foreach ($headers['content-encoding'] ?? [] as $encoding) {
            if (strtolower(trim($encoding)) !== 'identity') {
                throw new \Exception('Could not download image from URL.', 422);
            }
        }

        $transferEncoding = [];
        foreach ($headers['transfer-encoding'] ?? [] as $value) {
            foreach (explode(',', $value) as $token) {
                $transferEncoding[] = strtolower(trim($token));
            }
        }
        if ($transferEncoding !== []) {
            if (end($transferEncoding) !== 'chunked') {
                throw new \Exception('Could not download image from URL.', 422);
            }

            return $this->readChunkedBody($stream, $deadline);
        }

        $contentLengths = $headers['content-length'] ?? [];
        if ($contentLengths !== []) {
            $length = null;
            foreach ($contentLengths as $value) {
                if (preg_match('/^\d+$/', trim($value)) !== 1) {
                    throw new \Exception('Could not download image from URL.', 422);
                }
                if ($length !== null && $length !== (int) trim($value)) {
                    throw new \Exception('Could not download image from URL.', 422);
                }
                $length = (int) trim($value);
            }
            if ($length > self::MAX_DOWNLOAD_BYTES) {
                throw new \Exception('Image is too large.', 422);
            }

            return $this->readExact($stream, $length, $deadline);
        }

        $body = '';
        while (!feof($stream)) {
            $this->applyDeadline($stream, $deadline);
            $chunk = fread($stream, 8192);
            if ($chunk === false || ($chunk === '' && !feof($stream))) {
                throw new \Exception('Could not download image from URL.', 422);
            }
            $body .= $chunk;
            if (strlen($body) > self::MAX_DOWNLOAD_BYTES) {
                throw new \Exception('Image is too large.', 422);
            }
        }

        return $body;
    }

    /**
     * @param resource $stream
     */
    protected function readChunkedBody($stream, float $deadline): string
    {
        $body = '';

        while (true) {
            $sizeLine = trim($this->readLine($stream, $deadline));
            $sizeText = trim(explode(';', $sizeLine, 2)[0]);
            if ($sizeText === '' || !ctype_xdigit($sizeText)) {
                throw new \Exception('Could not download image from URL.', 422);
            }
            // hexdec can return a float for huge values, so the
            // size cap is checked before casting to int.
            $size = hexdec($sizeText);
            if ($size > self::MAX_DOWNLOAD_BYTES - strlen($body)) {
                throw new \Exception('Image is too large.', 422);
            }
            $size = (int) $size;

            if ($size === 0) {
                // Trailer headers end with an empty line.
                $this->readHeaders($stream, $deadline);

                return $body;
            }

            $body .= $this->readExact($stream, $size, $deadline);
            if ($this->readLine($stream, $deadline) !== '') {
                throw new \Exception('Could not download image from URL.', 422);
            }
        }
    }

    /**
     * @param resource $stream
     */
    protected function readExact($stream, int $length, float $deadline): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $this->applyDeadline($stream, $deadline);
            $chunk = fread($stream, min(8192, $length - strlen($data)));
            if ($chunk === false || $chunk === '') {
                throw new \Exception('Could not download image from URL.', 422);
            }
            $data .= $chunk;
        }

        return $data;
    }

    /**
     * Read one CRLF (or LF) terminated line, without the ending.
     *
     * @param resource $stream
     */
    protected function readLine($stream, float $deadline): string
    {
        $this->applyDeadline($stream, $deadline);
        $line = fgets($stream, 8192);
        if ($line === false) {
            throw new \Exception('Could not download image from URL.', 422);
        }
        if (!str_ends_with($line, "\n") && strlen($line) >= 8191) {
            throw new \Exception('Could not download image from URL.', 422);
        }

        return rtrim($line, "\r\n");
    }

    /**
     * @param resource $stream
     */
    protected function writeAll($stream, string $data, float $deadline): void
    {
        $offset = 0;
        while ($offset < strlen($data)) {
            $this->applyDeadline($stream, $deadline);
            $written = fwrite($stream, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new \Exception('Could not download image from URL.', 422);
            }
            $offset += $written;
        }
    }

    /**
     * @param resource $stream
     */
    protected function assertWithinDeadline(?float $deadline): void
    {
        if ($deadline !== null && microtime(true) >= $deadline) {
            throw new \Exception('Image download timed out.', 422);
        }
    }

    protected function applyDeadline($stream, float $deadline): void
    {
        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            throw new \Exception('Image download timed out.', 422);
        }
        $seconds = (int) floor($remaining);
        stream_set_timeout($stream, $seconds, (int) (($remaining - $seconds) * 1000000));
    }

    /**
     * @return string[] IP addresses the host resolves to
     */
    protected function resolveHost(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        // $host is already the ASCII form (see validatedImageUrl).
        $addresses = gethostbynamel($host) ?: [];

        $aaaaRecords = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaaRecords)) {
            foreach ($aaaaRecords as $record) {
                if (!empty($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        $addresses = array_values(array_unique($addresses));
        if ($addresses === []) {
            throw new \Exception('Could not resolve image URL host.', 422);
        }

        return $addresses;
    }

    protected function isPublicAddress(string $address): bool
    {
        $packed = inet_pton($address);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 4) {
            return $this->isPublicIpv4($packed);
        }

        // IPv4-mapped (::ffff:127.0.0.1), NAT64 (64:ff9b::/96) and
        // 6to4 (2002::/16) addresses all embed an IPv4 address, so
        // check that address instead.
        $embeddedIpv4 = null;
        if (substr($packed, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") {
            $embeddedIpv4 = substr($packed, 12);
        } elseif (substr($packed, 0, 12) === "\x00\x64\xff\x9b\x00\x00\x00\x00\x00\x00\x00\x00") {
            $embeddedIpv4 = substr($packed, 12);
        } elseif (substr($packed, 0, 2) === "\x20\x02") {
            $embeddedIpv4 = substr($packed, 2, 4);
        }
        if ($embeddedIpv4 !== null) {
            return $this->isPublicIpv4($embeddedIpv4);
        }

        $nonPublicRanges = [
            ['::', 128],        // unspecified
            ['::1', 128],       // loopback
            ['64:ff9b::', 96],   // NAT64, handled above, kept for safety
            ['64:ff9b:1::', 48], // local-use NAT64
            ['100::', 64],       // discard-only
            ['2001::', 32],      // Teredo
            ['2001:2::', 48],    // benchmarking
            ['2001:db8::', 32],  // documentation
            ['2001:10::', 28],   // ORCHID, deprecated
            ['2001:20::', 28],   // ORCHIDv2
            ['3fff::', 20],      // documentation
            ['5f00::', 16],      // SRv6 SIDs
            ['fc00::', 7],      // unique local
            ['fe80::', 10],     // link-local
            ['ff00::', 8],      // multicast
        ];
        foreach ($nonPublicRanges as [$range, $prefixLength]) {
            if ($this->addressInRange($packed, inet_pton($range), $prefixLength)) {
                return false;
            }
        }

        return true;
    }

    protected function isPublicIpv4(string $packed): bool
    {
        $nonPublicRanges = [
            ['0.0.0.0', 8],       // "this" network
            ['10.0.0.0', 8],      // private
            ['100.64.0.0', 10],   // CGNAT shared address space
            ['127.0.0.0', 8],     // loopback
            ['169.254.0.0', 16],  // link-local, includes cloud metadata
            ['172.16.0.0', 12],   // private
            ['192.0.0.0', 24],    // IETF protocol assignments
            ['192.0.2.0', 24],    // documentation
            ['192.88.99.0', 24],  // deprecated 6to4 relay anycast
            ['192.168.0.0', 16],  // private
            ['198.18.0.0', 15],   // benchmarking
            ['198.51.100.0', 24], // documentation
            ['203.0.113.0', 24],  // documentation
            ['224.0.0.0', 4],     // multicast
            ['240.0.0.0', 4],     // reserved, includes 255.255.255.255
        ];
        foreach ($nonPublicRanges as [$range, $prefixLength]) {
            if ($this->addressInRange($packed, inet_pton($range), $prefixLength)) {
                return false;
            }
        }

        return true;
    }

    protected function addressInRange(string $packedAddress, string $packedRange, int $prefixLength): bool
    {
        $fullBytes = intdiv($prefixLength, 8);
        if ($fullBytes > 0
            && substr($packedAddress, 0, $fullBytes) !== substr($packedRange, 0, $fullBytes)) {
            return false;
        }

        $remainingBits = $prefixLength % 8;
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($packedAddress[$fullBytes]) & $mask) === (ord($packedRange[$fullBytes]) & $mask);
    }

    protected function resolveRedirectUrl(string $currentUrl, string $location): string
    {
        $location = trim($location);
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($currentUrl);
        $scheme = strtolower($parts['scheme']);
        $host = $parts['host'];
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        if (str_starts_with($location, '//')) {
            return $scheme . ':' . $location;
        }

        if (str_starts_with($location, '/')) {
            return $scheme . '://' . $host . $port . $location;
        }

        $path = $parts['path'] ?? '/';
        if (str_starts_with($location, '?')) {
            return $scheme . '://' . $host . $port . $path . $location;
        }
        $directory = substr($path, 0, strrpos($path, '/') + 1);

        return $scheme . '://' . $host . $port . $directory . $location;
    }

    public function uploadImage(User $user, EncounteredWord|Phrase $model, UploadedFile $imageFile): string
    {
        if ($model->user_id !== $user->id) {
            throw new \Exception('Image does not belong to this user.', 401);
        }

        // Same rule as downloads: the format is read from the file
        // itself, not from the name the client gave it.
        $path = $imageFile->getRealPath();
        $extension = $this->extensionForImageInfo(
            $path === false ? false : @getimagesize($path),
            'Uploaded file is not a supported image.'
        );
        $type = ($model instanceof EncounteredWord) ? 'words' : 'phrases';
        $directory = '/images/word_images/' . $type . '/' . $user->id . '/';
        $fileName = $this->uniqueImageFileName($model, $extension, $directory);

        try {
            $imageFile->move(
                storage_path('app/images/word_images/' . $type . '/' . $user->id),
                $fileName
            );
        } catch (\Throwable $exception) {
            $this->deleteStoredImage($directory, $fileName);
            throw $exception;
        }

        $this->replaceStoredImage($model, $user, $type, $fileName);

        return $fileName;
    }

    public function getImagePath(User $user, EncounteredWord|Phrase $model): string
    {
        if ($model->user_id !== $user->id) {
            throw new \Exception('Image does not belong to this user.', 401);
        }

        if ($model->image === null) {
            throw new \Exception('This word or phrase does not have an image.', 404);
        }

        $type = ($model instanceof EncounteredWord) ? 'words' : 'phrases';

        return Storage::path('/images/word_images/' . $type . '/' . $user->id . '/' . $model->image);
    }

    public function deleteImage(User $user, EncounteredWord|Phrase $model): void
    {
        if ($model->user_id !== $user->id) {
            throw new \Exception('Image does not belong to this user.', 401);
        }

        if ($model->image === null) {
            throw new \Exception('This word or phrase does not have an image.', 500);
        }

        $type = ($model instanceof EncounteredWord) ? 'words' : 'phrases';

        Storage::delete('/images/word_images/' . $type . '/' . $user->id . '/' . $model->image);

        $model->image = null;
        $model->save();
    }
}
