<?php
/**
 * Admin Page Handler
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Admin_Page {
    
    public function __construct() {
        add_action('admin_menu', [__CLASS__, 'add_admin_menu']);
        add_action('admin_init', [__CLASS__, 'handle_form_submissions']);
    }
    
    public static function add_admin_menu() {
        add_menu_page(
            __('سانس', 'sans'),
            __('سانس', 'sans'),
            'manage_options',
            'sans',
            [__CLASS__, 'render_admin_page'],
            'dashicons-calendar-alt',
            30
        );
        
        add_submenu_page(
            'sans',
            __('سانس‌ها', 'sans'),
            __('سانس‌ها', 'sans'),
            'manage_options',
            'sans',
            [__CLASS__, 'render_admin_page']
        );
        
        add_submenu_page(
            'sans',
            __('سرویس‌ها', 'sans'),
            __('سرویس‌ها', 'sans'),
            'manage_options',
            'sans-services',
            [__CLASS__, 'render_services_page']
        );
        
        add_submenu_page(
            'sans',
            __('ظاهر', 'sans'),
            __('ظاهر', 'sans'),
            'manage_options',
            'sans-appearance',
            [__CLASS__, 'render_appearance_page']
        );
        
        add_submenu_page(
            'sans',
            __('راهنما', 'sans'),
            __('راهنما', 'sans'),
            'manage_options',
            'sans-help',
            [__CLASS__, 'render_help_page']
        );
    }
    
    public static function handle_form_submissions() {
        if (!isset($_POST['sans_admin_nonce']) || !wp_verify_nonce($_POST['sans_admin_nonce'], 'sans_admin_action')) {
            return;
        }
        
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Handle appearance settings
        if (isset($_POST['sans_appearance'])) {
            $appearance = [
                'male_bg' => sanitize_hex_color($_POST['male_bg']),
                'male_bd' => sanitize_hex_color($_POST['male_bd']),
                'male_tx' => sanitize_hex_color($_POST['male_tx']),
                'female_bg' => sanitize_hex_color($_POST['female_bg']),
                'female_bd' => sanitize_hex_color($_POST['female_bd']),
                'female_tx' => sanitize_hex_color($_POST['female_tx']),
                'font_size' => sanitize_text_field($_POST['font_size']),
                'card_radius' => sanitize_text_field($_POST['card_radius']),
                'card_spacing' => sanitize_text_field($_POST['card_spacing']),
                'dark_mode' => isset($_POST['dark_mode']) ? true : false,
                'custom_css' => sanitize_textarea_field($_POST['custom_css'])
            ];
            
            update_option('sans_appearance', $appearance);
            
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success is-dismissible"><p>' . __('تنظیمات ظاهر با موفقیت ذخیره شد.', 'sans') . '</p></div>';
            });
        }
    }
    
    public static function render_admin_page() {
        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'sessions';
        
        ?>
        <div class="wrap sans-admin">
            <h1><?php _e('مدیریت سانس‌ها', 'sans'); ?></h1>
            
            <nav class="nav-tab-wrapper">
                <a href="?page=sans&tab=sessions" class="nav-tab <?php echo $current_tab === 'sessions' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('سانس‌ها', 'sans'); ?>
                </a>
                <a href="?page=sans&tab=import" class="nav-tab <?php echo $current_tab === 'import' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('وارد کردن', 'sans'); ?>
                </a>
            </nav>
            
            <div class="tab-content">
                <?php if ($current_tab === 'sessions'): ?>
                    <?php self::render_sessions_tab(); ?>
                <?php elseif ($current_tab === 'import'): ?>
                    <?php self::render_import_tab(); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    public static function render_services_page() {
        ?>
        <div class="wrap sans-admin">
            <h1><?php _e('مدیریت سرویس‌ها', 'sans'); ?></h1>
            
            <div class="sans-services-container">
                <div class="sans-services-list">
                    <h2><?php _e('سرویس‌های موجود', 'sans'); ?></h2>
                    <?php self::render_services_list(); ?>
                </div>
                
                <div class="sans-service-form-container">
                    <h2><?php _e('افزودن سرویس جدید', 'sans'); ?></h2>
                    <?php Services::render_service_form(); ?>
                </div>
            </div>
        </div>
        <?php
    }
    
    public static function render_appearance_page() {
        $options = sans_get_appearance_options();
        ?>
        <div class="wrap sans-admin">
            <h1><?php _e('تنظیمات ظاهر', 'sans'); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('sans_admin_action', 'sans_admin_nonce'); ?>
                <input type="hidden" name="sans_appearance" value="1">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('رنگ‌های آقایان', 'sans'); ?></th>
                        <td>
                            <label><?php _e('پس‌زمینه:', 'sans'); ?></label>
                            <input type="color" name="male_bg" value="<?php echo esc_attr($options['male_bg']); ?>" />
                            
                            <label><?php _e('حاشیه:', 'sans'); ?></label>
                            <input type="color" name="male_bd" value="<?php echo esc_attr($options['male_bd']); ?>" />
                            
                            <label><?php _e('متن:', 'sans'); ?></label>
                            <input type="color" name="male_tx" value="<?php echo esc_attr($options['male_tx']); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('رنگ‌های بانوان', 'sans'); ?></th>
                        <td>
                            <label><?php _e('پس‌زمینه:', 'sans'); ?></label>
                            <input type="color" name="female_bg" value="<?php echo esc_attr($options['female_bg']); ?>" />
                            
                            <label><?php _e('حاشیه:', 'sans'); ?></label>
                            <input type="color" name="female_bd" value="<?php echo esc_attr($options['female_bd']); ?>" />
                            
                            <label><?php _e('متن:', 'sans'); ?></label>
                            <input type="color" name="female_tx" value="<?php echo esc_attr($options['female_tx']); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('اندازه فونت', 'sans'); ?></th>
                        <td>
                            <input type="text" name="font_size" value="<?php echo esc_attr($options['font_size']); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('گردی کارت', 'sans'); ?></th>
                        <td>
                            <input type="text" name="card_radius" value="<?php echo esc_attr($options['card_radius']); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('فاصله کارت‌ها', 'sans'); ?></th>
                        <td>
                            <input type="text" name="card_spacing" value="<?php echo esc_attr($options['card_spacing']); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('حالت تاریک', 'sans'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="dark_mode" value="1" <?php checked($options['dark_mode']); ?> />
                                <?php _e('فعال کردن حالت تاریک', 'sans'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('CSS سفارشی', 'sans'); ?></th>
                        <td>
                            <textarea name="custom_css" rows="10" class="large-text code"><?php echo esc_textarea($options['custom_css']); ?></textarea>
                            <p class="description"><?php _e('کدهای CSS سفارشی برای تغییر ظاهر', 'sans'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary"><?php _e('ذخیره تنظیمات', 'sans'); ?></button>
                </p>
            </form>
        </div>
        <?php
    }
    
    public static function render_help_page() {
        ?>
        <div class="wrap sans-admin">
            <h1><?php _e('راهنمای افزونه سانس', 'sans'); ?></h1>
            
            <div class="sans-help-content">
                <h2><?php _e('نصب و راه‌اندازی', 'sans'); ?></h2>
                <p><?php _e('پس از نصب افزونه، از شورت‌کد [sans] در صفحات یا پست‌های خود استفاده کنید.', 'sans'); ?></p>
                
                <h2><?php _e('شورت‌کد', 'sans'); ?></h2>
                <p><?php _e('شورت‌کد اصلی: [sans]', 'sans'); ?></p>
                <p><?php _e('شورت‌کد با پارامترها: [sans year="1404" month="6" gender="male"]', 'sans'); ?></p>
                
                <h2><?php _e('وارد کردن داده‌ها', 'sans'); ?></h2>
                <h3><?php _e('فایل CSV', 'sans'); ?></h3>
                <p><?php _e('فرمت فایل CSV باید شامل ستون‌های زیر باشد:', 'sans'); ?></p>
                <ul>
                    <li>service: نام سرویس</li>
                    <li>gender: جنسیت (male/female)</li>
                    <li>date: تاریخ شمسی (YYYY-MM-DD)</li>
                    <li>start: زمان شروع (HH:MM)</li>
                    <li>end: زمان پایان (HH:MM)</li>
                    <li>note: یادداشت (اختیاری)</li>
                    <li>capacity: ظرفیت (اختیاری)</li>
                </ul>
                
                <h3><?php _e('فایل ICS', 'sans'); ?></h3>
                <p><?php _e('فایل‌های ICS باید شامل رویدادهایی با عنوان و توضیحات مناسب باشند.', 'sans'); ?></p>
                
                <h2><?php _e('مدیریت سرویس‌ها', 'sans'); ?></h2>
                <p><?php _e('در بخش سرویس‌ها می‌توانید سرویس‌های جدید اضافه کنید یا سرویس‌های موجود را ویرایش کنید.', 'sans'); ?></p>
                
                <h2><?php _e('تنظیمات ظاهر', 'sans'); ?></h2>
                <p><?php _e('در بخش ظاهر می‌توانید رنگ‌ها، اندازه‌ها و سایر تنظیمات بصری را تغییر دهید.', 'sans'); ?></p>
            </div>
        </div>
        <?php
    }
    
    private static function render_sessions_tab() {
        // Include the sessions list table
        require_once SANS_PLUGIN_DIR . 'includes/class-admin-list.php';
        $list_table = new Admin_List();
        $list_table->prepare_items();
        
        ?>
        <div class="sans-sessions-container">
            <div class="sans-filters">
                <form method="get">
                    <input type="hidden" name="page" value="sans">
                    <input type="hidden" name="tab" value="sessions">
                    
                    <select name="year">
                        <option value=""><?php _e('انتخاب سال', 'sans'); ?></option>
                        <?php for ($year = 1400; $year <= 1410; $year++): ?>
                            <option value="<?php echo $year; ?>" <?php selected(isset($_GET['year']) ? $_GET['year'] : '', $year); ?>>
                                <?php echo $year; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    
                    <select name="month">
                        <option value=""><?php _e('انتخاب ماه', 'sans'); ?></option>
                        <?php for ($month = 1; $month <= 12; $month++): ?>
                            <option value="<?php echo $month; ?>" <?php selected(isset($_GET['month']) ? $_GET['month'] : '', $month); ?>>
                                <?php echo Jalali::get_month_name($month); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    
                    <select name="gender">
                        <option value=""><?php _e('همه جنسیت‌ها', 'sans'); ?></option>
                        <option value="male" <?php selected(isset($_GET['gender']) ? $_GET['gender'] : '', 'male'); ?>><?php _e('مرد', 'sans'); ?></option>
                        <option value="female" <?php selected(isset($_GET['gender']) ? $_GET['gender'] : '', 'female'); ?>><?php _e('زن', 'sans'); ?></option>
                    </select>
                    
                    <button type="submit" class="button"><?php _e('فیلتر', 'sans'); ?></button>
                </form>
            </div>
            
            <form method="post">
                <?php
                $list_table->display();
                ?>
            </form>
        </div>
        <?php
    }
    
    private static function render_import_tab() {
        ?>
        <div class="sans-import-container">
            <div class="sans-import-section">
                <h2><?php _e('وارد کردن فایل CSV', 'sans'); ?></h2>
                <form method="post" enctype="multipart/form-data" action="<?php echo admin_url('admin-ajax.php'); ?>">
                    <input type="hidden" name="action" value="sans_import_csv">
                    <?php wp_nonce_field('sans_admin_nonce', 'nonce'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('انتخاب فایل CSV', 'sans'); ?></th>
                            <td>
                                <input type="file" name="csv_file" accept=".csv" required />
                                <p class="description"><?php _e('فایل CSV با فرمت مناسب انتخاب کنید', 'sans'); ?></p>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary"><?php _e('وارد کردن', 'sans'); ?></button>
                    </p>
                </form>
            </div>
            
            <div class="sans-import-section">
                <h2><?php _e('وارد کردن فایل ICS', 'sans'); ?></h2>
                <form method="post" enctype="multipart/form-data" action="<?php echo admin_url('admin-ajax.php'); ?>">
                    <input type="hidden" name="action" value="sans_import_ics">
                    <?php wp_nonce_field('sans_admin_nonce', 'nonce'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('انتخاب فایل ICS', 'sans'); ?></th>
                            <td>
                                <input type="file" name="ics_file" accept=".ics" required />
                                <p class="description"><?php _e('فایل ICS با رویدادهای مناسب انتخاب کنید', 'sans'); ?></p>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary"><?php _e('وارد کردن', 'sans'); ?></button>
                    </p>
                </form>
            </div>
        </div>
        <?php
    }
    
    private static function render_services_list() {
        $services = Services::get_services();
        
        if (empty($services)) {
            echo '<p>' . __('هیچ سرویسی یافت نشد.', 'sans') . '</p>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>' . __('نام', 'sans') . '</th>';
        echo '<th>' . __('شناسه', 'sans') . '</th>';
        echo '<th>' . __('رنگ', 'sans') . '</th>';
        echo '<th>' . __('عملیات', 'sans') . '</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($services as $slug => $service) {
            echo '<tr>';
            echo '<td>' . esc_html($service['name']) . '</td>';
            echo '<td>' . esc_html($slug) . '</td>';
            echo '<td><span style="background-color: ' . esc_attr($service['color']) . '; width: 20px; height: 20px; display: inline-block; border-radius: 3px;"></span></td>';
            echo '<td>';
            echo '<button class="button edit-service" data-slug="' . esc_attr($slug) . '">' . __('ویرایش', 'sans') . '</button> ';
            echo '<button class="button delete-service" data-slug="' . esc_attr($slug) . '">' . __('حذف', 'sans') . '</button>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
    }
}