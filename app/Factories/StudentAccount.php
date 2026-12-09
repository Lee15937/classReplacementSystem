<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Factories;

final class StudentAccount implements UserAccountInterface
{
    public function role(): string { return 'student'; }
}
