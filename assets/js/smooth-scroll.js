(function () {
	'use strict';

	if (typeof window.designIntereraSmoothScrollCleanup === 'function') {
		window.designIntereraSmoothScrollCleanup();
	}

	var hasHeroScroll = document.querySelector('[data-hero-scroll]');
	var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var compactViewport = window.matchMedia && window.matchMedia('(max-width: 991px)').matches;
	var coarsePointer = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

	if (!hasHeroScroll || prefersReduced || compactViewport || coarsePointer || typeof window.Lenis === 'undefined' || typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
		return;
	}

	var Lenis = window.Lenis;
	var gsap = window.gsap;
	var ScrollTrigger = window.ScrollTrigger;

	var lenis = new Lenis({
		duration: 1.08,
		easing: function (t) {
			return Math.min(1, 1.001 - Math.pow(2, -10 * t));
		},
		smoothWheel: true,
		wheelMultiplier: 0.78,
		touchMultiplier: 1.08,
		anchors: true,
		prevent: function (node) {
			return Boolean(node.closest('.site-modal, [data-lenis-prevent]'));
		}
	});

	function tick(time) {
		lenis.raf(time * 1000);
	}

	function onVisibilityChange() {
		if (document.hidden) {
			lenis.stop();
		} else {
			lenis.start();
			ScrollTrigger.refresh();
		}
	}

	lenis.on('scroll', ScrollTrigger.update);
	gsap.ticker.add(tick);
	gsap.ticker.lagSmoothing(0);
	document.addEventListener('visibilitychange', onVisibilityChange);

	window.designIntereraLenis = lenis;
	window.designIntereraSmoothScrollCleanup = function () {
		document.removeEventListener('visibilitychange', onVisibilityChange);
		gsap.ticker.remove(tick);
		lenis.destroy();
		window.designIntereraLenis = null;
		window.designIntereraSmoothScrollCleanup = null;
	};
}());
