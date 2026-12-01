<?php
/**
 * Migration: Timetables Table (T0001 format)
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
        Schema::create('timetables', function (Blueprint $table) {
            $table->string('timetableId', 20)->primary();
            $table->string('courseSubjectId', 20);
            $table->string('classGroupId', 20);
            $table->string('lecturerId', 20);
            $table->string('venueId', 20)->nullable();
            $table->enum('dayOfWeek', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
            $table->time('startTime');
            $table->time('endTime');
            $table->enum('sessionType', ['Lecture', 'Practical', 'Tutorial'])->default('Lecture');
            $table->timestamps();

            $table->foreign('courseSubjectId')->references('courseSubjectId')->on('course_subjects')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('classGroupId')->references('classGroupId')->on('class_groups')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('lecturerId')->references('userId')->on('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('venueId')->references('venueId')->on('venues')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetables');
    }
};
