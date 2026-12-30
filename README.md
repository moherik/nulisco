# Nulisco

Nulisco adalah platform social blogging berbahasa Indonesia: pengguna bisa menulis cerita pendek maupun artikel panjang, lalu berdiskusi lewat balasan, kutipan, dan repost. Aplikasi dibangun dengan Laravel 12, Inertia v3, Vue 3, dan Tailwind CSS 4, plus panel admin Filament di `/admin`.

## Fitur utama

- **Feed & jelajah** — feed publik, feed pengikut, dan halaman jelajah dengan cache discovery.
- **Postingan** — artikel berjudul atau cerita pendek, editor dengan unggah gambar, kutipan, repost, serta balasan bertingkat.
- **Interaksi** — like, bookmark, follow, notifikasi, dan tag.
- **Pencarian** — pencarian postingan dan pengguna berbasis peringkat relevansi dengan cursor pagination.
- **Privasi & moderasi** — visibilitas postingan (publik, pengikut saja, tersembunyi), laporan pelanggaran, dan akun suspended.
- **Profil** — avatar, bio, tab postingan/balasan/media/suka, serta daftar pengikut.
- **Hot score** — penilaian popularitas postingan dihitung berkala lewat job antrean.
- **Panel admin** — moderasi postingan, laporan, tag, dan pengguna melalui Filament (`/admin`).
- **SEO** — metadata dinamis (title, description, canonical, Open Graph, Twitter Card) per halaman lewat `App\Support\Seo` dan komponen `SeoHead.vue`; halaman privat, pencarian, dan autentikasi ditandai `noindex`.

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 12 (PHP 8.2+), SQLite (default) / MySQL |
| Frontend | Inertia v3, Vue 3 `<script setup>`, Tailwind CSS 4, Vite 7 |
| Routing JS | Ziggy (`useRoute`) |
| Admin | Filament v4 di `/admin` |
| Media | Intervention Image, disk `public` |
| Antrean & cache | driver `database` |
| Test | PHPUnit 11 (in-memory SQLite) |

## Kebutuhan

- PHP **8.2** atau lebih baru (pengembangan lokal memakai PHP 8.4) dengan ekstensi `intl`, `gd`, `mbstring`, `openssl`, `fileinfo`, dan `pdo_sqlite` (atau `pdo_mysql`).
- Composer 2.
- Node.js 20+ dan npm.

## Instalasi

```bash
git clone <repo-url> nulisco && cd nulisco

composer install
cp .env.example .env
php artisan key:generate

# SQLite (default): buat file database bila belum ada
touch database/database.sqlite

php artisan migrate --seed
php artisan storage:link

npm install
npm run build   # atau `npm run dev` untuk pengembangan
```

Jalankan server lokal:

```bash
composer run dev
# atau terpisah:
php artisan serve
npm run dev
```

Jika tidak memakai `composer run dev`, aktifkan juga antrean dan penjadwal (lihat bagian di bawah) agar job latar belakang berjalan.

## Akun demo

`php artisan migrate --seed` membuat data awal, termasuk dua akun berikut:

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@nulisco.test` | `admin12345` |
| Pengguna biasa | `test@example.com` | `password` |

Akun admin bisa mengakses panel `/admin`.

## Pengujian

```bash
php artisan test
```

Test berjalan di SQLite in-memory (`phpunit.xml`) dengan `RefreshDatabase`. Untuk memeriksa format kode:

```bash
vendor/bin/pint --test
```

## Antrean, penjadwal, dan command maintenance

Antrean memakai driver `database` (`QUEUE_CONNECTION=database`), jadi worker perlu dijalankan:

```bash
php artisan queue:work
```

Penjadwal Laravel menjalankan:

- `UpdateHotScores` setiap 5 menit.
- `posts:recount` setiap hari pukul 03:00.
- `media:cleanup` setiap hari pukul 03:30.

Tambahkan cron berikut di server:

```cron
* * * * * cd /path/to/nulisco && php artisan schedule:run >> /dev/null 2>&1
```

Command maintenance bisa dijalankan manual dan keduanya mendukung `--dry-run`:

```bash
php artisan posts:recount --dry-run   # laporkan selisih counter tanpa mengubah data
php artisan posts:recount             # hitung ulang counter pengguna, postingan, dan tag

php artisan media:cleanup --dry-run   # tampilkan file yatim tanpa menghapus
php artisan media:cleanup             # hapus file media yang tidak lagi direferensikan
```

## SEO

- Metadata default dibagikan sebagai shared prop `seo` (`App\Http\Middleware\HandleInertiaRequests`) dan dihasilkan oleh `App\Support\Seo`.
- Halaman postingan (`Seo::forPost`), profil (`Seo::forProfile`), dan tag (`Seo::forTag`) memiliki metadata khusus.
- Halaman privat, pencarian, autentikasi, serta tab suka (`?tab=likes`) ditandai `noindex,follow`.
- Komponen `resources/js/Components/Seo/SeoHead.vue` dipakai oleh `AppLayout`, `WriterLayout`, dan halaman Auth untuk menyetel `<title>`, description, canonical, Open Graph, dan Twitter Card.
- Meta dasar di `resources/views/app.blade.php` memakai atribut `data-inertia` dengan `head-key` yang sama agar tag statis digantikan (bukan diduplikasi) oleh komponen Vue.
- Konfigurasi ada di `config/nulisco.php` (`seo.site_name`, `seo.description`, `seo.image`, `seo.locale`).

## SSR (opsional)

Konfigurasi SSR Inertia tersedia di `config/inertia.php` dengan runtime Node. Untuk mengaktifkan, build bundle SSR lalu arahkan konfigurasi ke `bootstrap/ssr/ssr.js`:

```bash
npm run build:ssr
```

## Panel admin

Panel Filament tersedia di `/admin` untuk pengguna dengan peran admin. Sumber daya: Postingan, Laporan, Tag, dan Pengguna.

## Dokumentasi

- [`docs/ROADMAP.md`](docs/ROADMAP.md) — rencana dan catatan implementasi fase 0 sampai 5.

## Lisensi

Proyek ini menggunakan lisensi MIT.
