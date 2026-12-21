<?php
/*
Plugin Name: Callback Widget – Bazz CallBack
Plugin URI: http://viktor-web.ru
Text Domain: bazz-callback-widget
Domain Path: /languages
Description: Lightweight callback request widget for WordPress with email and Telegram lead notifications.
Author: Viktor Ievlev
Version: 4.2
Author URI: https://viktor-web.ru
License: GPLv2
*/
/*
    Copyright since 2016  Viktor Ievlev  (email: bazz@bk.ru)

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, write to the Free Software
    Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
*/

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

//current version constant
define( 'BAZZ_WIDGET_VERSION', '4.2' );

define('BAZZ_LEAD_CENTER_API_URL', 'https://bazz-callback-bot.twc1.net/?action=forward');
define('BAZZ_LEAD_CENTER_REGISTER_URL', 'https://bazz-callback-bot.twc1.net/api/register');
define('BAZZ_LEAD_CENTER_TG_BOT', 'bazzCallBackBot');

//activation hook
register_activation_hook( __FILE__, 'bazz_install' );
function bazz_install() {
	// Generate a random site ID for new installations. Existing installations
	// are migrated by bazz_get_site_id() and keep their old deterministic ID.
	bazz_get_site_id();

	if ( ! get_option( 'bazz_options' ) ) {
		$bazz_options_arr = array(
			'email'           => '',
			'work_time_start' => '9',
			'work_time_end'   => '21',
			'time'            => '48',
			'day_text'        => __( 'The loading is extremely high, we will call you back in the near future. Thanks!', 'bazz-callback-widget' ),
			'night_text'      => __( 'Unfortunately, we don\'t work for now. We will call you back tomorrow! Thanks!', 'bazz-callback-widget' ),
			'bottom'          => '68'
		);
		update_option( 'bazz_options', $bazz_options_arr );
	}
}

//deactivation hook
register_deactivation_hook( __FILE__, 'bazz_deactivate' );
function bazz_deactivate() {

}

//uninstall hook
register_uninstall_hook( __FILE__, 'bazz_uninstall' );
function bazz_uninstall() {
	delete_option( 'bazz_options' );
	delete_option( 'bazz_site_id' );
	delete_option( 'bazz_registration_token' );
	delete_option( 'bazz_registration_token_created' );
	delete_option( 'bazz_telegram_status' );
	delete_option( 'bazz_telegram_connect_url' );
	delete_option( 'bazz_telegram_connected_at' );
	delete_option( 'bazz_telegram_options' );
}

//Add new options
function bazz_new_option( $option_name, $option_value ) {
	$bazz_options_array = get_option( 'bazz_options' );
	if ( ! array_key_exists( $option_name, $bazz_options_array ) ) {
		$bazz_options_array[ $option_name ] = $option_value;
		update_option( 'bazz_options', $bazz_options_array );
	}

}

add_action( 'init', 'bazz_widget_add_new_options' );
function bazz_widget_add_new_options() {
	bazz_get_site_id();

	/* Add here new options */

    //Added in 3.26
    bazz_new_option('api_key', '');

	//Added in 2.2
	bazz_new_option( 'in_russia', '1' );

	//Added in 3.0
	bazz_new_option( 'color_scheme', '#00AFF2' );
	bazz_new_option( 'left_right', 'right' );

}

//localize
function localize_load() {
	load_plugin_textdomain( 'bazz-callback-widget', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
}

add_action( 'plugins_loaded', 'localize_load' );

//load styles and scripts
add_action( 'init', 'bazz_widget_styles' );
function bazz_widget_styles() {
	if ( ! is_admin() ) {
		wp_enqueue_style( 'bazz_widget_style', plugins_url( 'css/bazz-widget.css', __FILE__ ), array(), BAZZ_WIDGET_VERSION, 'all' );
	} else {
		wp_enqueue_style( 'bazz_widget_admin_style', plugins_url( 'css/bazz-widget-admin.css', __FILE__ ), array(), BAZZ_WIDGET_VERSION, 'all' );
	}
}

add_action( 'wp_footer', 'bazz_widget_scripts' );
function bazz_widget_scripts() {
	wp_enqueue_script( 'jquery' );
	wp_enqueue_script( 'bazz_maskedinput', plugins_url( 'js/jquery.maskedinput.min.js', __FILE__ ), 'jquery', null, true );
	wp_enqueue_script( 'bazz_draggable', plugins_url( 'js/jquery.draggable.min.js', __FILE__ ), 'jquery', null, true );
	wp_enqueue_script( 'bazz_widget_script', plugins_url( 'js/bazz-widget.js', __FILE__ ), 'jquery', null, true );
	wp_localize_script( 'bazz_widget_script', 'bazz_ajax',
		array(
			'url' => admin_url( 'admin-ajax.php' )
		)
	);
	$bazz_options = get_option( 'bazz_options' );
	$locale = get_locale();
	if( 'ru_RU' === $locale ) {
		$current_lang = 'RU';
	} else {
		$current_lang = 'EN';
	}
	wp_localize_script( 'bazz_widget_script', 'bazz_options',
		array(
			'currentLang'       => $current_lang,
			'bazz_in_russia'    => $bazz_options['in_russia'],
			'bazz_color_scheme' => $bazz_options['color_scheme']
		)
	);
}

function bazz_widget_admin_scripts() {
	wp_enqueue_script( 'jquery' );
	wp_enqueue_script( 'bazz_slider', plugins_url( 'js/jquery.ui-slider.js', __FILE__ ), 'jquery' );
	wp_enqueue_script( 'bazz_slider_rtl', plugins_url( 'js/jquery.ui.slider-rtl.min.js', __FILE__ ), 'jquery' );
	wp_enqueue_script( 'bazz_admin_telegram', plugins_url( 'js/bazz-admin.js', __FILE__ ), array( 'jquery' ), BAZZ_WIDGET_VERSION, true );
	wp_localize_script(
		'bazz_admin_telegram',
		'bazzTelegram',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'bazz_connect_telegram' ),
			'status'  => bazz_get_telegram_status(),
			'strings' => array(
				'waitTimeout'           => __( 'Could not wait for confirmation. Reload the page or try again.', 'bazz-callback-widget' ),
				'saveKeyFirst'          => __( 'Save the API key first, then connect Telegram.', 'bazz-callback-widget' ),
				'sending'               => __( 'Sending request…', 'bazz-callback-widget' ),
				'connectFailed'         => __( 'Failed to connect Telegram.', 'bazz-callback-widget' ),
				'connectFailedRetry'    => __( 'Failed to connect Telegram. Please try again.', 'bazz-callback-widget' ),
				'disconnectConfirm'     => __( 'Disconnect Telegram? The stored API key will be removed from this site.', 'bazz-callback-widget' ),
				'disconnecting'         => __( 'Disconnecting…', 'bazz-callback-widget' ),
				'disconnectFailed'      => __( 'Failed to disconnect Telegram.', 'bazz-callback-widget' ),
				'disconnectFailedRetry' => __( 'Failed to disconnect Telegram. Please try again.', 'bazz-callback-widget' ),
			),
		)
	);
}

//AJAX
add_action( 'wp_ajax_bazz_widget_action', 'bazz_widget_send' );
add_action( 'wp_ajax_nopriv_bazz_widget_action', 'bazz_widget_send' );
function bazz_widget_send() {

    // Protection
    if( empty( $_POST ) || ! wp_verify_nonce( $_POST['nonce'], 'bazz_widget_nonce') || $_POST['check'] !== '' ) {
        wp_send_json_error( '<div style="color: #FFFFFF; font-size: 18px; line-height: 1.2; padding-top: 13px;">Forbidden!</div>' );
    }

    $phone            = isset( $_POST['phone'] )    ? $_POST['phone']    : '';
    $name             = ! empty( $_POST['name'] )   ? $_POST['name']     : __( "The client wasn't introduced", 'bazz-callback-widget' );
    $callback_page    = isset( $_POST['refferer'] ) ? $_POST['refferer'] : '';
	$blog_url         = get_home_url();
	$admin_email      = get_option( 'admin_email' );
	$bazz_options_arr = get_option( 'bazz_options' );
	$email            = isset( $bazz_options_arr['email'] ) ? trim( (string) $bazz_options_arr['email'] ) : '';
	$has_email        = '' !== $email && is_email( $email );
	$has_telegram     = bazz_is_telegram_delivery_enabled();
	$current_time     = current_time( 'G' );
	$work_time_start  = $bazz_options_arr['work_time_start'];
	$work_time_end    = $bazz_options_arr['work_time_end'];
	$text             = $bazz_options_arr['day_text'];
	if ( $work_time_start > $current_time || $current_time >= $work_time_end ) {
		$text = $bazz_options_arr['night_text'];
	}
	$headers = "Content-type: text/plain; charset=utf-8\r\n";
	$subject = "$blog_url " . __( '[FROM BAZZ WIDGET]', 'bazz-callback-widget' );
	$message = __( 'Phone', 'bazz-callback-widget' ) . " - $phone\n" .
	           __( 'Name', 'bazz-callback-widget' ) . " - $name\n" .
               __( 'From page', 'bazz-callback-widget' ) . " - " . $blog_url . $callback_page;
    do_action('bazz_pre_send_email', $phone, $name, $blog_url . $callback_page);
	// Only call wp_mail() when there is a valid recipient. An empty address makes
	// PHPMailer fail and produces log noise for a misconfiguration, not a real error.
	$send    = $has_email ? wp_mail( $email, $subject, $message, $headers ) : false;
	if ( $send || $has_telegram ) {
		wp_send_json_success( '<div style="color: #FFFFFF; font-size: 18px; line-height: 1.2; padding-top: 13px;">' . $text . '</div>' );
	}
	if ( ! $has_email ) {
		wp_send_json_error( '<div style="color: #FFFFFF; font-size: 18px; line-height: 1.2; padding-top: 13px;">' . esc_html__( 'No destination is configured for requests.', 'bazz-callback-widget' ) . '</div>' );
	}
	wp_send_json_error( '<div style="color: #FFFFFF; font-size: 18px; line-height: 1.2; padding-top: 13px;">' . esc_html__( 'Failed to send the request. Please try again.', 'bazz-callback-widget' ) . '</div>' );
}
//Change the name in the header FROM
add_filter( 'wp_mail_from_name', 'bazz_wp_mail_from_name' );
function bazz_wp_mail_from_name( $email_from ){
	return get_option( 'blogname' );
}

//HTML layout
add_action( 'wp_footer', 'bazz_layout' );
function bazz_layout() { ?>
	<?php $bazz_options_arr = get_option( 'bazz_options' ); ?>
	<?php if ( 'left' == $bazz_options_arr['left_right'] ) {
		$other_side = 'right';
	} else {
		$other_side = 'left';
	} ?>
    <style>
        .bazz-widget {
            bottom: <?php echo($bazz_options_arr['bottom']); ?>px;
			<?php echo($bazz_options_arr['left_right']); ?>: 75px;
			<?php echo $other_side; ?>: auto !important;
        }

        .bazz-widget, .bazz-widget-close, .bazz-widget-form-submit, .bazz-widget-button, .bazz-widget-name-close, .bazz-widget-inner-circle {
            background-color: <?php echo($bazz_options_arr['color_scheme']); ?>;
        }

        .bazz-widget-inner-border, .bazz-widget-form-submit, .bazz-widget-name-close {
            border-color: <?php echo($bazz_options_arr['color_scheme']); ?>;
        }
        .bazz-widget-form-top .countdown {
            color: <?php echo($bazz_options_arr['color_scheme']); ?>;
        }
		<?php  if ( is_rtl() ) : ?>
		.bazz-widget-form-top,
		.bazz-widget-form-bottom {
			direction: RTL;
		}
		.bazz-widget-close {
			left: auto;
			right: -10px;
		}
		.bazz-widget-form label,
		.bazz-widget-form input {
			text-align: right;
		}
        <?php endif; ?>

        @media only screen and (max-width: 575px) {
            .bazz-widget {
                bottom: -10px;
            <?php echo( $bazz_options_arr['left_right'] ); ?>: -10px;
            <?php echo $other_side; ?>: auto !important;
            }

            .bazz-widget.opened {
                bottom: 0;
            <?php echo( $bazz_options_arr['left_right'] ); ?>: 0;
            <?php echo $other_side; ?>: auto !important;
            }
        }
    </style>
    <div class="bazz-widget">
        <div class="bazz-widget-button">
            <i></i>
            <i><span><?php _e( 'CALL ME', 'bazz-callback-widget' ); ?></span></i>
        </div>
        <div class="bazz-widget-close">+</div>
        <div class="bazz-widget-form">
            <div class="bazz-widget-form-top">
                <label>

                    <?php $you_hyperlink =  '<a href="javascript:void(0);" class="bazz-widget-your-name">' . esc_html__( 'you', 'bazz-callback-widget' ) . '</a>'; ?>

					<?php if ( $bazz_options_arr['time'] == 0 ) { ?>

						<?php echo( sprintf( esc_html__( 'We will call %s back in the near future!', 'bazz-callback-widget' ), $you_hyperlink ) ); ?>

					<?php } else { ?>

						<?php
							if ( (int) $bazz_options_arr['time'] < 10 ) {
								$time_option = '0' . $bazz_options_arr['time'];
							} else {
								$time_option = $bazz_options_arr['time'];
							}
						?>

						<?php $time_option = '00:<span class="bazz_time">' . $time_option . '</span>'; ?>
						<?php echo( sprintf( esc_html__( 'We will call %s back in %s seconds!', 'bazz-callback-widget' ), $you_hyperlink, $time_option ) ); ?>

					<?php } ?>

                </label>
                <input type="text" value="" name="bazz-widget-check" id="bazz-widget-check" hidden/>
                <?php wp_nonce_field( 'bazz_widget_nonce','bazz-widget-nonce', true ); ?>
                <input id="bazz-widget-phone" name="bazz-widget-phone" value="" type="tel"
                       placeholder="<?php _e( 'Phone here', 'bazz-callback-widget' ); ?>"/>
                <a href="javascript:void(0);"
                   class="bazz-widget-form-submit"><?php _e( 'Call me!', 'bazz-callback-widget' ); ?></a>
                <div class="bazz-widget-form-info"></div>
            </div>
            <div class="bazz-widget-form-bottom">
                <label><?php _e( "Introduce yourself, and we'll call you by name", 'bazz-callback-widget' ); ?></label>
                <input id="bazz-widget-name" class="grey-placeholder" name="bazz-widget-name" value="" type="text"
                       placeholder="<?php _e( 'name here', 'bazz-callback-widget' ); ?>"/>
                <a href="javascript:void(0);" class="bazz-widget-name-close"></a>
            </div>
        </div>
        <div class="bazz-widget-inner-circle"></div>
        <div class="bazz-widget-inner-border"></div>
    </div>
<?php }

//menu
$plugin_file = plugin_basename( __FILE__ );
add_filter( "plugin_action_links_$plugin_file", 'plugin_settings_link' );
function plugin_settings_link( $links ) {
	$settings_links = array(
		'<a href="options-general.php?page=bazz_menu">' . __( 'Settings', 'bazz-callback-widget' ) . '</a>'
	);

	foreach( $settings_links as $settings_link ) {
		array_unshift( $links, $settings_link );
	}

	return $links;
}

add_action( 'admin_menu', 'bazz_widget_menu' );
function bazz_widget_menu() {
    $page = add_options_page( 'Bazz CallBack Widget settins page', 'Bazz CallBack Widget settings', 'manage_options', 'bazz_menu', 'bazz_menu_page' );
    add_action( 'admin_init', 'bazz_register_settings' );
    add_action( 'load-' . $page, 'bazz_widget_admin_scripts' );
}

function bazz_register_settings() {
	register_setting( 'bazz_settings_group', 'bazz_options', 'bazz_sanitize_options' );
	register_setting( 'bazz_telegram_group', 'bazz_telegram_options', 'bazz_sanitize_telegram_options' );
}

function bazz_sanitize_options( $input ) {
	$existing = get_option( 'bazz_options', array() );

	$input['email']           = sanitize_email( $input['email'] );
	$input['work_time_start'] = sanitize_text_field( $input['work_time_start'] );
	$input['work_time_end']   = sanitize_text_field( $input['work_time_end'] );
	$input['time']            = sanitize_text_field( $input['time'] );
	$input['day_text']        = sanitize_text_field( $input['day_text'] );
	$input['night_text']      = sanitize_text_field( $input['night_text'] );
	$input['bottom']          = sanitize_text_field( $input['bottom'] );
	$input['in_russia']       = sanitize_text_field( $input['in_russia'] );
	$input['color_scheme']    = sanitize_text_field( $input['color_scheme'] );
	// Telegram settings are saved on their own tab into bazz_telegram_options.
	// Keep the legacy values in this option untouched when other settings are saved.
	$input['send_telegram']   = isset( $existing['send_telegram'] ) ? $existing['send_telegram'] : '';

	// The API key is stored in bazz_telegram_options. Keep the legacy value here
	// so nothing is lost when other settings are saved.
	if ( ! isset( $input['api_key'] ) ) {
		$input['api_key'] = isset( $existing['api_key'] ) ? $existing['api_key'] : '';
	}

	return $input;
}

function bazz_sanitize_telegram_options( $input ) {
	$input     = is_array( $input ) ? $input : array();
	$existing  = bazz_get_telegram_options();
	$api_key   = isset( $input['api_key'] ) && is_string( $input['api_key'] ) ? trim( sanitize_text_field( $input['api_key'] ) ) : '';
	$saved_key = $existing['api_key'];
	$send      = ! empty( $input['send_telegram'] ) ? '1' : '';

	// Keep the current server value if the checkbox was not changed in this form.
	// This prevents a stale page from overwriting the bot's latest change.
	if ( isset( $input['send_telegram_initial'] ) ) {
		$send_initial = ! empty( $input['send_telegram_initial'] ) ? '1' : '';
		if ( $send === $send_initial ) {
			$send = $existing['send_telegram'];
		}
	}

	if ( '' !== $api_key ) {
		if ( bazz_is_valid_api_key( $api_key ) ) {
			$saved_key = $api_key;

			// A manually saved key replaces a pending bot connection. Remove its
			// token so a late bot confirmation cannot overwrite the new key.
			delete_option( 'bazz_registration_token' );
			delete_option( 'bazz_registration_token_created' );
			delete_option( 'bazz_telegram_connect_url' );
			update_option( 'bazz_telegram_status', 'connected', false );
			update_option( 'bazz_telegram_connected_at', time(), false );
		} else {
			add_settings_error(
				'bazz_telegram_options',
				'bazz_invalid_api_key',
				__( 'Invalid API key. The previous key was kept.', 'bazz-callback-widget' ),
				'error'
			);
		}
	}

	return array(
		'api_key'       => $saved_key,
		'send_telegram' => $send,
	);
}

function bazz_menu_page() {
	$is_telegram_tab = isset( $_GET['tab'] ) && 'telegram' === $_GET['tab'];
	$general_url     = admin_url( 'options-general.php?page=bazz_menu' );
	$telegram_url    = add_query_arg( 'tab', 'telegram', $general_url );
	$telegram_status = bazz_get_telegram_status();
	$telegram_label  = bazz_get_telegram_status_label( $telegram_status );
	$telegram_dot    = 'connected' === $telegram_status ? 'connected' : ( 'pending' === $telegram_status ? 'pending' : 'not-connected' );
	?>
    <h2><?php _e( 'Hi there! This is settings of the', 'bazz-callback-widget' ); ?> Bazz CallBack Widget</h2>
    <p><?php _e( 'Change the parameters to the your discretion.', 'bazz-callback-widget' ); ?><br></p>
    <?php settings_errors(); ?>
    <nav class="nav-tab-wrapper">
        <a href="<?php echo esc_url( $general_url ); ?>" class="nav-tab<?php echo $is_telegram_tab ? '' : ' nav-tab-active'; ?>"><?php esc_html_e( 'General', 'bazz-callback-widget' ); ?></a>
        <a href="<?php echo esc_url( $telegram_url ); ?>" class="nav-tab<?php echo $is_telegram_tab ? ' nav-tab-active' : ''; ?>" title="<?php echo esc_attr( $telegram_label ); ?>"><?php esc_html_e( 'Telegram', 'bazz-callback-widget' ); ?><span class="bazz-telegram-tab-status bazz-telegram-tab-status--<?php echo esc_attr( $telegram_dot ); ?>" aria-hidden="true"></span> <span class="screen-reader-text"><?php echo esc_html( $telegram_label ); ?></span></a>
    </nav>
    <?php if ( $is_telegram_tab ) {
		bazz_menu_page_telegram();
		return;
	} ?>
    <form method="post" action="options.php" id="bazz-settings-form">
		<?php settings_fields( 'bazz_settings_group' ); ?>
		<?php $bazz_options = get_option( 'bazz_options' ); ?>
        <table class="form-table" role="presentation">
            <tbody>
                <tr class="option-color-scheme">
                    <th scope="row"><label for="bazz-color-scheme"><?php _e( 'Color scheme:', 'bazz-callback-widget' ); ?></label></th>
                    <td><input type="color" id="bazz-color-scheme" name="bazz_options[color_scheme]"
                               value="<?php echo esc_attr( $bazz_options['color_scheme'] ); ?>"/></td>
                </tr>
                <tr class="option-email">
                    <th scope="row"><label for="bazz-email"><?php _e( 'To send the message to:', 'bazz-callback-widget' ); ?></label></th>
                    <td><input
                                type="email"
                                id="bazz-email"
                                name="bazz_options[email]"
                                value="<?php echo esc_attr( $bazz_options['email'] ); ?>"
                                placeholder="your@email.com"
                        />
                    </td>
                </tr>
                <tr class="option-work-time">
                    <th scope="row"><label for="work-time-start"><?php _e( 'Specify working time:', 'bazz-callback-widget' ); ?></label></th>
                    <td>
                        <input type="text" id="work-time-start" name="bazz_options[work_time_start]"
                               value="<?php echo esc_attr( $bazz_options['work_time_start'] ); ?>"/>
                        <input type="text" id="work-time-end" name="bazz_options[work_time_end]"
                               value="<?php echo esc_attr( $bazz_options['work_time_end'] ); ?>"/>
                        <div class="bazz-work-time-slider"></div>

                        <script>
                            jQuery(document).ready(function () {
								var isRTL = false;
								if ( jQuery('html').attr('dir') == 'rtl' ) {
									isRTL = true;
								}
                                var min_value = parseInt(jQuery("#work-time-start").val());
                                var max_value = parseInt(jQuery("#work-time-end").val());
                                jQuery(".option-work-time .bazz-work-time-slider").slider({
                                    isRTL: isRTL,
									min: 0,
                                    max: 24,
                                    values: [min_value, max_value],
                                    range: true,
                                    slide: function (event, ui) {
                                        jQuery(".option-work-time label > strong:eq(0)").text(ui.values[0]);
                                        jQuery(".option-work-time label > strong:eq(1)").text(ui.values[1]);
                                        jQuery("#work-time-start").val(ui.values[0]);
                                        jQuery("#work-time-end").val(ui.values[1]);
                                    }
                                });
                            });
                        </script>

                        <label>
							<?php $from_time = '<strong>' . esc_attr( $bazz_options['work_time_start'] ) . '</strong>'; ?>
							<?php $to_time   = '<strong>' . esc_attr( $bazz_options['work_time_end'] ) . '</strong>'; ?>
							<?php echo( sprintf( esc_html__( 'The working day with %s h to %s h', 'bazz-callback-widget' ), $from_time, $to_time ) ); ?>
						</label>
						<br>
                        <em>
							<?php _e( '*The time zone is using WordPress settings.', 'bazz-callback-widget' ); ?>
							<?php echo ( sprintf( esc_html__( 'For now is %s', 'bazz-callback-widget' ), current_time( 'H:i', 0 ) ) ); ?>
						</em>
                    </td>
                </tr>
                <tr class="option-timer">
                    <th scope="row"><label for="bazz-time"><?php _e( 'The countdown will be started on', 'bazz-callback-widget' ); ?></label></th>
                    <td>
                        <input type="text" id="bazz-time" name="bazz_options[time]"
                               value="<?php echo esc_attr( $bazz_options['time'] ); ?>"/> <?php _e( 'seconds.', 'bazz-callback-widget' ); ?>
                        <p class="description"><?php _e( 'Set 0 and countdown functionality will be disabled', 'bazz-callback-widget' ); ?></p>
                    </td>
                </tr>
                <tr class="option-text3">
                    <th scope="row"><label for="bazz-day-text"><?php _e( 'The text after sending in working hours (afternoon):', 'bazz-callback-widget' ); ?></label></th>
                    <td><textarea id="bazz-day-text" name="bazz_options[day_text]"><?php echo( $bazz_options['day_text'] ); ?></textarea></td>
                </tr>
                <tr class="option-text4">
                    <th scope="row"><label for="bazz-night-text"><?php _e( 'The text after sending in NOT working hours (night):', 'bazz-callback-widget' ); ?></label></th>
                    <td><textarea id="bazz-night-text" name="bazz_options[night_text]"><?php echo( $bazz_options['night_text'] ); ?></textarea></td>
                </tr>
				<?php if ( get_locale() == 'ru_RU' ) :?>
                <tr class="option-in-russia">
                    <th scope="row"><label for="bazz-in-russia"><?php _e( 'Your clients are from Russia?', 'bazz-callback-widget' ); ?></label></th>
                    <td>
                        <select name="bazz_options[in_russia]" id="bazz-in-russia">
                            <option value="1" <?php if ( $bazz_options['in_russia'] == 1 ) {
								echo( 'selected' );
							} ?>><?php _e( 'Yes', 'bazz-callback-widget' ); ?></option>
                            <option value="0" <?php if ( $bazz_options['in_russia'] == 0 ) {
								echo( 'selected' );
							} ?>><?php _e( 'No', 'bazz-callback-widget' ); ?></option>
                        </select>
                    </td>
                </tr>
				<?php else : ?>
                <tr class="option-in-russia" style="display:none;">
                    <td colspan="2"><input type="hidden" name="bazz_options[in_russia]" value="0" /></td>
                </tr>
				<?php endif; ?>
                <tr class="option-bottom">
                    <th scope="row"><label for="bazz-bottom"><?php _e( 'Distance from the window bottom', 'bazz-callback-widget' ); ?></label></th>
                    <td><input type="text" id="bazz-bottom" name="bazz_options[bottom]"
                               value="<?php echo esc_attr( $bazz_options['bottom'] ); ?>"/> px.</td>
                </tr>
                <tr class="option-left-right">
                    <th scope="row"><label for="bazz-left-right"><?php _e( 'Show on the left/right side', 'bazz-callback-widget' ); ?></label></th>
                    <td>
                        <select name="bazz_options[left_right]" id="bazz-left-right">
                            <option value="left" <?php if ( $bazz_options['left_right'] == 'left' ) {
								echo( 'selected' );
							} ?>><?php _e( 'Left', 'bazz-callback-widget' ); ?></option>
                            <option value="right" <?php if ( $bazz_options['left_right'] == 'right' ) {
								echo( 'selected' );
							} ?>><?php _e( 'Right', 'bazz-callback-widget' ); ?></option>
                        </select>
                    </td>
                </tr>
            </tbody>
        </table>
        <p class="submit">
            <input type="submit" class="button button-primary" value="<?php _e( 'Save', 'bazz-callback-widget' ); ?>"/>
        </p>
    </form>
<?php }

function bazz_menu_page_telegram() {
	$telegram_options = bazz_get_telegram_options();
	$telegram_status  = bazz_get_telegram_status();
	$connect_url      = 'pending' === $telegram_status ? bazz_get_stored_connect_url() : '';
	$key_hint         = bazz_get_telegram_key_hint();
	$is_connected     = 'connected' === $telegram_status;
	$is_pending       = 'pending' === $telegram_status;
	$status_class     = $is_connected ? 'bazz-telegram-status--connected' : ( $is_pending ? 'bazz-telegram-status--pending' : 'bazz-telegram-status--not-connected' );
	?>
    <form method="post" action="options.php" id="bazz-telegram-form">
        <div class="form-table">
            <?php settings_fields( 'bazz_telegram_group' ); ?>
            <p class="bazz-telegram-status <?php echo esc_attr( $status_class ); ?>" id="bazz-telegram-status">
                <?php echo esc_html( bazz_get_telegram_status_label( $telegram_status ) ); ?>
            </p>
            <p class="bazz-telegram-message" id="bazz-telegram-message" role="status" aria-live="polite"></p>
            <p id="bazz-telegram-link-wrap"<?php echo empty( $connect_url ) ? ' style="display:none;"' : ''; ?>>
                <a id="bazz-telegram-link" class="button button-primary" href="<?php echo esc_url( $connect_url ? $connect_url : '#' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Telegram', 'bazz-callback-widget' ); ?></a>
            </p>
            <?php if ( ! $is_connected ) : ?>
                <button type="button" class="button<?php echo $is_pending ? '' : ' button-primary'; ?>" id="bazz-connect-telegram"><?php echo $is_pending ? esc_html__( 'Restart connection', 'bazz-callback-widget' ) : esc_html__( 'Connect Telegram', 'bazz-callback-widget' ); ?></button>
                <p class="description"><?php esc_html_e( 'Connects the site through the Telegram bot. The API key is saved automatically after confirmation.', 'bazz-callback-widget' ); ?></p>
            <?php endif; ?>

            <p>
                <label for="bazz-telegram-send">
                    <input type="hidden" name="bazz_telegram_options[send_telegram_initial]" value="<?php echo esc_attr( $telegram_options['send_telegram'] ); ?>" />
                    <input type="checkbox" name="bazz_telegram_options[send_telegram]" id="bazz-telegram-send" value="1" <?php checked( '1', $telegram_options['send_telegram'] ); ?> />
                    <?php esc_html_e( 'Send callback requests to Telegram', 'bazz-callback-widget' ); ?>
                </label>
            </p>

            <details class="bazz-telegram-manual">
                <summary><?php esc_html_e( 'Enter API key manually', 'bazz-callback-widget' ); ?></summary>
                <p>
                    <label for="bazz-telegram-key"><?php esc_html_e( 'API key', 'bazz-callback-widget' ); ?></label>
                    <input type="password" name="bazz_telegram_options[api_key]" id="bazz-telegram-key" value="" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr( $key_hint ); ?>" />
                </p>
                <p class="description"><?php esc_html_e( 'Leave this field empty to keep the current key.', 'bazz-callback-widget' ); ?></p>
            </details>

            <?php if ( $is_connected ) : ?>
            <details class="bazz-telegram-manage">
                <summary><?php esc_html_e( 'Manage connection', 'bazz-callback-widget' ); ?></summary>
                <p class="description"><?php esc_html_e( 'Disconnecting removes the stored API key from this site. Telegram notifications will stop until you connect again.', 'bazz-callback-widget' ); ?></p>
                <button type="button" class="button" id="bazz-disconnect-telegram"><?php esc_html_e( 'Disconnect Telegram', 'bazz-callback-widget' ); ?></button>
            </details>
            <?php endif; ?>

            <p class="submit">
                <input type="submit" class="button<?php echo $is_connected ? ' button-primary' : ''; ?>" value="<?php esc_attr_e( 'Save', 'bazz-callback-widget' ); ?>" />
            </p>
        </div>
    </form>
	<?php
}

add_action('bazz_pre_send_email', 'bazz_send_telegram_lead');

function bazz_send_telegram_lead() {
    $telegram_options = bazz_get_telegram_options();
    $send_telegram    = $telegram_options['send_telegram'];
    $api_key          = $telegram_options['api_key'];
    $site_id = bazz_get_site_id();
    $api_url = apply_filters('bazz_lead_center_api_url', BAZZ_LEAD_CENTER_API_URL);

    if ( $send_telegram && $api_key ) {
        $request_data = [
            'timeout' => 10,
            'headers' => [
                    'Origin' => home_url(),
                    'Content-Type' => 'application/json'
            ],
            'body' => json_encode([
                    'api_key' => $api_key,
                    'site_id' => $site_id,
                    'lead' => [
                            'name' => sanitize_text_field($_POST['name']),
                            'phone' => sanitize_text_field($_POST['phone']),
                    ]
            ]),
            'sslverify' => (defined('WP_ENVIRONMENT_TYPE') && WP_ENVIRONMENT_TYPE === 'development') ? false : true
        ];
        $response = wp_remote_post($api_url, $request_data);

        $body = json_decode(wp_remote_retrieve_body($response), true);
        // Log response here
    }
}

/**
 * Returns the stored site ID. New installations get a random UUID. Existing
 * installations that do not have the option yet keep the old deterministic ID
 * so already connected sites continue to work.
 */
function bazz_get_site_id() {
    $site_id = get_option( 'bazz_site_id' );

    if ( is_string( $site_id ) && '' !== $site_id ) {
        return $site_id;
    }

    $site_id = false === get_option( 'bazz_options' ) ? wp_generate_uuid4() : bazz_generate_legacy_site_id();
    update_option( 'bazz_site_id', $site_id, true );

    return $site_id;
}

/**
 * Backwards-compatible wrapper.
 */
function bazz_generate_site_id() {
    return bazz_get_site_id();
}

/**
 * The old deterministic ID. Kept only for migrating existing installations.
 */
function bazz_generate_legacy_site_id() {
    $siteUrl    = get_site_url();
    $siteName   = get_bloginfo( 'name' );
    $adminEmail = get_option( 'admin_email' );

    $siteData = $siteUrl . '|' . $siteName . '|' . $adminEmail;
    $siteHash = hash_hmac( 'sha256', $siteData, '' );

    return substr( $siteHash, 0, 16 );
}

/**
 * Telegram settings are stored separately from the widget settings so the
 * settings form and the bot REST endpoint never overwrite each other's fields.
 */
function bazz_get_telegram_options() {
    $options = get_option( 'bazz_telegram_options', false );

    if ( ! is_array( $options ) ) {
        // Fallback for installations that still keep these values in bazz_options.
        $legacy  = get_option( 'bazz_options', array() );
        $options = array(
            'api_key'       => is_array( $legacy ) && isset( $legacy['api_key'] ) ? $legacy['api_key'] : '',
            'send_telegram' => is_array( $legacy ) && ! empty( $legacy['send_telegram'] ) ? '1' : '',
        );
    }

    return array(
        'api_key'       => isset( $options['api_key'] ) ? (string) $options['api_key'] : '',
        'send_telegram' => ! empty( $options['send_telegram'] ) ? '1' : '',
    );
}

/**
 * Whether Telegram is configured as a delivery channel for leads.
 */
function bazz_is_telegram_delivery_enabled() {
    $options = bazz_get_telegram_options();

    return ! empty( $options['send_telegram'] ) && '' !== $options['api_key'];
}

function bazz_get_telegram_key_hint() {
    $options = bazz_get_telegram_options();

    return '' === $options['api_key'] ? '' : '••••' . substr( $options['api_key'], -4 );
}

function bazz_is_valid_api_key( $api_key ) {
    return is_string( $api_key ) && 1 === preg_match( '/^[A-Za-z0-9._-]{16,128}$/', $api_key );
}

function bazz_get_telegram_status() {
    $options = bazz_get_telegram_options();

    if ( 'pending' === get_option( 'bazz_telegram_status' ) ) {
        return 'pending';
    }

    if ( is_array( $options ) && ! empty( $options['api_key'] ) ) {
        return 'connected';
    }

    return 'not_connected';
}

function bazz_get_telegram_status_label( $status ) {
    if ( 'connected' === $status ) {
        return __( 'Connected', 'bazz-callback-widget' );
    }

    if ( 'pending' === $status ) {
        return __( 'Waiting for confirmation…', 'bazz-callback-widget' );
    }

    return __( 'Not connected', 'bazz-callback-widget' );
}

function bazz_is_telegram_connected() {
    return 'connected' === bazz_get_telegram_status();
}

function bazz_get_stored_connect_url() {
    $url = get_option( 'bazz_telegram_connect_url' );

    return is_string( $url ) && bazz_is_telegram_connect_url( $url ) ? $url : '';
}

function bazz_build_connect_url() {
    $botUsername = apply_filters( 'bazz_lead_center_tg_bot', BAZZ_LEAD_CENTER_TG_BOT );
    $siteId      = bazz_get_site_id();

    return 'https://t.me/' . $botUsername . '?start=site_' . rawurlencode( $siteId );
}

function bazz_get_connect_url() {
    $stored_url = bazz_get_stored_connect_url();

    if ( '' !== $stored_url ) {
        return $stored_url;
    }

    return bazz_build_connect_url();
}

/**
 * Only allow the exact Telegram URL expected for the configured bot and the
 * current site. This prevents a compromised or misconfigured bot response from
 * redirecting the administrator to another site or another bot.
 */
function bazz_is_telegram_connect_url( $url ) {
    if ( ! is_string( $url ) ) {
        return false;
    }

    return $url === bazz_build_connect_url();
}

/**
 * REST API used by the Telegram bot.
 */
add_action( 'rest_api_init', 'bazz_register_registration_routes' );
function bazz_register_registration_routes() {
    register_rest_route(
        'bazz/v1',
        '/verify',
        array(
            'methods'             => 'POST',
            'callback'            => 'bazz_rest_verify_registration',
            'permission_callback' => 'bazz_rest_registration_token_permission',
        )
    );

    register_rest_route(
        'bazz/v1',
        '/save-key',
        array(
            'methods'             => 'POST',
            'callback'            => 'bazz_rest_save_key',
            'permission_callback' => 'bazz_rest_registration_token_permission',
        )
    );
}

function bazz_rest_registration_token_permission( $request ) {
    $stored_token = get_option( 'bazz_registration_token' );
    $token        = $request->get_param( 'token' );

    if (
        ! is_string( $stored_token ) ||
        '' === $stored_token ||
        ! is_string( $token ) ||
        ! hash_equals( $stored_token, $token )
    ) {
        return new WP_Error(
            'bazz_invalid_registration_token',
            __( 'Invalid registration token.', 'bazz-callback-widget' ),
            array( 'status' => 401 )
        );
    }

    return true;
}

function bazz_rest_verify_registration( $request ) {
    return rest_ensure_response(
        array(
            'success'   => true,
            'site_id'   => bazz_get_site_id(),
            'site_url'  => home_url(),
            'site_name' => get_bloginfo( 'name' ),
            'connected' => bazz_is_telegram_connected(),
        )
    );
}

function bazz_rest_save_key( $request ) {
    $api_key = $request->get_param( 'api_key' );

    if ( ! is_string( $api_key ) ) {
        return new WP_Error(
            'bazz_invalid_api_key',
            __( 'Invalid API key.', 'bazz-callback-widget' ),
            array( 'status' => 400 )
        );
    }

    $api_key = trim( sanitize_text_field( $api_key ) );

    if ( ! bazz_is_valid_api_key( $api_key ) ) {
        return new WP_Error(
            'bazz_invalid_api_key',
            __( 'Invalid API key.', 'bazz-callback-widget' ),
            array( 'status' => 400 )
        );
    }

    $options = bazz_get_telegram_options();

    $options['api_key']       = $api_key;
    $options['send_telegram'] = '1';
    update_option( 'bazz_telegram_options', $options, false );

    update_option( 'bazz_telegram_status', 'connected', false );
    update_option( 'bazz_telegram_connected_at', time(), false );
    delete_option( 'bazz_telegram_connect_url' );

    return rest_ensure_response(
        array(
            'success'   => true,
            'connected' => true,
            'message'   => __( 'API key saved.', 'bazz-callback-widget' ),
        )
    );
}

/**
 * Admin AJAX endpoint: generates a registration token, registers the site in
 * the bot and returns the Telegram deep link.
 */
add_action( 'wp_ajax_bazz_connect_telegram', 'bazz_ajax_connect_telegram' );
function bazz_ajax_connect_telegram() {
    if (
        ! check_ajax_referer( 'bazz_connect_telegram', 'nonce', false ) ||
        ! current_user_can( 'manage_options' )
    ) {
        wp_send_json_error( array( 'message' => __( 'Invalid request. Please reload the page.', 'bazz-callback-widget' ) ), 403 );
    }

    if ( bazz_is_telegram_connected() ) {
        wp_send_json_error( array( 'message' => __( 'Telegram is already connected. Disconnect it first to connect again.', 'bazz-callback-widget' ) ) );
    }

    try {
        $token = bin2hex( random_bytes( 32 ) );
    } catch ( Exception $e ) {
        $token = wp_generate_password( 64, false, false );
    }

    update_option( 'bazz_registration_token', $token, false );
    update_option( 'bazz_registration_token_created', time(), false );
    update_option( 'bazz_telegram_status', 'pending', false );
    delete_option( 'bazz_telegram_connect_url' );

    $register_url = apply_filters( 'bazz_lead_center_register_url', BAZZ_LEAD_CENTER_REGISTER_URL );
    $response     = wp_remote_post(
        $register_url,
        array(
            'timeout'   => 15,
            'headers'   => array(
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
                'Origin'       => home_url(),
            ),
            'body'      => wp_json_encode(
                array(
                    'token'     => $token,
                    'site_id'   => bazz_get_site_id(),
                    'site_url'  => home_url(),
                    'site_name' => get_bloginfo( 'name' ),
                )
            ),
            'sslverify' => ! ( defined( 'WP_ENVIRONMENT_TYPE' ) && in_array( WP_ENVIRONMENT_TYPE, array( 'development', 'local' ), true ) ),
        )
    );

    $error_message = '';
    $body          = array();

    if ( is_wp_error( $response ) ) {
        $error_message = $response->get_error_message();
    } else {
        $status_code = (int) wp_remote_retrieve_response_code( $response );
        $body        = json_decode( wp_remote_retrieve_body( $response ), true );
        $body        = is_array( $body ) ? $body : array();

        if ( $status_code < 200 || $status_code >= 300 || empty( $body['success'] ) ) {
            if ( ! empty( $body['error'] ) ) {
                $error_message = (string) $body['error'];
            } elseif ( ! empty( $body['message'] ) ) {
                $error_message = (string) $body['message'];
            } else {
                $error_message = sprintf( 'HTTP %d', $status_code );
            }
        }
    }

    if ( '' !== $error_message ) {
        $options = bazz_get_telegram_options();
        if ( ! empty( $options['api_key'] ) ) {
            update_option( 'bazz_telegram_status', 'connected', false );
        } else {
            delete_option( 'bazz_telegram_status' );
        }

        delete_option( 'bazz_registration_token' );
        delete_option( 'bazz_registration_token_created' );
        delete_option( 'bazz_telegram_connect_url' );

        wp_send_json_error(
            array( 'message' => sprintf( __( 'Failed to register the site in the bot: %s', 'bazz-callback-widget' ), $error_message ) )
        );
    }

    $connect_url = bazz_get_connect_url();

    if ( ! empty( $body['connect_url'] ) && bazz_is_telegram_connect_url( (string) $body['connect_url'] ) ) {
        $connect_url = esc_url_raw( (string) $body['connect_url'] );
    }

    update_option( 'bazz_telegram_connect_url', $connect_url, false );

    wp_send_json_success(
        array(
            'status'      => 'pending',
            'connect_url' => $connect_url,
        )
    );
}

/**
 * Admin AJAX endpoint: removes the stored Telegram connection.
 */
add_action( 'wp_ajax_bazz_disconnect_telegram', 'bazz_ajax_disconnect_telegram' );
function bazz_ajax_disconnect_telegram() {
    if (
        ! check_ajax_referer( 'bazz_connect_telegram', 'nonce', false ) ||
        ! current_user_can( 'manage_options' )
    ) {
        wp_send_json_error( array( 'message' => __( 'Invalid request. Please reload the page.', 'bazz-callback-widget' ) ), 403 );
    }

    $options                  = bazz_get_telegram_options();
    $options['api_key']       = '';
    $options['send_telegram'] = '';
    update_option( 'bazz_telegram_options', $options, false );

    // Clear legacy copies too, so the old key cannot reappear via the fallback.
    $legacy = get_option( 'bazz_options', array() );
    if ( is_array( $legacy ) ) {
        $legacy['api_key']       = '';
        $legacy['send_telegram'] = '';
        update_option( 'bazz_options', $legacy );
    }

    delete_option( 'bazz_telegram_status' );
    delete_option( 'bazz_telegram_connect_url' );
    delete_option( 'bazz_telegram_connected_at' );
    delete_option( 'bazz_registration_token' );
    delete_option( 'bazz_registration_token_created' );

    wp_send_json_success( array( 'status' => 'not_connected' ) );
}

/**
 * Admin AJAX endpoint used by the settings page to poll the connection status.
 */
add_action( 'wp_ajax_bazz_telegram_status', 'bazz_ajax_telegram_status' );
function bazz_ajax_telegram_status() {
    if (
        ! check_ajax_referer( 'bazz_connect_telegram', 'nonce', false ) ||
        ! current_user_can( 'manage_options' )
    ) {
        wp_send_json_error( array( 'message' => __( 'Invalid request. Please reload the page.', 'bazz-callback-widget' ) ), 403 );
    }

    $status = bazz_get_telegram_status();

    wp_send_json_success(
        array(
            'status'      => $status,
            'connected'   => 'connected' === $status,
            'connect_url' => 'pending' === $status ? bazz_get_stored_connect_url() : '',
        )
    );
}
