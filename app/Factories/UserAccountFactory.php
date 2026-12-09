<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Factories;

use App\Models\User;
use Illuminate\Support\Facades\DB;

abstract class UserAccountFactory
{
    abstract public function createAccount(): UserAccountInterface;

    public function provision(array $attributes): User
    {
        $account = $this->createAccount();
        return DB::transaction(function () use ($attributes, $account) {
            // Serialize ID generation against the first existing user.
            User::query()->orderBy('userId')->lockForUpdate()->first();
            $highest = User::query()->pluck('userId')->map(function ($id) {
                return preg_match('/^U([0-9]+)$/', $id, $matches) ? (int) $matches[1] : 0;
            })->max() ?? 0;
            return User::create([
                'userId' => 'U' . str_pad((string) ($highest + 1), 4, '0', STR_PAD_LEFT),
                'name' => $attributes['name'], 'email' => $attributes['email'],
                // The shared User model's hashed cast handles hashing.
                'password' => $attributes['password'], 'role' => $account->role(),
                'phone' => $attributes['phone'] ?? null,
                'department' => $attributes['department'] ?? null,
                'status' => $attributes['status'],
            ]);
        }, 3);
    }
}
