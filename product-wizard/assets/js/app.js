/**
 * Product Wizard — بوت اپلیکیشن و موتور ویزارد
 *
 * @package ProductWizard
 */
(function (window, document) {
	'use strict';

	var PW = window.PW;
	var $ = PW.$;
	var $$ = PW.$$;
	var utils = PW.utils;

	/* ------------------------------------------------------------------ */
	/* شِل: سایدبار، تم، منوی کاربر                                        */
	/* ------------------------------------------------------------------ */
	function initShell() {
		var sidebar = $('#pw-sidebar');
		var overlay = $('#pw-sidebar-overlay');
		var toggleBtn = $('#pw-sidebar-toggle');
		var closeBtn = $('#pw-sidebar-close');

		function openSidebar() {
			sidebar && sidebar.classList.add('is-open');
			overlay && overlay.classList.add('is-open');
		}

		function closeSidebar() {
			sidebar && sidebar.classList.remove('is-open');
			overlay && overlay.classList.remove('is-open');
		}

		toggleBtn && toggleBtn.addEventListener('click', openSidebar);
		closeBtn && closeBtn.addEventListener('click', closeSidebar);
		overlay && overlay.addEventListener('click', closeSidebar);

		// منوی کاربر.
		var userMenu = $('#pw-user-menu');
		if (userMenu) {
			var userBtn = $('.pw-user__btn', userMenu);
			userBtn && userBtn.addEventListener('click', function (e) {
				e.stopPropagation();
				userMenu.classList.toggle('is-open');
			});
			document.addEventListener('click', function () {
				userMenu.classList.remove('is-open');
			});
		}

		// حالت تیره.
		initTheme();

		// میان‌برهای صفحه‌کلید.
		document.addEventListener('keydown', function (e) {
			if ((e.ctrlKey || e.metaKey) && e.key === 's') {
				var saveBtn = $('[data-pw-save]');
				if (saveBtn) {
					e.preventDefault();
					saveBtn.click();
				}
			}
			if (e.key === 'Escape') {
				closeSidebar();
			}
		});
	}

	function initTheme() {
		var mode = (PW.data.settings && PW.data.settings.dark_mode) || 'auto';
		var stored = utils.recall('dark', null);

		function apply(dark) {
			document.body.classList.toggle('pw-dark', !!dark);
		}

		if (stored !== null) {
			apply(stored);
		} else if (mode === 'dark') {
			apply(true);
		} else if (mode === 'light') {
			apply(false);
		} else {
			apply(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
		}

		var btn = $('#pw-theme-toggle');
		btn && btn.addEventListener('click', function () {
			var next = !document.body.classList.contains('pw-dark');
			apply(next);
			utils.store('dark', next);
		});
	}

	/* ------------------------------------------------------------------ */
	/* موتور ویزارد                                                        */
	/* ------------------------------------------------------------------ */
	/**
	 * ساخت یک ویزارد.
	 *
	 * @param {Object} config پیکربندی.
	 * @return {Object} نمونه ویزارد.
	 */
	function createWizard(config) {
		config = config || {};

		var steps = config.steps || [];
		var current = 0;
		var completed = {};
		var state = config.initialState || {};
		var dirty = false;

		var root = config.root || $('#pw-content');
		var stepButtons = [];

		var api = {
			/**
			 * وضعیت فعلی.
			 *
			 * @return {Object} state.
			 */
			getState: function () {
				return state;
			},

			/**
			 * به‌روزرسانی وضعیت.
			 *
			 * @param {Object} patch تغییرات.
			 * @return {void}
			 */
			setState: function (patch) {
				Object.assign(state, patch);
				dirty = true;
				PW.events.emit('wizard:change', state);
				if (typeof config.onChange === 'function') {
					config.onChange(state);
				}
			},

			/**
			 * شماره گام جاری.
			 *
			 * @return {number} index.
			 */
			getCurrent: function () {
				return current;
			},

			/**
			 * تعداد گام‌ها.
			 *
			 * @return {number} count.
			 */
			count: function () {
				return steps.length;
			},

			goTo: goTo,
			next: next,
			prev: prev,
			markClean: function () {
				dirty = false;
			},
			isDirty: function () {
				return dirty;
			},
			refreshUI: refreshUI
		};

		/**
		 * رفتن به گام مشخص.
		 *
		 * @param {number}  index    اندیس.
		 * @param {boolean} validateBefore اعتبارسنجی گام فعلی.
		 * @return {boolean} موفقیت.
		 */
		function goTo(index, validateBefore) {
			if (index < 0 || index >= steps.length) {
				return false;
			}

			// حرکت به جلو نیازمند اعتبارسنجی است.
			if (validateBefore !== false && index > current) {
				for (var i = current; i < index; i++) {
					if (!validateStep(i)) {
						goTo(i, false);
						return false;
					}
					completed[i] = true;
				}
			}

			current = index;
			refreshUI();

			if (typeof config.onStepChange === 'function') {
				config.onStepChange(current, steps[current]);
			}

			// اسکرول به بالای پنل.
			var panel = $('.pw-wizard__panel', root);
			if (panel) {
				var top = panel.getBoundingClientRect().top + window.pageYOffset - 90;
				window.scrollTo({ top: top > 0 ? top : 0, behavior: 'smooth' });
			}

			return true;
		}

		/**
		 * اعتبارسنجی یک گام.
		 *
		 * @param {number} index اندیس.
		 * @return {boolean} معتبر بودن.
		 */
		function validateStep(index) {
			var step = steps[index];
			if (!step) {
				return true;
			}

			var panel = $('[data-step-panel="' + index + '"]', root);

			// اعتبارسنجی پیش‌فرض فیلدهای الزامی.
			if (panel && !PW.ui.validate(panel)) {
				PW.ui.toast('لطفاً فیلدهای الزامی را تکمیل کنید.', 'warning');
				markError(index, true);
				return false;
			}

			// اعتبارسنجی سفارشی.
			if (typeof step.validate === 'function') {
				var result = step.validate(state, panel);
				if (result !== true) {
					if (typeof result === 'string') {
						PW.ui.toast(result, 'warning');
					}
					markError(index, true);
					return false;
				}
			}

			markError(index, false);
			return true;
		}

		function markError(index, hasError) {
			if (stepButtons[index]) {
				stepButtons[index].classList.toggle('is-error', !!hasError);
			}
		}

		function next() {
			if (!validateStep(current)) {
				return false;
			}

			completed[current] = true;

			if (typeof config.onStepComplete === 'function') {
				config.onStepComplete(current, state);
			}

			if (current < steps.length - 1) {
				return goTo(current + 1, false);
			}

			// آخرین گام → پایان.
			if (typeof config.onFinish === 'function') {
				config.onFinish(state, api);
			}
			return true;
		}

		function prev() {
			return goTo(current - 1, false);
		}

		/**
		 * به‌روزرسانی رابط.
		 *
		 * @return {void}
		 */
		function refreshUI() {
			// پنل‌ها.
			$$('[data-step-panel]', root).forEach(function (panel) {
				panel.classList.toggle('is-active', Number(panel.dataset.stepPanel) === current);
			});

			// دکمه‌های مرحله.
			stepButtons.forEach(function (btn, index) {
				btn.classList.toggle('is-active', index === current);
				btn.classList.toggle('is-done', !!completed[index] && index !== current);
			});

			// پیشرفت: تعداد گام‌های تکمیل‌شده نسبت به کل.
			var doneCount = Object.keys(completed).filter(function (key) {
				return completed[key];
			}).length;
			var percent = Math.min(100, Math.round((doneCount / steps.length) * 100));

			var bar = $('.pw-progress__bar', root);
			if (bar) {
				bar.style.width = percent + '%';
			}

			var fa = function (value) {
				return Number(value).toLocaleString('fa-IR', { useGrouping: false });
			};

			var counter = $('[data-progress-count]', root);
			if (counter) {
				counter.textContent = fa(current + 1) + ' از ' + fa(steps.length);
			}

			var percentLabel = $('[data-progress-percent]', root);
			if (percentLabel) {
				percentLabel.textContent = fa(percent) + '٪';
			}

			var badgeEl2 = $('[data-step-badge]', root);
			if (badgeEl2) {
				badgeEl2.textContent = 'گام ' + fa(current + 1);
			}

			// دکمه‌های ناوبری.
			var prevBtn = $('[data-wizard-prev]', root);
			if (prevBtn) {
				prevBtn.classList.toggle('pw-hidden', current === 0);
			}

			var nextBtn = $('[data-wizard-next]', root);
			var finishBtn = $('[data-wizard-finish]', root);
			var isLast = current === steps.length - 1;

			if (nextBtn) {
				nextBtn.classList.toggle('pw-hidden', isLast);
			}
			if (finishBtn) {
				finishBtn.classList.toggle('pw-hidden', !isLast);
			}

			// عنوان پنل.
			var step = steps[current];
			var titleEl = $('[data-step-title]', root);
			if (titleEl && step) {
				titleEl.textContent = step.title || '';
			}
			var descEl = $('[data-step-desc]', root);
			if (descEl && step) {
				descEl.textContent = step.description || '';
			}
			if (typeof config.onRender === 'function') {
				config.onRender(current, state);
			}
		}

		/* --- اتصال رویدادها --- */
		stepButtons = $$('[data-step-index]', root);

		stepButtons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var target = Number(btn.dataset.stepIndex);
				if (target <= current || completed[target - 1] || target === current + 1) {
					goTo(target);
				} else {
					PW.ui.toast('ابتدا گام‌های قبلی را تکمیل کنید.', 'info');
				}
			});
		});

		var nextButton = $('[data-wizard-next]', root);
		nextButton && nextButton.addEventListener('click', function () {
			next();
		});

		var prevButton = $('[data-wizard-prev]', root);
		prevButton && prevButton.addEventListener('click', function () {
			prev();
		});

		var finishButton = $('[data-wizard-finish]', root);
		finishButton && finishButton.addEventListener('click', function () {
			next();
		});

		// هشدار خروج.
		if (config.warnOnExit !== false) {
			window.addEventListener('beforeunload', function (e) {
				if (dirty) {
					e.preventDefault();
					e.returnValue = '';
				}
			});
		}

		refreshUI();

		return api;
	}

	/* ------------------------------------------------------------------ */
	/* ابزار: ذخیره خودکار                                                 */
	/* ------------------------------------------------------------------ */
	/**
	 * ایجاد ذخیره‌کننده خودکار پیش‌نویس در حافظه محلی.
	 *
	 * @param {string}   key    کلید یکتا.
	 * @param {Function} getter تابع دریافت داده.
	 * @return {Object} کنترلر.
	 */
	function createAutosave(key, getter) {
		var timer = null;
		var badge = $('[data-autosave-badge]');

		function save() {
			try {
				utils.store('draft_' + key, { data: getter(), time: Date.now() });
				if (badge) {
					badge.textContent = '✓ ' + utils.t('draftSaved');
					badge.classList.remove('is-hidden');
					setTimeout(function () {
						badge.classList.add('is-hidden');
					}, 2600);
				}
			} catch (e) { /* بی‌صدا */ }
		}

		return {
			start: function (interval) {
				this.stop();
				timer = setInterval(save, interval || 45000);
			},
			stop: function () {
				if (timer) {
					clearInterval(timer);
					timer = null;
				}
			},
			saveNow: save,
			restore: function () {
				var stored = utils.recall('draft_' + key, null);
				if (!stored || !stored.data) {
					return null;
				}
				// پیش‌نویس‌های قدیمی‌تر از ۷ روز نادیده گرفته می‌شوند.
				if (Date.now() - stored.time > 7 * 24 * 3600 * 1000) {
					utils.forget('draft_' + key);
					return null;
				}
				return stored;
			},
			clear: function () {
				utils.forget('draft_' + key);
			}
		};
	}

	/* ------------------------------------------------------------------ */
	/* خروجی                                                               */
	/* ------------------------------------------------------------------ */
	PW.wizard = createWizard;
	PW.autosave = createAutosave;

	/* ------------------------------------------------------------------ */
	/* بوت                                                                 */
	/* ------------------------------------------------------------------ */
	function boot() {
		initShell();
		PW.bootAll();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})(window, document);
