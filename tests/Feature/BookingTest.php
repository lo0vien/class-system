<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingTest extends TestCase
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

    public function test_admin_is_forbidden_from_submitting_a_booking(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->postJson('/api/bookings', [
            'room_id' => 1,
            'course_id' => 1,
            'booking_type' => 'once',
            'booking_date' => '2026-12-21',
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'participant_count' => 20,
            'purpose' => 'Pengujian',
        ])->assertForbidden();
    }

    public function test_booking_rejects_end_time_equal_to_start_time(): void
    {
        $komti = $this->makeUser('komti');

        $this->actingAs($komti)->postJson('/api/bookings', [
            'room_id' => 1,
            'course_id' => 1,
            'booking_type' => 'once',
            'booking_date' => '2026-12-21',
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '09:00',
            'participant_count' => 20,
            'purpose' => 'Pengujian batas waktu',
        ])->assertUnprocessable()->assertJsonValidationErrors('end_time');
    }
}
