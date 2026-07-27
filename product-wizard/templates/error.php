<?php
/**
 * قالب خطا.
 *
 * @package ProductWizard
 *
 * @var string $pw_error_message پیام خطا.
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ); ?>" dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php esc_html_e( 'دسترسی محدود', 'product-wizard' ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( PW_URL . 'assets/css/app.css?ver=' . PW_VERSION ); ?>">
</head>
<body class="pw-body pw-theme-indigo">
	<div class="pw-error-page">
		<div class="pw-error-card">
			<div class="pw-error-icon"><?php PW_Icons::render( 'warning', 40 ); ?></div>
			<h1><?php esc_html_e( 'دسترسی امکان‌پذیر نیست', 'product-wizard' ); ?></h1>
			<p><?php echo esc_html( $pw_error_message ); ?></p>
			<div class="pw-error-actions">
				<a class="pw-btn pw-btn--primary" href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( 'بازگشت به پیشخوان', 'product-wizard' ); ?></a>
				<a class="pw-btn pw-btn--ghost" href="<?php echo esc_url( home_url() ); ?>"><?php esc_html_e( 'صفحه اصلی سایت', 'product-wizard' ); ?></a>
			</div>
		</div>
	</div>
</body>
</html>
