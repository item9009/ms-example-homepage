( function () {
	'use strict';

	var $ = function ( sel, ctx ) { return ( ctx || document ).querySelector( sel ); };
	var $$ = function ( sel, ctx ) { return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) ); };
	var reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/* ---------- 헤더 배경, 맨 위로 버튼 ---------- */
	var header = $( '.oi-header' );
	var topBtn = $( '.oi-float__top' );
	function onScroll() {
		var y = window.scrollY;
		if ( header ) header.classList.toggle( 'is-solid', y > 40 );
		if ( topBtn ) topBtn.classList.toggle( 'is-visible', y > 600 );
	}
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	onScroll();
	if ( topBtn ) topBtn.addEventListener( 'click', function () { window.scrollTo( { top: 0 } ); } );

	/* ---------- 스크롤 등장 ---------- */
	function reveal( els ) {
		if ( ! ( 'IntersectionObserver' in window ) || reduceMotion ) {
			els.forEach( function ( el ) { el.classList.add( 'is-in' ); } );
			return;
		}
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting ) { e.target.classList.add( 'is-in' ); io.unobserve( e.target ); }
			} );
		}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' } );
		els.forEach( function ( el ) { io.observe( el ); } );
	}
	reveal( $$( '.oi-reveal' ) );

	/* ---------- 숫자 카운트업: "1,280가구", "98.6%" 같은 문단 ---------- */
	var nums = $$( '.oi-stat__num' );
	if ( nums.length && 'IntersectionObserver' in window && ! reduceMotion ) {
		var cio = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( ! e.isIntersecting ) return;
				cio.unobserve( e.target );
				var el = e.target, target = parseFloat( el.dataset.target ), dec = +el.dataset.dec, start = null;
				var step = function ( t ) {
					start = start || t;
					var p = Math.min( ( t - start ) / 1600, 1 );
					var v = target * ( 1 - Math.pow( 1 - p, 3 ) );
					el.firstChild.textContent = v.toLocaleString( 'ko-KR', { minimumFractionDigits: dec, maximumFractionDigits: dec } );
					if ( p < 1 ) requestAnimationFrame( step );
				};
				requestAnimationFrame( step );
			} );
		}, { threshold: 0.5 } );
		nums.forEach( function ( el ) {
			var m = el.textContent.trim().match( /^([\d,]+(?:\.\d+)?)(.*)$/ );
			if ( ! m ) return;
			var raw = m[ 1 ].replace( /,/g, '' );
			el.dataset.target = raw;
			el.dataset.dec = ( raw.split( '.' )[ 1 ] || '' ).length;
			el.textContent = '';
			el.appendChild( document.createTextNode( '0' ) );
			if ( m[ 2 ] ) {
				var unit = document.createElement( 'em' );
				unit.textContent = m[ 2 ];
				el.appendChild( unit );
			}
			cio.observe( el );
		} );
	}

	/* ---------- Before / After ---------- */
	$$( '.oi-ba' ).forEach( function ( ba ) {
		var range = $( 'input[type=range]', ba );
		var set = function () { ba.style.setProperty( '--pos', range.value + '%' ); };
		range.addEventListener( 'input', set );
		set();
	} );

	/* ---------- 시공사례 필터 ---------- */
	$$( '.oi-filters' ).forEach( function ( bar ) {
		var grid = bar.nextElementSibling;
		var cards = $$( '.oi-case-card', grid );
		var empty = $( '.oi-empty', grid );
		var count = $( '.oi-filter-count', bar );
		var state = { type: '', size: '' };
		var band = function ( s ) { return s < 30 ? 's' : s < 40 ? 'm' : 'l'; };
		var apply = function () {
			var n = 0;
			cards.forEach( function ( card ) {
				var ok = ( ! state.type || card.dataset.type === state.type ) && ( ! state.size || band( +card.dataset.size ) === state.size );
				card.hidden = ! ok;
				if ( ok ) { n++; card.classList.add( 'is-in' ); }
			} );
			empty.hidden = n > 0;
			count.textContent = '총 ' + n + '건';
		};
		$$( '.oi-chip', bar ).forEach( function ( chip ) {
			chip.addEventListener( 'click', function () {
				var key = chip.dataset.filter;
				state[ key ] = chip.dataset.value;
				$$( '.oi-chip[data-filter="' + key + '"]', bar ).forEach( function ( c ) { c.setAttribute( 'aria-pressed', c === chip ); } );
				apply();
			} );
		} );
		apply();
	} );

	/* ---------- 시공사례 상세 팝업 ---------- */
	var modal = $( '#oi-case-modal' );
	var lastFocus = null;
	function openModal( c ) {
		var img = $( '.oi-modal__img', modal );
		img.src = c.img || '';
		img.alt = c.title + ' 시공 사진';
		img.hidden = ! c.img;
		$( '.oi-modal__type', modal ).textContent = [ c.type, c.region ].filter( Boolean ).join( ' · ' );
		$( '.oi-modal__title', modal ).textContent = c.title;
		$( '.oi-modal__desc', modal ).textContent = c.desc;
		var spec = $( '.oi-spec', modal );
		spec.innerHTML = '';
		[ [ '평형', c.size ? c.size + '평' : '' ], [ '스타일', c.style ], [ '공사 기간', c.period ], [ '공사 범위', c.scope ], [ '총 공사비', c.budget ? c.budget + ' (VAT 별도)' : '' ] ]
			.forEach( function ( r ) {
				if ( ! r[ 1 ] ) return;
				var row = document.createElement( 'div' );
				var dt = document.createElement( 'dt' );
				var dd = document.createElement( 'dd' );
				dt.textContent = r[ 0 ];
				dd.textContent = r[ 1 ];
				row.appendChild( dt );
				row.appendChild( dd );
				spec.appendChild( row );
			} );
		var more = $( '.oi-modal__more', modal );
		more.hidden = ! c.link;
		more.href = c.link || '#';

		lastFocus = document.activeElement;
		modal.hidden = false;
		document.body.style.overflow = 'hidden';
		$( '.oi-modal__close', modal ).focus();
	}
	function closeModal() {
		if ( ! modal || modal.hidden ) return;
		modal.hidden = true;
		document.body.style.overflow = '';
		if ( lastFocus ) lastFocus.focus();
	}
	document.addEventListener( 'click', function ( e ) {
		var card = e.target.closest( '[data-case]' );
		if ( card && modal ) {
			try { openModal( JSON.parse( card.dataset.case ) ); } catch ( err ) {}
		}
		if ( e.target.closest( '[data-close]' ) ) closeModal();
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( ! modal || modal.hidden ) return;
		if ( e.key === 'Escape' ) closeModal();
		if ( e.key === 'Tab' ) {
			var f = $$( 'button, a[href]:not([hidden])', modal );
			var first = f[ 0 ], last = f[ f.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) { e.preventDefault(); last.focus(); }
			else if ( ! e.shiftKey && document.activeElement === last ) { e.preventDefault(); first.focus(); }
		}
	} );

	/* ---------- 견적 폼: 휴대폰 번호 자동 하이픈 ---------- */
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.name !== 'oi-phone' ) return;
		var d = e.target.value.replace( /\D/g, '' ).slice( 0, 11 );
		e.target.value = d.length < 4 ? d : d.length < 8 ? d.replace( /(\d{3})(\d+)/, '$1-$2' ) : d.replace( /(\d{3})(\d{3,4})(\d{4})/, '$1-$2-$3' );
	} );
} )();
