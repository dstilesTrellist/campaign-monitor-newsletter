<?php
/**
 * Plugin Name: Campaign Monitor Newsletter
 * Plugin URI:  https://github.com/dstilesTrellist/campaign-monitor-newsletter
 * Description: Single-field email newsletter signup form that submits to the Campaign Monitor API. Use shortcode [cm_newsletter_form] to embed the form.
 * Version:     1.0.0
 * Author:      dstilesTrellist
 * License:     GPL-2.0+
 * Text Domain: cm-newsletter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ──────────────────────────────────────────────
// 1. CONSTANTS
// ──────────────────────────────────────────────
define( 'CM_NEWSLETTER_VERSION', '1.0.0' );
define( 'CM_NEWSLETTER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CM_NEWSLETTER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// ──────────────────────────────────────────────
// 2. ACTIVATION HOOK – set default options
// ──────────────────────────────────────────────
register_activation_hook( __FILE__, 'cm_newsletter_activate' );
function cm_newsletter_activate() {
    add_option( 'cm_newsletter_api_key',    '' );
    add_option( 'cm_newsletter_client_id',  '' );
    add_option( 'cm_newsletter_list_id',    '' );
    add_option( 'cm_newsletter_success_msg', 'Thanks for subscribing!' );
    add_option( 'cm_newsletter_error_msg',   'Something went wrong. Please try again.' );
    add_option( 'cm_newsletter_button_text', 'Subscribe' );
    add_option( 'cm_newsletter_placeholder', 'Enter your email address' );
}

// ──────────────────────────────────────────────
// 3. ADMIN MENU & SETTINGS PAGE
// ──────────────────────────────────────────────
add_action( 'admin_menu', 'cm_newsletter_admin_menu' );
function cm_newsletter_admin_menu() {
    add_options_page(
        'Campaign Monitor Newsletter',
        'CM Newsletter',
        'manage_options',
        'cm-newsletter',
        'cm_newsletter_settings_page'
    );
}

add_action( 'admin_init', 'cm_newsletter_register_settings' );
function cm_newsletter_register_settings() {
    $fields = [
        'cm_newsletter_api_key',
        'cm_newsletter_client_id',
        'cm_newsletter_list_id',
        'cm_newsletter_success_msg',
        'cm_newsletter_error_msg',
        'cm_newsletter_button_text',
        'cm_newsletter_placeholder',
    ];
    foreach ( $fields as $field ) {
        register_setting( 'cm_newsletter_settings_group', $field, 'sanitize_text_field' );
    }
}

function cm_newsletter_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1>Campaign Monitor Newsletter Settings</h1>

        <?php
        if ( isset( $_GET['cm_test'] ) && check_admin_referer( 'cm_newsletter_test' ) ) {
            $result = cm_newsletter_test_connection();
            $class  = $result['success'] ? 'notice-success' : 'notice-error';
            echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $result['message'] ) . '</p></div>';
        }
        ?>

        <form method="post" action="options.php">
            <?php settings_fields( 'cm_newsletter_settings_group' ); ?>

            <h2>API Credentials</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="cm_newsletter_api_key">API Key</label></th>
                    <td>
                        <input type="password" id="cm_newsletter_api_key" name="cm_newsletter_api_key"
                               value="<?php echo esc_attr( get_option( 'cm_newsletter_api_key' ) ); ?>"
                               class="regular-text" autocomplete="new-password" />
                        <p class="description">Found in Campaign Monitor → Account Settings → API Keys.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cm_newsletter_client_id">Client ID</label></th>
                    <td>
                        <input type="text" id="cm_newsletter_client_id" name="cm_newsletter_client_id"
                               value="<?php echo esc_attr( get_option( 'cm_newsletter_client_id' ) ); ?>"
                               class="regular-text" />
                        <p class="description">Your Campaign Monitor Client ID.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cm_newsletter_list_id">List API ID</label></th>
                    <td>
                        <input type="text" id="cm_newsletter_list_id" name="cm_newsletter_list_id"
                               value="<?php echo esc_attr( get_option( 'cm_newsletter_list_id' ) ); ?>"
                               class="regular-text" />
                        <p class="description">Found in Campaign Monitor → List Settings → API ID for this list.</p>
                    </td>
                </tr>
            </table>

            <h2>Form Customization</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="cm_newsletter_placeholder">Input Placeholder</label></th>
                    <td>
                        <input type="text" id="cm_newsletter_placeholder" name="cm_newsletter_placeholder"
                               value="<?php echo esc_attr( get_option( 'cm_newsletter_placeholder', 'Enter your email address' ) ); ?>"
                               class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cm_newsletter_button_text">Button Text</label></th>
                    <td>
                        <input type="text" id="cm_newsletter_button_text" name="cm_newsletter_button_text"
                               value="<?php echo esc_attr( get_option( 'cm_newsletter_button_text', 'Subscribe' ) ); ?>"
                               class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cm_newsletter_success_msg">Success Message</label></th>
                    <td>
                        <input type="text" id="cm_newsletter_success_msg" name="cm_newsletter_success_msg"
                               value="<?php echo esc_attr( get_option( 'cm_newsletter_success_msg', 'Thanks for subscribing!' ) ); ?>"
                               class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cm_newsletter_error_msg">Generic Error Message</label></th>
                    <td>
                        <input type="text" id="cm_newsletter_error_msg" name="cm_newsletter_error_msg"
                               value="<?php echo esc_attr( get_option( 'cm_newsletter_error_msg', 'Something went wrong. Please try again.' ) ); ?>"
                               class="regular-text" />
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>

        <hr />
        <h2>Test API Connection</h2>
        <p>Click below to verify your API credentials are working correctly.</p>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'options-general.php?page=cm-newsletter&cm_test=1' ), 'cm_newsletter_test' ) ); ?>"
           class="button button-secondary">Test Connection</a>

        <hr />
        <h2>Shortcode Usage</h2>
        <p>Drop this shortcode anywhere on your site:</p>
        <code>[cm_newsletter_form]</code>
        <p>You can also override options inline:</p>
        <code>[cm_newsletter_form placeholder="Your email…" button_text="Join Now" success_msg="You're in!"]</code>
    </div>
    <?php
}

// ──────────────────────────────────────────────
// 4. CONNECTION TEST HELPER
// ──────────────────────────────────────────────
function cm_newsletter_test_connection() {
    $api_key   = get_option( 'cm_newsletter_api_key' );
    $client_id = get_option( 'cm_newsletter_client_id' );

    if ( empty( $api_key ) || empty( $client_id ) ) {
        return [ 'success' => false, 'message' => 'API Key and Client ID are required.' ];
    }

    $url      = 'https://api.createsend.com/api/v3.3/clients/' . rawurlencode( $client_id ) . '.json';
    $response = wp_remote_get( $url, [
        'headers' => [
            'Authorization' => 'Basic ' . base64_encode( $api_key . ':x' ),
            'Content-Type'  => 'application/json',
        ],
        'timeout' => 15,
    ] );

    if ( is_wp_error( $response ) ) {
        return [ 'success' => false, 'message' => 'Request failed: ' . $response->get_error_message() ];
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code === 200 ) {
        return [ 'success' => true, 'message' => 'Connection successful! Your credentials are valid.' ];
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    $msg  = isset( $body['Message'] ) ? $body['Message'] : 'Unexpected response code: ' . $code;
    return [ 'success' => false, 'message' => 'API error: ' . $msg ];
}

// ──────────────────────────────────────────────
// 5. ENQUEUE FRONT-END ASSETS
// ──────────────────────────────────────────────
add_action( 'wp_enqueue_scripts', 'cm_newsletter_enqueue_assets' );
function cm_newsletter_enqueue_assets() {
    wp_register_style(
        'cm-newsletter',
        CM_NEWSLETTER_PLUGIN_URL . 'assets/cm-newsletter.css',
        [],
        CM_NEWSLETTER_VERSION
    );
    wp_register_script(
        'cm-newsletter',
        CM_NEWSLETTER_PLUGIN_URL . 'assets/cm-newsletter.js',
        [ 'jquery' ],
        CM_NEWSLETTER_VERSION,
        true
    );
    wp_localize_script( 'cm-newsletter', 'cmNewsletter', [
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'cm_newsletter_nonce' ),
    ] );
}

// ──────────────────────────────────────────────
// 6. SHORTCODE
// ──────────────────────────────────────────────
add_shortcode( 'cm_newsletter_form', 'cm_newsletter_shortcode' );
function cm_newsletter_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'placeholder'  => get_option( 'cm_newsletter_placeholder', 'Enter your email address' ),
        'button_text'  => get_option( 'cm_newsletter_button_text', 'Subscribe' ),
        'success_msg'  => get_option( 'cm_newsletter_success_msg', 'Thanks for subscribing!' ),
        'error_msg'    => get_option( 'cm_newsletter_error_msg',   'Something went wrong. Please try again.' ),
    ], $atts, 'cm_newsletter_form' );

    wp_enqueue_style( 'cm-newsletter' );
    wp_enqueue_script( 'cm-newsletter' );

    ob_start();
    ?>
    <div class="cm-newsletter-wrap">
        <form class="cm-newsletter-form"
              data-success="<?php echo esc_attr( $atts['success_msg'] ); ?>"
              data-error="<?php echo esc_attr( $atts['error_msg'] ); ?>"
              novalidate>
            <?php wp_nonce_field( 'cm_newsletter_nonce', 'cm_nonce_field' ); ?>
            <div class="cm-newsletter-fields">
                <label for="cm-newsletter-email" class="screen-reader-text">Email Address</label>
                <input
                    type="email"
                    id="cm-newsletter-email"
                    name="cm_email"
                    class="cm-newsletter-email"
                    placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>"
                    required
                    autocomplete="email"
                />
                <button type="submit" class="cm-newsletter-btn">
                    <?php echo esc_html( $atts['button_text'] ); ?>
                </button>
            </div>
            <div class="cm-newsletter-message" role="alert" aria-live="polite"></div>
        </form>
    </div>
    <?php
    return ob_get_clean();
}

// ──────────────────────────────────────────────
// 7. AJAX HANDLER (logged-in & logged-out users)
// ──────────────────────────────────────────────
add_action( 'wp_ajax_cm_newsletter_subscribe',        'cm_newsletter_handle_subscribe' );
add_action( 'wp_ajax_nopriv_cm_newsletter_subscribe', 'cm_newsletter_handle_subscribe' );

function cm_newsletter_handle_subscribe() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'cm_newsletter_nonce' ) ) {
        wp_send_json_error( [ 'message' => 'Security check failed.' ], 403 );
    }

    $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    if ( ! is_email( $email ) ) {
        wp_send_json_error( [ 'message' => 'Please enter a valid email address.' ], 400 );
    }

    $api_key = get_option( 'cm_newsletter_api_key' );
    $list_id = get_option( 'cm_newsletter_list_id' );

    if ( empty( $api_key ) || empty( $list_id ) ) {
        wp_send_json_error( [ 'message' => 'Newsletter is not configured. Please contact the site administrator.' ], 500 );
    }

    $url  = 'https://api.createsend.com/api/v3.3/subscribers/' . rawurlencode( $list_id ) . '.json';
    $body = wp_json_encode( [
        'EmailAddress'   => $email,
        'Resubscribe'    => true,
        'RestartSubscriptionBasedAutoresponders' => false,
    ] );

    $response = wp_remote_post( $url, [
        'headers' => [
            'Authorization' => 'Basic ' . base64_encode( $api_key . ':x' ),
            'Content-Type'  => 'application/json',
        ],
        'body'    => $body,
        'timeout' => 15,
    ] );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( [ 'message' => 'Could not reach the newsletter service. Please try again later.' ], 502 );
    }

    $code          = wp_remote_retrieve_response_code( $response );
    $response_body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( $code === 201 ) {
        wp_send_json_success( [ 'message' => '' ] );
    }

    $api_message = isset( $response_body['Message'] ) ? $response_body['Message'] : '';
    wp_send_json_error( [ 'message' => $api_message ], $code );
}
