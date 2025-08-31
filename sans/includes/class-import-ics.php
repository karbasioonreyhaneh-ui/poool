<?php
/**
 * ICS Import Handler
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Import_ICS {
    
    public static function import_file($file_path) {
        if (!file_exists($file_path)) {
            return new \WP_Error('file_not_found', __('فایل یافت نشد', 'sans'));
        }
        
        $content = file_get_contents($file_path);
        if ($content === false) {
            return new \WP_Error('file_read_error', __('خطا در خواندن فایل', 'sans'));
        }
        
        $events = self::parse_ics($content);
        
        if (is_wp_error($events)) {
            return $events;
        }
        
        $results = [
            'success' => 0,
            'duplicate' => 0,
            'error' => 0,
            'errors' => []
        ];
        
        foreach ($events as $event) {
            try {
                $result = self::import_event($event);
                
                if ($result === 'success') {
                    $results['success']++;
                } elseif ($result === 'duplicate') {
                    $results['duplicate']++;
                } else {
                    $results['error']++;
                    $results['errors'][] = $result;
                }
            } catch (\Exception $e) {
                $results['error']++;
                $results['errors'][] = $e->getMessage();
            }
        }
        
        // Log import results
        Logger::log_import('ics', $results);
        
        return $results;
    }
    
    private static function parse_ics($content) {
        $lines = explode("\n", $content);
        $events = [];
        $current_event = null;
        $in_event = false;
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (empty($line)) {
                continue;
            }
            
            // Start of event
            if ($line === 'BEGIN:VEVENT') {
                $current_event = [];
                $in_event = true;
                continue;
            }
            
            // End of event
            if ($line === 'END:VEVENT') {
                if ($current_event) {
                    $events[] = $current_event;
                }
                $current_event = null;
                $in_event = false;
                continue;
            }
            
            // Parse event properties
            if ($in_event && $current_event !== null) {
                $property = self::parse_ics_property($line);
                if ($property) {
                    $current_event[$property['name']] = $property['value'];
                }
            }
        }
        
        if (empty($events)) {
            return new \WP_Error('no_events', __('هیچ رویدادی در فایل یافت نشد', 'sans'));
        }
        
        return $events;
    }
    
    private static function parse_ics_property($line) {
        if (strpos($line, ':') === false) {
            return null;
        }
        
        $parts = explode(':', $line, 2);
        $name = strtoupper($parts[0]);
        $value = $parts[1];
        
        // Handle multi-line values
        if (strpos($value, '\\n') !== false) {
            $value = str_replace('\\n', "\n", $value);
        }
        
        // Handle escaped characters
        $value = str_replace('\\;', ';', $value);
        $value = str_replace('\\,', ',', $value);
        $value = str_replace('\\\\', '\\', $value);
        
        return [
            'name' => $name,
            'value' => $value
        ];
    }
    
    private static function import_event($event) {
        // Validate required fields
        if (empty($event['DTSTART']) || empty($event['DTEND'])) {
            return __('رویداد باید زمان شروع و پایان داشته باشد', 'sans');
        }
        
        // Parse datetime
        $start_datetime = self::parse_ics_datetime($event['DTSTART']);
        $end_datetime = self::parse_ics_datetime($event['DTEND']);
        
        if (!$start_datetime || !$end_datetime) {
            return __('فرمت زمان نامعتبر است', 'sans');
        }
        
        // Extract service and gender from summary
        $summary = isset($event['SUMMARY']) ? $event['SUMMARY'] : '';
        $description = isset($event['DESCRIPTION']) ? $event['DESCRIPTION'] : '';
        
        $service_gender = self::extract_service_gender($summary, $description);
        
        if (!$service_gender) {
            return __('نمی‌توان سرویس و جنسیت را از رویداد استخراج کرد', 'sans');
        }
        
        $data = [
            'service' => $service_gender['service'],
            'gender' => $service_gender['gender'],
            'start_datetime' => $start_datetime,
            'end_datetime' => $end_datetime,
            'note' => $description
        ];
        
        // Check for duplicate
        if (self::is_duplicate($data)) {
            return 'duplicate';
        }
        
        // Create session
        $session_id = self::create_session($data);
        
        if (is_wp_error($session_id)) {
            return $session_id->get_error_message();
        }
        
        return 'success';
    }
    
    private static function parse_ics_datetime($datetime_string) {
        // Remove timezone info if present
        $datetime = preg_replace('/[A-Z]{3}$/', '', $datetime_string);
        
        // Handle different formats
        if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})Z?$/', $datetime, $matches)) {
            return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $matches[1], $matches[2], $matches[3], $matches[4], $matches[5], $matches[6]);
        }
        
        if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})$/', $datetime, $matches)) {
            return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $matches[1], $matches[2], $matches[3], $matches[4], $matches[5], $matches[6]);
        }
        
        return false;
    }
    
    private static function extract_service_gender($summary, $description) {
        $text = $summary . ' ' . $description;
        $text = strtolower($text);
        
        // Define service keywords
        $service_keywords = [
            'pool' => ['استخر', 'pool', 'swimming'],
            'gym' => ['باشگاه', 'gym', 'fitness'],
            'massage' => ['ماساژ', 'massage'],
            'sauna' => ['سونا', 'sauna']
        ];
        
        // Define gender keywords
        $gender_keywords = [
            'male' => ['مرد', 'male', 'آقا', 'آقایان'],
            'female' => ['زن', 'female', 'خانم', 'بانوان']
        ];
        
        $service = null;
        $gender = null;
        
        // Find service
        foreach ($service_keywords as $service_slug => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($text, $keyword) !== false) {
                    $service = $service_slug;
                    break 2;
                }
            }
        }
        
        // Find gender
        foreach ($gender_keywords as $gender_slug => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($text, $keyword) !== false) {
                    $gender = $gender_slug;
                    break 2;
                }
            }
        }
        
        if (!$service || !$gender) {
            return false;
        }
        
        return [
            'service' => $service,
            'gender' => $gender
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
}