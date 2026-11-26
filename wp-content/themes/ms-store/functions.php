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
 * Count-up for `.ms-stat__num` values such as "1,200+", and a compact sticky
 * header once the page is scrolled. Both are skipped for reduced-motion users
 * where they would animate.
 */
function ms_store_motion_script() {
	?>
	<script>
	( function () {
		document.addEventListener( 'DOMContentLoaded', function () {
			var header = document.querySelector( 'header.wp-block-template-part' );
			if ( header ) {
				var onScroll = function () {
					header.classList.toggle( 'is-scrolled', window.scrollY > 10 );
				};
				window.addEventListener( 'scroll', onScroll, { passive: true } );
				onScroll();
			}

			if ( ! ( 'IntersectionObserver' in window ) || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
				return;
			}

			var counter = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( ! entry.isIntersecting ) {
						return;
					}
					counter.unobserve( entry.target );
					var el = entry.target;
					var target = parseInt( el.dataset.target, 10 );
					var start = null;
					var step = function ( now ) {
						start = start || now;
						var p = Math.min( ( now - start ) / 1400, 1 );
						var eased = 1 - Math.pow( 1 - p, 3 );
						el.textContent = Math.round( target * eased ).toLocaleString( 'en-US' ) + el.dataset.suffix;
						if ( p < 1 ) {
							requestAnimationFrame( step );
						}
					};
					requestAnimationFrame( step );
				} );
			}, { threshold: 0.5 } );

			document.querySelectorAll( '.ms-stat__num' ).forEach( function ( el ) {
				var m = el.textContent.trim().match( /^([\d,]+)(\+|%|명|개|건|곳)?$/ );
				if ( ! m ) {
					return;
				}
				el.dataset.target = m[1].replace( /,/g, '' );
				el.dataset.suffix = m[2] || '';
				el.textContent = '0' + el.dataset.suffix;
				counter.observe( el );
			} );
		} );
	} )();
	</script>
	<?php
}
add_action( 'wp_footer', 'ms_store_motion_script' );

/**
 * Creates the pages that the theme's page-{slug}.html templates belong to.
 * Their content comes from the templates, so the pages are created empty.
 * Runs once per $version; bump it to create pages added in later releases.
 */
function ms_store_create_pages() {
	$version = '5';
	if ( get_option( 'ms_store_pages_version' ) === $version ) {
		return;
	}

	$pages = array(
		'about'     => '회사소개',
		'solutions' => '솔루션',
		'contact'   => '문의 · 오시는 길',
		'privacy'   => '개인정보처리방침',
		'terms'     => '이용약관',
		'news'      => '뉴스',
		'ethics'    => '윤리경영',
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
 * Inquiry mail routing for the form created above (applies to existing forms too).
 * - Sender / recipient: the company address (must match the WP Mail SMTP Gmail account).
 * - Reply-To: the address the visitor typed into the form.
 */
function ms_store_contact_form_mail_routing( $properties, $form ) {
	if ( is_admin() || (int) $form->id() !== (int) get_option( 'ms_store_cf7_id' ) ) {
		return $properties;
	}

	$company = 'alstn6349@gmail.com';

	$properties['mail']['sender']             = '[_site_title] <' . $company . '>';
	$properties['mail']['recipient']          = $company;
	$properties['mail']['additional_headers'] = 'Reply-To: [your-name] <[your-email]>';

	return $properties;
}
add_filter( 'wpcf7_contact_form_properties', 'ms_store_contact_form_mail_routing', 10, 2 );

/**
 * Spam trap for the inquiry form: a hidden field that real visitors never fill in.
 * Bots that auto-fill every input are rejected by CF7 as spam.
 */
function ms_store_honeypot_field( $html ) {
	$id = (int) get_option( 'ms_store_cf7_id' );
	$form = function_exists( 'wpcf7_get_current_contact_form' ) ? wpcf7_get_current_contact_form() : null;
	if ( ! $form || (int) $form->id() !== $id ) {
		return $html;
	}
	$trap = '<div class="ms-hp" aria-hidden="true" style="position:absolute;left:-9999px;height:0;overflow:hidden;">'
		. '<label>웹사이트 <input type="text" name="ms-website" value="" tabindex="-1" autocomplete="off"></label></div>';
	return $html . $trap;
}
add_filter( 'wpcf7_form_elements', 'ms_store_honeypot_field' );

function ms_store_honeypot_check( $spam, $submission = null ) {
	if ( $spam ) {
		return $spam;
	}
	$submission = $submission ? $submission : WPCF7_Submission::get_instance();
	if ( ! $submission ) {
		return $spam;
	}
	$id   = (int) get_option( 'ms_store_cf7_id' );
	$form = $submission->get_contact_form();
	if ( $form && (int) $form->id() === $id && '' !== trim( (string) $submission->get_posted_data( 'ms-website' ) ) ) {
		return true;
	}
	return $spam;
}
add_filter( 'wpcf7_spam', 'ms_store_honeypot_check', 10, 2 );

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

/**
 * Seeds sample newsroom posts, on local development sites only (*.local hosts).
 * Replace them with real articles; nothing is created on a production domain.
 */
function ms_store_seed_news() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	if ( '.local' !== substr( $host, -6 ) || get_option( 'ms_store_news_seeded' ) ) {
		return;
	}

	$posts = array(
		array(
			'title'   => 'MS COMPANY, 차세대 엔드포인트 보안 플랫폼 ‘MS Shield 5.0’ 출시',
			'cat'     => '보도자료',
			'date'    => '2026-11-12 10:00:00',
			'excerpt' => 'AI 기반 행위 분석과 자동 대응을 강화한 MS Shield 5.0을 공개했습니다.',
			'content' => '<!-- wp:paragraph -->
<p>MS COMPANY(대표이사 한민수)는 엔드포인트 탐지·대응(EDR) 솔루션의 새로운 버전인 ‘MS Shield 5.0’을 정식 출시했다고 밝혔다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">주요 개선 사항</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>AI 기반 행위 분석으로 알려지지 않은 위협 탐지율 향상</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>랜섬웨어 차단과 암호화된 파일 자동 복구 기능 강화</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>관리 콘솔 개편과 위협 헌팅 검색 속도 개선</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>에이전트 경량화로 단말 자원 사용량 감소</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>회사 관계자는 “고객이 보안 운영에 쏟는 시간을 줄이고, 위협에는 더 빠르게 대응할 수 있도록 제품을 개선했다”며 “앞으로도 현장의 목소리를 반영해 제품을 발전시키겠다”고 말했다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>제품에 대한 자세한 내용은 MS Shield EDR 소개 페이지에서 확인할 수 있으며, 시연과 도입 상담은 문의 페이지를 통해 신청할 수 있다.</p>
<!-- /wp:paragraph -->',
		),
		array(
			'title'   => 'MS Gate 정기 업데이트: 암호화 트래픽 검사 성능 개선',
			'cat'     => '제품 업데이트',
			'date'    => '2026-10-28 09:30:00',
			'excerpt' => 'SSL 복호화 검사 성능과 정책 관리 편의성을 개선한 업데이트를 안내드립니다.',
			'content' => '<!-- wp:paragraph -->
<p>MS Gate 차세대 방화벽의 정기 업데이트를 배포합니다. 이번 업데이트는 암호화 트래픽 검사 성능과 정책 관리 편의성에 초점을 맞췄습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">업데이트 내용</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>SSL 복호화 검사 처리 성능 개선</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>애플리케이션 식별 시그니처 추가</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>정책 일괄 편집 및 변경 이력 조회 기능 추가</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>중앙 관리 콘솔 UI 개선</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading -->
<h2 class="wp-block-heading">적용 방법</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>현재 MS Gate를 사용 중인 고객은 관리 콘솔의 업데이트 메뉴에서 새 버전을 내려받아 적용할 수 있습니다. 적용 전에 설정을 백업하시길 권장하며, 자세한 절차는 기술지원 센터로 문의해 주세요.</p>
<!-- /wp:paragraph -->',
		),
		array(
			'title'   => '[보안 동향] 공급망 공격과 랜섬웨어, 기업이 지금 점검해야 할 5가지',
			'cat'     => '보안 동향',
			'date'    => '2026-10-15 14:00:00',
			'excerpt' => '최근 증가하는 공급망 공격과 랜섬웨어에 대응하기 위한 핵심 점검 항목을 정리했습니다.',
			'content' => '<!-- wp:paragraph -->
<p>최근 협력사나 소프트웨어 업데이트 경로를 노린 공급망 공격과 랜섬웨어 피해가 꾸준히 늘고 있습니다. MS 시큐리티랩이 기업에서 우선 점검해야 할 항목을 정리했습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">지금 점검해야 할 5가지</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>외부에 노출된 자산과 원격 접속 경로 점검</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>핵심 시스템의 최신 보안 패치 적용 여부</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>관리자 계정의 다중 인증(MFA) 적용</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>백업의 분리 보관과 복구 훈련</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>엔드포인트 이상 행위 탐지 및 대응 체계</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>사고는 예방이 가장 중요하지만, 완벽한 예방은 어렵습니다. 탐지와 대응, 복구 체계를 함께 갖추는 것이 피해를 최소화하는 방법입니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>자사 환경의 점검이 필요하다면 무료 보안 진단을 신청해 보세요.</p>
<!-- /wp:paragraph -->',
		),
		array(
			'title'   => 'MS 컨설팅, ISMS-P 인증 준비 가이드 공개',
			'cat'     => '보도자료',
			'date'    => '2026-09-30 11:00:00',
			'excerpt' => '처음 인증을 준비하는 기업을 위한 단계별 가이드를 공개했습니다.',
			'content' => '<!-- wp:paragraph -->
<p>MS 컨설팅이 ISMS-P 인증을 처음 준비하는 기업을 위한 단계별 가이드를 공개했다. 인증 범위 설정부터 증적 자료 준비, 심사 대응까지 실무에서 자주 막히는 부분을 정리했다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">가이드 구성</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>인증 범위 설정과 위험 평가 방법</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>관리체계 수립 및 운영 증적 준비</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>개인정보 처리 단계별 보호 조치</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>심사 대응과 사후 관리</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>인증 준비 과정의 컨설팅이 필요한 기업은 MS 컨설팅에 문의할 수 있다.</p>
<!-- /wp:paragraph -->',
		),
		array(
			'title'   => 'MS 아카데미, 하반기 화이트해커 양성 과정 모집',
			'cat'     => '보도자료',
			'date'    => '2026-09-10 09:00:00',
			'excerpt' => '실습 중심의 화이트해커 양성 과정과 임직원 보안 인식 교육 과정을 모집합니다.',
			'content' => '<!-- wp:paragraph -->
<p>MS 아카데미가 2026년 하반기 화이트해커 양성 과정의 수강생을 모집한다. 이론 중심이 아닌 실제 환경과 유사한 실습 위주로 진행한다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">과정 안내</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>모의해킹 기초와 웹·네트워크 취약점 진단 실습</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>침해사고 분석 및 대응 실무</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>임직원 대상 보안 인식 교육(기업 단체 신청 가능)</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>교육 일정과 수강 신청은 문의 페이지를 통해 안내받을 수 있다.</p>
<!-- /wp:paragraph -->',
		),
	);

	foreach ( $posts as $post ) {
		if ( get_posts( array( 'title' => $post['title'], 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
			continue;
		}
		$term = term_exists( $post['cat'], 'category' );
		if ( ! $term ) {
			$term = wp_insert_term( $post['cat'], 'category' );
		}
		wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $post['title'],
				'post_excerpt'  => $post['excerpt'],
				'post_content'  => $post['content'],
				'post_date'     => $post['date'],
				'post_category' => is_wp_error( $term ) ? array() : array( (int) $term['term_id'] ),
			)
		);
	}

	update_option( 'ms_store_news_seeded', 1 );
}
add_action( 'init', 'ms_store_seed_news', 30 );

/**
 * SEO tags (meta description, Open Graph, JSON-LD).
 */
require_once get_theme_file_path( 'inc/seo.php' );

/**
 * Favicon and touch icon, used until a Site Icon is set in the Customizer.
 */
function ms_store_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	printf( "<link rel=\"icon\" type=\"image/svg+xml\" href=\"%s\">\n", esc_url( get_theme_file_uri( 'assets/images/favicon.svg' ) ) );
}
add_action( 'wp_head', 'ms_store_favicon', 2 );
