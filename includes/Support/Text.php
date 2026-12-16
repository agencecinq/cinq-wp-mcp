<?php
/**
 * Plain text for labels and names.
 *
 * @package CinqWpMcp
 * @subpackage CinqWpMcp/Support
 */

declare( strict_types = 1 );

namespace CinqWpMcp\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the labels and names WordPress keeps for HTML into plain text.
 *
 * Field labels, layout labels and translated strings may carry entities
 * (`d&rsquo;étiquettes`, `&nbsp;:`), and WordPress stores term names escaped
 * (`Guides &amp; outils`). A client reads JSON, not HTML: it would show the
 * entities as they are, or write them back. Only labels and names go through
 * here; HTML content (post content, rich text values) keeps its markup.
 */
final class Text {

	/**
	 * Decodes the HTML entities of a label or a name.
	 *
	 * @param string $text Label or name.
	 * @return string
	 */
	public static function plain( string $text ): string {
		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
