<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Claude_For_Yoast_Client {

	const ENDPOINT = 'https://api.anthropic.com/v1/messages';
	const VERSION  = '2023-06-01';
	const TIMEOUT  = 30;
	const MAX_TOKENS = 1024;

	private $api_key;
	private $model;

	public function __construct( $api_key, $model ) {
		$this->api_key = $api_key;
		$this->model   = $model;
	}

	/**
	 * Returns array of 3 suggestion strings, or WP_Error.
	 */
	public function suggest( $type, $context ) {
		$system   = $this->system_prompt( $type );
		$user     = $this->user_message( $type, $context );

		$body = [
			'model'      => $this->model,
			'max_tokens' => self::MAX_TOKENS,
			'system'     => [
				[
					'type'          => 'text',
					'text'          => $system,
					'cache_control' => [ 'type' => 'ephemeral' ],
				],
			],
			'tools'      => [ $this->tool_definition() ],
			'tool_choice' => [ 'type' => 'tool', 'name' => 'return_suggestions' ],
			'messages'   => [
				[ 'role' => 'user', 'content' => $user ],
			],
		];

		$response = wp_remote_post( self::ENDPOINT, [
			'timeout' => self::TIMEOUT,
			'headers' => [
				'Content-Type'      => 'application/json',
				'x-api-key'         => $this->api_key,
				'anthropic-version' => self::VERSION,
			],
			'body'    => wp_json_encode( $body ),
		] );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'cfy_http_error', $response->get_error_message(), [ 'status' => 502 ] );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'Anthropic API error';
			return new WP_Error( 'cfy_api_error', $msg, [ 'status' => $code ] );
		}

		// Find the tool_use block.
		if ( empty( $data['content'] ) || ! is_array( $data['content'] ) ) {
			return new WP_Error( 'cfy_bad_response', 'Empty response from Claude.', [ 'status' => 502 ] );
		}

		foreach ( $data['content'] as $block ) {
			if ( isset( $block['type'] ) && 'tool_use' === $block['type'] && 'return_suggestions' === ( $block['name'] ?? '' ) ) {
				$suggestions = $block['input']['suggestions'] ?? null;
				if ( is_array( $suggestions ) && count( $suggestions ) >= 1 ) {
					$clean = array_values( array_filter( array_map( 'strval', $suggestions ), 'strlen' ) );
					return array_slice( $clean, 0, 3 );
				}
			}
		}

		return new WP_Error( 'cfy_no_tool_use', 'Claude did not return suggestions in the expected format.', [ 'status' => 502 ] );
	}

	private function tool_definition() {
		return [
			'name'        => 'return_suggestions',
			'description' => 'Return exactly 3 suggestion strings for the requested SEO field.',
			'input_schema' => [
				'type'       => 'object',
				'properties' => [
					'suggestions' => [
						'type'     => 'array',
						'items'    => [ 'type' => 'string' ],
						'minItems' => 3,
						'maxItems' => 3,
					],
				],
				'required'   => [ 'suggestions' ],
			],
		];
	}

	private function system_prompt( $type ) {
		switch ( $type ) {
			case 'keyphrase':
				return "You are an SEO assistant for a WordPress publication. Read the post and propose 3 candidate focus keyphrases the post should rank for.\n\nRules:\n- Each keyphrase is 2 to 4 words.\n- Match real search intent and the post's actual topic — no generic phrases.\n- Lowercase, no punctuation.\n- Order from strongest to weakest fit.\n- Return ONLY via the return_suggestions tool.";

			case 'seo_title':
				return "You are an SEO assistant. Write 3 SEO title candidates for the given post.\n\nRules:\n- 50–60 characters each (count carefully).\n- Front-load the focus keyphrase if one is provided.\n- No clickbait, no all-caps, no emoji.\n- Use power words sparingly when they fit the topic.\n- Each candidate should take a different angle (e.g. listicle, benefit, question).\n- Return ONLY via the return_suggestions tool.";

			case 'meta_description':
				return "You are an SEO assistant. Write 3 meta description candidates for the given post.\n\nRules:\n- 140–160 characters each (count carefully).\n- Include the focus keyphrase naturally if one is provided.\n- Match the post's tone (informational vs. promotional).\n- End with a soft call-to-action (e.g. \"Read on.\", \"See the picks.\", \"Find out why.\").\n- No quotes, no clickbait.\n- Return ONLY via the return_suggestions tool.";
		}
		return 'Return 3 short suggestions via the return_suggestions tool.';
	}

	private function user_message( $type, $context ) {
		$kind            = (string) ( $context['kind'] ?? 'post' );
		$title           = (string) ( $context['post_title'] ?? '' );
		$content         = (string) ( $context['post_content'] ?? '' );
		$current_value   = (string) ( $context['current_value'] ?? '' );
		$focus_keyphrase = (string) ( $context['focus_keyphrase'] ?? '' );

		$parts = [];
		if ( 'term' === $kind ) {
			$parts[] = "Note: this is a taxonomy term archive page (e.g. a category or tag), not a single article. Suggestions should describe the topic the term covers.";
			$parts[] = "TERM NAME:\n" . $title;
			$parts[] = "RECENT CONTENT IN THIS TERM:\n" . $content;
		} else {
			$parts[] = "POST TITLE:\n" . $title;
			$parts[] = "POST CONTENT:\n" . $content;
		}

		if ( 'keyphrase' !== $type && '' !== $focus_keyphrase ) {
			$parts[] = "FOCUS KEYPHRASE: " . $focus_keyphrase;
		}
		if ( '' !== $current_value ) {
			$label = [
				'keyphrase'        => 'CURRENT KEYPHRASE',
				'seo_title'        => 'CURRENT SEO TITLE',
				'meta_description' => 'CURRENT META DESCRIPTION',
			][ $type ] ?? 'CURRENT VALUE';
			$parts[] = $label . ": " . $current_value;
		}

		$parts[] = "Now return 3 candidates via the return_suggestions tool.";
		return implode( "\n\n", $parts );
	}
}
