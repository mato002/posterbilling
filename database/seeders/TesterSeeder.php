<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class TesterSeeder extends Seeder
{
    /**
     * Seed dedicated QA tester accounts (login password: password).
     * Safe to run multiple times; users are matched by email.
     */
    public function run(): void
    {
        $testers = [
            ['name' => 'Tester Alpha', 'email' => 'tester.alpha@poster-billing.test'],
            ['name' => 'Tester Beta', 'email' => 'tester.beta@poster-billing.test'],
            ['name' => 'Tester Gamma', 'email' => 'tester.gamma@poster-billing.test'],
        ];

        foreach ($testers as $tester) {
            User::firstOrCreate(
                ['email' => $tester['email']],
                [
                    'name' => $tester['name'],
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
