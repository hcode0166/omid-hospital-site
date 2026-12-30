<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Omid local development features (2026-12-27):
 * stories/highlights, online visit (video/audio/chat request), medical guide
 * widget, per-department accent themes, simplified booking wizard (JS).
 * Doctor Plus licence is intentionally untouched.
 */

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'omid-dev', $uri . '/assets/css/omid-dev.css', array(), filemtime( $dir . '/assets/css/omid-dev.css' ) );
	wp_enqueue_script( 'omid-dev', $uri . '/assets/js/omid-dev.js', array(), filemtime( $dir . '/assets/js/omid-dev.js' ), true );
	wp_localize_script( 'omid-dev', 'OmidDev', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'omid_online_visit' ),
		'home'  => home_url( '/' ),
	) );
}, 30 );

add_action( 'init', function () {
	register_post_type( 'omid_online_visit', array(
		'labels'       => array( 'name' => 'درخواست‌های ویزیت آنلاین', 'singular_name' => 'ویزیت آنلاین' ),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-video-alt2',
		'supports'     => array( 'title', 'editor', 'custom-fields' ),
	) );
} );

function omid_dev_handle_online_visit() {
	check_ajax_referer( 'omid_online_visit', 'nonce' );
	$name  = sanitize_text_field( wp_unslash( $_POST['patient_name'] ?? '' ) );
	$phone = preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['phone'] ?? '' ) );
	$type  = sanitize_key( wp_unslash( $_POST['visit_type'] ?? 'video' ) );
	$dept  = sanitize_text_field( wp_unslash( $_POST['department'] ?? '' ) );
	$note  = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
	if ( '' === $name || ! preg_match( '/^09[0-9]{9}$/', $phone ) || ! in_array( $type, array( 'video', 'audio', 'chat' ), true ) ) {
		wp_send_json_error( array( 'message' => 'نام و شماره موبایل معتبر (۱۱ رقم با ۰۹) را وارد کنید.' ), 400 );
	}
	$code = 'OV-' . strtoupper( wp_generate_password( 6, false, false ) );
	$id   = wp_insert_post( array(
		'post_type'    => 'omid_online_visit',
		'post_status'  => 'private',
		'post_title'   => $code . ' — ' . $name,
		'post_content' => $note,
		'meta_input'   => array(
			'_omid_ov_code'  => $code,
			'_omid_ov_phone' => $phone,
			'_omid_ov_type'  => $type,
			'_omid_ov_dept'  => $dept,
		),
	), true );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'message' => 'ثبت درخواست انجام نشد؛ دوباره تلاش کنید.' ), 500 );
	}
	wp_send_json_success( array(
		'code'    => $code,
		'message' => 'درخواست ویزیت آنلاین ثبت شد. کد پیگیری: ' . $code . ' — پذیرش برای هماهنگی زمان تماس می‌گیرد.',
	) );
}
add_action( 'wp_ajax_omid_online_visit', 'omid_dev_handle_online_visit' );
add_action( 'wp_ajax_nopriv_omid_online_visit', 'omid_dev_handle_online_visit' );

/** Medical guide widget, bottom-left, on every front-end page. */
add_action( 'wp_footer', function () {
	if ( is_admin() ) {
		return;
	}
	$logo = function_exists( 'omid_get_logo_url' ) ? omid_get_logo_url() : '';
	?>
	<div class="omid-guide" id="omid-guide">
		<button type="button" class="omid-guide-btn" id="omid-guide-btn" aria-expanded="false" aria-controls="omid-guide-panel" aria-label="راهنمای بیمارستان امید">
			<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="" /><?php endif; ?>
			<span>راهنما</span>
		</button>
		<div class="omid-guide-panel" id="omid-guide-panel" hidden>
			<div class="omid-guide-head">
				<strong>راهنمای بیمارستان امید</strong>
				<button type="button" id="omid-guide-close" aria-label="بستن">×</button>
			</div>
			<div class="omid-guide-body" id="omid-guide-body">
				<p class="omid-guide-msg is-bot">سلام! برای نوبت، بخش‌ها، پزشکان، جواب آزمایش یا ویزیت آنلاین راهنمایی‌تان می‌کنم. در اورژانس با بیمارستان تماس بگیرید؛ این راهنما جایگزین توصیه پزشکی نیست.</p>
			</div>
			<div class="omid-guide-quick">
				<button type="button" data-guide="نوبت می‌خواهم">نوبت</button>
				<button type="button" data-guide="بخش‌ها">بخش‌ها</button>
				<button type="button" data-guide="پزشکان">پزشکان</button>
				<button type="button" data-guide="جواب آزمایش">جواب آزمایش</button>
				<button type="button" data-guide="ویزیت آنلاین">ویزیت آنلاین</button>
				<button type="button" data-guide="تور مجازی">تور مجازی</button>
			</div>
			<form class="omid-guide-form" id="omid-guide-form">
				<input type="text" id="omid-guide-input" placeholder="سؤالتان را بنویسید..." autocomplete="off" />
				<button type="submit">ارسال</button>
			</form>
		</div>
	</div>
	<?php
}, 40 );
