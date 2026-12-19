<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_periods', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year', 20);
            $table->string('term', 10);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['academic_year', 'term'], 'academic_period_year_term_unique');
            $table->index(['is_active', 'academic_year', 'term'], 'academic_period_active_idx');
        });

        Schema::create('class_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('komti_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['academic_period_id', 'komti_id', 'course_id'], 'class_course_assignment_unique');
            $table->index(['academic_period_id', 'komti_id'], 'class_course_komti_period_idx');
            $table->index(['academic_period_id', 'course_id'], 'class_course_course_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_courses');
        Schema::dropIfExists('academic_periods');
    }
};
