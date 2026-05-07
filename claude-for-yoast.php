<?php
/**
 * Plugin Name: Claude for Yoast
 * Description: Adds a "Claude" button next to Yoast's Focus Keyphrase, SEO Title, and Meta Description fields. Click to fetch 3 AI-generated suggestions from the Anthropic API and apply with one more click.
 * Version: 0.2.0
 * Author: poconoreview
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLAUDE_FOR_YOAST_VERSION', '0.2.0' );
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

add_action( 'admin_enqueue_scripts', function ( $hook_suffix ) {
	$is_post_screen = in_array( $hook_suffix, [ 'post.php', 'post-new.php' ], true );
	$is_term_screen = ( $hook_suffix === 'term.php' );
	if ( ! $is_post_screen && ! $is_term_screen ) {
		return;
	}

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

	if ( $is_term_screen ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen detection.
		$term_id  = isset( $_GET['tag_ID'] )   ? (int) $_GET['tag_ID']                       : 0;
		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';
		// phpcs:enable
		$context = [
			'kind'     => 'term',
			'term_id'  => $term_id,
			'taxonomy' => $taxonomy,
		];
	} else {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen detection.
		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		// phpcs:enable
		// On post-new.php there's no ID yet; client side will pick it up from core/editor once Gutenberg creates the auto-draft.
		$context = [
			'kind'    => 'post',
			'post_id' => $post_id,
		];
	}

	wp_localize_script( 'claude-for-yoast', 'claudeForYoast', [
		'restUrl' => esc_url_raw( rest_url( 'claude-for-yoast/v1/suggest' ) ),
		'nonce'   => wp_create_nonce( 'wp_rest' ),
		'context' => $context,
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
