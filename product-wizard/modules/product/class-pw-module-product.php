<?php
/**
 * ماژول افزودن/ویرایش محصول به صورت گام‌به‌گام.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module_Product
 */
class PW_Module_Product extends PW_Module {

	/**
	 * شناسه.
	 *
	 * @var string
	 */
	protected $id = 'product';

	/**
	 * آیکون.
	 *
	 * @var string
	 */
	protected $icon = 'box';

	/**
	 * اولویت.
	 *
	 * @var int
	 */
	protected $priority = 20;

	/**
	 * رنگ.
	 *
	 * @var string
	 */
	protected $color = '#8b5cf6';

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->title       = __( 'افزودن محصول', 'product-wizard' );
		$this->description = __( 'ثبت محصول در چند گام ساده', 'product-wizard' );
	}

	/**
	 * دارایی‌ها.
	 *
	 * @return array
	 */
	public function get_assets() {
		return array(
			array(
				'handle' => 'pw-module-product',
				'src'    => PW_URL . 'assets/js/modules/product.js',
			),
		);
	}

	/**
	 * داده‌های JS.
	 *
	 * @return array
	 */
	public function get_js_data() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

		$post_type = PW_Helpers::product_post_type();

		$data = array(
			'editId'     => $edit_id,
			'postType'   => 'product',
			'hasWoo'     => PW_Helpers::has_woocommerce(),
			'currency'   => PW_Helpers::get_currency_symbol(),
			'taxonomies' => PW_Helpers::get_taxonomies_for( $post_type ),
			'attributes' => PW_Attribute_Service::get_all(),
			'canPublish' => current_user_can( 'publish_posts' ),
		);

		if ( PW_Helpers::has_woocommerce() ) {
			$classes = array();
			$terms   = get_terms( array( 'taxonomy' => 'product_shipping_class', 'hide_empty' => false ) );
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$classes[] = array( 'id' => $term->term_id, 'name' => $term->name );
				}
			}
			$data['shippingClasses'] = $classes;
			$data['weightUnit']      = get_option( 'woocommerce_weight_unit', 'kg' );
			$data['dimensionUnit']   = get_option( 'woocommerce_dimension_unit', 'cm' );
		}

		return $data;
	}

	/**
	 * تعریف گام‌ها.
	 *
	 * @return array
	 */
	public function get_steps() {
		$steps = array(
			array(
				'id'          => 'basics',
				'title'       => __( 'اطلاعات پایه', 'product-wizard' ),
				'description' => __( 'نام و توضیحات محصول', 'product-wizard' ),
				'icon'        => 'edit',
			),
			array(
				'id'          => 'media',
				'title'       => __( 'تصاویر', 'product-wizard' ),
				'description' => __( 'تصویر شاخص و گالری', 'product-wizard' ),
				'icon'        => 'image',
			),
			array(
				'id'          => 'pricing',
				'title'       => __( 'قیمت و موجودی', 'product-wizard' ),
				'description' => __( 'قیمت، تخفیف و انبار', 'product-wizard' ),
				'icon'        => 'money',
			),
			array(
				'id'          => 'organize',
				'title'       => __( 'دسته‌بندی', 'product-wizard' ),
				'description' => __( 'دسته‌ها و برچسب‌ها', 'product-wizard' ),
				'icon'        => 'tag',
			),
			array(
				'id'          => 'attributes',
				'title'       => __( 'ویژگی‌ها', 'product-wizard' ),
				'description' => __( 'رنگ، سایز و…', 'product-wizard' ),
				'icon'        => 'sliders',
			),
			array(
				'id'          => 'shipping',
				'title'       => __( 'حمل‌ونقل', 'product-wizard' ),
				'description' => __( 'وزن و ابعاد', 'product-wizard' ),
				'icon'        => 'truck',
			),
			array(
				'id'          => 'review',
				'title'       => __( 'بازبینی و انتشار', 'product-wizard' ),
				'description' => __( 'بررسی نهایی', 'product-wizard' ),
				'icon'        => 'check',
			),
		);

		if ( ! PW_Helpers::has_woocommerce() ) {
			$steps = array_values(
				array_filter(
					$steps,
					static function ( $step ) {
						return ! in_array( $step['id'], array( 'pricing', 'attributes', 'shipping' ), true );
					}
				)
			);
		}

		/**
		 * فیلتر گام‌های ویزارد محصول — برای افزودن گام سفارشی.
		 *
		 * @param array $steps گام‌ها.
		 */
		return apply_filters( 'pw_product_wizard_steps', $steps );
	}

	/**
	 * رندر.
	 *
	 * @return void
	 */
	public function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$steps   = $this->get_steps();
		$has_woo = PW_Helpers::has_woocommerce();

		$renderer = new PW_Wizard_Renderer( $steps, 'product' );
		$renderer->set_edit_id( $edit_id );

		$renderer->open();

		foreach ( $steps as $index => $step ) {
			$renderer->open_panel( $index );
			$method = 'render_step_' . $step['id'];

			if ( method_exists( $this, $method ) ) {
				$this->$method();
			} else {
				/**
				 * رندر گام سفارشی.
				 *
				 * @param array $step  گام.
				 * @param int   $index اندیس.
				 */
				do_action( 'pw_product_wizard_step_' . $step['id'], $step, $index );
			}

			$renderer->close_panel();
		}

		$renderer->close( $has_woo );
	}

	/**
	 * گام ۱: اطلاعات پایه.
	 *
	 * @return void
	 */
	protected function render_step_basics() {
		?>
		<div class="pw-notice pw-notice--info">
			<?php PW_Icons::render( 'info', 18 ); ?>
			<span><?php esc_html_e( 'یک نام گویا و توضیح کامل، شانس دیده‌شدن محصول شما را افزایش می‌دهد.', 'product-wizard' ); ?></span>
		</div>

		<div class="pw-field">
			<label class="pw-label" for="pw-title">
				<?php esc_html_e( 'نام محصول', 'product-wizard' ); ?><span class="pw-req">*</span>
			</label>
			<input type="text" id="pw-title" class="pw-input" data-field="title" data-required
				placeholder="<?php esc_attr_e( 'مثلاً: کفش ورزشی مردانه مدل آلفا', 'product-wizard' ); ?>" autocomplete="off">
			<span class="pw-hint" id="pw-title-counter"><?php esc_html_e( 'بین ۱۰ تا ۷۰ کاراکتر توصیه می‌شود.', 'product-wizard' ); ?></span>
		</div>

		<div class="pw-field">
			<label class="pw-label" for="pw-excerpt"><?php esc_html_e( 'توضیح کوتاه', 'product-wizard' ); ?></label>
			<textarea id="pw-excerpt" class="pw-textarea" data-field="excerpt" rows="3"
				placeholder="<?php esc_attr_e( 'خلاصه‌ای جذاب از محصول در یک تا دو جمله…', 'product-wizard' ); ?>"></textarea>
			<span class="pw-hint"><?php esc_html_e( 'در صفحه محصول کنار قیمت نمایش داده می‌شود.', 'product-wizard' ); ?></span>
		</div>

		<div class="pw-field">
			<label class="pw-label" for="pw-content"><?php esc_html_e( 'توضیحات کامل', 'product-wizard' ); ?></label>
			<div class="pw-editor-wrap">
				<?php
				wp_editor(
					'',
					'pw-content',
					array(
						'textarea_name' => 'pw_content',
						'textarea_rows' => 12,
						'media_buttons' => true,
						'teeny'         => false,
						'quicktags'     => true,
					)
				);
				?>
			</div>
		</div>

		<div class="pw-field">
			<label class="pw-label" for="pw-slug"><?php esc_html_e( 'نامک (آدرس)', 'product-wizard' ); ?></label>
			<input type="text" id="pw-slug" class="pw-input" data-field="slug" dir="ltr"
				placeholder="<?php esc_attr_e( 'به‌صورت خودکار ساخته می‌شود', 'product-wizard' ); ?>">
		</div>
		<?php
	}

	/**
	 * گام ۲: تصاویر.
	 *
	 * @return void
	 */
	protected function render_step_media() {
		?>
		<div class="pw-grid pw-grid--2">
			<div>
				<div class="pw-section__title">
					<?php PW_Icons::render( 'image', 18 ); ?>
					<?php esc_html_e( 'تصویر شاخص', 'product-wizard' ); ?>
				</div>
				<div id="pw-thumb-box">
					<div class="pw-image-picker" id="pw-thumb-picker">
						<div class="pw-image-picker__icon"><?php PW_Icons::render( 'upload', 32 ); ?></div>
						<div class="pw-image-picker__text">
							<strong><?php esc_html_e( 'انتخاب تصویر اصلی', 'product-wizard' ); ?></strong><br>
							<?php esc_html_e( 'ابعاد پیشنهادی: ۸۰۰×۸۰۰ پیکسل', 'product-wizard' ); ?>
						</div>
					</div>
				</div>
			</div>

			<div>
				<div class="pw-section__title">
					<?php PW_Icons::render( 'layers', 18 ); ?>
					<?php esc_html_e( 'گالری تصاویر', 'product-wizard' ); ?>
				</div>
				<div class="pw-gallery" id="pw-gallery">
					<div class="pw-gallery__add" id="pw-gallery-add">
						<?php PW_Icons::render( 'plus', 24 ); ?>
					</div>
				</div>
				<span class="pw-hint"><?php esc_html_e( 'برای نمایش زوایای مختلف محصول چند تصویر اضافه کنید.', 'product-wizard' ); ?></span>
			</div>
		</div>
		<?php
	}

	/**
	 * گام ۳: قیمت و موجودی.
	 *
	 * @return void
	 */
	protected function render_step_pricing() {
		$currency = PW_Helpers::get_currency_symbol();
		?>
		<div class="pw-section">
			<div class="pw-section__title">
				<?php PW_Icons::render( 'money', 18 ); ?>
				<?php esc_html_e( 'قیمت‌گذاری', 'product-wizard' ); ?>
			</div>

			<div class="pw-grid pw-grid--2">
				<div class="pw-field">
					<label class="pw-label" for="pw-regular-price">
						<?php esc_html_e( 'قیمت اصلی', 'product-wizard' ); ?><span class="pw-req">*</span>
					</label>
					<div class="pw-input-group">
						<input type="text" id="pw-regular-price" class="pw-input pw-price-input" data-field="regularPrice"
							inputmode="numeric" dir="ltr" placeholder="0">
						<span class="pw-input-group__suffix"><?php echo esc_html( $currency ); ?></span>
					</div>
				</div>

				<div class="pw-field">
					<label class="pw-label" for="pw-sale-price"><?php esc_html_e( 'قیمت با تخفیف', 'product-wizard' ); ?></label>
					<div class="pw-input-group">
						<input type="text" id="pw-sale-price" class="pw-input pw-price-input" data-field="salePrice"
							inputmode="numeric" dir="ltr" placeholder="0">
						<span class="pw-input-group__suffix"><?php echo esc_html( $currency ); ?></span>
					</div>
					<span class="pw-hint" id="pw-discount-hint"></span>
				</div>
			</div>
		</div>

		<div class="pw-section">
			<div class="pw-section__title">
				<?php PW_Icons::render( 'box', 18 ); ?>
				<?php esc_html_e( 'انبارداری', 'product-wizard' ); ?>
			</div>

			<div class="pw-grid pw-grid--2">
				<div class="pw-field">
					<label class="pw-label" for="pw-sku"><?php esc_html_e( 'کد محصول (SKU)', 'product-wizard' ); ?></label>
					<input type="text" id="pw-sku" class="pw-input" data-field="sku" dir="ltr"
						placeholder="<?php esc_attr_e( 'مثلاً: SHOE-ALPHA-42', 'product-wizard' ); ?>">
				</div>

				<div class="pw-field">
					<label class="pw-label" for="pw-stock-status"><?php esc_html_e( 'وضعیت موجودی', 'product-wizard' ); ?></label>
					<select id="pw-stock-status" class="pw-select" data-field="stockStatus">
						<option value="instock"><?php esc_html_e( 'موجود در انبار', 'product-wizard' ); ?></option>
						<option value="outofstock"><?php esc_html_e( 'ناموجود', 'product-wizard' ); ?></option>
						<option value="onbackorder"><?php esc_html_e( 'پیش‌سفارش', 'product-wizard' ); ?></option>
					</select>
				</div>
			</div>

			<div class="pw-field">
				<label class="pw-switch">
					<input type="checkbox" id="pw-manage-stock" data-field="manageStock">
					<span class="pw-switch__track"></span>
					<span><?php esc_html_e( 'مدیریت تعداد موجودی', 'product-wizard' ); ?></span>
				</label>
			</div>

			<div class="pw-field pw-hidden" id="pw-stock-qty-field">
				<label class="pw-label" for="pw-stock"><?php esc_html_e( 'تعداد موجودی', 'product-wizard' ); ?></label>
				<input type="number" id="pw-stock" class="pw-input" data-field="stock" min="0" dir="ltr" value="0" style="max-width:200px">
			</div>
		</div>
		<?php
	}

	/**
	 * گام ۴: دسته‌بندی.
	 *
	 * @return void
	 */
	protected function render_step_organize() {
		?>
		<div class="pw-notice pw-notice--info">
			<?php PW_Icons::render( 'info', 18 ); ?>
			<span><?php esc_html_e( 'دسته‌بندی درست باعث می‌شود مشتریان محصول شما را راحت‌تر پیدا کنند.', 'product-wizard' ); ?></span>
		</div>

		<div id="pw-taxonomies"></div>
		<?php
	}

	/**
	 * گام ۵: ویژگی‌ها.
	 *
	 * @return void
	 */
	protected function render_step_attributes() {
		?>
		<div class="pw-flex pw-items-center pw-justify-between pw-mb-3" style="flex-wrap:wrap;gap:10px">
			<div>
				<div style="font-weight:700;font-size:14px"><?php esc_html_e( 'ویژگی‌های محصول', 'product-wizard' ); ?></div>
				<div class="pw-text-muted pw-text-sm"><?php esc_html_e( 'مانند رنگ، سایز، جنس و…', 'product-wizard' ); ?></div>
			</div>
			<div class="pw-flex pw-gap-2">
				<button type="button" class="pw-btn pw-btn--secondary pw-btn--sm" id="pw-add-global-attr">
					<?php PW_Icons::render( 'plus', 15 ); ?>
					<?php esc_html_e( 'ویژگی سراسری', 'product-wizard' ); ?>
				</button>
				<button type="button" class="pw-btn pw-btn--secondary pw-btn--sm" id="pw-add-custom-attr">
					<?php PW_Icons::render( 'plus', 15 ); ?>
					<?php esc_html_e( 'ویژگی سفارشی', 'product-wizard' ); ?>
				</button>
			</div>
		</div>

		<div id="pw-attributes-list"></div>
		<?php
	}

	/**
	 * گام ۶: حمل‌ونقل.
	 *
	 * @return void
	 */
	protected function render_step_shipping() {
		$weight_unit = get_option( 'woocommerce_weight_unit', 'kg' );
		$dim_unit    = get_option( 'woocommerce_dimension_unit', 'cm' );
		?>
		<div class="pw-field">
			<label class="pw-switch">
				<input type="checkbox" id="pw-virtual" data-field="virtual">
				<span class="pw-switch__track"></span>
				<span><?php esc_html_e( 'محصول مجازی است (نیازی به ارسال ندارد)', 'product-wizard' ); ?></span>
			</label>
		</div>

		<div id="pw-shipping-fields">
			<div class="pw-section">
				<div class="pw-section__title">
					<?php PW_Icons::render( 'truck', 18 ); ?>
					<?php esc_html_e( 'وزن و ابعاد', 'product-wizard' ); ?>
				</div>

				<div class="pw-field">
					<label class="pw-label" for="pw-weight">
						<?php
						/* translators: %s: unit */
						printf( esc_html__( 'وزن (%s)', 'product-wizard' ), esc_html( $weight_unit ) );
						?>
					</label>
					<input type="text" id="pw-weight" class="pw-input" data-field="weight" dir="ltr" placeholder="0" style="max-width:220px">
				</div>

				<div class="pw-grid pw-grid--3">
					<div class="pw-field">
						<label class="pw-label" for="pw-length"><?php esc_html_e( 'طول', 'product-wizard' ); ?> (<?php echo esc_html( $dim_unit ); ?>)</label>
						<input type="text" id="pw-length" class="pw-input" data-field="length" dir="ltr" placeholder="0">
					</div>
					<div class="pw-field">
						<label class="pw-label" for="pw-width"><?php esc_html_e( 'عرض', 'product-wizard' ); ?> (<?php echo esc_html( $dim_unit ); ?>)</label>
						<input type="text" id="pw-width" class="pw-input" data-field="width" dir="ltr" placeholder="0">
					</div>
					<div class="pw-field">
						<label class="pw-label" for="pw-height"><?php esc_html_e( 'ارتفاع', 'product-wizard' ); ?> (<?php echo esc_html( $dim_unit ); ?>)</label>
						<input type="text" id="pw-height" class="pw-input" data-field="height" dir="ltr" placeholder="0">
					</div>
				</div>

				<div class="pw-field">
					<label class="pw-label" for="pw-shipping-class"><?php esc_html_e( 'کلاس حمل‌ونقل', 'product-wizard' ); ?></label>
					<select id="pw-shipping-class" class="pw-select" data-field="shippingClass" style="max-width:320px">
						<option value=""><?php esc_html_e( 'بدون کلاس', 'product-wizard' ); ?></option>
					</select>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * گام آخر: بازبینی.
	 *
	 * @return void
	 */
	protected function render_step_review() {
		?>
		<div class="pw-grid pw-grid--2" style="align-items:start">
			<div>
				<div class="pw-section__title">
					<?php PW_Icons::render( 'list', 18 ); ?>
					<?php esc_html_e( 'خلاصه اطلاعات', 'product-wizard' ); ?>
				</div>
				<div class="pw-review" id="pw-review-list"></div>
			</div>

			<div>
				<div class="pw-section__title">
					<?php PW_Icons::render( 'eye', 18 ); ?>
					<?php esc_html_e( 'پیش‌نمایش', 'product-wizard' ); ?>
				</div>
				<div id="pw-preview"></div>

				<div class="pw-field pw-mt-3">
					<label class="pw-label" for="pw-status"><?php esc_html_e( 'وضعیت انتشار', 'product-wizard' ); ?></label>
					<select id="pw-status" class="pw-select" data-field="status">
						<option value="draft"><?php esc_html_e( 'ذخیره به‌عنوان پیش‌نویس', 'product-wizard' ); ?></option>
						<?php if ( current_user_can( 'publish_posts' ) ) : ?>
							<option value="publish"><?php esc_html_e( 'انتشار فوری', 'product-wizard' ); ?></option>
						<?php endif; ?>
						<option value="pending"><?php esc_html_e( 'ارسال برای بازبینی', 'product-wizard' ); ?></option>
					</select>
				</div>
			</div>
		</div>
		<?php
	}
}
