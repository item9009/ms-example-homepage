<?php
/**
 * 가벼운 SEO: 메타 설명, Open Graph, 구조화 데이터(JSON-LD).
 * Yoast SEO, Rank Math, AIOSEO가 켜져 있으면 중복을 피하려고 출력하지 않습니다.
 *
 * @package ms-interior
 */

function oi_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' );
}

function oi_meta_description() {
	$default = ONGYEOL_BRAND . '은 아파트·단독주택 전체 리모델링을 직영 시공으로 진행합니다. 항목별 정찰 견적, 계약 후 추가 비용 0원, 2년 무상 A/S.';

	if ( is_front_page() ) {
		return $default;
	}
	if ( is_page( 'portfolio' ) ) {
		return ONGYEOL_BRAND . '의 아파트·단독주택 리모델링 시공사례. 평형, 공사 기간, 공사비까지 확인하세요.';
	}
	if ( is_page( 'contact' ) ) {
		return '평수와 공사 범위만 알려주시면 담당 팀장이 당일 연락드립니다. 실측·견적은 무료입니다.';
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
	return $default;
}

/**
 * Uses the brand as the site name in document titles, so the theme reads as
 * the interior company even on a site whose title is still something else.
 */
function oi_title_parts( $parts ) {
	if ( oi_seo_plugin_active() ) {
		return $parts;
	}
	if ( is_front_page() ) {
		return array( 'title' => ONGYEOL_BRAND, 'tagline' => '아파트·주택 리모델링 전문' );
	}
	$parts['site'] = ONGYEOL_BRAND;
	return $parts;
}
add_filter( 'document_title_parts', 'oi_title_parts' );

function oi_seo_head() {
	if ( oi_seo_plugin_active() || is_404() || is_search() || is_admin() ) {
		return;
	}
	$description = oi_meta_description();
	$title       = wp_get_document_title();
	$url         = is_singular() ? get_permalink() : home_url( '/' );
	$image       = has_post_thumbnail() && is_singular( 'oi_case' ) ? get_the_post_thumbnail_url( null, 'large' ) : get_theme_file_uri( 'assets/images/hero-living.jpg' );

	echo "\n";
	printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
	echo '<meta property="og:locale" content="ko_KR" />' . "\n";
	printf( '<meta property="og:type" content="%s" />' . "\n", is_singular( 'oi_case' ) ? 'article' : 'website' );
	printf( '<meta property="og:site_name" content="%s" />' . "\n", esc_attr( ONGYEOL_BRAND ) );
	printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $title ) );
	printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $description ) );
	printf( '<meta property="og:url" content="%s" />' . "\n", esc_url( $url ) );
	printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $image ) );
	echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";

	if ( is_front_page() ) {
		$schema = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'HomeAndConstructionBusiness',
			'@id'          => home_url( '/#business' ),
			'name'         => ONGYEOL_BRAND,
			'url'          => home_url( '/' ),
			'image'        => $image,
			'description'  => $description,
			'telephone'    => ONGYEOL_PHONE,
			'areaServed'   => '서울·경기',
			'openingHours' => array( 'Mo-Fr 09:00-18:00', 'Sa 10:00-15:00' ),
		);
		printf( '<script type="application/ld+json">%s</script>' . "\n", wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}
}
add_action( 'wp_head', 'oi_seo_head', 5 );
