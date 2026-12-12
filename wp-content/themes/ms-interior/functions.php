<?php
/**
 * MS Interior functions and definitions.
 *
 * @package ms-interior
 */

/* 업체 기본 정보. wp-config.php에서 미리 정의하면 그 값이 우선 적용됩니다. */
if ( ! defined( 'ONGYEOL_BRAND' ) ) {
	define( 'ONGYEOL_BRAND', '온결 인테리어' );
}
if ( ! defined( 'ONGYEOL_PHONE' ) ) {
	define( 'ONGYEOL_PHONE', '031-000-0000' );
}

define( 'OI_FONT_SANS', 'https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css' );
define( 'OI_FONT_SERIF', 'https://fonts.googleapis.com/css2?family=Noto+Serif+KR:wght@500;600;700&display=swap' );

/**
 * Fonts, the theme stylesheet and its script.
 */
function oi_enqueue_assets() {
	$ver = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'oi-font-sans', OI_FONT_SANS, array(), '1.3.9' );
	wp_enqueue_style( 'oi-font-serif', OI_FONT_SERIF, array(), null );
	wp_enqueue_style( 'oi-style', get_stylesheet_uri(), array(), $ver );
	wp_enqueue_script( 'oi-main', get_theme_file_uri( 'assets/js/main.js' ), array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'oi_enqueue_assets' );

/**
 * The same look inside the block editor.
 */
function oi_editor_style() {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( OI_FONT_SANS, OI_FONT_SERIF, 'style.css' ) );
}
add_action( 'after_setup_theme', 'oi_editor_style' );

/**
 * Marks the page before paint so scroll-reveal content starts hidden only
 * when the script that reveals it will run.
 */
function oi_js_flag() {
	echo "<script>document.documentElement.classList.add('oi-js');</script>\n";
}
add_action( 'wp_head', 'oi_js_flag', 1 );

/**
 * Favicon, used until a Site Icon is set in the Customizer.
 */
function oi_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	printf( "<link rel=\"icon\" type=\"image/svg+xml\" href=\"%s\">\n", esc_url( get_theme_file_uri( 'assets/images/favicon.svg' ) ) );
}
add_action( 'wp_head', 'oi_favicon', 2 );

/**
 * Preloads the hero photo on the front page.
 */
function oi_preload_hero() {
	if ( is_front_page() ) {
		printf( "<link rel=\"preload\" as=\"image\" href=\"%s\">\n", esc_url( get_theme_file_uri( 'assets/images/hero-living.jpg' ) ) );
	}
}
add_action( 'wp_head', 'oi_preload_hero', 3 );

/**
 * [oi_year] — the current year, for the footer copyright.
 */
add_shortcode(
	'oi_year',
	function () {
		return esc_html( wp_date( 'Y' ) );
	}
);

require_once get_theme_file_path( 'inc/cases.php' );
require_once get_theme_file_path( 'inc/form.php' );
require_once get_theme_file_path( 'inc/seo.php' );
