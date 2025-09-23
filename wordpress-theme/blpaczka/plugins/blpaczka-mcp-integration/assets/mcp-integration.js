/**
 * BLPaczka MCP Integration JavaScript
 */

(function($) {
    'use strict';

    // Initialize when DOM is ready
    $(document).ready(function() {
        initTrackingWidget();
        initCalculatorWidget();
        initQuoteWidget();
    });

    /**
     * Initialize Tracking Widget
     */
    function initTrackingWidget() {
        $('.blpaczka-tracking-widget .tracking-form').on('submit', function(e) {
            e.preventDefault();

            const form = $(this);
            const resultContainer = form.siblings('.tracking-result');
            const trackingNumber = form.find('input[name="tracking_number"]').val();

            if (!trackingNumber) {
                showError(resultContainer, blpaczkaMCP.messages.error);
                return;
            }

            showLoading(resultContainer);

            makeAjaxRequest('track_shipment', {
                tracking_number: trackingNumber
            }, function(response) {
                if (response.success) {
                    displayTrackingResult(resultContainer, response.data);
                } else {
                    showError(resultContainer, response.error || blpaczkaMCP.messages.error);
                }
            });
        });
    }

    /**
     * Initialize Calculator Widget
     */
    function initCalculatorWidget() {
        $('.blpaczka-calculator-widget .calculator-form').on('submit', function(e) {
            e.preventDefault();

            const form = $(this);
            const resultContainer = form.siblings('.calculator-result');
            const formData = {
                from: form.find('input[name="from"]').val(),
                to: form.find('input[name="to"]').val(),
                weight: form.find('input[name="weight"]').val(),
                service: form.find('select[name="service"]').val()
            };

            // Validate required fields
            if (!formData.from || !formData.to || !formData.weight) {
                showError(resultContainer, 'Please fill in all required fields.');
                return;
            }

            showLoading(resultContainer);

            makeAjaxRequest('calculate_shipping', formData, function(response) {
                if (response.success) {
                    displayCalculatorResult(resultContainer, response.data);
                } else {
                    showError(resultContainer, response.error || blpaczkaMCP.messages.error);
                }
            });
        });
    }

    /**
     * Initialize Quote Widget
     */
    function initQuoteWidget() {
        $('.blpaczka-quote-widget .quote-form').on('submit', function(e) {
            e.preventDefault();

            const form = $(this);
            const resultContainer = form.siblings('.quote-result');
            const formData = {
                name: form.find('input[name="name"]').val(),
                email: form.find('input[name="email"]').val(),
                phone: form.find('input[name="phone"]').val(),
                from: form.find('input[name="from"]').val(),
                to: form.find('input[name="to"]').val(),
                weight: form.find('input[name="weight"]').val(),
                service: form.find('select[name="service"]').val(),
                dimensions: form.find('input[name="dimensions"]').val(),
                message: form.find('textarea[name="message"]').val()
            };

            // Validate required fields
            if (!formData.name || !formData.email || !formData.from || !formData.to) {
                showError(resultContainer, 'Please fill in all required fields.');
                return;
            }

            // Validate email
            if (!isValidEmail(formData.email)) {
                showError(resultContainer, 'Please enter a valid email address.');
                return;
            }

            showLoading(resultContainer);

            makeAjaxRequest('submit_quote', formData, function(response) {
                if (response.success) {
                    displayQuoteResult(resultContainer, response);
                    form[0].reset(); // Clear form
                } else {
                    showError(resultContainer, response.error || blpaczkaMCP.messages.error);
                }
            });
        });
    }

    /**
     * Make AJAX request to MCP backend
     */
    function makeAjaxRequest(action, data, callback) {
        $.ajax({
            url: blpaczkaMCP.ajaxUrl,
            type: 'POST',
            data: {
                action: 'blpaczka_mcp_request',
                mcp_action: action,
                data: data,
                nonce: blpaczkaMCP.nonce
            },
            dataType: 'json',
            timeout: 30000,
            success: function(response) {
                callback(response);
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                callback({
                    success: false,
                    error: 'Network error. Please try again.'
                });
            }
        });
    }

    /**
     * Display tracking result
     */
    function displayTrackingResult(container, data) {
        let html = '<div class="tracking-info card">';
        html += '<h3>Tracking Information</h3>';
        html += '<div class="tracking-details">';
        html += '<p><strong>Tracking Number:</strong> ' + escapeHtml(data.tracking_number) + '</p>';
        html += '<p><strong>Status:</strong> <span class="status-badge status-' + slugify(data.status) + '">' + escapeHtml(data.status) + '</span></p>';
        html += '<p><strong>Last Update:</strong> ' + escapeHtml(data.last_update) + '</p>';
        html += '<p><strong>Current Location:</strong> ' + escapeHtml(data.location) + '</p>';
        html += '</div>';

        if (data.events && data.events.length > 0) {
            html += '<div class="tracking-events">';
            html += '<h4>Tracking History</h4>';
            html += '<div class="events-timeline">';

            data.events.forEach(function(event) {
                html += '<div class="event-item">';
                html += '<div class="event-date">' + escapeHtml(event.date) + '</div>';
                html += '<div class="event-status">' + escapeHtml(event.status) + '</div>';
                if (event.location) {
                    html += '<div class="event-location">' + escapeHtml(event.location) + '</div>';
                }
                html += '</div>';
            });

            html += '</div>';
            html += '</div>';
        }

        html += '</div>';

        container.html(html).show();
    }

    /**
     * Display calculator result
     */
    function displayCalculatorResult(container, data) {
        let html = '<div class="calculator-result-info card">';
        html += '<h3>Shipping Cost Estimate</h3>';
        html += '<div class="cost-display">';
        html += '<div class="cost-amount">' + escapeHtml(data.cost) + ' ' + escapeHtml(data.currency) + '</div>';

        if (data.estimated_delivery) {
            html += '<div class="delivery-time">Estimated delivery: ' + escapeHtml(data.estimated_delivery) + '</div>';
        }

        html += '</div>';
        html += '<p class="disclaimer">Final cost may vary based on exact measurements and additional services.</p>';
        html += '<div class="result-actions">';
        html += '<button class="btn btn--secondary" onclick="window.print()">Print Quote</button>';
        html += '<button class="btn btn--primary request-quote-btn">Request Official Quote</button>';
        html += '</div>';
        html += '</div>';

        container.html(html).show();

        // Handle request quote button
        container.find('.request-quote-btn').on('click', function() {
            // Scroll to quote form or open quote modal
            const quoteForm = $('.blpaczka-quote-widget');
            if (quoteForm.length) {
                $('html, body').animate({
                    scrollTop: quoteForm.offset().top - 100
                }, 500);
            }
        });
    }

    /**
     * Display quote result
     */
    function displayQuoteResult(container, response) {
        let html = '<div class="quote-success card">';
        html += '<div class="success-icon">✅</div>';
        html += '<h3>Quote Request Submitted Successfully!</h3>';
        html += '<p>' + escapeHtml(response.message) + '</p>';

        if (response.quote_id) {
            html += '<p><strong>Reference ID:</strong> #' + response.quote_id + '</p>';
        }

        html += '<p>We will contact you within 24 hours with a detailed quote.</p>';
        html += '</div>';

        container.html(html).show();

        // Auto-hide after 10 seconds
        setTimeout(function() {
            container.fadeOut();
        }, 10000);
    }

    /**
     * Show loading state
     */
    function showLoading(container) {
        const html = '<div class="loading-state">' +
                    '<div class="spinner"></div>' +
                    '<p>' + blpaczkaMCP.messages.loading + '</p>' +
                    '</div>';
        container.html(html).show();
    }

    /**
     * Show error message
     */
    function showError(container, message) {
        const html = '<div class="error-state card error">' +
                    '<div class="error-icon">❌</div>' +
                    '<p>' + escapeHtml(message) + '</p>' +
                    '</div>';
        container.html(html).show();

        // Auto-hide error after 5 seconds
        setTimeout(function() {
            container.fadeOut();
        }, 5000);
    }

    /**
     * Utility functions
     */
    function escapeHtml(text) {
        if (typeof text !== 'string') {
            return text;
        }

        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };

        return text.replace(/[&<>"']/g, function(m) {
            return map[m];
        });
    }

    function slugify(text) {
        return text.toLowerCase()
                  .replace(/[^a-z0-9 -]/g, '')
                  .replace(/\s+/g, '-')
                  .replace(/-+/g, '-')
                  .trim();
    }

    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    // Global functions for external access
    window.BLPaczkaMCP = {
        trackShipment: function(trackingNumber) {
            makeAjaxRequest('track_shipment', {
                tracking_number: trackingNumber
            }, function(response) {
                console.log('Tracking result:', response);
            });
        },
        calculateShipping: function(data) {
            makeAjaxRequest('calculate_shipping', data, function(response) {
                console.log('Calculation result:', response);
            });
        }
    };

})(jQuery);

/**
 * CSS for MCP Integration Widgets
 */
const mcpStyles = `
<style>
/* Loading States */
.loading-state {
    text-align: center;
    padding: 2rem;
}

.spinner {
    border: 3px solid #f3f3f3;
    border-top: 3px solid var(--brand-primary);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    animation: spin 1s linear infinite;
    margin: 0 auto 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Error States */
.error-state {
    text-align: center;
    border-color: var(--error) !important;
    background-color: #fef2f2;
}

.error-icon {
    font-size: 2rem;
    margin-bottom: 1rem;
}

/* Success States */
.quote-success {
    text-align: center;
    border-color: var(--success) !important;
    background-color: #f0fdf4;
}

.success-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}

/* Status Badges */
.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-full);
    font-size: var(--text-sm);
    font-weight: var(--font-medium);
    text-transform: uppercase;
}

.status-in-transit {
    background-color: #dbeafe;
    color: #1e40af;
}

.status-delivered {
    background-color: #dcfce7;
    color: #166534;
}

.status-pending {
    background-color: #fef3c7;
    color: #92400e;
}

/* Tracking Events Timeline */
.events-timeline {
    border-left: 2px solid var(--border);
    margin-left: 1rem;
    padding-left: 1rem;
}

.event-item {
    position: relative;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border);
}

.event-item:last-child {
    border-bottom: none;
}

.event-item::before {
    content: '';
    position: absolute;
    left: -1.375rem;
    top: 0.25rem;
    width: 0.75rem;
    height: 0.75rem;
    background-color: var(--brand-primary);
    border-radius: 50%;
    border: 2px solid white;
}

.event-date {
    font-size: var(--text-sm);
    color: var(--text-muted);
    margin-bottom: 0.25rem;
}

.event-status {
    font-weight: var(--font-medium);
    margin-bottom: 0.25rem;
}

.event-location {
    font-size: var(--text-sm);
    color: var(--text-secondary);
}

/* Calculator Result */
.cost-display {
    text-align: center;
    margin: 1.5rem 0;
}

.cost-amount {
    font-size: var(--text-4xl);
    font-weight: var(--font-bold);
    color: var(--brand-primary);
    margin-bottom: 0.5rem;
}

.delivery-time {
    font-size: var(--text-lg);
    color: var(--text-secondary);
}

.disclaimer {
    font-size: var(--text-sm);
    color: var(--text-muted);
    text-align: center;
    margin: 1rem 0;
}

.result-actions {
    display: flex;
    gap: var(--space-4);
    justify-content: center;
    margin-top: 1.5rem;
}

/* Widget Form Styling */
.blpaczka-tracking-widget,
.blpaczka-calculator-widget,
.blpaczka-quote-widget {
    margin: var(--space-6) 0;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
    margin-bottom: var(--space-4);
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }

    .result-actions {
        flex-direction: column;
    }
}

/* Widget Results */
.tracking-result,
.calculator-result,
.quote-result {
    margin-top: var(--space-6);
}

.tracking-info,
.calculator-result-info,
.quote-success {
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
`;

// Inject styles
document.head.insertAdjacentHTML('beforeend', mcpStyles);