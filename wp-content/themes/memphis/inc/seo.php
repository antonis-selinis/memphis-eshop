<?php
/**
 * Labels for search engines:
 *  - the shop described to Google as a shoe store in Larisa (schema.org ShoeStore), with the opening hours
 *    from Settings › Ωράριο καταστήματος and the details from Settings › Στοιχεία καταστήματος;
 *  - a description (<meta name="description">) on every page, written from its own content;
 *  - picture descriptions (alt text) for product photos that have none.
 * Steps aside if an SEO plugin (Yoast or Rank Math) is installed, so nothing is printed twice.
 */

defined( 'ABSPATH' ) || exit;

const MEMPHIS_SEO_OPTION = 'memphis_shop_info';
const MEMPHIS_SEO_DAYS   = array( 1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );

function memphis_seo_info_defaults(): array {
	return array(
		'name'        => 'Memphis',
		'street'      => '',
		'postcode'    => '',
		'phone'       => '',
		'email'       => '',
		'facebook'    => '',
		'instagram'   => '',
		'description' => array(
			'el' => 'Ανδρικά και γυναικεία παπούτσια και παντόφλες από το κατάστημα Memphis στη Λάρισα. Παράδοση σε όλη την Ελλάδα ή παραλαβή από το κατάστημα.',
			'en' => "Men's and women's shoes and slippers from the Memphis shop in Larisa. Delivery across Greece or collection from the shop.",
		),
	);
}

function memphis_seo_info(): array {
	$saved = get_option( MEMPHIS_SEO_OPTION );
	return is_array( $saved ) ? array_merge( memphis_seo_info_defaults(), $saved ) : memphis_seo_info_defaults();
}

function memphis_seo_info_from_form( array $form ): array {
	$defaults = memphis_seo_info_defaults();
	$out      = array();
	foreach ( array( 'name', 'street', 'postcode', 'phone', 'email' ) as $key ) {
		$out[ $key ] = sanitize_text_field( $form[ $key ] ?? '' );
	}
	if ( '' === $out['name'] ) {
		$out['name'] = $defaults['name'];
	}
	foreach ( array( 'facebook', 'instagram' ) as $key ) {
		$out[ $key ] = esc_url_raw( $form[ $key ] ?? '' );
	}
	$el = sanitize_text_field( $form['description_el'] ?? '' );
	$en = sanitize_text_field( $form['description_en'] ?? '' );
	$out['description'] = array(
		'el' => '' !== $el ? $el : $defaults['description']['el'],
		'en' => '' !== $en ? $en : ( '' !== $el ? '' : $defaults['description']['en'] ),
	);
	return $out;
}

/** Opening hours (day number => ['09:00–14:00', …]) as schema.org OpeningHoursSpecification, days with the same times grouped. */
function memphis_seo_hours_spec( array $hours ): array {
	$groups = array();
	for ( $n = 1; $n <= 7; $n++ ) {
		foreach ( (array) ( $hours[ $n ] ?? array() ) as $range ) {
			if ( preg_match( '/^(\d\d:\d\d)–(\d\d:\d\d)$/u', (string) $range, $m ) ) {
				$groups[ $m[1] . '-' . $m[2] ][] = MEMPHIS_SEO_DAYS[ $n ];
			}
		}
	}
	$spec = array();
	foreach ( $groups as $key => $days ) {
		list( $opens, $closes ) = explode( '-', $key );
		$spec[] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $days, 'opens' => $opens, 'closes' => $closes );
	}
	return $spec;
}

/** Plain text of at most $max characters, cut at a whole word with "…". */
function memphis_seo_description( string $text, int $max = 155 ): string {
	$text = strip_shortcodes( $text );
	$text = preg_replace( '/<[^>]*>/', ' ', $text );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	$text = preg_replace( '/\s+([,.;:!?])/u', '$1', $text );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut   = mb_substr( $text, 0, $max - 1 );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $max / 2 ) {
		$cut = mb_substr( $cut, 0, $space );
	}
	return rtrim( $cut, " ,.;:-–" ) . '…';
}

/** The shop as a schema.org ShoeStore. Empty details are left out. */
function memphis_seo_local_business( array $info, array $hours, string $url ): array {
	$address = array( '@type' => 'PostalAddress', 'addressLocality' => 'Λάρισα', 'addressCountry' => 'GR' );
	if ( '' !== ( $info['street'] ?? '' ) ) {
		$address['streetAddress'] = $info['street'];
	}
	if ( '' !== ( $info['postcode'] ?? '' ) ) {
		$address['postalCode'] = $info['postcode'];
	}
	$business = array(
		'@context' => 'https://schema.org',
		'@type'    => 'ShoeStore',
		'name'     => $info['name'] ?? 'Memphis',
		'url'      => $url,
		'address'  => $address,
	);
	if ( '' !== ( $info['phone'] ?? '' ) ) {
		$business['telephone'] = $info['phone'];
	}
	if ( '' !== ( $info['email'] ?? '' ) ) {
		$business['email'] = $info['email'];
	}
	$same = array_values( array_filter( array( $info['facebook'] ?? '', $info['instagram'] ?? '' ) ) );
	if ( $same ) {
		$business['sameAs'] = $same;
	}
	$spec = memphis_seo_hours_spec( $hours );
	if ( $spec ) {
		$business['openingHoursSpecification'] = $spec;
	}
	return $business;
}

function memphis_seo_plugin_active(): bool {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/** The description for the page being shown, or '' to print none. */
function memphis_seo_current_description(): string {
	$en   = function_exists( 'memphis_is_en' ) && memphis_is_en();
	$info = memphis_seo_info();
	if ( is_front_page() ) {
		return memphis_seo_description( ( $en && '' !== $info['description']['en'] ) ? $info['description']['en'] : $info['description']['el'] );
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return '';
		}
		$text = $product->get_short_description() ?: $product->get_description();
		return memphis_seo_description( '' !== trim( wp_strip_all_tags( $text ) ) ? $text : $product->get_name() . ' – ' . $info['name'] . ', Λάρισα.' );
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term = get_queried_object();
		$text = $term->description ?: sprintf( '%s από το κατάστημα %s στη Λάρισα. Παράδοση σε όλη την Ελλάδα ή παραλαβή από το κατάστημα.', $term->name, $info['name'] );
		return memphis_seo_description( $text );
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return memphis_seo_description( ( $en && '' !== $info['description']['en'] ) ? $info['description']['en'] : $info['description']['el'] );
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		return memphis_seo_description( $post->post_excerpt ?: $post->post_content );
	}
	return '';
}

add_action( 'wp_head', static function () {
	if ( memphis_seo_plugin_active() || is_admin() ) {
		return;
	}
	$description = memphis_seo_current_description();
	if ( '' !== $description ) {
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
	}
	if ( is_front_page() && function_exists( 'memphis_hours' ) ) {
		$business = memphis_seo_local_business( memphis_seo_info(), memphis_hours(), home_url( '/' ) );
		$business['image'] = get_theme_file_uri( 'assets/images/carousel-intro.webp' );
		echo '<script type="application/ld+json">' . wp_json_encode( $business, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	}
}, 1 );

/** Product photos with no description get the product's name. */
add_filter( 'wp_get_attachment_image_attributes', static function ( $attr, $attachment ) {
	if ( '' !== trim( (string) ( $attr['alt'] ?? '' ) ) || ! $attachment instanceof WP_Post ) {
		return $attr;
	}
	$parent = $attachment->post_parent ? get_post( $attachment->post_parent ) : null;
	if ( $parent && 'product' === $parent->post_type ) {
		$attr['alt'] = get_the_title( $parent );
	}
	return $attr;
}, 10, 2 );

/* Settings › Στοιχεία καταστήματος */
add_action( 'admin_menu', static function () {
	add_options_page( 'Στοιχεία καταστήματος', 'Στοιχεία καταστήματος', 'manage_woocommerce', 'memphis-shop-info', 'memphis_seo_admin_page' );
} );

function memphis_seo_admin_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	if ( isset( $_POST['memphis_info_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['memphis_info_nonce'] ), 'memphis_info' ) ) {
		update_option( MEMPHIS_SEO_OPTION, memphis_seo_info_from_form( isset( $_POST['info'] ) ? (array) wp_unslash( $_POST['info'] ) : array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised in memphis_seo_info_from_form().
		echo '<div class="notice notice-success"><p>Αποθηκεύτηκε.</p></div>';
	}
	$i   = memphis_seo_info();
	$row = static fn( string $label, string $key, string $placeholder = '' ): string => sprintf(
		'<tr><th scope="row"><label for="mi-%2$s">%1$s</label></th><td><input type="text" id="mi-%2$s" name="info[%2$s]" value="%3$s" class="regular-text" placeholder="%4$s"></td></tr>',
		esc_html( $label ), esc_attr( $key ), esc_attr( $i[ $key ] ?? '' ), esc_attr( $placeholder )
	);
	echo '<div class="wrap"><h1>Στοιχεία καταστήματος</h1><p>Τα στοιχεία αυτά δίνονται στη Google ώστε το κατάστημα να εμφανίζεται σωστά στις τοπικές αναζητήσεις και στους Χάρτες. Το ωράριο έρχεται από τη σελίδα <a href="' . esc_url( admin_url( 'options-general.php?page=memphis-hours' ) ) . '">Ωράριο καταστήματος</a>.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'memphis_info', 'memphis_info_nonce' );
	echo '<table class="form-table" role="presentation">';
	echo $row( 'Όνομα καταστήματος', 'name' ) . $row( 'Οδός και αριθμός', 'street', 'π.χ. Κύπρου 10' ) . $row( 'Ταχυδρομικός κώδικας', 'postcode', 'π.χ. 41222' ) . $row( 'Τηλέφωνο', 'phone', 'π.χ. +30 2410 123456' ) . $row( 'Email', 'email' ) . $row( 'Facebook', 'facebook', 'https://facebook.com/…' ) . $row( 'Instagram', 'instagram', 'https://instagram.com/…' ); // phpcs:ignore WordPress.Security.EscapeOutput
	printf(
		'<tr><th scope="row">Περιγραφή αρχικής σελίδας<p class="description">Το κείμενο κάτω από τον τίτλο στα αποτελέσματα της Google, έως ~155 χαρακτήρες.</p></th><td><p><strong>ΕΛ</strong><br><textarea name="info[description_el]" rows="3" class="large-text">%s</textarea></p><p><strong>EN</strong><br><textarea name="info[description_en]" rows="3" class="large-text">%s</textarea></p></td></tr>',
		esc_textarea( $i['description']['el'] ), esc_textarea( $i['description']['en'] )
	);
	echo '</table>';
	submit_button( 'Αποθήκευση' );
	echo '</form></div>';
}
