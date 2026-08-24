( function () {
	const activeClass = 'site-modal--active';
	let activeModal = null;

	const getLeadConfig = () => window.designIntereraLeads || {};
	let successTimer = null;

	const formatRuPhone = ( value ) => {
		let digits = value.replace( /\D/g, '' );

		if ( digits.startsWith( '8' ) ) {
			digits = `7${ digits.slice( 1 ) }`;
		}

		if ( ! digits.startsWith( '7' ) ) {
			digits = `7${ digits }`;
		}

		digits = digits.slice( 0, 11 );

		const national = digits.slice( 1 );
		let formatted = '+7';

		if ( national.length > 0 ) {
			formatted += ` (${ national.slice( 0, 3 ) }`;
		}

		if ( national.length >= 3 ) {
			formatted += ')';
		}

		if ( national.length > 3 ) {
			formatted += ` ${ national.slice( 3, 6 ) }`;
		}

		if ( national.length > 6 ) {
			formatted += `-${ national.slice( 6, 8 ) }`;
		}

		if ( national.length > 8 ) {
			formatted += `-${ national.slice( 8, 10 ) }`;
		}

		return formatted;
	};

	const applyPhoneMask = ( input ) => {
		if ( ! input || input.dataset.phoneMaskApplied ) {
			return;
		}

		input.dataset.phoneMaskApplied = 'true';
		input.setAttribute( 'inputmode', 'tel' );
		input.setAttribute( 'autocomplete', 'tel' );

		input.addEventListener( 'focus', () => {
			if ( '' === input.value.trim() ) {
				input.value = '+7';
			}
		} );

		input.addEventListener( 'input', () => {
			input.value = formatRuPhone( input.value );
		} );

		input.addEventListener( 'blur', () => {
			if ( '+7' === input.value.trim() ) {
				input.value = '';
			}
		} );

		if ( input.value ) {
			input.value = formatRuPhone( input.value );
		}
	};

	const initPhoneMasks = ( root = document ) => {
		root.querySelectorAll( 'input[type="tel"]' ).forEach( applyPhoneMask );
	};

	const closeModal = () => {
		if ( ! activeModal ) {
			return;
		}

		activeModal.classList.remove( activeClass );
		activeModal.setAttribute( 'aria-hidden', 'true' );
		document.body.classList.remove( 'site-modal-open' );
		activeModal = null;
	};

	const normalizeTriggerTitle = ( trigger ) => {
		if ( ! trigger ) {
			return '';
		}

		return ( trigger.getAttribute( 'data-modal-title' ) || trigger.textContent || trigger.getAttribute( 'aria-label' ) || '' )
			.replace( /\s+/g, ' ' )
			.trim();
	};

	const updateModalTitle = ( modal, title ) => {
		const dialog = modal.querySelector( '.site-modal__dialog' );
		let titleElement = modal.querySelector( '.site-modal__title' );

		if ( ! titleElement && title && dialog ) {
			titleElement = document.createElement( 'h2' );
			titleElement.className = 'site-modal__title';
			dialog.insertBefore( titleElement, dialog.querySelector( '.site-modal__form' ) );
		}

		if ( ! titleElement ) {
			return;
		}

		if ( undefined === titleElement.dataset.originalTitleHtml ) {
			titleElement.dataset.originalTitleHtml = titleElement.innerHTML;
		}

		if ( title ) {
			titleElement.textContent = title;
			return;
		}

		titleElement.innerHTML = titleElement.dataset.originalTitleHtml;
	};

	const getModalActionText = ( title ) => {
		const normalizedTitle = ( title || '' ).toLocaleLowerCase( 'ru-RU' );

		if ( /расч[её]т/.test( normalizedTitle ) ) {
			return 'Получить расчет';
		}

		if ( normalizedTitle.includes( 'стоимост' ) ) {
			return 'Получить стоимость';
		}

		if ( normalizedTitle.includes( 'консультац' ) ) {
			return 'Получить консультацию';
		}

		if ( normalizedTitle.includes( 'дизайнер' ) ) {
			return 'Подобрать дизайнера';
		}

		if ( normalizedTitle.includes( 'проект' ) ) {
			return 'Обсудить проект';
		}

		return 'Получить результат';
	};

	const updateModalActionLabels = ( modal, title ) => {
		const actionText = getModalActionText( title );

		[ 'telegram', 'max' ].forEach( ( messenger ) => {
			const label = modal.querySelector( `.messenger-submit--${ messenger } span` );

			if ( ! label ) {
				return;
			}

			if ( undefined === label.dataset.originalLabel ) {
				label.dataset.originalLabel = label.textContent.trim();
			}

			label.textContent = title
				? `${ actionText } в ${ 'max' === messenger ? 'MAX' : 'Telegram' }`
				: label.dataset.originalLabel;
		} );
	};

	const openModal = ( modal, triggerTitle = '' ) => {
		if ( ! modal ) {
			return;
		}

		closeModal();
		updateModalTitle( modal, triggerTitle );
		updateModalActionLabels( modal, triggerTitle );
		activeModal = modal;
		activeModal.classList.add( activeClass );
		activeModal.setAttribute( 'aria-hidden', 'false' );
		document.body.classList.add( 'site-modal-open' );

		const firstInput = activeModal.querySelector( 'input, button, textarea, select, a[href]' );

		if ( firstInput ) {
			firstInput.focus( { preventScroll: true } );
		}
	};

	const closeSuccessModal = () => {
		const modal = document.querySelector( '.lead-success-modal' );

		if ( successTimer ) {
			window.clearTimeout( successTimer );
			successTimer = null;
		}

		if ( ! modal ) {
			return;
		}

		modal.classList.remove( 'lead-success-modal--active' );
		window.setTimeout( () => {
			modal.remove();
		}, 250 );
	};

	const showSuccessModal = ( text ) => {
		closeSuccessModal();

		const modal = document.createElement( 'div' );
		const overlay = document.createElement( 'div' );
		const dialog = document.createElement( 'div' );
		const closeButton = document.createElement( 'button' );
		const icon = document.createElement( 'div' );
		const title = document.createElement( 'div' );

		modal.className = 'lead-success-modal';
		modal.setAttribute( 'role', 'status' );
		modal.setAttribute( 'aria-live', 'polite' );

		overlay.className = 'lead-success-modal__overlay';
		overlay.setAttribute( 'data-lead-success-close', '' );

		dialog.className = 'lead-success-modal__dialog';

		closeButton.className = 'lead-success-modal__close';
		closeButton.type = 'button';
		closeButton.setAttribute( 'data-lead-success-close', '' );
		closeButton.setAttribute( 'aria-label', 'Закрыть' );

		icon.className = 'lead-success-modal__icon';
		icon.setAttribute( 'aria-hidden', 'true' );
		icon.textContent = '✓';

		title.className = 'lead-success-modal__title';
		title.textContent = text;

		dialog.append( closeButton, icon, title );
		modal.append( overlay, dialog );

		document.body.appendChild( modal );
		window.requestAnimationFrame( () => {
			modal.classList.add( 'lead-success-modal--active' );
		} );

		successTimer = window.setTimeout( closeSuccessModal, 3200 );
	};

	document.addEventListener( 'click', ( event ) => {
		const formButton = event.target.closest( 'form a.button, form a.btn' );

		if ( formButton ) {
			const form = formButton.closest( 'form' );

			if ( form && ! form.checkValidity() ) {
				event.preventDefault();
				form.reportValidity();
				return;
			}
		}

		const closeButton = event.target.closest( '[data-modal-close]' );

		if ( closeButton ) {
			event.preventDefault();
			closeModal();
			return;
		}

		if ( event.target.closest( '[data-lead-success-close]' ) ) {
			event.preventDefault();
			closeSuccessModal();
			return;
		}

		const trigger = event.target.closest( 'a[href^="#"]' );

		if ( ! trigger ) {
			return;
		}

		const modal = document.querySelector( trigger.getAttribute( 'href' ) );

		if ( ! modal || ! modal.classList.contains( 'site-modal' ) ) {
			return;
		}

		event.preventDefault();
		openModal( modal, normalizeTriggerTitle( trigger ) );
	} );

	document.addEventListener( 'DOMContentLoaded', () => {
		initPhoneMasks();
	} );

	document.addEventListener( 'focusin', ( event ) => {
		if ( event.target.matches( 'input[type="tel"]' ) ) {
			applyPhoneMask( event.target );
		}
	} );

	document.addEventListener( 'submit', ( event ) => {
		const form = event.target.closest( '[data-lead-form]' );

		if ( ! form ) {
			return;
		}

		if ( ! form.checkValidity() ) {
			event.preventDefault();
			form.reportValidity();
			return;
		}

		event.preventDefault();

		const config = getLeadConfig();

		if ( ! config.ajaxUrl || ! config.nonce ) {
			return;
		}

		const submitButton = event.submitter instanceof HTMLElement ? event.submitter : form.querySelector( '[type="submit"]' );
		const initialButtonText = submitButton ? submitButton.textContent : '';
		const message = form.querySelector( '[data-lead-message]' ) || document.createElement( 'div' );
		const formData = new FormData( form );

		if ( submitButton && submitButton.name ) {
			formData.set( submitButton.name, submitButton.value );
		}

		formData.append( 'action', 'design_interera_submit_lead' );
		formData.append( 'nonce', config.nonce );

		message.textContent = '';
		message.classList.remove( 'lead-form-message--success', 'lead-form-message--error' );
		form.classList.add( 'lead-form--sending' );

		if ( submitButton ) {
			submitButton.disabled = true;
			submitButton.dataset.initialText = initialButtonText;
			submitButton.textContent = 'Отправляем...';
		}

		fetch( config.ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin',
		} )
			.then( ( response ) => response.json() )
			.then( ( response ) => {
				const fallbackSuccess = form.dataset.successMessage || '';
				const responseMessage = response && response.data && response.data.message ? response.data.message : '';

				if ( response && response.success ) {
					const successText = fallbackSuccess || responseMessage;
					const crmConfig = window.designIntereraLeadCrm || {};
					const messengers = response.data && response.data.messengers ? response.data.messengers : {};
					const preferredMessenger = response.data && response.data.preferred_messenger ? response.data.preferred_messenger : '';
					const preferredAction = messengers[ preferredMessenger ] || messengers.telegram || messengers.max || null;

					if ( message.parentNode ) {
						message.remove();
					}

					form.reset();

					if ( form.closest( '.site-modal' ) ) {
						closeModal();
					}

					document.dispatchEvent(
						new CustomEvent( 'designIntereraLeadSubmitted', {
							detail: {
								form,
								response: response.data || {},
							},
						} )
					);

					if ( ! ( crmConfig.redirectAfterSubmit && preferredAction && preferredAction.url ) ) {
						showSuccessModal( successText );
					}
					return;
				}

				if ( ! message.parentNode ) {
					message.className = 'lead-form-message';
					message.setAttribute( 'data-lead-message', '' );
					form.appendChild( message );
				}

				message.textContent = responseMessage || config.error;
				message.classList.add( 'lead-form-message--error' );
			} )
			.catch( () => {
				if ( ! message.parentNode ) {
					message.className = 'lead-form-message';
					message.setAttribute( 'data-lead-message', '' );
					form.appendChild( message );
				}

				message.textContent = config.error;
				message.classList.add( 'lead-form-message--error' );
			} )
			.finally( () => {
				form.classList.remove( 'lead-form--sending' );

				if ( submitButton ) {
					submitButton.disabled = false;
					submitButton.textContent = submitButton.dataset.initialText || initialButtonText;
					delete submitButton.dataset.initialText;
				}
			} );
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' === event.key ) {
			closeModal();
			closeSuccessModal();
		}
	} );
}() );
