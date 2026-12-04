/* AQUA MECH RO Plant Manager – admin scripts */
(function ($) {
	'use strict';

	var CUR = (window.AMRO && window.AMRO.currency) || 'Rs';

	function num(v) {
		var n = parseFloat(String(v === undefined || v === null ? '' : v).replace(/[, ]/g, ''));
		return isFinite(n) ? n : 0;
	}
	// Pakistani grouping: 1,23,45,678
	function fmt(n) {
		n = Math.round(num(n) * 100) / 100;
		var neg = n < 0, parts = Math.abs(n).toFixed(2).split('.'), i = parts[0];
		var last3 = i.slice(-3), rest = i.slice(0, -3);
		var out = rest ? rest.replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + last3 : last3;
		if (parts[1] !== '00') { out += '.' + parts[1]; }
		return (neg ? '-' : '') + out;
	}
	function money(n) { return CUR + ' ' + fmt(n); }
	function el(tag, cls, text) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		if (text !== undefined) { e.textContent = text; }
		return e;
	}

	/* ---------- Confirm links ---------- */
	$(document).on('click', 'a[data-confirm]', function (e) {
		if (!window.confirm($(this).data('confirm'))) { e.preventDefault(); }
	});

	/* ---------- POS ---------- */
	function initPOS() {
		var form = document.getElementById('amro-pos-form');
		if (!form || !window.AMRO_POS) { return; }
		var products = window.AMRO_POS.products || [];
		var customers = window.AMRO_POS.customers || {};
		var byId = {};
		products.forEach(function (p) { byId[p.id] = p; });

		var cart = [];           // [{id, qty, price}]
		var cat = '', search = '', payType = 'cash';
		var grid = document.getElementById('amro-pos-grid');
		var cartBox = document.getElementById('amro-cart');
		var $paid = $('#amro-paid'), $disc = $('#amro-discount'), $cust = $('#amro-customer');

		function inCart(id) {
			for (var i = 0; i < cart.length; i++) { if (cart[i].id === id) { return cart[i]; } }
			return null;
		}

		function renderGrid() {
			if (!products.length) { return; }
			grid.innerHTML = '';
			var q = search.toLowerCase();
			var shown = 0;
			products.forEach(function (p) {
				if (cat && p.cat !== cat) { return; }
				if (q && (p.name + ' ' + p.code).toLowerCase().indexOf(q) === -1) { return; }
				shown++;
				var b = el('button', 'amro-pcard');
				b.type = 'button';
				b.appendChild(el('span', 'cat', p.cat || ' '));
				b.appendChild(el('span', 'name', p.name));
				var meta = el('span', 'meta');
				meta.appendChild(el('b', '', money(p.price)));
				var left = p.service ? 'Service' : 'Stock ' + p.stock;
				meta.appendChild(el('span', (!p.service && p.stock <= p.min) ? 'low' : '', left));
				b.appendChild(meta);
				if (!p.service && p.stock <= 0) {
					b.disabled = true;
					b.title = 'Out of stock';
				}
				b.addEventListener('click', function () { add(p.id); });
				grid.appendChild(b);
			});
			if (!shown) { grid.appendChild(el('p', 'amro-empty', 'No products match.')); }
		}

		function add(id) {
			var p = byId[id], line = inCart(id);
			if (!p) { return; }
			var have = line ? line.qty : 0;
			if (!p.service && have + 1 > p.stock) {
				window.alert('Only ' + p.stock + ' in stock for ' + p.name + '.');
				return;
			}
			if (line) { line.qty++; } else { cart.push({ id: id, qty: 1, price: p.price }); }
			renderCart();
		}

		function totals() {
			var sub = 0;
			cart.forEach(function (l) { sub += l.qty * l.price; });
			var disc = Math.min(Math.max(num($disc.val()), 0), sub);
			return { sub: sub, disc: disc, total: Math.round((sub - disc) * 100) / 100 };
		}

		function renderCart() {
			cartBox.innerHTML = '';
			if (!cart.length) {
				cartBox.appendChild(el('p', 'amro-empty', 'Tap a product to add it'));
			}
			cart.forEach(function (l, idx) {
				var p = byId[l.id];
				var row = el('div', 'amro-cline');
				var info = el('div');
				info.appendChild(el('div', 'nm', p.name));
				var pr = el('label', 'pr');
				pr.appendChild(document.createTextNode('@ ' + CUR));
				var inp = document.createElement('input');
				inp.type = 'text';
				inp.inputMode = 'decimal';
				inp.value = l.price;
				inp.setAttribute('aria-label', 'Price for ' + p.name);
				inp.addEventListener('change', function () { l.price = Math.max(0, num(inp.value)); renderCart(); });
				pr.appendChild(inp);
				info.appendChild(pr);

				var qty = el('div', 'amro-qty');
				var minus = el('button', '', '−'); minus.type = 'button'; minus.setAttribute('aria-label', 'Decrease quantity');
				var plus = el('button', '', '+'); plus.type = 'button'; plus.setAttribute('aria-label', 'Increase quantity');
				minus.addEventListener('click', function () { l.qty--; if (l.qty <= 0) { cart.splice(idx, 1); } renderCart(); });
				plus.addEventListener('click', function () { add(l.id); });
				qty.appendChild(minus); qty.appendChild(el('span', '', String(l.qty))); qty.appendChild(plus);

				row.appendChild(info); row.appendChild(qty); row.appendChild(el('div', 'lt', fmt(l.qty * l.price)));
				cartBox.appendChild(row);
			});
			update();
		}

		function update() {
			var t = totals();
			$('#amro-subtotal').text(money(t.sub));
			$('#amro-total').text(money(t.total));
			if (payType === 'cash') { $paid.val(t.total); }
			if (payType === 'credit') { $paid.val(0); }
			$paid.prop('readonly', payType !== 'partial');

			var cid = $cust.val();
			var bal = customers[cid] ? customers[cid].balance : 0;
			$('#amro-prev-balance').prop('hidden', !(bal > 0.009)).text('Previous balance: ' + money(bal));
			var due = t.total - num($paid.val());
			var note = $('#amro-udhaar-note');
			if (due > 0.009 && cart.length) {
				note.prop('hidden', false).text(money(due) + ' will be added to the customer\'s udhaar.');
			} else if (due < -0.009) {
				note.prop('hidden', false).text(money(-due) + ' extra will be adjusted against old balance.');
			} else {
				note.prop('hidden', true);
			}
		}

		$('#amro-pos-cats').on('click', '.amro-chip', function () {
			$('#amro-pos-cats .amro-chip').removeClass('is-on');
			$(this).addClass('is-on');
			cat = $(this).data('cat') || '';
			renderGrid();
		});
		$('#amro-pos-search').on('input', function () { search = this.value; renderGrid(); })
			.on('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					var first = grid.querySelector('.amro-pcard:not([disabled])');
					if (first) { first.click(); this.select(); }
				}
			});
		$('#amro-paytype').on('click', 'button', function () {
			$('#amro-paytype button').removeClass('is-on');
			$(this).addClass('is-on');
			payType = $(this).data('type');
			if (payType === 'partial') { $paid.val('').trigger('focus'); }
			update();
		});
		$disc.on('input', update);
		$paid.on('input', update);
		$cust.on('change', function () {
			$('#amro-new-customer').prop('hidden', this.value !== 'new');
			update();
		});

		form.addEventListener('submit', function (e) {
			if (!cart.length) { e.preventDefault(); window.alert('Add at least one product.'); return; }
			var t = totals();
			if ($cust.val() === '0' && num($paid.val()) < t.total) {
				e.preventDefault();
				window.alert('Walk-in sales must be paid in full. Select or add a customer to give udhaar.');
				return;
			}
			if ($cust.val() === 'new' && !$.trim($('[name="new_name"]').val())) {
				e.preventDefault(); window.alert('Enter the new customer\'s name.'); return;
			}
			document.getElementById('amro-items').value = JSON.stringify(cart);
		});

		renderGrid();
		renderCart();
	}

	/* ---------- Purchase entry rows ---------- */
	function initPurchase() {
		var form = document.getElementById('amro-purchase-form');
		if (!form) { return; }
		var tpl = document.getElementById('amro-prow');
		var body = document.getElementById('amro-pitems');

		function recalc() {
			var total = 0;
			$(body).find('tr').each(function () {
				var q = num($(this).find('.amro-p-qty').val()), p = num($(this).find('.amro-p-price').val());
				$(this).find('.amro-p-total strong').text(fmt(q * p));
				total += q * p;
			});
			$('#amro-ptotal').text(money(total));
			$('#amro-ppayable').text(money(Math.max(0, total - num($('#pu-paid').val()))));
		}
		function addRow() {
			body.appendChild(tpl.content.cloneNode(true));
			recalc();
		}
		$('#amro-padd').on('click', addRow);
		$(body).on('change', '.amro-p-prod', function () {
			var price = $(this).find('option:selected').data('price');
			$(this).closest('tr').find('.amro-p-price').val(price || 0);
			recalc();
		});
		$(body).on('input', 'input', recalc);
		$(body).on('click', '.amro-p-del', function () { $(this).closest('tr').remove(); recalc(); });
		$('#pu-paid').on('input', recalc);
		addRow();
	}

	/* ---------- Installation form: fill address from customer ---------- */
	function initInstall() {
		$('#in-c').on('change', function () {
			var a = $(this).find('option:selected').data('address');
			var $addr = $('#in-a');
			if (a && !$addr.val()) { $addr.val(a); }
		});
	}

	/* ---------- Settings: logo picker ---------- */
	function initLogo() {
		var frame;
		$('#amro-logo-btn').on('click', function (e) {
			e.preventDefault();
			if (!window.wp || !wp.media) { return; }
			if (!frame) {
				frame = wp.media({ title: 'Choose shop logo', library: { type: 'image' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					$('#amro-logo').val(a.url);
					$('#amro-logo-preview').empty().append($('<img>').attr({ src: a.url, alt: 'Shop logo' }));
					$('#amro-logo-clear').prop('hidden', false);
				});
			}
			frame.open();
		});
		$('#amro-logo-clear').on('click', function () {
			$('#amro-logo').val('');
			$('#amro-logo-preview').text('Shop logo');
			$(this).prop('hidden', true);
		});
	}

	$(function () {
		initPOS();
		initPurchase();
		initInstall();
		initLogo();
	});
})(jQuery);
