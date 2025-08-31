<?php
/**
 * Logger for Sans Plugin
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Logger {
    
    private static $log_file;
    
    public static function init() {
        $upload_dir = wp_upload_dir();
        self::$log_file = $upload_dir['basedir'] . '/sans-logs.txt';
    }
    
    public static function log($message, $type = 'info') {
        if (!self::$log_file) {
            self::init();
        }
        
        $timestamp = current_time('Y-m-d H:i:s');
        $log_entry = sprintf('[%s] [%s] %s%s', $timestamp, strtoupper($type), $message, PHP_EOL);
        
        error_log($log_entry, 3, self::$log_file);
    }
    
    public static function get_logs($lines = 100) {
        if (!self::$log_file || !file_exists(self::$log_file)) {
            return [];
        }
        
        $logs = file(self::$log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        if ($logs === false) {
            return [];
        }
        
        // Get last N lines
        $logs = array_slice($logs, -$lines);
        
        $parsed_logs = [];
        foreach ($logs as $log) {
            if (preg_match('/^\[(.*?)\] \[(.*?)\] (.*)$/', $log, $matches)) {
                $parsed_logs[] = [
                    'timestamp' => $matches[1],
                    'type' => $matches[2],
                    'message' => $matches[3]
                ];
            }
        }
        
        return array_reverse($parsed_logs);
    }
    
    public static function clear_logs() {
        if (self::$log_file && file_exists(self::$log_file)) {
            return unlink(self::$log_file);
        }
        
        return false;
    }
    
    public static function log_import($type, $data) {
        $message = sprintf('Import %s: %s', $type, json_encode($data));
        self::log($message, 'import');
    }
    
    public static function log_error($message, $context = []) {
        if (!empty($context)) {
            $message .= ' Context: ' . json_encode($context);
        }
        self::log($message, 'error');
    }
    
    public static function log_info($message) {
        self::log($message, 'info');
    }
}