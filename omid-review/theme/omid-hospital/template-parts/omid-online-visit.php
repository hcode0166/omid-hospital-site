<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** Online visit: video / audio / chat request + local camera/mic test + chat demo. */
$omid_ov_depts = get_posts( array(
	'post_type'      => 'omid_department',
	'post_status'    => 'publish',
	'posts_per_page' => 25,
	'orderby'        => 'title',
	'order'          => 'ASC',
) );
?>
<section id="online-visit" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">ویزیت آنلاین</span>
				<h2>ویزیت ویدیویی، صوتی و چت با پزشک</h2>
				<p>درخواست را ثبت کنید؛ پذیرش زمان را هماهنگ می‌کند. قبل از ویزیت، دوربین و میکروفون را همین‌جا تست کنید.</p>
			</div>
			<a href="<?php echo esc_url( home_url( '/virtual-tour/' ) ); ?>" class="btn btn-outline btn-sm">تور مجازی بیمارستان</a>
		</div>

		<div class="omid-ov-grid">
			<div class="v10-booking-card v8-spotlight">
				<div class="omid-ov-types" role="tablist" aria-label="نوع ویزیت">
					<button type="button" class="is-active" data-ov-type="video">📹 ویدیویی</button>
					<button type="button" data-ov-type="audio">🎙 صوتی</button>
					<button type="button" data-ov-type="chat">💬 چت</button>
				</div>
				<form id="omid-ov-form" novalidate>
					<div class="form-grid">
						<div class="form-field">
							<label>نام و نام خانوادگی *</label>
							<input type="text" name="patient_name" placeholder="نام و نام خانوادگی" />
						</div>
						<div class="form-field">
							<label>شماره موبایل *</label>
							<input type="tel" name="phone" dir="ltr" inputmode="numeric" maxlength="11" placeholder="0912xxxxxxx" />
						</div>
						<div class="form-field">
							<label>بخش / تخصص</label>
							<select name="department">
								<option value="">انتخاب بخش...</option>
								<?php foreach ( $omid_ov_depts as $d ) : ?>
									<option value="<?php echo esc_attr( $d->post_title ); ?>"><?php echo esc_html( $d->post_title ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-field">
							<label>شرح کوتاه علت مراجعه</label>
							<input type="text" name="note" placeholder="مثلاً پیگیری جواب آزمایش" />
						</div>
					</div>
					<button type="submit" class="btn btn-gold btn-lg" style="width:100%;">ثبت درخواست ویزیت آنلاین</button>
					<div id="omid-ov-msg" class="form-msg" aria-live="polite"></div>
				</form>
			</div>

			<div class="v10-booking-card v8-spotlight">
				<h3 style="margin-top:0;">تست دوربین و میکروفون</h3>
				<div class="omid-ov-stage">
					<video id="omid-ov-video" autoplay muted playsinline></video>
					<div class="omid-ov-stage-empty" id="omid-ov-empty">پیش‌نمایش دوربین اینجا نمایش داده می‌شود</div>
				</div>
				<div class="omid-ov-controls">
					<button type="button" class="btn btn-primary btn-sm" id="omid-ov-start">شروع تست</button>
					<button type="button" class="btn btn-outline btn-sm" id="omid-ov-mic" disabled>قطع میکروفون</button>
					<button type="button" class="btn btn-outline btn-sm" id="omid-ov-cam" disabled>قطع دوربین</button>
					<button type="button" class="btn btn-outline btn-sm" id="omid-ov-stop" disabled>پایان</button>
				</div>
				<p id="omid-ov-status" class="omid-ov-status" aria-live="polite"></p>

				<h3>چت با پذیرش</h3>
				<div class="omid-ov-chat" id="omid-ov-chat">
					<p class="omid-guide-msg is-bot">سلام، برای هماهنگی ویزیت آنلاین در خدمتم. سؤالتان را بنویسید.</p>
				</div>
				<form class="omid-guide-form" id="omid-ov-chat-form">
					<input type="text" id="omid-ov-chat-input" placeholder="پیام شما..." autocomplete="off" />
					<button type="submit">ارسال</button>
				</form>
			</div>
		</div>

		<div class="omid-tour-strip v8-spotlight">
			<div>
				<strong>تور مجازی و مدل سه‌بعدی بیمارستان</strong>
				<p>تور فعلی آماده است؛ فایل‌های ۳۶۰ درجه و ویدیوهای بخش‌ها که برسد، همین‌جا جایگذاری می‌شود.</p>
			</div>
			<div class="omid-tour-actions">
				<a class="btn btn-primary btn-sm" href="<?php echo esc_url( home_url( '/virtual-tour/' ) ); ?>">مشاهده تور مجازی</a>
				<a class="btn btn-outline btn-sm" href="<?php echo esc_url( home_url( '/building-3d/' ) ); ?>">مدل سه‌بعدی ساختمان</a>
			</div>
		</div>
	</div>
</section>
