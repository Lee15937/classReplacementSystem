<?php
/**
 * Starter Design Pattern: Observer Pattern (Behavioral)
 * Folder: app/Observers/ (Module 5 — Lee Mee Liang)
 *
 * TODO (Lee Mee Liang - 23WMR07651):
 * Register this Observer in AppServiceProvider::boot() via ReplacementAppeal::observe(...)
 * or implement concrete notification observers to notify affected students & lecturers
 * whenever a Class Replacement or Student Appeal status changes.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Observers;

use App\Models\ReplacementAppeal;

class ReplacementAppealObserver
{
    public function created(ReplacementAppeal $appeal): void
    {
        // TODO: Notify admin & log audit trail when a new appeal is submitted.
    }

    public function updated(ReplacementAppeal $appeal): void
    {
        // TODO: Trigger student/lecturer notification when status changes to approved/rejected.
    }
}
