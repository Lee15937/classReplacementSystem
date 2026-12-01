<?php
/**
 * Migration: Venue Allocations Table (VA0001 format)
 *
 * Enforces 0..1 VenueAllocation per Replacement via unique(replacementId).
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 * @coauthor Ko Soon Lee (25WMR12907) - Initial schema setup
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_allocations', function (Blueprint $table) {
            $table->string('allocationId', 20)->primary();
            $table->string('replacementId', 20)->unique();
            $table->string('venueId', 20);
            $table->date('allocationDate');
            $table->time('startTime');
            $table->time('endTime');
            $table->json('addons')->nullable();
            $table->enum('status', ['locked', 'released'])->default('locked');
            $table->timestamps();

            $table->foreign('replacementId')->references('replacementId')->on('replacements')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('venueId')->references('venueId')->on('venues')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_allocations');
    }
};
