/**
 * Advanced Search Box. An extension for the phpBB Forum Software package.
 *
 * Enhances prosilver's header search form in place. Without this script the form is the stock one and
 * still searches; with it, the form gains scope and field choices, filter chips and suggestions.
 * The final search always goes through the form's ordinary GET submit to search.php.
 *
 * @copyright (c) 2014, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */
(function () {
	'use strict';

	var configEl = document.getElementById('asb-config');
	var host = document.getElementById('search-box');
	if (!configEl || !host) {
		return;
	}

	var form = host.querySelector('form');
	var input = host.querySelector('input[name="keywords"]');
	if (!form || !input) {
		return;
	}

	var config = JSON.parse(configEl.getAttribute('data-config'));
	var L = config.lang;
	var context = config.context || {};

	var DEBOUNCE_MS = 160;
	var SHEET_QUERY = window.matchMedia('(max-width: 700px)');

	/**
	 * Everything the box currently means. Rendering reads from here; nothing reads state back out of the DOM.
	 *
	 * scope:  { type: 'board' } | { type: 'forum', id, name, own } | { type: 'topic', id, title }
	 * fields: 'all' | 'titleonly' | 'firstpost'
	 * author: null | { id, name }
	 */
	var state = {
		scope: { type: 'board' },
		fields: 'all',
		author: null,
		pickedForum: null,
		open: false,
		sheet: false,
		status: 'idle', // idle | loading | ready | error
		data: null,
		options: [],
		active: -1,
		action: 0
	};

	// ---------------------------------------------------------------- what this browser remembers

	var STORAGE_KEY = 'asb';
	var RECENT_LIMIT = 6;

	/**
	 * fields: the last "look in" choice. pin: 'forum' | 'topic' | null, the kind of scope to start in.
	 * recent: the last searches. Kinds, never ids: a pinned scope always means the page being viewed.
	 */
	var memory = { fields: 'all', pin: null, recent: [] };
	try {
		var stored = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '{}');
		if (/^(all|titleonly|firstpost)$/.test(stored.fields)) {
			memory.fields = stored.fields;
		}
		if (stored.pin === 'forum' || stored.pin === 'topic') {
			memory.pin = stored.pin;
		}
		if (Array.isArray(stored.recent)) {
			memory.recent = stored.recent.filter(function (entry) { return typeof entry === 'string'; }).slice(0, RECENT_LIMIT);
		}
	} catch (error) {
		// Storage switched off or unreadable: the box works, it just starts fresh every time.
	}

	function remember() {
		try {
			window.localStorage.setItem(STORAGE_KEY, JSON.stringify(memory));
		} catch (error) {
			// See above.
		}
	}

	function ownScope(kind) {
		if (kind === 'topic' && context.topicId) {
			return { type: 'topic', id: context.topicId, title: context.topicTitle };
		}
		// A pinned topic scope on a page without a topic falls back to the forum: the narrowest scope there is.
		if (kind && context.forumId) {
			return { type: 'forum', id: context.forumId, name: context.forumName, own: true };
		}
		return null;
	}

	state.fields = memory.fields;
	state.scope = ownScope(memory.pin) || { type: 'board' };

	var requestSeq = 0;
	var requestTimer = null;
	var requestAbort = null;
	var responseCache = {};
	var placeholder = input.getAttribute('placeholder') || '';

	// ---------------------------------------------------------------- small helpers

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (text !== undefined) {
			node.textContent = text;
		}
		return node;
	}

	function icon(name) {
		var node = el('i', 'icon fa-' + name + ' fa-fw');
		node.setAttribute('aria-hidden', 'true');
		return node;
	}

	function fill(template, value) {
		return template.replace('%s', value).replace('%d', value);
	}

	function query() {
		return input.value.replace(/\s+/g, ' ').trim();
	}

	/**
	 * Lower case without accents, one character in for one character out, so that positions found in the
	 * folded text are positions in the original. The database compares titles the same forgiving way.
	 */
	function folded(text) {
		return Array.prototype.map.call(text, function (character) {
			var base = character.normalize ? character.normalize('NFD').charAt(0) : character;
			return base.toLowerCase().charAt(0) || character;
		}).join('');
	}

	/** Wraps every occurrence of the typed words in <mark>, building text nodes only. */
	function highlighted(text, words) {
		var fragment = document.createDocumentFragment();
		var lower = folded(text);
		var marks = [];

		words.forEach(function (word) {
			var from = 0;
			var at;
			while (word && (at = lower.indexOf(word, from)) !== -1) {
				marks.push([at, at + word.length]);
				from = at + word.length;
			}
		});
		marks.sort(function (a, b) { return a[0] - b[0]; });

		var position = 0;
		marks.forEach(function (range) {
			if (range[0] < position) {
				return;
			}
			fragment.appendChild(document.createTextNode(text.slice(position, range[0])));
			fragment.appendChild(el('mark', '', text.slice(range[0], range[1])));
			position = range[1];
		});
		fragment.appendChild(document.createTextNode(text.slice(position)));

		return fragment;
	}

	// ---------------------------------------------------------------- structure

	// The closed width is whatever the style gave the stock box, measured before anything is changed;
	// on a phone the box is hidden and has no width, and the stylesheet's sheet layout takes over.
	var closedWidth = Math.ceil(host.getBoundingClientRect().width);
	if (closedWidth) {
		host.style.setProperty('--asb-width-closed', closedWidth + 'px');
	}
	host.classList.add('asb-host');

	var chips = el('span', 'asb-chips');
	input.parentNode.insertBefore(chips, input);

	// Hidden fields that turn the state into search.php parameters.
	var fields = el('span', 'asb-fields');
	fields.hidden = true;
	form.appendChild(fields);

	var closeButton = el('button', 'asb-close');
	closeButton.type = 'button';
	closeButton.title = L.close;
	closeButton.setAttribute('aria-label', L.close);
	closeButton.appendChild(icon('times'));
	input.parentNode.insertBefore(closeButton, input.nextSibling);

	var panel = el('div', 'asb-panel');
	panel.id = 'asb-panel';

	var progress = el('div', 'asb-progress');
	var filters = el('div', 'asb-filters');
	var scopeRow = el('div', 'asb-row');
	var fieldsRow = el('div', 'asb-row');
	var list = el('div', 'asb-list');
	var hint = el('p', 'asb-hint');
	var footer = el('div', 'asb-footer');
	var live = el('div', 'sr-only');

	list.id = 'asb-list';
	list.setAttribute('role', 'listbox');
	list.setAttribute('aria-label', L.list_label);
	live.setAttribute('role', 'status');
	live.setAttribute('aria-live', 'polite');

	var advanced = el('a', 'asb-advanced', L.advanced);
	advanced.href = config.searchUrl;
	var keys = el('span', 'asb-keys');
	[['↑↓', L.key_select], ['→', L.key_more], ['↵', L.key_search], ['Esc', L.key_close]].forEach(function (pair) {
		var item = el('span');
		item.appendChild(el('kbd', 'asb-key', pair[0]));
		item.appendChild(document.createTextNode(' ' + pair[1]));
		keys.appendChild(item);
	});
	keys.setAttribute('aria-hidden', 'true');
	footer.appendChild(advanced);
	footer.appendChild(keys);

	filters.appendChild(scopeRow);
	filters.appendChild(fieldsRow);
	panel.appendChild(progress);
	panel.appendChild(filters);
	panel.appendChild(list);
	panel.appendChild(hint);
	panel.appendChild(footer);
	panel.appendChild(live);
	host.appendChild(panel);

	input.setAttribute('role', 'combobox');
	input.setAttribute('aria-autocomplete', 'list');
	input.setAttribute('aria-expanded', 'false');
	input.setAttribute('aria-controls', 'asb-list');
	input.setAttribute('autocomplete', 'off');
	input.setAttribute('aria-keyshortcuts', '/');
	input.title = L.shortcut;


	// ---------------------------------------------------------------- rendering

	function scopeChoices() {
		var choices = [{ scope: { type: 'board' }, label: L.scope_board, icon: 'globe' }];

		if (context.forumId) {
			choices.push({
				scope: { type: 'forum', id: context.forumId, name: context.forumName, own: true },
				label: L.scope_forum,
				title: context.forumName,
				icon: 'folder-open-o'
			});
		}
		if (context.topicId) {
			choices.push({
				scope: { type: 'topic', id: context.topicId, title: context.topicTitle },
				label: L.scope_topic,
				title: context.topicTitle,
				icon: 'comments-o'
			});
		}
		if (state.pickedForum && state.pickedForum.id !== context.forumId) {
			choices.push({
				scope: { type: 'forum', id: state.pickedForum.id, name: state.pickedForum.name },
				label: fill(L.scope_forum_named, state.pickedForum.name),
				title: state.pickedForum.name,
				icon: 'folder-o'
			});
		}

		return choices;
	}

	function sameScope(a, b) {
		return a.type === b.type && (a.id || 0) === (b.id || 0);
	}

	function pillRow(row, label, choices, isChecked, onPick) {
		row.textContent = '';
		row.setAttribute('role', 'radiogroup');
		row.setAttribute('aria-label', label);
		row.appendChild(el('span', 'asb-row-label', label));

		var pills = el('span', 'asb-pills');
		choices.forEach(function (choice) {
			var pill = el('button', 'asb-pill');
			pill.type = 'button';
			pill.setAttribute('role', 'radio');
			pill.setAttribute('aria-checked', isChecked(choice) ? 'true' : 'false');
			if (choice.title) {
				pill.title = choice.title;
			}
			if (choice.icon) {
				pill.appendChild(icon(choice.icon));
			}
			pill.appendChild(el('span', 'asb-pill-text', choice.label));
			pill.addEventListener('click', function () {
				onPick(choice);
				input.focus();
			});
			pills.appendChild(pill);
		});
		row.appendChild(pills);
	}

	/** The pin at the end of the scope row: start every search in the forum or topic being viewed. */
	function pinButton() {
		var kind = state.scope.type === 'topic' ? 'topic' : (state.scope.type === 'forum' && state.scope.own ? 'forum' : null);
		if (!kind) {
			return null;
		}

		// Pinned when this scope is the one a new page would start in.
		var start = ownScope(memory.pin);
		var pinned = start !== null && start.type === kind;
		var button = el('button', 'asb-pin');
		button.type = 'button';
		button.setAttribute('aria-pressed', pinned ? 'true' : 'false');
		button.title = pinned ? L.pin_remove : (kind === 'topic' ? L.pin_topic : L.pin_forum);
		button.setAttribute('aria-label', button.title);
		button.appendChild(icon('thumb-tack'));
		button.addEventListener('click', function () {
			memory.pin = pinned ? null : kind;
			remember();
			renderFilters();
			input.focus();
		});
		return button;
	}

	function renderFilters() {
		pillRow(scopeRow, L.scope_label, scopeChoices(), function (choice) {
			return sameScope(choice.scope, state.scope);
		}, function (choice) {
			setScope(choice.scope);
		});

		var pin = pinButton();
		if (pin) {
			scopeRow.appendChild(pin);
		}

		pillRow(fieldsRow, L.fields_label, [
			{ value: 'all', label: L.fields_all },
			{ value: 'titleonly', label: L.fields_titles },
			{ value: 'firstpost', label: L.fields_first_post }
		], function (choice) {
			return choice.value === (state.scope.type === 'topic' ? 'all' : state.fields);
		}, function (choice) {
			state.fields = choice.value;
			memory.fields = choice.value;
			remember();
			render();
		});

		// Inside one topic, phpBB searches the posts; there is no title or first post to choose.
		if (state.scope.type === 'topic') {
			fieldsRow.setAttribute('aria-disabled', 'true');
		} else {
			fieldsRow.removeAttribute('aria-disabled');
		}
	}

	function renderChips() {
		chips.textContent = '';

		// While the box is closed there is little room: a scope chip then shows its short form.
		function chip(text, onRemove, shortText) {
			var button = el('button', 'asb-chip');
			button.type = 'button';
			button.title = fill(L.chip_remove, text);
			button.setAttribute('aria-label', fill(L.chip_remove, text));
			button.appendChild(el('span', 'asb-chip-text' + (shortText ? ' asb-chip-long' : ''), text));
			if (shortText) {
				button.appendChild(el('span', 'asb-chip-text asb-chip-short', shortText));
			}
			button.appendChild(icon('times'));
			button.addEventListener('click', function () {
				onRemove();
				input.focus();
			});
			chips.appendChild(button);
		}

		if (state.scope.type === 'forum') {
			chip(fill(L.chip_forum, state.scope.name), function () { setScope({ type: 'board' }); }, state.scope.own ? L.scope_forum : null);
		} else if (state.scope.type === 'topic') {
			chip(L.chip_topic, function () { setScope({ type: 'board' }); }, L.scope_topic);
		}
		if (state.author) {
			chip(fill(L.chip_author, state.author.name), function () { setAuthor(null); });
		}

		input.setAttribute('placeholder', state.author ? L.placeholder_more : placeholder);
	}

	/** search.php parameters for the current state; keywords come from the visible input. */
	function searchParams() {
		var params = [];
		if (state.scope.type === 'forum') {
			params.push(['fid[]', state.scope.id]);
		}
		if (state.scope.type === 'topic') {
			params.push(['t', state.scope.id], ['sf', 'msgonly']);
		} else if (state.fields === 'titleonly') {
			params.push(['sf', 'titleonly'], ['sr', 'topics']);
		} else if (state.fields === 'firstpost') {
			params.push(['sf', 'firstpost']);
		}
		if (state.author) {
			params.push(['author_id', state.author.id]);
		}
		return params;
	}

	function renderFields() {
		fields.textContent = '';
		searchParams().forEach(function (param) {
			var field = el('input');
			field.type = 'hidden';
			field.name = param[0];
			field.value = param[1];
			fields.appendChild(field);
		});
	}

	function option(kind, main, alt) {
		var row = el('div', 'asb-option asb-' + kind);
		row.id = 'asb-option-' + state.options.length;
		row.setAttribute('role', 'option');
		row.setAttribute('aria-selected', 'false');
		row.setAttribute('data-action', '0');

		var mainEl = el(main.href ? 'a' : 'button', 'asb-option-main');
		if (main.href) {
			mainEl.href = main.href;
		} else {
			mainEl.type = 'button';
			mainEl.addEventListener('click', main.run);
		}
		mainEl.tabIndex = -1;

		var iconEl = el('span', 'asb-option-icon');
		if (main.avatar) {
			// Avatar markup comes from phpBB's own avatar helper on the server.
			iconEl.innerHTML = main.avatar;
		} else if (main.initial) {
			iconEl.classList.add('asb-initial');
			iconEl.textContent = main.initial;
		} else {
			iconEl.appendChild(icon(main.icon));
		}
		mainEl.appendChild(iconEl);

		var text = el('span', 'asb-option-text');
		var title = el('span', 'asb-option-title');
		title.appendChild(main.title);
		if (main.colour) {
			title.style.color = main.colour;
		}
		text.appendChild(title);
		if (main.meta) {
			text.appendChild(el('span', 'asb-option-meta', main.meta));
		}
		mainEl.appendChild(text);
		row.appendChild(mainEl);

		if (main.label) {
			row.appendChild(el('span', 'asb-option-do', main.label));
		}

		var altEl = null;
		if (alt) {
			altEl = el(alt.href ? 'a' : 'button', 'asb-option-alt', alt.label);
			if (alt.href) {
				altEl.href = alt.href;
			} else {
				altEl.type = 'button';
				altEl.addEventListener('click', alt.run);
			}
			altEl.tabIndex = -1;
			row.appendChild(altEl);
		}

		state.options.push({ row: row, main: mainEl, alt: altEl });
		return row;
	}

	function group(label, rows, action) {
		var wrapper = el('div', 'asb-group');
		wrapper.setAttribute('role', 'group');
		wrapper.setAttribute('aria-label', label);
		var heading = el('div', 'asb-group-label');
		var text = el('span', '', label);
		text.setAttribute('aria-hidden', 'true');
		heading.appendChild(text);
		if (action) {
			var button = el('button', 'asb-group-action', action.label);
			button.type = 'button';
			button.addEventListener('click', action.run);
			heading.appendChild(button);
		}
		wrapper.appendChild(heading);
		rows.forEach(function (row) { wrapper.appendChild(row); });
		return wrapper;
	}

	function searchRow(text) {
		var row = el('div', 'asb-option asb-search-row');
		var main = el('button', 'asb-option-main');
		main.type = 'button';
		main.tabIndex = -1;
		main.addEventListener('click', submit);

		var iconEl = el('span', 'asb-option-icon');
		iconEl.appendChild(icon('search'));
		main.appendChild(iconEl);

		var label = el('span', 'asb-option-text');
		label.appendChild(el('span', 'asb-option-title', text));
		var where = [];
		if (state.scope.type === 'forum') {
			where.push(fill(L.chip_forum, state.scope.name));
		} else if (state.scope.type === 'topic') {
			where.push(L.chip_topic);
		}
		if (state.author && query()) {
			where.push(fill(L.chip_author, state.author.name));
		}
		if (state.scope.type !== 'topic' && state.fields !== 'all') {
			where.push(state.fields === 'titleonly' ? L.fields_titles : L.fields_first_post);
		}
		if (where.length) {
			label.appendChild(el('span', 'asb-option-meta', where.join(' · ')));
		}
		main.appendChild(label);
		row.appendChild(main);
		row.appendChild(el('kbd', 'asb-key', '↵'));

		return row;
	}

	function renderList() {
		var q = query();
		var words = folded(q).split(' ');
		var data = state.data;

		list.textContent = '';
		state.options = [];
		state.active = -1;
		state.action = 0;
		input.removeAttribute('aria-activedescendant');

		if (q) {
			list.appendChild(searchRow(fill(L.action_search, q)));
		} else if (state.author) {
			list.appendChild(searchRow(fill(L.action_author_posts, state.author.name)));
		}

		var showRecent = !q && !state.author && memory.recent.length > 0;
		if (showRecent) {
			list.appendChild(group(L.group_recent, memory.recent.map(function (entry) {
				return option('recent', {
					run: function () {
						input.value = entry;
						submit();
					},
					icon: 'history',
					title: document.createTextNode(entry),
					label: L.do_search
				});
			}), {
				label: L.recent_clear,
				run: function () {
					memory.recent = [];
					remember();
					renderList();
					input.focus();
				}
			}));
		}

		var count = 0;
		if (data && q.length >= config.minLength) {
			if (data.topics.length) {
				list.appendChild(group(L.group_topics, data.topics.map(function (topic) {
					return option('topic', {
						href: topic.url,
						icon: 'comments-o',
						title: highlighted(topic.title, words),
						meta: [topic.forum, topic.replies, topic.time].join(' · '),
						label: L.do_open
					});
				})));
			}
			if (data.forums.length) {
				list.appendChild(group(L.group_forums, data.forums.map(function (forum) {
					return option('forum', {
						href: forum.url,
						icon: 'folder-o',
						title: highlighted(forum.name, words),
						meta: forum.parent ? fill(L.chip_forum, forum.parent) : '',
						label: L.do_open
					}, forum.searchable ? {
						label: L.do_search_here,
						run: function () {
							state.pickedForum = { id: forum.id, name: forum.name };
							input.value = '';
							setScope({ type: 'forum', id: forum.id, name: forum.name });
							input.focus();
						}
					} : null);
				})));
			}
			if (data.members.length) {
				list.appendChild(group(L.group_members, data.members.map(function (member) {
					// In a search box, a member's name most often means "what did they write".
					return option('member', {
						run: function () {
							input.value = '';
							setAuthor({ id: member.id, name: member.name });
							input.focus();
						},
						avatar: member.avatar,
						initial: member.name.charAt(0),
						title: highlighted(member.name, words),
						colour: member.colour,
						meta: member.posts,
						label: L.do_posts
					}, {
						label: L.do_profile,
						href: member.url
					});
				})));
			}
			count = state.options.length;
		}

		var message = '';
		if (state.status === 'error') {
			message = L.hint_error;
		} else if (!q && !state.author && !showRecent) {
			message = state.scope.type === 'topic' ? L.hint_empty_topic : L.hint_empty;
		} else if (state.status === 'ready' && !count && q.length >= config.minLength && state.scope.type !== 'topic') {
			message = L.hint_none;
		}
		hint.textContent = message;

		host.classList.toggle('asb-loading', state.status === 'loading');
		list.setAttribute('aria-busy', state.status === 'loading' ? 'true' : 'false');

		if (state.status === 'loading') {
			live.textContent = L.status_loading;
		} else if (state.status === 'ready' && count) {
			live.textContent = count === 1 ? L.status_one : fill(L.status_many, count);
		} else {
			live.textContent = message;
		}
	}

	function render() {
		renderFilters();
		renderChips();
		renderFields();
		renderList();

		var hash = searchParams().concat([['keywords', query()], ['author', state.author ? state.author.name : '']]).map(function (param) {
			return encodeURIComponent(param[0]) + '=' + encodeURIComponent(param[1]);
		}).join('&');
		advanced.href = config.searchUrl + '#asb:' + hash;
	}

	// ---------------------------------------------------------------- state changes

	function setScope(scope) {
		state.scope = scope;
		state.data = null;
		render();
		requestSuggestions();
	}

	function setAuthor(author) {
		state.author = author;
		state.data = null;
		render();
		requestSuggestions();
	}

	function setActive(index, action) {
		var previous = state.options[state.active];
		if (previous) {
			previous.row.classList.remove('asb-active');
			previous.row.setAttribute('aria-selected', 'false');
		}

		state.active = index;
		state.action = action || 0;

		var current = state.options[index];
		if (!current) {
			input.removeAttribute('aria-activedescendant');
			return;
		}
		current.row.classList.add('asb-active');
		current.row.setAttribute('aria-selected', 'true');
		current.row.setAttribute('data-action', String(state.action));
		current.row.scrollIntoView({ block: 'nearest' });
		input.setAttribute('aria-activedescendant', current.row.id);
	}

	function open() {
		if (state.open) {
			return;
		}
		state.open = true;
		host.classList.add('asb-open');
		input.setAttribute('aria-expanded', 'true');
		render();
		requestSuggestions();
	}

	function close() {
		if (!state.open && !state.sheet) {
			return;
		}
		state.open = false;
		state.sheet = false;
		host.classList.remove('asb-open');
		document.documentElement.classList.remove('asb-sheet-open');
		input.setAttribute('aria-expanded', 'false');
		setActive(-1);
	}

	function openSheet() {
		state.sheet = true;
		document.documentElement.classList.add('asb-sheet-open');
		open();
		input.focus();
	}

	function submit() {
		if (form.requestSubmit) {
			form.requestSubmit();
		} else {
			form.submit();
		}
	}

	// ---------------------------------------------------------------- suggestions

	function suggestUrl(q) {
		var url = config.suggestUrl + (config.suggestUrl.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(q);
		if (state.scope.type === 'forum') {
			url += '&f=' + state.scope.id;
		} else if (state.scope.type === 'topic') {
			url += '&t=' + state.scope.id;
		}
		return url;
	}

	function requestSuggestions() {
		var q = query();
		var seq = ++requestSeq;

		clearTimeout(requestTimer);
		if (requestAbort) {
			requestAbort.abort();
			requestAbort = null;
		}

		if (q.length < config.minLength) {
			state.status = 'idle';
			state.data = null;
			renderList();
			return;
		}

		var url = suggestUrl(q);
		if (responseCache[url]) {
			state.status = 'ready';
			state.data = responseCache[url];
			renderList();
			return;
		}

		// Until the answer arrives, what is on screen belongs to an older query: parked, not selectable.
		state.status = 'loading';
		renderList();

		requestTimer = setTimeout(function () {
			requestAbort = window.AbortController ? new AbortController() : null;
			fetch(url, {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' },
				signal: requestAbort ? requestAbort.signal : undefined
			}).then(function (response) {
				// Asked to slow down, or the board is busy: no suggestions this time, and no alarm either.
				if (response.status === 429 || response.status === 503) {
					return { topics: [], forums: [], members: [], quiet: true };
				}
				if (!response.ok) {
					throw new Error('HTTP ' + response.status);
				}
				return response.json();
			}).then(function (data) {
				if (seq !== requestSeq) {
					return;
				}
				if (!data.quiet) {
					responseCache[url] = data;
				}
				state.status = data.quiet ? 'idle' : 'ready';
				state.data = data;
				renderList();
			}).catch(function (error) {
				if (seq !== requestSeq || (error && error.name === 'AbortError')) {
					return;
				}
				state.status = 'error';
				state.data = null;
				renderList();
			});
		}, DEBOUNCE_MS);
	}

	// ---------------------------------------------------------------- events

	input.addEventListener('focus', open);
	input.addEventListener('click', open);

	input.addEventListener('input', function () {
		open();
		render();
		requestSuggestions();
	});

	input.addEventListener('keydown', function (event) {
		var selectable = state.status === 'loading' ? [] : state.options;
		var current = selectable[state.active];

		switch (event.key) {
			case 'ArrowDown':
			case 'ArrowUp':
				event.preventDefault();
				open();
				if (!selectable.length) {
					return;
				}
				var step = event.key === 'ArrowDown' ? 1 : -1;
				var next = state.active + step;
				// One position past either end is the input itself: Enter searches again.
				if (next < -1) {
					next = selectable.length - 1;
				} else if (next >= selectable.length) {
					next = -1;
				}
				setActive(next);
				break;

			case 'ArrowRight':
			case 'ArrowLeft':
				if (current && current.alt) {
					event.preventDefault();
					setActive(state.active, event.key === 'ArrowRight' ? 1 : 0);
				}
				break;

			case 'Enter':
				// Only a suggestion that was deliberately moved to takes Enter away from the search.
				if (current) {
					event.preventDefault();
					(state.action === 1 && current.alt ? current.alt : current.main).click();
				} else {
					close();
				}
				break;

			case 'Escape':
				if (current) {
					setActive(-1);
				} else if (state.open) {
					event.preventDefault();
					close();
					if (!SHEET_QUERY.matches) {
						input.blur();
					}
				}
				break;

			case 'Backspace':
				if (input.value === '' && (state.author || state.scope.type !== 'board')) {
					event.preventDefault();
					if (state.author) {
						setAuthor(null);
					} else {
						setScope({ type: 'board' });
					}
				}
				break;
		}
	});

	// Pointer movement and arrow keys share one highlight.
	list.addEventListener('mousemove', function (event) {
		var row = event.target.closest ? event.target.closest('.asb-option') : null;
		if (!row || state.status === 'loading') {
			return;
		}
		for (var i = 0; i < state.options.length; i++) {
			if (state.options[i].row === row && i !== state.active) {
				setActive(i);
			}
		}
	});

	// Keep focus in the input when the panel is clicked, so typing continues.
	panel.addEventListener('mousedown', function (event) {
		if (!event.target.closest('a')) {
			event.preventDefault();
		}
	});

	host.addEventListener('focusout', function (event) {
		if (state.sheet) {
			return;
		}
		if (!event.relatedTarget || !host.contains(event.relatedTarget)) {
			close();
		}
	});

	document.addEventListener('mousedown', function (event) {
		if (state.open && !state.sheet && !host.contains(event.target)) {
			close();
		}
	});

	closeButton.addEventListener('click', function () {
		close();
		input.blur();
	});

	form.addEventListener('submit', function () {
		renderFields();

		var q = query();
		if (q) {
			memory.recent = [q].concat(memory.recent.filter(function (entry) { return entry !== q; })).slice(0, RECENT_LIMIT);
			remember();
		}
	});

	// phpBB's own "search this forum" and "search this topic" boxes hand over to this one, scope already
	// set. Their gear link to the full advanced search page stays as it is.
	[['forum-search', 'forum'], ['topic-search', 'topic']].forEach(function (pair) {
		var local = document.getElementById(pair[0]);
		var field = local ? local.querySelector('input[type="search"], input[name="keywords"]') : null;
		var scope = ownScope(pair[1]);
		if (!field || !scope || scope.type !== pair[1]) {
			return;
		}
		field.addEventListener('focus', function () {
			field.blur();
			if (field.value) {
				input.value = field.value;
				field.value = '';
			}
			state.scope = scope;
			if (SHEET_QUERY.matches) {
				openSheet();
			} else {
				input.focus();
			}
			render();
			requestSuggestions();
		});
	});

	// On a phone prosilver hides the header box and shows a search icon; that icon opens the sheet.
	Array.prototype.forEach.call(document.querySelectorAll('.responsive-search a'), function (link) {
		link.addEventListener('click', function (event) {
			if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) {
				return;
			}
			event.preventDefault();
			openSheet();
		});
	});

	SHEET_QUERY.addEventListener('change', function () {
		close();
		input.blur();
	});

	// "/" jumps to the search from anywhere outside a text field. On a German keyboard "/" needs Shift+7,
	// so the key that sits where "/" is on a US keyboard (there it types "-") does the same on its own.
	document.addEventListener('keydown', function (event) {
		var slash = event.key === '/' || (event.code === 'Slash' && !event.shiftKey);
		if (!slash || event.ctrlKey || event.metaKey || event.altKey) {
			return;
		}
		var target = event.target;
		if (target && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName))) {
			return;
		}
		event.preventDefault();
		if (SHEET_QUERY.matches) {
			openSheet();
		} else {
			input.focus();
		}
	});

	render();
}());
