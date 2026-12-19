<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('building', 100)->nullable();
            $table->unsignedSmallInteger('capacity')->default(0);
            $table->json('facilities')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 180);
            $table->foreignId('lecturer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('lecturer_name', 150)->nullable();
            $table->string('semester', 30)->nullable();
            $table->unsignedTinyInteger('credits')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('course_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week')->comment('1=Senin ... 7=Minggu');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('academic_year', 20)->nullable();
            $table->string('semester', 20)->nullable();
            $table->timestamps();
            $table->index(['room_id', 'day_of_week', 'start_time', 'end_time'], 'course_schedule_room_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_schedules');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('rooms');
    }
};
