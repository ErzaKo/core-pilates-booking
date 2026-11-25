<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_monthly');
            // Price in cents (10000 = 100€) to avoid rounding issues.
            $table->unsignedInteger('price_cents');
            // ISO weekdays the monthly group trains on (1 = Monday ... 7 = Sunday).
            // Null for the single-session package, which can be booked on any class.
            $table->json('weekdays')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
