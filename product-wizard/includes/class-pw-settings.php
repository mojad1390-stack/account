<?php
/**
 * تنظیمات افزونه.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Settings
 */
class PW_Settings {

	/**
	 * نام آپشن.
	 */
	const OPTION = 'pw_settings';

	/**
	 * حافظه موقت.
	 *
	 * @var array|null
	 */
	protected static $cache = null;

	/**
	 * مقادیر پیش‌فرض.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'theme'            => 'indigo',
			'dark_mode'        => 'auto',
			'default_status'   => 'draft',
			'autosave'         => 1,
			'autosave_seconds' => 60,
			'brand_title'      => __( 'جادوگر محصول', 'product-wizard' ),
			'redirect_login'   => 0,
		);
	}

	/**
	 * دریافت همه تنظیمات.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}

		/**
		 * فیلتر تنظیمات.
		 *
		 * @param array $settings تنظیمات.
		 */
		return apply_filters( 'pw_settings', self::$cache );
	}

	/**
	 * دریافت یک تنظیم.
	 *
	 * @param string $key     کلید.
	 * @param mixed  $default مقدار پیش‌فرض.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * به‌روزرسانی تنظیمات.
	 *
	 * @param array $values مقادیر.
	 * @return void
	 */
	public static function update( $values ) {
		$new = wp_parse_args( $values, self::all() );
		update_option( self::OPTION, $new );
		self::$cache = $new;
	}
}
