<?php
/**
 * سطوح دسترسی.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Capabilities
 */
class PW_Capabilities {

	/**
	 * دسترسی پایه به داشبورد.
	 */
	const ACCESS = 'pw_access_dashboard';

	/**
	 * نقش‌هایی که دسترسی می‌گیرند.
	 *
	 * @return array
	 */
	public static function roles() {
		/**
		 * فیلتر نقش‌های دارای دسترسی.
		 *
		 * @param array $roles نقش‌ها.
		 */
		return apply_filters( 'pw_access_roles', array( 'administrator', 'editor', 'shop_manager' ) );
	}

	/**
	 * افزودن دسترسی‌ها.
	 *
	 * @return void
	 */
	public static function add() {
		foreach ( self::roles() as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				$role->add_cap( self::ACCESS );
			}
		}
	}

	/**
	 * حذف دسترسی‌ها.
	 *
	 * @return void
	 */
	public static function remove() {
		foreach ( self::roles() as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				$role->remove_cap( self::ACCESS );
			}
		}
	}
}
