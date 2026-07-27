<?php
/**
 * ماژول نمونه — الگوی ساخت ماژول جدید.
 *
 * این فایل به‌صورت پیش‌فرض ثبت نمی‌شود. برای فعال‌سازی، در فایل functions.php
 * قالب یا در افزونه دیگری این کد را اضافه کنید:
 *
 *     add_action( 'pw_register_modules', function () {
 *         pw_register_module( 'PW_Module_Example' );
 *     } );
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module_Example
 */
class PW_Module_Example extends PW_Module {

	/**
	 * شناسه یکتا — در آدرس استفاده می‌شود: admin.php?pw_app=example
	 *
	 * @var string
	 */
	protected $id = 'example';

	/**
	 * آیکون (از فهرست PW_Icons::paths()).
	 *
	 * @var string
	 */
	protected $icon = 'star';

	/**
	 * اولویت در منو.
	 *
	 * @var int
	 */
	protected $priority = 90;

	/**
	 * رنگ نشان‌گر.
	 *
	 * @var string
	 */
	protected $color = '#14b8a6';

	/**
	 * سطح دسترسی موردنیاز.
	 *
	 * @var string
	 */
	protected $capability = 'edit_posts';

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->title       = __( 'ماژول نمونه', 'product-wizard' );
		$this->description = __( 'الگویی برای ساخت ماژول جدید', 'product-wizard' );
	}

	/**
	 * قلاب‌ها؛ در زمان بوت اجرا می‌شود.
	 *
	 * @return void
	 */
	public function init() {
		// مثال: افزودن یک آیتم به آمار داشبورد.
		add_filter(
			'pw_dashboard_stats',
			static function ( $stats ) {
				$stats['exampleValue'] = 42;
				return $stats;
			}
		);
	}

	/**
	 * دارایی‌های اختصاصی.
	 *
	 * @return array
	 */
	public function get_assets() {
		return array(
			// array( 'handle' => 'pw-module-example', 'src' => PW_URL . 'assets/js/modules/example.js' ),
			// array( 'handle' => 'pw-module-example-css', 'src' => PW_URL . 'assets/css/example.css', 'type' => 'style' ),
		);
	}

	/**
	 * داده‌هایی که در window.PW_MODULE_DATA قرار می‌گیرد.
	 *
	 * @return array
	 */
	public function get_js_data() {
		return array(
			'hello' => 'world',
		);
	}

	/**
	 * مسیرهای REST اختصاصی این ماژول.
	 *
	 * نمونه فراخوانی از JS:
	 *   PW.api.post('example/ping', { foo: 'bar' })
	 *
	 * @return array
	 */
	public function get_rest_routes() {
		return array(
			array(
				'route'    => 'example/ping',
				'methods'  => 'POST',
				'callback' => array( $this, 'rest_ping' ),
			),
		);
	}

	/**
	 * پاسخ نمونه.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response
	 */
	public function rest_ping( $request ) {
		return rest_ensure_response(
			array(
				'success' => true,
				'echo'    => $request->get_json_params(),
				'time'    => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * رندر محتوا.
	 *
	 * @return void
	 */
	public function render() {
		?>
		<div data-pw-module="example">
			<div class="pw-card">
				<div class="pw-card__head">
					<?php PW_Icons::render( 'star', 18 ); ?>
					<h2><?php esc_html_e( 'این یک ماژول نمونه است', 'product-wizard' ); ?></h2>
				</div>
				<div class="pw-card__body">
					<p><?php esc_html_e( 'برای ساخت ماژول جدید، از این فایل به‌عنوان الگو استفاده کنید.', 'product-wizard' ); ?></p>

					<div class="pw-notice pw-notice--info pw-mt-3">
						<?php PW_Icons::render( 'info', 18 ); ?>
						<span><?php esc_html_e( 'راهنمای کامل در فایل README.md افزونه موجود است.', 'product-wizard' ); ?></span>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * نمونه ساخت ویزارد در ماژول دلخواه.
	 *
	 * @return void
	 */
	public function render_wizard_example() {
		$steps = array(
			array( 'title' => __( 'گام یک', 'product-wizard' ), 'description' => __( 'توضیح', 'product-wizard' ) ),
			array( 'title' => __( 'گام دو', 'product-wizard' ), 'description' => __( 'توضیح', 'product-wizard' ) ),
		);

		$renderer = new PW_Wizard_Renderer( $steps, $this->id );
		$renderer->open();

		foreach ( $steps as $index => $step ) {
			$renderer->open_panel( $index );
			echo '<p>' . esc_html( $step['title'] ) . '</p>';
			$renderer->close_panel();
		}

		$renderer->close( false );
	}
}
