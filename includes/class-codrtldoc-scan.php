<?php
/**
 * Reads the site's own pages and runs the checks over them.
 *
 * @package Codconfirmchat_RTL_Doctor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fetches a page of this site and hands the markup to the scanner.
 *
 * Only pages on this site's own host are read: the address is checked before
 * every request, so the plugin cannot be pointed at another server.
 */
class Codrtldoc_Scan {

	/**
	 * The pages offered on the screen, keyed by label.
	 *
	 * @return array
	 */
	public static function targets() {
		$targets = array(
			'home' => home_url( '/' ),
		);

		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$shop = wc_get_page_permalink( 'shop' );

			if ( $shop ) {
				$targets['shop'] = $shop;
			}

			$cart = wc_get_page_permalink( 'cart' );

			if ( $cart ) {
				$targets['cart'] = $cart;
			}

			$checkout = wc_get_page_permalink( 'checkout' );

			if ( $checkout ) {
				$targets['checkout'] = $checkout;
			}
		}

		$product = self::first_product_url();

		if ( '' !== $product ) {
			$targets['product'] = $product;
		}

		return $targets;
	}

	/**
	 * The address of the newest published product, when there is one.
	 *
	 * @return string
	 */
	private static function first_product_url() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}

		$products = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 1,
				'orderby' => 'date',
				'order'   => 'DESC',
				'return'  => 'objects',
			)
		);

		if ( empty( $products ) || ! is_object( $products[0] ) ) {
			return '';
		}

		$url = get_permalink( $products[0]->get_id() );

		return $url ? $url : '';
	}

	/**
	 * Whether an address belongs to this site.
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	public static function is_own_url( $url ) {
		$home = wp_parse_url( home_url( '/' ) );
		$test = wp_parse_url( (string) $url );

		if ( empty( $home['host'] ) || empty( $test['host'] ) ) {
			return false;
		}

		if ( strtolower( $home['host'] ) !== strtolower( $test['host'] ) ) {
			return false;
		}

		$scheme = isset( $test['scheme'] ) ? strtolower( $test['scheme'] ) : '';

		return in_array( $scheme, array( 'http', 'https' ), true );
	}

	/**
	 * Read one address.
	 *
	 * @param string $url Address.
	 * @return array Response code and body.
	 */
	public static function fetch( $url ) {
		if ( ! self::is_own_url( $url ) ) {
			return array(
				'code' => 0,
				'body' => '',
				'note' => __( 'Skipped: not an address on this site.', 'codconfirmchat-arabic-direction-inspector' ),
			);
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'user-agent'  => 'CodConfirmChat Arabic Direction Inspector/' . CODRTLDOC_VERSION . '; ' . home_url( '/' ),
				'cookies'     => array(),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'code' => 0,
				'body' => '',
				'note' => $response->get_error_message(),
			);
		}

		return array(
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => (string) wp_remote_retrieve_body( $response ),
			'note' => '',
		);
	}

	/**
	 * Scan a list of addresses.
	 *
	 * @param array $urls Addresses keyed by label.
	 * @return array Pages, each with its findings.
	 */
	public static function run( array $urls ) {
		$pages = array();

		foreach ( $urls as $label => $url ) {
			$response = self::fetch( $url );

			$page = array(
				'label'    => $label,
				'url'      => $url,
				'code'     => $response['code'],
				'note'     => $response['note'],
				'findings' => array(),
			);

			if ( 200 === $response['code'] && '' !== $response['body'] ) {
				$page['findings'] = Codrtldoc_Scanner::check( $response['body'], $url );
			}

			$pages[] = $page;
		}

		return $pages;
	}

	/**
	 * Count findings by severity.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function tally( array $pages ) {
		$counts = array(
			'warning' => 0,
			'notice'  => 0,
			'pages'   => 0,
			'failed'  => 0,
		);

		foreach ( $pages as $page ) {
			if ( 200 !== (int) $page['code'] ) {
				$counts['failed']++;
				continue;
			}

			$counts['pages']++;

			foreach ( $page['findings'] as $finding ) {
				if ( isset( $counts[ $finding['severity'] ] ) ) {
					$counts[ $finding['severity'] ]++;
				}
			}
		}

		return $counts;
	}
}
