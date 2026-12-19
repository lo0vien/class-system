<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji',
            'email' => $role.'@class.test',
            'password' => Hash::make('Class@2026'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_access_class_state_api(): void
    {
        $this->getJson('/api/class-state')->assertUnauthorized();
    }

    public function test_komti_cannot_activate_academic_period(): void
    {
        $komti = $this->makeUser('komti');

        $this->actingAs($komti)->putJson('/api/academic-periods/active', [
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
        ])->assertForbidden();
    }
}
