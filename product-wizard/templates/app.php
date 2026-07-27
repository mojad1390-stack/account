<?php
/**
 * قالب اصلی اپلیکیشن تمام‌صفحه.
 *
 * @package ProductWizard
 *
 * @var PW_Module   $pw_module  ماژول جاری.
 * @var PW_Module[] $pw_modules ماژول‌های در دسترس.
 * @var string      $pw_view    نمای فرعی.
 */

defined( 'ABSPATH' ) || exit;

$pw_settings = PW_Settings::all();
$pw_user     = wp_get_current_user();
$pw_theme    = $pw_settings['theme'];
$pw_dark     = $pw_settings['dark_mode'];
$pw_brand    = $pw_settings['brand_title'] ? $pw_settings['brand_title'] : __( 'جادوگر محصول', 'product-wizard' );
$pw_is_rtl   = is_rtl() || 'fa_IR' === get_locale();
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ); ?>" dir="<?php echo $pw_is_rtl ? 'rtl' : 'ltr'; ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $pw_module->get_title() . ' | ' . $pw_brand ); ?></title>
	<?php
	/*
	 * فقط دارایی‌های صف‌شده خودمان چاپ می‌شوند؛ هیچ منو، نوار ابزار یا
	 * قالب مدیریتی از وردپرس بارگذاری نمی‌شود.
	 */
	wp_print_styles();
	wp_print_head_scripts();

	// متغیرهای سراسری موردنیاز اسکریپت‌های وردپرس.
	printf(
		'<script>var ajaxurl = %s, pagenow = %s, adminpage = %s, typenow = %s, userSettings = %s;</script>',
		wp_json_encode( admin_url( 'admin-ajax.php', 'relative' ) ),
		wp_json_encode( 'pw-' . $pw_module->get_id() ),
		wp_json_encode( 'pw-app' ),
		wp_json_encode( '' ),
		wp_json_encode(
			array(
				'url'    => SITECOOKIEPATH,
				'uid'    => (string) get_current_user_id(),
				'time'   => (string) time(),
				'secure' => (string) is_ssl(),
			)
		)
	);
	?>
	<style>
		:root { --pw-theme: <?php echo esc_attr( $pw_theme ); ?>; }
	</style>
</head>
<body class="pw-body pw-theme-<?php echo esc_attr( $pw_theme ); ?> pw-mode-<?php echo esc_attr( $pw_dark ); ?> pw-page-<?php echo esc_attr( $pw_module->get_id() ); ?>">

<div class="pw-app" id="pw-app">

	<!-- سایدبار -->
	<aside class="pw-sidebar" id="pw-sidebar">
		<div class="pw-sidebar__brand">
			<span class="pw-sidebar__logo"><?php PW_Icons::render( 'sparkles', 22 ); ?></span>
			<span class="pw-sidebar__title"><?php echo esc_html( $pw_brand ); ?></span>
			<button type="button" class="pw-sidebar__close" id="pw-sidebar-close" aria-label="<?php esc_attr_e( 'بستن منو', 'product-wizard' ); ?>">
				<?php PW_Icons::render( 'close', 20 ); ?>
			</button>
		</div>

		<nav class="pw-nav" role="navigation">
			<?php foreach ( $pw_modules as $pw_item ) : ?>
				<?php if ( ! $pw_item->show_in_menu() ) : continue; endif; ?>
				<a
					href="<?php echo esc_url( PW_Router::get_url( $pw_item->get_id() ) ); ?>"
					class="pw-nav__link <?php echo $pw_item->get_id() === $pw_module->get_id() ? 'is-active' : ''; ?>"
					style="--pw-item-color: <?php echo esc_attr( $pw_item->get_color() ); ?>"
					data-module="<?php echo esc_attr( $pw_item->get_id() ); ?>"
				>
					<span class="pw-nav__icon"><?php PW_Icons::render( $pw_item->get_icon(), 20 ); ?></span>
					<span class="pw-nav__label"><?php echo esc_html( $pw_item->get_title() ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="pw-sidebar__footer">
			<a href="<?php echo esc_url( admin_url() ); ?>" class="pw-nav__link pw-nav__link--muted">
				<span class="pw-nav__icon"><?php PW_Icons::render( 'external', 20 ); ?></span>
				<span class="pw-nav__label"><?php esc_html_e( 'پیشخوان وردپرس', 'product-wizard' ); ?></span>
			</a>
			<a href="<?php echo esc_url( home_url() ); ?>" target="_blank" rel="noopener" class="pw-nav__link pw-nav__link--muted">
				<span class="pw-nav__icon"><?php PW_Icons::render( 'eye', 20 ); ?></span>
				<span class="pw-nav__label"><?php esc_html_e( 'مشاهده سایت', 'product-wizard' ); ?></span>
			</a>
		</div>
	</aside>

	<div class="pw-sidebar-overlay" id="pw-sidebar-overlay"></div>

	<!-- بخش اصلی -->
	<div class="pw-main">
		<header class="pw-topbar">
			<button type="button" class="pw-icon-btn pw-topbar__menu" id="pw-sidebar-toggle" aria-label="<?php esc_attr_e( 'منو', 'product-wizard' ); ?>">
				<?php PW_Icons::render( 'menu', 22 ); ?>
			</button>

			<div class="pw-topbar__title">
				<span class="pw-topbar__icon" style="--pw-item-color: <?php echo esc_attr( $pw_module->get_color() ); ?>">
					<?php PW_Icons::render( $pw_module->get_icon(), 20 ); ?>
				</span>
				<div>
					<h1><?php echo esc_html( $pw_module->get_title() ); ?></h1>
					<?php if ( $pw_module->get_description() ) : ?>
						<p><?php echo esc_html( $pw_module->get_description() ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="pw-topbar__actions">
				<button type="button" class="pw-icon-btn" id="pw-theme-toggle" title="<?php esc_attr_e( 'تغییر حالت روشن/تیره', 'product-wizard' ); ?>">
					<span class="pw-only-light"><?php PW_Icons::render( 'moon', 20 ); ?></span>
					<span class="pw-only-dark"><?php PW_Icons::render( 'sun', 20 ); ?></span>
				</button>

				<div class="pw-user" id="pw-user-menu">
					<button type="button" class="pw-user__btn">
						<img src="<?php echo esc_url( get_avatar_url( $pw_user->ID, array( 'size' => 64 ) ) ); ?>" alt="" width="32" height="32">
						<span class="pw-user__name"><?php echo esc_html( $pw_user->display_name ); ?></span>
						<?php PW_Icons::render( 'chevron', 16, 'pw-user__caret' ); ?>
					</button>
					<div class="pw-user__dropdown">
						<a href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>"><?php PW_Icons::render( 'user', 16 ); ?> <?php esc_html_e( 'پروفایل من', 'product-wizard' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=pw-settings' ) ); ?>"><?php PW_Icons::render( 'settings', 16 ); ?> <?php esc_html_e( 'تنظیمات افزونه', 'product-wizard' ); ?></a>
						<a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>" class="pw-danger"><?php PW_Icons::render( 'logout', 16 ); ?> <?php esc_html_e( 'خروج', 'product-wizard' ); ?></a>
					</div>
				</div>
			</div>
		</header>

		<main class="pw-content" id="pw-content">
			<?php
			/**
			 * پیش از محتوای ماژول.
			 *
			 * @param PW_Module $pw_module ماژول.
			 */
			do_action( 'pw_before_module_content', $pw_module );

			$pw_module->render();

			/**
			 * پس از محتوای ماژول.
			 *
			 * @param PW_Module $pw_module ماژول.
			 */
			do_action( 'pw_after_module_content', $pw_module );
			?>
		</main>
	</div>
</div>

<!-- ظرف اعلان‌ها -->
<div class="pw-toasts" id="pw-toasts" aria-live="polite"></div>

<!-- ظرف مودال‌ها -->
<div class="pw-modal-root" id="pw-modal-root"></div>

<?php
// قالب‌های زیرین کتابخانه رسانه (بدون این‌ها مودال رسانه خالی باز می‌شود).
if ( function_exists( 'wp_print_media_templates' ) ) {
	wp_print_media_templates();
}

/*
 * چاپ اسکریپت‌های فوتر.
 *
 * قلاب admin_print_footer_scripts اسکریپت‌های درون‌خطی TinyMCE و Quicktags را
 * که کلاس _WP_Editors ثبت کرده چاپ می‌کند. سپس wp_print_footer_scripts()
 * اطمینان می‌دهد همه اسکریپت‌های صف‌شده خروجی گرفته‌اند (وردپرس موارد
 * چاپ‌شده را دوباره چاپ نمی‌کند).
 */
do_action( 'admin_print_footer_scripts' );
wp_print_footer_scripts();

/**
 * پیش از پایان body.
 */
do_action( 'pw_footer' );
?>
</body>
</html>
