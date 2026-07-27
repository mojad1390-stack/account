<?php
/**
 * ماژول مدیریت محتوا (لیست، ویرایش، حذف).
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module_Library
 */
class PW_Module_Library extends PW_Module {

	/**
	 * شناسه.
	 *
	 * @var string
	 */
	protected $id = 'library';

	/**
	 * آیکون.
	 *
	 * @var string
	 */
	protected $icon = 'list';

	/**
	 * اولویت.
	 *
	 * @var int
	 */
	protected $priority = 40;

	/**
	 * رنگ.
	 *
	 * @var string
	 */
	protected $color = '#10b981';

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->title       = __( 'مدیریت محتوا', 'product-wizard' );
		$this->description = __( 'ویرایش و حذف محصولات و نوشته‌ها', 'product-wizard' );
	}

	/**
	 * دارایی‌ها.
	 *
	 * @return array
	 */
	public function get_assets() {
		return array(
			array(
				'handle' => 'pw-module-library',
				'src'    => PW_URL . 'assets/js/modules/library.js',
			),
		);
	}

	/**
	 * داده‌های JS.
	 *
	 * @return array
	 */
	public function get_js_data() {
		$types = array(
			array(
				'value' => 'post',
				'label' => __( 'نوشته‌ها', 'product-wizard' ),
			),
		);

		if ( PW_Helpers::has_woocommerce() ) {
			array_unshift(
				$types,
				array(
					'value' => 'product',
					'label' => __( 'محصولات', 'product-wizard' ),
				)
			);
		}

		/**
		 * فیلتر انواع محتوای قابل مدیریت.
		 *
		 * @param array $types انواع.
		 */
		$types = apply_filters( 'pw_library_types', $types );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$default = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : $types[0]['value'];

		return array(
			'types'       => $types,
			'defaultType' => $default,
			'hasWoo'      => PW_Helpers::has_woocommerce(),
			'currency'    => PW_Helpers::get_currency_symbol(),
			'canDelete'   => current_user_can( 'delete_posts' ),
		);
	}

	/**
	 * رندر.
	 *
	 * @return void
	 */
	public function render() {
		?>
		<div data-pw-module="library">
			<div class="pw-toolbar">
				<div class="pw-search">
					<span class="pw-search__icon"><?php PW_Icons::render( 'search', 18 ); ?></span>
					<input type="search" class="pw-input" id="pw-lib-search"
						placeholder="<?php esc_attr_e( 'جست‌وجو در عنوان…', 'product-wizard' ); ?>">
				</div>

				<select class="pw-select" id="pw-lib-type" style="max-width:170px"></select>

				<select class="pw-select" id="pw-lib-status" style="max-width:180px">
					<option value="any"><?php esc_html_e( 'همه وضعیت‌ها', 'product-wizard' ); ?></option>
					<option value="publish"><?php esc_html_e( 'منتشر شده', 'product-wizard' ); ?></option>
					<option value="draft"><?php esc_html_e( 'پیش‌نویس', 'product-wizard' ); ?></option>
					<option value="pending"><?php esc_html_e( 'در انتظار بازبینی', 'product-wizard' ); ?></option>
				</select>

				<button type="button" class="pw-icon-btn" id="pw-lib-refresh" title="<?php esc_attr_e( 'بازخوانی', 'product-wizard' ); ?>">
					<?php PW_Icons::render( 'refresh', 18 ); ?>
				</button>

				<a class="pw-btn pw-btn--primary" style="margin-inline-start:auto" id="pw-lib-add" href="<?php echo esc_url( PW_Router::get_url( 'product' ) ); ?>">
					<?php PW_Icons::render( 'plus', 16 ); ?>
					<?php esc_html_e( 'افزودن جدید', 'product-wizard' ); ?>
				</a>
			</div>

			<div class="pw-card">
				<div id="pw-lib-list">
					<div class="pw-loading"><span class="pw-spinner"></span></div>
				</div>
				<div id="pw-lib-pagination"></div>
			</div>
		</div>
		<?php
	}
}
