<?php
// Puts the size guide text (Greek + English) and the size tables on the size guide page (ID 14),
// in place of the [ΚΕΙΜΕΝΟ…] note. Running it again replaces its own text instead of adding more.
$returns = get_permalink( 13 );
$el = '<h2>Πώς θα βρείτε το νούμερό σας</h2>'
	. '<p>Μετρήστε το πόδι σας το απόγευμα, όταν είναι λίγο πιο φουσκωμένο, και φορώντας τις κάλτσες που φοράτε συνήθως. Σταθείτε όρθιοι με τη φτέρνα στον τοίχο και μετρήστε ως την άκρη του μεγαλύτερου δαχτύλου. Μετρήστε και τα δύο πόδια και κρατήστε το μεγαλύτερο νούμερο.</p>'
	. '<h3>Μεταξύ δύο νούμερων;</h3>'
	. '<p>Στα παπούτσια διαλέξτε το μεγαλύτερο. Στις παντόφλες, αν σας αρέσουν πιο άνετες, επίσης το μεγαλύτερο.</p>'
	. '<h3>Δεν σας έκανε;</h3>'
	. '<p>Η αλλαγή νούμερου είναι εύκολη. Δείτε τις <a href="' . esc_url( $returns ) . '">Επιστροφές &amp; αλλαγές</a> ή καλέστε μας στο κατάστημα, να σας βοηθήσουμε να διαλέξετε.</p>';
$en = '<h2>How to find your size</h2>'
	. '<p>Measure your foot in the afternoon, when it is slightly larger, wearing the socks you usually wear. Stand with your heel against a wall and measure to the tip of your longest toe. Measure both feet and go by the larger one.</p>'
	. '<h3>Between two sizes?</h3>'
	. '<p>For shoes, choose the larger size. For slippers, if you like them roomier, the larger size too.</p>'
	. '<h3>Doesn\'t fit?</h3>'
	. '<p>Changing the size is easy. See <a href="' . esc_url( $returns ) . '">Returns &amp; exchanges</a> or call us at the shop and we will help you choose.</p>';
$block = '<!-- wp:html --><div class="memphis-sg-text">'
	. '[trp_language language="el"]' . $el . '[/trp_language]'
	. '[trp_language language="en_US"]' . $en . '[/trp_language]'
	. '[memphis_size_guide part="tables"]'
	. '</div><!-- /wp:html -->';

$p = get_post( 14 );
$c = preg_replace( '#\s*<!-- wp:html --><div class="memphis-sg-text">.*?<!-- /wp:html -->#s', '', $p->post_content );
// Replace the whole block holding the [ΚΕΙΜΕΝΟ…] note, else just the note, else put it above the picture.
$c = preg_replace( '#<!-- wp:paragraph[^>]*-->\s*<p[^>]*>(?:(?!<!-- /wp:paragraph -->).)*?\[ΚΕΙΜΕΝΟ.*?<!-- /wp:paragraph -->#su', $block, $c, 1, $n );
if ( ! $n ) {
	$c = preg_replace( '#\[ΚΕΙΜΕΝΟ[^\]]*\]#u', $block, $c, 1, $n );
}
if ( ! $n ) {
	$c = preg_replace( '#(<!-- wp:image \{"id":\d+,[^}]*"className":"memphis-size-img")#', $block . "\n\n$1", $c, 1, $n );
}
if ( ! $n ) {
	$c = trim( $c ) . "\n\n" . $block;
}
wp_update_post( array( 'ID' => 14, 'post_content' => $c ) );
echo ( false !== strpos( $c, 'ΚΕΙΜΕΝΟ' ) ? "Text added, but a [ΚΕΙΜΕΝΟ…] note is still on the page\n" : "Text and tables added to the size guide page\n" );
