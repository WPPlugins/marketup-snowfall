/* MarketUp Snowfall – settings page. */
jQuery( function ( $ ) {
	$( '.mksnow-color' ).wpColorPicker();

	var $source = $( '#mksnow-music_source' );
	var $custom = $( '.mksnow-custom-song' );
	var $builtin = $( '.mksnow-builtin-song' );
	function toggleCustom() {
		var custom = 'custom' === $source.val();
		$custom.toggle( custom );
		$builtin.toggle( ! custom );
	}
	$source.on( 'change', toggleCustom );
	toggleCustom();

	var frame;
	$( '.mksnow-pick' ).on( 'click', function ( e ) {
		e.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: mksnowAdmin.pick,
				button: { text: mksnowAdmin.use },
				library: { type: 'audio' },
				multiple: true,
			} );
			frame.on( 'select', function () {
				var $box = $( '#mksnow-music_urls' );
				var lines = $box.val().split( /\r?\n/ ).filter( Boolean );
				frame.state().get( 'selection' ).each( function ( att ) {
					var url = att.toJSON().url;
					if ( lines.indexOf( url ) === -1 ) {
						lines.push( url );
					}
				} );
				$box.val( lines.join( '\n' ) );
			} );
		}
		frame.open();
	} );
} );
