<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Event;
use App\Models\Registration;
use App\Models\InquirySubmission;
use App\Models\FeedbackSubmission;
use Carbon\Carbon;

class BenarBenarPodcastBekasiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Membuat 50 data pendaftar lengkap dengan pengisian Form Inquiry & Feedback Hub.
     */
    public function run(): void
    {
        // 1. Dapatkan Event Benar-Benar Podcast Live Bekasi (ID: 27 atau via slug)
        $event = Event::withoutGlobalScopes()
            ->where('slug', 'benar-benar-podcast-live-bekasi')
            ->orWhere('id', 27)
            ->first();

        if (!$event) {
            $this->command->error('Event "benar-benar-podcast-live-bekasi" (ID: 27) tidak ditemukan!');
            return;
        }

        $organizerId = $event->organizer_id ?? 4;
        $inquiryFormId = $event->inquiry_form_id ?? 4;
        $feedbackFormId = $event->feedback_form_id ?? 4;

        $this->command->info("Memulai seeding 50 peserta untuk event: {$event->name} (ID: {$event->id})...");

        // Kumpulan data realistis pendaftar
        $firstNamesMale = [
            'Rizky', 'Fajar', 'Bagas', 'Dimas', 'Aditya', 'Muhammad', 'Iqbal', 'Farhan', 
            'Gilang', 'Bayu', 'Ilham', 'Aldi', 'Reza', 'Arif', 'Hafizh', 'Yusuf', 
            'Kevin', 'Daffa', 'Zaki', 'Putra', 'Satria', 'Rangga', 'Alvin', 'Danu', 'Fikri'
        ];

        $firstNamesFemale = [
            'Siti', 'Nabila', 'Putri', 'Alya', 'Salma', 'Dinda', 'Zahra', 'Rani', 
            'Anisa', 'Tiara', 'Syifa', 'Amalia', 'Clarissa', 'Intan', 'Melani', 
            'Nadya', 'Fadhilah', 'Devi', 'Tasya', 'Hana', 'Maya', 'Ayu', 'Riska', 'Vina', 'Winda'
        ];

        $lastNames = [
            'Pratama', 'Saputra', 'Ramadhan', 'Wijaya', 'Hidayat', 'Kurniawan', 'Nugroho', 
            'Santoso', 'Utomo', 'Siregar', 'Lestari', 'Wulandari', 'Kusuma', 'Maulana', 
            'Firmansyah', 'Nasution', 'Permana', 'Setiawan', 'Rahmawati', 'Anggraini'
        ];

        $jobs = [
            'students' => 'Pelajar',
            'university-students' => 'Mahasiswa',
            'fresh-graduates' => 'Fresh Graduate',
            'freelancers' => 'Freelancer',
            'private-employees' => 'Pegawai Swasta',
            'civil-servants' => 'ASN / PNS',
            'entrepreneurs' => 'Wirausaha / Business Owner'
        ];

        $institutions = [
            'Universitas Indonesia', 'Institut Teknologi Bandung', 'Universitas Padjadjaran',
            'Universitas Gadjah Mada', 'Universitas Diponegoro', 'Universitas Brawijaya',
            'Universitas Bina Nusantara (Binus)', 'Universitas Gunadarma Bekasi',
            'Universitas Islam 45 Bekasi (Unisma)', 'President University Cikarang',
            'SMA Negeri 1 Kota Bekasi', 'SMA Negeri 2 Kota Bekasi', 'SMK Negeri 1 Kota Bekasi',
            'Komunitas Pemuda Anti-Korupsi', 'Bekasi Youth Movement', 'Gen Z Bicara Positif',
            'PT Telkom Indonesia', 'Bank Central Asia (BCA)', 'PT Astra International'
        ];

        $sources = ['instagram', 'tiktok', 'teman-rekan', 'whatsapp', 'x_twitter'];

        // Opsi Jawaban Feedback Form 4
        $q1Options = [
            'Takut dihakimi',
            'Takut berdampak pada pekerjaan/pendidikan',
            'Merasa suara tidak didengar',
            'Tidak tahu harus bicara ke mana',
            'Tidak peduli',
            'Lainnya'
        ];

        $q2Options = [
            'Menegur langsung',
            'Berdiskusi dengan teman',
            'Menulis di media sosial',
            'Melaporkan kepada pihak terkait',
            'Memilih diam'
        ];

        $q3Options = [
            'Berani bersuara',
            'Bersikap jujur',
            'Menolak ajakan yang salah',
            'Tetap benar meski sendirian'
        ];

        $q4Options = [
            'Berani Bersuara',
            'Jujur',
            'Peduli',
            'Bertanggung Jawab'
        ];

        $count = 50;

        for ($i = 1; $i <= $count; $i++) {
            $isMale = (rand(1, 100) <= 50);
            $gender = $isMale ? 'male' : 'female';
            $firstName = $isMale ? $firstNamesMale[array_rand($firstNamesMale)] : $firstNamesFemale[array_rand($firstNamesFemale)];
            $lastName = $lastNames[array_rand($lastNames)];
            $fullName = "{$firstName} {$lastName}";

            // Pola format email yang natural dan beragam (seperti pendaftar asli)
            $f = strtolower($firstName);
            $l = strtolower($lastName);
            $birthYear = rand(1994, 2008);
            $twoDigitsYear = substr((string)$birthYear, -2);
            $randomDigits = rand(12, 987);

            $emailFormats = [
                "{$f}.{$l}",                       // contoh: rizky.pratama
                "{$f}_{$l}",                       // contoh: rizky_pratama
                "{$f}{$l}",                        // contoh: rizkypratama
                "{$f}.{$l}{$twoDigitsYear}",       // contoh: rizky.pratama03
                "{$f}{$twoDigitsYear}",            // contoh: rizky02
                "{$f}{$birthYear}",                // contoh: rizky2001
                "{$f}_{$l}{$twoDigitsYear}",       // contoh: rizky_pratama99
                substr($f, 0, 1) . "{$l}",         // contoh: rpratama
                substr($f, 0, 1) . ".{$l}",        // contoh: r.pratama
                "{$f}." . substr($l, 0, 1),        // contoh: rizky.p
                "{$f}{$randomDigits}",             // contoh: rizky382
                "{$f}.{$l}.{$randomDigits}",       // contoh: rizky.pratama.77
            ];

            // Domain email realistis (mayoritas Gmail, diikuti Yahoo, Outlook, iCloud, dan email kampus)
            $emailDomains = [
                'gmail.com', 'gmail.com', 'gmail.com', 'gmail.com', 'gmail.com',
                'yahoo.com', 'yahoo.co.id',
                'outlook.com', 'icloud.com',
                'ui.ac.id', 'itb.ac.id', 'binus.ac.id', 'unisma.ac.id'
            ];

            $chosenFormat = $emailFormats[array_rand($emailFormats)];
            $chosenDomain = $emailDomains[array_rand($emailDomains)];
            $emailCandidate = "{$chosenFormat}@{$chosenDomain}";

            // Garansi email tetap unik jika kebetulan sudah pernah terdaftar
            $email = $emailCandidate;
            $counter = 1;
            while (Registration::withoutGlobalScopes()->where('email', $email)->exists()) {
                $email = str_replace('@', "{$counter}@", $emailCandidate);
                $counter++;
            }

            $phonePrefixes = ['0812', '0813', '0821', '0856', '0857', '0878', '0881', '0896'];
            $phone = $phonePrefixes[array_rand($phonePrefixes)] . rand(10000000, 99999999);

            $age = rand(17, 32);
            $jobKey = array_rand($jobs);
            $institution = $institutions[array_rand($institutions)];
            $source = $sources[array_rand($sources)];

            // Tanggal pendaftaran acak beberapa hari sebelum hari-H
            $createdAt = Carbon::parse('2026-10-25 09:00:00')->addDays(rand(0, 12))->addHours(rand(0, 23))->addMinutes(rand(0, 59));

            // Data kuesioner inquiry
            $inquiryData = [
                'tipe_instansi' => '',
                'jenis_kelamin' => $gender,
                'usia' => (string) $age,
                'pekerjaan' => $jobKey,
                'asal_instansi_kampus_komunitas_opsional' => $institution,
                'dari_mana_mengetahui_acara_ini' => $source,
                'saya_bersedia_didokumentasikan_dalam_bentuk_foto_maupun_vide' => '1',
                'saya_telah_membaca_dan_menyetujui_syarat_ketentuan_serta_keb' => '1',
            ];

            // 1. Simpan Pendaftaran (registrations)
            $registration = Registration::withoutGlobalScopes()->create([
                'organizer_id' => $organizerId,
                'event_id' => $event->id,
                'uuid' => (string) Str::uuid(),
                'name' => $fullName,
                'email' => $email,
                'phone_number' => $phone,
                'attendance_type' => 'offline',
                'ticket_tier_id' => null,
                'total_price' => 0.00,
                'payment_status' => 'paid',
                'status' => 'confirmed',
                'reconfirmation_status' => 'unconfirmed',
                'data' => $inquiryData,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            // 2. Simpan Jawaban Inquiry Form (inquiry_submissions)
            if ($inquiryFormId) {
                InquirySubmission::withoutGlobalScopes()->create([
                    'organizer_id' => $organizerId,
                    'registration_id' => $registration->id,
                    'inquiry_form_id' => $inquiryFormId,
                    'data' => $inquiryData,
                    'status' => 'approved',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            // 3. Simpan Jawaban Feedback Hub (feedback_submissions)
            // Diisi beberapa menit/jam setelah pendaftaran berhasil
            $feedbackCreatedAt = (clone $createdAt)->addMinutes(rand(3, 45));

            $feedbackData = [
                'menurutmu_apa_yang_paling_sering_membuat_anak_muda_memilih_diam' => $q1Options[array_rand($q1Options)],
                'kalau_melihat_sesuatu_yang_menurutmu_tidak_benar_apa_yang_biasanya_kamu_lakukan' => $q2Options[array_rand($q2Options)],
                'menurutmu_mana_yang_lebih_sulit_dilakukan' => $q3Options[array_rand($q3Options)],
                'kalau_harus_memilih_satu_nilai_untuk_indonesia_yang_lebih_baik_kamu_pilih_yang_mana' => $q4Options[array_rand($q4Options)],
            ];

            FeedbackSubmission::withoutGlobalScopes()->create([
                'organizer_id' => $organizerId,
                'registration_id' => $registration->id,
                'feedback_form_id' => $feedbackFormId,
                'data' => $feedbackData,
                'created_at' => $feedbackCreatedAt,
                'updated_at' => $feedbackCreatedAt,
            ]);
        }

        $this->command->info("✅ Berhasil menambahkan 50 data pendaftar & pengisian Feedback Hub untuk {$event->name}!");
    }
}
