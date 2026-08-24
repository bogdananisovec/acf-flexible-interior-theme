( function () {
	if ( 'function' !== typeof window.GLightbox ) {
		return;
	}

	window.GLightbox( {
		selector: '.object-lightbox',
		touchNavigation: true,
		loop: true,
		zoomable: true,
		draggable: true,
		openEffect: 'fade',
		closeEffect: 'fade',
		slideEffect: 'slide'
	} );
}() );
