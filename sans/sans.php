<?php
/**
 * Plugin Name: سانس
 * Plugin URI: https://github.com/hoseinmos/sans
 * Description: افزونه مدیریت سانس‌ها با تقویم شمسی و رابط کاربری فارسی
 * Version: 1.0.0
 * Author: hoseinmos
 * Author URI: https://github.com/hoseinmos
 * Text Domain: sans
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('SANS_VERSION', '1.0.0');
define('SANS_PLUGIN_FILE', __FILE__);
define('SANS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SANS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SANS_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'Sans\\';
    $base_dir = SANS_PLUGIN_DIR . 'includes/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . 'class-' . str_replace('\\', '/', strtolower($relative_class)) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Initialize plugin
function sans_init() {
    // Load text domain
    load_plugin_textdomain('sans', false, dirname(SANS_PLUGIN_BASENAME) . '/languages');
    
    // Initialize core classes
    new Sans\Post_Type();
    new Sans\Rest_API();
    new Sans\Admin_Page();
    new Sans\Admin_List();
    new Sans\Services();
    new Sans\Import_CSV();
    new Sans\Import_ICS();
    new Sans\Jalali();
    new Sans\Assets();
    new Sans\Logger();
}
add_action('plugins_loaded', 'sans_init');

// Activation hook
register_activation_hook(__FILE__, 'sans_activate');
function sans_activate() {
    // Create custom post type
    Sans\Post_Type::register_post_type();
    
    // Flush rewrite rules
    flush_rewrite_rules();
    
    // Create default services
    Sans\Services::create_default_services();
    
    // Set default options
    $default_options = [
        'male_bg' => '#e3f2fd',
        'male_bd' => '#2196f3',
        'male_tx' => '#1976d2',
        'female_bg' => '#fce4ec',
        'female_bd' => '#e91e63',
        'female_tx' => '#c2185b',
        'font_size' => '14px',
        'card_radius' => '8px',
        'card_spacing' => '8px',
        'dark_mode' => false,
        'custom_css' => ''
    ];
    
    add_option('sans_appearance', $default_options);
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'sans_deactivate');
function sans_deactivate() {
    flush_rewrite_rules();
}

// Uninstall hook
register_uninstall_hook(__FILE__, 'sans_uninstall');
function sans_uninstall() {
    // Remove all plugin data
    delete_option('sans_appearance');
    delete_option('sans_services');
    
    // Remove all sessions
    $sessions = get_posts([
        'post_type' => 'sans_session',
        'numberposts' => -1,
        'post_status' => 'any'
    ]);
    
    foreach ($sessions as $session) {
        wp_delete_post($session->ID, true);
    }
    
    // Clear transients
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_sans_%'");
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_sans_%'");
}

// Shortcode for frontend display
function sans_shortcode($atts) {
    $atts = shortcode_atts([
        'year' => '',
        'month' => '',
        'gender' => 'all'
    ], $atts, 'sans');
    
    ob_start();
    include SANS_PLUGIN_DIR . 'views/frontend-calendar.php';
    return ob_get_clean();
}
add_shortcode('sans', 'sans_shortcode');

// Helper functions
require_once SANS_PLUGIN_DIR . 'includes/helpers.php';
