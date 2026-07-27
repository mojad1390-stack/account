<?php
/**
 * Plugin Name:       Product Wizard | جادوگر محصول
 * Plugin URI:        https://github.com/mojad1390-stack/account
 * Description:       داشبورد تمام‌صفحه و ماژولار برای افزودن گام‌به‌گام محصول، افزودن و ویرایش نوشته، مدیریت دسته‌بندی‌ها و ویژگی‌ها؛ بدون نمایش منوهای وردپرس.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Product Wizard Team
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       product-wizard
 * Domain Path:       /languages
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

define( 'PW_VERSION', '1.0.0' );
define( 'PW_FILE', __FILE__ );
define( 'PW_PATH', plugin_dir_path( __FILE__ ) );
define( 'PW_URL', plugin_dir_url( __FILE__ ) );
define( 'PW_BASENAME', plugin_basename( __FILE__ ) );

/**
 * حداقل نسخه PHP.
 */
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' .
				esc_html__( 'افزونه «جادوگر محصول» حداقل به PHP 7.4 نیاز دارد.', 'product-wizard' ) .
				'</p></div>';
		}
	);
	return;
}

require_once PW_PATH . 'includes/class-pw-autoloader.php';
PW_Autoloader::init();

/**
 * دسترسی سراسری به نمونه افزونه.
 *
 * @return PW_Plugin
 */
function pw() {
	return PW_Plugin::instance();
}

/**
 * ثبت یک ماژول جدید (برای استفاده افزونه‌های جانبی).
 *
 * @param string $class_name نام کلاس ماژول (فرزند PW_Module).
 * @return void
 */
function pw_register_module( $class_name ) {
	PW_Modules::register( $class_name );
}

// راه‌اندازی افزونه.
pw();

register_activation_hook( __FILE__, array( 'PW_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PW_Install', 'deactivate' ) );
