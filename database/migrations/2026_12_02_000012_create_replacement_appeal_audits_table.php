<?php

/**
 * Persist replacement appeal audit events.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replacement_appeal_audits', function (Blueprint $table) {
            $table->id();
            $table->string('appealId', 20);
            $table->string('actorId', 20)->nullable();
            $table->string('event', 30);
            $table->string('oldStatus', 20)->nullable();
            $table->string('newStatus', 20);
            $table->timestamp('created_at');

            $table->foreign('appealId')->references('appealId')->on('replacement_appeals')->cascadeOnDelete();
            $table->foreign('actorId')->references('userId')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_appeal_audits');
    }
};
