# Nulisco — Roadmap & Ringkasan Fase

Dokumen acuan tunggal untuk perencanaan fase berikutnya. Nulisco adalah platform **social blogging** (ala Threads): menulis artikel/posting pendek, lalu berinteraksi lewat like, balas, kutip, repost, bookmark, follow, dengan notifikasi in-app, laporan, dan panel admin.

- **Stack**: Laravel 12 + Inertia v3 + Vue 3 (`<script setup>`) + Tailwind 4 + Ziggy, Filament v4 untuk `/admin`, PHPUnit 11 (SQLite `:memory:`), Vite.
- **Bahasa UI**: Indonesia.
- **Status**: Fase 0–5 selesai dan terverifikasi.

## Ringkasan fase

| Fase | Tema | Status | Test |
|---|---|---|---|
| 0 | Fondasi: auth, skema user, shared props, layout | Selesai | 38 passed (172 assertions) |
| 1 | Publishing: post, artikel, media, balasan, feed awal | Selesai | 106 passed (612 assertions) |
| 2 | Interaksi sosial & notifikasi | Selesai | 174 passed (1075 assertions) |
| 3 | Feed cerdas, Jelajahi, profil lengkap, discoveri | Selesai | 220 passed (1603 assertions) |
| 4 | Pengaturan akun, laporan, panel admin Filament | Selesai | 318 passed (2048 assertions) |
| 4+ | Polish navigasi (tombol kembali dinamis, TabBar `replace`) | Selesai | — |
| 5 | Operasional & polish: command, job terjadwal, cache, filter suspended, ranking search, SEO | Selesai | 354 passed (2629 assertions) |

Pola arsitektur yang konsisten sejak Fase 1: **migration → model/enum → service → observer → resource → controller → halaman Inertia → test feature**. Interaksi sosial memakai endpoint JSON + UI optimistic, sedangkan penulisan postingan memakai redirect Inertia.

---

## Fase 0 — Fondasi

**Tujuan**: kerangka aplikasi, autentikasi, dan keputusan awal stack.

**Keputusan kunci**
- Tidak memakai Laravel Breeze (stub-nya mem-pin Inertia 2 + Tailwind 3 dan menimpa konfigurasi proyek lain) → **auth custom setara Breeze** + Socialite Google/GitHub.
- Filament v4 (bukan v5) karena sudah terpasang di proyek.
- Inertia v3 default mencari halaman di `resources/js/pages` (huruf kecil) → `config/inertia.php` diarahkan ke `resources/js/Pages` (case-sensitive di Linux).

**Hasil**
- Migrasi: alter `users` (`username`, `bio`, `avatar_path`, `website`, `is_admin`, `suspended_at`, 3 counter, `last_active_at`), `social_accounts`, `notifications`.
- `config/nulisco.php`, rule `Username` (lowercase + reserved usernames), `UserFactory` state, `User::isAdmin()/isSuspended()/avatar_url`.
- Auth: register, login (rate limit 5/menit, blokir akun ditangguhkan), logout, lupa/reset password, verifikasi email, konfirmasi password; Socialite `auth/{provider}/redirect|callback` (buat/tautkan akun via email).
- Shared props Inertia: `auth.user`, `unreadNotificationsCount`, `config`, `flash`, `ziggy`; CSRF meta di `app.blade.php`.
- Frontend: `AppLayout` (3 kolom + bottom nav mobile), `GuestLayout`, komponen `Ui/*`, 6 halaman Auth, `Feed.vue` (tab Untuk Anda / Mengikuti, masih stub).

---

## Fase 1 — Publishing (post, artikel, media, balasan)

**Tujuan**: inti konten — satu model `Post` untuk postingan pendek (≤500 karakter) dan artikel (judul + markdown), media maks 4 gambar, balasan bertingkat, feed dengan infinite scroll.

**Hasil**
- Skema: `posts` (slug unik untuk artikel, `rendered_html` cache, `hot_score`, 5 counter, `parent_id`/`root_id`, soft delete, index komposit), `post_media`, `tags`, `post_tag`.
- Enum `PostType`, `PostVisibility`, `PostStatus`; model `Post` (`resolveRouteBindingQuery` menerima id **atau** slug), `PostMedia`, `Tag`; `PostFactory` state `article/reply/hidden/followersOnly`.
- Service: `ContentParser` (hashtag, mention, markdown yang di-strip `html_input`, linkify), `MediaService` (file ke `posts/Y/m/{ulid}`, thumbnail WebP lebar maks 720, hapus file), `PostService` (create/update/delete transaksional, slug unik, sinkron tag + `posts_count`).
- `PostObserver` (counter user/balasan, `forceDeleting` menghapus file media), `PostPolicy`, middleware `EnsureNotSuspended`, rate limiter `post-create` (30/menit).
- Halaman: `Feed`, `PostShow` (thread), `PostComposer` (mode post & artikel dengan `md-editor-v3`), `PostEdit`; komponen `PostCard`, `ThreadTree`, `MediaGallery`, `Composer`, `LinkifiedText`.
- Jebakan yang ditemukan: (1) infinite scroll Inertia v3 memakai `Inertia::scroll(...)` dan metadata di root `page.scrollProps`, bukan di `props`; (2) jangan `through(PostResource)` sebelum serialisasi cursor — `created_at` ISO-8601 merusak perbandingan cursor di SQLite → pakai `ScrollPayload::pack` + `ScrollMetadata::fromPaginator`.

---

## Fase 2 — Interaksi Sosial & Notifikasi

**Tujuan**: follow, like, bookmark, repost, kutip, notifikasi in-app, dan penegakan visibilitas `followers`.

**Keputusan kunci**
- Endpoint sosial mengembalikan JSON `{active, count}` + axios optimistic (tanpa reload Inertia).
- Tab Mengikuti awalnya query follows sederhana; `timeline_entries` tetap ditulis untuk dipakai Fase 3.
- Kutip lewat `/posts/create?quote={id}` → `QuotedPostCard` di composer.

**Hasil**
- Skema: `follows`, `likes`, `bookmarks`, `reposts`, `timeline_entries`; enum `TimelineEntryType`, `NotificationType`.
- `FollowService`, `LikeService`, `BookmarkService`, `RepostService` — idempoten (`insertOrIgnore`/`delete`), counter atomik dalam transaksi, guard self-action.
- Notifikasi queued: `SocialNotification` abstrak + `PostLiked`, `PostReplied`, `PostReposted`, `PostQuoted`, `UserFollowed`, `UserMentioned`; job `NotifyMentions` (abaikan code fence, cek visibilitas, dedupe).
- `PostObserver` melengkapi counter, timeline entry top-level, notifikasi balasan/kutip/mention, pembersihan saat soft delete.
- `PostPolicy::view` menegakkan `followers`; `Post::scopeWithViewerState` (`withExists` tanpa N+1).
- Frontend: `PostActions`, `FollowButton`, `NotificationItem`, `useSocialActions`, `useNotificationPolling` (polling 60 detik `router.reload({ only: ['unreadNotificationsCount'] })`), halaman `Profile`, `Bookmarks`, `Notifications`; pilihan visibilitas di composer.
- Rate limiter `social-action` (60/menit).

---

## Fase 3 — Feed Cerdas, Jelajahi & Profil

**Tujuan**: feed "Untuk Anda" berbasis skor, tab Mengikuti dari `timeline_entries`, profil bertab, pencarian terpadu, halaman tag, dan kartu discoveri di sidebar. Tanpa migrasi baru.

**Hasil**
- Config `nulisco.feed` (bobot like 3, balasan 4, repost 5, kutipan 3, simpan 2; gravity 1.5; base 2 jam), `search`, `discovery`.
- `HotScore` (`engagement / (umur_jam + 2)^1.5`, `refresh(id)`) dipanggil dari service sosial dan `PostObserver`; `Post::scopeHot()`.
- `ForYouFeedBuilder` (hot + recency) dan `FollowingFeedBuilder` (entri `timeline_entries` akun diikuti, termasuk repost, tanpa postingan sendiri, dedupe `MAX(id)` per post).
- `TrendingTags` + `WhoToFollow` → shared props `trends`, `suggestedUsers`.
- `SearchController` (tab Postingan/Orang/Tag, minimal 2 karakter), `LikePattern` dengan `ESCAPE '!'` agar wildcard aman, `TagController`.
- `ProfileController`: tab Postingan/Balasan/Media/Suka (Suka hanya pemilik, 403 untuk lainnya) + halaman `FollowList` (Pengikut/Mengikuti).
- `PostResource` menyertakan `tags`; `UserSummaryResource` untuk daftar pengguna.
- Frontend: `TabBar`, `UserListItem`, `Search.vue`, `Tag.vue`, `FollowList.vue`, chip tag di `PostCard`, kartu "Topik hangat" dan "Saran untuk diikuti" di `AppLayout`.
- Perbaikan saat testing: `TrendingTags` harus memfilter `status = published`, top-level, dan publik agar tag dari postingan tersembunyi tidak naik ke tren.

---

## Fase 4 — Pengaturan Akun, Laporan & Panel Admin

**Tujuan**: melengkapi siklus akun dan moderasi.

**Keputusan kunci**
- Hapus akun = **nonaktifkan (soft)**: `suspended_at = now()`, sesi dihapus, logout; admin bisa memulihkan; data tetap ada.
- Ganti email = reset `email_verified_at` + kirim ulang link verifikasi.
- Target laporan: postingan/balasan dan akun; alasan Spam, Pelecehan, Konten menyesatkan, Lainnya + catatan opsional; unik per reporter + target.
- Panel admin: Users, Posts, Reports, Tags + widget statistik (resource Kategori tidak dibuat).

**Hasil**
- Config `nulisco.profile` dan `nulisco.reports`; `AvatarService` (avatar WebP persegi 400 px, hapus file lama).
- Form Request Settings; `Settings\ProfileController` (`edit`, `update`), `Settings\AccountController` (`edit`, `updateEmail`, `updatePassword`, `destroy`); `routes/settings.php` di bawah `auth` + `not_suspended`.
- Halaman `Settings/Profile.vue`, `Settings/Account.vue` (kartu akun sosial, ubah email/password, nonaktifkan akun), menu Pengaturan di `AppLayout`.
- Laporan: migrasi `reports` polimorfik, `Report` model, `ReportService`, `ReportController` (`POST /reports` → `{reported, report_id}`), rate limiter `report` (10/menit), `ReportDialog.vue` + aksi "Laporkan" di `PostCard` dan profil.
- Filament v4 di `/admin`: `AdminPanelProvider`, `User::canAccessPanel()` = `isAdmin() && !isSuspended()`; resource `UserResource` (suspend/unsuspend, jadikan/cabut admin), `PostResource` (hide/publish, edit, restore), `ReportResource` (resolve/dismiss/hide target/suspend target, badge navigasi), `TagResource`; widget `StatsOverview`.
- Seeder: `admin@nulisco.test` / `admin12345` (username `admin_nulisco`) dan `test@example.com`.
- 57 test baru (`ProfileSettingsTest`, `AccountSettingsTest`, `ReportTest`, `AdminPanelAccessTest`, `AdminResourcesTest`).

---

## Fase 4+ — Polish navigasi

- Tombol kembali dinamis (`window.history.back()` dengan fallback feed/profil) di `PostShow.vue`, `Profile.vue`, `Tag.vue`, `Settings/Profile.vue`, `Settings/Account.vue` — karena Inertia Router tidak punya `back()`.
- `TabBar` mendapat prop `replace` (`<Link :replace>`) dan dipakai di tab profil + pengaturan, memperbaiki loop back antar tab (Profil ↔ Akun).

---

## Fase 5 — Operasional & Polish (selesai)

**Tujuan**: menutup celah operasional dan sisa polish dari Fase 3–4. Approval: **tanpa dark mode**, ranking pencarian pakai **skor relevansi SQL** (bukan Scout/Meilisearch), cache shared props pakai **TTL + invalidasi** (bukan `Inertia::optional`), admin tetap bisa melihat konten author suspended.

**Fase A — Operasional** (selesai)
- `->withCommands()` di `bootstrap/app.php` agar `app/Console/Commands` ter-auto-discover (sekarang hanya `routes/console.php` dimuat).
- `posts:recount {--dry-run}`: hitung ulang counter user/post/tag; laporkan selisih; transaksional.
- `media:cleanup {--dry-run}`: hapus file yatim di disk media (keep set: `post_media`, cover, inline `posts/inline/...` dari body termasuk trashed, `users.avatar_path`); guard umur file 60 menit.
- Job `UpdateHotScores` (chunk post top-level dalam window `feed.hot_window_days`) + jadwal: job tiap 5 menit, `posts:recount` harian 03:00, `media:cleanup` harian 03:30.
- Config: `feed.hot_window_days`, `discovery.cache_ttl` (trends/suggestions/categories), `media.cleanup_min_age_minutes`.
- Test: `RecountCountersTest`, `CleanupMediaTest`, `ScheduleTest`, `UpdateHotScoresTest` (10 test).

**Fase B — Cache & filter suspended** (selesai)
- `App\Support\DiscoveryCache` dengan key berversi per grup (`nulisco:discovery:{grup}:v{n}:{scope}`, karena cache store `database` tanpa cache tags).
- `HandleInertiaRequests` membungkus `trends`, `suggestedUsers` (per viewer/guest), `categories` sesuai TTL config.
- Invalidasi: `FollowService` follow/unfollow → `suggestions`; perubahan `users.suspended_at` (model event `User::booted`, mencakup aksi `toggleSuspend` Filament, `ReportService`, nonaktifkan akun) → `trends` + `suggestions`; `Category` saved/deleted → `categories`.
- Filter author suspended global: `Post::scopeVisibleTo`, `PostPolicy::view`, `TrendingTags` (termasuk fallback all-time yang hanya memuat tag dengan post author aktif), `PostResource::quotedPostData`; admin tetap melihat semuanya.
- Test: `DiscoveryCacheTest` (5), `SuspendedContentTest` (6), `PostPolicyTest` (+1).

**Fase C — Pencarian & konteks** (selesai)
- Ranking relevansi SQL di `SearchController::packPosts`: `CASE` judul persis → prefix → contains → body, tie-breaker skor engagement lalu kebaruan.
- Jebakan: alias `search_rank` tidak bisa memakai binding `?` karena cursor pagination Laravel menyalin ekspresi alias ke klausa `WHERE` tanpa menyertakan binding-nya (menyebabkan perbandingan kacau). Ekspresi rank kini di-inline dengan `Grammar::quoteString()` dan dibungkus tanda kurung.
- Konteks post induk di tab Balasan: eager-load `parent.author`, key `parent` di `PostResource`, baris konteks di `Profile.vue`.
- Chip tag di `QuotedPostCard`: `tags` di `quotedPostData` + eager-load `quotedPost.tags` di 8 query.
- Test: `SearchTest` (+3 ranking & cursor), `ProfileTabsTest` (+1 konteks induk), `QuotePostTest` (+1 tag kutipan).

**Fase D — SEO & dokumentasi** (selesai)
- `App\Support\Seo`: `defaults()` (shared prop, route noindex → `noindex,follow` + canonical null), `forPost()`, `forProfile()`, `forTag()`, `noindex()`; `description` dibatasi 160 karakter, `image` diabsolutkan lewat `url()`, `plain()` membersihkan tag HTML.
- `config/nulisco.php` menambah blok `seo` (`site_name`, `description`, `image`, `locale`).
- Prop `seo` dibagikan di `HandleInertiaRequests`; prop khusus di `PostController::show`, `ProfileController::show` (`noindex` untuk tab `likes`), `TagController::show`.
- Komponen `SeoHead.vue` (title, description, canonical, robots, Open Graph, Twitter Card) menggantikan `<Head :title>` di `AppLayout`, `WriterLayout`, dan halaman Auth; `AppLayout` meneruskan prop `title` sebagai heading fallback.
- Meta dasar di `resources/views/app.blade.php` memakai `data-inertia="<head-key>"` agar tag statis digantikan (tidak diduplikasi) oleh `<Head>` Inertia yang di-key dengan `head-key`/`data-inertia`; `<title inertia>` dipertahankan.
- Rute noindex: `search.index`, `bookmarks.index`, `notifications.index`, `posts.create`, `posts.edit`, `settings.*`, serta rute auth (`login`, `register`, `password.*`, `verification.notice`).
- `README.md` diganti dokumentasi proyek (setup, akun demo, test, queue worker, cron `schedule:run`, SSR, command maintenance, SEO).
- Test: `SeoTest` (9 test).
- Catatan PHP: proyek mensyaratkan PHP 8.2+ di `composer.json`; mesin lokal memakai PHP 8.4 karena butuh ekstensi `intl` + `gd`.

---

## Backlog di luar cakupan (kandidat Fase 6+)

- Dark mode (ditunda — menyentuh hampir semua komponen UI).
- Realtime via Reverb/WebSocket sebagai pengganti polling 60 detik.
- Media video dan pengelolaan media lanjutan.
- Pencarian Lanjutan: Laravel Scout + Meilisearch.
- `sitemap.xml`, email verifikasi di panel Filament, ekspor data pengguna.
- Crop avatar di sisi klien / kamera, resource Categories di Filament, hapus akun permanen.
- Cache hasil `trends`/`suggestions` untuk endpoint `/suggest/*` (saat ini hanya untuk shared props).

---

## Fase 6 — Moderasi & Draft (selesai)

**Tujuan**: artikel tidak langsung terbit; admin perlu menyetujui dulu. Penulis bisa menyimpan draft dan memantau status/riwayat artikel dari halaman khusus. Berlaku untuk artikel (termasuk kutipan), bukan balasan.

- Enum `ModerationAction` (`submitted`, `approved`, `rejected`, `hidden`), status `Draft`/`Pending`/`Rejected`/`Hidden` + label & warna; tabel `post_moderation_events` dan kolom `published_at` pada `posts`.
- `PostModerationService` (`recordSubmitted`, `approve`, `reject`, `hide`) + `PostPublicationService` (`apply`, `revert`, `refreshTagCounts`) memisahkan efek publikasi (counter user, kutipan, timeline, tag, notifikasi) dari status moderasi.
- Alur: artikel baru → `Pending` + event `submitted`; admin setujui → `Published` + `PostApproved`; tolak dengan alasan → `Rejected` + `PostRejected`; sembunyikan → `Hidden` + revert publikasi. Edit artikel `Published` mengembalikannya ke `Pending`; edit artikel `Hidden` tetap `Hidden`.
- Draft: `intent=draft` (judul atau isi boleh kosong, minimal salah satu), slug dibuat saat pertama diajukan; draft tidak muncul di feed/profil/pencarian dan tidak dapat dilihat publik.
- Interaksi (`like`, `bookmark`, `repost`, `report`, balasan, kutipan) hanya untuk artikel `Published` lewat `PostPolicy::interact`; non-pemilik/admin mendapat 404 untuk artikel non-publik.
- Halaman `GET /my-posts` (`MyPosts.vue`, tab `drafts`/`statuses` dengan `TabBar` gaya profil + `InfiniteScroll`) dan `GET /my-posts/{post}/history` (`MyPostHistory.vue`, hanya untuk pemilik/admin); diakses lewat tombol "Draft & Status" di profil (bukan modal).
- Filament: aksi `Tolak` (wajib alasan, maks 500), `Setujui & terbitkan`, `Sembunyikan`; badge navigasi + statistik "Menunggu moderasi".
- Test: `tests/Feature/Moderation/*` (draft, alur moderasi, akses/interaksi, endpoint my-posts) dan `tests/Feature/Admin/ModerationActionsTest.php`.

---

## Catatan teknis lintas fase

- **Verifikasi rutin**: `php artisan test`, `vendor/bin/pint --test`, `npm run build`; di mesin ini gunakan PHP yang punya ekstensi `intl` + `gd` (dibutuhkan Filament dan Intervention Image).
- **Inertia v3**: tidak ada `router.back()` → gunakan `window.history.back()` dengan fallback; `Inertia::scroll` metadata ada di root halaman; gunakan `<TabBar replace>` untuk tab agar history tidak menumpuk.
- **Inertia head**: `<Head>` di Vue memberi atribut `data-inertia` = nilai `head-key` (atau kosong), dan head manager Inertia memakai `data-inertia` sebagai key; meta statis di `app.blade.php` perlu `data-inertia="<key>"` yang sama agar diganti, bukan diduplikasi. Tag `<title inertia>` wajib ada di blade.
- **PHP**: `composer.json` mensyaratkan `^8.2`, tetapi lingkungan lokal memakai PHP 8.4 (ekstensi `intl` + `gd` dibutuhkan Filament dan Intervention Image).
- **SQLite vs MySQL**: query pencarian memakai `LIKE ... ESCAPE '!'` (`LikePattern`) supaya portabel; hindari fungsi khusus satu dialek.
- **Queue**: `QUEUE_CONNECTION=database`; notifikasi dan `NotifyMentions` queued — perlu `php artisan queue:work` di produksi.
- **Cache**: `CACHE_STORE=database` (tanpa cache tags) → gunakan key berversi + TTL.
- **Test**: `$this->withoutVite()` wajib di test halaman Inertia; `Storage::fake('public')` untuk test media/avatar; Filament Livewire test perlu `Filament::setCurrentPanel(Filament::getPanel('admin'))`.
