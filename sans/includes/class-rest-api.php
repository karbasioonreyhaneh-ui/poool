<?php
/**
 * REST API for Sans Plugin
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Rest_API {
    
    public function __construct() {
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
    }
    
    public static function register_routes() {
        register_rest_route('sans/v1', '/sessions', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_sessions'],
                'permission_callback' => '__return_true',
                'args' => [
                    'year' => [
                        'required' => false,
                        'type' => 'integer',
                        'default' => null
                    ],
                    'month' => [
                        'required' => false,
                        'type' => 'integer',
                        'default' => null
                    ],
                    'gender' => [
                        'required' => false,
                        'type' => 'string',
                        'default' => 'all',
                        'enum' => ['all', 'male', 'female']
                    ],
                    'service' => [
                        'required' => false,
                        'type' => 'string',
                        'default' => ''
                    ]
                ]
            ]
        ]);
        
        register_rest_route('sans/v1', '/services', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_services'],
                'permission_callback' => '__return_true'
            ]
        ]);
        
        register_rest_route('sans/v1', '/import/csv', [
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'import_csv'],
                'permission_callback' => [__CLASS__, 'check_admin_permission']
            ]
        ]);
        
        register_rest_route('sans/v1', '/import/ics', [
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'import_ics'],
                'permission_callback' => [__CLASS__, 'check_admin_permission']
            ]
        ]);
    }
    
    public static function check_admin_permission() {
        return current_user_can('manage_options');
    }
    
    public static function get_sessions($request) {
        $year = $request->get_param('year');
        $month = $request->get_param('month');
        $gender = $request->get_param('gender');
        $service = $request->get_param('service');
        
        // Use cache key for performance
        $cache_key = "sans_sessions_{$year}_{$month}_{$gender}_{$service}";
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return rest_ensure_response($cached);
        }
        
        $args = [
            'post_type' => 'sans_session',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => []
        ];
        
        // Date range filter
        if ($year && $month) {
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
        }
        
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
        
        // Cache for 1 hour
        set_transient($cache_key, $sessions, HOUR_IN_SECONDS);
        
        return rest_ensure_response($sessions);
    }
    
    public static function get_services($request) {
        $services = Services::get_services();
        return rest_ensure_response($services);
    }
    
    public static function import_csv($request) {
        $file = $request->get_file_params();
        
        if (empty($file['csv_file'])) {
            return new \WP_Error('no_file', __('فایل CSV انتخاب نشده است', 'sans'), ['status' => 400]);
        }
        
        $csv_file = $file['csv_file'];
        
        if ($csv_file['error'] !== UPLOAD_ERR_OK) {
            return new \WP_Error('upload_error', __('خطا در آپلود فایل', 'sans'), ['status' => 400]);
        }
        
        if ($csv_file['type'] !== 'text/csv' && $csv_file['type'] !== 'application/csv') {
            return new \WP_Error('invalid_type', __('نوع فایل نامعتبر است', 'sans'), ['status' => 400]);
        }
        
        $result = Import_CSV::import_file($csv_file['tmp_name']);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        return rest_ensure_response($result);
    }
    
    public static function import_ics($request) {
        $file = $request->get_file_params();
        
        if (empty($file['ics_file'])) {
            return new \WP_Error('no_file', __('فایل ICS انتخاب نشده است', 'sans'), ['status' => 400]);
        }
        
        $ics_file = $file['ics_file'];
        
        if ($ics_file['error'] !== UPLOAD_ERR_OK) {
            return new \WP_Error('upload_error', __('خطا در آپلود فایل', 'sans'), ['status' => 400]);
        }
        
        $result = Import_ICS::import_file($ics_file['tmp_name']);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        return rest_ensure_response($result);
    }
}