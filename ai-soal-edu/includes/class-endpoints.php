<?php
/**
 * Endpoints Class for AI Soal Edu Plugin
 * Handles AJAX requests, security checks, rate limiting, and server-side scoring.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_Soal_Edu_Endpoints {

    /**
     * Initialize hooks
     */
    public function init() {
        // Logged-in user endpoints
        add_action('wp_ajax_generate_soal', array($this, 'handle_generate_soal'));
        add_action('wp_ajax_generate_soal_ai_review', array($this, 'handle_generate_soal_ai_review'));
        add_action('wp_ajax_generate_performance_ai_review', array($this, 'handle_generate_performance_ai_review'));
        add_action('wp_ajax_save_quiz_result', array($this, 'handle_save_quiz_result'));
        add_action('wp_ajax_check_practice_answer', array($this, 'handle_check_practice_answer'));
        add_action('wp_ajax_start_remedial_quiz', array($this, 'handle_start_remedial_quiz'));
        add_action('wp_ajax_get_quiz_history_detail', array($this, 'handle_get_quiz_history_detail'));
        add_action('wp_ajax_ai_soal_edu_test_connection', array($this, 'handle_test_connection'));

        // Guest user endpoints
        add_action('wp_ajax_nopriv_generate_soal', array($this, 'handle_generate_soal'));
        add_action('wp_ajax_nopriv_save_quiz_result', array($this, 'handle_save_quiz_result'));
        add_action('wp_ajax_nopriv_check_practice_answer', array($this, 'handle_check_practice_answer'));
        add_action('wp_ajax_nopriv_start_remedial_quiz', array($this, 'handle_start_remedial_quiz'));
    }

    /**
     * Handle regular generate soal AJAX request
     */
    public function handle_generate_soal() {
        $this->process_generate_request(false);
    }

    /**
     * Handle generate soal with AI review AJAX request (Logged-in / Premium feature)
     */
    public function handle_generate_soal_ai_review() {
        $this->process_generate_request(true);
    }

    /**
     * Unified handler for generating questions (regular & AI review)
     */
    private function process_generate_request($is_ai_review = false) {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array(
                'message' => __('Pemeriksaan keamanan gagal. Silakan muat ulang halaman.', 'ai-soal-edu'),
            ));
            return;
        }

        $is_logged_in = is_user_logged_in();
        if ($is_ai_review && !$is_logged_in) {
            wp_send_json_error(array(
                'message' => __('Fitur AI Review & Pembelajaran hanya tersedia untuk pengguna yang sudah login.', 'ai-soal-edu'),
            ));
            return;
        }

        $jenjang           = sanitize_text_field($_POST['jenjang'] ?? '');
        $kelas             = intval($_POST['kelas'] ?? 0);
        $mata_pelajaran    = sanitize_text_field($_POST['mata_pelajaran'] ?? '');
        $tipe_soal         = sanitize_text_field($_POST['tipe_soal'] ?? 'pilihan-ganda');
        $topik             = mb_substr(sanitize_text_field($_POST['topik'] ?? ''), 0, 150);
        $tingkat_kesulitan = sanitize_text_field($_POST['tingkat_kesulitan'] ?? 'sedang');
        $mode              = sanitize_text_field($_POST['mode'] ?? 'ujian');
        $shuffle_questions = !empty($_POST['shuffle_questions']) && $_POST['shuffle_questions'] !== '0';

        $max_guest  = max(1, intval(get_option('ai_soal_edu_guest_max_soal', 5)));
        $max_member = max(5, intval(get_option('ai_soal_edu_member_max_soal', 20)));
        $jumlah_soal = intval($_POST['jumlah_soal'] ?? 5);

        if ($jenjang === '' || $kelas <= 0 || $mata_pelajaran === '' || $tipe_soal === '') {
            wp_send_json_error(array(
                'message' => __('Jenjang, kelas, mata pelajaran, dan tipe soal wajib diisi.', 'ai-soal-edu'),
            ));
            return;
        }

        $validation = AI_Soal_Edu_Curriculum::validate_params(
            $jenjang,
            $kelas,
            $mata_pelajaran,
            $tipe_soal,
            $tingkat_kesulitan,
            $mode
        );
        if (is_wp_error($validation)) {
            wp_send_json_error(array('message' => $validation->get_error_message()));
            return;
        }

        if ($jumlah_soal < 1) {
            $jumlah_soal = 5;
        }

        if (!$is_logged_in && $jumlah_soal > $max_guest) {
            wp_send_json_error(array(
                'message' => sprintf(
                    __('Pengguna guest hanya dapat membuat maksimal %d soal. Silakan login untuk akses lebih banyak.', 'ai-soal-edu'),
                    $max_guest
                ),
            ));
            return;
        }

        if ($is_ai_review) {
            $max_premium = min(5, $max_member);
            if ($jumlah_soal > $max_premium) {
                wp_send_json_error(array(
                    'message' => sprintf(
                        __('Fitur AI Review dibatasi maksimal %d soal per sesi.', 'ai-soal-edu'),
                        $max_premium
                    ),
                ));
                return;
            }
        } elseif ($jumlah_soal > $max_member) {
            wp_send_json_error(array(
                'message' => sprintf(__('Jumlah soal maksimal adalah %d soal.', 'ai-soal-edu'), $max_member),
            ));
            return;
        }

        $user_id = get_current_user_id();

        // Check hourly rate limit
        $rate_check = $this->check_and_increment_rate_limit($user_id);
        if (is_wp_error($rate_check)) {
            wp_send_json_error(array('message' => $rate_check->get_error_message()));
            return;
        }

        $params = array(
            'jenjang'           => $jenjang,
            'kelas'             => $kelas,
            'mata_pelajaran'    => $mata_pelajaran,
            'tipe_soal'         => $tipe_soal,
            'topik'             => $topik,
            'tingkat_kesulitan' => $tingkat_kesulitan,
            'mode'              => $mode,
            'is_ai_review'      => $is_ai_review,
            'jumlah_soal'       => $jumlah_soal,
        );

        do_action('ai_soal_edu_before_generate', $params, $user_id);

        try {
            global $ai_soal_edu_api_engine, $ai_soal_edu_db_handler;

            $ai_review_html = '';
            if ($is_ai_review) {
                $result = $ai_soal_edu_api_engine->generate_questions_with_ai_review(
                    $jenjang,
                    $kelas,
                    $mata_pelajaran,
                    $tipe_soal,
                    $topik,
                    $jumlah_soal,
                    $tingkat_kesulitan
                );

                if (is_wp_error($result)) {
                    wp_send_json_error(array('message' => $result->get_error_message()));
                    return;
                }

                $questions_data = $result['questions_data'];
                $ai_review_html = $result['ai_review'];
            } else {
                $questions_data = $ai_soal_edu_api_engine->generate_questions(
                    $jenjang,
                    $kelas,
                    $mata_pelajaran,
                    $tipe_soal,
                    $topik,
                    $jumlah_soal,
                    $tingkat_kesulitan
                );

                if (is_wp_error($questions_data)) {
                    wp_send_json_error(array('message' => $questions_data->get_error_message()));
                    return;
                }
            }

            if ($shuffle_questions && count($questions_data['questions']) > 1) {
                shuffle($questions_data['questions']);
                foreach ($questions_data['questions'] as $idx => &$q) {
                    $q['id'] = $idx + 1;
                }
                unset($q);
            }

            $session_token = wp_generate_password(32, false);
            $session_id = $ai_soal_edu_db_handler->insert_session(
                $user_id,
                $params,
                $questions_data,
                $session_token
            );

            if (is_wp_error($session_id)) {
                wp_send_json_error(array(
                    'message' => __('Gagal menyimpan sesi kuis ke database.', 'ai-soal-edu'),
                ));
                return;
            }

            do_action('ai_soal_edu_after_generate', $session_id, $questions_data, $params, $user_id);

            $client_questions = $this->sanitize_questions_for_client($questions_data['questions']);

            $response_payload = array(
                'session_id'           => $session_id,
                'session_token'        => $session_token,
                'questions'            => $client_questions,
                'questions_count'      => count($client_questions),
                'mode'                 => $mode,
                'tingkat_kesulitan'    => $tingkat_kesulitan,
                'jenjang'              => $jenjang,
                'kelas'                => $kelas,
                'mata_pelajaran_label' => AI_Soal_Edu_Curriculum::get_mapel_label($mata_pelajaran, $jenjang, $kelas),
                'topik'                => $topik,
            );

            if ($is_ai_review) {
                $response_payload['ai_review'] = $ai_review_html;
            }

            wp_send_json_success($response_payload);

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('Terjadi kesalahan tak terduga saat membuat soal.', 'ai-soal-edu'),
            ));
        }
    }

    /**
     * Strip answer keys and explanations before sending questions to the browser
     */
    public function sanitize_questions_for_client($questions) {
        $client_questions = array();

        foreach ($questions as $q) {
            $safe = array(
                'id'       => intval($q['id']),
                'type'     => isset($q['type']) ? $q['type'] : 'pilihan-ganda',
                'question' => $q['question'],
            );

            if (!empty($q['passage'])) {
                $safe['passage'] = $q['passage'];
            }

            if ($safe['type'] === 'menjodohkan') {
                $safe['left_items'] = isset($q['left_items']) ? $q['left_items'] : array();
                $safe['right_items'] = isset($q['right_items']) ? $q['right_items'] : array();
            } else {
                $safe['options'] = isset($q['options']) ? $q['options'] : array();
            }

            $client_questions[] = $safe;
        }

        return $client_questions;
    }

    /**
     * Check single question in Practice Mode ("Mode Latihan")
     */
    public function handle_check_practice_answer() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array('message' => __('Pemeriksaan keamanan gagal.', 'ai-soal-edu')));
            return;
        }

        $session_id    = intval($_POST['session_id'] ?? 0);
        $session_token = sanitize_text_field($_POST['session_token'] ?? '');
        $question_id   = intval($_POST['question_id'] ?? 0);
        $raw_answer    = $_POST['answer'] ?? '';

        $session = $this->verify_session_access($session_id, $session_token);
        if (is_wp_error($session)) {
            wp_send_json_error(array('message' => $session->get_error_message()));
            return;
        }

        $params = isset($session['parameter_data']) ? $session['parameter_data'] : array();
        if (($params['mode'] ?? 'ujian') !== 'latihan') {
            wp_send_json_error(array('message' => __('Pengecekan per soal hanya tersedia pada Mode Latihan.', 'ai-soal-edu')));
            return;
        }

        $questions = isset($session['soal_json']['questions']) ? $session['soal_json']['questions'] : array();
        $target = null;
        foreach ($questions as $q) {
            if (intval($q['id']) === $question_id) {
                $target = $q;
                break;
            }
        }

        if (!$target) {
            wp_send_json_error(array('message' => __('Soal tidak ditemukan.', 'ai-soal-edu')));
            return;
        }

        $sanitized_answer = $this->sanitize_single_answer($raw_answer);
        $eval = AI_Soal_Edu_API_Engine::evaluate_single_question($target, $sanitized_answer);

        wp_send_json_success(array(
            'question_id'     => $question_id,
            'type'            => $target['type'] ?? 'pilihan-ganda',
            'is_correct'      => $eval['is_correct'],
            'is_partial'      => $eval['is_partial'],
            'correct_answer'  => $target['correct_answer'] ?? null,
            'correct_matches' => $target['correct_matches'] ?? null,
            'explanation'     => $target['explanation'] ?? '',
        ));
    }

    /**
     * Handle save quiz result AJAX request
     */
    public function handle_save_quiz_result() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array(
                'message' => __('Pemeriksaan keamanan gagal.', 'ai-soal-edu'),
            ));
            return;
        }

        $session_id    = intval($_POST['session_id'] ?? 0);
        $session_token = sanitize_text_field($_POST['session_token'] ?? '');
        $jawaban_siswa = $_POST['jawaban_siswa'] ?? array();
        $durasi_detik  = max(0, intval($_POST['durasi_detik'] ?? 0));

        $session = $this->verify_session_access($session_id, $session_token);
        if (is_wp_error($session)) {
            wp_send_json_error(array('message' => $session->get_error_message()));
            return;
        }

        $sanitized_answers = $this->sanitize_user_answers($jawaban_siswa);
        $user_id = get_current_user_id();

        do_action('ai_soal_edu_before_save_result', $session_id, $sanitized_answers, $user_id);

        $score_details = $this->calculate_quiz_details($session, $sanitized_answers);

        try {
            global $ai_soal_edu_db_handler;

            $result_id = $ai_soal_edu_db_handler->insert_result(
                $session_id,
                $user_id,
                $score_details['score'],
                $sanitized_answers,
                $score_details['correct_count'],
                $score_details['total_questions'],
                $durasi_detik
            );

            if (is_wp_error($result_id)) {
                wp_send_json_error(array(
                    'message' => __('Gagal menyimpan hasil kuis.', 'ai-soal-edu'),
                ));
                return;
            }

            do_action('ai_soal_edu_after_save_result', $result_id, $session_id, $score_details, $user_id);

            wp_send_json_success(array(
                'session_id'       => $session_id,
                'result_id'        => $result_id,
                'skor'             => $score_details['score'],
                'correct_count'    => $score_details['correct_count'],
                'partial_count'    => $score_details['partial_count'],
                'wrong_count'      => $score_details['wrong_count'],
                'unanswered_count' => $score_details['unanswered_count'],
                'wrong_by_type'    => $score_details['wrong_by_type'],
                'total_questions'  => $score_details['total_questions'],
                'durasi_detik'     => $durasi_detik,
                'breakdown'        => $score_details['breakdown'],
                'message'          => sprintf(__('Kuis selesai! Skor Anda: %d/100', 'ai-soal-edu'), $score_details['score']),
            ));

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('Terjadi kesalahan tak terduga saat menyimpan hasil.', 'ai-soal-edu'),
            ));
        }
    }

    /**
     * Handle generate performance-based AI review AJAX request
     */
    public function handle_generate_performance_ai_review() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array(
                'message' => __('Pemeriksaan keamanan gagal.', 'ai-soal-edu'),
            ));
            return;
        }

        if (!is_user_logged_in()) {
            wp_send_json_error(array(
                'message' => __('Fitur AI Review hanya tersedia untuk pengguna yang sudah login.', 'ai-soal-edu'),
            ));
            return;
        }

        $session_id    = intval($_POST['session_id'] ?? 0);
        $session_token = sanitize_text_field($_POST['session_token'] ?? '');
        $result_id     = intval($_POST['result_id'] ?? 0);
        $jawaban_siswa = $_POST['jawaban_siswa'] ?? array();

        $session = $this->verify_session_access($session_id, $session_token);
        if (is_wp_error($session)) {
            wp_send_json_error(array('message' => $session->get_error_message()));
            return;
        }

        $sanitized_answers = $this->sanitize_user_answers($jawaban_siswa);

        // Compute score strictly on server (never trust client-submitted score)
        $score_details = $this->calculate_quiz_details($session, $sanitized_answers);
        $server_score = $score_details['score'];

        try {
            global $ai_soal_edu_db_handler, $ai_soal_edu_api_engine;

            $params = $session['parameter_data'];

            $ai_review = $ai_soal_edu_api_engine->generate_performance_ai_review(
                $params['jenjang'],
                intval($params['kelas']),
                $params['mata_pelajaran'],
                $params['topik'],
                $session['soal_json'],
                $sanitized_answers,
                $server_score
            );

            if (is_wp_error($ai_review)) {
                wp_send_json_error(array(
                    'message' => $ai_review->get_error_message(),
                ));
                return;
            }

            if ($result_id > 0) {
                $existing_result = $ai_soal_edu_db_handler->get_result($result_id);
                if (
                    $existing_result &&
                    intval($existing_result['session_id']) === $session_id &&
                    intval($existing_result['user_id']) === get_current_user_id()
                ) {
                    $ai_soal_edu_db_handler->update_result_ai_review($result_id, $ai_review);
                }
            }

            wp_send_json_success(array(
                'ai_review' => $ai_review,
                'skor'      => $server_score,
            ));

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('Terjadi kesalahan saat membuat AI Review.', 'ai-soal-edu'),
            ));
        }
    }

    /**
     * Handle AJAX request to load saved quiz detail for [riwayat_kuis]
     */
    public function handle_get_quiz_history_detail() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array('message' => __('Pemeriksaan keamanan gagal.', 'ai-soal-edu')));
            return;
        }

        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Silakan login terlebih dahulu.', 'ai-soal-edu')));
            return;
        }

        $result_id = intval($_POST['result_id'] ?? 0);
        if ($result_id <= 0) {
            wp_send_json_error(array('message' => __('ID hasil tidak valid.', 'ai-soal-edu')));
            return;
        }

        global $ai_soal_edu_db_handler;
        $row = $ai_soal_edu_db_handler->get_result($result_id);
        if (!$row) {
            wp_send_json_error(array('message' => __('Riwayat kuis tidak ditemukan.', 'ai-soal-edu')));
            return;
        }

        if (!current_user_can('manage_options') && intval($row['user_id']) !== get_current_user_id()) {
            wp_send_json_error(array('message' => __('Anda tidak memiliki izin mengakses riwayat ini.', 'ai-soal-edu')));
            return;
        }

        $session_like = array('soal_json' => $row['soal_json']);
        $details = $this->calculate_quiz_details($session_like, $row['jawaban_siswa']);
        $p = $row['parameter_data'];

        wp_send_json_success(array(
            'session_id'       => intval($row['session_id']),
            'result_id'        => intval($row['id']),
            'skor'             => intval($row['skor']),
            'correct_count'    => $details['correct_count'],
            'partial_count'    => $details['partial_count'],
            'wrong_count'      => $details['wrong_count'],
            'unanswered_count' => $details['unanswered_count'],
            'wrong_by_type'    => $details['wrong_by_type'],
            'total_questions'  => $details['total_questions'],
            'durasi_detik'     => intval($row['durasi_detik']),
            'completed_at'     => $row['completed_at'],
            'jenjang'          => $p['jenjang'],
            'kelas'            => $p['kelas'],
            'mapel_label'      => AI_Soal_Edu_Curriculum::get_mapel_label($p['mata_pelajaran'], $p['jenjang'], $p['kelas']),
            'topik'            => $p['topik'],
            'ai_review'        => $row['ai_review'],
            'breakdown'        => $details['breakdown'],
        ));
    }

    /**
     * Handle AJAX request to create a remedial practice session from wrongly answered questions
     */
    public function handle_start_remedial_quiz() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array('message' => __('Pemeriksaan keamanan gagal.', 'ai-soal-edu')));
            return;
        }

        $result_id     = intval($_POST['result_id'] ?? 0);
        $session_id    = intval($_POST['session_id'] ?? 0);
        $session_token = sanitize_text_field($_POST['session_token'] ?? '');
        $raw_answers   = $_POST['jawaban_siswa'] ?? null;

        global $ai_soal_edu_db_handler;

        $source_session = null;
        $user_answers = array();

        if ($result_id > 0) {
            $result_row = $ai_soal_edu_db_handler->get_result($result_id);
            if ($result_row) {
                $owner_id = intval($result_row['user_id']);
                $current_id = get_current_user_id();

                if ($owner_id > 0) {
                    if (!current_user_can('manage_options') && $owner_id !== $current_id) {
                        wp_send_json_error(array('message' => __('Anda tidak memiliki akses ke hasil kuis ini.', 'ai-soal-edu')));
                        return;
                    }
                    $source_session = $ai_soal_edu_db_handler->get_session(intval($result_row['session_id']));
                    $user_answers = $result_row['jawaban_siswa'];
                } elseif ($session_id > 0) {
                    $verified = $this->verify_session_access($session_id, $session_token);
                    if (is_wp_error($verified)) {
                        wp_send_json_error(array('message' => $verified->get_error_message()));
                        return;
                    }
                    if (intval($result_row['session_id']) === $session_id) {
                        $source_session = $verified;
                        $user_answers = $result_row['jawaban_siswa'];
                    }
                }
            }
        }

        if (!$source_session && $session_id > 0) {
            $verified = $this->verify_session_access($session_id, $session_token);
            if (is_wp_error($verified)) {
                wp_send_json_error(array('message' => $verified->get_error_message()));
                return;
            }
            $source_session = $verified;
            if (is_array($raw_answers)) {
                $user_answers = $this->sanitize_user_answers($raw_answers);
            } else {
                $results = $ai_soal_edu_db_handler->get_results_by_session($session_id);
                if (!empty($results[0]['jawaban_siswa'])) {
                    $user_answers = $results[0]['jawaban_siswa'];
                }
            }
        }

        if (!$source_session) {
            wp_send_json_error(array('message' => __('Data sesi sumber untuk latihan ulang tidak ditemukan.', 'ai-soal-edu')));
            return;
        }

        $remedial = $this->build_remedial_session($source_session, $user_answers, get_current_user_id());
        if (is_wp_error($remedial)) {
            wp_send_json_error(array('message' => $remedial->get_error_message()));
            return;
        }

        wp_send_json_success($remedial);
    }

    /**
     * Build and persist a remedial practice session containing only non-perfect questions
     */
    public function build_remedial_session($source_session, $user_answers, $user_id = 0) {
        $questions = isset($source_session['soal_json']['questions']) && is_array($source_session['soal_json']['questions'])
            ? $source_session['soal_json']['questions']
            : array();

        $wrong_questions = array();
        $seq = 1;

        foreach ($questions as $index => $q) {
            $q_id = isset($q['id']) ? intval($q['id']) : ($index + 1);
            $student_ans = isset($user_answers[$q_id]) ? $user_answers[$q_id] : null;
            $eval = AI_Soal_Edu_API_Engine::evaluate_single_question($q, $student_ans);

            if (!$eval['is_correct']) {
                $copy = $q;
                $copy['id'] = $seq;
                $wrong_questions[] = $copy;
                $seq++;
            }
        }

        if (empty($wrong_questions)) {
            return new WP_Error('no_wrong_questions', __('Semua jawaban sudah benar! Tidak ada soal yang perlu diulang.', 'ai-soal-edu'));
        }

        $src_params = isset($source_session['parameter_data']) ? $source_session['parameter_data'] : AI_Soal_Edu_DB_Handler::parse_parameter($source_session['parameter'] ?? '');
        $remedial_params = array(
            'jenjang'           => $src_params['jenjang'],
            'kelas'             => intval($src_params['kelas']),
            'mata_pelajaran'    => $src_params['mata_pelajaran'],
            'tipe_soal'         => $src_params['tipe_soal'],
            'topik'             => $src_params['topik'],
            'tingkat_kesulitan' => $src_params['tingkat_kesulitan'],
            'mode'              => 'latihan',
            'is_ai_review'      => false,
            'is_remedial'       => true,
            'parent_session_id' => intval($source_session['id'] ?? 0),
            'jumlah_soal'       => count($wrong_questions),
        );

        $soal_payload = array('questions' => $wrong_questions);
        $new_token = wp_generate_password(32, false);

        global $ai_soal_edu_db_handler;
        $new_session_id = $ai_soal_edu_db_handler->insert_session(
            intval($user_id),
            $remedial_params,
            $soal_payload,
            $new_token
        );

        if (is_wp_error($new_session_id)) {
            return $new_session_id;
        }

        $client_questions = $this->sanitize_questions_for_client($wrong_questions);

        return array(
            'session_id'           => $new_session_id,
            'session_token'        => $new_token,
            'questions'            => $client_questions,
            'questions_count'      => count($client_questions),
            'mode'                 => 'latihan',
            'is_remedial'          => true,
            'tingkat_kesulitan'    => $remedial_params['tingkat_kesulitan'],
            'jenjang'              => $remedial_params['jenjang'],
            'kelas'                => $remedial_params['kelas'],
            'mata_pelajaran_label' => AI_Soal_Edu_Curriculum::get_mapel_label($remedial_params['mata_pelajaran'], $remedial_params['jenjang'], $remedial_params['kelas']),
            'topik'                => $remedial_params['topik'],
        );
    }

    /**
     * Handle Admin API Test Connection AJAX request
     */
    public function handle_test_connection() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Akses ditolak.', 'ai-soal-edu')));
            return;
        }

        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_admin_nonce')) {
            wp_send_json_error(array('message' => __('Nonce tidak valid.', 'ai-soal-edu')));
            return;
        }

        global $ai_soal_edu_api_engine;
        $res = $ai_soal_edu_api_engine->test_connection();
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
            return;
        }

        wp_send_json_success($res);
    }

    /**
     * Verify that the current caller owns or is authorized for the given quiz session
     */
    private function verify_session_access($session_id, $session_token = '') {
        if ($session_id <= 0) {
            return new WP_Error('invalid_session_id', __('ID sesi kuis tidak valid.', 'ai-soal-edu'));
        }

        global $ai_soal_edu_db_handler;
        $session = $ai_soal_edu_db_handler->get_session($session_id);
        if (!$session) {
            return new WP_Error('session_not_found', __('Sesi kuis tidak ditemukan.', 'ai-soal-edu'));
        }

        if (current_user_can('manage_options')) {
            return $session;
        }

        $owner_id = intval($session['user_id']);
        $current_id = get_current_user_id();

        if ($owner_id > 0) {
            if ($current_id !== $owner_id) {
                return new WP_Error('access_denied', __('Anda tidak memiliki akses ke sesi kuis ini.', 'ai-soal-edu'));
            }
            return $session;
        }

        // Guest session: require matching session_token if stored
        $stored_token = isset($session['session_token']) ? (string) $session['session_token'] : '';
        if ($stored_token !== '' && !hash_equals($stored_token, (string) $session_token)) {
            return new WP_Error('access_denied', __('Token sesi kuis tidak valid.', 'ai-soal-edu'));
        }

        return $session;
    }

    /**
     * Rate limiting using WordPress transients
     */
    private function check_and_increment_rate_limit($user_id) {
        if (current_user_can('manage_options')) {
            return true;
        }

        if ($user_id > 0) {
            $limit = intval(get_option('ai_soal_edu_rate_limit_user', 20));
            $key = 'ai_soal_edu_rl_u_' . $user_id;
        } else {
            $limit = intval(get_option('ai_soal_edu_rate_limit_guest', 5));
            $ip = $this->get_client_ip();
            $key = 'ai_soal_edu_rl_g_' . md5($ip);
        }

        if ($limit <= 0) {
            return true;
        }

        $count = intval(get_transient($key));
        if ($count >= $limit) {
            return new WP_Error(
                'rate_limit_exceeded',
                sprintf(
                    __('Batas permintaan generate soal (%d kali/jam) telah tercapai. Silakan coba lagi nanti.', 'ai-soal-edu'),
                    $limit
                )
            );
        }

        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }

    /**
     * Best-effort client IP lookup for rate limiting
     */
    private function get_client_ip() {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return sanitize_text_field($ip);
    }

    /**
     * Recursively sanitize user answers (handles scalar, array for PGK, and map for Menjodohkan)
     */
    public function sanitize_user_answers($raw_answers) {
        if (!is_array($raw_answers)) {
            return array();
        }

        $sanitized = array();
        foreach ($raw_answers as $question_id => $answer) {
            $q_id = intval($question_id);
            if ($q_id <= 0) {
                continue;
            }
            $sanitized[$q_id] = $this->sanitize_single_answer($answer);
        }

        return $sanitized;
    }

    /**
     * Sanitize a single answer payload (scalar or 1-level array)
     */
    private function sanitize_single_answer($answer) {
        if (is_array($answer)) {
            $clean = array();
            foreach ($answer as $k => $v) {
                if (is_scalar($v)) {
                    $clean_val = sanitize_text_field((string) $v);
                    if ($clean_val !== '') {
                        $clean[sanitize_text_field((string) $k)] = $clean_val;
                    }
                }
            }
            return $clean;
        }

        return is_scalar($answer) ? sanitize_text_field((string) $answer) : '';
    }

    /**
     * Get quiz session data (for admin or user review)
     */
    public function get_quiz_session($session_id) {
        $session_id = intval($session_id);
        if ($session_id <= 0) {
            return new WP_Error('invalid_session_id', __('Invalid session ID.', 'ai-soal-edu'));
        }

        global $ai_soal_edu_db_handler;
        $session = $ai_soal_edu_db_handler->get_session($session_id);
        if (!$session) {
            return new WP_Error('session_not_found', __('Session not found.', 'ai-soal-edu'));
        }

        $current_user_id = get_current_user_id();
        if (!current_user_can('manage_options') && intval($session['user_id']) !== $current_user_id) {
            return new WP_Error('access_denied', __('You do not have permission to access this session.', 'ai-soal-edu'));
        }

        return $session;
    }

    /**
     * Get quiz results for a session
     */
    public function get_quiz_results($session_id) {
        $session_id = intval($session_id);
        if ($session_id <= 0) {
            return new WP_Error('invalid_session_id', __('Invalid session ID.', 'ai-soal-edu'));
        }

        $current_user_id = get_current_user_id();
        global $ai_soal_edu_db_handler;

        if (!current_user_can('manage_options')) {
            if ($current_user_id <= 0 || !$ai_soal_edu_db_handler->user_has_session_result($session_id, $current_user_id)) {
                return new WP_Error('access_denied', __('You do not have permission to view these results.', 'ai-soal-edu'));
            }
        }

        return $ai_soal_edu_db_handler->get_results_by_session($session_id);
    }

    /**
     * Calculate quiz score, error summary, and per-question breakdown across all supported question types
     */
    public function calculate_quiz_details($session, $user_answers) {
        $empty = array(
            'score'            => 0,
            'correct_count'    => 0,
            'partial_count'    => 0,
            'wrong_count'      => 0,
            'unanswered_count' => 0,
            'wrong_by_type'    => array(),
            'total_questions'  => 0,
            'breakdown'        => array(),
        );

        if (!$session || !isset($session['soal_json']['questions']) || !is_array($session['soal_json']['questions'])) {
            return $empty;
        }

        $questions = $session['soal_json']['questions'];
        $total_questions = count($questions);
        if ($total_questions === 0) {
            return $empty;
        }

        $total_fraction = 0.0;
        $correct_count = 0;
        $partial_count = 0;
        $wrong_count = 0;
        $unanswered_count = 0;
        $wrong_by_type = array();
        $breakdown = array();

        foreach ($questions as $index => $question) {
            $q_id = isset($question['id']) ? intval($question['id']) : ($index + 1);
            $q_type = isset($question['type']) ? $question['type'] : 'pilihan-ganda';
            $student_ans = isset($user_answers[$q_id]) ? $user_answers[$q_id] : null;
            $is_unanswered = ($student_ans === null || $student_ans === '' || $student_ans === array());

            $eval = AI_Soal_Edu_API_Engine::evaluate_single_question($question, $student_ans);
            $total_fraction += $eval['fraction'];

            if ($eval['is_correct']) {
                $correct_count++;
            } else {
                $wrong_count++;
                if ($eval['is_partial']) {
                    $partial_count++;
                }
                if ($is_unanswered) {
                    $unanswered_count++;
                }
                if (!isset($wrong_by_type[$q_type])) {
                    $wrong_by_type[$q_type] = 0;
                }
                $wrong_by_type[$q_type]++;
            }

            $item = array(
                'id'            => $q_id,
                'type'          => $q_type,
                'question'      => $question['question'] ?? '',
                'passage'       => $question['passage'] ?? '',
                'user_answer'   => $student_ans,
                'is_correct'    => $eval['is_correct'],
                'is_partial'    => $eval['is_partial'],
                'is_unanswered' => $is_unanswered,
                'mistake_note'  => $this->build_mistake_note($question, $student_ans, $eval, $is_unanswered),
                'explanation'   => $question['explanation'] ?? '',
            );

            if ($q_type === 'menjodohkan') {
                $item['left_items'] = $question['left_items'] ?? array();
                $item['right_items'] = $question['right_items'] ?? array();
                $item['correct_matches'] = $question['correct_matches'] ?? array();
            } else {
                $item['options'] = $question['options'] ?? array();
                $item['correct_answer'] = $question['correct_answer'] ?? '';
            }

            $breakdown[] = $item;
        }

        $score = intval(round(($total_fraction / $total_questions) * 100));

        return array(
            'score'            => $score,
            'correct_count'    => $correct_count,
            'partial_count'    => $partial_count,
            'wrong_count'      => $wrong_count,
            'unanswered_count' => $unanswered_count,
            'wrong_by_type'    => $wrong_by_type,
            'total_questions'  => $total_questions,
            'breakdown'        => $breakdown,
        );
    }

    /**
     * Build specific educational diagnostic note for wrong/partial/unanswered questions
     */
    private function build_mistake_note($question, $student_ans, $eval, $is_unanswered) {
        if ($eval['is_correct']) {
            return '';
        }

        $q_type = isset($question['type']) ? $question['type'] : 'pilihan-ganda';

        if ($is_unanswered) {
            return __('Soal ini belum Anda jawab. Baca kembali kata kunci pertanyaan lalu pelajari pembahasannya sebelum mencoba ulang.', 'ai-soal-edu');
        }

        if ($q_type === 'pilihan-ganda-kompleks') {
            $correct_arr = is_array($question['correct_answer'] ?? null) ? array_map('strtoupper', $question['correct_answer']) : array();
            $student_arr = is_array($student_ans) ? array_map('strtoupper', $student_ans) : array(strtoupper((string) $student_ans));
            $missed = array_values(array_diff($correct_arr, $student_arr));
            $extra = array_values(array_diff($student_arr, $correct_arr));

            $parts = array();
            if (!empty($extra)) {
                $parts[] = sprintf(__('Opsi keliru yang dipilih: %s', 'ai-soal-edu'), implode(', ', $extra));
            }
            if (!empty($missed)) {
                $parts[] = sprintf(__('Opsi benar yang terlewat: %s', 'ai-soal-edu'), implode(', ', $missed));
            }
            return implode('. ', $parts);
        }

        if ($q_type === 'menjodohkan') {
            $correct_matches = is_array($question['correct_matches'] ?? null) ? $question['correct_matches'] : array();
            $student_map = is_array($student_ans) ? $student_ans : array();
            $wrong_pairs = array();

            foreach ($correct_matches as $lk => $expected_rk) {
                $given = isset($student_map[$lk]) ? strtoupper(trim((string) $student_map[$lk])) : '';
                if ($given === '') {
                    $wrong_pairs[] = sprintf(__('No. %s belum dipasangkan (seharusnya %s)', 'ai-soal-edu'), $lk, $expected_rk);
                } elseif ($given !== strtoupper(trim((string) $expected_rk))) {
                    $wrong_pairs[] = sprintf(__('No. %s dipilih %s (seharusnya %s)', 'ai-soal-edu'), $lk, $given, $expected_rk);
                }
            }

            return !empty($wrong_pairs) ? implode('; ', $wrong_pairs) : '';
        }

        if ($q_type === 'benar-salah') {
            $options = $question['options'] ?? array('A' => 'Benar', 'B' => 'Salah');
            $correct_key = strtoupper((string) ($question['correct_answer'] ?? 'A'));
            $student_key = strtoupper((string) $student_ans);
            $correct_lbl = $options[$correct_key] ?? $correct_key;
            $student_lbl = $options[$student_key] ?? $student_key;
            return sprintf(__('Pernyataan ini bernilai "%s", bukan "%s".', 'ai-soal-edu'), wp_strip_all_tags($correct_lbl), wp_strip_all_tags($student_lbl));
        }

        $correct_key = strtoupper((string) ($question['correct_answer'] ?? ''));
        $student_key = strtoupper((string) $student_ans);
        return sprintf(__('Anda memilih opsi %s, sedangkan kunci jawaban yang tepat adalah %s.', 'ai-soal-edu'), $student_key, $correct_key);
    }
}
