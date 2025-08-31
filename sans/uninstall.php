<?php
/**
 * Uninstall script for Sans plugin
 * 
 * This file is executed when the plugin is deleted from WordPress admin
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Check if user has permission to uninstall
if (!current_user_can('activate_plugins')) {
    return;
}

// Remove all plugin options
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

// Clear all transients
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_sans_%'");
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_sans_%'");

// Remove log file if exists
$upload_dir = wp_upload_dir();
$log_file = $upload_dir['basedir'] . '/sans-logs.txt';
if (file_exists($log_file)) {
    unlink($log_file);
}

// Flush rewrite rules
flush_rewrite_rules();