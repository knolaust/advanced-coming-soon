<?php
/**
 * Plugin Name: Advanced Coming Soon Mode
 * Description: Coming Soon mode with admin settings, TinyMCE message editor, secret preview link + QR code, logo picker, IP allowlist, and custom colors/fonts.
 * Version: 1.0.0
 * Author: Knol Aust
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Advanced_Coming_Soon_Mode {

    private $option_key = 'acsm_settings';

    public function __construct() {
        add_action( 'admin_menu',            [ $this, 'register_settings_page' ] );
        add_action( 'admin_init',            [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'admin_enqueue' ] );
        add_action( 'template_redirect',     [ $this, 'maybe_show_coming_soon' ], 0 );
    }

    public function register_settings_page() {
        add_options_page(
            'Coming Soon Mode',
            'Coming Soon Mode',
            'manage_options',
            'acsm-settings',
            [ $this, 'render_settings_page' ]
        );
    }

    public function register_settings() {
        register_setting(
            $this->option_key,
            $this->option_key,
            [
                'sanitize_callback' => [ $this, 'sanitize_settings' ],
            ]
        );
    }

    public function sanitize_settings( $input ) {
        $output = [];

        // Enabled checkbox
        $output['enabled'] = ! empty( $input['enabled'] ) ? 1 : 0;

        // Secret key
        if ( ! empty( $input['secret_key'] ) ) {
            $output['secret_key'] = sanitize_text_field( $input['secret_key'] );
        } else {
            $output['secret_key'] = wp_generate_password( 12, false );
        }

        // Message (allow safe HTML)
        if ( isset( $input['message'] ) ) {
            $output['message'] = wp_kses_post( $input['message'] );
        } else {
            $output['message'] = '';
        }

        // Logo ID (attachment ID)
        if ( ! empty( $input['logo_id'] ) ) {
            $output['logo_id'] = absint( $input['logo_id'] );
        } else {
            $output['logo_id'] = 0;
        }

        // Allowed IPs (one per line)
        if ( isset( $input['allow_ips'] ) ) {
            $output['allow_ips'] = sanitize_textarea_field( $input['allow_ips'] );
        } else {
            $output['allow_ips'] = '';
        }

        // Colors
        $output['bg_color']     = ! empty( $input['bg_color'] )     ? sanitize_hex_color( $input['bg_color'] )     : '#0b1b2b';
        $output['text_color']   = ! empty( $input['text_color'] )   ? sanitize_hex_color( $input['text_color'] )   : '#ffffff';
        $output['accent_color'] = ! empty( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : '#ffffff';

        // Font family string (for CSS)
        if ( isset( $input['font_family'] ) ) {
            $output['font_family'] = sanitize_text_field( $input['font_family'] );
        } else {
            $output['font_family'] = 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        }

        // Google Fonts CSS URL
        if ( ! empty( $input['google_font_url'] ) ) {
            $output['google_font_url'] = esc_url_raw( $input['google_font_url'] );
        } else {
            $output['google_font_url'] = '';
        }

        return $output;
    }

    public function get_settings() {
        $defaults = [
            'enabled'        => 1,
            'secret_key'     => wp_generate_password( 12, false ),
            'message'        => 'Our site is coming soon. Please check back later.',
            'logo_id'        => 0,
            'allow_ips'      => '',
            'bg_color'       => '#0b1b2b',
            'text_color'     => '#ffffff',
            'accent_color'   => '#ffffff',
            'font_family'    => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
            'google_font_url'=> '',
        ];

        $saved = get_option( $this->option_key, [] );

        return wp_parse_args( $saved, $defaults );
    }

    public function admin_enqueue( $hook ) {
        // Only load media + scripts on our settings page.
        if ( $hook !== 'settings_page_acsm-settings' ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );

        // Inline JS for media frame + color pickers.
        $js = <<<JS
jQuery(function($) {
    var acsmFrame;

    // Logo media picker
    $('#acsm-logo-button').on('click', function(e) {
        e.preventDefault();

        if (acsmFrame) {
            acsmFrame.open();
            return;
        }

        acsmFrame = wp.media({
            title: 'Select Logo',
            button: { text: 'Use this logo' },
            multiple: false
        });

        acsmFrame.on('select', function() {
            var attachment = acsmFrame.state().get('selection').first().toJSON();

            $('#acsm_logo_id').val(attachment.id);
            $('#acsm-logo-preview')
                .attr('src', attachment.url)
                .show();
            $('#acsm-logo-remove').show();
        });

        acsmFrame.open();
    });

    $('#acsm-logo-remove').on('click', function(e) {
        e.preventDefault();
        $('#acsm_logo_id').val('');
        $('#acsm-logo-preview')
            .attr('src', '')
            .hide();
        $('#acsm-logo-remove').hide();
    });

    // Color pickers
    $('.acsm-color-field').wpColorPicker();
});
JS;

        wp_add_inline_script( 'wp-color-picker', $js );
    }

    public function render_settings_page() {
        $settings    = $this->get_settings();
        $preview_url = home_url( '/?preview_key=' . $settings['secret_key'] );
        $qr_code_url = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode( $preview_url );

        $logo_id  = (int) $settings['logo_id'];
        $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

        ?>
        <div class="wrap">
            <h1>Advanced Coming Soon Mode</h1>

            <form method="post" action="options.php">
                <?php settings_fields( $this->option_key ); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Enable Coming Soon Mode</th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       name="<?php echo esc_attr( $this->option_key ); ?>[enabled]"
                                       value="1"
                                    <?php checked( $settings['enabled'] ); ?>>
                                Enable
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Secret Preview Key</th>
                        <td>
                            <input type="text"
                                   name="<?php echo esc_attr( $this->option_key ); ?>[secret_key]"
                                   value="<?php echo esc_attr( $settings['secret_key'] ); ?>"
                                   size="40">
                            <p>
                                Preview link:
                                <a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener">
                                    <?php echo esc_html( $preview_url ); ?>
                                </a>
                            </p>
                            <p>
                                Preview QR code:<br>
                                <img src="<?php echo esc_url( $qr_code_url ); ?>" alt="Preview QR code">
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Custom Message</th>
                        <td>
                            <?php
                            $editor_id       = 'acsm_message_editor';
                            $editor_settings = [
                                'textarea_name' => $this->option_key . '[message]',
                                'media_buttons' => false,
                                'teeny'         => true,
                                'textarea_rows' => 8,
                            ];

                            wp_editor( $settings['message'], $editor_id, $editor_settings );
                            ?>
                            <p class="description">
                                This content appears on the Coming Soon page. HTML and formatting are allowed.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Logo</th>
                        <td>
                            <input type="hidden"
                                   id="acsm_logo_id"
                                   name="<?php echo esc_attr( $this->option_key ); ?>[logo_id]"
                                   value="<?php echo esc_attr( $logo_id ); ?>">

                            <div style="margin-bottom:10px;">
                                <img id="acsm-logo-preview"
                                     src="<?php echo $logo_url ? esc_url( $logo_url ) : ''; ?>"
                                     alt=""
                                     style="max-width:200px; height:auto; <?php echo $logo_url ? '' : 'display:none;'; ?>">
                            </div>

                            <p>
                                <button type="button" class="button" id="acsm-logo-button">
                                    <?php echo $logo_url ? 'Change Logo' : 'Select Logo'; ?>
                                </button>
                                <button type="button"
                                        class="button button-secondary"
                                        id="acsm-logo-remove"
                                        <?php if ( ! $logo_url ) echo 'style="display:none;"'; ?>>
                                    Remove Logo
                                </button>
                            </p>
                            <p class="description">
                                Select an image from the Media Library to use as the Coming Soon logo.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Background Color</th>
                        <td>
                            <input type="text"
                                   class="acsm-color-field"
                                   name="<?php echo esc_attr( $this->option_key ); ?>[bg_color]"
                                   value="<?php echo esc_attr( $settings['bg_color'] ); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Text Color</th>
                        <td>
                            <input type="text"
                                   class="acsm-color-field"
                                   name="<?php echo esc_attr( $this->option_key ); ?>[text_color]"
                                   value="<?php echo esc_attr( $settings['text_color'] ); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Accent Color (Title)</th>
                        <td>
                            <input type="text"
                                   class="acsm-color-field"
                                   name="<?php echo esc_attr( $this->option_key ); ?>[accent_color]"
                                   value="<?php echo esc_attr( $settings['accent_color'] ); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Font Family</th>
                        <td>
                            <input type="text"
                                   name="<?php echo esc_attr( $this->option_key ); ?>[font_family]"
                                   value="<?php echo esc_attr( $settings['font_family'] ); ?>"
                                   size="60">
                            <p class="description">
                                CSS <code>font-family</code> value, e.g.<br>
                                <code>\"Montserrat\", system-ui, -apple-system, BlinkMacSystemFont, \"Segoe UI\", sans-serif</code>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Google Fonts CSS URL (optional)</th>
                        <td>
                            <input type="text"
                                   name="<?php echo esc_attr( $this->option_key ); ?>[google_font_url]"
                                   value="<?php echo esc_attr( $settings['google_font_url'] ); ?>"
                                   size="80">
                            <p class="description">
                                Paste the CSS URL from fonts.google.com (e.g. the <code>href</code> of the <code>&lt;link&gt;</code> they give you).
                                If set, it will be loaded on the Coming Soon page.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Allowed IP Addresses</th>
                        <td>
                            <textarea name="<?php echo esc_attr( $this->option_key ); ?>[allow_ips]"
                                      rows="3" cols="50"
                                      placeholder="One IP per line"><?php echo esc_textarea( $settings['allow_ips'] ); ?></textarea>
                            <p class="description">
                                Visitors from these IPs will bypass Coming Soon mode.
                                <br>Your IP: <code><?php echo esc_html( $_SERVER['REMOTE_ADDR'] ?? '' ); ?></code>
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function maybe_show_coming_soon() {
        $settings = $this->get_settings();

        // Off? Bail.
        if ( empty( $settings['enabled'] ) ) {
            return;
        }

        // Allowed IPs
        $allowed_ips_raw = isset( $settings['allow_ips'] ) ? $settings['allow_ips'] : '';
        $allowed_ips     = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $allowed_ips_raw ) ) );
        $remote_ip       = $_SERVER['REMOTE_ADDR'] ?? '';

        if ( $remote_ip && in_array( $remote_ip, $allowed_ips, true ) ) {
            return;
        }

        // Allow logged-in users, admin, REST, cron, CLI, feeds, login
        if (
            is_user_logged_in() ||
            is_admin() ||
            ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
            ( defined( 'WP_CLI' ) && WP_CLI ) ||
            ( defined( 'DOING_CRON' ) && DOING_CRON ) ||
            is_feed() ||
            $this->is_login_request()
        ) {
            return;
        }

        // Secret preview link: ?preview_key=...
        if ( ! empty( $_GET['preview_key'] ) && $_GET['preview_key'] === $settings['secret_key'] ) {
            setcookie(
                'acsm_preview',
                $settings['secret_key'],
                time() + DAY_IN_SECONDS,
                COOKIEPATH ?: '/',
                COOKIE_DOMAIN,
                is_ssl(),
                true
            );
            return;
        }

        // Existing preview cookie?
        if ( ! empty( $_COOKIE['acsm_preview'] ) && $_COOKIE['acsm_preview'] === $settings['secret_key'] ) {
            return;
        }

        // Show Coming Soon page.
        status_header( 503 );
        nocache_headers();

        $logo_id       = (int) $settings['logo_id'];
        $logo_url      = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
        $bg_color      = $settings['bg_color'];
        $text_color    = $settings['text_color'];
        $accent_color  = $settings['accent_color'];
        $font_family   = $settings['font_family'];
        $google_font   = $settings['google_font_url'];

        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo( 'charset' ); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php esc_html_e( 'Coming Soon', 'advanced-coming-soon-mode' ); ?></title>

            <?php if ( ! empty( $google_font ) ) : ?>
                <link rel="stylesheet" href="<?php echo esc_url( $google_font ); ?>">
            <?php endif; ?>

            <style>
                html, body {
                    margin: 0;
                    padding: 0;
                    height: 100%;
                    font-family: <?php echo wp_strip_all_tags( $font_family ); ?>;
                    background: <?php echo esc_html( $bg_color ); ?>;
                    color: <?php echo esc_html( $text_color ); ?>;
                }
                .acsm-wrapper {
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    text-align: center;
                    padding: 2rem;
                }
                .acsm-inner {
                    max-width: 480px;
                }
                .acsm-logo {
                    max-width: 200px;
                    height: auto;
                    display: block;
                    margin: 0 auto 1.75rem;
                }
                .acsm-title {
                    font-size: 1.75rem;
                    margin-bottom: 0.75rem;
                    letter-spacing: .05em;
                    text-transform: uppercase;
                    color: <?php echo esc_html( $accent_color ); ?>;
                }
                .acsm-text {
                    font-size: 1rem;
                    line-height: 1.6;
                    opacity: 0.9;
                }
            </style>
        </head>
        <body>
            <div class="acsm-wrapper">
                <div class="acsm-inner">
                    <?php if ( $logo_url ) : ?>
                        <img src="<?php echo esc_url( $logo_url ); ?>" alt="" class="acsm-logo">
                    <?php endif; ?>

                    <h1 class="acsm-title">
                        <?php esc_html_e( 'Coming Soon', 'advanced-coming-soon-mode' ); ?>
                    </h1>

                    <div class="acsm-text">
                        <?php echo wp_kses_post( $settings['message'] ); ?>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php

        exit;
    }

    private function is_login_request() {
        $script = basename( $_SERVER['PHP_SELF'] ?? '' );
        return ( $script === 'wp-login.php' || $script === 'wp-register.php' );
    }
}

new Advanced_Coming_Soon_Mode();
