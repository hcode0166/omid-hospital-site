<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings    = omid_get_settings();
$em_tel      = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$appt_tel    = preg_replace( '/[^0-9+]/', '', (string) ( $settings['appointment_phone'] ?? '02144480185' ) );
$doctors_url = get_post_type_archive_link( 'omid_doctor' );
$depts_url   = get_post_type_archive_link( 'omid_department' );
?>

<!-- ======================================================================
     MOHEB-INSPIRED MODULE A: ADMISSION-TO-DISCHARGE 5-STEP JOURNEY
     & HOSPITAL AMENITIES (راهنمای پذیرش تا ترخیص + امکانات رفاهی بیمارستان)
     ====================================================================== -->
<section id="admission-journey" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">راهنمای گام‌به‌گام مراجعین</span>
				<h2>مسیر شفاف از پذیرش تا ترخیص در بیمارستان امید</h2>
				<p>تمامی مراحل بستری، استعلام بیمه، مراقبت بالینی و دریافت خلاصه پرونده پیش از مراجعه به‌صورت روشن در اختیار شماست</p>
			</div>
			<a href="<?php echo esc_url( home_url( '/patient-guide/' ) ); ?>" class="btn btn-glass-dark btn-sm">
				<span>راهنمای کامل مراجعین</span>
				<?php echo omid_icon( 'arrow-l', 15 ); ?>
			</a>
		</div>

		<div class="v9-journey-grid">
			<div class="v9-journey-step v8-spotlight">
				<div class="v9-step-top">
					<span class="v9-step-badge">۰۱</span>
					<span class="v9-step-ico"><?php echo omid_icon( 'calendar', 20 ); ?></span>
				</div>
				<h3>دریافت نوبت یا دستور بستری</h3>
				<p>نوبت کلینیک را آنلاین رزرو کنید یا برگه دستور بستری پزشک معالج را به همراه مدارک قبلی آماده نمایید.</p>
			</div>

			<div class="v9-journey-step v8-spotlight">
				<div class="v9-step-top">
					<span class="v9-step-badge">۰۲</span>
					<span class="v9-step-ico"><?php echo omid_icon( 'file-check', 20 ); ?></span>
				</div>
				<h3>پذیرش و استعلام آنلاین بیمه</h3>
				<p>در لابی همکف با ارائه کارت ملی و کد بیمه پایه یا معرفی‌نامه بیمه تکمیلی، پذیرش الکترونیک انجام می‌شود.</p>
			</div>

			<div class="v9-journey-step v8-spotlight">
				<div class="v9-step-top">
					<span class="v9-step-badge">۰۳</span>
					<span class="v9-step-ico"><?php echo omid_icon( 'heart', 20 ); ?></span>
				</div>
				<h3>بستری و مراقبت تیم تخصصی</h3>
				<p>استقرار در بخش تخصصی، مراقبت ویژه یا سوئیت رویال VIP همراه با پایش مستمر پرستاری و ایمنی بیمار.</p>
			</div>

			<div class="v9-journey-step v8-spotlight">
				<div class="v9-step-top">
					<span class="v9-step-badge">۰۴</span>
					<span class="v9-step-ico"><?php echo omid_icon( 'shield', 20 ); ?></span>
				</div>
				<h3>آموزش حین ترخیص و دارو</h3>
				<p>ارائه دستورالعمل مراقبت در منزل، برنامه دارویی از داروخانه بیمارستان و زمان ویزیت پیگیری.</p>
			</div>

			<div class="v9-journey-step v8-spotlight">
				<div class="v9-step-top">
					<span class="v9-step-badge">۰۵</span>
					<span class="v9-step-ico"><?php echo omid_icon( 'clipboard', 20 ); ?></span>
				</div>
				<h3>دریافت مدارک و پیگیری آنلاین</h3>
				<p>دسترسی به خلاصه پرونده، جواب آزمایش‌ها (LIS)، تصاویر PACS و امکان ثبت درخواست مدارک پزشکی.</p>
			</div>
		</div>

		<!-- Hospital Amenities & Why Omid Split Strip -->
		<div class="v9-amenities-why-grid">
			<!-- Hospital Amenities (امکانات رفاهی بیمارستان — الهام از محب کوثر) -->
			<div class="v9-panel-glass v8-spotlight">
				<span class="section-kicker">رفاه بیمار و همراه</span>
				<h3 class="v9-panel-title">امکانات رفاهی و پشتیبانی بیمارستان امید</h3>
				<div class="v9-amenities-list">
					<div class="v9-amenity-item">
						<span class="v9-am-ico"><?php echo omid_icon( 'map-pin', 18 ); ?></span>
						<div>
							<strong>پارکینگ و دسترسی آسان غرب تهران</strong>
							<span>واقع در جنت‌آباد مرکزی، خیابان بهار با مسیر سرراست برای خودرو و آمبولانس</span>
						</div>
					</div>
					<div class="v9-amenity-item">
						<span class="v9-am-ico"><?php echo omid_icon( 'award', 18 ); ?></span>
						<div>
							<strong>سوئیت‌های رویال (VIP) و فضای همراه</strong>
							<span>۵ اتاق اختصاصی در طبقه چهارم با تخت همراه و امکانات رفاهی ممتاز</span>
						</div>
					</div>
					<div class="v9-amenity-item">
						<span class="v9-am-ico"><?php echo omid_icon( 'flask', 18 ); ?></span>
						<div>
							<strong>داروخانه و پاراکلینیک یکپارچه</strong>
							<span>تأمین سریع نسخه‌های بستری و سرپایی همراه با مشاوره داروساز</span>
						</div>
					</div>
					<div class="v9-amenity-item">
						<span class="v9-am-ico"><?php echo omid_icon( 'globe', 18 ); ?></span>
						<div>
							<strong>خدمات دسترس‌پذیری و واحد IPD</strong>
							<span>ویلچر، رمپ استاندارد سالمندان و مترجم اختصاصی انگلیسی و عربی</span>
						</div>
					</div>
				</div>
			</div>

			<!-- Why Omid Hospital? (چرا بیمارستان امید؟ — الهام از چرا محب؟) -->
			<div class="v9-panel-glass v9-panel-accent v8-spotlight">
				<span class="section-kicker">چرا بیمارستان تخصصی امید؟</span>
				<h3 class="v9-panel-title">چهار رکن اعتماد بیماران به ما</h3>
				<div class="v9-why-grid">
					<div class="v9-why-box">
						<span class="v9-why-ico"><?php echo omid_icon( 'stethoscope', 20 ); ?></span>
						<strong>۱۹۷+ پزشک برجسته</strong>
						<p>حضور متخصصان، فوق‌تخصصان و پزشکان سهامدار باسابقه در ۴۸ رشته بالینی</p>
					</div>
					<div class="v9-why-box">
						<span class="v9-why-ico"><?php echo omid_icon( 'shield', 20 ); ?></span>
						<strong>اعتباربخشی درجه یک</strong>
						<p>پایش دوره‌ای ایمنی جراحی، کنترل عفونت و حفظ کامل منشور حقوق بیمار</p>
					</div>
					<div class="v9-why-box">
						<span class="v9-why-ico"><?php echo omid_icon( 'scan', 20 ); ?></span>
						<strong>تجهیزات روز دنیا</strong>
						<p>MRI، سی‌تی‌اسکن، لاپاراسکوپی پیشرفته و بخش‌های ویژه ICU و NICU</p>
					</div>
					<div class="v9-why-box">
						<span class="v9-why-ico"><?php echo omid_icon( 'heart', 20 ); ?></span>
						<strong>همراهی ۲۴ ساعته</strong>
						<p>پاسخگویی شبانه‌روزی اورژانس، پذیرش آنلاین و پیگیری رضایتمندی بیماران</p>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- ======================================================================
     MOHEB-INSPIRED MODULE B: INTERACTIVE PATIENT SATISFACTION SURVEY
     (نظرسنجی آنلاین رضایتمندی بیماران — متصل به دیتابیس وردپرس)
     ====================================================================== -->
<section id="patient-survey" class="section lux-reveal">
	<div class="container">
		<div class="v9-survey-shell v8-spotlight">
			<div class="v9-survey-info">
				<span class="section-kicker">نظرسنجی رضایتمندی مراجعین</span>
				<h2>تجربه حضور شما در بیمارستان امید چگونه بود؟</h2>
				<p>
					ارزیابی واقعی شما مستقیماً در سامانه بهبود کیفیت و اعتباربخشی بیمارستان امید ثبت می‌شود و به ما کمک می‌کند استاندارد خدمات درمانی و رفاهی را هر روز ارتقا دهیم.
				</p>
				<div class="v9-survey-badges">
					<span><?php echo omid_icon( 'check', 15 ); ?> بررسی مستقیم توسط واحد بهبود کیفیت</span>
					<span><?php echo omid_icon( 'shield', 15 ); ?> حفظ کامل محرمانگی اطلاعات بیمار</span>
					<span><?php echo omid_icon( 'award', 15 ); ?> صدور کد رهگیری اختصاصی پس از ثبت</span>
				</div>
			</div>

			<form id="omid-satisfaction-form" method="post" action="#patient-survey" novalidate class="v9-survey-form">
				<div class="v9-rating-rows">
					<?php
					$criteria = array(
						'reception' => 'سرعت پذیرش و برخورد پرسنل',
						'doctor'    => 'کیفیت ویزیت پزشک و پاسخگویی',
						'nursing'   => 'مراقبت پرستاری و توجه به بیمار',
						'hygiene'   => 'پاکیزگی، آرامش و امکانات رفاهی',
					);
					foreach ( $criteria as $ckey => $clabel ) : ?>
						<div class="v9-rate-row" data-rate-group="<?php echo esc_attr( $ckey ); ?>">
							<span class="v9-rate-label"><?php echo esc_html( $clabel ); ?></span>
							<div class="v9-stars" role="radiogroup" aria-label="<?php echo esc_attr( $clabel ); ?>">
								<?php for ( $st = 1; $st <= 5; $st++ ) : ?>
									<button type="button" class="v9-star" data-star-val="<?php echo esc_attr( $st ); ?>" aria-label="<?php echo esc_attr( $st . ' از ۵' ); ?>" aria-pressed="false">
										<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.3 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9L12 2.5z"/></svg>
									</button>
								<?php endfor; ?>
								<input type="hidden" name="rate_<?php echo esc_attr( $ckey ); ?>" value="0" />
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="form-grid" style="margin-top:14px;">
					<div class="form-field">
						<label>نام (اختیاری)</label>
						<input type="text" name="survey_name" placeholder="مراجعه‌کننده گرامی" />
					</div>
					<div class="form-field">
						<label>بخش مراجعه‌شده</label>
						<input type="text" name="survey_dept" placeholder="مثلاً اورژانس، کلینیک قلب، بخش رویال" />
					</div>
				</div>
				<div class="form-field">
					<label>پیشنهاد یا نکته تکمیلی (اختیاری)</label>
					<input type="text" name="survey_note" placeholder="هر نکته‌ای که به بهبود خدمات کمک می‌کند..." />
				</div>
				<button type="submit" class="btn btn-gold" style="width:100%;">
					<?php echo omid_icon( 'sparkles', 17 ); ?>
					<span>ثبت امتیاز در سامانه کیفیت بیمارستان</span>
				</button>
				<div id="omid-survey-msg" class="form-msg"></div>
			</form>
		</div>
	</div>
</section>
