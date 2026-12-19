<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('courses') || !Schema::hasTable('users')
            || !Schema::hasColumn('courses', 'lecturer_id') || !Schema::hasColumn('courses', 'lecturer_name')) {
            return;
        }

        DB::table('courses')
            ->whereNull('lecturer_id')
            ->whereNotNull('lecturer_name')
            ->orderBy('id')
            ->get(['id', 'lecturer_name'])
            ->each(function ($course) {
                $lecturerId = DB::table('users')
                    ->where('role', 'dosen')
                    ->where('is_active', true)
                    ->where('name', $course->lecturer_name)
                    ->value('id');

                if ($lecturerId) {
                    DB::table('courses')->where('id', $course->id)->update(['lecturer_id' => $lecturerId]);
                }
            });
    }

    public function down(): void
    {
        // Keep the association intact on rollback; this migration only backfills existing data.
    }
};
