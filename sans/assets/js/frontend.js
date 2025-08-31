/**
 * Sans Plugin Frontend JavaScript
 */

(function($) {
    'use strict';
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        // Initialize FullCalendar with Jalali support
        if (typeof FullCalendar !== 'undefined') {
            initializeCalendar();
        }
        
        // Initialize controls
        initializeControls();
    });
    
    function initializeCalendar() {
        var calendarEl = document.getElementById('sans-calendar');
        if (!calendarEl) return;
        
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
                today: sans_ajax.strings.today || 'امروز',
                month: sans_ajax.strings.month || 'ماه'
            },
            dayHeaderFormat: { weekday: 'short' },
            height: 'auto',
            events: fetchEvents,
            eventDidMount: handleEventMount,
            eventClick: handleEventClick,
            loading: handleLoading,
            eventTimeFormat: {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }
        });
        
        calendar.render();
        
        // Store calendar instance globally
        window.sansCalendar = calendar;
    }
    
    function fetchEvents(info, successCallback, failureCallback) {
        // Show loading state
        showLoading();
        
        // Get selected values
        var year = $('#sans-year').val();
        var month = $('#sans-month').val();
        var gender = $('#sans-gender').val();
        
        // Build API URL
        var apiUrl = sans_ajax.rest_url + 'sessions';
        var params = new URLSearchParams({
            year: year,
            month: month,
            gender: gender
        });
        
        // Fetch events
        fetch(apiUrl + '?' + params.toString())
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(function(data) {
                hideLoading();
                
                if (data.length === 0) {
                    showEmptyState();
                    successCallback([]);
                    return;
                }
                
                // Convert to FullCalendar events
                var events = data.map(function(session) {
                    return convertSessionToEvent(session);
                });
                
                successCallback(events);
            })
            .catch(function(error) {
                console.error('Error fetching events:', error);
                hideLoading();
                showErrorState();
                failureCallback(error);
            });
    }
    
    function convertSessionToEvent(session) {
        // Get service name
        var serviceName = getServiceName(session.service);
        
        // Format time range
        var startTime = formatTime(session.start_datetime);
        var endTime = formatTime(session.end_datetime);
        
        // Create event object
        return {
            id: session.id,
            title: startTime + '–' + endTime + ' • ' + serviceName,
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
    }
    
    function getServiceName(serviceSlug) {
        // This would be populated from PHP
        var services = window.sansServices || {};
        return services[serviceSlug] ? services[serviceSlug].name : serviceSlug;
    }
    
    function formatTime(datetime) {
        return datetime.substring(11, 16); // Extract HH:MM from datetime
    }
    
    function handleEventMount(info) {
        // Add tooltip for note
        if (info.event.extendedProps.note) {
            info.el.title = info.event.extendedProps.note;
        }
        
        // Add custom styling
        info.el.classList.add('sans-event');
        info.el.classList.add('sans-event-' + info.event.extendedProps.gender);
    }
    
    function handleEventClick(info) {
        var event = info.event;
        var note = event.extendedProps.note;
        
        if (note) {
            showEventDetails(event);
        }
    }
    
    function showEventDetails(event) {
        var title = event.title;
        var note = event.extendedProps.note;
        var capacity = event.extendedProps.capacity;
        
        var details = '<div class="sans-event-details">';
        details += '<h3>' + title + '</h3>';
        if (note) {
            details += '<p><strong>یادداشت:</strong> ' + note + '</p>';
        }
        if (capacity) {
            details += '<p><strong>ظرفیت:</strong> ' + capacity + '</p>';
        }
        details += '</div>';
        
        // Show in modal or alert
        alert(details);
    }
    
    function handleLoading(isLoading) {
        if (isLoading) {
            showLoading();
        } else {
            hideLoading();
        }
    }
    
    function initializeControls() {
        // Handle control changes
        $('#sans-gender, #sans-month, #sans-year').on('change', function() {
            if (window.sansCalendar) {
                window.sansCalendar.refetchEvents();
            }
        });
        
        // Add debouncing for better performance
        var debounceTimer;
        $('.sans-select').on('change', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                if (window.sansCalendar) {
                    window.sansCalendar.refetchEvents();
                }
            }, 300);
        });
    }
    
    function showLoading() {
        $('.sans-loading').show();
        $('.sans-empty-state, .sans-error-state').hide();
    }
    
    function hideLoading() {
        $('.sans-loading').hide();
    }
    
    function showEmptyState() {
        $('.sans-empty-state').show();
        $('.sans-loading, .sans-error-state').hide();
    }
    
    function showErrorState() {
        $('.sans-error-state').show();
        $('.sans-loading, .sans-empty-state').hide();
    }
    
    // Utility functions
    function debounce(func, wait) {
        var timeout;
        return function executedFunction() {
            var later = function() {
                clearTimeout(timeout);
                func();
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Expose functions globally for debugging
    window.sansFrontend = {
        initializeCalendar: initializeCalendar,
        fetchEvents: fetchEvents,
        showEventDetails: showEventDetails
    };
    
})(jQuery);