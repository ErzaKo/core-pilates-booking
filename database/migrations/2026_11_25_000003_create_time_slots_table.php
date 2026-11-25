<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A time slot is a recurring weekly class, e.g. "10:00 with Tina" on the
     * days of the 3x/week package (Mon/Wed/Fri).
     */
    public function up(): void
    {
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained()->nullOnDelete();
            $table->time('starts_at');
            $table->unsignedSmallInteger('duration_minutes')->default(50);
            $table->unsignedSmallInteger('capacity')->default(8);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['package_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_slots');
    }
};
