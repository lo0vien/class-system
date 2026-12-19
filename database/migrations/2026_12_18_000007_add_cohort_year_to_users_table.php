<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Intentionally left empty: account forms now use only the existing
        // users table fields (name, email, password, role, student_number,
        // employee_number, phone, and is_active). Keep this migration file so
        // installations that already recorded it retain a consistent history.
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'cohort_year')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('cohort_year');
            });
        }
    }
};
