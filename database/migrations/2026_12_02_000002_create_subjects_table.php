<?php
/**
 * Migration: Subjects Table (S0001 format)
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
        Schema::create('subjects', function (Blueprint $table) {
            $table->string('subjectId', 20)->primary();
            $table->string('subjectCode', 20)->unique();
            $table->string('subjectName', 150);
            $table->unsignedTinyInteger('creditHours')->default(3);
            $table->enum('category', ['Core', 'General', 'Elective'])->default('Core');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
