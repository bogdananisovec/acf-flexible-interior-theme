/**
 * File navigation.js.
 *
 * Handles toggling the navigation menu for small screens and enables TAB key
 * navigation support for dropdown menus.
 */
( function() {
	const siteNavigation = document.getElementById( 'site-navigation' );

	// Return early if the navigation doesn't exist.
	if ( ! siteNavigation ) {
		return;
	}

	const button = siteNavigation.getElementsByTagName( 'button' )[ 0 ];

	// Return early if the button doesn't exist.
	if ( 'undefined' === typeof button ) {
		return;
	}

	const menu = siteNavigation.getElementsByTagName( 'ul' )[ 0 ];

	// Hide menu toggle button if menu is empty and return early.
	if ( 'undefined' === typeof menu ) {
		button.style.display = 'none';
		return;
	}

	if ( ! menu.classList.contains( 'nav-menu' ) ) {
		menu.classList.add( 'nav-menu' );
	}

	const mobileBreakpoint = window.matchMedia( '(max-width: 1199px)' );
	const menuItemsWithChildren = menu.querySelectorAll( '.menu-item-has-children, .page_item_has_children' );

	for ( const menuItem of menuItemsWithChildren ) {
		const menuLink = menuItem.querySelector( ':scope > a' );
		const submenu = menuItem.querySelector( ':scope > .sub-menu, :scope > .children' );

		if ( ! menuLink || ! submenu ) {
			continue;
		}

		submenu.dataset.submenuTitle = menuLink.textContent.trim();

		if ( menuItem.querySelector( ':scope > .site-header__submenu-toggle' ) ) {
			continue;
		}

		const toggle = document.createElement( 'button' );
		const submenuId = submenu.id || `submenu-${ Math.random().toString( 36 ).slice( 2 ) }`;

		submenu.id = submenuId;
		toggle.className = 'site-header__submenu-toggle';
		toggle.type = 'button';
		toggle.setAttribute( 'aria-expanded', 'false' );
		toggle.setAttribute( 'aria-controls', submenuId );
		toggle.setAttribute( 'aria-label', menuLink.textContent.trim() );
		toggle.innerHTML = '<svg width="10" height="7" viewBox="0 0 10 7" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>';

		menuItem.insertBefore( toggle, submenu );

		toggle.addEventListener( 'click', function() {
			const isExpanded = menuItem.classList.toggle( 'is-submenu-open' );
			toggle.setAttribute( 'aria-expanded', isExpanded ? 'true' : 'false' );
		} );

		menuLink.addEventListener( 'click', function( event ) {
			if ( ! mobileBreakpoint.matches || menuLink.getAttribute( 'href' ) !== '#' ) {
				return;
			}

			event.preventDefault();
			toggle.click();
		} );

		menuItem.addEventListener( 'mouseenter', positionDesktopSubmenu );
		menuItem.addEventListener( 'focusin', positionDesktopSubmenu );
	}

	// Toggle the .toggled class and the aria-expanded value each time the button is clicked.
	button.addEventListener( 'click', function() {
		siteNavigation.classList.toggle( 'toggled' );

		if ( button.getAttribute( 'aria-expanded' ) === 'true' ) {
			button.setAttribute( 'aria-expanded', 'false' );
			document.body.classList.remove( 'mobile-menu-open' );
		} else {
			button.setAttribute( 'aria-expanded', 'true' );
			document.body.classList.add( 'mobile-menu-open' );
		}
	} );

	// Remove the .toggled class and set aria-expanded to false when the user clicks outside the navigation.
	document.addEventListener( 'click', function( event ) {
		const isClickInside = siteNavigation.contains( event.target );

		if ( ! isClickInside ) {
			siteNavigation.classList.remove( 'toggled' );
			button.setAttribute( 'aria-expanded', 'false' );
			document.body.classList.remove( 'mobile-menu-open' );
			closeSubmenus();
		}
	} );

	// Get all the link elements within the menu.
	const links = menu.getElementsByTagName( 'a' );

	// Get all the link elements with children within the menu.
	const linksWithChildren = menu.querySelectorAll( '.menu-item-has-children > a, .page_item_has_children > a' );

	// Toggle focus each time a menu link is focused or blurred.
	for ( const link of links ) {
		link.addEventListener( 'focus', toggleFocus, true );
		link.addEventListener( 'blur', toggleFocus, true );
		link.addEventListener( 'click', function() {
			if ( this.closest( '.menu-item-has-children, .page_item_has_children' ) && this.getAttribute( 'href' ) === '#' && mobileBreakpoint.matches ) {
				return;
			}

			siteNavigation.classList.remove( 'toggled' );
			button.setAttribute( 'aria-expanded', 'false' );
			document.body.classList.remove( 'mobile-menu-open' );
			closeSubmenus();
		} );
	}

	// Toggle focus each time a menu link with children receive a touch event.
	for ( const link of linksWithChildren ) {
		link.addEventListener( 'touchstart', toggleFocus, false );
	}

	/**
	 * Sets or removes .focus class on an element.
	 */
	function toggleFocus( event ) {
		if ( event.type === 'touchstart' && mobileBreakpoint.matches ) {
			return;
		}

		if ( event.type === 'focus' || event.type === 'blur' ) {
			let self = this;
			// Move up through the ancestors of the current link until we hit .nav-menu.
			while ( ! self.classList.contains( 'nav-menu' ) ) {
				// On li elements toggle the class .focus.
				if ( 'li' === self.tagName.toLowerCase() ) {
					self.classList.toggle( 'focus' );
				}
				self = self.parentNode;
			}
		}

		if ( event.type === 'touchstart' ) {
			const menuItem = this.parentNode;
			event.preventDefault();
			for ( const link of menuItem.parentNode.children ) {
				if ( menuItem !== link ) {
					link.classList.remove( 'focus' );
				}
			}
			menuItem.classList.toggle( 'focus' );
		}
	}

	document.addEventListener( 'keydown', function( event ) {
		if ( 'Escape' !== event.key ) {
			return;
		}

		siteNavigation.classList.remove( 'toggled' );
		button.setAttribute( 'aria-expanded', 'false' );
		document.body.classList.remove( 'mobile-menu-open' );
		closeSubmenus();
	} );

	function copyTextToClipboard( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}

		const tempInput = document.createElement( 'textarea' );
		tempInput.value = text;
		tempInput.style.position = 'fixed';
		tempInput.style.opacity = '0';
		document.body.appendChild( tempInput );
		tempInput.focus();
		tempInput.select();

		let succeeded = false;
		try {
			succeeded = document.execCommand( 'copy' );
		} catch ( error ) {
			succeeded = false;
		}

		document.body.removeChild( tempInput );

		return succeeded ? Promise.resolve() : Promise.reject( new Error( 'Copy command failed' ) );
	}

	const copyCheckIconMarkup = '<svg width="18" height="13" viewBox="0 0 18 13" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M5.837 9.37517L2.01882 5.92741L0.746094 7.07666L5.837 11.6737L16.7461 1.82293L15.4734 0.673676L5.837 9.37517Z" fill="#B86F53" stroke="#B86F53"/></svg>';

	function showCopiedFeedback( button ) {
		const icon = button.querySelector( 'img' );
		const textNode = Array.prototype.slice.call( button.childNodes ).reverse().find( function( node ) {
			return node.nodeType === Node.TEXT_NODE && node.textContent.trim().length > 0;
		} );

		window.clearTimeout( button._copyResetTimeout );

		if ( 'undefined' === typeof button._copyOriginalText ) {
			button._copyOriginalText = textNode ? textNode.textContent : '';
		}

		if ( textNode ) {
			textNode.textContent = textNode.textContent.replace( textNode.textContent.trim(), 'Скопировано' );
		}

		if ( icon ) {
			icon.classList.add( 'is-copy-hidden' );

			if ( ! button._copyCheckIcon ) {
				const wrapper = document.createElement( 'span' );
				wrapper.className = 'copy-check-icon';
				wrapper.innerHTML = copyCheckIconMarkup;
				icon.parentNode.insertBefore( wrapper, icon );
				button._copyCheckIcon = wrapper;
			}

			button._copyCheckIcon.classList.add( 'copy-check-icon--visible' );
		}

		button._copyResetTimeout = window.setTimeout( function() {
			if ( textNode ) {
				textNode.textContent = textNode.textContent.replace( 'Скопировано', button._copyOriginalText.trim() );
			}

			if ( icon ) {
				icon.classList.remove( 'is-copy-hidden' );
			}

			if ( button._copyCheckIcon ) {
				button._copyCheckIcon.classList.remove( 'copy-check-icon--visible' );
			}
		}, 1500 );
	}

	document.addEventListener( 'click', function( event ) {
		const copyButton = event.target.closest( '[data-copy-value]' );

		if ( ! copyButton ) {
			return;
		}

		const value = copyButton.getAttribute( 'data-copy-value' );

		if ( ! value ) {
			return;
		}

		copyTextToClipboard( value ).then( function() {
			showCopiedFeedback( copyButton );
		} ).catch( function() {} );
	} );

	window.addEventListener( 'resize', positionDesktopSubmenus );

	function positionDesktopSubmenus() {
		if ( mobileBreakpoint.matches ) {
			for ( const menuItem of menuItemsWithChildren ) {
				menuItem.classList.remove( 'is-submenu-left' );
			}

			return;
		}

		for ( const menuItem of menuItemsWithChildren ) {
			positionDesktopSubmenu.call( menuItem );
		}
	}

	function positionDesktopSubmenu() {
		if ( mobileBreakpoint.matches ) {
			return;
		}

		const menuItem = this;
		const submenu = menuItem.querySelector( ':scope > .sub-menu, :scope > .children' );
		const isNested = Boolean( menuItem.closest( '.sub-menu, .children' ) );

		if ( ! submenu ) {
			menuItem.classList.remove( 'is-submenu-left' );
			return;
		}

		menuItem.classList.remove( 'is-submenu-left' );

		const submenuWidth = submenu.offsetWidth;
		const itemRect = menuItem.getBoundingClientRect();
		const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
		const safetyGap = 12;
		const projectedRight = isNested ? itemRect.right + submenuWidth : itemRect.left + submenuWidth;

		if ( projectedRight + safetyGap > viewportWidth ) {
			menuItem.classList.add( 'is-submenu-left' );
		}
	}

	function closeSubmenus() {
		for ( const menuItem of menuItemsWithChildren ) {
			const toggle = menuItem.querySelector( ':scope > .site-header__submenu-toggle' );

			menuItem.classList.remove( 'is-submenu-open' );
			menuItem.classList.remove( 'is-submenu-left' );

			if ( toggle ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
			}
		}
	}
}() );
