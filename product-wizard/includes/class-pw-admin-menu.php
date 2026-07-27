<?php
/**
 * منوی مدیریت وردپرس (فقط یک دکمه ورود به اپ + تنظیمات).
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Admin_Menu
 */
class PW_Admin_Menu {

	/**
	 * راه‌اندازی.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 100 );
		add_filter( 'plugin_action_links_' . PW_BASENAME, array( __CLASS__, 'action_links' ) );
	}

	/**
	 * ثبت منو.
	 *
	 * @return void
	 */
	public static function register() {
		$cap = current_user_can( PW_Capabilities::ACCESS ) ? PW_Capabilities::ACCESS : 'edit_posts';

		add_menu_page(
			__( 'جادوگر محصول', 'product-wizard' ),
			__( 'جادوگر محصول', 'product-wizard' ),
			$cap,
			'pw-launch',
			array( __CLASS__, 'render_launch' ),
			'dashicons-superhero-alt',
			25
		);

		add_submenu_page(
			'pw-launch',
			__( 'ورود به داشبورد', 'product-wizard' ),
			__( 'ورود به داشبورد', 'product-wizard' ),
			$cap,
			'pw-launch',
			array( __CLASS__, 'render_launch' )
		);

		add_submenu_page(
			'pw-launch',
			__( 'افزودن محصول', 'product-wizard' ),
			__( 'افزودن محصول', 'product-wizard' ),
			$cap,
			'pw-add-product',
			array( __CLASS__, 'redirect_product' )
		);

		add_submenu_page(
			'pw-launch',
			__( 'تنظیمات', 'product-wizard' ),
			__( 'تنظیمات', 'product-wizard' ),
			'manage_options',
			'pw-settings',
			array( __CLASS__, 'render_settings' )
		);
	}

	/**
	 * صفحه ورود.
	 *
	 * @return void
	 */
	public static function render_launch() {
		$url = PW_Router::get_url( 'dashboard' );
		?>
		<div class="wrap" style="max-width:760px">
			<h1><?php esc_html_e( 'جادوگر محصول', 'product-wizard' ); ?></h1>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:28px;margin-top:20px;text-align:center">
				<p style="font-size:15px;line-height:2">
					<?php esc_html_e( 'داشبورد اختصاصی و تمام‌صفحه برای مدیریت محصولات و نوشته‌ها.', 'product-wizard' ); ?>
				</p>
				<p>
					<a href="<?php echo esc_url( $url ); ?>" class="button button-primary button-hero">
						<?php esc_html_e( '🚀 ورود به داشبورد', 'product-wizard' ); ?>
					</a>
				</p>
				<p>
					<a href="<?php echo esc_url( PW_Router::get_url( 'product' ) ); ?>" class="button">
						<?php esc_html_e( 'افزودن محصول جدید', 'product-wizard' ); ?>
					</a>
					<a href="<?php echo esc_url( PW_Router::get_url( 'post' ) ); ?>" class="button">
						<?php esc_html_e( 'افزودن نوشته جدید', 'product-wizard' ); ?>
					</a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * تغییر مسیر به افزودن محصول.
	 *
	 * @return void
	 */
	public static function redirect_product() {
		?>
		<script>window.location.href = <?php echo wp_json_encode( PW_Router::get_url( 'product' ) ); ?>;</script>
		<div class="wrap"><p><?php esc_html_e( 'در حال انتقال…', 'product-wizard' ); ?></p></div>
		<?php
	}

	/**
	 * صفحه تنظیمات.
	 *
	 * @return void
	 */
	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['pw_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pw_settings_nonce'] ) ), 'pw_save_settings' ) ) {
			PW_Settings::update(
				array(
					'theme'          => isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : 'indigo',
					'dark_mode'      => isset( $_POST['dark_mode'] ) ? sanitize_key( wp_unslash( $_POST['dark_mode'] ) ) : 'auto',
					'default_status' => isset( $_POST['default_status'] ) ? sanitize_key( wp_unslash( $_POST['default_status'] ) ) : 'draft',
					'autosave'       => isset( $_POST['autosave'] ) ? 1 : 0,
					'brand_title'    => isset( $_POST['brand_title'] ) ? sanitize_text_field( wp_unslash( $_POST['brand_title'] ) ) : '',
				)
			);
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'تنظیمات ذخیره شد.', 'product-wizard' ) . '</p></div>';
		}

		$s      = PW_Settings::all();
		$themes = array(
			'indigo'  => __( 'بنفش نیلی', 'product-wizard' ),
			'emerald' => __( 'سبز زمرد', 'product-wizard' ),
			'rose'    => __( 'صورتی', 'product-wizard' ),
			'amber'   => __( 'نارنجی', 'product-wizard' ),
			'sky'     => __( 'آبی آسمانی', 'product-wizard' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'تنظیمات جادوگر محصول', 'product-wizard' ); ?></h1>
			<form method="post">
				<?php wp_nonce_field( 'pw_save_settings', 'pw_settings_nonce' ); ?>
				<table class="form-table">
					<tr>
						<th><label for="brand_title"><?php esc_html_e( 'عنوان برند', 'product-wizard' ); ?></label></th>
						<td><input name="brand_title" id="brand_title" type="text" class="regular-text" value="<?php echo esc_attr( $s['brand_title'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="theme"><?php esc_html_e( 'رنگ‌بندی', 'product-wizard' ); ?></label></th>
						<td>
							<select name="theme" id="theme">
								<?php foreach ( $themes as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['theme'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="dark_mode"><?php esc_html_e( 'حالت تیره', 'product-wizard' ); ?></label></th>
						<td>
							<select name="dark_mode" id="dark_mode">
								<option value="auto" <?php selected( $s['dark_mode'], 'auto' ); ?>><?php esc_html_e( 'خودکار', 'product-wizard' ); ?></option>
								<option value="light" <?php selected( $s['dark_mode'], 'light' ); ?>><?php esc_html_e( 'همیشه روشن', 'product-wizard' ); ?></option>
								<option value="dark" <?php selected( $s['dark_mode'], 'dark' ); ?>><?php esc_html_e( 'همیشه تیره', 'product-wizard' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="default_status"><?php esc_html_e( 'وضعیت پیش‌فرض انتشار', 'product-wizard' ); ?></label></th>
						<td>
							<select name="default_status" id="default_status">
								<option value="draft" <?php selected( $s['default_status'], 'draft' ); ?>><?php esc_html_e( 'پیش‌نویس', 'product-wizard' ); ?></option>
								<option value="publish" <?php selected( $s['default_status'], 'publish' ); ?>><?php esc_html_e( 'منتشرشده', 'product-wizard' ); ?></option>
								<option value="pending" <?php selected( $s['default_status'], 'pending' ); ?>><?php esc_html_e( 'در انتظار بازبینی', 'product-wizard' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'ذخیره خودکار', 'product-wizard' ); ?></th>
						<td><label><input type="checkbox" name="autosave" <?php checked( $s['autosave'], 1 ); ?>> <?php esc_html_e( 'ذخیره خودکار پیش‌نویس هنگام تکمیل مراحل', 'product-wizard' ); ?></label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'ماژول‌های فعال', 'product-wizard' ); ?></h2>
			<table class="widefat striped" style="max-width:820px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'شناسه', 'product-wizard' ); ?></th>
						<th><?php esc_html_e( 'عنوان', 'product-wizard' ); ?></th>
						<th><?php esc_html_e( 'توضیح', 'product-wizard' ); ?></th>
						<th><?php esc_html_e( 'دسترسی', 'product-wizard' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( PW_Modules::all() as $module ) : ?>
					<tr>
						<td><code><?php echo esc_html( $module->get_id() ); ?></code></td>
						<td><?php echo esc_html( $module->get_title() ); ?></td>
						<td><?php echo esc_html( $module->get_description() ); ?></td>
						<td><code><?php echo esc_html( $module->get_capability() ); ?></code></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * افزودن دکمه به نوار مدیریت.
	 *
	 * @param WP_Admin_Bar $bar نوار.
	 * @return void
	 */
	public static function admin_bar( $bar ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$bar->add_node(
			array(
				'id'    => 'pw-launch',
				'title' => '⚡ ' . __( 'جادوگر محصول', 'product-wizard' ),
				'href'  => PW_Router::get_url( 'dashboard' ),
			)
		);

		$bar->add_node(
			array(
				'parent' => 'pw-launch',
				'id'     => 'pw-add-product',
				'title'  => __( 'افزودن محصول', 'product-wizard' ),
				'href'   => PW_Router::get_url( 'product' ),
			)
		);

		$bar->add_node(
			array(
				'parent' => 'pw-launch',
				'id'     => 'pw-add-post',
				'title'  => __( 'افزودن نوشته', 'product-wizard' ),
				'href'   => PW_Router::get_url( 'post' ),
			)
		);
	}

	/**
	 * لینک‌های صفحه افزونه‌ها.
	 *
	 * @param array $links لینک‌ها.
	 * @return array
	 */
	public static function action_links( $links ) {
		$custom = array(
			'<a href="' . esc_url( PW_Router::get_url( 'dashboard' ) ) . '"><strong>' . esc_html__( 'داشبورد', 'product-wizard' ) . '</strong></a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=pw-settings' ) ) . '">' . esc_html__( 'تنظیمات', 'product-wizard' ) . '</a>',
		);

		return array_merge( $custom, $links );
	}
}
