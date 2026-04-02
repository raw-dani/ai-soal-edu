# Rencana Pembuatan Plugin "AI Generator Soal" untuk WordPress

## 1. Analisis Kelayakan
Berdasarkan desain sistem yang diberikan, **flow tersebut sangat memungkinkan untuk dibuat**. Arsitektur tiga lapisan (Frontend, Backend, AI Engine) adalah pendekatan yang tepat untuk:
- Menjaga keamanan API Key di server
- Mendistribusikan beban kerja (scoring di browser, generate di server)
- Memastikan responsivitas aplikasi

## 2. Teknologi yang Digunakan
- **Backend**: PHP 7.4+, WordPress 5.9+, WP REST API/AJAX
- **Frontend**: HTML5, CSS3, Vanilla JavaScript (ES6+)
- **Database**: MySQL/MariaDB dengan tabel kustom
- **AI Engine**: OpenAI API (GPT-3.5/4)
- **Development Environment**: WordPress lokal (XAMPP/WAMP/MAMP)

## 3. Struktur Direktori Plugin
```
ai-soal-edu/
├── ai-soal-edu.php           # File utama plugin
├── includes/
│   ├── class-db-handler.php  # Manajemen database
│   ├── class-api-engine.php  # Integrasi OpenAI API
│   ├── class-shortcodes.php  # Registrasi shortcode
│   └── class-endpoints.php   # AJAX/REST API endpoints
├── assets/
│   ├── css/style.css         # Styling frontend
│   └── js/app.js             # Logika frontend
└── templates/
    ├── form-generator.php    # Form input soal
    └── quiz-board.php        # Tampilan kuis
```

## 4. Detail Implementasi per File

### 4.1. ai-soal-edu.php (File Utama)
- Registrasi plugin dengan WordPress
- Hook activation/deactivation
- Load dependencies (class files)
- Define constants (version, paths)
- Initialize plugin components

### 4.2. class-db-handler.php
- Membuat tabel kustom saat plugin diaktifkan:
  - `wp_ai_quiz_sessions`
  - `wp_ai_quiz_results`
- Method CRUD untuk operasi database
- Validasi schema dengan dbDelta()

### 4.3. class-api-engine.php
- Konfigurasi OpenAI API (endpoint, model, parameters)
- Method `generate_questions()` untuk mengirim prompt ke OpenAI
- Parsing response JSON dari OpenAI
- Error handling dan retry logic
- Rate limiting consideration

### 4.4. class-shortcodes.php
- Registrasi shortcode `[generate_soal]`
- Render form generator dengan template
- Enqueue scripts dan styles
- Localize script untuk AJAX URL dan nonce

### 4.5. class-endpoints.php
- Registrasi AJAX handler:
  - `wp_ajax_generate_soal` (untuk user login)
  - `wp_ajax_nopriv_generate_soal` (untuk guest)
  - `wp_ajax_save_quiz_result`
- Validasi nonce untuk keamanan
- Sanitasi input data
- Return JSON response

### 4.6. style.css
- Responsive design (mobile-first)
- Styling form generator
- Styling quiz board dengan timer
- Animasi loading
- Modal untuk hasil dan pembahasan

### 4.7. app.js
- Event handling untuk form submission
- AJAX request ke backend
- Timer countdown untuk kuis
- Local scoring (tanpa server load)
- Display questions dan options
- Save result ke server
- Show discussion/answer key

### 4.8. form-generator.php
- Form dengan dropdown:
  - Jenjang (SD/SMP/SMA)
  - Mata Pelajaran (dinamis berdasarkan jenjang)
  - Jumlah soal (5/10/15/20)
- Input topik/bab
- Tombol generate

### 4.9. quiz-board.php
- Tampilan soal satu per satu atau semua sekaligus
- Timer countdown
- Navigasi soal (next/previous)
- Tombol submit
- Modal hasil skor
- Modal pembahasan

## 5. Alur Kerja Detail

### Tahap 1: Input
1. Siswa membuka halaman dengan shortcode `[generate_soal]`
2. Memilih jenjang, mata pelajaran, topik, jumlah soal
3. Klik "Buat Soal"

### Tahap 2: Loading & Validasi
1. JavaScript disable tombol, tampilkan loading
2. AJAX POST ke `admin-ajax.php` dengan action `generate_soal`
3. Data dikirim: jenjang, mapel, topik, jumlah_soal, nonce

### Tahap 3: Eksekusi Server
1. WordPress terima request, validasi nonce
2. class-api-engine.php rakit prompt untuk OpenAI
3. Kirim request ke OpenAI API
4. Terima response JSON, validasi format
5. Simpan ke tabel `wp_ai_quiz_sessions`
6. Return JSON ke browser

### Tahap 4: Ujian
1. Browser terima JSON soal
2. Render quiz board dengan soal
3. Timer mulai countdown
4. Siswa jawab secara lokal (data di memory browser)

### Tahap 5: Penilaian
1. Siswa klik "Selesai" atau timer habis
2. JavaScript hitung skor lokal
3. AJAX POST simpan hasil ke `wp_ai_quiz_results`
4. Tampilkan skor dan pembahasan

## 6. Database Schema

### Tabel 1: wp_ai_quiz_sessions
```sql
CREATE TABLE wp_ai_quiz_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT DEFAULT 0,
  parameter VARCHAR(255),
  soal_json LONGTEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### Tabel 2: wp_ai_quiz_results
```sql
CREATE TABLE wp_ai_quiz_results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT,
  user_id BIGINT DEFAULT 0,
  skor INT,
  jawaban_siswa TEXT,
  completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (session_id) REFERENCES wp_ai_quiz_sessions(id)
);
```

## 7. Prompt Engineering untuk OpenAI
Contoh prompt yang akan dikirim:
```
Buatkan 10 soal pilihan ganda untuk jenjang SMA, mata pelajaran Matematika, topik Aljabar.
Format JSON dengan struktur:
{
  "questions": [
    {
      "id": 1,
      "question": "Pertanyaan...",
      "options": {
        "A": "Opsi A",
        "B": "Opsi B",
        "C": "Opsi C",
        "D": "Opsi D"
      },
      "correct_answer": "A",
      "explanation": "Penjelasan jawaban..."
    }
  ]
}
```

## 8. Keamanan yang Perlu Diperhatikan
1. **Nonce Verification**: Setiap AJAX request divalidasi nonce
2. **Input Sanitization**: Semua input di-sanitize
3. **API Key Protection**: Disimpan di database, tidak diekspos ke frontend
4. **Rate Limiting**: Batasi request per IP/user
5. **Capability Check**: Hanya user dengan capability tertentu yang bisa generate

## 9. Fitur Tambahan (Opsional)
- Riwayat kuis per user
- Export hasil ke PDF/Excel
- Statistik performa
- Bank soal (simpan soal yang pernah di-generate)
- Multi bahasa (Indonesia/Inggris)
- Timer yang bisa dikustomisasi
- Randomisasi urutan soal dan opsi

## 10. Langkah Implementasi

### Fase 1: Setup & Database (Minggu 1)
1. Buat struktur direktori plugin
2. Buat file utama plugin
3. Implementasikan class-db-handler.php
4. Test aktivasi plugin dan pembuatan tabel

### Fase 2: Backend API (Minggu 2)
1. Implementasikan class-api-engine.php
2. Implementasikan class-endpoints.php
3. Test integrasi dengan OpenAI API
4. Test AJAX endpoint

### Fase 3: Frontend (Minggu 3)
1. Implementasikan class-shortcodes.php
2. Buat template form-generator.php
3. Buat template quiz-board.php
4. Implementasikan style.css
5. Implementasikan app.js

### Fase 4: Testing & Refinement (Minggu 4)
1. End-to-end testing
2. Bug fixing
3. Performance optimization
4. Security audit
5. Documentation

## 11. Prasyarat Development
1. WordPress development environment (XAMPP/WAMP/MAMP)
2. OpenAI API key dengan credit
3. Code editor (VS Code recommended)
4. Browser dengan developer tools
5. Git untuk version control

## 12. Estimasi Waktu
- Setup & Database: 2-3 hari
- Backend API: 3-4 hari
- Frontend: 4-5 hari
- Testing & Refinement: 3-4 hari
- **Total: 12-16 hari**

## 13. Risiko dan Mitigasi
1. **OpenAI API Rate Limit**: Implementasi caching dan retry logic
2. **Response Format Tidak Konsisten**: Validasi ketat dan fallback
3. **Performance Issue**: Optimasi query database, caching
4. **Security Vulnerability**: Follow WordPress security best practices

## 14. Next Steps
1. Set up development environment
2. Create plugin directory structure
3. Start with file utama plugin
4. Iterative development per fase
5. Continuous testing

---

**Catatan**: Rencana ini dapat disesuaikan berdasarkan kebutuhan spesifik dan feedback selama pengembangan.