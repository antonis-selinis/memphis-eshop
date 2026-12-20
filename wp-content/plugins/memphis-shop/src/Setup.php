<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * Repeatable store configuration. `wp memphis setup` runs it; running it again changes nothing.
 * Shipping prices start at 0 and are then set by hand in WooCommerce → Settings → Shipping.
 */
final class Setup {

	private const REQUIRED = array( 'categories', 'sizes', 'colours', 'flat_rate_methods', 'pickup_title', 'pages', 'terms_page' );

	public static function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'memphis setup', static function () {
				self::run( self::load_config() );
				\WP_CLI::success( 'Store configured.' );
			} );
		}
	}

	public static function load_config( ?string $path = null ): array {
		$path   = $path ?? dirname( __DIR__ ) . '/config/store.json';
		$config = json_decode( (string) file_get_contents( $path ), true );
		if ( ! is_array( $config ) ) {
			throw new \InvalidArgumentException( "Invalid JSON in $path" );
		}
		$missing = array_diff( self::REQUIRED, array_keys( $config ) );
		if ( $missing ) {
			throw new \InvalidArgumentException( 'store.json is missing: ' . implode( ', ', $missing ) );
		}
		return $config;
	}

	public static function run( array $config ): void {
		self::settings();
		self::categories( $config['categories'] );
		self::attribute( 'size', 'Μέγεθος', $config['sizes'] );
		self::attribute( 'colour', 'Χρώμα', $config['colours'] );
		self::shipping( $config['flat_rate_methods'], $config['pickup_title'] );
		self::cod();
		self::pages( $config['pages'], $config['terms_page'] );
		self::shop_pages();
		self::permalinks();
	}

	private static function settings(): void {
		$options = array(
			'woocommerce_currency'                   => 'EUR',
			'woocommerce_default_country'            => 'GR:I', // Thessaly region code (Larisa); adjust in settings if needed.
			'woocommerce_prices_include_tax'         => 'yes',
			'woocommerce_calc_taxes'                 => 'yes',
			'woocommerce_allowed_countries'          => 'specific',
			'woocommerce_specific_allowed_countries' => array( 'GR' ),
			'woocommerce_ship_to_countries'          => 'specific',
			'woocommerce_specific_ship_to_countries' => array( 'GR' ),
			'woocommerce_hold_stock_minutes'         => '60',
			'woocommerce_manage_stock'               => 'yes',
			'woocommerce_price_decimal_sep'          => ',',
			'woocommerce_price_thousand_sep'         => '.',
			'woocommerce_currency_pos'               => 'right_space',
			// Show the shop to visitors. New WooCommerce installs start in "Coming soon" mode, which hides
			// shop, product and cart pages from anyone not logged in (WooCommerce > Settings > Site visibility).
			'woocommerce_coming_soon'                => 'no',
			'woocommerce_store_pages_only'           => 'no',
		);
		foreach ( $options as $key => $value ) {
			update_option( $key, $value );
		}
	}

	private static function categories( array $categories ): void {
		foreach ( $categories as $slug => $name ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				if ( $term->name !== $name ) {
					wp_update_term( $term->term_id, 'product_cat', array( 'name' => $name ) );
				}
			} else {
				wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
			}
		}
	}

	private static function attribute( string $slug, string $label, array $terms ): void {
		if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
			wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order' ) );
		}
		$taxonomy = wc_attribute_taxonomy_name( $slug );
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, array( 'product' ), array( 'hierarchical' => false ) );
		}
		foreach ( $terms as $term ) {
			if ( ! term_exists( (string) $term, $taxonomy ) ) {
				wp_insert_term( (string) $term, $taxonomy );
			}
		}
	}

	private static function shipping( array $flat_titles, string $pickup_title ): void {
		$zone = null;
		foreach ( \WC_Shipping_Zones::get_zones() as $data ) {
			if ( in_array( 'GR', wp_list_pluck( $data['zone_locations'], 'code' ), true ) ) {
				$zone = new \WC_Shipping_Zone( $data['id'] );
				break;
			}
		}
		if ( ! $zone ) {
			$zone = new \WC_Shipping_Zone();
			$zone->set_zone_name( 'Ελλάδα' );
			$zone->add_location( 'GR', 'country' );
			$zone->save();
		}

		$existing = array();
		foreach ( $zone->get_shipping_methods() as $method ) {
			$existing[ $method->get_title() ] = $method;
		}
		$wanted = array_merge(
			array_map( fn( $t ) => array( 'flat_rate', $t ), $flat_titles ),
			array( array( 'local_pickup', $pickup_title ) )
		);
		foreach ( $wanted as $order => [ $type, $title ] ) {
			if ( isset( $existing[ $title ] ) ) {
				continue; // Keep prices Antonios has already set.
			}
			$instance_id = $zone->add_shipping_method( $type );
			$method      = \WC_Shipping_Zones::get_shipping_method( $instance_id );
			update_option(
				$method->get_instance_option_key(),
				array( 'title' => $title, 'cost' => '0', 'tax_status' => 'taxable' )
			);
			global $wpdb;
			$wpdb->update( "{$wpdb->prefix}woocommerce_shipping_zone_methods", array( 'method_order' => $order ), array( 'instance_id' => $instance_id ) );
		}
		\WC_Cache_Helper::get_transient_version( 'shipping', true );
	}

	private static function cod(): void {
		$settings            = (array) get_option( 'woocommerce_cod_settings', array() );
		$settings['enabled'] = 'yes';
		$settings['title']   = $settings['title'] ?? 'Αντικαταβολή';
		update_option( 'woocommerce_cod_settings', $settings );
	}

	private static function pages( array $pages, string $terms_slug ): void {
		foreach ( $pages as $slug => $page ) {
			if ( ! get_page_by_path( $slug ) ) {
				wp_insert_post( array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => $slug,
					'post_title'   => $page['title'],
					'post_content' => $page['content'],
				) );
			}
		}
		$terms = get_page_by_path( $terms_slug );
		if ( $terms ) {
			update_option( 'woocommerce_terms_page_id', $terms->ID );
		}
		$privacy = get_page_by_path( 'politiki-aporritou' );
		if ( $privacy ) {
			update_option( 'wp_page_for_privacy_policy', $privacy->ID );
		}
	}

	/**
	 * WooCommerce's own pages (shop, cart, checkout, my account). The theme links to /shop/, so the
	 * shop page keeps the slug "shop" even when WordPress runs in Greek.
	 */
	private static function shop_pages(): void {
		if ( class_exists( '\\WC_Install' ) ) {
			\WC_Install::create_pages();
		}
		$shop_id = (int) get_option( 'woocommerce_shop_page_id' );
		if ( $shop_id > 0 && get_post_field( 'post_name', $shop_id ) !== 'shop' ) {
			wp_update_post( array( 'ID' => $shop_id, 'post_name' => 'shop' ) );
		}
	}

	/** Pretty links (/shop/, /product-category/women/, /epistrofes/), which every button in the theme uses. */
	private static function permalinks(): void {
		global $wp_rewrite;
		if ( get_option( 'permalink_structure' ) !== '/%postname%/' ) {
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
		}
		flush_rewrite_rules( false );
		self::htaccess();
	}

	/**
	 * Apache only hands pretty links to WordPress through .htaccess. WordPress doesn't write that file
	 * when setup runs from WP-CLI, so write WordPress's standard block here (kept between its markers).
	 */
	private static function htaccess(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		$rules = array(
			'<IfModule mod_rewrite.c>',
			'RewriteEngine On',
			'RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]',
			'RewriteBase /',
			'RewriteRule ^index\\.php$ - [L]',
			'RewriteCond %{REQUEST_FILENAME} !-f',
			'RewriteCond %{REQUEST_FILENAME} !-d',
			'RewriteRule . /index.php [L]',
			'</IfModule>',
		);
		if ( ! insert_with_markers( ABSPATH . '.htaccess', 'WordPress', $rules ) && defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::warning( 'Could not write .htaccess - in wp-admin go to Settings > Permalinks and click Save.' );
		}
	}
}
