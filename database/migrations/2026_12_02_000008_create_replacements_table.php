<?php
/**
 * Migration: Replacements Table (R0001 format)
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 * @coauthor Ko Soon Lee (25WMR12907) - Initial schema setup
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replacements', function (Blueprint $table) {
            $table->string('replacementId', 20)->primary();
            $table->string('timetableId', 20);
            $table->string('requestedBy', 20);
            $table->date('originalDate');
            $table->date('replacementDate');
            $table->time('startTime');
            $table->time('endTime');
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->timestamps();

            $table->foreign('timetableId')->references('timetableId')->on('timetables')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('requestedBy')->references('userId')->on('users')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacements');
    }
};
