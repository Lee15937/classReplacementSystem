<?php

/**
 * Keeps approved replacement student rosters in sync with enrollments and appeals.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Services\ReplacementModule;

use App\Models\CourseEnrollment;
use App\Models\Replacement;
use App\Models\ReplacementAppeal;
use App\Models\ReplacementRoster;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ReplacementRosterService
{
    public function sync(Replacement $replacement): void
    {
        if ($replacement->status !== 'approved') {
            return;
        }

        $replacement->loadMissing('timetable');
        if (! $replacement->timetable) {
            throw (new ModelNotFoundException)->setModel(Replacement::class, [$replacement->replacementId]);
        }

        $studentIds = CourseEnrollment::query()
            ->where('classGroupId', $replacement->timetable->classGroupId)
            ->where('status', 'active')
            ->distinct()
            ->pluck('userId')
            ->all();

        $rosterQuery = ReplacementRoster::query()->where('replacementId', $replacement->replacementId);
        if ($studentIds === []) {
            $rosterQuery->delete();
        } else {
            $rosterQuery->whereNotIn('studentId', $studentIds)->delete();
        }

        foreach ($studentIds as $studentId) {
            $approvedAppeal = ReplacementAppeal::query()
                ->where('replacementId', $replacement->replacementId)
                ->where('studentId', $studentId)
                ->where('status', 'approved')
                ->first();

            ReplacementRoster::query()->updateOrCreate(
                [
                    'replacementId' => $replacement->replacementId,
                    'studentId' => $studentId,
                ],
                [
                    'appealId' => $approvedAppeal?->appealId,
                    'status' => $approvedAppeal ? 'excused' : 'assigned',
                ]
            );
        }

        $replacement->update([
            'headcount' => ReplacementRoster::query()
                ->where('replacementId', $replacement->replacementId)
                ->where('status', 'assigned')
                ->count(),
        ]);
    }
}
