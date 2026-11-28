<?php
/**
 * Plugin Name: AI Generator Soal Edu
 * Plugin URI: https://github.com/raw-dani/ai-soal-edu
 * Description: Plugin WordPress untuk generate soal ujian & latihan SD, MI, SMP, SMA secara otomatis menggunakan AI OpenAI, lengkap dengan mode latihan/ujian, rumus KaTeX, dan analisis AI.
 * Version: 1.2.0
 * Author: Rohmat Ali Wardani
 * Author URI: https://gmteknologi.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-soal-edu
 * Domain Path: /languages
 * Requires at least: 5.9
 * Tested up to: 6.7
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AI_SOAL_EDU_VERSION', '1.2.0');
define('AI_SOAL_EDU_DB_VERSION', '1.2.0');
define('AI_SOAL_EDU_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_SOAL_EDU_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AI_SOAL_EDU_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once AI_SOAL_EDU_PLUGIN_DIR . 'includes/class-icons.php';
require_once AI_SOAL_EDU_PLUGIN_DIR . 'includes/class-curriculum.php';
require_once AI_SOAL_EDU_PLUGIN_DIR . 'includes/class-db-handler.php';
require_once AI_SOAL_EDU_PLUGIN_DIR . 'includes/class-api-engine.php';
require_once AI_SOAL_EDU_PLUGIN_DIR . 'includes/class-shortcodes.php';
require_once AI_SOAL_EDU_PLUGIN_DIR . 'includes/class-endpoints.php';

// Global instances
global $ai_soal_edu_db_handler;
global $ai_soal_edu_api_engine;
global $ai_soal_edu_shortcodes;
global $ai_soal_edu_endpoints;

$ai_soal_edu_db_handler = new AI_Soal_Edu_DB_Handler();
$ai_soal_edu_api_engine = new AI_Soal_Edu_API_Engine();
$ai_soal_edu_shortcodes = new AI_Soal_Edu_Shortcodes();
$ai_soal_edu_endpoints  = new AI_Soal_Edu_Endpoints();

// Activation hook
register_activation_hook(__FILE__, 'ai_soal_edu_activate');
function ai_soal_edu_activate() {
    global $ai_soal_edu_db_handler;

    $ai_soal_edu_db_handler->create_tables();

    add_option('ai_soal_edu_version', AI_SOAL_EDU_VERSION);
    add_option('ai_soal_edu_openai_model', 'gpt-4o-mini');
    add_option('ai_soal_edu_guest_max_soal', 5);
    add_option('ai_soal_edu_member_max_soal', 20);
    add_option('ai_soal_edu_rate_limit_guest', 5);
    add_option('ai_soal_edu_rate_limit_user', 20);
    add_option('ai_soal_edu_default_timer_minutes', 0);
    add_option('ai_soal_edu_enable_katex', '1');
    add_option('ai_soal_edu_delete_data_on_uninstall', '0');

    flush_rewrite_rules();
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'ai_soal_edu_deactivate');
function ai_soal_edu_deactivate() {
    flush_rewrite_rules();
}

// Load text domain
add_action('plugins_loaded', 'ai_soal_edu_load_textdomain');
function ai_soal_edu_load_textdomain() {
    load_plugin_textdomain(
        'ai-soal-edu',
        false,
        dirname(AI_SOAL_EDU_PLUGIN_BASENAME) . '/languages/'
    );
}

// Initialize plugin
add_action('init', 'ai_soal_edu_init');
function ai_soal_edu_init() {
    global $ai_soal_edu_db_handler, $ai_soal_edu_api_engine, $ai_soal_edu_shortcodes, $ai_soal_edu_endpoints;

    ai_soal_edu_check_version();

    $ai_soal_edu_db_handler->init();
    $ai_soal_edu_api_engine->init();
    $ai_soal_edu_shortcodes->init();
    $ai_soal_edu_endpoints->init();
}

/**
 * Check plugin & database version and run upgrades automatically
 */
function ai_soal_edu_check_version() {
    global $ai_soal_edu_db_handler;

    $installed_version = get_option('ai_soal_edu_version');
    $installed_db_version = get_option('ai_soal_edu_db_version');

    if ($installed_db_version !== AI_SOAL_EDU_DB_VERSION && $ai_soal_edu_db_handler) {
        $ai_soal_edu_db_handler->create_tables();
    }

    if ($installed_version !== AI_SOAL_EDU_VERSION) {
        update_option('ai_soal_edu_version', AI_SOAL_EDU_VERSION);
    }
}
