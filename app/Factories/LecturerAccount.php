<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Factories;

final class LecturerAccount implements UserAccountInterface
{
    public function role(): string { return 'lecturer'; }
}
