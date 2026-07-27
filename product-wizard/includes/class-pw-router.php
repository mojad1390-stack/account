<?php
/**
 * روتر صفحه تمام‌صفحه.
 *
 * صفحه داشبورد را خارج از قالب مدیریت وردپرس رندر می‌کند
 * تا هیچ منو، نوار ابزار یا فوتری از وردپرس نمایش داده نشود.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Router
 */
class PW_Router {

	/**
	 * نام پارامتر آدرس.
	 */
	const QUERY_VAR = 'pw_app';

	/**
	 * صفحه (ماژول) جاری.
	 *
	 * @var string
	 */
	protected $current = '';

	/**
	 * نمای فرعی جاری (مثلاً edit).
	 *
	 * @var string
	 */
	protected $view = '';

	/**
	 * راه‌اندازی.
	 *
	 * @return void
	 */
	public function init() {
		// روی admin_init اجرا می‌شود؛ در این مرحله توابع wp-admin (رسانه و ویرایشگر)
		// بارگذاری شده‌اند اما هنوز هیچ خروجی از قالب مدیریت تولید نشده است.
		add_action( 'admin_init', array( $this, 'maybe_render' ), 1 );
	}

	/**
	 * آدرس داشبورد.
	 *
	 * @param string $module شناسه ماژول.
	 * @param array  $args   پارامترهای اضافه.
	 * @return string
	 */
	public static function get_url( $module = '', $args = array() ) {
		$params = array( self::QUERY_VAR => $module ? $module : 'dashboard' );

		if ( ! empty( $args ) ) {
			$params = array_merge( $params, $args );
		}

		return add_query_arg( $params, admin_url( 'admin.php' ) );
	}

	/**
	 * آیا در حال نمایش اپ هستیم.
	 *
	 * @return bool
	 */
	public static function is_app_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET[ self::QUERY_VAR ] );
	}

	/**
	 * ماژول جاری.
	 *
	 * @return string
	 */
	public function get_current() {
		return $this->current;
	}

	/**
	 * نمای جاری.
	 *
	 * @return string
	 */
	public function get_view() {
		return $this->view;
	}

	/**
	 * بررسی و رندر.
	 *
	 * @return void
	 */
	public function maybe_render() {
		if ( ! self::is_app_request() ) {
			return;
		}

		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$module_id = sanitize_key( wp_unslash( $_GET[ self::QUERY_VAR ] ) );
		$module_id = $module_id ? $module_id : 'dashboard';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$this->view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';

		if ( ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}

		if ( ! current_user_can( PW_Capabilities::ACCESS ) && ! current_user_can( 'edit_posts' ) ) {
			$this->render_error( __( 'شما اجازه دسترسی به این بخش را ندارید.', 'product-wizard' ) );
			exit;
		}

		$module = PW_Modules::get( $module_id );

		if ( ! $module ) {
			$module_id = 'dashboard';
			$module    = PW_Modules::get( $module_id );
		}

		if ( ! $module ) {
			$this->render_error( __( 'ماژول موردنظر یافت نشد.', 'product-wizard' ) );
			exit;
		}

		if ( ! $module->user_can_access() ) {
			$this->render_error( __( 'دسترسی شما به این ماژول محدود شده است.', 'product-wizard' ) );
			exit;
		}

		$this->current = $module_id;

		/**
		 * پیش از رندر اپ.
		 *
		 * @param PW_Module $module ماژول جاری.
		 */
		do_action( 'pw_before_render_app', $module );

		PW_Assets::enqueue_app( $module );

		$this->render_app( $module );
		exit;
	}

	/**
	 * رندر قالب اصلی.
	 *
	 * @param PW_Module $module ماژول جاری.
	 * @return void
	 */
	protected function render_app( $module ) {
		nocache_headers();

		$pw_module  = $module;
		$pw_modules = PW_Modules::accessible();
		$pw_view    = $this->view;

		require PW_PATH . 'templates/app.php';
	}

	/**
	 * نمایش خطا در قالب تمام‌صفحه.
	 *
	 * @param string $message پیام.
	 * @return void
	 */
	protected function render_error( $message ) {
		$pw_error_message = $message;
		require PW_PATH . 'templates/error.php';
	}
}
