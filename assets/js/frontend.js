/**
 * NYDLA CMSP — podcast filters + events/sponsors AJAX pagination.
 */
(function () {
	'use strict';

	function initPodcastFilters() {
		var root = document.querySelector('[data-nydla-podcast-filters]');
		if (!root) {
			return;
		}

		var chips = root.querySelectorAll('[data-nydla-cat]');
		var tiles = root.querySelectorAll('.nydla-cmsp__podcast');
		if (!chips.length || !tiles.length) {
			return;
		}

		function apply(cat) {
			chips.forEach(function (chip) {
				chip.classList.toggle('is-on', chip.getAttribute('data-nydla-cat') === cat);
			});
			tiles.forEach(function (tile) {
				var cats = (tile.getAttribute('data-cats') || '').split(/\s+/).filter(Boolean);
				var show = !cat || cats.indexOf(cat) !== -1;
				tile.hidden = !show;
			});
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function () {
				var cat = chip.getAttribute('data-nydla-cat') || '';
				apply(cat);
			});
		});
	}

	function pageFromUrl(url, param) {
		try {
			var u = new URL(url, window.location.origin);
			var v = parseInt(u.searchParams.get(param) || '1', 10);
			return isNaN(v) || v < 1 ? 1 : v;
		} catch (e) {
			return 1;
		}
	}

	function initEventsAjax() {
		var root = document.querySelector('.nydla-cmsp--events');
		var cfg = window.nydlaCmsp || null;
		if (!root || !cfg || !cfg.ajaxUrl || !cfg.eventsNonce) {
			return;
		}

		var busy = Object.create(null);

		function loadPanel(sectionEl, href, opts) {
			opts = opts || {};
			var section = sectionEl.getAttribute('data-nydla-section');
			var panel = sectionEl.querySelector('[data-nydla-panel]');
			if (!section || !panel || busy[section]) {
				return Promise.resolve();
			}

			var up = pageFromUrl(href, 'nydla_up');
			var past = pageFromUrl(href, 'nydla_past');
			var params = new URLSearchParams({
				action: 'nydla_cmsp_events_page',
				nonce: cfg.eventsNonce,
				section: section,
				nydla_up: String(up),
				nydla_past: String(past)
			});
			var lockY = typeof opts.lockY === 'number' ? opts.lockY : sectionEl.getBoundingClientRect().top;

			busy[section] = true;
			sectionEl.classList.add('is-loading');

			return fetch(cfg.ajaxUrl + '?' + params.toString(), {
				credentials: 'same-origin',
				headers: { Accept: 'application/json' }
			})
				.then(function (res) {
					return res.json();
				})
				.then(function (json) {
					if (!json || !json.success || !json.data || !json.data.html) {
						throw new Error('bad response');
					}
					var wrap = document.createElement('div');
					wrap.innerHTML = json.data.html;
					var next = wrap.firstElementChild;
					if (!next) {
						throw new Error('empty panel');
					}
					panel.replaceWith(next);
					if (opts.pushUrl && json.data.url && window.history && window.history.pushState) {
						window.history.pushState({ nydlaCmsp: true }, '', json.data.url);
					}
					var delta = sectionEl.getBoundingClientRect().top - lockY;
					if (delta) {
						window.scrollBy(0, delta);
					}
				})
				.catch(function () {
					if (!opts.softFail) {
						window.location.href = href;
					}
				})
				.finally(function () {
					busy[section] = false;
					sectionEl.classList.remove('is-loading');
				});
		}

		root.addEventListener('click', function (e) {
			var link = e.target.closest('a.nydla-cmsp__page-link');
			if (!link || !root.contains(link)) {
				return;
			}
			var sectionEl = link.closest('[data-nydla-section]');
			if (!sectionEl) {
				return;
			}
			e.preventDefault();
			loadPanel(sectionEl, link.href, {
				pushUrl: true,
				lockY: sectionEl.getBoundingClientRect().top
			});
		});

		window.addEventListener('popstate', function () {
			var href = window.location.href;
			['upcoming', 'past'].forEach(function (section) {
				var sectionEl = root.querySelector('[data-nydla-section="' + section + '"]');
				if (sectionEl) {
					loadPanel(sectionEl, href, {
						pushUrl: false,
						softFail: true,
						lockY: sectionEl.getBoundingClientRect().top
					});
				}
			});
		});
	}

	function initSponsorsAjax() {
		var root = document.querySelector('.nydla-cmsp--sponsors[data-nydla-cmsp="sponsors"]');
		var cfg = window.nydlaCmsp || null;
		if (!root || !cfg || !cfg.ajaxUrl || !cfg.sponsorsNonce) {
			return;
		}
		if (!root.querySelector('[data-nydla-panel="sponsors"]')) {
			return;
		}

		var busy = false;

		function loadPanel(href, opts) {
			opts = opts || {};
			var panel = root.querySelector('[data-nydla-panel="sponsors"]');
			if (!panel || busy) {
				return Promise.resolve();
			}

			var page = pageFromUrl(href, 'nydla_sp');
			var params = new URLSearchParams({
				action: 'nydla_cmsp_sponsors_page',
				nonce: cfg.sponsorsNonce,
				nydla_sp: String(page)
			});
			var lockY = typeof opts.lockY === 'number' ? opts.lockY : root.getBoundingClientRect().top;

			busy = true;
			root.classList.add('is-loading');

			return fetch(cfg.ajaxUrl + '?' + params.toString(), {
				credentials: 'same-origin',
				headers: { Accept: 'application/json' }
			})
				.then(function (res) {
					return res.json();
				})
				.then(function (json) {
					if (!json || !json.success || !json.data || !json.data.html) {
						throw new Error('bad response');
					}
					var wrap = document.createElement('div');
					wrap.innerHTML = json.data.html;
					var next = wrap.firstElementChild;
					if (!next) {
						throw new Error('empty panel');
					}
					panel.replaceWith(next);
					if (opts.pushUrl && json.data.url && window.history && window.history.pushState) {
						window.history.pushState({ nydlaCmspSponsors: true }, '', json.data.url);
					}
					var delta = root.getBoundingClientRect().top - lockY;
					if (delta) {
						window.scrollBy(0, delta);
					}
				})
				.catch(function () {
					if (!opts.softFail) {
						window.location.href = href;
					}
				})
				.finally(function () {
					busy = false;
					root.classList.remove('is-loading');
				});
		}

		root.addEventListener('click', function (e) {
			var link = e.target.closest('a.nydla-cmsp__page-link');
			if (!link || !root.contains(link)) {
				return;
			}
			e.preventDefault();
			loadPanel(link.href, {
				pushUrl: true,
				lockY: root.getBoundingClientRect().top
			});
		});

		window.addEventListener('popstate', function () {
			loadPanel(window.location.href, {
				pushUrl: false,
				softFail: true,
				lockY: root.getBoundingClientRect().top
			});
		});
	}

	function initSponsorCarousels() {
		var roots = document.querySelectorAll('.nydla-cmsp--carousel[data-nydla-layout="carousel"]');
		if (!roots.length) {
			return;
		}

		roots.forEach(function (root) {
			var shell = root.querySelector('[data-nydla-carousel]');
			var track = root.querySelector('[data-nydla-carousel-track]');
			var prev = root.querySelector('[data-nydla-carousel-prev]');
			var next = root.querySelector('[data-nydla-carousel-next]');
			if (!shell || !track || !prev || !next) {
				return;
			}

			var logos = track.querySelectorAll('.nydla-cmsp__logo');
			if (logos.length < 2) {
				prev.hidden = true;
				next.hidden = true;
				return;
			}

			var index = 0;
			var timer = null;
			var speed = parseInt(root.getAttribute('data-nydla-speed') || '4000', 10);
			var autoplay = root.getAttribute('data-nydla-autoplay') === '1';
			if (isNaN(speed) || speed < 1200) {
				speed = 4000;
			}

			function visibleCount() {
				var viewport = shell.querySelector('.nydla-cmsp__carousel-viewport');
				var first = logos[0];
				if (viewport && first) {
					var tile = first.getBoundingClientRect().width;
					var styles = window.getComputedStyle(track);
					var gap = parseFloat(styles.columnGap || styles.gap || '0') || 0;
					var avail = viewport.getBoundingClientRect().width;
					if (tile > 0 && avail > 0) {
						return Math.max(1, Math.floor((avail + gap) / (tile + gap)));
					}
				}
				var fromData = parseInt(root.getAttribute('data-nydla-visible') || '5', 10);
				return isNaN(fromData) ? 5 : Math.max(1, Math.min(10, fromData));
			}

			function maxIndex() {
				return Math.max(0, logos.length - visibleCount());
			}

			function goTo(nextIndex) {
				var max = maxIndex();
				if (nextIndex < 0) {
					index = max;
				} else if (nextIndex > max) {
					index = 0;
				} else {
					index = nextIndex;
				}
				var first = logos[0];
				var step = first ? first.getBoundingClientRect().width : 0;
				var styles = window.getComputedStyle(track);
				var gap = parseFloat(styles.columnGap || styles.gap || '0') || 0;
				track.style.transform = 'translateX(' + (-index * (step + gap)) + 'px)';
			}

			function stop() {
				if (timer) {
					window.clearInterval(timer);
					timer = null;
				}
			}

			function start() {
				stop();
				if (!autoplay || maxIndex() < 1) {
					return;
				}
				timer = window.setInterval(function () {
					goTo(index + 1);
				}, speed);
			}

			prev.addEventListener('click', function () {
				goTo(index - 1);
				start();
			});
			next.addEventListener('click', function () {
				goTo(index + 1);
				start();
			});

			root.addEventListener('mouseenter', stop);
			root.addEventListener('mouseleave', start);
			root.addEventListener('focusin', stop);
			root.addEventListener('focusout', start);
			window.addEventListener('resize', function () {
				goTo(Math.min(index, maxIndex()));
			});

			goTo(0);
			start();
		});
	}

	initPodcastFilters();
	initEventsAjax();
	initSponsorsAjax();
	initSponsorCarousels();
})();
