<?php
namespace Memphis;

defined( 'ABSPATH' ) || exit;

/**
 * Which payment methods are offered for which delivery method.
 * Option `memphis_payment_rules`: array<string shipping method title, string[] gateway ids>.
 * A delivery method with no rule allows every gateway.
 */
final class PaymentRules {

	public const OPTION = 'memphis_payment_rules';

	public static function register(): void {
		add_filter( 'woocommerce_available_payment_gateways', array( self::class, 'filter_gateways' ) );
		add_action( 'admin_menu', array( self::class, 'admin_menu' ), 60 );
	}

	public static function allowed_for( string $method_title, array $rules ): ?array {
		return isset( $rules[ $method_title ] ) ? array_values( $rules[ $method_title ] ) : null;
	}

	public static function apply( array $gateways, ?string $method_title, array $rules ): array {
		if ( null === $method_title ) {
			return $gateways;
		}
		$allowed = self::allowed_for( $method_title, $rules );
		if ( null === $allowed ) {
			return $gateways;
		}
		return array_intersect_key( $gateways, array_flip( $allowed ) );
	}

	public static function filter_gateways( $gateways ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $gateways;
		}
		return self::apply( (array) $gateways, self::chosen_method_title(), (array) get_option( self::OPTION, array() ) );
	}

	private static function chosen_method_title(): ?string {
		if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart ) {
			return null;
		}
		$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
		if ( empty( $chosen[0] ) ) {
			return null;
		}
		foreach ( WC()->shipping()->get_packages() as $package ) {
			if ( isset( $package['rates'][ $chosen[0] ] ) ) {
				return $package['rates'][ $chosen[0] ]->get_label();
			}
		}
		return null;
	}

	public static function admin_menu(): void {
		add_submenu_page( 'woocommerce', __( 'Κανόνες πληρωμής', 'memphis' ), __( 'Κανόνες πληρωμής', 'memphis' ), 'manage_woocommerce', 'memphis-payment-rules', array( self::class, 'admin_page' ) );
	}

	public static function admin_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$methods  = self::shipping_titles();
		$gateways = array_filter( WC()->payment_gateways()->payment_gateways(), fn( $g ) => 'yes' === $g->enabled );

		if ( isset( $_POST['memphis_rules_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['memphis_rules_nonce'] ), 'memphis_rules' ) ) {
			$posted = isset( $_POST['rules'] ) ? (array) wp_unslash( $_POST['rules'] ) : array();
			$rules  = array();
			foreach ( $methods as $i => $title ) {
				if ( empty( $_POST['restrict'][ $i ] ) ) {
					continue; // Unrestricted: every payment method allowed.
				}
				$rules[ $title ] = array_values( array_intersect( array_keys( $gateways ), array_map( 'sanitize_key', (array) ( $posted[ $i ] ?? array() ) ) ) );
			}
			update_option( self::OPTION, $rules );
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Αποθηκεύτηκε.', 'memphis' ) . '</p></div>';
		}
		$rules = (array) get_option( self::OPTION, array() );

		echo '<div class="wrap"><h1>' . esc_html__( 'Κανόνες πληρωμής', 'memphis' ) . '</h1>';
		echo '<p>' . esc_html__( 'Για κάθε τρόπο αποστολής, επιλέξτε ποιοι τρόποι πληρωμής εμφανίζονται. Χωρίς περιορισμό εμφανίζονται όλοι.', 'memphis' ) . '</p>';
		echo '<form method="post">';
		wp_nonce_field( 'memphis_rules', 'memphis_rules_nonce' );
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Αποστολή', 'memphis' ) . '</th><th>' . esc_html__( 'Περιορισμός', 'memphis' ) . '</th>';
		foreach ( $gateways as $g ) {
			echo '<th>' . esc_html( $g->get_title() ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $methods as $i => $title ) {
			$allowed = self::allowed_for( $title, $rules );
			echo '<tr><td>' . esc_html( $title ) . '</td>';
			echo '<td><input type="checkbox" name="restrict[' . (int) $i . ']" value="1" ' . checked( null !== $allowed, true, false ) . '></td>';
			foreach ( $gateways as $id => $g ) {
				$on = null === $allowed || in_array( $id, $allowed, true );
				echo '<td><input type="checkbox" name="rules[' . (int) $i . '][]" value="' . esc_attr( $id ) . '" ' . checked( $on, true, false ) . '></td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
		submit_button();
		echo '</form></div>';
	}

	/** @return string[] titles of every shipping method in every zone */
	private static function shipping_titles(): array {
		$titles = array();
		foreach ( \WC_Shipping_Zones::get_zones() as $zone ) {
			foreach ( $zone['shipping_methods'] as $method ) {
				$titles[] = $method->get_title();
			}
		}
		return array_values( array_unique( $titles ) );
	}
}
