/**
 * Product Wizard — ماژول نوشته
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

	PW.module('post', function (root, data) {
		data = data || {};

		var editId = Number(data.editId || 0);

		var state = {
			id: editId,
			type: 'post',
			title: '',
			content: '',
			excerpt: '',
			slug: '',
			status: (PW.data.settings && PW.data.settings.default_status) || 'draft',
			thumbId: 0,
			thumbUrl: '',
			terms: {}
		};

		var autosave = PW.autosave('post_' + (editId || 'new'), function () {
			return state;
		});

		var steps = [];
		$$('[data-step-index]', root).forEach(function (btn, index) {
			steps.push({
				index: index,
				validate: function () {
					if (index === 0) {
						var title = ($('#pw-title') || {}).value || '';
						if (title.trim().length < 2) {
							ui.setFieldError($('#pw-title'), 'عنوان نوشته را وارد کنید.');
							return false;
						}
						ui.clearFieldError($('#pw-title'));
					}
					return true;
				}
			});
		});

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

		/* --- فیلدها --- */
		function bindField(selector, key) {
			var node = $(selector);
			if (!node) {
				return;
			}
			node.addEventListener('input', function () {
				state[key] = node.value;
				wizard.setState({});
			});
			node.addEventListener('change', function () {
				state[key] = node.value;
			});
		}

		bindField('#pw-title', 'title');
		bindField('#pw-excerpt', 'excerpt');
		bindField('#pw-slug', 'slug');
		bindField('#pw-status', 'status');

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
				counter.textContent = len ? len + ' کاراکتر' + (len >= 20 && len <= 65 ? ' ✓ طول مناسب برای سئو' : '') : '';
				counter.style.color = len >= 20 && len <= 65 ? 'var(--pw-success)' : '';
			}
			if (!slugTouched && slugInput && !editId) {
				slugInput.value = utils.slugify(titleInput.value);
				state.slug = slugInput.value;
			}
		});

		/* --- تصویر شاخص --- */
		function renderThumb() {
			var box = $('#pw-thumb-box');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			if (state.thumbUrl) {
				var removeBtn = el('button.pw-image-preview__remove', {
					type: 'button',
					html: utils.icon('trash', 15)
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
					html: '<strong>انتخاب تصویر شاخص</strong><br>ابعاد پیشنهادی: ۱۲۰۰×۶۳۰ پیکسل'
				})
			]);

			picker.addEventListener('click', function () {
				ui.selectMedia({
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

		renderThumb();

		/* --- دسته‌بندی --- */
		function renderTaxonomies() {
			var box = $('#pw-taxonomies');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			(data.taxonomies || []).forEach(function (tax) {
				var section = el('div.pw-section');

				var addBtn = el('button.pw-btn.pw-btn--ghost.pw-btn--sm', {
					type: 'button',
					html: utils.icon('plus', 14) + ' جدید',
					style: { marginInlineStart: 'auto' }
				});

				addBtn.addEventListener('click', function () {
					ui.prompt({ title: 'افزودن ' + tax.label, label: 'نام', confirmText: 'ایجاد' }).then(function (name) {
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

				var selected = state.terms[tax.name] || [];

				if (tax.hierarchical) {
					var list = el('div.pw-term-list');
					var byParent = {};

					tax.terms.forEach(function (term) {
						(byParent[term.parent] = byParent[term.parent] || []).push(term);
					});

					(function addLevel(parentId, depth) {
						(byParent[parentId] || []).forEach(function (term) {
							var item = el('div.pw-term-item', {
								class: depth === 1 ? 'pw-term-item--child' : (depth >= 2 ? 'pw-term-item--grandchild' : '')
							});

							item.appendChild(ui.checkbox({
								label: term.name + (term.count ? ' (' + term.count + ')' : ''),
								checked: selected.indexOf(term.id) !== -1,
								onChange: function (e) {
									toggleTerm(tax.name, term.id, e.target.checked);
								}
							}));

							list.appendChild(item);
							addLevel(term.id, depth + 1);
						});
					})(0, 0);

					section.appendChild(list);
				} else {
					var chips = el('div.pw-chips');

					tax.terms.forEach(function (term) {
						var isSelected = selected.indexOf(term.id) !== -1;
						var chip = el('span.pw-chip.pw-chip--outline.pw-chip--selectable', {
							class: isSelected ? 'is-selected' : '',
							text: term.name
						});

						chip.addEventListener('click', function () {
							var nowSelected = !chip.classList.contains('is-selected');
							chip.classList.toggle('is-selected', nowSelected);
							toggleTerm(tax.name, term.id, nowSelected);
						});

						chips.appendChild(chip);
					});

					section.appendChild(chips);
				}

				box.appendChild(section);
			});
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

		/* --- ویرایشگر --- */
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

		/* --- بازبینی --- */
		function renderReview() {
			syncEditor();

			var box = $('#pw-review-list');
			if (!box) {
				return;
			}

			box.innerHTML = '';

			var wordCount = String(state.content).replace(/<[^>]*>/g, ' ').trim().split(/\s+/).filter(Boolean).length;
			var termCount = Object.keys(state.terms).reduce(function (sum, key) {
				return sum + (state.terms[key] || []).length;
			}, 0);

			var rows = [
				{ icon: 'edit', label: 'عنوان', value: state.title || '—', step: 0 },
				{ icon: 'post', label: 'تعداد کلمات', value: wordCount + ' کلمه', step: 0 },
				{ icon: 'image', label: 'تصویر شاخص', value: state.thumbUrl ? 'انتخاب شده' : 'ندارد', step: 1 },
				{ icon: 'tag', label: 'دسته و برچسب', value: termCount ? termCount + ' مورد' : 'انتخاب نشده', step: 2 }
			];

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

			var preview = $('#pw-preview');
			if (preview) {
				preview.innerHTML = '';
				preview.appendChild(el('div.pw-preview', {}, [
					state.thumbUrl
						? el('img.pw-preview__img', { src: state.thumbUrl, alt: '' })
						: el('div.pw-preview__placeholder', { html: utils.icon('image', 34) }),
					el('div.pw-preview__body', {}, [
						el('div.pw-preview__title', { text: state.title || 'عنوان نوشته' }),
						el('div.pw-preview__excerpt', {
							text: state.excerpt || String(state.content).replace(/<[^>]*>/g, ' ').trim().slice(0, 140) || 'چکیده مطلب…'
						})
					])
				]));
			}
		}

		/* --- ذخیره --- */
		function submit(asDraft) {
			syncEditor();

			var payload = {
				id: state.id,
				type: 'post',
				title: state.title,
				content: state.content,
				excerpt: state.excerpt,
				slug: state.slug,
				status: asDraft ? 'draft' : state.status,
				thumbId: state.thumbId,
				terms: state.terms
			};

			if (!payload.title || payload.title.trim().length < 2) {
				ui.toast('عنوان نوشته را وارد کنید.', 'warning');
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

			panel.innerHTML = '';
			panel.appendChild(el('div.pw-success-screen', {}, [
				el('div.pw-success-screen__icon', {
					html: '<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>'
				}),
				el('h2', { text: editId ? 'تغییرات ذخیره شد!' : 'نوشته با موفقیت ثبت شد!' }),
				el('p', {
					text: res.status === 'publish' ? 'نوشته شما منتشر شد.' : 'نوشته ذخیره شد.'
				}),
				el('div.pw-success-actions', {}, [
					el('a.pw-btn.pw-btn--primary', {
						href: utils.url('post'),
						html: utils.icon('plus', 16) + ' نوشته جدید'
					}),
					el('a.pw-btn.pw-btn--secondary', {
						href: res.link,
						target: '_blank',
						rel: 'noopener',
						html: utils.icon('eye', 16) + ' مشاهده'
					}),
					el('a.pw-btn.pw-btn--ghost', {
						href: PW.data.baseUrl,
						html: utils.icon('home', 16) + ' داشبورد'
					})
				])
			]));

			var stepsBox = $('.pw-steps', root);
			stepsBox && stepsBox.classList.add('pw-hidden');

			window.scrollTo({ top: 0, behavior: 'smooth' });
		}

		var draftBtn = $('[data-wizard-draft]', root);
		draftBtn && draftBtn.addEventListener('click', function () {
			submit(true);
		});

		/* --- بارگذاری برای ویرایش --- */
		function fillForm() {
			var setValue = function (selector, value) {
				var node = $(selector);
				if (node) {
					node.value = value === null || value === undefined ? '' : value;
					node.dispatchEvent(new Event('input'));
				}
			};

			setValue('#pw-title', state.title);
			setValue('#pw-excerpt', state.excerpt);
			setValue('#pw-slug', state.slug);
			setValue('#pw-status', state.status);
			setEditorContent(state.content);

			renderThumb();
			renderTaxonomies();
			wizard.markClean();
		}

		if (editId) {
			PW.api.item(editId).then(function (item) {
				Object.assign(state, {
					id: item.id,
					title: item.title,
					content: item.content,
					excerpt: item.excerpt,
					slug: item.slug,
					status: item.status,
					thumbId: item.thumbId,
					thumbUrl: item.thumbUrl,
					terms: item.terms || {}
				});
				fillForm();
			}).catch(function (err) {
				ui.toast(err.message || 'خطا در بارگذاری', 'error');
			});
		} else {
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
