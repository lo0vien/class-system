<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'student_number', 'employee_number', 'is_active'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean']; }

    public function roleDetail(): BelongsTo { return $this->belongsTo(Role::class, 'role', 'code'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function notifications(): HasMany { return $this->hasMany(\App\Models\Notification::class); }
    public function activityLogs(): HasMany { return $this->hasMany(ActivityLog::class); }
}
