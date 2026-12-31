<?php
$settings    = omid_get_settings();
$has_acc_app = is_dir( ABSPATH . 'accreditation-app' );
$insurances  = array_slice( array_filter( array_map( 'trim', explode( '،', $settings['insurances'] ) ) ), 0, 8 );
$logo_url    = omid_get_logo_url();
$wa_num      = preg_replace( '/[^0-9]/', '', (string) ( $settings['whatsapp_phone'] ?? '' ) );
$em_tel      = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '' ) );
$appt_tel    = preg_replace( '/[^0-9+]/', '', (string) ( $settings['appointment_phone'] ?? '' ) );
$clinic_ph   = ! empty( $settings['clinic_phone'] ) ? $settings['clinic_phone'] : '021-44491904';
$clinic_tel  = preg_replace( '/[^0-9+]/', '', (string) $clinic_ph );
?>

<!-- Online Lab & PACS Results Modal -->
<div id="omid-portal-modal" class="omid-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="omid-modal-title">
	<div class="omid-modal">
		<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
			<h3 id="omid-modal-title" style="margin:0;color:var(--navy);font-size:18px;display:flex;align-items:center;gap:8px;">
				<?php echo omid_icon( 'flask', 20 ); ?>
				<span>جواب‌دهی آنلاین آزمایشگاه و تصویربرداری</span>
			</h3>
			<button type="button" data-close-modal class="mobile-drawer-close" aria-label="بستن">
				<?php echo omid_icon( 'x', 17 ); ?>
			</button>
		</div>
		<p style="margin:0 0 14px;font-size:13.4px;color:var(--muted);">
			دسترسی به جواب آزمایش‌های پاتوبیولوژی (LIS) و تصاویر MRI / سی‌تی‌اسکن (PACS) <strong>به‌صورت کاملاً محرمانه و فقط با احراز هویت (شماره قبض/کد رهگیری و کد ملی)</strong> امکان‌پذیر است و هیچ نتیجه‌ای به‌صورت عمومی نمایش داده نمی‌شود.
		</p>

		<form id="omid-lab-pacs-form" method="post" action="#omid-portal-modal" novalidate style="margin-bottom:16px;">
			<div class="form-grid">
				<div class="form-field">
					<label>نوع سامانه *</label>
					<select name="portal_type">
						<option value="lab">جواب آزمایشگاه پاتوبیولوژی (LIS)</option>
						<option value="pacs">تصاویر رادیولوژی، MRI و CT (PACS)</option>
					</select>
				</div>
				<div class="form-field">
					<label>شماره قبض پذیرش / کد رهگیری *</label>
					<input type="text" name="receipt_code" dir="ltr" aria-required="true" placeholder="مثلاً LAB-40512" />
				</div>
				<div class="form-field" style="grid-column:1 / -1;">
					<label>کد ملی ۱۰ رقمی بیمار *</label>
					<input type="text" name="national_code" dir="ltr" aria-required="true" placeholder="۱۰ رقم بدون خط تیره" maxlength="10" />
				</div>
			</div>
			<button type="submit" class="btn btn-gold" style="width:100%;">احراز هویت و دسترسی امن به نتایج</button>
			<div id="omid-lab-pacs-msg" class="form-msg"></div>
		</form>

		<div style="display:grid;gap:10px;margin-bottom:14px;">
			<div class="v10-modal-row">
				<div style="display:flex;align-items:center;gap:12px;">
					<span class="clinical-ico-box"><?php echo omid_icon( 'flask', 20 ); ?></span>
					<div>
						<strong style="color:var(--fg);display:block;font-size:14.2px;">جواب‌دهی آزمایشگاه (LIS)</strong>
						<span style="font-size:12.2px;color:var(--fg-muted);">نسخه PDF معتبر همراه با کد اصالت</span>
					</div>
				</div>
				<?php if ( ! empty( $settings['lab_portal_url'] ) && '#' !== $settings['lab_portal_url'][0] ) : ?>
					<a href="<?php echo esc_url( $settings['lab_portal_url'] ); ?>" target="_blank" class="btn btn-gold btn-sm">ورود</a>
				<?php else : ?>
					<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" class="btn btn-outline btn-sm">داخلی ۱۲۵</a>
				<?php endif; ?>
			</div>

			<div class="v10-modal-row">
				<div style="display:flex;align-items:center;gap:12px;">
					<span class="clinical-ico-box"><?php echo omid_icon( 'scan', 20 ); ?></span>
					<div>
						<strong style="color:var(--fg);display:block;font-size:14.2px;">تصاویر MRI و سی‌تی‌اسکن (PACS)</strong>
						<span style="font-size:12.2px;color:var(--fg-muted);">مشاهده آنلاین کلیشه‌ها و گزارش رادیولوژیست</span>
					</div>
				</div>
				<?php if ( ! empty( $settings['pacs_portal_url'] ) && '#' !== $settings['pacs_portal_url'][0] ) : ?>
					<a href="<?php echo esc_url( $settings['pacs_portal_url'] ); ?>" target="_blank" class="btn btn-gold btn-sm">ورود</a>
				<?php else : ?>
					<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" class="btn btn-outline btn-sm">داخلی ۱۵۰</a>
				<?php endif; ?>
			</div>
		</div>

		<div class="v10-notice-amber" style="margin-bottom:0;padding:12px 15px;font-size:12.6px;">
			در صورت نیاز به راهنمایی برای دریافت جواب آزمایش یا تصویربرداری، با پذیرش بیمارستان به شماره <strong dir="ltr" style="display:inline;"><?php echo esc_html( $settings['appointment_phone'] ); ?></strong> تماس بگیرید.
		</div>
	</div>
</div>

<!-- Pre-Footer Architectural Glass CTA Banner (Flagship v14.0) -->
<?php
$prefooter_bg = function_exists( 'omid_resolve_local_media_url' ) ? omid_resolve_local_media_url( content_url( '/uploads/omid-real/lobby-5.jpg' ) ) : '';
$footer_bg    = function_exists( 'omid_resolve_local_media_url' ) ? omid_resolve_local_media_url( content_url( '/uploads/omid-real/hospital-exterior.jpg' ) ) : '';
?>
<section class="v10-prefooter-wrap">
	<div class="v10-prefooter-box">
		<?php if ( '' !== $prefooter_bg ) : ?>
			<img src="<?php echo esc_url( $prefooter_bg ); ?>" alt="" loading="lazy" class="v10-prefooter-bg" />
		<?php endif; ?>
		<div class="v10-prefooter-veil" aria-hidden="true"></div>
		<div class="v10-prefooter-inner">
			<div>
				<h2>سلامتی شما، اولویت ماست</h2>
				<p>همین حالا نوبت کلینیک تخصصی خود را آنلاین ثبت کنید یا با واحد پذیرش و اورژانس تماس بگیرید.</p>
			</div>
			<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
				<a href="<?php echo esc_url( home_url( '/nobat/' ) ); ?>" class="btn btn-gold btn-lg">
					<?php echo omid_icon( 'calendar', 17 ); ?>
					<span>دریافت نوبت آنلاین (شمسی)</span>
				</a>
				<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" class="btn btn-glass-dark btn-lg" dir="ltr">
					<?php echo omid_icon( 'phone', 17 ); ?>
					<span><?php echo esc_html( $settings['appointment_phone'] ); ?></span>
				</a>
				<?php if ( '' !== $wa_num ) : ?>
					<a href="https://wa.me/<?php echo esc_attr( $wa_num ); ?>" target="_blank" rel="noopener" class="btn btn-glass-dark btn-lg">
						<?php echo omid_icon( 'message', 17 ); ?>
						<span>مشاوره واتساپ</span>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>

<!-- Architectural Hospital Footer -->
<footer id="about" class="site-footer v10-footer">
	<?php if ( '' !== $footer_bg ) : ?>
		<img src="<?php echo esc_url( $footer_bg ); ?>" alt="" loading="lazy" class="v10-footer-bg" />
	<?php endif; ?>
	<div class="v10-footer-veil" aria-hidden="true"></div>
	<div class="container v10-footer-inner">
		<div class="v10-footer-top-cards">
			<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="v10-footer-contact-card v8-spotlight">
				<span class="v10-footer-contact-ico"><?php echo omid_icon( 'emergency', 24 ); ?></span>
				<div>
					<span>اورژانس شبانه‌روزی ۲۴ ساعته</span>
					<strong dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></strong>
				</div>
			</a>
			<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" class="v10-footer-contact-card v8-spotlight">
				<span class="v10-footer-contact-ico"><?php echo omid_icon( 'phone', 24 ); ?></span>
				<div>
					<span>پذیرش و نوبت‌دهی بیمارستان</span>
					<strong dir="ltr"><?php echo esc_html( $settings['appointment_phone'] ); ?></strong>
				</div>
			</a>
			<a href="tel:<?php echo esc_attr( $clinic_tel ); ?>" class="v10-footer-contact-card v8-spotlight">
				<span class="v10-footer-contact-ico"><?php echo omid_icon( 'stethoscope', 24 ); ?></span>
				<div>
					<span>کلینیک تخصصی و فوق‌تخصصی</span>
					<strong dir="ltr"><?php echo esc_html( $clinic_ph ); ?></strong>
				</div>
			</a>
		</div>

		<div class="v10-footer-main">
			<div>
				<div class="v10-footer-brand">
					<span class="omid-logo-animated is-footer">
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $settings['hospital_name'] ); ?>" loading="lazy" />
					</span>
					<div>
						<h3><?php echo esc_html( $settings['hospital_name'] ); ?></h3>
						<span>درمان دقیق، آرامشِ واقعی</span>
					</div>
				</div>
				<p class="v10-footer-desc">
					<?php echo esc_html( $settings['hospital_name'] ); ?> با همکاری <?php echo esc_html( $settings['doctors_count'] ); ?>+ پزشک متخصص و فوق‌تخصص، <?php echo esc_html( $settings['departments_count'] ); ?> بخش و کلینیک فعال و اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?>، همراه سلامت شما در غرب تهران است.
				</p>
				<div class="v10-footer-meta-row">
					<?php echo omid_icon( 'map-pin', 17 ); ?>
					<span><?php echo esc_html( $settings['address'] ); ?></span>
				</div>
				<div class="v10-footer-meta-row">
					<?php echo omid_icon( 'mail', 17 ); ?>
					<a href="mailto:<?php echo esc_attr( $settings['email'] ); ?>" dir="ltr"><?php echo esc_html( $settings['email'] ); ?></a>
				</div>
				<div class="lux-footer-navapps" style="margin-top:18px;">
					<a href="<?php echo esc_url( $settings['balad_url'] ?? 'https://balad.ir/p/2ZleUxrwWwggKY' ); ?>" target="_blank" rel="noopener" class="omid-navapp-pill is-balad"><?php echo omid_brand_icon( 'balad', 18 ); ?><span>مسیریابی با بلد</span></a>
					<a href="<?php echo esc_url( $settings['neshan_url'] ?? 'https://neshan.org/maps/@35.765315,51.316083,21z,0p/places/eba9d2f904d271bcbc164c128379ae38' ); ?>" target="_blank" rel="noopener" class="omid-navapp-pill is-neshan"><?php echo omid_brand_icon( 'neshan', 18 ); ?><span>مسیریابی با نشان</span></a>
					<a href="<?php echo esc_url( $settings['google_maps_url'] ?? 'https://maps.app.goo.gl/CPXZLBDfWECzEXa69' ); ?>" target="_blank" rel="noopener" class="omid-navapp-pill is-gmaps"><?php echo omid_brand_icon( 'google-maps', 18 ); ?><span>گوگل مپ</span></a>
				</div>
			</div>

			<div>
				<h4>دسترسی سریع</h4>
				<ul class="v10-footer-links">
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'omid_department' ) ); ?>">بخش‌ها و کلینیک‌های تخصصی (۲۵)</a></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>">فهرست کامل پزشکان (<?php echo esc_html( $settings['doctors_count'] ); ?>)</a></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'omid_service' ) ); ?>">مراکز تشخیصی و پاراکلینیک</a></li>
					<li><a href="<?php echo esc_url( home_url( '/#tariffs' ) ); ?>">تعرفه‌های مصوب و سهم بیمه</a></li>
					<li><a href="<?php echo esc_url( home_url( '/patient-guide/' ) ); ?>">راهنمای مراجعین و طبقات</a></li>
					<li><a href="<?php echo esc_url( home_url( '/virtual-tour/' ) ); ?>">تور مجازی بیمارستان امید</a></li>
					<li><a href="<?php echo esc_url( home_url( '/building-3d/' ) ); ?>">نمای سه‌بعدی ساختمان</a></li>
					<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">درباره بیمارستان امید و گواهینامه‌ها</a></li>
					<li><a href="<?php echo esc_url( home_url( '/#news' ) ); ?>">اخبار و آموزش سلامت</a></li>
					<li><a href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>">گالری تصاویر فضاهای بیمارستان</a></li>
					<li><a href="<?php echo esc_url( home_url( '/patients-rights/' ) ); ?>">منشور حقوق بیمار</a></li>
					<li><a href="<?php echo esc_url( home_url( '/ipd/' ) ); ?>">واحد بیماران بین‌الملل (IPD)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">تماس با بیمارستان و اورژانس</a></li>
					<?php if ( $has_acc_app ) : ?>
						<li><a href="<?php echo esc_url( home_url( '/accreditation-app/' ) ); ?>">سامانه اعتباربخشی</a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-hospital-dashboard' ) ); ?>">پورتال پرسنل و مدیریت</a></li>
				</ul>

				<h4 style="margin-top:24px;">ساعات کاری</h4>
				<p class="v10-footer-hours">
					کلینیک تخصصی: <?php echo esc_html( $settings['clinic_hours'] ); ?><br />
					ساعات ملاقات: <?php echo esc_html( $settings['visiting_hours'] ); ?><br />
					اورژانس: ۲۴ ساعته در تمامی ایام سال
				</p>
			</div>

			<div>
				<h4>اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?></h4>
				<?php $cert_img = function_exists( 'omid_resolve_local_media_url' ) ? omid_resolve_local_media_url( content_url( '/uploads/omid-real/cert-accreditation.jpeg' ) ) : ''; ?>
				<a href="<?php echo esc_url( home_url( '/about/#about-certs' ) ); ?>" class="v10-footer-cert-frame">
					<?php if ( '' !== $cert_img ) : ?>
						<img src="<?php echo esc_url( $cert_img ); ?>" alt="گواهینامه اعتباربخشی ملی بیمارستان امید" loading="lazy" />
					<?php else : ?>
						<div style="padding:18px 14px;text-align:center;background:linear-gradient(145deg,#ffffff,#eef7fa);border-radius:14px;color:#0a2239;">
							<div style="font-weight:900;font-size:15px;color:#0a7e96;"><?php echo esc_html( $settings['accreditation_grade'] ); ?></div>
							<div style="font-size:12px;color:#526b84;margin-top:4px;">گواهینامه ملی اعتباربخشی وزارت بهداشت · <?php echo esc_html( $settings['accreditation_year'] ); ?></div>
						</div>
					<?php endif; ?>
				</a>
				<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:16px;">
					<?php foreach ( $insurances as $ins ) : ?>
						<span class="v10-footer-ins-chip"><?php echo esc_html( $ins ); ?></span>
					<?php endforeach; ?>
				</div>

				<div class="omid-newsletter-box" id="omid-newsletter-section">
					<h4 style="margin:0 0 6px;">خبرنامه سلامت و اطلاعیه‌های امید</h4>
					<p style="margin:0 0 10px;font-size:12.4px;color:var(--fg-muted);">تازه‌ترین مطالب آموزشی پزشکان و اطلاعیه‌های کلینیک را دریافت کنید.</p>
					<form id="omid-newsletter-form" method="post" action="#omid-newsletter-section" novalidate class="omid-newsletter-form">
						<input type="text" name="contact" dir="ltr" aria-required="true" placeholder="ایمیل یا موبایل (0912...)" aria-label="ایمیل یا شماره موبایل برای عضویت در خبرنامه" />
						<button type="submit" class="btn btn-gold btn-sm">عضویت</button>
					</form>
					<div id="omid-newsletter-msg" class="form-msg" style="margin-top:8px;"></div>
				</div>
			</div>
		</div>

		<div class="v10-footer-bottom">
			<span>© <?php echo esc_html( class_exists( 'Omid_Jalali' ) ? Omid_Jalali::current_jalali_year( true ) : gmdate( 'Y' ) ); ?> <?php echo esc_html( $settings['hospital_name'] ); ?> — تمامی حقوق محفوظ است.</span>
			<span>تهران، جنت‌آباد مرکزی، خیابان بهار · <span dir="ltr"><?php echo esc_html( $settings['email'] ); ?></span></span>
		</div>
	</div>
</footer>

<!-- Discreet Desktop Quick Action Dock -->
<div class="omid-fab-dock" aria-label="دسترسی سریع">
	<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="omid-fab-btn is-em" data-tooltip="اورژانس ۲۴ ساعته" aria-label="تماس با اورژانس">
		<?php echo omid_icon( 'phone', 19 ); ?>
	</a>
	<?php if ( '' !== $wa_num ) : ?>
		<a href="https://wa.me/<?php echo esc_attr( $wa_num ); ?>" target="_blank" rel="noopener" class="omid-fab-btn" data-tooltip="پشتیبانی واتساپ" aria-label="واتساپ پذیرش">
			<?php echo omid_icon( 'message', 19 ); ?>
		</a>
	<?php endif; ?>
	<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="omid-fab-btn" data-tooltip="نوبت‌دهی آنلاین" aria-label="نوبت‌دهی آنلاین">
		<?php echo omid_icon( 'calendar', 19 ); ?>
	</a>
	<button type="button" id="omid-a11y-toggle" class="omid-fab-btn" data-tooltip="تنظیمات خوانایی و دسترس‌پذیری" aria-label="تنظیمات خوانایی و دسترس‌پذیری" aria-expanded="false" aria-controls="omid-a11y-panel">
		<span aria-hidden="true" style="font-weight:900;font-size:13px;letter-spacing:-0.5px;">A+</span>
	</button>
	<button type="button" id="omid-scroll-top" class="omid-fab-btn omid-fab-top" data-tooltip="بازگشت به بالا" aria-label="بازگشت به بالا">
		<?php echo omid_icon( 'arrow-up', 19 ); ?>
	</button>
</div>

<!-- Patient Accessibility & Reading Panel -->
<div id="omid-a11y-panel" class="omid-a11y-panel" role="dialog" aria-label="تنظیمات خوانایی و دسترس‌پذیری" hidden>
	<div class="omid-a11y-head">
		<strong>تنظیمات خوانایی بیمار</strong>
		<button type="button" id="omid-a11y-close" class="omid-a11y-close" aria-label="بستن">×</button>
	</div>
	<div class="omid-a11y-row">
		<span>اندازه متن</span>
		<div class="omid-a11y-btns">
			<button type="button" data-a11y-font="down" aria-label="کوچک کردن متن">A-</button>
			<button type="button" data-a11y-font="reset" aria-label="اندازه عادی متن">A</button>
			<button type="button" data-a11y-font="up" aria-label="بزرگ کردن متن">A+</button>
		</div>
	</div>
	<div class="omid-a11y-row">
		<span>کنتراست بالا</span>
		<button type="button" id="omid-a11y-contrast" class="omid-a11y-switch" aria-pressed="false">خاموش</button>
	</div>
	<div class="omid-a11y-row">
		<span>کاهش انیمیشن</span>
		<button type="button" id="omid-a11y-motion" class="omid-a11y-switch" aria-pressed="false">خاموش</button>
	</div>
</div>

<!-- Mobile Sticky Action Bar -->
<nav class="omid-mobile-bottom-bar" aria-label="دسترسی سریع موبایل">
	<button type="button" class="mob-bar-item" data-open-mobile-drawer>
		<?php echo omid_icon( 'menu', 19 ); ?>
		<span>منو</span>
	</button>
	<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="mob-bar-item is-primary" data-open-portal-tab="book">
		<?php echo omid_icon( 'calendar', 19 ); ?>
		<span>نوبت آنلاین</span>
	</a>
	<button type="button" class="mob-bar-item" data-open-lab-modal>
		<?php echo omid_icon( 'flask', 19 ); ?>
		<span>جواب آزمایش</span>
	</button>
	<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="mob-bar-item is-em">
		<?php echo omid_icon( 'phone', 19 ); ?>
		<span>اورژانس</span>
	</a>
</nav>

<?php wp_footer(); ?>
</body>
</html>
