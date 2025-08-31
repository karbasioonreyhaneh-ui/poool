<?php
/**
 * Frontend Calendar Template
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get current Jalali date if not provided
$current_jalali = sans_get_current_jalali();
$year = !empty($atts['year']) ? intval($atts['year']) : $current_jalali[0];
$month = !empty($atts['month']) ? intval($atts['month']) : $current_jalali[1];
$gender = !empty($atts['gender']) ? sanitize_text_field($atts['gender']) : 'all';

// Validate gender
if (!in_array($gender, ['all', 'male', 'female'])) {
    $gender = 'all';
}

// Get services for filter
$services = sans_get_services();
?>

<div class="sans-calendar-container" data-year="<?php echo esc_attr($year); ?>" data-month="<?php echo esc_attr($month); ?>" data-gender="<?php echo esc_attr($gender); ?>">
    
    <!-- Controls -->
    <div class="sans-controls">
        <div class="sans-control-group">
            <label for="sans-gender"><?php _e('جنسیت:', 'sans'); ?></label>
            <select id="sans-gender" class="sans-select">
                <option value="all" <?php selected($gender, 'all'); ?>><?php _e('هر دو', 'sans'); ?></option>
                <option value="male" <?php selected($gender, 'male'); ?>><?php _e('آقا', 'sans'); ?></option>
                <option value="female" <?php selected($gender, 'female'); ?>><?php _e('خانم', 'sans'); ?></option>
            </select>
        </div>
        
        <div class="sans-control-group">
            <label for="sans-month"><?php _e('ماه:', 'sans'); ?></label>
            <select id="sans-month" class="sans-select">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php selected($month, $m); ?>>
                        <?php echo Sans\Jalali::get_month_name($m); ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        
        <div class="sans-control-group">
            <label for="sans-year"><?php _e('سال:', 'sans'); ?></label>
            <select id="sans-year" class="sans-select">
                <?php for ($y = 1400; $y <= 1410; $y++): ?>
                    <option value="<?php echo $y; ?>" <?php selected($year, $y); ?>>
                        <?php echo $y; ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    
    <!-- Calendar -->
    <div class="sans-calendar">
        <div id="sans-calendar"></div>
    </div>
    
    <!-- Loading -->
    <div class="sans-loading" style="display: none;">
        <div class="sans-loading-spinner"></div>
        <p><?php _e('در حال بارگذاری...', 'sans'); ?></p>
    </div>
    
    <!-- Empty State -->
    <div class="sans-empty-state" style="display: none;">
        <p><?php _e('در این ماه سانسی برای این جنسیت ثبت نشده است.', 'sans'); ?></p>
    </div>
    
    <!-- Error State -->
    <div class="sans-error-state" style="display: none;">
        <p><?php _e('خطا در بارگذاری اطلاعات', 'sans'); ?></p>
    </div>
</div>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    // Initialize FullCalendar with Jalali
    var calendarEl = document.getElementById('sans-calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'fa',
        direction: 'rtl',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth'
        },
        buttonText: {
            today: '<?php _e('امروز', 'sans'); ?>',
            month: '<?php _e('ماه', 'sans'); ?>'
        },
        dayHeaderFormat: { weekday: 'short' },
        height: 'auto',
        events: function(info, successCallback, failureCallback) {
            // Show loading
            document.querySelector('.sans-loading').style.display = 'block';
            document.querySelector('.sans-empty-state').style.display = 'none';
            document.querySelector('.sans-error-state').style.display = 'none';
            
            // Get selected values
            var year = document.getElementById('sans-year').value;
            var month = document.getElementById('sans-month').value;
            var gender = document.getElementById('sans-gender').value;
            
            // Fetch events from REST API
            fetch(sans_ajax.rest_url + 'sessions?year=' + year + '&month=' + month + '&gender=' + gender)
                .then(function(response) {
                    return response.json();
                })
                .then(function(data) {
                    // Hide loading
                    document.querySelector('.sans-loading').style.display = 'none';
                    
                    if (data.length === 0) {
                        document.querySelector('.sans-empty-state').style.display = 'block';
                        successCallback([]);
                        return;
                    }
                    
                    // Convert to FullCalendar events
                    var events = data.map(function(session) {
                        var service = session.service;
                        var services = <?php echo json_encode($services); ?>;
                        var serviceName = services[service] ? services[service].name : service;
                        
                        return {
                            id: session.id,
                            title: session.start_datetime.substring(11, 16) + '–' + session.end_datetime.substring(11, 16) + ' • ' + serviceName,
                            start: session.start_datetime,
                            end: session.end_datetime,
                            backgroundColor: session.gender === 'male' ? 'var(--male-bg)' : 'var(--female-bg)',
                            borderColor: session.gender === 'male' ? 'var(--male-bd)' : 'var(--female-bd)',
                            textColor: session.gender === 'male' ? 'var(--male-tx)' : 'var(--female-tx)',
                            extendedProps: {
                                gender: session.gender,
                                service: session.service,
                                note: session.note,
                                capacity: session.capacity
                            }
                        };
                    });
                    
                    successCallback(events);
                })
                .catch(function(error) {
                    // Hide loading and show error
                    document.querySelector('.sans-loading').style.display = 'none';
                    document.querySelector('.sans-error-state').style.display = 'block';
                    failureCallback(error);
                });
        },
        eventDidMount: function(info) {
            // Add tooltip for note
            if (info.event.extendedProps.note) {
                info.el.title = info.event.extendedProps.note;
            }
        },
        eventClick: function(info) {
            // Show event details in a modal or tooltip
            var event = info.event;
            var note = event.extendedProps.note;
            
            if (note) {
                alert(note);
            }
        }
    });
    
    calendar.render();
    
    // Handle control changes
    document.getElementById('sans-gender').addEventListener('change', function() {
        calendar.refetchEvents();
    });
    
    document.getElementById('sans-month').addEventListener('change', function() {
        calendar.refetchEvents();
    });
    
    document.getElementById('sans-year').addEventListener('change', function() {
        calendar.refetchEvents();
    });
});
</script>