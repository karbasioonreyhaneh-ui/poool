<?php
/**
 * Helper functions for Sans plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get plugin appearance options
 */
function sans_get_appearance_options() {
    $defaults = [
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
    
    return wp_parse_args(get_option('sans_appearance', []), $defaults);
}

/**
 * Get services
 */
function sans_get_services() {
    return get_option('sans_services', []);
}

/**
 * Get service by slug
 */
function sans_get_service($slug) {
    $services = sans_get_services();
    return isset($services[$slug]) ? $services[$slug] : null;
}

/**
 * Format time for display
 */
function sans_format_time($time) {
    return date('H:i', strtotime($time));
}

/**
 * Format date for display
 */
function sans_format_date($date) {
    return date_i18n('Y/m/d', strtotime($date));
}

/**
 * Get gender label
 */
function sans_get_gender_label($gender) {
    $labels = [
        'male' => __('مرد', 'sans'),
        'female' => __('زن', 'sans'),
        'all' => __('هر دو', 'sans')
    ];
    
    return isset($labels[$gender]) ? $labels[$gender] : $gender;
}

/**
 * Sanitize and validate session data
 */
function sans_sanitize_session_data($data) {
    $sanitized = [];
    
    // Gender
    $sanitized['gender'] = in_array($data['gender'], ['male', 'female']) ? $data['gender'] : 'male';
    
    // Service
    $sanitized['service'] = sanitize_text_field($data['service']);
    
    // Start and end datetime
    $sanitized['start_datetime'] = sanitize_text_field($data['start_datetime']);
    $sanitized['end_datetime'] = sanitize_text_field($data['end_datetime']);
    
    // Note
    $sanitized['note'] = sanitize_textarea_field($data['note']);
    
    // Capacity
    $sanitized['capacity'] = intval($data['capacity']);
    
    return $sanitized;
}

/**
 * Validate session data
 */
function sans_validate_session_data($data) {
    $errors = [];
    
    // Check required fields
    if (empty($data['service'])) {
        $errors[] = __('سرویس الزامی است', 'sans');
    }
    
    if (empty($data['start_datetime'])) {
        $errors[] = __('زمان شروع الزامی است', 'sans');
    }
    
    if (empty($data['end_datetime'])) {
        $errors[] = __('زمان پایان الزامی است', 'sans');
    }
    
    // Check datetime format
    if (!empty($data['start_datetime']) && !strtotime($data['start_datetime'])) {
        $errors[] = __('فرمت زمان شروع نامعتبر است', 'sans');
    }
    
    if (!empty($data['end_datetime']) && !strtotime($data['end_datetime'])) {
        $errors[] = __('فرمت زمان پایان نامعتبر است', 'sans');
    }
    
    // Check if end time is after start time
    if (!empty($data['start_datetime']) && !empty($data['end_datetime'])) {
        $start = strtotime($data['start_datetime']);
        $end = strtotime($data['end_datetime']);
        
        if ($end <= $start) {
            $errors[] = __('زمان پایان باید بعد از زمان شروع باشد', 'sans');
        }
    }
    
    return $errors;
}

/**
 * Get sessions for a specific month and gender
 */
function sans_get_sessions($year, $month, $gender = 'all', $service = '') {
    $args = [
        'post_type' => 'sans_session',
        'post_status' => 'publish',
        'numberposts' => -1,
        'meta_query' => []
    ];
    
    // Date range for the month
    $start_date = sprintf('%04d-%02d-01', $year, $month);
    $end_date = date('Y-m-t', strtotime($start_date));
    
    $args['meta_query'][] = [
        'relation' => 'AND',
        [
            'key' => 'start_datetime',
            'value' => $start_date,
            'compare' => '>=',
            'type' => 'DATE'
        ],
        [
            'key' => 'start_datetime',
            'value' => $end_date,
            'compare' => '<=',
            'type' => 'DATE'
        ]
    ];
    
    // Gender filter
    if ($gender !== 'all') {
        $args['meta_query'][] = [
            'key' => 'gender',
            'value' => $gender,
            'compare' => '='
        ];
    }
    
    // Service filter
    if (!empty($service)) {
        $args['meta_query'][] = [
            'key' => 'service',
            'value' => $service,
            'compare' => '='
        ];
    }
    
    $posts = get_posts($args);
    $sessions = [];
    
    foreach ($posts as $post) {
        $sessions[] = [
            'id' => $post->ID,
            'title' => $post->post_title,
            'gender' => get_post_meta($post->ID, 'gender', true),
            'service' => get_post_meta($post->ID, 'service', true),
            'start_datetime' => get_post_meta($post->ID, 'start_datetime', true),
            'end_datetime' => get_post_meta($post->ID, 'end_datetime', true),
            'note' => get_post_meta($post->ID, 'note', true),
            'capacity' => get_post_meta($post->ID, 'capacity', true)
        ];
    }
    
    return $sessions;
}

/**
 * Log message
 */
function sans_log($message, $type = 'info') {
    if (class_exists('Sans\Logger')) {
        Sans\Logger::log($message, $type);
    }
}

/**
 * Get CSS variables for appearance
 */
function sans_get_css_variables() {
    $options = sans_get_appearance_options();
    
    return [
        '--male-bg' => $options['male_bg'],
        '--male-bd' => $options['male_bd'],
        '--male-tx' => $options['male_tx'],
        '--female-bg' => $options['female_bg'],
        '--female-bd' => $options['female_bd'],
        '--female-tx' => $options['female_tx'],
        '--font-size' => $options['font_size'],
        '--card-radius' => $options['card_radius'],
        '--card-spacing' => $options['card_spacing']
    ];
}

/**
 * Output CSS variables
 */
function sans_output_css_variables() {
    $variables = sans_get_css_variables();
    $css = ':root {';
    
    foreach ($variables as $var => $value) {
        $css .= $var . ': ' . $value . ';';
    }
    
    $css .= '}';
    
    echo '<style>' . $css . '</style>';
}

/**
 * Get current Jalali date
 */
function sans_get_current_jalali() {
    if (class_exists('Sans\Jalali')) {
        return Sans\Jalali::get_current_jalali();
    }
    
    return [date('Y'), date('m'), date('d')];
}

/**
 * Convert Jalali to Gregorian
 */
function sans_jalali_to_gregorian($year, $month, $day) {
    if (class_exists('Sans\Jalali')) {
        return Sans\Jalali::jalali_to_gregorian($year, $month, $day);
    }
    
    return [$year, $month, $day];
}

/**
 * Convert Gregorian to Jalali
 */
function sans_gregorian_to_jalali($year, $month, $day) {
    if (class_exists('Sans\Jalali')) {
        return Sans\Jalali::gregorian_to_jalali($year, $month, $day);
    }
    
    return [$year, $month, $day];
}