<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','name','building','capacity','facilities','status','description'];
    protected function casts(): array { return ['facilities' => 'array']; }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function courseSchedules(): HasMany { return $this->hasMany(CourseSchedule::class); }
}
