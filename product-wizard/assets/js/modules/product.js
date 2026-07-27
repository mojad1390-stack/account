/**
 * Product Wizard — ماژول محصول
 *
 * @package ProductWizard
 */
(function (window, document) {
	'use strict';

	var PW = window.PW;
	var $ = PW.$;
	var $$ = PW.$$;
	var el = PW.el;
	var ui = PW.ui;
	var utils = PW.utils;

	PW.module('product', function (root, data) {
		data = data || {};

		var editId = Number(data.editId || 0);
		var hasWoo = !!data.hasWoo;
		var currency = data.currency || '';

		/* -------------------------------------------------------------- */
		/* وضعیت                                                           */
		/* -------------------------------------------------------------- */
		var state = {
			id: editId,
			type: 'product',
			title: '',
			content: '',
			excerpt: '',
			slug: '',
			status: (PW.data.settings && PW.data.settings.default_status) || 'draft',
			thumbId: 0,
			thumbUrl: '',
			gallery: [],
			terms: {},
			attributes: [],
			meta: {
				productType: 'simple',
				regularPrice: '',
				salePrice: '',
				sku: '',
				manageStock: false,
				stock: 0,
				stockStatus: 'instock',
				weight: '',
				length: '',
				width: '',
				height: '',
				shippingClass: '',
				virtual: false
			}
		};

		var autosave = PW.autosave('product_' + (editId || 'new'), function () {
			return state;
		});

		/* -------------------------------------------------------------- */
		/* گام‌ها                                                          */
		/* -------------------------------------------------------------- */
		var steps = [];
		$$('[data-step-index]', root).forEach(function (btn, index) {
			steps.push({
				index: index,
				validate: makeValidator(index)
			});
		});

		function makeValidator(index) {
			return function () {
				// گام اول: عنوان الزامی.
				if (index === 0) {
					var title = ($('#pw-title') || {}).value || '';
					if (title.trim().length < 2) {
						ui.setFieldError($('#pw-title'), 'نام محصول را وارد کنید.');
						return false;
					}
					ui.clearFieldError($('#pw-title'));
				}

				// گام قیمت: قیمت اصلی برای ووکامرس الزامی.
				var panel = $('[data-step-panel="' + index + '"]', root);
				if (hasWoo && panel && $('#pw-regular-price', panel)) {
					var price = utils.unformatNumber(($('#pw-regular-price') || {}).value || '');
					if (!price || Number(price) <= 0) {
						ui.setFieldError($('#pw-regular-price'), 'قیمت محصول را وارد کنید.');
						return false;
					}
					ui.clearFieldError($('#pw-regular-price'));

					var sale = utils.unformatNumber(($('#pw-sale-price') || {}).value || '');
					if (sale && Number(sale) >= Number(price)) {
						ui.setFieldError($('#pw-sale-price'), 'قیمت تخفیف‌خورده باید کمتر از قیمت اصلی باشد.');
						return false;
					}
					ui.clearFieldError($('#pw-sale-price'));
				}

				return true;
			};
		}

		var wizard = PW.wizard({
			root: root,
			steps: steps,
			initialState: state,
			onStepChange: function (index) {
				var panel = $('[data-step-panel="' + index + '"]', root);
				if (panel && $('#pw-review-list', panel)) {
					renderReview();
				}
			},
			onStepComplete: function () {
				if (PW.data.settings && Number(PW.data.settings.autosave)) {
					autosave.saveNow();
				}
			},
			onFinish: function () {
				submit(false);
			}
		});

		/* -------------------------------------------------------------- */
		/* اتصال فیلدها                                                    */
		/* -------------------------------------------------------------- */
		function bindField(selector, key, transform) {
			var node = $(selector);
			if (!node) {
				return;
			}

			var handler = function () {
				var value = node.type === 'checkbox' ? node.checked : node.value;
				if (transform) {
					value = transform(value, node);
				}

				if (key.indexOf('meta.') === 0) {
					state.meta[key.slice(5)] = value;
				} else {
					state[key] = value;
				}

				wizard.setState({});
			};

			node.addEventListener(node.type === 'checkbox' ? 'change' : 'input', handler);
			handler();
		}

		bindField('#pw-title', 'title');
		bindField('#pw-excerpt', 'excerpt');
		bindField('#pw-slug', 'slug');
		bindField('#pw-status', 'status');

		if (hasWoo) {
			bindField('#pw-regular-price', 'meta.regularPrice', utils.unformatNumber);
			bindField('#pw-sale-price', 'meta.salePrice', utils.unformatNumber);
			bindField('#pw-sku', 'meta.sku');
			bindField('#pw-stock-status', 'meta.stockStatus');
			bindField('#pw-manage-stock', 'meta.manageStock');
			bindField('#pw-stock', 'meta.stock');
			bindField('#pw-weight', 'meta.weight', utils.unformatNumber);
			bindField('#pw-length', 'meta.length', utils.unformatNumber);
			bindField('#pw-width', 'meta.width', utils.unformatNumber);
			bindField('#pw-height', 'meta.height', utils.unformatNumber);
			bindField('#pw-shipping-class', 'meta.shippingClass');
			bindField('#pw-virtual', 'meta.virtual');
		}

		/* --- شمارنده عنوان و نامک خودکار --- */
		var titleInput = $('#pw-title');
		var slugInput = $('#pw-slug');
		var counter = $('#pw-title-counter');
		var slugTouched = false;

		slugInput && slugInput.addEventListener('input', function () {
			slugTouched = true;
		});

		titleInput && titleInput.addEventListener('input', function () {
			var len = titleInput.value.trim().length;
			if (counter) {
				var status = len === 0 ? '' : (len < 10 ? ' (کمی کوتاه است)' : (len > 70 ? ' (کمی طولانی است)' : ' ✓ مناسب'));
				counter.textContent = len + ' کاراکتر' + status;
				counter.style.color = len >= 10 && len <= 70 ? 'var(--pw-success)' : '';
			}
			if (!slugTouched && slugInput && !editId) {
				slugInput.value = utils.slugify(titleInput.value);
				state.slug = slugInput.value;
			}
		});

		/* --- قالب‌بندی قیمت‌ها --- */
		$$('.pw-price-input').forEach(function (input) {
			input.addEventListener('input', function () {
				var caretAtEnd = input.selectionStart === input.value.length;
				var raw = utils.unformatNumber(input.value);
				input.value = utils.formatNumber(raw);
				if (caretAtEnd) {
					input.setSelectionRange(input.value.length, input.value.length);
				}
				updateDiscountHint();
			});
		});

		function updateDiscountHint() {
			var hint = $('#pw-discount-hint');
			if (!hint) {
				return;
			}

			var regular = Number(utils.unformatNumber(($('#pw-regular-price') || {}).value || '')) || 0;
			var sale = Number(utils.unformatNumber(($('#pw-sale-price') || {}).value || '')) || 0;

			if (regular > 0 && sale > 0 && sale < regular) {
				var percent = Math.round(((regular - sale) / regular) * 100);
				hint.textContent = '🎉 ' + percent + '٪ تخفیف — سود مشتری: ' + utils.formatNumber(regular - sale) + ' ' + currency;
				hint.style.color = 'var(--pw-success)';
			} else {
				hint.textContent = '';
			}
		}

		/* --- مدیریت موجودی --- */
		var manageStock = $('#pw-manage-stock');
		manageStock && manageStock.addEventListener('change', function () {
			var field = $('#pw-stock-qty-field');
			field && field.classList.toggle('pw-hidden', !manageStock.checked);
		});

		/* --- محصول مجازی --- */
		var virtualToggle = $('#pw-virtual');
		virtualToggle && virtualToggle.addEventListener('change', function () {
			var fields = $('#pw-shipping-fields');
			fields && fields.classList.toggle('pw-hidden', virtualToggle.checked);
		});

		/* --- کلاس‌های حمل‌ونقل --- */
		var shippingSelect = $('#pw-shipping-class');
		if (shippingSelect && data.shippingClasses) {
			data.shippingClasses.forEach(function (item) {
				shippingSelect.appendChild(el('option', { value: item.id, text: item.name }));
			});
		}

		/* -------------------------------------------------------------- */
		/* تصاویر                                                          */
		/* -------------------------------------------------------------- */
		function renderThumb() {
			var box = $('#pw-thumb-box');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			if (state.thumbUrl) {
				var removeBtn = el('button.pw-image-preview__remove', {
					type: 'button',
					html: utils.icon('trash', 15),
					title: 'حذف تصویر'
				});

				removeBtn.addEventListener('click', function () {
					state.thumbId = 0;
					state.thumbUrl = '';
					renderThumb();
					wizard.setState({});
				});

				box.appendChild(el('div.pw-image-preview', {}, [
					el('img', { src: state.thumbUrl, alt: '' }),
					removeBtn
				]));
				return;
			}

			var picker = el('div.pw-image-picker', {}, [
				el('div.pw-image-picker__icon', { html: utils.icon('upload', 32) }),
				el('div.pw-image-picker__text', {
					html: '<strong>انتخاب تصویر اصلی</strong><br>ابعاد پیشنهادی: ۸۰۰×۸۰۰ پیکسل'
				})
			]);

			picker.addEventListener('click', function () {
				ui.selectMedia({
					title: 'انتخاب تصویر شاخص',
					onSelect: function (image) {
						if (!image) {
							return;
						}
						state.thumbId = image.id;
						state.thumbUrl = image.url;
						renderThumb();
						wizard.setState({});
					}
				});
			});

			box.appendChild(picker);
		}

		function renderGallery() {
			var box = $('#pw-gallery');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			state.gallery.forEach(function (image, index) {
				var removeBtn = el('button.pw-gallery__remove', {
					type: 'button',
					html: utils.icon('close', 13),
					title: 'حذف'
				});

				removeBtn.addEventListener('click', function () {
					state.gallery.splice(index, 1);
					renderGallery();
					wizard.setState({});
				});

				box.appendChild(el('div.pw-gallery__item', {}, [
					el('img', { src: image.url || image.thumb, alt: '' }),
					removeBtn
				]));
			});

			var addBtn = el('div.pw-gallery__add', { html: utils.icon('plus', 24) });

			addBtn.addEventListener('click', function () {
				ui.selectMedia({
					multiple: true,
					title: 'افزودن به گالری',
					onSelect: function (images) {
						(images || []).forEach(function (image) {
							var exists = state.gallery.some(function (g) {
								return g.id === image.id;
							});
							if (!exists) {
								state.gallery.push({ id: image.id, url: image.thumb || image.url });
							}
						});
						renderGallery();
						wizard.setState({});
					}
				});
			});

			box.appendChild(addBtn);
		}

		renderThumb();
		renderGallery();

		/* -------------------------------------------------------------- */
		/* دسته‌بندی‌ها                                                     */
		/* -------------------------------------------------------------- */
		function renderTaxonomies() {
			var box = $('#pw-taxonomies');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			var taxonomies = data.taxonomies || [];

			if (!taxonomies.length) {
				box.appendChild(ui.empty({ icon: 'tag', title: 'دسته‌بندی‌ای تعریف نشده است.' }));
				return;
			}

			taxonomies.forEach(function (tax) {
				var section = el('div.pw-section');

				var addBtn = el('button.pw-btn.pw-btn--ghost.pw-btn--sm', {
					type: 'button',
					html: utils.icon('plus', 14) + ' جدید',
					style: { marginInlineStart: 'auto' }
				});

				addBtn.addEventListener('click', function () {
					ui.prompt({
						title: 'افزودن ' + tax.label,
						label: 'نام',
						confirmText: 'ایجاد'
					}).then(function (name) {
						if (!name) {
							return;
						}
						PW.api.saveTerm({ taxonomy: tax.name, name: name }).then(function (res) {
							tax.terms.push(res.term);
							state.terms[tax.name] = state.terms[tax.name] || [];
							state.terms[tax.name].push(res.term.id);
							renderTaxonomies();
							ui.toast('«' + res.term.name + '» اضافه شد.', 'success');
						}).catch(function (err) {
							ui.toast(err.message, 'error');
						});
					});
				});

				section.appendChild(el('div.pw-section__title', {}, [
					el('span', { html: utils.icon(tax.hierarchical ? 'folder' : 'tag', 17) }),
					el('span', { text: tax.label }),
					addBtn
				]));

				if (!tax.terms.length) {
					section.appendChild(el('p.pw-text-muted.pw-text-sm', { text: 'هنوز موردی ثبت نشده است.' }));
					box.appendChild(section);
					return;
				}

				if (tax.hierarchical) {
					section.appendChild(renderTermTree(tax));
				} else {
					section.appendChild(renderTermChips(tax));
				}

				box.appendChild(section);
			});
		}

		function renderTermTree(tax) {
			var list = el('div.pw-term-list');
			var selected = state.terms[tax.name] || [];

			var byParent = {};
			tax.terms.forEach(function (term) {
				(byParent[term.parent] = byParent[term.parent] || []).push(term);
			});

			function addLevel(parentId, depth) {
				(byParent[parentId] || []).forEach(function (term) {
					var item = el('div.pw-term-item', {
						class: depth === 1 ? 'pw-term-item--child' : (depth >= 2 ? 'pw-term-item--grandchild' : '')
					});

					item.appendChild(ui.checkbox({
						label: term.name + (term.count ? ' (' + term.count + ')' : ''),
						checked: selected.indexOf(term.id) !== -1,
						value: term.id,
						onChange: function (e) {
							toggleTerm(tax.name, term.id, e.target.checked);
						}
					}));

					list.appendChild(item);
					addLevel(term.id, depth + 1);
				});
			}

			addLevel(0, 0);

			return list;
		}

		function renderTermChips(tax) {
			var wrap = el('div.pw-chips');
			var selected = state.terms[tax.name] || [];

			tax.terms.forEach(function (term) {
				var isSelected = selected.indexOf(term.id) !== -1 || selected.indexOf(term.name) !== -1;

				var chip = el('span.pw-chip.pw-chip--outline.pw-chip--selectable', {
					class: isSelected ? 'is-selected' : '',
					text: term.name
				});

				chip.addEventListener('click', function () {
					var nowSelected = !chip.classList.contains('is-selected');
					chip.classList.toggle('is-selected', nowSelected);
					toggleTerm(tax.name, term.id, nowSelected);
				});

				wrap.appendChild(chip);
			});

			return wrap;
		}

		function toggleTerm(taxonomy, termId, checked) {
			state.terms[taxonomy] = state.terms[taxonomy] || [];
			var list = state.terms[taxonomy];
			var index = list.indexOf(termId);

			if (checked && index === -1) {
				list.push(termId);
			} else if (!checked && index !== -1) {
				list.splice(index, 1);
			}

			wizard.setState({});
		}

		renderTaxonomies();

		/* -------------------------------------------------------------- */
		/* ویژگی‌ها                                                        */
		/* -------------------------------------------------------------- */
		function renderAttributes() {
			var box = $('#pw-attributes-list');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			if (!state.attributes.length) {
				box.appendChild(ui.empty({
					icon: 'sliders',
					title: 'هنوز ویژگی‌ای اضافه نکرده‌اید',
					message: 'ویژگی‌ها به مشتری کمک می‌کنند محصول را بهتر بشناسد.'
				}));
				return;
			}

			state.attributes.forEach(function (attr, index) {
				box.appendChild(renderAttributeRow(attr, index));
			});
		}

		function renderAttributeRow(attr, index) {
			var row = el('div.pw-attr-row');

			var removeBtn = el('button.pw-row-btn.pw-row-btn--danger', {
				type: 'button',
				html: utils.icon('trash', 15),
				title: 'حذف'
			});

			removeBtn.addEventListener('click', function () {
				state.attributes.splice(index, 1);
				renderAttributes();
				wizard.setState({});
			});

			var label = attr.custom ? attr.name : (findAttributeLabel(attr.taxonomy) || attr.taxonomy);

			row.appendChild(el('div.pw-attr-row__head', {}, [
				el('span', { html: utils.icon(attr.custom ? 'edit' : 'sliders', 17), style: { color: 'var(--pw-primary)' } }),
				el('span.pw-attr-row__name', { text: label }),
				el('span.pw-badge', {
					class: attr.custom ? 'pw-badge--muted' : 'pw-badge--info',
					text: attr.custom ? 'سفارشی' : 'سراسری'
				}),
				removeBtn
			]));

			if (attr.custom) {
				var valuesInput = el('input.pw-input', {
					type: 'text',
					value: (attr.values || []).join(' | '),
					placeholder: 'مقادیر را با | جدا کنید. مثال: قرمز | آبی | سبز'
				});

				valuesInput.addEventListener('input', function () {
					attr.values = valuesInput.value.split('|').map(function (v) {
						return v.trim();
					}).filter(Boolean);
					wizard.setState({});
				});

				row.appendChild(valuesInput);
			} else {
				var globalAttr = findAttribute(attr.taxonomy);
				var chips = el('div.pw-chips');

				(globalAttr ? globalAttr.terms : []).forEach(function (term) {
					var isSelected = (attr.terms || []).indexOf(term.id) !== -1;

					var chip = el('span.pw-chip.pw-chip--outline.pw-chip--selectable', {
						class: isSelected ? 'is-selected' : '',
						text: term.name
					});

					chip.addEventListener('click', function () {
						attr.terms = attr.terms || [];
						var pos = attr.terms.indexOf(term.id);
						if (pos === -1) {
							attr.terms.push(term.id);
							chip.classList.add('is-selected');
						} else {
							attr.terms.splice(pos, 1);
							chip.classList.remove('is-selected');
						}
						wizard.setState({});
					});

					chips.appendChild(chip);
				});

				if (globalAttr && !globalAttr.terms.length) {
					chips.appendChild(el('span.pw-text-muted.pw-text-sm', { text: 'برای این ویژگی مقداری تعریف نشده است.' }));
				}

				row.appendChild(chips);
			}

			row.appendChild(el('div.pw-attr-row__opts', {}, [
				ui.checkbox({
					label: 'نمایش در صفحه محصول',
					checked: attr.visible !== false,
					onChange: function (e) {
						attr.visible = e.target.checked;
						wizard.setState({});
					}
				}),
				ui.checkbox({
					label: 'استفاده برای متغیرها',
					checked: !!attr.variation,
					onChange: function (e) {
						attr.variation = e.target.checked;
						wizard.setState({});
					}
				})
			]));

			return row;
		}

		function findAttribute(taxonomy) {
			return (data.attributes || []).filter(function (a) {
				return a.taxonomy === taxonomy;
			})[0];
		}

		function findAttributeLabel(taxonomy) {
			var found = findAttribute(taxonomy);
			return found ? found.name : '';
		}

		var addGlobalBtn = $('#pw-add-global-attr');
		addGlobalBtn && addGlobalBtn.addEventListener('click', function () {
			var available = (data.attributes || []).filter(function (a) {
				return !state.attributes.some(function (s) {
					return s.taxonomy === a.taxonomy;
				});
			});

			if (!available.length) {
				ui.toast('ویژگی سراسری دیگری موجود نیست. از بخش «ویژگی‌ها» یکی بسازید.', 'info');
				return;
			}

			var list = el('div.pw-flex.pw-flex-col.pw-gap-2');

			var box = ui.modal({
				title: 'انتخاب ویژگی سراسری',
				content: list,
				footer: false
			});

			available.forEach(function (attr) {
				var btn = el('button.pw-btn.pw-btn--secondary', {
					type: 'button',
					html: utils.icon('sliders', 16) + ' ' + utils.esc(attr.name) +
						' <span class="pw-text-muted pw-text-sm">(' + attr.terms.length + ' مقدار)</span>',
					style: { justifyContent: 'flex-start' }
				});

				btn.addEventListener('click', function () {
					state.attributes.push({
						taxonomy: attr.taxonomy,
						terms: [],
						visible: true,
						variation: false
					});
					box.close();
					renderAttributes();
					wizard.setState({});
				});

				list.appendChild(btn);
			});
		});

		var addCustomBtn = $('#pw-add-custom-attr');
		addCustomBtn && addCustomBtn.addEventListener('click', function () {
			ui.prompt({
				title: 'ویژگی سفارشی',
				label: 'نام ویژگی',
				placeholder: 'مثلاً: جنس بدنه',
				confirmText: 'افزودن'
			}).then(function (name) {
				if (!name) {
					return;
				}
				state.attributes.push({
					name: name,
					values: [],
					custom: true,
					visible: true,
					variation: false
				});
				renderAttributes();
				wizard.setState({});
			});
		});

		renderAttributes();

		/* -------------------------------------------------------------- */
		/* بازبینی و پیش‌نمایش                                             */
		/* -------------------------------------------------------------- */
		function renderReview() {
			syncEditor();

			var box = $('#pw-review-list');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			var rows = [
				{ icon: 'edit', label: 'نام محصول', value: state.title || '—', step: 0 },
				{ icon: 'image', label: 'تصویر شاخص', value: state.thumbUrl ? 'انتخاب شده' : 'ندارد', step: 1 },
				{ icon: 'layers', label: 'گالری', value: state.gallery.length ? state.gallery.length + ' تصویر' : 'خالی', step: 1 }
			];

			if (hasWoo) {
				var priceText = state.meta.regularPrice ? utils.formatNumber(state.meta.regularPrice) + ' ' + currency : '—';
				if (state.meta.salePrice) {
					priceText += ' → ' + utils.formatNumber(state.meta.salePrice) + ' ' + currency;
				}
				rows.push({ icon: 'money', label: 'قیمت', value: priceText, step: 2 });
				rows.push({
					icon: 'box',
					label: 'موجودی',
					value: state.meta.manageStock ? state.meta.stock + ' عدد' : stockLabel(state.meta.stockStatus),
					step: 2
				});
			}

			var termCount = Object.keys(state.terms).reduce(function (sum, key) {
				return sum + (state.terms[key] || []).length;
			}, 0);
			rows.push({ icon: 'tag', label: 'دسته‌بندی‌ها', value: termCount ? termCount + ' مورد' : 'انتخاب نشده', step: hasWoo ? 3 : 2 });

			if (hasWoo) {
				rows.push({
					icon: 'sliders',
					label: 'ویژگی‌ها',
					value: state.attributes.length ? state.attributes.length + ' ویژگی' : 'ندارد',
					step: 4
				});
			}

			rows.forEach(function (row) {
				var editBtn = el('button.pw-review__edit', { type: 'button', text: 'ویرایش' });
				editBtn.addEventListener('click', function () {
					wizard.goTo(row.step, false);
				});

				box.appendChild(el('div.pw-review__item', {}, [
					el('div.pw-review__icon', { html: utils.icon(row.icon, 18) }),
					el('div', { style: { minWidth: 0 } }, [
						el('div.pw-review__label', { text: row.label }),
						el('div.pw-review__value', { text: row.value })
					]),
					editBtn
				]));
			});

			renderPreview();
		}

		function stockLabel(status) {
			var map = { instock: 'موجود', outofstock: 'ناموجود', onbackorder: 'پیش‌سفارش' };
			return map[status] || status;
		}

		function renderPreview() {
			var box = $('#pw-preview');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			var priceNode = null;
			if (hasWoo && state.meta.regularPrice) {
				if (state.meta.salePrice) {
					priceNode = el('div.pw-preview__price', {
						html: utils.formatNumber(state.meta.salePrice) + ' ' + utils.esc(currency) +
							' <del>' + utils.formatNumber(state.meta.regularPrice) + '</del>'
					});
				} else {
					priceNode = el('div.pw-preview__price', {
						text: utils.formatNumber(state.meta.regularPrice) + ' ' + currency
					});
				}
			}

			box.appendChild(el('div.pw-preview', {}, [
				state.thumbUrl
					? el('img.pw-preview__img', { src: state.thumbUrl, alt: '' })
					: el('div.pw-preview__placeholder', { html: utils.icon('image', 34) }),
				el('div.pw-preview__body', {}, [
					el('div.pw-preview__title', { text: state.title || 'نام محصول' }),
					priceNode,
					state.excerpt ? el('div.pw-preview__excerpt', { text: state.excerpt }) : null
				])
			]));
		}

		/* -------------------------------------------------------------- */
		/* ویرایشگر                                                        */
		/* -------------------------------------------------------------- */
		function syncEditor() {
			try {
				if (window.tinymce) {
					var editor = window.tinymce.get('pw-content');
					if (editor && !editor.isHidden()) {
						state.content = editor.getContent();
						return;
					}
				}
			} catch (e) { /* بی‌صدا */ }

			var textarea = $('#pw-content');
			if (textarea) {
				state.content = textarea.value;
			}
		}

		function setEditorContent(html) {
			try {
				if (window.tinymce) {
					var editor = window.tinymce.get('pw-content');
					if (editor) {
						editor.setContent(html || '');
						return;
					}
				}
			} catch (e) { /* بی‌صدا */ }

			var textarea = $('#pw-content');
			if (textarea) {
				textarea.value = html || '';
			}
		}

		/* -------------------------------------------------------------- */
		/* ذخیره                                                           */
		/* -------------------------------------------------------------- */
		function collect() {
			syncEditor();

			var payload = {
				id: state.id,
				type: 'product',
				title: state.title,
				content: state.content,
				excerpt: state.excerpt,
				slug: state.slug,
				status: state.status,
				thumbId: state.thumbId,
				terms: state.terms
			};

			if (hasWoo) {
				payload.meta = state.meta;
				payload.gallery = state.gallery.map(function (g) {
					return g.id;
				});
				payload.attributes = state.attributes;
			}

			return payload;
		}

		function submit(asDraft) {
			var payload = collect();

			if (asDraft) {
				payload.status = 'draft';
			}

			if (!payload.title || payload.title.trim().length < 2) {
				ui.toast('نام محصول را وارد کنید.', 'warning');
				wizard.goTo(0, false);
				return;
			}

			var button = asDraft ? $('[data-wizard-draft]', root) : $('[data-wizard-finish]', root);
			ui.setLoading(button, true);

			PW.api.save(payload).then(function (res) {
				ui.setLoading(button, false);
				wizard.markClean();
				autosave.clear();
				state.id = res.id;

				if (asDraft) {
					ui.toast('پیش‌نویس ذخیره شد.', 'success');
					return;
				}

				showSuccess(res);
			}).catch(function (err) {
				ui.setLoading(button, false);
				ui.toast(err.message || 'خطا در ذخیره‌سازی', 'error');
			});
		}

		function showSuccess(res) {
			var panel = $('.pw-wizard__panel', root);
			if (!panel) {
				return;
			}

			var isPublished = res.status === 'publish';

			var screen = el('div.pw-success-screen', {}, [
				el('div.pw-success-screen__icon', {
					html: '<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>'
				}),
				el('h2', { text: editId ? 'تغییرات با موفقیت ذخیره شد!' : 'محصول با موفقیت ثبت شد!' }),
				el('p', {
					text: isPublished
						? 'محصول شما هم‌اکنون در سایت منتشر شده است.'
						: 'محصول به‌عنوان ' + (res.status === 'pending' ? 'در انتظار بازبینی' : 'پیش‌نویس') + ' ذخیره شد.'
				}),
				el('div.pw-success-actions', {}, [
					el('a.pw-btn.pw-btn--primary', {
						href: utils.url('product'),
						html: utils.icon('plus', 16) + ' محصول جدید'
					}),
					el('a.pw-btn.pw-btn--secondary', {
						href: res.link,
						target: '_blank',
						rel: 'noopener',
						html: utils.icon('eye', 16) + ' مشاهده محصول'
					}),
					el('a.pw-btn.pw-btn--secondary', {
						href: utils.url('library'),
						html: utils.icon('list', 16) + ' مدیریت محصولات'
					}),
					el('a.pw-btn.pw-btn--ghost', {
						href: PW.data.baseUrl,
						html: utils.icon('home', 16) + ' داشبورد'
					})
				])
			]);

			panel.innerHTML = '';
			panel.appendChild(screen);

			var stepsBox = $('.pw-steps', root);
			stepsBox && stepsBox.classList.add('pw-hidden');

			window.scrollTo({ top: 0, behavior: 'smooth' });
		}

		var draftBtn = $('[data-wizard-draft]', root);
		draftBtn && draftBtn.addEventListener('click', function () {
			submit(true);
		});

		/* -------------------------------------------------------------- */
		/* بارگذاری داده در حالت ویرایش                                    */
		/* -------------------------------------------------------------- */
		function loadItem(id) {
			PW.api.item(id).then(function (item) {
				state.id = item.id;
				state.title = item.title;
				state.content = item.content;
				state.excerpt = item.excerpt;
				state.slug = item.slug;
				state.status = item.status;
				state.thumbId = item.thumbId;
				state.thumbUrl = item.thumbUrl;
				state.gallery = item.gallery || [];
				state.terms = item.terms || {};
				state.attributes = item.attributes || [];

				if (item.meta) {
					Object.assign(state.meta, item.meta);
				}

				fillForm();
				ui.toast('اطلاعات محصول بارگذاری شد.', 'info', 2200);
			}).catch(function (err) {
				ui.toast(err.message || 'خطا در بارگذاری', 'error');
			});
		}

		function fillForm() {
			var setValue = function (selector, value) {
				var node = $(selector);
				if (!node) {
					return;
				}
				if (node.type === 'checkbox') {
					node.checked = !!value;
					node.dispatchEvent(new Event('change'));
				} else {
					node.value = value === null || value === undefined ? '' : value;
					node.dispatchEvent(new Event('input'));
				}
			};

			setValue('#pw-title', state.title);
			setValue('#pw-excerpt', state.excerpt);
			setValue('#pw-slug', state.slug);
			setValue('#pw-status', state.status);
			setEditorContent(state.content);

			if (hasWoo) {
				setValue('#pw-regular-price', utils.formatNumber(state.meta.regularPrice));
				setValue('#pw-sale-price', utils.formatNumber(state.meta.salePrice));
				setValue('#pw-sku', state.meta.sku);
				setValue('#pw-stock-status', state.meta.stockStatus);
				setValue('#pw-manage-stock', state.meta.manageStock);
				setValue('#pw-stock', state.meta.stock);
				setValue('#pw-weight', state.meta.weight);
				setValue('#pw-length', state.meta.length);
				setValue('#pw-width', state.meta.width);
				setValue('#pw-height', state.meta.height);
				setValue('#pw-shipping-class', state.meta.shippingClass);
				setValue('#pw-virtual', state.meta.virtual);
			}

			renderThumb();
			renderGallery();
			renderTaxonomies();
			renderAttributes();
			wizard.markClean();
		}

		if (editId) {
			loadItem(editId);
		} else {
			// بازیابی پیش‌نویس محلی.
			var draft = autosave.restore();
			if (draft && draft.data && draft.data.title) {
				ui.confirm({
					title: 'پیش‌نویس ذخیره‌شده',
					message: 'یک پیش‌نویس ناتمام از «' + draft.data.title + '» پیدا شد. بازیابی شود؟',
					confirmText: 'بازیابی',
					cancelText: 'شروع از نو',
					danger: false
				}).then(function (yes) {
					if (yes) {
						Object.assign(state, draft.data);
						fillForm();
						ui.toast('پیش‌نویس بازیابی شد.', 'success');
					} else {
						autosave.clear();
					}
				});
			}
		}

		if (PW.data.settings && Number(PW.data.settings.autosave)) {
			autosave.start(45000);
		}
	});
})(window, document);
