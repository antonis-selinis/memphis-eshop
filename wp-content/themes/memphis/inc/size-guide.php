<?php
/**
 * Size guide: a "Οδηγός μεγεθών" button on every product page that opens a pop-up with
 * size tables (one per category, the product's own one opened) and the steps to measure
 * your foot with the printable PDF. Everything is editable in wp-admin › Προϊόντα › Οδηγός μεγεθών.
 * Shortcode [memphis_size_guide] shows the same content inside a page; [memphis_size_guide part="tables"] only the tables.
 */
defined( 'ABSPATH' ) || exit;

function memphis_sg_defaults(): array {
	$women = "35 | 22.5\n36 | 23.0\n37 | 23.5\n38 | 24.5\n39 | 25.0\n40 | 25.5\n41 | 26.5\n42 | 27.0";
	$men   = "39 | 25.0\n40 | 25.5\n41 | 26.5\n42 | 27.0\n43 | 27.5\n44 | 28.5\n45 | 29.0\n46 | 29.5";
	return array(
		'intro'  => array(
			'el' => 'Δεν είστε σίγουροι για το νούμερό σας; Μετρήστε το μήκος του ποδιού σας και βρείτε το μέγεθός σας στους πίνακες. Για εύκολη μέτρηση, κατεβάστε τον εκτυπώσιμο μετρητή ποδιού.',
			'en' => 'Not sure about your size? Measure the length of your foot and find your size in the tables. For an easy measurement, download the printable foot measure.',
		),
		'pdf'    => 0,
		'tables' => array(
			'women-shoes'    => array( 'label' => array( 'el' => 'Γυναικεία παπούτσια', 'en' => "Women's shoes" ), 'rows' => $women ),
			'men-shoes'      => array( 'label' => array( 'el' => 'Ανδρικά παπούτσια', 'en' => "Men's shoes" ), 'rows' => $men ),
			'women-slippers' => array( 'label' => array( 'el' => 'Γυναικείες παντόφλες', 'en' => "Women's slippers" ), 'rows' => $women ),
			'men-slippers'   => array( 'label' => array( 'el' => 'Ανδρικές παντόφλες', 'en' => "Men's slippers" ), 'rows' => $men ),
		),
	);
}

function memphis_sg_settings(): array {
	$d = memphis_sg_defaults();
	$s = get_option( 'memphis_size_guide', array() );
	if ( ! is_array( $s ) ) {
		return $d;
	}
	$out = array(
		'intro'  => array_merge( $d['intro'], (array) ( $s['intro'] ?? array() ) ),
		'pdf'    => absint( $s['pdf'] ?? 0 ),
		'tables' => $d['tables'],
	);
	foreach ( $d['tables'] as $slug => $t ) {
		if ( isset( $s['tables'][ $slug ] ) && is_array( $s['tables'][ $slug ] ) ) {
			$out['tables'][ $slug ] = array_merge( $t, $s['tables'][ $slug ] );
		}
	}
	return $out;
}

/** "EU | cm" lines → [[size, cm], …]; a comma decimal becomes a dot, lines that aren't two numbers are skipped. */
function memphis_sg_rows( string $text ): array {
	$rows = array();
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		if ( preg_match( '/^\s*(\d+(?:[.,]\d+)?)\s*\|\s*(\d+(?:[.,]\d+)?)\s*$/', $line, $m ) ) {
			$rows[] = array( str_replace( ',', '.', $m[1] ), str_replace( ',', '.', $m[2] ) );
		}
	}
	return $rows;
}

function memphis_sg_text( array $pair, bool $en ): string {
	return ( $en && '' !== trim( (string) ( $pair['en'] ?? '' ) ) ) ? $pair['en'] : (string) ( $pair['el'] ?? '' );
}

function memphis_sg_from_form( array $p ): array {
	$d   = memphis_sg_defaults();
	$out = array(
		'intro'  => array(
			'el' => sanitize_textarea_field( $p['intro_el'] ?? '' ) ?: $d['intro']['el'],
			'en' => sanitize_textarea_field( $p['intro_en'] ?? '' ),
		),
		'pdf'    => absint( $p['pdf'] ?? 0 ),
		'tables' => array(),
	);
	foreach ( $d['tables'] as $slug => $t ) {
		$in   = (array) ( $p['tables'][ $slug ] ?? array() );
		$el   = sanitize_text_field( $in['label_el'] ?? '' );
		$rows = memphis_sg_rows( sanitize_textarea_field( $in['rows'] ?? '' ) );
		$out['tables'][ $slug ] = array(
			'label' => '' === $el ? $t['label'] : array( 'el' => $el, 'en' => sanitize_text_field( $in['label_en'] ?? '' ) ),
			'rows'  => $rows ? implode( "\n", array_map( static fn( $r ) => $r[0] . ' | ' . $r[1], $rows ) ) : $t['rows'],
		);
	}
	return $out;
}

/** The table to open first: the one for the product's own category, or none. */
function memphis_sg_open_slug( array $cat_slugs ): string {
	foreach ( array_keys( memphis_sg_defaults()['tables'] ) as $slug ) {
		if ( in_array( $slug, $cat_slugs, true ) ) {
			return $slug;
		}
	}
	return '';
}

/** The chosen PDF, or else the newest PDF in the Media Library called "Οδηγός μεγεθών". */
function memphis_sg_pdf_url(): string {
	$id = memphis_sg_settings()['pdf'];
	if ( ! $id ) {
		$found = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'application/pdf', 'title' => 'Οδηγός μεγεθών', 'numberposts' => 1, 'fields' => 'ids', 'post_status' => 'inherit' ) );
		$id    = $found ? (int) $found[0] : 0;
	}
	return $id ? (string) wp_get_attachment_url( $id ) : '';
}

/** The guide's content: intro, tables (accordion) and the measuring steps. */
function memphis_sg_content( string $open = '', string $part = 'all' ): string {
	$en  = function_exists( 'memphis_is_en' ) && memphis_is_en();
	$s   = memphis_sg_settings();
	$t   = static fn( $el, $eng ) => $en ? $eng : $el;
	$pdf = memphis_sg_pdf_url();
	$h   = 'tables' === $part ? '' : '<p class="msg-intro">' . nl2br( esc_html( memphis_sg_text( $s['intro'], $en ) ) ) . '</p>';
	$h  .= '<h3 class="msg-sub">' . esc_html( $t( 'Πίνακες μεγεθών', 'Size charts' ) ) . '</h3><div class="msg-tables">';
	foreach ( $s['tables'] as $slug => $table ) {
		$h .= '<details' . ( $slug === $open ? ' open' : '' ) . '><summary>' . esc_html( memphis_sg_text( $table['label'], $en ) ) . '</summary>'
			. '<table><thead><tr><th>' . esc_html( $t( 'Νούμερο (EU)', 'Size (EU)' ) ) . '</th><th>' . esc_html( $t( 'Μήκος ποδιού (cm)', 'Foot length (cm)' ) ) . '</th></tr></thead><tbody>';
		foreach ( memphis_sg_rows( $table['rows'] ) as $r ) {
			$h .= '<tr><td>' . esc_html( $r[0] ) . '</td><td>' . esc_html( $r[1] ) . '</td></tr>';
		}
		$h .= '</tbody></table></details>';
	}
	$h .= '</div>';
	if ( 'tables' === $part ) {
		return '<div class="msg-body" data-no-translation>' . $h . '</div>';
	}
	$h .= '<h3 class="msg-sub">' . esc_html( $t( 'Πώς να μετρήσετε το πόδι σας', 'How to measure your foot' ) ) . '</h3><ol class="msg-steps">';
	$h .= '<li>' . ( $pdf
		? '<a class="msg-pdf" href="' . esc_url( $pdf ) . '" download>' . esc_html( $t( 'Κατεβάστε τον μετρητή ποδιού', 'Download the foot measure' ) ) . '</a>'
		: esc_html( $t( 'Τοποθετήστε ένα χαρτί στο πάτωμα, δίπλα σε τοίχο.', 'Put a sheet of paper on the floor against a wall.' ) ) ) . '</li>';
	$h .= '<li>' . esc_html( $pdf ? $t( 'Εκτυπώστε τον σε χαρτί A4, σε πραγματικό μέγεθος (100%).', 'Print it on A4 paper at actual size (100%).' ) : $t( 'Σταθείτε πάνω του με τη φτέρνα στον τοίχο.', 'Stand on it with your heel against the wall.' ) ) . '</li>';
	$h .= '<li>' . esc_html( $pdf ? $t( 'Ελέγξτε με έναν χάρακα ότι τα εκατοστά της κλίμακας ταιριάζουν.', 'Check with a ruler that the centimetre scale matches.' ) : $t( 'Σημειώστε το σημείο όπου τελειώνει το μεγαλύτερο δάχτυλο.', 'Mark where your longest toe ends.' ) ) . '</li>';
	$h .= '<li>' . esc_html( $t( 'Μετρήστε τα εκατοστά και βρείτε το νούμερό σας στον πίνακα. Αν είστε ανάμεσα σε δύο, διαλέξτε το μεγαλύτερο.', 'Read the centimetres and find your size in the table. If you are between two, choose the larger.' ) ) . '</li></ol>';
	return '<div class="msg-body" data-no-translation>' . $h . '</div>';
}

function memphis_sg_styles(): string {
	return '<style>
.msg-open{background:none;border:0;padding:0;margin:4px 0 14px;color:var(--wp--preset--color--text);font:inherit;font-weight:600;text-decoration:underline;text-underline-offset:3px;cursor:pointer;display:inline-flex;gap:6px;align-items:center}
.msg-dialog{border:0;border-radius:14px;padding:0;max-width:560px;width:calc(100% - 32px);max-height:88vh;background:var(--wp--preset--color--white,#fff);color:var(--wp--preset--color--text);box-shadow:0 20px 60px rgba(0,0,0,.25)}
.msg-dialog::backdrop{background:rgba(40,28,22,.45)}
.msg-head{position:sticky;top:0;background:inherit;display:flex;justify-content:space-between;align-items:center;padding:18px 22px 6px}
.msg-head h2{margin:0;font-size:1.35rem;letter-spacing:.04em;text-transform:uppercase}
.msg-close{background:none;border:0;font-size:28px;line-height:1;cursor:pointer;color:inherit}
.msg-body{padding:0 22px 22px}
.msg-sub{text-align:center;font-size:1.05rem;margin:22px 0 12px}
.msg-sub:after{content:"";display:block;width:56px;height:3px;background:currentColor;margin:6px auto 0}
.msg-tables details{border:1px solid var(--wp--preset--color--line,#D9C8B2);border-top:0}
.msg-tables details:first-child{border-top:1px solid var(--wp--preset--color--line,#D9C8B2)}
.msg-tables summary{cursor:pointer;padding:12px 14px;list-style:none;display:flex;justify-content:space-between;text-transform:uppercase;letter-spacing:.02em}
.msg-tables summary::-webkit-details-marker{display:none}
.msg-tables summary:after{content:"⌄";font-size:1.3em;line-height:.8}
.msg-tables details[open] summary{font-weight:700}
.msg-tables details[open] summary:after{transform:rotate(180deg)}
.msg-tables table{width:100%;border-collapse:collapse;margin:0 0 10px}
.msg-tables th,.msg-tables td{padding:7px 14px;text-align:center;border-top:1px solid var(--wp--preset--color--line,#EADCC8)}
.msg-steps{counter-reset:s;list-style:none;padding:0;margin:0 auto;max-width:340px}
.msg-steps li{counter-increment:s;display:flex;gap:12px;align-items:center;margin:0 0 14px}
.msg-steps li:before{content:counter(s);flex:0 0 28px;height:28px;border:2px solid currentColor;border-radius:50%;display:grid;place-items:center;font-weight:700}
.msg-pdf{display:inline-block;background:var(--wp--preset--color--accent,#9A4424);color:#fff!important;text-decoration:none;font-weight:600;padding:11px 18px;border-radius:6px}
</style>';
}

/** Button + pop-up on product pages, after the price. */
add_action( 'woocommerce_single_product_summary', static function () {
	global $product;
	$en    = function_exists( 'memphis_is_en' ) && memphis_is_en();
	$slugs = $product ? wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) ) : array();
	$title = $en ? 'Size guide' : 'Οδηγός μεγεθών';
	echo memphis_sg_styles()
		. '<button type="button" class="msg-open" data-no-translation onclick="document.getElementById(\'memphis-size-guide\').showModal()">📏 ' . esc_html( $title ) . '</button>'
		. '<dialog id="memphis-size-guide" class="msg-dialog" onclick="if(event.target===this)this.close()" data-no-translation>'
		. '<div class="msg-head"><h2>' . esc_html( $title ) . '</h2><button type="button" class="msg-close" aria-label="' . esc_attr( $en ? 'Close' : 'Κλείσιμο' ) . '" onclick="this.closest(\'dialog\').close()">×</button></div>'
		. memphis_sg_content( memphis_sg_open_slug( is_array( $slugs ) ? $slugs : array() ) )
		. '</dialog>';
}, 25 );

add_shortcode( 'memphis_size_guide', static fn( $a = array() ) => memphis_sg_styles() . memphis_sg_content( '', is_array( $a ) && ( $a['part'] ?? '' ) === 'tables' ? 'tables' : 'all' ) );

/* ---------- wp-admin › Προϊόντα › Οδηγός μεγεθών ---------- */
add_action( 'admin_menu', static function () {
	add_submenu_page( 'edit.php?post_type=product', 'Οδηγός μεγεθών', 'Οδηγός μεγεθών', 'manage_woocommerce', 'memphis-size-guide', 'memphis_sg_admin_page' );
} );

function memphis_sg_admin_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && check_admin_referer( 'memphis_sg_save' ) ) {
		update_option( 'memphis_size_guide', memphis_sg_from_form( wp_unslash( $_POST ) ) );
		echo '<div class="notice notice-success"><p>Αποθηκεύτηκε.</p></div>';
	}
	$s    = memphis_sg_settings();
	$pdfs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'application/pdf', 'numberposts' => 50, 'post_status' => 'inherit' ) );
	echo '<div class="wrap"><h1>Οδηγός μεγεθών</h1><p>Το κουμπί «Οδηγός μεγεθών» εμφανίζεται σε κάθε προϊόν και ανοίγει αυτό το παράθυρο. Σε σελίδα: <code>[memphis_size_guide]</code></p><form method="post">';
	wp_nonce_field( 'memphis_sg_save' );
	echo '<h2>Εισαγωγή</h2><p><label>Ελληνικά<br><textarea name="intro_el" rows="3" class="large-text">' . esc_textarea( $s['intro']['el'] ) . '</textarea></label></p>'
		. '<p><label>English<br><textarea name="intro_en" rows="3" class="large-text">' . esc_textarea( $s['intro']['en'] ) . '</textarea></label></p>';
	echo '<h2>PDF μετρητή ποδιού</h2><p><select name="pdf"><option value="0">Αυτόματα (το νεότερο PDF «Οδηγός μεγεθών»)</option>';
	foreach ( $pdfs as $p ) {
		echo '<option value="' . (int) $p->ID . '"' . selected( $s['pdf'], $p->ID, false ) . '>' . esc_html( $p->post_title . ' (#' . $p->ID . ')' ) . '</option>';
	}
	echo '</select> <span class="description">Νέο PDF: ανεβάστε το στα Πολυμέσα και διαλέξτε το εδώ.</span></p>';
	echo '<h2>Πίνακες μεγεθών</h2><p class="description">Μία γραμμή ανά νούμερο: <code>νούμερο | εκατοστά</code>, π.χ. <code>40 | 25.5</code></p><table class="form-table">';
	foreach ( $s['tables'] as $slug => $t ) {
		echo '<tr><th>' . esc_html( $t['label']['el'] ) . '</th><td>'
			. '<p><input name="tables[' . esc_attr( $slug ) . '][label_el]" value="' . esc_attr( $t['label']['el'] ) . '" placeholder="Τίτλος (ΕΛ)"> '
			. '<input name="tables[' . esc_attr( $slug ) . '][label_en]" value="' . esc_attr( $t['label']['en'] ) . '" placeholder="Title (EN)"></p>'
			. '<textarea name="tables[' . esc_attr( $slug ) . '][rows]" rows="9" cols="24" style="font-family:monospace">' . esc_textarea( $t['rows'] ) . '</textarea></td></tr>';
	}
	echo '</table>';
	submit_button( 'Αποθήκευση' );
	echo '</form></div>';
}
