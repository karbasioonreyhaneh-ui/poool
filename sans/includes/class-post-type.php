<?php
/**
 * Custom Post Type for Sessions
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Post_Type {
    
    public function __construct() {
        add_action('init', [__CLASS__, 'register_post_type']);
        add_action('init', [__CLASS__, 'register_meta']);
        add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
        add_action('save_post', [__CLASS__, 'save_meta']);
    }
    
    public static function register_post_type() {
        $labels = [
            'name' => __('سانس‌ها', 'sans'),
            'singular_name' => __('سانس', 'sans'),
            'menu_name' => __('سانس‌ها', 'sans'),
            'add_new' => __('افزودن سانس', 'sans'),
            'add_new_item' => __('افزودن سانس جدید', 'sans'),
            'edit_item' => __('ویرایش سانس', 'sans'),
            'new_item' => __('سانس جدید', 'sans'),
            'view_item' => __('مشاهده سانس', 'sans'),
            'search_items' => __('جستجوی سانس‌ها', 'sans'),
            'not_found' => __('سانسی یافت نشد', 'sans'),
            'not_found_in_trash' => __('سانسی در سطل زباله یافت نشد', 'sans')
        ];
        
        $args = [
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'capability_type' => 'post',
            'hierarchical' => false,
            'rewrite' => false,
            'supports' => ['title'],
            'has_archive' => false,
            'show_in_rest' => true
        ];
        
        register_post_type('sans_session', $args);
    }
    
    public static function register_meta() {
        register_post_meta('sans_session', 'gender', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('sans_session', 'service', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('sans_session', 'start_datetime', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('sans_session', 'end_datetime', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('sans_session', 'note', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_textarea_field'
        ]);
        
        register_post_meta('sans_session', 'capacity', [
            'type' => 'integer',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'intval'
        ]);
    }
    
    public static function add_meta_boxes() {
        add_meta_box(
            'sans_session_details',
            __('جزئیات سانس', 'sans'),
            [__CLASS__, 'meta_box_callback'],
            'sans_session',
            'normal',
            'high'
        );
    }
    
    public static function meta_box_callback($post) {
        wp_nonce_field('sans_session_meta', 'sans_session_nonce');
        
        $gender = get_post_meta($post->ID, 'gender', true);
        $service = get_post_meta($post->ID, 'service', true);
        $start_datetime = get_post_meta($post->ID, 'start_datetime', true);
        $end_datetime = get_post_meta($post->ID, 'end_datetime', true);
        $note = get_post_meta($post->ID, 'note', true);
        $capacity = get_post_meta($post->ID, 'capacity', true);
        
        $services = sans_get_services();
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="gender"><?php _e('جنسیت', 'sans'); ?></label>
                </th>
                <td>
                    <select name="gender" id="gender">
                        <option value="male" <?php selected($gender, 'male'); ?>><?php _e('مرد', 'sans'); ?></option>
                        <option value="female" <?php selected($gender, 'female'); ?>><?php _e('زن', 'sans'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="service"><?php _e('سرویس', 'sans'); ?></label>
                </th>
                <td>
                    <select name="service" id="service">
                        <option value=""><?php _e('انتخاب کنید', 'sans'); ?></option>
                        <?php foreach ($services as $slug => $service_data): ?>
                            <option value="<?php echo esc_attr($slug); ?>" <?php selected($service, $slug); ?>>
                                <?php echo esc_html($service_data['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="start_datetime"><?php _e('زمان شروع', 'sans'); ?></label>
                </th>
                <td>
                    <input type="datetime-local" name="start_datetime" id="start_datetime" 
                           value="<?php echo esc_attr($start_datetime); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="end_datetime"><?php _e('زمان پایان', 'sans'); ?></label>
                </th>
                <td>
                    <input type="datetime-local" name="end_datetime" id="end_datetime" 
                           value="<?php echo esc_attr($end_datetime); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="note"><?php _e('یادداشت', 'sans'); ?></label>
                </th>
                <td>
                    <textarea name="note" id="note" rows="3" class="large-text"><?php echo esc_textarea($note); ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="capacity"><?php _e('ظرفیت', 'sans'); ?></label>
                </th>
                <td>
                    <input type="number" name="capacity" id="capacity" 
                           value="<?php echo esc_attr($capacity); ?>" class="small-text" min="1" />
                </td>
            </tr>
        </table>
        <?php
    }
    
    public static function save_meta($post_id) {
        if (!isset($_POST['sans_session_nonce']) || !wp_verify_nonce($_POST['sans_session_nonce'], 'sans_session_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $fields = ['gender', 'service', 'start_datetime', 'end_datetime', 'note', 'capacity'];
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = $_POST[$field];
                
                if ($field === 'capacity') {
                    $value = intval($value);
                } else {
                    $value = sanitize_text_field($value);
                }
                
                update_post_meta($post_id, $field, $value);
            }
        }
    }
}