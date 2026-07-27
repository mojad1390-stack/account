/**
 * Product Wizard — ماژول دسته‌بندی‌ها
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

	PW.module('taxonomy', function (root, data) {
		data = data || {};

		var taxonomies = data.taxonomies || [];
		var current = taxonomies.length ? taxonomies[0].name : '';
		var terms = [];
		var search = '';

		var select = $('#pw-tax-select', root);
		var listBox = $('#pw-tax-list', root);

		taxonomies.forEach(function (tax) {
			select.appendChild(el('option', { value: tax.name, text: tax.label }));
		});

		function currentTax() {
			return taxonomies.filter(function (t) {
				return t.name === current;
			})[0] || { hierarchical: false, label: '' };
		}

		/* --- بارگذاری --- */
		function load() {
			listBox.innerHTML = '';
			listBox.appendChild(ui.loading());

			PW.api.terms({ taxonomy: current }).then(function (res) {
				terms = res || [];
				render();
			}).catch(function (err) {
				listBox.innerHTML = '';
				listBox.appendChild(ui.empty({ icon: 'warning', title: 'خطا', message: err.message }));
			});
		}

		function render() {
			listBox.innerHTML = '';

			var filtered = terms.filter(function (term) {
				return !search || term.name.indexOf(search) !== -1;
			});

			if (!filtered.length) {
				var addBtn = el('button.pw-btn.pw-btn--primary', {
					type: 'button',
					html: utils.icon('plus', 16) + ' افزودن اولین دسته'
				});
				addBtn.addEventListener('click', function () {
					openForm();
				});

				listBox.appendChild(ui.empty({
					icon: 'tag',
					title: search ? 'موردی یافت نشد' : 'هنوز دسته‌ای ساخته نشده',
					action: search ? null : addBtn
				}));
				return;
			}

			var body = el('tbody');
			var isHierarchical = currentTax().hierarchical;

			if (isHierarchical && !search) {
				var byParent = {};
				filtered.forEach(function (term) {
					(byParent[term.parent] = byParent[term.parent] || []).push(term);
				});

				(function addLevel(parentId, depth) {
					(byParent[parentId] || []).forEach(function (term) {
						body.appendChild(renderRow(term, depth));
						addLevel(term.id, depth + 1);
					});
				})(0, 0);
			} else {
				filtered.forEach(function (term) {
					body.appendChild(renderRow(term, 0));
				});
			}

			listBox.appendChild(el('div.pw-table-wrap', {}, [
				el('table.pw-table', {}, [
					el('thead', {}, el('tr', {}, [
						el('th', { text: 'نام' }),
						el('th', { text: 'نامک' }),
						el('th', { text: 'تعداد', style: { width: '90px' } }),
						el('th', { text: 'عملیات', style: { width: '100px' } })
					])),
					body
				])
			]));
		}

		function renderRow(term, depth) {
			var editBtn = el('button.pw-row-btn', {
				type: 'button',
				html: utils.icon('edit', 15),
				title: 'ویرایش'
			});

			editBtn.addEventListener('click', function () {
				openForm(term);
			});

			var deleteBtn = el('button.pw-row-btn.pw-row-btn--danger', {
				type: 'button',
				html: utils.icon('trash', 15),
				title: 'حذف'
			});

			deleteBtn.addEventListener('click', function () {
				ui.confirm({
					title: 'حذف دسته',
					message: '«' + term.name + '» حذف شود؟ این عملیات قابل بازگشت نیست.',
					confirmText: 'حذف'
				}).then(function (yes) {
					if (!yes) {
						return;
					}
					PW.api.deleteTerm(term.id, current).then(function () {
						ui.toast('حذف شد.', 'success');
						load();
					}).catch(function (err) {
						ui.toast(err.message, 'error');
					});
				});
			});

			var prefix = depth > 0 ? '— '.repeat(depth) : '';

			return el('tr', {}, [
				el('td', {}, el('span', {
					text: prefix + term.name,
					style: { fontWeight: depth === 0 ? '600' : '400' }
				})),
				el('td', {}, el('code', { text: term.slug, style: { fontSize: '12px', direction: 'ltr' } })),
				el('td', {}, el('span.pw-badge.pw-badge--muted', { text: String(term.count || 0) })),
				el('td', {}, el('div.pw-row-actions', {}, [editBtn, deleteBtn]))
			]);
		}

		/* --- فرم افزودن/ویرایش --- */
		function openForm(term) {
			term = term || null;
			var isHierarchical = currentTax().hierarchical;

			var nameInput = el('input.pw-input', { type: 'text', value: term ? term.name : '' });
			var slugInput = el('input.pw-input', { type: 'text', value: term ? term.slug : '', dir: 'ltr' });
			var descInput = el('textarea.pw-textarea', { rows: 3, text: '' });

			var parentSelect = null;
			if (isHierarchical) {
				parentSelect = el('select.pw-select');
				parentSelect.appendChild(el('option', { value: '0', text: '— بدون والد —' }));

				terms.forEach(function (item) {
					if (term && item.id === term.id) {
						return;
					}
					parentSelect.appendChild(el('option', {
						value: item.id,
						text: item.name,
						selected: term && term.parent === item.id
					}));
				});
			}

			var saveBtn = el('button.pw-btn.pw-btn--primary', {
				type: 'button',
				text: term ? 'ذخیره تغییرات' : 'ایجاد'
			});

			var cancelBtn = el('button.pw-btn.pw-btn--secondary', { type: 'button', text: 'انصراف' });

			var box = ui.modal({
				title: term ? 'ویرایش «' + term.name + '»' : 'افزودن به ' + currentTax().label,
				content: el('div', {}, [
					el('div.pw-field', {}, [
						el('label.pw-label', { html: 'نام <span class="pw-req">*</span>' }),
						nameInput
					]),
					el('div.pw-field', {}, [
						el('label.pw-label', { text: 'نامک' }),
						slugInput,
						el('span.pw-hint', { text: 'خالی بگذارید تا خودکار ساخته شود.' })
					]),
					isHierarchical ? el('div.pw-field', {}, [
						el('label.pw-label', { text: 'دسته والد' }),
						parentSelect
					]) : null,
					el('div.pw-field', {}, [
						el('label.pw-label', { text: 'توضیحات' }),
						descInput
					])
				]),
				footer: el('div.pw-flex.pw-gap-2', {}, [cancelBtn, saveBtn])
			});

			cancelBtn.addEventListener('click', box.close);

			saveBtn.addEventListener('click', function () {
				var name = nameInput.value.trim();
				if (!name) {
					ui.setFieldError(nameInput, 'نام را وارد کنید.');
					return;
				}

				ui.setLoading(saveBtn, true);

				PW.api.saveTerm({
					id: term ? term.id : 0,
					taxonomy: current,
					name: name,
					slug: slugInput.value.trim(),
					parent: parentSelect ? Number(parentSelect.value) : 0,
					description: descInput.value
				}).then(function () {
					box.close();
					ui.toast(term ? 'به‌روزرسانی شد.' : 'ایجاد شد.', 'success');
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

		/* --- رویدادها --- */
		select && select.addEventListener('change', function () {
			current = select.value;
			load();
		});

		var searchInput = $('#pw-tax-search', root);
		searchInput && searchInput.addEventListener('input', utils.debounce(function () {
			search = searchInput.value.trim();
			render();
		}, 300));

		var addBtn = $('#pw-tax-add', root);
		addBtn && addBtn.addEventListener('click', function () {
			openForm();
		});

		if (current) {
			load();
		} else {
			listBox.innerHTML = '';
			listBox.appendChild(ui.empty({ icon: 'tag', title: 'دسته‌بندی‌ای در دسترس نیست.' }));
		}
	});
})(window, document);
