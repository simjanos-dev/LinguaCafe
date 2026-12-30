<?php

namespace Tests\Unit;

use App\Http\Requests\Users\AuthenticateUserRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdatePasswordRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordValidationTest extends TestCase
{
    public static function passwords(): array
    {
        return [
            'too short' => [str_repeat('a', 7), false, false],
            'minimum' => [str_repeat('a', 8), true, true],
            'old maximum' => [str_repeat('a', 32), true, true],
            'generated password' => [str_repeat('a', 60), true, true],
            'bcrypt limit' => [str_repeat('a', 72), true, true],
            'too many bytes' => [str_repeat('a', 73), false, false],
            'multibyte at limit' => [str_repeat('ä', 36), true, true],
            'multibyte over limit' => [str_repeat('ä', 36) . 'a', false, false],
            'legacy multibyte' => [str_repeat('字', 32), false, true],
        ];
    }

    #[DataProvider('passwords')]
    public function test_password_limits(string $password, bool $canSet, bool $canLogin): void
    {
        $data = [
            'name' => 'Test User',
            'email' => 'user@example.com',
            'isAdmin' => false,
            'password' => $password,
            'password_confirmation' => $password,
        ];

        $this->assertSame($canSet, Validator::make($data, (new StoreUserRequest())->rules())->passes());
        $this->assertSame($canSet, Validator::make($data, (new UpdatePasswordRequest())->rules())->passes());
        $this->assertSame($canLogin, Validator::make($data, (new AuthenticateUserRequest())->rules())->passes());
    }
}
