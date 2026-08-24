( function () {
	const ready = ( callback ) => {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', callback );
			return;
		}

		callback();
	};

	const isInteractiveTarget = ( target ) => target.closest( 'a, button, input, select, textarea, label, [role="button"], [data-before-after-range]' );

	const enablePointerSwipe = ( target, onPrev, onNext ) => {
		if ( ! target || target.dataset.swipeReady ) {
			return;
		}

		target.dataset.swipeReady = 'true';

		let startX = 0;
		let startY = 0;
		let pointerId = null;

		target.addEventListener( 'pointerdown', ( event ) => {
			if ( ( event.button && event.button !== 0 ) || isInteractiveTarget( event.target ) ) {
				return;
			}

			pointerId = event.pointerId;
			startX = event.clientX;
			startY = event.clientY;
		} );

		target.addEventListener( 'pointerup', ( event ) => {
			if ( pointerId !== event.pointerId ) {
				return;
			}

			const deltaX = event.clientX - startX;
			const deltaY = event.clientY - startY;
			pointerId = null;

			if ( Math.abs( deltaX ) < 45 || Math.abs( deltaX ) < Math.abs( deltaY ) * 1.4 ) {
				return;
			}

			if ( deltaX > 0 ) {
				onPrev();
			} else {
				onNext();
			}
		} );

		target.addEventListener( 'pointercancel', () => {
			pointerId = null;
		} );
	};

	const enableDragScroll = ( track ) => {
		if ( ! track || track.dataset.dragScrollReady ) {
			return;
		}

		track.dataset.dragScrollReady = 'true';

		let isDragging = false;
		let startX = 0;
		let startScrollLeft = 0;

		track.addEventListener( 'pointerdown', ( event ) => {
			if ( ( event.button && event.button !== 0 ) || isInteractiveTarget( event.target ) ) {
				return;
			}

			isDragging = true;
			startX = event.clientX;
			startScrollLeft = track.scrollLeft;
			track.classList.add( 'section-slider__track--dragging' );
			track.setPointerCapture( event.pointerId );
		} );

		track.addEventListener( 'pointermove', ( event ) => {
			if ( ! isDragging ) {
				return;
			}

			track.scrollLeft = startScrollLeft - ( event.clientX - startX );
		} );

		const stopDragging = ( event ) => {
			if ( ! isDragging ) {
				return;
			}

			isDragging = false;
			track.classList.remove( 'section-slider__track--dragging' );

			if ( event && track.hasPointerCapture( event.pointerId ) ) {
				track.releasePointerCapture( event.pointerId );
			}
		};

		track.addEventListener( 'pointerup', stopDragging );
		track.addEventListener( 'pointercancel', stopDragging );
		track.addEventListener( 'mouseleave', stopDragging );
	};

	const initFaq = () => {
		document.querySelectorAll( '.faq__item, .seo-accordion__item' ).forEach( ( item ) => {
			const button = item.querySelector( '.faq__question-button, .seo-accordion__button' );
			const answer = item.querySelector( '.faq__answer, .seo-accordion__content' );
			const activeClass = item.classList.contains( 'seo-accordion__item' ) ? 'seo-accordion__item--active' : 'faq__item--active';

			if ( ! button || ! answer ) {
				return;
			}

			const isActive = item.classList.contains( activeClass );
			button.setAttribute( 'aria-expanded', isActive ? 'true' : 'false' );
const action = button.querySelector( '.faq__question-action' );

if ( action ) {
	action.textContent = isActive ? 'Свернуть' : 'Развернуть';
}
			button.addEventListener( 'click', () => {
				const parent = item.closest( '.faq__items, .seo-accordion__items' );
				const shouldOpen = ! item.classList.contains( activeClass );

				if ( parent ) {
					parent.querySelectorAll( '.faq__item--active, .seo-accordion__item--active' ).forEach( ( activeItem ) => {
						if ( activeItem === item ) {
							return;
						}

						activeItem.classList.remove( 'faq__item--active', 'seo-accordion__item--active' );
						const activeButton = activeItem.querySelector( '.faq__question-button, .seo-accordion__button' );

						if ( activeButton ) {
							activeButton.setAttribute( 'aria-expanded', 'false' );
							const activeAction = activeButton.querySelector( '.faq__question-action' );

if ( activeAction ) {
	activeAction.textContent = 'Развернуть';
}
						}
					} );
				}

				item.classList.toggle( activeClass, shouldOpen );
				button.setAttribute( 'aria-expanded', shouldOpen ? 'true' : 'false' );
				if ( action ) {
	action.textContent = shouldOpen ? 'Свернуть' : 'Развернуть';
}
			} );
		} );
	};

	const initSteps = () => {
		document.querySelectorAll( '.steps' ).forEach( ( section ) => {
			const items = Array.from( section.querySelectorAll( '.steps__item' ) );

			const setItemState = ( item, shouldOpen ) => {
				const button = item.querySelector( '.steps__toggle' );

				item.classList.toggle( 'steps__item--active', shouldOpen );

				if ( button ) {
					button.setAttribute( 'aria-expanded', shouldOpen ? 'true' : 'false' );
				}
			};

			let hasActiveItem = false;

			items.forEach( ( item ) => {
				const button = item.querySelector( '.steps__toggle' );
				const text = item.querySelector( '.steps__text' );

				if ( ! button || ! text ) {
					return;
				}

				const isActive = item.classList.contains( 'steps__item--active' ) && ! hasActiveItem;
				setItemState( item, isActive );
				hasActiveItem = hasActiveItem || isActive;

				button.addEventListener( 'click', () => {
					const shouldOpen = ! item.classList.contains( 'steps__item--active' );

					items.forEach( ( currentItem ) => {
						setItemState( currentItem, false );
					} );

					setItemState( item, shouldOpen );
				} );
			} );
		} );
	};

	const initBeforeAfterCompare = () => {
		document.querySelectorAll( '.before-after__compare' ).forEach( ( compare ) => {
			const range = compare.querySelector( '.before-after__range' );

			if ( ! range ) {
				return;
			}

			const updatePosition = () => {
				const value = Math.min( 100, Math.max( 0, Number( range.value ) || 50 ) );
				compare.style.setProperty( '--before-after-position', `${ value }%` );
			};

			range.addEventListener( 'input', updatePosition );
			range.addEventListener( 'change', updatePosition );
			updatePosition();
		} );
	};

	const initResponsibility = () => {
		document.querySelectorAll( '.responsibility, .completion-result' ).forEach( ( section ) => {
			const slides = Array.from( section.querySelectorAll( '.responsibility__slide' ) );
			const tabs = Array.from( section.querySelectorAll( '.responsibility__tab' ) );
			const prev = section.querySelector( '.responsibility__control--prev' );
			const next = section.querySelector( '.responsibility__control--next' );
			const current = section.querySelector( '.responsibility__counter-current' );
			let activeIndex = slides.findIndex( ( slide ) => slide.classList.contains( 'responsibility__slide--active' ) );

			if ( ! slides.length ) {
				return;
			}

			if ( activeIndex < 0 ) {
				activeIndex = 0;
			}

			const setActive = ( nextIndex ) => {
				activeIndex = ( nextIndex + slides.length ) % slides.length;
				const lastIndex = slides.length - 1;
				const prevIndex = 0 === activeIndex ? lastIndex : activeIndex - 1;
				const nextSlideIndex = activeIndex === lastIndex ? 0 : activeIndex + 1;

				slides.forEach( ( slide, index ) => {
					const isActive = index === activeIndex;
					slide.classList.toggle( 'responsibility__slide--active', isActive );
					slide.classList.toggle( 'responsibility__slide--prev', slides.length > 1 && index === prevIndex );
					slide.classList.toggle( 'responsibility__slide--next', slides.length > 1 && index === nextSlideIndex );
					slide.setAttribute( 'aria-hidden', isActive ? 'false' : 'true' );
				} );

				tabs.forEach( ( tab ) => {
					const isActive = Number( tab.dataset.responsibilityIndex ) === activeIndex;
					tab.classList.toggle( 'responsibility__tab--active', isActive );
					tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
				} );

				if ( current ) {
					current.textContent = String( activeIndex + 1 ).padStart( 2, '0' );
				}
			};

			tabs.forEach( ( tab ) => {
				tab.addEventListener( 'click', () => {
					setActive( Number( tab.dataset.responsibilityIndex ) || 0 );
				} );
			} );

			if ( prev ) {
				prev.addEventListener( 'click', () => {
					setActive( activeIndex - 1 );
				} );
			}

			if ( next ) {
				next.addEventListener( 'click', () => {
					setActive( activeIndex + 1 );
				} );
			}

			enablePointerSwipe(
				section.querySelector( '.reviews__items' ) || section,
				() => setActive( activeIndex - 1 ),
				() => setActive( activeIndex + 1 )
			);

			setActive( activeIndex );
		} );
	};

	const initReviews = () => {
		document.querySelectorAll( '.reviews' ).forEach( ( section ) => {
			const slides = Array.from( section.querySelectorAll( '.reviews__slide' ) );
			const tabs = Array.from( section.querySelectorAll( '.reviews__nav-item' ) );
			const prev = section.querySelector( '.reviews__control--prev' );
			const next = section.querySelector( '.reviews__control--next' );
			const current = section.querySelector( '.reviews__counter-current' );
			let activeIndex = slides.findIndex( ( slide ) => slide.classList.contains( 'reviews__slide--active' ) );

			if ( ! slides.length ) {
				return;
			}

			if ( activeIndex < 0 ) {
				activeIndex = 0;
			}

			const setActive = ( nextIndex ) => {
				activeIndex = ( nextIndex + slides.length ) % slides.length;
				const lastIndex = slides.length - 1;
				const prevIndex = 0 === activeIndex ? lastIndex : activeIndex - 1;
				const nextSlideIndex = activeIndex === lastIndex ? 0 : activeIndex + 1;

				slides.forEach( ( slide, index ) => {
					const isActive = index === activeIndex;
					slide.classList.toggle( 'reviews__slide--active', isActive );
					slide.classList.toggle( 'reviews__slide--prev', slides.length > 1 && index === prevIndex );
					slide.classList.toggle( 'reviews__slide--next', slides.length > 1 && index === nextSlideIndex );
					slide.setAttribute( 'aria-hidden', isActive ? 'false' : 'true' );
				} );

				tabs.forEach( ( tab ) => {
					const isActive = Number( tab.dataset.reviewsIndex ) === activeIndex;
					tab.classList.toggle( 'reviews__nav-item--active', isActive );
					tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
				} );

				if ( current ) {
					current.textContent = String( activeIndex + 1 ).padStart( 2, '0' );
				}
			};

			tabs.forEach( ( tab ) => {
				tab.addEventListener( 'click', () => {
					setActive( Number( tab.dataset.reviewsIndex ) || 0 );
				} );
			} );

			if ( prev ) {
				prev.addEventListener( 'click', () => {
					setActive( activeIndex - 1 );
				} );
			}

			if ( next ) {
				next.addEventListener( 'click', () => {
					setActive( activeIndex + 1 );
				} );
			}

			setActive( activeIndex );
		} );
	};

	const servicePackagesArrowSvg = '<svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><rect width="40" height="40" fill="#8D9772" /><path d="M27 20H13M20 27L13 20L20 13" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>';

	const createServicePackagesSlider = ( track, wrapper ) => {
		if ( track.children.length < 2 ) {
			return;
		}

		wrapper.classList.add( 'section-slider', 'service-cost-packages__slider' );

		const controls = document.createElement( 'div' );
		controls.className = 'section-slider__controls service-cost-packages__controls';

		const prev = document.createElement( 'button' );
		prev.className = 'section-slider__button service-cost-packages__control service-cost-packages__control--prev';
		prev.type = 'button';
		prev.setAttribute( 'aria-label', 'Предыдущий тариф' );
		prev.innerHTML = servicePackagesArrowSvg;

		const next = document.createElement( 'button' );
		next.className = 'section-slider__button service-cost-packages__control service-cost-packages__control--next';
		next.type = 'button';
		next.setAttribute( 'aria-label', 'Следующий тариф' );
		next.innerHTML = servicePackagesArrowSvg;

		controls.append( prev, next );

		const content = wrapper.querySelector( '.tariffs__content' );

		if ( content ) {
			content.append( controls );
		} else {
			wrapper.append( controls );
		}

		const getStep = () => {
			const firstItem = track.children[ 0 ];

			if ( ! firstItem ) {
				return track.clientWidth;
			}

			const gap = parseFloat( window.getComputedStyle( track ).columnGap || window.getComputedStyle( track ).gap ) || 0;

			return firstItem.getBoundingClientRect().width + gap;
		};

		const updateState = () => {
			const maxScroll = track.scrollWidth - track.clientWidth - 2;
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft >= maxScroll;
		};

		prev.addEventListener( 'click', () => {
			track.scrollBy( { left: -getStep(), behavior: 'smooth' } );
		} );

		next.addEventListener( 'click', () => {
			track.scrollBy( { left: getStep(), behavior: 'smooth' } );
		} );

		track.addEventListener( 'scroll', updateState, { passive: true } );
		window.addEventListener( 'resize', updateState );
		enableDragScroll( track );
		updateState();
	};

	const createSliderControls = ( track ) => {
		const wrapper = track.parentElement;

		if ( ! wrapper || wrapper.querySelector( '.section-slider__controls' ) ) {
			return;
		}

		if ( track.closest( '.people' ) && track.matches( '.people__items' ) ) {
			createPeopleCarousel( track, wrapper );
			return;
		}

		if ( track.closest( '.service-cost-packages, .interior-cost-packages, .project-cost-packages, .portfolio-cost-packages' ) && track.matches( '.tariffs__items' ) ) {
			createServicePackagesSlider( track, wrapper );
			return;
		}

		if ( track.closest( '.tariffs.page-home, .design-tariffs' ) && track.matches( '.tariffs__items' ) ) {
			return;
		}

		if ( track.children.length < 2 ) {
			return;
		}

		track.classList.add( 'section-slider__track' );
		wrapper.classList.add( 'section-slider' );

		const controls = document.createElement( 'div' );
		controls.className = 'section-slider__controls';

		const prev = document.createElement( 'button' );
		prev.className = 'section-slider__button section-slider__button--prev';
		prev.type = 'button';
		prev.setAttribute( 'aria-label', 'Предыдущий слайд' );
		prev.innerHTML = '<span aria-hidden="true">‹</span>';

		const next = document.createElement( 'button' );
		next.className = 'section-slider__button section-slider__button--next';
		next.type = 'button';
		next.setAttribute( 'aria-label', 'Следующий слайд' );
		next.innerHTML = '<span aria-hidden="true">›</span>';

		controls.append( prev, next );
		wrapper.append( controls );

		const getStep = () => {
			const firstItem = track.children[ 0 ];

			if ( ! firstItem ) {
				return track.clientWidth;
			}

			const gap = parseFloat( window.getComputedStyle( track ).columnGap || window.getComputedStyle( track ).gap ) || 0;

			return firstItem.getBoundingClientRect().width + gap;
		};

		const updateState = () => {
			const maxScroll = track.scrollWidth - track.clientWidth - 2;
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft >= maxScroll;
		};

		prev.addEventListener( 'click', () => {
			track.scrollBy( { left: -getStep(), behavior: 'smooth' } );
		} );

		next.addEventListener( 'click', () => {
			track.scrollBy( { left: getStep(), behavior: 'smooth' } );
		} );

		track.addEventListener( 'scroll', updateState, { passive: true } );
		window.addEventListener( 'resize', updateState );
		enableDragScroll( track );
		updateState();
	};

	const sliderArrowSvg = '<svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M24.333 12.6667H0.999673M12.6663 24.3333L0.999673 12.6667L12.6663 1" stroke="#273820" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>';

	const createPeopleCarousel = ( track, wrapper ) => {
		const slides = Array.from( track.children );
		let activeIndex = 0;

		track.classList.add( 'people__items--carousel' );
		wrapper.classList.add( 'section-slider', 'people-carousel' );

		const controls = document.createElement( 'div' );
		controls.className = 'section-slider__controls people-carousel__controls';

		const prev = document.createElement( 'button' );
		prev.className = 'section-slider__button section-slider__button--prev people-carousel__button people-carousel__button--prev';
		prev.type = 'button';
		prev.setAttribute( 'aria-label', 'Предыдущий дизайнер' );
		prev.innerHTML = sliderArrowSvg;

		const next = document.createElement( 'button' );
		next.className = 'section-slider__button section-slider__button--next people-carousel__button people-carousel__button--next';
		next.type = 'button';
		next.setAttribute( 'aria-label', 'Следующий дизайнер' );
		next.innerHTML = sliderArrowSvg;

		if ( slides.length > 1 ) {
			controls.append( prev, next );
			wrapper.append( controls );
		}

		const updateSlides = () => {
			const lastIndex = slides.length - 1;
			const prevIndex = 0 === activeIndex ? lastIndex : activeIndex - 1;
			const nextIndex = activeIndex === lastIndex ? 0 : activeIndex + 1;

			slides.forEach( ( slide, index ) => {
				slide.classList.toggle( 'people__item--active', index === activeIndex );
				slide.classList.toggle( 'people__item--prev', slides.length > 1 && index === prevIndex );
				slide.classList.toggle( 'people__item--next', slides.length > 1 && index === nextIndex );
				slide.setAttribute( 'aria-hidden', index === activeIndex ? 'false' : 'true' );
			} );

			prev.disabled = slides.length < 2;
			next.disabled = slides.length < 2;
		};

		prev.addEventListener( 'click', () => {
			activeIndex = 0 === activeIndex ? slides.length - 1 : activeIndex - 1;
			updateSlides();
		} );

		next.addEventListener( 'click', () => {
			activeIndex = activeIndex === slides.length - 1 ? 0 : activeIndex + 1;
			updateSlides();
		} );

		enablePointerSwipe(
			track,
			() => {
				activeIndex = 0 === activeIndex ? slides.length - 1 : activeIndex - 1;
				updateSlides();
			},
			() => {
				activeIndex = activeIndex === slides.length - 1 ? 0 : activeIndex + 1;
				updateSlides();
			}
		);

		updateSlides();
	};

	const initClickableObjectCards = () => {
		document.querySelectorAll( '.objects__item' ).forEach( ( card ) => {
			const link = card.querySelector( '.objects__item-title a[href], .objects__link[href], a[href]' );

			if ( ! link ) {
				return;
			}

			card.classList.add( 'objects__item--clickable' );
			card.setAttribute( 'role', 'link' );
			card.setAttribute( 'tabindex', '0' );

			card.addEventListener( 'click', ( event ) => {
				if ( isInteractiveTarget( event.target ) ) {
					return;
				}

				window.location.href = link.href;
			} );

			card.addEventListener( 'keydown', ( event ) => {
				if ( event.key !== 'Enter' && event.key !== ' ' ) {
					return;
				}

				event.preventDefault();
				window.location.href = link.href;
			} );
		} );
	};

	const initSliders = () => {
		document
			.querySelectorAll( '.people__items, .before-after__items, .tariffs__items' )
			.forEach( createSliderControls );
	};

	const initChoiceStates = () => {
		document.addEventListener( 'change', ( event ) => {
			const input = event.target;

			if ( ! input.matches( '.hero__quiz-option-input, .hero__quiz-messenger-input, .site-modal__messenger-input' ) ) {
				return;
			}

			const group = input.closest( '.hero__quiz-options, .hero__quiz-messengers, .site-modal__messengers' );

			if ( ! group ) {
				return;
			}

			group.querySelectorAll( '.hero__quiz-option--selected, .hero__quiz-messenger--selected, .site-modal__messenger--selected' ).forEach( ( item ) => {
				item.classList.remove( 'hero__quiz-option--selected', 'hero__quiz-messenger--selected', 'site-modal__messenger--selected' );
			} );

			const selected = input.closest( '.hero__quiz-option, .hero__quiz-messenger, .site-modal__messenger' );

			if ( selected ) {
				if ( selected.classList.contains( 'hero__quiz-option' ) ) {
					selected.classList.add( 'hero__quiz-option--selected' );
				} else if ( selected.classList.contains( 'hero__quiz-messenger' ) ) {
					selected.classList.add( 'hero__quiz-messenger--selected' );
				} else {
					selected.classList.add( 'site-modal__messenger--selected' );
				}
			}
		} );
	};

	const initObjectsLoadMore = () => {
		document.querySelectorAll( '[data-objects-load-more]' ).forEach( ( button ) => {
			const items = document.getElementById( button.getAttribute( 'aria-controls' ) );

			if ( ! items ) {
				return;
			}

			button.addEventListener( 'click', () => {
				const hiddenItems = Array.from( items.querySelectorAll( '.objects__item[hidden]' ) );

				hiddenItems.slice( 0, 6 ).forEach( ( item ) => {
					item.hidden = false;
					item.classList.remove( 'objects__item--hidden' );
				} );

				if ( hiddenItems.length <= 6 ) {
					button.hidden = true;
				}
			} );
		} );
	};

	const initTariffsLimitedLists = () => {
		document.querySelectorAll( '[data-tariffs-limited-list]' ).forEach( ( list ) => {
			const limit = Math.max( 1, Number( list.dataset.visibleLimit ) || 5 );
			const items = Array.from( list.children ).filter( ( item ) => item.matches( 'li' ) );
			const button = list.nextElementSibling && list.nextElementSibling.matches( '[data-tariffs-list-toggle]' )
				? list.nextElementSibling
				: null;

			if ( ! button || items.length <= limit ) {
				return;
			}

			const text = button.querySelector( '.tariffs__features-more-text' );
			const showText = text && text.dataset.showText ? text.dataset.showText : 'Смотреть все пункты';
			const hideText = text && text.dataset.hideText ? text.dataset.hideText : 'Свернуть';

			const setExpanded = ( expanded ) => {
				items.forEach( ( item, index ) => {
					if ( index >= limit ) {
						item.hidden = ! expanded;
					}
				} );

				button.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
				list.classList.toggle( 'tariffs__features--expanded', expanded );

				if ( text ) {
					text.textContent = expanded ? hideText : showText;
				}
			};

			button.hidden = false;
			setExpanded( false );

			button.addEventListener( 'click', () => {
				setExpanded( button.getAttribute( 'aria-expanded' ) !== 'true' );
			} );
		} );
	};

	const initArticleShare = () => {
		document.querySelectorAll( '[data-native-share]' ).forEach( ( button ) => {
			const links = document.getElementById( button.getAttribute( 'aria-controls' ) );

			button.addEventListener( 'click', async () => {
				const shareData = {
					title: button.dataset.shareTitle || document.title,
					url: button.dataset.shareUrl || window.location.href,
				};

				if ( navigator.share ) {
					try {
						await navigator.share( shareData );
						return;
					} catch ( error ) {
						if ( error.name === 'AbortError' ) {
							return;
						}
					}
				}

				button.setAttribute( 'aria-expanded', 'true' );

				if ( links ) {
					links.classList.add( 'hero__share-links--open' );
					const firstLink = links.querySelector( '.hero__share-link' );

					if ( firstLink ) {
						firstLink.focus();
					}
				}
			} );
		} );
	};

	ready( () => {
		initFaq();
		initSteps();
		initBeforeAfterCompare();
		initResponsibility();
		initReviews();
		initSliders();
		initChoiceStates();
		initObjectsLoadMore();
		initClickableObjectCards();
		initTariffsLimitedLists();
		initArticleShare();
	} );
}() );
