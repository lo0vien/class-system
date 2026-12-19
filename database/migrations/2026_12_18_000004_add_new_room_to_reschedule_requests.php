<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('reschedule_requests') && !Schema::hasColumn('reschedule_requests', 'new_room_id')) {
            Schema::table('reschedule_requests', function (Blueprint $table) {
                $table->foreignId('new_room_id')->nullable()->after('booking_id')->constrained('rooms')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reschedule_requests') && Schema::hasColumn('reschedule_requests', 'new_room_id')) {
            Schema::table('reschedule_requests', function (Blueprint $table) {
                $table->dropConstrainedForeignId('new_room_id');
            });
        }
    }
};
