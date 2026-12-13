<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes the two settings it saved.
 *
 * @package DropSlop Editorial Check
 * @license GPL-2.0-or-later
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'dropslop_api_key' );
delete_option( 'dropslop_api_base' );
