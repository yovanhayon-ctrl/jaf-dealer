<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Layanan JAF Service sesuai proposal (bagian 04). Aman dijalankan ulang:
     * layanan yang sudah ada (berdasarkan slug) tidak diubah, sehingga perubahan dari admin tetap.
     */
    public function run(): void
    {
        foreach ($this->services() as $service) {
            Service::firstOrCreate(['slug' => Service::slugify($service['name'])], $service + ['is_active' => true]);
        }
    }

    /**
     * Harga "mulai dari" & durasi adalah estimasi contoh (data fiktif).
     *
     * @return array<int, array<string, mixed>>
     */
    private function services(): array
    {
        return [
            ['name' => 'Servis Berkala', 'price_from' => 450_000, 'duration_minutes' => 120,
                'description' => implode("\n", [
                    'Penggantian oli mesin dan filter oli',
                    'Pembersihan atau penggantian filter udara dan filter AC',
                    'Pengecekan sistem rem (kampas, cakram, dan minyak rem)',
                    'Pemeriksaan cairan kendaraan (radiator coolant, minyak transmisi, air wiper)',
                    'Pengecekan kelistrikan, busi, aki, dan kaki-kaki sesuai jadwal kilometer',
                ])],
            ['name' => 'Inspeksi Kendaraan', 'price_from' => 250_000, 'duration_minutes' => 60,
                'description' => implode("\n", [
                    'Pemeriksaan kondisi mesin, kebocoran oli, dan sistem pendingin',
                    'Pengecekan rem, ban, suspensi, dan kaki-kaki',
                    'Pengujian performa AC, lampu, dan kelistrikan utama',
                    'Pemindaian diagnostik komputer (OBD/ECU scan) beserta laporan kondisi unit',
                ])],
            ['name' => 'Perawatan Ringan', 'price_from' => 300_000, 'duration_minutes' => 90,
                'description' => implode("\n", [
                    'Tune-up ringan mesin dan pembersihan throttle body',
                    'Pengecekan serta pembersihan busi dan filter udara',
                    'Penyetelan komponen harian (rem tangan, belt, atau kopling)',
                    'Penggantian komponen ringan yang mulai aus (karet wiper, bohlam, sekring)',
                ])],
            ['name' => 'Ban & Aki', 'price_from' => 150_000, 'duration_minutes' => 60,
                'description' => implode("\n", [
                    'Pemeriksaan ketebalan alur, kondisi ban, dan tekanan angin',
                    'Rotasi ban dan penyeimbangan (balancing) sesuai kebutuhan',
                    'Pengujian tegangan, daya starter, dan kebersihan terminal aki',
                    'Penggantian ban atau aki baru sesuai spesifikasi kendaraan',
                ])],
            ['name' => 'Detailing', 'price_from' => 600_000, 'duration_minutes' => 180,
                'description' => implode("\n", [
                    'Cuci eksterior menyeluruh, pembersihan velg, dan penghilangan jamur kaca',
                    'Poles bodi untuk mengangkat baret halus dan mengembalikan kilap cat',
                    'Pembersihan mendalam interior (vakum, jok, dasbor, karpet, dan plafon)',
                    'Pembersihan ruang mesin dan lapisan pelindung cat (wax/sealant)',
                ])],
            ['name' => 'Suku Cadang', 'price_from' => null, 'duration_minutes' => null,
                'description' => implode("\n", [
                    'Penyediaan suku cadang asli Nissan (genuine parts) bergaransi',
                    'Pemasangan langsung oleh teknisi bengkel resmi',
                    'Estimasi biaya mengikuti jenis komponen dan jasa pasang yang dibutuhkan',
                ])],
        ];
    }
}
