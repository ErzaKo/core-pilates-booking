<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A secret, unguessable code used in the client's confirmation link
     * (instead of the numeric id, which anyone could change in the URL).
     */
    public function up(): void
    {
        foreach (['bookings', 'memberships'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('token', 40)->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        foreach (['bookings', 'memberships'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropUnique(['token']);
                $table->dropColumn('token');
            });
        }
    }
};
