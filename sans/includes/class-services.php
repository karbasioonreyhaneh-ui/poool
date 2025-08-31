<?php
/**
 * Services Management
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Services {
    
    public function __construct() {
        add_action('wp_ajax_sans_save_service', [__CLASS__, 'ajax_save_service']);
        add_action('wp_ajax_sans_delete_service', [__CLASS__, 'ajax_delete_service']);
        add_action('wp_ajax_sans_reorder_services', [__CLASS__, 'ajax_reorder_services']);
    }
    
    public static function create_default_services() {
        $default_services = [
            'pool' => [
                'name' => __('استخر', 'sans'),
                'slug' => 'pool',
                'color' => '#2196f3',
                'icon' => 'dashicons-water',
                'order' => 1
            ],
            'gym' => [
                'name' => __('باشگاه', 'sans'),
                'slug' => 'gym',
                'color' => '#4caf50',
                'icon' => 'dashicons-universal-access',
                'order' => 2
            ],
            'massage' => [
                'name' => __('ماساژ', 'sans'),
                'slug' => 'massage',
                'color' => '#ff9800',
                'icon' => 'dashicons-heart',
                'order' => 3
            ],
            'sauna' => [
                'name' => __('سونا', 'sans'),
                'slug' => 'sauna',
                'color' => '#f44336',
                'icon' => 'dashicons-fire',
                'order' => 4
            ]
        ];
        
        update_option('sans_services', $default_services);
    }
    
    public static function get_services() {
        return get_option('sans_services', []);
    }
    
    public static function get_service($slug) {
        $services = self::get_services();
        return isset($services[$slug]) ? $services[$slug] : null;
    }
    
    public static function save_service($data) {
        $services = self::get_services();
        
        $service = [
            'name' => sanitize_text_field($data['name']),
            'slug' => sanitize_title($data['slug']),
            'color' => sanitize_hex_color($data['color']),
            'icon' => sanitize_text_field($data['icon']),
            'order' => intval($data['order'])
        ];
        
        $services[$service['slug']] = $service;
        
        return update_option('sans_services', $services);
    }
    
    public static function delete_service($slug) {
        $services = self::get_services();
        
        if (isset($services[$slug])) {
            unset($services[$slug]);
            return update_option('sans_services', $services);
        }
        
        return false;
    }
    
    public static function reorder_services($order) {
        $services = self::get_services();
        $reordered = [];
        
        foreach ($order as $index => $slug) {
            if (isset($services[$slug])) {
                $services[$slug]['order'] = $index + 1;
                $reordered[$slug] = $services[$slug];
            }
        }
        
        return update_option('sans_services', $reordered);
    }
    
    public static function ajax_save_service() {
        check_ajax_referer('sans_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز', 'sans'));
        }
        
        $data = [
            'name' => sanitize_text_field($_POST['name']),
            'slug' => sanitize_title($_POST['slug']),
            'color' => sanitize_hex_color($_POST['color']),
            'icon' => sanitize_text_field($_POST['icon']),
            'order' => intval($_POST['order'])
        ];
        
        if (empty($data['name']) || empty($data['slug'])) {
            wp_send_json_error(__('نام و شناسه سرویس الزامی است', 'sans'));
        }
        
        $result = self::save_service($data);
        
        if ($result) {
            wp_send_json_success([
                'message' => __('سرویس با موفقیت ذخیره شد', 'sans'),
                'service' => $data
            ]);
        } else {
            wp_send_json_error(__('خطا در ذخیره سرویس', 'sans'));
        }
    }
    
    public static function ajax_delete_service() {
        check_ajax_referer('sans_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز', 'sans'));
        }
        
        $slug = sanitize_title($_POST['slug']);
        
        if (empty($slug)) {
            wp_send_json_error(__('شناسه سرویس الزامی است', 'sans'));
        }
        
        $result = self::delete_service($slug);
        
        if ($result) {
            wp_send_json_success(__('سرویس با موفقیت حذف شد', 'sans'));
        } else {
            wp_send_json_error(__('خطا در حذف سرویس', 'sans'));
        }
    }
    
    public static function ajax_reorder_services() {
        check_ajax_referer('sans_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز', 'sans'));
        }
        
        $order = array_map('sanitize_title', $_POST['order']);
        
        if (empty($order)) {
            wp_send_json_error(__('ترتیب سرویس‌ها الزامی است', 'sans'));
        }
        
        $result = self::reorder_services($order);
        
        if ($result) {
            wp_send_json_success(__('ترتیب سرویس‌ها با موفقیت تغییر یافت', 'sans'));
        } else {
            wp_send_json_error(__('خطا در تغییر ترتیب سرویس‌ها', 'sans'));
        }
    }
    
    public static function get_service_options() {
        $services = self::get_services();
        $options = [];
        
        foreach ($services as $slug => $service) {
            $options[$slug] = $service['name'];
        }
        
        return $options;
    }
    
    public static function render_service_form($service = null) {
        $is_edit = !empty($service);
        $service = $is_edit ? $service : [
            'name' => '',
            'slug' => '',
            'color' => '#2196f3',
            'icon' => 'dashicons-admin-generic',
            'order' => 0
        ];
        ?>
        <div class="sans-service-form">
            <form id="sans-service-form" method="post">
                <?php wp_nonce_field('sans_admin_nonce', 'sans_service_nonce'); ?>
                <input type="hidden" name="action" value="sans_save_service">
                <input type="hidden" name="order" value="<?php echo esc_attr($service['order']); ?>">
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="service_name"><?php _e('نام سرویس', 'sans'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="name" id="service_name" 
                                   value="<?php echo esc_attr($service['name']); ?>" 
                                   class="regular-text" required />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="service_slug"><?php _e('شناسه سرویس', 'sans'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="slug" id="service_slug" 
                                   value="<?php echo esc_attr($service['slug']); ?>" 
                                   class="regular-text" required />
                            <p class="description"><?php _e('شناسه یکتا برای سرویس (فقط حروف، اعداد و خط تیره)', 'sans'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="service_color"><?php _e('رنگ سرویس', 'sans'); ?></label>
                        </th>
                        <td>
                            <input type="color" name="color" id="service_color" 
                                   value="<?php echo esc_attr($service['color']); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="service_icon"><?php _e('آیکون سرویس', 'sans'); ?></label>
                        </th>
                        <td>
                            <select name="icon" id="service_icon">
                                <option value="dashicons-admin-generic" <?php selected($service['icon'], 'dashicons-admin-generic'); ?>><?php _e('پیش‌فرض', 'sans'); ?></option>
                                <option value="dashicons-water" <?php selected($service['icon'], 'dashicons-water'); ?>><?php _e('آب', 'sans'); ?></option>
                                <option value="dashicons-universal-access" <?php selected($service['icon'], 'dashicons-universal-access'); ?>><?php _e('دسترسی', 'sans'); ?></option>
                                <option value="dashicons-heart" <?php selected($service['icon'], 'dashicons-heart'); ?>><?php _e('قلب', 'sans'); ?></option>
                                <option value="dashicons-fire" <?php selected($service['icon'], 'dashicons-fire'); ?>><?php _e('آتش', 'sans'); ?></option>
                                <option value="dashicons-calendar" <?php selected($service['icon'], 'dashicons-calendar'); ?>><?php _e('تقویم', 'sans'); ?></option>
                                <option value="dashicons-clock" <?php selected($service['icon'], 'dashicons-clock'); ?>><?php _e('ساعت', 'sans'); ?></option>
                            </select>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php echo $is_edit ? __('ویرایش سرویس', 'sans') : __('افزودن سرویس', 'sans'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php
    }
}