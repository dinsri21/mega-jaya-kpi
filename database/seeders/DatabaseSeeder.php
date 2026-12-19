<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(KpiIndicatorSeeder::class);

        // Akun Super Admin awal
        User::firstOrCreate(
            ['email' => 'superadmin@megajaya.co.id'],
            [
                'name' => 'Super Admin Mega Jaya',
                'nik' => 'SAD482910',
                'password' => Hash::make('password123'),
                'must_change_password' => false,
                'role' => User::ROLE_SUPER_ADMIN,
                'job_title' => 'Super Admin',
                'department_id' => null,
                'is_active' => true,
            ]
        );

        // Akun Admin HRD awal agar sistem dapat langsung diakses setelah migrasi
        User::firstOrCreate(
            ['email' => 'admin@megajaya.co.id'],
            [
                'name' => 'Admin HRD Mega Jaya',
                'nik' => 'ADM482910',
                'password' => Hash::make('password123'),
                'must_change_password' => false,
                'role' => User::ROLE_ADMIN_HRD,
                'job_title' => 'Admin HRD',
                'department_id' => null,
                'is_active' => true,
            ]
        );

        // Daftar departemen standar
        $departments = [
            ['name' => 'Produksi', 'code' => 'PRD'],
            ['name' => 'Quality Control', 'code' => 'QC'],
            ['name' => 'Packing', 'code' => 'PCK'],
            ['name' => 'Finishing', 'code' => 'FNS'],
            ['name' => 'Teknisi', 'code' => 'TKN'],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(
                ['code' => $dept['code']],
                [
                    'name' => $dept['name'],
                    'supervisor_id' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}
