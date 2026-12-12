<?php
/**
 * 시공사례: 글 유형, 공간 유형 분류, 입력 칸, 카드 목록·상세 정보 출력, 샘플 등록.
 *
 * @package ms-interior
 */

/**
 * Meta fields shown in the "시공 정보" box, keyed by meta key.
 *
 * @return array<string,array{label:string,placeholder:string}>
 */
function oi_case_fields() {
	return array(
		'_oi_size'   => array( 'label' => '평형 (숫자)', 'placeholder' => '예: 34' ),
		'_oi_region' => array( 'label' => '지역', 'placeholder' => '예: 성남 분당구' ),
		'_oi_style'  => array( 'label' => '스타일', 'placeholder' => '예: 웜 모던' ),
		'_oi_period' => array( 'label' => '공사 기간', 'placeholder' => '예: 5주' ),
		'_oi_budget' => array( 'label' => '총 공사비', 'placeholder' => '예: 6,800만 원' ),
		'_oi_scope'  => array( 'label' => '공사 범위 (쉼표로 구분)', 'placeholder' => '예: 전체 철거, 확장, 주방, 욕실 2' ),
	);
}

/**
 * Registers the case post type and its space-type taxonomy.
 */
function oi_register_cases() {
	register_post_type(
		'oi_case',
		array(
			'labels'        => array(
				'name'               => '시공사례',
				'singular_name'      => '시공사례',
				'menu_name'          => '시공사례',
				'add_new'            => '새 사례 추가',
				'add_new_item'       => '새 시공사례 추가',
				'edit_item'          => '시공사례 편집',
				'new_item'           => '새 시공사례',
				'view_item'          => '시공사례 보기',
				'search_items'       => '시공사례 검색',
				'not_found'          => '등록된 시공사례가 없습니다.',
				'not_found_in_trash' => '휴지통에 시공사례가 없습니다.',
				'all_items'          => '모든 시공사례',
				'featured_image'     => '대표 사진',
				'set_featured_image' => '대표 사진 설정',
			),
			'public'        => true,
			'has_archive'   => false,
			'rewrite'       => array( 'slug' => 'cases', 'with_front' => false ),
			'menu_icon'     => 'dashicons-admin-home',
			'menu_position' => 5,
			'show_in_rest'  => true,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
		)
	);

	register_taxonomy(
		'oi_case_type',
		'oi_case',
		array(
			'labels'            => array(
				'name'          => '공간 유형',
				'singular_name' => '공간 유형',
				'add_new_item'  => '새 공간 유형 추가',
				'search_items'  => '공간 유형 검색',
			),
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'case-type' ),
		)
	);

	foreach ( array_keys( oi_case_fields() ) as $key ) {
		register_post_meta(
			'oi_case',
			$key,
			array(
				'type'          => '_oi_size' === $key ? 'integer' : 'string',
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'oi_register_cases' );

/* ---------------------------------------------------------------------------
 * 관리자: 시공 정보 입력 칸
 * ------------------------------------------------------------------------- */

function oi_case_meta_box() {
	add_meta_box( 'oi-case-info', '시공 정보', 'oi_case_meta_box_html', 'oi_case', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'oi_case_meta_box' );

function oi_case_meta_box_html( $post ) {
	wp_nonce_field( 'oi_case_save', 'oi_case_nonce' );
	echo '<div class="oi-meta">';
	foreach ( oi_case_fields() as $key => $field ) {
		printf(
			'<p><label for="%1$s" style="display:block;font-weight:600;margin-bottom:4px">%2$s</label><input type="%5$s" id="%1$s" name="%1$s" value="%3$s" placeholder="%4$s" style="width:100%%"></p>',
			esc_attr( $key ),
			esc_html( $field['label'] ),
			esc_attr( get_post_meta( $post->ID, $key, true ) ),
			esc_attr( $field['placeholder'] ),
			'_oi_size' === $key ? 'number' : 'text'
		);
	}
	printf(
		'<p><label><input type="checkbox" name="_oi_featured" value="1" %s> 메인 화면 "최근 시공사례"에 표시</label></p>',
		checked( get_post_meta( $post->ID, '_oi_featured', true ), '1', false )
	);
	echo '<p style="color:#646970;font-size:12px">카드와 상세 팝업에는 <strong>대표 사진</strong>과 <strong>요약</strong>이 쓰여요. 요약이 비어 있으면 본문 앞부분을 사용합니다.</p>';
	echo '</div>';
}

function oi_case_save( $post_id ) {
	if ( ! isset( $_POST['oi_case_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['oi_case_nonce'] ), 'oi_case_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array_keys( oi_case_fields() ) as $key ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
		if ( '_oi_size' === $key ) {
			$value = absint( $value );
		}
		update_post_meta( $post_id, $key, $value );
	}
	update_post_meta( $post_id, '_oi_featured', empty( $_POST['_oi_featured'] ) ? '' : '1' );
}
add_action( 'save_post_oi_case', 'oi_case_save' );

/**
 * Adds 평형 and 메인 노출 columns to the case list in wp-admin.
 */
function oi_case_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['oi_thumb']    = '사진';
			$new['oi_size']     = '평형';
			$new['oi_featured'] = '메인 노출';
		}
	}
	return $new;
}
add_filter( 'manage_oi_case_posts_columns', 'oi_case_columns' );

function oi_case_column_value( $column, $post_id ) {
	if ( 'oi_thumb' === $column ) {
		echo get_the_post_thumbnail( $post_id, array( 64, 48 ), array( 'style' => 'width:64px;height:48px;object-fit:cover;border-radius:4px' ) );
	} elseif ( 'oi_size' === $column ) {
		$size = (int) get_post_meta( $post_id, '_oi_size', true );
		echo $size ? esc_html( $size . '평' ) : '—';
	} elseif ( 'oi_featured' === $column ) {
		echo get_post_meta( $post_id, '_oi_featured', true ) ? '✓' : '';
	}
}
add_action( 'manage_oi_case_posts_custom_column', 'oi_case_column_value', 10, 2 );

/* ---------------------------------------------------------------------------
 * 데이터
 * ------------------------------------------------------------------------- */

/**
 * The bundled sample cases.
 *
 * @return array<int,array<string,mixed>>
 */
function oi_demo_cases() {
	static $cases = null;
	if ( null === $cases ) {
		$cases = require get_theme_file_path( 'inc/demo-cases.php' );
	}
	return $cases;
}

/**
 * One case as the array the cards and the modal use.
 *
 * @param WP_Post $post Case post.
 * @return array<string,mixed>
 */
function oi_case_data( $post ) {
	$terms   = get_the_terms( $post, 'oi_case_type' );
	$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 60, '…' );
	return array(
		'title'  => get_the_title( $post ),
		'type'   => ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '',
		'size'   => (int) get_post_meta( $post->ID, '_oi_size', true ),
		'region' => (string) get_post_meta( $post->ID, '_oi_region', true ),
		'style'  => (string) get_post_meta( $post->ID, '_oi_style', true ),
		'period' => (string) get_post_meta( $post->ID, '_oi_period', true ),
		'budget' => (string) get_post_meta( $post->ID, '_oi_budget', true ),
		'scope'  => (string) get_post_meta( $post->ID, '_oi_scope', true ),
		'img'    => (string) get_the_post_thumbnail_url( $post, 'large' ),
		'desc'   => $excerpt,
		'link'   => get_permalink( $post ),
	);
}

/**
 * Cases to show. Until the theme is activated (and its samples registered),
 * e.g. in the theme preview, the bundled samples are shown instead.
 *
 * @param bool $featured Only cases marked for the front page.
 * @param int  $limit    Maximum number, -1 for all.
 * @return array<int,array<string,mixed>>
 */
function oi_get_cases( $featured = false, $limit = -1 ) {
	$args = array(
		'post_type'      => 'oi_case',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'no_found_rows'  => true,
	);
	if ( $featured ) {
		$args['meta_key']   = '_oi_featured'; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['meta_value'] = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$posts = get_posts( $args );
	if ( $posts ) {
		return array_map( 'oi_case_data', $posts );
	}

	$counts = wp_count_posts( 'oi_case' );
	if ( isset( $counts->publish ) && $counts->publish > 0 ) {
		return array(); // Real cases exist, none match: show nothing rather than samples.
	}

	$cases = array();
	foreach ( oi_demo_cases() as $c ) {
		if ( $featured && empty( $c['featured'] ) ) {
			continue;
		}
		$cases[] = array(
			'title'  => $c['title'],
			'type'   => $c['type'],
			'size'   => (int) $c['size'],
			'region' => $c['region'],
			'style'  => $c['style'],
			'period' => $c['period'],
			'budget' => $c['budget'],
			'scope'  => $c['scope'],
			'img'    => get_theme_file_uri( 'assets/images/' . $c['image'] ),
			'desc'   => $c['desc'],
			'link'   => '',
		);
	}
	return $limit > 0 ? array_slice( $cases, 0, $limit ) : $cases;
}

/* ---------------------------------------------------------------------------
 * 화면 출력
 * ------------------------------------------------------------------------- */

/**
 * [oi_cases featured="1" limit="6"] — case cards.
 * [oi_cases filter="1"] — every case, with space-type and size filters.
 */
function oi_cases_shortcode( $atts ) {
	$atts  = shortcode_atts( array( 'featured' => '0', 'limit' => '-1', 'filter' => '0' ), $atts, 'oi_cases' );
	$cases = oi_get_cases( '1' === $atts['featured'], (int) $atts['limit'] );

	$GLOBALS['oi_needs_modal'] = true;

	ob_start();

	if ( '1' === $atts['filter'] ) {
		$order = array( '아파트', '단독주택', '부분시공' );
		$types = array_values( array_unique( array_filter( wp_list_pluck( $cases, 'type' ) ) ) );
		usort(
			$types,
			function ( $a, $b ) use ( $order ) {
				$ia = array_search( $a, $order, true );
				$ib = array_search( $b, $order, true );
				return ( false === $ia ? 99 : $ia ) - ( false === $ib ? 99 : $ib );
			}
		);
		echo '<div class="oi-filters"><div class="oi-filters__groups">';
		echo '<div class="oi-filter-group" role="group" aria-label="공간 유형">';
		echo '<button type="button" class="oi-chip" data-filter="type" data-value="" aria-pressed="true">전체</button>';
		foreach ( $types as $type ) {
			printf( '<button type="button" class="oi-chip" data-filter="type" data-value="%1$s" aria-pressed="false">%2$s</button>', esc_attr( $type ), esc_html( $type ) );
		}
		echo '</div><div class="oi-filter-group" role="group" aria-label="평형">';
		foreach ( array( '' => '모든 평형', 's' => '20평대 이하', 'm' => '30평대', 'l' => '40평 이상' ) as $band => $label ) {
			printf( '<button type="button" class="oi-chip" data-filter="size" data-value="%1$s" aria-pressed="%3$s">%2$s</button>', esc_attr( $band ), esc_html( $label ), '' === $band ? 'true' : 'false' );
		}
		echo '</div></div><p class="oi-filter-count" aria-live="polite"></p></div>';
	}

	echo '<div class="oi-case-grid">';
	foreach ( $cases as $i => $c ) {
		$meta = array_filter( array( $c['size'] ? $c['size'] . '평' : '', $c['style'], $c['period'] ) );
		printf(
			'<button type="button" class="oi-case-card oi-reveal" style="--d:%1$ss" data-case="%2$s" data-type="%3$s" data-size="%4$d" aria-label="%5$s 자세히 보기">'
			. '<span class="oi-case-card__thumb">%6$s%7$s</span>'
			. '<span class="oi-case-card__body"><span class="oi-case-card__title">%8$s</span><span class="oi-case-card__meta">%9$s</span></span>'
			. '</button>',
			esc_attr( ( $i % 3 ) * 0.08 ),
			esc_attr( wp_json_encode( $c ) ),
			esc_attr( $c['type'] ),
			(int) $c['size'],
			esc_attr( $c['title'] ),
			$c['img'] ? sprintf( '<img src="%s" alt="" loading="lazy" width="800" height="600">', esc_url( $c['img'] ) ) : '',
			$c['type'] ? '<span class="oi-case-card__tag">' . esc_html( $c['type'] ) . '</span>' : '',
			esc_html( $c['title'] ),
			implode( '', array_map( function ( $m ) { return '<span>' . esc_html( $m ) . '</span>'; }, $meta ) )
		);
	}
	echo '<p class="oi-empty"' . ( $cases ? ' hidden' : '' ) . '>조건에 맞는 시공사례가 없어요. 다른 조건을 선택해 보세요.</p>';
	echo '</div>';

	return ob_get_clean();
}
add_shortcode( 'oi_cases', 'oi_cases_shortcode' );

/**
 * The case detail dialog, printed once on pages that list cases.
 */
function oi_case_modal() {
	if ( empty( $GLOBALS['oi_needs_modal'] ) ) {
		return;
	}
	$contact = get_page_by_path( 'contact' ) ? home_url( '/contact/' ) : '#';
	?>
	<div class="oi-modal" id="oi-case-modal" role="dialog" aria-modal="true" aria-labelledby="oi-modal-title" hidden>
		<div class="oi-modal__backdrop" data-close></div>
		<div class="oi-modal__panel">
			<button type="button" class="oi-modal__close" data-close aria-label="닫기">×</button>
			<img class="oi-modal__img" src="" alt="">
			<div class="oi-modal__info">
				<p class="oi-eyebrow oi-modal__type"></p>
				<h3 class="oi-modal__title" id="oi-modal-title"></h3>
				<p class="oi-modal__desc"></p>
				<dl class="oi-spec"></dl>
				<div class="oi-modal__actions">
					<a class="oi-btn" href="<?php echo esc_url( $contact ); ?>">이런 스타일로 견적 받기</a>
					<a class="oi-btn oi-btn--line oi-modal__more" href="#" hidden>자세히 보기</a>
				</div>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'oi_case_modal', 5 );

/**
 * [oi_case_spec] — the facts table on a single case page.
 */
function oi_case_spec_shortcode() {
	$post = get_post();
	if ( ! $post || 'oi_case' !== $post->post_type ) {
		return '';
	}
	$c    = oi_case_data( $post );
	$rows = array(
		'공간 유형' => $c['type'],
		'지역'    => $c['region'],
		'평형'    => $c['size'] ? $c['size'] . '평' : '',
		'스타일'   => $c['style'],
		'공사 기간' => $c['period'],
		'공사 범위' => $c['scope'],
		'총 공사비' => $c['budget'] ? $c['budget'] . ' (VAT 별도)' : '',
	);
	$html = '<dl class="oi-spec">';
	foreach ( array_filter( $rows ) as $label => $value ) {
		$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
	return $html . '</dl>';
}
add_shortcode( 'oi_case_spec', 'oi_case_spec_shortcode' );

/* ---------------------------------------------------------------------------
 * 테마를 켤 때: 샘플 시공사례·페이지 등록
 * ------------------------------------------------------------------------- */

/**
 * Copies a theme image into the media library once and returns its id.
 *
 * @param string $file File name under assets/images.
 * @param string $title Attachment title.
 * @return int Attachment id, 0 on failure.
 */
function oi_import_theme_image( $file, $title ) {
	$map = (array) get_option( 'oi_imported_images', array() );
	if ( ! empty( $map[ $file ] ) && get_post( $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}

	$path = get_theme_file_path( 'assets/images/' . $file );
	if ( ! is_readable( $path ) ) {
		return 0;
	}
	$upload = wp_upload_bits( 'ongyeol-' . $file, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $title,
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title . ' 시공 사진' );

	$map[ $file ] = $id;
	update_option( 'oi_imported_images', $map, false );
	return (int) $id;
}

/**
 * Creates the (empty) pages the page-{slug}.html templates belong to, once.
 * Also runs in the theme preview, so its menu links do not lead to a 404.
 */
function oi_ensure_pages() {
	$version = '1';
	if ( get_option( 'oi_pages_version' ) === $version ) {
		return;
	}
	$pages = array(
		'portfolio' => '시공사례',
		'contact'   => '견적 문의',
	);
	foreach ( $pages as $slug => $title ) {
		if ( ! get_page_by_path( $slug ) ) {
			wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_name'   => $slug,
					'post_title'  => $title,
				)
			);
		}
	}
	update_option( 'oi_pages_version', $version );
}
add_action( 'init', 'oi_ensure_pages' );

/**
 * Registers the bundled sample cases a few at a time.
 *
 * Each photo is resized into several image sizes, which is slow on a cold or
 * modest server, so this never runs all at once while the theme is switched
 * on. The admin notice below calls it again and again until every case is in.
 * Cases stay drafts while this runs, and are published together at the end, so
 * the site never shows a half-finished list (it keeps showing the bundled
 * samples until then).
 *
 * @param float $budget Seconds to keep starting new cases before stopping.
 * @return array{done:bool,busy:bool,total:int,count:int}
 */
function oi_seed_step( $budget = 6.0 ) {
	$cases = oi_demo_cases();
	$total = count( $cases );
	$state = array( 'done' => false, 'busy' => false, 'total' => $total, 'count' => 0 );

	if ( get_option( 'oi_cases_seeded' ) ) {
		$state['done']  = true;
		$state['count'] = $total;
		return $state;
	}
	if ( get_transient( 'oi_seed_lock' ) ) {
		$state['busy'] = true; // Another request is working on it.
		return $state;
	}
	set_transient( 'oi_seed_lock', 1, 45 );
	@set_time_limit( 60 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

	global $wpdb;
	$done_ids = array(); // case index => post id, for the cases that are complete.
	$started  = microtime( true );
	foreach ( $cases as $i => $c ) {
		$name = 'case-' . sprintf( '%02d', $i + 1 );
		// 직접 조회: WP_Query는 로그인하지 않았거나 작성자가 다르면 초안을 name으로 찾지 못한다.
		$id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'oi_case' AND post_name = %s AND post_status NOT IN ( 'trash', 'auto-draft' ) ORDER BY ID LIMIT 1",
				$name
			)
		);
		if ( $id && get_post_meta( $id, '_oi_seed_ok', true ) ) {
			$done_ids[ $i ] = $id; // Finished in an earlier step.
			continue;
		}
		if ( microtime( true ) - $started >= $budget ) {
			break;
		}

		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'oi_case',
					'post_status'  => 'draft',
					'post_name'    => $name,
					'post_title'   => $c['title'],
					'post_excerpt' => $c['desc'],
					'post_content' => "<!-- wp:paragraph -->\n<p>" . esc_html( $c['desc'] ) . "</p>\n<!-- /wp:paragraph -->",
					'menu_order'   => $i,
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
		}
		wp_set_object_terms( $id, $c['type'], 'oi_case_type' );
		update_post_meta( $id, '_oi_size', (int) $c['size'] );
		update_post_meta( $id, '_oi_region', $c['region'] );
		update_post_meta( $id, '_oi_style', $c['style'] );
		update_post_meta( $id, '_oi_period', $c['period'] );
		update_post_meta( $id, '_oi_budget', $c['budget'] );
		update_post_meta( $id, '_oi_scope', $c['scope'] );
		update_post_meta( $id, '_oi_featured', $c['featured'] ? '1' : '' );

		$thumb = oi_import_theme_image( $c['image'], $c['title'] );
		if ( $thumb ) {
			set_post_thumbnail( $id, $thumb );
		}
		// A photo that cannot be imported is retried, but not forever.
		$tries = (int) get_post_meta( $id, '_oi_seed_tries', true ) + 1;
		update_post_meta( $id, '_oi_seed_tries', $tries );
		if ( $thumb || $tries >= 3 ) {
			update_post_meta( $id, '_oi_seed_ok', '1' );
			$done_ids[ $i ] = $id;
		}
	}
	delete_transient( 'oi_seed_lock' );

	$state['count'] = count( $done_ids );

	if ( $state['count'] >= $total ) { // Every one of the cases is complete: publish them together.
		foreach ( $done_ids as $post_id ) {
			if ( 'draft' === get_post_status( $post_id ) ) {
				wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' ) );
			}
		}
		update_option( 'oi_cases_seeded', 1 );
		delete_option( 'oi_seed_pending' );
		flush_rewrite_rules();
		$state['done'] = true;
	}
	return $state;
}

/**
 * Admin AJAX: one more step of the sample registration.
 */
function oi_ajax_seed() {
	check_ajax_referer( 'oi_seed', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	wp_send_json_success( oi_seed_step() );
}
add_action( 'wp_ajax_oi_seed', 'oi_ajax_seed' );

/**
 * Progress notice that drives the registration while an admin screen is open.
 */
function oi_seed_notice() {
	if ( ! get_option( 'oi_seed_pending' ) || get_option( 'oi_cases_seeded' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$total = count( oi_demo_cases() );
	$data  = array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'oi_seed' ),
		'total' => $total,
	);
	?>
	<div class="notice notice-info" id="oi-seed">
		<p><strong>MS Interior</strong> 샘플 시공사례를 등록하는 중이에요. <span class="oi-seed__text">준비 중…</span><br>
		<small>사진을 한 장씩 처리해서 1~2분쯤 걸릴 수 있어요. 이 화면을 열어 둔 채로 기다려 주세요. 닫아도 다음에 관리자 화면을 열면 이어서 진행돼요.</small></p>
		<p><progress max="<?php echo (int) $total; ?>" value="0" style="width:100%;max-width:420px"></progress></p>
	</div>
	<script>
	( function ( cfg ) {
		var box = document.getElementById( 'oi-seed' ), txt = box.querySelector( '.oi-seed__text' ), bar = box.querySelector( 'progress' ), fails = 0;
		function step() {
			var fd = new FormData();
			fd.append( 'action', 'oi_seed' );
			fd.append( 'nonce', cfg.nonce );
			fetch( cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } )
				.then( function ( r ) { if ( ! r.ok ) throw new Error( r.status ); return r.json(); } )
				.then( function ( j ) {
					if ( ! j.success ) throw new Error( 'fail' );
					fails = 0;
					var d = j.data;
					bar.value = d.count;
					txt.textContent = d.count + ' / ' + d.total + '건';
					if ( d.done ) {
						txt.textContent = '완료! 시공사례 ' + d.total + '건이 등록됐어요.';
						box.className = 'notice notice-success';
						setTimeout( function () { location.reload(); }, 1500 );
					} else {
						setTimeout( step, d.busy ? 3000 : 300 );
					}
				} )
				.catch( function () {
					fails++;
					if ( fails >= 6 ) {
						txt.textContent = '중단됐어요. 화면을 새로고침하면 이어서 진행해요.';
						box.className = 'notice notice-warning';
						return;
					}
					txt.textContent = '응답이 늦어요. 다시 시도하는 중… (' + fails + '/6)';
					setTimeout( step, 3000 * fails );
				} );
		}
		step();
	} )( <?php echo wp_json_encode( $data ); ?> );
	</script>
	<?php
}
add_action( 'admin_notices', 'oi_seed_notice' );

/**
 * Runs when the theme is switched on (not in the theme preview). Only quick
 * work happens here; the sample cases are registered by oi_seed_step().
 */
function oi_setup_content() {
	oi_register_cases();
	oi_ensure_pages();
	if ( ! get_option( 'oi_cases_seeded' ) ) {
		update_option( 'oi_seed_pending', 1, false );
	}
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'oi_setup_content' );
