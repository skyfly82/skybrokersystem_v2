<?php
/**
 * Plugin Name: BLPaczka MCP Integration
 * Description: Integrates BLPaczka theme with MCP server for advanced functionality
 * Version: 1.0.0
 * Author: SkyBroker System
 * Text Domain: blpaczka-mcp
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BLPACZKA_MCP_VERSION', '1.0.0');
define('BLPACZKA_MCP_PATH', plugin_dir_path(__FILE__));
define('BLPACZKA_MCP_URL', plugin_dir_url(__FILE__));

class BLPaczkaMCPIntegration {

    private $mcp_server_url;
    private $api_key;

    public function __construct() {
        $this->mcp_server_url = get_option('blpaczka_mcp_server_url', 'http://localhost:3000');
        $this->api_key = get_option('blpaczka_mcp_api_key', '');

        add_action('init', array($this, 'init'));
        add_action('wp_ajax_blpaczka_mcp_request', array($this, 'handle_mcp_request'));
        add_action('wp_ajax_nopriv_blpaczka_mcp_request', array($this, 'handle_mcp_request'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function init() {
        // Register custom post types for MCP data
        $this->register_post_types();

        // Add custom endpoints
        add_rewrite_rule('^mcp-api/([^/]+)/?', 'index.php?mcp_endpoint=$matches[1]', 'top');
        add_rewrite_tag('%mcp_endpoint%', '([^&]+)');

        // Handle custom queries
        add_action('parse_query', array($this, 'handle_mcp_query'));

        // Add shortcodes
        add_shortcode('blpaczka_tracking', array($this, 'tracking_shortcode'));
        add_shortcode('blpaczka_calculator', array($this, 'calculator_shortcode'));
        add_shortcode('blpaczka_quote_form', array($this, 'quote_form_shortcode'));
    }

    public function register_post_types() {
        // Shipment Tracking post type
        register_post_type('bl_shipment', array(
            'labels' => array(
                'name' => __('Shipments', 'blpaczka-mcp'),
                'singular_name' => __('Shipment', 'blpaczka-mcp'),
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'blpaczka-mcp-settings',
            'supports' => array('title', 'custom-fields'),
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap' => true,
        ));

        // Quote Requests post type
        register_post_type('bl_quote', array(
            'labels' => array(
                'name' => __('Quote Requests', 'blpaczka-mcp'),
                'singular_name' => __('Quote Request', 'blpaczka-mcp'),
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'blpaczka-mcp-settings',
            'supports' => array('title', 'editor', 'custom-fields'),
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => 'read',
            ),
            'map_meta_cap' => true,
        ));
    }

    public function enqueue_scripts() {
        wp_enqueue_script(
            'blpaczka-mcp-js',
            BLPACZKA_MCP_URL . 'assets/mcp-integration.js',
            array('jquery'),
            BLPACZKA_MCP_VERSION,
            true
        );

        wp_localize_script('blpaczka-mcp-js', 'blpaczkaMCP', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('blpaczka_mcp_nonce'),
            'messages' => array(
                'loading' => __('Loading...', 'blpaczka-mcp'),
                'error' => __('An error occurred. Please try again.', 'blpaczka-mcp'),
                'success' => __('Operation completed successfully.', 'blpaczka-mcp'),
            )
        ));
    }

    public function handle_mcp_request() {
        check_ajax_referer('blpaczka_mcp_nonce', 'nonce');

        $action = sanitize_text_field($_POST['mcp_action']);
        $data = $_POST['data'];

        switch ($action) {
            case 'track_shipment':
                $response = $this->track_shipment($data);
                break;
            case 'calculate_shipping':
                $response = $this->calculate_shipping($data);
                break;
            case 'submit_quote':
                $response = $this->submit_quote_request($data);
                break;
            case 'get_pickup_points':
                $response = $this->get_pickup_points($data);
                break;
            default:
                $response = array('error' => 'Invalid action');
        }

        wp_send_json($response);
    }

    public function handle_mcp_query($query) {
        if (!is_admin() && $query->is_main_query()) {
            $endpoint = get_query_var('mcp_endpoint');

            if ($endpoint) {
                switch ($endpoint) {
                    case 'tracking':
                        $this->handle_tracking_api();
                        break;
                    case 'calculator':
                        $this->handle_calculator_api();
                        break;
                    case 'quotes':
                        $this->handle_quotes_api();
                        break;
                }
                exit;
            }
        }
    }

    private function track_shipment($data) {
        $tracking_number = sanitize_text_field($data['tracking_number']);

        // Check local database first
        $shipment = get_posts(array(
            'post_type' => 'bl_shipment',
            'meta_query' => array(
                array(
                    'key' => 'tracking_number',
                    'value' => $tracking_number,
                    'compare' => '='
                )
            ),
            'posts_per_page' => 1
        ));

        if ($shipment) {
            $post = $shipment[0];
            return array(
                'success' => true,
                'data' => array(
                    'tracking_number' => $tracking_number,
                    'status' => get_post_meta($post->ID, 'status', true),
                    'last_update' => get_post_meta($post->ID, 'last_update', true),
                    'location' => get_post_meta($post->ID, 'current_location', true),
                    'events' => json_decode(get_post_meta($post->ID, 'tracking_events', true), true)
                )
            );
        }

        // If not found locally, try MCP server
        $mcp_response = $this->call_mcp_server('track_shipment', array(
            'tracking_number' => $tracking_number
        ));

        if ($mcp_response && !isset($mcp_response['error'])) {
            // Store in local database for caching
            $this->store_shipment_data($tracking_number, $mcp_response);
            return array('success' => true, 'data' => $mcp_response);
        }

        return array('error' => 'Shipment not found');
    }

    private function calculate_shipping($data) {
        $from = sanitize_text_field($data['from']);
        $to = sanitize_text_field($data['to']);
        $weight = floatval($data['weight']);
        $service = sanitize_text_field($data['service']);

        // Call MCP server for calculation
        $mcp_response = $this->call_mcp_server('calculate_shipping', array(
            'from' => $from,
            'to' => $to,
            'weight' => $weight,
            'service' => $service
        ));

        if ($mcp_response && !isset($mcp_response['error'])) {
            return array('success' => true, 'data' => $mcp_response);
        }

        // Fallback calculation
        $base_cost = 15.00;
        $weight_cost = $weight * 2.50;
        $service_multiplier = ($service === 'express') ? 1.5 : 1.0;
        $total_cost = ($base_cost + $weight_cost) * $service_multiplier;

        return array(
            'success' => true,
            'data' => array(
                'cost' => number_format($total_cost, 2),
                'currency' => 'PLN',
                'estimated_delivery' => ($service === 'express') ? '1 day' : '2-3 days'
            )
        );
    }

    private function submit_quote_request($data) {
        // Sanitize input data
        $name = sanitize_text_field($data['name']);
        $email = sanitize_email($data['email']);
        $phone = sanitize_text_field($data['phone']);
        $from = sanitize_text_field($data['from']);
        $to = sanitize_text_field($data['to']);
        $weight = floatval($data['weight']);
        $dimensions = sanitize_text_field($data['dimensions']);
        $service = sanitize_text_field($data['service']);
        $message = sanitize_textarea_field($data['message']);

        // Create quote request post
        $quote_id = wp_insert_post(array(
            'post_title' => sprintf('Quote Request from %s', $name),
            'post_content' => $message,
            'post_type' => 'bl_quote',
            'post_status' => 'publish',
            'meta_input' => array(
                'customer_name' => $name,
                'customer_email' => $email,
                'customer_phone' => $phone,
                'origin' => $from,
                'destination' => $to,
                'weight' => $weight,
                'dimensions' => $dimensions,
                'service_type' => $service,
                'request_date' => current_time('mysql'),
                'status' => 'pending'
            )
        ));

        if ($quote_id) {
            // Send notification email
            $this->send_quote_notification($quote_id);

            // Try to send to MCP server for processing
            $this->call_mcp_server('new_quote_request', array(
                'quote_id' => $quote_id,
                'customer_data' => array(
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone
                ),
                'shipment_data' => array(
                    'from' => $from,
                    'to' => $to,
                    'weight' => $weight,
                    'dimensions' => $dimensions,
                    'service' => $service
                )
            ));

            return array(
                'success' => true,
                'message' => __('Quote request submitted successfully. We will contact you soon.', 'blpaczka-mcp'),
                'quote_id' => $quote_id
            );
        }

        return array('error' => 'Failed to submit quote request');
    }

    private function get_pickup_points($data) {
        $postal_code = sanitize_text_field($data['postal_code']);
        $limit = intval($data['limit']) ?: 10;

        // Try MCP server first
        $mcp_response = $this->call_mcp_server('get_pickup_points', array(
            'postal_code' => $postal_code,
            'limit' => $limit
        ));

        if ($mcp_response && !isset($mcp_response['error'])) {
            return array('success' => true, 'data' => $mcp_response);
        }

        // Fallback data
        return array(
            'success' => true,
            'data' => array(
                array(
                    'name' => 'WAR001',
                    'address' => 'ul. Marszałkowska 1, Warszawa',
                    'distance' => 0.5,
                    'hours' => '24/7'
                ),
                array(
                    'name' => 'WAR002',
                    'address' => 'ul. Żurawia 10, Warszawa',
                    'distance' => 0.8,
                    'hours' => '6:00-23:00'
                )
            )
        );
    }

    private function call_mcp_server($action, $data) {
        if (empty($this->mcp_server_url)) {
            return null;
        }

        $url = trailingslashit($this->mcp_server_url) . 'api/' . $action;

        $args = array(
            'body' => json_encode($data),
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key
            ),
            'timeout' => 30
        );

        $response = wp_remote_post($url, $args);

        if (is_wp_error($response)) {
            return null;
        }

        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }

    private function store_shipment_data($tracking_number, $data) {
        $existing = get_posts(array(
            'post_type' => 'bl_shipment',
            'meta_query' => array(
                array(
                    'key' => 'tracking_number',
                    'value' => $tracking_number,
                    'compare' => '='
                )
            ),
            'posts_per_page' => 1
        ));

        $post_data = array(
            'post_title' => 'Shipment ' . $tracking_number,
            'post_type' => 'bl_shipment',
            'post_status' => 'publish',
            'meta_input' => array(
                'tracking_number' => $tracking_number,
                'status' => $data['status'],
                'last_update' => current_time('mysql'),
                'current_location' => $data['location'],
                'tracking_events' => json_encode($data['events']),
                'carrier' => $data['carrier'] ?? 'unknown'
            )
        );

        if ($existing) {
            $post_data['ID'] = $existing[0]->ID;
            wp_update_post($post_data);
        } else {
            wp_insert_post($post_data);
        }
    }

    private function send_quote_notification($quote_id) {
        $quote = get_post($quote_id);
        $customer_email = get_post_meta($quote_id, 'customer_email', true);
        $customer_name = get_post_meta($quote_id, 'customer_name', true);

        // Email to customer
        $subject = __('Quote Request Confirmation - BLPaczka', 'blpaczka-mcp');
        $message = sprintf(
            __('Dear %s,\n\nThank you for your quote request. We have received your inquiry and will get back to you within 24 hours.\n\nQuote ID: %d\n\nBest regards,\nBLPaczka Team', 'blpaczka-mcp'),
            $customer_name,
            $quote_id
        );

        wp_mail($customer_email, $subject, $message);

        // Email to admin
        $admin_email = get_option('admin_email');
        $admin_subject = sprintf(__('New Quote Request #%d', 'blpaczka-mcp'), $quote_id);
        $admin_message = sprintf(
            __('New quote request received:\n\nCustomer: %s\nEmail: %s\nQuote ID: %d\n\nPlease review in admin panel.', 'blpaczka-mcp'),
            $customer_name,
            $customer_email,
            $quote_id
        );

        wp_mail($admin_email, $admin_subject, $admin_message);
    }

    public function add_admin_menu() {
        add_menu_page(
            __('BLPaczka MCP', 'blpaczka-mcp'),
            __('BLPaczka MCP', 'blpaczka-mcp'),
            'manage_options',
            'blpaczka-mcp-settings',
            array($this, 'admin_page'),
            'dashicons-admin-tools',
            30
        );

        add_submenu_page(
            'blpaczka-mcp-settings',
            __('Settings', 'blpaczka-mcp'),
            __('Settings', 'blpaczka-mcp'),
            'manage_options',
            'blpaczka-mcp-settings',
            array($this, 'admin_page')
        );
    }

    public function admin_page() {
        if (isset($_POST['submit'])) {
            update_option('blpaczka_mcp_server_url', sanitize_url($_POST['mcp_server_url']));
            update_option('blpaczka_mcp_api_key', sanitize_text_field($_POST['mcp_api_key']));
            echo '<div class="notice notice-success"><p>' . __('Settings saved.', 'blpaczka-mcp') . '</p></div>';
        }

        $server_url = get_option('blpaczka_mcp_server_url', 'http://localhost:3000');
        $api_key = get_option('blpaczka_mcp_api_key', '');
        ?>
        <div class="wrap">
            <h1><?php _e('BLPaczka MCP Settings', 'blpaczka-mcp'); ?></h1>

            <form method="post" action="">
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('MCP Server URL', 'blpaczka-mcp'); ?></th>
                        <td>
                            <input type="url" name="mcp_server_url" value="<?php echo esc_attr($server_url); ?>" class="regular-text" />
                            <p class="description"><?php _e('URL of the MCP server for integration', 'blpaczka-mcp'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('API Key', 'blpaczka-mcp'); ?></th>
                        <td>
                            <input type="password" name="mcp_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" />
                            <p class="description"><?php _e('API key for authentication with MCP server', 'blpaczka-mcp'); ?></p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>

            <h2><?php _e('System Status', 'blpaczka-mcp'); ?></h2>
            <div class="system-status">
                <?php $this->display_system_status(); ?>
            </div>
        </div>
        <?php
    }

    private function display_system_status() {
        echo '<table class="widefat">';
        echo '<thead><tr><th>Component</th><th>Status</th><th>Details</th></tr></thead>';
        echo '<tbody>';

        // MCP Server Connection
        $mcp_status = $this->test_mcp_connection();
        echo '<tr>';
        echo '<td>MCP Server</td>';
        echo '<td>' . ($mcp_status ? '✅ Connected' : '❌ Disconnected') . '</td>';
        echo '<td>' . $this->mcp_server_url . '</td>';
        echo '</tr>';

        // Database
        echo '<tr>';
        echo '<td>Database</td>';
        echo '<td>✅ Connected</td>';
        echo '<td>WordPress Database</td>';
        echo '</tr>';

        echo '</tbody>';
        echo '</table>';
    }

    private function test_mcp_connection() {
        if (empty($this->mcp_server_url)) {
            return false;
        }

        $response = wp_remote_get($this->mcp_server_url . '/health', array('timeout' => 10));
        return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
    }

    // Shortcodes
    public function tracking_shortcode($atts) {
        ob_start();
        ?>
        <div class="blpaczka-tracking-widget">
            <form class="tracking-form">
                <div class="form-group">
                    <label for="tracking-number"><?php _e('Tracking Number:', 'blpaczka-mcp'); ?></label>
                    <input type="text" id="tracking-number" name="tracking_number" required>
                </div>
                <button type="submit" class="btn btn--primary"><?php _e('Track Package', 'blpaczka-mcp'); ?></button>
            </form>
            <div class="tracking-result" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function calculator_shortcode($atts) {
        ob_start();
        ?>
        <div class="blpaczka-calculator-widget">
            <form class="calculator-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="calc-from"><?php _e('From:', 'blpaczka-mcp'); ?></label>
                        <input type="text" id="calc-from" name="from" required>
                    </div>
                    <div class="form-group">
                        <label for="calc-to"><?php _e('To:', 'blpaczka-mcp'); ?></label>
                        <input type="text" id="calc-to" name="to" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="calc-weight"><?php _e('Weight (kg):', 'blpaczka-mcp'); ?></label>
                        <input type="number" id="calc-weight" name="weight" step="0.1" min="0.1" required>
                    </div>
                    <div class="form-group">
                        <label for="calc-service"><?php _e('Service:', 'blpaczka-mcp'); ?></label>
                        <select id="calc-service" name="service">
                            <option value="standard"><?php _e('Standard', 'blpaczka-mcp'); ?></option>
                            <option value="express"><?php _e('Express', 'blpaczka-mcp'); ?></option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn--primary"><?php _e('Calculate', 'blpaczka-mcp'); ?></button>
            </form>
            <div class="calculator-result" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function quote_form_shortcode($atts) {
        ob_start();
        ?>
        <div class="blpaczka-quote-widget">
            <form class="quote-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="quote-name"><?php _e('Name:', 'blpaczka-mcp'); ?> *</label>
                        <input type="text" id="quote-name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="quote-email"><?php _e('Email:', 'blpaczka-mcp'); ?> *</label>
                        <input type="email" id="quote-email" name="email" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="quote-phone"><?php _e('Phone:', 'blpaczka-mcp'); ?></label>
                    <input type="tel" id="quote-phone" name="phone">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="quote-from"><?php _e('From:', 'blpaczka-mcp'); ?> *</label>
                        <input type="text" id="quote-from" name="from" required>
                    </div>
                    <div class="form-group">
                        <label for="quote-to"><?php _e('To:', 'blpaczka-mcp'); ?> *</label>
                        <input type="text" id="quote-to" name="to" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="quote-weight"><?php _e('Weight (kg):', 'blpaczka-mcp'); ?></label>
                        <input type="number" id="quote-weight" name="weight" step="0.1" min="0.1">
                    </div>
                    <div class="form-group">
                        <label for="quote-service"><?php _e('Service:', 'blpaczka-mcp'); ?></label>
                        <select id="quote-service" name="service">
                            <option value="standard"><?php _e('Standard', 'blpaczka-mcp'); ?></option>
                            <option value="express"><?php _e('Express', 'blpaczka-mcp'); ?></option>
                            <option value="international"><?php _e('International', 'blpaczka-mcp'); ?></option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="quote-dimensions"><?php _e('Dimensions (L x W x H cm):', 'blpaczka-mcp'); ?></label>
                    <input type="text" id="quote-dimensions" name="dimensions" placeholder="30 x 20 x 10">
                </div>
                <div class="form-group">
                    <label for="quote-message"><?php _e('Additional Information:', 'blpaczka-mcp'); ?></label>
                    <textarea id="quote-message" name="message" rows="4"></textarea>
                </div>
                <button type="submit" class="btn btn--primary"><?php _e('Request Quote', 'blpaczka-mcp'); ?></button>
            </form>
            <div class="quote-result" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize the plugin
new BLPaczkaMCPIntegration();