<?php

namespace Database\Seeders;

use App\Models\Campaign;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $campaigns = [
            [
                'slug' => 'bantuan-darurat-banjir-jabodetabek',
                'title' => 'Bantuan Darurat Banjir Jabodetabek',
                'description' => 'Pengadaan paket makanan siap saji, air bersih, selimut, dan obat-obatan dasar untuk warga terdampak banjir di wilayah Jakarta, Bekasi, dan Tangerang.',
                'target_amount' => 150000000,
                'current_amount' => 94500000,
                'status' => Campaign::STATUS_ACTIVE,
            ],
            [
                'slug' => 'pemulihan-logistik-erupsi-semeru',
                'title' => 'Pemulihan & Logistik Korban Erupsi Semeru',
                'description' => 'Distribusi masker medis N95, kebutuhan bayi serta lansia, dan dukungan dapur umum bagi pengungsi terdampak hujan abu vulkanik di Lumajang, Jawa Timur.',
                'target_amount' => 100000000,
                'current_amount' => 42000000,
                'status' => Campaign::STATUS_ACTIVE,
            ],
            [
                'slug' => 'tanggap-darurat-gempa-cianjur',
                'title' => 'Tanggap Darurat & Hunian Sementara Gempa Cianjur',
                'description' => 'Penyediaan tenda keluarga, layanan kesehatan keliling, perlengkapan sekolah darurat, dan dukungan rekonstruksi awal warga terdampak gempa di Cianjur.',
                'target_amount' => 200000000,
                'current_amount' => 128000000,
                'status' => Campaign::STATUS_ACTIVE,
            ],
        ];

        foreach ($campaigns as $campaign) {
            Campaign::query()->updateOrCreate(
                ['slug' => $campaign['slug']],
                [
                    'title' => $campaign['title'],
                    'description' => $campaign['description'],
                    'target_amount' => $campaign['target_amount'],
                    'current_amount' => $campaign['current_amount'],
                    'status' => $campaign['status'],
                ],
            );
        }
    }
}
