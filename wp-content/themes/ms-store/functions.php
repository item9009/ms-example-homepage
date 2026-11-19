<?php
/**
 * MS Store functions and definitions.
 *
 * @package ms-store
 */

if ( ! defined( 'MS_STORE_FONT_URL' ) ) {
	define( 'MS_STORE_FONT_URL', 'https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css' );
}

/*
 * Kakao Developers > 내 애플리케이션 > 앱 키의 JavaScript 키.
 * wp-config.php에서 미리 정의하면 그 값이 우선 적용됩니다.
 */
if ( ! defined( 'MS_STORE_KAKAO_MAP_APP_KEY' ) ) {
	define( 'MS_STORE_KAKAO_MAP_APP_KEY', '184a4e1cdc61d0f3af18465d18376108' );
}

/**
 * Loads the Kakao Maps API and renders every `.ms-map` element on the contact page.
 */
function ms_store_kakao_map_script() {
	if ( ! is_page( 'contact' ) ) {
		return;
	}

	if ( '' === MS_STORE_KAKAO_MAP_APP_KEY ) {
		wp_register_script( 'ms-store-kakao-map', false, array(), null, true );
		wp_enqueue_script( 'ms-store-kakao-map' );
		wp_add_inline_script(
			'ms-store-kakao-map',
			"document.querySelectorAll( '.ms-map__fallback' ).forEach( function ( el ) { el.textContent = '카카오맵 JavaScript 키를 설정하면 지도가 표시됩니다.'; } );"
		);
		return;
	}

	wp_enqueue_script(
		'ms-store-kakao-map',
		'https://dapi.kakao.com/v2/maps/sdk.js?autoload=false&appkey=' . rawurlencode( MS_STORE_KAKAO_MAP_APP_KEY ),
		array(),
		null,
		true
	);

	wp_add_inline_script(
		'ms-store-kakao-map',
		<<<'JS'
( function () {
	var maps = document.querySelectorAll( '.ms-map' );

	if ( ! window.kakao || ! kakao.maps ) {
		maps.forEach( function ( el ) {
			el.innerHTML = '<p class="ms-map__fallback">카카오맵을 불러오지 못했습니다. JavaScript 키와 사이트 도메인 등록을 확인해 주세요.</p>';
		} );
		return;
	}

	kakao.maps.load( function () {
		maps.forEach( function ( el ) {
			var position = new kakao.maps.LatLng( parseFloat( el.dataset.lat ), parseFloat( el.dataset.lng ) );
			el.innerHTML = '';
			el.classList.add( 'is-loaded' );

			var map = new kakao.maps.Map( el, {
				center: position,
				level: parseInt( el.dataset.level, 10 ) || 3
			} );
			map.setZoomable( false );
			map.addControl( new kakao.maps.ZoomControl(), kakao.maps.ControlPosition.RIGHT );

			var marker = new kakao.maps.Marker( { position: position, map: map } );

			if ( el.dataset.title ) {
				var info = new kakao.maps.InfoWindow( {
					content: '<div style="padding:8px 12px;font-weight:700;white-space:nowrap;">' + el.dataset.title + '</div>'
				} );
				var isOpen = false;
				kakao.maps.event.addListener( marker, 'click', function () {
					isOpen ? info.close() : info.open( map, marker );
					isOpen = ! isOpen;
				} );
			}
		} );
	} );
} )();
JS
	);
}
add_action( 'wp_enqueue_scripts', 'ms_store_kakao_map_script' );

/**
 * Loads the font and the theme stylesheet on the front end.
 */
function ms_store_enqueue_styles() {
	wp_enqueue_style( 'ms-store-font', MS_STORE_FONT_URL, array(), '1.3.9' );
	wp_enqueue_style( 'ms-store-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'ms_store_enqueue_styles' );

/**
 * Loads the same styles in the block editor.
 */
function ms_store_editor_style() {
	add_editor_style( array( MS_STORE_FONT_URL, 'style.css' ) );
}
add_action( 'after_setup_theme', 'ms_store_editor_style' );

/**
 * Fades in elements with the `ms-reveal` class as they scroll into view.
 */
function ms_store_reveal_script() {
	?>
	<script>
	( function () {
		if ( ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		document.documentElement.classList.add( 'ms-js' );
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-visible' );
					observer.unobserve( entry.target );
				}
			} );
		}, { threshold: 0.15 } );
		document.addEventListener( 'DOMContentLoaded', function () {
			document.querySelectorAll( '.ms-reveal' ).forEach( function ( el ) {
				observer.observe( el );
			} );
		} );
	} )();
	</script>
	<?php
}
add_action( 'wp_head', 'ms_store_reveal_script' );

/**
 * Creates the pages that the theme's page-{slug}.html templates belong to.
 * Their content comes from the templates, so the pages are created empty.
 * Runs once per $version; bump it to create pages added in later releases.
 */
function ms_store_create_pages() {
	$version = '3';
	if ( get_option( 'ms_store_pages_version' ) === $version ) {
		return;
	}

	$pages = array(
		'about'     => '회사소개',
		'solutions' => '솔루션',
		'contact'   => '문의 · 오시는 길',
		'privacy'   => '개인정보처리방침',
		'terms'     => '이용약관',
	);

	$products = array(
		'edr'         => 'MS Shield EDR',
		'gate'        => 'MS Gate',
		'vault'       => 'MS Vault',
		'cloud-guard' => 'MS Cloud Guard',
	);

	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => $slug,
				'post_title'  => $title,
			)
		);
	}

	// Product detail pages live under /solutions/.
	$parent = get_page_by_path( 'solutions' );
	if ( $parent ) {
		foreach ( $products as $slug => $title ) {
			if ( get_page_by_path( 'solutions/' . $slug ) ) {
				continue;
			}
			wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_name'   => $slug,
					'post_title'  => $title,
					'post_parent' => $parent->ID,
				)
			);
		}
	}

	update_option( 'ms_store_pages_version', $version );
}
add_action( 'init', 'ms_store_create_pages' );

/**
 * Creates the inquiry form once Contact Form 7 is active.
 * The form id is stored in the `ms_store_cf7_id` option.
 */
function ms_store_create_contact_form() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return;
	}

	$saved = (int) get_option( 'ms_store_cf7_id' );
	if ( $saved && get_post( $saved ) && 'wpcf7_contact_form' === get_post_type( $saved ) ) {
		return;
	}

	$form_markup = <<<'FORM'
<div class="ms-form">
<div class="ms-form__row">
<label>이름 <span class="ms-req">*</span>
[text* your-name autocomplete:name placeholder "홍길동"]</label>
<label>회사명 <span class="ms-req">*</span>
[text* your-company autocomplete:organization placeholder "회사명"]</label>
</div>
<div class="ms-form__row">
<label>이메일 <span class="ms-req">*</span>
[email* your-email autocomplete:email placeholder "name@company.com"]</label>
<label>연락처 <span class="ms-req">*</span>
[tel* your-tel autocomplete:tel placeholder "010-0000-0000"]</label>
</div>
<label>문의 유형
[select your-type "도입 상담" "무료 보안 진단" "제품 문의" "기술 지원" "제휴 문의" "기타"]</label>
<label>문의 내용 <span class="ms-req">*</span>
[textarea* your-message x6 placeholder "문의하실 내용을 자유롭게 작성해 주세요."]</label>
<p class="ms-form__agree">[acceptance your-agree] 개인정보 수집 및 이용에 동의합니다. (수집 항목: 이름, 회사명, 이메일, 연락처 / 이용 목적: 문의 응대)[/acceptance]</p>
<p class="ms-form__submit">[submit "문의 보내기"]</p>
</div>
FORM;

	$mail_body = "회사명: [your-company]\n이름: [your-name]\n이메일: [your-email]\n연락처: [your-tel]\n문의 유형: [your-type]\n\n문의 내용:\n[your-message]\n\n-- \n이 메일은 [_site_title] ([_site_url]) 문의 폼에서 발송되었습니다.";

	$form  = WPCF7_ContactForm::get_template( array( 'title' => '도입 문의' ) );
	$props = $form->get_properties();

	$props['form']                = $form_markup;
	$props['mail']['subject']     = '[_site_title] 문의: [your-company] [your-name]';
	$props['mail']['body']        = $mail_body;
	$props['mail']['additional_headers'] = 'Reply-To: [your-email]';
	$props['messages']['mail_sent_ok']          = '문의가 접수되었습니다. 빠른 시일 내에 연락드리겠습니다.';
	$props['messages']['mail_sent_ng']          = '메시지를 보내지 못했습니다. 잠시 후 다시 시도하거나 전화로 문의해 주세요.';
	$props['messages']['validation_error']      = '입력하신 내용을 다시 확인해 주세요.';
	$props['messages']['accept_terms']          = '개인정보 수집 및 이용에 동의해 주세요.';
	$props['messages']['invalid_required']      = '필수 입력 항목입니다.';
	$props['messages']['invalid_email']         = '올바른 이메일 주소를 입력해 주세요.';
	$props['messages']['invalid_tel']           = '올바른 연락처를 입력해 주세요.';
	$form->set_properties( $props );
	$form->save();

	update_option( 'ms_store_cf7_id', (int) $form->id() );
}
add_action( 'init', 'ms_store_create_contact_form', 20 );

/**
 * [ms_contact_form] — renders the inquiry form created above.
 */
function ms_store_contact_form_shortcode() {
	$id = (int) get_option( 'ms_store_cf7_id' );
	if ( ! $id || ! shortcode_exists( 'contact-form-7' ) ) {
		return '<p class="ms-form__notice">문의 폼을 준비 중입니다. 아래 연락처로 문의해 주세요.</p>';
	}
	return do_shortcode( '[contact-form-7 id="' . $id . '"]' );
}
add_shortcode( 'ms_contact_form', 'ms_store_contact_form_shortcode' );
