<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseSchedule extends Model
{
    protected $fillable = ['course_id','room_id','lecturer_id','day_of_week','valid_from','valid_until','start_time','end_time','academic_year','semester'];
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function lecturer(): BelongsTo { return $this->belongsTo(User::class, 'lecturer_id'); }
}
