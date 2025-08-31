<?php
/**
 * Admin List Table for Sessions
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class Admin_List extends \WP_List_Table {
    
    public function __construct() {
        parent::__construct([
            'singular' => 'session',
            'plural' => 'sessions',
            'ajax' => false
        ]);
    }
    
    public function get_columns() {
        return [
            'cb' => '<input type="checkbox" />',
            'title' => __('عنوان', 'sans'),
            'date' => __('تاریخ', 'sans'),
            'time' => __('زمان', 'sans'),
            'service' => __('سرویس', 'sans'),
            'gender' => __('جنسیت', 'sans'),
            'note' => __('یادداشت', 'sans'),
            'capacity' => __('ظرفیت', 'sans')
        ];
    }
    
    public function get_sortable_columns() {
        return [
            'title' => ['title', false],
            'date' => ['start_datetime', false],
            'service' => ['service', false],
            'gender' => ['gender', false]
        ];
    }
    
    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'title':
                return $item['title'];
            case 'date':
                return $item['jalali_date'];
            case 'time':
                return $item['time_range'];
            case 'service':
                return $item['service_name'];
            case 'gender':
                return $item['gender_label'];
            case 'note':
                return $item['note'];
            case 'capacity':
                return $item['capacity'];
            default:
                return print_r($item, true);
        }
    }
    
    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="sessions[]" value="%s" />',
            $item['id']
        );
    }
    
    public function column_title($item) {
        $actions = [
            'edit' => sprintf(
                '<a href="%s">%s</a>',
                admin_url('post.php?post=' . $item['id'] . '&action=edit'),
                __('ویرایش', 'sans')
            ),
            'delete' => sprintf(
                '<a href="%s" onclick="return confirm(\'%s\');">%s</a>',
                wp_nonce_url(admin_url('admin-post.php?action=delete_session&session_id=' . $item['id']), 'delete_session_' . $item['id']),
                __('آیا از حذف این سانس اطمینان دارید؟', 'sans'),
                __('حذف', 'sans')
            )
        ];
        
        return sprintf(
            '<strong><a href="%1$s">%2$s</a></strong> %3$s',
            admin_url('post.php?post=' . $item['id'] . '&action=edit'),
            $item['title'],
            $this->row_actions($actions)
        );
    }
    
    public function get_bulk_actions() {
        return [
            'delete' => __('حذف', 'sans'),
            'trash' => __('انتقال به سطل زباله', 'sans')
        ];
    }
    
    public function process_bulk_action() {
        if ('delete' === $this->current_action()) {
            $session_ids = $_POST['sessions'];
            
            foreach ($session_ids as $session_id) {
                wp_delete_post($session_id, true);
            }
            
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success is-dismissible"><p>' . __('سانس‌های انتخاب شده با موفقیت حذف شدند.', 'sans') . '</p></div>';
            });
        }
        
        if ('trash' === $this->current_action()) {
            $session_ids = $_POST['sessions'];
            
            foreach ($session_ids as $session_id) {
                wp_trash_post($session_id);
            }
            
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success is-dismissible"><p>' . __('سانس‌های انتخاب شده به سطل زباله منتقل شدند.', 'sans') . '</p></div>';
            });
        }
    }
    
    public function prepare_items() {
        $this->process_bulk_action();
        
        $per_page = 20;
        $current_page = $this->get_pagenum();
        
        $args = [
            'post_type' => 'sans_session',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => []
        ];
        
        // Apply filters
        if (!empty($_GET['year']) && !empty($_GET['month'])) {
            $year = intval($_GET['year']);
            $month = intval($_GET['month']);
            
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
        
        if (!empty($_GET['gender'])) {
            $args['meta_query'][] = [
                'key' => 'gender',
                'value' => sanitize_text_field($_GET['gender']),
                'compare' => '='
            ];
        }
        
        if (!empty($_GET['service'])) {
            $args['meta_query'][] = [
                'key' => 'service',
                'value' => sanitize_text_field($_GET['service']),
                'compare' => '='
            ];
        }
        
        $posts = get_posts($args);
        $sessions = [];
        
        foreach ($posts as $post) {
            $start_datetime = get_post_meta($post->ID, 'start_datetime', true);
            $end_datetime = get_post_meta($post->ID, 'end_datetime', true);
            $service = get_post_meta($post->ID, 'service', true);
            $gender = get_post_meta($post->ID, 'gender', true);
            $note = get_post_meta($post->ID, 'note', true);
            $capacity = get_post_meta($post->ID, 'capacity', true);
            
            // Convert to Jalali date
            $gregorian_date = date('Y-m-d', strtotime($start_datetime));
            $gregorian_parts = explode('-', $gregorian_date);
            $jalali = Jalali::gregorian_to_jalali($gregorian_parts[0], $gregorian_parts[1], $gregorian_parts[2]);
            $jalali_date = Jalali::format_date($jalali[0], $jalali[1], $jalali[2]);
            
            // Get service name
            $services = Services::get_services();
            $service_name = isset($services[$service]) ? $services[$service]['name'] : $service;
            
            // Get gender label
            $gender_label = sans_get_gender_label($gender);
            
            $sessions[] = [
                'id' => $post->ID,
                'title' => $post->post_title,
                'jalali_date' => $jalali_date,
                'time_range' => sans_format_time($start_datetime) . ' - ' . sans_format_time($end_datetime),
                'service_name' => $service_name,
                'gender_label' => $gender_label,
                'note' => $note,
                'capacity' => $capacity,
                'start_datetime' => $start_datetime,
                'service' => $service,
                'gender' => $gender
            ];
        }
        
        // Sort
        $orderby = isset($_REQUEST['orderby']) ? $_REQUEST['orderby'] : 'start_datetime';
        $order = isset($_REQUEST['order']) ? $_REQUEST['order'] : 'DESC';
        
        usort($sessions, function($a, $b) use ($orderby, $order) {
            $result = 0;
            
            switch ($orderby) {
                case 'title':
                    $result = strcmp($a['title'], $b['title']);
                    break;
                case 'start_datetime':
                    $result = strcmp($a['start_datetime'], $b['start_datetime']);
                    break;
                case 'service':
                    $result = strcmp($a['service'], $b['service']);
                    break;
                case 'gender':
                    $result = strcmp($a['gender'], $b['gender']);
                    break;
                default:
                    $result = 0;
            }
            
            return $order === 'ASC' ? $result : -$result;
        });
        
        $total_items = count($sessions);
        $sessions = array_slice($sessions, (($current_page - 1) * $per_page), $per_page);
        
        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ]);
        
        $this->items = $sessions;
        
        $this->_column_headers = [
            $this->get_columns(),
            [],
            $this->get_sortable_columns()
        ];
    }
}