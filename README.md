# Arena — Manajemen Turnamen

Aplikasi Laravel untuk pencatatan turnamen futsal dan sepak bola: direktori tim/pemain, pengajuan lisensi, pendaftaran peserta, jadwal, skor, dan klasemen.

## Arsitektur

- **Public:** `PublicController` menyajikan live score, jadwal, detail turnamen, klasemen liga/bagan gugur, top skor, serta direktori tim. Detail pertandingan tersedia di `/pertandingan/{id}` dan halaman publik memperbarui skor, timeline, serta klasemen melalui polling JSON setiap 10 detik.
- **Coach:** `CoachDashboardController`, `PlayerController`, dan `TournamentRegistrationController` mengelola satu tim per coach, pemain, dokumen legalitas, dan pendaftaran.
- **Admin/penyelenggara:** `Admin\TournamentController` mengelola pemilik dan broadcaster kompetisi; `Admin\MatchCenterController` mengelola jadwal. `LiveMatchController` mengelola susunan pemain, fase, dan event pertandingan.
- **Akses:** `RoleMiddleware` menjaga route admin/coach. `MatchPolicy` hanya mengizinkan kontrol kepada admin, pemilik kompetisi, atau akun yang tercatat pada `competition_broadcasters` untuk kompetisi pertandingan tersebut. Pemilik dan broadcaster ditetapkan dari form kompetisi admin.
- **Klasemen:** `StandingCalculatorService` menghitung ulang statistik dari pertandingan `live` dan `finished` dalam transaksi; skor diturunkan dari event gol, dan live match menjadi klasemen sementara. Form memakai lima hasil selesai terakhir; tie-break berurutan berdasarkan poin, GD, GF, lalu head-to-head.
- **Database:** MySQL didukung untuk deployment; test suite memakai SQLite in-memory.

## Skema data

`users` memiliki role `coach`, `admin`, `organizer`, atau `broadcaster`. `tournaments.organizer_id` menyimpan pemilik kompetisi dan `competition_broadcasters` mengikat broadcaster ke kompetisi secara spesifik. `matches` menghubungkan kompetisi dan dua tim, dengan fase terpisah dari status jadwal/live/selesai. `match_events` menyimpan gol, kartu, pergantian, fase, pemain terkait, menit, dan metadata. `match_lineups` menyimpan pemain inti/cadangan serta state pemain di lapangan. `standings` menyimpan statistik yang dihitung ulang service; Form dan indikator LIVE dihitung saat dibaca.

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

- Pendaftaran publik tetap membuat role `coach`; role admin, organizer, dan broadcaster hanya ditetapkan oleh admin tepercaya.
- Admin memilih pemilik serta broadcaster di form kompetisi. Keanggotaan broadcaster pada kompetisi lain tidak memberikan hak kontrol.
- Tim baru berstatus `unlicensed`. Pengajuan dokumen menjadikannya `pending`; admin dapat menyetujui menjadi `licensed` atau menolak dengan catatan wajib.
- Turnamen yang mensyaratkan lisensi hanya menerima tim berstatus `licensed`, baik saat pendaftaran maupun saat admin menyetujui peserta.
- Jadwal hanya dapat dibuat untuk dua tim yang sudah disetujui dan sesuai cabang olahraga turnamen.
- Susunan pemain kedua tim harus disimpan sebelum kick-off; pemain roster yang tidak dipilih menjadi cadangan.
- Event hanya dapat dicatat saat pertandingan Live. Pergantian pemain dan kartu merah memperbarui state lineup sehingga pemain yang keluar tidak dapat dipilih kembali.
- Skor dan klasemen sementara diperbarui atomik setelah event atau perubahan fase pertandingan; pembaca publik mengambil pembaruan tanpa reload penuh.

## Pemeriksaan

```sh
php artisan test
vendor/bin/pint --test app bootstrap routes database tests
npm run build
```
