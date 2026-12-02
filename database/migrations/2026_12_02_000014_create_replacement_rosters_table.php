<?php

/**
 * Persist student membership and appeal excusals for approved replacements.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replacement_rosters', function (Blueprint $table) {
            $table->id();
            $table->string('replacementId', 20);
            $table->string('studentId', 20);
            $table->string('appealId', 20)->nullable();
            $table->enum('status', ['assigned', 'excused'])->default('assigned');
            $table->timestamps();

            $table->unique(['replacementId', 'studentId'], 'uq_replacement_roster_student');
            $table->foreign('replacementId')->references('replacementId')->on('replacements')->cascadeOnDelete();
            $table->foreign('studentId')->references('userId')->on('users')->cascadeOnDelete();
        });

        $approvedReplacements = DB::table('replacements')
            ->join('timetables', 'replacements.timetableId', '=', 'timetables.timetableId')
            ->where('replacements.status', 'approved')
            ->select('replacements.replacementId', 'timetables.classGroupId')
            ->get();

        foreach ($approvedReplacements as $replacement) {
            $studentIds = DB::table('course_enrollments')
                ->where('classGroupId', $replacement->classGroupId)
                ->where('status', 'active')
                ->distinct()
                ->pluck('userId');

            foreach ($studentIds as $studentId) {
                $approvedAppealId = DB::table('replacement_appeals')
                    ->where('replacementId', $replacement->replacementId)
                    ->where('studentId', $studentId)
                    ->where('status', 'approved')
                    ->value('appealId');

                DB::table('replacement_rosters')->insert([
                    'replacementId' => $replacement->replacementId,
                    'studentId' => $studentId,
                    'appealId' => $approvedAppealId,
                    'status' => $approvedAppealId ? 'excused' : 'assigned',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('replacements')
                ->where('replacementId', $replacement->replacementId)
                ->update([
                    'headcount' => DB::table('replacement_rosters')
                        ->where('replacementId', $replacement->replacementId)
                        ->where('status', 'assigned')
                        ->count(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_rosters');
    }
};
