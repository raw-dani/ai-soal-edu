<?php
/**
 * Endpoints Class for AI Soal Edu Plugin
 * Handles AJAX requests
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_Soal_Edu_Endpoints {

    /**
     * Constructor
     */
    public function __construct() {
        // No dependencies needed
    }

    /**
     * Initialize hooks
     */
    public function init() {
        // AJAX handlers for logged-in users
        add_action('wp_ajax_generate_soal', array($this, 'handle_generate_soal'));
        add_action('wp_ajax_generate_soal_ai_review', array($this, 'handle_generate_soal_ai_review'));
        add_action('wp_ajax_generate_performance_ai_review', array($this, 'handle_generate_performance_ai_review'));
        add_action('wp_ajax_save_quiz_result', array($this, 'handle_save_quiz_result'));

        // AJAX handlers for non-logged-in users (guests)
        add_action('wp_ajax_nopriv_generate_soal', array($this, 'handle_generate_soal'));
        add_action('wp_ajax_nopriv_save_quiz_result', array($this, 'handle_save_quiz_result'));
    }

    /**
     * Handle generate soal AJAX request
     */
    public function handle_generate_soal() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'ai-soal-edu')
            ));
            return;
        }

        // Sanitize and validate inputs
        $jenjang = sanitize_text_field($_POST['jenjang'] ?? '');
        $kelas = intval($_POST['kelas'] ?? 0);
        $mata_pelajaran = sanitize_text_field($_POST['mata_pelajaran'] ?? '');
        $topik = sanitize_text_field($_POST['topik'] ?? '');
        $jumlah_soal = intval($_POST['jumlah_soal'] ?? 10);

        // Validate required fields
        if (empty($jenjang) || empty($kelas) || empty($mata_pelajaran)) {
            wp_send_json_error(array(
                'message' => __('Jenjang, kelas, and mata pelajaran are required.', 'ai-soal-edu')
            ));
            return;
        }

        // Validate jumlah soal
        if ($jumlah_soal < 1 || $jumlah_soal > 20) {
            $jumlah_soal = 10;
        }

        // Check guest limit
        $is_logged_in = is_user_logged_in();
        $max_guest_soal = 5;
        if (!$is_logged_in && $jumlah_soal > $max_guest_soal) {
            wp_send_json_error(array(
                'message' => sprintf(__('Pengguna guest hanya bisa generate maksimal %d soal. Silakan daftar/login untuk akses penuh.', 'ai-soal-edu'), $max_guest_soal)
            ));
            return;
        }

        // Get current user ID (0 for guests)
        $user_id = get_current_user_id();

        try {
            // Get global instances
            global $ai_soal_edu_api_engine, $ai_soal_edu_db_handler;

            // Generate questions using AI
            $questions_data = $ai_soal_edu_api_engine->generate_questions(
                $jenjang,
                $kelas,
                $mata_pelajaran,
                $tipe_soal,
                $topik,
                $jumlah_soal
            );

            if (is_wp_error($questions_data)) {
                wp_send_json_error(array(
                    'message' => $questions_data->get_error_message()
                ));
                return;
            }

            // Save session to database
            $parameter = $jenjang . '-Kelas' . $kelas . '-' . $mata_pelajaran;
            if (!empty($topik)) {
                $parameter .= '-' . $topik;
            }

            $session_id = $ai_soal_edu_db_handler->insert_session(
                $user_id,
                $parameter,
                $questions_data
            );

            if (is_wp_error($session_id)) {
                wp_send_json_error(array(
                    'message' => __('Failed to save quiz session.', 'ai-soal-edu')
                ));
                return;
            }

            // Send success response with questions data
            wp_send_json_success(array(
                'session_id' => $session_id,
                'questions' => $questions_data['questions'],
                'questions_count' => count($questions_data['questions'])
            ));

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An unexpected error occurred.', 'ai-soal-edu')
            ));
        }
    }

    /**
     * Handle generate soal with AI review AJAX request (Premium Feature)
     */
    public function handle_generate_soal_ai_review() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'ai-soal-edu')
            ));
            return;
        }

        // Check if user is logged in (premium feature requirement)
        if (!is_user_logged_in()) {
            wp_send_json_error(array(
                'message' => __('Fitur AI Review & Pembelajaran hanya tersedia untuk pengguna yang sudah login.', 'ai-soal-edu')
            ));
            return;
        }

        // Sanitize and validate inputs
        $jenjang = sanitize_text_field($_POST['jenjang'] ?? '');
        $kelas = intval($_POST['kelas'] ?? 0);
        $mata_pelajaran = sanitize_text_field($_POST['mata_pelajaran'] ?? '');
        $tipe_soal = sanitize_text_field($_POST['tipe_soal'] ?? '');
        $topik = sanitize_text_field($_POST['topik'] ?? '');
        $jumlah_soal = intval($_POST['jumlah_soal'] ?? 10);

        // Validate required fields
        if (empty($jenjang) || empty($kelas) || empty($mata_pelajaran) || empty($tipe_soal)) {
            wp_send_json_error(array(
                'message' => __('Jenjang, kelas, mata pelajaran, and tipe soal are required.', 'ai-soal-edu')
            ));
            return;
        }

        // Validate jumlah soal for premium (max 5 soal)
        $max_premium_soal = 5;
        if ($jumlah_soal < 1 || $jumlah_soal > $max_premium_soal) {
            wp_send_json_error(array(
                'message' => sprintf(__('Fitur Premium dibatasi maksimal %d soal. Silakan pilih jumlah soal %d atau kurang.', 'ai-soal-edu'), $max_premium_soal, $max_premium_soal)
            ));
            return;
        }

        // Get current user ID
        $user_id = get_current_user_id();

        try {
            // Get global instances
            global $ai_soal_edu_api_engine, $ai_soal_edu_db_handler;

            // Generate questions with AI review
            $result = $ai_soal_edu_api_engine->generate_questions_with_ai_review(
                $jenjang,
                $kelas,
                $mata_pelajaran,
                $topik,
                $jumlah_soal
            );

            if (is_wp_error($result)) {
                wp_send_json_error(array(
                    'message' => $result->get_error_message()
                ));
                return;
            }

            // Save session to database
            $parameter = $jenjang . '-Kelas' . $kelas . '-' . $mata_pelajaran . '-AI-Review';
            if (!empty($topik)) {
                $parameter .= '-' . $topik;
            }

            $session_id = $ai_soal_edu_db_handler->insert_session(
                $user_id,
                $parameter,
                $result['questions_data']
            );

            if (is_wp_error($session_id)) {
                wp_send_json_error(array(
                    'message' => __('Failed to save quiz session.', 'ai-soal-edu')
                ));
                return;
            }

            // Send success response with questions data and AI review
            wp_send_json_success(array(
                'session_id' => $session_id,
                'questions' => $result['questions_data']['questions'],
                'ai_review' => $result['ai_review'],
                'questions_count' => count($result['questions_data']['questions'])
            ));

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An unexpected error occurred.', 'ai-soal-edu')
            ));
        }
    }

    /**
     * Handle generate performance-based AI review AJAX request
     */
    public function handle_generate_performance_ai_review() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'ai-soal-edu')
            ));
            return;
        }

        // Sanitize and validate inputs
        $session_id = intval($_POST['session_id'] ?? 0);
        $skor = intval($_POST['skor'] ?? 0);
        $jawaban_siswa = $_POST['jawaban_siswa'] ?? array();

        // Validate session_id
        if ($session_id <= 0) {
            wp_send_json_error(array(
                'message' => __('Invalid session ID.', 'ai-soal-edu')
            ));
            return;
        }

        // Validate jawaban_siswa as array
        if (!is_array($jawaban_siswa)) {
            $jawaban_siswa = array();
        }

        // Sanitize jawaban_siswa
        $sanitized_answers = array();
        foreach ($jawaban_siswa as $question_id => $answer) {
            $sanitized_answers[intval($question_id)] = sanitize_text_field($answer);
        }

        try {
            // Get global instances
            global $ai_soal_edu_db_handler, $ai_soal_edu_api_engine;

            // Get session data
            $session = $ai_soal_edu_db_handler->get_session($session_id);
            if (!$session) {
                wp_send_json_error(array(
                    'message' => __('Quiz session not found.', 'ai-soal-edu')
                ));
                return;
            }

            // Extract quiz parameters from session
            $parameter_parts = explode('-', $session['parameter']);
            $jenjang = isset($parameter_parts[0]) ? $parameter_parts[0] : 'SD';
            $kelas = isset($parameter_parts[1]) ? intval(str_replace('Kelas', '', $parameter_parts[1])) : 1;
            $mata_pelajaran = isset($parameter_parts[2]) ? $parameter_parts[2] : 'Matematika';

            // Find topik (if exists)
            $topik = '';
            for ($i = 3; $i < count($parameter_parts); $i++) {
                if (!str_contains($parameter_parts[$i], 'AI-Review')) {
                    $topik .= ($topik ? '-' : '') . $parameter_parts[$i];
                }
            }

            // Generate performance-based AI review
            $ai_review = $ai_soal_edu_api_engine->generate_performance_ai_review(
                $jenjang,
                $kelas,
                $mata_pelajaran,
                $topik,
                $session['soal_json'],
                $sanitized_answers,
                $skor
            );

            if (is_wp_error($ai_review)) {
                wp_send_json_error(array(
                    'message' => __('Failed to generate AI review.', 'ai-soal-edu')
                ));
                return;
            }

            // Send success response with AI review
            wp_send_json_success(array(
                'ai_review' => $ai_review
            ));

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An unexpected error occurred.', 'ai-soal-edu')
            ));
        }
    }

    /**
     * Handle save quiz result AJAX request
     */
    public function handle_save_quiz_result() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ai_soal_edu_nonce')) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'ai-soal-edu')
            ));
            return;
        }

        // Sanitize and validate inputs
        $session_id = intval($_POST['session_id'] ?? 0);
        $jawaban_siswa = $_POST['jawaban_siswa'] ?? array();

        // Validate session_id
        if ($session_id <= 0) {
            wp_send_json_error(array(
                'message' => __('Invalid session ID.', 'ai-soal-edu')
            ));
            return;
        }

        // Validate jawaban_siswa as array
        if (!is_array($jawaban_siswa)) {
            $jawaban_siswa = array();
        }

        // Sanitize jawaban_siswa
        $sanitized_answers = array();
        foreach ($jawaban_siswa as $question_id => $answer) {
            $sanitized_answers[intval($question_id)] = sanitize_text_field($answer);
        }

        // Get current user ID
        $user_id = get_current_user_id();

        // Get global instances
        global $ai_soal_edu_db_handler;

        // Verify session exists
        $session = $ai_soal_edu_db_handler->get_session($session_id);
        if (!$session) {
            wp_send_json_error(array(
                'message' => __('Quiz session not found.', 'ai-soal-edu')
            ));
            return;
        }

        // Calculate score based on correct answers
        $skor = $this->calculate_quiz_score($session, $sanitized_answers);

        try {
            // Save result to database
            $result_id = $ai_soal_edu_db_handler->insert_result(
                $session_id,
                $user_id,
                $skor,
                $sanitized_answers
            );

            if (is_wp_error($result_id)) {
                wp_send_json_error(array(
                    'message' => __('Failed to save quiz result.', 'ai-soal-edu')
                ));
                return;
            }

            // Prepare response data
            $response_data = array(
                'result_id' => $result_id,
                'skor' => $skor,
                'message' => sprintf(__('Quiz completed! Your score: %d/100', 'ai-soal-edu'), $skor)
            );

            // Send success response
            wp_send_json_success($response_data);

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An unexpected error occurred.', 'ai-soal-edu')
            ));
        }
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

        // Check permissions (user can only access their own sessions, admins can access all)
        $current_user_id = get_current_user_id();
        if (!current_user_can('manage_options') && $session['user_id'] != $current_user_id) {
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

        // Check if user has permission to view results
        $current_user_id = get_current_user_id();
        global $ai_soal_edu_db_handler;

        if (!current_user_can('manage_options')) {
            // For non-admins, check if they have results in this session
            $user_results = $ai_soal_edu_db_handler->get_results_by_user($current_user_id, 1);
            $has_access = false;

            foreach ($user_results as $result) {
                if ($result['session_id'] == $session_id) {
                    $has_access = true;
                    break;
                }
            }

            if (!$has_access) {
                return new WP_Error('access_denied', __('You do not have permission to view these results.', 'ai-soal-edu'));
            }
        }

        return $ai_soal_edu_db_handler->get_results_by_session($session_id);
    }

    /**
     * Calculate quiz score based on correct answers
     */
    private function calculate_quiz_score($session, $user_answers) {
        if (!$session || !isset($session['soal_json'])) {
            return 0;
        }

        $quiz_data = $session['soal_json'];
        if (!isset($quiz_data['questions']) || !is_array($quiz_data['questions'])) {
            return 0;
        }

        $questions = $quiz_data['questions'];
        $total_questions = count($questions);
        $correct_answers = 0;

        foreach ($questions as $question) {
            $question_id = $question['id'];

            // Check if user answered this question
            if (!isset($user_answers[$question_id])) {
                continue; // Skip unanswered questions
            }

            $user_answer = $user_answers[$question_id];
            $correct_answer = $question['correct_answer'] ?? '';

            // Compare answers (case-insensitive)
            if (strtoupper($user_answer) === strtoupper($correct_answer)) {
                $correct_answers++;
            }
        }

        // Calculate percentage score
        if ($total_questions > 0) {
            $score = round(($correct_answers / $total_questions) * 100);
        } else {
            $score = 0;
        }

        return intval($score);
    }
}