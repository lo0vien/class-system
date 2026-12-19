<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Pengguna Uji',
            'email' => 'uji@class.test',
            'password' => Hash::make('Class@2026'),
            'role' => 'komti',
            'is_active' => true,
        ], $overrides));
    }

    public function test_user_can_login_with_valid_email_and_password(): void
    {
        $this->makeUser();

        $this->postJson('/login', [
            'identifier' => 'uji@class.test',
            'password' => 'Class@2026',
        ])->assertOk()->assertJsonPath('user.email', 'uji@class.test');

        $this->assertAuthenticated();
    }

    public function test_login_rejects_incorrect_password(): void
    {
        $this->makeUser();

        $this->postJson('/login', [
            'identifier' => 'uji@class.test',
            'password' => 'password-salah',
        ])->assertUnprocessable()->assertJsonValidationErrors('identifier');

        $this->assertGuest();
    }

    public function test_login_rejects_missing_required_fields(): void
    {
        $this->postJson('/login', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['identifier', 'password']);
    }

    public function test_inactive_account_cannot_login(): void
    {
        $this->makeUser(['is_active' => false]);

        $this->postJson('/login', [
            'identifier' => 'uji@class.test',
            'password' => 'Class@2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('identifier');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->postJson('/logout')->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');
        $this->assertGuest();
    }
}
