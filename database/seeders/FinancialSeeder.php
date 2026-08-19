<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\ExpenseCategory;

class FinancialSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Update existing admin & manager users to have a default PIN
        User::whereIn('role', ['admin', 'manager'])->each(function ($user) {
            if (empty($user->manager_pin)) {
                $user->update([
                    'manager_pin' => '1234'
                ]);
            }
        });

        // Ensure there is at least one manager/admin with a PIN
        $admin = User::where('email', 'admin@menu.com')->first();
        if ($admin) {
            $admin->update([
                'manager_pin' => '1234'
            ]);
        }

        // 2. Predefined operational expense categories
        $categories = [
            'Rent',
            'Electricity',
            'Water',
            'Gas',
            'Salaries',
            'Maintenance',
            'Cleaning',
            'Transportation',
            'Marketing',
            'Internet'
        ];

        foreach ($categories as $catName) {
            ExpenseCategory::firstOrCreate([
                'name' => $catName
            ], [
                'is_predefined' => true
            ]);
        }
    }
}
