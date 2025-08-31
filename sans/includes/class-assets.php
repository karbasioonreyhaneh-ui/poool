<?php
/**
 * Assets Management
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Assets {
    
    public function __construct() {
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_frontend_assets']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
        add_action('wp_head', [__CLASS__, 'output_css_variables']);
    }
    
    public static function enqueue_frontend_assets() {
        // FullCalendar
        wp_enqueue_script('fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js', [], '6.1.10', true);
        wp_enqueue_style('fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/main.min.css', [], '6.1.10');
        
        // Day.js with Jalali plugin
        wp_enqueue_script('dayjs', 'https://cdn.jsdelivr.net/npm/dayjs@1.11.10/dayjs.min.js', [], '1.11.10', true);
        wp_enqueue_script('dayjs-jalali', 'https://cdn.jsdelivr.net/npm/dayjs@1.11.10/plugin/jalaliWeekday.js', ['dayjs'], '1.11.10', true);
        wp_enqueue_script('dayjs-jalali-calendar', 'https://cdn.jsdelivr.net/npm/dayjs@1.11.10/plugin/jalaliCalendar.js', ['dayjs'], '1.11.10', true);
        
        // Plugin assets
        wp_enqueue_script('sans-frontend', SANS_PLUGIN_URL . 'assets/js/frontend.js', ['jquery', 'fullcalendar', 'dayjs'], SANS_VERSION, true);
        wp_enqueue_style('sans-frontend', SANS_PLUGIN_URL . 'assets/css/frontend.css', [], SANS_VERSION);
        
        // Localize script
        wp_localize_script('sans-frontend', 'sans_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('sans/v1/'),
            'nonce' => wp_create_nonce('sans_frontend_nonce'),
            'strings' => [
                'loading' => __('در حال بارگذاری...', 'sans'),
                'no_sessions' => __('در این ماه سانسی برای این جنسیت ثبت نشده است.', 'sans'),
                'error' => __('خطا در بارگذاری اطلاعات', 'sans')
            ]
        ]);
    }
    
    public static function enqueue_admin_assets($hook) {
        // Only load on our admin pages
        if (strpos($hook, 'sans') === false) {
            return;
        }
        
        // WordPress color picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // WordPress media uploader
        wp_enqueue_media();
        
        // Sortable
        wp_enqueue_script('jquery-ui-sortable');
        
        // Plugin admin assets
        wp_enqueue_script('sans-admin', SANS_PLUGIN_URL . 'assets/js/admin.js', ['jquery', 'wp-color-picker', 'jquery-ui-sortable'], SANS_VERSION, true);
        wp_enqueue_style('sans-admin', SANS_PLUGIN_URL . 'assets/css/admin.css', [], SANS_VERSION);
        
        // Localize script
        wp_localize_script('sans-admin', 'sans_admin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('sans/v1/'),
            'nonce' => wp_create_nonce('sans_admin_nonce'),
            'strings' => [
                'confirm_delete' => __('آیا از حذف این مورد اطمینان دارید؟', 'sans'),
                'saving' => __('در حال ذخیره...', 'sans'),
                'saved' => __('با موفقیت ذخیره شد', 'sans'),
                'error' => __('خطا در ذخیره', 'sans'),
                'importing' => __('در حال وارد کردن...', 'sans'),
                'imported' => __('با موفقیت وارد شد', 'sans'),
                'import_error' => __('خطا در وارد کردن', 'sans')
            ]
        ]);
    }
    
    public static function output_css_variables() {
        $options = sans_get_appearance_options();
        
        echo '<style>';
        echo ':root {';
        echo '--male-bg: ' . esc_attr($options['male_bg']) . ';';
        echo '--male-bd: ' . esc_attr($options['male_bd']) . ';';
        echo '--male-tx: ' . esc_attr($options['male_tx']) . ';';
        echo '--female-bg: ' . esc_attr($options['female_bg']) . ';';
        echo '--female-bd: ' . esc_attr($options['female_bd']) . ';';
        echo '--female-tx: ' . esc_attr($options['female_tx']) . ';';
        echo '--font-size: ' . esc_attr($options['font_size']) . ';';
        echo '--card-radius: ' . esc_attr($options['card_radius']) . ';';
        echo '--card-spacing: ' . esc_attr($options['card_spacing']) . ';';
        echo '}';
        
        // Dark mode
        if ($options['dark_mode']) {
            echo '.sans-dark-mode {';
            echo '--bg-color: #1a1a1a;';
            echo '--text-color: #ffffff;';
            echo '--border-color: #333333;';
            echo '--card-bg: #2a2a2a;';
            echo '}';
        }
        
        // Custom CSS
        if (!empty($options['custom_css'])) {
            echo $options['custom_css'];
        }
        
        echo '</style>';
    }
}