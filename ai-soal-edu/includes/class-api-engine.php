<?php
/**
 * API Engine Class for AI Soal Edu Plugin
 * Handles integration with OpenAI API
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_Soal_Edu_API_Engine {

    /**
     * OpenAI API endpoint
     */
    private $api_endpoint = 'https://api.openai.com/v1/chat/completions';

    /**
     * OpenAI API key
     */
    private $api_key;

    /**
     * Model to use
     */
    private $model = 'gpt-4o-mini';

    /**
     * Constructor
     */
    public function __construct() {
        $this->api_key = get_option('ai_soal_edu_openai_api_key', '');
    }

    /**
     * Initialize hooks
     */
    public function init() {
        // Add settings page or admin hooks if needed
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    /**
     * Add settings page to admin menu
     */
    public function add_settings_page() {
        add_options_page(
            __('AI Soal Edu Settings', 'ai-soal-edu'),
            __('AI Soal Edu', 'ai-soal-edu'),
            'manage_options',
            'ai-soal-edu-settings',
            array($this, 'settings_page')
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('ai_soal_edu_settings', 'ai_soal_edu_openai_api_key');
        register_setting('ai_soal_edu_settings', 'ai_soal_edu_openai_model');
    }

    /**
     * Settings page HTML
     */
    public function settings_page() {
        // Handle tab switching
        $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'settings';
        ?>
        <div class="wrap">
            <h1><?php _e('AI Soal Edu Settings', 'ai-soal-edu'); ?></h1>

            <h2 class="nav-tab-wrapper">
                <a href="?page=ai-soal-edu-settings&tab=settings" class="nav-tab <?php echo $active_tab == 'settings' ? 'nav-tab-active' : ''; ?>">
                    ⚙️ <?php _e('Settings', 'ai-soal-edu'); ?>
                </a>
                <a href="?page=ai-soal-edu-settings&tab=usage" class="nav-tab <?php echo $active_tab == 'usage' ? 'nav-tab-active' : ''; ?>">
                    📚 <?php _e('Panduan Penggunaan', 'ai-soal-edu'); ?>
                </a>
                <a href="?page=ai-soal-edu-settings&tab=troubleshooting" class="nav-tab <?php echo $active_tab == 'troubleshooting' ? 'nav-tab-active' : ''; ?>">
                    🔧 <?php _e('Troubleshooting', 'ai-soal-edu'); ?>
                </a>
            </h2>

            <?php if ($active_tab == 'settings'): ?>
                <form method="post" action="options.php">
                    <?php settings_fields('ai_soal_edu_settings'); ?>
                    <?php do_settings_sections('ai_soal_edu_settings'); ?>
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row"><?php _e('OpenAI API Key', 'ai-soal-edu'); ?></th>
                            <td>
                                <input type="password" name="ai_soal_edu_openai_api_key"
                                       value="<?php echo esc_attr(get_option('ai_soal_edu_openai_api_key')); ?>"
                                       class="regular-text" />
                                <p class="description"><?php _e('Enter your OpenAI API key here.', 'ai-soal-edu'); ?></p>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php _e('OpenAI Model', 'ai-soal-edu'); ?></th>
                            <td>
                                <select name="ai_soal_edu_openai_model" style="min-width: 300px;">
                                    <optgroup label="🟢 Tier Super Murah / Mass-Scale">
                                        <option value="gpt-5-nano" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-5-nano'); ?>>
                                            GPT-5 Nano - $0.05 input / $0.40 output (Chat sederhana, klasifikasi)
                                        </option>
                                        <option value="gpt-4.1-nano" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-4.1-nano'); ?>>
                                            GPT-4.1 Nano - $0.10 input / $0.40 output (High-throughput ringan)
                                        </option>
                                        <option value="gpt-4o-mini" <?php selected(get_option('ai_soal_edu_openai_model', 'gpt-4o-mini'), 'gpt-4o-mini'); ?>>
                                            GPT-4o Mini - $0.15 input / $0.60 output ⭐ RECOMMENDED (Chat murah, ringkas)
                                        </option>
                                    </optgroup>
                                    <optgroup label="🟡 Tier Hemat / Seimbang">
                                        <option value="gpt-5-mini" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-5-mini'); ?>>
                                            GPT-5 Mini - $0.25 input / $2.00 output (Chat kualitas bagus)
                                        </option>
                                        <option value="gpt-4.1-mini" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-4.1-mini'); ?>>
                                            GPT-4.1 Mini - $0.40 input / $1.60 output (Support chat, konten)
                                        </option>
                                    </optgroup>
                                    <optgroup label="🔵 Tier Menengah / Workhorse">
                                        <option value="gpt-5" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-5'); ?>>
                                            GPT-5 - $1.25 input / $10.00 output (Reasoning kompleks, code)
                                        </option>
                                        <option value="gpt-4.1" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-4.1'); ?>>
                                            GPT-4.1 - $2.00 input / $8.00 output (Kualitas tinggi, coding)
                                        </option>
                                    </optgroup>
                                    <optgroup label="🔴 Tier Premium / Reasoning & Heavy AI">
                                        <option value="gpt-5.4" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-5.4'); ?>>
                                            GPT-5.4 - $2.50 input / $15.00 output (Reasoning kuat, workflow)
                                        </option>
                                        <option value="gpt-5-pro" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-5-pro'); ?>>
                                            GPT-5 Pro - $15 input / $120 output (AI agent enterprise)
                                        </option>
                                    </optgroup>
                                    <optgroup label="📚 Legacy Models (Tidak Recommended)">
                                        <option value="gpt-3.5-turbo" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-3.5-turbo'); ?>>
                                            GPT-3.5 Turbo (Legacy - lebih mahal)
                                        </option>
                                        <option value="gpt-4" <?php selected(get_option('ai_soal_edu_openai_model'), 'gpt-4'); ?>>
                                            GPT-4 (Legacy - lebih mahal)
                                        </option>
                                    </optgroup>
                                </select>
                                <p class="description">
                                    <?php _e('Pilih model AI berdasarkan kebutuhan dan budget. Model dengan harga lebih murah = performa lebih sederhana.', 'ai-soal-edu'); ?><br>
                                    <strong><?php _e('Recommended untuk generate soal:', 'ai-soal-edu'); ?></strong> GPT-4o Mini ⭐ (balance harga & kualitas terbaik)
                                </p>

                                <div style="margin-top: 15px; padding: 15px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px;">
                                    <h4 style="margin-top: 0; color: #2c3e50;">💡 Panduan Pemilihan Model:</h4>
                                    <ul style="margin: 0; padding-left: 20px; color: #34495e; line-height: 1.6;">
                                        <li><strong>GPT-4o Mini</strong> - Perfect untuk generate soal SD/SMP (murah + cukup cerdas)</li>
                                        <li><strong>GPT-5 Mini</strong> - Untuk soal SMA yang lebih kompleks (kualitas lebih baik)</li>
                                        <li><strong>GPT-5</strong> - Jika budget cukup dan butuh reasoning tingkat tinggi</li>
                                        <li><strong>Hindari model Nano</strong> - Terlalu sederhana untuk soal edukasi yang baik</li>
                                    </ul>
                                    <p style="margin: 10px 0 0 0; font-size: 13px; color: #7f8c8d;">
                                        💰 <strong>Estimasi cost per 100 soal:</strong> GPT-4o Mini ≈ $0.02-0.03 | GPT-5 Mini ≈ $0.05-0.07
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button(); ?>
                </form>

            <?php elseif ($active_tab == 'usage'): ?>
                <div style="max-width: 1000px;">
                    <h2>📚 Panduan Lengkap Penggunaan Plugin AI Soal Edu</h2>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
                        <div>
                            <h3>🚀 Quick Start</h3>
                            <ol style="line-height: 1.8;">
                                <li><strong>Setup API Key:</strong> Masukkan OpenAI API key di tab Settings</li>
                                <li><strong>Pilih Model:</strong> Gunakan GPT-4o Mini (recommended)</li>
                                <li><strong>Buat Halaman:</strong> Tambahkan shortcode <code>[generate_soal]</code></li>
                                <li><strong>Test Generate:</strong> Coba generate soal untuk SD Matematika</li>
                            </ol>

                            <h3>⚙️ Konfigurasi</h3>
                            <ul style="line-height: 1.8;">
                                <li><strong>API Key:</strong> Dapatkan dari <a href="https://platform.openai.com/api-keys" target="_blank">OpenAI Platform</a></li>
                                <li><strong>Model:</strong> GPT-4o Mini untuk balance harga & kualitas</li>
                                <li><strong>Shortcode:</strong> <code>[generate_soal]</code> di halaman mana saja</li>
                            </ul>
                        </div>

                        <div>
                            <h3>🎯 Fitur Utama</h3>
                            <ul style="line-height: 1.8;">
                                <li>✅ Generate soal SD, SMP, SMA</li>
                                <li>✅ Timer 30 menit otomatis</li>
                                <li>✅ Penilaian real-time</li>
                                <li>✅ Responsive design</li>
                                <li>✅ Support guest users</li>
                                <li>✅ Pembahasan jawaban</li>
                            </ul>

                            <h3>💰 Estimasi Biaya</h3>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-top: 10px;">
                                <p style="margin: 0; font-weight: bold;">Per 100 soal generate:</p>
                                <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                                    <li>GPT-4o Mini: <strong>$0.02-0.03</strong></li>
                                    <li>GPT-5 Mini: <strong>$0.05-0.07</strong></li>
                                    <li>GPT-5: <strong>$0.25-0.30</strong></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <h3 style="margin-top: 40px;">📖 Panduan Detail</h3>

                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                        <h4>1️⃣ Setup Awal</h4>
                        <ol>
                            <li>Aktifkan plugin di menu Plugins</li>
                            <li>Pergi ke Settings → AI Soal Edu</li>
                            <li>Masukkan OpenAI API Key</li>
                            <li>Pilih model GPT-4o Mini</li>
                            <li>Save changes</li>
                        </ol>
                    </div>

                    <div style="background: #e8f8f5; padding: 20px; border-radius: 8px; margin: 20px 0;">
                        <h4>2️⃣ Buat Halaman Generate Soal</h4>
                        <ol>
                            <li>Pages → Add New</li>
                            <li>Judul: "Generate Soal AI"</li>
                            <li>Di editor: ketik <code>[generate_soal]</code></li>
                            <li>Publish halaman</li>
                        </ol>
                    </div>

                    <div style="background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;">
                        <h4>3️⃣ Cara Menggunakan</h4>
                        <ol>
                            <li>Buka halaman yang sudah dibuat</li>
                            <li>Pilih jenjang (SD/SMP/SMA)</li>
                            <li>Pilih mata pelajaran</li>
                            <li>Isi topik (opsional)</li>
                            <li>Pilih jumlah soal (5-20)</li>
                            <li>Klik "Buat Soal"</li>
                        </ol>
                    </div>

                    <div style="background: #d1ecf1; padding: 20px; border-radius: 8px; margin: 20px 0;">
                        <h4>4️⃣ Proses Kuis</h4>
                        <ul>
                            <li>⏰ Timer 30 menit akan start otomatis</li>
                            <li>📱 Responsive untuk HP dan desktop</li>
                            <li>✅ Jawaban disimpan real-time</li>
                            <li>🎯 Skor dihitung otomatis</li>
                            <li>📊 Hasil dengan pembahasan</li>
                        </ul>
                    </div>
                </div>

            <?php elseif ($active_tab == 'troubleshooting'): ?>
                <div style="max-width: 1000px;">
                    <h2>🔧 Troubleshooting Guide</h2>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
                        <div>
                            <h3>❌ Error: "OpenAI API key is not configured"</h3>
                            <p><strong>Solusi:</strong></p>
                            <ol>
                                <li>Pergi ke Settings → AI Soal Edu</li>
                                <li>Masukkan API key OpenAI yang valid</li>
                                <li>Pastikan tidak ada spasi di awal/akhir</li>
                                <li>Save changes</li>
                            </ol>

                            <h3>❌ Error: "Invalid API response format"</h3>
                            <p><strong>Solusi:</strong></p>
                            <ul>
                                <li>Cek credit OpenAI masih cukup</li>
                                <li>Coba ganti model ke GPT-4o Mini</li>
                                <li>Periksa koneksi internet</li>
                            </ul>
                        </div>

                        <div>
                            <h3>❌ Soal tidak generate / Loading terus</h3>
                            <p><strong>Solusi:</strong></p>
                            <ol>
                                <li>Refresh halaman</li>
                                <li>Cek console browser (F12)</li>
                                <li>Verifikasi API key valid</li>
                                <li>Coba model yang berbeda</li>
                            </ol>

                            <h3>⚠️ Tips Optimalisasi</h3>
                            <ul>
                                <li>Gunakan GPT-4o Mini untuk balance terbaik</li>
                                <li>Limit 10 soal per generate untuk performa</li>
                                <li>Monitor usage di dashboard OpenAI</li>
                                <li>Backup database sebelum update besar</li>
                            </ul>
                        </div>
                    </div>

                    <div style="background: #f8d7da; padding: 20px; border-radius: 8px; margin: 30px 0; border-left: 4px solid #dc3545;">
                        <h4 style="color: #721c24; margin-top: 0;">🚨 Jika Masih Bermasalah</h4>
                        <ul style="color: #721c24; margin: 0;">
                            <li>✅ Cek WordPress error logs</li>
                            <li>✅ Disable plugin lain yang konflik</li>
                            <li>✅ Update ke PHP 7.4+</li>
                            <li>✅ Contact support dengan detail error</li>
                        </ul>
                    </div>

                    <h3>📞 Support</h3>
                    <p>Jika masih ada masalah, sertakan informasi berikut:</p>
                    <ul>
                        <li>✅ Versi WordPress</li>
                        <li>✅ Versi PHP</li>
                        <li>✅ Error message lengkap</li>
                        <li>✅ Model AI yang digunakan</li>
                        <li>✅ Screenshot error</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Generate questions using OpenAI API
     */
    public function generate_questions($jenjang, $kelas, $mata_pelajaran, $tipe_soal, $topik, $jumlah_soal = 10) {
        // Validate API key
        if (empty($this->api_key)) {
            return new WP_Error('missing_api_key', __('OpenAI API key is not configured.', 'ai-soal-edu'));
        }

        // Validate inputs
        $jenjang = sanitize_text_field($jenjang);
        $kelas = intval($kelas);
        $mata_pelajaran = sanitize_text_field($mata_pelajaran);
        $topik = sanitize_text_field($topik);
        $jumlah_soal = intval($jumlah_soal);

        if ($jumlah_soal < 1 || $jumlah_soal > 20) {
            $jumlah_soal = 10; // default
        }

        // Build prompt
        $prompt = $this->build_prompt($jenjang, $kelas, $mata_pelajaran, $tipe_soal, $topik, $jumlah_soal);

        // Prepare API request
        $body = array(
            'model' => get_option('ai_soal_edu_openai_model', 'gpt-4o-mini'),
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'max_tokens' => 2000,
            'temperature' => 0.7,
        );

        $response = wp_remote_post($this->api_endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($body),
            'timeout' => 30,
        ));

        // Handle API response
        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : __('Unknown API error', 'ai-soal-edu');
            return new WP_Error('api_error', $error_message);
        }

        $data = json_decode($response_body, true);

        if (!isset($data['choices'][0]['message']['content'])) {
            // Log error for debugging
            error_log('AI Soal Edu - Invalid API response structure. Response: ' . $response_body);
            return new WP_Error('invalid_response', __('Invalid API response format.', 'ai-soal-edu'));
        }

        $content = $data['choices'][0]['message']['content'];

        // Log the content for debugging
        error_log('AI Soal Edu - OpenAI content: ' . $content);

        // Parse the JSON response
        $questions_data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Log the JSON error and content for debugging
            error_log('AI Soal Edu - JSON Parse Error: ' . json_last_error_msg());
            error_log('AI Soal Edu - Content that failed to parse: ' . $content);
            error_log('AI Soal Edu - User type: ' . (is_user_logged_in() ? 'logged_in' : 'guest'));
            error_log('AI Soal Edu - Request params: jenjang=' . $jenjang . ', kelas=' . $kelas . ', mata_pelajaran=' . $mata_pelajaran . ', topik=' . $topik . ', jumlah_soal=' . $jumlah_soal);

            // Try to extract JSON from content if it contains extra text
            $json_start = strpos($content, '{');
            $json_end = strrpos($content, '}');

            if ($json_start !== false && $json_end !== false && $json_end > $json_start) {
                $json_content = substr($content, $json_start, $json_end - $json_start + 1);
                $questions_data = json_decode($json_content, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    error_log('AI Soal Edu - Successfully recovered JSON by extracting from content');
                } else {
                    error_log('AI Soal Edu - Failed to recover JSON even after extraction');
                    return new WP_Error('json_parse_error', __('Failed to parse API response. Please try again.', 'ai-soal-edu'));
                }
            } else {
                return new WP_Error('json_parse_error', __('Failed to parse API response. Please try again.', 'ai-soal-edu'));
            }
        }

        // Validate structure
        if (!isset($questions_data['questions']) || !is_array($questions_data['questions'])) {
            return new WP_Error('invalid_structure', __('Invalid question structure in API response.', 'ai-soal-edu'));
        }

        return $questions_data;
    }

    /**
     * Generate questions with AI review and learning analysis (Premium Feature)
     */
    public function generate_questions_with_ai_review($jenjang, $kelas, $mata_pelajaran, $topik, $jumlah_soal = 10) {
        // Validate API key
        if (empty($this->api_key)) {
            return new WP_Error('missing_api_key', __('OpenAI API key is not configured.', 'ai-soal-edu'));
        }

        // Validate inputs
        $jenjang = sanitize_text_field($jenjang);
        $kelas = intval($kelas);
        $mata_pelajaran = sanitize_text_field($mata_pelajaran);
        $topik = sanitize_text_field($topik);
        $jumlah_soal = intval($jumlah_soal);

        if ($jumlah_soal < 1 || $jumlah_soal > 20) {
            $jumlah_soal = 10; // default
        }

        // Step 1: Generate questions first
        $questions_data = $this->generate_questions($jenjang, $kelas, $mata_pelajaran, $topik, $jumlah_soal);

        if (is_wp_error($questions_data)) {
            return $questions_data;
        }

        // For now, create a placeholder AI review since we don't have user answers yet
        // The actual AI review will be generated after quiz completion with real user answers
        $ai_review = $this->generate_initial_ai_review($jenjang, $kelas, $mata_pelajaran, $topik, $questions_data);

        if (is_wp_error($ai_review)) {
            // If AI review fails, still return questions but with empty review
            $ai_review = __('Maaf, analisis AI sementara tidak tersedia. Silakan lanjutkan dengan soal yang sudah dibuat.', 'ai-soal-edu');
        }

        return array(
            'questions_data' => $questions_data,
            'ai_review' => $ai_review
        );
    }

    /**
     * Generate AI review based on actual student performance (called after quiz completion)
     */
    public function generate_performance_ai_review($jenjang, $kelas, $mata_pelajaran, $topik, $questions_data, $user_answers, $score) {
        return $this->generate_ai_review($jenjang, $kelas, $mata_pelajaran, $topik, $questions_data, $user_answers, $score);
    }

    /**
     * Generate initial AI review before quiz (general analysis)
     */
    private function generate_initial_ai_review($jenjang, $kelas, $mata_pelajaran, $topik, $questions_data) {
        // Build initial AI review prompt with HTML output format
        $review_prompt = "Sebagai AI tutor edukasi, berikan analisis pembelajaran awal untuk siswa {$jenjang} kelas {$kelas} tentang materi {$mata_pelajaran}";

        if (!empty($topik)) {
            $review_prompt .= ", topik {$topik}";
        }

        $review_prompt .= ".

INSTRUKSI PENTING:
- Output HARUS berupa HTML yang valid dan siap ditampilkan
- GUNAKAN tag HTML seperti <h3>, <p>, <ul>, <li>, <strong> untuk formatting
- JANGAN gunakan markdown syntax seperti #, **, *, dll
- MULAI langsung dengan konten HTML tanpa wrapper div
- Berikan analisis umum sebelum siswa mengerjakan soal

Buat analisis pembelajaran yang mencakup:

<h3>🎯 Persiapan Mengerjakan Soal</h3>
<p>Berikan tips dan motivasi untuk siswa sebelum mengerjakan soal matematika.</p>

<h3>🧠 Konsep Utama</h3>
<p>Jelaskan konsep-konsep penting yang akan diujikan dalam soal-soal ini.</p>

<h3>💡 Strategi Mengerjakan</h3>
<ul>
<li>Tips praktis untuk menjawab soal matematika</li>
<li>Cara menghindari kesalahan umum</li>
</ul>

<h3>🎉 Semangat Belajar!</h3>
<p>Motivasi positif untuk siswa agar percaya diri mengerjakan soal.</p>

Gunakan bahasa Indonesia yang encouraging dan mudah dipahami siswa kelas {$kelas}.";

        // Prepare API request for initial AI review
        $body = array(
            'model' => get_option('ai_soal_edu_openai_model', 'gpt-4o-mini'),
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $review_prompt
                )
            ),
            'max_tokens' => 800,
            'temperature' => 0.7,
        );

        $response = wp_remote_post($this->api_endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($body),
            'timeout' => 30,
        ));

        // Handle API response
        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : __('Unknown API error', 'ai-soal-edu');
            return new WP_Error('api_error', $error_message);
        }

        $data = json_decode($response_body, true);

        if (!isset($data['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_response', __('Invalid API response format.', 'ai-soal-edu'));
        }

        return $data['choices'][0]['message']['content'];
    }

    /**
     * Generate AI review and learning analysis based on student's performance
     */
    private function generate_ai_review($jenjang, $kelas, $mata_pelajaran, $topik, $questions_data, $user_answers = array(), $score = 0) {
        // Build AI review prompt with HTML output format - focus on reviewing student answers
        $review_prompt = "Sebagai AI tutor edukasi, berikan REVIEW DETAIL terhadap jawaban siswa {$jenjang} kelas {$kelas} pada materi {$mata_pelajaran}";

        if (!empty($topik)) {
            $review_prompt .= ", topik {$topik}";
        }

        $review_prompt .= ".

INSTRUKSI PENTING:
- Output HARUS berupa HTML yang valid dan siap ditampilkan
- GUNAKAN tag HTML seperti <h3>, <p>, <ul>, <li>, <strong>, <em> untuk formatting
- JANGAN gunakan markdown syntax seperti #, **, *, dll
- MULAI langsung dengan konten HTML tanpa wrapper div
- FOKUS pada review jawaban siswa, bukan analisis umum

Siswa mendapat skor: {$score}/100

Buat review yang mencakup:

<h3>📊 Review Jawaban Siswa</h3>
<p>Berikan review detail untuk setiap soal yang dijawab siswa. Identifikasi soal yang salah dan berikan penjelasan mengapa jawaban tersebut salah, lalu berikan jawaban yang benar.</p>

<h3>🔍 Analisis Kesalahan</h3>
<p>Analisis pola kesalahan yang dibuat siswa dan konsep yang perlu diperbaiki.</p>

<h3>💡 Pembelajaran dari Kesalahan</h3>
<ul>
<li>Jelaskan konsep-konsep penting yang masih lemah berdasarkan kesalahan siswa</li>
<li>Berikan tips khusus untuk menghindari kesalahan serupa</li>
</ul>

<h3>🎯 Strategi Perbaikan</h3>
<ul>
<li>Cara efektif untuk memahami konsep yang masih sulit</li>
<li>Latihan tambahan yang disarankan</li>
</ul>

<h3>🌟 Motivasi & Semangat</h3>
<p>Berikan motivasi positif dan encouragement untuk terus belajar.</p>

Detail soal dan jawaban siswa:
";

        // Add questions with student answers for review
        $questions = $questions_data['questions'];
        $total_questions = count($questions);
        $correct_answers = 0;

        foreach ($questions as $index => $question) {
            $question_number = $index + 1;
            $student_answer = isset($user_answers[$question_number]) ? $user_answers[$question_number] : 'Tidak dijawab';
            $correct_answer = $question['correct_answer'];

            $is_correct = strtoupper($student_answer) === strtoupper($correct_answer);
            if ($is_correct) $correct_answers++;

            $status = $is_correct ? '<strong style="color: #28a745;">✓ BENAR</strong>' : '<strong style="color: #dc3545;">✗ SALAH</strong>';

            $review_prompt .= "\n<h4>Soal {$question_number} {$status}</h4>\n";
            $review_prompt .= "<p><strong>Pertanyaan:</strong> {$question['question']}</p>\n";

            $options_text = "";
            foreach ($question['options'] as $key => $value) {
                $marker = "";
                if (strtoupper($key) === strtoupper($student_answer)) {
                    $marker .= " ← Jawaban siswa";
                }
                if (strtoupper($key) === strtoupper($correct_answer)) {
                    $marker .= " ← Jawaban benar";
                }
                $options_text .= "{$key}) {$value}{$marker}; ";
            }
            $review_prompt .= "<p><strong>Opsi:</strong> {$options_text}</p>\n";

            if (!$is_correct) {
                $review_prompt .= "<p><strong>Jawaban siswa:</strong> {$student_answer}</p>\n";
                $review_prompt .= "<p><strong>Jawaban benar:</strong> {$correct_answer}</p>\n";
                $review_prompt .= "<p><em>Siswa perlu menjelaskan mengapa jawaban {$student_answer} salah dan {$correct_answer} benar.</em></p>\n";
            }

            if (!empty($question['explanation'])) {
                $review_prompt .= "<p><strong>Pembahasan:</strong> {$question['explanation']}</p>\n";
            }
        }

        $review_prompt .= "\n<p><strong>Ringkasan:</strong> Siswa menjawab {$correct_answers} dari {$total_questions} soal dengan benar (skor: {$score}/100).</p>\n";
        $review_prompt .= "\n<p><strong>Berikan review yang konstruktif dan membantu siswa belajar dari kesalahannya.</strong> Gunakan bahasa Indonesia yang encouraging dan mudah dipahami siswa kelas {$kelas}.</p>";

        // Prepare API request for AI review
        $body = array(
            'model' => get_option('ai_soal_edu_openai_model', 'gpt-4o-mini'),
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $review_prompt
                )
            ),
            'max_tokens' => 1000,
            'temperature' => 0.7,
        );

        $response = wp_remote_post($this->api_endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($body),
            'timeout' => 30,
        ));

        // Handle API response
        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : __('Unknown API error', 'ai-soal-edu');
            return new WP_Error('api_error', $error_message);
        }

        $data = json_decode($response_body, true);

        if (!isset($data['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_response', __('Invalid API response format.', 'ai-soal-edu'));
        }

        return $data['choices'][0]['message']['content'];
    }

    /**
     * Build prompt for OpenAI based on question type
     */
    private function build_prompt($jenjang, $kelas, $mata_pelajaran, $tipe_soal, $topik, $jumlah_soal) {
        $prompt = "Buatkan {$jumlah_soal} soal {$this->get_tipe_soal_label($tipe_soal)} untuk jenjang {$jenjang} kelas {$kelas}, mata pelajaran {$mata_pelajaran}";

        if (!empty($topik)) {
            $prompt .= ", topik {$topik}";
        }

        $prompt .= ".";

        // Add specific instructions based on question type
        switch ($tipe_soal) {
            case 'pilihan-ganda':
                $prompt .= $this->build_pilihan_ganda_prompt($jumlah_soal);
                break;

            case 'benar-salah':
                $prompt .= $this->build_benar_salah_prompt($jumlah_soal);
                break;

            case 'menjodohkan':
                $prompt .= $this->build_menjodohkan_prompt($jumlah_soal);
                break;

            case 'pilihan-ganda-kompleks':
                $prompt .= $this->build_pilihan_ganda_kompleks_prompt($jumlah_soal);
                break;

            default:
                $prompt .= $this->build_pilihan_ganda_prompt($jumlah_soal);
                break;
        }

        return $prompt;
    }

    /**
     * Get human-readable label for question type
     */
    private function get_tipe_soal_label($tipe_soal) {
        $labels = array(
            'pilihan-ganda' => 'pilihan ganda (A/B/C/D)',
            'benar-salah' => 'benar/salah (True/False)',
            'menjodohkan' => 'menjodohkan (matching)',
            'pilihan-ganda-kompleks' => 'pilihan ganda kompleks (multiple correct answers)'
        );

        return isset($labels[$tipe_soal]) ? $labels[$tipe_soal] : 'pilihan ganda';
    }

    /**
     * Build prompt for multiple choice questions
     */
    private function build_pilihan_ganda_prompt($jumlah_soal) {
        return "

INSTRUKSI KHUSUS UNTUK VARIASI JAWABAN:
- JAWABAN BENAR HARUS BERVARIASI dan TIDAK TERKONSENTRASI di satu opsi
- Distribusikan jawaban benar secara MERATA di antara A, B, C, D
- Pastikan setiap opsi (A, B, C, D) mendapat kesempatan sebagai jawaban benar
- Hindari pola dimana A selalu benar atau B selalu benar
- Untuk {$jumlah_soal} soal, distribusikan jawaban benar secara seimbang

INSTRUKSI PENTING:
- Output HARUS berupa JSON murni tanpa teks tambahan apapun di luar JSON
- JANGAN tambahkan kata-kata seperti 'Berikut adalah soal-soal:' atau 'JSON:' di awal
- JANGAN tambahkan penjelasan atau komentar di luar struktur JSON
- MULAI langsung dengan karakter '{' dan AKHIRI dengan karakter '}'

Format output JSON yang valid:
{
  \"questions\": [
    {
      \"id\": 1,
      \"question\": \"Pertanyaan lengkap di sini?\",
      \"options\": {
        \"A\": \"Opsi A\",
        \"B\": \"Opsi B\",
        \"C\": \"Opsi C\",
        \"D\": \"Opsi D\"
      },
      \"correct_answer\": \"A\",
      \"explanation\": \"Penjelasan lengkap mengapa jawaban tersebut benar dan mengapa yang lain salah.\"
    }
  ]
}

Persyaratan:
- Soal sesuai dengan kurikulum jenjang dan kelas yang dipilih
- Tingkat kesulitan sesuai dengan kemampuan siswa
- Jawaban benar hanya satu dan BERVARIASI (A, B, C, D secara merata)
- Setiap opsi memiliki peluang yang sama untuk menjadi jawaban benar
- Penjelasan detail dan edukatif sesuai level pemahaman siswa
- JSON harus valid dan dapat diparse tanpa kesalahan";
    }

    /**
     * Build prompt for true/false questions
     */
    private function build_benar_salah_prompt($jumlah_soal) {
        return "

INSTRUKSI KHUSUS:
- Setiap soal berupa pernyataan yang harus dinilai BENAR atau SALAH
- Jawaban benar harus bervariasi (sebagian benar, sebagian salah)
- Buat pernyataan yang menantang dan tidak terlalu jelas
- Sertakan penjelasan mengapa pernyataan tersebut benar atau salah

INSTRUKSI PENTING:
- Output HARUS berupa JSON murni tanpa teks tambahan apapun di luar JSON
- MULAI langsung dengan karakter '{' dan AKHIRI dengan karakter '}'

Format output JSON yang valid:
{
  \"questions\": [
    {
      \"id\": 1,
      \"question\": \"Pernyataan lengkap di sini?\",
      \"options\": {
        \"A\": \"Benar\",
        \"B\": \"Salah\"
      },
      \"correct_answer\": \"A\",
      \"explanation\": \"Penjelasan mengapa pernyataan ini benar/salah.\"
    }
  ]
}

Persyaratan:
- Soal berupa pernyataan yang perlu dinilai benar/salah
- Jawaban bervariasi antara benar dan salah
- Penjelasan detail dan edukatif
- Tingkat kesulitan sesuai jenjang dan kelas";
    }

    /**
     * Build prompt for matching questions
     */
    private function build_menjodohkan_prompt($jumlah_soal) {
        return "

INSTRUKSI KHUSUS:
- Buat soal menjodohkan dengan 2 kolom (misalnya: istilah → pengertian)
- Setiap soal memiliki 4-6 pasangan yang perlu dicocokkan
- Siswa harus memasangkan item dari kolom kiri ke kolom kanan
- Pastikan hanya ada satu pasangan yang benar untuk setiap item

INSTRUKSI PENTING:
- Output HARUS berupa JSON murni tanpa teks tambahan apapun di luar JSON
- MULAI langsung dengan karakter '{' dan AKHIRI dengan karakter '}'

Format output JSON yang valid:
{
  \"questions\": [
    {
      \"id\": 1,
      \"question\": \"Jodohkanlah item di kolom kiri dengan yang tepat di kolom kanan:\",
      \"pairs\": {
        \"1\": {\"left\": \"Item kiri 1\", \"right\": \"Item kanan 1\"},
        \"2\": {\"left\": \"Item kiri 2\", \"right\": \"Item kanan 2\"},
        \"3\": {\"left\": \"Item kiri 3\", \"right\": \"Item kanan 3\"},
        \"4\": {\"left\": \"Item kiri 4\", \"right\": \"Item kanan 4\"}
      },
      \"correct_matches\": {
        \"1\": \"1\",
        \"2\": \"2\",
        \"3\": \"3\",
        \"4\": \"4\"
      },
      \"explanation\": \"Penjelasan cara menjodohkan dengan benar.\"
    }
  ]
}

Persyaratan:
- Format khusus untuk soal menjodohkan
- Jelas dan mudah dipahami siswa
- Tingkat kesulitan sesuai jenjang dan kelas";
    }

    /**
     * Build prompt for complex multiple choice (multiple correct answers)
     */
    private function build_pilihan_ganda_kompleks_prompt($jumlah_soal) {
        return "

INSTRUKSI KHUSUS:
- Setiap soal memiliki LEBIH DARI SATU jawaban yang benar
- Siswa harus memilih semua opsi yang benar
- Minimal 2 jawaban benar, maksimal 3 jawaban benar per soal
- Opsi-opsi harus menantang dan memerlukan pemahaman mendalam

INSTRUKSI PENTING:
- Output HARUS berupa JSON murni tanpa teks tambahan apapun di luar JSON
- MULAI langsung dengan karakter '{' dan AKHIRI dengan karakter '}'

Format output JSON yang valid:
{
  \"questions\": [
    {
      \"id\": 1,
      \"question\": \"Pertanyaan lengkap di sini? (Pilih semua yang benar)\",
      \"options\": {
        \"A\": \"Opsi A\",
        \"B\": \"Opsi B\",
        \"C\": \"Opsi C\",
        \"D\": \"Opsi D\"
      },
      \"correct_answer\": [\"A\", \"C\"],
      \"explanation\": \"Penjelasan mengapa A dan C benar, sedangkan B dan D salah.\"
    }
  ]
}

Persyaratan:
- correct_answer berupa ARRAY yang berisi multiple jawaban benar
- Siswa harus memilih semua jawaban yang benar
- Penjelasan detail untuk setiap opsi
- Tingkat kesulitan lebih tinggi dari soal biasa";
    }

    /**
     * Test API connection
     */
    public function test_connection() {
        if (empty($this->api_key)) {
            return new WP_Error('missing_api_key', __('API key not configured.', 'ai-soal-edu'));
        }

        $body = array(
            'model' => 'gpt-3.5-turbo',
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => 'Hello, just testing connection. Reply with "Connection successful".'
                )
            ),
            'max_tokens' => 10,
        );

        $response = wp_remote_post($this->api_endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($body),
            'timeout' => 10,
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);

        if ($response_code === 200) {
            return array('success' => true, 'message' => __('Connection successful!', 'ai-soal-edu'));
        } else {
            $response_body = wp_remote_retrieve_body($response);
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : __('Connection failed.', 'ai-soal-edu');
            return new WP_Error('connection_failed', $error_message);
        }
    }
}