/**
 * Product Wizard — کامپوننت‌های رابط کاربری
 *
 * @package ProductWizard
 */
(function (window, document) {
	'use strict';

	var PW = window.PW;
	var el = PW.el;
	var utils = PW.utils;

	/* ------------------------------------------------------------------ */
	/* اعلان (Toast)                                                       */
	/* ------------------------------------------------------------------ */
	var ICONS = {
		success: '<path d="M20 6L9 17l-5-5"/>',
		error: '<circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/>',
		warning: '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
		info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>'
	};

	/**
	 * نمایش اعلان.
	 *
	 * @param {string} message پیام.
	 * @param {string} type    نوع: success|error|warning|info.
	 * @param {number} timeout مدت (ms).
	 * @return {HTMLElement} المان توست.
	 */
	function toast(message, type, timeout) {
		type = type || 'info';
		var container = document.getElementById('pw-toasts');
		if (!container) {
			return null;
		}

		var node = el('div.pw-toast', { class: 'pw-toast--' + type }, [
			el('span.pw-toast__icon', {
				html: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
					'stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (ICONS[type] || ICONS.info) + '</svg>'
			}),
			el('span.pw-toast__text', { text: message })
		]);

		container.appendChild(node);

		var remove = function () {
			node.classList.add('is-out');
			setTimeout(function () {
				node.remove();
			}, 250);
		};

		node.addEventListener('click', remove);
		setTimeout(remove, timeout || 3800);

		return node;
	}

	/* ------------------------------------------------------------------ */
	/* مودال                                                               */
	/* ------------------------------------------------------------------ */
	/**
	 * باز کردن مودال.
	 *
	 * @param {Object} options گزینه‌ها: title, content, footer, size, onClose.
	 * @return {Object} کنترلر مودال.
	 */
	function modal(options) {
		options = options || {};

		var root = document.getElementById('pw-modal-root') || document.body;

		var body = el('div.pw-modal__body');
		if (typeof options.content === 'string') {
			body.innerHTML = options.content;
		} else if (options.content) {
			body.appendChild(options.content);
		}

		var box = el('div.pw-modal', { class: options.size === 'lg' ? 'pw-modal--lg' : '' });

		var closeBtn = el('button.pw-modal__close', {
			type: 'button',
			'aria-label': 'بستن',
			html: utils.icon('close', 20)
		});

		box.appendChild(
			el('div.pw-modal__head', {}, [
				el('h3', { text: options.title || '' }),
				closeBtn
			])
		);
		box.appendChild(body);

		var footer = null;
		if (options.footer !== false) {
			footer = el('div.pw-modal__foot');
			if (typeof options.footer === 'string') {
				footer.innerHTML = options.footer;
			} else if (options.footer) {
				footer.appendChild(options.footer);
			}
			box.appendChild(footer);
		}

		var backdrop = el('div.pw-modal-backdrop', {}, box);

		var controller = {
			element: box,
			body: body,
			footer: footer,
			close: function () {
				backdrop.remove();
				document.body.style.overflow = '';
				if (typeof options.onClose === 'function') {
					options.onClose();
				}
			}
		};

		closeBtn.addEventListener('click', controller.close);

		backdrop.addEventListener('click', function (e) {
			if (e.target === backdrop && options.closeOnBackdrop !== false) {
				controller.close();
			}
		});

		document.addEventListener('keydown', function onKey(e) {
			if (e.key === 'Escape') {
				controller.close();
				document.removeEventListener('keydown', onKey);
			}
		});

		root.appendChild(backdrop);
		document.body.style.overflow = 'hidden';

		return controller;
	}

	/**
	 * پنجره تایید.
	 *
	 * @param {Object} options گزینه‌ها.
	 * @return {Promise<boolean>} نتیجه.
	 */
	function confirm(options) {
		if (typeof options === 'string') {
			options = { message: options };
		}
		options = options || {};

		return new Promise(function (resolve) {
			var confirmBtn = el('button.pw-btn', {
				type: 'button',
				class: options.danger === false ? 'pw-btn--primary' : 'pw-btn--danger',
				text: options.confirmText || 'تایید'
			});

			var cancelBtn = el('button.pw-btn.pw-btn--secondary', {
				type: 'button',
				text: options.cancelText || 'انصراف'
			});

			var settled = false;

			var box = modal({
				title: options.title || 'تایید عملیات',
				content: el('p', { text: options.message || utils.t('confirmDelete'), style: { lineHeight: '2' } }),
				footer: el('div.pw-flex.pw-gap-2', {}, [cancelBtn, confirmBtn]),
				onClose: function () {
					if (!settled) {
						settled = true;
						resolve(false);
					}
				}
			});

			confirmBtn.addEventListener('click', function () {
				settled = true;
				box.close();
				resolve(true);
			});

			cancelBtn.addEventListener('click', function () {
				settled = true;
				box.close();
				resolve(false);
			});

			confirmBtn.focus();
		});
	}

	/**
	 * پنجره ورودی متنی.
	 *
	 * @param {Object} options گزینه‌ها.
	 * @return {Promise<string|null>} مقدار.
	 */
	function prompt(options) {
		options = options || {};

		return new Promise(function (resolve) {
			var input = el('input.pw-input', {
				type: 'text',
				value: options.value || '',
				placeholder: options.placeholder || ''
			});

			var okBtn = el('button.pw-btn.pw-btn--primary', { type: 'button', text: options.confirmText || 'ثبت' });
			var cancelBtn = el('button.pw-btn.pw-btn--secondary', { type: 'button', text: 'انصراف' });

			var settled = false;

			var box = modal({
				title: options.title || '',
				content: el('div', {}, [
					options.label ? el('label.pw-label', { text: options.label }) : null,
					input
				]),
				footer: el('div.pw-flex.pw-gap-2', {}, [cancelBtn, okBtn]),
				onClose: function () {
					if (!settled) {
						settled = true;
						resolve(null);
					}
				}
			});

			var submit = function () {
				settled = true;
				box.close();
				resolve(input.value.trim());
			};

			okBtn.addEventListener('click', submit);
			input.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					submit();
				}
			});

			cancelBtn.addEventListener('click', function () {
				settled = true;
				box.close();
				resolve(null);
			});

			setTimeout(function () {
				input.focus();
				input.select();
			}, 60);
		});
	}

	/* ------------------------------------------------------------------ */
	/* کتابخانه رسانه وردپرس                                               */
	/* ------------------------------------------------------------------ */
	var mediaFrames = {};

	/**
	 * باز کردن کتابخانه رسانه.
	 *
	 * @param {Object} options گزینه‌ها: multiple, title, onSelect.
	 * @return {void}
	 */
	function selectMedia(options) {
		options = options || {};

		if (!window.wp || !window.wp.media) {
			toast('کتابخانه رسانه در دسترس نیست.', 'error');
			return;
		}

		var key = options.multiple ? 'multi' : 'single';

		if (!mediaFrames[key]) {
			mediaFrames[key] = window.wp.media({
				title: options.title || utils.t('selectImage'),
				button: { text: options.buttonText || utils.t('useImage') },
				library: { type: 'image' },
				multiple: !!options.multiple
			});
		}

		var frame = mediaFrames[key];

		// حذف هندلرهای قبلی تا فراخوانی تکراری رخ ندهد.
		frame.off('select');

		frame.on('select', function () {
			var selection = frame.state().get('selection');
			var picked = [];

			selection.each(function (attachment) {
				var data = attachment.toJSON();
				var sizes = data.sizes || {};
				picked.push({
					id: data.id,
					url: (sizes.medium && sizes.medium.url) || (sizes.full && sizes.full.url) || data.url,
					thumb: (sizes.thumbnail && sizes.thumbnail.url) || data.url,
					full: data.url,
					title: data.title
				});
			});

			if (typeof options.onSelect === 'function') {
				options.onSelect(options.multiple ? picked : picked[0]);
			}
		});

		frame.open();
	}

	/* ------------------------------------------------------------------ */
	/* اعتبارسنجی فرم                                                      */
	/* ------------------------------------------------------------------ */
	/**
	 * نمایش خطای فیلد.
	 *
	 * @param {HTMLElement} field   فیلد.
	 * @param {string}      message پیام.
	 * @return {void}
	 */
	function setFieldError(field, message) {
		if (!field) {
			return;
		}

		clearFieldError(field);
		field.classList.add('has-error');

		var note = el('span.pw-error-text', { text: message || utils.t('requiredField') });
		note.dataset.pwError = '1';

		if (field.parentNode) {
			field.parentNode.appendChild(note);
		}
	}

	/**
	 * پاک کردن خطای فیلد.
	 *
	 * @param {HTMLElement} field فیلد.
	 * @return {void}
	 */
	function clearFieldError(field) {
		if (!field) {
			return;
		}
		field.classList.remove('has-error');
		if (field.parentNode) {
			PW.$$('[data-pw-error]', field.parentNode).forEach(function (node) {
				node.remove();
			});
		}
	}

	/**
	 * اعتبارسنجی مجموعه‌ای از فیلدها.
	 *
	 * @param {HTMLElement} scope ناحیه.
	 * @return {boolean} معتبر بودن.
	 */
	function validate(scope) {
		var valid = true;

		PW.$$('[data-required]', scope).forEach(function (field) {
			clearFieldError(field);
			var value = (field.value || '').trim();
			if (!value) {
				setFieldError(field, field.dataset.errorMessage || utils.t('requiredField'));
				valid = false;
			}
		});

		return valid;
	}

	/* ------------------------------------------------------------------ */
	/* وضعیت دکمه                                                          */
	/* ------------------------------------------------------------------ */
	/**
	 * قرار دادن دکمه در حالت بارگذاری.
	 *
	 * @param {HTMLElement} button دکمه.
	 * @param {boolean}     state  وضعیت.
	 * @param {string}      text   متن جایگزین.
	 * @return {void}
	 */
	function setLoading(button, state, text) {
		if (!button) {
			return;
		}

		if (state) {
			button.dataset.originalHtml = button.innerHTML;
			button.disabled = true;
			button.innerHTML = '<span class="pw-spinner"></span> ' + utils.esc(text || utils.t('saving'));
		} else {
			button.disabled = false;
			if (button.dataset.originalHtml) {
				button.innerHTML = button.dataset.originalHtml;
				delete button.dataset.originalHtml;
			}
		}
	}

	/* ------------------------------------------------------------------ */
	/* المان‌های آماده                                                     */
	/* ------------------------------------------------------------------ */
	/**
	 * حالت خالی.
	 *
	 * @param {Object} options گزینه‌ها.
	 * @return {HTMLElement} المان.
	 */
	function empty(options) {
		options = options || {};

		return el('div.pw-empty', {}, [
			el('div.pw-empty__icon', { html: utils.icon(options.icon || 'box', 34) }),
			el('h3', { text: options.title || utils.t('noResults') }),
			options.message ? el('p', { text: options.message }) : null,
			options.action || null
		]);
	}

	/**
	 * نمایش بارگذاری.
	 *
	 * @param {string} text متن.
	 * @return {HTMLElement} المان.
	 */
	function loading(text) {
		return el('div.pw-loading', {}, [
			el('span.pw-spinner'),
			el('span', { text: text || utils.t('loading') })
		]);
	}

	/**
	 * چک‌باکس.
	 *
	 * @param {Object} options گزینه‌ها.
	 * @return {HTMLElement} المان.
	 */
	function checkbox(options) {
		options = options || {};

		var input = el('input', {
			type: 'checkbox',
			value: options.value !== undefined ? options.value : '',
			checked: !!options.checked
		});

		if (options.name) {
			input.name = options.name;
		}
		if (options.onChange) {
			input.addEventListener('change', options.onChange);
		}
		if (options.dataset) {
			Object.assign(input.dataset, options.dataset);
		}

		return el('label.pw-check', {}, [
			input,
			el('span.pw-check__box', { html: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>' }),
			el('span', { text: options.label || '' })
		]);
	}

	/**
	 * سوییچ.
	 *
	 * @param {Object} options گزینه‌ها.
	 * @return {HTMLElement} المان.
	 */
	function toggle(options) {
		options = options || {};

		var input = el('input', { type: 'checkbox', checked: !!options.checked });

		if (options.onChange) {
			input.addEventListener('change', options.onChange);
		}
		if (options.dataset) {
			Object.assign(input.dataset, options.dataset);
		}

		return el('label.pw-switch', {}, [
			input,
			el('span.pw-switch__track'),
			el('span', { text: options.label || '' })
		]);
	}

	/**
	 * برچسب وضعیت پست.
	 *
	 * @param {string} status وضعیت.
	 * @return {HTMLElement} المان.
	 */
	function statusBadge(status) {
		var map = {
			publish: { label: 'منتشر شده', type: 'success' },
			draft: { label: 'پیش‌نویس', type: 'muted' },
			pending: { label: 'در انتظار بازبینی', type: 'warning' },
			private: { label: 'خصوصی', type: 'info' },
			future: { label: 'زمان‌بندی شده', type: 'info' },
			trash: { label: 'زباله‌دان', type: 'danger' }
		};

		var info = map[status] || { label: status, type: 'muted' };

		return el('span.pw-badge', { class: 'pw-badge--' + info.type, text: info.label });
	}

	/* ------------------------------------------------------------------ */
	/* صفحه‌بندی                                                           */
	/* ------------------------------------------------------------------ */
	/**
	 * ساخت صفحه‌بندی.
	 *
	 * @param {Object} options گزینه‌ها: page, pages, onChange.
	 * @return {HTMLElement|null} المان.
	 */
	function pagination(options) {
		var page = options.page || 1;
		var pages = options.pages || 1;

		if (pages <= 1) {
			return null;
		}

		var wrap = el('div.pw-pagination');

		var makeBtn = function (label, target, active, disabled) {
			var btn = el('button.pw-page-btn', {
				type: 'button',
				html: label,
				class: active ? 'is-active' : '',
				disabled: disabled || false
			});
			if (!disabled && !active) {
				btn.addEventListener('click', function () {
					options.onChange(target);
				});
			}
			return btn;
		};

		wrap.appendChild(makeBtn(utils.icon('arrowRight', 16), page - 1, false, page <= 1));

		var start = Math.max(1, page - 2);
		var end = Math.min(pages, start + 4);
		start = Math.max(1, end - 4);

		if (start > 1) {
			wrap.appendChild(makeBtn('1', 1, page === 1));
			if (start > 2) {
				wrap.appendChild(el('span.pw-text-muted', { text: '…' }));
			}
		}

		for (var i = start; i <= end; i++) {
			wrap.appendChild(makeBtn(String(i), i, i === page));
		}

		if (end < pages) {
			if (end < pages - 1) {
				wrap.appendChild(el('span.pw-text-muted', { text: '…' }));
			}
			wrap.appendChild(makeBtn(String(pages), pages, page === pages));
		}

		wrap.appendChild(makeBtn(utils.icon('arrowLeft', 16), page + 1, false, page >= pages));

		return wrap;
	}

	/* ------------------------------------------------------------------ */
	/* خروجی                                                               */
	/* ------------------------------------------------------------------ */
	PW.ui = {
		toast: toast,
		modal: modal,
		confirm: confirm,
		prompt: prompt,
		selectMedia: selectMedia,
		setFieldError: setFieldError,
		clearFieldError: clearFieldError,
		validate: validate,
		setLoading: setLoading,
		empty: empty,
		loading: loading,
		checkbox: checkbox,
		toggle: toggle,
		statusBadge: statusBadge,
		pagination: pagination
	};
})(window, document);
