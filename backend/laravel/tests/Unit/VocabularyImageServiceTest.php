<?php

namespace Tests\Unit;

use App\Models\EncounteredWord;
use App\Models\Phrase;
use App\Models\User;
use App\Services\Images\VocabularyImageService;
use PHPUnit\Framework\TestCase;

class VocabularyImageServiceTest extends TestCase
{
    public function test_set_image_from_url_rejects_other_users_word(): void
    {
        $word = new EncounteredWord;
        $word->id = 1;
        $word->user_id = 2;

        $user = new User;
        $user->id = 1;

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(401);

        (new VocabularyImageService)->setImageFromUrl($word, $user, 'https://example.com/image.png');
    }

    public function test_set_image_from_url_rejects_other_users_phrase(): void
    {
        $phrase = new Phrase;
        $phrase->id = 1;
        $phrase->user_id = 2;

        $user = new User;
        $user->id = 1;

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(401);

        (new VocabularyImageService)->setImageFromUrl($phrase, $user, 'https://example.com/image.png');
    }

    /**
     * @dataProvider rejectedUrlProvider
     */
    public function test_image_url_validation_rejects_non_public_urls(string $url): void
    {
        $service = new class extends VocabularyImageService
        {
            public function validate(string $url): void
            {
                $this->assertPublicHttpUrl($url);
            }
        };

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(422);

        $service->validate($url);
    }

    public static function rejectedUrlProvider(): array
    {
        return [
            'local file' => ['file:///etc/passwd'],
            'file with host' => ['file://localhost/etc/passwd'],
            'ftp' => ['ftp://example.com/image.png'],
            'gopher' => ['gopher://example.com/image.png'],
            'loopback' => ['http://127.0.0.1/image.png'],
            'loopback range' => ['http://127.1.2.3/image.png'],
            'localhost' => ['http://localhost/image.png'],
            'private 10' => ['http://10.0.0.5/image.png'],
            'private 172' => ['http://172.16.0.5/image.png'],
            'private 192' => ['http://192.168.1.5/image.png'],
            'cloud metadata' => ['http://169.254.169.254/latest/meta-data/'],
            'link local' => ['http://169.254.1.1/image.png'],
            'cgnat' => ['http://100.64.0.1/image.png'],
            'unspecified' => ['http://0.0.0.0/image.png'],
            'this network' => ['http://0.1.2.3/image.png'],
            'multicast' => ['http://224.0.0.1/image.png'],
            'broadcast' => ['http://255.255.255.255/image.png'],
            'documentation' => ['http://192.0.2.1/image.png'],
            'integer loopback' => ['http://2130706433/image.png'],
            'hex loopback' => ['http://0x7f000001/image.png'],
            'octal loopback' => ['http://0177.0.0.1/image.png'],
            'ipv6 loopback' => ['http://[::1]/image.png'],
            'ipv6 unspecified' => ['http://[::]/image.png'],
            'ipv6 unique local' => ['http://[fd00::1]/image.png'],
            'ipv6 link local' => ['http://[fe80::1]/image.png'],
            'ipv6 multicast' => ['http://[ff02::1]/image.png'],
            'ipv4 mapped loopback' => ['http://[::ffff:127.0.0.1]/image.png'],
            'ipv4 mapped private' => ['http://[::ffff:192.168.0.1]/image.png'],
            'nat64 metadata' => ['http://[64:ff9b::169.254.169.254]/image.png'],
            '6to4 loopback' => ['http://[2002:7f00:1::]/image.png'],
            'credentials' => ['https://user:password@example.com/image.png'],
            'missing host' => ['https:///image.png'],
            'space in url' => ['http://93.184.216.34/my image.png'],
            'line break in url' => ["http://93.184.216.34/image.png\r\nHost: example.com"],
        ];
    }

    /**
     * @dataProvider acceptedUrlProvider
     */
    public function test_image_url_validation_accepts_public_urls(string $url): void
    {
        $service = new class extends VocabularyImageService
        {
            public function validate(string $url): void
            {
                $this->assertPublicHttpUrl($url);
            }
        };

        $service->validate($url);
        $this->addToAssertionCount(1);
    }

    public static function acceptedUrlProvider(): array
    {
        return [
            'public ipv4' => ['https://93.184.216.34/image.png'],
            'public ipv4 with port' => ['http://93.184.216.34:8080/image.png'],
            'public ipv6' => ['https://[2606:2800:220:1:248:1893:25c8:1946]/image.png'],
            'ipv4 mapped public' => ['http://[::ffff:93.184.216.34]/image.png'],
            // Just outside the private and CGNAT ranges
            'below cgnat' => ['http://100.63.255.255/image.png'],
            'above cgnat' => ['http://100.128.0.1/image.png'],
            'above private 172' => ['http://172.32.0.1/image.png'],
        ];
    }

    /**
     * @dataProvider redirectProvider
     */
    public function test_redirect_urls_are_resolved(string $current, string $location, string $expected): void
    {
        $service = new class extends VocabularyImageService
        {
            public function resolve(string $current, string $location): string
            {
                return $this->resolveRedirectUrl($current, $location);
            }
        };

        $this->assertSame($expected, $service->resolve($current, $location));
    }

    public static function redirectProvider(): array
    {
        return [
            'absolute' => [
                'https://example.com/a/image.png',
                'https://cdn.example.com/image.png',
                'https://cdn.example.com/image.png',
            ],
            'scheme relative' => [
                'https://example.com/a/image.png',
                '//cdn.example.com/image.png',
                'https://cdn.example.com/image.png',
            ],
            'root relative' => [
                'https://example.com/a/image.png',
                '/images/image.png',
                'https://example.com/images/image.png',
            ],
            'relative' => [
                'https://example.com/a/b/image.png',
                '../image.png',
                'https://example.com/a/b/../image.png',
            ],
            'relative with port' => [
                'http://example.com:8080/a/image.png',
                'other.png',
                'http://example.com:8080/a/other.png',
            ],
            // A redirect to a private address must survive resolution
            // unchanged so the validation in the next loop iteration
            // can reject it.
            'query only' => [
                'https://example.com/a/image.png?old=1',
                '?new=2',
                'https://example.com/a/image.png?new=2',
            ],
            'to private address' => [
                'https://example.com/a/image.png',
                'http://127.0.0.1/admin',
                'http://127.0.0.1/admin',
            ],
        ];
    }

    public function test_validated_url_keeps_checked_addresses_and_host_name(): void
    {
        $service = new class extends VocabularyImageService
        {
            public function validated(string $url): array
            {
                return $this->validatedImageUrl($url);
            }

            public function socket(string $address, int $port): string
            {
                return $this->socketAddress($address, $port);
            }

            public function host(array $target): string
            {
                return $this->hostHeader($target);
            }
        };

        // The connection is opened to a checked address, while the
        // host name is kept for the Host header and TLS checks.
        $target = $service->validated('https://93.184.216.34:8443/a/image.png?size=large');
        $this->assertSame('https', $target['scheme']);
        $this->assertSame('93.184.216.34', $target['host']);
        $this->assertSame(8443, $target['port']);
        $this->assertSame('/a/image.png?size=large', $target['target']);
        $this->assertSame(['93.184.216.34'], $target['addresses']);
        $this->assertSame('tcp://93.184.216.34:8443', $service->socket('93.184.216.34', 8443));
        $this->assertSame(
            'tcp://[2606:2800:220:1:248:1893:25c8:1946]:443',
            $service->socket('2606:2800:220:1:248:1893:25c8:1946', 443)
        );
        $this->assertSame('93.184.216.34:8443', $service->host($target));
        $this->assertSame(
            'example.com',
            $service->host([
                'scheme' => 'https',
                'host' => 'example.com',
                'port' => 443,
                'target' => '/',
                'addresses' => ['93.184.216.34'],
            ])
        );
    }

    /**
     * @dataProvider responseProvider
     */
    public function test_image_responses_are_parsed(string $raw, int $status, string $body): void
    {
        $service = new class extends VocabularyImageService
        {
            public function parse($stream): array
            {
                return $this->readImageResponse($stream, microtime(true) + 10);
            }
        };

        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $raw);
        rewind($stream);
        try {
            $response = $service->parse($stream);
        } finally {
            fclose($stream);
        }

        $this->assertSame($status, $response['status']);
        $this->assertSame($body, $response['body']);
    }

    public static function responseProvider(): array
    {
        return [
            'content length' => [
                "HTTP/1.1 200 OK\r\nContent-Length: 7\r\n\r\nPNGDATA",
                200,
                'PNGDATA',
            ],
            'chunked' => [
                "HTTP/1.1 200 OK\r\nTransfer-Encoding: chunked\r\n\r\n"
                . "3\r\nPNG\r\n4;ext=1\r\nDATA\r\n0\r\nX-Trailer: done\r\n\r\n",
                200,
                'PNGDATA',
            ],
            'until close' => [
                "HTTP/1.0 200 OK\r\n\r\nPNGDATA",
                200,
                'PNGDATA',
            ],
            'interim response first' => [
                "HTTP/1.1 103 Early Hints\r\nLink: </style.css>; rel=preload\r\n\r\n"
                . "HTTP/1.1 200 OK\r\nContent-Length: 7\r\n\r\nPNGDATA",
                200,
                'PNGDATA',
            ],
            'redirect body is not read' => [
                "HTTP/1.1 302 Found\r\nLocation: /image.png\r\nContent-Length: 4\r\n\r\nnope",
                302,
                '',
            ],
        ];
    }

    /**
     * @dataProvider brokenResponseProvider
     */
    public function test_broken_image_responses_are_rejected(string $raw): void
    {
        $service = new class extends VocabularyImageService
        {
            public function parse($stream): array
            {
                return $this->readImageResponse($stream, microtime(true) + 10);
            }
        };

        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $raw);
        rewind($stream);

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(422);

        try {
            $service->parse($stream);
        } finally {
            fclose($stream);
        }
    }

    public static function brokenResponseProvider(): array
    {
        return [
            'not http' => ["hello\r\n\r\nPNGDATA"],
            'short body' => ["HTTP/1.1 200 OK\r\nContent-Length: 10\r\n\r\nPNG"],
            'conflicting lengths' => [
                "HTTP/1.1 200 OK\r\nContent-Length: 7\r\nContent-Length: 8\r\n\r\nPNGDATA",
            ],
            'encoded body' => [
                "HTTP/1.1 200 OK\r\nContent-Encoding: gzip\r\nContent-Length: 7\r\n\r\nPNGDATA",
            ],
            'bad chunk size' => [
                "HTTP/1.1 200 OK\r\nTransfer-Encoding: chunked\r\n\r\nzz\r\nPNGDATA\r\n",
            ],
            'oversized length' => [
                "HTTP/1.1 200 OK\r\nContent-Length: 10485761\r\n\r\n",
            ],
        ];
    }
    /**
     * @dataProvider imageFormatProvider
     */
    public function test_image_format_is_detected_from_the_bytes(string $base64, string $extension): void
    {
        $service = new class extends VocabularyImageService
        {
            public function extension(string $image): string
            {
                return $this->detectedImageExtension($image);
            }
        };

        $this->assertSame($extension, $service->extension(base64_decode($base64)));
    }

    public static function imageFormatProvider(): array
    {
        // One pixel images in each supported format.
        return [
            'png' => [
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=',
                'png',
            ],
            'jpeg' => [
                '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////'
                . '////////////////////////////////////////2wBDAf//////////////////////'
                . '////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB'
                . '/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/xAAUAQEA'
                . 'AAAAAAAAAAAAAAAAAAAA/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAwDAQACEQMRAD8AvwH/2Q==',
                'jpg',
            ],
            'gif' => ['R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', 'gif'],
            'webp' => ['UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEADsD+JaQAA3AA/vuUAAA=', 'webp'],
            'bmp' => [
                'Qk06AAAAAAAAADYAAAAoAAAAAQAAAAEAAAABABgAAAAAAAQAAADEDgAAxA4AAAAAAAAAAAAA////AA==',
                'bmp',
            ],
        ];
    }

    /**
     * @dataProvider nonImageProvider
     */
    public function test_non_image_content_is_rejected(string $content): void
    {
        $service = new class extends VocabularyImageService
        {
            public function extension(string $image): string
            {
                return $this->detectedImageExtension($image);
            }
        };

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(422);

        $service->extension($content);
    }

    public static function nonImageProvider(): array
    {
        return [
            'html page' => ['<html><body>not an image</body></html>'],
            'script' => ['<?php echo "not an image";'],
            'svg document' => ['<svg xmlns="http://www.w3.org/2000/svg"></svg>'],
            'plain text' => ['just some text'],
            'empty' => [''],
            'truncated png signature' => ["\x89PNG\r\n\x1a\n"],
        ];
    }

    public function test_image_file_names_are_unique_per_write(): void
    {
        $service = new class extends VocabularyImageService
        {
            public function fileName(EncounteredWord $word, string $extension): string
            {
                return $this->imageFileName($word, $extension);
            }
        };

        $word = new EncounteredWord;
        $word->id = 7;

        $names = [];
        for ($i = 0; $i < 50; $i++) {
            $names[] = $service->fileName($word, 'png');
        }

        $this->assertSame($names, array_unique($names));
        foreach ($names as $name) {
            $this->assertMatchesRegularExpression('/^7_\d{14}_[0-9a-f]{16}\.png$/', $name);
        }
    }

    public function test_whole_download_shares_one_deadline_across_redirects(): void
    {
        $service = new class extends VocabularyImageService
        {
            /** @var float[] */
            public array $deadlines = [];

            public function download(string $url): string
            {
                return $this->downloadImage($url);
            }

            protected function validatedImageUrl(string $url, ?float $deadline = null): array
            {
                $this->deadlines[] = $deadline;

                return [
                    'scheme' => 'https',
                    'host' => 'example.com',
                    'port' => 443,
                    'target' => '/',
                    'addresses' => ['93.184.216.34'],
                ];
            }

            protected function fetchImageUrl(array $target, float $deadline): array
            {
                $this->deadlines[] = $deadline;
                if (count($this->deadlines) < 4) {
                    return [
                        'status' => 302,
                        'headers' => ['location' => ['https://example.com/image.png']],
                        'body' => '',
                    ];
                }

                return ['status' => 200, 'headers' => [], 'body' => 'PNGDATA'];
            }
        };

        $before = microtime(true);
        $this->assertSame('PNGDATA', $service->download('https://example.com/image.png'));

        // Validation and fetch for both hops all spend from the same
        // ten second budget instead of restarting it per hop.
        $this->assertCount(4, $service->deadlines);
        $this->assertSame(
            [$service->deadlines[0]],
            array_values(array_unique($service->deadlines))
        );
        $this->assertGreaterThanOrEqual($before + 10, $service->deadlines[0]);
        $this->assertLessThanOrEqual(microtime(true) + 10, $service->deadlines[0]);
    }

    public function test_expired_download_deadline_is_rejected_before_fetching(): void
    {
        $service = new class extends VocabularyImageService
        {
            public function validate(string $url, float $deadline): void
            {
                $this->validatedImageUrl($url, $deadline);
            }
        };

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(422);

        $service->validate('https://93.184.216.34/image.png', microtime(true) - 1);
    }
}
