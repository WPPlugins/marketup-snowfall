/*!
 * MarketUp Snowfall 1.5.0 – https://marketup.gr
 * Canvas snowfall + Christmas music button. No dependencies.
 */
( function () {
	'use strict';

	var C = window.mksnowConfig;
	if ( ! C || window.mksnowLoaded ) {
		return;
	}
	window.mksnowLoaded = true;

	var doc = document;
	var win = window;
	var Z = 2147483000;

	function mq( q ) {
		return !! ( win.matchMedia && win.matchMedia( q ).matches );
	}
	var store = {
		get: function ( k ) {
			try {
				return win.localStorage.getItem( k );
			} catch ( e ) {
				return null;
			}
		},
		set: function ( k, v ) {
			try {
				if ( null === v ) {
					win.localStorage.removeItem( k );
				} else {
					win.localStorage.setItem( k, v );
				}
			} catch ( e ) {}
		},
	};

	var isMobile = mq( '(max-width: 767px)' );
	var reduceMotion = mq( '(prefers-reduced-motion: reduce)' );
	var snowPossible = ( C.showMobile || ! isMobile ) && ( isMobile ? C.flakesMob : C.flakes ) > 0;

	/* ------------------------------------------------------------------ */
	/* Snow                                                                */
	/* ------------------------------------------------------------------ */

	var Snow = ( function () {
		var SIZES = { small: [ 1.2, 3 ], medium: [ 1.8, 4.4 ], large: [ 2.6, 6.2 ] };
		var SPEEDS = { slow: 0.55, normal: 1, fast: 1.6 };
		var WINDS = { none: 0, light: 0.25, medium: 0.7, strong: 1.6 };
		var BUCKETS = 8;

		var canvas, ctx, W, H, dpr, raf = 0, last = 0, t0 = 0, running = false;
		var flakes = [];
		var sprites = { dots: [], crystals: [] };
		var size = SIZES[ C.size ] || SIZES.medium;
		var speed = SPEEDS[ C.speed ] || 1;
		var wind = WINDS[ C.wind ] || 0;

		function rand( a, b ) {
			return a + Math.random() * ( b - a );
		}

		function radiusFor( i ) {
			return size[ 0 ] + ( size[ 1 ] - size[ 0 ] ) * ( i / ( BUCKETS - 1 ) );
		}

		// Pre-render every flake shape once; drawing images is far cheaper than paths.
		function buildSprites() {
			sprites = { dots: [], crystals: [] };
			for ( var i = 0; i < BUCKETS; i++ ) {
				var r = radiusFor( i );
				sprites.dots.push( sprite( r, drawDot ) );
				sprites.crystals.push( sprite( r * 2.3, drawCrystal ) );
			}
		}

		function sprite( r, draw ) {
			var pad = 3;
			var s = Math.ceil( ( r + pad ) * 2 * dpr );
			var c = doc.createElement( 'canvas' );
			c.width = c.height = s;
			var x = c.getContext( '2d' );
			x.scale( dpr, dpr );
			x.translate( s / dpr / 2, s / dpr / 2 );
			draw( x, r );
			return { img: c, half: s / dpr / 2 };
		}

		function drawDot( x, r ) {
			if ( C.outline ) {
				x.beginPath();
				x.arc( 0, 0, r + 1.3, 0, Math.PI * 2 );
				x.fillStyle = 'rgba(60,80,110,0.42)';
				x.fill();
			}
			var g = x.createRadialGradient( 0, 0, 0, 0, 0, r );
			g.addColorStop( 0, C.color );
			g.addColorStop( 0.75, C.color );
			g.addColorStop( 1, hexA( C.color, 0.35 ) );
			x.beginPath();
			x.arc( 0, 0, r, 0, Math.PI * 2 );
			x.fillStyle = g;
			x.fill();
		}

		function drawCrystal( x, r ) {
			function arms( width, color ) {
				x.strokeStyle = color;
				x.lineWidth = width;
				x.lineCap = 'round';
				for ( var a = 0; a < 6; a++ ) {
					x.save();
					x.rotate( ( a * Math.PI ) / 3 );
					x.beginPath();
					x.moveTo( 0, 0 );
					x.lineTo( 0, -r );
					x.moveTo( 0, -r * 0.55 );
					x.lineTo( -r * 0.28, -r * 0.78 );
					x.moveTo( 0, -r * 0.55 );
					x.lineTo( r * 0.28, -r * 0.78 );
					x.stroke();
					x.restore();
				}
			}
			var w = Math.max( 1.1, r / 5 );
			if ( C.outline ) {
				arms( w + 2, 'rgba(60,80,110,0.42)' );
			}
			arms( w, C.color );
		}

		function hexA( hex, a ) {
			var h = hex.replace( '#', '' );
			if ( 3 === h.length ) {
				h = h[ 0 ] + h[ 0 ] + h[ 1 ] + h[ 1 ] + h[ 2 ] + h[ 2 ];
			}
			var n = parseInt( h, 16 );
			return 'rgba(' + ( ( n >> 16 ) & 255 ) + ',' + ( ( n >> 8 ) & 255 ) + ',' + ( n & 255 ) + ',' + a + ')';
		}

		function makeFlake( anywhere ) {
			var b = Math.floor( Math.pow( Math.random(), 1.25 ) * BUCKETS ); // More small flakes than big ones.
			var depth = ( b + 1 ) / BUCKETS; // Bigger = closer = faster.
			var crystal = 'crystals' === C.style || ( 'mixed' === C.style && Math.random() < 0.3 );
			return {
				x: rand( 0, W ),
				y: anywhere ? rand( -H * 0.25, H ) : rand( -40, -10 ),
				b: b,
				s: crystal ? 'crystals' : 'dots',
				vy: ( 0.35 + depth * 0.9 ) * speed * rand( 0.8, 1.2 ),
				amp: rand( 0.2, 0.7 ) * depth,
				ph: rand( 0, Math.PI * 2 ),
				fr: rand( 0.008, 0.025 ),
				a: C.opacity * rand( 0.75, 1 ) * ( 0.75 + depth * 0.25 ),
				d: depth,
			};
		}

		function resize() {
			W = win.innerWidth;
			H = win.innerHeight;
			canvas.width = Math.round( W * dpr );
			canvas.height = Math.round( H * dpr );
			ctx.setTransform( dpr, 0, 0, dpr, 0, 0 );
		}

		function frame( now ) {
			raf = win.requestAnimationFrame( frame );
			var dt = Math.min( 50, now - ( last || now ) ) / 16.667;
			last = now;
			var fade = Math.min( 1, ( now - t0 ) / 1500 );
			var gust = wind * ( 1 + Math.sin( now / 3800 ) * 0.6 );

			ctx.clearRect( 0, 0, W, H );
			for ( var i = 0; i < flakes.length; i++ ) {
				var f = flakes[ i ];
				f.ph += f.fr * dt;
				f.y += f.vy * dt;
				f.x += ( gust * f.d + Math.sin( f.ph ) * f.amp ) * dt;
				var sp = sprites[ f.s ][ f.b ];
				if ( f.y - sp.half > H ) {
					flakes[ i ] = f = makeFlake( false );
					sp = sprites[ f.s ][ f.b ];
				}
				if ( f.x > W + sp.half ) {
					f.x = -sp.half;
				} else if ( f.x < -sp.half ) {
					f.x = W + sp.half;
				}
				ctx.globalAlpha = f.a * fade;
				ctx.drawImage( sp.img, f.x - sp.half, f.y - sp.half, sp.half * 2, sp.half * 2 );
			}
		}

		var resizeTimer;
		function onResize() {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( resize, 150 );
		}

		function onVisibility() {
			if ( ! running ) {
				return;
			}
			if ( doc.hidden ) {
				win.cancelAnimationFrame( raf );
				raf = 0;
			} else if ( ! raf ) {
				last = 0;
				raf = win.requestAnimationFrame( frame );
			}
		}

		function start() {
			if ( running ) {
				return;
			}
			if ( ! canvas ) {
				canvas = doc.createElement( 'canvas' );
				canvas.className = 'mksnow-canvas';
				canvas.setAttribute( 'aria-hidden', 'true' );
				canvas.setAttribute( 'role', 'presentation' );
				ctx = canvas.getContext( '2d' );
				if ( ! ctx ) {
					return;
				}
				dpr = Math.min( win.devicePixelRatio || 1, isMobile ? 1.5 : 2 );
				doc.body.appendChild( canvas );
				resize();
				buildSprites();
				win.addEventListener( 'resize', onResize, { passive: true } );
				doc.addEventListener( 'visibilitychange', onVisibility );
			}
			var n = isMobile ? C.flakesMob : C.flakes;
			flakes = [];
			for ( var i = 0; i < n; i++ ) {
				flakes.push( makeFlake( true ) );
			}
			canvas.style.display = '';
			running = true;
			last = 0;
			t0 = win.performance && performance.now ? performance.now() : 0;
			raf = win.requestAnimationFrame( function ( now ) {
				t0 = now;
				frame( now );
			} );
		}

		function stop() {
			running = false;
			win.cancelAnimationFrame( raf );
			raf = 0;
			if ( canvas ) {
				ctx.clearRect( 0, 0, W, H );
				canvas.style.display = 'none';
			}
		}

		return {
			start: start,
			stop: stop,
			isRunning: function () {
				return running;
			},
		};
	} )();

	/* ------------------------------------------------------------------ */
	/* Music                                                               */
	/* ------------------------------------------------------------------ */

	// Public-domain melodies, played by the browser as a music box.
	// Tokens are note:beats (R = rest); "|" marks bars and is only for reading.
	var SONGS = {
		// James Lord Pierpont, 1857 (chorus).
		jingle: {
			t: 0.3,
			m: 'E5:1 E5:1 E5:2|E5:1 E5:1 E5:2|E5:1 G5:1 C5:1.5 D5:.5|E5:4|' +
				'F5:1 F5:1 F5:1.5 F5:.5|F5:1 E5:1 E5:1 E5:.5 E5:.5|E5:1 D5:1 D5:1 E5:1|D5:2 G5:2|' +
				'E5:1 E5:1 E5:2|E5:1 E5:1 E5:2|E5:1 G5:1 C5:1.5 D5:.5|E5:4|' +
				'F5:1 F5:1 F5:1.5 F5:.5|F5:1 E5:1 E5:1 E5:.5 E5:.5|G5:1 G5:1 F5:1 D5:1|C5:4',
			b: 'C3:2 G3:2|C3:2 G3:2|C3:2 G3:2|C3:2 G3:2|F3:2 C3:2|C3:2 G3:2|D3:2 A3:2|G3:2 D3:2|' +
				'C3:2 G3:2|C3:2 G3:2|C3:2 G3:2|C3:2 G3:2|F3:2 C3:2|C3:2 G3:2|G3:2 D3:2|C3:2 G3:2',
		},
		// Traditional English carol.
		wish: {
			t: 0.36,
			// Played twice; the second time the last bar leads back in.
			m: 'D5:1|' + 'G5:1 G5:.5 A5:.5 G5:.5 F#5:.5|E5:1 E5:1 E5:1|A5:1 A5:.5 B5:.5 A5:.5 G5:.5|F#5:1 D5:1 D5:1|' +
				'B5:1 B5:.5 C6:.5 B5:.5 A5:.5|G5:1 E5:1 D5:.5 D5:.5|E5:1 A5:1 F#5:1|' + 'G5:2 D5:1|' +
				'G5:1 G5:.5 A5:.5 G5:.5 F#5:.5|E5:1 E5:1 E5:1|A5:1 A5:.5 B5:.5 A5:.5 G5:.5|F#5:1 D5:1 D5:1|' +
				'B5:1 B5:.5 C6:.5 B5:.5 A5:.5|G5:1 E5:1 D5:.5 D5:.5|E5:1 A5:1 F#5:1|' + 'G5:3',
			b: 'R:1|' + 'G3:3|C3:3|A3:3|D3:3|E3:3|C3:3|D3:3|' + 'G3:3|' + 'G3:3|C3:3|A3:3|D3:3|E3:3|C3:3|D3:3|' + 'G3:3',
		},
		// Traditional Welsh.
		deck: {
			t: 0.3,
			m: 'G5:1.5 F5:.5 E5:1 D5:1|C5:1 D5:1 E5:1 C5:1|D5:.5 E5:.5 F5:.5 D5:.5 E5:1.5 D5:.5|C5:1 B4:1 C5:2|' +
				'G5:1.5 F5:.5 E5:1 D5:1|C5:1 D5:1 E5:1 C5:1|D5:.5 E5:.5 F5:.5 D5:.5 E5:1.5 D5:.5|C5:1 B4:1 C5:2|' +
				'D5:1.5 E5:.5 F5:1 D5:1|E5:1.5 F5:.5 G5:1 D5:1|E5:.5 F#5:.5 G5:1 A5:.5 B5:.5 C6:1|B5:1 A5:1 G5:2|' +
				'G5:1.5 F5:.5 E5:1 D5:1|C5:1 D5:1 E5:1 C5:1|A5:.5 A5:.5 A5:.5 A5:.5 G5:1.5 F5:.5|E5:1 D5:1 C5:2',
			b: 'C3:2 G3:2|F3:2 C3:2|G3:2 C3:2|G3:2 C3:2|C3:2 G3:2|F3:2 C3:2|G3:2 C3:2|G3:2 C3:2|' +
				'G3:2 D3:2|C3:2 G3:2|D3:2 D3:2|G3:2 G3:2|C3:2 G3:2|F3:2 C3:2|F3:2 C3:2|G3:2 C3:2',
		},
		// Franz Xaver Gruber, 1818.
		silent: {
			t: 0.45,
			m: 'G5:1.5 A5:.5 G5:1|E5:3|G5:1.5 A5:.5 G5:1|E5:3|D6:2 D6:1|B5:3|C6:2 C6:1|G5:3|' +
				'A5:2 A5:1|C6:1.5 B5:.5 A5:1|G5:1.5 A5:.5 G5:1|E5:3|A5:2 A5:1|C6:1.5 B5:.5 A5:1|G5:1.5 A5:.5 G5:1|E5:3|' +
				'D6:2 D6:1|F6:1.5 D6:.5 B5:1|C6:3|E6:3|C6:1 G5:1 E5:1|G5:1.5 F5:.5 D5:1|C5:3',
			b: 'C3:3|C3:3|C3:3|C3:3|G3:3|G3:3|C3:3|C3:3|F3:3|F3:3|C3:3|C3:3|F3:3|F3:3|C3:3|C3:3|' +
				'G3:3|G3:3|C3:3|C3:3|C3:3|G3:3|C3:3',
		},
		// John Mason Neale, 1853, to "Tempus adest floridum".
		wenceslas: {
			t: 0.32,
			m: 'G5:1 G5:1 G5:1 A5:1|G5:1 G5:1 D5:2|E5:1 D5:1 E5:1 F#5:1|G5:2 G5:2|' +
				'G5:1 G5:1 G5:1 A5:1|G5:1 G5:1 D5:2|E5:1 D5:1 E5:1 F#5:1|G5:2 G5:2|' +
				'D6:1 C6:1 B5:1 A5:1|B5:1 A5:1 G5:2|E5:1 D5:1 E5:1 F#5:1|G5:2 G5:2|' +
				'D5:1 D5:1 E5:1 F#5:1|G5:1 G5:1 A5:2|D6:1 C6:1 B5:1 A5:1|G5:2 C6:2|G5:4',
			b: 'G3:2 D3:2|G3:2 D3:2|C3:2 D3:2|G3:2 G3:2|G3:2 D3:2|G3:2 D3:2|C3:2 D3:2|G3:2 G3:2|' +
				'G3:2 D3:2|G3:2 D3:2|C3:2 D3:2|G3:2 G3:2|D3:2 D3:2|G3:2 D3:2|G3:2 D3:2|E3:2 C3:2|G3:4',
		},
	};
	var SONG_ORDER = [ 'jingle', 'wish', 'deck', 'silent', 'wenceslas' ];

	function noteFreq( n ) {
		var m = /^([A-G])([#b]?)(\d)$/.exec( n );
		var semis = { C: -9, D: -7, E: -5, F: -4, G: -2, A: 0, B: 2 }[ m[ 1 ] ] +
			( '#' === m[ 2 ] ? 1 : 'b' === m[ 2 ] ? -1 : 0 ) +
			( parseInt( m[ 3 ], 10 ) - 4 ) * 12;
		return 440 * Math.pow( 2, semis / 12 );
	}

	// Turn a song into a sorted list of { b: beat, f: Hz, d: beats, v: voice }.
	function compile( song ) {
		var ev = [];
		var len = 0;
		[ [ song.m, 'm' ], [ song.b, 'b' ] ].forEach( function ( part ) {
			var beat = 0;
			part[ 0 ].replace( /\|/g, ' ' ).split( /\s+/ ).forEach( function ( tok ) {
				if ( ! tok ) {
					return;
				}
				var p = tok.split( ':' );
				var d = parseFloat( p[ 1 ] );
				if ( 'R' !== p[ 0 ] ) {
					ev.push( { b: beat, f: noteFreq( p[ 0 ] ), d: d, v: part[ 1 ] } );
				}
				beat += d;
			} );
			len = Math.max( len, beat );
		} );
		ev.sort( function ( a, b ) {
			return a.b - b.b;
		} );
		return { ev: ev, len: len + 2, t: song.t }; // Two beats of silence before the next song.
	}

	var Music = ( function () {
		var playing = false;
		var LOOKAHEAD = 1.5; // Seconds scheduled ahead (survives background-tab timer throttling).

		// --- Built-in songs (Web Audio) ---
		var list = [];
		( C.songs || [] ).forEach( function ( k ) {
			if ( SONGS[ k ] ) {
				list.push( k );
			}
		} );
		if ( ! list.length ) {
			list = SONG_ORDER.slice();
		}
		var compiled = {};
		var ac = null, master = null, timer = 0, songAt = 0, idx = 0, songNo = 0, cur = null;

		// Remember where the visitor was in the playlist, so a new page starts the next song.
		songNo = parseInt( store.get( 'mksnow_song' ) || '0', 10 ) % list.length || 0;

		function song( n ) {
			var k = list[ n % list.length ];
			if ( ! compiled[ k ] ) {
				compiled[ k ] = compile( SONGS[ k ] );
			}
			return compiled[ k ];
		}

		// Music-box tone: a few sine partials with a quick attack and a long decay.
		function bell( t, f, vol, decay, partials ) {
			var g = ac.createGain();
			g.gain.setValueAtTime( 0.0001, t );
			g.gain.exponentialRampToValueAtTime( vol, t + 0.006 );
			g.gain.exponentialRampToValueAtTime( 0.0001, t + decay );
			g.connect( master );
			partials.forEach( function ( p ) {
				var o = ac.createOscillator();
				var pg = ac.createGain();
				o.type = p[ 2 ] || 'sine';
				o.frequency.value = f * p[ 0 ];
				pg.gain.value = p[ 1 ];
				o.connect( pg );
				pg.connect( g );
				o.start( t );
				o.stop( t + decay + 0.05 );
			} );
		}

		function schedule() {
			if ( ! ac ) {
				return;
			}
			var horizon = ac.currentTime + LOOKAHEAD;
			for ( ;; ) {
				if ( idx >= cur.ev.length ) {
					// Song finished: move to the next one.
					songAt += cur.len * cur.t;
					songNo = ( songNo + 1 ) % list.length;
					store.set( 'mksnow_song', String( songNo ) );
					cur = song( songNo );
					idx = 0;
				}
				var e = cur.ev[ idx ];
				var t = songAt + e.b * cur.t;
				if ( t > horizon ) {
					break;
				}
				if ( t >= ac.currentTime - 0.05 ) {
					if ( 'm' === e.v ) {
						bell( t, e.f, 0.32, 1.1 + e.d * cur.t, [ [ 1, 1 ], [ 2, 0.28 ], [ 3, 0.1 ], [ 4.2, 0.05 ] ] );
					} else {
						bell( t, e.f, 0.2, Math.min( 0.9, 0.3 + e.d * cur.t * 0.5 ), [ [ 1, 1, 'triangle' ], [ 2, 0.15 ] ] );
					}
				}
				idx++;
			}
		}

		function startSynth() {
			var AC = win.AudioContext || win.webkitAudioContext;
			if ( ! AC ) {
				return false;
			}
			ac = new AC();
			master = ac.createGain();
			master.gain.value = 0.0001;
			var comp = ac.createDynamicsCompressor();
			// A short echo gives the music box a little room.
			var delay = ac.createDelay();
			var fb = ac.createGain();
			var wet = ac.createGain();
			delay.delayTime.value = 0.19;
			fb.gain.value = 0.22;
			wet.gain.value = 0.18;
			master.connect( comp );
			master.connect( delay );
			delay.connect( fb );
			fb.connect( delay );
			delay.connect( wet );
			wet.connect( comp );
			comp.connect( ac.destination );
			if ( ac.resume ) {
				ac.resume();
			}
			master.gain.exponentialRampToValueAtTime( Math.max( 0.001, C.volume ), ac.currentTime + 0.4 );
			songAt = ac.currentTime + 0.12;
			cur = song( songNo );
			idx = 0;
			schedule();
			timer = setInterval( schedule, 200 );
			return true;
		}

		function stopSynth() {
			clearInterval( timer );
			if ( ! ac ) {
				return;
			}
			var a = ac;
			var g = master;
			try {
				g.gain.cancelScheduledValues( a.currentTime );
				g.gain.setValueAtTime( g.gain.value, a.currentTime );
				g.gain.exponentialRampToValueAtTime( 0.0001, a.currentTime + 0.3 );
			} catch ( e ) {}
			setTimeout( function () {
				if ( a.close ) {
					a.close();
				}
			}, 400 );
			ac = null;
			// Next press starts the following song.
			songNo = ( songNo + 1 ) % list.length;
			store.set( 'mksnow_song', String( songNo ) );
		}

		// --- Own MP3 files ---
		var urls = ( C.musicUrls || [] ).filter( Boolean );
		var audio = null;
		var track = 0;
		var failed = 0;

		function loadTrack( onFail ) {
			audio.src = urls[ track ];
			audio.loop = 1 === urls.length;
			var p = audio.play();
			if ( p && p.catch ) {
				p.catch( function ( err ) {
					// The browser refused to start sound (no interaction yet): stay silent.
					if ( err && 'NotAllowedError' === err.name ) {
						playing = false;
						onFail();
						return;
					}
					// Skip a broken file; give up when none of them play.
					failed++;
					if ( failed < urls.length && playing ) {
						track = ( track + 1 ) % urls.length;
						loadTrack( onFail );
					} else {
						playing = false;
						onFail();
					}
				} );
			}
		}

		function playFiles( onFail ) {
			if ( ! audio ) {
				audio = new Audio();
				audio.preload = 'none';
				audio.addEventListener( 'ended', function () {
					if ( playing && urls.length > 1 ) {
						track = ( track + 1 ) % urls.length;
						failed = 0;
						loadTrack( onFail );
					}
				} );
				audio.addEventListener( 'playing', function () {
					failed = 0;
				} );
			}
			audio.volume = Math.min( 1, C.volume );
			if ( audio.src && audio.paused && audio.currentTime > 0 ) {
				audio.play();
			} else {
				loadTrack( onFail );
			}
			return true;
		}

		// Quietly undo a start the browser did not allow (no song skip, no fade).
		function abortSynth() {
			clearInterval( timer );
			if ( ac ) {
				try {
					ac.close();
				} catch ( e ) {}
				ac = null;
			}
			playing = false;
		}

		return {
			play: function ( onFail ) {
				playing = true;
				playing = urls.length ? playFiles( onFail ) : startSynth();
				return playing;
			},
			// Try to start when the page opens. Browsers usually block sound until the
			// visitor interacts with the site; then nothing plays and only the button starts it.
			tryAutoplay: function ( onStarted, onBlocked ) {
				var done = false;
				function started() {
					if ( ! done ) {
						done = true;
						onStarted();
					}
				}
				function blocked() {
					if ( ! done ) {
						done = true;
						onBlocked();
					}
				}
				if ( urls.length ) {
					playing = true;
					playFiles( blocked );
					audio.addEventListener( 'playing', started, { once: true } );
					return;
				}
				if ( ! startSynth() ) {
					playing = false;
					blocked();
					return;
				}
				setTimeout( function () {
					if ( ac && 'running' === ac.state ) {
						started();
					} else {
						abortSynth();
						blocked();
					}
				}, 300 );
			},
			stop: function () {
				playing = false;
				if ( audio ) {
					audio.pause();
				}
				stopSynth();
			},
			isPlaying: function () {
				return playing;
			},
		};
	} )();

	/* ------------------------------------------------------------------ */
	/* Buttons                                                             */
	/* ------------------------------------------------------------------ */

	var ICONS = {
		note: '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
		flake: '<path d="M12 2v20M2 12h20M4.9 4.9l14.2 14.2M19.1 4.9 4.9 19.1"/><path d="m9 3 3 2 3-2M9 21l3-2 3 2M3 9l2 3-2 3M21 9l-2 3 2 3"/>',
		slash: '<path class="mksnow-slash" d="M3 3l18 18"/>',
	};

	function css() {
		var side = 'bottom-right' === C.position ? 'right' : 'left';
		var s = doc.createElement( 'style' );
		s.id = 'mksnow-css';
		s.textContent =
			'.mksnow-canvas{position:fixed;top:0;left:0;width:100vw;height:100vh;pointer-events:none;z-index:' + Z + ';}' +
			'.mksnow-ui{position:fixed;' + side + ':16px;bottom:' + ( C.offset | 0 ) + 'px;bottom:calc(' + ( C.offset | 0 ) + 'px + env(safe-area-inset-bottom,0px));z-index:' + ( Z + 1 ) + ';display:flex;gap:8px;margin:0;padding:0;}' +
			'.mksnow-ui .mksnow-btn{all:unset;box-sizing:border-box;width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;' +
			'background:rgba(22,32,52,.78);color:#fff;box-shadow:0 2px 10px rgba(0,0,0,.28);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);transition:transform .15s ease,background .15s ease;}' +
			'.mksnow-ui .mksnow-btn:hover{transform:scale(1.07);background:rgba(22,32,52,.92);}' +
			'.mksnow-ui .mksnow-btn:focus-visible{outline:3px solid #fff;outline-offset:2px;box-shadow:0 0 0 6px rgba(22,32,52,.9);}' +
			'.mksnow-ui .mksnow-btn svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;display:block;pointer-events:none;}' +
			'.mksnow-ui .mksnow-btn[aria-pressed="true"] .mksnow-slash{display:none;}' +
			'.mksnow-ui .mksnow-music[aria-pressed="true"]{background:rgba(196,30,58,.9);}' +
			'.mksnow-ui .mksnow-music[aria-pressed="false"] .mksnow-slash{display:none;}' +
			'.mksnow-ui .mksnow-music.mksnow-hint{animation:mksnow-pulse 1.8s ease-in-out 3;}' +
			'@keyframes mksnow-pulse{0%,100%{box-shadow:0 2px 10px rgba(0,0,0,.28),0 0 0 0 rgba(255,255,255,.55);}50%{box-shadow:0 2px 10px rgba(0,0,0,.28),0 0 0 9px rgba(255,255,255,0);}}' +
			'@media (prefers-reduced-motion:reduce){.mksnow-ui .mksnow-btn{transition:none;}.mksnow-ui .mksnow-music.mksnow-hint{animation:none;}}' +
			'@media print{.mksnow-canvas,.mksnow-ui{display:none!important;}}';
		doc.head.appendChild( s );
	}

	function button( cls, icon ) {
		var b = doc.createElement( 'button' );
		b.type = 'button';
		b.className = 'mksnow-btn ' + cls;
		b.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + icon + ICONS.slash + '</svg>';
		return b;
	}

	function label( b, text, pressed ) {
		b.setAttribute( 'aria-label', text );
		b.setAttribute( 'title', text );
		b.setAttribute( 'aria-pressed', pressed ? 'true' : 'false' );
	}

	function init() {
		if ( ! doc.body ) {
			return;
		}
		var wantSnow = snowPossible && ! reduceMotion && '1' !== store.get( 'mksnow_off' );
		var showSnowBtn = snowPossible && C.snowToggle;
		if ( ! wantSnow && ! showSnowBtn && ! C.music ) {
			return;
		}
		css();

		if ( wantSnow ) {
			Snow.start();
		}

		if ( ! showSnowBtn && ! C.music ) {
			return;
		}
		var ui = doc.createElement( 'div' );
		ui.className = 'mksnow-ui';
		ui.setAttribute( 'role', 'group' );
		ui.setAttribute( 'aria-label', C.i18n.controls );

		if ( C.music ) {
			var mb = button( 'mksnow-music', ICONS.note );
			var startMusic = function () {
				var ok = Music.play( function () {
					label( mb, C.i18n.play, false );
				} );
				label( mb, ok ? C.i18n.stop : C.i18n.play, ok );
				return ok;
			};
			label( mb, C.i18n.play, false );
			mb.addEventListener( 'click', function () {
				mb.classList.remove( 'mksnow-hint' );
				if ( Music.isPlaying() ) {
					Music.stop();
					label( mb, C.i18n.play, false );
					store.set( 'mksnow_music_off', '1' ); // Don't auto-start again for this visitor.
				} else {
					startMusic();
					store.set( 'mksnow_music_off', null );
				}
			} );
			if ( ! store.get( 'mksnow_seen' ) ) {
				mb.classList.add( 'mksnow-hint' );
				store.set( 'mksnow_seen', '1' );
			}
			ui.appendChild( mb );

			// Auto-start when the page opens, if the browser allows sound without a click.
			// If it does not, nothing plays: only the music button starts it.
			if ( C.autoplay && '1' !== store.get( 'mksnow_music_off' ) ) {
				Music.tryAutoplay(
					function () {
						mb.classList.remove( 'mksnow-hint' );
						label( mb, C.i18n.stop, true );
					},
					function () {
						label( mb, C.i18n.play, false );
					}
				);
			}
		}

		if ( showSnowBtn ) {
			var sb = button( 'mksnow-snow', ICONS.flake );
			var setSnowLabel = function () {
				var on = Snow.isRunning();
				label( sb, on ? C.i18n.snowOff : C.i18n.snowOn, on );
			};
			setSnowLabel();
			sb.addEventListener( 'click', function () {
				if ( Snow.isRunning() ) {
					Snow.stop();
					store.set( 'mksnow_off', '1' );
				} else {
					Snow.start();
					store.set( 'mksnow_off', null );
				}
				setSnowLabel();
			} );
			ui.appendChild( sb );
		}

		doc.body.appendChild( ui );
	}

	if ( 'loading' === doc.readyState ) {
		doc.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
