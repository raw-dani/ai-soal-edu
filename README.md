# Plugin AI Generator Soal untuk WordPress

Plugin WordPress edukasi untuk menghasilkan soal ujian & latihan SD, MI (Madrasah Ibtidaiyah), SMP, SMA secara otomatis menggunakan AI OpenAI, dilengkapi mode ujian & latihan, empat tipe soal interaktif, rumus matematika KaTeX, riwayat siswa, dan analisis pembelajaran AI.

## Fitur Utama

- ✅ **Jenjang & Kurikulum Indonesia 2026:**
  - **SD (Kelas 1–6):** Sesuai Kurikulum Merdeka & Permendikdasmen No. 13/2025 (termasuk Koding dan Kecerdasan Artifisial kelas 5–6)
  - **MI / Madrasah Ibtidaiyah (Kelas 1–6):** Sesuai KMA 450/2024 & KMA 1503/2025 (Al-Qur'an Hadis, Akidah Akhlak, Fikih, SKI mulai kelas 3, Bahasa Arab, serta Koding & Kecerdasan Artifisial kelas 5–6)
  - **SMP (Kelas 7–9)** & **SMA (Kelas 10–12)**
- ✅ **4 Tipe Soal Penuh + Campuran:**
  - Pilihan Ganda (A/B/C/D)
  - Benar / Salah
  - Menjodohkan (Matching dengan opsi acak)
  - Pilihan Ganda Kompleks (Multi-jawaban dengan penilaian proporsional)
  - Campuran Semua Tipe Soal
- ✅ **Tingkat Kesulitan Kognitif:** Mudah (C1–C2), Sedang (C3–C4), Sulit / HOTS (C5–C6), dan Campuran
- ✅ **Mode Ujian & Mode Latihan:**
  - *Mode Ujian:* Timer otomatis atau kustom, kunci jawaban terjaga di server hingga kuis dikumpulkan
  - *Mode Latihan:* Tanpa batas waktu ketat, siswa dapat mengecek jawaban dan pembahasan langsung per soal
- ✅ **Pengalaman Mengerjakan Modern:** Peta navigasi nomor soal, tombol *Ragu-ragu*, progress bar, penyimpanan otomatis di browser (`localStorage`), rumus matematika KaTeX, dan cetak hasil & pembahasan
- ✅ **AI Review & Riwayat Belajar:** Panduan persiapan, analisis kesalahan personal untuk member login, serta shortcode `[riwayat_kuis]`
- ✅ **Keamanan & Kontrol Admin:** API Key terenkripsi AES-256-CBC (atau via `wp-config.php`), verifikasi kepemilikan sesi/token, sanitasi XSS, rate limiting per IP/user, tombol Test Koneksi API, dan tab Statistik Admin

## Persyaratan Sistem

- WordPress 5.9+
- PHP 7.4+
- MySQL / MariaDB
- OpenAI API key

## Instalasi

1. **Download atau Clone Repository**
   ```bash
   git clone https://github.com/raw-dani/ai-soal-edu.git
   ```

2. **Upload ke WordPress**
   - Copy folder `ai-soal-edu` ke `wp-content/plugins/`
   - Atau upload ZIP melalui WordPress Admin > Plugins > Add New

3. **Aktifkan Plugin**
   - Masuk ke WordPress Admin > Plugins, lalu aktifkan **AI Generator Soal Edu**

4. **Konfigurasi API Key**
   - Buka **Settings > AI Soal Edu**
   - Masukkan OpenAI API Key (atau definisikan `define('AI_SOAL_EDU_OPENAI_API_KEY', 'sk-...');` di `wp-config.php`)
   - Pilih model AI (disarankan `gpt-4o-mini`) dan klik **Test Koneksi API**

## Shortcodes

### 1. Generator & Papan Kuis
```shortcode
[generate_soal]
```
Dengan pre-select parameter opsional:
```shortcode
[generate_soal jenjang="SMA" kelas="10" mapel="matematika" tipe="pilihan-ganda" mode="ujian"]
```
Parameter yang tersedia: `jenjang` (`SD`/`MI`/`SMP`/`SMA`), `kelas`, `mapel`, `tipe`, `mode` (`ujian`/`latihan`).

### 2. Riwayat Kuis Siswa
```shortcode
[riwayat_kuis limit="15"]
```
Menampilkan ringkasan performa dan daftar kuis yang telah diselesaikan user login lengkap dengan tombol untuk membuka kembali rincian soal & pembahasan.

## Struktur Database

Plugin membuat dan memperbarui 2 tabel otomatis melalui `dbDelta()`:

### `wp_ai_quiz_sessions`
| Kolom | Tipe | Deskripsi |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary Key |
| `user_id` | `BIGINT UNSIGNED` | ID user WordPress (`0` untuk guest) |
| `session_token` | `VARCHAR(64)` | Token kepemilikan sesi untuk mencegah IDOR |
| `parameter` | `LONGTEXT` | Metadata sesi dalam JSON (jenjang, kelas, mapel, tipe, kesulitan, mode, topik) |
| `soal_json` | `LONGTEXT` | Data soal ternormalisasi dalam format JSON |
| `created_at` | `DATETIME` | Waktu dibuat |

### `wp_ai_quiz_results`
| Kolom | Tipe | Deskripsi |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary Key |
| `session_id` | `BIGINT UNSIGNED` | Referensi ke `wp_ai_quiz_sessions.id` |
| `user_id` | `BIGINT UNSIGNED` | ID user WordPress |
| `skor` | `INT` | Nilai akhir (`0-100`) |
| `benar_count` | `INT` | Jumlah soal benar sempurna |
| `total_soal` | `INT` | Total jumlah soal |
| `durasi_detik` | `INT` | Durasi pengerjaan dalam detik |
| `jawaban_siswa` | `LONGTEXT` | Jawaban siswa dalam JSON |
| `ai_review` | `LONGTEXT` | Hasil analisis AI (jika ada) |
| `completed_at` | `DATETIME` | Waktu selesai |

## AJAX Endpoints

- `generate_soal` (`POST`, logged-in & guest) — Generate soal dan menyimpan sesi; kunci jawaban & pembahasan ditahan di server
- `generate_soal_ai_review` (`POST`, logged-in) — Generate soal + analisis persiapan awal AI
- `check_practice_answer` (`POST`, logged-in & guest) — Evaluasi 1 soal & tampilkan pembahasan khusus pada Mode Latihan
- `save_quiz_result` (`POST`, logged-in & guest) — Hitung skor semua tipe soal di server, simpan hasil, dan kembalikan evaluasi kesalahan + pembahasan lengkap
- `start_remedial_quiz` (`POST`, logged-in & guest) — Buat sesi latihan ulang (Mode Latihan) khusus untuk soal-soal yang salah/kurang tepat
- `generate_performance_ai_review` (`POST`, logged-in) — Buat dan simpan AI Review berbasis kesalahan jawaban siswa
- `get_quiz_history_detail` (`POST`, logged-in) — Ambil rincian evaluasi & pembahasan untuk `[riwayat_kuis]`
- `ai_soal_edu_test_connection` (`POST`, admin `manage_options`) — Uji koneksi OpenAI API dari halaman Settings

## Keamanan

- Verifikasi WordPress nonce pada setiap request AJAX
- Kunci jawaban dan pembahasan tidak dikirim ke browser saat kuis dimulai
- Verifikasi kepemilikan sesi (`user_id` / `session_token`)
- Rate limiting per IP (guest) dan per user menggunakan WordPress Transients
- Enkripsi AES-256-CBC + HMAC-SHA256 untuk API key di database (atau override via `wp-config.php`)
- Sanitasi HTML (`wp_kses_post` di server & DOMPurify-style sanitizer di browser) untuk mencegah XSS

## Struktur File

```text
ai-soal-edu/
├── ai-soal-edu.php               # Bootstrap & lifecycle hooks
├── uninstall.php                 # Pembersihan transient & opsional hapus data
├── includes/
│   ├── class-curriculum.php      # Definisi kurikulum, tipe soal, validasi parameter
│   ├── class-db-handler.php      # Skema tabel & operasi database
│   ├── class-api-engine.php      # Integrasi OpenAI, enkripsi, normalisasi soal, halaman admin
│   ├── class-shortcodes.php      # Registrasi shortcode & enqueue aset + KaTeX
│   └── class-endpoints.php       # AJAX endpoints, rate limit, & kalkulasi skor
├── assets/
│   ├── css/style.css             # Styling frontend responsif & print-friendly
│   └── js/app.js                 # Logika kuis interaktif, navigator, KaTeX, localStorage
└── templates/
    ├── form-generator.php        # Template form generator soal
    ├── quiz-board.php            # Shell papan kuis & peta navigasi soal
    └── quiz-history.php          # Template riwayat kuis siswa
```

## Hooks & Filters

**Actions:**
- `ai_soal_edu_before_generate` (`$params, $user_id`)
- `ai_soal_edu_after_generate` (`$session_id, $questions_data, $params, $user_id`)
- `ai_soal_edu_before_save_result` (`$session_id, $sanitized_answers, $user_id`)
- `ai_soal_edu_after_save_result` (`$result_id, $session_id, $score_details, $user_id`)

**Filters:**
- `ai_soal_edu_prompt_template` (`$prompt, $context`)
- `ai_soal_edu_jenjang_options` (`$options`)
- `ai_soal_edu_kelas_options` (`$options, $jenjang`)
- `ai_soal_edu_mapel_options` (`$options, $jenjang, $kelas`)
- `ai_soal_edu_tipe_soal_options` (`$options, $jenjang, $kelas`)
- `ai_soal_edu_difficulty_options` (`$options`)
- `ai_soal_edu_available_models` (`$models`)

## Changelog

### Version 1.2.0
- ✅ Perbaikan menyeluruh bug `tipe_soal` pada endpoint dan AI Review
- ✅ Dukungan UI & penilaian server-side penuh untuk Pilihan Ganda, Benar/Salah, Menjodohkan (kolom kanan acak), Pilihan Ganda Kompleks (skor proporsional), dan Campuran
- ✅ Keamanan: kunci jawaban ditahan di server hingga submit, token sesi anti-IDOR, sanitasi XSS, enkripsi API key, dan rate limiting
- ✅ Fitur edukasi: Evaluasi khusus soal jawaban salah + fitur **Kerjakan Ulang Soal Salah** (Remedial Mode Latihan), Mode Ujian vs Mode Latihan, Tingkat Kesulitan (Mudah/Sedang/HOTS), Peta Navigasi Soal & Ragu-ragu, Auto-save `localStorage`, dukungan KaTeX, cetak pembahasan, serta shortcode `[riwayat_kuis]`
- ✅ Dashboard Admin: tombol Test Koneksi API, pengaturan batas soal/rate limit/timer, dan tab Statistik & Aktivitas
- ✅ Implementasi seluruh WordPress actions & filters serta `uninstall.php`

### Version 1.1.0
- Tambah opsi kelas (1-6 SD, 7-9 SMP, 10-12 SMA) dan dukungan awal `tipe_soal`

### Version 1.0.0
- Initial release

## License

GPL v2 or later
