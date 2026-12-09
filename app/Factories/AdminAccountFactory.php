<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Factories;

final class AdminAccountFactory extends UserAccountFactory
{
    public function createAccount(): UserAccountInterface { return new AdminAccount(); }
}
