<?php
/**
 * Shortcodes Class for AI Soal Edu Plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_Soal_Edu_Shortcodes {

    /**
     * Constructor
     */
    public function __construct() {
        // Constructor can be empty if using init method
    }

    /**
     * Initialize hooks
     */
    public function init() {
        add_shortcode('generate_soal', array($this, 'render_generate_soal'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Render generate soal shortcode
     */
    public function render_generate_soal($atts) {
        // Default attributes
        $atts = shortcode_atts(array(
            'jenjang' => '', // Pre-set jenjang if needed
            'mapel' => '',   // Pre-set mata pelajaran if needed
        ), $atts, 'generate_soal');

        // Allow public access - both logged in and guest users can use this
        // No permission check needed for basic access

        // Start output buffering
        ob_start();

        // Include template
        $this->load_template('form-generator', array(
            'atts' => $atts,
        ));

        // Return buffered content
        return ob_get_clean();
    }

    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        // Only enqueue on pages with the shortcode
        global $post;
        if (!is_a($post, 'WP_Post') || !has_shortcode($post->post_content, 'generate_soal')) {
            return;
        }

        // Enqueue CSS
        wp_enqueue_style(
            'ai-soal-edu-style',
            AI_SOAL_EDU_PLUGIN_URL . 'assets/css/style.css',
            array(),
            AI_SOAL_EDU_VERSION,
            'all'
        );

        // Enqueue JavaScript
        wp_enqueue_script(
            'ai-soal-edu-script',
            AI_SOAL_EDU_PLUGIN_URL . 'assets/js/app.js',
            array('jquery'),
            AI_SOAL_EDU_VERSION,
            true
        );

        // Localize script with AJAX data
        wp_localize_script('ai-soal-edu-script', 'ai_soal_edu_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ai_soal_edu_nonce'),
            'is_logged_in' => is_user_logged_in(),
            'max_soal_guest' => 5,
            'login_url' => wp_login_url(),
            'register_url' => wp_registration_url(),
            'strings' => array(
                'generating' => __('Generating questions...', 'ai-soal-edu'),
                'loading' => __('Loading...', 'ai-soal-edu'),
                'error' => __('An error occurred. Please try again.', 'ai-soal-edu'),
                'submit_quiz' => __('Submit Quiz', 'ai-soal-edu'),
                'time_up' => __('Time is up!', 'ai-soal-edu'),
                'confirm_submit' => __('Are you sure you want to submit your quiz?', 'ai-soal-edu'),
                'guest_limit' => __('Pengguna guest hanya bisa generate maksimal 5 soal. Silakan daftar/login untuk akses penuh.', 'ai-soal-edu'),
            ),
        ));
    }

    /**
     * Load template file
     */
    private function load_template($template_name, $args = array()) {
        // Extract variables to template scope
        if (!empty($args)) {
            extract($args);
        }

        // Template path
        $template_path = AI_SOAL_EDU_PLUGIN_DIR . 'templates/' . $template_name . '.php';

        // Check if template exists
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback if template doesn't exist
            echo '<p>' . sprintf(__('Template %s not found.', 'ai-soal-edu'), $template_name) . '</p>';
        }
    }


    /**
     * Get available jenjang options
     */
    public function get_jenjang_options() {
        return array(
            'SD' => __('Sekolah Dasar', 'ai-soal-edu'),
            'SMP' => __('Sekolah Menengah Pertama', 'ai-soal-edu'),
            'SMA' => __('Sekolah Menengah Atas', 'ai-soal-edu'),
        );
    }

    /**
     * Get mata pelajaran options by jenjang and kelas
     */
    public function get_mapel_options($jenjang = '', $kelas = 0) {
        $options = array();

        // Convert kelas to int for comparison
        $kelas = intval($kelas);

        switch ($jenjang) {
            case 'SD':
                if ($kelas >= 1 && $kelas <= 2) {
                    // Kelas 1-2 SD
                    $options = array(
                        'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'matematika' => __('Matematika', 'ai-soal-edu'),
                        'pjok' => __('Pendidikan Jasmani, Olahraga, dan Kesehatan', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'seni-tari' => __('Seni Tari', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 3 && $kelas <= 4) {
                    // Kelas 3-4 SD
                    $options = array(
                        'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris' => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas' => __('Ilmu Pengetahuan Alam dan Sosial', 'ai-soal-edu'),
                        'matematika' => __('Matematika', 'ai-soal-edu'),
                        'pjok' => __('Pendidikan Jasmani, Olahraga, dan Kesehatan', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'seni-rupa' => __('Seni Rupa', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 5 && $kelas <= 6) {
                    // Kelas 5-6 SD
                    $options = array(
                        'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris' => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas' => __('Ilmu Pengetahuan Alam dan Sosial', 'ai-soal-edu'),
                        'matematika' => __('Matematika', 'ai-soal-edu'),
                        'pjok' => __('Pendidikan Jasmani, Olahraga, dan Kesehatan', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                    );
                } else {
                    // Default untuk SD jika kelas tidak valid
                    $options = array(
                        'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'matematika' => __('Matematika', 'ai-soal-edu'),
                    );
                }
                break;

            case 'SMP':
                // Mata pelajaran SMP sesuai kurikulum
                $options = array(
                    'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                    'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                    'bahasa-inggris' => __('Bahasa Inggris', 'ai-soal-edu'),
                    'ipa' => __('Ilmu Pengetahuan Alam', 'ai-soal-edu'),
                    'ips' => __('Ilmu Pengetahuan Sosial', 'ai-soal-edu'),
                    'informatika' => __('Informatika', 'ai-soal-edu'),
                    'kimia' => __('Kimia', 'ai-soal-edu'),
                    'matematika' => __('Matematika', 'ai-soal-edu'),
                    'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                    'seni-rupa' => __('Seni Rupa', 'ai-soal-edu'),
                );
                break;

            case 'SMA':
                if ($kelas == 10) {
                    // Kelas 10 SMA
                    $options = array(
                        'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris' => __('Bahasa Inggris', 'ai-soal-edu'),
                        'biologi' => __('Biologi', 'ai-soal-edu'),
                        'ekonomi' => __('Ekonomi', 'ai-soal-edu'),
                        'ipa' => __('Ilmu Pengetahuan Alam (IPA)', 'ai-soal-edu'),
                        'ips' => __('Ilmu Pengetahuan Sosial (IPS)', 'ai-soal-edu'),
                        'informatika' => __('Informatika', 'ai-soal-edu'),
                        'matematika' => __('Matematika', 'ai-soal-edu'),
                        'pjok' => __('Pendidikan Jasmani, Olahraga, dan Kesehatan', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'seni-musik' => __('Seni Musik', 'ai-soal-edu'),
                        'seni-rupa' => __('Seni Rupa', 'ai-soal-edu'),
                        'seni-tari' => __('Seni Tari', 'ai-soal-edu'),
                        'prakarya' => __('Prakarya', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 11 && $kelas <= 12) {
                    // Kelas 11-12 SMA
                    $options = array(
                        'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                        'antropologi' => __('Antropologi', 'ai-soal-edu'),
                        'bahasa-asing' => __('Bahasa Asing', 'ai-soal-edu'),
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris' => __('Bahasa Inggris', 'ai-soal-edu'),
                        'bahasa-inggris-tingkat-lanjut' => __('Bahasa Inggris Tingkat Lanjut', 'ai-soal-edu'),
                        'biologi' => __('Biologi', 'ai-soal-edu'),
                        'ekonomi' => __('Ekonomi', 'ai-soal-edu'),
                        'fisika' => __('Fisika', 'ai-soal-edu'),
                        'geografi' => __('Geografi', 'ai-soal-edu'),
                        'informatika' => __('Informatika', 'ai-soal-edu'),
                        'kimia' => __('Kimia', 'ai-soal-edu'),
                        'matematika' => __('Matematika', 'ai-soal-edu'),
                        'pjok' => __('Pendidikan Jasmani, Olahraga, dan Kesehatan', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'prakarya' => __('Prakarya', 'ai-soal-edu'),
                        'sejarah' => __('Sejarah', 'ai-soal-edu'),
                        'seni-musik' => __('Seni Musik', 'ai-soal-edu'),
                        'seni-tari' => __('Seni Tari', 'ai-soal-edu'),
                        'sosiologi' => __('Sosiologi', 'ai-soal-edu'),
                    );
                } else {
                    // Default untuk SMA jika kelas tidak valid
                    $options = array(
                        'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'matematika' => __('Matematika', 'ai-soal-edu'),
                        'bahasa-inggris' => __('Bahasa Inggris', 'ai-soal-edu'),
                    );
                }
                break;

            default:
                // Default options when no jenjang is selected
                $options = array(
                    'semua-mata-pelajaran' => '🎲 Semua Mata Pelajaran (Campuran)',
                    '' => __('Pilih Jenjang dan Kelas dulu', 'ai-soal-edu')
                );
                break;
        }

        return $options;
    }

    /**
     * Get jumlah soal options
     */
    public function get_jumlah_soal_options() {
        return array(
            5 => __('5 Soal', 'ai-soal-edu'),
            10 => __('10 Soal', 'ai-soal-edu'),
            15 => __('15 Soal', 'ai-soal-edu'),
            20 => __('20 Soal', 'ai-soal-edu'),
        );
    }

    /**
     * Get kelas options by jenjang
     */
    public function get_kelas_options($jenjang = '') {
        $options = array();

        switch ($jenjang) {
            case 'SD':
                for ($i = 1; $i <= 6; $i++) {
                    $options[$i] = __('Kelas', 'ai-soal-edu') . ' ' . $i;
                }
                break;

            case 'SMP':
                for ($i = 7; $i <= 9; $i++) {
                    $options[$i] = __('Kelas', 'ai-soal-edu') . ' ' . $i;
                }
                break;

            case 'SMA':
                for ($i = 10; $i <= 12; $i++) {
                    $options[$i] = __('Kelas', 'ai-soal-edu') . ' ' . $i;
                }
                break;

            default:
                // Default options for when no jenjang is selected
                $options = array(
                    '' => __('Pilih Jenjang dulu', 'ai-soal-edu')
                );
                break;
        }

        return $options;
    }

    /**
     * Get available question types based on jenjang and kelas
     */
    public function get_tipe_soal_options($jenjang = '', $kelas = 0) {
        $kelas = intval($kelas);
        $options = array();

        // Always include "all types" option
        $options['semua-tipe-soal'] = '🎲 Semua Tipe Soal (Campuran)';

        // Base options for all levels
        $options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';

        switch ($jenjang) {
            case 'SD':
                $options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                $options['benar-salah'] = '✅ Benar/Salah (True/False)';

                if ($kelas >= 4) {
                    $options['menjodohkan'] = '🔗 Menjodohkan (Matching)';
                }
                break;

            case 'SMP':
                $options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                $options['benar-salah'] = '✅ Benar/Salah (True/False)';
                $options['menjodohkan'] = '🔗 Menjodohkan (Matching)';
                $options['pilihan-ganda-kompleks'] = '🎯 Pilihan Ganda Kompleks (Multiple Correct)';
                break;

            case 'SMA':
                $options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                $options['benar-salah'] = '✅ Benar/Salah (True/False)';
                $options['menjodohkan'] = '🔗 Menjodohkan (Matching)';
                $options['pilihan-ganda-kompleks'] = '🎯 Pilihan Ganda Kompleks (Multiple Correct)';
                break;

            default:
                // Default fallback
                $options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                $options['benar-salah'] = '✅ Benar/Salah (True/False)';
                break;
        }

        return $options;
    }
}