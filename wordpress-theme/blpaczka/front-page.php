<?php
/**
 * Front Page Template
 *
 * @package BLPaczka
 */

get_header(); ?>

<main id="main" class="main" role="main">

    <!-- Services Section -->
    <section id="services" class="section">
        <div class="container">
            <header class="section-header text-center mb-8">
                <h2><?php _e('Our Services', 'blpaczka'); ?></h2>
                <p class="text-lg text-muted"><?php _e('Professional courier solutions tailored to your needs', 'blpaczka'); ?></p>
            </header>

            <div class="services-grid grid grid--3">
                <div class="service-card card">
                    <div class="service-icon mb-4">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--brand-primary)" stroke-width="2">
                            <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                        </svg>
                    </div>
                    <h3 class="service-title"><?php _e('Express Delivery', 'blpaczka'); ?></h3>
                    <p><?php _e('Same-day and next-day delivery options for urgent shipments across Poland.', 'blpaczka'); ?></p>
                    <ul class="service-features">
                        <li><?php _e('Same-day delivery in major cities', 'blpaczka'); ?></li>
                        <li><?php _e('Real-time tracking', 'blpaczka'); ?></li>
                        <li><?php _e('Insurance included', 'blpaczka'); ?></li>
                    </ul>
                </div>

                <div class="service-card card">
                    <div class="service-icon mb-4">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--brand-secondary)" stroke-width="2">
                            <path d="M1 3h22l-2 7H3l-2-7z"/>
                            <path d="M3 10v10h18V10"/>
                            <circle cx="9" cy="15" r="1"/>
                            <circle cx="15" cy="15" r="1"/>
                        </svg>
                    </div>
                    <h3 class="service-title"><?php _e('Standard Shipping', 'blpaczka'); ?></h3>
                    <p><?php _e('Reliable and cost-effective shipping for everyday deliveries.', 'blpaczka'); ?></p>
                    <ul class="service-features">
                        <li><?php _e('2-3 business days delivery', 'blpaczka'); ?></li>
                        <li><?php _e('Competitive pricing', 'blpaczka'); ?></li>
                        <li><?php _e('Pickup scheduling', 'blpaczka'); ?></li>
                    </ul>
                </div>

                <div class="service-card card">
                    <div class="service-icon mb-4">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--brand-accent)" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <polygon points="16.24,7.76 14.12,14.12 7.76,16.24 9.88,9.88 16.24,7.76"/>
                        </svg>
                    </div>
                    <h3 class="service-title"><?php _e('International', 'blpaczka'); ?></h3>
                    <p><?php _e('Worldwide shipping with customs handling and documentation support.', 'blpaczka'); ?></p>
                    <ul class="service-features">
                        <li><?php _e('EU and worldwide coverage', 'blpaczka'); ?></li>
                        <li><?php _e('Customs clearance', 'blpaczka'); ?></li>
                        <li><?php _e('Multi-language support', 'blpaczka'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Calculator Section -->
    <section id="calculator" class="section bg-surface">
        <div class="container">
            <header class="section-header text-center mb-8">
                <h2><?php _e('Calculate Shipping Cost', 'blpaczka'); ?></h2>
                <p class="text-lg text-muted"><?php _e('Get instant quotes for your shipments', 'blpaczka'); ?></p>
            </header>

            <div class="calculator-wrapper">
                <form id="shipping-calculator" class="calculator-form card">
                    <div class="form-row grid grid--2">
                        <div class="form-group">
                            <label for="calc-from"><?php _e('From (City)', 'blpaczka'); ?></label>
                            <input type="text" id="calc-from" name="from" required placeholder="<?php esc_attr_e('Enter origin city', 'blpaczka'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="calc-to"><?php _e('To (City)', 'blpaczka'); ?></label>
                            <input type="text" id="calc-to" name="to" required placeholder="<?php esc_attr_e('Enter destination city', 'blpaczka'); ?>">
                        </div>
                    </div>

                    <div class="form-row grid grid--2">
                        <div class="form-group">
                            <label for="calc-weight"><?php _e('Weight (kg)', 'blpaczka'); ?></label>
                            <input type="number" id="calc-weight" name="weight" step="0.1" min="0.1" required placeholder="0.5">
                        </div>

                        <div class="form-group">
                            <label for="calc-service"><?php _e('Service Type', 'blpaczka'); ?></label>
                            <select id="calc-service" name="service" required>
                                <option value="standard"><?php _e('Standard', 'blpaczka'); ?></option>
                                <option value="express"><?php _e('Express', 'blpaczka'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary btn--lg"><?php _e('Calculate Cost', 'blpaczka'); ?></button>
                    </div>

                    <div id="calculator-result" class="calculator-result" style="display: none;">
                        <h3><?php _e('Estimated Cost:', 'blpaczka'); ?> <span id="cost-amount"></span></h3>
                        <p class="text-muted"><?php _e('Final cost may vary based on additional services and exact measurements.', 'blpaczka'); ?></p>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Tracking Section -->
    <section id="tracking" class="section">
        <div class="container">
            <header class="section-header text-center mb-8">
                <h2><?php _e('Track Your Package', 'blpaczka'); ?></h2>
                <p class="text-lg text-muted"><?php _e('Enter your tracking number to see real-time updates', 'blpaczka'); ?></p>
            </header>

            <div class="tracking-wrapper">
                <form id="tracking-form" class="tracking-form">
                    <div class="tracking-input-group">
                        <input type="text" id="tracking-number" name="tracking_number"
                               placeholder="<?php esc_attr_e('Enter tracking number', 'blpaczka'); ?>" required>
                        <button type="submit" class="btn btn--primary"><?php _e('Track', 'blpaczka'); ?></button>
                    </div>
                </form>

                <div id="tracking-result" class="tracking-result" style="display: none;">
                    <div class="tracking-status card">
                        <h3 id="tracking-status-title"></h3>
                        <p id="tracking-last-update"></p>
                        <div id="tracking-events"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="section bg-surface">
        <div class="container">
            <div class="about-content grid grid--2">
                <div class="about-text">
                    <h2><?php _e('Why Choose BLPaczka?', 'blpaczka'); ?></h2>
                    <p class="text-lg"><?php _e('With over 10 years of experience in the courier industry, we provide reliable, fast, and affordable shipping solutions for businesses and individuals across Poland and Europe.', 'blpaczka'); ?></p>

                    <div class="features-list">
                        <div class="feature-item">
                            <h4><?php _e('Reliable Service', 'blpaczka'); ?></h4>
                            <p><?php _e('99.8% on-time delivery rate with comprehensive tracking.', 'blpaczka'); ?></p>
                        </div>

                        <div class="feature-item">
                            <h4><?php _e('Competitive Pricing', 'blpaczka'); ?></h4>
                            <p><?php _e('Best rates in the market with transparent pricing.', 'blpaczka'); ?></p>
                        </div>

                        <div class="feature-item">
                            <h4><?php _e('Customer Support', 'blpaczka'); ?></h4>
                            <p><?php _e('24/7 customer service in Polish and English.', 'blpaczka'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="about-stats">
                    <div class="stats-grid grid grid--2">
                        <div class="stat-item text-center">
                            <div class="stat-number">10+</div>
                            <div class="stat-label"><?php _e('Years Experience', 'blpaczka'); ?></div>
                        </div>

                        <div class="stat-item text-center">
                            <div class="stat-number">50K+</div>
                            <div class="stat-label"><?php _e('Happy Customers', 'blpaczka'); ?></div>
                        </div>

                        <div class="stat-item text-center">
                            <div class="stat-number">1M+</div>
                            <div class="stat-label"><?php _e('Packages Delivered', 'blpaczka'); ?></div>
                        </div>

                        <div class="stat-item text-center">
                            <div class="stat-number">99.8%</div>
                            <div class="stat-label"><?php _e('Success Rate', 'blpaczka'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="section">
        <div class="container">
            <header class="section-header text-center mb-8">
                <h2><?php _e('Get in Touch', 'blpaczka'); ?></h2>
                <p class="text-lg text-muted"><?php _e('Ready to ship? Contact us for a custom quote or assistance.', 'blpaczka'); ?></p>
            </header>

            <div class="contact-content grid grid--2">
                <div class="contact-info">
                    <h3><?php _e('Contact Information', 'blpaczka'); ?></h3>

                    <div class="contact-item">
                        <strong><?php _e('Phone:', 'blpaczka'); ?></strong>
                        <a href="tel:<?php echo esc_attr(get_theme_mod('contact_phone', '+48123456789')); ?>">
                            <?php echo esc_html(get_theme_mod('contact_phone', '+48 123 456 789')); ?>
                        </a>
                    </div>

                    <div class="contact-item">
                        <strong><?php _e('Email:', 'blpaczka'); ?></strong>
                        <a href="mailto:<?php echo esc_attr(get_theme_mod('contact_email', 'info@blpaczka.com')); ?>">
                            <?php echo esc_html(get_theme_mod('contact_email', 'info@blpaczka.com')); ?>
                        </a>
                    </div>

                    <div class="contact-item">
                        <strong><?php _e('Address:', 'blpaczka'); ?></strong>
                        <address><?php echo nl2br(esc_html(get_theme_mod('contact_address', 'ul. Przykładowa 123\n00-001 Warszawa, Poland'))); ?></address>
                    </div>

                    <div class="business-hours">
                        <h4><?php _e('Business Hours', 'blpaczka'); ?></h4>
                        <p><?php _e('Monday - Friday: 8:00 AM - 6:00 PM', 'blpaczka'); ?><br>
                           <?php _e('Saturday: 9:00 AM - 2:00 PM', 'blpaczka'); ?><br>
                           <?php _e('Sunday: Closed', 'blpaczka'); ?></p>
                    </div>
                </div>

                <div class="contact-form-wrapper">
                    <form id="contact-form" class="contact-form">
                        <div class="form-group">
                            <label for="contact-name"><?php _e('Name', 'blpaczka'); ?> *</label>
                            <input type="text" id="contact-name" name="name" required>
                        </div>

                        <div class="form-group">
                            <label for="contact-email"><?php _e('Email', 'blpaczka'); ?> *</label>
                            <input type="email" id="contact-email" name="email" required>
                        </div>

                        <div class="form-group">
                            <label for="contact-phone"><?php _e('Phone', 'blpaczka'); ?></label>
                            <input type="tel" id="contact-phone" name="phone">
                        </div>

                        <div class="form-group">
                            <label for="contact-subject"><?php _e('Subject', 'blpaczka'); ?></label>
                            <select id="contact-subject" name="subject">
                                <option value="quote"><?php _e('Request Quote', 'blpaczka'); ?></option>
                                <option value="support"><?php _e('Customer Support', 'blpaczka'); ?></option>
                                <option value="partnership"><?php _e('Business Partnership', 'blpaczka'); ?></option>
                                <option value="other"><?php _e('Other', 'blpaczka'); ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="contact-message"><?php _e('Message', 'blpaczka'); ?> *</label>
                            <textarea id="contact-message" name="message" rows="5" required></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary btn--lg"><?php _e('Send Message', 'blpaczka'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

</main>

<style>
/* Front Page Specific Styles */
.service-card {
    text-align: center;
    transition: transform var(--transition-normal);
}

.service-card:hover {
    transform: translateY(-5px);
}

.service-icon {
    display: flex;
    justify-content: center;
}

.service-features {
    list-style: none;
    margin-top: var(--space-4);
}

.service-features li {
    padding: var(--space-1) 0;
    position: relative;
    padding-left: var(--space-4);
}

.service-features li:before {
    content: "✓";
    position: absolute;
    left: 0;
    color: var(--brand-secondary);
    font-weight: bold;
}

.calculator-form {
    max-width: 600px;
    margin: 0 auto;
}

.form-group {
    margin-bottom: var(--space-4);
}

.form-group label {
    display: block;
    margin-bottom: var(--space-2);
    font-weight: var(--font-medium);
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: var(--space-3);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: var(--text-base);
    transition: border-color var(--transition-fast);
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--brand-primary);
    outline: none;
}

.calculator-result {
    margin-top: var(--space-6);
    padding: var(--space-4);
    background-color: var(--surface);
    border-radius: var(--radius);
    text-align: center;
}

.tracking-form {
    max-width: 500px;
    margin: 0 auto;
}

.tracking-input-group {
    display: flex;
    gap: var(--space-2);
}

.tracking-input-group input {
    flex: 1;
    padding: var(--space-3);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: var(--text-base);
}

.tracking-result {
    max-width: 600px;
    margin: var(--space-6) auto 0;
}

.feature-item {
    margin-bottom: var(--space-6);
}

.feature-item h4 {
    color: var(--brand-primary);
    margin-bottom: var(--space-2);
}

.stats-grid .stat-item {
    padding: var(--space-4);
}

.stat-number {
    font-size: var(--text-4xl);
    font-weight: var(--font-bold);
    color: var(--brand-primary);
    margin-bottom: var(--space-2);
}

.stat-label {
    font-size: var(--text-sm);
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.contact-item {
    margin-bottom: var(--space-4);
}

.contact-item strong {
    display: block;
    margin-bottom: var(--space-1);
    color: var(--text-primary);
}

.business-hours {
    margin-top: var(--space-6);
    padding: var(--space-4);
    background-color: var(--surface);
    border-radius: var(--radius);
}

@media (max-width: 768px) {
    .tracking-input-group {
        flex-direction: column;
    }

    .tracking-input-group .btn {
        width: 100%;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Shipping Calculator
    const calculatorForm = document.getElementById('shipping-calculator');
    if (calculatorForm) {
        calculatorForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'calculate_shipping_cost');
            formData.append('nonce', blpaczka_ajax.nonce);

            fetch(blpaczka_ajax.ajax_url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('cost-amount').textContent = data.data.cost + ' ' + data.data.currency;
                    document.getElementById('calculator-result').style.display = 'block';
                } else {
                    alert('<?php _e("Error calculating cost. Please try again.", "blpaczka"); ?>');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php _e("Error calculating cost. Please try again.", "blpaczka"); ?>');
            });
        });
    }

    // Package Tracking
    const trackingForm = document.getElementById('tracking-form');
    if (trackingForm) {
        trackingForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const trackingNumber = document.getElementById('tracking-number').value;
            const formData = new FormData();
            formData.append('action', 'track_package');
            formData.append('tracking_number', trackingNumber);
            formData.append('nonce', blpaczka_ajax.nonce);

            fetch(blpaczka_ajax.ajax_url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const result = data.data;
                    document.getElementById('tracking-status-title').textContent = result.status;
                    document.getElementById('tracking-last-update').textContent =
                        '<?php _e("Last update:", "blpaczka"); ?> ' + result.last_update + ' - ' + result.location;

                    const eventsHtml = result.events.map(event =>
                        `<div class="tracking-event">
                            <strong>${event.date}</strong> - ${event.status} (${event.location})
                        </div>`
                    ).join('');

                    document.getElementById('tracking-events').innerHTML = eventsHtml;
                    document.getElementById('tracking-result').style.display = 'block';
                } else {
                    alert('<?php _e("Package not found. Please check your tracking number.", "blpaczka"); ?>');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php _e("Error tracking package. Please try again.", "blpaczka"); ?>');
            });
        });
    }
});
</script>

<?php get_footer();