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
					'required' => false,
					'type'     => 'integer',
					'default'  => 0,
				],
				'term_id' => [
					'required' => false,
					'type'     => 'integer',
					'default'  => 0,
				],
				'taxonomy' => [
					'required' => false,
					'type'     => 'string',
					'default'  => '',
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
		$post_id  = (int) $request->get_param( 'post_id' );
		$term_id  = (int) $request->get_param( 'term_id' );
		$taxonomy = (string) $request->get_param( 'taxonomy' );

		if ( $post_id > 0 && $term_id > 0 ) {
			return new WP_Error( 'rest_invalid_target', 'Provide either post_id or term_id, not both.', [ 'status' => 400 ] );
		}

		if ( $post_id > 0 ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return new WP_Error( 'rest_forbidden', 'You cannot edit this post.', [ 'status' => 403 ] );
			}
			return true;
		}

		if ( $term_id > 0 && $taxonomy !== '' ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				return new WP_Error( 'rest_invalid_taxonomy', 'Unknown taxonomy.', [ 'status' => 400 ] );
			}
			if ( ! current_user_can( 'edit_term', $term_id ) ) {
				return new WP_Error( 'rest_forbidden', 'You cannot edit this term.', [ 'status' => 403 ] );
			}
			return true;
		}

		return new WP_Error( 'rest_missing_target', 'Either post_id or (term_id + taxonomy) is required.', [ 'status' => 400 ] );
	}

	public function handle_suggest( $request ) {
		$type            = $request->get_param( 'type' );
		$post_id         = (int) $request->get_param( 'post_id' );
		$term_id         = (int) $request->get_param( 'term_id' );
		$taxonomy        = (string) $request->get_param( 'taxonomy' );
		$current_value   = (string) $request->get_param( 'current_value' );
		$focus_keyphrase = (string) $request->get_param( 'focus_keyphrase' );

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( ! $post ) {
				return new WP_Error( 'rest_not_found', 'Post not found.', [ 'status' => 404 ] );
			}
			$entity_kind  = 'post';
			$entity_title = get_the_title( $post );
			$entity_text  = $this->extract_post_text( $post );
		} else {
			$term = get_term( $term_id, $taxonomy );
			if ( ! $term || is_wp_error( $term ) ) {
				return new WP_Error( 'rest_not_found', 'Term not found.', [ 'status' => 404 ] );
			}
			$entity_kind  = 'term';
			$entity_title = $term->name;
			$entity_text  = $this->extract_term_text( $term );
		}

		$settings = Claude_For_Yoast_Settings::get_settings();
		if ( empty( $settings['api_key'] ) ) {
			return new WP_Error( 'cfy_no_key', 'Anthropic API key is not configured. See Settings → Claude for Yoast.', [ 'status' => 400 ] );
		}

		$client = new Claude_For_Yoast_Client( $settings['api_key'], $settings['model'] );
		$result = $client->suggest( $type, [
			'kind'            => $entity_kind,
			'post_title'      => $entity_title,
			'post_content'    => $entity_text,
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

	private function extract_term_text( $term ) {
		$parts = [];

		$description = wp_strip_all_tags( (string) $term->description, true );
		$description = trim( preg_replace( '/\s+/u', ' ', $description ) );
		if ( $description !== '' ) {
			$parts[] = 'Description: ' . $description;
		}

		$post_ids = get_posts( [
			'post_type'        => 'any',
			'post_status'      => 'publish',
			'numberposts'      => 10,
			'fields'           => 'ids',
			'suppress_filters' => true,
			'tax_query'        => [
				[
					'taxonomy' => $term->taxonomy,
					'field'    => 'term_id',
					'terms'    => $term->term_id,
				],
			],
		] );

		if ( ! empty( $post_ids ) ) {
			$titles = array_map( function ( $id ) {
				return '- ' . get_the_title( $id );
			}, $post_ids );
			$parts[] = "Recent posts in this " . $term->taxonomy . ":\n" . implode( "\n", $titles );
		}

		$text = implode( "\n\n", $parts );

		$max = 8000;
		if ( mb_strlen( $text ) > $max ) {
			$text = mb_substr( $text, 0, $max );
		}

		return $text;
	}
}
