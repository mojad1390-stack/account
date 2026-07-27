<?php
/**
 * ماژول مدیریت دسته‌بندی‌ها و برچسب‌ها.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module_Taxonomy
 */
class PW_Module_Taxonomy extends PW_Module {

	/**
	 * شناسه.
	 *
	 * @var string
	 */
	protected $id = 'taxonomy';

	/**
	 * آیکون.
	 *
	 * @var string
	 */
	protected $icon = 'tag';

	/**
	 * اولویت.
	 *
	 * @var int
	 */
	protected $priority = 50;

	/**
	 * رنگ.
	 *
	 * @var string
	 */
	protected $color = '#f59e0b';

	/**
	 * دسترسی.
	 *
	 * @var string
	 */
	protected $capability = 'manage_categories';

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->title       = __( 'دسته‌بندی‌ها', 'product-wizard' );
		$this->description = __( 'مدیریت دسته‌ها و برچسب‌ها', 'product-wizard' );
	}

	/**
	 * دارایی‌ها.
	 *
	 * @return array
	 */
	public function get_assets() {
		return array(
			array(
				'handle' => 'pw-module-taxonomy',
				'src'    => PW_URL . 'assets/js/modules/taxonomy.js',
			),
		);
	}

	/**
	 * داده‌های JS.
	 *
	 * @return array
	 */
	public function get_js_data() {
		$taxonomies = array();

		$types = array( 'post' );
		if ( PW_Helpers::has_woocommerce() ) {
			$types[] = 'product';
		}

		foreach ( $types as $type ) {
			foreach ( PW_Helpers::get_taxonomies_for( $type ) as $tax ) {
				$taxonomies[ $tax['name'] ] = $tax;
			}
		}

		return array(
			'taxonomies' => array_values( $taxonomies ),
		);
	}

	/**
	 * رندر.
	 *
	 * @return void
	 */
	public function render() {
		?>
		<div data-pw-module="taxonomy">
			<div class="pw-toolbar">
				<select class="pw-select" id="pw-tax-select" style="max-width:280px"></select>

				<div class="pw-search">
					<span class="pw-search__icon"><?php PW_Icons::render( 'search', 18 ); ?></span>
					<input type="search" class="pw-input" id="pw-tax-search"
						placeholder="<?php esc_attr_e( 'جست‌وجو…', 'product-wizard' ); ?>">
				</div>

				<button type="button" class="pw-btn pw-btn--primary" id="pw-tax-add" style="margin-inline-start:auto">
					<?php PW_Icons::render( 'plus', 16 ); ?>
					<?php esc_html_e( 'افزودن دسته', 'product-wizard' ); ?>
				</button>
			</div>

			<div class="pw-card">
				<div id="pw-tax-list">
					<div class="pw-loading"><span class="pw-spinner"></span></div>
				</div>
			</div>
		</div>
		<?php
	}
}
