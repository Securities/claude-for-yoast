<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Claude_For_Yoast_REST_API {

	const NAMESPACE = 'claude-for-yoast/v1';
	const VALID_TYPES = [ 'keyphrase', 'seo_title', 'meta_description' ];

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes() {
		register_rest_route( self::NAMESPACE, '/suggest', [
			'methods'             => 'POST',
			'callback'            => [ $this, 'handle_suggest' ],
			'permission_callback' => [ $this, 'check_permission' ],
			'args'                => [
				'type' => [
					'required' => true,
					'type'     => 'string',
					'enum'     => self::VALID_TYPES,
				],
				'post_id' => [
					'required' => true,
					'type'     => 'integer',
				],
				'current_value' => [
					'required' => false,
					'type'     => 'string',
					'default'  => '',
				],
				'focus_keyphrase' => [
					'required' => false,
					'type'     => 'string',
					'default'  => '',
				],
			],
		] );
	}

	public function check_permission( $request ) {
		$post_id = (int) $request->get_param( 'post_id' );
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'rest_forbidden', 'You cannot edit this post.', [ 'status' => 403 ] );
		}
		return true;
	}

	public function handle_suggest( $request ) {
		$type            = $request->get_param( 'type' );
		$post_id         = (int) $request->get_param( 'post_id' );
		$current_value   = (string) $request->get_param( 'current_value' );
		$focus_keyphrase = (string) $request->get_param( 'focus_keyphrase' );

		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'rest_not_found', 'Post not found.', [ 'status' => 404 ] );
		}

		$settings = Claude_For_Yoast_Settings::get_settings();
		if ( empty( $settings['api_key'] ) ) {
			return new WP_Error( 'cfy_no_key', 'Anthropic API key is not configured. See Settings → Claude for Yoast.', [ 'status' => 400 ] );
		}

		$content_text = $this->extract_post_text( $post );

		$client = new Claude_For_Yoast_Client( $settings['api_key'], $settings['model'] );
		$result = $client->suggest( $type, [
			'post_title'      => get_the_title( $post ),
			'post_content'    => $content_text,
			'current_value'   => $current_value,
			'focus_keyphrase' => $focus_keyphrase,
		] );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( [
			'suggestions' => $result,
		] );
	}

	private function extract_post_text( $post ) {
		$content = $post->post_content;
		// Render Gutenberg blocks down to HTML, then strip tags.
		$content = has_blocks( $content ) ? do_blocks( $content ) : $content;
		$content = wp_strip_all_tags( $content, true );
		$content = preg_replace( '/\s+/u', ' ', $content );
		$content = trim( $content );

		// Cap at ~8k chars; keep intro + outro to give Claude both ends.
		$max = 8000;
		if ( mb_strlen( $content ) > $max ) {
			$head = mb_substr( $content, 0, intval( $max * 0.7 ) );
			$tail = mb_substr( $content, -intval( $max * 0.3 ) );
			$content = $head . ' [...] ' . $tail;
		}
		return $content;
	}
}
