<?php
/**
 * memphis/wide-carousel: full-width home page carousel.
 * First slide: the shop's headline. Then any slides added in wp-admin (Αρχική σελίδα), then the newest
 * published shoes and slippers with a photo, up to 8, so new products join by themselves and drafts stay hidden.
 * Texts, pictures and links are edited in wp-admin › Αρχική σελίδα, in Greek and English.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
	register_block_type( 'memphis/wide-carousel', array( 'render_callback' => 'memphis_wide_carousel' ) );
} );

add_action( 'wp_enqueue_scripts', static function () {
	if ( ! is_front_page() ) {
		return;
	}
	foreach ( array( 'css', 'js' ) as $ext ) {
		$file = "assets/carousel.$ext";
		$args = array( 'memphis-carousel', get_theme_file_uri( $file ), array(), (string) filemtime( get_theme_file_path( $file ) ) );
		'css' === $ext ? wp_enqueue_style( ...$args ) : wp_enqueue_script( ...array( ...$args, array( 'strategy' => 'defer' ) ) );
	}
} );


/* ---------- Editable in wp-admin: Αρχική σελίδα › Καρουζέλ ---------- */

const MEMPHIS_CAROUSEL_OPTION = 'memphis_carousel';
const MEMPHIS_CAROUSEL_MAX    = 8;

/** Today's carousel, used until something is saved in wp-admin. */
function memphis_carousel_defaults(): array {
	return array(
		'intro'    => array(
			'eyebrow' => array( 'el' => 'Από το κατάστημά μας στη Λάρισα', 'en' => 'From our shop in Larisa' ),
			'title'   => array( 'el' => 'Άνεση σε κάθε βήμα', 'en' => 'Comfort in every step' ),
			'lead'    => array( 'el' => 'Ανδρικά και γυναικεία παπούτσια και παντόφλες, για μέσα και έξω από το σπίτι.', 'en' => "Men's and women's shoes and slippers, for inside and outside the home." ),
			'image'   => 0, // 0 = the picture that ships with the theme
			'link'    => '',
		),
		'slides'   => array(),
		'products' => true,
	);
}

function memphis_carousel_settings(): array {
	$saved = get_option( MEMPHIS_CAROUSEL_OPTION );
	return is_array( $saved ) && isset( $saved['intro'], $saved['slides'] ) ? $saved : memphis_carousel_defaults();
}

/** The Greek or English version of a text; an empty English box falls back to the Greek. */
function memphis_carousel_text( array $pair, bool $en ): string {
	return ( $en && '' !== ( $pair['en'] ?? '' ) ) ? $pair['en'] : ( $pair['el'] ?? '' );
}

/** Turns the wp-admin form into settings. Slides without a picture are dropped; at most 8 are kept. */
function memphis_carousel_from_form( array $form ): array {
	$defaults = memphis_carousel_defaults();
	$pair     = static fn( array $src, string $key ): array => array(
		'el' => sanitize_text_field( $src[ $key . '_el' ] ?? '' ),
		'en' => sanitize_text_field( $src[ $key . '_en' ] ?? '' ),
	);

	$in    = (array) ( $form['intro'] ?? array() );
	$intro = array(
		'image' => absint( $in['image'] ?? 0 ),
		'link'  => esc_url_raw( $in['link'] ?? '' ),
	);
	foreach ( array( 'eyebrow', 'title', 'lead' ) as $key ) {
		$p = $pair( $in, $key );
		// An empty box keeps today's wording rather than leaving a blank headline.
		$intro[ $key ] = array(
			'el' => '' !== $p['el'] ? $p['el'] : $defaults['intro'][ $key ]['el'],
			'en' => '' !== $p['en'] ? $p['en'] : ( '' !== $p['el'] ? '' : $defaults['intro'][ $key ]['en'] ),
		);
	}

	$slides = array();
	foreach ( array_values( (array) ( $form['slides'] ?? array() ) ) as $raw ) {
		$raw   = (array) $raw;
		$image = absint( $raw['image'] ?? 0 );
		if ( ! $image ) {
			continue;
		}
		$slides[] = array(
			'image'   => $image,
			'link'    => esc_url_raw( $raw['link'] ?? '' ),
			'eyebrow' => $pair( $raw, 'eyebrow' ),
			'title'   => $pair( $raw, 'title' ),
			'button'  => $pair( $raw, 'button' ),
		);
		if ( count( $slides ) >= MEMPHIS_CAROUSEL_MAX ) {
			break;
		}
	}

	return array(
		'intro'    => array( 'eyebrow' => $intro['eyebrow'], 'title' => $intro['title'], 'lead' => $intro['lead'], 'image' => $intro['image'], 'link' => $intro['link'] ),
		'slides'   => $slides,
		'products' => ! empty( $form['products'] ),
	);
}

add_action( 'admin_menu', static function () {
	add_menu_page( 'Αρχική σελίδα', 'Αρχική σελίδα', 'manage_woocommerce', 'memphis-carousel', 'memphis_carousel_admin_page', 'dashicons-images-alt2', 56 );
} );

add_action( 'admin_enqueue_scripts', static function ( $hook ) {
	if ( 'toplevel_page_memphis-carousel' === $hook ) {
		wp_enqueue_media();
	}
} );

function memphis_carousel_admin_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	if ( isset( $_POST['memphis_carousel_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['memphis_carousel_nonce'] ), 'memphis_carousel' ) ) {
		$form = isset( $_POST['carousel'] ) ? (array) wp_unslash( $_POST['carousel'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised in memphis_carousel_from_form().
		update_option( MEMPHIS_CAROUSEL_OPTION, memphis_carousel_from_form( $form ) );
		if ( function_exists( 'memphis_tiles_save' ) ) {
			memphis_tiles_save( isset( $_POST['tiles'] ) ? (array) wp_unslash( $_POST['tiles'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised in memphis_tiles_from_form().
		}
		echo '<div class="notice notice-success"><p>Αποθηκεύτηκε. Η αρχική σελίδα έχει ήδη αλλάξει.</p></div>';
	}
	$c = memphis_carousel_settings();

	$pair_row = static function ( string $label, string $name, array $pair, bool $long = false ): string {
		$field = static fn( $lang, $value ) => $long
			? sprintf( '<textarea name="%s_%s" rows="2" class="large-text">%s</textarea>', esc_attr( $name ), $lang, esc_textarea( $value ) )
			: sprintf( '<input type="text" name="%s_%s" value="%s" class="regular-text">', esc_attr( $name ), $lang, esc_attr( $value ) );
		return sprintf(
			'<tr><th scope="row">%s</th><td><span class="mc-lang">ΕΛ</span>%s</td><td><span class="mc-lang">EN</span>%s</td></tr>',
			esc_html( $label ), $field( 'el', $pair['el'] ?? '' ), $field( 'en', $pair['en'] ?? '' )
		);
	};
	$picker = static function ( string $name, int $id ): string {
		$thumb = $id ? wp_get_attachment_image( $id, 'thumbnail' ) : '';
		return sprintf(
			'<div class="mc-picker"><input type="hidden" name="%s" value="%d"><span class="mc-thumb">%s</span> <button type="button" class="button mc-pick">Επιλογή φωτογραφίας</button> <button type="button" class="button-link mc-clear"%s>Αφαίρεση</button></div>',
			esc_attr( $name ), $id, $thumb, $id ? '' : ' hidden'
		);
	};
	$slide_box = static function ( string $i, array $s ) use ( $pair_row, $picker ): string {
		$n = "carousel[slides][$i]";
		return '<div class="mc-slide postbox"><div class="inside"><p class="mc-tools"><strong>Διαφάνεια</strong> '
			. '<button type="button" class="button mc-up" aria-label="Πάνω">↑</button> <button type="button" class="button mc-down" aria-label="Κάτω">↓</button> '
			. '<button type="button" class="button-link-delete mc-remove">Διαγραφή</button></p><table class="form-table" role="presentation">'
			. '<tr><th scope="row">Φωτογραφία</th><td colspan="2">' . $picker( "{$n}[image]", (int) ( $s['image'] ?? 0 ) ) . '</td></tr>'
			. sprintf( '<tr><th scope="row">Σύνδεσμος</th><td colspan="2"><input type="text" name="%s[link]" value="%s" class="large-text" placeholder="π.χ. /product-category/womens-slippers/ ή https://…"></td></tr>', esc_attr( $n ), esc_attr( $s['link'] ?? '' ) )
			. $pair_row( 'Μικρή γραμμή επάνω', "{$n}[eyebrow", $s['eyebrow'] ?? array() )
			. $pair_row( 'Τίτλος', "{$n}[title", $s['title'] ?? array() )
			. $pair_row( 'Κουμπί', "{$n}[button", $s['button'] ?? array() )
			. '</table></div></div>';
	};
	// Inputs named "...[title" + "_el" need the closing bracket after the language: fix them up.
	$close = static fn( string $html ): string => preg_replace( '/name="(carousel\[[^"]*?)\[(eyebrow|title|button|lead)_(el|en)"/', 'name="$1[$2_$3]"', $html );

	echo '<div class="wrap"><h1>Αρχική σελίδα</h1><p>Κάθε κείμενο έχει ελληνικό και αγγλικό πεδίο. Αν αφήσετε το αγγλικό κενό, εμφανίζεται το ελληνικό.</p>';
	echo '<style>.mc-lang{display:inline-block;min-width:26px;font-weight:600;color:#646970}.mc-thumb img{width:80px;height:80px;object-fit:cover;vertical-align:middle;border-radius:6px}.mc-slide{max-width:980px;margin-top:12px}.mc-tools{display:flex;gap:6px;align-items:center}.mc-tools strong{margin-right:auto}</style>';
	echo '<form method="post">';
	wp_nonce_field( 'memphis_carousel', 'memphis_carousel_nonce' );

	echo '<h2>Καρουζέλ: πρώτη διαφάνεια</h2><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">Φωτογραφία</th><td colspan="2">' . $picker( 'carousel[intro][image]', (int) $c['intro']['image'] ) . '<p class="description">Χωρίς φωτογραφία εμφανίζεται η εικόνα του θέματος.</p></td></tr>';
	printf( '<tr><th scope="row">Σύνδεσμος</th><td colspan="2"><input type="text" name="carousel[intro][link]" value="%s" class="large-text" placeholder="προαιρετικό"></td></tr>', esc_attr( $c['intro']['link'] ) );
	echo $close( $pair_row( 'Μικρή γραμμή επάνω', 'carousel[intro][eyebrow', $c['intro']['eyebrow'] ) . $pair_row( 'Τίτλος', 'carousel[intro][title', $c['intro']['title'] ) . $pair_row( 'Κείμενο', 'carousel[intro][lead', $c['intro']['lead'], true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</table>';

	echo '<h2>Καρουζέλ: δικές σας διαφάνειες</h2><p>Έως ' . (int) MEMPHIS_CAROUSEL_MAX . '. Εμφανίζονται μετά την πρώτη, με αυτή τη σειρά. Διαφάνεια χωρίς φωτογραφία δεν αποθηκεύεται.</p><div id="mc-slides">';
	foreach ( $c['slides'] as $i => $s ) {
		echo $close( $slide_box( (string) $i, $s ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div><p><button type="button" class="button" id="mc-add">+ Προσθήκη διαφάνειας</button></p>';
	echo '<template id="mc-template">' . $close( $slide_box( '__i__', array() ) ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput

	if ( function_exists( 'memphis_tiles_admin_html' ) ) {
		echo memphis_tiles_admin_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}
	printf( '<h2>Προϊόντα</h2><label><input type="checkbox" name="carousel[products]" value="1" %s> Μετά από τις διαφάνειες, δείξε και τα νεότερα παπούτσια και παντόφλες (έως 8)</label>', checked( $c['products'], true, false ) );
	submit_button( 'Αποθήκευση' );
	echo '</form></div>';
	?>
	<script>
	(function () {
		var list = document.getElementById('mc-slides'), tpl = document.getElementById('mc-template'), n = Date.now();
		document.getElementById('mc-add').addEventListener('click', function () {
			if (list.children.length >= <?php echo (int) MEMPHIS_CAROUSEL_MAX; ?>) { alert('Έως <?php echo (int) MEMPHIS_CAROUSEL_MAX; ?> διαφάνειες.'); return; }
			list.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, 'n' + (n++)));
		});
		document.addEventListener('click', function (e) {
			var b = e.target.closest('button'); if (!b) return;
			var slide = b.closest('.mc-slide'), picker = b.closest('.mc-picker');
			if (b.classList.contains('mc-remove')) { slide.remove(); }
			else if (b.classList.contains('mc-up') && slide.previousElementSibling) { slide.parentNode.insertBefore(slide, slide.previousElementSibling); }
			else if (b.classList.contains('mc-down') && slide.nextElementSibling) { slide.parentNode.insertBefore(slide.nextElementSibling, slide); }
			else if (b.classList.contains('mc-clear')) { picker.querySelector('input').value = 0; picker.querySelector('.mc-thumb').innerHTML = ''; b.hidden = true; }
			else if (b.classList.contains('mc-pick')) {
				var frame = wp.media({ title: 'Επιλογή φωτογραφίας', library: { type: 'image' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON(), src = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail : a).url;
					picker.querySelector('input').value = a.id;
					picker.querySelector('.mc-thumb').innerHTML = '<img src="' + src + '" alt="">';
					picker.querySelector('.mc-clear').hidden = false;
				});
				frame.open();
			}
		});
	})();
	</script>
	<?php
}

function memphis_wide_carousel(): string {
	$en = function_exists( 'memphis_is_en' ) && memphis_is_en();
	$t  = static fn( string $el, string $english ): string => esc_html( $en ? $english : $el );

	$c   = memphis_carousel_settings();
	$tx  = static fn( array $pair ): string => esc_html( memphis_carousel_text( $pair, $en ) );
	$in  = $c['intro'];
	$pic = $in['image']
		? wp_get_attachment_image( $in['image'], 'full', false, array( 'alt' => memphis_carousel_text( $in['title'], $en ), 'fetchpriority' => 'high', 'sizes' => '(max-width: 768px) 90vw, 680px' ) )
		: sprintf( '<img src="%s" alt="%s" width="1400" height="1200" fetchpriority="high">', esc_url( get_theme_file_uri( 'assets/images/carousel-intro.webp' ) ), $t( 'Παπούτσια και παντόφλες Memphis', 'Memphis shoes and slippers' ) );

	$slides = array(
		'<div class="memphis-wc__text">'
		. '<p class="memphis-wc__eyebrow">' . $tx( $in['eyebrow'] ) . '</p>'
		. '<h1 class="memphis-wc__title">' . $tx( $in['title'] ) . '</h1>'
		. '<p class="memphis-wc__lead">' . $tx( $in['lead'] ) . '</p>'
		. ( $in['link'] ? '<a class="memphis-wc__button" href="' . esc_url( $in['link'] ) . '">' . $t( 'Δείτε περισσότερα', 'See more' ) . '</a>' : '' )
		. '</div>'
		. ( $in['link']
			? '<a class="memphis-wc__photo memphis-wc__photo--intro" href="' . esc_url( $in['link'] ) . '" tabindex="-1" aria-hidden="true">' . $pic . '</a>'
			: '<div class="memphis-wc__photo memphis-wc__photo--intro">' . $pic . '</div>' ),
	);

	foreach ( $c['slides'] as $s ) {
		$title  = memphis_carousel_text( $s['title'], $en );
		$button = memphis_carousel_text( $s['button'], $en ) ?: ( $en ? 'View' : 'Δείτε' );
		$img    = wp_get_attachment_image( $s['image'], 'full', false, array( 'alt' => $s['link'] ? '' : $title, 'loading' => 'lazy', 'sizes' => '(max-width: 768px) 90vw, 680px' ) );
		$eyebrow = memphis_carousel_text( $s['eyebrow'], $en );
		$slides[] = '<div class="memphis-wc__text">'
			. ( '' !== $eyebrow ? '<p class="memphis-wc__eyebrow">' . esc_html( $eyebrow ) . '</p>' : '' )
			. ( '' !== $title ? '<p class="memphis-wc__title">' . esc_html( $title ) . '</p>' : '' )
			. ( $s['link'] ? '<a class="memphis-wc__button" href="' . esc_url( $s['link'] ) . '">' . esc_html( $button ) . '</a>' : '' )
			. '</div>'
			. ( $s['link']
				? '<a class="memphis-wc__photo" href="' . esc_url( $s['link'] ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'
				: '<div class="memphis-wc__photo">' . $img . '</div>' );
	}
	$own = count( $slides );

	$products = $c['products'] && function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 24, 'status' => 'publish', 'catalog_visibility' => 'visible', 'orderby' => 'date', 'order' => 'DESC', 'category' => array( 'shoes', 'slippers' ) ) ) : array();
	foreach ( $products as $p ) {
		if ( ! $p->get_image_id() || count( $slides ) - $own >= 8 ) {
			continue;
		}
		$label = '';
		foreach ( get_the_terms( $p->get_id(), 'product_cat' ) ?: array() as $term ) {
			if ( $term->parent ) {
				$label = function_exists( 'memphis_en' ) ? memphis_en( $term->name ) : $term->name;
			}
		}
		$colours  = class_exists( '\Memphis\ColourCount' ) ? \Memphis\ColourCount::markup_for( $p ) : '';
		$slides[] = '<div class="memphis-wc__text">'
			. ( $label ? '<p class="memphis-wc__eyebrow">' . esc_html( $label ) . '</p>' : '' )
			. '<p class="memphis-wc__title">' . esc_html( $p->get_name() ) . '</p>'
			. '<div class="memphis-wc__price">' . wp_kses_post( $p->get_price_html() ) . '</div>' . $colours
			. '<a class="memphis-wc__button" href="' . esc_url( $p->get_permalink() ) . '" aria-label="' . $t( 'Δείτε το', 'View' ) . ' ' . esc_attr( $p->get_name() ) . '">' . $t( 'Δείτε το', 'View' ) . '</a>'
			. '</div><a class="memphis-wc__photo" href="' . esc_url( $p->get_permalink() ) . '" tabindex="-1" aria-hidden="true">'
			. wp_get_attachment_image( $p->get_image_id(), 'full', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 768px) 90vw, 680px' ) )
			. '</a>';
	}

	$n    = count( $slides );
	$html = '<section class="memphis-wc alignfull" aria-roledescription="carousel" aria-label="' . $t( 'Προϊόντα Memphis', 'Memphis products' ) . '"><div class="memphis-wc__track" tabindex="0">';
	foreach ( $slides as $i => $slide ) {
		$html .= sprintf( '<div class="memphis-wc__slide" role="group" aria-roledescription="slide" aria-label="%d / %d"><div class="memphis-wc__inner">%s</div></div>', $i + 1, $n, $slide );
	}
	$html .= '</div>';
	if ( $n > 1 ) {
		$html .= '<button type="button" class="memphis-wc__arrow memphis-wc__arrow--prev" aria-label="' . $t( 'Προηγούμενο', 'Previous' ) . '"></button>'
			. '<button type="button" class="memphis-wc__arrow memphis-wc__arrow--next" aria-label="' . $t( 'Επόμενο', 'Next' ) . '"></button>'
			. '<div class="memphis-wc__bar"><button type="button" class="memphis-wc__pause" aria-pressed="false" aria-label="' . $t( 'Παύση', 'Pause' ) . '"></button>';
		for ( $i = 1; $i <= $n; $i++ ) {
			$html .= sprintf( '<button type="button" class="memphis-wc__dot" aria-label="%d / %d"></button>', $i, $n );
		}
		$html .= '</div>';
	}
	return $html . '</section>';
}
