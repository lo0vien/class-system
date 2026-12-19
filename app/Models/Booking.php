<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = ['booking_code','user_id','room_id','course_id','purpose','booking_type','booking_date','day_of_week','start_time','end_time','participant_count','status','rejection_reason','notes'];
    protected function casts(): array { return ['booking_date' => 'date', 'day_of_week' => 'integer', 'participant_count' => 'integer']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class)->withTrashed(); }
    public function course(): BelongsTo { return $this->belongsTo(Course::class)->withTrashed(); }
    public function approvals(): HasMany { return $this->hasMany(Approval::class); }
    public function rescheduleRequests(): HasMany { return $this->hasMany(RescheduleRequest::class); }
}
