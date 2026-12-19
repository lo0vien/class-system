<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('roles')) Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) $table->string('role', 30)->default('komti')->after('password');
            if (!Schema::hasColumn('users', 'phone')) $table->string('phone', 30)->nullable();
            if (!Schema::hasColumn('users', 'student_number')) $table->string('student_number', 50)->nullable()->unique();
            if (!Schema::hasColumn('users', 'employee_number')) $table->string('employee_number', 50)->nullable()->unique();
            if (!Schema::hasColumn('users', 'is_active')) $table->boolean('is_active')->default(true);
        });

    }

    public function down(): void
    {
        if (Schema::hasTable('users')) Schema::table('users', function (Blueprint $table) {
            foreach (['role','phone','student_number','employee_number','is_active'] as $column) {
                if (Schema::hasColumn('users', $column)) $table->dropColumn($column);
            }
        });
        Schema::dropIfExists('roles');
    }
};
