<?php
/**
 * مدیر ماژول‌ها.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Modules
 */
class PW_Modules {

	/**
	 * کلاس‌های ثبت‌شده.
	 *
	 * @var string[]
	 */
	protected static $registered = array();

	/**
	 * نمونه‌های ساخته‌شده.
	 *
	 * @var PW_Module[]
	 */
	protected static $instances = array();

	/**
	 * وضعیت بوت شدن.
	 *
	 * @var bool
	 */
	protected static $booted = false;

	/**
	 * ثبت یک ماژول.
	 *
	 * @param string $class_name نام کلاس.
	 * @return bool
	 */
	public static function register( $class_name ) {
		if ( in_array( $class_name, self::$registered, true ) ) {
			return false;
		}

		self::$registered[] = $class_name;

		// اگر بعد از بوت ثبت شد، بلافاصله راه‌اندازی شود.
		if ( self::$booted ) {
			self::boot_module( $class_name );
		}

		return true;
	}

	/**
	 * راه‌اندازی همه ماژول‌ها.
	 *
	 * @return void
	 */
	public function boot() {
		foreach ( self::$registered as $class_name ) {
			self::boot_module( $class_name );
		}

		self::$booted = true;
		self::sort();
	}

	/**
	 * راه‌اندازی یک ماژول.
	 *
	 * @param string $class_name نام کلاس.
	 * @return void
	 */
	protected static function boot_module( $class_name ) {
		if ( ! class_exists( $class_name ) ) {
			return;
		}

		$module = new $class_name();

		if ( ! $module instanceof PW_Module ) {
			return;
		}

		if ( ! $module->is_available() ) {
			return;
		}

		$module->init();
		self::$instances[ $module->get_id() ] = $module;
	}

	/**
	 * مرتب‌سازی بر اساس اولویت.
	 *
	 * @return void
	 */
	protected static function sort() {
		uasort(
			self::$instances,
			static function ( $a, $b ) {
				return $a->get_priority() <=> $b->get_priority();
			}
		);
	}

	/**
	 * دریافت همه ماژول‌ها.
	 *
	 * @return PW_Module[]
	 */
	public static function all() {
		/**
		 * فیلتر لیست ماژول‌ها.
		 *
		 * @param PW_Module[] $instances ماژول‌ها.
		 */
		return apply_filters( 'pw_modules', self::$instances );
	}

	/**
	 * ماژول‌هایی که کاربر جاری به آن‌ها دسترسی دارد.
	 *
	 * @return PW_Module[]
	 */
	public static function accessible() {
		return array_filter(
			self::all(),
			static function ( $module ) {
				return $module->user_can_access();
			}
		);
	}

	/**
	 * دریافت یک ماژول با شناسه.
	 *
	 * @param string $id شناسه.
	 * @return PW_Module|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * آیا ماژول وجود دارد.
	 *
	 * @param string $id شناسه.
	 * @return bool
	 */
	public static function has( $id ) {
		return null !== self::get( $id );
	}
}
