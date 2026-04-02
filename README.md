# Plugin AI Generator Soal untuk WordPress

Plugin WordPress untuk menghasilkan soal ujian SD, SMP, SMA secara otomatis menggunakan AI OpenAI.

## Fitur Utama

- ✅ Generate soal SD (Kelas 1-6), SMP (Kelas 7-9), SMA (Kelas 10-12)
- ✅ Tingkat kesulitan disesuaikan dengan jenjang dan kelas
- ✅ Antarmuka user-friendly dengan timer 30 menit
- ✅ Penilaian akurat berdasarkan jawaban benar
- ✅ Simpan hasil kuis dan data sesi di database
- ✅ Responsive design untuk mobile dan desktop
- ✅ Keamanan API key terjaga di server
- ✅ Mendukung guest dan user login

## Persyaratan Sistem

- WordPress 5.9+
- PHP 7.4+
- MySQL/MariaDB
- OpenAI API key (GPT-3.5 Turbo atau GPT-4)

## Instalasi

1. **Download atau Clone Repository**
   ```bash
   git clone https://github.com/yourusername/ai-soal-edu.git
   ```

2. **Upload ke WordPress**
   - Copy folder `ai-soal-edu` ke `wp-content/plugins/`
   - Atau upload ZIP file melalui WordPress Admin > Plugins > Add New

3. **Aktifkan Plugin**
   - Masuk ke WordPress Admin > Plugins
   - Cari "AI Generator Soal Edu"
   - Klik "Activate"

4. **Konfigurasi API Key**
   - Pergi ke Settings > AI Soal Edu
   - Masukkan OpenAI API Key Anda
   - Pilih model AI (GPT-3.5 Turbo recommended untuk cost efficiency)

## Cara Penggunaan

### 1. Buat Halaman untuk Generator Soal

1. Buat halaman baru di WordPress Admin > Pages > Add New
2. Beri judul, misalnya "Generate Soal AI"
3. Di editor, tambahkan shortcode:
   ```shortcode
   [generate_soal]
   ```
4. Publish halaman

### 2. Akses Public (Guest Users)

✅ **Plugin dapat diakses public tanpa login**
- Guest users bisa menggunakan semua fitur
- **Batasan**: Maksimal 5 soal per generate
- Jika ingin generate >5 soal, harus daftar/login

### 3. Penggunaan untuk Siswa

1. Siswa membuka halaman yang berisi shortcode
2. Memilih jenjang pendidikan (SD/SMP/SMA)
3. Memilih kelas sesuai jenjang:
   - SD: Kelas 1-6
   - SMP: Kelas 7-9
   - SMA: Kelas 10-12
4. Memilih mata pelajaran
5. Input topik/bab (opsional)
6. Pilih jumlah soal:
   - **Guest**: 5 soal maksimal
   - **User Login**: 5-20 soal (tanpa batas)
7. Klik "Buat Soal"

### 4. Keuntungan Akses Public

- ✅ **Zero friction** - langsung bisa pakai tanpa registrasi
- ✅ **Lead generation** - dorong konversi ke user terdaftar
- ✅ **SEO friendly** - konten bisa diindex search engine
- ✅ **Social sharing** - mudah disebarkan

### 3. Proses Kuis

- Soal akan digenerate oleh AI
- Timer 30 menit akan berjalan
- Siswa menjawab di browser
- Skor dihitung otomatis
- Hasil disimpan ke database

## Struktur Database

Plugin akan membuat 2 tabel otomatis saat aktivasi:

### wp_ai_quiz_sessions
| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| id | INT | Primary Key |
| user_id | BIGINT | ID user WordPress (0 untuk guest) |
| parameter | VARCHAR(255) | Parameter input siswa |
| soal_json | LONGTEXT | Data soal dalam format JSON |
| created_at | DATETIME | Waktu generate |

### wp_ai_quiz_results
| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| id | INT | Primary Key |
| session_id | INT | Foreign Key ke sessions |
| user_id | BIGINT | ID user |
| skor | INT | Nilai akhir (0-100) |
| jawaban_siswa | TEXT | Jawaban dalam JSON |
| completed_at | DATETIME | Waktu selesai |

## Shortcode Parameters

```php
[generate_soal jenjang="SMA" mapel="matematika"]
```

**Available parameters:**
- `jenjang`: Pre-select jenjang (SD/SMP/SMA)
- `mapel`: Pre-select mata pelajaran

## API Reference

### AJAX Endpoints

#### Generate Soal
```
Action: generate_soal
Method: POST
Parameters:
- jenjang (required) - SD/SMP/SMA
- kelas (required) - 1-6 untuk SD, 7-9 untuk SMP, 10-12 untuk SMA
- mata_pelajaran (required)
- topik (optional)
- jumlah_soal (optional, default: 10)
- nonce (required)
```

#### Save Quiz Result
```
Action: save_quiz_result
Method: POST
Parameters:
- session_id (required)
- skor (required)
- jawaban_siswa (required)
- nonce (required)
```

## Keamanan

- Semua AJAX request divalidasi dengan WordPress nonce
- Input data disanitasi
- API key disimpan terenkripsi di database
- Rate limiting untuk mencegah abuse

## Troubleshooting

### Plugin Tidak Aktif
- Pastikan PHP version 7.4+
- Check error log WordPress
- Verifikasi file permissions

### API Tidak Bekerja
- Pastikan OpenAI API key valid
- Check credit balance di OpenAI
- Verifikasi koneksi internet
- Test dengan endpoint lain

### Soal Tidak Generate
- Check OpenAI API limits
- Verify prompt format
- Check error logs

## Development

### File Structure
```
ai-soal-edu/
├── ai-soal-edu.php           # Main plugin file
├── includes/
│   ├── class-db-handler.php  # Database operations
│   ├── class-api-engine.php  # OpenAI integration
│   ├── class-shortcodes.php  # Shortcode handlers
│   └── class-endpoints.php   # AJAX endpoints
├── assets/
│   ├── css/style.css         # Frontend styles
│   └── js/app.js             # Frontend scripts
└── templates/
    ├── form-generator.php    # Form template
    └── quiz-board.php        # Quiz template
```

### Hooks & Filters

**Actions:**
- `ai_soal_edu_before_generate` - Before generating questions
- `ai_soal_edu_after_generate` - After generating questions
- `ai_soal_edu_before_save_result` - Before saving quiz result
- `ai_soal_edu_after_save_result` - After saving quiz result

**Filters:**
- `ai_soal_edu_prompt_template` - Modify AI prompt
- `ai_soal_edu_jenjang_options` - Modify jenjang options
- `ai_soal_edu_mapel_options` - Modify mata pelajaran options

## Changelog

### Version 1.1.0
- ✅ Tambah opsi kelas (1-6 SD, 7-9 SMP, 10-12 SMA)
- ✅ Tingkat kesulitan disesuaikan dengan kelas
- ✅ Perbaikan perhitungan skor yang akurat
- ✅ Update UI form dengan cascading dropdowns
- ✅ Enhanced AI prompt dengan informasi kelas

### Version 1.0.0
- Initial release
- Basic AI question generation
- Frontend quiz interface
- Database storage
- Admin settings page

## Support

Untuk support atau pertanyaan:
- Email: your-email@example.com
- GitHub Issues: https://github.com/yourusername/ai-soal-edu/issues

## License

GPL v2 or later

## Credits

- OpenAI untuk GPT models
- WordPress community
- Developer: Your Name