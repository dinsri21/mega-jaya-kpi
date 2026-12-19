<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Manager HRD
        User::firstOrCreate(
            ['email' => 'manager@megajaya.co.id'],
            [
                'name' => 'Manager HRD Mega Jaya',
                'nik' => 'MGR482911',
                'password' => $password,
                'must_change_password' => false,
                'role' => User::ROLE_MANAGER_HRD,
                'job_title' => 'Manager HRD',
                'department_id' => null,
                'is_active' => true,
            ]
        );

        // 2. Untuk setiap departemen: 1 SPV + 2 Karyawan
        $departments = [
            ['name' => 'Produksi', 'code' => 'PRD', 'spv_id' => 'PRD100101', 'emp_ids' => ['PRD200101', 'PRD200102']],
            ['name' => 'Quality Control', 'code' => 'QC', 'spv_id' => 'QC100101', 'emp_ids' => ['QC200101', 'QC200102']],
            ['name' => 'Packing', 'code' => 'PCK', 'spv_id' => 'PCK100101', 'emp_ids' => ['PCK200101', 'PCK200102']],
            ['name' => 'Finishing', 'code' => 'FNS', 'spv_id' => 'FNS100101', 'emp_ids' => ['FNS200101', 'FNS200102']],
            ['name' => 'Teknisi', 'code' => 'TKN', 'spv_id' => 'TKN100101', 'emp_ids' => ['TKN200101', 'TKN200102']],
        ];

        foreach ($departments as $item) {
            $dept = Department::firstOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'supervisor_id' => null,
                    'is_active' => true,
                ]
            );

            $codeLower = strtolower($item['code']);

            $spv = User::firstOrCreate(
                ['email' => "spv.{$codeLower}@megajaya.co.id"],
                [
                    'name' => "SPV {$item['name']}",
                    'nik' => $item['spv_id'],
                    'password' => $password,
                    'must_change_password' => false,
                    'role' => User::ROLE_SUPERVISOR,
                    'job_title' => 'SPV',
                    'department_id' => $dept->id,
                    'is_active' => true,
                ]
            );

            $dept->update(['supervisor_id' => $spv->id]);

            foreach ($item['emp_ids'] as $index => $empId) {
                $num = $index + 1;
                User::firstOrCreate(
                    ['email' => "{$codeLower}{$num}@megajaya.co.id"],
                    [
                        'name' => "Karyawan {$item['name']} {$num}",
                        'nik' => $empId,
                        'password' => $password,
                        'must_change_password' => false,
                        'role' => User::ROLE_KARYAWAN,
                        'job_title' => 'Karyawan',
                        'department_id' => $dept->id,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
