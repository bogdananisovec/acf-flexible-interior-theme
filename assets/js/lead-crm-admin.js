( function () {
	var config = window.designIntereraLeadCrmAdmin || {};
	var thread = document.querySelector( '[data-lead-crm-thread]' );

	if ( ! thread || ! config.ajaxUrl || ! config.nonce ) {
		return;
	}

	var leadId = thread.getAttribute( 'data-lead-id' );
	var interval = parseInt( config.interval, 10 ) || 4000;
	var isLoading = false;
	var replyField = document.getElementById( 'lead-crm-reply' );
	var replyButton = document.querySelector( '[data-lead-crm-send-reply]' );
	var replyStatus = document.querySelector( '[data-lead-crm-reply-status]' );

	if ( ! leadId ) {
		return;
	}

	function isNearBottom() {
		return thread.scrollHeight - thread.scrollTop - thread.clientHeight < 80;
	}

	function scrollToBottom() {
		thread.scrollTop = thread.scrollHeight;
	}

	function refreshMessages() {
		if ( isLoading || document.hidden ) {
			return;
		}

		isLoading = true;

		var formData = new FormData();
		formData.append( 'action', 'design_interera_lead_crm_get_messages' );
		formData.append( 'nonce', config.nonce );
		formData.append( 'lead_id', leadId );

		fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( response ) {
				var data = response && response.data ? response.data : {};
				var currentCount = parseInt( thread.getAttribute( 'data-message-count' ), 10 ) || 0;
				var nextCount = parseInt( data.count, 10 ) || 0;
				var shouldStickToBottom = isNearBottom();

				if ( ! response.success || ! data.html || nextCount === currentCount ) {
					return;
				}

				thread.innerHTML = data.html;
				thread.setAttribute( 'data-message-count', String( nextCount ) );

				if ( shouldStickToBottom || nextCount > currentCount ) {
					scrollToBottom();
				}
			} )
			.catch( function () {} )
			.finally( function () {
				isLoading = false;
			} );
	}

	function setReplyState( isSending, text, isError ) {
		if ( replyButton ) {
			replyButton.disabled = isSending;
			replyButton.textContent = isSending ? 'Отправляем...' : 'Отправить ответ';
		}

		if ( replyStatus ) {
			replyStatus.textContent = text || '';
			replyStatus.classList.toggle( 'lead-crm-reply-status--error', !! isError );
		}
	}

	function sendReply() {
		var reply = replyField ? replyField.value.trim() : '';

		if ( ! reply ) {
			setReplyState( false, 'Введите текст ответа.', true );
			return;
		}

		setReplyState( true, '', false );

		var formData = new FormData();
		formData.append( 'action', 'design_interera_lead_crm_send_reply' );
		formData.append( 'nonce', config.nonce );
		formData.append( 'lead_id', leadId );
		formData.append( 'reply', reply );

		fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( response ) {
				var data = response && response.data ? response.data : {};

				if ( ! response.success ) {
					setReplyState( false, data.message || 'Не удалось отправить ответ.', true );
					return;
				}

				if ( data.html ) {
					thread.innerHTML = data.html;
					thread.setAttribute( 'data-message-count', String( parseInt( data.count, 10 ) || 0 ) );
					scrollToBottom();
				}

				if ( replyField ) {
					replyField.value = '';
				}

				setReplyState( false, data.message || 'Ответ отправлен.', !! data.error );
			} )
			.catch( function () {
				setReplyState( false, 'Не удалось отправить ответ.', true );
			} );
	}

	if ( replyButton ) {
		replyButton.addEventListener( 'click', sendReply );
	}

	if ( replyField ) {
		replyField.addEventListener( 'keydown', function ( event ) {
			if ( ( event.ctrlKey || event.metaKey ) && 'Enter' === event.key ) {
				event.preventDefault();
				sendReply();
			}
		} );
	}

	window.setInterval( refreshMessages, interval );
	document.addEventListener( 'visibilitychange', refreshMessages );
}() );
