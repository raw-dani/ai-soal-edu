<?php
/**
 * Uninstall handler for AI Soal Edu Plugin
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Always clean up plugin transients
$wpdb->query(
    "DELETE FROM {$wpdb->options}
     WHERE option_name LIKE '\_transient\_ai\_soal\_edu\_%'
        OR option_name LIKE '\_transient\_timeout\_ai\_soal\_edu\_%'"
);

// Only delete user quiz data and settings if explicitly opted in
if (get_option('ai_soal_edu_delete_data_on_uninstall', '0') === '1') {
    $table_results  = $wpdb->prefix . 'ai_quiz_results';
    $table_sessions = $wpdb->prefix . 'ai_quiz_sessions';

    $wpdb->query("DROP TABLE IF EXISTS {$table_results}");
    $wpdb->query("DROP TABLE IF EXISTS {$table_sessions}");

    $options = array(
        'ai_soal_edu_version',
        'ai_soal_edu_db_version',
        'ai_soal_edu_openai_api_key',
        'ai_soal_edu_openai_model',
        'ai_soal_edu_guest_max_soal',
        'ai_soal_edu_member_max_soal',
        'ai_soal_edu_rate_limit_guest',
        'ai_soal_edu_rate_limit_user',
        'ai_soal_edu_default_timer_minutes',
        'ai_soal_edu_enable_katex',
        'ai_soal_edu_delete_data_on_uninstall',
    );

    foreach ($options as $option) {
        delete_option($option);
    }
}
