/**
 * Product Wizard — هسته جاوااسکریپت
 * ابزارهای پایه، API، رویدادها و رجیستری ماژول‌ها.
 *
 * @package ProductWizard
 */
(function (window, document) {
	'use strict';

	var DATA = window.PW_DATA || {};

	/* ------------------------------------------------------------------ */
	/* انتخابگرها                                                          */
	/* ------------------------------------------------------------------ */
	function $(selector, context) {
		return (context || document).querySelector(selector);
	}

	function $$(selector, context) {
		return Array.prototype.slice.call((context || document).querySelectorAll(selector));
	}

	/**
	 * ساخت المان.
	 *
	 * @param {string} tag   نام تگ یا 'div.class#id'.
	 * @param {Object} attrs ویژگی‌ها.
	 * @param {*}      kids  فرزندان.
	 * @return {HTMLElement} المان.
	 */
	function el(tag, attrs, kids) {
		var parts = tag.split(/([.#])/);
		var node = document.createElement(parts[0] || 'div');

		for (var i = 1; i < parts.length; i += 2) {
			if (parts[i] === '.') {
				node.classList.add(parts[i + 1]);
			} else if (parts[i] === '#') {
				node.id = parts[i + 1];
			}
		}

		if (attrs) {
			Object.keys(attrs).forEach(function (key) {
				var value = attrs[key];
				if (value === null || value === undefined || value === false) {
					return;
				}
				if (key === 'class' || key === 'className') {
					node.className += (node.className ? ' ' : '') + value;
				} else if (key === 'html') {
					node.innerHTML = value;
				} else if (key === 'text') {
					node.textContent = value;
				} else if (key === 'style' && typeof value === 'object') {
					Object.assign(node.style, value);
				} else if (key === 'dataset' && typeof value === 'object') {
					Object.assign(node.dataset, value);
				} else if (key.indexOf('on') === 0 && typeof value === 'function') {
					node.addEventListener(key.slice(2).toLowerCase(), value);
				} else {
					node.setAttribute(key, value === true ? '' : value);
				}
			});
		}

		appendChildren(node, kids);

		return node;
	}

	function appendChildren(node, kids) {
		if (kids === null || kids === undefined || kids === false) {
			return;
		}
		if (Array.isArray(kids)) {
			kids.forEach(function (kid) {
				appendChildren(node, kid);
			});
			return;
		}
		if (kids instanceof Node) {
			node.appendChild(kids);
			return;
		}
		node.appendChild(document.createTextNode(String(kids)));
	}

	/* ------------------------------------------------------------------ */
	/* ابزارها                                                             */
	/* ------------------------------------------------------------------ */
	var utils = {
		/**
		 * فرار از HTML.
		 *
		 * @param {string} str متن.
		 * @return {string} خروجی امن.
		 */
		esc: function (str) {
			var div = document.createElement('div');
			div.textContent = str === null || str === undefined ? '' : String(str);
			return div.innerHTML;
		},

		/**
		 * تاخیر در اجرا.
		 *
		 * @param {Function} fn   تابع.
		 * @param {number}   wait میلی‌ثانیه.
		 * @return {Function} تابع debounce شده.
		 */
		debounce: function (fn, wait) {
			var timer;
			return function () {
				var ctx = this;
				var args = arguments;
				clearTimeout(timer);
				timer = setTimeout(function () {
					fn.apply(ctx, args);
				}, wait || 300);
			};
		},

		/**
		 * تبدیل ارقام فارسی/عربی به انگلیسی.
		 *
		 * @param {string} value مقدار.
		 * @return {string} خروجی.
		 */
		fixDigits: function (value) {
			if (value === null || value === undefined) {
				return '';
			}
			return String(value)
				.replace(/[\u06F0-\u06F9]/g, function (c) { return String.fromCharCode(c.charCodeAt(0) - 1728); })
				.replace(/[\u0660-\u0669]/g, function (c) { return String.fromCharCode(c.charCodeAt(0) - 1584); });
		},

		/**
		 * جداکننده هزارگان.
		 *
		 * @param {number|string} value مقدار.
		 * @return {string} خروجی.
		 */
		formatNumber: function (value) {
			var num = utils.fixDigits(value).replace(/[^\d.-]/g, '');
			if (num === '' || isNaN(num)) {
				return '';
			}
			var parts = String(num).split('.');
			parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
			return parts.join('.');
		},

		/**
		 * حذف جداکننده.
		 *
		 * @param {string} value مقدار.
		 * @return {string} خروجی.
		 */
		unformatNumber: function (value) {
			return utils.fixDigits(value).replace(/[^\d.-]/g, '');
		},

		/**
		 * ساخت نامک از عنوان.
		 *
		 * @param {string} text متن.
		 * @return {string} نامک.
		 */
		slugify: function (text) {
			return String(text)
				.trim()
				.toLowerCase()
				.replace(/[\s\u200c]+/g, '-')
				.replace(/[^\u0600-\u06FFa-z0-9-]/g, '')
				.replace(/-+/g, '-')
				.replace(/^-|-$/g, '');
		},

		/**
		 * ذخیره در حافظه محلی.
		 *
		 * @param {string} key   کلید.
		 * @param {*}      value مقدار.
		 * @return {void}
		 */
		store: function (key, value) {
			try {
				window.localStorage.setItem('pw_' + key, JSON.stringify(value));
			} catch (e) { /* بی‌صدا */ }
		},

		/**
		 * خواندن از حافظه محلی.
		 *
		 * @param {string} key      کلید.
		 * @param {*}      fallback پیش‌فرض.
		 * @return {*} مقدار.
		 */
		recall: function (key, fallback) {
			try {
				var raw = window.localStorage.getItem('pw_' + key);
				return raw === null ? fallback : JSON.parse(raw);
			} catch (e) {
				return fallback;
			}
		},

		/**
		 * حذف از حافظه محلی.
		 *
		 * @param {string} key کلید.
		 * @return {void}
		 */
		forget: function (key) {
			try {
				window.localStorage.removeItem('pw_' + key);
			} catch (e) { /* بی‌صدا */ }
		},

		/**
		 * آیکون SVG.
		 *
		 * @param {string} name نام.
		 * @param {number} size اندازه.
		 * @return {string} کد SVG.
		 */
		icon: function (name, size) {
			var paths = window.PW_ICONS || {};
			var path = paths[name] || paths.box || '';
			return '<svg class="pw-icon" width="' + (size || 20) + '" height="' + (size || 20) +
				'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" ' +
				'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
		},

		/**
		 * ترجمه.
		 *
		 * @param {string} key      کلید.
		 * @param {string} fallback پیش‌فرض.
		 * @return {string} متن.
		 */
		t: function (key, fallback) {
			return (DATA.i18n && DATA.i18n[key]) || fallback || key;
		},

		/**
		 * شناسه یکتا.
		 *
		 * @return {string} شناسه.
		 */
		uid: function () {
			return 'pw' + Math.random().toString(36).slice(2, 10);
		},

		/**
		 * ساخت آدرس یک ماژول در داشبورد.
		 *
		 * @param {string} moduleId شناسه ماژول.
		 * @param {Object} params   پارامترهای اضافه.
		 * @return {string} آدرس.
		 */
		url: function (moduleId, params) {
			var base = DATA.baseUrl || '';
			var url;

			try {
				url = new URL(base, window.location.origin);
			} catch (e) {
				return base;
			}

			url.searchParams.set('pw_app', moduleId || 'dashboard');

			Object.keys(params || {}).forEach(function (key) {
				var value = params[key];
				if (value === null || value === undefined || value === '') {
					url.searchParams.delete(key);
				} else {
					url.searchParams.set(key, value);
				}
			});

			return url.toString();
		}
	};

	/* ------------------------------------------------------------------ */
	/* API                                                                 */
	/* ------------------------------------------------------------------ */
	var api = {
		/**
		 * درخواست پایه.
		 *
		 * @param {string} path    مسیر.
		 * @param {Object} options گزینه‌ها.
		 * @return {Promise} نتیجه.
		 */
		request: function (path, options) {
			options = options || {};

			var url = DATA.restUrl.replace(/\/$/, '') + '/' + String(path).replace(/^\//, '');

			if (options.params) {
				var query = Object.keys(options.params)
					.filter(function (key) {
						return options.params[key] !== undefined && options.params[key] !== null && options.params[key] !== '';
					})
					.map(function (key) {
						return encodeURIComponent(key) + '=' + encodeURIComponent(options.params[key]);
					})
					.join('&');
				if (query) {
					url += (url.indexOf('?') === -1 ? '?' : '&') + query;
				}
			}

			var config = {
				method: options.method || 'GET',
				headers: Object.assign(
					{
						'Content-Type': 'application/json',
						'X-WP-Nonce': DATA.nonce
					},
					options.headers || {}
				),
				credentials: 'same-origin'
			};

			if (options.body) {
				config.body = JSON.stringify(options.body);
			}

			return window.fetch(url, config).then(function (response) {
				return response.json().then(function (json) {
					if (!response.ok) {
						var error = new Error((json && json.message) || utils.t('error'));
						error.code = json && json.code;
						error.status = response.status;
						error.data = json;
						throw error;
					}
					return json;
				}).catch(function (err) {
					if (err instanceof SyntaxError) {
						throw new Error(utils.t('error'));
					}
					throw err;
				});
			});
		},

		get: function (path, params) {
			return api.request(path, { method: 'GET', params: params });
		},

		post: function (path, body) {
			return api.request(path, { method: 'POST', body: body });
		},

		del: function (path, params) {
			return api.request(path, { method: 'DELETE', params: params });
		},

		// میان‌برها.
		stats: function () { return api.get('stats'); },
		items: function (params) { return api.get('items', params); },
		item: function (id) { return api.get('item/' + id); },
		save: function (body) { return api.post('save', body); },
		remove: function (id, force) { return api.del('item/' + id, { force: force ? 1 : 0 }); },
		terms: function (params) { return api.get('terms', params); },
		saveTerm: function (body) { return api.post('terms', body); },
		deleteTerm: function (id, taxonomy) { return api.del('terms/' + id, { taxonomy: taxonomy }); },
		attributes: function () { return api.get('attributes'); },
		saveAttribute: function (body) { return api.post('attributes', body); },
		deleteAttribute: function (id) { return api.del('attributes/' + id); }
	};

	/* ------------------------------------------------------------------ */
	/* رویدادها                                                            */
	/* ------------------------------------------------------------------ */
	var listeners = {};

	var events = {
		/**
		 * اشتراک.
		 *
		 * @param {string}   name    نام رویداد.
		 * @param {Function} handler هندلر.
		 * @return {Function} تابع لغو اشتراک.
		 */
		on: function (name, handler) {
			(listeners[name] = listeners[name] || []).push(handler);
			return function () {
				events.off(name, handler);
			};
		},

		/**
		 * لغو اشتراک.
		 *
		 * @param {string}   name    نام.
		 * @param {Function} handler هندلر.
		 * @return {void}
		 */
		off: function (name, handler) {
			if (!listeners[name]) {
				return;
			}
			listeners[name] = listeners[name].filter(function (fn) {
				return fn !== handler;
			});
		},

		/**
		 * انتشار.
		 *
		 * @param {string} name    نام.
		 * @param {*}      payload داده.
		 * @return {void}
		 */
		emit: function (name, payload) {
			(listeners[name] || []).forEach(function (fn) {
				try {
					fn(payload);
				} catch (e) {
					window.console && window.console.error('[PW]', name, e);
				}
			});
		}
	};

	/* ------------------------------------------------------------------ */
	/* رجیستری ماژول‌های جاوااسکریپت                                       */
	/* ------------------------------------------------------------------ */
	var registry = {};
	var booted = false;

	/**
	 * ثبت ماژول JS.
	 *
	 * @param {string}   id    شناسه (باید با شناسه ماژول PHP یکی باشد).
	 * @param {Function} setup تابع راه‌اندازی که با (root, data) صدا زده می‌شود.
	 * @return {void}
	 */
	function registerModule(id, setup) {
		registry[id] = setup;
		if (booted) {
			bootModule(id);
		}
	}

	function bootModule(id) {
		var setup = registry[id];
		if (typeof setup !== 'function') {
			return;
		}

		var root = document.querySelector('[data-pw-module="' + id + '"]') || document.getElementById('pw-content');

		try {
			setup(root, window.PW_MODULE_DATA || {});
		} catch (e) {
			window.console && window.console.error('[PW] module "' + id + '" failed:', e);
		}
	}

	/**
	 * بوت همه ماژول‌های ثبت‌شده مربوط به صفحه جاری.
	 *
	 * @return {void}
	 */
	function bootAll() {
		booted = true;
		if (DATA.current && registry[DATA.current]) {
			bootModule(DATA.current);
		}
		// ماژول‌هایی که به صورت عمومی ثبت شده‌اند (مانند ابزارهای مشترک).
		Object.keys(registry).forEach(function (id) {
			if (id !== DATA.current && id.indexOf('global:') === 0) {
				bootModule(id);
			}
		});
		events.emit('booted', DATA);
	}

	/* ------------------------------------------------------------------ */
	/* خروجی عمومی                                                         */
	/* ------------------------------------------------------------------ */
	window.PW = {
		data: DATA,
		$: $,
		$$: $$,
		el: el,
		utils: utils,
		api: api,
		events: events,
		module: registerModule,
		bootAll: bootAll,
		registry: registry
	};
})(window, document);
