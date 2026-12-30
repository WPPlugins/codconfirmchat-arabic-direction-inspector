<?php
/**
 * The checks.
 *
 * @package Codconfirmchat_RTL_Doctor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads a page's markup and reports the Arabic and right-to-left defects that
 * show up on real sites: text that reorders, digits in the wrong script,
 * Latin islands inside Arabic sentences, and containers forced to LTR.
 */
class Codrtldoc_Scanner {

	/**
	 * Bidi isolate characters that keep a run of text in its own direction.
	 */
	const ISOLATES = array( "\u{2066}", "\u{2067}", "\u{2068}", "\u{2069}", "\u{200E}", "\u{200F}", "\u{061C}" );

	/**
	 * Check a whole document.
	 *
	 * @param string $html  Markup.
	 * @param string $where Where the markup came from, used in the report.
	 * @return array Findings, each with rule, severity, message, snippet, where.
	 */
	public static function check( $html, $where = '' ) {
		$findings = array();

		if ( '' === trim( (string) $html ) ) {
			return $findings;
		}

		$dom = self::load( $html );

		if ( null === $dom ) {
			return $findings;
		}

		$has_arabic = self::has_arabic( wp_strip_all_tags( $html ) );

		$findings = array_merge(
			$findings,
			self::check_document_direction( $dom, $has_arabic, $where ),
			self::check_text_nodes( $dom, $where ),
			self::check_ltr_containers( $dom, $has_arabic, $where ),
			self::check_numeric_inputs( $dom, $where ),
			self::check_digit_scripts( $dom, $where )
		);

		return $findings;
	}

	/**
	 * Parse the markup without touching the network.
	 *
	 * @param string $html Markup.
	 * @return DOMDocument|null
	 */
	private static function load( $html ) {
		if ( ! class_exists( 'DOMDocument' ) ) {
			return null;
		}

		$dom = new DOMDocument();

		$previous = libxml_use_internal_errors( true );
		$loaded   = $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		return $loaded ? $dom : null;
	}

	/**
	 * Whether a string holds Arabic letters.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_arabic( $text ) {
		return 1 === preg_match( '/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]/u', (string) $text );
	}

	/**
	 * The document has Arabic content but is not declared right to left.
	 *
	 * @param DOMDocument $dom        Document.
	 * @param bool        $has_arabic Whether the page holds Arabic.
	 * @param string      $where      Source.
	 * @return array
	 */
	private static function check_document_direction( DOMDocument $dom, $has_arabic, $where ) {
		$findings = array();
		$root     = $dom->getElementsByTagName( 'html' )->item( 0 );

		if ( ! $root ) {
			return $findings;
		}

		$dir = strtolower( (string) $root->getAttribute( 'dir' ) );

		if ( 'rtl' === $dir || 'ltr' === $dir ) {
			return $findings;
		}

		$findings[] = self::finding(
			'missing_dir',
			'warning',
			/* translators: %s: page address. */
			__( 'The html element has no dir attribute, so the browser guesses the direction. Set dir="rtl" on an Arabic site.', 'codconfirmchat-arabic-direction-inspector' ),
			'<html>',
			$where
		);

		return $findings;
	}

	/**
	 * Arabic text that will reorder on screen.
	 *
	 * @param DOMDocument $dom   Document.
	 * @param string      $where Source.
	 * @return array
	 */
	private static function check_text_nodes( DOMDocument $dom, $where ) {
		$findings = array();
		$xpath    = new DOMXPath( $dom );

		foreach ( $xpath->query( '//text()' ) as $node ) {
			$text = (string) $node->nodeValue;

			if ( ! self::has_arabic( $text ) ) {
				continue;
			}

			$parent = $node->parentNode;
			$tag    = $parent && $parent->nodeName ? strtolower( $parent->nodeName ) : '';

			if ( in_array( $tag, array( 'script', 'style', 'title' ), true ) ) {
				continue;
			}

			$snippet = self::snippet( $text );

			if ( self::has_latin_or_digits( $text ) && ! self::has_isolate( $text ) ) {
				$findings[] = self::finding(
					'mixed_run',
					'warning',
					__( 'Arabic text with numbers or Latin words and no bidi isolate. The run can jump to the wrong end of the sentence; wrap it in U+2066 and U+2069.', 'codconfirmchat-arabic-direction-inspector' ),
					$snippet,
					$where
				);
			}

			if ( preg_match( '/[()"\[\]<>]/', $text ) ) {
				$findings[] = self::finding(
					'ascii_brackets',
					'notice',
					__( 'Arabic text using ASCII brackets or quotes. They mirror or sit on the wrong side in RTL; use the Arabic forms or isolates.', 'codconfirmchat-arabic-direction-inspector' ),
					$snippet,
					$where
				);
			}
		}

		return $findings;
	}

	/**
	 * Whether a text run holds Latin letters or Western digits.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_latin_or_digits( $text ) {
		return 1 === preg_match( '/[A-Za-z0-9]/', (string) $text );
	}

	/**
	 * Whether a text run already carries a bidi control character.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_isolate( $text ) {
		foreach ( self::ISOLATES as $char ) {
			if ( false !== strpos( (string) $text, $char ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Containers forced to left to right on an Arabic page.
	 *
	 * @param DOMDocument $dom        Document.
	 * @param bool        $has_arabic Whether the page holds Arabic.
	 * @param string      $where      Source.
	 * @return array
	 */
	private static function check_ltr_containers( DOMDocument $dom, $has_arabic, $where ) {
		$findings = array();

		if ( ! $has_arabic ) {
			return $findings;
		}

		foreach ( $dom->getElementsByTagName( '*' ) as $element ) {
			$style = strtolower( (string) $element->getAttribute( 'style' ) );

			if ( false === strpos( $style, 'direction:ltr' ) && false === strpos( $style, 'direction: ltr' ) ) {
				continue;
			}

			$findings[] = self::finding(
				'ltr_container',
				'warning',
				__( 'A container is forced to left to right inside an Arabic page. Anything Arabic inside it will read backwards.', 'codconfirmchat-arabic-direction-inspector' ),
				self::describe( $element ),
				$where
			);
		}

		return $findings;
	}

	/**
	 * Phone and number inputs, where RTL forms mangle digits.
	 *
	 * @param DOMDocument $dom   Document.
	 * @param string      $where Source.
	 * @return array
	 */
	private static function check_numeric_inputs( DOMDocument $dom, $where ) {
		$findings = array();

		foreach ( $dom->getElementsByTagName( 'input' ) as $input ) {
			$type = strtolower( (string) $input->getAttribute( 'type' ) );

			if ( ! in_array( $type, array( 'tel', 'number' ), true ) ) {
				continue;
			}

			$dir = strtolower( (string) $input->getAttribute( 'dir' ) );

			if ( 'ltr' === $dir ) {
				continue;
			}

			$findings[] = self::finding(
				'numeric_input_dir',
				'notice',
				__( 'A phone or number field without dir="ltr". In an RTL form the digits and the plus sign can appear reversed while typing.', 'codconfirmchat-arabic-direction-inspector' ),
				self::describe( $input ),
				$where
			);
		}

		return $findings;
	}

	/**
	 * Arabic-Indic and Western digits used for money on the same page.
	 *
	 * @param DOMDocument $dom   Document.
	 * @param string      $where Source.
	 * @return array
	 */
	private static function check_digit_scripts( DOMDocument $dom, $where ) {
		$findings = array();
		$text     = wp_strip_all_tags( $dom->saveHTML() );

		$has_arabic_indic = 1 === preg_match( '/[\x{0660}-\x{0669}]/u', $text );
		$has_western      = 1 === preg_match( '/[0-9]/', $text );

		if ( $has_arabic_indic && $has_western ) {
			$findings[] = self::finding(
				'mixed_digits',
				'notice',
				__( 'The page uses both Arabic-Indic digits and Western digits. Prices and totals should use one script throughout.', 'codconfirmchat-arabic-direction-inspector' ),
				'',
				$where
			);
		}

		return $findings;
	}

	/**
	 * Build one finding.
	 *
	 * @param string $rule     Rule id.
	 * @param string $severity warning or notice.
	 * @param string $message  Human readable text.
	 * @param string $snippet  Offending markup or text.
	 * @param string $where    Where it was found.
	 * @return array
	 */
	private static function finding( $rule, $severity, $message, $snippet, $where ) {
		return array(
			'rule'     => $rule,
			'severity' => $severity,
			'message'  => $message,
			'snippet'  => $snippet,
			'where'    => (string) $where,
		);
	}

	/**
	 * A short, single line version of a text run.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function snippet( $text ) {
		$text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );

		if ( function_exists( 'mb_substr' ) && mb_strlen( $text ) > 80 ) {
			$text = mb_substr( $text, 0, 80 ) . '…';
		}

		return $text;
	}

	/**
	 * A readable label for an element: tag plus its class and id.
	 *
	 * @param DOMElement $element Element.
	 * @return string
	 */
	private static function describe( DOMElement $element ) {
		$label = '<' . strtolower( $element->nodeName );

		if ( $element->getAttribute( 'id' ) ) {
			$label .= ' id="' . $element->getAttribute( 'id' ) . '"';
		}

		if ( $element->getAttribute( 'class' ) ) {
			$label .= ' class="' . $element->getAttribute( 'class' ) . '"';
		}

		return $label . '>';
	}
}
