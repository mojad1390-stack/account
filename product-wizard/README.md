# جادوگر محصول (Product Wizard)

افزونه وردپرس با داشبورد اختصاصی **تمام‌صفحه** برای افزودن گام‌به‌گام محصول و نوشته — بدون نمایش هیچ منو یا نوار ابزار وردپرس.

---

## ✨ امکانات

| بخش | توضیح |
|---|---|
| **ویزارد محصول** | ۷ گام: اطلاعات پایه ← تصاویر ← قیمت و موجودی ← دسته‌بندی ← ویژگی‌ها ← حمل‌ونقل ← بازبینی |
| **ویزارد نوشته** | ۴ گام: عنوان و متن ← تصویر شاخص ← دسته و برچسب ← بازبینی |
| **مدیریت محتوا** | لیست، جست‌وجو، فیلتر وضعیت، ویرایش و حذف محصولات و نوشته‌ها |
| **دسته‌بندی‌ها** | ساخت، ویرایش و حذف دسته‌ها و برچسب‌ها به‌صورت درختی |
| **ویژگی‌ها** | مدیریت کامل ویژگی‌های سراسری ووکامرس و مقادیر آن‌ها |
| **داشبورد** | آمار زنده، دسترسی سریع و آخرین موارد |

### ویژگی‌های رابط کاربری
- تمام‌صفحه و مستقل از قالب مدیریت وردپرس
- راست‌چین کامل با فونت وزیرمتن
- حالت روشن/تیره با تشخیص خودکار
- ۵ رنگ‌بندی قابل انتخاب
- واکنش‌گرا (موبایل، تبلت، دسکتاپ)
- ذخیره خودکار پیش‌نویس و بازیابی آن
- پیش‌نمایش زنده محصول
- محاسبه خودکار درصد تخفیف
- جداکننده هزارگان و تبدیل ارقام فارسی
- میان‌بر `Ctrl+S` برای ذخیره

---

## 📦 نصب

1. پوشه `product-wizard` را در مسیر `wp-content/plugins/` قرار دهید.
2. از پیشخوان وردپرس → **افزونه‌ها** → «جادوگر محصول» را فعال کنید.
3. از منوی راست، روی **جادوگر محصول** کلیک کنید یا مستقیم به این آدرس بروید:

```
https://example.com/wp-admin/admin.php?pw_app=dashboard
```

### آدرس‌های مستقیم

| صفحه | آدرس |
|---|---|
| داشبورد | `admin.php?pw_app=dashboard` |
| افزودن محصول | `admin.php?pw_app=product` |
| ویرایش محصول | `admin.php?pw_app=product&id=123` |
| افزودن نوشته | `admin.php?pw_app=post` |
| مدیریت محتوا | `admin.php?pw_app=library` |
| دسته‌بندی‌ها | `admin.php?pw_app=taxonomy` |
| ویژگی‌ها | `admin.php?pw_app=attributes` |

> ووکامرس **اختیاری** است. بدون آن، ماژول محصول روی نوشته‌ها کار می‌کند و گام‌های قیمت/ویژگی/حمل‌ونقل مخفی می‌شوند.

---

## 🧩 معماری ماژولار

```
product-wizard/
├── product-wizard.php          # فایل اصلی
├── includes/
│   ├── class-pw-autoloader.php     # بارگذار خودکار کلاس‌ها
│   ├── class-pw-plugin.php         # هسته
│   ├── class-pw-modules.php        # رجیستری ماژول‌ها
│   ├── class-pw-router.php         # روتر تمام‌صفحه
│   ├── class-pw-rest.php           # REST API
│   ├── class-pw-assets.php         # مدیریت CSS/JS
│   ├── class-pw-wizard-renderer.php# رندرکننده مشترک ویزارد
│   ├── class-pw-icons.php          # آیکون‌های SVG
│   ├── abstracts/
│   │   └── class-pw-module.php     # کلاس پایه ماژول
│   └── services/
│       ├── class-pw-data.php           # لایه داده
│       ├── class-pw-product-service.php# ذخیره محصول
│       └── class-pw-attribute-service.php
├── modules/                    # ← ماژول‌ها اینجا
│   ├── dashboard/  product/  post/
│   ├── library/  taxonomy/  attributes/
│   └── example/                # الگوی ماژول جدید
├── assets/css/  assets/js/
└── templates/
```

هر پوشه داخل `modules/` به‌صورت خودکار در مسیر بارگذاری کلاس‌ها ثبت می‌شود.

---

## 🔧 ساخت ماژول جدید

### گام ۱ — کلاس ماژول

فایل `modules/reports/class-pw-module-reports.php`:

```php
<?php
defined( 'ABSPATH' ) || exit;

class PW_Module_Reports extends PW_Module {

	protected $id         = 'reports';   // آدرس: ?pw_app=reports
	protected $icon       = 'chart';     // از PW_Icons::paths()
	protected $priority   = 70;          // ترتیب در منو
	protected $color      = '#14b8a6';
	protected $capability = 'edit_posts';

	public function __construct() {
		$this->title       = 'گزارش‌ها';
		$this->description = 'آمار فروش و بازدید';
	}

	/** فایل‌های JS/CSS اختصاصی */
	public function get_assets() {
		return array(
			array( 'handle' => 'pw-module-reports', 'src' => PW_URL . 'assets/js/modules/reports.js' ),
		);
	}

	/** داده‌های ارسالی به JS → window.PW_MODULE_DATA */
	public function get_js_data() {
		return array( 'range' => 30 );
	}

	/** مسیرهای REST اختصاصی */
	public function get_rest_routes() {
		return array(
			array(
				'route'    => 'reports/sales',
				'methods'  => 'GET',
				'callback' => array( $this, 'rest_sales' ),
			),
		);
	}

	public function rest_sales( $request ) {
		return rest_ensure_response( array( 'total' => 1250000 ) );
	}

	/** خروجی HTML ماژول */
	public function render() {
		?>
		<div data-pw-module="reports">
			<div class="pw-card">
				<div class="pw-card__head"><h2>گزارش فروش</h2></div>
				<div class="pw-card__body" id="pw-reports-body"></div>
			</div>
		</div>
		<?php
	}
}
```

### گام ۲ — ثبت ماژول

در `functions.php` قالب یا افزونه‌ای دیگر:

```php
add_action( 'pw_register_modules', function () {
	pw_register_module( 'PW_Module_Reports' );
} );
```

> اگر پوشه ماژول را داخل `modules/` گذاشته باشید، بارگذاری کلاس خودکار است و فقط همین ثبت کافی است.
>
> برای ماژول خارج از پوشه افزونه، مسیر را اضافه کنید:
> ```php
> PW_Autoloader::add_path( get_stylesheet_directory() . '/pw-modules/' );
> ```

### گام ۳ — جاوااسکریپت ماژول

فایل `assets/js/modules/reports.js`:

```js
PW.module('reports', function (root, data) {
	PW.api.get('reports/sales').then(function (res) {
		PW.$('#pw-reports-body', root).textContent =
			'مجموع فروش: ' + PW.utils.formatNumber(res.total);
	});
});
```

---

## 🪄 ساخت ویزارد در ماژول دلخواه

```php
public function render() {
	$steps = array(
		array( 'title' => 'گام یک', 'description' => 'توضیح کوتاه' ),
		array( 'title' => 'گام دو', 'description' => 'توضیح کوتاه' ),
		array( 'title' => 'پایان',  'description' => 'بازبینی' ),
	);

	$wizard = new PW_Wizard_Renderer( $steps, $this->get_id() );
	$wizard->open();

	foreach ( $steps as $index => $step ) {
		$wizard->open_panel( $index );
		// محتوای هر گام
		echo '<div class="pw-field">…</div>';
		$wizard->close_panel();
	}

	$wizard->close( false ); // false = بدون دکمه «ذخیره پیش‌نویس»
}
```

سمت JS:

```js
PW.module('my-module', function (root, data) {
	var steps = PW.$$('[data-step-index]', root).map(function (btn, i) {
		return {
			index: i,
			validate: function (state, panel) {
				// true = معتبر | string = پیام خطا | false = خطای عمومی
				return true;
			}
		};
	});

	var wizard = PW.wizard({
		root: root,
		steps: steps,
		initialState: {},
		onStepChange: function (index) {},
		onFinish: function (state) {
			PW.api.save(state).then(function () {
				PW.ui.toast('ذخیره شد', 'success');
			});
		}
	});
});
```

---

## 🎨 API جاوااسکریپت

### `PW.utils`
| متد | کاربرد |
|---|---|
| `esc(str)` | فرار از HTML |
| `debounce(fn, ms)` | تاخیر در اجرا |
| `formatNumber(n)` | جداکننده هزارگان |
| `unformatNumber(s)` | حذف جداکننده |
| `fixDigits(s)` | تبدیل ارقام فارسی/عربی به انگلیسی |
| `slugify(text)` | ساخت نامک |
| `icon(name, size)` | آیکون SVG |
| `url(moduleId, params)` | ساخت آدرس داشبورد |
| `store/recall/forget` | حافظه محلی |

### `PW.ui`
| متد | کاربرد |
|---|---|
| `toast(msg, type)` | اعلان (`success`/`error`/`warning`/`info`) |
| `modal({title, content, footer})` | مودال |
| `confirm({message})` | پنجره تایید (Promise) |
| `prompt({label})` | ورودی متنی (Promise) |
| `selectMedia({multiple, onSelect})` | کتابخانه رسانه وردپرس |
| `setLoading(btn, bool)` | حالت بارگذاری دکمه |
| `validate(scope)` | اعتبارسنجی `[data-required]` |
| `checkbox/toggle/statusBadge` | المان‌های آماده |
| `pagination({page, pages, onChange})` | صفحه‌بندی |
| `empty({icon, title, message})` | حالت خالی |

### `PW.api`
```js
PW.api.get(path, params)      PW.api.post(path, body)      PW.api.del(path, params)
PW.api.stats()                PW.api.items({type, search, status, page})
PW.api.item(id)               PW.api.save(payload)         PW.api.remove(id)
PW.api.terms({taxonomy})      PW.api.saveTerm(body)        PW.api.deleteTerm(id, tax)
PW.api.attributes()           PW.api.saveAttribute(body)   PW.api.deleteAttribute(id)
```

### `PW.events`
```js
PW.events.on('wizard:change', function (state) { … });
PW.events.emit('my:event', payload);
```

---

## 🪝 قلاب‌های PHP

### اکشن‌ها
| قلاب | کاربرد |
|---|---|
| `pw_register_modules` | ثبت ماژول جدید |
| `pw_loaded` | افزونه کامل بارگذاری شد |
| `pw_before_render_app` | پیش از رندر صفحه |
| `pw_enqueue_assets` | افزودن CSS/JS |
| `pw_before_module_content` / `pw_after_module_content` | تزریق HTML |
| `pw_item_saved` | پس از ذخیره محصول/نوشته |
| `pw_product_saved` | پس از ذخیره محصول ووکامرس |
| `pw_register_rest_routes` | ثبت مسیر REST |
| `pw_footer` | پیش از پایان `body` |

### فیلترها
| قلاب | کاربرد |
|---|---|
| `pw_modules` | تغییر لیست ماژول‌ها |
| `pw_icons` | افزودن آیکون SVG |
| `pw_js_data` | تغییر داده‌های `PW_DATA` |
| `pw_settings` | تغییر تنظیمات |
| `pw_access_roles` | نقش‌های دارای دسترسی |
| `pw_product_post_type` | نوع پست محصول |
| `pw_product_wizard_steps` | گام‌های ویزارد محصول |
| `pw_post_wizard_steps` | گام‌های ویزارد نوشته |
| `pw_library_types` | انواع محتوا در مدیریت |
| `pw_dashboard_stats` | آمار داشبورد |
| `pw_format_post` | داده‌های هر آیتم |

### نمونه: افزودن گام سفارشی به ویزارد محصول

```php
// ۱. افزودن گام
add_filter( 'pw_product_wizard_steps', function ( $steps ) {
	array_splice( $steps, 2, 0, array( array(
		'id'          => 'seo',
		'title'       => 'تنظیمات سئو',
		'description' => 'عنوان و توضیح متا',
	) ) );
	return $steps;
} );

// ۲. رندر محتوای گام
add_action( 'pw_product_wizard_step_seo', function () {
	?>
	<div class="pw-field">
		<label class="pw-label">عنوان متا</label>
		<input type="text" id="pw-meta-title" class="pw-input">
	</div>
	<?php
} );

// ۳. ذخیره داده
add_action( 'pw_item_saved', function ( $id, $params ) {
	if ( isset( $params['customMeta']['meta_title'] ) ) {
		update_post_meta( $id, '_meta_title', sanitize_text_field( $params['customMeta']['meta_title'] ) );
	}
}, 10, 2 );
```

---

## 🎨 کلاس‌های CSS آماده

```
دکمه‌ها   .pw-btn  .pw-btn--primary|secondary|ghost|success|danger  .pw-btn--sm|lg|block
کارت      .pw-card  .pw-card__head  .pw-card__body  .pw-card__foot
فرم       .pw-field  .pw-label  .pw-input  .pw-textarea  .pw-select  .pw-hint
شبکه      .pw-grid  .pw-grid--2|3|4
جدول      .pw-table  .pw-table-wrap  .pw-row-btn
برچسب     .pw-badge  .pw-badge--success|warning|danger|info|muted
هشدار     .pw-notice  .pw-notice--info|warning|success|danger
تراشه     .pw-chips  .pw-chip  .pw-chip--outline|selectable
ویزارد    .pw-wizard  .pw-steps  .pw-step  .pw-progress  .pw-step-panel
```

متغیرهای رنگ: `--pw-primary`, `--pw-surface`, `--pw-border`, `--pw-text`, `--pw-text-muted`, `--pw-success`, `--pw-danger` …

---

## 🔐 دسترسی‌ها

| نقش | دسترسی پیش‌فرض |
|---|---|
| مدیرکل | همه بخش‌ها |
| ویرایشگر | همه بخش‌ها |
| مدیر فروشگاه | همه بخش‌ها |
| نویسنده | فقط با `edit_posts` |

سطح دسترسی اختصاصی: `pw_access_dashboard`

```php
add_filter( 'pw_access_roles', function ( $roles ) {
	$roles[] = 'author';
	return $roles;
} );
```

---

## 📋 نیازمندی‌ها

- وردپرس **۵.۸** یا بالاتر
- PHP **۷.۴** یا بالاتر
- ووکامرس (اختیاری — برای امکانات فروشگاهی)

---

## 📄 مجوز

GPL-2.0-or-later
