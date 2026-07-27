<?php
/**
 * بارگذار خودکار کلاس‌ها.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Autoloader
 */
class PW_Autoloader {

	/**
	 * مسیرهایی که برای یافتن کلاس جست‌وجو می‌شوند.
	 *
	 * @var array
	 */
	protected static $paths = array();

	/**
	 * راه‌اندازی.
	 *
	 * @return void
	 */
	public static function init() {
		self::$paths = array(
			PW_PATH . 'includes/',
			PW_PATH . 'includes/abstracts/',
			PW_PATH . 'includes/services/',
		);

		foreach ( glob( PW_PATH . 'modules/*', GLOB_ONLYDIR ) as $dir ) {
			self::$paths[] = trailingslashit( $dir );
		}

		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * افزودن مسیر دلخواه (برای ماژول‌های خارجی).
	 *
	 * @param string $path مسیر پوشه.
	 * @return void
	 */
	public static function add_path( $path ) {
		self::$paths[] = trailingslashit( $path );
	}

	/**
	 * بارگذاری کلاس.
	 *
	 * @param string $class_name نام کلاس.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		if ( 0 !== strpos( $class_name, 'PW_' ) ) {
			return;
		}

		$file = 'class-' . str_replace( '_', '-', strtolower( $class_name ) ) . '.php';

		foreach ( self::$paths as $path ) {
			$full = $path . $file;
			if ( is_readable( $full ) ) {
				require_once $full;
				return;
			}
		}
	}
}
