<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A single session (15€): one client, one time slot, one date.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->string('status', 16)->default('confirmed');
            $table->unsignedInteger('price_cents');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['time_slot_id', 'date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
