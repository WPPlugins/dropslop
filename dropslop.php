<?php
/**
 * Plugin Name:       DropSlop Editorial Check
 * Plugin URI:        https://dropslop.ai/apps/wordpress/
 * Description:       Check a draft inside the block editor: see whether it reads as AI-written and which phrases stand out.
 * Version:           1.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            DropSlop
 * Author URI:        https://dropslop.ai/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dropslop
 *
 * DropSlop Editorial Check is free software: you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * DropSlop Editorial Check is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License
 * for more details: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DROPSLOP_WP_VERSION', '1.2.0' );
define( 'DROPSLOP_WP_DEFAULT_API_BASE', 'https://dropslop.ai' );

/**
 * Return sanitized DropSlop API base URL (without trailing slash).
 */
function dropslop_get_api_base() {
	$raw = get_option( 'dropslop_api_base', DROPSLOP_WP_DEFAULT_API_BASE );
	$url = esc_url_raw( trim( (string) $raw ) );
	if ( empty( $url ) ) {
		$url = DROPSLOP_WP_DEFAULT_API_BASE;
	}
	return untrailingslashit( $url );
}

/**
 * Sanitize API key option: keep existing key when password input is submitted blank,
 * unless the admin explicitly checks `dropslop_clear_api_key`.
 */
function dropslop_sanitize_api_key( $input ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called inside options.php settings save after the Settings API nonce check.
	if ( isset( $_POST['dropslop_clear_api_key'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['dropslop_clear_api_key'] ) ) ) {
		return '';
	}
	$clean = sanitize_text_field( trim( (string) $input ) );
	if ( '' === $clean ) {
		return (string) get_option( 'dropslop_api_key', '' );
	}
	return $clean;
}

/**
 * Register plugin settings under Settings -> DropSlop.
 */
function dropslop_register_settings() {
	register_setting(
		'dropslop_settings_group',
		'dropslop_api_key',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'dropslop_sanitize_api_key',
			'default'           => '',
		)
	);
	register_setting(
		'dropslop_settings_group',
		'dropslop_api_base',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'esc_url_raw',
			'default'           => DROPSLOP_WP_DEFAULT_API_BASE,
		)
	);
}
add_action( 'admin_init', 'dropslop_register_settings' );

/**
 * Add Settings -> DropSlop admin menu item.
 */
function dropslop_add_settings_page() {
	add_options_page(
		__( 'DropSlop Editorial Check', 'dropslop' ),
		__( 'DropSlop', 'dropslop' ),
		'manage_options',
		'dropslop-settings',
		'dropslop_render_settings_page'
	);
}
add_action( 'admin_menu', 'dropslop_add_settings_page' );

/**
 * Render Settings -> DropSlop configuration screen.
 */
function dropslop_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$saved_key   = (string) get_option( 'dropslop_api_key', '' );
	$masked_hint = '';
	if ( '' !== $saved_key ) {
		$prefix      = substr( $saved_key, 0, min( 8, strlen( $saved_key ) ) );
		$suffix      = strlen( $saved_key ) > 12 ? substr( $saved_key, -4 ) : '';
		$masked_hint = $prefix . '••••••••' . $suffix;
	}
	$api_base = dropslop_get_api_base();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'DropSlop Editorial Check', 'dropslop' ); ?></h1>
		<p>
			<?php esc_html_e( 'Save your DropSlop API key here so authors and editors can check from the block editor whether a draft reads as AI-written and which phrases stand out. The key stays on this server.', 'dropslop' ); ?>
		</p>
		<p><em><?php esc_html_e( 'A mark is a signal, not a verdict on a person.', 'dropslop' ); ?></em></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'dropslop_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="dropslop_api_key"><?php esc_html_e( 'DropSlop API Key', 'dropslop' ); ?></label></th>
					<td>
						<input name="dropslop_api_key" type="password" id="dropslop_api_key" value="" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr( $masked_hint ? $masked_hint : 'hk_live_...' ); ?>" />
						<?php if ( $masked_hint ) : ?>
							<p class="description">
								<strong><?php esc_html_e( 'Key saved on this server:', 'dropslop' ); ?></strong>
								<code><?php echo esc_html( $masked_hint ); ?></code>
								&mdash; <?php esc_html_e( 'it is never sent to the browser. Leave the box blank to keep it.', 'dropslop' ); ?>
							</p>
							<label style="display:inline-block;margin-top:6px;">
								<input type="checkbox" name="dropslop_clear_api_key" value="1" />
								<?php esc_html_e( 'Clear saved API key', 'dropslop' ); ?>
							</label>
						<?php else : ?>
							<p class="description">
								<?php esc_html_e( 'Create a free API key at https://dropslop.ai/keys/ and paste it here.', 'dropslop' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dropslop_api_base"><?php esc_html_e( 'DropSlop API Endpoint', 'dropslop' ); ?></label></th>
					<td>
						<input name="dropslop_api_base" type="url" id="dropslop_api_base" value="<?php echo esc_attr( $api_base ); ?>" class="regular-text" />
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Enqueue the block editor panel and pre-publish panel.
 * The DropSlop API key is never sent to browser JavaScript.
 */
function dropslop_enqueue_block_editor_assets() {
	$script_path = plugin_dir_path( __FILE__ ) . 'block-sidebar.js';
	$ver         = file_exists( $script_path ) ? (string) filemtime( $script_path ) : DROPSLOP_WP_VERSION;

	wp_enqueue_script(
		'dropslop-block-sidebar',
		plugins_url( 'block-sidebar.js', __FILE__ ),
		array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-i18n' ),
		$ver,
		true
	);
	wp_set_script_translations( 'dropslop-block-sidebar', 'dropslop' );

	wp_localize_script(
		'dropslop-block-sidebar',
		'DropSlopWP',
		array(
			'restPath'    => '/dropslop/v1/check',
			'hasApiKey'   => '' !== trim( (string) get_option( 'dropslop_api_key', '' ) ),
			'settingsUrl' => admin_url( 'options-general.php?page=dropslop-settings' ),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'dropslop_enqueue_block_editor_assets' );

/**
 * Convert HTML post content into plain prose for DropSlop.
 */
function dropslop_html_to_clean_prose( $html ) {
	$text = (string) $html;
	$text = preg_replace( '/<\/(p|div|h[1-6]|li|blockquote|section|article)>/i', "\n\n", $text );
	$text = preg_replace( '/<br\s*\/?>/i', "\n", $text );
	$text = wp_strip_all_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = preg_replace( "/\r\n?/", "\n", $text );
	$text = preg_replace( "/\n{3,}/", "\n\n", $text );
	return trim( $text );
}

/**
 * Server-side POST helper to the DropSlop API (`Authorization: Bearer <key>`).
 */
function dropslop_api_post( $endpoint_path, $payload, $timeout = 30 ) {
	$url     = dropslop_get_api_base() . $endpoint_path;
	$api_key = trim( (string) get_option( 'dropslop_api_key', '' ) );

	$headers = array(
		'Content-Type' => 'application/json',
		'Accept'       => 'application/json',
		'User-Agent'   => 'DropSlop-WordPress/' . DROPSLOP_WP_VERSION . ' (+' . home_url() . ')',
	);
	if ( '' !== $api_key ) {
		$headers['Authorization'] = 'Bearer ' . $api_key;
	}

	$response = wp_remote_post(
		$url,
		array(
			'headers' => $headers,
			'body'    => wp_json_encode( $payload ),
			'timeout' => $timeout,
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'dropslop_network_error', $response->get_error_message(), array( 'status' => 502 ) );
	}

	$code    = (int) wp_remote_retrieve_response_code( $response );
	$raw     = (string) wp_remote_retrieve_body( $response );
	$decoded = json_decode( $raw, true );

	if ( $code < 200 || $code >= 300 ) {
		$err_msg = 'DropSlop API returned HTTP ' . $code . '.';
		if ( is_array( $decoded ) ) {
			$detail = isset( $decoded['detail'] ) ? $decoded['detail'] : $decoded;
			if ( is_string( $detail ) && '' !== $detail ) {
				$err_msg = $detail;
			} elseif ( is_array( $detail ) ) {
				if ( ! empty( $detail['message'] ) ) {
					$err_msg = (string) $detail['message'];
				} elseif ( ! empty( $detail['detail'] ) ) {
					$err_msg = (string) $detail['detail'];
				} elseif ( ! empty( $detail['error'] ) ) {
					$err_msg = (string) $detail['error'];
				}
			}
		}
		return new WP_Error( 'dropslop_api_error', $err_msg, array( 'status' => $code ) );
	}

	return is_array( $decoded ) ? $decoded : array();
}

/**
 * Register server-side WP REST proxy route: POST /wp-json/dropslop/v1/check
 */
function dropslop_register_rest_routes() {
	register_rest_route(
		'dropslop/v1',
		'/check',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'callback'            => 'dropslop_handle_rest_check',
		)
	);
}
add_action( 'rest_api_init', 'dropslop_register_rest_routes' );

// 1.0's badge shortcode was removed in 1.1. Posts that still contain it show nothing in its place instead of the raw
// shortcode text; no badge, link or certificate is shown.
add_shortcode( 'dropslop_verified', '__return_empty_string' );

/**
 * Handle block editor requests via the server-side WP REST proxy.
 */
function dropslop_handle_rest_check( WP_REST_Request $request ) {
	$params  = $request->get_json_params();
	$action  = isset( $params['action'] ) ? sanitize_key( (string) $params['action'] ) : 'xray';
	$raw_txt = isset( $params['text'] ) ? (string) $params['text'] : '';
	$prose   = dropslop_html_to_clean_prose( $raw_txt );
	$post_id = isset( $params['post_id'] ) ? absint( $params['post_id'] ) : 0;

	if ( '' === $prose ) {
		return new WP_Error( 'dropslop_empty_text', __( 'Write at least one paragraph in the editor before running a DropSlop check.', 'dropslop' ), array( 'status' => 400 ) );
	}

	if ( $post_id > 0 && ! current_user_can( 'edit_post', $post_id ) ) {
		return new WP_Error( 'dropslop_forbidden', __( 'You do not have permission to edit this post.', 'dropslop' ), array( 'status' => 403 ) );
	}

	if ( 'xray' === $action ) {
		return rest_ensure_response(
			dropslop_api_post(
				'/v1/xray',
				array(
					'text'           => $prose,
					'heat_threshold' => 0.15,
				)
			)
		);
	}

	return new WP_Error( 'dropslop_unknown_action', __( 'Unsupported DropSlop check action.', 'dropslop' ), array( 'status' => 400 ) );
}
