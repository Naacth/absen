<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\GeofenceSetting;
use App\Models\Member;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SppgSeeder extends Seeder
{
    public function run(): void
    {
        GeofenceSetting::query()->updateOrCreate(
            ['location_name' => 'SPPG Curug Cukanggalih 2'],
            [
                'latitude' => -6.2577369,
                'longitude' => 106.5500299,
                'radius_meters' => 100,
                'max_gps_accuracy_meters' => 150,
                'liveness_threshold' => 0.85,
                'session_duration_minutes' => 30,
                'max_liveness_failures' => 3,
                'liveness_lock_minutes' => 15,
                'admin_whatsapp_targets' => '081234567890',
                'is_active' => true,
            ]
        );

        $divisionsData = [
            [
                'code' => 'PREP',
                'name' => 'Persiapan Bahan',
                'description' => 'Sortasi, pencucian, dan penyiapan bahan baku harian.',
                'daily_rate' => 110000,
                'full_attendance_bonus' => 50000,
                'late_penalty_amount' => 10000,
                'late_penalty_type' => 'flat',
            ],
            [
                'code' => 'COOK',
                'name' => 'Pengolahan / Masak',
                'description' => 'Pengolahan makanan utama dan kontrol kualitas rasa serta suhu.',
                'daily_rate' => 125000,
                'full_attendance_bonus' => 60000,
                'late_penalty_amount' => 15000,
                'late_penalty_type' => 'flat',
            ],
            [
                'code' => 'PORT',
                'name' => 'Pemorsian',
                'description' => 'Penimbangan, pemorsian, dan pengemasan paket gizi.',
                'daily_rate' => 105000,
                'full_attendance_bonus' => 50000,
                'late_penalty_amount' => 10000,
                'late_penalty_type' => 'flat',
            ],
            [
                'code' => 'DIST',
                'name' => 'Distribusi',
                'description' => 'Pengantaran paket makanan ke sekolah dan titik penerima manfaat.',
                'daily_rate' => 115000,
                'full_attendance_bonus' => 50000,
                'late_penalty_amount' => 10000,
                'late_penalty_type' => 'flat',
            ],
            [
                'code' => 'SANI',
                'name' => 'Kebersihan & Sanitasi',
                'description' => 'Pembersihan dapur, alat makan, limbah organik, dan sterilisasi.',
                'daily_rate' => 100000,
                'full_attendance_bonus' => 40000,
                'late_penalty_amount' => 10000,
                'late_penalty_type' => 'flat',
            ],
        ];

        $divisions = [];
        foreach ($divisionsData as $item) {
            $divisions[$item['code']] = Division::query()->updateOrCreate(
                ['code' => $item['code']],
                $item + ['is_active' => true]
            );
        }

        // Super Admin / Koordinator SPPG
        User::query()->updateOrCreate(
            ['email' => 'admin@sppg-curug.id'],
            [
                'name' => 'Koordinator SPPG Curug 2',
                'nik' => '3603170101850001',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'division_id' => null,
                'is_backup_pj' => false,
                'is_backup_active' => false,
                'is_active' => true,
            ]
        );

        // PJ Utama & PJ Cadangan
        $pjAccounts = [
            ['email' => 'pj.prep@sppg-curug.id', 'name' => 'Hendra Wijaya', 'nik' => '3603170204900002', 'phone' => '081290001101', 'code' => 'PREP', 'backup' => false, 'backup_active' => false],
            ['email' => 'pj.prep.cadangan@sppg-curug.id', 'name' => 'Rina Kartika', 'nik' => '3603175206920003', 'phone' => '081290001102', 'code' => 'PREP', 'backup' => true, 'backup_active' => false],
            ['email' => 'pj.cook@sppg-curug.id', 'name' => 'Budi Santoso', 'nik' => '3603171108880004', 'phone' => '081290001103', 'code' => 'COOK', 'backup' => false, 'backup_active' => false],
            ['email' => 'pj.port@sppg-curug.id', 'name' => 'Siti Aminah', 'nik' => '3603174403930005', 'phone' => '081290001104', 'code' => 'PORT', 'backup' => false, 'backup_active' => false],
            ['email' => 'pj.dist@sppg-curug.id', 'name' => 'Agus Setiawan', 'nik' => '3603171509890006', 'phone' => '081290001105', 'code' => 'DIST', 'backup' => false, 'backup_active' => false],
            ['email' => 'pj.sani@sppg-curug.id', 'name' => 'Dewi Lestari', 'nik' => '3603176001940007', 'phone' => '081290001106', 'code' => 'SANI', 'backup' => false, 'backup_active' => false],
        ];

        foreach ($pjAccounts as $pj) {
            User::query()->updateOrCreate(
                ['email' => $pj['email']],
                [
                    'name' => $pj['name'],
                    'nik' => $pj['nik'],
                    'phone' => $pj['phone'],
                    'password' => Hash::make('password'),
                    'role' => User::ROLE_PJ,
                    'division_id' => $divisions[$pj['code']]->id,
                    'is_backup_pj' => $pj['backup'],
                    'is_backup_active' => $pj['backup_active'],
                    'is_active' => true,
                ]
            );
        }

        // Master Shifts
        $shiftsData = [
            ['code' => 'SHIFT-PAGI', 'name' => 'Shift Pagi (Masak & Persiapan)', 'start_time' => '05:00:00', 'end_time' => '12:00:00', 'late_tolerance_minutes' => 15, 'attendance_deadline_minutes' => 60],
            ['code' => 'SHIFT-SIANG', 'name' => 'Shift Siang (Pemorsian & Distribusi)', 'start_time' => '09:00:00', 'end_time' => '16:00:00', 'late_tolerance_minutes' => 15, 'attendance_deadline_minutes' => 60],
            ['code' => 'SHIFT-SORE', 'name' => 'Shift Sore (Sanitasi & Stok)', 'start_time' => '13:00:00', 'end_time' => '20:00:00', 'late_tolerance_minutes' => 15, 'attendance_deadline_minutes' => 60],
        ];

        foreach ($shiftsData as $shift) {
            Shift::query()->updateOrCreate(
                ['code' => $shift['code']],
                $shift + ['is_active' => true]
            );
        }

        // Relawan per divisi
        $membersByDivision = [
            'PREP' => [
                ['nik' => '3603170101950101', 'full_name' => 'Ahmad Fauzi', 'position' => 'Sortasi Sayur', 'phone' => '085610010101'],
                ['nik' => '3603174102960102', 'full_name' => 'Nadia Rahmawati', 'position' => 'Pencucian Bahan', 'phone' => '085610010102'],
                ['nik' => '3603170303940103', 'full_name' => 'Dedi Kurniawan', 'position' => 'Potong & Timbang', 'phone' => '085610010103'],
                ['nik' => '3603174504970104', 'full_name' => 'Fitri Handayani', 'position' => 'Penyiapan Bumbu', 'phone' => '085610010104'],
            ],
            'COOK' => [
                ['nik' => '3603170605870201', 'full_name' => 'Slamet Riyadi', 'position' => 'Juru Masak Utama', 'phone' => '085610020201', 'custom_rate' => 140000],
                ['nik' => '3603174806910202', 'full_name' => 'Yanti Susanti', 'position' => 'Juru Masak Lauk', 'phone' => '085610020202'],
                ['nik' => '3603171007930203', 'full_name' => 'Rizky Pratama', 'position' => 'Asisten Masak', 'phone' => '085610020203'],
                ['nik' => '3603175208950204', 'full_name' => 'Laila Nuraini', 'position' => 'Pengolahan Sayur', 'phone' => '085610020204'],
            ],
            'PORT' => [
                ['nik' => '3603175509960301', 'full_name' => 'Putri Wulandari', 'position' => 'Pemorsian Ompreng', 'phone' => '085610030301'],
                ['nik' => '3603175710980302', 'full_name' => 'Mega Puspita', 'position' => 'Kontrol Porsi', 'phone' => '085610030302'],
                ['nik' => '3603171911920303', 'full_name' => 'Andi Saputra', 'position' => 'Packing & Segel', 'phone' => '085610030303'],
                ['nik' => '3603176112970304', 'full_name' => 'Salsaabila Azzahra', 'position' => 'Pelabelan Batch', 'phone' => '085610030304'],
            ],
            'DIST' => [
                ['nik' => '3603170201900401', 'full_name' => 'Wahyu Hidayat', 'position' => 'Driver Logistik', 'phone' => '085610040401', 'custom_rate' => 130000],
                ['nik' => '3603170402930402', 'full_name' => 'Fajar Nugroho', 'position' => 'Kurir Pengantaran', 'phone' => '085610040402'],
                ['nik' => '3603170803950403', 'full_name' => 'Galih Permana', 'position' => 'Helper Muat', 'phone' => '085610040403'],
                ['nik' => '3603171204960404', 'full_name' => 'Ilham Ramadhan', 'position' => 'Kurir Pengantaran', 'phone' => '085610040404'],
            ],
            'SANI' => [
                ['nik' => '3603171405890501', 'full_name' => 'Mulyadi', 'position' => 'Sanitasi Dapur', 'phone' => '085610050501'],
                ['nik' => '3603175606920502', 'full_name' => 'Sumiati', 'position' => 'Cuci Alat Makan', 'phone' => '085610050502'],
                ['nik' => '3603171807940503', 'full_name' => 'Taufik Hidayat', 'position' => 'Pengelolaan Limbah', 'phone' => '085610050503'],
                ['nik' => '3603176008960504', 'full_name' => 'Ratna Sari', 'position' => 'Sterilisasi Ompreng', 'phone' => '085610050504'],
            ],
        ];

        foreach ($membersByDivision as $code => $members) {
            foreach ($members as $member) {
                Member::query()->updateOrCreate(
                    ['nik' => $member['nik']],
                    [
                        'division_id' => $divisions[$code]->id,
                        'full_name' => $member['full_name'],
                        'position' => $member['position'],
                        'phone' => $member['phone'],
                        'custom_rate' => $member['custom_rate'] ?? null,
                        'status' => Member::STATUS_ACTIVE,
                        'joined_at' => now()->subMonths(2)->toDateString(),
                    ]
                );
            }
        }
    }
}
