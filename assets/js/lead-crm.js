( function () {
	function normalizeMessenger( value ) {
		try {
			value = decodeURIComponent( value || '' );
		} catch ( error ) {}
		value = value.toLowerCase();
		if ( value.indexOf( 'макс' ) !== -1 || /(^|\W)max(\W|$)/.test( value ) ) {
			return 'max';
		}
		if ( value.indexOf( 'телеграм' ) !== -1 || value.indexOf( 'telegram' ) !== -1 || value === 'tg' ) {
			return 'telegram';
		}
		return '';
	}

	function updateSubmitLabel( input ) {
		var form = input.closest( 'form' );
		var channel = normalizeMessenger( input.value );
		var button = form ? form.querySelector( 'button[type="submit"], input[type="submit"]' ) : null;
		if ( ! button || ! channel ) {
			return;
		}
		var label = channel === 'max' ? 'Получить результат в MAX' : 'Получить результат в Telegram';
		if ( button.tagName === 'INPUT' ) {
			button.value = label;
		} else {
			button.textContent = label;
		}
	}

	document.addEventListener( 'change', function ( event ) {
		var input = event.target;
		if ( input instanceof HTMLInputElement && input.type === 'radio' && /messenger/i.test( input.name ) ) {
			updateSubmitLabel( input );
		}
	} );

	document.querySelectorAll( 'input[type="radio"][name*="messenger"]:checked' ).forEach( updateSubmitLabel );

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( '[data-lead-messenger-link]' );
		if ( ! link ) {
			return;
		}

		var messenger = normalizeMessenger( link.dataset.leadMessengerLink );
		var leadsConfig = window.designIntereraLeads || {};
		var fallbackUrl = link.href;

		if ( ! messenger || ! leadsConfig.ajaxUrl || ! leadsConfig.nonce || link.dataset.leadPending === '1' ) {
			return;
		}

		event.preventDefault();
		link.dataset.leadPending = '1';
		link.setAttribute( 'aria-busy', 'true' );

		var formData = new FormData();
		formData.append( 'action', 'design_interera_submit_lead' );
		formData.append( 'nonce', leadsConfig.nonce );
		formData.append( 'messenger_entry', '1' );
		formData.append( 'messenger', messenger );
		formData.append( 'form_context', 'messenger_link' );
		formData.append( 'source_title', document.title );
		formData.append( 'source_url', window.location.href );

		fetch( leadsConfig.ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin',
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( response ) {
				var messengers = response && response.data && response.data.messengers ? response.data.messengers : {};
				var action = messengers[ messenger ] || messengers.telegram || messengers.max || null;
				window.location.href = response && response.success && action && action.url ? action.url : fallbackUrl;
			} )
			.catch( function () {
				window.location.href = fallbackUrl;
			} )
			.finally( function () {
				delete link.dataset.leadPending;
				link.removeAttribute( 'aria-busy' );
			} );
	} );

	document.addEventListener( 'designIntereraLeadSubmitted', function ( event ) {
		var data = event.detail && event.detail.response ? event.detail.response : {};
		var messengers = data.messengers || {};
		var preferred = data.preferred_messenger || '';
		var config = window.designIntereraLeadCrm || {};
		var preferredAction = messengers[ preferred ] || messengers.telegram || messengers.max || null;

		if ( ! preferredAction || ! preferredAction.url ) {
			return;
		}

		if ( config.redirectAfterSubmit ) {
			window.location.href = preferredAction.url;
			return;
		}

		window.requestAnimationFrame( function () {
			var dialog = document.querySelector( '.lead-success-modal--active .lead-success-modal__dialog' );

			if ( ! dialog || dialog.querySelector( '.lead-crm-success-actions' ) ) {
				return;
			}

			var actions = document.createElement( 'div' );
			actions.className = 'lead-crm-success-actions';
			Object.keys( messengers ).forEach( function ( key ) {
				var messenger = messengers[ key ];
				if ( ! messenger || ! messenger.url ) {
					return;
				}
				var link = document.createElement( 'a' );
				link.className = 'lead-crm-success-action lead-crm-success-action--' + key;
				link.href = messenger.url;
				link.target = '_blank';
				link.rel = 'noopener';
				link.textContent = messenger.label || key;
				actions.appendChild( link );
			} );
			dialog.appendChild( actions );
		} );
	} );
}() );
