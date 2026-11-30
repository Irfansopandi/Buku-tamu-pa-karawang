<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Visitor;
use App\Models\Visit;
use App\Models\VisitMember;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class DummyVisitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('=== Memulai Seeding Data Dummy Kunjungan SIBUTAL ===');

        // 1. Bersihkan data dummy kunjungan sebelumnya agar ID dan sequence selalu konsisten
        $this->command->info('Membersihkan data kunjungan lama...');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        VisitMember::truncate();
        Visit::truncate();
        Visitor::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 2. Pastikan Layanan Standar Pengadilan Agama Tersedia
        $services = Service::where('is_active', true)->get();
        if ($services->isEmpty()) {
            $defaultServices = [
                ['name' => 'Pihak', 'is_active' => true, 'sort_order' => 1],
                ['name' => 'Saksi', 'is_active' => true, 'sort_order' => 2],
                ['name' => 'Kuasa Hukum', 'is_active' => true, 'sort_order' => 3],
                ['name' => 'Tamu', 'is_active' => true, 'sort_order' => 4],
            ];
            foreach ($defaultServices as $ds) {
                Service::firstOrCreate(['name' => $ds['name']], $ds);
            }
            $services = Service::where('is_active', true)->get();
        }

        $serviceIds = $services->pluck('id')->toArray();

        // 3. Dataset Nama Khas Indonesia
        $firstNames = [
            'Ahmad', 'Budi', 'Siti', 'Dewi', 'Rizky', 'Nurul', 'Hendro', 'Tri', 'Eko', 'Ratna',
            'Bambang', 'Sri', 'Agus', 'Indah', 'Fajar', 'Rina', 'Dedi', 'Yulia', 'Bayu', 'Maya',
            'Hendra', 'Putri', 'Adi', 'Fitri', 'Gunawan', 'Lestari', 'Joko', 'Nita', 'Arif', 'Dian',
            'Bagas', 'Mega', 'Ilham', 'Anisa', 'Reza', 'Wulan', 'Dimas', 'Citra', 'Rudi', 'Tari',
            'Wahyu', 'Suryani', 'Hadi', 'Kusuma', 'Aulia', 'Farhan', 'Ratih', 'Doni', 'Kartika', 'Syahrul'
        ];

        $lastNames = [
            'Santoso', 'Rahmawati', 'Fauzi', 'Lestari', 'Pratama', 'Hidayah', 'Wibowo', 'Wahyuni',
            'Prasetyo', 'Sari', 'Pamungkas', 'Mulyani', 'Setiawan', 'Permata', 'Hidayat', 'Anggraini',
            'Kurniawan', 'Rahma', 'Nugroho', 'Safitri', 'Saputra', 'Utami', 'Wicaksono', 'Handayani',
            'Widya', 'Susilo', 'Kusumawati', 'Rahman', 'Sastro', 'Aditya', 'Puspita', 'Maulana',
            'Fahlevi', 'Guritno', 'Anggara', 'Kirana', 'Hartono', 'Kartika', 'Subekti', 'Kusumo'
        ];

        $memberPool = [
            'Siti Aminah', 'Rudi Hartono', 'Putri Ayu', 'Agus Supriatna', 'Dewi Sartika',
            'Hendra Kurnia', 'Sri Wahyuni', 'Asep Saepuloh', 'Dede Koswara', 'Neng Hasanah',
            'Iwan Setiawan', 'Ujang Komarudin', 'Eneng Rohayati', 'Cecep Supriadi', 'Maman Suratman',
            'Yaya Sunarya', 'Imas Masitoh', 'Kokom Komalasari', 'Tatang Sutisna', 'Endang Suhendar'
        ];

        // 4. Buat 80 Master Data Pengunjung (Visitors)
        $this->command->info('Membuat 80 data master pengunjung (Visitors)...');
        $createdVisitors = [];
        for ($i = 1; $i <= 80; $i++) {
            $fName = $firstNames[array_rand($firstNames)];
            $lName = $lastNames[array_rand($lastNames)];
            $fullName = $fName . ' ' . $lName;
            
            // Format NIK: Kode Karawang (3215) + 12 digit acak
            $nik = '3215' . str_pad((string) mt_rand(100000000000, 999999999999), 12, '0', STR_PAD_LEFT);
            $phone = '08' . mt_rand(11, 59) . mt_rand(1000000, 9999999);
            $email = strtolower($fName . '.' . $lName . $i . '@gmail.com');
            $vCode = 'PA' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);

            $createdVisitors[] = Visitor::create([
                'visitor_code' => $vCode,
                'full_name' => $fullName,
                'nik' => $nik,
                'phone' => $phone,
                'email' => $email,
            ]);
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = Carbon::today('Asia/Jakarta');

        // Generator Nomor Tiket yang dijamin 100% Unik per Tanggal (PAK-YYMMDD-XXX)
        $dailyCounters = [];
        $generateVisitNumber = function (Carbon $date) use (&$dailyCounters): string {
            $dateStr = $date->format('ymd');
            $dailyCounters[$dateStr] = ($dailyCounters[$dateStr] ?? 0) + 1;
            return 'PAK-' . $dateStr . '-' . str_pad((string) $dailyCounters[$dateStr], 3, '0', STR_PAD_LEFT);
        };

        // 5. SEED HISTORIS BULANAN (11 bulan ke belakang)
        // Memastikan Grafik Bulanan (3 Bulan, 6 Bulan, 1 Tahun) tampil penuh, indah, dan realistis
        $this->command->info('Membuat data historis 11 bulan ke belakang (Selesai, Terlewat, & Batal)...');
        for ($m = 11; $m >= 1; $m--) {
            // Gunakan subMonthsNoOverflow agar tidak ada tanggal meluap antar bulan
            $monthTarget = (clone $today)->startOfMonth()->subMonthsNoOverflow($m);
            $daysInMonth = $monthTarget->daysInMonth;
            
            // Variasi jumlah kunjungan per bulan (25 - 45 tiket selesai)
            $visitsInMonth = mt_rand(25, 45);

            for ($k = 0; $k < $visitsInMonth; $k++) {
                $day = mt_rand(1, $daysInMonth);
                $visitDate = (clone $monthTarget)->day($day);
                
                // Prioritaskan hari kerja (Senin - Jumat)
                if ($visitDate->isWeekend()) {
                    $visitDate->subDays($visitDate->dayOfWeek == 6 ? 1 : 2);
                }

                $hour = mt_rand(8, 14);
                $minute = mt_rand(0, 59);
                $checkInAt = (clone $visitDate)->setTime($hour, $minute, 0);
                $completedAt = (clone $checkInAt)->addMinutes(mt_rand(25, 75));

                $visitor = $createdVisitors[array_rand($createdVisitors)];
                $serviceId = $serviceIds[array_rand($serviceIds)];
                $visitNumber = $generateVisitNumber($visitDate);
                $rawToken = Str::random(40);

                $visit = Visit::create([
                    'visitor_id' => $visitor->id,
                    'service_id' => $serviceId,
                    'visit_number' => $visitNumber,
                    'qr_token_hash' => hash('sha256', $rawToken),
                    'visit_date' => $visitDate->format('Y-m-d'),
                    'status' => 'completed',
                    'checked_in_at' => $checkInAt,
                    'completed_at' => $completedAt,
                    'notes' => 'Pelayanan selesai di loket.',
                    'created_at' => (clone $checkInAt)->subMinutes(mt_rand(15, 60)),
                    'updated_at' => $completedAt,
                ]);

                // ~40% kunjungan membawa anggota rombongan (1 - 3 orang)
                if (mt_rand(1, 10) <= 4) {
                    $mCount = mt_rand(1, 3);
                    for ($mi = 0; $mi < $mCount; $mi++) {
                        VisitMember::create([
                            'visit_id' => $visit->id,
                            'name' => $memberPool[array_rand($memberPool)],
                        ]);
                    }
                }
            }

            // Tambahkan 3 - 5 Kunjungan TERLEWAT di tiap bulan historis
            // (status: pending, tanggal kunjungan di masa lampau, tidak pernah check in)
            $missedInMonth = mt_rand(3, 5);
            for ($km = 0; $km < $missedInMonth; $km++) {
                $day = mt_rand(1, $daysInMonth);
                $visitDate = (clone $monthTarget)->day($day);
                if ($visitDate->isWeekend()) {
                    $visitDate->subDays($visitDate->dayOfWeek == 6 ? 1 : 2);
                }

                $visitor = $createdVisitors[array_rand($createdVisitors)];
                $serviceId = $serviceIds[array_rand($serviceIds)];
                $visitNumber = $generateVisitNumber($visitDate);
                $rawToken = Str::random(40);
                $createdAt = (clone $visitDate)->setTime(mt_rand(7, 10), mt_rand(0, 59), 0);

                $missedVisit = Visit::create([
                    'visitor_id' => $visitor->id,
                    'service_id' => $serviceId,
                    'visit_number' => $visitNumber,
                    'qr_token_hash' => hash('sha256', $rawToken),
                    'visit_date' => $visitDate->format('Y-m-d'),
                    'status' => 'pending', // Pending di tanggal lampau = TERLEWAT
                    'checked_in_at' => null,
                    'completed_at' => null,
                    'notes' => 'Tamu tidak hadir pada tanggal kunjungan (Terlewat).',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                if (mt_rand(1, 10) <= 3) {
                    VisitMember::create([
                        'visit_id' => $missedVisit->id,
                        'name' => $memberPool[array_rand($memberPool)],
                    ]);
                }
            }

            // Tambahkan 1 - 2 Kunjungan DIBATALKAN (Cancelled)
            $cancelledInMonth = mt_rand(1, 2);
            for ($kc = 0; $kc < $cancelledInMonth; $kc++) {
                $day = mt_rand(1, $daysInMonth);
                $visitDate = (clone $monthTarget)->day($day);

                $visitor = $createdVisitors[array_rand($createdVisitors)];
                $serviceId = $serviceIds[array_rand($serviceIds)];
                $visitNumber = $generateVisitNumber($visitDate);
                $rawToken = Str::random(40);
                $createdAt = (clone $visitDate)->setTime(mt_rand(7, 11), mt_rand(0, 59), 0);

                Visit::create([
                    'visitor_id' => $visitor->id,
                    'service_id' => $serviceId,
                    'visit_number' => $visitNumber,
                    'qr_token_hash' => hash('sha256', $rawToken),
                    'visit_date' => $visitDate->format('Y-m-d'),
                    'status' => 'cancelled',
                    'checked_in_at' => null,
                    'completed_at' => null,
                    'notes' => 'Dibatalkan oleh pemohon.',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }

        // 6. SEED KUNJUNGAN HARIAN (30 hari terakhir s.d. kemarin)
        // Memastikan Grafik Harian (7 Hari & 30 Hari) dan Filter Terlewat memiliki data riil
        $this->command->info('Membuat data 30 hari terakhir (termasuk status Terlewat harian)...');
        for ($d = 30; $d >= 1; $d--) {
            $dayTarget = (clone $today)->subDays($d);
            
            // Hari kerja: 8 - 18 tiket selesai. Akhir pekan: 0 - 2 tiket selesai
            $isWeekend = $dayTarget->isWeekend();
            $visitsOnDay = $isWeekend ? mt_rand(0, 2) : mt_rand(8, 18);

            for ($k = 0; $k < $visitsOnDay; $k++) {
                $hour = mt_rand(8, 14);
                $minute = mt_rand(0, 59);
                $checkInAt = (clone $dayTarget)->setTime($hour, $minute, 0);
                $completedAt = (clone $checkInAt)->addMinutes(mt_rand(20, 60));

                $visitor = $createdVisitors[array_rand($createdVisitors)];
                $serviceId = $serviceIds[array_rand($serviceIds)];
                $visitNumber = $generateVisitNumber($dayTarget);
                $rawToken = Str::random(40);

                $visit = Visit::create([
                    'visitor_id' => $visitor->id,
                    'service_id' => $serviceId,
                    'visit_number' => $visitNumber,
                    'qr_token_hash' => hash('sha256', $rawToken),
                    'visit_date' => $dayTarget->format('Y-m-d'),
                    'status' => 'completed',
                    'checked_in_at' => $checkInAt,
                    'completed_at' => $completedAt,
                    'notes' => 'Kunjungan telah selesai dilayani.',
                    'created_at' => (clone $checkInAt)->subMinutes(mt_rand(10, 45)),
                    'updated_at' => $completedAt,
                ]);

                if (mt_rand(1, 10) <= 4) {
                    $mCount = mt_rand(1, 3);
                    for ($mi = 0; $mi < $mCount; $mi++) {
                        VisitMember::create([
                            'visit_id' => $visit->id,
                            'name' => $memberPool[array_rand($memberPool)],
                        ]);
                    }
                }
            }

            // KUNJUNGAN TERLEWAT HARIAN:
            // Tambahkan 1 - 3 kunjungan terlewat setiap hari kerja (dan kadang di akhir pekan)
            // Memastikan jika admin mengecek hari kemarin (H-1), H-2, H-3 atau filter "Terlewat", selalu ada data!
            $missedDailyCount = $isWeekend ? (mt_rand(0, 1)) : mt_rand(1, 3);
            for ($md = 0; $md < $missedDailyCount; $md++) {
                $visitor = $createdVisitors[array_rand($createdVisitors)];
                $serviceId = $serviceIds[array_rand($serviceIds)];
                $visitNumber = $generateVisitNumber($dayTarget);
                $rawToken = Str::random(40);
                $createdAt = (clone $dayTarget)->setTime(mt_rand(7, 10), mt_rand(0, 59), 0);

                $missedVisit = Visit::create([
                    'visitor_id' => $visitor->id,
                    'service_id' => $serviceId,
                    'visit_number' => $visitNumber,
                    'qr_token_hash' => hash('sha256', $rawToken),
                    'visit_date' => $dayTarget->format('Y-m-d'),
                    'status' => 'pending', // Pending di masa lalu = Terlewat
                    'checked_in_at' => null,
                    'completed_at' => null,
                    'notes' => 'Tamu tidak hadir pada jadwal yang telah ditentukan (Terlewat).',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                // Tambahkan anggota untuk variasi jumlah orang terlewat
                if (mt_rand(1, 10) <= 4) {
                    VisitMember::create([
                        'visit_id' => $missedVisit->id,
                        'name' => $memberPool[array_rand($memberPool)],
                    ]);
                }
            }
        }

        // 7. SEED OPERASIONAL HARI INI (TODAY)
        $this->command->info('Membuat data operasional kunjungan hari ini (Today)...');

        // a. 15 Kunjungan SUDAH SCAN / CHECK-IN HARI INI
        // Mengisi counter "Scan Hari Ini" & 10 baris tabel "Daftar Terakhir Di-Scan"
        $todayCompletedTimes = [
            '08:10', '08:25', '08:45', '09:05', '09:20', 
            '09:40', '10:05', '10:25', '10:50', '11:15', 
            '11:40', '13:05', '13:30', '14:00', '14:35'
        ];

        foreach ($todayCompletedTimes as $idx => $timeStr) {
            [$h, $m] = explode(':', $timeStr);
            $checkInAt = (clone $today)->setTime((int)$h, (int)$m, 0);
            $completedAt = (clone $checkInAt)->addMinutes(mt_rand(25, 50));

            $visitor = $createdVisitors[$idx % count($createdVisitors)];
            $serviceId = $serviceIds[array_rand($serviceIds)];
            $visitNumber = $generateVisitNumber($today);
            $rawToken = Str::random(40);

            $visit = Visit::create([
                'visitor_id' => $visitor->id,
                'service_id' => $serviceId,
                'visit_number' => $visitNumber,
                'qr_token_hash' => hash('sha256', $rawToken),
                'visit_date' => $today->format('Y-m-d'),
                'status' => 'completed',
                'checked_in_at' => $checkInAt,
                'completed_at' => $completedAt,
                'notes' => 'Telah dipindai oleh petugas loket pelayanan.',
                'created_at' => (clone $checkInAt)->subMinutes(mt_rand(15, 60)),
                'updated_at' => $completedAt,
            ]);

            // Tambahkan rombongan untuk variasi tiket vs orang
            if ($idx % 2 === 0) {
                $mCount = ($idx % 4 === 0) ? 2 : 1;
                for ($mi = 0; $mi < $mCount; $mi++) {
                    VisitMember::create([
                        'visit_id' => $visit->id,
                        'name' => $memberPool[($idx + $mi) % count($memberPool)],
                    ]);
                }
            }
        }

        // b. 10 Kunjungan MENUNGGU SCAN / STATUS PENDING HARI INI
        // Mengisi counter "Kunjungan Aktif" & 10 baris tabel "Daftar Menunggu Di-Scan"
        for ($p = 0; $p < 10; $p++) {
            $visitor = $createdVisitors[($p + 20) % count($createdVisitors)];
            $serviceId = $serviceIds[array_rand($serviceIds)];
            $visitNumber = $generateVisitNumber($today);
            $rawToken = Str::random(40);
            $createdAt = (clone $today)->setTime(mt_rand(7, 11), mt_rand(0, 59), 0);

            $visit = Visit::create([
                'visitor_id' => $visitor->id,
                'service_id' => $serviceId,
                'visit_number' => $visitNumber,
                'qr_token_hash' => hash('sha256', $rawToken),
                'visit_date' => $today->format('Y-m-d'),
                'status' => 'pending',
                'checked_in_at' => null,
                'completed_at' => null,
                'notes' => null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($p % 2 === 1) {
                VisitMember::create([
                    'visit_id' => $visit->id,
                    'name' => $memberPool[$p % count($memberPool)],
                ]);
            }
        }

        // 8. SEED KUNJUNGAN JADWAL MENDATANG (BESOK & LUSA)
        $this->command->info('Membuat data jadwal kunjungan masa depan (H+1 & H+2)...');
        for ($f = 1; $f <= 2; $f++) {
            $futureDate = (clone $today)->addDays($f);
            for ($k = 0; $k < 5; $k++) {
                $visitor = $createdVisitors[($k + 40) % count($createdVisitors)];
                $serviceId = $serviceIds[array_rand($serviceIds)];
                $visitNumber = $generateVisitNumber($futureDate);
                $rawToken = Str::random(40);

                Visit::create([
                    'visitor_id' => $visitor->id,
                    'service_id' => $serviceId,
                    'visit_number' => $visitNumber,
                    'qr_token_hash' => hash('sha256', $rawToken),
                    'visit_date' => $futureDate->format('Y-m-d'),
                    'status' => 'pending',
                    'checked_in_at' => null,
                    'completed_at' => null,
                    'notes' => 'Pendaftaran online untuk kunjungan terjadwal.',
                    'created_at' => (clone $today)->setTime(8, mt_rand(10, 50), 0),
                    'updated_at' => (clone $today)->setTime(8, mt_rand(10, 50), 0),
                ]);
            }
        }

        $totalVisits = Visit::count();
        $totalMembers = VisitMember::count();
        $totalVisitors = Visitor::count();
        $totalCompleted = Visit::where('status', 'completed')->count();
        $totalMissed = Visit::where('status', 'pending')->whereDate('visit_date', '<', $today)->count();
        $totalPendingToday = Visit::where('status', 'pending')->whereDate('visit_date', '>=', $today)->count();
        $totalCancelled = Visit::where('status', 'cancelled')->count();

        $this->command->info('----------------------------------------------------');
        $this->command->info("SUCCESS! Data Dummy Demo Berhasil Diperbarui:");
        $this->command->info("- Total Pengunjung (Visitors) : {$totalVisitors} orang");
        $this->command->info("- Total Kunjungan (Visits)    : {$totalVisits} tiket");
        $this->command->info("  * Selesai (Completed)       : {$totalCompleted} tiket");
        $this->command->info("  * Terlewat (Missed)         : {$totalMissed} tiket");
        $this->command->info("  * Menunggu / Aktif          : {$totalPendingToday} tiket");
        $this->command->info("  * Dibatalkan (Cancelled)    : {$totalCancelled} tiket");
        $this->command->info("- Total Anggota Rombongan     : {$totalMembers} orang");
        $this->command->info("Filter 'Terlewat' & badge merah kini telah memiliki data lengkap!");
        $this->command->info('----------------------------------------------------');
    }
}
