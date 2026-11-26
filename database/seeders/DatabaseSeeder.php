<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superadmin = Account::updateOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'name' => 'System Superadmin',
                'username' => 'superadmin',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
            ]
        );

        SystemSetting::firstOrCreate([], [
            'system_name' => 'Bread & Pastry Production LMS',
            'updated_by' => $superadmin->account_id,
        ]);

        Account::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'School Admin',
                'username' => 'admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        Account::updateOrCreate(
            ['email' => 'teacher@gmail.com'],
            [
                'name' => 'Chef Maria Santos',
                'username' => 'teacher_maria',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
            ]
        );

        Account::updateOrCreate(
            ['email' => 'student@gmail.com'],
            [
                'name' => 'Juan Dela Cruz',
                'username' => 'student_juan',
                'password' => Hash::make('password123'),
                'role' => 'student',
            ]
        );
    }
}