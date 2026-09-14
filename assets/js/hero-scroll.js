(function () {
	'use strict';

	var cleanup = window.designIntereraHeroScrollCleanup;

	if (typeof cleanup === 'function') {
		cleanup();
	}

	function isVideoScrollViewed() {
		try {
			return window.sessionStorage && window.sessionStorage.getItem('videoScrollViewed') === '1';
		} catch (error) {
			return false;
		}
	}

	function markVideoScrollViewed() {
		try {
			if (window.sessionStorage) {
				window.sessionStorage.setItem('videoScrollViewed', '1');
			}
		} catch (error) {}

		document.documentElement.classList.remove('hero-scroll-js-pending');
		document.documentElement.classList.remove('hero-scroll-native-cursor');
	}

	function initStaticHero() {
		document.querySelectorAll('[data-hero-static]').forEach(function (hero) {
			if (hero.dataset.staticHeroReady === '1') {
				return;
			}

			hero.dataset.staticHeroReady = '1';

			var openButton = hero.querySelector('[data-hero-static-open]');
			var closeButton = hero.querySelector('[data-hero-static-close]');
			var panel = hero.querySelector('[data-hero-static-panel]');

			if (!panel) {
				return;
			}

			function setOpen(isOpen) {
				panel.classList.toggle('hero-static--open', isOpen);

				if (openButton) {
					openButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
				}
			}

			if (openButton) {
				openButton.addEventListener('click', function () {
					setOpen(true);
				});
			}

			if (closeButton) {
				closeButton.addEventListener('click', function () {
					setOpen(false);
				});
			}
		});
	}

	initStaticHero();

	var root = document.querySelector('[data-hero-scroll]');

	if (!root) {
		return;
	}

	if (isVideoScrollViewed()) {
		document.documentElement.classList.add('video-scroll-viewed');
		document.documentElement.classList.remove('hero-scroll-js-pending');
		return;
	}

	document.documentElement.classList.add('hero-scroll-native-cursor');

	var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var canvas = root.querySelector('.hero-scroll__canvas');
	var ctx = canvas && canvas.getContext ? canvas.getContext('2d') : null;
	var hasGsap = typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined';

	if (!canvas || !ctx || !hasGsap || prefersReduced) {
		root.classList.add('hero-scroll--fallback');
		root.classList.remove('hero-scroll--pending');
		document.documentElement.classList.remove('hero-scroll-js-pending');
		return;
	}

	var gsap = window.gsap;
	var ScrollTrigger = window.ScrollTrigger;
	var mm = gsap.matchMedia();
	var cache = new Map();
	var loading = new Set();
	var queue = [];
	var activeLoads = 0;
	var maxLoads = 12;
	var frameBase = root.getAttribute('data-frame-base') || '';
	var frameExt = root.getAttribute('data-frame-ext') || 'webp';
	var frameCount = parseInt(root.getAttribute('data-frame-count') || '1', 10);
	var scrollDistance = parseInt(root.getAttribute('data-scroll-distance') || '8200', 10);
	var currentFrame = 1;
	var lastDrawnFrame = 0;
	var frameStep = 1;
	var drawQueued = false;
	var isMobileFrames = false;
	var isTouchScroll = false;
	var maxCache = 110;
	var triggers = [];
	var cleanupCallbacks = [];
	var finale = null;
	var stableMobileHeight = 0;
	var stableViewportWidth = 0;

	frameCount = Math.max(1, frameCount);

	gsap.registerPlugin(ScrollTrigger);
	ScrollTrigger.config({ ignoreMobileResize: true });

	function updateViewportFlags() {
		var compact = window.matchMedia && window.matchMedia('(max-width: 991px)').matches;
		var coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

		isMobileFrames = compact;
		isTouchScroll = Boolean(coarse || ('ontouchstart' in window && compact));
		frameStep = isTouchScroll ? 3 : 1;
		maxCache = isMobileFrames ? 42 : 118;
		maxLoads = isTouchScroll ? 4 : 7;

		/* На медленной сети (2G/3G/economy) не насыщаем канал: меньше
		 * параллельных загрузок и крупнее шаг кадра → декодер и сеть
		 * успевают, скролл не «залипает» на устаревшем кадре. */
		var conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
		if ( conn && ( conn.saveData || /(^|-)(2g|slow-2g|3g)$/.test( String( conn.effectiveType ) ) ) ) {
			maxLoads = Math.min( maxLoads, 3 );
			frameStep = Math.max( frameStep, isTouchScroll ? 4 : 2 );
		}
	}

	function getViewportHeight() {
		return Math.round((window.visualViewport && window.visualViewport.height) || window.innerHeight || root.clientHeight || 1);
	}

	function updateStableMobileViewport(force) {
		var compact = window.matchMedia && window.matchMedia('(max-width: 991px)').matches;
		var width = Math.round(window.innerWidth || root.clientWidth || 1);

		if (!compact) {
			stableMobileHeight = 0;
			stableViewportWidth = width;
			root.style.removeProperty('--hero-scroll-vh');
			return false;
		}

		if (!stableMobileHeight || force || Math.abs(width - stableViewportWidth) > 2) {
			stableViewportWidth = width;
			stableMobileHeight = getViewportHeight();
			root.style.setProperty('--hero-scroll-vh', stableMobileHeight + 'px');
			return true;
		}

		return false;
	}

	function getResponsiveScrollDistance() {
		var compact = window.matchMedia && window.matchMedia('(max-width: 991px)').matches;
		var phone = window.matchMedia && window.matchMedia('(max-width: 767px)').matches;

		if (isTouchScroll || compact) {
			return Math.max(Math.round(scrollDistance * (phone ? 2.35 : 1.95)), phone ? 19000 : 15800);
		}

		return scrollDistance;
	}

	function targetBitmapWidth() {
		var dpr = Math.min(window.devicePixelRatio || 1, isMobileFrames ? 2.5 : 2);
		var cssWidth = root.clientWidth || window.innerWidth || 1;
		/* Выше исходника не поднимаемся — это лишняя память без выигрыша. */
		var natural = isMobileFrames ? 1440 : 2880;

		return Math.max(320, Math.min(natural, Math.round(cssWidth * dpr)));
	}

	function releaseFrame(image) {
		if (image && typeof image.close === 'function') {
			try {
				image.close();
			} catch (error) {}
		}
	}

	function padFrame(index) {
		return String(index).padStart(4, '0');
	}

	function frameUrl(index) {
		var folder = isMobileFrames ? 'mobile' : 'desktop';
		return frameBase.replace(/\/$/, '') + '/' + folder + '/frame-' + padFrame(index) + '.' + frameExt;
	}

	function normalizeFrame(index) {
		index = Math.max(1, Math.min(frameCount, index));

		if (index >= frameCount - Math.max(1, frameStep)) {
			return frameCount;
		}

		if (frameStep <= 1) {
			return index;
		}

		return Math.max(1, Math.min(frameCount, 1 + (Math.round((index - 1) / frameStep) * frameStep)));
	}

	function enqueueFrame(index, priority) {
		index = normalizeFrame(index);

		if (cache.has(index) || loading.has(index)) {
			return;
		}

		var queuedIndex = queue.indexOf(index);

		if (queuedIndex !== -1) {
			if (priority) {
				queue.splice(queuedIndex, 1);
			} else {
				return;
			}
		}

		if (queue.indexOf(index) !== -1) {
			return;
		}

		if (priority) {
			queue.unshift(index);
		} else {
			queue.push(index);
		}

		pumpQueue();
	}

	function reprioritizeFrameQueue(center) {
		var back = isMobileFrames ? 6 : 10;
		var forward = isMobileFrames ? 18 : 32;
		var min = Math.max(1, center - back);
		var max = Math.min(frameCount, center + forward);
		var near = [];
		var middle = [];
		var far = [];

		queue.forEach(function (index) {
			if (index >= min && index <= max) {
				near.push(index);
			} else if (Math.abs(index - center) <= frameCount * 0.26) {
				middle.push(index);
			} else {
				far.push(index);
			}
		});

		near.sort(function (a, b) {
			return Math.abs(a - center) - Math.abs(b - center);
		});

		middle.sort(function (a, b) {
			return Math.abs(a - center) - Math.abs(b - center);
		});

		queue = near.concat(middle, far);
	}

	function pumpQueue() {
		while (activeLoads < maxLoads && queue.length) {
			loadFrame(queue.shift());
		}
	}

	function loadFrame(index) {
		var url = frameUrl(index);
		var settled = false;

		activeLoads++;
		loading.add(index);

		function done(image) {
			if (settled) {
				return;
			}

			settled = true;
			rememberFrame(index, image);
			loading.delete(index);
			activeLoads--;

			if (Math.abs(index - currentFrame) <= 1) {
				requestDraw();
			}

			pumpQueue();
		}

		function fail() {
			if (settled) {
				return;
			}

			settled = true;
			loading.delete(index);
			activeLoads--;
			pumpQueue();
		}

		function loadViaImage() {
			var image = new Image();

			image.decoding = 'async';
			image.onload = function () {
				/* decode() уводит распаковку WebP с главного потока: без него
				 * первый drawImage декодирует кадр синхронно и роняет кадр анимации. */
				if (typeof image.decode === 'function') {
					image.decode().then(function () {
						done(image);
					}, function () {
						done(image);
					});

					return;
				}

				done(image);
			};
			image.onerror = fail;
			image.src = url;
		}

		loadViaImage();
	}

	function rememberFrame(index, image) {
		if (cache.has(index)) {
			releaseFrame(cache.get(index));
			cache.delete(index);
		}

		cache.set(index, image);
		trimCache(currentFrame);
	}

	function getCachedFrame(index) {
		var image = cache.get(index);

		if (image) {
			cache.delete(index);
			cache.set(index, image);
		}

		return image;
	}

	function findNearestLoadedFrame(index) {
		var limit;
		var candidate;

		if (cache.has(index)) {
			return {
				index: index,
				image: getCachedFrame(index)
			};
		}

		/* До первой отрисовки берём ближайший доступный кадр, чтобы холст не
		 * оставался пустым. */
		if (lastDrawnFrame === 0) {
			limit = Math.min(24, frameCount);

			for (var offset = 1; offset <= limit; offset++) {
				if (cache.has(index + offset)) {
					return {
						index: index + offset,
						image: getCachedFrame(index + offset)
					};
				}

				if (cache.has(index - offset)) {
					return {
						index: index - offset,
						image: getCachedFrame(index - offset)
					};
				}
			}

			return null;
		}

		/* При быстром скролле точный кадр может ещё декодироваться. Чтобы видео
		 * не залипало, двигаемся только в сторону скролла и берём ближайший уже
		 * загруженный кадр в небольшом окне. Это не даёт откатов назад-вперёд. */
		if (index > lastDrawnFrame) {
			limit = Math.max(lastDrawnFrame + 1, index - (isMobileFrames ? 18 : 36));

			for (candidate = index - 1; candidate >= limit; candidate--) {
				if (cache.has(candidate)) {
					return {
						index: candidate,
						image: getCachedFrame(candidate)
					};
				}
			}
		} else if (index < lastDrawnFrame) {
			limit = Math.min(lastDrawnFrame - 1, index + (isMobileFrames ? 18 : 36));

			for (candidate = index + 1; candidate <= limit; candidate++) {
				if (cache.has(candidate)) {
					return {
						index: candidate,
						image: getCachedFrame(candidate)
					};
				}
			}
		}

		return null;
	}

	function trimCache(center) {
		var back = Math.max(4, Math.round(maxCache * 0.3));
		var forward = Math.max(8, Math.round(maxCache * 0.7));
		var min = Math.max(1, center - back);
		var max = Math.min(frameCount, center + forward);

		cache.forEach(function (image, index) {
			if (cache.size <= maxCache) {
				return;
			}

			if (index !== currentFrame && index !== lastDrawnFrame && (index < min || index > max)) {
				releaseFrame(image);
				cache.delete(index);
			}
		});

		cache.forEach(function (image, index) {
			if (cache.size <= maxCache) {
				return;
			}

			if (index !== currentFrame && index !== lastDrawnFrame) {
				releaseFrame(image);
				cache.delete(index);
			}
		});
	}

	function resizeCanvas() {
		/* На телефонах с плотностью 3 (iPhone Pro и подобные) лимит 1.5
		 * давал заметное мыло — холст был вдвое грубее матрицы. */
		var dpr = Math.min(window.devicePixelRatio || 1, isMobileFrames ? 2.5 : 2);
		var width = Math.max(1, root.clientWidth);
		var height = Math.max(1, root.clientHeight || window.innerHeight);

		canvas.width = Math.round(width * dpr);
		canvas.height = Math.round(height * dpr);
		canvas.style.width = width + 'px';
		canvas.style.height = height + 'px';
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		ctx.imageSmoothingEnabled = true;
		ctx.imageSmoothingQuality = 'medium';
		requestDraw(true);
	}

	function drawCover(image) {
		var width = canvas.clientWidth;
		var height = canvas.clientHeight;
		/* У ImageBitmap нет naturalWidth/naturalHeight — только width/height. */
		var sourceWidth = image.naturalWidth || image.width;
		var sourceHeight = image.naturalHeight || image.height;

		if (!sourceWidth || !sourceHeight) {
			return false;
		}

		var scale = Math.max(width / sourceWidth, height / sourceHeight);
		var drawWidth = sourceWidth * scale;
		var drawHeight = sourceHeight * scale;
		var x = (width - drawWidth) / 2;
		var y = (height - drawHeight) / 2;

		try {
			ctx.clearRect(0, 0, width, height);
			ctx.drawImage(image, x, y, drawWidth, drawHeight);
		} catch (error) {
			/* Битмап мог быть уже освобождён — сообщаем вызывающему. */
			return false;
		}

		return true;
	}

	function drawFrame(force) {
		var frame = findNearestLoadedFrame(currentFrame);

		if (!frame || (!force && frame.index === lastDrawnFrame)) {
			return;
		}

		if (drawCover(frame.image)) {
			lastDrawnFrame = frame.index;
			root.classList.add('hero-scroll--frame-drawn');

			return;
		}

		/* Отрисовка не удалась — выкидываем битый кадр и просим его заново. */
		cache.delete(currentFrame);
		enqueueFrame(currentFrame, true);
	}

	function requestDraw(force) {
		if (drawQueued && !force) {
			return;
		}

		drawQueued = true;
		window.requestAnimationFrame(function () {
			drawQueued = false;
			drawFrame(force);
		});
	}

	function preloadAround(index) {
		var start = Math.max(1, index - (isMobileFrames ? 5 : 8));
		var end = Math.min(frameCount, index + (isMobileFrames ? 16 : 28));

		for (var i = start; i <= end; i += frameStep) {
			enqueueFrame(i, Math.abs(i - index) < 3);
		}
	}

	function preloadIdle() {
		var index = 1;
		var batchSize = isMobileFrames ? 4 : 6;
		var runner = function () {
			if (index > frameCount) {
				return;
			}

			var batchEnd = Math.min(frameCount, index + (batchSize * frameStep));

			for (; index <= batchEnd; index += frameStep) {
				enqueueFrame(index, false);
			}

			if (index <= frameCount) {
				if ('requestIdleCallback' in window) {
					window.requestIdleCallback(runner, { timeout: 700 });
				} else {
					window.setTimeout(runner, isMobileFrames ? 160 : 90);
				}
			}
		};

		runner();
	}

	function preloadGuideFrames() {
		var step = isMobileFrames ? 12 : 8;
		var frames = [];

		for (var index = 1; index <= frameCount; index += step) {
			frames.push(index);
		}

		frames.sort(function (a, b) {
			return Math.abs(a - currentFrame) - Math.abs(b - currentFrame);
		});

		frames.slice(0, isMobileFrames ? 22 : 42).forEach(function (index) {
			enqueueFrame(index, false);
		});
	}

	function countReadyFrames(limit) {
		var ready = 0;

		for (var index = 1; index <= limit; index += frameStep) {
			if (cache.has(index)) {
				ready++;
			}
		}

		return ready;
	}

	function revealWhenWarm() {
		var target = Math.min(frameCount, isMobileFrames ? 54 : 96);
		var required = Math.max(1, Math.round((target / frameStep) * 0.82));
		var timeout = isMobileFrames ? 3400 : 4800;
		var startedAt = Date.now();
		var timer = 0;

		function reveal() {
			window.clearTimeout(timer);
			requestDraw(true);
			root.classList.add('hero-scroll--ready');
			root.classList.remove('hero-scroll--pending');
			document.documentElement.classList.remove('hero-scroll-js-pending');
		}

		function check() {
			if (countReadyFrames(target) >= required || Date.now() - startedAt >= timeout) {
				reveal();
				return;
			}

			timer = window.setTimeout(check, 120);
		}

		check();
	}

	function failSafe(error) {
		if (window.console && error) {
			window.console.warn('Hero scroll animation disabled:', error);
		}

		var visibleTargets = [
			root.querySelector('.hero-scroll__intro'),
			root.querySelector('.hero-scroll__title'),
			root.querySelector('.hero-scroll__subtitle'),
			root.querySelector('.hero-scroll__features'),
			root.querySelector('.hero-scroll__form-panel'),
			root.querySelector('.hero-scroll__reviews')
		].filter(Boolean);

		if (finale) {
			finale.destroy();
			finale = null;
		}

		root.classList.add('hero-scroll--fallback');
		root.classList.remove('hero-scroll--pending');
		document.documentElement.classList.remove('hero-scroll-js-pending');
		gsap.set(visibleTargets.concat(gsap.utils.toArray(root.querySelectorAll('[data-hero-scroll-feature]'))), { clearProps: 'all' });
		gsap.set(gsap.utils.toArray(root.querySelectorAll('[data-hero-scroll-word]')), { autoAlpha: 0 });

		if (root.querySelector('.hero-scroll__shade')) {
			gsap.set(root.querySelector('.hero-scroll__shade'), { opacity: 0.54 });
		}
	}


	/* ==============================================================
	 * FINALE — кинематографический финал: комната рассыпается в
	 * частицы и собирает карточку формы в луче света; титры летят
	 * из глубины, кнопка живёт, отправка празднуется салютом.
	 * Всё на canvas 2D + GSAP; reduced-motion сюда не доходит
	 * (ранний выход выше).
	 * ============================================================== */
	function createFinale() {
		var formPanel = root.querySelector('.hero-scroll__form-panel');
		var formCard = root.querySelector('.hero-scroll__form-card');

		if (!formPanel || !formCard) {
			return null;
		}

		var spot = document.createElement('div');
		spot.className = 'hero-scroll__spot';
		spot.setAttribute('aria-hidden', 'true');
		root.insertBefore(spot, formPanel);

		var frame = document.createElement('div');
		frame.className = 'hero-scroll__blueprint-frame';
		frame.setAttribute('aria-hidden', 'true');
		frame.innerHTML = '<span class="hero-scroll__blueprint-line hero-scroll__blueprint-line--top"></span><span class="hero-scroll__blueprint-line hero-scroll__blueprint-line--right"></span><span class="hero-scroll__blueprint-line hero-scroll__blueprint-line--bottom"></span><span class="hero-scroll__blueprint-line hero-scroll__blueprint-line--left"></span>';
		formCard.insertBefore(frame, formCard.firstChild);

		var focusRing = document.createElement('span');
		focusRing.className = 'hero-scroll__focus-ring';
		focusRing.setAttribute('aria-hidden', 'true');
		formCard.insertBefore(focusRing, frame.nextSibling);

		var route = document.createElement('div');
		route.className = 'hero-scroll__form-route';
		route.setAttribute('aria-hidden', 'true');
		route.innerHTML = '<span class="hero-scroll__form-route-item"></span><span class="hero-scroll__form-route-item"></span><span class="hero-scroll__form-route-item"></span><span class="hero-scroll__form-route-item"></span>';
		formCard.appendChild(route);
		var routeItems = Array.prototype.slice.call(route.children);

		var fx = document.createElement('canvas');
		fx.className = 'hero-scroll__fx';
		fx.setAttribute('aria-hidden', 'true');
		root.insertBefore(fx, formPanel);
		var fctx = fx.getContext('2d');

		var finePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
		var fxDpr = 1;

		function sizeFx() {
			fxDpr = Math.min(window.devicePixelRatio || 1, isMobileFrames ? 1.25 : 1.75);
			fx.width = Math.round(root.clientWidth * fxDpr);
			fx.height = Math.round((root.clientHeight || window.innerHeight) * fxDpr);
			fx.style.width = root.clientWidth + 'px';
			fx.style.height = (root.clientHeight || window.innerHeight) + 'px';
		}

		sizeFx();

		/* -------------------- сборка из частиц -------------------- */
		var particles = null;
		var lastT = 0;

		function sampleRoom() {
			var pts = [];

			try {
				var w = canvas.width;
				var h = canvas.height;
				var img = ctx.getImageData(0, 0, w, h).data;
				var cols = 36;
				var rows = 20;

				for (var iy = 0; iy < rows; iy++) {
					for (var ix = 0; ix < cols; ix++) {
						var px = Math.floor((ix + 0.5) / cols * w);
						var py = Math.floor((iy + 0.5) / rows * h);
						var o = (py * w + px) * 4;

						pts.push({ x: px / w, y: py / h, r: img[o], g: img[o + 1], b: img[o + 2] });
					}
				}
			} catch (e) { /* канвас недоступен — тёплая палитра сайта */ }

			if (!pts.length) {
				var palette = [[247, 241, 232], [184, 111, 83], [141, 151, 114], [214, 183, 148]];

				for (var i = 0; i < 640; i++) {
					var c = palette[i % palette.length];

					pts.push({ x: Math.random(), y: Math.random(), r: c[0], g: c[1], b: c[2] });
				}
			}

			return pts;
		}

		function prepareParticles() {
			var w = root.clientWidth;
			var h = root.clientHeight || window.innerHeight;
			var rect = formCard.getBoundingClientRect();
			var rootRect = root.getBoundingClientRect();
			var cx = rect.left - rootRect.left;
			var cy = rect.top - rootRect.top;
			var pts = sampleRoom();
			var count = isMobileFrames
				? Math.max(240, Math.min(620, Math.floor(w * h / 3000)))
				: Math.max(420, Math.min(1400, Math.floor(w * h / 1700)));

			particles = [];

			for (var i = 0; i < count; i++) {
				var smp = pts[(Math.random() * pts.length) | 0];
				var onEdge = Math.random() < 0.62;
				var tx;
				var ty;

				if (onEdge) {
					var per = Math.random() * 2 * (rect.width + rect.height);

					if (per < rect.width) {
						tx = cx + per;
						ty = cy;
					} else if (per < rect.width + rect.height) {
						tx = cx + rect.width;
						ty = cy + (per - rect.width);
					} else if (per < 2 * rect.width + rect.height) {
						tx = cx + (per - rect.width - rect.height);
						ty = cy + rect.height;
					} else {
						tx = cx;
						ty = cy + (per - 2 * rect.width - rect.height);
					}
				} else {
					tx = cx + Math.random() * rect.width;
					ty = cy + Math.random() * rect.height;
				}

				particles.push({
					ox: smp.x * w + (Math.random() - 0.5) * 64,
					oy: smp.y * h + (Math.random() - 0.5) * 64,
					tx: tx,
					ty: ty,
					d: Math.random() * 0.42,
					sw: (Math.random() - 0.5) * 230,
					ph: Math.random() * Math.PI * 2,
					sz: 1.6 + Math.random() * 2.2,
					cr: smp.r,
					cg: smp.g,
					cb: smp.b
				});
			}
		}

		function easeInOut(t) {
			return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
		}

		function drawAssembly() {
			if (!particles && lastT > 0.01) {
				prepareParticles();
			}

			if (!particles || lastT <= 0.01) {
				return;
			}

			var globalFade = lastT > 0.82 ? Math.max(0, 1 - (lastT - 0.82) / 0.18) : 1;

			if (globalFade <= 0) {
				return;
			}

			for (var i = 0; i < particles.length; i++) {
				var pt = particles[i];
				var ti = Math.max(0, Math.min(1, (lastT * 1.45 - pt.d) / 0.95));

				if (ti <= 0) {
					continue;
				}

				var e = easeInOut(ti);
				var swirl = Math.sin(e * Math.PI);
				var x = pt.ox + (pt.tx - pt.ox) * e + Math.cos(pt.ph + e * 5.4) * pt.sw * swirl * 0.46;
				var y = pt.oy + (pt.ty - pt.oy) * e + Math.sin(pt.ph + e * 4.2) * pt.sw * swirl * 0.34;
				var a = (ti < 0.12 ? ti / 0.12 : 1) * globalFade * 0.92;

				fctx.fillStyle = 'rgba(' + pt.cr + ',' + pt.cg + ',' + pt.cb + ',' + a.toFixed(3) + ')';
				fctx.fillRect(x, y, pt.sz, pt.sz);
			}
		}

		/* -------------------- орбита + салют -------------------- */
		var live = false;
		var rafId = 0;
		var lastTs = 0;
		var orbitT = 0;
		var orbitTrail = [];
		var sparks = [];
		var submitBtn = root.querySelector('.hero-scroll__submit');
		var btnBox = null;

		function measureBtn() {
			if (!submitBtn) {
				return;
			}

			var r = submitBtn.getBoundingClientRect();
			var rr = root.getBoundingClientRect();

			btnBox = { cx: r.left - rr.left + r.width / 2, cy: r.top - rr.top + r.height / 2, a: r.width / 2 + 26, b: r.height / 2 + 18 };
		}

		function drawOrbit(dt) {
			if (!btnBox || !finePointer) {
				return;
			}

			orbitT += dt * 1.35;

			var x = btnBox.cx + Math.cos(orbitT) * btnBox.a;
			var y = btnBox.cy + Math.sin(orbitT) * btnBox.b;

			orbitTrail.push({ x: x, y: y });

			if (orbitTrail.length > 7) {
				orbitTrail.shift();
			}

			for (var i = 0; i < orbitTrail.length; i++) {
				var tp = orbitTrail[i];
				var a = (i + 1) / orbitTrail.length;

				fctx.beginPath();
				fctx.arc(tp.x, tp.y, 1.4 + a * 1.8, 0, Math.PI * 2);
				fctx.fillStyle = 'rgba(208, 138, 107,' + (a * 0.85).toFixed(3) + ')';
				fctx.shadowColor = 'rgba(208, 138, 107, 0.9)';
				fctx.shadowBlur = i === orbitTrail.length - 1 ? 10 : 0;
				fctx.fill();
				fctx.shadowBlur = 0;
			}
		}

		function burst(x, y) {
			var colors = [[208, 138, 107], [247, 241, 232], [168, 180, 139], [255, 255, 255]];

			for (var i = 0; i < 56; i++) {
				var ang = Math.random() * Math.PI * 2;
				var v = 220 + Math.random() * 320;
				var c = colors[i % colors.length];

				sparks.push({
					x: x,
					y: y,
					vx: Math.cos(ang) * v,
					vy: Math.sin(ang) * v - 140,
					life: 0.7 + Math.random() * 0.45,
					age: 0,
					sz: 2 + Math.random() * 2,
					cr: c[0],
					cg: c[1],
					cb: c[2]
				});
			}

			startLoop();
		}

		function drawSparks(dt) {
			for (var i = sparks.length - 1; i >= 0; i--) {
				var sp = sparks[i];

				sp.age += dt;

				if (sp.age >= sp.life) {
					sparks.splice(i, 1);
					continue;
				}

				sp.vy += 900 * dt;
				sp.x += sp.vx * dt;
				sp.y += sp.vy * dt;

				var a = 1 - sp.age / sp.life;

				fctx.fillStyle = 'rgba(' + sp.cr + ',' + sp.cg + ',' + sp.cb + ',' + a.toFixed(3) + ')';
				fctx.fillRect(sp.x, sp.y, sp.sz, sp.sz);
			}
		}

		function renderFrame(dt) {
			fctx.setTransform(fxDpr, 0, 0, fxDpr, 0, 0);
			fctx.clearRect(0, 0, root.clientWidth, root.clientHeight || window.innerHeight);
			drawAssembly();

			if (live) {
				drawOrbit(dt);
			}

			drawSparks(dt);
		}

		function loop(ts) {
			var dt = lastTs ? Math.min(0.05, (ts - lastTs) / 1000) : 0.016;

			lastTs = ts;
			renderFrame(dt);

			if (live || sparks.length) {
				rafId = window.requestAnimationFrame(loop);
			} else {
				rafId = 0;
				lastTs = 0;
			}
		}

		function startLoop() {
			if (!rafId) {
				lastTs = 0;
				rafId = window.requestAnimationFrame(loop);
			}
		}

		/* -------------------- typewriter + пульс -------------------- */
		var phoneInput = root.querySelector('.hero-scroll__input');
		var placeholderFull = phoneInput ? phoneInput.getAttribute('placeholder') || '' : '';
		var typeTimer = 0;

		function stopTypewriter() {
			window.clearInterval(typeTimer);
			typeTimer = 0;

			if (phoneInput) {
				phoneInput.setAttribute('placeholder', placeholderFull);
			}
		}

		function typewriter() {
			if (!phoneInput || phoneInput.value || document.activeElement === phoneInput || !placeholderFull) {
				return;
			}

			stopTypewriter();

			var i = 0;

			typeTimer = window.setInterval(function () {
				i++;

				if (i >= placeholderFull.length) {
					stopTypewriter();
					return;
				}

				phoneInput.setAttribute('placeholder', placeholderFull.slice(0, i) + '\u258F');
			}, 55);
		}

		var pulse = null;

		if (submitBtn) {
			pulse = document.createElement('span');
			pulse.className = 'hero-scroll__btn-pulse';
			pulse.setAttribute('aria-hidden', 'true');
			submitBtn.appendChild(pulse);
		}

		function firePulse() {
			if (!pulse) {
				return;
			}

			pulse.classList.remove('is-on');
			void pulse.offsetWidth;
			pulse.classList.add('is-on');
		}

		/* -------------------- глубина от курсора -------------------- */
		var fine = window.matchMedia && window.matchMedia('(pointer: fine)').matches && root.clientWidth > 991;
		var qCardX = fine ? gsap.quickTo(formCard, 'x', { duration: 0.8, ease: 'power3' }) : null;
		var qCardY = fine ? gsap.quickTo(formCard, 'y', { duration: 0.8, ease: 'power3' }) : null;
		var bgTargets = [canvas, root.querySelector('.hero-scroll__poster')].filter(Boolean);
		var qBgX = fine ? gsap.quickTo(bgTargets, 'x', { duration: 1.1, ease: 'power3' }) : null;
		var qBgY = fine ? gsap.quickTo(bgTargets, 'y', { duration: 1.1, ease: 'power3' }) : null;

		function onDepthMove(event) {
			if (!live || !fine) {
				return;
			}

			var nx = event.clientX / window.innerWidth - 0.5;
			var ny = event.clientY / window.innerHeight - 0.5;

			qCardX(nx * 12);
			qCardY(ny * 8);
			qBgX(nx * -26);
			qBgY(ny * -16);
		}

		function resetDepth() {
			if (qCardX) {
				qCardX(0);
				qCardY(0);
				qBgX(0);
				qBgY(0);
			}
		}

		/* -------------------- rack focus + салют -------------------- */
		function onFocusIn() {
			root.classList.add('hero-scroll--focus');
		}

		function onFocusOut(event) {
			if (!event.relatedTarget || !formCard.contains(event.relatedTarget)) {
				root.classList.remove('hero-scroll--focus');
			}
		}

		function onSubmit() {
			if (btnBox) {
				burst(btnBox.cx, btnBox.cy);
			} else if (submitBtn) {
				measureBtn();
				if (btnBox) {
					burst(btnBox.cx, btnBox.cy);
				}
			}
		}

		var form = root.querySelector('.hero-scroll__form');

		formCard.addEventListener('focusin', onFocusIn);
		formCard.addEventListener('focusout', onFocusOut);
		window.addEventListener('mousemove', onDepthMove, { passive: true });

		if (form) {
			form.addEventListener('submit', onSubmit);
		}

		return {
			spot: spot,
			frame: frame,
			focusRing: focusRing,
			route: route,
			routeItems: routeItems,
			setAssembly: function (t) {
				lastT = t;

				if (!rafId) {
					renderFrame(0.016);
				}
			},
			enterLive: function () {
				if (live) {
					return;
				}

				live = true;
				root.classList.add('hero-scroll--finale');

				if (fine && gsap.set) {
					gsap.set(bgTargets, { scale: 1.05, transformOrigin: 'center center' });
				}

				measureBtn();
				firePulse();
				typewriter();

				/* Постоянный rAF (орбита) — только для точных указателей;
				 * на тач-устройствах цикл запускает лишь салют. */
				if (finePointer) {
					startLoop();
				}
			},
			leaveLive: function () {
				if (!live) {
					return;
				}

				live = false;
				root.classList.remove('hero-scroll--finale');
				root.classList.remove('hero-scroll--focus');
				stopTypewriter();
				resetDepth();

				if (fine && gsap.set) {
					gsap.set(bgTargets, { scale: 1 });
				}
			},
			resize: function () {
				sizeFx();
				particles = null;
				measureBtn();

				if (!rafId) {
					renderFrame(0.016);
				}
			},
			destroy: function () {
				this.leaveLive();

				if (rafId) {
					window.cancelAnimationFrame(rafId);
					rafId = 0;
				}

				formCard.removeEventListener('focusin', onFocusIn);
				formCard.removeEventListener('focusout', onFocusOut);
				window.removeEventListener('mousemove', onDepthMove);

				if (form) {
					form.removeEventListener('submit', onSubmit);
				}

				if (fx.parentNode) {
					fx.parentNode.removeChild(fx);
				}

				if (spot.parentNode) {
					spot.parentNode.removeChild(spot);
				}

				if (pulse && pulse.parentNode) {
					pulse.parentNode.removeChild(pulse);
				}

				if (focusRing && focusRing.parentNode) {
					focusRing.parentNode.removeChild(focusRing);
				}

				if (route && route.parentNode) {
					route.parentNode.removeChild(route);
				}
			}
		};
	}

	/* Обёртки контента финала: слова заголовка (титры из глубины),
	 * цифры подзаголовка (одометр), линия поля и подчёркивание. */
	function prepFinaleContent() {
		var out = { words: [], subtitleWords: [], digits: [], underline: null, fieldInk: null };
		var title = root.querySelector('.hero-scroll__form-title');
		var subtitle = root.querySelector('.hero-scroll__form-subtitle');
		var field = root.querySelector('.hero-scroll__field');

		if (title && !title.querySelector('.hs-w')) {
			var words = (title.textContent || '').trim().split(/\s+/);

			title.textContent = '';
			words.forEach(function (wordText, i) {
				var span = document.createElement('span');

				span.className = 'hs-w';
				span.textContent = wordText;
				title.appendChild(span);

				if (i < words.length - 1) {
					title.appendChild(document.createTextNode(' '));
				}
			});

			var underline = document.createElement('span');

			underline.className = 'hs-underline';
			underline.setAttribute('aria-hidden', 'true');
			title.appendChild(underline);
			out.underline = underline;
		} else if (title) {
			out.underline = title.querySelector('.hs-underline');
		}

		out.words = gsap.utils.toArray(root.querySelectorAll('.hero-scroll__form-title .hs-w'));

		if (subtitle && !subtitle.querySelector('.hs-odo')) {
			var walker = document.createTreeWalker(subtitle, NodeFilter.SHOW_TEXT, null);
			var textNodes = [];

			while (walker.nextNode()) {
				textNodes.push(walker.currentNode);
			}

			textNodes.forEach(function (node) {
				var text = node.nodeValue || '';

				if (!/\d/.test(text)) {
					return;
				}

				var frag = document.createDocumentFragment();
				var re = /\d[\d\s\u00a0]*\d|\d/g;
				var lastIndex = 0;
				var m;

				while ((m = re.exec(text)) !== null) {
					if (m.index > lastIndex) {
						frag.appendChild(document.createTextNode(text.slice(lastIndex, m.index)));
					}

					var odo = document.createElement('span');

					odo.className = 'hs-odo';
					odo.setAttribute('data-final', m[0]);
					odo.textContent = m[0];
					frag.appendChild(odo);
					lastIndex = m.index + m[0].length;
				}

				if (lastIndex < text.length) {
					frag.appendChild(document.createTextNode(text.slice(lastIndex)));
				}

				node.parentNode.replaceChild(frag, node);
			});
		}

		if (subtitle && !subtitle.querySelector('.hs-sub-w')) {
			var subWalker = document.createTreeWalker(subtitle, NodeFilter.SHOW_TEXT, null);
			var subTextNodes = [];

			while (subWalker.nextNode()) {
				if (
					subWalker.currentNode.parentNode &&
					subWalker.currentNode.parentNode.classList &&
					subWalker.currentNode.parentNode.classList.contains('hs-odo')
				) {
					continue;
				}

				subTextNodes.push(subWalker.currentNode);
			}

			subTextNodes.forEach(function (node) {
				var text = node.nodeValue || '';

				if (!text.trim()) {
					return;
				}

				var frag = document.createDocumentFragment();
				var parts = text.split(/(\s+)/);

				parts.forEach(function (part) {
					if (!part) {
						return;
					}

					if (/^\s+$/.test(part)) {
						frag.appendChild(document.createTextNode(part));
						return;
					}

					var span = document.createElement('span');

					span.className = 'hs-sub-w';
					span.textContent = part;
					frag.appendChild(span);
				});

				node.parentNode.replaceChild(frag, node);
			});
		}

		out.subtitleWords = gsap.utils.toArray(root.querySelectorAll('.hero-scroll__form-subtitle .hs-sub-w, .hero-scroll__form-subtitle .hs-odo'));
		out.digits = gsap.utils.toArray(root.querySelectorAll('.hero-scroll__form-subtitle .hs-odo'));

		if (field && !field.querySelector('.hs-field-ink')) {
			var ink = document.createElement('span');

			ink.className = 'hs-field-ink';
			ink.setAttribute('aria-hidden', 'true');
			field.appendChild(ink);
			out.fieldInk = ink;
		} else if (field) {
			out.fieldInk = field.querySelector('.hs-field-ink');
		}

		return out;
	}

	/* ==============================================================
	 * OUTRO — финал закреплённой анимации читался как конец страницы:
	 * форма по центру, тёмный фон, под кнопкой ~150 px пустоты и ни
	 * одного намёка на продолжение. Показываем дизайнера с указателем
	 * вниз и репликой «Листайте вниз» — ровно в тот момент, когда
	 * кнопка отправки отыграла свой отскок и человек решает, всё ли это.
	 * Появление привязано к отскоку, а не к прогрессу прокрутки:
	 * именно после него возникает пауза, в которой люди уходят.
	 * ============================================================== */
	var outro = null;
	var OUTRO_IMAGE = 'https://dizaininteriera.ru/wp-content/uploads/2026/06/image-1163-639x1024.webp';

	function createOutro() {
		if (document.querySelector('[data-hero-outro]')) {
			return null;
		}

		var style = document.createElement('style');

		style.textContent = [
			'.hero-outro{position:fixed;left:0;bottom:0;width:100%;z-index:1210;',
			'pointer-events:none;opacity:0;visibility:hidden;',
			'transition:opacity .5s ease,visibility .5s ease;}',
			'.hero-outro--on{opacity:1;visibility:visible;}',

			/* Фигура — по центру, под кнопкой отправки. */
			'.hero-outro__guide{position:absolute;left:50%;bottom:0;height:150px;',
			'translate:-50% 118%;transition:translate .95s cubic-bezier(.16,1,.3,1);',
			'will-change:translate;filter:drop-shadow(0 16px 34px rgba(38,30,24,.4));}',
			'.hero-outro--on .hero-outro__guide{translate:-50% 0;}',
			'.hero-outro__guide img{display:block;height:100%;width:auto;}',
			'.hero-outro__guide-inner{display:block;height:100%;position:relative;',
			'transform-origin:bottom center;}',
			'.hero-outro--on .hero-outro__guide-inner{animation:heroOutroBreath 3.6s ease-in-out infinite .9s;}',
			'@keyframes heroOutroBreath{0%,100%{transform:translateY(0) rotate(0deg);}',
			'50%{transform:translateY(-5px) rotate(-.7deg);}}',

			/* Указатель на груди. */
			'.hero-outro__chest{position:absolute;left:50%;top:44%;translate:-50% 0;',
			'width:34px;height:34px;border-radius:50%;background:#b86f53;color:#fff;',
			'display:flex;align-items:center;justify-content:center;',
			'box-shadow:0 8px 20px rgba(184,111,83,.5),0 0 0 4px rgba(255,255,255,.22);',
			'opacity:0;transition:opacity .4s ease .5s;}',
			'.hero-outro--on .hero-outro__chest{opacity:1;',
			'animation:heroOutroChest 1.6s ease-in-out infinite 1.2s;}',
			'@keyframes heroOutroChest{0%,100%{transform:translateY(0);}',
			'45%{transform:translateY(6px);}}',
			'.hero-outro__chest svg{display:block;}',

			/* Реплика в стиле комикса. */
			'.hero-outro__bubble{position:absolute;left:calc(50% + 52px);bottom:96px;',
			'background:#fff;color:#2f2823;font-size:13px;font-weight:700;line-height:1.2;',
			'padding:9px 13px;border-radius:14px;white-space:nowrap;',
			'box-shadow:0 10px 26px rgba(38,30,24,.32);opacity:0;translate:0 6px;',
			'transition:opacity .45s ease,translate .45s ease;}',
			'.hero-outro--on .hero-outro__bubble{opacity:1;translate:0 0;',
			'transition-delay:.75s;animation:heroOutroBubble 2.8s ease-in-out infinite 1.6s;}',
			'@keyframes heroOutroBubble{0%,100%{transform:translateY(0) rotate(0deg);}',
			'50%{transform:translateY(-4px) rotate(1.2deg);}}',
			/* Хвостик облака — к голове фигуры. */
			'.hero-outro__bubble::after{content:"";position:absolute;left:-6px;bottom:11px;',
			'width:12px;height:12px;background:#fff;rotate:45deg;border-radius:2px;}',

			'@media (max-width:400px){',
			'.hero-outro__guide{height:138px;}',
			'.hero-outro__bubble{left:calc(50% + 46px);bottom:88px;font-size:12px;padding:8px 11px;}',
			'}',
			'@media (min-width:992px){',
			'.hero-outro__guide{height:270px;}',
			'.hero-outro__bubble{left:calc(50% + 96px);bottom:180px;font-size:15px;padding:11px 16px;}',
			'.hero-outro__chest{width:42px;height:42px;}',
			'}',

			'@media (prefers-reduced-motion:reduce){',
			'.hero-outro__guide{transition-duration:.01ms;}',
			'.hero-outro--on .hero-outro__guide-inner,',
			'.hero-outro--on .hero-outro__chest,',
			'.hero-outro--on .hero-outro__bubble{animation:none;}',
			'}'
		].join('');
		document.head.appendChild(style);

		var wrap = document.createElement('div');

		wrap.className = 'hero-outro';
		wrap.setAttribute('data-hero-outro', '');
		wrap.innerHTML = [
			'<div class="hero-outro__guide" data-outro-guide>',
			'<span class="hero-outro__guide-inner">',
			'<img src="' + OUTRO_IMAGE + '" width="639" height="1024" alt="" ',
			'loading="lazy" decoding="async">',
			'<span class="hero-outro__chest" aria-hidden="true">',
			'<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" ',
			'stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">',
			'<path d="M12 5v14"/><path d="M19 12l-7 7-7-7"/></svg>',
			'</span>',
			'</span>',
			'</div>',
			'<p class="hero-outro__bubble">Листайте вниз</p>'
		].join('');
		document.body.appendChild(wrap);

		var shown = false;
		var dismissed = false;
		var showTimer = 0;

		function show(delay) {
			if (shown || dismissed) {
				return;
			}

			shown = true;
			window.clearTimeout(showTimer);
			showTimer = window.setTimeout(function () {
				wrap.classList.add('hero-outro--on');
			}, delay || 0);
		}

		function hide() {
			if (!shown) {
				return;
			}

			shown = false;
			window.clearTimeout(showTimer);
			wrap.classList.remove('hero-outro--on');
		}

		/* Считать пройденные пиксели нельзя: пока секция закреплена,
		 * scrollY растёт, а экран визуально стоит на месте — подсказка
		 * пропадала бы прямо под носом у человека. Ориентируемся на
		 * геометрию: убираем её, только когда низ закреплённого экрана
		 * поднялся выше окна, то есть пошёл реальный переход к следующему
		 * блоку. */
		function onScrollAway() {
			if (!shown) {
				return;
			}

			var box = root.getBoundingClientRect();

			if (box.bottom < window.innerHeight - 80) {
				dismissed = true;
				hide();
				window.removeEventListener('scroll', onScrollAway);
			}
		}

		window.addEventListener('scroll', onScrollAway, { passive: true });

		cleanupCallbacks.push(function () {
			window.clearTimeout(showTimer);
			window.removeEventListener('scroll', onScrollAway);

			if (wrap.parentNode) {
				wrap.parentNode.removeChild(wrap);
			}

			if (style.parentNode) {
				style.parentNode.removeChild(style);
			}
		});

		return { show: show, hide: hide };
	}

	function updateOutro(progress) {
		if (!outro) {
			return;
		}

		/* Возврат к началу анимации — убираем подсказку. */
		if (progress < 0.7) {
			outro.hide();

			return;
		}

		/* Отскок кнопки навешивается по событию колеса, а на тачскринах
		 * его не бывает — там подсказку показываем по факту собранной
		 * формы. На десктопе это же условие работает как страховка,
		 * если до отскока дело так и не дошло. */
		if (progress >= 0.94) {
			outro.show(isTouchScroll ? 900 : 1500);
		}
	}

	function setupTimeline() {
		var intro = root.querySelector('.hero-scroll__intro');
		var title = root.querySelector('.hero-scroll__title');
		var subtitle = root.querySelector('.hero-scroll__subtitle');
		var shade = root.querySelector('.hero-scroll__shade');
		var featureList = root.querySelector('.hero-scroll__features');
		var featureItems = gsap.utils.toArray(root.querySelectorAll('[data-hero-scroll-feature]'));
		var featureWords = gsap.utils.toArray(root.querySelectorAll('[data-hero-scroll-word]'));
		var stingers = gsap.utils.toArray(root.querySelectorAll('[data-hero-scroll-stinger]'));
		var formPanel = root.querySelector('.hero-scroll__form-panel');
		var formCard = root.querySelector('.hero-scroll__form-card');
		var reviews = root.querySelector('.hero-scroll__reviews');
		var state = { frame: 1 };

		gsap.set([title, subtitle], { autoAlpha: 1, y: 0, clipPath: 'inset(0 0 0% 0)' });
		gsap.set(intro, { autoAlpha: 1, overflow: 'visible', xPercent: -50, yPercent: -50, x: 0, y: 0, scale: 0.86, transformOrigin: 'center center' });
		gsap.set(stingers, { autoAlpha: 0, xPercent: -50, yPercent: -50, x: 0, y: 0, scale: 0.05, transformOrigin: 'center center' });
		gsap.set(featureList, { autoAlpha: 0, pointerEvents: 'none' });
		gsap.set(featureItems, { autoAlpha: 0, y: 0 });
		gsap.set(featureWords, { autoAlpha: 0, scale: 0.05, xPercent: -50, yPercent: -50, x: 0, y: 0, transformOrigin: 'center center' });
		gsap.set(formPanel, { autoAlpha: 0, y: 44, scale: 0.96, pointerEvents: 'none' });
		gsap.set(formCard, {
			'--hero-form-burst-opacity': 0,
			'--hero-form-burst-scale': 0.72,
			'--hero-form-line-opacity': 0,
			'--hero-form-glass-opacity': 0,
			scale: 0.94,
			rotationX: 4,
			transformPerspective: 1000,
			transformOrigin: 'center center'
		});
		if (reviews) {
			gsap.set(reviews, { autoAlpha: 0, y: 18 });
		}

		var tl = gsap.timeline({
			defaults: { ease: 'power2.out' },
			scrollTrigger: {
				trigger: root,
				start: 'top top',
				end: function () {
					return '+=' + getResponsiveScrollDistance();
				},
				pin: true,
				scrub: isTouchScroll ? 0.38 : (isMobileFrames ? 0.45 : 0.5),
				anticipatePin: 1,
				invalidateOnRefresh: true,
				onLeave: markVideoScrollViewed,
				onUpdate: function (self) {
					preloadAround(currentFrame);
					updateOutro(self.progress);
				}
			}
		});

		triggers.push(tl.scrollTrigger);

		tl.to(intro, {
				scale: 1.12,
				duration: 1.9,
				ease: 'none'
			}, 0)
			.to(intro, {
				scale: 1.22,
				autoAlpha: 0,
				duration: 0.46,
				ease: 'power2.in'
			}, 2.08);

		function addCenterWordPulse(el, start, options) {
			options = options || {};

			var inDuration = options.inDuration || 1.55;
			var holdDuration = options.holdDuration || 0.3;
			var outDuration = options.outDuration || 0.4;
			var outScale = options.outScale || 1.08;

			tl.to(el, { autoAlpha: 1, scale: 1, duration: inDuration, ease: 'power2.out' }, start)
				.to(el, { duration: holdDuration }, start + inDuration)
				.to(el, { autoAlpha: 0, scale: outScale, duration: outDuration, ease: 'power2.in' }, start + inDuration + holdDuration);

			return inDuration + holdDuration + outDuration;
		}

		var stingerStartBase = 2.42;
		var stingerGap = 0.18;
		var stingerCursor = stingerStartBase;
		stingers.forEach(function (stinger, index) {
			var stingerLength = addCenterWordPulse(stinger, stingerCursor, index === 0 ? {
				inDuration: 1.75,
				holdDuration: 0.95,
				outDuration: 0.62,
				outScale: 1.1
			} : null);

			stingerCursor += stingerLength + stingerGap;
		});

		var featureStartBase = stingerCursor + 0.25;
		var featureDuration = 2.25;
		featureWords.forEach(function (word, index) {
			var start = featureStartBase + (index * featureDuration);

			addCenterWordPulse(word, start);
		});

		var finalStart = featureStartBase + (featureWords.length * featureDuration) + 0.15;
		var frameDuration = finalStart + (isMobileFrames ? 7.1 : 8.25);
		var fc = prepFinaleContent();

		tl.to(state, {
			frame: frameCount,
			duration: frameDuration,
			ease: 'none',
			onUpdate: function () {
				currentFrame = normalizeFrame(Math.round(state.frame));
				reprioritizeFrameQueue(currentFrame);
				enqueueFrame(currentFrame, true);
				preloadAround(currentFrame);
				requestDraw();
			}
		}, 0);

		var animateFinalFormControls = true;
		var useFinaleFx = false;

		finale = useFinaleFx ? createFinale() : null;

		var fieldEl = root.querySelector('.hero-scroll__field') || root.querySelector('.hero-scroll__input');
		var messengersBox = root.querySelector('.hero-scroll__messengers');
		var messengerTitleEl = root.querySelector('.hero-scroll__messengers-title');
		var messengerEls = gsap.utils.toArray(root.querySelectorAll('.hero-scroll__messenger'));
		var privacyEl = root.querySelector('.hero-scroll__privacy');
		var actionEls = gsap.utils.toArray(root.querySelectorAll('.hero-scroll__contact .messenger-submit'));
		var submitEl = root.querySelector('.hero-scroll__submit');
		var subtitleEl = root.querySelector('.hero-scroll__form-subtitle');
		var checkedMessengerEl = root.querySelector('.hero-scroll__messenger-input:checked');
		var assemblyState = { t: 0 };
		var odoState = { p: 1 };
		var finalWheelGate = {
			armed: false,
			stage: '',
			used: {
				first: false,
				final: false
			},
			listening: false
		};

		function setFinalWheelGate(active, stage) {
			if (!submitEl) {
				return;
			}

			stage = stage || 'first';
			finalWheelGate.armed = !!active && !finalWheelGate.used[stage];
			finalWheelGate.stage = finalWheelGate.armed ? stage : '';

			if (finalWheelGate.armed && !finalWheelGate.listening) {
				window.addEventListener('wheel', onFinalWheelGate, { capture: true, passive: false });
				finalWheelGate.listening = true;
			} else if (!finalWheelGate.armed && finalWheelGate.listening) {
				window.removeEventListener('wheel', onFinalWheelGate, true);
				finalWheelGate.listening = false;
			}
		}

		function onFinalWheelGate(event) {
			var stage = finalWheelGate.stage || 'first';

			if (!finalWheelGate.armed || finalWheelGate.used[stage] || event.deltaY <= 0) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();
			if (event.stopImmediatePropagation) {
				event.stopImmediatePropagation();
			}

			if (window.designIntereraLenis && typeof window.designIntereraLenis.stop === 'function') {
				window.designIntereraLenis.stop();
			}

			finalWheelGate.used[stage] = true;
			setFinalWheelGate(false, stage);
			gsap.set(submitEl, { filter: 'blur(0px)' });
			submitEl.classList.add(stage === 'final' ? 'hero-scroll__submit--wheel-final-bounce' : 'hero-scroll__submit--wheel-bounce');

			/* Дизайнер выходит сразу после отскока — в паузу, когда человек
			 * уже всё прочитал и решает, есть ли что-то ниже. */
			if (outro) {
				outro.show(stage === 'final' ? 1000 : 740);
			}

			window.setTimeout(function () {
				submitEl.classList.remove('hero-scroll__submit--wheel-bounce');
				submitEl.classList.remove('hero-scroll__submit--wheel-final-bounce');
				if (window.designIntereraLenis && typeof window.designIntereraLenis.start === 'function') {
					window.designIntereraLenis.start();
				}
			}, stage === 'final' ? 980 : 720);
		}

		cleanupCallbacks.push(function () {
			setFinalWheelGate(false);
			if (submitEl) {
				submitEl.classList.remove('hero-scroll__submit--wheel-bounce');
				submitEl.classList.remove('hero-scroll__submit--wheel-final-bounce');
			}
		});

		if (checkedMessengerEl) {
			checkedMessengerEl = checkedMessengerEl.closest('.hero-scroll__messenger');
		}

		if (animateFinalFormControls) {
			gsap.set([fieldEl, messengersBox, privacyEl].filter(Boolean), { autoAlpha: 0, y: 28, scale: 1.22, filter: 'blur(10px)' });
			gsap.set(actionEls, { autoAlpha: 0, y: 34, scale: 0.94, filter: 'blur(8px)', transformOrigin: 'center center' });
			gsap.set(subtitleEl, { autoAlpha: 1, y: 0, scale: 1 });
			gsap.set(fc.subtitleWords, { autoAlpha: 0, y: 22, scale: 1.34, filter: 'blur(10px)', transformOrigin: 'center center' });
			if (messengerTitleEl) {
				gsap.set(messengerTitleEl, { autoAlpha: 0, y: 22, scale: 1.22, filter: 'blur(10px)' });
			}
			messengerEls.forEach(function (el, index) {
				var cornerX = isMobileFrames ? 92 : 190;
				var cornerY = isMobileFrames ? 58 : 112;
				var direction = [
					{ x: -cornerX, y: cornerY, rotate: -7 },
					{ x: cornerX, y: -cornerY, rotate: 6 },
					{ x: -cornerX, y: -cornerY, rotate: -5 },
					{ x: cornerX, y: cornerY, rotate: 7 }
				][index % 4];

				gsap.set(el, {
					autoAlpha: 0,
					x: direction.x,
					y: direction.y,
					rotation: direction.rotate,
					scale: 0.78,
					transformOrigin: 'center center'
				});
			});
			gsap.set(submitEl, { '--hero-submit-flash-x': '-145%', '--hero-submit-flash-opacity': 0 });
		} else {
			gsap.set([fieldEl, messengersBox, privacyEl, subtitleEl].filter(Boolean), { autoAlpha: 1, y: 0, scale: 1 });
			gsap.set(actionEls, { autoAlpha: 1, y: 0, scale: 1, filter: 'blur(0px)' });
			gsap.set(fc.subtitleWords, { autoAlpha: 1, y: 0, scale: 1, filter: 'blur(0px)' });
			gsap.set(messengerTitleEl, { autoAlpha: 1, y: 0 });
			gsap.set(messengerEls, { autoAlpha: 1, x: 0, y: 0, rotation: 0, scale: 1 });
			gsap.set(submitEl, { '--hero-submit-flash-x': '145%', '--hero-submit-flash-opacity': 0 });
		}

		if (fc.words.length) {
			gsap.set(fc.words, { autoAlpha: 0, scale: 4.6, filter: 'blur(14px)', transformOrigin: 'center center' });
		}

		if (fc.underline) {
			gsap.set(fc.underline, { scaleX: 0 });
		}

		if (fc.fieldInk) {
			gsap.set(fc.fieldInk, { scaleX: 0 });
		}

		if (animateFinalFormControls) {
			gsap.set([fieldEl, messengersBox, messengerTitleEl, privacyEl].filter(Boolean), { transformOrigin: 'center center' });
		}

		if (finale && finale.frame) {
			gsap.set(finale.frame, { autoAlpha: 0 });
			gsap.set(gsap.utils.toArray(finale.frame.children), { scaleX: 0, scaleY: 0 });
		}

		if (finale && finale.focusRing) {
			gsap.set(finale.focusRing, { autoAlpha: 0, scale: 0.96 });
		}

		if (finale && finale.routeItems && finale.routeItems.length) {
			gsap.set(finale.routeItems, { autoAlpha: 0.38, scale: 0.72 });
		}

		function renderOdo() {
			for (var i = 0; i < fc.digits.length; i++) {
				var el = fc.digits[i];
				var finalText = el.getAttribute('data-final') || '';
				var num = parseInt(finalText.replace(/[^0-9]/g, ''), 10);

				if (isNaN(num)) {
					continue;
				}

				var value = Math.round(num * odoState.p);

				el.textContent = String(value).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0');
			}
		}

		function focusRingVars(target, pad) {
			return {
				x: function () {
					var cardRect = formCard.getBoundingClientRect();
					var targetRect = target.getBoundingClientRect();

					return targetRect.left - cardRect.left - pad;
				},
				y: function () {
					var cardRect = formCard.getBoundingClientRect();
					var targetRect = target.getBoundingClientRect();

					return targetRect.top - cardRect.top - pad;
				},
				width: function () {
					return target.getBoundingClientRect().width + pad * 2;
				},
				height: function () {
					return target.getBoundingClientRect().height + pad * 2;
				}
			};
		}

		/* Комната гаснет, включается луч, кадр рассыпается в частицы,
		 * из которых собирается карточка. */
		tl.to(featureList, { autoAlpha: 0, y: -18, duration: 0.42 }, finalStart)
			.to(shade, { opacity: 0.8, duration: 0.6 }, finalStart + 0.05);

		if (finale) {
			tl.to(finale.spot, { autoAlpha: 1, duration: 0.8 }, finalStart + 0.08)
				.to(assemblyState, {
					t: 1,
					duration: 1.26,
					ease: 'none',
					onUpdate: function () {
						finale.setAssembly(assemblyState.t);
					}
				}, finalStart + 0.08)
				.to(formCard, {
					'--hero-form-burst-opacity': 0.9,
					'--hero-form-burst-scale': 1,
					duration: 0.72,
					ease: 'power2.out'
				}, finalStart + 0.28);

			if (finale.frame) {
				tl.to(finale.frame, { autoAlpha: 1, duration: 0.24 }, finalStart + 0.44)
					.to(gsap.utils.toArray(finale.frame.querySelectorAll('.hero-scroll__blueprint-line--top, .hero-scroll__blueprint-line--bottom')), {
						scaleX: 1,
						duration: 0.62,
						ease: 'power2.inOut'
					}, finalStart + 0.5)
					.to(gsap.utils.toArray(finale.frame.querySelectorAll('.hero-scroll__blueprint-line--left, .hero-scroll__blueprint-line--right')), {
						scaleY: 1,
						duration: 0.52,
						ease: 'power2.inOut'
					}, finalStart + 0.72);
			}
		}

		tl.to(formPanel, { autoAlpha: 1, y: 0, scale: 1, duration: 0.72 }, finalStart + 0.85)
			.to(formCard, {
				'--hero-form-glass-opacity': 1,
				'--hero-form-line-opacity': 0.62,
				scale: 1,
				rotationX: 0,
				duration: 0.76,
				ease: 'power3.out'
			}, finalStart + 0.85);

		var titleWordDuration = isMobileFrames ? 2.55 : 2.05;
		var titleWordStagger = isMobileFrames ? 0.46 : 0.38;
		var titleStart = finalStart + 0.95;
		var titleEnd = titleStart + titleWordDuration + Math.max(0, fc.words.length - 1) * titleWordStagger;
		var subtitleStart = titleEnd + 0.2;
		var fieldStart = subtitleStart + 0.96;
		var messengerBoxStart = fieldStart + 0.92;
		var messengerTitleStart = messengerBoxStart + 0.2;
		var messengerItemsStart = messengerTitleStart + 0.48;
		var messengerItemsEnd = messengerItemsStart + Math.max(0, messengerEls.length - 1) * 0.5 + 0.86;
		var privacyStart = messengerItemsEnd + 0.42;
		var actionsStart = messengersBox ? messengerBoxStart + 0.78 : fieldStart + 0.78;
		if (privacyEl) {
			actionsStart = privacyStart + 0.62;
		}
		var submitStart = actionsStart + Math.max(0, actionEls.length - 1) * 0.42 + 0.62;
		var submitFlashStart = submitStart + 0.42;

		/* Титры из глубины + линия под заголовком. */
		if (fc.words.length) {
			tl.to(fc.words, {
				autoAlpha: 1,
				scale: 1,
				filter: 'blur(0px)',
				duration: titleWordDuration,
				stagger: titleWordStagger,
				ease: 'power3.out'
			}, titleStart);
		}

		if (fc.underline) {
			tl.to(fc.underline, { scaleX: 1, duration: 0.54, ease: 'power2.inOut' }, Math.max(titleStart + 0.74, titleEnd - 0.24));
		}

		if (fc.subtitleWords.length && animateFinalFormControls) {
			tl.to(fc.subtitleWords, {
				autoAlpha: 1,
				y: 0,
				scale: 1,
				filter: 'blur(0px)',
				duration: 0.72,
				stagger: 0.065,
				ease: 'power3.out'
			}, subtitleStart);
		} else if (subtitleEl && animateFinalFormControls) {
			tl.to(subtitleEl, { autoAlpha: 1, y: 0, scale: 1, filter: 'blur(0px)', duration: 0.68 }, subtitleStart);
		}

		if (fc.digits.length && animateFinalFormControls) {
			tl.fromTo(odoState, { p: 0 }, {
				p: 1,
				duration: 0.8,
				ease: 'power2.out',
				onUpdate: renderOdo
			}, subtitleStart + 0.18);
		}

		if (fieldEl && animateFinalFormControls) {
			tl.to(fieldEl, {
				autoAlpha: 1,
				y: 0,
				scale: 1,
				filter: 'blur(0px)',
				duration: 0.72,
				ease: 'power3.out'
			}, fieldStart);
		}

		if (fc.fieldInk && animateFinalFormControls) {
			tl.to(fc.fieldInk, { scaleX: 1, duration: 0.58, ease: 'power2.inOut' }, fieldStart + 0.14);
		}

		if (messengersBox && animateFinalFormControls) {
			tl.to(messengersBox, {
				autoAlpha: 1,
				y: 0,
				scale: 1,
				filter: 'blur(0px)',
				duration: 0.68,
				ease: 'power3.out'
			}, messengerBoxStart);
		}

		if (messengerTitleEl && animateFinalFormControls) {
			tl.to(messengerTitleEl, {
				autoAlpha: 1,
				y: 0,
				scale: 1,
				filter: 'blur(0px)',
				duration: 0.68,
				ease: 'power3.out'
			}, messengerTitleStart);
		}

		if (messengerEls.length && animateFinalFormControls) {
			messengerEls.forEach(function (el, index) {
				tl.to(el, {
					autoAlpha: 1,
					x: 0,
					y: 0,
					rotation: 0,
					scale: 1,
					filter: 'blur(0px)',
					duration: 0.82,
					ease: 'power3.out'
				}, messengerItemsStart + (index * 0.5));
			});
		}

		if (privacyEl && animateFinalFormControls) {
			tl.to(privacyEl, {
				autoAlpha: 1,
				y: 0,
				scale: 1,
				filter: 'blur(0px)',
				duration: 0.68,
				ease: 'power3.out'
			}, privacyStart);
		}

		if (actionEls.length && animateFinalFormControls) {
			actionEls.forEach(function (action, index) {
				tl.to(action, {
					autoAlpha: 1,
					scale: 1,
					y: 0,
					filter: 'blur(0px)',
					duration: 0.62,
					ease: 'power3.out'
				}, actionsStart + (index * 0.42));
			});
		}

		if (submitEl && animateFinalFormControls) {
			tl.to(submitEl, {
				'--hero-submit-flash-opacity': 1,
				'--hero-submit-flash-x': '145%',
				boxShadow: '0 22px 64px rgba(184, 111, 83, 0.34), 0 0 0 1px rgba(255, 255, 255, 0.34)',
				duration: 0.72,
				ease: 'power2.inOut'
			}, submitFlashStart)
				.to(submitEl, {
					'--hero-submit-flash-opacity': 0,
					boxShadow: '0 0 0 rgba(184, 111, 83, 0)',
					duration: 0.34,
					ease: 'power2.out'
				}, submitFlashStart + 0.68)
				.set(submitEl, { '--hero-submit-flash-x': '-145%' }, submitFlashStart + 0.69)
				.to(submitEl, {
					y: isMobileFrames ? -5 : -8,
					rotation: isMobileFrames ? -0.5 : -0.8,
					scale: isMobileFrames ? 1.018 : 1.035,
					'--hero-submit-dot-scale': isMobileFrames ? 1.45 : 1.8,
					duration: 0.18,
					ease: 'power2.out'
				}, submitFlashStart + 0.82)
				.to(submitEl, {
					y: 0,
					rotation: 0.7,
					scale: 1,
					'--hero-submit-dot-scale': 1,
					duration: 0.2,
					ease: 'power2.inOut'
				}, submitFlashStart + 1)
				.to(submitEl, {
					y: isMobileFrames ? -3 : -5,
					rotation: 0,
					scale: isMobileFrames ? 1.012 : 1.022,
					duration: 0.16,
					ease: 'power2.out'
				}, submitFlashStart + 1.22)
				.to(submitEl, {
					y: 0,
					scale: 1,
					duration: 0.28,
					ease: 'elastic.out(1, 0.55)'
				}, submitFlashStart + 1.4);
		}

		tl.set(formPanel, { pointerEvents: 'auto' }, submitStart + 0.08);

		if (reviews) {
			tl.to(reviews, { autoAlpha: 1, y: 0, duration: 0.42 }, submitStart + 0.2);
		}

		tl.to(formCard, {
			'--hero-form-burst-opacity': 0.18,
			'--hero-form-line-opacity': 0.36,
			duration: 0.38,
			ease: 'power2.out'
		}, submitFlashStart + 1.18);

		var enableFinalFocusWalk = false;

		if (enableFinalFocusWalk && animateFinalFormControls) {
		/*
		 * Длинный финал не должен быть статичным: ведём внимание по форме.
		 * Только transform/opacity/CSS-переменные, чтобы не дергать layout.
		 */
		var focusStart = finalStart + 4.42;
		var focusLift = isMobileFrames ? -3 : -5;
		var focusScale = isMobileFrames ? 1.012 : 1.022;
		var focusGap = isMobileFrames ? 0.56 : 0.72;
		var ringPad = isMobileFrames ? 6 : 10;

		tl.to(formCard, {
			'--hero-form-line-opacity': 0.72,
			'--hero-form-burst-opacity': 0.26,
			'--hero-form-burst-scale': 1.04,
			y: isMobileFrames ? -2 : -5,
			scale: isMobileFrames ? 1.004 : 1.012,
			duration: 0.42,
			ease: 'power2.out'
		}, focusStart);

		if (finale && finale.routeItems && finale.routeItems[0]) {
			tl.to(finale.routeItems[0], {
				autoAlpha: 1,
				scale: 1.28,
				duration: 0.32,
				ease: 'power2.out'
			}, focusStart + 0.06)
				.to(finale.routeItems[0], {
					scale: 1,
					duration: 0.3,
					ease: 'power2.inOut'
				}, focusStart + 0.38);
		}

		if (finale && finale.focusRing && fieldEl) {
			tl.to(finale.focusRing, Object.assign(focusRingVars(fieldEl, ringPad), {
				autoAlpha: 0.88,
				scale: 1,
				duration: 0.42,
				ease: 'power3.inOut'
			}), focusStart + 0.02);
		}

		if (fieldEl) {
			tl.to(fieldEl, {
				y: focusLift,
				scale: focusScale + (isMobileFrames ? 0.006 : 0.012),
				duration: 0.34,
				ease: 'power2.out'
			}, focusStart + 0.08)
				.to(fieldEl, {
					y: 0,
					scale: 1,
					duration: 0.34,
					ease: 'power2.inOut'
			}, focusStart + 0.42);
		}

		if (finale && finale.routeItems && finale.routeItems[1]) {
			tl.to(finale.routeItems[1], {
				autoAlpha: 1,
				scale: 1.28,
				duration: 0.32,
				ease: 'power2.out'
			}, focusStart + focusGap + 0.02)
				.to(finale.routeItems[1], {
					scale: 1,
					duration: 0.3,
					ease: 'power2.inOut'
				}, focusStart + focusGap + 0.34);
		}

		if (finale && finale.focusRing && messengersBox) {
			tl.to(finale.focusRing, Object.assign(focusRingVars(messengersBox, ringPad), {
				autoAlpha: 0.78,
				duration: 0.48,
				ease: 'power3.inOut'
			}), focusStart + focusGap - 0.08);
		}

		if (messengersBox) {
			tl.to(messengersBox, {
				y: focusLift,
				scale: focusScale + (isMobileFrames ? 0.004 : 0.01),
				duration: 0.34,
				ease: 'power2.out'
			}, focusStart + focusGap)
				.to(gsap.utils.toArray(root.querySelectorAll('.hero-scroll__messenger')), {
					y: isMobileFrames ? -3 : -6,
					duration: 0.22,
					stagger: 0.045,
					ease: 'power2.out'
				}, focusStart + focusGap + 0.12)
				.to(gsap.utils.toArray(root.querySelectorAll('.hero-scroll__messenger')), {
					y: 0,
					duration: 0.28,
					stagger: 0.035,
					ease: 'power2.inOut'
				}, focusStart + focusGap + 0.38)
				.to(messengersBox, {
					y: 0,
					scale: 1,
					duration: 0.34,
					ease: 'power2.inOut'
				}, focusStart + focusGap + 0.58);
		}

		if (checkedMessengerEl) {
			tl.to(checkedMessengerEl, {
				scale: isMobileFrames ? 1.02 : 1.045,
				duration: 0.28,
				ease: 'power2.out'
			}, focusStart + focusGap + 0.22)
				.to(checkedMessengerEl, {
					scale: 1,
					duration: 0.34,
					ease: 'power2.inOut'
				}, focusStart + focusGap + 0.54);
		}

		if (finale && finale.routeItems && finale.routeItems[2]) {
			tl.to(finale.routeItems[2], {
				autoAlpha: 1,
				scale: 1.28,
				duration: 0.32,
				ease: 'power2.out'
			}, focusStart + (focusGap * 2) + 0.02)
				.to(finale.routeItems[2], {
					scale: 1,
					duration: 0.3,
					ease: 'power2.inOut'
				}, focusStart + (focusGap * 2) + 0.34);
		}

		if (finale && finale.focusRing && privacyEl) {
			tl.to(finale.focusRing, Object.assign(focusRingVars(privacyEl, ringPad), {
				autoAlpha: 0.58,
				duration: 0.42,
				ease: 'power3.inOut'
			}), focusStart + (focusGap * 2) - 0.08);
		}

		if (privacyEl) {
			tl.to(privacyEl, {
				y: isMobileFrames ? -2 : -4,
				scale: isMobileFrames ? 1.01 : 1.018,
				duration: 0.3,
				ease: 'power2.out'
			}, focusStart + (focusGap * 2))
				.to(privacyEl, {
					y: 0,
					scale: 1,
					duration: 0.32,
					ease: 'power2.inOut'
				}, focusStart + (focusGap * 2) + 0.34);
		}

		if (finale && finale.routeItems && finale.routeItems[3]) {
			tl.to(finale.routeItems[3], {
				autoAlpha: 1,
				scale: 1.35,
				duration: 0.34,
				ease: 'power2.out'
			}, focusStart + (focusGap * 3) + 0.02)
				.to(finale.routeItems[3], {
					scale: 1.08,
					duration: 0.36,
					ease: 'power2.inOut'
				}, focusStart + (focusGap * 3) + 0.38);
		}

		if (finale && finale.focusRing && submitEl) {
			tl.to(finale.focusRing, Object.assign(focusRingVars(submitEl, ringPad), {
				autoAlpha: 0.95,
				duration: 0.46,
				ease: 'power3.inOut'
			}), focusStart + (focusGap * 3) - 0.1);
		}

		if (submitEl) {
			tl.to(submitEl, {
				'--hero-submit-dot-scale': isMobileFrames ? 1.45 : 1.75,
				y: isMobileFrames ? -5 : -9,
				scale: isMobileFrames ? 1.026 : 1.052,
				duration: 0.36,
				ease: 'power2.out'
			}, focusStart + (focusGap * 3))
				.to(submitEl, {
					'--hero-submit-dot-scale': 1,
					y: 0,
					scale: 1,
					duration: 0.42,
					ease: 'elastic.out(1, 0.55)'
				}, focusStart + (focusGap * 3) + 0.38);
		}

		tl.to(formCard, {
			'--hero-form-line-opacity': 0.54,
			'--hero-form-burst-opacity': 0.2,
			y: 0,
			scale: 1,
			duration: 0.8,
			ease: 'power2.out'
		}, focusStart + (focusGap * 3) + 0.72);

		if (finale && finale.focusRing) {
			tl.to(finale.focusRing, {
				autoAlpha: 0,
				scale: 1.04,
				duration: 0.7,
				ease: 'power2.out'
			}, focusStart + (focusGap * 3) + 0.86);
		}

		if (finale && finale.routeItems && finale.routeItems.length) {
			tl.to(finale.routeItems, {
				autoAlpha: 0.7,
				scale: 0.84,
				duration: 0.55,
				stagger: 0.025,
				ease: 'power2.out'
			}, focusStart + (focusGap * 3) + 0.92);
		}
		}

		var finalStaticHoldStart = submitFlashStart + 2.05;
		var finalStaticHoldDuration = isMobileFrames ? 1.15 : 1.35;
		tl.to({}, { duration: finalStaticHoldDuration }, finalStaticHoldStart);

		/* Живой финал: порог входа/выхода по времени таймлайна. */
		if (finale || submitEl) {
			var liveAt = subtitleStart;
			var leaveAt = finalStart + 0.6;
			var firstWheelGateAt = submitStart + 0.14;
			var firstWheelGateUntil = submitFlashStart + 1.6;
			var finalWheelGateAt = finalStaticHoldStart + 0.12;
			var finalWheelGateUntil = finalStaticHoldStart + finalStaticHoldDuration - 0.12;

			tl.eventCallback('onUpdate', function () {
				var t = tl.time();

				if (finale && t >= liveAt) {
					finale.enterLive();
				} else if (finale && t <= leaveAt) {
					finale.leaveLive();
				}

				if (t >= firstWheelGateAt && t < firstWheelGateUntil) {
					setFinalWheelGate(true, 'first');
				} else if (t >= finalWheelGateAt && t < finalWheelGateUntil) {
					setFinalWheelGate(true, 'final');
				} else {
					setFinalWheelGate(false);
				}
			});
		}
	}

	function init() {
		updateViewportFlags();
		updateStableMobileViewport(true);
		resizeCanvas();
		enqueueFrame(1, true);
		for (var i = 1 + frameStep; i <= Math.min(frameCount, isMobileFrames ? 10 : 18); i += frameStep) {
			enqueueFrame(i, true);
		}
		preloadAround(1);
		preloadIdle();
		preloadGuideFrames();
		outro = createOutro();
		setupTimeline();
		revealWhenWarm();
	}

	var lastResizeWidth = Math.round(window.innerWidth || root.clientWidth || 1);
	var resizeTimer = 0;
	var onResize = function () {
		window.clearTimeout(resizeTimer);
		resizeTimer = window.setTimeout(function () {
			var currentWidth = Math.round(window.innerWidth || root.clientWidth || 1);
			var widthChanged = Math.abs(currentWidth - lastResizeWidth) > 2;

			updateViewportFlags();

			if (isMobileFrames && !widthChanged) {
				return;
			}

			lastResizeWidth = currentWidth;
			updateStableMobileViewport(widthChanged);
			trimCache(currentFrame);
			resizeCanvas();

			if (finale) {
				finale.resize();
			}

			ScrollTrigger.refresh();
		}, 120);
	};

	window.addEventListener('resize', onResize, { passive: true });

	window.designIntereraHeroScrollCleanup = function () {
		window.removeEventListener('resize', onResize);
		window.clearTimeout(resizeTimer);
		document.documentElement.classList.remove('hero-scroll-native-cursor');
		root.style.removeProperty('--hero-scroll-vh');

		if (finale) {
			finale.destroy();
			finale = null;
		}

		cleanupCallbacks.forEach(function (callback) {
			callback();
		});
		cleanupCallbacks = [];

		mm.revert();
		triggers.forEach(function (trigger) {
			if (trigger && trigger.kill) {
				trigger.kill();
			}
		});
		cache.forEach(function (image) {
			releaseFrame(image);
		});
		cache.clear();
		loading.clear();
		queue = [];
	};

	mm.add('(min-width: 0px)', function () {
		try {
			init();
		} catch (error) {
			failSafe(error);
		}
	});
}());
