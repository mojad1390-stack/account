<?php
/**
 * ماژول داشبورد.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module_Dashboard
 */
class PW_Module_Dashboard extends PW_Module {

	/**
	 * شناسه.
	 *
	 * @var string
	 */
	protected $id = 'dashboard';

	/**
	 * آیکون.
	 *
	 * @var string
	 */
	protected $icon = 'home';

	/**
	 * اولویت.
	 *
	 * @var int
	 */
	protected $priority = 10;

	/**
	 * رنگ.
	 *
	 * @var string
	 */
	protected $color = '#6366f1';

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->title       = __( 'داشبورد', 'product-wizard' );
		$this->description = __( 'نمای کلی محتوا و دسترسی سریع', 'product-wizard' );
	}

	/**
	 * دارایی‌ها.
	 *
	 * @return array
	 */
	public function get_assets() {
		return array(
			array(
				'handle' => 'pw-module-dashboard',
				'src'    => PW_URL . 'assets/js/modules/dashboard.js',
			),
		);
	}

	/**
	 * رندر.
	 *
	 * @return void
	 */
	public function render() {
		$user  = wp_get_current_user();
		$hour  = (int) current_time( 'H' );
		$greet = __( 'وقت بخیر', 'product-wizard' );

		if ( $hour < 12 ) {
			$greet = __( 'صبح بخیر', 'product-wizard' );
		} elseif ( $hour < 18 ) {
			$greet = __( 'ظهر بخیر', 'product-wizard' );
		} else {
			$greet = __( 'عصر بخیر', 'product-wizard' );
		}
		?>
		<div data-pw-module="dashboard">

			<!-- خوش‌آمدگویی -->
			<div class="pw-card pw-mb-3" style="background:linear-gradient(135deg, rgba(var(--pw-primary-rgb),.10), rgba(var(--pw-primary-rgb),.02));border-color:rgba(var(--pw-primary-rgb),.2)">
				<div class="pw-card__body pw-flex pw-items-center pw-gap-3" style="flex-wrap:wrap">
					<div class="pw-flex-1" style="min-width:220px">
						<h2 style="font-size:20px">
							<?php echo esc_html( $greet . '، ' . $user->display_name ); ?> 👋
						</h2>
						<p class="pw-text-muted pw-mt-0" style="font-size:13.5px">
							<?php esc_html_e( 'از اینجا می‌توانید محصولات و نوشته‌های خود را به‌سادگی مدیریت کنید.', 'product-wizard' ); ?>
						</p>
					</div>
					<a class="pw-btn pw-btn--primary pw-btn--lg" href="<?php echo esc_url( PW_Router::get_url( 'product' ) ); ?>">
						<?php PW_Icons::render( 'plus', 18 ); ?>
						<?php esc_html_e( 'افزودن محصول جدید', 'product-wizard' ); ?>
					</a>
				</div>
			</div>

			<!-- آمار -->
			<div class="pw-stats pw-mb-3" id="pw-dash-stats">
				<div class="pw-stat"><div class="pw-skeleton" style="height:48px;width:100%"></div></div>
				<div class="pw-stat"><div class="pw-skeleton" style="height:48px;width:100%"></div></div>
				<div class="pw-stat"><div class="pw-skeleton" style="height:48px;width:100%"></div></div>
				<div class="pw-stat"><div class="pw-skeleton" style="height:48px;width:100%"></div></div>
			</div>

			<!-- اکشن‌های سریع -->
			<div class="pw-card pw-mb-3">
				<div class="pw-card__head">
					<?php PW_Icons::render( 'sparkles', 18 ); ?>
					<h2><?php esc_html_e( 'دسترسی سریع', 'product-wizard' ); ?></h2>
				</div>
				<div class="pw-card__body">
					<div class="pw-quick-actions">
						<a class="pw-quick-action" style="--pw-item-color:#6366f1" href="<?php echo esc_url( PW_Router::get_url( 'product' ) ); ?>">
							<span class="pw-quick-action__icon"><?php PW_Icons::render( 'box', 22 ); ?></span>
							<span>
								<span class="pw-quick-action__title"><?php esc_html_e( 'محصول جدید', 'product-wizard' ); ?></span>
								<span class="pw-quick-action__desc"><?php esc_html_e( 'ویزارد گام‌به‌گام', 'product-wizard' ); ?></span>
							</span>
						</a>
						<a class="pw-quick-action" style="--pw-item-color:#0ea5e9" href="<?php echo esc_url( PW_Router::get_url( 'post' ) ); ?>">
							<span class="pw-quick-action__icon"><?php PW_Icons::render( 'post', 22 ); ?></span>
							<span>
								<span class="pw-quick-action__title"><?php esc_html_e( 'نوشته جدید', 'product-wizard' ); ?></span>
								<span class="pw-quick-action__desc"><?php esc_html_e( 'انتشار سریع مطلب', 'product-wizard' ); ?></span>
							</span>
						</a>
						<a class="pw-quick-action" style="--pw-item-color:#10b981" href="<?php echo esc_url( PW_Router::get_url( 'library' ) ); ?>">
							<span class="pw-quick-action__icon"><?php PW_Icons::render( 'list', 22 ); ?></span>
							<span>
								<span class="pw-quick-action__title"><?php esc_html_e( 'مدیریت محتوا', 'product-wizard' ); ?></span>
								<span class="pw-quick-action__desc"><?php esc_html_e( 'ویرایش و حذف', 'product-wizard' ); ?></span>
							</span>
						</a>
						<a class="pw-quick-action" style="--pw-item-color:#f59e0b" href="<?php echo esc_url( PW_Router::get_url( 'taxonomy' ) ); ?>">
							<span class="pw-quick-action__icon"><?php PW_Icons::render( 'tag', 22 ); ?></span>
							<span>
								<span class="pw-quick-action__title"><?php esc_html_e( 'دسته‌بندی‌ها', 'product-wizard' ); ?></span>
								<span class="pw-quick-action__desc"><?php esc_html_e( 'ساماندهی محتوا', 'product-wizard' ); ?></span>
							</span>
						</a>
					</div>
				</div>
			</div>

			<div class="pw-grid pw-grid--2" style="align-items:start">
				<!-- آخرین موارد -->
				<div class="pw-card">
					<div class="pw-card__head">
						<?php PW_Icons::render( 'clock', 18 ); ?>
						<h2><?php esc_html_e( 'آخرین موارد', 'product-wizard' ); ?></h2>
						<div class="pw-card__actions">
							<a class="pw-btn pw-btn--ghost pw-btn--sm" href="<?php echo esc_url( PW_Router::get_url( 'library' ) ); ?>">
								<?php esc_html_e( 'همه', 'product-wizard' ); ?>
							</a>
						</div>
					</div>
					<div id="pw-dash-recent">
						<?php echo '<div class="pw-loading"><span class="pw-spinner"></span></div>'; ?>
					</div>
				</div>

				<!-- ماژول‌ها -->
				<div class="pw-card">
					<div class="pw-card__head">
						<?php PW_Icons::render( 'grid', 18 ); ?>
						<h2><?php esc_html_e( 'بخش‌های داشبورد', 'product-wizard' ); ?></h2>
					</div>
					<div class="pw-card__body">
						<div class="pw-module-cards">
							<?php
							foreach ( PW_Modules::accessible() as $module ) :
								if ( 'dashboard' === $module->get_id() || ! $module->show_in_menu() ) {
									continue;
								}
								?>
								<a class="pw-module-card" style="--pw-item-color:<?php echo esc_attr( $module->get_color() ); ?>" href="<?php echo esc_url( PW_Router::get_url( $module->get_id() ) ); ?>">
									<span class="pw-module-card__icon"><?php PW_Icons::render( $module->get_icon(), 24 ); ?></span>
									<span class="pw-module-card__title"><?php echo esc_html( $module->get_title() ); ?></span>
									<span class="pw-module-card__desc"><?php echo esc_html( $module->get_description() ); ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
