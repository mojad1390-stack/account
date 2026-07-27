<?php
/**
 * حذف کامل داده‌های افزونه هنگام پاک‌سازی.
 *
 * @package ProductWizard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// حذف تنظیمات.
delete_option( 'pw_settings' );
delete_option( 'pw_version' );
delete_transient( 'pw_activated' );

// حذف سطح دسترسی از همه نقش‌ها.
$pw_roles = wp_roles();

if ( $pw_roles && ! empty( $pw_roles->roles ) ) {
	foreach ( array_keys( $pw_roles->roles ) as $pw_role_name ) {
		$pw_role = get_role( $pw_role_name );
		if ( $pw_role ) {
			$pw_role->remove_cap( 'pw_access_dashboard' );
		}
	}
}
