<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Claude_For_Yoast_Settings {

	const MODELS = [
		'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5 (fast, cheap)',
		'claude-sonnet-4-6'         => 'Claude Sonnet 4.6 (higher quality)',
	];

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_menu' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	public static function get_settings() {
		$defaults = [
			'api_key' => '',
			'model'   => 'claude-haiku-4-5-20251001',
		];
		$saved    = get_option( CLAUDE_FOR_YOAST_OPTION, [] );
		return wp_parse_args( is_array( $saved ) ? $saved : [], $defaults );
	}

	public function add_menu() {
		add_options_page(
			'Claude for Yoast',
			'Claude for Yoast',
			'manage_options',
			'claude-for-yoast',
			[ $this, 'render_page' ]
		);
	}

	public function register_settings() {
		register_setting( 'claude_for_yoast_group', CLAUDE_FOR_YOAST_OPTION, [
			'type'              => 'array',
			'sanitize_callback' => [ $this, 'sanitize' ],
			'default'           => [],
			'show_in_rest'      => false,
		] );

		// Force autoload=no so the API key is not loaded on every request.
		add_action( 'add_option_' . CLAUDE_FOR_YOAST_OPTION, function () {
			global $wpdb;
			$wpdb->update( $wpdb->options, [ 'autoload' => 'no' ], [ 'option_name' => CLAUDE_FOR_YOAST_OPTION ] );
		} );
	}

	public function sanitize( $input ) {
		$current = self::get_settings();
		$out     = [];

		// Treat unchanged-mask submissions as "keep current value".
		if ( isset( $input['api_key'] ) && '' !== $input['api_key'] && '********' !== $input['api_key'] ) {
			$out['api_key'] = trim( $input['api_key'] );
		} else {
			$out['api_key'] = $current['api_key'];
		}

		$model = isset( $input['model'] ) ? $input['model'] : $current['model'];
		$out['model'] = isset( self::MODELS[ $model ] ) ? $model : 'claude-haiku-4-5-20251001';

		return $out;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings    = self::get_settings();
		$key_display = '' !== $settings['api_key'] ? '********' : '';
		?>
		<div class="wrap">
			<h1>Claude for Yoast</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'claude_for_yoast_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="cfy_api_key">Anthropic API key</label></th>
						<td>
							<input type="password" id="cfy_api_key" name="<?php echo esc_attr( CLAUDE_FOR_YOAST_OPTION ); ?>[api_key]" value="<?php echo esc_attr( $key_display ); ?>" class="regular-text" autocomplete="off" />
							<p class="description">Stored in <code>wp_options</code> with autoload disabled. Single-site use only.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cfy_model">Model</label></th>
						<td>
							<select id="cfy_model" name="<?php echo esc_attr( CLAUDE_FOR_YOAST_OPTION ); ?>[model]">
								<?php foreach ( self::MODELS as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['model'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
