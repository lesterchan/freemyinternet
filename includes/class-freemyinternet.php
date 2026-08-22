<?php
/**
 * Plugin bootstrap.
 *
 * @package FreeMyInternet
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin's components and hands each of them their hooks.
 *
 * Everything the plugin does hangs off this one entry point, so the main file
 * carries nothing but the header, the constants and a single call.
 */
class FreeMyInternet {

	/**
	 * Load the components and wire them up.
	 *
	 * @return void
	 */
	public static function init() {
		require_once FREEMYINTERNET_DIR . 'includes/class-freemyinternet-options.php';
		require_once FREEMYINTERNET_DIR . 'includes/class-freemyinternet-display.php';

		// Must be registered at file-load time, which is when this runs.
		register_activation_hook( FREEMYINTERNET_MAIN_FILE, array( __CLASS__, 'activate' ) );

		// Activation does not fire on a plugin update, which is the single most
		// common reason a migration never runs.
		add_action( 'init', array( 'FreeMyInternet_Options', 'maybe_upgrade' ), 5 );

		FreeMyInternet_Display::init();

		if ( is_admin() ) {
			require_once FREEMYINTERNET_DIR . 'includes/class-freemyinternet-settings.php';

			FreeMyInternet_Settings::init();
		}
	}

	/**
	 * Activation: run the upgrade routine so the version row is stamped.
	 *
	 * The network branch matters because the settings live per site. Without it
	 * a network activation upgrades only whichever site happened to be current,
	 * and every other site stays unstamped until its own next request runs the
	 * upgrade.
	 *
	 * @param bool $network_wide Whether the plugin is being activated network-wide.
	 * @return void
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			// 'number' => 0 lifts WP_Site_Query's default cap of 100, which would otherwise skip every site past the hundredth while reporting success.
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				FreeMyInternet_Options::maybe_upgrade();
				// Inside the loop: switch_to_blog() pushes onto a stack, so restoring once after the loop unwinds it by exactly one.
				restore_current_blog();
			}

			return;
		}

		FreeMyInternet_Options::maybe_upgrade();
	}
}
