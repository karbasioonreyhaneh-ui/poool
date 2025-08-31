/**
 * Sans Plugin Admin JavaScript
 */

(function($) {
    'use strict';
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        initializeColorPickers();
        initializeServiceForm();
        initializeImportForms();
        initializeSortable();
        initializeToast();
    });
    
    function initializeColorPickers() {
        // Initialize WordPress color pickers
        if (typeof wp !== 'undefined' && wp.colorPicker) {
            $('.sans-admin input[type="color"]').wpColorPicker({
                change: function(event, ui) {
                    // Update CSS variables in real-time
                    updateCSSVariables();
                }
            });
        }
    }
    
    function initializeServiceForm() {
        $('#sans-service-form').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            var originalText = submitBtn.text();
            
            // Show loading state
            submitBtn.text(sans_admin.strings.saving).prop('disabled', true);
            
            // Collect form data
            var formData = new FormData(this);
            formData.append('action', 'sans_save_service');
            formData.append('nonce', sans_admin.nonce);
            
            // Submit via AJAX
            $.ajax({
                url: sans_admin.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showToast(response.data.message, 'success');
                        form[0].reset();
                        // Refresh services list
                        location.reload();
                    } else {
                        showToast(response.data || sans_admin.strings.error, 'error');
                    }
                },
                error: function() {
                    showToast(sans_admin.strings.error, 'error');
                },
                complete: function() {
                    submitBtn.text(originalText).prop('disabled', false);
                }
            });
        });
        
        // Auto-generate slug from name
        $('#service_name').on('input', function() {
            var name = $(this).val();
            var slug = name.toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .trim('-');
            $('#service_slug').val(slug);
        });
    }
    
    function initializeImportForms() {
        // CSV Import
        $('form[action*="sans_import_csv"]').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            var originalText = submitBtn.text();
            
            // Show loading state
            submitBtn.text(sans_admin.strings.importing).prop('disabled', true);
            
            // Submit form
            var formData = new FormData(this);
            
            $.ajax({
                url: sans_admin.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showToast(sans_admin.strings.imported, 'success');
                        form[0].reset();
                    } else {
                        showToast(response.data || sans_admin.strings.import_error, 'error');
                    }
                },
                error: function() {
                    showToast(sans_admin.strings.import_error, 'error');
                },
                complete: function() {
                    submitBtn.text(originalText).prop('disabled', false);
                }
            });
        });
        
        // ICS Import
        $('form[action*="sans_import_ics"]').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            var originalText = submitBtn.text();
            
            // Show loading state
            submitBtn.text(sans_admin.strings.importing).prop('disabled', true);
            
            // Submit form
            var formData = new FormData(this);
            
            $.ajax({
                url: sans_admin.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showToast(sans_admin.strings.imported, 'success');
                        form[0].reset();
                    } else {
                        showToast(response.data || sans_admin.strings.import_error, 'error');
                    }
                },
                error: function() {
                    showToast(sans_admin.strings.import_error, 'error');
                },
                complete: function() {
                    submitBtn.text(originalText).prop('disabled', false);
                }
            });
        });
    }
    
    function initializeSortable() {
        // Make services list sortable
        $('.sans-services-list table tbody').sortable({
            handle: '.dashicons-menu',
            axis: 'y',
            update: function(event, ui) {
                var order = [];
                $(this).find('tr').each(function() {
                    order.push($(this).data('slug'));
                });
                
                // Save new order
                $.ajax({
                    url: sans_admin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'sans_reorder_services',
                        order: order,
                        nonce: sans_admin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            showToast(response.data, 'success');
                        } else {
                            showToast(response.data, 'error');
                        }
                    }
                });
            }
        });
    }
    
    function initializeToast() {
        // Create toast container if it doesn't exist
        if ($('.sans-toast-container').length === 0) {
            $('body').append('<div class="sans-toast-container"></div>');
        }
    }
    
    function showToast(message, type) {
        var toast = $('<div class="sans-toast ' + type + '">' + message + '</div>');
        $('.sans-toast-container').append(toast);
        
        // Show toast
        setTimeout(function() {
            toast.addClass('show');
        }, 100);
        
        // Hide toast after 3 seconds
        setTimeout(function() {
            toast.removeClass('show');
            setTimeout(function() {
                toast.remove();
            }, 300);
        }, 3000);
    }
    
    function updateCSSVariables() {
        // Update CSS variables for real-time preview
        var variables = {
            '--male-bg': $('#male_bg').val(),
            '--male-bd': $('#male_bd').val(),
            '--male-tx': $('#male_tx').val(),
            '--female-bg': $('#female_bg').val(),
            '--female-bd': $('#female_bd').val(),
            '--female-tx': $('#female_tx').val(),
            '--font-size': $('#font_size').val(),
            '--card-radius': $('#card_radius').val(),
            '--card-spacing': $('#card_spacing').val()
        };
        
        var css = ':root {';
        for (var var_name in variables) {
            if (variables[var_name]) {
                css += var_name + ': ' + variables[var_name] + ';';
            }
        }
        css += '}';
        
        // Update or create style tag
        var styleTag = $('#sans-preview-styles');
        if (styleTag.length === 0) {
            $('head').append('<style id="sans-preview-styles">' + css + '</style>');
        } else {
            styleTag.html(css);
        }
    }
    
    // Service management
    $('.edit-service').on('click', function() {
        var slug = $(this).data('slug');
        // Load service data and populate form
        loadServiceData(slug);
    });
    
    $('.delete-service').on('click', function() {
        var slug = $(this).data('slug');
        if (confirm(sans_admin.strings.confirm_delete)) {
            deleteService(slug);
        }
    });
    
    function loadServiceData(slug) {
        // This would load service data and populate the form
        // Implementation depends on how services are stored
        console.log('Loading service data for:', slug);
    }
    
    function deleteService(slug) {
        $.ajax({
            url: sans_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'sans_delete_service',
                slug: slug,
                nonce: sans_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showToast(response.data, 'success');
                    location.reload();
                } else {
                    showToast(response.data, 'error');
                }
            },
            error: function() {
                showToast(sans_admin.strings.error, 'error');
            }
        });
    }
    
    // Appearance settings
    $('.sans-admin input[type="color"], .sans-admin input[type="text"], .sans-admin input[type="number"]').on('change', function() {
        updateCSSVariables();
    });
    
    // Dark mode toggle
    $('#dark_mode').on('change', function() {
        var isDark = $(this).is(':checked');
        $('body').toggleClass('sans-dark-mode', isDark);
    });
    
    // Custom CSS preview
    $('#custom_css').on('input', function() {
        var css = $(this).val();
        var styleTag = $('#sans-custom-css');
        if (styleTag.length === 0) {
            $('head').append('<style id="sans-custom-css">' + css + '</style>');
        } else {
            styleTag.html(css);
        }
    });
    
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
    window.sansAdmin = {
        showToast: showToast,
        updateCSSVariables: updateCSSVariables,
        deleteService: deleteService
    };
    
})(jQuery);