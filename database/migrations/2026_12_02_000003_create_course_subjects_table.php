<?php
/**
 * Migration: Course-Subjects Mapping Table (CS0001 format)
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_subjects', function (Blueprint $table) {
            $table->string('courseSubjectId', 20)->primary();
            $table->string('courseId', 20);
            $table->string('subjectId', 20);
            $table->timestamps();

            $table->unique(['courseId', 'subjectId'], 'uq_course_subject_pair');
            $table->foreign('courseId')->references('courseId')->on('courses')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('subjectId')->references('subjectId')->on('subjects')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_subjects');
    }
};
