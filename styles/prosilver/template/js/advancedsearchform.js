/**
 * Advanced Search Box. An extension for the phpBB Forum Software package.
 *
 * On phpBB's advanced search page: fills in the form with what was in the header box when its
 * "Advanced search" link was followed. The link carries that in its fragment (#asb:keywords=...), so
 * nothing is sent to the server and nothing is searched until the form is submitted.
 *
 * @copyright (c) 2014, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */
(function () {
	'use strict';

	if (window.location.hash.indexOf('#asb:') !== 0) {
		return;
	}

	var keywords = document.querySelector('form[action*="search"] input[name="keywords"]');
	var form = keywords ? keywords.form : null;
	if (!form) {
		return;
	}

	var forums = [];
	window.location.hash.slice(5).split('&').forEach(function (pair) {
		var parts = pair.split('=');
		var name = decodeURIComponent(parts[0] || '');
		var value = decodeURIComponent(parts[1] || '');

		if (name === 'fid[]') {
			forums.push(value);
		} else if (name === 'keywords' || name === 'author') {
			if (form.elements[name]) {
				form.elements[name].value = value;
			}
		} else if (name === 'sf' || name === 'sr') {
			var radio = form.querySelector('input[type="radio"][name="' + name + '"][value="' + value.replace(/[^a-z]/g, '') + '"]');
			if (radio) {
				radio.checked = true;
			}
		}
	});

	var select = form.querySelector('select[name="fid[]"]');
	if (select && forums.length) {
		Array.prototype.forEach.call(select.options, function (option) {
			option.selected = forums.indexOf(option.value) !== -1;
		});
	}

	// The fragment has done its work; a reload or a copied address should not fill the form again.
	if (window.history.replaceState) {
		window.history.replaceState(null, '', window.location.pathname + window.location.search);
	}
}());
