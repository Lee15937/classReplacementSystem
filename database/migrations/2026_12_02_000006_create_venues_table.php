<?php
/**
 * Migration: Venues Table (V0001 format)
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
        Schema::create('venues', function (Blueprint $table) {
            $table->string('venueId', 20)->primary();
            $table->string('venueCode', 20)->unique();
            $table->string('venueName', 120);
            $table->enum('venueType', ['Lecture Hall', 'Computer Lab', 'Tutorial Room'])->default('Tutorial Room');
            $table->string('block', 30);
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->text('amenities')->nullable();
            $table->enum('status', ['available', 'maintenance', 'inactive'])->default('available');
            $table->string('maintenanceReason', 500)->nullable(); // Added here
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venues');
    }
};