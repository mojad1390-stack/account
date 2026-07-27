<?php
/**
 * ماژول افزودن/ویرایش نوشته به صورت گام‌به‌گام.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module_Post
 */
class PW_Module_Post extends PW_Module {

	/**
	 * شناسه.
	 *
	 * @var string
	 */
	protected $id = 'post';

	/**
	 * آیکون.
	 *
	 * @var string
	 */
	protected $icon = 'post';

	/**
	 * اولویت.
	 *
	 * @var int
	 */
	protected $priority = 30;

	/**
	 * رنگ.
	 *
	 * @var string
	 */
	protected $color = '#0ea5e9';

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->title       = __( 'افزودن نوشته', 'product-wizard' );
		$this->description = __( 'انتشار مطلب در چند گام', 'product-wizard' );
	}

	/**
	 * دارایی‌ها.
	 *
	 * @return array
	 */
	public function get_assets() {
		return array(
			array(
				'handle' => 'pw-module-post',
				'src'    => PW_URL . 'assets/js/modules/post.js',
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

		return array(
			'editId'     => $edit_id,
			'postType'   => 'post',
			'taxonomies' => PW_Helpers::get_taxonomies_for( 'post' ),
			'canPublish' => current_user_can( 'publish_posts' ),
		);
	}

	/**
	 * گام‌ها.
	 *
	 * @return array
	 */
	public function get_steps() {
		$steps = array(
			array(
				'id'          => 'content',
				'title'       => __( 'عنوان و متن', 'product-wizard' ),
				'description' => __( 'محتوای اصلی نوشته', 'product-wizard' ),
			),
			array(
				'id'          => 'media',
				'title'       => __( 'تصویر شاخص', 'product-wizard' ),
				'description' => __( 'تصویر اصلی مطلب', 'product-wizard' ),
			),
			array(
				'id'          => 'organize',
				'title'       => __( 'دسته و برچسب', 'product-wizard' ),
				'description' => __( 'ساماندهی مطلب', 'product-wizard' ),
			),
			array(
				'id'          => 'review',
				'title'       => __( 'بازبینی و انتشار', 'product-wizard' ),
				'description' => __( 'بررسی نهایی', 'product-wizard' ),
			),
		);

		/**
		 * فیلتر گام‌های ویزارد نوشته.
		 *
		 * @param array $steps گام‌ها.
		 */
		return apply_filters( 'pw_post_wizard_steps', $steps );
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

		$renderer = new PW_Wizard_Renderer( $steps, 'post' );
		$renderer->set_edit_id( $edit_id );
		$renderer->open();

		foreach ( $steps as $index => $step ) {
			$renderer->open_panel( $index );
			$method = 'render_step_' . $step['id'];

			if ( method_exists( $this, $method ) ) {
				$this->$method();
			} else {
				/**
				 * رندر گام سفارشی نوشته.
				 *
				 * @param array $step  گام.
				 * @param int   $index اندیس.
				 */
				do_action( 'pw_post_wizard_step_' . $step['id'], $step, $index );
			}

			$renderer->close_panel();
		}

		$renderer->close( true );
	}

	/**
	 * گام محتوا.
	 *
	 * @return void
	 */
	protected function render_step_content() {
		?>
		<div class="pw-field">
			<label class="pw-label" for="pw-title">
				<?php esc_html_e( 'عنوان نوشته', 'product-wizard' ); ?><span class="pw-req">*</span>
			</label>
			<input type="text" id="pw-title" class="pw-input" data-field="title" data-required
				placeholder="<?php esc_attr_e( 'یک عنوان جذاب بنویسید…', 'product-wizard' ); ?>" autocomplete="off"
				style="font-size:16px;font-weight:600">
			<span class="pw-hint" id="pw-title-counter"></span>
		</div>

		<div class="pw-field">
			<label class="pw-label" for="pw-content"><?php esc_html_e( 'متن نوشته', 'product-wizard' ); ?></label>
			<div class="pw-editor-wrap">
				<?php
				wp_editor(
					'',
					'pw-content',
					array(
						'textarea_name' => 'pw_content',
						'textarea_rows' => 18,
						'media_buttons' => true,
						'quicktags'     => true,
					)
				);
				?>
			</div>
		</div>

		<div class="pw-grid pw-grid--2">
			<div class="pw-field">
				<label class="pw-label" for="pw-excerpt"><?php esc_html_e( 'چکیده', 'product-wizard' ); ?></label>
				<textarea id="pw-excerpt" class="pw-textarea" data-field="excerpt" rows="3"
					placeholder="<?php esc_attr_e( 'خلاصه‌ای از مطلب برای نمایش در آرشیو…', 'product-wizard' ); ?>"></textarea>
			</div>

			<div class="pw-field">
				<label class="pw-label" for="pw-slug"><?php esc_html_e( 'نامک (آدرس)', 'product-wizard' ); ?></label>
				<input type="text" id="pw-slug" class="pw-input" data-field="slug" dir="ltr"
					placeholder="<?php esc_attr_e( 'به‌صورت خودکار ساخته می‌شود', 'product-wizard' ); ?>">
			</div>
		</div>
		<?php
	}

	/**
	 * گام تصویر.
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
							<strong><?php esc_html_e( 'انتخاب تصویر شاخص', 'product-wizard' ); ?></strong><br>
							<?php esc_html_e( 'ابعاد پیشنهادی: ۱۲۰۰×۶۳۰ پیکسل', 'product-wizard' ); ?>
						</div>
					</div>
				</div>
			</div>
			<div>
				<div class="pw-notice pw-notice--info">
					<?php PW_Icons::render( 'info', 18 ); ?>
					<span><?php esc_html_e( 'تصویر شاخص در شبکه‌های اجتماعی و آرشیو سایت نمایش داده می‌شود و تاثیر زیادی روی نرخ کلیک دارد.', 'product-wizard' ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * گام دسته‌بندی.
	 *
	 * @return void
	 */
	protected function render_step_organize() {
		?>
		<div id="pw-taxonomies"></div>
		<?php
	}

	/**
	 * گام بازبینی.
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
