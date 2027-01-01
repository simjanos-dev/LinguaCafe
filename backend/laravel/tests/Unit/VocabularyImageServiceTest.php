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
            'to private address' => [
                'https://example.com/a/image.png',
                'http://127.0.0.1/admin',
                'http://127.0.0.1/admin',
            ],
        ];
    }
}
