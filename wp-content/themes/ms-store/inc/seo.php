<?php
/**
 * Lightweight SEO: meta description, Open Graph / Twitter cards, JSON-LD.
 *
 * Skipped automatically when Yoast SEO or Rank Math is active, so the two
 * never output duplicate tags.
 *
 * @package ms-store
 */

/**
 * Whether a dedicated SEO plugin is handling the tags.
 *
 * @return bool
 */
function ms_store_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' );
}

/**
 * Default share image (1200x630).
 *
 * @return string
 */
function ms_store_og_image() {
	return get_theme_file_uri( 'assets/images/og-default.png' );
}

/**
 * Page descriptions, keyed by page slug.
 *
 * @return array<string,string>
 */
function ms_store_page_descriptions() {
	return array(
		'about'       => 'MS COMPANY의 회사 소개, 대표이사 인사말, 비전과 미션, 연혁, 인증 및 고객사를 소개합니다.',
		'solutions'   => 'MS Shield EDR, MS Gate, MS Vault, MS Cloud Guard 등 엔드포인트·네트워크·데이터·클라우드 통합 보안 솔루션을 소개합니다.',
		'edr'         => 'MS Shield EDR은 PC·서버의 이상 행위를 실시간으로 탐지하고 랜섬웨어를 자동 차단하는 엔드포인트 보안 솔루션입니다.',
		'gate'        => 'MS Gate는 애플리케이션 단위 제어와 침입 방지로 내부망을 안전하게 지키는 차세대 방화벽입니다.',
		'vault'       => 'MS Vault는 문서 암호화와 반출 통제로 개인정보와 기밀 유출을 막는 데이터 유출 방지(DLP) 솔루션입니다.',
		'cloud-guard' => 'MS Cloud Guard는 AWS·Azure·GCP의 설정 오류와 취약점을 자동으로 점검하는 클라우드 보안 솔루션입니다.',
		'contact'     => 'MS COMPANY 본사 위치와 연락처를 안내하고, 도입 문의 및 기술 문의를 접수합니다.',
		'news'        => 'MS COMPANY의 보도자료, 제품 업데이트, 보안 위협 동향 등 최신 소식을 전해드립니다.',
		'ethics'      => 'MS COMPANY의 윤리강령과 실천 원칙, 윤리경영 제보 채널을 안내합니다.',
		'privacy'     => 'MS COMPANY의 개인정보처리방침입니다.',
		'terms'       => 'MS COMPANY 웹사이트 이용약관입니다.',
	);
}

/**
 * Meta description for the current request.
 *
 * @return string
 */
function ms_store_meta_description() {
	$default = 'MS COMPANY는 엔드포인트부터 네트워크, 데이터, 클라우드까지 기업의 모든 자산을 하나의 플랫폼으로 보호하는 보안 소프트웨어 전문 기업입니다.';

	if ( is_front_page() ) {
		return $default;
	}

	if ( is_page() ) {
		$map  = ms_store_page_descriptions();
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		if ( isset( $map[ $slug ] ) ) {
			return $map[ $slug ];
		}
	}

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post && ! empty( $post->post_excerpt ) ) {
			return wp_strip_all_tags( $post->post_excerpt );
		}
		if ( $post ) {
			return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 40, '…' );
		}
	}

	if ( is_home() || is_archive() ) {
		return 'MS COMPANY의 보도자료, 제품 업데이트, 보안 위협 동향 소식을 전해드립니다.';
	}

	return $default;
}

/**
 * Front page title: brand plus a short positioning line.
 *
 * @param string $title Document title.
 * @return string
 */
function ms_store_front_title( $title ) {
	if ( ms_store_seo_plugin_active() || ! is_front_page() ) {
		return $title;
	}
	return get_bloginfo( 'name' ) . ' | 엔드포인트·네트워크·데이터·클라우드 통합 보안';
}
add_filter( 'pre_get_document_title', 'ms_store_front_title' );

/**
 * Prints description, Open Graph, Twitter and JSON-LD tags.
 */
function ms_store_seo_head() {
	if ( ms_store_seo_plugin_active() || is_404() || is_search() || is_admin() ) {
		return;
	}

	$description = ms_store_meta_description();
	$title       = wp_get_document_title();
	$url         = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	$image       = ms_store_og_image();
	$type        = is_singular( 'post' ) ? 'article' : 'website';

	echo "\n";
	if ( is_front_page() && ! is_singular() ) {
		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( home_url( '/' ) ) );
	}
	printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
	printf( '<meta property="og:locale" content="ko_KR" />' . "\n" );
	printf( '<meta property="og:type" content="%s" />' . "\n", esc_attr( $type ) );
	printf( '<meta property="og:site_name" content="%s" />' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $title ) );
	printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $description ) );
	printf( '<meta property="og:url" content="%s" />' . "\n", esc_url( $url ) );
	printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $image ) );
	printf( '<meta property="og:image:width" content="1200" />' . "\n" );
	printf( '<meta property="og:image:height" content="630" />' . "\n" );
	printf( '<meta name="twitter:card" content="summary_large_image" />' . "\n" );
	printf( '<meta name="twitter:title" content="%s" />' . "\n", esc_attr( $title ) );
	printf( '<meta name="twitter:description" content="%s" />' . "\n", esc_attr( $description ) );
	printf( '<meta name="twitter:image" content="%s" />' . "\n", esc_url( $image ) );

	if ( is_front_page() ) {
		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				array(
					'@type'       => 'Organization',
					'@id'         => home_url( '/#organization' ),
					'name'        => get_bloginfo( 'name' ),
					'url'         => home_url( '/' ),
					'logo'        => $image,
					'description' => $description,
				),
				array(
					'@type'     => 'WebSite',
					'@id'       => home_url( '/#website' ),
					'url'       => home_url( '/' ),
					'name'      => get_bloginfo( 'name' ),
					'inLanguage' => 'ko-KR',
					'publisher' => array( '@id' => home_url( '/#organization' ) ),
				),
			),
		);
		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);
	}
}
add_action( 'wp_head', 'ms_store_seo_head', 5 );
