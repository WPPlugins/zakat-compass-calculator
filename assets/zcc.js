(function () {
	'use strict';
	var TOLA = 11.664, SILVER_NISAB = 612.36, GOLD_NISAB = 87.48;

	function num(p, id) {
		var el = document.getElementById(p + id);
		var v = el ? parseFloat(el.value) : 0;
		return isNaN(v) || v < 0 ? 0 : v;
	}
	function val(p, id) {
		var el = document.getElementById(p + id);
		return el ? el.value : '';
	}
	function money(n, cur) {
		return cur + ' ' + n.toLocaleString(undefined, { maximumFractionDigits: 0 });
	}
	function line(text, strong) {
		var el = document.createElement(strong ? 'strong' : 'p');
		el.textContent = text;
		return el;
	}

	function calc(btn) {
		var p = btn.getAttribute('data-prefix');
		var box = btn.closest('.zcc-box');
		var cur = box ? box.getAttribute('data-currency') : '';
		var out = document.getElementById(p + 'result');
		var unit = val(p, 'unit') === 'tola' ? TOLA : 1;
		var gp = num(p, 'gold_price'), sp = num(p, 'silver_price');

		var assets = num(p, 'cash') + num(p, 'gold') * unit * gp + num(p, 'silver') * unit * sp +
			num(p, 'business') + num(p, 'invest') + num(p, 'owed');
		var net = Math.max(assets - num(p, 'debts'), 0);
		var useGold = val(p, 'nisab') === 'gold';
		var price = useGold ? gp : sp;

		out.textContent = '';
		if (!price) {
			out.appendChild(line('Please enter the ' + (useGold ? 'gold' : 'silver') + ' price per gram to find the nisab.'));
			return;
		}
		var nisab = (useGold ? GOLD_NISAB : SILVER_NISAB) * price;
		out.appendChild(line('Net wealth: ' + money(net, cur)));
		out.appendChild(line('Nisab: ' + money(nisab, cur)));
		if (net >= nisab) {
			out.appendChild(line('Zakat due (2.5%): ' + money(net * 0.025, cur), true));
		} else {
			out.appendChild(line('Your wealth is below the nisab, so no zakat is due.', true));
		}
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.zcc-btn') : null;
		if (btn) { calc(btn); }
	});
})();
