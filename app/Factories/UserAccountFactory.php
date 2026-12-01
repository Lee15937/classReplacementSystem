<?php
/**
 * Starter Design Pattern: Factory Method Pattern (Creational)
 * Folder: app/Factories/ (Module 1 — Edison Wong Ka Wang)
 *
 * TODO (Edison Wong Ka Wang - 25WMR09826):
 * Implement UserAccountInterface + concrete classes (AdminAccount, LecturerAccount, StudentAccount)
 * and complete UserAccountFactory::createAccount() to instantiate role-specific user accounts.
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 */

namespace App\Factories;

use App\Models\User;

abstract class UserAccountFactory
{
    abstract public function createAccount(array $attributes): User;

    public function provision(array $attributes): User
    {
        // TODO: Add shared validation, password policy enforcement, and audit logging.
        return $this->createAccount($attributes);
    }
}
