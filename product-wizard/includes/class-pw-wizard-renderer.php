<?php
/**
 * رندرکننده مشترک ویزارد گام‌به‌گام.
 *
 * ماژول‌های جدید می‌توانند از این کلاس برای ساخت ویزارد استفاده کنند.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Wizard_Renderer
 */
class PW_Wizard_Renderer {

	/**
	 * گام‌ها.
	 *
	 * @var array
	 */
	protected $steps = array();

	/**
	 * شناسه ماژول.
	 *
	 * @var string
	 */
	protected $module_id = '';

	/**
	 * شناسه در حال ویرایش.
	 *
	 * @var int
	 */
	protected $edit_id = 0;

	/**
	 * سازنده.
	 *
	 * @param array  $steps     گام‌ها.
	 * @param string $module_id شناسه ماژول.
	 */
	public function __construct( $steps, $module_id ) {
		$this->steps     = $steps;
		$this->module_id = $module_id;
	}

	/**
	 * تعیین شناسه ویرایش.
	 *
	 * @param int $id شناسه.
	 * @return void
	 */
	public function set_edit_id( $id ) {
		$this->edit_id = (int) $id;
	}

	/**
	 * شروع ویزارد؛ سایدبار مراحل و ابتدای پنل.
	 *
	 * @return void
	 */
	public function open() {
		$total = count( $this->steps );
		?>
		<div class="pw-wizard" data-pw-module="<?php echo esc_attr( $this->module_id ); ?>" data-edit-id="<?php echo esc_attr( $this->edit_id ); ?>">

			<!-- ستون مراحل -->
			<div class="pw-steps">
				<div class="pw-steps__head">
					<h3><?php echo $this->edit_id ? esc_html__( 'ویرایش', 'product-wizard' ) : esc_html__( 'مراحل ثبت', 'product-wizard' ); ?></h3>
					<p><?php esc_html_e( 'گام‌ها را به ترتیب تکمیل کنید', 'product-wizard' ); ?></p>
				</div>

				<div class="pw-progress-label">
					<span data-progress-count>۱ از <?php echo esc_html( $total ); ?></span>
					<span data-progress-percent>۰٪</span>
				</div>
				<div class="pw-progress">
					<div class="pw-progress__bar"></div>
				</div>

				<div class="pw-step-list">
					<?php foreach ( $this->steps as $index => $step ) : ?>
						<button type="button" class="pw-step <?php echo 0 === $index ? 'is-active' : ''; ?>" data-step-index="<?php echo esc_attr( $index ); ?>">
							<span class="pw-step__num">
								<span class="pw-step__num-text"><?php echo esc_html( $index + 1 ); ?></span>
								<span class="pw-step__num-check"><?php PW_Icons::render( 'check', 15 ); ?></span>
							</span>
							<span class="pw-step__body">
								<span class="pw-step__title"><?php echo esc_html( $step['title'] ); ?></span>
								<?php if ( ! empty( $step['description'] ) ) : ?>
									<span class="pw-step__desc"><?php echo esc_html( $step['description'] ); ?></span>
								<?php endif; ?>
							</span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- پنل محتوا -->
			<div class="pw-wizard__panel">
				<div class="pw-panel__head">
					<span class="pw-panel__badge" data-step-badge><?php esc_html_e( 'گام ۱', 'product-wizard' ); ?></span>
					<h2 data-step-title><?php echo esc_html( $this->steps[0]['title'] ); ?></h2>
					<p data-step-desc><?php echo esc_html( isset( $this->steps[0]['description'] ) ? $this->steps[0]['description'] : '' ); ?></p>
				</div>

				<div class="pw-panel__body">
		<?php
	}

	/**
	 * شروع پنل یک گام.
	 *
	 * @param int $index اندیس.
	 * @return void
	 */
	public function open_panel( $index ) {
		printf(
			'<div class="pw-step-panel %s" data-step-panel="%d">',
			0 === (int) $index ? 'is-active' : '',
			(int) $index
		);
	}

	/**
	 * پایان پنل یک گام.
	 *
	 * @return void
	 */
	public function close_panel() {
		echo '</div>';
	}

	/**
	 * پایان ویزارد؛ فوتر ناوبری.
	 *
	 * @param bool $show_draft نمایش دکمه ذخیره پیش‌نویس.
	 * @return void
	 */
	public function close( $show_draft = true ) {
		?>
				</div><!-- .pw-panel__body -->

				<div class="pw-wizard__foot">
					<button type="button" class="pw-btn pw-btn--secondary pw-hidden" data-wizard-prev>
						<?php PW_Icons::render( 'arrowRight', 16 ); ?>
						<?php esc_html_e( 'مرحله قبل', 'product-wizard' ); ?>
					</button>

					<span class="pw-autosave-badge is-hidden" data-autosave-badge></span>

					<span class="pw-spacer"></span>

					<?php if ( $show_draft ) : ?>
						<button type="button" class="pw-btn pw-btn--ghost" data-wizard-draft data-pw-save>
							<?php PW_Icons::render( 'save', 16 ); ?>
							<?php esc_html_e( 'ذخیره پیش‌نویس', 'product-wizard' ); ?>
						</button>
					<?php endif; ?>

					<button type="button" class="pw-btn pw-btn--primary" data-wizard-next>
						<?php esc_html_e( 'مرحله بعد', 'product-wizard' ); ?>
						<?php PW_Icons::render( 'arrowLeft', 16 ); ?>
					</button>

					<button type="button" class="pw-btn pw-btn--success pw-hidden" data-wizard-finish>
						<?php PW_Icons::render( 'check', 16 ); ?>
						<?php echo $this->edit_id ? esc_html__( 'ذخیره تغییرات', 'product-wizard' ) : esc_html__( 'ثبت نهایی', 'product-wizard' ); ?>
					</button>
				</div>
			</div><!-- .pw-wizard__panel -->
		</div><!-- .pw-wizard -->
		<?php
	}
}
