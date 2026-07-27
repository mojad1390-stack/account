<?php
/**
 * نصب و حذف افزونه.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Install
 */
class PW_Install {

	/**
	 * فعال‌سازی.
	 *
	 * @return void
	 */
	public static function activate() {
		require_once PW_PATH . 'includes/class-pw-capabilities.php';
		require_once PW_PATH . 'includes/class-pw-settings.php';

		PW_Capabilities::add();

		if ( false === get_option( PW_Settings::OPTION ) ) {
			add_option( PW_Settings::OPTION, PW_Settings::defaults() );
		}

		update_option( 'pw_version', PW_VERSION );

		set_transient( 'pw_activated', 1, 60 );
	}

	/**
	 * غیرفعال‌سازی.
	 *
	 * @return void
	 */
	public static function deactivate() {
		delete_transient( 'pw_activated' );
	}
}
