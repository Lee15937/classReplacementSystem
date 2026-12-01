<?php
/**
 * Migration: Courses Table (C0001 format)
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
        Schema::create('courses', function (Blueprint $table) {
            $table->string('courseId', 20)->primary();
            $table->string('courseCode', 20)->unique();
            $table->string('courseName', 150);
            $table->string('faculty', 100);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
