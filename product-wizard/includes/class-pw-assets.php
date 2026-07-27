<?php
/**
 * مدیریت فایل‌های استایل و اسکریپت.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Assets
 */
class PW_Assets {

	/**
	 * صف‌بندی دارایی‌های اپ.
	 *
	 * @param PW_Module $module ماژول جاری.
	 * @return void
	 */
	public static function enqueue_app( $module ) {
		// استایل پایه.
		wp_register_style( 'pw-app', PW_URL . 'assets/css/app.css', array(), PW_VERSION );
		wp_enqueue_style( 'pw-app' );

		wp_register_style( 'pw-wizard', PW_URL . 'assets/css/wizard.css', array( 'pw-app' ), PW_VERSION );
		wp_enqueue_style( 'pw-wizard' );

		// کتابخانه‌های وردپرس موردنیاز.
		// چون قالب مدیریت را بارگذاری نمی‌کنیم، استایل‌های لازم برای
		// کتابخانه رسانه و ویرایشگر باید دستی صف‌بندی شوند.
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'buttons' );
		wp_enqueue_style( 'editor-buttons' );
		wp_enqueue_style( 'media-views' );

		wp_enqueue_media();
		wp_enqueue_editor();

		// اسکریپت‌های هسته.
		wp_register_script( 'pw-core', PW_URL . 'assets/js/core.js', array( 'jquery', 'wp-i18n' ), PW_VERSION, true );
		wp_register_script( 'pw-ui', PW_URL . 'assets/js/ui.js', array( 'pw-core' ), PW_VERSION, true );
		wp_register_script( 'pw-app', PW_URL . 'assets/js/app.js', array( 'pw-core', 'pw-ui' ), PW_VERSION, true );

		wp_enqueue_script( 'pw-core' );
		wp_enqueue_script( 'pw-ui' );
		wp_enqueue_script( 'pw-app' );

		wp_localize_script( 'pw-core', 'PW_DATA', self::get_data( $module ) );

		// آیکون‌ها برای استفاده در جاوااسکریپت.
		wp_add_inline_script(
			'pw-core',
			'window.PW_ICONS = ' . wp_json_encode( PW_Icons::paths() ) . ';',
			'before'
		);

		// دارایی‌های اختصاصی ماژول.
		foreach ( $module->get_assets() as $asset ) {
			$type   = isset( $asset['type'] ) ? $asset['type'] : 'script';
			$deps   = isset( $asset['deps'] ) ? $asset['deps'] : array();
			$handle = $asset['handle'];
			$src    = $asset['src'];

			if ( 'style' === $type ) {
				wp_enqueue_style( $handle, $src, $deps, PW_VERSION );
			} else {
				wp_enqueue_script( $handle, $src, array_merge( array( 'pw-app' ), $deps ), PW_VERSION, true );
			}
		}

		$module_data = $module->get_js_data();
		if ( ! empty( $module_data ) ) {
			wp_add_inline_script(
				'pw-app',
				'window.PW_MODULE_DATA = ' . wp_json_encode( $module_data ) . ';',
				'before'
			);
		}

		/**
		 * صف‌بندی دارایی‌های اضافی.
		 *
		 * @param PW_Module $module ماژول جاری.
		 */
		do_action( 'pw_enqueue_assets', $module );
	}

	/**
	 * داده‌های عمومی برای JS.
	 *
	 * @param PW_Module $module ماژول جاری.
	 * @return array
	 */
	protected static function get_data( $module ) {
		$user = wp_get_current_user();

		$modules = array();
		foreach ( PW_Modules::accessible() as $item ) {
			$modules[] = $item->to_array();
		}

		$data = array(
			'restUrl'    => esc_url_raw( rest_url( PW_Rest::REST_NAMESPACE ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'adminUrl'   => admin_url(),
			'homeUrl'    => home_url(),
			'logoutUrl'  => wp_logout_url( home_url() ),
			'baseUrl'    => PW_Router::get_url(),
			'assetsUrl'  => PW_URL . 'assets/',
			'current'    => $module->get_id(),
			'modules'    => $modules,
			'settings'   => PW_Settings::all(),
			'woo'        => PW_Helpers::has_woocommerce(),
			'locale'     => get_locale(),
			'user'       => array(
				'id'     => $user->ID,
				'name'   => $user->display_name,
				'avatar' => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
				'roles'  => $user->roles,
			),
			'currency'   => PW_Helpers::get_currency_symbol(),
			'i18n'       => self::get_i18n(),
		);

		/**
		 * فیلتر داده‌های JS.
		 *
		 * @param array     $data   داده‌ها.
		 * @param PW_Module $module ماژول.
		 */
		return apply_filters( 'pw_js_data', $data, $module );
	}

	/**
	 * رشته‌های ترجمه برای JS.
	 *
	 * @return array
	 */
	protected static function get_i18n() {
		return array(
			'saving'          => __( 'در حال ذخیره…', 'product-wizard' ),
			'saved'           => __( 'ذخیره شد', 'product-wizard' ),
			'error'           => __( 'خطایی رخ داد', 'product-wizard' ),
			'confirmDelete'   => __( 'آیا از حذف این مورد مطمئن هستید؟', 'product-wizard' ),
			'next'            => __( 'مرحله بعد', 'product-wizard' ),
			'prev'            => __( 'مرحله قبل', 'product-wizard' ),
			'finish'          => __( 'ثبت نهایی', 'product-wizard' ),
			'requiredField'   => __( 'این فیلد الزامی است', 'product-wizard' ),
			'loading'         => __( 'در حال بارگذاری…', 'product-wizard' ),
			'noResults'       => __( 'موردی یافت نشد', 'product-wizard' ),
			'unsavedChanges'  => __( 'تغییرات ذخیره‌نشده دارید. خروج می‌شوید؟', 'product-wizard' ),
			'selectImage'     => __( 'انتخاب تصویر', 'product-wizard' ),
			'useImage'        => __( 'استفاده از این تصویر', 'product-wizard' ),
			'draftSaved'      => __( 'پیش‌نویس ذخیره شد', 'product-wizard' ),
		);
	}
}
