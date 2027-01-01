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

    private const DOWNLOAD_TIMEOUT_SECONDS = 10;

    public function __construct()
    {
        //
    }

    public function setImageFromUrl(EncounteredWord|Phrase $model, User $user, string $url): string
    {
        if ($model->user_id !== $user->id) {
            throw new \Exception('Image does not belong to this user.', 401);
        }

        $image = $this->downloadImage($url);

        $extension = pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION);
        $timestamp = Carbon::now()->format('YmdHis');
        $fileName = $model->id . '_' . $timestamp . '.' . $extension;
        $type = ($model instanceof EncounteredWord) ? 'words' : 'phrases';

        Storage::put('/images/word_images/' . $type . '/' . $user->id . '/' . $fileName, $image);

        if ($model->image) {
            $this->deleteImage($user, $model);
        }

        $model->image = $fileName;
        $model->save();

        return $fileName;
    }

    /**
     * Download an image from a user supplied URL.
     *
     * The URL is fully attacker controlled, so this must not become a way
     * to read local files or reach services on the server's own network:
     * only http/https, only hosts that resolve to public addresses, and
     * every redirect target is checked again before it is followed.
     *
     * Note: this validates the addresses a host resolves to, then lets PHP
     * resolve it again for the actual request. A DNS rebinding attack
     * between those two lookups is still possible in theory. Closing that
     * would mean connecting to the validated IP directly, which breaks TLS
     * hostname verification, so it is left as a known limitation.
     */
    protected function downloadImage(string $url): string
    {
        $currentUrl = $url;

        for ($redirect = 0; $redirect <= self::MAX_REDIRECTS; $redirect++) {
            $this->assertPublicHttpUrl($currentUrl);

            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => 'User-Agent: Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/50.0.2661.102 Safari/537.36',
                    'timeout' => self::DOWNLOAD_TIMEOUT_SECONDS,
                    // Redirects are followed manually below, so each new
                    // target can be validated before it is requested.
                    'follow_location' => 0,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);

            $stream = @fopen($currentUrl, 'rb', false, $context);
            if ($stream === false) {
                throw new \Exception('Could not download image from URL.', 422);
            }

            try {
                $headers = stream_get_meta_data($stream)['wrapper_data'] ?? [];
                $status = $this->responseStatus($headers);
                $location = $this->responseHeader($headers, 'Location');

                if (in_array($status, [301, 302, 303, 307, 308], true) && $location !== null) {
                    if ($redirect === self::MAX_REDIRECTS) {
                        throw new \Exception('Image URL redirected too many times.', 422);
                    }
                    $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);
                    continue;
                }

                if ($status !== 200) {
                    throw new \Exception('Could not download image from URL.', 422);
                }

                $image = '';
                while (!feof($stream)) {
                    $chunk = fread($stream, 8192);
                    if ($chunk === false) {
                        throw new \Exception('Could not download image from URL.', 422);
                    }
                    $image .= $chunk;
                    if (strlen($image) > self::MAX_DOWNLOAD_BYTES) {
                        throw new \Exception('Image is too large.', 422);
                    }
                }
            } finally {
                fclose($stream);
            }

            if ($image === '') {
                throw new \Exception('Could not download image from URL.', 422);
            }

            return $image;
        }

        throw new \Exception('Image URL redirected too many times.', 422);
    }

    /**
     * Reject anything that is not an http/https URL pointing at a public
     * address. This is what stops file:// reads and requests to loopback,
     * private network and cloud metadata addresses.
     */
    protected function assertPublicHttpUrl(string $url): void
    {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new \Exception('Image URL is not valid.', 422);
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw new \Exception('Only http and https image URLs are allowed.', 422);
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

        foreach ($this->resolveHost($host) as $address) {
            if (!$this->isPublicAddress($address)) {
                throw new \Exception('Image URL host is not allowed.', 422);
            }
        }
    }

    /**
     * @return string[] IP addresses the host resolves to
     */
    protected function resolveHost(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $lookupHost = $host;
        if (preg_match('/[^\x00-\x7F]/', $host) === 1 && function_exists('idn_to_ascii')) {
            $asciiHost = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($asciiHost === false) {
                throw new \Exception('Image URL host is not valid.', 422);
            }
            $lookupHost = $asciiHost;
        }

        $addresses = gethostbynamel($lookupHost) ?: [];

        $aaaaRecords = @dns_get_record($lookupHost, DNS_AAAA);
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
        $directory = substr($path, 0, strrpos($path, '/') + 1);

        return $scheme . '://' . $host . $port . $directory . $location;
    }

    protected function responseStatus(array $headers): ?int
    {
        foreach ($headers as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    protected function responseHeader(array $headers, string $name): ?string
    {
        $value = null;
        foreach ($headers as $header) {
            if (stripos($header, $name . ':') === 0) {
                $value = trim(substr($header, strlen($name) + 1));
            }
        }

        return $value;
    }

    public function uploadImage(User $user, EncounteredWord|Phrase $model, UploadedFile $imageFile): string
    {
        if ($model->user_id !== $user->id) {
            throw new \Exception('Image does not belong to this user.', 401);
        }

        $extension = $imageFile->clientExtension();
        $timestamp = Carbon::now()->format('YmdHis');
        $fileName = $model->id . '_' . $timestamp . '.' . $extension;
        $type = ($model instanceof EncounteredWord) ? 'words' : 'phrases';

        $imageFile->move(storage_path('app/images/word_images/' . $type . '/' . $user->id), $fileName);

        if ($model->image) {
            $this->deleteImage($user, $model);
        }

        $model->image = $fileName;
        $model->save();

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
