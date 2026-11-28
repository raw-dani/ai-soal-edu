<?php
/**
 * Shortcodes Class for AI Soal Edu Plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_Soal_Edu_Shortcodes {

    /**
     * Track whether assets have been registered and quiz board rendered
     */
    private $assets_registered = false;
    private $quiz_board_rendered = false;

    /**
     * Initialize hooks
     */
    public function init() {
        add_shortcode('generate_soal', array($this, 'render_generate_soal'));
        add_shortcode('riwayat_kuis', array($this, 'render_riwayat_kuis'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Render [generate_soal] shortcode
     */
    public function render_generate_soal($atts) {
        $atts = shortcode_atts(array(
            'jenjang' => '',
            'kelas'   => '',
            'mapel'   => '',
            'tipe'    => '',
            'mode'    => 'ujian',
        ), $atts, 'generate_soal');

        $atts['jenjang'] = strtoupper(sanitize_text_field($atts['jenjang']));
        $atts['kelas']   = $atts['kelas'] !== '' ? intval($atts['kelas']) : '';
        $atts['mapel']   = sanitize_text_field($atts['mapel']);
        $atts['tipe']    = sanitize_text_field($atts['tipe']);
        $atts['mode']    = in_array($atts['mode'], array('ujian', 'latihan'), true) ? $atts['mode'] : 'ujian';

        $this->enqueue_plugin_assets();

        ob_start();
        $this->load_template('form-generator', array(
            'atts'       => $atts,
            'shortcodes' => $this,
        ));
        return ob_get_clean();
    }

    /**
     * Render [riwayat_kuis] shortcode
     */
    public function render_riwayat_kuis($atts) {
        $atts = shortcode_atts(array(
            'limit' => 15,
        ), $atts, 'riwayat_kuis');

        $this->enqueue_plugin_assets();

        $is_logged_in = is_user_logged_in();
        $results = array();

        if ($is_logged_in) {
            global $ai_soal_edu_db_handler;
            $limit = max(1, min(50, intval($atts['limit'])));
            $results = $ai_soal_edu_db_handler->get_results_by_user(get_current_user_id(), $limit);
        }

        ob_start();
        $this->load_template('quiz-history', array(
            'is_logged_in' => $is_logged_in,
            'results'      => $results,
            'shortcodes'   => $this,
        ));
        return ob_get_clean();
    }

    /**
     * Render quiz-board shell template at most once per page (used by both [generate_soal] and [riwayat_kuis])
     */
    public function render_quiz_board_once() {
        if ($this->quiz_board_rendered) {
            return;
        }
        $this->quiz_board_rendered = true;
        $this->load_template('quiz-board');
    }

    /**
     * Register styles & scripts early, and enqueue immediately if shortcode is detected in post content
     */
    public function enqueue_scripts() {
        $this->register_assets();

        global $post;
        if (
            is_a($post, 'WP_Post') &&
            (has_shortcode($post->post_content, 'generate_soal') || has_shortcode($post->post_content, 'riwayat_kuis'))
        ) {
            $this->enqueue_plugin_assets();
        }
    }

    /**
     * Register plugin and optional KaTeX assets
     */
    private function register_assets() {
        if ($this->assets_registered) {
            return;
        }
        $this->assets_registered = true;

        $enable_katex = get_option('ai_soal_edu_enable_katex', '1') === '1';
        $style_deps = array();
        $script_deps = array('jquery');

        if ($enable_katex) {
            wp_register_style(
                'ai-soal-edu-katex',
                'https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css',
                array(),
                '0.16.11'
            );
            wp_register_script(
                'ai-soal-edu-katex',
                'https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js',
                array(),
                '0.16.11',
                true
            );
            wp_register_script(
                'ai-soal-edu-katex-auto',
                'https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js',
                array('ai-soal-edu-katex'),
                '0.16.11',
                true
            );
            $style_deps[] = 'ai-soal-edu-katex';
            $script_deps[] = 'ai-soal-edu-katex-auto';
        }

        wp_register_style(
            'ai-soal-edu-style',
            AI_SOAL_EDU_PLUGIN_URL . 'assets/css/style.css',
            $style_deps,
            AI_SOAL_EDU_VERSION,
            'all'
        );

        wp_register_script(
            'ai-soal-edu-script',
            AI_SOAL_EDU_PLUGIN_URL . 'assets/js/app.js',
            $script_deps,
            AI_SOAL_EDU_VERSION,
            true
        );

        $max_guest  = max(1, intval(get_option('ai_soal_edu_guest_max_soal', 5)));
        $max_member = max(5, intval(get_option('ai_soal_edu_member_max_soal', 20)));

        wp_localize_script('ai-soal-edu-script', 'ai_soal_edu_ajax', array(
            'ajax_url'              => admin_url('admin-ajax.php'),
            'nonce'                 => wp_create_nonce('ai_soal_edu_nonce'),
            'is_logged_in'          => is_user_logged_in(),
            'max_soal_guest'        => $max_guest,
            'max_soal_member'       => $max_member,
            'default_timer_minutes' => intval(get_option('ai_soal_edu_default_timer_minutes', 0)),
            'enable_katex'          => $enable_katex,
            'login_url'             => wp_login_url(get_permalink()),
            'register_url'          => wp_registration_url(),
            'curriculum'            => AI_Soal_Edu_Curriculum::get_curriculum_for_js(),
            'icons'                 => AI_Soal_Edu_Icons::all_paths(),
            'strings'               => array(
                'submit'         => __('Buat Soal', 'ai-soal-edu'),
                'generating'     => __('Sedang membuat soal dengan AI...', 'ai-soal-edu'),
                'loading'        => __('Memuat...', 'ai-soal-edu'),
                'error'          => __('Terjadi kesalahan. Silakan coba lagi.', 'ai-soal-edu'),
                'incomplete'     => __('Mohon lengkapi Jenjang, Kelas, Mata Pelajaran, dan Tipe Soal.', 'ai-soal-edu'),
                'submit_quiz'    => __('Selesai', 'ai-soal-edu'),
                'time_up'        => __('Waktu habis! Jawaban Anda akan dikumpulkan otomatis.', 'ai-soal-edu'),
                'confirm_submit' => __('Apakah Anda yakin ingin mengakhiri kuis dan melihat hasil?', 'ai-soal-edu'),
                'guest_limit'    => sprintf(__('Pengguna guest maksimal %d soal. Silakan login untuk akses penuh.', 'ai-soal-edu'), $max_guest),
            ),
        ));
    }

    /**
     * Enqueue registered assets safely (even when shortcode is inside blocks/widgets)
     */
    private function enqueue_plugin_assets() {
        $this->register_assets();
        if (get_option('ai_soal_edu_enable_katex', '1') === '1') {
            wp_enqueue_style('ai-soal-edu-katex');
            wp_enqueue_script('ai-soal-edu-katex');
            wp_enqueue_script('ai-soal-edu-katex-auto');
        }
        wp_enqueue_style('ai-soal-edu-style');
        wp_enqueue_script('ai-soal-edu-script');
    }

    /**
     * Load template file (supports theme override under your-theme/ai-soal-edu/)
     */
    public function load_template($template_name, $args = array()) {
        if (!empty($args) && is_array($args)) {
            extract($args, EXTR_SKIP);
        }

        $theme_override = function_exists('locate_template') ? locate_template('ai-soal-edu/' . $template_name . '.php') : '';
        $template_path = $theme_override ? $theme_override : (AI_SOAL_EDU_PLUGIN_DIR . 'templates/' . $template_name . '.php');

        if (file_exists($template_path)) {
            include $template_path;
        } else {
            echo '<p>' . sprintf(esc_html__('Template %s tidak ditemukan.', 'ai-soal-edu'), esc_html($template_name)) . '</p>';
        }
    }

    /**
     * Backward-compatible curriculum wrappers
     */
    public function get_jenjang_options() {
        return AI_Soal_Edu_Curriculum::get_jenjang_options();
    }

    public function get_mapel_options($jenjang = '', $kelas = 0) {
        return AI_Soal_Edu_Curriculum::get_mapel_options($jenjang, $kelas);
    }

    public function get_jumlah_soal_options() {
        $max_member = max(5, intval(get_option('ai_soal_edu_member_max_soal', 20)));
        return AI_Soal_Edu_Curriculum::get_jumlah_soal_options($max_member);
    }

    public function get_kelas_options($jenjang = '') {
        return AI_Soal_Edu_Curriculum::get_kelas_options($jenjang);
    }

    public function get_tipe_soal_options($jenjang = '', $kelas = 0) {
        return AI_Soal_Edu_Curriculum::get_tipe_soal_options($jenjang, $kelas);
    }
}
