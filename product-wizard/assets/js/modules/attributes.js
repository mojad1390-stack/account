/**
 * Product Wizard — ماژول ویژگی‌ها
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

	PW.module('attributes', function (root, data) {
		data = data || {};

		var attributes = [];
		var search = '';

		var listBox = $('#pw-attr-list', root);

		function load() {
			listBox.innerHTML = '';
			listBox.appendChild(ui.loading());

			PW.api.attributes().then(function (res) {
				attributes = res || [];
				render();
			}).catch(function (err) {
				listBox.innerHTML = '';
				listBox.appendChild(ui.empty({ icon: 'warning', title: 'خطا', message: err.message }));
			});
		}

		function render() {
			listBox.innerHTML = '';

			var filtered = attributes.filter(function (attr) {
				return !search || attr.name.indexOf(search) !== -1;
			});

			if (!filtered.length) {
				var addBtn = el('button.pw-btn.pw-btn--primary', {
					type: 'button',
					html: utils.icon('plus', 16) + ' ساخت اولین ویژگی'
				});
				addBtn.addEventListener('click', function () {
					openForm();
				});

				listBox.appendChild(el('div.pw-card', {}, ui.empty({
					icon: 'sliders',
					title: search ? 'موردی یافت نشد' : 'هنوز ویژگی‌ای تعریف نشده',
					message: search ? '' : 'ویژگی‌هایی مثل رنگ، سایز یا جنس بسازید.',
					action: search ? null : addBtn
				})));
				return;
			}

			var grid = el('div.pw-grid.pw-grid--2');

			filtered.forEach(function (attr) {
				grid.appendChild(renderCard(attr));
			});

			listBox.appendChild(grid);
		}

		function renderCard(attr) {
			var editBtn = el('button.pw-row-btn', { type: 'button', html: utils.icon('edit', 15), title: 'ویرایش' });
			editBtn.addEventListener('click', function () {
				openForm(attr);
			});

			var deleteBtn = el('button.pw-row-btn.pw-row-btn--danger', { type: 'button', html: utils.icon('trash', 15), title: 'حذف' });
			deleteBtn.addEventListener('click', function () {
				ui.confirm({
					title: 'حذف ویژگی',
					message: 'ویژگی «' + attr.name + '» و همه مقادیر آن حذف شود؟',
					confirmText: 'حذف'
				}).then(function (yes) {
					if (!yes) {
						return;
					}
					PW.api.deleteAttribute(attr.id).then(function () {
						ui.toast('حذف شد.', 'success');
						load();
					}).catch(function (err) {
						ui.toast(err.message, 'error');
					});
				});
			});

			var chips = el('div.pw-chips');

			attr.terms.forEach(function (term) {
				var removeBtn = el('button', { type: 'button', html: utils.icon('close', 12), title: 'حذف مقدار' });

				removeBtn.addEventListener('click', function () {
					PW.api.post('attributes/terms/delete', { taxonomy: attr.taxonomy, id: term.id }).then(function () {
						attr.terms = attr.terms.filter(function (t) {
							return t.id !== term.id;
						});
						render();
						ui.toast('مقدار حذف شد.', 'success');
					}).catch(function (err) {
						ui.toast(err.message, 'error');
					});
				});

				chips.appendChild(el('span.pw-chip', {}, [
					el('span', { text: term.name }),
					removeBtn
				]));
			});

			var addTermBtn = el('button.pw-chip.pw-chip--outline.pw-chip--selectable', {
				type: 'button',
				html: utils.icon('plus', 13) + ' افزودن مقدار',
				style: { cursor: 'pointer' }
			});

			addTermBtn.addEventListener('click', function () {
				ui.prompt({
					title: 'افزودن مقدار به «' + attr.name + '»',
					label: 'نام مقدار',
					placeholder: 'مثلاً: قرمز',
					confirmText: 'افزودن'
				}).then(function (name) {
					if (!name) {
						return;
					}
					PW.api.post('attributes/terms', { taxonomy: attr.taxonomy, name: name }).then(function (res) {
						attr.terms.push(res.term);
						render();
						ui.toast('«' + res.term.name + '» اضافه شد.', 'success');
					}).catch(function (err) {
						ui.toast(err.message, 'error');
					});
				});
			});

			chips.appendChild(addTermBtn);

			return el('div.pw-card', {}, [
				el('div.pw-card__head', {}, [
					el('span', { html: utils.icon('sliders', 18), style: { color: 'var(--pw-primary)' } }),
					el('div', {}, [
						el('h3', { text: attr.name }),
						el('p', { text: attr.taxonomy })
					]),
					el('div.pw-card__actions', {}, [editBtn, deleteBtn])
				]),
				el('div.pw-card__body', {}, [
					el('div.pw-text-muted.pw-text-sm', {
						text: attr.terms.length + ' مقدار ثبت شده',
						style: { marginBottom: '10px' }
					}),
					chips
				])
			]);
		}

		function openForm(attr) {
			attr = attr || null;

			var nameInput = el('input.pw-input', { type: 'text', value: attr ? attr.name : '' });
			var slugInput = el('input.pw-input', { type: 'text', value: attr ? attr.slug : '', dir: 'ltr' });
			var termsInput = el('textarea.pw-textarea', { rows: 3, placeholder: 'قرمز، آبی، سبز — هر مقدار در یک خط یا با کاما جدا شود' });

			var orderSelect = el('select.pw-select', {}, [
				el('option', { value: 'menu_order', text: 'ترتیب دلخواه', selected: !attr || attr.orderby === 'menu_order' }),
				el('option', { value: 'name', text: 'بر اساس نام', selected: attr && attr.orderby === 'name' }),
				el('option', { value: 'name_num', text: 'نام (عددی)', selected: attr && attr.orderby === 'name_num' }),
				el('option', { value: 'id', text: 'شناسه', selected: attr && attr.orderby === 'id' })
			]);

			var archivesToggle = ui.toggle({
				label: 'فعال‌سازی صفحه آرشیو برای این ویژگی',
				checked: attr ? attr.archives : false
			});

			var saveBtn = el('button.pw-btn.pw-btn--primary', { type: 'button', text: attr ? 'ذخیره' : 'ایجاد ویژگی' });
			var cancelBtn = el('button.pw-btn.pw-btn--secondary', { type: 'button', text: 'انصراف' });

			var box = ui.modal({
				title: attr ? 'ویرایش ویژگی' : 'ویژگی جدید',
				content: el('div', {}, [
					el('div.pw-field', {}, [
						el('label.pw-label', { html: 'نام ویژگی <span class="pw-req">*</span>' }),
						nameInput,
						el('span.pw-hint', { text: 'مثلاً: رنگ، سایز، جنس' })
					]),
					el('div.pw-field', {}, [
						el('label.pw-label', { text: 'نامک' }),
						slugInput
					]),
					attr ? null : el('div.pw-field', {}, [
						el('label.pw-label', { text: 'مقادیر اولیه' }),
						termsInput
					]),
					el('div.pw-field', {}, [
						el('label.pw-label', { text: 'ترتیب نمایش' }),
						orderSelect
					]),
					el('div.pw-field', {}, archivesToggle)
				]),
				footer: el('div.pw-flex.pw-gap-2', {}, [cancelBtn, saveBtn])
			});

			cancelBtn.addEventListener('click', box.close);

			saveBtn.addEventListener('click', function () {
				var name = nameInput.value.trim();
				if (!name) {
					ui.setFieldError(nameInput, 'نام ویژگی را وارد کنید.');
					return;
				}

				var termList = termsInput.value
					.split(/[,\n،]/)
					.map(function (v) {
						return v.trim();
					})
					.filter(Boolean);

				ui.setLoading(saveBtn, true);

				PW.api.saveAttribute({
					id: attr ? attr.id : 0,
					name: name,
					slug: slugInput.value.trim(),
					orderby: orderSelect.value,
					archives: $('input', archivesToggle).checked,
					terms: termList
				}).then(function () {
					box.close();
					ui.toast(attr ? 'ذخیره شد.' : 'ویژگی ساخته شد.', 'success');
					load();
				}).catch(function (err) {
					ui.setLoading(saveBtn, false);
					ui.toast(err.message, 'error');
				});
			});

			setTimeout(function () {
				nameInput.focus();
			}, 60);
		}

		var searchInput = $('#pw-attr-search', root);
		searchInput && searchInput.addEventListener('input', utils.debounce(function () {
			search = searchInput.value.trim();
			render();
		}, 300));

		var addBtn = $('#pw-attr-add', root);
		addBtn && addBtn.addEventListener('click', function () {
			openForm();
		});

		load();
	});
})(window, document);
