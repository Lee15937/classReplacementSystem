<?php
/**
 * Migration: Course Enrollments Table (CE0001 format)
 *
 * Includes nullable classGroupId foreign key to explicitly link each enrolled
 * student to their assigned ClassGroup (addresses Practical Tutor Review Point #1
 * for accurate student clash checking during replacement scheduling).
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Initial schema setup & ClassGroup student mapping
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->string('enrollmentId', 20)->primary();
            $table->string('userId', 20);
            $table->string('courseId', 20);
            $table->string('classGroupId', 20)->nullable();
            $table->unsignedSmallInteger('year')->default(2026);
            $table->unsignedTinyInteger('semester')->default(2);
            $table->enum('status', ['active', 'completed', 'dropped'])->default('active');
            $table->timestamps();

            $table->unique(['userId', 'courseId', 'year', 'semester'], 'uq_student_course_term');
            $table->foreign('userId')->references('userId')->on('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('courseId')->references('courseId')->on('courses')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('classGroupId')->references('classGroupId')->on('class_groups')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_enrollments');
    }
};
