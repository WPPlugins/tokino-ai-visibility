<?php
/**
 * Plugin Name: Tokino AI Visibility: Local Business Schema & llms.txt
 * Plugin URI: https://tokino.ai/developers/visibility
 * Description: Publish your local business details as LocalBusiness schema and llms.txt, then check whether AI recommends you with a free Tokino scan.
 * Version: 1.0.2
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Tokino
 * Author URI: https://tokino.ai
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tokino-ai-visibility
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Tokino_AI_Visibility {
	const OPTION = 'tokino_ai_visibility';
	const SCAN_URL = 'https://tokino.ai/free-scan?utm_source=wordpress&utm_medium=plugin';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'parse_request', array( __CLASS__, 'plain_permalink_route' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve_llms' ), 0 );
		add_action( 'wp_head', array( __CLASS__, 'print_schema' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'settings_link' ) );
	}

	public static function days() {
		return array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
	}

	public static function defaults() {
		$country = explode( ':', (string) get_option( 'woocommerce_default_country', '' ) );
		return array(
			'name' => get_bloginfo( 'name' ),
			'description' => get_bloginfo( 'description' ),
			'phone' => '',
			'street' => get_option( 'woocommerce_store_address', '' ),
			'street2' => get_option( 'woocommerce_store_address_2', '' ),
			'city' => get_option( 'woocommerce_store_city', '' ),
			'region' => isset( $country[1] ) ? $country[1] : '',
			'postcode' => get_option( 'woocommerce_store_postcode', '' ),
			'country' => $country[0],
			'area' => '',
			'hours' => array(),
			'schema' => 1,
			'llms' => 1,
		);
	}

	public static function settings() {
		return wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
	}

	public static function register() {
		register_setting( 'tokino_ai_visibility', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $input ) {
		$output = array();
		foreach ( array( 'name', 'phone', 'street', 'street2', 'city', 'region', 'postcode', 'country', 'area' ) as $key ) {
			$output[ $key ] = sanitize_text_field( isset( $input[ $key ] ) ? $input[ $key ] : '' );
		}
		$output['description'] = sanitize_textarea_field( isset( $input['description'] ) ? $input['description'] : '' );
		$output['schema'] = empty( $input['schema'] ) ? 0 : 1;
		$output['llms'] = empty( $input['llms'] ) ? 0 : 1;
		$output['hours'] = array();
		foreach ( self::days() as $day ) {
			$hours = isset( $input['hours'][ $day ] ) ? $input['hours'][ $day ] : array();
			$open = isset( $hours['open'] ) ? $hours['open'] : '';
			$close = isset( $hours['close'] ) ? $hours['close'] : '';
			// Invalid times would publish incorrect opening hours in the business's name.
			if ( preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $open ) && preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $close ) ) {
				$output['hours'][ $day ] = array( 'open' => $open, 'close' => $close );
			}
		}
		return $output;
	}

	public static function menu() {
		add_options_page( __( 'Tokino AI Visibility', 'tokino-ai-visibility' ), __( 'Tokino AI Visibility', 'tokino-ai-visibility' ), 'manage_options', 'tokino-ai-visibility', array( __CLASS__, 'screen' ) );
	}

	public static function settings_link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=tokino-ai-visibility' ) ) . '">' . esc_html__( 'Settings', 'tokino-ai-visibility' ) . '</a>' );
		return $links;
	}

	private static function field( $key, $label, $value, $type = 'text', $hint = '' ) {
		?>
		<tr>
			<th scope="row"><label for="tokino-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
			<?php if ( 'textarea' === $type ) : ?>
				<textarea class="large-text" rows="3" id="tokino-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION . '[' . $key . ']' ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<?php else : ?>
				<input class="regular-text" type="<?php echo esc_attr( $type ); ?>" id="tokino-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endif; ?>
			<?php if ( $hint ) : ?><p class="description"><?php echo esc_html( $hint ); ?></p><?php endif; ?>
			</td>
		</tr>
		<?php
	}

	public static function screen() {
		// Only site administrators can publish or change business facts.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::settings();
		$scan_url = add_query_arg( array_map( 'rawurlencode', array_filter( array(
			'name' => $s['name'],
			'city' => $s['city'],
			'domain' => wp_parse_url( home_url( '/' ), PHP_URL_HOST ),
		), 'strlen' ) ), self::SCAN_URL );
		?>
		<div class="wrap" style="max-width:900px">
			<h1><?php esc_html_e( 'Make your business easier for AI to read', 'tokino-ai-visibility' ); ?></h1>
			<p><?php esc_html_e( 'Confirm your details once. Tokino adds local business schema to your home page and a readable business summary at /llms.txt. Free, with no account needed.', 'tokino-ai-visibility' ); ?></p>
			<?php if ( get_option( self::OPTION ) ) : ?>
				<p><strong><?php esc_html_e( 'Saved on your site.', 'tokino-ai-visibility' ); ?></strong>
				<?php if ( $s['llms'] ) : ?><a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>"><?php esc_html_e( 'View your business summary', 'tokino-ai-visibility' ); ?></a><?php endif; ?>
				<?php if ( $s['schema'] ) : ?> · <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View your home page', 'tokino-ai-visibility' ); ?></a><?php endif; ?></p>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'tokino_ai_visibility' ); ?>
				<h2><?php esc_html_e( 'Your business details', 'tokino-ai-visibility' ); ?></h2>
				<p><?php esc_html_e( 'These details will be public. We start with your site name, tagline and WooCommerce store address when available. Check them before saving.', 'tokino-ai-visibility' ); ?></p>
				<table class="form-table" role="presentation">
				<?php
				self::field( 'name', __( 'Business name', 'tokino-ai-visibility' ), $s['name'] );
				self::field( 'description', __( 'What you do', 'tokino-ai-visibility' ), $s['description'], 'textarea', __( 'Describe your services in a sentence or two.', 'tokino-ai-visibility' ) );
				self::field( 'phone', __( 'Business phone', 'tokino-ai-visibility' ), $s['phone'], 'tel' );
				self::field( 'street', __( 'Street address', 'tokino-ai-visibility' ), $s['street'], 'text', __( 'For a service-area business, leave the street blank if customers do not visit you there.', 'tokino-ai-visibility' ) );
				self::field( 'street2', __( 'Address line 2', 'tokino-ai-visibility' ), $s['street2'] );
				self::field( 'city', __( 'City', 'tokino-ai-visibility' ), $s['city'] );
				self::field( 'region', __( 'State / region', 'tokino-ai-visibility' ), $s['region'] );
				self::field( 'postcode', __( 'Postal code', 'tokino-ai-visibility' ), $s['postcode'] );
				self::field( 'country', __( 'Country code', 'tokino-ai-visibility' ), $s['country'], 'text', __( 'Two-letter code, such as US or GB.', 'tokino-ai-visibility' ) );
				self::field( 'area', __( 'Service area', 'tokino-ai-visibility' ), $s['area'], 'text', __( 'Cities or regions you serve, separated by commas.', 'tokino-ai-visibility' ) );
				?>
				</table>
				<h2><?php esc_html_e( 'Opening hours', 'tokino-ai-visibility' ); ?></h2>
				<p><?php esc_html_e( 'Use your local business time. Leave both times empty for days you do not want to list. For overnight hours, choose the closing time on the following day.', 'tokino-ai-visibility' ); ?></p>
				<table class="widefat striped" style="max-width:520px;table-layout:fixed">
					<thead><tr><th><?php esc_html_e( 'Day', 'tokino-ai-visibility' ); ?></th><th><?php esc_html_e( 'Opens', 'tokino-ai-visibility' ); ?></th><th><?php esc_html_e( 'Closes', 'tokino-ai-visibility' ); ?></th></tr></thead>
					<tbody><?php foreach ( self::days() as $i => $day ) : ?><tr>
						<th scope="row"><?php echo esc_html( $GLOBALS['wp_locale']->get_weekday( ( $i + 1 ) % 7 ) ); ?></th>
						<?php foreach ( array( 'open', 'close' ) as $end ) : ?><td><input type="time" style="width:100%;max-width:110px;box-sizing:border-box;min-width:0" aria-label="<?php echo esc_attr( $day . ' ' . $end ); ?>" name="<?php echo esc_attr( self::OPTION . '[hours][' . $day . '][' . $end . ']' ); ?>" value="<?php echo esc_attr( isset( $s['hours'][ $day ][ $end ] ) ? $s['hours'][ $day ][ $end ] : '' ); ?>"></td><?php endforeach; ?>
					</tr><?php endforeach; ?></tbody>
				</table>
				<h2><?php esc_html_e( 'Publish on your site', 'tokino-ai-visibility' ); ?></h2>
				<p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[schema]" value="1" <?php checked( $s['schema'], 1 ); ?>> <?php esc_html_e( 'Add LocalBusiness schema to the home page', 'tokino-ai-visibility' ); ?></label></p>
				<p class="description"><?php esc_html_e( 'Already publishing local business schema with another plugin? Turn this off to keep that plugin in charge.', 'tokino-ai-visibility' ); ?></p>
				<p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[llms]" value="1" <?php checked( $s['llms'], 1 ); ?>> <?php esc_html_e( 'Publish the business summary at /llms.txt', 'tokino-ai-visibility' ); ?></label></p>
				<?php submit_button( __( 'Save business details', 'tokino-ai-visibility' ) ); ?>
			</form>
			<div style="background:#fff;border-left:4px solid #3858e9;padding:8px 20px 20px;margin-top:24px">
				<h2><?php esc_html_e( 'Does AI recommend your business?', 'tokino-ai-visibility' ); ?></h2>
				<p><?php esc_html_e( 'Clear facts help AI understand your business. Find out whether ChatGPT and other AI assistants name you when customers ask who to call, and see who they recommend instead.', 'tokino-ai-visibility' ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( $scan_url ); ?>"><?php esc_html_e( 'Run my free scan', 'tokino-ai-visibility' ); ?></a>
				<p class="description" style="margin-top:10px"><?php esc_html_e( 'Opens Tokino. No account or card needed for the scan.', 'tokino-ai-visibility' ); ?></p>
			</div>
		</div>
		<?php
	}

	public static function schema() {
		$s = self::settings();
		$schema = array( '@context' => 'https://schema.org', '@type' => 'LocalBusiness', '@id' => home_url( '/#tokino-localbusiness' ), 'name' => $s['name'], 'url' => home_url( '/' ) );
		foreach ( array( 'description' => 'description', 'phone' => 'telephone' ) as $key => $property ) {
			if ( $s[ $key ] ) {
				$schema[ $property ] = $s[ $key ];
			}
		}
		$address = array_filter( array( 'streetAddress' => trim( $s['street'] . ' ' . $s['street2'] ), 'addressLocality' => $s['city'], 'addressRegion' => $s['region'], 'postalCode' => $s['postcode'], 'addressCountry' => $s['country'] ), 'strlen' );
		if ( $address ) {
			$schema['address'] = array_merge( array( '@type' => 'PostalAddress' ), $address );
		}
		if ( $s['area'] ) {
			$schema['areaServed'] = array_values( array_filter( array_map( 'trim', explode( ',', $s['area'] ) ), 'strlen' ) );
		}
		foreach ( $s['hours'] as $day => $hours ) {
			$schema['openingHoursSpecification'][] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/' . $day, 'opens' => $hours['open'], 'closes' => $hours['close'] );
		}
		return $schema;
	}

	public static function print_schema() {
		$s = self::settings();
		if ( is_front_page() && get_option( self::OPTION ) && $s['schema'] ) {
			// Hex escaping prevents business text from breaking out of the script element.
			echo '<script type="application/ld+json" id="tokino-localbusiness">' . wp_json_encode( self::schema(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		}
	}

	public static function rewrite() {
		add_rewrite_rule( '^llms\.txt/?$', 'index.php?tokino_llms=1', 'top' );
	}

	public static function query_vars( $vars ) {
		$vars[] = 'tokino_llms';
		return $vars;
	}

	public static function plain_permalink_route( $wp ) {
		$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
		if ( untrailingslashit( (string) $path ) === untrailingslashit( (string) wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH ) ) ) {
			$wp->query_vars['tokino_llms'] = 1;
		}
	}

	public static function llms_text() {
		$s = self::settings();
		$lines = array( '# ' . $s['name'], '', '> ' . preg_replace( '/\r?\n/', ' ', $s['description'] ), '', '## Business details', '', '- Website: ' . home_url( '/' ) );
		if ( $s['phone'] ) {
			$lines[] = '- Phone: ' . $s['phone'];
		}
		$address = array_filter( array( $s['street'], $s['street2'], $s['city'], $s['region'], $s['postcode'], $s['country'] ), 'strlen' );
		if ( $address ) {
			$lines[] = '- Address: ' . implode( ', ', $address );
		}
		if ( $s['area'] ) {
			$lines[] = '- Service area: ' . $s['area'];
		}
		if ( $s['hours'] ) {
			$lines[] = '';
			$lines[] = '## Opening hours';
			$lines[] = '';
			foreach ( $s['hours'] as $day => $hours ) {
				$lines[] = '- ' . $day . ': ' . $hours['open'] . '–' . $hours['close'];
			}
		}
		$lines[] = '';
		$lines[] = '## Website';
		$lines[] = '';
		$lines[] = '- [' . $s['name'] . '](' . home_url( '/' ) . '): Official business website';
		return implode( "\n", $lines ) . "\n";
	}

	public static function serve_llms() {
		$s = self::settings();
		if ( ! get_query_var( 'tokino_llms' ) ) {
			return;
		}
		if ( ! get_option( self::OPTION ) || ! $s['llms'] ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );
		// Plain text is intentional: this endpoint never renders user text as HTML.
		echo self::llms_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function activate() {
		self::rewrite();
		// Soft flush: the /llms.txt rule routes to index.php, so .htaccess is never rewritten (no file write or lock on activation).
		flush_rewrite_rules( false );
	}

	public static function deactivate() {
		global $wp_rewrite;
		unset( $wp_rewrite->extra_rules_top['^llms\.txt/?$'] );
		flush_rewrite_rules( false );
	}
}

Tokino_AI_Visibility::boot();
register_activation_hook( __FILE__, array( 'Tokino_AI_Visibility', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Tokino_AI_Visibility', 'deactivate' ) );
