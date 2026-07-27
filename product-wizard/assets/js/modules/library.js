/**
 * Product Wizard — ماژول مدیریت محتوا
 *
 * @package ProductWizard
 */
(function (window, document) {
	'use strict';

	var PW = window.PW;
	var $ = PW.$;
	var el = PW.el;
	var ui = PW.ui;
	var utils = PW.utils;

	PW.module('library', function (root, data) {
		data = data || {};

		var query = {
			type: data.defaultType || 'post',
			search: '',
			status: 'any',
			page: 1,
			per: 12
		};

		var listBox = $('#pw-lib-list', root);
		var pagerBox = $('#pw-lib-pagination', root);
		var typeSelect = $('#pw-lib-type', root);
		var addBtn = $('#pw-lib-add', root);

		/* --- انواع محتوا --- */
		(data.types || []).forEach(function (type) {
			typeSelect.appendChild(el('option', {
				value: type.value,
				text: type.label,
				selected: type.value === query.type
			}));
		});

		function updateAddButton() {
			if (!addBtn) {
				return;
			}
			var target = query.type === 'product' ? 'product' : 'post';
			addBtn.href = utils.url(target);
			var label = query.type === 'product' ? 'محصول جدید' : 'نوشته جدید';
			addBtn.innerHTML = utils.icon('plus', 16) + ' ' + utils.esc(label);
		}

		updateAddButton();

		/* --- بارگذاری --- */
		function load() {
			listBox.innerHTML = '';
			listBox.appendChild(ui.loading());

			PW.api.items(query).then(function (res) {
				render(res);
			}).catch(function (err) {
				listBox.innerHTML = '';
				listBox.appendChild(ui.empty({
					icon: 'warning',
					title: 'خطا در دریافت اطلاعات',
					message: err.message
				}));
			});
		}

		function render(res) {
			listBox.innerHTML = '';
			pagerBox.innerHTML = '';

			if (!res.items.length) {
				var addLink = el('a.pw-btn.pw-btn--primary', {
					href: utils.url(query.type === 'product' ? 'product' : 'post'),
					html: utils.icon('plus', 16) + ' افزودن اولین مورد'
				});

				listBox.appendChild(ui.empty({
					icon: query.type === 'product' ? 'box' : 'post',
					title: query.search ? 'نتیجه‌ای برای جست‌وجوی شما پیدا نشد' : 'هنوز محتوایی ثبت نشده است',
					message: query.search ? 'عبارت دیگری را امتحان کنید.' : 'برای شروع، اولین مورد را اضافه کنید.',
					action: query.search ? null : addLink
				}));
				return;
			}

			var isProduct = query.type === 'product';

			var head = el('tr', {}, [
				el('th', { text: '', style: { width: '60px' } }),
				el('th', { text: 'عنوان' }),
				isProduct && data.hasWoo ? el('th', { text: 'قیمت' }) : null,
				isProduct && data.hasWoo ? el('th', { text: 'موجودی' }) : null,
				el('th', { text: 'وضعیت' }),
				el('th', { text: 'تاریخ' }),
				el('th', { text: 'عملیات', style: { width: '120px' } })
			]);

			var body = el('tbody');

			res.items.forEach(function (item) {
				body.appendChild(renderRow(item, isProduct));
			});

			listBox.appendChild(el('div.pw-table-wrap', {}, [
				el('table.pw-table', {}, [
					el('thead', {}, head),
					body
				])
			]));

			var pager = ui.pagination({
				page: res.page,
				pages: res.pages,
				onChange: function (page) {
					query.page = page;
					load();
					window.scrollTo({ top: 0, behavior: 'smooth' });
				}
			});

			if (pager) {
				pagerBox.appendChild(pager);
			}
		}

		function renderRow(item, isProduct) {
			var editUrl = utils.url(isProduct ? 'product' : 'post', { id: item.id });

			var editBtn = el('a.pw-row-btn', {
				href: editUrl,
				html: utils.icon('edit', 15),
				title: 'ویرایش'
			});

			var viewBtn = el('a.pw-row-btn', {
				href: item.link,
				target: '_blank',
				rel: 'noopener',
				html: utils.icon('eye', 15),
				title: 'مشاهده'
			});

			var actions = [editBtn, viewBtn];

			if (data.canDelete) {
				var deleteBtn = el('button.pw-row-btn.pw-row-btn--danger', {
					type: 'button',
					html: utils.icon('trash', 15),
					title: 'حذف'
				});

				deleteBtn.addEventListener('click', function () {
					ui.confirm({
						title: 'حذف مورد',
						message: '«' + item.title + '» به زباله‌دان منتقل شود؟',
						confirmText: 'حذف'
					}).then(function (yes) {
						if (!yes) {
							return;
						}
						PW.api.remove(item.id).then(function () {
							ui.toast('حذف شد.', 'success');
							load();
						}).catch(function (err) {
							ui.toast(err.message, 'error');
						});
					});
				});

				actions.push(deleteBtn);
			}

			var priceCell = null;
			var stockCell = null;

			if (isProduct && data.hasWoo) {
				priceCell = el('td', {
					text: item.price ? utils.formatNumber(item.price) + ' ' + data.currency : '—'
				});

				var stockText = '—';
				var stockType = 'muted';

				if (item.stock !== null && item.stock !== undefined && item.stock !== '') {
					stockText = item.stock + ' عدد';
					stockType = Number(item.stock) > 0 ? 'success' : 'danger';
				} else if (item.stockStatus) {
					var map = { instock: ['موجود', 'success'], outofstock: ['ناموجود', 'danger'], onbackorder: ['پیش‌سفارش', 'warning'] };
					var found = map[item.stockStatus];
					if (found) {
						stockText = found[0];
						stockType = found[1];
					}
				}

				stockCell = el('td', {}, el('span.pw-badge', { class: 'pw-badge--' + stockType, text: stockText }));
			}

			return el('tr', {}, [
				el('td', {}, item.thumb
					? el('img.pw-table__thumb', { src: item.thumb, alt: '', loading: 'lazy' })
					: el('div.pw-table__placeholder', { html: utils.icon('image', 18) })),
				el('td', {}, [
					el('a', { href: editUrl, style: { fontWeight: '600', color: 'var(--pw-text)' }, text: item.title }),
					item.excerpt ? el('div.pw-text-muted.pw-text-sm.pw-truncate', {
						text: item.excerpt,
						style: { maxWidth: '340px' }
					}) : null
				]),
				priceCell,
				stockCell,
				el('td', {}, ui.statusBadge(item.status)),
				el('td', {}, el('span.pw-text-muted.pw-text-sm', { text: item.date })),
				el('td', {}, el('div.pw-row-actions', {}, actions))
			]);
		}

		/* --- رویدادها --- */
		var searchInput = $('#pw-lib-search', root);
		searchInput && searchInput.addEventListener('input', utils.debounce(function () {
			query.search = searchInput.value;
			query.page = 1;
			load();
		}, 420));

		typeSelect && typeSelect.addEventListener('change', function () {
			query.type = typeSelect.value;
			query.page = 1;
			updateAddButton();
			load();
		});

		var statusSelect = $('#pw-lib-status', root);
		statusSelect && statusSelect.addEventListener('change', function () {
			query.status = statusSelect.value;
			query.page = 1;
			load();
		});

		var refreshBtn = $('#pw-lib-refresh', root);
		refreshBtn && refreshBtn.addEventListener('click', load);

		load();
	});
})(window, document);
