<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Course extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','name','lecturer_id','lecturer_name','semester','credits','description'];
    public function lecturer(): BelongsTo { return $this->belongsTo(User::class, 'lecturer_id'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function schedules(): HasMany { return $this->hasMany(CourseSchedule::class); }
    public function classAssignments(): HasMany { return $this->hasMany(ClassCourse::class); }
}
