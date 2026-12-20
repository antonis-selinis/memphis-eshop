<?php
/**
 * Shop opening hours, in Greek and English. Edit them in wp-admin: Settings › Ωράριο καταστήματος.
 * Until they are saved there, memphis_hours_defaults() below is used.
 * [memphis_hours]         one row per day, today highlighted (contact page)
 * [memphis_hours compact] days with the same hours grouped together (home page)
 */

defined( 'ABSPATH' ) || exit;

const MEMPHIS_HOURS_OPTION = 'memphis_opening_hours';
const MEMPHIS_HOURS_DAYS    = array( 1 => 'Δευτέρα', 'Τρίτη', 'Τετάρτη', 'Πέμπτη', 'Παρασκευή', 'Σάββατο', 'Κυριακή' );

/** The hours used until someone saves them in Settings › Ωράριο καταστήματος. */
function memphis_hours_defaults(): array {
	$long  = array( '09:00–14:00', '17:00–21:00' );
	$short = array( '09:00–14:00' );
	return array(
		1 => $long,                  // Monday
		2 => $short,
		3 => $long,
		4 => $short,
		5 => $long,
		6 => array( '09:00–14:30' ),
		7 => array(),                // Sunday: closed
	);
}

/** Day number (1 = Monday … 7 = Sunday) => list of 'HH:MM–HH:MM' ranges; an empty list means closed. */
function memphis_hours(): array {
	$saved = get_option( MEMPHIS_HOURS_OPTION );
	if ( ! is_array( $saved ) ) {
		return memphis_hours_defaults();
	}
	$hours = array();
	for ( $n = 1; $n <= 7; $n++ ) {
		$day = isset( $saved[ $n ] ) && is_array( $saved[ $n ] ) ? $saved[ $n ] : null;
		if ( null === $day ) {
			return memphis_hours_defaults();
		}
		$hours[ $n ] = array_values( array_filter( $day, static fn( $r ) => is_string( $r ) && preg_match( '/^\d\d:\d\d–\d\d:\d\d$/u', $r ) ) );
	}
	return $hours;
}

/** '09:00–14:30' => ['09:00', '14:30']; anything else => ['', '']. */
function memphis_hours_split( string $range ): array {
	return preg_match( '/^(\d\d:\d\d)–(\d\d:\d\d)$/u', $range, $m ) ? array( $m[1], $m[2] ) : array( '', '' );
}

/** '9:00' => '09:00'; '' or nonsense => ''. */
function memphis_hours_time( string $t ): string {
	return preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', trim( $t ), $m ) ? sprintf( '%02d:%s', $m[1], $m[2] ) : '';
}

/**
 * Turns the settings form into hours.
 * @param array $form day number => ['am_from','am_to','pm_from','pm_to','closed']
 * @return array [hours, list of error messages]
 */
function memphis_hours_from_form( array $form ): array {
	$hours  = array();
	$errors = array();
	for ( $n = 1; $n <= 7; $n++ ) {
		$d    = (array) ( $form[ $n ] ?? array() );
		$name = MEMPHIS_HOURS_DAYS[ $n ];
		$hours[ $n ] = array();
		if ( ! empty( $d['closed'] ) ) {
			continue;
		}
		$last_end = '';
		foreach ( array( array( 'am_from', 'am_to', 'πρωί' ), array( 'pm_from', 'pm_to', 'απόγευμα' ) ) as list( $from_key, $to_key, $label ) ) {
			$raw_from = trim( (string) ( $d[ $from_key ] ?? '' ) );
			$raw_to   = trim( (string) ( $d[ $to_key ] ?? '' ) );
			if ( '' === $raw_from && '' === $raw_to ) {
				continue;
			}
			$from = memphis_hours_time( $raw_from );
			$to   = memphis_hours_time( $raw_to );
			if ( '' === $from || '' === $to ) {
				$errors[] = "$name ($label): συμπληρώστε και τις δύο ώρες, π.χ. 09:00 και 14:00.";
				continue;
			}
			if ( $to <= $from ) {
				$errors[] = "$name ($label): η ώρα κλεισίματος πρέπει να είναι μετά το άνοιγμα.";
				continue;
			}
			if ( '' !== $last_end && $from <= $last_end ) {
				$errors[] = "$name: το απόγευμα πρέπει να ξεκινά μετά το κλείσιμο του πρωινού.";
				continue;
			}
			$hours[ $n ][] = $from . '–' . $to;
			$last_end      = $to;
		}
	}
	return array( $hours, $errors );
}

/* Settings › Ωράριο καταστήματος */
add_action( 'admin_menu', static function () {
	add_options_page( 'Ωράριο καταστήματος', 'Ωράριο καταστήματος', 'manage_woocommerce', 'memphis-hours', 'memphis_hours_admin_page' );
} );

function memphis_hours_admin_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$errors = array();
	$form   = null;
	if ( isset( $_POST['memphis_hours_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['memphis_hours_nonce'] ), 'memphis_hours' ) ) {
		$form = isset( $_POST['hours'] ) ? (array) wp_unslash( $_POST['hours'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated in memphis_hours_from_form().
		list( $hours, $errors ) = memphis_hours_from_form( $form );
		if ( $errors ) {
			echo '<div class="notice notice-error"><p><strong>Δεν αποθηκεύτηκε:</strong></p><ul style="list-style:disc;margin-left:20px">';
			foreach ( $errors as $e ) {
				echo '<li>' . esc_html( $e ) . '</li>';
			}
			echo '</ul></div>';
		} else {
			update_option( MEMPHIS_HOURS_OPTION, $hours );
			$form = null;
			echo '<div class="notice notice-success"><p>Το ωράριο αποθηκεύτηκε. Ισχύει αμέσως σε όλες τις σελίδες.</p></div>';
		}
	}

	$hours = memphis_hours();
	echo '<div class="wrap"><h1>Ωράριο καταστήματος</h1>';
	echo '<p>Οι ώρες εμφανίζονται στην αρχική σελίδα και στην Επικοινωνία, στα ελληνικά και στα αγγλικά. Αφήστε το απόγευμα κενό αν δεν ανοίγετε.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'memphis_hours', 'memphis_hours_nonce' );
	echo '<table class="widefat striped" style="max-width:760px"><thead><tr><th>Ημέρα</th><th>Πρωί</th><th>Απόγευμα</th><th>Κλειστά</th></tr></thead><tbody>';
	foreach ( MEMPHIS_HOURS_DAYS as $n => $name ) {
		if ( $form ) { // Show what was typed after an error.
			$v = array_merge( array( 'am_from' => '', 'am_to' => '', 'pm_from' => '', 'pm_to' => '', 'closed' => '' ), (array) ( $form[ $n ] ?? array() ) );
		} else {
			list( $am_from, $am_to ) = memphis_hours_split( $hours[ $n ][0] ?? '' );
			list( $pm_from, $pm_to ) = memphis_hours_split( $hours[ $n ][1] ?? '' );
			$v = compact( 'am_from', 'am_to', 'pm_from', 'pm_to' ) + array( 'closed' => $hours[ $n ] ? '' : '1' );
		}
		$input = static fn( $key ) => sprintf( '<input type="time" step="300" name="hours[%d][%s]" value="%s" aria-label="%s">', $n, $key, esc_attr( $v[ $key ] ), esc_attr( "$name $key" ) );
		printf(
			'<tr><th scope="row" style="font-weight:600">%s</th><td>%s – %s</td><td>%s – %s</td><td><label><input type="checkbox" name="hours[%d][closed]" value="1" %s> Κλειστά</label></td></tr>',
			esc_html( $name ),
			$input( 'am_from' ), $input( 'am_to' ), $input( 'pm_from' ), $input( 'pm_to' ),
			$n,
			checked( ! empty( $v['closed'] ), true, false )
		);
	}
	echo '</tbody></table>';
	submit_button( 'Αποθήκευση ωραρίου' );
	echo '</form></div>';
}

add_shortcode( 'memphis_hours', static function ( $atts ) {
	$en    = function_exists( 'memphis_is_en' ) && memphis_is_en();
	$days  = $en
		? array( 1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' )
		: array( 1 => 'Δευτέρα', 'Τρίτη', 'Τετάρτη', 'Πέμπτη', 'Παρασκευή', 'Σάββατο', 'Κυριακή' );
	$title = $en ? 'Opening hours' : 'Ωράριο';
	$shut  = $en ? 'Closed' : 'Κλειστά';
	$compact = in_array( 'compact', (array) $atts, true );

	$rows = array();
	foreach ( memphis_hours() as $n => $times ) {
		$key = $compact ? implode( '|', $times ) : $n;
		$rows[ $key ]['days'][ $n ] = $days[ $n ];
		$rows[ $key ]['times']      = $times;
	}
	$html = '';
	foreach ( $rows as $row ) {
		$cells = '';
		foreach ( $row['times'] as $time ) {
			$cells .= '<span>' . esc_html( $time ) . '</span>';
		}
		$html .= sprintf(
			'<tr data-days="%s"%s><th scope="row">%s</th><td>%s</td></tr>',
			esc_attr( implode( ' ', array_keys( $row['days'] ) ) ),
			$row['times'] ? '' : ' class="is-closed"',
			esc_html( implode( ', ', $row['days'] ) ),
			$cells ?: esc_html( $shut )
		);
	}
	// The weekday is worked out in the visitor's browser, in Greek time, so a cached page stays right.
	$today = $compact ? '' : '<script>(function(t){var d=new Date().toLocaleDateString("en-GB",{weekday:"short",timeZone:"Europe/Athens"}),r=t.querySelector("[data-days=\'"+(["Mon","Tue","Wed","Thu","Fri","Sat","Sun"].indexOf(d)+1)+"\']");if(r){r.classList.add("is-today");r.setAttribute("aria-current","date");}})(document.currentScript.previousElementSibling);</script>';

	return '<div class="memphis-hours' . ( $compact ? ' memphis-hours--compact' : '' ) . '" data-no-translation><div class="memphis-hours__card"><table><caption>' . esc_html( $title ) . '</caption><tbody>' . $html . '</tbody></table>' . $today . '</div></div>';
} );

add_action( 'wp_enqueue_scripts', static function () {
	wp_add_inline_style( 'memphis', '
.memphis-hours{margin-block:24px}
.memphis-hours__card{box-sizing:border-box;max-width:480px;padding:22px 12px 12px;background:var(--wp--preset--color--surface);border-radius:22px}
.memphis-hours table{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums}
.memphis-hours caption{padding:0 14px 10px;text-align:left;font-family:var(--wp--preset--font-family--heading);font-size:22px;font-weight:600;color:var(--wp--preset--color--text)}
.memphis-hours th,.memphis-hours td{padding:10px 14px;border:0;text-align:left;vertical-align:top;line-height:1.4}
.memphis-hours th{font-weight:500}
.memphis-hours td{text-align:right;color:var(--wp--preset--color--muted)}
.memphis-hours td span{display:inline-block;white-space:nowrap}
.memphis-hours td span+span{margin-left:16px}
.memphis-hours tr+tr>*{border-top:1px solid var(--wp--preset--color--tint)}
.memphis-hours .is-closed>*{color:var(--wp--preset--color--muted);font-style:italic}
.memphis-hours .is-today>*{background:var(--wp--preset--color--accent);color:#fff;font-weight:600;border-color:transparent}
.memphis-hours .is-today+tr>*{border-color:transparent}
.memphis-hours .is-today th{border-radius:12px 0 0 12px}.memphis-hours .is-today td{border-radius:0 12px 12px 0}
.memphis-hours--compact{margin-block:20px 0}
.memphis-hours--compact .memphis-hours__card{padding:0;background:none;border-radius:0}
.memphis-hours--compact caption{padding:0 0 6px;font-size:18px}
.memphis-hours--compact th,.memphis-hours--compact td{padding:9px 0;font-size:16px}
.memphis-hours--compact th{padding-right:16px}
@media (max-width:520px){.memphis-hours td span+span{display:block;margin-left:0}}
' );
}, 20 );
