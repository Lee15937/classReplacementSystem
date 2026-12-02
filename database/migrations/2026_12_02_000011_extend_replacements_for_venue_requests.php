<?php

/**
 * Add requested venues, headcounts and appeal types to replacement workflows.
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
        Schema::table('replacements', function (Blueprint $table) {
            $table->string('requestedVenueId', 20)->nullable()->after('requestedBy');
            $table->unsignedSmallInteger('headcount')->default(0);
            $table->foreign('requestedVenueId')
                ->references('venueId')
                ->on('venues')
                ->nullOnDelete();
        });

        Schema::table('replacement_appeals', function (Blueprint $table) {
            $table->enum('appealType', ['clash', 'medical'])->nullable()->after('reason');
            $table->unique(['replacementId', 'studentId'], 'uq_replacement_appeal_student');
        });

        $replacements = DB::table('replacements')
            ->join('timetables', 'replacements.timetableId', '=', 'timetables.timetableId')
            ->leftJoin('course_enrollments', function ($join) {
                $join->on('timetables.classGroupId', '=', 'course_enrollments.classGroupId')
                    ->where('course_enrollments.status', '=', 'active');
            })
            ->groupBy('replacements.replacementId')
            ->select('replacements.replacementId', DB::raw('COUNT(course_enrollments.enrollmentId) as headcount'))
            ->get();

        foreach ($replacements as $replacement) {
            DB::table('replacements')
                ->where('replacementId', $replacement->replacementId)
                ->update(['headcount' => $replacement->headcount]);
        }
    }

    public function down(): void
    {
        Schema::table('replacement_appeals', function (Blueprint $table) {
            $table->dropUnique('uq_replacement_appeal_student');
            $table->dropColumn('appealType');
        });

        Schema::table('replacements', function (Blueprint $table) {
            $table->dropForeign(['requestedVenueId']);
            $table->dropColumn(['requestedVenueId', 'headcount']);
        });
    }
};
