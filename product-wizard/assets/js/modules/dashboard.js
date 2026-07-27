/**
 * Product Wizard — ماژول داشبورد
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

	PW.module('dashboard', function (root) {
		var statsBox = $('#pw-dash-stats', root);
		var recentBox = $('#pw-dash-recent', root);

		PW.api.stats().then(function (stats) {
			renderStats(stats);
			renderRecent(stats.recent || []);
		}).catch(function (err) {
			statsBox.innerHTML = '';
			recentBox.innerHTML = '';
			recentBox.appendChild(ui.empty({ icon: 'warning', title: 'خطا در دریافت آمار', message: err.message }));
		});

		function renderStats(stats) {
			statsBox.innerHTML = '';

			var cards = [];

			if (stats.hasWoo) {
				cards.push({
					icon: 'box',
					color: '#8b5cf6',
					value: stats.products.publish,
					label: 'محصول منتشر شده'
				});
				cards.push({
					icon: 'edit',
					color: '#f59e0b',
					value: stats.products.draft + stats.products.pending,
					label: 'محصول پیش‌نویس'
				});
			}

			cards.push({
				icon: 'post',
				color: '#0ea5e9',
				value: stats.posts.publish,
				label: 'نوشته منتشر شده'
			});

			cards.push({
				icon: 'tag',
				color: '#10b981',
				value: (stats.terms.productCats || 0) + stats.terms.categories,
				label: 'دسته‌بندی'
			});

			if (stats.hasWoo && stats.terms.attributes) {
				cards.push({
					icon: 'sliders',
					color: '#ec4899',
					value: stats.terms.attributes,
					label: 'ویژگی محصول'
				});
			}

			cards.forEach(function (card) {
				var node = el('div.pw-stat', { style: { '--pw-stat-color': card.color } }, [
					el('div.pw-stat__icon', { html: utils.icon(card.icon, 22) }),
					el('div', {}, [
						el('div.pw-stat__value', { text: '0' }),
						el('div.pw-stat__label', { text: card.label })
					])
				]);

				statsBox.appendChild(node);
				animateNumber($('.pw-stat__value', node), Number(card.value) || 0);
			});
		}

		function animateNumber(node, target) {
			if (!node) {
				return;
			}

			var duration = 700;
			var start = performance.now();

			function tick(now) {
				var progress = Math.min((now - start) / duration, 1);
				var eased = 1 - Math.pow(1 - progress, 3);
				node.textContent = Math.round(target * eased).toLocaleString('fa-IR');
				if (progress < 1) {
					requestAnimationFrame(tick);
				}
			}

			requestAnimationFrame(tick);
		}

		function renderRecent(items) {
			recentBox.innerHTML = '';

			if (!items.length) {
				recentBox.appendChild(ui.empty({
					icon: 'post',
					title: 'هنوز محتوایی ثبت نشده',
					message: 'اولین محصول یا نوشته خود را اضافه کنید.'
				}));
				return;
			}

			var body = el('tbody');

			items.forEach(function (item) {
				var isProduct = item.type !== 'post';
				var editUrl = utils.url(isProduct ? 'product' : 'post', { id: item.id });

				body.appendChild(el('tr', {}, [
					el('td', { style: { width: '56px' } }, item.thumb
						? el('img.pw-table__thumb', { src: item.thumb, alt: '', loading: 'lazy' })
						: el('div.pw-table__placeholder', { html: utils.icon(isProduct ? 'box' : 'post', 17) })),
					el('td', {}, [
						el('a', {
							href: editUrl,
							text: item.title,
							style: { fontWeight: '600', color: 'var(--pw-text)' }
						}),
						el('div.pw-text-muted.pw-text-sm', { text: item.dateHuman + ' پیش' })
					]),
					el('td', { style: { width: '110px' } }, ui.statusBadge(item.status)),
					el('td', { style: { width: '44px' } }, el('a.pw-row-btn', {
						href: editUrl,
						html: utils.icon('edit', 15),
						title: 'ویرایش'
					}))
				]));
			});

			recentBox.appendChild(el('div.pw-table-wrap', {}, [
				el('table.pw-table', {}, body)
			]));
		}
	});
})(window, document);
