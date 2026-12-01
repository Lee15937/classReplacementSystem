<?php
/**
 * Migration: Class Groups Table (CG0001 format)
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 * @coauthor Ko Soon Lee (25WMR12907) - Initial schema setup
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_groups', function (Blueprint $table) {
            $table->string('classGroupId', 20)->primary();
            $table->string('groupCode', 30)->unique();
            $table->string('courseId', 20);
            $table->unsignedSmallInteger('year')->default(2026);
            $table->unsignedTinyInteger('semester')->default(2);
            $table->unsignedSmallInteger('capacity')->default(30);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->foreign('courseId')->references('courseId')->on('courses')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_groups');
    }
};
