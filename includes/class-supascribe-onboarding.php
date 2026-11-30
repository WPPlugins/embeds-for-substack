<?php
/**
 * Setup wizard shown after activation.
 *
 * Two steps that matter: connect, then get a widget on the site (pick or
 * create one, then add it to a page or switch a popup on). Everything else,
 * like site-wide popup rules, lives on the Supascribe screen.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * The setup wizard screen.
 */
class Supascribe_Onboarding {

	const STEPS = array( 'connect', 'widget', 'done' );

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_head', array( __CLASS__, 'hide_menu_item' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect_after_activation' ) );
	}

	/**
	 * Register the wizard page. It stays reachable, but only shows in the
	 * menu until the site is connected.
	 */
	public static function menu() {
		add_submenu_page(
			'supascribe',
			__( 'Set up Supascribe', 'embeds-for-substack' ),
			__( 'Setup', 'embeds-for-substack' ),
			'manage_options',
			'supascribe-setup',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Hide the Setup item once connected. Done on admin_head, after WordPress
	 * has checked page access, so the wizard URL itself keeps working.
	 */
	public static function hide_menu_item() {
		if ( Supascribe_Connection::is_connected() ) {
			remove_submenu_page( 'supascribe', 'supascribe-setup' );
		}
	}

	/**
	 * Send the admin to the wizard once, right after activation.
	 */
	public static function maybe_redirect_after_activation() {
		// Background requests (heartbeat, cron) must not use up the redirect.
		if ( wp_doing_ajax() || wp_doing_cron() || ! get_transient( 'supascribe_activation_redirect' ) ) {
			return;
		}
		delete_transient( 'supascribe_activation_redirect' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of a core query arg set during bulk activation.
		if ( is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=supascribe-setup' ) );
		exit;
	}

	/**
	 * Current step from the URL, with sensible defaults.
	 *
	 * @return string
	 */
	private static function step() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
		$step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
		if ( in_array( $step, array( 'widgets', 'place' ), true ) ) {
			$step = 'widget';
		}
		if ( ! in_array( $step, self::STEPS, true ) ) {
			$step = Supascribe_Connection::is_connected() ? 'widget' : 'connect';
		}
		if ( 'connect' !== $step && ! Supascribe_Connection::is_connected() ) {
			$step = 'connect';
		}
		return $step;
	}

	/**
	 * URL for a step.
	 *
	 * @param string $step Step.
	 * @return string
	 */
	private static function url( $step ) {
		return admin_url( 'admin.php?page=supascribe-setup&step=' . rawurlencode( $step ) );
	}

	/**
	 * Render the wizard (full screen: the admin menu and toolbar are hidden).
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$step  = self::step();
		$index = (int) array_search( $step, self::STEPS, true );
		$names = array(
			'connect' => __( 'Connect', 'embeds-for-substack' ),
			'widget'  => __( 'Add a widget', 'embeds-for-substack' ),
			'done'    => __( 'Done', 'embeds-for-substack' ),
		);
		?>
		<div class="wrap supascribe-admin supascribe-wizard">
			<div class="supascribe-wizard__bar">
				<h1 class="supascribe-brand">
					<img src="<?php echo esc_url( SUPASCRIBE_URL . 'assets/logo.svg' ); ?>" alt="" width="22" height="26" />
					<?php esc_html_e( 'Supascribe', 'embeds-for-substack' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'setup', 'embeds-for-substack' ); ?></span>
				</h1>
				<a class="supascribe-wizard__exit" href="<?php echo esc_url( admin_url( 'admin.php?page=supascribe' ) ); ?>"><?php echo 'done' === $step ? esc_html__( 'Close', 'embeds-for-substack' ) : esc_html__( 'Skip setup', 'embeds-for-substack' ); ?></a>
			</div>

			<div class="supascribe-wizard__main">
				<ol class="supascribe-steps-bar">
					<?php foreach ( self::STEPS as $i => $s ) : ?>
						<li class="<?php echo esc_attr( $i < $index ? 'is-done' : ( $i === $index ? 'is-current' : '' ) ); ?>" <?php echo $i === $index ? 'aria-current="step"' : ''; ?>><?php echo esc_html( $names[ $s ] ); ?></li>
					<?php endforeach; ?>
				</ol>
				<p class="supascribe-steps-label">
					<?php
					/* translators: 1: step number, 2: number of steps, 3: step name. */
					echo esc_html( sprintf( __( 'Step %1$d of %2$d · %3$s', 'embeds-for-substack' ), $index + 1, count( self::STEPS ), $names[ $step ] ) );
					?>
				</p>
				<hr class="wp-header-end" />
				<?php Supascribe_Admin::flash_notice(); ?>

				<div class="supascribe-card supascribe-wizard__card">
					<?php
					switch ( $step ) {
						case 'widget':
							self::step_widget();
							break;
						case 'done':
							self::step_done();
							break;
						default:
							self::step_connect();
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Step 1.
	 */
	private static function step_connect() {
		$features = array(
			'subscribe' => array( __( 'Subscribe form', 'embeds-for-substack' ), __( 'Readers join your Substack in one step.', 'embeds-for-substack' ) ),
			'popup'     => array( __( 'Popup', 'embeds-for-substack' ), __( 'Grow your list on any page, or site-wide.', 'embeds-for-substack' ) ),
			'feed'      => array( __( 'Post feed', 'embeds-for-substack' ), __( 'Your latest Substack posts, always fresh.', 'embeds-for-substack' ) ),
		);
		?>
		<h2 class="supascribe-wizard__title"><?php esc_html_e( 'Put your Substack on your site', 'embeds-for-substack' ); ?></h2>
		<p class="supascribe-wizard__lede"><?php esc_html_e( 'Connect once, then embed your Substack subscribe form, post feed or popup on any page. No code.', 'embeds-for-substack' ); ?></p>
		<ul class="supascribe-features">
			<?php foreach ( $features as $type => $f ) : ?>
				<li>
					<?php Supascribe_Admin::type_tile( $type ); ?>
					<strong><?php echo esc_html( $f[0] ); ?></strong>
					<span><?php echo esc_html( $f[1] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php Supascribe_Admin::connect_panel( 'wizard' ); ?>
		<?php
	}

	/**
	 * Step 2: pick or create a widget, then put it on the site (React app).
	 */
	private static function step_widget() {
		$account = Supascribe_API::get_account();
		$email   = is_array( $account ) && isset( $account['account']['email'] ) ? $account['account']['email'] : '';
		$plan    = is_array( $account ) && isset( $account['plan']['name'] ) ? $account['plan']['name'] : '';
		?>
		<?php if ( $email ) : ?>
			<div class="supascribe-account-chip">
				<span class="supascribe-avatar" aria-hidden="true"><?php echo esc_html( substr( $email, 0, 1 ) ); ?></span>
				<span><?php echo esc_html( $email ); ?></span>
				<?php if ( $plan ) : ?>
					<span class="supascribe-badge"><?php echo esc_html( $plan ); ?></span>
				<?php endif; ?>
				<span class="supascribe-pill is-success"><?php esc_html_e( 'Connected', 'embeds-for-substack' ); ?></span>
			</div>
		<?php endif; ?>
		<div id="supascribe-onboarding" data-done-url="<?php echo esc_url( self::url( 'done' ) ); ?>">
			<p class="supascribe-muted"><?php esc_html_e( 'Loading…', 'embeds-for-substack' ); ?></p>
		</div>
		<noscript>
			<p><?php esc_html_e( 'This step needs JavaScript. You can add widgets from the block editor instead.', 'embeds-for-substack' ); ?></p>
		</noscript>
		<?php
	}

	/**
	 * Step 4.
	 */
	private static function step_done() {
		?>
		<span class="supascribe-done-icon"><?php Supascribe_Admin::the_icon( 'check' ); ?></span>
		<h2 class="supascribe-wizard__title"><?php esc_html_e( 'You\'re live', 'embeds-for-substack' ); ?></h2>
		<p class="supascribe-wizard__lede"><?php esc_html_e( 'Your widget is on your site. Add more any time: in the editor, click + and search "Substack".', 'embeds-for-substack' ); ?></p>
		<p class="supascribe-wizard__nav supascribe-wizard__nav--split">
			<a class="supascribe-btn supascribe-btn--lg" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View your site', 'embeds-for-substack' ); ?></a>
			<a class="supascribe-btn supascribe-btn--primary supascribe-btn--lg" href="<?php echo esc_url( admin_url( 'admin.php?page=supascribe' ) ); ?>"><?php esc_html_e( 'Go to Supascribe', 'embeds-for-substack' ); ?></a>
		</p>
		<?php
	}
}
