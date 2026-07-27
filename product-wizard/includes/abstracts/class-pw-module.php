<?php
/**
 * کلاس پایه ماژول‌ها.
 *
 * هر ماژول جدید باید از این کلاس ارث‌بری کند.
 *
 * @package ProductWizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PW_Module
 */
abstract class PW_Module {

	/**
	 * شناسه یکتای ماژول (slug مسیر داشبورد).
	 *
	 * @var string
	 */
	protected $id = '';

	/**
	 * عنوان نمایشی.
	 *
	 * @var string
	 */
	protected $title = '';

	/**
	 * توضیح کوتاه.
	 *
	 * @var string
	 */
	protected $description = '';

	/**
	 * نام آیکون (از مجموعه آیکون‌های داخلی PW_Icons).
	 *
	 * @var string
	 */
	protected $icon = 'box';

	/**
	 * اولویت نمایش در منوی کناری (کمتر = بالاتر).
	 *
	 * @var int
	 */
	protected $priority = 50;

	/**
	 * نمایش در منوی کناری؟
	 *
	 * @var bool
	 */
	protected $in_menu = true;

	/**
	 * سطح دسترسی موردنیاز.
	 *
	 * @var string
	 */
	protected $capability = 'edit_posts';

	/**
	 * رنگ نشان‌گر ماژول (برای گرافیک).
	 *
	 * @var string
	 */
	protected $color = '#6366f1';

	/**
	 * دریافت شناسه.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * دریافت عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return $this->title;
	}

	/**
	 * دریافت توضیح.
	 *
	 * @return string
	 */
	public function get_description() {
		return $this->description;
	}

	/**
	 * دریافت آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return $this->icon;
	}

	/**
	 * دریافت رنگ.
	 *
	 * @return string
	 */
	public function get_color() {
		return $this->color;
	}

	/**
	 * دریافت اولویت.
	 *
	 * @return int
	 */
	public function get_priority() {
		return $this->priority;
	}

	/**
	 * آیا در منو نمایش داده شود.
	 *
	 * @return bool
	 */
	public function show_in_menu() {
		return (bool) $this->in_menu;
	}

	/**
	 * سطح دسترسی.
	 *
	 * @return string
	 */
	public function get_capability() {
		return $this->capability;
	}

	/**
	 * آیا کاربر جاری اجازه دسترسی دارد.
	 *
	 * @return bool
	 */
	public function user_can_access() {
		return current_user_can( $this->get_capability() );
	}

	/**
	 * آیا ماژول فعال است (می‌تواند وابستگی‌ها را بررسی کند).
	 *
	 * @return bool
	 */
	public function is_available() {
		return true;
	}

	/**
	 * فایل‌های استایل/اسکریپت اختصاصی ماژول.
	 *
	 * ساختار: array( array( 'handle' => '', 'src' => '', 'deps' => array(), 'type' => 'script|style' ) )
	 *
	 * @return array
	 */
	public function get_assets() {
		return array();
	}

	/**
	 * داده‌هایی که به جاوااسکریپت پاس داده می‌شود.
	 *
	 * @return array
	 */
	public function get_js_data() {
		return array();
	}

	/**
	 * مسیرهای REST اختصاصی ماژول.
	 *
	 * ساختار: array( array( 'route' => 'my/route', 'methods' => 'POST', 'callback' => callable, 'args' => array(), 'capability' => '' ) )
	 *
	 * @return array
	 */
	public function get_rest_routes() {
		return array();
	}

	/**
	 * اجرای قلاب‌های ماژول. در زمان بوت صدا زده می‌شود.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * رندر محتوای ماژول در داشبورد.
	 *
	 * @return void
	 */
	abstract public function render();

	/**
	 * تبدیل به آرایه برای استفاده در JS.
	 *
	 * @return array
	 */
	public function to_array() {
		return array(
			'id'          => $this->get_id(),
			'title'       => $this->get_title(),
			'description' => $this->get_description(),
			'icon'        => $this->get_icon(),
			'color'       => $this->get_color(),
			'priority'    => $this->get_priority(),
			'inMenu'      => $this->show_in_menu(),
			'url'         => PW_Router::get_url( $this->get_id() ),
		);
	}
}
