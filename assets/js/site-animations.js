/**
 * Homepage motion layer — "Пространство собирается".
 *
 * Motion language (tied to the actual layout, no generic fade-in system):
 *  1. Panel reveals: images open through directional clip-path wipes, like
 *     sliding architectural panels; direction always follows grid position.
 *  2. Baseline masks: the two-tone serif headings rise line-by-line out of
 *     their own overflow masks, like captions inked onto a drawing.
 *  3. Drafting rules: the thin lines that already exist in the layout
 *     (step rules, the before/after divider) draw themselves in.
 *
 * The layer is optional by design: without this file (or without GSAP)
 * the page is fully visible and functional. Content is never hidden by
 * static CSS — all initial states are applied at runtime and reverted
 * if anything fails.
 */
( function () {
	'use strict';

	var ready = function ( callback ) {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', callback, { once: true } );
			return;
		}

		callback();
	};

	ready( function () {
		var gsap = window.gsap;
		var ScrollTrigger = window.ScrollTrigger;
		var root = document.documentElement;

		if ( ! gsap || ! ScrollTrigger ) {
			return;
		}

		try {
			gsap.registerPlugin( ScrollTrigger );
		} catch ( error ) {
			return;
		}

		/* Optional: smooth anchor scrolling (loaded from the same vendor dir). */
		if ( window.ScrollToPlugin ) {
			try {
				gsap.registerPlugin( window.ScrollToPlugin );
			} catch ( e ) {}
		}

		gsap.config( { nullTargetWarn: false } );

		var qsa = function ( selector, scope ) {
			return Array.prototype.slice.call( ( scope || document ).querySelectorAll( selector ) );
		};

		/* ------------------------------------------------------------------
		 * Safety net: every element the layer touches is registered, and any
		 * failure — global or per-section — restores those elements to the
		 * static stylesheet state.
		 * ---------------------------------------------------------------- */
		var touched = [];

		var mark = function ( target ) {
			if ( ! target ) {
				return target;
			}

			( Array.isArray( target ) ? target : [ target ] ).forEach( function ( el ) {
				if ( el && touched.indexOf( el ) === -1 ) {
					touched.push( el );
				}
			} );

			return target;
		};

		var splitRegistry = [];

		var restoreSplits = function () {
			splitRegistry.forEach( function ( entry ) {
				entry.el.innerHTML = entry.html;
				entry.el.classList.remove( 'sa-lines' );
			} );
			splitRegistry = [];
		};

		var restoreAll = function () {
			try {
				ScrollTrigger.getAll().forEach( function ( trigger ) {
					trigger.kill();
				} );
				gsap.killTweensOf( touched );
				touched.forEach( function ( el ) {
					gsap.set( el, { clearProps: 'all' } );
				} );
				restoreSplits();
			} catch ( error ) {
				/* Last resort below. */
			}

			root.classList.remove( 'sa-ready', 'sa-steps-ready' );
		};

		var safeSection = function ( initFn ) {
			var before = touched.length;

			try {
				initFn();
			} catch ( error ) {
				var scoped = touched.slice( before );

				gsap.killTweensOf( scoped );
				scoped.forEach( function ( el ) {
					gsap.set( el, { clearProps: 'all' } );
				} );
			}
		};

		/* Run a section module for EVERY matching section on the page (inner
		 * pages repeat the same base blocks), each isolated by safeSection. */
		var eachSection = function ( selector, build ) {
			qsa( selector ).forEach( function ( section ) {
				safeSection( function () {
					build( section );
				} );
			} );
		};

		/* ------------------------------------------------------------------
		 * Heading masks. Headings keep their exact markup semantics: child
		 * nodes are grouped into line wrappers at <br> boundaries, original
		 * HTML is stored and restored on any failure or reduced-motion.
		 * ---------------------------------------------------------------- */
		var splitLines = function ( el ) {
			if ( ! el ) {
				return [];
			}

			if ( el.classList.contains( 'sa-lines' ) ) {
				return qsa( '.sa-line-inner', el );
			}

			var original = el.innerHTML;
			var segments = [ [] ];

			Array.prototype.slice.call( el.childNodes ).forEach( function ( node ) {
				if ( node.nodeType === 1 && node.tagName === 'BR' ) {
					segments.push( [] );
					return;
				}

				segments[ segments.length - 1 ].push( node );
			} );

			segments = segments.filter( function ( segment ) {
				return segment.some( function ( node ) {
					return node.nodeType !== 3 || node.textContent.trim() !== '';
				} );
			} );

			if ( ! segments.length ) {
				return [];
			}

			el.innerHTML = '';
			var inners = [];

			segments.forEach( function ( segment ) {
				var line = document.createElement( 'span' );
				var inner = document.createElement( 'span' );

				line.className = 'sa-line';
				inner.className = 'sa-line-inner';

				segment.forEach( function ( node ) {
					inner.appendChild( node );
				} );

				line.appendChild( inner );
				el.appendChild( line );
				inners.push( inner );
			} );

			el.classList.add( 'sa-lines' );
			splitRegistry.push( { el: el, html: original } );

			return inners;
		};

		/* Line-by-line masked rise with a small skew that settles. */
		var headingIn = function ( tl, heading, position, vars ) {
			var lines = splitLines( heading );

			if ( ! lines.length ) {
				return;
			}

			mark( lines );
			tl.fromTo(
				lines,
				{ yPercent: 130, skewY: 3.5 },
				{
					yPercent: 0,
					skewY: 0,
					duration: ( vars && vars.duration ) || 1.05,
					stagger: 0.14,
					ease: 'power4.out',
				},
				position
			);
		};

		/* Directional panel reveal: clip wipe on the frame, scale settle on the image. */
		var CLIP_FROM = {
			left: 'inset(0% 100% 0% 0%)',
			right: 'inset(0% 0% 0% 100%)',
			bottom: 'inset(100% 0% 0% 0%)',
			top: 'inset(0% 0% 100% 0%)',
		};

		var panelIn = function ( tl, frame, position, options ) {
			if ( ! frame ) {
				return;
			}

			var opts = options || {};
			var img = opts.img !== undefined ? opts.img : frame.querySelector( 'img' );
			var duration = opts.duration || 1.15;

			mark( frame );
			tl.fromTo(
				frame,
				{ clipPath: CLIP_FROM[ opts.from || 'left' ], webkitClipPath: CLIP_FROM[ opts.from || 'left' ] },
				{
					clipPath: 'inset(0% 0% 0% 0%)',
					webkitClipPath: 'inset(0% 0% 0% 0%)',
					duration: duration,
					ease: 'expo.out',
					clearProps: 'clipPath',
				},
				position
			);

			if ( img && opts.settle !== false ) {
				mark( img );
				/* clearProps keeps the theme's own CSS hover transforms working. */
				tl.fromTo(
					img,
					{ scale: opts.scaleFrom || 1.08 },
					{ scale: 1, duration: duration * 1.15, ease: 'expo.out', clearProps: 'transform' },
					position
				);
			}
		};

		/* Shared scroll scene factory: play once when the section arrives. */
		var scene = function ( trigger, start ) {
			return {
				trigger: trigger,
				start: start || 'top 76%',
				once: true,
			};
		};

		/*
		 * Mid-page reload guard. Each section reveal starts in a hidden
		 * from-state applied immediately by GSAP. If the page is reloaded
		 * already scrolled past a section, that section never crosses its
		 * trigger's start going down, so onEnter never fires and it would
		 * stay stuck hidden. Here we finish any once-reveal whose start is
		 * already scrolled past but whose animation hasn't played — so every
		 * section at or above the restored scroll position shows on load.
		 */
		var settleInView = function () {
			ScrollTrigger.getAll().forEach( function ( st ) {
				if (
					st.vars &&
					st.vars.once &&
					st.animation &&
					st.animation.progress() === 0 &&
					st.scroll() >= st.start
				) {
					st.animation.progress( 1 );
					st.kill();
				}
			} );
		};

		var refreshAndSettle = function () {
			ScrollTrigger.refresh();
			requestAnimationFrame( settleInView );
		};

		var runSettle = function () {
			/* Scroll restoration can land after load; settle now and once more. */
			refreshAndSettle();
			setTimeout( refreshAndSettle, 250 );
		};

		if ( document.readyState === 'complete' ) {
			/* Defer past the synchronous timeline build below. */
			setTimeout( runSettle, 0 );
		} else {
			window.addEventListener( 'load', runSettle, { once: true } );
		}

		/* Lazy images shift the page height as they arrive, dragging every
		 * ScrollTrigger start point with them — re-measure (debounced). */
		( function () {
			var refreshQueued = null;
			var queueRefresh = function () {
				clearTimeout( refreshQueued );
				refreshQueued = setTimeout( function () {
					ScrollTrigger.refresh();
				}, 150 );
			};

			qsa( 'img[loading="lazy"]' ).forEach( function ( img ) {
				if ( img.complete ) {
					return;
				}

				img.addEventListener( 'load', queueRefresh, { once: true } );
			} );
		} )();

		/* ------------------------------------------------------------------
		 * Page-transition veil (exit half). Internal clicks fade a cream
		 * veil in, flag the navigation, then let the browser go; the next
		 * page fades the veil out from its very first paint (inline head
		 * script + CSS in this layer). Anchors, new tabs, downloads,
		 * modified clicks and external links are left untouched.
		 * ---------------------------------------------------------------- */
		( function () {
			var reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

			if ( reduced ) {
				return;
			}

			var leaving = false;

			var onLinkClick = function ( event ) {
				if ( event.defaultPrevented || leaving || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
					return;
				}

				var link = event.target && event.target.closest ? event.target.closest( 'a[href]' ) : null;

				if ( ! link || link.target === '_blank' || link.hasAttribute( 'download' ) ) {
					return;
				}

				var href = link.getAttribute( 'href' ) || '';

				if ( ! href || href.charAt( 0 ) === '#' || href.indexOf( 'javascript:' ) === 0 || href.indexOf( 'mailto:' ) === 0 || href.indexOf( 'tel:' ) === 0 ) {
					return;
				}

				var url;

				try {
					url = new URL( link.href, window.location.href );
				} catch ( e ) {
					return;
				}

				if ( url.origin !== window.location.origin ) {
					return;
				}

				/* Same-page anchors and admin destinations travel natively. */
				if ( url.pathname === window.location.pathname && url.search === window.location.search && url.hash ) {
					return;
				}

				if ( url.pathname.indexOf( 'wp-admin' ) !== -1 || url.pathname.indexOf( 'wp-login' ) !== -1 ) {
					return;
				}

				leaving = true;
				event.preventDefault();

				try {
					window.sessionStorage.setItem( 'sa-nav', '1' );
				} catch ( e ) {}

				var veil = document.createElement( 'div' );

				veil.className = 'sa-veil';
				document.body.appendChild( veil );

				var go = function () {
					window.location.href = url.href;
				};

				gsap.to( veil, { opacity: 1, duration: 0.26, ease: 'power2.in', onComplete: go } );
				/* Safety: never strand the user if the tween stalls. */
				setTimeout( go, 600 );
			};

			document.addEventListener( 'click', onLinkClick );

			/* Back-forward cache restores the page mid-veil — clear it. */
			window.addEventListener( 'pageshow', function ( event ) {
				if ( ! event.persisted ) {
					return;
				}

				leaving = false;
				root.classList.remove( 'sa-arriving' );
				qsa( '.sa-veil' ).forEach( function ( el ) {
					if ( el.parentNode ) {
						el.parentNode.removeChild( el );
					}
				} );
			} );
		} )();

		/* ------------------------------------------------------------------
		 * Cinematic intro — a brief branded opening curtain that lifts to
		 * reveal the hero. Created entirely at runtime (never blocks content
		 * without JS), shown once per session, and skipped for reduced motion.
		 * The hero entrance timeline is paused and played the moment the
		 * panels start lifting, so the reveal and the hero choreography read
		 * as one continuous opening shot.
		 * ---------------------------------------------------------------- */
		var prefersReduced = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var introSeen = false;

		try {
			introSeen = window.sessionStorage.getItem( 'sa-intro' ) === '1';
		} catch ( e ) {}

		var isHomePage = !! ( document.body && document.body.classList.contains( 'home' ) );
		/* navigator.webdriver: Lighthouse/bots should read content instantly —
		 * the villa intro is for people. ?sa-intro=force is a dev override. */
		var forceIntro = /[?&]sa-intro=force/.test( window.location.search );
		var showIntro = isHomePage && ! prefersReduced && ( forceIntro || ( ! introSeen && ! navigator.webdriver ) );

		var introEl = null;
		var heroReveal = null;
		var firstRun = true;

		if ( showIntro ) {
			try {
				window.sessionStorage.setItem( 'sa-intro', '1' );
			} catch ( e ) {}

			introEl = document.createElement( 'div' );
			introEl.className = 'sa-intro';
			introEl.setAttribute( 'aria-hidden', 'true' );
			var planParts = [
				'<svg class="sa-intro__wire" viewBox="-399.4 -379 939.5 702.9" fill="none" preserveAspectRatio="xMidYMid meet" aria-hidden="true">',
				'<g class="sa-plan-dims">',
				'<line x1="-383.4" y1="105.2" x2="310.7" y2="228" pathLength="1"/>',
				'<line x1="-248.7" y1="90.5" x2="-383.4" y2="105.2" pathLength="1"/>',
				'<line x1="350.2" y1="160.3" x2="310.7" y2="228" pathLength="1"/>',
				'<line x1="-280" y1="93.9" x2="342.4" y2="173.8" pathLength="1"/>',
				'<line x1="-314.4" y1="97.7" x2="332.9" y2="190" pathLength="1"/>',
				'<line x1="-352.3" y1="101.8" x2="321.3" y2="209.9" pathLength="1"/>',
				'<line x1="-209.3" y1="103" x2="-244.1" y2="107.7" pathLength="1"/>',
				'<line x1="-161.9" y1="119.4" x2="-200.6" y2="126.1" pathLength="1"/>',
				'<line x1="-23.4" y1="126.9" x2="-55.4" y2="134.6" pathLength="1"/>',
				'<line x1="-317.1" y1="107.5" x2="-348.8" y2="111.3" pathLength="1"/>',
				'<line x1="-122.4" y1="138.7" x2="-154.4" y2="145.7" pathLength="1"/>',
				'<line x1="-313.2" y1="138.5" x2="-153.1" y2="172.6" pathLength="1"/>',
				'<line x1="-283.7" y1="133.6" x2="-313.2" y2="138.5" pathLength="1"/>',
				'<line x1="-123.8" y1="164.8" x2="-153.1" y2="172.6" pathLength="1"/>',
				'<line x1="-345.3" y1="155.4" x2="-185.8" y2="196.5" pathLength="1"/>',
				'<line x1="-313.3" y1="149.7" x2="-345.3" y2="155.4" pathLength="1"/>',
				'<line x1="-153.2" y1="187" x2="-185.8" y2="196.5" pathLength="1"/>',
				'<line x1="-94.8" y1="-192.1" x2="-94.6" y2="-240.7" pathLength="1"/>',
				'<line x1="282.8" y1="-291.6" x2="282" y2="-363" pathLength="1"/>',
				'<line x1="329.6" y1="-196.4" x2="329" y2="-240.5" pathLength="1"/>',
				'<line x1="-266.7" y1="-38.7" x2="-265.3" y2="-159.9" pathLength="1"/>',
				'<line x1="-94.8" y1="-192.1" x2="-140" y2="-180.2" pathLength="1"/>',
				'<line x1="282.8" y1="-291.6" x2="397.7" y2="-321.8" pathLength="1"/>',
				'<line x1="282.8" y1="-291.6" x2="264.8" y2="-328.3" pathLength="1"/>',
				'<line x1="-266.7" y1="-38.7" x2="-296.3" y2="-36.1" pathLength="1"/>',
				'<line x1="-139.8" y1="67.9" x2="524.2" y2="113.9" pathLength="1"/>',
				'</g>',
				'<g class="sa-plan-walls">',
				'<line x1="28.5" y1="91.9" x2="334" y2="117.1" pathLength="1"/>',
				'<line x1="334" y1="117.1" x2="300" y2="151.4" pathLength="1"/>',
				'<line x1="300" y1="151.4" x2="-66.8" y2="109.6" pathLength="1"/>',
				'<line x1="-66.8" y1="109.6" x2="28.5" y2="91.9" pathLength="1"/>',
				'<line x1="28.3" y1="-26.5" x2="331.8" y2="-40.7" pathLength="1"/>',
				'<line x1="331.8" y1="-40.7" x2="297.3" y2="-59.8" pathLength="1"/>',
				'<line x1="297.3" y1="-59.8" x2="-66.4" y2="-36.5" pathLength="1"/>',
				'<line x1="-66.4" y1="-36.5" x2="28.3" y2="-26.5" pathLength="1"/>',
				'<line x1="28.5" y1="91.9" x2="28.3" y2="-26.5" pathLength="1"/>',
				'<line x1="334" y1="117.1" x2="331.8" y2="-40.7" pathLength="1"/>',
				'<line x1="300" y1="151.4" x2="297.3" y2="-59.8" pathLength="1"/>',
				'<line x1="-66.8" y1="109.6" x2="-66.4" y2="-36.5" pathLength="1"/>',
				'<line x1="28.3" y1="-26.5" x2="331.8" y2="-40.7" pathLength="1"/>',
				'<line x1="331.8" y1="-40.7" x2="285.5" y2="-66.4" pathLength="1"/>',
				'<line x1="285.5" y1="-66.4" x2="-95.5" y2="-39.5" pathLength="1"/>',
				'<line x1="-95.5" y1="-39.5" x2="28.3" y2="-26.5" pathLength="1"/>',
				'<line x1="28.2" y1="-143.7" x2="329.6" y2="-196.4" pathLength="1"/>',
				'<line x1="329.6" y1="-196.4" x2="282.8" y2="-291.6" pathLength="1"/>',
				'<line x1="282.8" y1="-291.6" x2="-94.8" y2="-192.1" pathLength="1"/>',
				'<line x1="-94.8" y1="-192.1" x2="28.2" y2="-143.7" pathLength="1"/>',
				'<line x1="28.3" y1="-26.5" x2="28.2" y2="-143.7" pathLength="1"/>',
				'<line x1="331.8" y1="-40.7" x2="329.6" y2="-196.4" pathLength="1"/>',
				'<line x1="285.5" y1="-66.4" x2="282.8" y2="-291.6" pathLength="1"/>',
				'<line x1="-95.5" y1="-39.5" x2="-94.8" y2="-192.1" pathLength="1"/>',
				'<line x1="-132.1" y1="81.7" x2="14.4" y2="94.5" pathLength="1"/>',
				'<line x1="14.4" y1="94.5" x2="-112" y2="118" pathLength="1"/>',
				'<line x1="-112" y1="118" x2="-268.2" y2="97.5" pathLength="1"/>',
				'<line x1="-268.2" y1="97.5" x2="-132.1" y2="81.7" pathLength="1"/>',
				'<line x1="-131.5" y1="-28.1" x2="14.3" y2="-36.7" pathLength="1"/>',
				'<line x1="14.3" y1="-36.7" x2="-111.2" y2="-52.5" pathLength="1"/>',
				'<line x1="-111.2" y1="-52.5" x2="-266.7" y2="-38.7" pathLength="1"/>',
				'<line x1="-266.7" y1="-38.7" x2="-131.5" y2="-28.1" pathLength="1"/>',
				'<line x1="-132.1" y1="81.7" x2="-131.5" y2="-28.1" pathLength="1"/>',
				'<line x1="14.4" y1="94.5" x2="14.3" y2="-36.7" pathLength="1"/>',
				'<line x1="-112" y1="118" x2="-111.2" y2="-52.5" pathLength="1"/>',
				'<line x1="-268.2" y1="97.5" x2="-266.7" y2="-38.7" pathLength="1"/>',
				'<line x1="-94.9" y1="-182.3" x2="283" y2="-277.2" pathLength="1"/>',
				'<line x1="283" y1="-277.2" x2="329.8" y2="-186.5" pathLength="1"/>',
				'<line x1="-266.8" y1="-31.5" x2="-111.3" y2="-43.4" pathLength="1"/>',
				'<line x1="297.3" y1="-59.8" x2="331.8" y2="-40.7" pathLength="1"/>',
				'</g>',
				'<g class="sa-plan-windows">',
				'<line x1="-61.9" y1="-56.2" x2="30.2" y2="-64.3" pathLength="1"/>',
				'<line x1="30.2" y1="-64.3" x2="30.1" y2="-152.8" pathLength="1"/>',
				'<line x1="30.1" y1="-152.8" x2="-61.7" y2="-135.8" pathLength="1"/>',
				'<line x1="-61.7" y1="-135.8" x2="-61.9" y2="-56.2" pathLength="1"/>',
				'<line x1="75.5" y1="-68.2" x2="203.3" y2="-79.5" pathLength="1"/>',
				'<line x1="203.3" y1="-79.5" x2="202.4" y2="-184.6" pathLength="1"/>',
				'<line x1="202.4" y1="-184.6" x2="75.2" y2="-161.1" pathLength="1"/>',
				'<line x1="75.2" y1="-161.1" x2="75.5" y2="-68.2" pathLength="1"/>',
				'<line x1="-246.3" y1="62.6" x2="-171.9" y2="68" pathLength="1"/>',
				'<line x1="-171.9" y1="68" x2="-171.3" y2="-15.9" pathLength="1"/>',
				'<line x1="-171.3" y1="-15.9" x2="-245.6" y2="-12.5" pathLength="1"/>',
				'<line x1="-245.6" y1="-12.5" x2="-246.3" y2="62.6" pathLength="1"/>',
				'<line x1="330.2" y1="121" x2="327.9" y2="-42.9" pathLength="1"/>',
				'<line x1="306.4" y1="145" x2="303.8" y2="-56.3" pathLength="1"/>',
				'<line x1="327.9" y1="-42.9" x2="303.8" y2="-56.3" pathLength="1"/>',
				'</g>',
				'<g class="sa-plan-doors">',
				'<line x1="-33.9" y1="113.4" x2="20.8" y2="119.6" pathLength="1"/>',
				'<line x1="20.8" y1="119.6" x2="20.7" y2="-16.2" pathLength="1"/>',
				'<line x1="20.7" y1="-16.2" x2="-33.7" y2="-14.3" pathLength="1"/>',
				'<line x1="-33.7" y1="-14.3" x2="-33.9" y2="113.4" pathLength="1"/>',
				'<line x1="12.2" y1="55.4" x2="12.2" y2="35.4" pathLength="1"/>',
				'</g>',
				'<g class="sa-plan-furniture">',
				'<line x1="-49.8" y1="111.5" x2="-49.5" y2="-37.5" pathLength="1"/>',
				'<line x1="48.8" y1="122.8" x2="48.5" y2="-43.8" pathLength="1"/>',
				'<line x1="83" y1="126.7" x2="82.4" y2="-46" pathLength="1"/>',
				'<line x1="119.8" y1="130.9" x2="118.9" y2="-48.4" pathLength="1"/>',
				'<line x1="159.5" y1="135.4" x2="158.3" y2="-50.9" pathLength="1"/>',
				'<line x1="202.5" y1="140.3" x2="200.9" y2="-53.6" pathLength="1"/>',
				'<line x1="249.2" y1="145.6" x2="247" y2="-56.6" pathLength="1"/>',
				'<line x1="20.7" y1="-16.2" x2="297.8" y2="-26.1" pathLength="1"/>',
				'<line x1="-66.4" y1="-13.1" x2="-33.7" y2="-14.3" pathLength="1"/>',
				'<line x1="323.3" y1="128" x2="320.9" y2="-46.7" pathLength="1"/>',
				'<line x1="315.4" y1="135.9" x2="313" y2="-51.2" pathLength="1"/>',
				'<line x1="328.3" y1="-16.7" x2="304.2" y2="-24.1" pathLength="1"/>',
				'<line x1="-95.1" y1="-136.7" x2="283.8" y2="-210" pathLength="1"/>',
				'<line x1="283.8" y1="-210" x2="330.4" y2="-139.9" pathLength="1"/>',
				'<line x1="-95" y1="-141.5" x2="283.7" y2="-217.1" pathLength="1"/>',
				'<line x1="283.7" y1="-217.1" x2="330.4" y2="-144.8" pathLength="1"/>',
				'<line x1="-95" y1="-146.3" x2="283.6" y2="-224.2" pathLength="1"/>',
				'<line x1="283.6" y1="-224.2" x2="330.3" y2="-149.7" pathLength="1"/>',
				'<line x1="-95" y1="-151.1" x2="283.6" y2="-231.2" pathLength="1"/>',
				'<line x1="283.6" y1="-231.2" x2="330.2" y2="-154.6" pathLength="1"/>',
				'<line x1="-95" y1="-155.9" x2="283.5" y2="-238.2" pathLength="1"/>',
				'<line x1="283.5" y1="-238.2" x2="330.2" y2="-159.4" pathLength="1"/>',
				'<line x1="-95" y1="-160.7" x2="283.4" y2="-245.3" pathLength="1"/>',
				'<line x1="283.4" y1="-245.3" x2="330.1" y2="-164.3" pathLength="1"/>',
				'<line x1="-94.9" y1="-165.4" x2="283.3" y2="-252.3" pathLength="1"/>',
				'<line x1="283.3" y1="-252.3" x2="330" y2="-169.2" pathLength="1"/>',
				'<line x1="-94.9" y1="-170.2" x2="283.2" y2="-259.3" pathLength="1"/>',
				'<line x1="283.2" y1="-259.3" x2="330" y2="-174.1" pathLength="1"/>',
				'<line x1="-94.9" y1="-175" x2="283.1" y2="-266.4" pathLength="1"/>',
				'<line x1="283.1" y1="-266.4" x2="329.9" y2="-178.9" pathLength="1"/>',
				'<line x1="-94.9" y1="-179.7" x2="283" y2="-273.4" pathLength="1"/>',
				'<line x1="283" y1="-273.4" x2="329.8" y2="-183.8" pathLength="1"/>',
				'<line x1="-94.9" y1="-184.5" x2="283" y2="-280.4" pathLength="1"/>',
				'<line x1="283" y1="-280.4" x2="329.8" y2="-188.7" pathLength="1"/>',
				'<line x1="-95.4" y1="-58.7" x2="-61.9" y2="-61.9" pathLength="1"/>',
				'<line x1="30.2" y1="-70.6" x2="75.5" y2="-74.9" pathLength="1"/>',
				'<line x1="203.3" y1="-87" x2="285.2" y2="-94.8" pathLength="1"/>',
				'<line x1="-95.3" y1="-75.1" x2="-61.9" y2="-79" pathLength="1"/>',
				'<line x1="30.2" y1="-89.6" x2="75.4" y2="-94.8" pathLength="1"/>',
				'<line x1="203.1" y1="-109.6" x2="284.9" y2="-119.1" pathLength="1"/>',
				'<line x1="-95.2" y1="-91.5" x2="-61.8" y2="-96.1" pathLength="1"/>',
				'<line x1="30.2" y1="-108.6" x2="75.3" y2="-114.8" pathLength="1"/>',
				'<line x1="202.9" y1="-132.1" x2="284.6" y2="-143.3" pathLength="1"/>',
				'<line x1="-95.2" y1="-107.9" x2="-61.8" y2="-113.1" pathLength="1"/>',
				'<line x1="30.1" y1="-127.6" x2="75.3" y2="-134.6" pathLength="1"/>',
				'<line x1="202.7" y1="-154.6" x2="284.3" y2="-167.5" pathLength="1"/>',
				'<line x1="-95.1" y1="-124.2" x2="-61.7" y2="-130.2" pathLength="1"/>',
				'<line x1="30.1" y1="-146.5" x2="75.2" y2="-154.5" pathLength="1"/>',
				'<line x1="202.5" y1="-177.1" x2="284" y2="-191.6" pathLength="1"/>',
				'<line x1="-18.3" y1="-60" x2="-18.2" y2="-143.9" pathLength="1"/>',
				'<line x1="135.4" y1="-73.5" x2="134.9" y2="-172.1" pathLength="1"/>',
				'<line x1="-211.2" y1="65.1" x2="-210.5" y2="-14.1" pathLength="1"/>',
				'<line x1="-268.1" y1="83.8" x2="-112" y2="100.9" pathLength="1"/>',
				'<line x1="-267.9" y1="70.1" x2="-111.9" y2="83.7" pathLength="1"/>',
				'<line x1="-266.9" y1="-25.1" x2="-111.3" y2="-35.5" pathLength="1"/>',
				'<line x1="-267.8" y1="56.5" x2="-246.3" y2="57.9" pathLength="1"/>',
				'<line x1="-171.9" y1="62.7" x2="-111.8" y2="66.6" pathLength="1"/>',
				'<line x1="-267.6" y1="42.8" x2="-246.2" y2="43.8" pathLength="1"/>',
				'<line x1="-171.7" y1="47" x2="-111.7" y2="49.5" pathLength="1"/>',
				'<line x1="-267.5" y1="29.2" x2="-246" y2="29.7" pathLength="1"/>',
				'<line x1="-171.6" y1="31.2" x2="-111.6" y2="32.5" pathLength="1"/>',
				'<line x1="-267.3" y1="15.6" x2="-245.9" y2="15.6" pathLength="1"/>',
				'<line x1="-171.5" y1="15.5" x2="-111.6" y2="15.4" pathLength="1"/>',
				'<line x1="-267.2" y1="2" x2="-245.7" y2="1.5" pathLength="1"/>',
				'<line x1="-171.4" y1="-0.2" x2="-111.5" y2="-1.6" pathLength="1"/>',
				'<line x1="-267" y1="-11.6" x2="-245.6" y2="-12.5" pathLength="1"/>',
				'<line x1="-171.3" y1="-15.9" x2="-111.4" y2="-18.6" pathLength="1"/>',
				'<line x1="-147.1" y1="113.4" x2="-118.1" y2="117.2" pathLength="1"/>',
				'<line x1="-118.1" y1="117.2" x2="-117.5" y2="-7.1" pathLength="1"/>',
				'<line x1="-117.5" y1="-7.1" x2="-146.3" y2="-6.2" pathLength="1"/>',
				'<line x1="-146.3" y1="-6.2" x2="-147.1" y2="113.4" pathLength="1"/>',
				'<line x1="-266.3" y1="-77" x2="-111" y2="-100.3" pathLength="1"/>',
				'<line x1="-266.7" y1="-38.7" x2="-266.3" y2="-77" pathLength="1"/>',
				'<line x1="-252.6" y1="-39.9" x2="-252.2" y2="-79.1" pathLength="1"/>',
				'<line x1="-237.8" y1="-41.2" x2="-237.4" y2="-81.3" pathLength="1"/>',
				'<line x1="-222.3" y1="-42.6" x2="-221.9" y2="-83.7" pathLength="1"/>',
				'<line x1="-206.1" y1="-44.1" x2="-205.7" y2="-86.1" pathLength="1"/>',
				'<line x1="-189" y1="-45.6" x2="-188.7" y2="-88.7" pathLength="1"/>',
				'<line x1="-171.1" y1="-47.2" x2="-170.7" y2="-91.4" pathLength="1"/>',
				'<line x1="-152.2" y1="-48.8" x2="-151.9" y2="-94.2" pathLength="1"/>',
				'<line x1="-132.3" y1="-50.6" x2="-132" y2="-97.2" pathLength="1"/>',
				'<line x1="-111.2" y1="-52.5" x2="-111" y2="-100.3" pathLength="1"/>',
				'<line x1="-266.3" y1="-77" x2="-148.2" y2="-61.3" pathLength="1"/>',
				'<line x1="-178.8" y1="-31.8" x2="-178.6" y2="-65.3" pathLength="1"/>',
				'<line x1="-205.6" y1="-33.9" x2="-205.3" y2="-68.9" pathLength="1"/>',
				'<line x1="-234.7" y1="-36.2" x2="-234.4" y2="-72.7" pathLength="1"/>',
				'<line x1="-72.3" y1="115" x2="-71.8" y2="-39.5" pathLength="1"/>',
				'<line x1="49.7" y1="129.8" x2="49.4" y2="-47.8" pathLength="1"/>',
				'<line x1="40.3" y1="133.7" x2="313" y2="168.3" pathLength="1"/>',
				'<line x1="313" y1="168.3" x2="284" y2="204.7" pathLength="1"/>',
				'<line x1="284" y1="204.7" x2="-28.9" y2="154.3" pathLength="1"/>',
				'<line x1="-28.9" y1="154.3" x2="40.3" y2="133.7" pathLength="1"/>',
				'<line x1="44.4" y1="136.9" x2="293.2" y2="169.2" pathLength="1"/>',
				'<line x1="293.2" y1="169.2" x2="267.7" y2="196.9" pathLength="1"/>',
				'<line x1="267.7" y1="196.9" x2="-9.2" y2="153.5" pathLength="1"/>',
				'<line x1="-9.2" y1="153.5" x2="44.4" y2="136.9" pathLength="1"/>',
				'<line x1="-235.1" y1="106.5" x2="-178.9" y2="114.3" pathLength="1"/>',
				'<line x1="-178.9" y1="114.3" x2="-206.8" y2="118.7" pathLength="1"/>',
				'<line x1="-206.8" y1="118.7" x2="-263" y2="110.2" pathLength="1"/>',
				'<line x1="-263" y1="110.2" x2="-235.1" y2="106.5" pathLength="1"/>',
				'<line x1="-234.8" y1="83.7" x2="-178.7" y2="89.5" pathLength="1"/>',
				'<line x1="-178.7" y1="89.5" x2="-206.6" y2="92.8" pathLength="1"/>',
				'<line x1="-206.6" y1="92.8" x2="-262.7" y2="86.5" pathLength="1"/>',
				'<line x1="-262.7" y1="86.5" x2="-234.8" y2="83.7" pathLength="1"/>',
				'<line x1="-235.1" y1="106.5" x2="-234.8" y2="83.7" pathLength="1"/>',
				'<line x1="-178.9" y1="114.3" x2="-178.7" y2="89.5" pathLength="1"/>',
				'<line x1="-206.8" y1="118.7" x2="-206.6" y2="92.8" pathLength="1"/>',
				'<line x1="-263" y1="110.2" x2="-262.7" y2="86.5" pathLength="1"/>',
				'</g>',
				'<g class="sa-plan-labels">',
				'<text x="57.5" y="-261.2" text-anchor="middle">12 400</text>',
				'<text x="-203.4" y="-113.6" text-anchor="middle">9 600</text>',
				'<text x="374.4" y="-69.7" text-anchor="middle">6 800</text>',
				'<text x="140" y="299.9" text-anchor="middle">М 1:100</text>',
				'</g>',
				'</svg>'
			];
			introEl.innerHTML =
				planParts.join( '' ) +
				'<span class="sa-intro__flash" aria-hidden="true"></span>' +
				'<div class="sa-intro__titleblock">' +
				'<span class="sa-intro__tb-mask"><span class="sa-intro__tb sa-intro__tb--name">Дизайн интерьера</span></span>' +
				'<span class="sa-intro__tb-mask"><span class="sa-intro__tb sa-intro__tb--sub">Главная · Лист 01</span></span>' +
				'</div>';
			document.body.appendChild( introEl );
			root.classList.add( 'sa-intro-active' );
		}

		var closeIntro = function () {
			if ( introEl && introEl.parentNode ) {
				introEl.parentNode.removeChild( introEl );
				introEl = null;
			}
			root.classList.remove( 'sa-intro-active' );
		};

var runIntro = function ( onReveal ) {
			var walls = qsa( '.sa-plan-walls > *', introEl );
			var windowsG = qsa( '.sa-plan-windows > *', introEl );
			var doors = qsa( '.sa-plan-doors > *', introEl );
			var furniture = qsa( '.sa-plan-furniture > *', introEl );
			var dims = qsa( '.sa-plan-dims > *', introEl );
			var labels = qsa( '.sa-plan-labels > *', introEl );
			var tbLines = qsa( '.sa-intro__tb', introEl );
			var wire = introEl.querySelector( '.sa-intro__wire' );
			var revealed = false;
			var reveal = function () {
				if ( revealed ) { return; }
				revealed = true;
				if ( typeof onReveal === 'function' ) { onReveal(); }
			};
		
			var itl = gsap.timeline( { onComplete: closeIntro } );
		
			/* The apartment plan drafts itself in: dimensions, walls, windows,
			 * doors, then the furniture — like an architect drawing the layout. */
			itl.fromTo( dims, { strokeDashoffset: 1 }, { strokeDashoffset: 0, duration: 0.5, stagger: { amount: 0.9 }, ease: 'power1.inOut' }, 0.05 );
			itl.fromTo( walls, { strokeDashoffset: 1 }, { strokeDashoffset: 0, duration: 0.7, stagger: { amount: 0.85 }, ease: 'power1.inOut' }, 0 );
			itl.fromTo( windowsG, { strokeDashoffset: 1 }, { strokeDashoffset: 0, duration: 0.45, stagger: { amount: 0.35 }, ease: 'power1.inOut' }, 0.75 );
			itl.fromTo( doors, { strokeDashoffset: 1 }, { strokeDashoffset: 0, duration: 0.4, stagger: { amount: 0.25 }, ease: 'power1.inOut' }, 1.0 );
			itl.fromTo( furniture, { strokeDashoffset: 1 }, { strokeDashoffset: 0, duration: 0.5, stagger: { amount: 1.15 }, ease: 'power1.inOut' }, 0.55 );
			itl.fromTo( labels, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.4, stagger: 0.05 }, 1.55 );
			itl.fromTo( tbLines, { yPercent: 120 }, { yPercent: 0, duration: 0.7, stagger: 0.08, ease: 'power4.out' }, 1.5 );

			/* Camera: a slow push toward the villa while it drafts itself,
			 * then an accelerating dive through the entrance door as the site
			 * reveals. The viewBox itself is tweened, and non-scaling strokes
			 * keep every line hairline-thin during the flight. */
			if ( wire && wire.getAttribute( 'viewBox' ) ) {
				var vb0 = wire.getAttribute( 'viewBox' ).split( /\s+/ ).map( parseFloat );
				var cam = { x: vb0[ 0 ], y: vb0[ 1 ], w: vb0[ 2 ], h: vb0[ 3 ] };
				var applyCam = function () {
					wire.setAttribute( 'viewBox', cam.x + ' ' + cam.y + ' ' + cam.w + ' ' + cam.h );
				};
				var target = { x: vb0[ 0 ] + vb0[ 2 ] / 2, y: vb0[ 1 ] + vb0[ 3 ] / 2 };
				var doorG = wire.querySelector( '.sa-plan-doors' );
				if ( doorG && doorG.getBBox ) {
					try {
						var bb = doorG.getBBox();
						if ( bb && bb.width ) {
							target = { x: bb.x + bb.width / 2, y: bb.y + bb.height * 0.42 };
						}
					} catch ( e ) {}
				}
				var cx0 = vb0[ 0 ] + vb0[ 2 ] / 2;
				var cy0 = vb0[ 1 ] + vb0[ 3 ] / 2;
				/* 1) slow push while the villa drafts itself */
				var w1 = vb0[ 2 ] * 0.82;
				var h1 = vb0[ 3 ] * 0.82;
				itl.to( cam, {
					x: cx0 + ( target.x - cx0 ) * 0.2 - w1 / 2,
					y: cy0 + ( target.y - cy0 ) * 0.2 - h1 / 2,
					w: w1,
					h: h1,
					duration: 2.15,
					ease: 'sine.inOut',
					onUpdate: applyCam,
				}, 0 );
				/* 2) sharp whip toward the entrance */
				var w2 = vb0[ 2 ] * 0.5;
				var h2 = vb0[ 3 ] * 0.5;
				itl.to( cam, {
					x: cx0 + ( target.x - cx0 ) * 0.6 - w2 / 2,
					y: cy0 + ( target.y - cy0 ) * 0.6 - h2 / 2,
					w: w2,
					h: h2,
					duration: 0.3,
					ease: 'power3.in',
					onUpdate: applyCam,
				}, 2.15 );
				/* 3) violent dive straight through the door */
				var w3 = vb0[ 2 ] / 16;
				var h3 = vb0[ 3 ] / 16;
				itl.to( cam, {
					x: target.x - w3 / 2,
					y: target.y - h3 / 2,
					w: w3,
					h: h3,
					duration: 0.5,
					ease: 'expo.in',
					onUpdate: applyCam,
				}, 2.45 );
			}

			/* Threshold flash: a warm pulse of light from the doorway right as
			 * the camera crosses it. */
			var flash = introEl.querySelector( '.sa-intro__flash' );

			if ( flash ) {
				itl.fromTo( flash, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.14, ease: 'power3.in' }, 2.6 );
			}

			/* Impact jolt: the blueprint (and, half as hard, the arriving
			 * hero) shudders for a few frames at the moment of entry. */
			itl.to( introEl, {
				keyframes: [
					{ x: -7, y: 4, duration: 0.05 },
					{ x: 5, y: -3, duration: 0.05 },
					{ x: 0, y: 0, duration: 0.06 },
				],
				ease: 'none',
			}, 2.78 );

			/* Никогда не трогаем scroll_video-хиро: любой transform на секции
			 * ломает position:fixed у пина внутри неё. */
			var heroSection = document.querySelector( '.hero.page-home:not(.hero--video-entry)' ) || document.querySelector( '.hero:not(.hero--video-entry)' );

			if ( heroSection ) {
				/* Match-cut: the flight does not stop at the door — the real
				 * first screen arrives slightly enlarged and settles, so the
				 * camera "brakes" already inside the interior. */
				itl.fromTo(
					heroSection,
					{ scale: 1.07, transformOrigin: '50% 34%' },
					{ scale: 1, duration: 1.25, ease: 'expo.out', clearProps: 'transform,transformOrigin', immediateRender: false },
					2.4
				);
				itl.to( heroSection, {
					keyframes: [
						{ x: -4, y: 2, duration: 0.05 },
						{ x: 3, y: -2, duration: 0.05 },
						{ x: 0, y: 0, duration: 0.06 },
					],
					ease: 'none',
				}, 2.8 );
			}

			/* The blueprint dissolves as the real first screen materialises. */
			itl.add( reveal, 2.4 );
			itl.to( introEl, { autoAlpha: 0, duration: 0.55, ease: 'power2.in' }, 2.45 );
		
			/* Safety: if the tab is hidden/throttled and the rAF-driven
			 * timeline stalls, force the whole intro closed — never leave
			 * the page under the overlay. */
			setTimeout( function () {
				reveal();
				closeIntro();
				root.classList.remove( 'sa-intro-active' );
			}, 5200 );
		};

		var introFinished = false;

		var startOpening = function () {
			var play = function () {
				introFinished = true;
				if ( heroReveal ) {
					heroReveal.play( 0 );
				}
			};

			if ( showIntro && introEl ) {
				runIntro( play );
			} else {
				play();
			}
		};

		/* ------------------------------------------------------------------
		 * Responsive + reduced-motion strategy.
		 * ---------------------------------------------------------------- */
		var mm = gsap.matchMedia();

		mm.add(
			{
				isDesktop: '(min-width: 992px)',
				isTablet: '(min-width: 768px) and (max-width: 991px)',
				isMobile: '(max-width: 767px)',
				reduceMotion: '(prefers-reduced-motion: reduce)',
			},
			function ( context ) {
				var c = context.conditions;

				if ( c.reduceMotion ) {
					closeIntro();
					restoreAll();
					return;
				}

				root.classList.add( 'sa-ready' );

				/* Listeners registered this run; removed when the breakpoint flips. */
				var cleanups = [];

				var isDesktop = c.isDesktop;
				var isMobile = c.isMobile;
				/* Mobile: shorter travel, faster pace, no depth effects. */
				var DIST = isDesktop ? 1 : isMobile ? 0.5 : 0.72;
				var PACE = isDesktop ? 1 : 0.82;

				gsap.defaults( { ease: 'power3.out', duration: 0.8 * PACE, overwrite: 'auto' } );

				/* --------------------------------------------------------------
				 * HERO — «портрет в мастерской».
				 * Entrance: the portrait rises out of the floor line first, the
				 * headline is set line-by-line like a caption, the service cards
				 * slide in from the right edge as cabinet panels, the reviews
				 * badge lands last. After the entrance the photo and the cards
				 * separate in depth while scrolling away.
				 * ------------------------------------------------------------ */
				safeSection( function () {
					var hero = document.querySelector( '.hero.page-home' );

					if ( ! hero ) {
						return;
					}

					var photo = hero.querySelector( '.hero__designer' );
					var photoImg = hero.querySelector( '.hero__designer-img' );
					var title = hero.querySelector( '.hero__title' );
					var text = hero.querySelector( '.hero__text' );
					var features = qsa( '.hero__features-item', hero );
					var button = hero.querySelector( '.hero__button' );
					var cards = qsa( '.hero__card', hero );
					var cardsPanel = hero.querySelector( '.hero__cards-panel' );
					var reviews = hero.querySelector( '.hero__reviews' );

					/* Paused: the intro curtain (or the immediate fallback) plays it. */
					var tl = gsap.timeline( { paused: true, defaults: { ease: 'expo.out' } } );

					if ( photo ) {
						mark( photo );
						tl.fromTo(
							photo,
							{ clipPath: CLIP_FROM.bottom, webkitClipPath: CLIP_FROM.bottom },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', duration: 1.35 * PACE },
							0
						);

						if ( photoImg ) {
							mark( photoImg );
							/* Focus-pull: the portrait settles from a blurred, scaled push. */
							tl.fromTo(
								photoImg,
								{ scale: 1.16, yPercent: 8, filter: isDesktop ? 'blur(12px)' : 'blur(0px)' },
								{
									scale: 1,
									yPercent: 0,
									filter: 'blur(0px)',
									duration: 1.8 * PACE,
									ease: 'expo.out',
									clearProps: 'filter',
								},
								0
							);
						}
					}

					headingIn( tl, title, 0.25 * PACE, { duration: 1.15 * PACE } );

					if ( text ) {
						mark( text );
						tl.fromTo(
							text,
							{ clipPath: CLIP_FROM.left, webkitClipPath: CLIP_FROM.left, x: -18 * DIST },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', x: 0, duration: 0.9 * PACE },
							0.62 * PACE
						);
					}

					if ( features.length ) {
						mark( features );
						tl.fromTo(
							features,
							{ x: -22 * DIST, autoAlpha: 0 },
							{ x: 0, autoAlpha: 1, duration: 0.6 * PACE, stagger: 0.07, ease: 'power3.out' },
							0.85 * PACE
						);
					}

					if ( button ) {
						mark( button );
						tl.fromTo(
							button,
							{ y: 22 * DIST, autoAlpha: 0 },
							{ y: 0, autoAlpha: 1, duration: 0.7 * PACE, ease: 'power3.out' },
							1.05 * PACE
						);
					}

					if ( cards.length ) {
						mark( cards );
						tl.fromTo(
							cards,
							{ clipPath: CLIP_FROM.right, webkitClipPath: CLIP_FROM.right, x: 36 * DIST },
							{
								clipPath: 'inset(0% 0% 0% 0%)',
								webkitClipPath: 'inset(0% 0% 0% 0%)',
								x: 0,
								duration: 1.1 * PACE,
								stagger: 0.16,
							},
							0.45 * PACE
						);
					}

					if ( reviews ) {
						mark( reviews );
						tl.fromTo(
							reviews,
							{ scale: 0.92, autoAlpha: 0 },
							{ scale: 1, autoAlpha: 1, duration: 0.65 * PACE, ease: 'back.out(1.4)' },
							1.25 * PACE
						);
					}

					heroReveal = tl;

					/* Play immediately whenever the intro will NOT drive it:
					 * breakpoint rebuilds, intro already finished, or no intro
					 * scheduled at all (race-proof — never leave the headline
					 * parked inside its mask). */
					if ( ! firstRun || introFinished || ! showIntro ) {
						tl.play( 0 );
					}

					/* Scroll-linked depth after the entrance (desktop only). */
					if ( isDesktop && photo ) {
						gsap.to( photo, {
							yPercent: 7,
							ease: 'none',
							scrollTrigger: {
								trigger: hero,
								start: 'top top',
								end: 'bottom top',
								scrub: 0.6,
							},
						} );

						if ( cardsPanel ) {
							mark( cardsPanel );
							/* yPercent so it composes with mouse parallax (which uses y). */
							gsap.to( cardsPanel, {
								yPercent: -8,
								ease: 'none',
								scrollTrigger: {
									trigger: hero,
									start: 'top top',
									end: 'bottom top',
									scrub: 0.6,
								},
							} );
						}
					}

					/* --------------------------------------------------------------
					 * Idle mouse parallax — the portrait and the cards drift on
					 * opposite depth planes, giving the hero a subtle diorama feel.
					 * Pointer devices only; composes with the scroll depth above.
					 * ------------------------------------------------------------ */
					if ( isDesktop && window.matchMedia( '(pointer: fine)' ).matches ) {
						var pxTo = photo ? gsap.quickTo( photo, 'x', { duration: 0.7, ease: 'power3' } ) : null;
						var pyTo = photo ? gsap.quickTo( photo, 'y', { duration: 0.7, ease: 'power3' } ) : null;
						var cxTo = cardsPanel ? gsap.quickTo( cardsPanel, 'x', { duration: 0.9, ease: 'power3' } ) : null;
						var cyTo = cardsPanel ? gsap.quickTo( cardsPanel, 'y', { duration: 0.9, ease: 'power3' } ) : null;

						if ( photo ) {
							mark( photo );
						}

						var onHeroMove = function ( event ) {
							var rect = hero.getBoundingClientRect();
							var nx = ( event.clientX - rect.left ) / rect.width - 0.5;
							var ny = ( event.clientY - rect.top ) / rect.height - 0.5;

							if ( pxTo ) {
								pxTo( nx * -14 );
							}
							if ( pyTo ) {
								pyTo( ny * -10 );
							}
							if ( cxTo ) {
								cxTo( nx * 24 );
							}
							if ( cyTo ) {
								cyTo( ny * 18 );
							}
						};

						hero.addEventListener( 'mousemove', onHeroMove );
						cleanups.push( function () {
							hero.removeEventListener( 'mousemove', onHeroMove );
						} );
					}
				} );

				/* --------------------------------------------------------------
				 * BENEFITS — «01–04»: the numbered plan. Numbers arrive first,
				 * then their captions, in a wave that follows the 2-col grid.
				 * ------------------------------------------------------------ */
				eachSection( '.benefits', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.benefits__title' ), 0 );

					var intro = section.querySelector( '.benefits__text' );

					if ( intro ) {
						mark( intro );
						tl.fromTo( intro, { y: 16 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6 * PACE }, 0.35 );
					}

					qsa( '.benefits__item', section ).forEach( function ( item, index ) {
						var number = item.querySelector( '.benefits__number' );
						var itemTitle = item.querySelector( '.benefits__item-title' );
						var itemText = item.querySelector( '.benefits__item-text' );
						var at = 0.25 + index * 0.13;

						if ( number ) {
							mark( number );
							tl.fromTo(
								number,
								{ x: -14 * DIST, autoAlpha: 0 },
								{ x: 0, autoAlpha: 1, duration: 0.45 * PACE },
								at
							);
						}

						if ( itemTitle ) {
							mark( itemTitle );
							tl.fromTo(
								itemTitle,
								{ y: 18 * DIST, autoAlpha: 0 },
								{ y: 0, autoAlpha: 1, duration: 0.62 * PACE },
								at + 0.1
							);
						}

						if ( itemText ) {
							mark( itemText );
							tl.fromTo(
								itemText,
								{ autoAlpha: 0 },
								{ autoAlpha: 1, duration: 0.55 * PACE },
								at + 0.22
							);
						}
					} );
				} );

				/* --------------------------------------------------------------
				 * CARDS-GRID («Что входит в дизайн-проект») — three rooms open
				 * toward the center: left card wipes from the left, middle from
				 * the floor, right from the right.
				 * ------------------------------------------------------------ */
				safeSection( function () {
					qsa( '.cards-grid' ).forEach( function ( section ) {
						var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

						headingIn( tl, section.querySelector( '.cards-grid__title' ), 0 );

						var directions = [ 'left', 'bottom', 'right' ];

						qsa( '.cards-grid__item', section ).forEach( function ( card, index ) {
							var at = 0.3 + ( index % 3 ) * 0.18;

							panelIn( tl, card, at, {
								from: directions[ index % 3 ],
								img: card.querySelector( '.cards-grid__img' ),
								duration: 1.05 * PACE,
							} );

							var content = card.querySelector( '.cards-grid__content' );

							if ( content ) {
								mark( content );
								tl.fromTo(
									content,
									{ y: 20 * DIST, autoAlpha: 0 },
									{ y: 0, autoAlpha: 1, duration: 0.7 * PACE },
									at + 0.3
								);
							}
						} );
					} );
				} );

				/* --------------------------------------------------------------
				 * OBJECTS (portfolio) — editorial gallery. The dark frame arrives,
				 * the interior opens inside it from the floor, then the caption.
				 * Middle column drifts slower on desktop: the staggered grid gets
				 * real depth.
				 * ------------------------------------------------------------ */
				eachSection( '.objects', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.objects__title' ), 0 );

					var revealCard = function ( card, at, timeline ) {
						var image = card.querySelector( '.objects__image' );
						var img = card.querySelector( '.objects__img' );
						var content = card.querySelector( '.objects__content' );

						card.dataset.saShown = 'true';
						card.classList.add( 'sa-enable-object-parallax' );
						mark( card );
						timeline.fromTo(
							card,
							{ autoAlpha: 0 },
							{ autoAlpha: 1, duration: 0.8 * PACE, ease: 'power3.out', clearProps: 'transform' },
							at
						);

						if ( image ) {
							panelIn( timeline, image, at + 0.12, {
								from: 'bottom',
								img: img,
								duration: 1.1 * PACE,
								scaleFrom: 1.1,
							} );
						}

						if ( content ) {
							mark( content );
							timeline.fromTo(
								content,
								{ autoAlpha: 0 },
								{ autoAlpha: 1, duration: 0.65 * PACE },
								at + 0.42
							);
						}
					};

					var cards = qsa( '.objects__item:not([hidden])', section );

					cards.forEach( function ( card, index ) {
						var col = index % 3;
						var row = Math.floor( index / 3 );

						revealCard( card, 0.3 + col * 0.14 + row * 0.22, tl );
					} );

					/* «Загрузить ещё»: newly shown cards get the same reveal. */
					var loadMore = section.querySelector( '[data-objects-load-more]' );

					if ( loadMore ) {
						loadMore.addEventListener( 'click', function () {
							window.requestAnimationFrame( function () {
								var fresh = qsa( '.objects__item:not([hidden])', section ).filter( function ( card ) {
									return ! card.dataset.saShown;
								} );

								if ( fresh.length ) {
									var freshTl = gsap.timeline();

									fresh.forEach( function ( card, index ) {
										revealCard( card, index * 0.14, freshTl );
									} );
								}

								ScrollTrigger.refresh();
							} );
						} );
					}
				} );

				/* --------------------------------------------------------------
				 * BEFORE/AFTER — arrival reveal only.
				 * The compare divider is controlled by the native range input in
				 * interactions.js, so scrolling must not change the before/after state.
				 * ------------------------------------------------------------ */
				eachSection( '.before-after', function ( section ) {

					/* Arrival reveal (discrete, not scrubbed). */
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.before-after__title' ), 0 );

					var images = section.querySelector( '.before-after__images' );

					panelIn( tl, images, 0.3, { from: 'left', img: null, duration: 1.15 * PACE } );

					var divider = section.querySelector( '.before-after__divider' );

					if ( divider ) {
						mark( divider );
						tl.fromTo(
							divider,
							{ scaleY: 0, transformOrigin: 'center top' },
							{ scaleY: 1, duration: 0.7 * PACE, ease: 'power2.inOut' },
							0.85
						);
					}

					qsa( '.before-after__points--before .before-after__points-item', section ).forEach( function ( item, index ) {
						mark( item );
						tl.fromTo( item, { x: -16 * DIST, autoAlpha: 0 }, { x: 0, autoAlpha: 1, duration: 0.5 * PACE }, 0.5 + index * 0.06 );
					} );

					qsa( '.before-after__points--after .before-after__points-item', section ).forEach( function ( item, index ) {
						mark( item );
						tl.fromTo( item, { x: 16 * DIST, autoAlpha: 0 }, { x: 0, autoAlpha: 1, duration: 0.5 * PACE }, 0.5 + index * 0.06 );
					} );
				} );

				/* --------------------------------------------------------------
				 * PEOPLE — gallery portrait. The photo opens from the floor, the
				 * display-size name is set through its own mask, facts follow.
				 * ------------------------------------------------------------ */
				eachSection( '.people', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.people__title' ), 0 );

					var active = section.querySelector( '.people__item--active' ) || section.querySelector( '.people__item' );

					if ( active ) {
						panelIn( tl, active.querySelector( '.people__image' ), 0.3, {
							from: 'bottom',
							img: active.querySelector( '.people__img' ),
							duration: 1.2 * PACE,
						} );
						headingIn( tl, active.querySelector( '.people__name' ), 0.55, { duration: 1.0 * PACE } );

						var position = active.querySelector( '.people__position' );

						if ( position ) {
							mark( position );
							tl.fromTo( position, { autoAlpha: 0, x: -14 * DIST }, { autoAlpha: 1, x: 0, duration: 0.55 * PACE }, 0.75 );
						}

						var facts = qsa( '.people__metric, .people__text, .people__button', active );

						if ( facts.length ) {
							mark( facts );
							tl.fromTo(
								facts,
								{ y: 14 * DIST, autoAlpha: 0 },
								{ y: 0, autoAlpha: 1, duration: 0.55 * PACE, stagger: 0.07 },
								0.85
							);
						}
					}
				} );

				/* --------------------------------------------------------------
				 * STEPS — the drafting sequence 01–10. Each step: index mark,
				 * caption, and its rule line drawing left-to-right. The zigzag
				 * order of the layout dictates the wave.
				 * ------------------------------------------------------------ */
				eachSection( '.steps', function ( section ) {

					var items = qsa( '.steps__item', section );

					if ( items.length ) {
						root.classList.add( 'sa-steps-ready' );
					}

					var tl = gsap.timeline( { scrollTrigger: scene( section, 'top 72%' ) } );

					headingIn( tl, section.querySelector( '.steps__title' ), 0 );

					items.forEach( function ( item, index ) {
						var number = item.querySelector( '.steps__number' );
						var caption = item.querySelector( '.steps__item-title' );
						var heading = item.querySelector( '.numbered-section__item-heading' ) || item;
						var at = 0.25 + index * 0.09;

						if ( number ) {
							mark( number );
							tl.fromTo(
								number,
								{ scale: 0.4, autoAlpha: 0, transformOrigin: 'left center' },
								{ scale: 1, autoAlpha: 1, duration: 0.45 * PACE, ease: 'back.out(2)' },
								at
							);
						}

						if ( caption ) {
							mark( caption );
							tl.fromTo(
								caption,
								{ y: 12 * DIST, autoAlpha: 0 },
								{ y: 0, autoAlpha: 1, duration: 0.55 * PACE },
								at + 0.08
							);
						}

						mark( heading );
						tl.fromTo(
							heading,
							{ '--sa-rule': 0 },
							{ '--sa-rule': 1, duration: 0.7 * PACE, ease: 'power2.inOut' },
							at + 0.05
						);
					} );
				} );

				/* --------------------------------------------------------------
				 * TARIFFS — the intro panel slides open, then the three columns
				 * stand up with restrained perspective; the dark featured column
				 * lands with the most travel.
				 * ------------------------------------------------------------ */
				eachSection( '.tariffs', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					var content = section.querySelector( '.tariffs__content' );

					if ( content ) {
						mark( content );
						tl.fromTo(
							content,
							{ clipPath: CLIP_FROM.left, webkitClipPath: CLIP_FROM.left },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', duration: 1.0 * PACE, ease: 'expo.out' },
							0
						);
					}

					headingIn( tl, section.querySelector( '.tariffs__title' ), 0.15 );

					var cards = qsa( '.tariffs__item', section );

					if ( cards.length ) {
						mark( cards );

						if ( isDesktop ) {
							tl.fromTo(
								cards,
								{ rotationX: 5, y: 38, autoAlpha: 0, transformOrigin: 'center top' },
								{ rotationX: 0, y: 0, autoAlpha: 1, duration: 0.95 * PACE, stagger: 0.16, ease: 'power3.out' },
								0.35
							);
						} else {
							tl.fromTo(
								cards,
								{ y: 26 * DIST, autoAlpha: 0 },
								{ y: 0, autoAlpha: 1, duration: 0.7 * PACE, stagger: 0.12 },
								0.3
							);
						}
					}
				} );

				/* --------------------------------------------------------------
				 * REVIEWS — the client register: name list cascades in like an
				 * index, then the active review builds photo-first.
				 * ------------------------------------------------------------ */
				eachSection( '.reviews', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.reviews__title' ), 0 );

					var navItems = qsa( '.reviews__nav-item', section );

					if ( navItems.length ) {
						mark( navItems );
						tl.fromTo(
							navItems,
							{ x: 14 * DIST, autoAlpha: 0 },
							{ x: 0, autoAlpha: 1, duration: 0.45 * PACE, stagger: 0.045 },
							0.25
						);
					}

					var activeSlide =
						section.querySelector( '.reviews__slide--active' ) || section.querySelector( '.reviews__slide' );

					if ( activeSlide ) {
						panelIn( tl, activeSlide.querySelector( '.reviews__compare' ), 0.4, {
							from: 'left',
							img: null,
							duration: 1.05 * PACE,
						} );

						var content = activeSlide.querySelector( '.reviews__content' );

						if ( content ) {
							mark( content );
							tl.fromTo(
								content,
								{ x: 26 * DIST, autoAlpha: 0 },
								{ x: 0, autoAlpha: 1, duration: 0.75 * PACE },
								0.6
							);
						}
					}
				} );

				/* --------------------------------------------------------------
				 * RESPONSIBILITY — the commitments ledger: tab labels cascade,
				 * the case photo opens, the pledge text follows.
				 * ------------------------------------------------------------ */
				eachSection( '.responsibility', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.responsibility__title' ), 0 );

					var intro = section.querySelector( '.responsibility__intro' );

					if ( intro ) {
						mark( intro );
						tl.fromTo( intro, { autoAlpha: 0, y: 14 * DIST }, { autoAlpha: 1, y: 0, duration: 0.6 * PACE }, 0.3 );
					}

					var tabs = qsa( '.responsibility__tab', section );

					if ( tabs.length ) {
						mark( tabs );
						tl.fromTo(
							tabs,
							{ x: 16 * DIST, autoAlpha: 0 },
							{ x: 0, autoAlpha: 1, duration: 0.5 * PACE, stagger: 0.06 },
							0.3
						);
					}

					var activeSlide =
						section.querySelector( '.responsibility__slide--active' ) ||
						section.querySelector( '.responsibility__slide' );

					if ( activeSlide ) {
						panelIn( tl, activeSlide.querySelector( '.responsibility__image' ), 0.45, {
							from: 'left',
							img: activeSlide.querySelector( '.responsibility__img' ),
							duration: 1.1 * PACE,
						} );

						var slideContent = activeSlide.querySelector( '.responsibility__content' );

						if ( slideContent ) {
							mark( slideContent );
							tl.fromTo(
								slideContent,
								{ x: 24 * DIST, autoAlpha: 0 },
								{ x: 0, autoAlpha: 1, duration: 0.7 * PACE },
								0.65
							);
						}
					}
				} );

				/* --------------------------------------------------------------
				 * FAQ — deliberately quiet: questions surface with a soft rise.
				 * The answers/accordion behavior is not touched.
				 * ------------------------------------------------------------ */
				eachSection( '.faq', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section, 'top 80%' ) } );

					headingIn( tl, section.querySelector( '.faq__title' ), 0 );

					var items = qsa( '.faq__item', section );

					if ( items.length ) {
						mark( items );
						tl.fromTo(
							items,
							{ y: 12 * DIST, autoAlpha: 0 },
							{ y: 0, autoAlpha: 1, duration: 0.5 * PACE, stagger: 0.06 },
							0.25
						);
					}
				} );

				/* --------------------------------------------------------------
				 * CTA — the doors open: the full-bleed banner image splits from
				 * its centre seam, then the message and the form assemble on top.
				 *
				 * The centre-split clip runs on .cta__image (the 100vw background
				 * layer), NOT on .cta__wrapper — the wrapper is container-width
				 * and clipping it would crop the full-bleed image to that box.
				 * clearProps removes the clip afterwards so the image stays
				 * edge-to-edge and the static site keeps its full-bleed banner.
				 * ------------------------------------------------------------ */
				eachSection( '.cta', function ( section ) {

					var tl = gsap.timeline( { scrollTrigger: scene( section, 'top 74%' ) } );
					var image = section.querySelector( '.cta__image' );
					var imageEl = section.querySelector( '.cta__img' );

					if ( image ) {
						mark( image );
						tl.fromTo(
							image,
							{ clipPath: 'inset(0% 50% 0% 50%)', webkitClipPath: 'inset(0% 50% 0% 50%)' },
							{
								clipPath: 'inset(0% 0% 0% 0%)',
								webkitClipPath: 'inset(0% 0% 0% 0%)',
								duration: 1.15 * PACE,
								ease: 'expo.inOut',
								clearProps: 'clipPath',
							},
							0
						);

						if ( imageEl && isDesktop ) {
							mark( imageEl );
							tl.fromTo(
								imageEl,
								{ scale: 1.1 },
								{ scale: 1, duration: 1.3 * PACE, ease: 'expo.out', clearProps: 'transform' },
								0
							);
						}
					}

					headingIn( tl, section.querySelector( '.cta__title' ), 0.5 );

					var text = section.querySelector( '.cta__text' );

					if ( text ) {
						mark( text );
						tl.fromTo( text, { autoAlpha: 0, y: 12 * DIST }, { autoAlpha: 1, y: 0, duration: 0.55 * PACE }, 0.75 );
					}

					var formBits = qsa( '.cta__form-control, .cta__form .button, .cta__form [type="submit"]', section );

					if ( formBits.length ) {
						mark( formBits );
						tl.fromTo(
							formBits,
							{ y: 14 * DIST, autoAlpha: 0 },
							{ y: 0, autoAlpha: 1, duration: 0.5 * PACE, stagger: 0.08 },
							0.85
						);
					}
				} );

				/* --------------------------------------------------------------
				 * FOOTER — one quiet settle; the page ends at rest.
				 * ------------------------------------------------------------ */
				safeSection( function () {
					var footer = document.querySelector( '.site-footer' );

					if ( ! footer ) {
						return;
					}

					var columns = qsa( '.site-footer__brand, .site-footer__column, .site-footer__designer-contact', footer );

					if ( ! columns.length ) {
						return;
					}

					mark( columns );
					gsap.fromTo(
						columns,
						{ y: 16 * DIST, autoAlpha: 0 },
						{
							y: 0,
							autoAlpha: 1,
							duration: 0.6 * PACE,
							stagger: 0.06,
							scrollTrigger: scene( footer, 'top 90%' ),
						}
					);
				} );

				/* ==============================================================
				 * INNER PAGES — bespoke choreography for blocks that exist only
				 * on inner pages. Same motion language as the home system:
				 * directional panel wipes, masked headlines, drafting lines,
				 * stamped values — no generic fade-in carpet.
				 * ============================================================== */

				/* HERO (cover variant) — the page opens like a cover sheet: the
				 * photo wipes upward out of a slight zoom, the content card
				 * slides in as a solid panel, breadcrumbs drop in last. */
				eachSection( '.hero--cover', function ( section ) {
					if ( section.classList.contains( 'page-home' ) ) {
						return;
					}

					var media = section.querySelector( '.hero__media' ) || section.querySelector( '.hero__image' );
					var img = section.querySelector( '.hero__media img, .hero__image img, .hero__img' );
					var content = section.querySelector( '.hero__content' );
					var crumbs = section.querySelector( '.hero__breadcrumbs' ) || section.querySelector( '.breadcrumbs' );
					var tl = gsap.timeline( { defaults: { ease: 'expo.out' } } );

					if ( media ) {
						mark( media );
						tl.fromTo(
							media,
							{ clipPath: CLIP_FROM.bottom, webkitClipPath: CLIP_FROM.bottom },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', duration: 1.2 * PACE },
							0
						);
					}

					if ( img ) {
						mark( img );
						tl.fromTo( img, { scale: 1.1 }, { scale: 1, duration: 1.7 * PACE }, 0 );
					}

					if ( content ) {
						mark( content );
						tl.fromTo(
							content,
							{ clipPath: CLIP_FROM.left, webkitClipPath: CLIP_FROM.left, x: -24 * DIST },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', x: 0, duration: 1.0 * PACE },
							0.3
						);
					}

					headingIn( tl, section.querySelector( '.hero__title' ), 0.45 * PACE );

					if ( crumbs ) {
						mark( crumbs );
						tl.fromTo( crumbs, { y: -10 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.5 * PACE }, 0.75 );
					}
				} );

				/* ANCHOR TABS — the section index: tabs rise and their accent
				 * underlines are inked in as a wave, then recede. From there
				 * the ink belongs to the ACTIVE section (scrollspy), and the
				 * tabs travel smoothly instead of jumping. */
				eachSection( '.anchor-tabs', function ( section ) {
					var links = qsa( '.anchor-tabs__link', section );

					if ( ! links.length ) {
						return;
					}

					var headerOffset = function () {
						var header = document.querySelector( '.site-header' );

						if ( ! header ) {
							return 16;
						}

						var pos = window.getComputedStyle( header ).position;

						return 'fixed' === pos || 'sticky' === pos ? header.offsetHeight + 16 : 16;
					};

					var tl = gsap.timeline( { scrollTrigger: scene( section, 'top 92%' ) } );
					var inks = [];

					links.forEach( function ( link, i ) {
						mark( link );

						var ink = document.createElement( 'span' );

						ink.className = 'sa-tab-ink';
						link.appendChild( ink );
						inks.push( ink );
						cleanups.push( function () {
							if ( ink.parentNode ) {
								ink.parentNode.removeChild( ink );
							}
						} );

						tl.fromTo( link, { y: 12 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.45 * PACE, ease: 'power3.out' }, i * 0.05 );
						tl.fromTo( ink, { scaleX: 0 }, { scaleX: 1, duration: 0.4 * PACE, ease: 'power2.inOut' }, 0.18 + i * 0.05 );
						tl.to( ink, { scaleX: 0, transformOrigin: 'right center', duration: 0.35 * PACE, ease: 'power2.inOut' }, 0.75 + i * 0.05 );

						var id = ( link.getAttribute( 'href' ) || '' ).charAt( 0 ) === '#' ? ( link.getAttribute( 'href' ) || '' ).slice( 1 ) : '';
						var target = id ? document.getElementById( id ) : null;

						if ( ! target ) {
							return;
						}

						/* Smooth travel to the section. */
						if ( window.ScrollToPlugin ) {
							var onTabClick = function ( event ) {
								event.preventDefault();
								gsap.to( window, {
									scrollTo: { y: target, offsetY: headerOffset() },
									duration: 0.9,
									ease: 'power3.inOut',
								} );
							};

							link.addEventListener( 'click', onTabClick );
							cleanups.push( function () {
								link.removeEventListener( 'click', onTabClick );
							} );
						}

						/* Scrollspy: the passing section keeps its tab inked. */
						ScrollTrigger.create( {
							trigger: target,
							start: 'top 45%',
							end: 'bottom 45%',
							onToggle: function ( self ) {
								link.classList.toggle( 'sa-tab-active', self.isActive );
								gsap.to( ink, {
									scaleX: self.isActive ? 1 : 0,
									transformOrigin: self.isActive ? 'left center' : 'right center',
									duration: 0.45,
									ease: 'power2.inOut',
									overwrite: 'auto',
								} );
							},
						} );

						/* Hover preview of the ink (skipped while active). */
						var onInkEnter = function () {
							if ( ! link.classList.contains( 'sa-tab-active' ) ) {
								gsap.to( ink, { scaleX: 1, transformOrigin: 'left center', duration: 0.35, ease: 'power2.out', overwrite: 'auto' } );
							}
						};
						var onInkLeave = function () {
							if ( ! link.classList.contains( 'sa-tab-active' ) ) {
								gsap.to( ink, { scaleX: 0, transformOrigin: 'right center', duration: 0.3, ease: 'power2.in', overwrite: 'auto' } );
							}
						};

						link.addEventListener( 'mouseenter', onInkEnter );
						link.addEventListener( 'mouseleave', onInkLeave );
						cleanups.push( function () {
							link.removeEventListener( 'mouseenter', onInkEnter );
							link.removeEventListener( 'mouseleave', onInkLeave );
						} );
					} );
				} );

				/* READING LINE — on longread pages a thin accent rule at the
				 * very top fills up as the article is consumed. */
				safeSection( function () {
					if ( ! document.querySelector( '.article-sections' ) ) {
						return;
					}

					var bar = document.createElement( 'span' );

					bar.className = 'sa-read-line';
					document.body.appendChild( bar );
					cleanups.push( function () {
						if ( bar.parentNode ) {
							bar.parentNode.removeChild( bar );
						}
					} );

					gsap.fromTo(
						bar,
						{ scaleX: 0 },
						{
							scaleX: 1,
							ease: 'none',
							scrollTrigger: {
								trigger: document.body,
								start: 'top top',
								end: 'bottom bottom',
								scrub: 0.4,
							},
						}
					);
				} );

				/* ACCORDIONS (faq + seo) — the theme toggles the active class
				 * and CSS flips display; while this layer is on we keep the
				 * answers display:block (css .sa-anim override) and animate
				 * their height, so panels breathe open instead of snapping.
				 * Removing the layer restores the instant theme behaviour. */
				safeSection( function () {
					var items = qsa( '.faq__item, .seo-accordion__item' );

					if ( ! items.length ) {
						return;
					}

					root.classList.add( 'sa-anim' );
					cleanups.push( function () {
						root.classList.remove( 'sa-anim' );
					} );

					items.forEach( function ( item ) {
						var answer = item.querySelector( '.faq__answer, .seo-accordion__content' );

						if ( ! answer ) {
							return;
						}

						var activeClass = item.classList.contains( 'seo-accordion__item' ) ? 'seo-accordion__item--active' : 'faq__item--active';
						var wasActive = item.classList.contains( activeClass );

						mark( answer );

						/* Paddings/negative margin belong to the OPEN state; the
						 * collapsed state zeroes them too (border-box keeps a
						 * padding "floor" under height:0 otherwise). */
						var cs = window.getComputedStyle( answer );
						var openPT = cs.paddingTop;
						var openPB = cs.paddingBottom;
						var openMT = cs.marginTop;
						var CLOSED = { height: 0, paddingTop: 0, paddingBottom: 0, marginTop: 0, autoAlpha: 0, overflow: 'hidden' };

						if ( ! wasActive ) {
							gsap.set( answer, CLOSED );
						}

						var observer = new MutationObserver( function () {
							var isActive = item.classList.contains( activeClass );

							if ( isActive === wasActive ) {
								return;
							}

							wasActive = isActive;

							if ( isActive ) {
								/* Measure the natural open height, then tween to it. */
								gsap.set( answer, { clearProps: 'height,paddingTop,paddingBottom,marginTop' } );

								var target = answer.offsetHeight;

								gsap.set( answer, { height: 0, paddingTop: 0, paddingBottom: 0, marginTop: 0, overflow: 'hidden' } );
								gsap.to( answer, {
									height: target,
									paddingTop: openPT,
									paddingBottom: openPB,
									marginTop: openMT,
									autoAlpha: 1,
									duration: 0.55,
									ease: 'power3.out',
									overwrite: 'auto',
									onComplete: function () {
										gsap.set( answer, { clearProps: 'height,overflow,paddingTop,paddingBottom,marginTop' } );
									},
								} );
							} else {
								gsap.set( answer, { overflow: 'hidden' } );
								gsap.to( answer, {
									height: 0,
									paddingTop: 0,
									paddingBottom: 0,
									marginTop: 0,
									autoAlpha: 0,
									duration: 0.45,
									ease: 'power3.inOut',
									overwrite: 'auto',
								} );
							}
						} );

						observer.observe( item, { attributes: true, attributeFilter: [ 'class' ] } );
						cleanups.push( function () {
							observer.disconnect();
							gsap.set( answer, { clearProps: 'height,overflow,opacity,visibility,paddingTop,paddingBottom,marginTop' } );
						} );
					} );
				} );

				/* LEAD FORMS — the send ritual: the button breathes while the
				 * request is in flight (modal.js owns the actual submission),
				 * and the success dialog pops in with a hand-drawn check. */
				safeSection( function () {
					qsa( '[data-lead-form]' ).forEach( function ( form ) {
						var btn = form.querySelector( '[type="submit"]' );

						if ( ! btn ) {
							return;
						}

						var pulse = null;
						var formObserver = new MutationObserver( function () {
							var sending = form.classList.contains( 'lead-form--sending' );

							if ( sending && ! pulse ) {
								pulse = gsap.to( btn, { scale: 0.965, duration: 0.55, ease: 'sine.inOut', yoyo: true, repeat: -1 } );
							} else if ( ! sending && pulse ) {
								pulse.kill();
								pulse = null;
								gsap.to( btn, { scale: 1, duration: 0.4, ease: 'power3.out', clearProps: 'transform' } );
							}
						} );

						formObserver.observe( form, { attributes: true, attributeFilter: [ 'class' ] } );
						cleanups.push( function () {
							formObserver.disconnect();
							if ( pulse ) {
								pulse.kill();
							}
							gsap.set( btn, { clearProps: 'transform' } );
						} );
					} );

					var successObserver = new MutationObserver( function ( mutations ) {
						mutations.forEach( function ( mutation ) {
							Array.prototype.forEach.call( mutation.addedNodes, function ( node ) {
								if ( ! ( node instanceof Element ) || ! node.classList || ! node.classList.contains( 'lead-success-modal' ) ) {
									return;
								}

								var dialog = node.querySelector( '.lead-success-modal__dialog' );
								var icon = node.querySelector( '.lead-success-modal__icon' );

								if ( dialog ) {
									gsap.fromTo(
										dialog,
										{ scale: 0.88, y: 14, autoAlpha: 0 },
										{ scale: 1, y: 0, autoAlpha: 1, duration: 0.55, ease: 'back.out(1.6)' }
									);
								}

								if ( icon ) {
									icon.innerHTML =
										'<svg class="sa-check" viewBox="0 0 48 48" fill="none" aria-hidden="true">' +
										'<circle cx="24" cy="24" r="20" pathLength="1"/>' +
										'<path d="M15 24.5 L21.5 31 L33.5 18.5" pathLength="1"/>' +
										'</svg>';
									gsap.fromTo(
										qsa( '[pathLength]', icon ),
										{ strokeDashoffset: 1 },
										{ strokeDashoffset: 0, duration: 0.55, stagger: 0.18, ease: 'power2.out', delay: 0.15 }
									);
								}
							} );
						} );
					} );

					successObserver.observe( document.body, { childList: true } );
					cleanups.push( function () {
						successObserver.disconnect();
					} );
				} );

				/* 404 — the lost sheet: the big number rises out of its mask,
				 * the "sheet lost" stamp slams on, the search panel slides in. */
				eachSection( '.error-404', function ( section ) {
					var tl = gsap.timeline( { defaults: { ease: 'expo.out' } } );

					var eyebrow = section.querySelector( '.error-404__eyebrow' );

					if ( eyebrow ) {
						mark( eyebrow );
						tl.fromTo( eyebrow, { y: 14 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.5 * PACE }, 0.1 );
					}

					headingIn( tl, section.querySelector( '.error-404__title' ), 0.2 );

					var stamp = section.querySelector( '.error-404__stamp' );

					if ( stamp ) {
						mark( stamp );
						tl.fromTo(
							stamp,
							{ scale: 1.8, rotation: -20, autoAlpha: 0 },
							{ scale: 1, rotation: -8, autoAlpha: 1, duration: 0.5 * PACE, ease: 'back.out(2.2)' },
							0.55
						);
					}

					var text = section.querySelector( '.error-404__text' );

					if ( text ) {
						mark( text );
						tl.fromTo( text, { y: 18 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.55 * PACE, ease: 'power3.out' }, 0.5 );
					}

					var actions = section.querySelector( '.error-404__actions' );

					if ( actions ) {
						mark( actions );
						tl.fromTo( actions, { y: 16 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.5 * PACE, ease: 'power3.out' }, 0.65 );
					}

					panelIn( tl, section.querySelector( '.error-404__panel' ), 0.5, { from: 'right', img: null, duration: 1.0 * PACE } );
				} );

				/* LOSS TABLE — the cost of mistakes: each row prints itself in
				 * left-to-right, then its price is STAMPED on like a rubber
				 * stamp; the summary counters pop last. */
				eachSection( '.loss-table', function ( section ) {
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.loss-table__title' ), 0 );

					var text = section.querySelector( '.loss-table__text' );

					if ( text ) {
						mark( text );
						tl.fromTo( text, { y: 18 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6 * PACE, ease: 'power3.out' }, 0.25 );
					}

					qsa( '.loss-table__head-cell', section ).forEach( function ( cell, i ) {
						mark( cell );
						tl.fromTo( cell, { y: 14 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.45 * PACE, ease: 'power3.out' }, 0.3 + i * 0.06 );
					} );

					qsa( '.loss-table__row', section ).forEach( function ( row, i ) {
						mark( row );
						tl.fromTo(
							row,
							{ clipPath: CLIP_FROM.left, webkitClipPath: CLIP_FROM.left },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', duration: 0.75 * PACE, ease: 'power2.out' },
							0.45 + i * 0.12
						);

						var value = row.querySelector( '.loss-table__row-value' );

						if ( value ) {
							mark( value );
							tl.fromTo(
								value,
								{ scale: 1.35, rotation: -4, autoAlpha: 0 },
								{ scale: 1, rotation: 0, autoAlpha: 1, duration: 0.5 * PACE, ease: 'back.out(2)' },
								0.7 + i * 0.12
							);
						}
					} );

					qsa( '.loss-table__summary-item', section ).forEach( function ( item, i ) {
						mark( item );
						tl.fromTo( item, { y: 22 * DIST, scale: 0.94, autoAlpha: 0 }, { y: 0, scale: 1, autoAlpha: 1, duration: 0.55 * PACE, ease: 'back.out(1.4)' }, 1.0 + i * 0.08 );
					} );

					panelIn( tl, section.querySelector( '.loss-table__cta' ), 1.2, { from: 'bottom', img: null, duration: 0.8 * PACE } );
				} );

				/* ARTICLE SECTIONS — the longread: each passage gets its own
				 * trigger; headlines rise out of masks, copy follows in a soft
				 * cascade, images wipe in from alternating sides. */
				eachSection( '.article-sections', function ( section ) {
					var intro = section.querySelector( '.article-sections__intro' );

					if ( intro ) {
						var itl = gsap.timeline( { scrollTrigger: scene( intro, 'top 88%' ) } );

						headingIn( itl, intro.querySelector( '.article-sections__title' ), 0 );

						var introBits = qsa( '.article-sections__text > *', intro ).slice( 0, 8 );

						if ( introBits.length ) {
							mark( introBits );
							itl.fromTo( introBits, { y: 20 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6 * PACE, stagger: 0.05, ease: 'power3.out' }, 0.2 );
						}
					}

					/* Solo variant: one flowing passage without item cards.
					 * Headings rise through their masks, paragraphs cascade. */
					var solo = section.querySelector( '.article-sections__content' );

					if ( solo && ! intro && ! section.querySelector( '.article-sections__item' ) ) {
						var stl = gsap.timeline( { scrollTrigger: scene( section, 'top 87%' ) } );
						var pos = 0;
						var flow = [];

						qsa( '.article-sections__content > *', section ).slice( 0, 16 ).forEach( function ( node ) {
							if ( /^H[2-4]$/.test( node.tagName ) ) {
								headingIn( stl, node, pos );
								pos += 0.12;
								return;
							}

							flow.push( node );
						} );

						if ( flow.length ) {
							mark( flow );
							stl.fromTo( flow, { y: 22 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6 * PACE, stagger: 0.05, ease: 'power3.out' }, 0.15 );
						}

						panelIn( stl, section.querySelector( '.article-sections__image' ), 0.25, {
							from: 'left',
							img: section.querySelector( '.article-sections__img' ),
							duration: 1.0 * PACE,
						} );
					}

					qsa( '.article-sections__item', section ).forEach( function ( item, idx ) {
						var atl = gsap.timeline( { scrollTrigger: scene( item, 'top 86%' ) } );

						headingIn( atl, item.querySelector( '.article-sections__item-title' ), 0 );

						var bits = qsa( '.article-sections__item-text > *', item ).slice( 0, 12 );

						if ( bits.length ) {
							mark( bits );
							atl.fromTo( bits, { y: 22 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6 * PACE, stagger: 0.05, ease: 'power3.out' }, 0.15 );
						}

						panelIn( atl, item.querySelector( '.article-sections__image' ), 0.25, {
							from: idx % 2 ? 'right' : 'left',
							img: item.querySelector( '.article-sections__img' ),
							duration: 1.0 * PACE,
						} );
					} );
				} );

				/* IMAGE CTA — the full-bleed poster: the photo wipes up through
				 * a zoom and keeps drifting in depth while scrolled past. */
				eachSection( '.image-cta', function ( section ) {
					var img = section.querySelector( '.image-cta__img' );
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					if ( img ) {
						mark( img );
						tl.fromTo(
							img,
							{ clipPath: CLIP_FROM.bottom, webkitClipPath: CLIP_FROM.bottom, scale: 1.15 },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', scale: 1.05, duration: 1.2 * PACE, ease: 'expo.out' },
							0
						);
						gsap.fromTo(
							img,
							{ yPercent: -5 },
							{
								yPercent: 5,
								ease: 'none',
								scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom top', scrub: 0.5 },
							}
						);
					}

					headingIn( tl, section.querySelector( '.image-cta__title' ), 0.3 );

					var ctaBits = qsa( '.image-cta__text, .image-cta__item, .image-cta__button', section );

					if ( ctaBits.length ) {
						mark( ctaBits );
						tl.fromTo( ctaBits, { y: 18 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.55 * PACE, stagger: 0.06, ease: 'power3.out' }, 0.5 );
					}
				} );

				/* EXPERT CTA — the person appears: portrait develops from
				 * monochrome as it wipes in, the quote follows, metric values
				 * are stamped one by one. */
				eachSection( '.expert-cta', function ( section ) {
					var img = section.querySelector( '.expert-cta__img' );
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					if ( img ) {
						mark( img );
						tl.fromTo(
							img,
							{ clipPath: CLIP_FROM.bottom, webkitClipPath: CLIP_FROM.bottom, filter: 'grayscale(1)' },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', filter: 'grayscale(0)', duration: 1.1 * PACE, ease: 'power3.out', clearProps: 'filter' },
							0
						);
					}

					var pretitle = section.querySelector( '.expert-cta__pretitle' );

					if ( pretitle ) {
						mark( pretitle );
						tl.fromTo( pretitle, { y: 12 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.45 * PACE, ease: 'power3.out' }, 0.15 );
					}

					headingIn( tl, section.querySelector( '.expert-cta__title' ), 0.25 );

					var quote = section.querySelector( '.expert-cta__quote' );

					if ( quote ) {
						mark( quote );
						tl.fromTo( quote, { y: 20 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6 * PACE, ease: 'power3.out' }, 0.45 );
					}

					panelIn( tl, section.querySelector( '.expert-cta__panel' ), 0.55, { from: 'bottom', img: null, duration: 0.85 * PACE } );

					qsa( '.expert-cta__metric-value', section ).forEach( function ( value, i ) {
						mark( value );
						tl.fromTo( value, { scale: 1.3, autoAlpha: 0 }, { scale: 1, autoAlpha: 1, duration: 0.5 * PACE, ease: 'back.out(1.8)' }, 0.8 + i * 0.08 );
					} );
				} );

				/* PROJECT RESULT — the outcome: the budget figure is stamped in,
				 * result points check off one by one, the photo wipes in. */
				eachSection( '.project-result', function ( section ) {
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.project-result__title' ), 0 );

					var text = section.querySelector( '.project-result__text' );

					if ( text ) {
						mark( text );
						tl.fromTo( text, { y: 18 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.55 * PACE, ease: 'power3.out' }, 0.2 );
					}

					var budgetLabel = section.querySelector( '.project-result__budget-label' );

					if ( budgetLabel ) {
						mark( budgetLabel );
						tl.fromTo( budgetLabel, { y: 14 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.45 * PACE, ease: 'power3.out' }, 0.35 );
					}

					var budget = section.querySelector( '.project-result__budget-value' );

					if ( budget ) {
						mark( budget );
						tl.fromTo( budget, { scale: 1.4, rotation: -3, autoAlpha: 0 }, { scale: 1, rotation: 0, autoAlpha: 1, duration: 0.55 * PACE, ease: 'back.out(1.8)' }, 0.45 );
					}

					qsa( '.project-result__item', section ).forEach( function ( item, i ) {
						mark( item );
						tl.fromTo( item, { x: -14 * DIST, autoAlpha: 0 }, { x: 0, autoAlpha: 1, duration: 0.45 * PACE, ease: 'power3.out' }, 0.55 + i * 0.07 );
					} );

					panelIn( tl, section.querySelector( '.project-result__image' ), 0.3, {
						from: 'right',
						img: section.querySelector( '.project-result__img' ),
						duration: 1.1 * PACE,
					} );
				} );

				/* CALCULATOR — the estimate form: each field settles and its
				 * baseline is inked in underneath, like ruling a form sheet. */
				eachSection( '.calculator', function ( section ) {
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.calculator__title' ), 0 );

					var calcText = section.querySelector( '.calculator__text' );

					if ( calcText ) {
						mark( calcText );
						tl.fromTo( calcText, { y: 16 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.55 * PACE, ease: 'power3.out' }, 0.2 );
					}

					qsa( '.calculator__field', section ).forEach( function ( field, i ) {
						mark( field );
						tl.fromTo( field, { y: 16 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.5 * PACE, ease: 'power3.out' }, 0.3 + i * 0.07 );

						var control = field.querySelector( '.calculator__control' );

						if ( control ) {
							var ink = document.createElement( 'span' );

							ink.className = 'sa-field-ink';
							field.appendChild( ink );
							cleanups.push( function () {
								if ( ink.parentNode ) {
									ink.parentNode.removeChild( ink );
								}
							} );
							tl.fromTo( ink, { scaleX: 0 }, { scaleX: 1, duration: 0.5 * PACE, ease: 'power2.inOut' }, 0.42 + i * 0.07 );
						}
					} );

					qsa( '.calculator__choice', section ).forEach( function ( chip, i ) {
						mark( chip );
						tl.fromTo( chip, { scale: 0.92, autoAlpha: 0 }, { scale: 1, autoAlpha: 1, duration: 0.4 * PACE, ease: 'back.out(1.6)' }, 0.5 + i * 0.04 );
					} );

					var note = section.querySelector( '.calculator__note' );

					if ( note ) {
						mark( note );
						tl.fromTo( note, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.5 * PACE }, 1.0 );
					}
				} );

				/* CONTACTS — the studio address card: header rises, contact
				 * items follow, the map/photo wipes in as a panel. */
				eachSection( '.contacts', function ( section ) {
					var tl = gsap.timeline( { scrollTrigger: scene( section, 'top 88%' ) } );

					headingIn( tl, section.querySelector( '.contacts__title' ), 0 );

					var items = qsa( '.contacts__item, .contacts__card, .contacts__detail, .contacts__info > *', section ).slice( 0, 10 );

					if ( items.length ) {
						mark( items );
						tl.fromTo( items, { y: 18 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.55 * PACE, stagger: 0.06, ease: 'power3.out' }, 0.25 );
					}

					panelIn( tl, section.querySelector( '.contacts__map, .contacts__image' ), 0.35, { from: 'right', img: null, duration: 1.0 * PACE } );
				} );

				/* COMPLETED PROJECT VIEW — spreads of the finished album: each
				 * row wipes in from its own side, captions follow the image. */
				eachSection( '.completed-project-view', function ( section ) {
					var htl = gsap.timeline( { scrollTrigger: scene( section, 'top 88%' ) } );

					headingIn( htl, section.querySelector( '.completed-project-view__title' ), 0 );

					qsa( '.completed-project-view__item', section ).forEach( function ( item ) {
						var reverse = item.classList.contains( 'completed-project-view__item--reverse' );
						var itl = gsap.timeline( { scrollTrigger: scene( item, 'top 85%' ) } );

						panelIn( itl, item.querySelector( '.completed-project-view__image' ), 0, {
							from: reverse ? 'right' : 'left',
							img: item.querySelector( '.completed-project-view__img' ),
							duration: 1.05 * PACE,
						} );

						headingIn( itl, item.querySelector( '.completed-project-view__item-title' ), 0.2 );

						var caption = qsa( '.completed-project-view__subtitle, .completed-project-view__text', item );

						if ( caption.length ) {
							mark( caption );
							itl.fromTo( caption, { y: 16 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.55 * PACE, stagger: 0.08, ease: 'power3.out' }, 0.35 );
						}
					} );
				} );

				/* COMPLETION RESULT — tabbed showcase: header in, tab rail
				 * settles item by item, the active slide wipes up. */
				eachSection( '.completion-result', function ( section ) {
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.completion-result__title' ), 0 );

					var crText = section.querySelector( '.completion-result__text' );

					if ( crText ) {
						mark( crText );
						tl.fromTo( crText, { y: 16 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.55 * PACE, ease: 'power3.out' }, 0.2 );
					}

					qsa( '.completion-result__tab', section ).forEach( function ( tab, i ) {
						mark( tab );
						tl.fromTo( tab, { y: 14 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.45 * PACE, ease: 'power3.out' }, 0.3 + i * 0.06 );
					} );

					panelIn( tl, section.querySelector( '.completion-result__slide--active .completion-result__image, .responsibility__slide--active .completion-result__image, .completion-result__image' ), 0.45, {
						from: 'bottom',
						img: section.querySelector( '.completion-result__img' ),
						duration: 1.0 * PACE,
					} );
				} );

				/* REPAIR PRICES — the estimate ledger: rows print themselves in
				 * one after another, each price stamped at the line's end. */
				eachSection( '.repair-prices', function ( section ) {
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.repair-prices__title' ), 0 );

					panelIn( tl, section.querySelector( '.repair-prices__panel' ), 0.2, { from: 'bottom', img: null, duration: 0.9 * PACE } );

					qsa( '.repair-prices__row', section ).forEach( function ( row, i ) {
						mark( row );
						tl.fromTo(
							row,
							{ clipPath: CLIP_FROM.left, webkitClipPath: CLIP_FROM.left },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', duration: 0.6 * PACE, ease: 'power2.out' },
							0.45 + i * 0.08
						);

						var price = row.querySelector( '.repair-prices__value' );

						if ( price ) {
							mark( price );
							tl.fromTo( price, { scale: 1.25, autoAlpha: 0 }, { scale: 1, autoAlpha: 1, duration: 0.4 * PACE, ease: 'back.out(1.8)' }, 0.6 + i * 0.08 );
						}
					} );
				} );

				/* PROJECT EXAMPLE FORM — the dark request panel: photo and panel
				 * wipe toward each other, then a sheen of light sweeps across
				 * the dark surface; fields get their baselines inked. */
				eachSection( '.project-example-form', function ( section ) {
					var tl = gsap.timeline( { scrollTrigger: scene( section ) } );

					headingIn( tl, section.querySelector( '.project-example-form__title' ), 0 );

					panelIn( tl, section.querySelector( '.project-example-form__image' ), 0.2, {
						from: 'left',
						img: section.querySelector( '.project-example-form__image img' ),
						duration: 1.05 * PACE,
					} );

					var formPanel = section.querySelector( '.project-example-form__content' );

					panelIn( tl, formPanel, 0.35, { from: 'right', img: null, duration: 1.0 * PACE } );

					if ( formPanel ) {
						var sheen = document.createElement( 'span' );

						sheen.className = 'sa-sheen';
						formPanel.appendChild( sheen );
						cleanups.push( function () {
							if ( sheen.parentNode ) {
								sheen.parentNode.removeChild( sheen );
							}
						} );
						tl.fromTo( sheen, { xPercent: -140 }, { xPercent: 140, duration: 1.1, ease: 'power2.inOut' }, 0.85 );
						tl.set( sheen, { autoAlpha: 0 } );
					}

					qsa( '.project-example-form__form-field', section ).forEach( function ( field, i ) {
						mark( field );
						tl.fromTo( field, { y: 14 * DIST, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.45 * PACE, ease: 'power3.out' }, 0.55 + i * 0.07 );
					} );
				} );

				/* OBJECT SINGLE — portfolio case: the gallery plates wipe up in
				 * a cascading grid as each strip scrolls into view. */
				eachSection( '.object-single__hero', function ( section ) {
					var tl = gsap.timeline( { defaults: { ease: 'expo.out' } } );

					headingIn( tl, section.querySelector( 'h1' ), 0.1 );

					var heroImg = section.querySelector( 'img' );

					if ( heroImg ) {
						mark( heroImg );
						tl.fromTo( heroImg, { clipPath: CLIP_FROM.bottom, webkitClipPath: CLIP_FROM.bottom, scale: 1.08 }, { clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', scale: 1, duration: 1.3 * PACE }, 0 );
					}
				} );

				eachSection( '.object-gallery', function ( section ) {
					var plates = qsa( 'img', section ).slice( 0, 14 );

					if ( ! plates.length ) {
						return;
					}

					var tl = gsap.timeline( { scrollTrigger: scene( section, 'top 85%' ) } );

					plates.forEach( function ( plate, i ) {
						mark( plate );
						tl.fromTo(
							plate,
							{ clipPath: CLIP_FROM.bottom, webkitClipPath: CLIP_FROM.bottom, scale: 1.06 },
							{ clipPath: 'inset(0% 0% 0% 0%)', webkitClipPath: 'inset(0% 0% 0% 0%)', scale: 1, duration: 0.9 * PACE, ease: 'expo.out' },
							i * 0.07
						);
					} );
				} );


				/* --------------------------------------------------------------
				 * Slider transitions (people / reviews / responsibility).
				 * interactions.js swaps the active class; we choreograph the
				 * incoming slide in the travel direction. Sliders keep working
				 * with this whole block removed.
				 * ------------------------------------------------------------ */
				safeSection( function () {
					var observeSlides = function ( section, slideSelector, activeClass, animate ) {
						var slides = qsa( slideSelector, section );

						if ( slides.length < 2 ) {
							return;
						}

						var activeIndex = slides.findIndex( function ( slide ) {
							return slide.classList.contains( activeClass );
						} );

						var observer = new MutationObserver( function () {
							var nextIndex = slides.findIndex( function ( slide ) {
								return slide.classList.contains( activeClass );
							} );

							if ( nextIndex === -1 || nextIndex === activeIndex ) {
								return;
							}

							var total = slides.length;
							var direction = 1;

							if ( activeIndex !== -1 ) {
								if ( activeIndex === total - 1 && nextIndex === 0 ) {
									direction = 1;
								} else if ( activeIndex === 0 && nextIndex === total - 1 ) {
									direction = -1;
								} else {
									direction = nextIndex > activeIndex ? 1 : -1;
								}
							}

							var slide = slides[ nextIndex ];

							activeIndex = nextIndex;
							animate( slide, direction );
						} );

						slides.forEach( function ( slide ) {
							observer.observe( slide, { attributes: true, attributeFilter: [ 'class' ] } );
						} );
					};

					qsa( '.people' ).forEach( function ( section ) {
						observeSlides( section, '.people__item', 'people__item--active', function ( slide, direction ) {
							var stl = gsap.timeline( { defaults: { ease: 'expo.out' } } );
							var from = direction > 0 ? 'right' : 'left';

							panelIn( stl, slide.querySelector( '.people__image' ), 0, {
								from: from,
								img: slide.querySelector( '.people__img' ),
								duration: 0.9,
								scaleFrom: 1.06,
							} );
							headingIn( stl, slide.querySelector( '.people__name' ), 0.1, { duration: 0.8 } );

							var bits = qsa( '.people__position, .people__metric, .people__text, .people__button', slide );

							if ( bits.length ) {
								mark( bits );
								stl.fromTo(
									bits,
									{ x: 18 * direction, autoAlpha: 0 },
									{ x: 0, autoAlpha: 1, duration: 0.5, stagger: 0.05, ease: 'power3.out' },
									0.25
								);
							}
						} );
					} );

					qsa( '.reviews' ).forEach( function ( section ) {
						observeSlides( section, '.reviews__slide', 'reviews__slide--active', function ( slide, direction ) {
							var stl = gsap.timeline( { defaults: { ease: 'expo.out' } } );

							panelIn( stl, slide.querySelector( '.reviews__compare' ), 0, {
								from: direction > 0 ? 'right' : 'left',
								img: null,
								duration: 0.85,
							} );

							var content = slide.querySelector( '.reviews__content' );

							if ( content ) {
								mark( content );
								stl.fromTo(
									content,
									{ x: 26 * direction, autoAlpha: 0 },
									{ x: 0, autoAlpha: 1, duration: 0.6, ease: 'power3.out' },
									0.15
								);
							}
						} );
					} );

					qsa( '.responsibility, .completion-result' ).forEach( function ( section ) {
						observeSlides( section, '.responsibility__slide', 'responsibility__slide--active', function ( slide, direction ) {
							var stl = gsap.timeline( { defaults: { ease: 'expo.out' } } );

							panelIn( stl, slide.querySelector( '.responsibility__image' ), 0, {
								from: direction > 0 ? 'right' : 'left',
								img: slide.querySelector( '.responsibility__img' ),
								duration: 0.85,
							} );

							var content = slide.querySelector( '.responsibility__content' );

							if ( content ) {
								mark( content );
								stl.fromTo(
									content,
									{ x: 22 * direction, autoAlpha: 0 },
									{ x: 0, autoAlpha: 1, duration: 0.55, ease: 'power3.out' },
									0.12
								);
							}
						} );
					} );
				} );

				/* --------------------------------------------------------------
				 * Pointer craft (desktop, fine pointer only): a trailing accent
				 * ring cursor, magnetic CTAs, and cursor-tracked parallax inside
				 * the portfolio frames. Purely additive — every listener is torn
				 * down on breakpoint change; nothing here is required to use the
				 * site.
				 * ------------------------------------------------------------ */
				safeSection( function () {
					if ( ! isDesktop || ! window.matchMedia( '(pointer: fine)' ).matches ) {
						return;
					}

					/* 1. Trailing accent ring that reacts to interactive targets. */
					var ring = document.createElement( 'div' );
					ring.className = 'sa-cursor';
					ring.setAttribute( 'aria-hidden', 'true' );
					document.body.appendChild( ring );
					gsap.set( ring, { xPercent: -50, yPercent: -50, autoAlpha: 0 } );

					var ringX = gsap.quickTo( ring, 'x', { duration: 0.4, ease: 'power3' } );
					var ringY = gsap.quickTo( ring, 'y', { duration: 0.4, ease: 'power3' } );
					var ringShown = false;

					var interactiveSelector = 'a, button, .objects__item, .button, .btn, input[type="range"], .faq__question-button, .section-slider__button';

					/* Labelled zones: the ring grows into a badge with a verb. */
					var labelZones = [
						{ selector: '.objects__item', text: 'Смотреть' },
						{ selector: '.before-after__compare', text: 'Тяни' },
					];
					var ringLabel = document.createElement( 'span' );

					ringLabel.className = 'sa-cursor__label';
					ring.appendChild( ringLabel );

					var applyCursorState = function ( el ) {
						var zone = null;

						if ( el && el.closest ) {
							for ( var z = 0; z < labelZones.length; z++ ) {
								if ( el.closest( labelZones[ z ].selector ) ) {
									zone = labelZones[ z ];
									break;
								}
							}
						}

						if ( zone ) {
							ringLabel.textContent = zone.text;
							ring.classList.add( 'sa-cursor--label' );
							ring.classList.remove( 'sa-cursor--active' );
							return;
						}

						ring.classList.remove( 'sa-cursor--label' );

						if ( el && el.closest && el.closest( interactiveSelector ) ) {
							ring.classList.add( 'sa-cursor--active' );
						} else {
							ring.classList.remove( 'sa-cursor--active' );
						}
					};

					var onCursorMove = function ( event ) {
						ringX( event.clientX );
						ringY( event.clientY );

						if ( ! ringShown ) {
							ringShown = true;
							gsap.to( ring, { autoAlpha: 1, duration: 0.3 } );
						}
					};

					var onCursorOver = function ( event ) {
						applyCursorState( event.target );
					};

					var onCursorOut = function ( event ) {
						applyCursorState( event.relatedTarget );
					};

					window.addEventListener( 'mousemove', onCursorMove );
					document.addEventListener( 'mouseover', onCursorOver );
					document.addEventListener( 'mouseout', onCursorOut );
					cleanups.push( function () {
						window.removeEventListener( 'mousemove', onCursorMove );
						document.removeEventListener( 'mouseover', onCursorOver );
						document.removeEventListener( 'mouseout', onCursorOut );
						if ( ring.parentNode ) {
							ring.parentNode.removeChild( ring );
						}
					} );

					/* 2. Magnetic CTAs — the key buttons pull toward the cursor. */
					qsa(
						'.button, .cta__form-submit, .objects__load-more'
					).forEach( function ( btn ) {
						mark( btn );
						if ( btn.closest( '.hero' ) ) {
							return;
						}

						var mx = gsap.quickTo( btn, 'x', { duration: 0.4, ease: 'power3' } );
						var my = gsap.quickTo( btn, 'y', { duration: 0.4, ease: 'power3' } );
						var pull = 0.08;
						var limitX = 8;
						var limitY = 6;
						var clamp = function ( value, min, max ) {
							return Math.max( min, Math.min( max, value ) );
						};

						var onBtnMove = function ( event ) {
							var r = btn.getBoundingClientRect();
							mx( clamp( ( event.clientX - ( r.left + r.width / 2 ) ) * pull, -limitX, limitX ) );
							my( clamp( ( event.clientY - ( r.top + r.height / 2 ) ) * pull, -limitY, limitY ) );
						};
						var onBtnLeave = function () {
							mx( 0 );
							my( 0 );
						};

						btn.addEventListener( 'mousemove', onBtnMove );
						btn.addEventListener( 'mouseleave', onBtnLeave );
						cleanups.push( function () {
							btn.removeEventListener( 'mousemove', onBtnMove );
							btn.removeEventListener( 'mouseleave', onBtnLeave );
							gsap.set( btn, { clearProps: 'x,y' } );
						} );
					} );

					/* 3. Portfolio frames — the interior drifts and eases in as the
					 * cursor moves across it: a slow gallery-camera feel. */
					qsa( '.objects .objects__item:not([hidden]).sa-enable-object-parallax' ).forEach( function ( card ) {
						var img = card.querySelector( '.objects__img' );

						if ( ! img ) {
							return;
						}

						mark( img );
						var ix = gsap.quickTo( img, 'x', { duration: 0.6, ease: 'power3' } );
						var iy = gsap.quickTo( img, 'y', { duration: 0.6, ease: 'power3' } );

						var onCardEnter = function () {
							gsap.to( img, { scale: 1.07, duration: 0.7, ease: 'power3' } );
						};
						var onCardMove = function ( event ) {
							var r = card.getBoundingClientRect();
							var nx = ( event.clientX - r.left ) / r.width - 0.5;
							var ny = ( event.clientY - r.top ) / r.height - 0.5;
							ix( nx * -20 );
							iy( ny * -20 );
						};
						var onCardLeave = function () {
							ix( 0 );
							iy( 0 );
							gsap.to( img, { scale: 1, duration: 0.6, ease: 'power3', clearProps: 'transform' } );
						};

						card.addEventListener( 'mouseenter', onCardEnter );
						card.addEventListener( 'mousemove', onCardMove );
						card.addEventListener( 'mouseleave', onCardLeave );
						cleanups.push( function () {
							card.removeEventListener( 'mouseenter', onCardEnter );
							card.removeEventListener( 'mousemove', onCardMove );
							card.removeEventListener( 'mouseleave', onCardLeave );
							gsap.set( img, { clearProps: 'transform' } );
						} );
					} );

					/* 4. Cards-grid — drafting hover: the card tilts toward the
					 * cursor and lifts, a thin accent line traces its outline
					 * like a marker running around a detail on the drawing
					 * board, and the photo inside drifts in gentle parallax. */
					qsa( '.cards-grid .cards-grid__item' ).forEach( function ( card ) {
						if ( card.querySelector( '.sa-card-trace' ) ) {
							return;
						}

						mark( card );

						var svgNS = 'http://www.w3.org/2000/svg';
						var trace = document.createElementNS( svgNS, 'svg' );
						var traceRect = document.createElementNS( svgNS, 'rect' );

						trace.setAttribute( 'class', 'sa-card-trace' );
						trace.setAttribute( 'aria-hidden', 'true' );
						traceRect.setAttribute( 'pathLength', '1' );
						trace.appendChild( traceRect );
						card.appendChild( trace );

						/* The outline lives in REAL pixel units, refreshed on
						 * every enter: a normalized 0–100 box stretched with
						 * preserveAspectRatio=none makes the dash travel
						 * unevenly and visibly hop at the corners. */
						var fitTrace = function () {
							var w = card.offsetWidth;
							var h = card.offsetHeight;

							trace.setAttribute( 'viewBox', '0 0 ' + w + ' ' + h );
							traceRect.setAttribute( 'x', '0.75' );
							traceRect.setAttribute( 'y', '0.75' );
							traceRect.setAttribute( 'width', Math.max( 0, w - 1.5 ) );
							traceRect.setAttribute( 'height', Math.max( 0, h - 1.5 ) );
						};

						fitTrace();

						var cardImg = card.querySelector( '.cards-grid__img' );

						if ( cardImg ) {
							mark( cardImg );
						}

						/* Long, soft followers: the card drifts after the cursor
						 * instead of snapping to it. */
						var rx = gsap.quickTo( card, 'rotationX', { duration: 1.0, ease: 'power3' } );
						var ry = gsap.quickTo( card, 'rotationY', { duration: 1.0, ease: 'power3' } );
						var cix = cardImg ? gsap.quickTo( cardImg, 'x', { duration: 1.2, ease: 'power3' } ) : null;
						var ciy = cardImg ? gsap.quickTo( cardImg, 'y', { duration: 1.2, ease: 'power3' } ) : null;

						/* The rect is cached on enter: reading it during the tilt
						 * would feed the card's own motion back into the target
						 * and make the lines jitter. */
						var hoverRect = null;

						var onCardGridEnter = function () {
							hoverRect = card.getBoundingClientRect();
							fitTrace();
							card.classList.add( 'sa-card-hover' );
							gsap.set( card, { transformPerspective: 900 } );
							gsap.to( card, { y: -5, duration: 0.9, ease: 'power4.out' } );
							gsap.to( traceRect, { strokeDashoffset: 0, duration: 0.7, ease: 'power2.inOut' } );
							if ( cardImg ) {
								gsap.to( cardImg, { scale: 1.05, duration: 1.1, ease: 'power4.out' } );
							}
						};
						var onCardGridMove = function ( event ) {
							if ( ! hoverRect ) {
								hoverRect = card.getBoundingClientRect();
							}

							var nx = ( event.clientX - hoverRect.left ) / hoverRect.width - 0.5;
							var ny = ( event.clientY - hoverRect.top ) / hoverRect.height - 0.5;

							ry( nx * 4 );
							rx( ny * -3.2 );
							if ( cix ) {
								cix( nx * -8 );
								ciy( ny * -6 );
							}
						};
						var onCardGridLeave = function () {
							hoverRect = null;
							card.classList.remove( 'sa-card-hover' );
							rx( 0 );
							ry( 0 );
							if ( cix ) {
								cix( 0 );
								ciy( 0 );
							}
							gsap.to( card, { y: 0, duration: 0.9, ease: 'power4.out' } );
							gsap.to( traceRect, { strokeDashoffset: 1, duration: 0.5, ease: 'power2.inOut' } );
							if ( cardImg ) {
								gsap.to( cardImg, { scale: 1, duration: 0.9, ease: 'power4.out' } );
							}
						};

						card.addEventListener( 'mouseenter', onCardGridEnter );
						card.addEventListener( 'mousemove', onCardGridMove );
						card.addEventListener( 'mouseleave', onCardGridLeave );
						cleanups.push( function () {
							card.removeEventListener( 'mouseenter', onCardGridEnter );
							card.removeEventListener( 'mousemove', onCardGridMove );
							card.removeEventListener( 'mouseleave', onCardGridLeave );
							card.classList.remove( 'sa-card-hover' );
							if ( trace.parentNode ) {
								trace.parentNode.removeChild( trace );
							}
							gsap.set( card, { clearProps: 'transform' } );
							if ( cardImg ) {
								gsap.set( cardImg, { clearProps: 'transform' } );
							}
						} );
					} );

					/* 5. Tariff cards — the calm sibling of the drafting hover:
					 * a soft lift with shadow only. No injected outline and no
					 * position change: the theme's own absolute decor must
					 * keep its original containing block. */
					qsa( '.tariffs__item' ).forEach( function ( card ) {
						mark( card );

						var onTariffEnter = function () {
							card.classList.add( 'sa-card-hover' );
							gsap.to( card, { y: -6, duration: 0.9, ease: 'power4.out' } );
						};
						var onTariffLeave = function () {
							card.classList.remove( 'sa-card-hover' );
							gsap.to( card, { y: 0, duration: 0.9, ease: 'power4.out' } );
						};

						card.addEventListener( 'mouseenter', onTariffEnter );
						card.addEventListener( 'mouseleave', onTariffLeave );
						cleanups.push( function () {
							card.removeEventListener( 'mouseenter', onTariffEnter );
							card.removeEventListener( 'mouseleave', onTariffLeave );
							card.classList.remove( 'sa-card-hover' );
							gsap.set( card, { clearProps: 'transform' } );
						} );
					} );

					root.classList.add( 'sa-cursor-on' );
					cleanups.push( function () {
						root.classList.remove( 'sa-cursor-on' );
					} );
				} );

				/* First run: play the opening (intro curtain, or immediate reveal). */
				if ( firstRun ) {
					firstRun = false;
					startOpening();
				}

				return function () {
					/* matchMedia reverts its tweens/ScrollTriggers; drop our listeners. */
					cleanups.forEach( function ( fn ) {
						fn();
					} );
				};
			}
		);

		/* Global guard: any unexpected error after init → static site back. */
		window.addEventListener( 'error', function ( event ) {
			if ( event && event.filename && event.filename.indexOf( 'site-animations' ) !== -1 ) {
				restoreAll();
			}
		} );
	} );
}() );

