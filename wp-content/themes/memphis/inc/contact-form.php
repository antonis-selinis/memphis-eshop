<?php
/**
 * Contact form: [memphis_contact]. Name, e-mail, phone, reason (dropdown), order number (for order
 * and return questions), message and privacy consent. Sends an e-mail to the shop with Reply-To set
 * to the customer. Spam guards: a hidden field bots fill in, a minimum fill-in time, and a limit of
 * 5 messages per hour per visitor.
 */
defined( 'ABSPATH' ) || exit;

function memphis_cf_reasons(): array {
	return array(
		'product' => array( 'el' => 'Ερώτηση για προϊόν', 'en' => 'Question about a product' ),
		'size'    => array( 'el' => 'Νούμερο & μέγεθος', 'en' => 'Size & fit' ),
		'order'   => array( 'el' => 'Η παραγγελία μου / αποστολή', 'en' => 'My order / delivery' ),
		'return'  => array( 'el' => 'Επιστροφή ή αλλαγή', 'en' => 'Return or exchange' ),
		'stock'   => array( 'el' => 'Διαθεσιμότητα στο κατάστημα', 'en' => 'Availability in the shop' ),
		'b2b'     => array( 'el' => 'Χονδρική / συνεργασία', 'en' => 'Wholesale / partnership' ),
		'other'   => array( 'el' => 'Κάτι άλλο', 'en' => 'Something else' ),
	);
}

/** Cleans the posted form; returns ['data' => …, 'errors' => [field => [el, en]]]. */
function memphis_cf_validate( array $p ): array {
	$one = static fn( $s ) => trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $s ) );
	$d   = array(
		'name'    => $one( sanitize_text_field( $p['cf_name'] ?? '' ) ),
		'email'   => $one( sanitize_email( $p['cf_email'] ?? '' ) ),
		'phone'   => $one( sanitize_text_field( $p['cf_phone'] ?? '' ) ),
		'reason'  => (string) ( $p['cf_reason'] ?? '' ),
		'order'   => preg_replace( '/\D+/', '', (string) ( $p['cf_order'] ?? '' ) ),
		'message' => sanitize_textarea_field( $p['cf_message'] ?? '' ),
	);
	$e = array();
	if ( '' === $d['name'] ) {
		$e['cf_name'] = array( 'Γράψτε το όνομά σας.', 'Please enter your name.' );
	}
	if ( ! is_email( $d['email'] ) ) {
		$e['cf_email'] = array( 'Γράψτε ένα σωστό email.', 'Please enter a valid e-mail.' );
	}
	if ( ! isset( memphis_cf_reasons()[ $d['reason'] ] ) ) {
		$e['cf_reason'] = array( 'Διαλέξτε τον λόγο επικοινωνίας.', 'Please choose what it is about.' );
	}
	if ( mb_strlen( $d['message'] ) < 10 ) {
		$e['cf_message'] = array( 'Γράψτε λίγα λόγια για το μήνυμά σας.', 'Please write a few words.' );
	}
	if ( empty( $p['cf_consent'] ) ) {
		$e['cf_consent'] = array( 'Χρειάζεται η συγκατάθεσή σας για να απαντήσουμε.', 'We need your consent to reply.' );
	}
	if ( ! in_array( $d['reason'], array( 'order', 'return' ), true ) ) {
		$d['order'] = '';
	}
	return array( 'data' => $d, 'errors' => $e );
}

/** The e-mail the shop receives. */
function memphis_cf_mail( array $d ): array {
	$reason = memphis_cf_reasons()[ $d['reason'] ]['el'] ?? $d['reason'];
	$lines  = array(
		'Λόγος: ' . $reason,
		'Όνομα: ' . $d['name'],
		'Email: ' . $d['email'],
	);
	if ( '' !== $d['phone'] ) {
		$lines[] = 'Τηλέφωνο: ' . $d['phone'];
	}
	if ( '' !== $d['order'] ) {
		$lines[] = 'Παραγγελία: #' . $d['order'];
	}
	return array(
		'subject' => '[Memphis] ' . $reason . ' — ' . $d['name'],
		'body'    => implode( "\n", $lines ) . "\n\n" . $d['message'] . "\n",
		'headers' => array( 'Reply-To: ' . $d['name'] . ' <' . $d['email'] . '>' ),
	);
}

function memphis_cf_shop_email(): string {
	$info = get_option( 'memphis_shop_info', array() );
	$to   = is_array( $info ) ? (string) ( $info['email'] ?? '' ) : '';
	return is_email( $to ) ? $to : (string) get_option( 'admin_email' );
}

add_shortcode( 'memphis_contact', static function () {
	$en  = function_exists( 'memphis_is_en' ) && memphis_is_en();
	$t   = static fn( $el, $eng ) => esc_html( $en ? $eng : $el );
	$res = array( 'data' => array(), 'errors' => array() );
	$msg = '';

	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['memphis_cf'] ) ) {
		$post = wp_unslash( $_POST );
		$ip   = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$sent = (int) get_transient( 'memphis_cf_' . $ip );
		$bot  = ! empty( $post['cf_website'] ) || ( time() - (int) ( $post['cf_t'] ?? 0 ) ) < 3;
		if ( ! wp_verify_nonce( $post['memphis_cf'], 'memphis_cf' ) ) {
			$msg = '<p class="mcf-alert is-error">' . $t( 'Η σελίδα έληξε. Δοκιμάστε ξανά.', 'The page expired. Please try again.' ) . '</p>';
		} elseif ( $sent >= 5 ) {
			$msg = '<p class="mcf-alert is-error">' . $t( 'Έχετε στείλει πολλά μηνύματα. Δοκιμάστε ξανά σε λίγο ή καλέστε μας.', 'You have sent several messages. Please try again later or call us.' ) . '</p>';
		} else {
			$res = memphis_cf_validate( $post );
			if ( ! $res['errors'] ) {
				$mail = memphis_cf_mail( $res['data'] );
				$ok   = $bot || wp_mail( memphis_cf_shop_email(), $mail['subject'], $mail['body'], $mail['headers'] );
				if ( $ok ) {
					set_transient( 'memphis_cf_' . $ip, $sent + 1, HOUR_IN_SECONDS );
					return '<div class="mcf" data-no-translation><p class="mcf-alert is-ok">'
						. $t( 'Ευχαριστούμε! Λάβαμε το μήνυμά σας και θα σας απαντήσουμε σύντομα.', 'Thank you! We received your message and will reply soon.' )
						. '</p></div>';
				}
				$msg = '<p class="mcf-alert is-error">' . $t( 'Το μήνυμα δεν στάλθηκε. Δοκιμάστε ξανά ή καλέστε μας.', 'The message could not be sent. Please try again or call us.' ) . '</p>';
			}
		}
	}

	$v   = static fn( $k ) => esc_attr( (string) ( wp_unslash( $_POST[ $k ] ?? '' ) ) );
	$err = static function ( $k ) use ( $res, $en ) {
		return isset( $res['errors'][ $k ] ) ? '<span class="mcf-err" id="' . esc_attr( $k ) . '-err">' . esc_html( $res['errors'][ $k ][ $en ? 1 : 0 ] ) . '</span>' : '';
	};
	$inv = static fn( $k ) => isset( $res['errors'][ $k ] ) ? ' aria-invalid="true" aria-describedby="' . esc_attr( $k ) . '-err"' : '';
	$cur = (string) ( $_POST['cf_reason'] ?? ( $_GET['reason'] ?? '' ) );
	$opt = '<option value="">' . $t( 'Επιλέξτε…', 'Choose…' ) . '</option>';
	foreach ( memphis_cf_reasons() as $k => $r ) {
		$opt .= '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $en ? $r['en'] : $r['el'] ) . '</option>';
	}
	$privacy = get_permalink( get_page_by_path( 'politiki-aporritou' ) ) ?: '#';

	$h  = '<style>
.mcf{max-width:640px}.mcf form{display:grid;gap:14px}.mcf .row2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:600px){.mcf .row2{grid-template-columns:1fr}}
.mcf label{display:grid;gap:6px;font-weight:600;font-size:.95rem}.mcf small{font-weight:400;color:var(--wp--preset--color--muted)}
.mcf input,.mcf select,.mcf textarea{font:inherit;padding:12px 14px;border:1px solid var(--wp--preset--color--tint,#e5d8c6);border-radius:12px;background:#fff;color:inherit;width:100%;box-sizing:border-box}
.mcf input:focus,.mcf select:focus,.mcf textarea:focus{outline:2px solid var(--wp--preset--color--accent,#9A4424);outline-offset:1px}
.mcf [aria-invalid="true"]{border-color:#B23B14}.mcf-err{color:#8A2E12;font-weight:500;font-size:.9rem}
.mcf .consent{display:flex;gap:10px;align-items:flex-start;font-weight:400}.mcf .consent input{width:auto;margin-top:4px}
.mcf button{justify-self:start;background:var(--wp--preset--color--accent,#9A4424);color:#fff;border:0;border-radius:999px;padding:13px 28px;font:inherit;font-weight:600;cursor:pointer}
.mcf-alert{padding:12px 16px;border-radius:12px;font-weight:600}.mcf-alert.is-ok{background:#EAF3E6;color:#2E5A1F}.mcf-alert.is-error{background:#FBEDE7;color:#8A2E12}
.mcf .hp{position:absolute;left:-9999px}.mcf .order[hidden]{display:none}
</style>';
	$h .= '<div class="mcf" data-no-translation>' . $msg . '<form method="post" novalidate>';
	$h .= wp_nonce_field( 'memphis_cf', 'memphis_cf', false, false ) . '<input type="hidden" name="cf_t" value="' . esc_attr( (string) time() ) . '">';
	$h .= '<label class="hp" aria-hidden="true">Website<input name="cf_website" tabindex="-1" autocomplete="off"></label>';
	$h .= '<label>' . $t( 'Λόγος επικοινωνίας', 'What is it about?' ) . '<select name="cf_reason" required' . $inv( 'cf_reason' ) . '>' . $opt . '</select>' . $err( 'cf_reason' ) . '</label>';
	$h .= '<div class="row2"><label>' . $t( 'Όνομα', 'Name' ) . '<input name="cf_name" autocomplete="name" required value="' . $v( 'cf_name' ) . '"' . $inv( 'cf_name' ) . '>' . $err( 'cf_name' ) . '</label>';
	$h .= '<label>Email<input type="email" name="cf_email" autocomplete="email" required value="' . $v( 'cf_email' ) . '"' . $inv( 'cf_email' ) . '>' . $err( 'cf_email' ) . '</label></div>';
	$h .= '<div class="row2"><label>' . $t( 'Τηλέφωνο', 'Phone' ) . ' <small>' . $t( '(προαιρετικό)', '(optional)' ) . '</small><input type="tel" name="cf_phone" autocomplete="tel" value="' . $v( 'cf_phone' ) . '"></label>';
	$h .= '<label class="order">' . $t( 'Αριθμός παραγγελίας', 'Order number' ) . ' <small>' . $t( '(αν έχετε)', '(if you have one)' ) . '</small><input name="cf_order" inputmode="numeric" value="' . $v( 'cf_order' ) . '"></label></div>';
	$h .= '<label>' . $t( 'Μήνυμα', 'Message' ) . '<textarea name="cf_message" rows="6" required' . $inv( 'cf_message' ) . '>' . esc_textarea( (string) wp_unslash( $_POST['cf_message'] ?? '' ) ) . '</textarea>' . $err( 'cf_message' ) . '</label>';
	$h .= '<label class="consent"><input type="checkbox" name="cf_consent" value="1"' . checked( ! empty( $_POST['cf_consent'] ), true, false ) . $inv( 'cf_consent' ) . '><span>'
		. ( $en ? 'I agree that Memphis keeps my details to reply to me, as described in the <a href="' . esc_url( $privacy ) . '">privacy policy</a>.'
			: 'Συμφωνώ να κρατήσει η Memphis τα στοιχεία μου για να μου απαντήσει, όπως περιγράφει η <a href="' . esc_url( $privacy ) . '">πολιτική απορρήτου</a>.' )
		. '</span></label>' . $err( 'cf_consent' );
	$h .= '<button type="submit">' . $t( 'Αποστολή', 'Send' ) . '</button></form></div>';
	// Order number only for order / return questions.
	$h .= '<script>(function(){var f=document.currentScript.previousElementSibling.querySelector("form"),s=f.cf_reason,o=f.querySelector(".order");function u(){o.hidden=!(s.value==="order"||s.value==="return")}s.addEventListener("change",u);u();})();</script>';
	return $h;
} );
