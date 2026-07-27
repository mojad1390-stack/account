<?php
/**
 * ماژول مدیریت ویژگی‌های محصول (ووکامرس).
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module_Attributes
 */
class PW_Module_Attributes extends PW_Module {

	/**
	 * شناسه.
	 *
	 * @var string
	 */
	protected $id = 'attributes';

	/**
	 * آیکون.
	 *
	 * @var string
	 */
	protected $icon = 'sliders';

	/**
	 * اولویت.
	 *
	 * @var int
	 */
	protected $priority = 60;

	/**
	 * رنگ.
	 *
	 * @var string
	 */
	protected $color = '#ec4899';

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->title       = __( 'ویژگی‌ها', 'product-wizard' );
		$this->description = __( 'مدیریت ویژگی‌های محصول', 'product-wizard' );
	}

	/**
	 * فقط وقتی ووکامرس فعال است.
	 *
	 * @return bool
	 */
	public function is_available() {
		return PW_Helpers::has_woocommerce();
	}

	/**
	 * دارایی‌ها.
	 *
	 * @return array
	 */
	public function get_assets() {
		return array(
			array(
				'handle' => 'pw-module-attributes',
				'src'    => PW_URL . 'assets/js/modules/attributes.js',
			),
		);
	}

	/**
	 * داده‌های JS.
	 *
	 * @return array
	 */
	public function get_js_data() {
		return array(
			'canManage' => current_user_can( 'manage_product_terms' ) || current_user_can( 'manage_options' ),
		);
	}

	/**
	 * مسیرهای REST اختصاصی: افزودن مقدار به ویژگی.
	 *
	 * @return array
	 */
	public function get_rest_routes() {
		return array(
			array(
				'route'      => 'attributes/terms',
				'methods'    => 'POST',
				'capability' => 'edit_posts',
				'callback'   => array( $this, 'rest_add_term' ),
			),
			array(
				'route'      => 'attributes/terms/delete',
				'methods'    => 'POST',
				'capability' => 'edit_posts',
				'callback'   => array( $this, 'rest_delete_term' ),
			),
		);
	}

	/**
	 * افزودن مقدار به ویژگی.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_add_term( $request ) {
		$params = $request->get_json_params();
		if ( empty( $params ) ) {
			$params = $request->get_params();
		}

		$taxonomy = isset( $params['taxonomy'] ) ? sanitize_key( $params['taxonomy'] ) : '';
		$name     = isset( $params['name'] ) ? sanitize_text_field( $params['name'] ) : '';

		if ( '' === trim( $name ) ) {
			return new WP_Error( 'pw_no_name', __( 'نام مقدار الزامی است.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		$result = PW_Attribute_Service::add_term( $taxonomy, $name );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( array( 'success' => true, 'term' => $result ) );
	}

	/**
	 * حذف مقدار ویژگی.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_delete_term( $request ) {
		$params = $request->get_json_params();
		if ( empty( $params ) ) {
			$params = $request->get_params();
		}

		$taxonomy = isset( $params['taxonomy'] ) ? sanitize_key( $params['taxonomy'] ) : '';
		$id       = isset( $params['id'] ) ? (int) $params['id'] : 0;

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new WP_Error( 'pw_bad_tax', __( 'ویژگی یافت نشد.', 'product-wizard' ), array( 'status' => 400 ) );
		}

		wp_delete_term( $id, $taxonomy );

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * رندر.
	 *
	 * @return void
	 */
	public function render() {
		?>
		<div data-pw-module="attributes">
			<div class="pw-notice pw-notice--info">
				<?php PW_Icons::render( 'info', 18 ); ?>
				<span><?php esc_html_e( 'ویژگی‌های سراسری در همه محصولات قابل استفاده‌اند؛ مثلاً «رنگ» با مقادیر قرمز، آبی و سبز.', 'product-wizard' ); ?></span>
			</div>

			<div class="pw-toolbar">
				<div class="pw-search">
					<span class="pw-search__icon"><?php PW_Icons::render( 'search', 18 ); ?></span>
					<input type="search" class="pw-input" id="pw-attr-search"
						placeholder="<?php esc_attr_e( 'جست‌وجوی ویژگی…', 'product-wizard' ); ?>">
				</div>

				<button type="button" class="pw-btn pw-btn--primary" id="pw-attr-add" style="margin-inline-start:auto">
					<?php PW_Icons::render( 'plus', 16 ); ?>
					<?php esc_html_e( 'ویژگی جدید', 'product-wizard' ); ?>
				</button>
			</div>

			<div id="pw-attr-list">
				<div class="pw-loading"><span class="pw-spinner"></span></div>
			</div>
		</div>
		<?php
	}
}
