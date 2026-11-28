<?php
/**
 * Database Handler Class for AI Soal Edu Plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_Soal_Edu_DB_Handler {

    /**
     * WordPress database object
     */
    private $wpdb;

    /**
     * Table names
     */
    private $table_sessions;
    private $table_results;

    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;

        $this->table_sessions = $this->wpdb->prefix . 'ai_quiz_sessions';
        $this->table_results = $this->wpdb->prefix . 'ai_quiz_results';
    }

    /**
     * Initialize hooks
     */
    public function init() {
        // Add any initialization hooks if needed
    }

    /**
     * Get table names
     */
    public function get_table_names() {
        return array(
            'sessions' => $this->table_sessions,
            'results'  => $this->table_results,
        );
    }

    /**
     * Create or upgrade database tables using dbDelta-safe SQL
     */
    public function create_tables() {
        $charset_collate = $this->wpdb->get_charset_collate();

        $sql_sessions = "CREATE TABLE {$this->table_sessions} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            session_token VARCHAR(64) NOT NULL DEFAULT '',
            parameter LONGTEXT NOT NULL,
            soal_json LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_user_id (user_id),
            KEY idx_created_at (created_at),
            KEY idx_session_token (session_token)
        ) $charset_collate;";

        $sql_results = "CREATE TABLE {$this->table_results} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_id BIGINT(20) UNSIGNED NOT NULL,
            user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            skor INT(11) NOT NULL DEFAULT 0,
            benar_count INT(11) NOT NULL DEFAULT 0,
            total_soal INT(11) NOT NULL DEFAULT 0,
            durasi_detik INT(11) NOT NULL DEFAULT 0,
            jawaban_siswa LONGTEXT,
            ai_review LONGTEXT,
            completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_session_id (session_id),
            KEY idx_user_id (user_id),
            KEY idx_completed_at (completed_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql_sessions);
        dbDelta($sql_results);

        update_option('ai_soal_edu_db_version', defined('AI_SOAL_EDU_DB_VERSION') ? AI_SOAL_EDU_DB_VERSION : '1.2.0');
    }

    /**
     * Insert quiz session
     *
     * @param int          $user_id
     * @param array|string $parameter Structured metadata array or legacy string
     * @param array        $soal_json Questions payload
     * @param string       $session_token Random ownership token
     * @return int|WP_Error
     */
    public function insert_session($user_id, $parameter, $soal_json, $session_token = '') {
        if (is_array($parameter)) {
            $parameter_value = wp_json_encode($parameter);
        } else {
            $parameter_value = sanitize_text_field((string) $parameter);
        }

        $data = array(
            'user_id'       => intval($user_id),
            'session_token' => sanitize_text_field($session_token),
            'parameter'     => $parameter_value,
            'soal_json'     => wp_json_encode($soal_json),
        );

        $result = $this->wpdb->insert(
            $this->table_sessions,
            $data,
            array('%d', '%s', '%s', '%s')
        );

        if ($result === false) {
            return new WP_Error('db_insert_error', __('Failed to insert quiz session.', 'ai-soal-edu'));
        }

        return intval($this->wpdb->insert_id);
    }

    /**
     * Parse session parameter column (supports both JSON and legacy hyphen-delimited strings).
     */
    public static function parse_parameter($raw_parameter) {
        $defaults = array(
            'jenjang'           => 'SD',
            'kelas'             => 1,
            'mata_pelajaran'    => 'matematika',
            'tipe_soal'         => 'pilihan-ganda',
            'topik'             => '',
            'tingkat_kesulitan' => 'sedang',
            'mode'              => 'ujian',
            'is_ai_review'      => false,
            'jumlah_soal'       => 0,
        );

        if (is_array($raw_parameter)) {
            return array_merge($defaults, $raw_parameter);
        }

        $decoded = json_decode((string) $raw_parameter, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_merge($defaults, $decoded);
        }

        // Legacy fallback: "SMA-Kelas10-bahasa-indonesia-Aljabar"
        $raw = (string) $raw_parameter;
        if (preg_match('/^(SD|MI|SMP|SMA)-Kelas(\d+)-(.+)$/', $raw, $matches)) {
            $defaults['jenjang'] = $matches[1];
            $defaults['kelas'] = intval($matches[2]);
            $remainder = $matches[3];
            $defaults['is_ai_review'] = (strpos($remainder, 'AI-Review') !== false);
            $remainder = str_replace('-AI-Review', '', $remainder);
            $defaults['mata_pelajaran'] = $remainder;
        }

        return $defaults;
    }

    /**
     * Get quiz session by ID
     */
    public function get_session($session_id) {
        $session_id = intval($session_id);
        if ($session_id <= 0) {
            return null;
        }

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_sessions} WHERE id = %d",
            $session_id
        );

        $session = $this->wpdb->get_row($query, ARRAY_A);

        if ($session) {
            $decoded_soal = json_decode($session['soal_json'], true);
            $session['soal_json'] = is_array($decoded_soal) ? $decoded_soal : array();
            $session['parameter_data'] = self::parse_parameter($session['parameter']);
        }

        return $session;
    }

    /**
     * Insert quiz result
     */
    public function insert_result($session_id, $user_id, $skor, $jawaban_siswa, $benar_count = 0, $total_soal = 0, $durasi_detik = 0) {
        $data = array(
            'session_id'    => intval($session_id),
            'user_id'       => intval($user_id),
            'skor'          => intval($skor),
            'benar_count'   => intval($benar_count),
            'total_soal'    => intval($total_soal),
            'durasi_detik'  => max(0, intval($durasi_detik)),
            'jawaban_siswa' => wp_json_encode($jawaban_siswa),
            'ai_review'     => '',
        );

        $result = $this->wpdb->insert(
            $this->table_results,
            $data,
            array('%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s')
        );

        if ($result === false) {
            return new WP_Error('db_insert_error', __('Failed to insert quiz result.', 'ai-soal-edu'));
        }

        return intval($this->wpdb->insert_id);
    }

    /**
     * Store generated AI review for an existing quiz result
     */
    public function update_result_ai_review($result_id, $ai_review) {
        $result_id = intval($result_id);
        if ($result_id <= 0) {
            return false;
        }

        return $this->wpdb->update(
            $this->table_results,
            array('ai_review' => wp_kses_post($ai_review)),
            array('id' => $result_id),
            array('%s'),
            array('%d')
        );
    }

    /**
     * Get single quiz result by ID (joined with session metadata)
     */
    public function get_result($result_id) {
        $result_id = intval($result_id);
        if ($result_id <= 0) {
            return null;
        }

        $query = $this->wpdb->prepare(
            "SELECT r.*, s.parameter, s.soal_json, s.created_at AS session_created
             FROM {$this->table_results} r
             LEFT JOIN {$this->table_sessions} s ON r.session_id = s.id
             WHERE r.id = %d",
            $result_id
        );

        $row = $this->wpdb->get_row($query, ARRAY_A);
        if ($row) {
            $decoded_answers = json_decode($row['jawaban_siswa'], true);
            $row['jawaban_siswa'] = is_array($decoded_answers) ? $decoded_answers : array();
            $decoded_soal = json_decode((string) $row['soal_json'], true);
            $row['soal_json'] = is_array($decoded_soal) ? $decoded_soal : array();
            $row['parameter_data'] = self::parse_parameter($row['parameter']);
        }

        return $row;
    }

    /**
     * Get quiz results by session ID
     */
    public function get_results_by_session($session_id) {
        $session_id = intval($session_id);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_results} WHERE session_id = %d ORDER BY completed_at DESC",
            $session_id
        );

        $results = $this->wpdb->get_results($query, ARRAY_A);

        foreach ($results as &$result) {
            $decoded = json_decode($result['jawaban_siswa'], true);
            $result['jawaban_siswa'] = is_array($decoded) ? $decoded : array();
        }

        return $results;
    }

    /**
     * Check whether a user has at least one result for a given session ID
     */
    public function user_has_session_result($session_id, $user_id) {
        $count = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_results} WHERE session_id = %d AND user_id = %d",
                intval($session_id),
                intval($user_id)
            )
        );

        return intval($count) > 0;
    }

    /**
     * Get quiz results by user ID
     */
    public function get_results_by_user($user_id, $limit = 10, $offset = 0) {
        $user_id = intval($user_id);
        $limit = max(1, min(100, intval($limit)));
        $offset = max(0, intval($offset));

        $query = $this->wpdb->prepare(
            "SELECT r.*, s.parameter, s.created_at AS session_created
             FROM {$this->table_results} r
             LEFT JOIN {$this->table_sessions} s ON r.session_id = s.id
             WHERE r.user_id = %d
             ORDER BY r.completed_at DESC
             LIMIT %d OFFSET %d",
            $user_id,
            $limit,
            $offset
        );

        $results = $this->wpdb->get_results($query, ARRAY_A);

        foreach ($results as &$result) {
            $decoded = json_decode($result['jawaban_siswa'], true);
            $result['jawaban_siswa'] = is_array($decoded) ? $decoded : array();
            $result['parameter_data'] = self::parse_parameter($result['parameter']);
        }

        return $results;
    }

    /**
     * Get recent quiz results across all users (for admin analytics)
     */
    public function get_recent_results($limit = 20) {
        $limit = max(1, min(100, intval($limit)));

        $query = $this->wpdb->prepare(
            "SELECT r.id, r.session_id, r.user_id, r.skor, r.benar_count, r.total_soal, r.durasi_detik, r.completed_at, s.parameter
             FROM {$this->table_results} r
             LEFT JOIN {$this->table_sessions} s ON r.session_id = s.id
             ORDER BY r.completed_at DESC
             LIMIT %d",
            $limit
        );

        $results = $this->wpdb->get_results($query, ARRAY_A);

        foreach ($results as &$result) {
            $result['parameter_data'] = self::parse_parameter($result['parameter']);
        }

        return $results;
    }

    /**
     * Clean up old uncompleted sessions safely using LEFT JOIN
     */
    public function cleanup_old_sessions($days = 30) {
        $days = max(1, intval($days));

        $query = $this->wpdb->prepare(
            "DELETE s FROM {$this->table_sessions} s
             LEFT JOIN {$this->table_results} r ON s.id = r.session_id
             WHERE r.id IS NULL
             AND s.created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        );

        return $this->wpdb->query($query);
    }

    /**
     * Get statistics for admin dashboard
     */
    public function get_statistics() {
        $stats = array();

        $stats['total_sessions'] = intval($this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_sessions}"
        ));

        $stats['total_results'] = intval($this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_results}"
        ));

        $avg = $this->wpdb->get_var(
            "SELECT AVG(skor) FROM {$this->table_results}"
        );
        $stats['average_score'] = $avg !== null ? round(floatval($avg), 1) : 0;

        $stats['sessions_today'] = intval($this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_sessions} WHERE DATE(created_at) = CURDATE()"
        ));

        $stats['logged_in_users'] = intval($this->wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id) FROM {$this->table_sessions} WHERE user_id > 0"
        ));

        return $stats;
    }

    /**
     * Drop custom tables (only called on opt-in uninstall)
     */
    public function drop_tables() {
        $this->wpdb->query("DROP TABLE IF EXISTS {$this->table_results}");
        $this->wpdb->query("DROP TABLE IF EXISTS {$this->table_sessions}");
    }
}
