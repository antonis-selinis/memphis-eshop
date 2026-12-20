<?php
use Memphis\Setup;

class SetupTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		// Run twice: the second run must change nothing (idempotence).
		Setup::run( Setup::load_config() );
		Setup::run( Setup::load_config() );
	}

	public function test_categories_exist(): void {
		$expected = array( 'women' => 'Γυναικεία', 'men' => 'Ανδρικά', 'kids' => 'Παιδικά', 'classics' => 'Classics' );
		foreach ( $expected as $slug => $name ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			$this->assertInstanceOf( WP_Term::class, $term, "category $slug missing" );
			$this->assertSame( $name, $term->name );
		}
		$this->assertCount( 1, get_terms( array( 'taxonomy' => 'product_cat', 'slug' => 'women', 'hide_empty' => false ) ) );
	}

	public function test_attributes_exist(): void {
		$this->assertGreaterThan( 0, wc_attribute_taxonomy_id_by_name( 'size' ) );
		$this->assertGreaterThan( 0, wc_attribute_taxonomy_id_by_name( 'colour' ) );
		$this->assertCount( 1, array_filter( wc_get_attribute_taxonomies(), fn( $a ) => 'size' === $a->attribute_name ) );
	}

	public function test_store_settings(): void {
		$this->assertSame( 'EUR', get_option( 'woocommerce_currency' ) );
		$this->assertStringStartsWith( 'GR', get_option( 'woocommerce_default_country' ) );
		$this->assertSame( 'yes', get_option( 'woocommerce_prices_include_tax' ) );
		$this->assertSame( 'specific', get_option( 'woocommerce_allowed_countries' ) );
		$this->assertSame( array( 'GR' ), get_option( 'woocommerce_specific_allowed_countries' ) );
		$this->assertSame( 'specific', get_option( 'woocommerce_ship_to_countries' ) );
		$this->assertSame( array( 'GR' ), get_option( 'woocommerce_specific_ship_to_countries' ) );
		$this->assertSame( '60', (string) get_option( 'woocommerce_hold_stock_minutes' ) );
		$this->assertSame( 'yes', get_option( 'woocommerce_manage_stock' ) );
	}

	public function test_shipping_zone_greece(): void {
		$zones = array_values( array_filter(
			WC_Shipping_Zones::get_zones(),
			fn( $z ) => in_array( 'GR', wp_list_pluck( $z['zone_locations'], 'code' ), true )
		) );
		$this->assertCount( 1, $zones );
		$methods = ( new WC_Shipping_Zone( $zones[0]['id'] ) )->get_shipping_methods();
		$titles  = array_map( fn( $m ) => $m->get_title(), array_values( $methods ) );
		$this->assertSame( array( 'ACS', 'ΕΛΤΑ Courier', 'Γενική Ταχυδρομική', 'Παραλαβή από το κατάστημα' ), $titles );
		foreach ( $methods as $m ) {
			if ( 'flat_rate' === $m->id ) {
				$this->assertIsNumeric( $m->get_option( 'cost' ) );
			}
		}
		$pickup = array_values( array_filter( $methods, fn( $m ) => 'local_pickup' === $m->id ) );
		$this->assertCount( 1, $pickup );
		$this->assertSame( '0', (string) $pickup[0]->get_option( 'cost' ) );
	}

	public function test_cod_enabled(): void {
		$this->assertSame( 'yes', get_option( 'woocommerce_cod_settings' )['enabled'] );
	}

	public function test_legal_pages_exist_once(): void {
		foreach ( array( 'oroi-chrisis', 'politiki-aporritou', 'politiki-cookies', 'epistrofes', 'odigos-megethon', 'epikoinonia' ) as $slug ) {
			$this->assertCount( 1, get_posts( array( 'post_type' => 'page', 'name' => $slug, 'post_status' => 'publish' ) ), $slug );
		}
		$this->assertSame( get_page_by_path( 'oroi-chrisis' )->ID, (int) get_option( 'woocommerce_terms_page_id' ) );
	}
}
