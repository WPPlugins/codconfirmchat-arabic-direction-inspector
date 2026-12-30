<?php
/**
 * The Tools screen.
 *
 * @package Codconfirmchat_RTL_Doctor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the screen, runs the scan and prints the report.
 */
class Codrtldoc_Admin {

	/**
	 * Capability needed to scan and to read the report.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Nonce action.
	 */
	const NONCE = 'codrtldoc_scan';

	/**
	 * Hook the screen up.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
	}

	/**
	 * Add the screen under Tools.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_management_page(
			__( 'Arabic Direction Inspector', 'codconfirmchat-arabic-direction-inspector' ),
			__( 'Arabic Direction Inspector', 'codconfirmchat-arabic-direction-inspector' ),
			self::CAPABILITY,
			'codrtldoc',
			array( $this, 'render' )
		);
	}

	/**
	 * Render the screen, running a scan when the form was submitted.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to run this scan.', 'codconfirmchat-arabic-direction-inspector' ), 403 );
		}

		$targets = Codrtldoc_Scan::targets();
		$pages   = array();
		$error   = '';
		$chosen  = array();
		$posted  = false;

		if ( isset( $_POST['codrtldoc_action'] ) ) {
			check_admin_referer( self::NONCE );

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked on the line above.
			$request = wp_unslash( $_POST );
			$posted  = true;
			$chosen  = $this->chosen_urls( $targets, (array) $request );
			$extra   = isset( $request['codrtldoc_url'] ) ? esc_url_raw( (string) $request['codrtldoc_url'] ) : '';

			if ( '' !== $extra ) {
				if ( Codrtldoc_Scan::is_own_url( $extra ) ) {
					$chosen['custom'] = $extra;
				} else {
					$error = __( 'The extra address was skipped: only pages on this site can be scanned.', 'codconfirmchat-arabic-direction-inspector' );
				}
			}

			if ( empty( $chosen ) ) {
				$error = __( 'Pick at least one page to scan.', 'codconfirmchat-arabic-direction-inspector' );
			} else {
				$pages = Codrtldoc_Scan::run( $chosen );
			}
		}

		$tally = Codrtldoc_Scan::tally( $pages );

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Arabic Direction Inspector', 'codconfirmchat-arabic-direction-inspector' ); ?></h1>
			<p class="description">
				<?php echo esc_html__( 'Reads pages on this site and reports the Arabic and right-to-left problems that make text reorder on screen. Nothing is changed: this only reports.', 'codconfirmchat-arabic-direction-inspector' ); ?>
			</p>

			<?php if ( '' !== $error ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( self::NONCE ); ?>
				<input type="hidden" name="codrtldoc_action" value="scan" />
				<h2><?php echo esc_html__( 'Pages to scan', 'codconfirmchat-arabic-direction-inspector' ); ?></h2>
				<?php foreach ( $targets as $key => $url ) : ?>
					<p>
						<label>
							<input type="checkbox" name="codrtldoc_pages[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( isset( $chosen[ $key ] ) || ! $posted ); ?> />
							<?php echo esc_html( $this->label( $key ) ); ?>
						</label>
						<code><?php echo esc_html( $url ); ?></code>
					</p>
				<?php endforeach; ?>

				<h2><?php echo esc_html__( 'Another page on this site', 'codconfirmchat-arabic-direction-inspector' ); ?></h2>
				<p>
					<input type="url" class="regular-text" name="codrtldoc_url" value="" placeholder="<?php echo esc_attr( home_url( '/some-page/' ) ); ?>" />
				</p>

				<?php submit_button( __( 'Run the scan', 'codconfirmchat-arabic-direction-inspector' ) ); ?>
			</form>

			<?php if ( ! empty( $pages ) ) : ?>
				<h2><?php echo esc_html__( 'Result', 'codconfirmchat-arabic-direction-inspector' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: number of pages read, 2: number of warnings, 3: number of notices. */
						esc_html__( 'Pages read: %1$d. Warnings: %2$d. Notices: %3$d.', 'codconfirmchat-arabic-direction-inspector' ),
						(int) $tally['pages'],
						(int) $tally['warning'],
						(int) $tally['notice']
					);
					?>
				</p>

				<?php if ( $tally['failed'] > 0 ) : ?>
					<p class="description">
						<?php
						printf(
							/* translators: %d: number of pages that could not be read. */
							esc_html__( 'Pages not read: %d. Each is listed below with the reason.', 'codconfirmchat-arabic-direction-inspector' ),
							(int) $tally['failed']
						);
						?>
					</p>
				<?php endif; ?>

				<?php foreach ( $pages as $page ) : ?>
					<?php $this->render_page( $page ); ?>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The addresses ticked on the form.
	 *
	 * @param array $targets Known pages.
	 * @param array $request Unslashed request data, already checked against the nonce.
	 * @return array
	 */
	private function chosen_urls( array $targets, array $request ) {
		$picked = isset( $request['codrtldoc_pages'] ) ? (array) $request['codrtldoc_pages'] : array();
		$urls   = array();

		foreach ( $picked as $key ) {
			$key = sanitize_key( $key );

			if ( isset( $targets[ $key ] ) ) {
				$urls[ $key ] = $targets[ $key ];
			}
		}

		return $urls;
	}

	/**
	 * One page block.
	 *
	 * @param array $page Page result.
	 * @return void
	 */
	private function render_page( array $page ) {
		?>
		<h3>
			<?php echo esc_html( $this->label( $page['label'] ) ); ?>
			<code><?php echo esc_html( $page['url'] ); ?></code>
		</h3>
		<?php if ( 200 !== (int) $page['code'] ) : ?>
			<p class="notice notice-warning inline">
				<?php
				printf(
					/* translators: 1: HTTP response code, 2: reason. */
					esc_html__( 'Could not read this page (code %1$d). %2$s', 'codconfirmchat-arabic-direction-inspector' ),
					(int) $page['code'],
					esc_html( (string) $page['note'] )
				);
				?>
			</p>
		<?php elseif ( empty( $page['findings'] ) ) : ?>
			<p><?php echo esc_html__( 'No Arabic or direction problems found on this page.', 'codconfirmchat-arabic-direction-inspector' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th style="width:90px"><?php echo esc_html__( 'Level', 'codconfirmchat-arabic-direction-inspector' ); ?></th>
						<th><?php echo esc_html__( 'What is wrong', 'codconfirmchat-arabic-direction-inspector' ); ?></th>
						<th style="width:38%"><?php echo esc_html__( 'Where', 'codconfirmchat-arabic-direction-inspector' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $page['findings'] as $finding ) : ?>
						<tr>
							<td><?php echo esc_html( 'warning' === $finding['severity'] ? __( 'Warning', 'codconfirmchat-arabic-direction-inspector' ) : __( 'Notice', 'codconfirmchat-arabic-direction-inspector' ) ); ?></td>
							<td><?php echo esc_html( $finding['message'] ); ?></td>
							<td><code><?php echo esc_html( $finding['snippet'] ); ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}

	/**
	 * A readable name for a page key.
	 *
	 * @param string $key Page key.
	 * @return string
	 */
	private function label( $key ) {
		switch ( $key ) {
			case 'home':
				return __( 'Home page', 'codconfirmchat-arabic-direction-inspector' );
			case 'shop':
				return __( 'Shop page', 'codconfirmchat-arabic-direction-inspector' );
			case 'product':
				return __( 'Newest product', 'codconfirmchat-arabic-direction-inspector' );
			case 'cart':
				return __( 'Cart', 'codconfirmchat-arabic-direction-inspector' );
			case 'checkout':
				return __( 'Checkout', 'codconfirmchat-arabic-direction-inspector' );
			case 'custom':
				return __( 'Your own address', 'codconfirmchat-arabic-direction-inspector' );
		}

		return ucfirst( (string) $key );
	}
}
