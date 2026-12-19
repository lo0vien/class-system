<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RescheduleRequest extends Model
{
    protected $fillable = ['booking_id','new_room_id','requested_by','new_date','new_day_of_week','new_start_time','new_end_time','reason','status','reviewed_by','reviewed_at'];
    protected function casts(): array { return ['new_date' => 'date', 'reviewed_at' => 'datetime']; }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function newRoom(): BelongsTo { return $this->belongsTo(Room::class, 'new_room_id'); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
