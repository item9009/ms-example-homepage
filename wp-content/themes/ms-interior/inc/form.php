<?php
/**
 * 견적 문의 폼 (Contact Form 7).
 *
 * 폼은 CF7이 켜져 있으면 한 번 자동으로 만들어지고, id는 `oi_cf7_id` 옵션에 저장됩니다.
 * 받는 주소는 wp-config.php에서 ONGYEOL_INQUIRY_EMAIL로 바꿀 수 있고,
 * 정하지 않으면 사이트 관리자 이메일(설정 > 일반)을 씁니다.
 * WP Mail SMTP로 Gmail을 쓴다면 이 주소가 SMTP 계정과 같아야 메일이 나갑니다.
 *
 * @package ms-interior
 */

function oi_inquiry_email() {
	return defined( 'ONGYEOL_INQUIRY_EMAIL' ) ? ONGYEOL_INQUIRY_EMAIL : get_option( 'admin_email' );
}

function oi_is_estimate_form( $form ) {
	return $form && (int) $form->id() === (int) get_option( 'oi_cf7_id' );
}

/**
 * Creates the estimate form once Contact Form 7 is active.
 */
function oi_create_estimate_form() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return;
	}
	$version = '2'; // 폼 마크업을 바꾸면 올려 주세요. 이미 만든 폼의 마크업만 새로 고칩니다.
	$saved   = (int) get_option( 'oi_cf7_id' );
	$exists  = $saved && get_post( $saved ) && 'wpcf7_contact_form' === get_post_type( $saved );
	if ( $exists && get_option( 'oi_cf7_version' ) === $version ) {
		return;
	}

	$form_markup = <<<'FORM'
<div class="oi-form">
<div class="oi-form__step"><h3 class="oi-form__heading"><span>1</span>연락처</h3><div class="oi-fields">
<label class="oi-field"><span class="oi-label">이름 <span class="oi-req">*</span></span>[text* oi-name autocomplete:name]</label>
<label class="oi-field"><span class="oi-label">휴대폰 번호 <span class="oi-req">*</span></span>[tel* oi-phone autocomplete:tel placeholder "010-0000-0000"]</label>
</div></div>
<div class="oi-form__step"><h3 class="oi-form__heading"><span>2</span>공사할 집</h3><div class="oi-fields">
<label class="oi-field"><span class="oi-label">시공 지역 <span class="oi-req">*</span></span>[text* oi-region placeholder "예: 성남시 분당구 정자동"]</label>
<label class="oi-field"><span class="oi-label">주거 형태 <span class="oi-req">*</span></span>[select* oi-housing first_as_label "선택해 주세요" "아파트" "빌라·연립" "단독주택" "오피스텔"]</label>
<label class="oi-field"><span class="oi-label">평수 (공급면적) <span class="oi-req">*</span></span>[number* oi-size min:5 max:200 placeholder "예: 32"]</label>
<label class="oi-field"><span class="oi-label">희망 착공일</span>[date oi-start]<span class="oi-hint">정해지지 않았다면 비워 두셔도 돼요.</span></label>
<div class="oi-field oi-field--full"><span class="oi-label">공사 범위 (여러 개 선택)</span><div class="oi-choices">[checkbox oi-scope use_label_element "전체 리모델링" "주방" "욕실" "확장" "도배·바닥" "샷시" "조명·전기" "붙박이장"]</div></div>
<div class="oi-field oi-field--full"><span class="oi-label">예상 예산</span><div class="oi-choices">[radio oi-budget use_label_element default:5 "1천만 원 미만" "1천~3천만 원" "3천~6천만 원" "6천만 원 이상" "상담 후 결정"]</div></div>
</div></div>
<div class="oi-form__step"><h3 class="oi-form__heading"><span>3</span>추가 요청</h3><div class="oi-fields">
<label class="oi-field oi-field--full"><span class="oi-label">원하는 스타일이나 고민을 자유롭게 적어 주세요</span>[textarea oi-message x5 placeholder "예: 시공사례의 '분당 34평 웜 모던' 느낌이 좋아요. 아이 방 수납이 고민이에요."]</label>
<div class="oi-field oi-field--full oi-agree">[acceptance oi-agree]개인정보 수집·이용에 동의합니다. <span class="oi-req">(필수)</span>[/acceptance]<p class="oi-agree-box">수집 항목: 이름, 휴대폰 번호, 시공 지역 · 이용 목적: 견적 상담 및 연락 · 보유 기간: 상담 종료 후 1년</p></div>
</div></div>
<div class="oi-form__submit">[submit "무료 견적 신청하기"]<small>입력하신 정보는 상담 목적으로만 사용돼요.</small></div>
</div>
FORM;
	// 줄바꿈이 있으면 CF7이 <br>·<p>를 끼워 넣어 레이아웃이 깨지므로 태그 사이 공백을 없앤다.
	$form_markup = trim( preg_replace( '/>\s+</', '><', $form_markup ) );

	if ( $exists ) {
		$form  = WPCF7_ContactForm::get_instance( $saved );
		$props = $form->get_properties();
		$props['form'] = $form_markup;
		$form->set_properties( $props );
		$form->save();
		update_option( 'oi_cf7_version', $version );
		return;
	}

	$mail_body = "이름: [oi-name]\n휴대폰: [oi-phone]\n\n시공 지역: [oi-region]\n주거 형태: [oi-housing]\n평수: [oi-size]평\n희망 착공일: [oi-start]\n공사 범위: [oi-scope]\n예상 예산: [oi-budget]\n\n추가 요청:\n[oi-message]\n\n-- \n이 메일은 [_site_title] ([_site_url]) 견적 문의 폼에서 발송되었습니다.";

	$form  = WPCF7_ContactForm::get_template( array( 'title' => '인테리어 견적 문의' ) );
	$props = $form->get_properties();

	$props['form']                          = $form_markup;
	$props['mail']['subject']               = '[견적 문의] [oi-region] [oi-size]평 [oi-name] 님';
	$props['mail']['body']                  = $mail_body;
	$props['messages']['mail_sent_ok']      = '견적 신청이 접수됐어요. 담당 팀장이 영업일 기준 당일 안에 연락드릴게요.';
	$props['messages']['mail_sent_ng']      = '신청을 보내지 못했어요. 잠시 후 다시 시도하시거나 전화로 문의해 주세요.';
	$props['messages']['validation_error']  = '입력하신 내용을 다시 확인해 주세요.';
	$props['messages']['accept_terms']      = '개인정보 수집·이용에 동의해 주세요.';
	$props['messages']['invalid_required']  = '필수 입력 항목이에요.';
	$props['messages']['invalid_tel']       = '휴대폰 번호를 정확히 입력해 주세요.';
	$props['messages']['invalid_number']    = '평수를 숫자로 입력해 주세요.';
	$props['messages']['number_too_small']  = '평수를 5 이상으로 입력해 주세요.';
	$props['messages']['number_too_large']  = '평수를 200 이하로 입력해 주세요.';
	$form->set_properties( $props );
	$form->save();

	update_option( 'oi_cf7_id', (int) $form->id() );
	update_option( 'oi_cf7_version', $version );
}
add_action( 'init', 'oi_create_estimate_form', 20 );

/**
 * Sender and recipient: the inquiry address. Reply-To is left out because
 * the form asks for a phone number, not an email address.
 */
function oi_estimate_mail_routing( $properties, $form ) {
	if ( is_admin() || ! oi_is_estimate_form( $form ) ) {
		return $properties;
	}
	$to = oi_inquiry_email();
	$properties['mail']['sender']             = '[_site_title] <' . $to . '>';
	$properties['mail']['recipient']          = $to;
	$properties['mail']['additional_headers'] = '';
	return $properties;
}
add_filter( 'wpcf7_contact_form_properties', 'oi_estimate_mail_routing', 10, 2 );

/**
 * Spam trap: a hidden field that real visitors never fill in.
 */
function oi_estimate_honeypot_field( $html ) {
	$form = function_exists( 'wpcf7_get_current_contact_form' ) ? wpcf7_get_current_contact_form() : null;
	if ( ! oi_is_estimate_form( $form ) ) {
		return $html;
	}
	return $html . '<div class="oi-hp" aria-hidden="true"><label>웹사이트 <input type="text" name="oi-website" value="" tabindex="-1" autocomplete="off"></label></div>';
}
add_filter( 'wpcf7_form_elements', 'oi_estimate_honeypot_field' );

function oi_estimate_honeypot_check( $spam, $submission = null ) {
	if ( $spam ) {
		return $spam;
	}
	$submission = $submission ? $submission : WPCF7_Submission::get_instance();
	if ( $submission && oi_is_estimate_form( $submission->get_contact_form() ) && '' !== trim( (string) $submission->get_posted_data( 'oi-website' ) ) ) {
		return true;
	}
	return $spam;
}
add_filter( 'wpcf7_spam', 'oi_estimate_honeypot_check', 10, 2 );

/**
 * [oi_estimate_form] — renders the estimate form.
 */
function oi_estimate_form_shortcode() {
	$id = (int) get_option( 'oi_cf7_id' );
	if ( ! $id || ! shortcode_exists( 'contact-form-7' ) ) {
		return '<p class="oi-form-notice">견적 폼을 준비 중이에요. 전화나 카카오톡으로 문의해 주세요.<br><small>(관리자: Contact Form 7 플러그인을 켜면 폼이 자동으로 만들어져요.)</small></p>';
	}
	// 이 폼의 레이아웃은 테마가 잡으므로, 렌더링하는 동안만 CF7의 자동 <p>/<br>을 끈다.
	add_filter( 'wpcf7_autop_or_not', '__return_false', 99 );
	$html = do_shortcode( '[contact-form-7 id="' . $id . '" html_class="oi-estimate"]' );
	remove_filter( 'wpcf7_autop_or_not', '__return_false', 99 );
	return $html;
}
add_shortcode( 'oi_estimate_form', 'oi_estimate_form_shortcode' );
