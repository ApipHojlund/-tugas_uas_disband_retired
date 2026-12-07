# Arena — Manajemen Turnamen

Aplikasi Laravel untuk pencatatan turnamen futsal dan sepak bola: direktori tim/pemain, pengajuan lisensi, pendaftaran peserta, jadwal, skor, dan klasemen.

## Arsitektur

- **Public:** `PublicController` menyajikan live score, jadwal, detail turnamen, klasemen liga/bagan gugur, top skor, serta direktori tim.
- **Coach:** `CoachDashboardController`, `PlayerController`, dan `TournamentRegistrationController` mengelola satu tim per coach, pemain, dokumen legalitas, dan pendaftaran.
- **Admin:** `LicenseVerificationController`, `Admin\TournamentController`, `Admin\TournamentRegistrationReviewController`, dan `Admin\MatchCenterController` mengelola lisensi, turnamen, peserta, jadwal, serta kejadian pertandingan.
- **Akses:** `RoleMiddleware` membatasi route berdasarkan role. `TeamPolicy` memeriksa kepemilikan tim sebelum pemain/tim dikelola.
- **Klasemen:** `StandingCalculatorService` menghitung ulang statistik dari pertandingan berstatus `finished` di dalam transaksi database. Skor diturunkan dari kejadian gol; own goal menambah skor lawan.
- **Database:** MySQL didukung untuk deployment; test suite memakai SQLite in-memory.

## Skema data

`users` memiliki role `coach` atau `admin`. Satu coach memiliki satu `teams` dengan cabang dan status lisensi. `players` terhubung ke tim. `tournaments` menyimpan cabang, format, dan syarat lisensi; `tournament_registrations` menyimpan status review peserta. `matches` menghubungkan turnamen dan dua tim, `match_events` mencatat gol/kartu per menit, dan `standings` menyimpan statistik klasemen yang dihitung ulang oleh service.

Foreign key data turnamen/tim/pemain memakai cascade delete; reviewer/verifikator yang dihapus menjadi `null`.

## Menjalankan aplikasi

1. Pastikan PHP 8.3+ (aplikasi ini memakai Laravel 13), Composer, Node.js, npm, dan MySQL tersedia.
2. Salin `.env.example` menjadi `.env`, lalu isi `APP_KEY` dan kredensial MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
3. Jalankan:

   ```sh
   composer install
   php artisan key:generate
   php artisan migrate
   npm install
   npm run build
   php artisan serve
   ```

4. Daftar melalui `/register` untuk membuat akun coach. Pendaftaran publik tidak menyediakan role admin. Untuk menyiapkan admin pertama, promosikan akun yang sudah dipercaya melalui Tinker:

   ```sh
   php artisan tinker
   ```

   ```php
   $user = App\Models\User::where('email', 'admin@example.com')->firstOrFail();
   $user->forceFill(['role' => 'admin'])->save();
   ```

5. Login kembali sebagai admin. Pengajuan dokumen lisensi tersedia di `/admin/licenses`; file disimpan pada disk `public` dan dilayani lewat route admin terautentikasi. Jangan membuat tautan publik untuk direktori dokumen lisensi.

## Aturan penting

- Role baru selalu `coach`; role admin tidak dapat dipilih pada form pendaftaran.
- Tim baru berstatus `unlicensed`. Pengajuan dokumen menjadikannya `pending`; admin dapat menyetujui menjadi `licensed` atau menolak dengan catatan wajib.
- Turnamen yang mensyaratkan lisensi hanya menerima tim berstatus `licensed`, baik saat pendaftaran maupun saat admin menyetujui peserta.
- Jadwal hanya dapat dibuat untuk dua tim yang sudah disetujui dan sesuai cabang olahraga turnamen.
- Input kejadian skor dilakukan saat pertandingan live. Menyelesaikan pertandingan dan membangun ulang klasemen dilakukan atomik.

## Pemeriksaan

```sh
php artisan test
vendor/bin/pint --test app bootstrap routes database tests
npm run build
```
