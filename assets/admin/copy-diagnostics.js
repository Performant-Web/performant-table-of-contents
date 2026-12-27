( function () {
	var button = document.getElementById( 'perftoc-copy-diagnostics' );
	var box = document.getElementById( 'perftoc-diagnostics' );
	var status = document.getElementById( 'perftoc-copy-status' );
	if ( ! button || ! box || ! navigator.clipboard ) {
		return;
	}
	button.addEventListener( 'click', function () {
		box.select();
		navigator.clipboard.writeText( box.value ).then( function () {
			status.textContent = status.getAttribute( 'data-done' );
		} );
	} );
} )();
