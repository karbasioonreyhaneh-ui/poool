<?php
/**
 * CSV Import Handler
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Import_CSV {
    
    public static function import_file($file_path) {
        if (!file_exists($file_path)) {
            return new \WP_Error('file_not_found', __('فایل یافت نشد', 'sans'));
        }
        
        $handle = fopen($file_path, 'r');
        if (!$handle) {
            return new \WP_Error('file_read_error', __('خطا در خواندن فایل', 'sans'));
        }
        
        // Read header
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return new \WP_Error('invalid_csv', __('فایل CSV نامعتبر است', 'sans'));
        }
        
        // Validate required columns
        $required_columns = ['service', 'gender', 'date', 'start', 'end'];
        $missing_columns = array_diff($required_columns, $header);
        
        if (!empty($missing_columns)) {
            fclose($handle);
            return new \WP_Error('missing_columns', sprintf(__('ستون‌های زیر در فایل موجود نیست: %s', 'sans'), implode(', ', $missing_columns)));
        }
        
        $results = [
            'success' => 0,
            'duplicate' => 0,
            'error' => 0,
            'errors' => []
        ];
        
        $row_number = 1; // Start from 1 (header is row 0)
        
        while (($row = fgetcsv($handle)) !== false) {
            $row_number++;
            
            try {
                $result = self::import_row($header, $row, $row_number);
                
                if ($result === 'success') {
                    $results['success']++;
                } elseif ($result === 'duplicate') {
                    $results['duplicate']++;
                } else {
                    $results['error']++;
                    $results['errors'][] = sprintf(__('خطا در ردیف %d: %s', 'sans'), $row_number, $result);
                }
            } catch (\Exception $e) {
                $results['error']++;
                $results['errors'][] = sprintf(__('خطا در ردیف %d: %s', 'sans'), $row_number, $e->getMessage());
            }
        }
        
        fclose($handle);
        
        // Log import results
        Logger::log_import('csv', $results);
        
        return $results;
    }
    
    private static function import_row($header, $row, $row_number) {
        // Create associative array from header and row
        $data = array_combine($header, $row);
        
        // Validate and sanitize data
        $validation = self::validate_row($data);
        if (is_wp_error($validation)) {
            return $validation->get_error_message();
        }
        
        $sanitized_data = $validation;
        
        // Check for duplicate
        if (self::is_duplicate($sanitized_data)) {
            return 'duplicate';
        }
        
        // Create session
        $session_id = self::create_session($sanitized_data);
        
        if (is_wp_error($session_id)) {
            return $session_id->get_error_message();
        }
        
        return 'success';
    }
    
    private static function validate_row($data) {
        // Required fields
        $required_fields = ['service', 'gender', 'date', 'start', 'end'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return new \WP_Error('missing_field', sprintf(__('فیلد %s الزامی است', 'sans'), $field));
            }
        }
        
        // Validate gender
        if (!in_array($data['gender'], ['male', 'female'])) {
            return new \WP_Error('invalid_gender', __('جنسیت باید male یا female باشد', 'sans'));
        }
        
        // Validate service
        $services = Services::get_services();
        if (!isset($services[$data['service']])) {
            return new \WP_Error('invalid_service', sprintf(__('سرویس %s موجود نیست', 'sans'), $data['service']));
        }
        
        // Validate date format (Jalali: YYYY-MM-DD)
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date'])) {
            return new \WP_Error('invalid_date', __('فرمت تاریخ نامعتبر است. باید YYYY-MM-DD باشد', 'sans'));
        }
        
        // Validate time format (HH:MM)
        if (!preg_match('/^\d{2}:\d{2}$/', $data['start']) || !preg_match('/^\d{2}:\d{2}$/', $data['end'])) {
            return new \WP_Error('invalid_time', __('فرمت زمان نامعتبر است. باید HH:MM باشد', 'sans'));
        }
        
        // Convert Jalali date to Gregorian
        $jalali_parts = explode('-', $data['date']);
        $gregorian = Jalali::jalali_to_gregorian($jalali_parts[0], $jalali_parts[1], $jalali_parts[2]);
        
        // Create datetime strings
        $start_datetime = sprintf('%04d-%02d-%02d %s:00', $gregorian[0], $gregorian[1], $gregorian[2], $data['start']);
        $end_datetime = sprintf('%04d-%02d-%02d %s:00', $gregorian[0], $gregorian[1], $gregorian[2], $data['end']);
        
        // Validate datetime
        if (strtotime($start_datetime) >= strtotime($end_datetime)) {
            return new \WP_Error('invalid_time_range', __('زمان پایان باید بعد از زمان شروع باشد', 'sans'));
        }
        
        return [
            'service' => sanitize_text_field($data['service']),
            'gender' => sanitize_text_field($data['gender']),
            'start_datetime' => $start_datetime,
            'end_datetime' => $end_datetime,
            'note' => isset($data['note']) ? sanitize_textarea_field($data['note']) : '',
            'capacity' => isset($data['capacity']) ? intval($data['capacity']) : 0
        ];
    }
    
    private static function is_duplicate($data) {
        $args = [
            'post_type' => 'sans_session',
            'post_status' => 'publish',
            'numberposts' => 1,
            'meta_query' => [
                [
                    'key' => 'service',
                    'value' => $data['service'],
                    'compare' => '='
                ],
                [
                    'key' => 'gender',
                    'value' => $data['gender'],
                    'compare' => '='
                ],
                [
                    'key' => 'start_datetime',
                    'value' => $data['start_datetime'],
                    'compare' => '='
                ],
                [
                    'key' => 'end_datetime',
                    'value' => $data['end_datetime'],
                    'compare' => '='
                ]
            ]
        ];
        
        $existing = get_posts($args);
        return !empty($existing);
    }
    
    private static function create_session($data) {
        $post_data = [
            'post_title' => sprintf('%s - %s', $data['service'], $data['gender']),
            'post_type' => 'sans_session',
            'post_status' => 'publish'
        ];
        
        $post_id = wp_insert_post($post_data);
        
        if (is_wp_error($post_id)) {
            return $post_id;
        }
        
        // Save meta fields
        foreach ($data as $key => $value) {
            update_post_meta($post_id, $key, $value);
        }
        
        return $post_id;
    }
    
    public static function get_sample_csv() {
        $sample_data = [
            ['service', 'gender', 'date', 'start', 'end', 'note', 'capacity'],
            ['pool', 'male', '1404-06-05', '16:00', '22:00', 'سانس استخر آقایان', '20'],
            ['massage', 'female', '1404-06-05', '20:00', '24:00', 'سانس ماساژ بانوان', '5'],
            ['gym', 'male', '1404-06-06', '08:00', '12:00', 'سانس باشگاه صبح', '15'],
            ['sauna', 'female', '1404-06-06', '14:00', '18:00', 'سانس سونا عصر', '8']
        ];
        
        $csv_content = '';
        foreach ($sample_data as $row) {
            $csv_content .= implode(',', array_map(function($field) {
                return '"' . str_replace('"', '""', $field) . '"';
            }, $row)) . "\n";
        }
        
        return $csv_content;
    }
}