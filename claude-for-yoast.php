<?php
/**
 * Plugin Name: Claude for Yoast
 * Description: Adds a "Claude" button next to Yoast's Focus Keyphrase, SEO Title, and Meta Description fields. Click to fetch 3 AI-generated suggestions from the Anthropic API and apply with one more click.
 * Version: 0.1.0
 * Author: poconoreview
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLAUDE_FOR_YOAST_VERSION', '0.1.0' );
define( 'CLAUDE_FOR_YOAST_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLAUDE_FOR_YOAST_URL', plugin_dir_url( __FILE__ ) );
define( 'CLAUDE_FOR_YOAST_OPTION', 'claude_for_yoast_settings' );

require_once CLAUDE_FOR_YOAST_PATH . 'includes/class-settings.php';
require_once CLAUDE_FOR_YOAST_PATH . 'includes/class-claude-client.php';
require_once CLAUDE_FOR_YOAST_PATH . 'includes/class-rest-api.php';

add_action( 'plugins_loaded', function () {
	new Claude_For_Yoast_Settings();
	new Claude_For_Yoast_REST_API();
} );

add_action( 'enqueue_block_editor_assets', function () {
	$asset_file = CLAUDE_FOR_YOAST_PATH . 'build/index.asset.php';
	if ( ! file_exists( $asset_file ) ) {
		return;
	}
	$asset = include $asset_file;

	wp_enqueue_script(
		'claude-for-yoast',
		CLAUDE_FOR_YOAST_URL . 'build/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
	);

	wp_localize_script( 'claude-for-yoast', 'claudeForYoast', [
		'restUrl' => esc_url_raw( rest_url( 'claude-for-yoast/v1/suggest' ) ),
		'nonce'   => wp_create_nonce( 'wp_rest' ),
	] );

	if ( file_exists( CLAUDE_FOR_YOAST_PATH . 'build/style-index.css' ) ) {
		wp_enqueue_style(
			'claude-for-yoast',
			CLAUDE_FOR_YOAST_URL . 'build/style-index.css',
			[],
			$asset['version']
		);
	}
} );
