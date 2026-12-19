<?php

namespace Database\Seeders;

use App\Models\KpiIndicator;
use App\Models\SpvIndicator;
use Illuminate\Database\Seeder;

class KpiIndicatorSeeder extends Seeder
{
    public function run(): void
    {
        $employeeIndicators = [
            [
                'name' => 'Produktivitas Kerja',
                'description' => 'Pencapaian target dan volume pekerjaan sesuai tanggung jawab jabatan.',
                'weight' => 30,
                'sort_order' => 1,
            ],
            [
                'name' => 'Kualitas Pekerjaan',
                'description' => 'Ketelitian, kerapian, dan mutu hasil pekerjaan yang diserahkan.',
                'weight' => 25,
                'sort_order' => 2,
            ],
            [
                'name' => 'Ketepatan Waktu',
                'description' => 'Penyelesaian tugas dan pelaporan sesuai tenggat waktu yang ditetapkan.',
                'weight' => 15,
                'sort_order' => 3,
            ],
            [
                'name' => 'Kepatuhan terhadap SOP',
                'description' => 'Ketaatan terhadap prosedur operasional standar dan aturan perusahaan.',
                'weight' => 20,
                'sort_order' => 4,
            ],
            [
                'name' => 'Kerja Sama Tim',
                'description' => 'Kolaborasi, komunikasi, dan kontribusi aktif dalam tim kerja.',
                'weight' => 10,
                'sort_order' => 5,
            ],
        ];

        $spvIndicators = [
            [
                'name' => 'Kepemimpinan & Keteladanan',
                'description' => 'Kemampuan mengarahkan tim, memberi teladan disiplin, dan menjaga semangat kerja.',
                'weight' => 25,
                'sort_order' => 1,
            ],
            [
                'name' => 'Komunikasi & Koordinasi Tim',
                'description' => 'Kejelasan instruksi kerja, keterbukaan informasi, dan koordinasi harian bersama anggota tim.',
                'weight' => 20,
                'sort_order' => 2,
            ],
            [
                'name' => 'Pembinaan & Pengembangan Karyawan',
                'description' => 'Kesediaan membimbing, memberi umpan balik konstruktif, dan membantu penyelesaian kendala kerja.',
                'weight' => 20,
                'sort_order' => 3,
            ],
            [
                'name' => 'Pengambilan Keputusan & Pemecahan Masalah',
                'description' => 'Ketepatan dan kecepatan dalam mengambil keputusan serta menangani masalah operasional.',
                'weight' => 20,
                'sort_order' => 4,
            ],
            [
                'name' => 'Keadilan & Objektivitas',
                'description' => 'Sikap adil, profesional, dan objektif dalam membagi tugas serta mengevaluasi anggota tim.',
                'weight' => 15,
                'sort_order' => 5,
            ],
        ];

        foreach ($employeeIndicators as $item) {
            KpiIndicator::updateOrCreate(['name' => $item['name']], $item);
        }

        foreach ($spvIndicators as $item) {
            SpvIndicator::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}
