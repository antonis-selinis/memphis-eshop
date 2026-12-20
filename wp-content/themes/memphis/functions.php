<?php
/**
 * Memphis theme: styles and the two small shortcodes the templates use.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', static function () {
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	load_theme_textdomain( 'memphis', get_template_directory() . '/languages' );
} );

add_action( 'wp_enqueue_scripts', static function () {
	wp_enqueue_style( 'memphis', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );

/**
 * <img> for an illustration shipped with the theme (assets/images/<name>.webp).
 * Used until real photos are added in WordPress.
 */
function memphis_theme_image( string $name, string $alt, int $width, int $height, string $loading = 'lazy' ): string {
	$file = 'assets/images/' . sanitize_file_name( $name ) . '.webp';
	if ( ! file_exists( get_theme_file_path( $file ) ) ) {
		return '';
	}
	return sprintf(
		'<img src="%s" alt="%s" width="%d" height="%d" loading="%s" decoding="async">',
		esc_url( get_theme_file_uri( $file ) ),
		esc_attr( $alt ),
		$width,
		$height,
		esc_attr( $loading )
	);
}

/** [memphis_image name="hero" alt="…" width="1200" height="960" loading="eager"] */
add_shortcode( 'memphis_image', static function ( $atts ) {
	$a = shortcode_atts( array( 'name' => '', 'alt' => '', 'width' => 1200, 'height' => 800, 'loading' => 'lazy' ), $atts );
	return memphis_theme_image( $a['name'], $a['alt'], (int) $a['width'], (int) $a['height'], 'eager' === $a['loading'] ? 'eager' : 'lazy' );
} );

/** [memphis_category_tiles]: the four shop categories (men's/women's shoes and slippers) as photo tiles (category image, or a tinted box until one is set). */
add_shortcode( 'memphis_category_tiles', static function () {
	$html = '<div class="memphis-tiles">';
	foreach ( array( 'men-shoes', 'women-shoes', 'men-slippers', 'women-slippers' ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$img   = $thumb
			? wp_get_attachment_image( $thumb, 'woocommerce_thumbnail', false, array( 'alt' => '' ) )
			: memphis_theme_image( 'category-' . $slug, '', 600, 600 );
		$html .= sprintf(
			'<a class="memphis-tile" href="%s">%s<span class="memphis-tile__name">%s</span></a>',
			esc_url( get_term_link( $term ) ),
			$img,
			esc_html( $term->name )
		);
	}
	return $html . '</div>';
} );

/**
 * Size, colour and price filters, using WooCommerce's own query parameters.
 * Rendered by the server-side block <!-- wp:memphis/filters /--> in the shop templates (a Shortcode block
 * would run wpautop over the form and scatter <p> tags between the fields). [memphis_filters] still works.
 */
add_action( 'init', static function () {
	register_block_type( 'memphis/filters', array( 'render_callback' => static fn() => memphis_filters_html() ) );
} );
add_shortcode( 'memphis_filters', static fn() => memphis_filters_html() );

function memphis_filters_html(): string {
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
		return '';
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filter parameters.
	$field = static function ( string $attr, string $label ) {
		$terms = get_terms( array( 'taxonomy' => 'pa_' . $attr, 'hide_empty' => true ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return '';
		}
		$current = isset( $_GET[ 'filter_' . $attr ] ) ? sanitize_title( wp_unslash( $_GET[ 'filter_' . $attr ] ) ) : '';
		$out     = '<label class="memphis-filter"><span>' . esc_html( $label ) . '</span><select name="filter_' . esc_attr( $attr ) . '"><option value="">' . esc_html__( 'Όλα', 'memphis' ) . '</option>';
		foreach ( $terms as $t ) {
			$out .= '<option value="' . esc_attr( $t->slug ) . '"' . selected( $current, $t->slug, false ) . '>' . esc_html( $t->name ) . '</option>';
		}
		return $out . '</select></label>';
	};
	$min = isset( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : '';
	$max = isset( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : '';
	// phpcs:enable

	$active = count( array_filter( array( $_GET['filter_size'] ?? '', $_GET['filter_colour'] ?? '', $min, $max ), static fn( $v ) => '' !== $v && null !== $v ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// On phones the form is folded behind a "Filters" button (CSS-only toggle; see style.css). On desktop it is always open.
	$html  = '<div class="memphis-filters-wrap"><input type="checkbox" id="memphis-filters-toggle" class="memphis-filters-toggle">';
	$html .= '<label for="memphis-filters-toggle" class="memphis-filters-button">' . esc_html__( 'Φίλτρα', 'memphis' ) . ( $active ? ' (' . $active . ')' : '' ) . '</label>';
	$html .= '<form class="memphis-filters" method="get">';
	$html .= $field( 'size', __( 'Μέγεθος', 'memphis' ) );
	$html .= $field( 'colour', __( 'Χρώμα', 'memphis' ) );
	$html .= '<fieldset class="memphis-filter"><legend>' . esc_html__( 'Τιμή (€)', 'memphis' ) . '</legend>';
	$html .= '<label><span class="screen-reader-text">' . esc_html__( 'Από', 'memphis' ) . '</span><input type="number" min="0" name="min_price" value="' . esc_attr( $min ) . '" placeholder="' . esc_attr__( 'Από', 'memphis' ) . '"></label>';
	$html .= '<label><span class="screen-reader-text">' . esc_html__( 'Έως', 'memphis' ) . '</span><input type="number" min="0" name="max_price" value="' . esc_attr( $max ) . '" placeholder="' . esc_attr__( 'Έως', 'memphis' ) . '"></label></fieldset>';
	if ( is_search() ) {
		$html .= '<input type="hidden" name="s" value="' . esc_attr( get_search_query() ) . '"><input type="hidden" name="post_type" value="product">';
	}
	$html .= '<button type="submit" class="wp-element-button">' . esc_html__( 'Εφαρμογή', 'memphis' ) . '</button></form></div>';
	return $html;
}

/** EL | EN language switch: plain links, current language in bold. Uses TranslatePress. */
add_action( 'init', static function () {
	register_block_type( 'memphis/lang', array( 'render_callback' => static function () {
		if ( ! function_exists( 'trp_custom_language_switcher' ) ) {
			return '';
		}
		global $TRP_LANGUAGE;
		$out = '<style>.memphis-lang{display:flex;gap:6px;align-items:center;font-size:14px;letter-spacing:.04em}.memphis-lang a{text-decoration:none;color:inherit;opacity:.6}.memphis-lang a:hover{opacity:1}.memphis-lang__current{font-weight:700}.memphis-lang__sep{opacity:.35}</style>';
		$out .= '<nav class="memphis-lang" aria-label="Language" data-no-translation>';
		$i = 0;
		foreach ( trp_custom_language_switcher() as $code => $l ) {
			if ( $i++ ) {
				$out .= '<span class="memphis-lang__sep" aria-hidden="true">|</span>';
			}
			$label = strtoupper( substr( $code, 0, 2 ) );
			if ( $code === $TRP_LANGUAGE ) {
				$out .= '<span class="memphis-lang__current" aria-current="true">' . esc_html( $label ) . '</span>';
			} else {
				$out .= '<a href="' . esc_url( $l['current_page_url'] ) . '" hreflang="' . esc_attr( substr( $code, 0, 2 ) ) . '" data-no-translation>' . esc_html( $label ) . '</a>';
			}
		}
		return $out . '</nav>';
	} ) );
} );

/** Page effects: seasonal snow and reveal-on-scroll (assets/memphis-fx.js). */
add_action( 'wp_enqueue_scripts', static function () {
	$file = get_theme_file_path( 'assets/memphis-fx.js' );
	wp_enqueue_script( 'memphis-fx', get_theme_file_uri( 'assets/memphis-fx.js' ), array(), file_exists( $file ) ? (string) filemtime( $file ) : null, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

/** Local copy only: use whatever address the site is opened with (localhost, hotspot, home Wi-Fi). */
if ( 'local' === wp_get_environment_type() && ! empty( $_SERVER['HTTP_HOST'] ) ) {
	$memphis_local_host = 'http://' . preg_replace( '/[^a-zA-Z0-9.:\-]/', '', $_SERVER['HTTP_HOST'] );
	add_filter( 'option_home', static fn() => $memphis_local_host, 99 );
	add_filter( 'option_siteurl', static fn() => $memphis_local_host, 99 );
}

/**
 * memphis_full_variation_gallery: the free Variation Gallery plugin only sends a colour's first photo
 * to the page. Add the rest of the photos saved for that colour, so picking a colour swaps all of them.
 */
add_filter( 'woocommerce_available_variation', static function ( $data, $product, $variation ) {
	if ( empty( $data['variation_gallery_images'] ) || ! is_array( $data['variation_gallery_images'] ) ) {
		return $data;
	}
	$ids = get_post_meta( $variation->get_id(), 'woo_variation_gallery_images', true );
	if ( ! is_array( $ids ) || ! $ids ) {
		return $data;
	}
	$have  = array_map( static fn( $i ) => (int) ( $i['data']['image_id'] ?? 0 ), $data['variation_gallery_images'] );
	$index = count( $data['variation_gallery_images'] );
	$name  = $product->get_name();
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( ! $id || in_array( $id, $have, true ) || ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$full = wp_get_attachment_image_src( $id, 'full' );
		$img  = wp_get_attachment_image( $id, 'woocommerce_single', false, array(
			'class' => 'wp-post-image wvg-post-image', 'alt' => $name, 'data-image-index' => $index, 'data-caption' => '',
			'data-src' => $full[0], 'data-large_image' => $full[0], 'data-large_image_width' => $full[1], 'data-large_image_height' => $full[2],
		) );
		$th   = wp_get_attachment_image( $id, array( 100, 100 ), false, array( 'alt' => $name, 'data-image-index' => $index ) );
		$data['variation_gallery_images'][] = array(
			'data'             => array(
				'image_id' => $id, 'attachment_id' => $id, 'product_id' => $product->get_id(), 'product_title' => $name,
				'image_index' => $index, 'has_video' => false, 'videos' => array(), 'video_html' => '',
				'images' => array(
					'full' => $full[0], 'src' => wp_get_attachment_image_url( $id, 'woocommerce_single' ),
					'srcset' => wp_get_attachment_image_srcset( $id, 'woocommerce_single' ), 'thumbnail' => wp_get_attachment_image_url( $id, array( 100, 100 ) ),
				),
				'image_html' => $img, 'thumbnail_html' => $th,
			),
			'gallery_markup'   => '<div class="wvg-gallery-image"><div class="wvg-single-gallery-image-container">' . $img . '</div></div>',
			'thumbnail_markup' => '<div class="wvg-gallery-thumbnail-image"><div class="wvg-gallery-thumbnail-image-container">' . $th . '</div></div>',
		);
		$index++;
	}
	return $data;
}, 9999, 3 );

/** memphis/hero-slider: home page slideshow (brand illustration + newest shoes and slippers), auto-advancing. */
add_action( 'init', static function () {
	register_block_type( 'memphis/hero-slider', array( 'render_callback' => static function () {
		$slides = array();
		if ( function_exists( 'memphis_theme_image' ) ) {
			$slides[] = array( 'img' => memphis_theme_image( 'hero', 'Παντόφλες Memphis', 1200, 1200, 'eager' ), 'url' => '', 'name' => '', 'price' => '' );
		}
		if ( function_exists( 'wc_get_products' ) ) {
			foreach ( wc_get_products( array( 'limit' => 12, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'category' => array( 'shoes', 'slippers' ) ) ) as $p ) {
				if ( ! $p->get_image_id() || count( $slides ) >= 6 ) {
					continue;
				}
				$slides[] = array(
					'img'   => wp_get_attachment_image( $p->get_image_id(), 'woocommerce_single', false, array( 'alt' => $p->get_name(), 'loading' => 'lazy' ) ),
					'url'   => get_permalink( $p->get_id() ),
					'name'  => $p->get_name(),
					'price' => $p->get_price_html(),
				);
			}
		}
		if ( ! $slides ) {
			return '';
		}
		$out  = '<style>.memphis-slider{position:relative;aspect-ratio:1/1;border-radius:24px;overflow:hidden;background:#efe6da}'
			. '.memphis-slide{position:absolute;inset:0;opacity:0;transition:opacity .9s ease;display:block;color:inherit;text-decoration:none}'
			. '.memphis-slide.is-active{opacity:1;z-index:1}'
			. '.memphis-slide img{width:100%;height:100%;object-fit:cover;transform:scale(1.06);transition:transform 5s ease}'
			. '.memphis-slide.is-active img{transform:scale(1)}'
			. '.memphis-slide__cap{position:absolute;left:14px;right:14px;bottom:14px;display:flex;justify-content:space-between;align-items:center;gap:10px;background:rgba(251,247,241,.92);border-radius:14px;padding:10px 14px;font-weight:600}'
			. '.memphis-dots{position:absolute;top:14px;right:16px;z-index:2;display:flex;gap:6px}'
			. '.memphis-dot{width:9px;height:9px;border-radius:5px;border:0;padding:0;background:rgba(80,50,30,.3);cursor:pointer;transition:width .3s,background .3s}'
			. '.memphis-dot.is-active{width:22px;background:var(--wp--preset--color--accent,#b5654a)}'
			. '@media (prefers-reduced-motion:reduce){.memphis-slide,.memphis-slide img{transition:none}}</style>';
		$out .= '<div class="memphis-slider" aria-roledescription="carousel">';
		foreach ( $slides as $i => $sl ) {
			$tag  = $sl['url'] ? 'a' : 'div';
			$href = $sl['url'] ? ' href="' . esc_url( $sl['url'] ) . '"' : '';
			$out .= '<' . $tag . $href . ' class="memphis-slide' . ( 0 === $i ? ' is-active' : '' ) . '" aria-hidden="' . ( 0 === $i ? 'false' : 'true' ) . '">' . $sl['img'];
			if ( $sl['name'] ) {
				$out .= '<span class="memphis-slide__cap"><span>' . esc_html( $sl['name'] ) . '</span><span>' . wp_kses_post( $sl['price'] ) . '</span></span>';
			}
			$out .= '</' . $tag . '>';
		}
		if ( count( $slides ) > 1 ) {
			$out .= '<div class="memphis-dots">';
			foreach ( $slides as $i => $sl ) {
				$out .= '<button type="button" class="memphis-dot' . ( 0 === $i ? ' is-active' : '' ) . '" aria-label="' . esc_attr( 'Slide ' . ( $i + 1 ) ) . '"></button>';
			}
			$out .= '</div>';
		}
		$out .= '</div>';
		$out .= '<script>(function(){document.querySelectorAll(".memphis-slider").forEach(function(s){'
			. 'var sl=s.querySelectorAll(".memphis-slide"),d=s.querySelectorAll(".memphis-dot"),i=0,t=null,x0=null,'
			. 'reduce=window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches;'
			. 'function go(n){sl[i].classList.remove("is-active");sl[i].setAttribute("aria-hidden","true");if(d[i])d[i].classList.remove("is-active");'
			. 'i=(n+sl.length)%sl.length;sl[i].classList.add("is-active");sl[i].setAttribute("aria-hidden","false");if(d[i])d[i].classList.add("is-active");}'
			. 'function stop(){if(t){clearInterval(t);t=null;}}'
			. 'function play(){if(reduce||sl.length<2)return;stop();t=setInterval(function(){go(i+1);},4500);}'
			. 'd.forEach(function(b,n){b.addEventListener("click",function(e){e.preventDefault();go(n);play();});});'
			. 's.addEventListener("mouseenter",stop);s.addEventListener("mouseleave",play);'
			. 's.addEventListener("touchstart",function(e){x0=e.touches[0].clientX;stop();},{passive:true});'
			. 's.addEventListener("touchend",function(e){if(x0!==null){var dx=e.changedTouches[0].clientX-x0;if(Math.abs(dx)>40)go(i+(dx<0?1:-1));}x0=null;play();});'
			. 'document.addEventListener("visibilitychange",function(){document.hidden?stop():play();});play();});})();</script>';
		return $out;
	} ) );
} );

/**
 * memphis_en(): on the English site, translate shop texts that the checkout loads by JavaScript
 * (payment and shipping names, attribute labels, product names), using the TranslatePress dictionary.
 */
function memphis_en( $text ) {
	global $TRP_LANGUAGE, $wpdb;
	if ( ! memphis_is_en() || ! is_string( $text ) || '' === $text ) {
		return $text;
	}
	static $cache = array();
	if ( isset( $cache[ $text ] ) ) {
		return $cache[ $text ];
	}
	$fixed = array( 'Αντικαταβολή' => 'Cash on delivery', 'Μέγεθος' => 'Size', 'Χρώμα' => 'Colour', 'Μπεζ' => 'Beige', 'Μπορντό' => 'Burgundy', 'Ταμπά' => 'Tan', 'Μπλε' => 'Blue', 'Μαύρο' => 'Black', 'Πράσινο' => 'Green', 'Καφέ' => 'Brown', 'Γκρι' => 'Grey',
		'Παπούτσια' => 'Shoes', 'Παντόφλες' => 'Slippers',
		'Ανδρικά παπούτσια' => "Men's shoes", 'Γυναικεία παπούτσια' => "Women's shoes",
		'Ανδρικές παντόφλες' => "Men's slippers", 'Γυναικείες παντόφλες' => "Women's slippers",
		'Test ανδρικό παπούτσι' => "Test men's shoe", 'Test γυναικείο παπούτσι' => "Test women's shoe",
		'Test ανδρική παντόφλα' => "Test men's slipper", 'Test γυναικεία παντόφλα' => "Test women's slipper",
		'Δοκιμαστικό προϊόν.' => 'Test product.' );
	$out   = $fixed[ $text ] ?? $wpdb->get_var( $wpdb->prepare( "SELECT translated FROM {$wpdb->prefix}trp_dictionary_el_en_us WHERE original = %s AND status = 2 AND translated <> '' LIMIT 1", $text ) );
	if ( ! $out && false !== strpos( $text, ' - ' ) ) {           // variation names like "Test Παπούτσι - 39"
		$parts = explode( ' - ', $text, 2 );
		$out   = memphis_en( $parts[0] ) . ' - ' . $parts[1];
	}
	return $cache[ $text ] = ( $out ?: $text );
}
add_filter( 'woocommerce_gateway_title', static fn( $t ) => memphis_en( $t ), 99 );
add_filter( 'woocommerce_attribute_label', static fn( $t ) => memphis_en( $t ), 99 );
add_filter( 'woocommerce_product_get_name', static fn( $t ) => memphis_en( $t ), 99 );
add_filter( 'woocommerce_product_variation_get_name', static fn( $t ) => memphis_en( $t ), 99 );
add_filter( 'woocommerce_package_rates', static function ( $rates ) {
	foreach ( $rates as $rate ) {
		$rate->set_label( memphis_en( $rate->get_label() ) );
	}
	return $rates;
}, 99 );

/** English site? Also true for the checkout's background (REST) requests made from an /en/ page. */
function memphis_is_en() {
	global $TRP_LANGUAGE;
	if ( is_admin() && ! wp_doing_ajax() ) {
		return false;
	}
	if ( 'en_US' === $TRP_LANGUAGE ) {
		return true;
	}
	$rest = defined( 'REST_REQUEST' ) && REST_REQUEST || false !== strpos( $_SERVER['REQUEST_URI'] ?? '', '/wp-json/' ) || wp_doing_ajax();
	$ref  = wp_parse_url( $_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH ) ?: '';
	return $rest && 0 === strpos( $ref, '/en/' );
}
add_filter( 'option_woocommerce_cod_settings', static function ( $o ) {
	if ( is_array( $o ) && ! empty( $o['title'] ) ) {
		$o['title'] = memphis_en( $o['title'] );
	}
	return $o;
}, 99 );
add_filter( 'document_title_parts', static function ( $parts ) {
	if ( ! empty( $parts['title'] ) ) {
		$parts['title'] = memphis_en( $parts['title'] );
	}
	return $parts;
}, 99 );

/** On the English site, show product category names in English everywhere (tiles, titles, breadcrumbs). */
add_filter( 'get_product_cat', static function ( $term ) {
	if ( $term instanceof WP_Term && function_exists( 'memphis_is_en' ) && memphis_is_en() ) {
		$term->name = memphis_en( $term->name );
	}
	return $term;
}, 99 );

/** English site: menu labels in English (uses memphis_en, e.g. "Ανδρικά παπούτσια" -> "Men's shoes"). */
add_filter( 'render_block_core/navigation-link', static function ( $html, $block ) {
	$label = $block['attrs']['label'] ?? '';
	if ( $label && function_exists( 'memphis_is_en' ) && memphis_is_en() ) {
		$en = memphis_en( $label );
		if ( $en !== $label ) {
			$html = str_replace( '>' . esc_html( $label ) . '<', '>' . esc_html( $en ) . '<', $html );
		}
	}
	return $html;
}, 10, 2 );

/** memphis_qty_buttons: − / + buttons around the quantity box on product pages. */
add_action( 'wp_footer', static function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	?>
	<style>
	.memphis-qty{display:inline-flex;align-items:center;border:1px solid var(--wp--preset--color--tint,#e6dccf);border-radius:999px;overflow:hidden;background:#fff}
	.memphis-qty input.qty{width:3em;text-align:center;border:0;background:transparent;font-size:16px;padding:8px 0;-moz-appearance:textfield}
	.memphis-qty input.qty::-webkit-outer-spin-button,.memphis-qty input.qty::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
	.memphis-qty button{width:40px;height:40px;border:0;background:transparent;font-size:20px;line-height:1;cursor:pointer;color:inherit}
	.memphis-qty button:hover{background:var(--wp--preset--color--tint,#f1e8dc)}
	.memphis-qty button:disabled{opacity:.3;cursor:default}
	</style>
	<script>
	(function () {
		function setup(q) {
			if (q.dataset.memphisQty) return;
			var input = q.querySelector('input.qty');
			if (!input || input.type === 'hidden') return;
			q.dataset.memphisQty = '1';
			q.classList.add('memphis-qty');
			var minus = document.createElement('button'), plus = document.createElement('button');
			minus.type = plus.type = 'button';
			minus.textContent = '−'; plus.textContent = '+';
			minus.setAttribute('aria-label', 'Λιγότερα'); plus.setAttribute('aria-label', 'Περισσότερα');
			input.parentNode.insertBefore(minus, input);
			input.parentNode.insertBefore(plus, input.nextSibling);
			function limits() {
				var min = parseFloat(input.min) || 1, max = parseFloat(input.max), step = parseFloat(input.step) || 1;
				return { min: min, max: isNaN(max) || max <= 0 ? Infinity : max, step: step };
			}
			function refresh() {
				var l = limits(), v = parseFloat(input.value) || l.min;
				minus.disabled = v <= l.min; plus.disabled = v >= l.max;
			}
			function change(dir) {
				var l = limits(), v = parseFloat(input.value) || l.min;
				v = Math.min(l.max, Math.max(l.min, v + dir * l.step));
				input.value = v;
				input.dispatchEvent(new Event('change', { bubbles: true }));
				if (window.jQuery) jQuery(input).trigger('change');
				refresh();
			}
			minus.addEventListener('click', function () { change(-1); });
			plus.addEventListener('click', function () { change(1); });
			input.addEventListener('input', refresh);
			input.addEventListener('change', refresh);
			// when a size/colour is chosen, WooCommerce updates the stock limit
			if (window.jQuery) jQuery('form.variations_form').on('found_variation reset_data', function () { setTimeout(refresh, 0); });
			refresh();
		}
		function run() { document.querySelectorAll('form.cart .quantity').forEach(setup); }
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
	})();
	</script>
	<?php
} );


require_once get_theme_file_path( 'inc/carousel.php' ); // full-width home page carousel

require_once get_theme_file_path( 'inc/hours.php' ); // opening hours
require_once get_theme_file_path( 'inc/home-tiles.php' ); // home page category tiles
require_once get_theme_file_path( 'inc/seo.php' ); // labels for search engines
require_once get_theme_file_path( 'inc/size-guide.php' ); // size guide pop-up
require_once get_theme_file_path( 'inc/local-devices.php' ); // local testing from phones
require_once get_theme_file_path( 'inc/contact-form.php' ); // contact form [memphis_contact]
