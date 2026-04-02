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
     * Create database tables
     */
    public function create_tables() {
        $charset_collate = $this->wpdb->get_charset_collate();

        // SQL for sessions table
        $sql_sessions = "CREATE TABLE {$this->table_sessions} (
            id INT NOT NULL AUTO_INCREMENT,
            user_id BIGINT DEFAULT 0,
            parameter VARCHAR(255) NOT NULL,
            soal_json LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_user_id (user_id),
            INDEX idx_created_at (created_at)
        ) $charset_collate;";

        // SQL for results table
        $sql_results = "CREATE TABLE {$this->table_results} (
            id INT NOT NULL AUTO_INCREMENT,
            session_id INT NOT NULL,
            user_id BIGINT DEFAULT 0,
            skor INT NOT NULL,
            jawaban_siswa TEXT,
            completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_session_id (session_id),
            INDEX idx_user_id (user_id),
            INDEX idx_completed_at (completed_at),
            FOREIGN KEY (session_id) REFERENCES {$this->table_sessions}(id) ON DELETE CASCADE
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_sessions);
        dbDelta($sql_results);

        // Store database version
        update_option('ai_soal_edu_db_version', '1.0');
    }

    /**
     * Insert quiz session
     */
    public function insert_session($user_id, $parameter, $soal_json) {
        $data = array(
            'user_id' => intval($user_id),
            'parameter' => sanitize_text_field($parameter),
            'soal_json' => wp_json_encode($soal_json),
        );

        $result = $this->wpdb->insert(
            $this->table_sessions,
            $data,
            array('%d', '%s', '%s')
        );

        if ($result === false) {
            return new WP_Error('db_insert_error', 'Failed to insert quiz session');
        }

        return $this->wpdb->insert_id;
    }

    /**
     * Get quiz session by ID
     */
    public function get_session($session_id) {
        $session_id = intval($session_id);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_sessions} WHERE id = %d",
            $session_id
        );

        $session = $this->wpdb->get_row($query, ARRAY_A);

        if ($session) {
            $session['soal_json'] = json_decode($session['soal_json'], true);
        }

        return $session;
    }

    /**
     * Insert quiz result
     */
    public function insert_result($session_id, $user_id, $skor, $jawaban_siswa) {
        $data = array(
            'session_id' => intval($session_id),
            'user_id' => intval($user_id),
            'skor' => intval($skor),
            'jawaban_siswa' => wp_json_encode($jawaban_siswa),
        );

        $result = $this->wpdb->insert(
            $this->table_results,
            $data,
            array('%d', '%d', '%d', '%s')
        );

        if ($result === false) {
            return new WP_Error('db_insert_error', 'Failed to insert quiz result');
        }

        return $this->wpdb->insert_id;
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
            $result['jawaban_siswa'] = json_decode($result['jawaban_siswa'], true);
        }

        return $results;
    }

    /**
     * Get quiz results by user ID
     */
    public function get_results_by_user($user_id, $limit = 10) {
        $user_id = intval($user_id);
        $limit = intval($limit);

        $query = $this->wpdb->prepare(
            "SELECT r.*, s.parameter, s.created_at as session_created
             FROM {$this->table_results} r
             LEFT JOIN {$this->table_sessions} s ON r.session_id = s.id
             WHERE r.user_id = %d
             ORDER BY r.completed_at DESC
             LIMIT %d",
            $user_id, $limit
        );

        $results = $this->wpdb->get_results($query, ARRAY_A);

        foreach ($results as &$result) {
            $result['jawaban_siswa'] = json_decode($result['jawaban_siswa'], true);
        }

        return $results;
    }

    /**
     * Clean up old sessions (optional maintenance)
     */
    public function cleanup_old_sessions($days = 30) {
        $days = intval($days);

        $query = $this->wpdb->prepare(
            "DELETE FROM {$this->table_sessions}
             WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)
             AND id NOT IN (SELECT session_id FROM {$this->table_results})",
            $days
        );

        return $this->wpdb->query($query);
    }

    /**
     * Get statistics for admin dashboard
     */
    public function get_statistics() {
        $stats = array();

        // Total sessions
        $stats['total_sessions'] = $this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_sessions}"
        );

        // Total results
        $stats['total_results'] = $this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_results}"
        );

        // Average score
        $stats['average_score'] = $this->wpdb->get_var(
            "SELECT AVG(skor) FROM {$this->table_results}"
        );

        // Sessions today
        $stats['sessions_today'] = $this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_sessions} WHERE DATE(created_at) = CURDATE()"
        );

        return $stats;
    }
}