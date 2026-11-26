<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which admin did what, since two owners share the panel.
     * created_by is null when the client booked online.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('cancelled_late')->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->foreignId('paid_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->after('paid_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('cancelled_by');
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('paid_by');
            $table->dropConstrainedForeignId('cancelled_by');
        });
    }
};
