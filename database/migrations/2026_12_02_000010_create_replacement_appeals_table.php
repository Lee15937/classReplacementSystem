<?php
/**
 * Migration: Replacement Appeals Table (RA0001 format)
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
        Schema::create('replacement_appeals', function (Blueprint $table) {
            $table->string('appealId', 20)->primary();
            $table->string('replacementId', 20);
            $table->string('studentId', 20);
            $table->text('reason');
            $table->string('evidencePath', 255)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('adminRemarks')->nullable();
            $table->string('reviewedBy', 20)->nullable();
            $table->timestamps();

            $table->foreign('replacementId')->references('replacementId')->on('replacements')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('studentId')->references('userId')->on('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('reviewedBy')->references('userId')->on('users')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_appeals');
    }
};
