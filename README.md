# Arena — Manajemen Turnamen

Aplikasi Laravel untuk pencatatan turnamen futsal dan sepak bola: direktori tim/pemain, pengajuan lisensi, pendaftaran peserta, jadwal, skor, dan klasemen.

## Arsitektur

- **Public:** `PublicController` menyajikan live score, jadwal, detail turnamen, klasemen liga/bagan gugur, top skor, serta direktori tim.
- **Pencarian:** route `GET /cari?q=...` mencocokkan sebagian nama tim, pemain, dan coach. Hasil hanya menampilkan nama profil coach (tanpa email); akun admin tidak masuk pencarian publik.
- **Coach:** `CoachDashboardController`, `PlayerController`, dan `TournamentRegistrationController` mengelola satu tim per coach, pemain, dokumen legalitas, dan pendaftaran.
- **Broadcaster:** `Broadcaster\DashboardController` dan `Broadcaster\TournamentController` mengelola pengajuan kompetisi, persetujuan squad, jadwal, dan skor untuk kompetisi miliknya.
- **Admin:** `LicenseVerificationController`, `Admin\TournamentController`, `Admin\TournamentRegistrationReviewController`, dan `Admin\MatchCenterController` mengelola lisensi, persetujuan kompetisi, turnamen, serta pertandingan.
- **Live match:** `LiveMatchController` mengelola lineup, fase, dan kejadian pertandingan. Halaman kompetisi dan detail pertandingan mengambil pembaruan skor, status, timeline, serta klasemen lewat polling JSON.
- **Akses:** `RoleMiddleware` membatasi route berdasarkan role. `MatchPolicy` hanya mengizinkan kontrol pertandingan kepada admin, organizer, atau broadcaster yang ditetapkan untuk kompetisi tersebut; `TeamPolicy` memeriksa kepemilikan tim.
- **Klasemen:** `StandingCalculatorService` menghitung statistik dari pertandingan `live` dan `finished` di dalam transaksi. Skor diturunkan dari event gol; klasemen live bersifat sementara. Form memakai lima hasil selesai terakhir; tie-break berurutan berdasarkan poin, GD, GF, lalu head-to-head.
- **Database:** MySQL didukung untuk deployment; test suite memakai SQLite in-memory.

## Skema data

`users` memiliki role `user`, `coach`, `broadcaster`, atau `admin`. Satu coach memiliki satu tim; pemain terhubung ke tim. `tournaments` menyimpan cabang, format, organizer, status persetujuan, syarat lisensi, dan juara; `competition_broadcasters` mengikat broadcaster per kompetisi. `matches` menghubungkan turnamen dan dua tim, dengan fase terpisah dari status jadwal/live/selesai. `match_events` menyimpan gol, kartu, pergantian, fase, pemain terkait, menit, dan metadata. `match_lineups` menyimpan pemain inti/cadangan serta state pemain di lapangan. `standings` menyimpan statistik yang dihitung ulang service; Form dan indikator LIVE dihitung saat dibaca.

Foreign key data turnamen/tim/pemain memakai cascade delete; reviewer/verifikator yang dihapus menjadi `null`.

## Menjalankan aplikasi

1. Pastikan PHP 8.3+ (aplikasi ini memakai Laravel 13), Composer, Node.js, npm, dan MySQL tersedia.
2. Salin `.env.example` menjadi `.env`, lalu isi `APP_KEY` dan kredensial MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
3. Jalankan:

   ```sh
   composer install
   php artisan key:generate
   php artisan migrate --seed
   npm install
   npm run build
   php artisan serve
   ```

4. Seeder membuat akun demo, tim, pemain, data lisensi dan pendaftaran, tiga turnamen, jadwal, kejadian pertandingan, serta klasemen. Salah satu turnamen selesai dengan juara **Bandung Atlas FC**. Seeder dapat dijalankan ulang tanpa menggandakan data dan hanya aktif di environment `local` atau `testing`.

   | Role | Email | Kata sandi |
   | --- | --- | --- |
   | Admin | `admin@arena.test` | `password` |
   | Coach | `coach.bandung@arena.test` | `password` |

   Akun coach demo lainnya memakai format `coach.<nama-tim>@arena.test`, semuanya dengan kata sandi `password`. Ganti kredensial demo sebelum aplikasi dipakai di lingkungan bersama.

5. Untuk mengisi data demo setelah migrasi terpisah, jalankan `php artisan db:seed`. File PDF legalitas simulasi disimpan di disk `public` untuk pengujian verifikasi dan diunduh melalui route admin terautentikasi.

## Aturan penting

- Saat daftar, pengguna dapat memilih role regular user, coach, atau broadcaster; role admin tidak dapat dipilih pada form pendaftaran.
- Pengguna reguler dapat membuat akun untuk menjelajahi halaman publik tanpa mengelola pertandingan.
- Pengajuan kompetisi dari broadcaster menunggu persetujuan admin. Coach baru dapat mendaftarkan squad pada kompetisi yang disetujui; broadcaster mengelola pendaftaran dan skor kompetisi miliknya.
- Livescore pada halaman publik mengambil perubahan skor secara otomatis setiap lima detik.
- Tim baru berstatus `unlicensed`. Pengajuan dokumen menjadikannya `pending`; admin dapat menyetujui menjadi `licensed` atau menolak dengan catatan wajib.
- Turnamen yang mensyaratkan lisensi hanya menerima tim berstatus `licensed`, baik saat pendaftaran maupun saat broadcaster menyetujui peserta.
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
