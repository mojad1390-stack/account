<?php
/**
 * کلاس اصلی افزونه.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Plugin
 */
final class PW_Plugin {

	/**
	 * نمونه یکتا.
	 *
	 * @var PW_Plugin|null
	 */
	protected static $instance = null;

	/**
	 * مدیر ماژول‌ها.
	 *
	 * @var PW_Modules
	 */
	public $modules;

	/**
	 * روتر صفحه تمام‌صفحه.
	 *
	 * @var PW_Router
	 */
	public $router;

	/**
	 * مدیریت REST API.
	 *
	 * @var PW_Rest
	 */
	public $rest;

	/**
	 * دریافت نمونه یکتا.
	 *
	 * @return PW_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * سازنده.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'bootstrap' ), 20 );
	}

	/**
	 * بارگذاری ترجمه‌ها.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'product-wizard', false, dirname( PW_BASENAME ) . '/languages' );
	}

	/**
	 * راه‌اندازی سرویس‌ها و ماژول‌ها.
	 *
	 * @return void
	 */
	public function bootstrap() {
		$this->modules = new PW_Modules();
		$this->router  = new PW_Router();
		$this->rest    = new PW_Rest();

		// ماژول‌های داخلی.
		PW_Modules::register( 'PW_Module_Dashboard' );
		PW_Modules::register( 'PW_Module_Product' );
		PW_Modules::register( 'PW_Module_Post' );
		PW_Modules::register( 'PW_Module_Library' );
		PW_Modules::register( 'PW_Module_Taxonomy' );
		PW_Modules::register( 'PW_Module_Attributes' );

		/**
		 * محل ثبت ماژول‌های شخص ثالث.
		 *
		 * @param PW_Modules $modules مدیر ماژول‌ها.
		 */
		do_action( 'pw_register_modules', $this->modules );

		$this->modules->boot();

		PW_Admin_Menu::init();
		$this->router->init();
		$this->rest->init();

		/**
		 * افزونه کاملاً بارگذاری شد.
		 */
		do_action( 'pw_loaded', $this );
	}

	/**
	 * جلوگیری از کلون.
	 *
	 * @return void
	 */
	public function __clone() {}

	/**
	 * جلوگیری از unserialize.
	 *
	 * @return void
	 */
	public function __wakeup() {}
}
