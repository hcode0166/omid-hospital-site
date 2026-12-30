<?php
get_header();
$settings = omid_get_settings();
$em_tel     = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$appt_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['appointment_phone'] ?? '02144480185' ) );
$clinic_ph  = ! empty( $settings['clinic_phone'] ) ? $settings['clinic_phone'] : '021-44491904';
$clinic_tel = preg_replace( '/[^0-9+]/', '', (string) $clinic_ph );

while ( have_posts() ) :
	the_post();
	$pid        = get_the_ID();
	$slug       = get_post_field( 'post_name', $pid );
	$feat_photo = omid_get_real_post_photo( $pid, 'large' );
	$slug_bg    = array(
		'about'           => '/wp-content/uploads/omid-real/hospital-exterior.jpg',
		'contact'         => '/wp-content/uploads/omid-real/lobby-6.jpg',
		'patient-guide'   => '/wp-content/uploads/omid-real/lobby-4.jpg',
		'patients-rights' => '/wp-content/uploads/omid-real/lobby-5.jpg',
		'gallery'         => '/wp-content/uploads/omid-real/royal-14.jpg',
	);
	$hero_bg     = '' !== $feat_photo ? $feat_photo : ( $slug_bg[ $slug ] ?? '/wp-content/uploads/omid-real/hospital-exterior.jpg' );
	$hero_bg     = function_exists( 'omid_resolve_local_media_url' ) ? omid_resolve_local_media_url( $hero_bg ) : $hero_bg;
	$floors_data = ( 'patient-guide' === $slug && class_exists( 'Omid_Portal_Manager' ) )
		? Omid_Portal_Manager::get_floor_guide()
		: array();
	?>

	<!-- CINEMATIC PAGE HERO (Lovable v10.1) -->
	<section class="lux-inner-hero">
		<?php if ( '' !== $hero_bg ) : ?>
			<div class="lux-inner-hero-bg" style="background-image:url('<?php echo esc_url( $hero_bg ); ?>');" aria-hidden="true"></div>
		<?php endif; ?>
		<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
		<div class="v8-hero-grid-overlay" aria-hidden="true"></div>
		<div class="container">
			<div class="lux-inner-hero-row">
				<div>
					<nav class="lux-breadcrumb" aria-label="مسیر صفحه">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
						<span>/</span>
						<span><?php the_title(); ?></span>
					</nav>
					<div class="lux-eyebrow" style="margin-bottom:12px;">
						<span class="lux-eyebrow-dot"></span>
						<span><?php echo esc_html( $settings['hospital_name'] ); ?></span>
					</div>
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="lux-inner-hero-sub"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php else : ?>
						<p class="lux-inner-hero-sub"><?php echo esc_html( $settings['tagline'] ); ?></p>
					<?php endif; ?>
				</div>

				<div style="display:flex;gap:10px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( home_url( '/nobat/' ) ); ?>" class="btn btn-gold">
						<?php echo omid_icon( 'calendar', 16 ); ?>
						<span>نوبت‌دهی آنلاین</span>
					</a>
					<a href="<?php echo esc_url( home_url( '/departments/ipd-department/' ) ); ?>" class="btn btn-glass-dark">
						<?php echo omid_icon( 'globe', 16 ); ?>
						<span>بیماران بین‌الملل (IPD)</span>
					</a>
				</div>
			</div>
		</div>
	</section>

	<?php $is_clinic_app = in_array( $slug, array( 'nobat', 'patient-panel', 'staff-panel', 'doctor-panel', 'developer-panel' ), true ); ?>
	<main class="lux-inner-shell">
		<div class="container">
			<div class="lux-article-layout"<?php echo $is_clinic_app ? ' style="grid-template-columns:minmax(0,1fr);"' : ''; ?>>
				<!-- Main Frosted-Glass Page Content -->
				<article class="lux-glass-article"<?php echo $is_clinic_app ? ' style="min-width:0;max-width:100%;padding:clamp(8px,2vw,20px) 0;background:transparent;border:0;box-shadow:none;"' : ''; ?>>
					<div class="lux-article-prose" style="min-width:0;max-width:100%;">
						<?php the_content(); ?>
					</div>

					<?php if ( 'contact' === $slug ) : ?>
						<div class="v10-guide-module" id="omid-contact-section" style="margin-top:26px;">
							<span class="section-kicker">فرم تماس مستقیم</span>
							<h2 style="margin:0 0 8px;font-size:22px;font-weight:900;color:var(--fg);">ارسال پیام مستقیم به روابط عمومی و پذیرش بیمارستان</h2>
							<p style="margin:0 0 16px;font-size:13.6px;color:var(--fg-muted);">درخواست، سوال یا هماهنگی خود را ثبت کنید تا با کد رهگیری توسط کارشناسان ما پیگیری شود.</p>
							<form id="omid-contact-form" method="post" action="#omid-contact-section" novalidate>
								<input type="hidden" name="inquiry_type" value="contact" />
								<div class="form-grid">
									<div class="form-field">
										<label>نام و نام خانوادگی *</label>
										<input type="text" name="full_name" required placeholder="نام و نام خانوادگی" />
									</div>
									<div class="form-field">
										<label>شماره تماس (موبایل یا تلفن ثابت) *</label>
										<input type="tel" name="phone" dir="ltr" required placeholder="0912xxxxxxx یا 02144426690" />
									</div>
									<div class="form-field">
										<label>واحد مرتبط</label>
										<input type="text" name="department_name" placeholder="پذیرش، روابط عمومی، بیمه، آزمایشگاه..." />
									</div>
									<div class="form-field">
										<label>موضوع پیام *</label>
										<input type="text" name="subject" required placeholder="موضوع تماس..." />
									</div>
								</div>
								<div class="form-field">
									<label>متن پیام *</label>
									<textarea name="message" rows="4" required placeholder="جزئیات درخواست یا پرسش خود را بنویسید..."></textarea>
								</div>
								<button type="submit" class="btn btn-gold" style="width:100%;">ارسال پیام و دریافت کد رهگیری</button>
								<div id="omid-contact-msg" class="form-msg"></div>
							</form>
						</div>
					<?php endif; ?>

					<?php if ( 'patient-guide' === $slug ) : ?>
						<?php if ( ! empty( $floors_data ) ) : ?>
							<div class="v10-guide-module" id="desk-floors">
								<span class="section-kicker">نقشه تعاملی طبقات</span>
								<h2 style="margin:0 0 6px;font-size:22px;font-weight:900;color:var(--fg);">دسترسی سریع به بخش‌ها در هر طبقه</h2>
								<p style="margin:0;font-size:13.8px;color:var(--fg-muted);">موقعیت بخش‌های بستری، کلینیک‌ها، اورژانس و واحدهای پاراکلینیک به تفکیک طبقه:</p>

								<div class="v10-floor-stack">
									<?php foreach ( array_reverse( $floors_data, true ) as $fkey => $fdata ) : ?>
										<div class="v10-floor-row">
											<div class="v10-floor-label"><?php echo esc_html( $fdata['label'] ?? $fkey ); ?></div>
											<div class="v10-floor-chips">
												<?php foreach ( (array) ( $fdata['units'] ?? array() ) as $u ) :
													$is_em = ( ( $u['style'] ?? '' ) === 'red' );
													?>
													<span class="v10-floor-chip <?php echo $is_em ? 'is-emergency' : ''; ?>">
														<?php echo esc_html( $u['title'] ?? '' ); ?>
													</span>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>

						<div class="v10-guide-module">
							<span class="section-kicker">ساعات فعالیت و ملاقات</span>
							<h2 style="margin:0 0 6px;font-size:22px;font-weight:900;color:var(--fg);">زمان‌بندی حضور و ملاقات در بیمارستان امید</h2>
							<div class="v10-hours-grid">
								<div class="v10-hour-box v8-spotlight">
									<?php echo omid_icon( 'emergency', 26 ); ?>
									<strong>اورژانس و تریاژ</strong>
									<span>۲۴ ساعته در تمامی ایام سال · خط مستقیم: <span dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></span></span>
								</div>
								<div class="v10-hour-box v8-spotlight">
									<?php echo omid_icon( 'stethoscope', 26 ); ?>
									<strong>کلینیک‌های تخصصی</strong>
									<span><?php echo esc_html( $settings['clinic_hours'] ); ?></span>
								</div>
								<div class="v10-hour-box v8-spotlight">
									<?php echo omid_icon( 'clock', 26 ); ?>
									<strong>ساعات ملاقات بیماران</strong>
									<span><?php echo esc_html( $settings['visiting_hours'] ); ?></span>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</article>

				<?php if ( ! $is_clinic_app ) : ?>
				<!-- Executive Clinical Sidebar -->
				<aside class="lux-inner-sidebar">
					<div class="lux-side-card is-dark v8-spotlight">
						<h3>ارتباط سریع با بیمارستان امید</h3>
						<p style="margin:0 0 14px;font-size:13px;color:var(--fg-muted);line-height:1.85;">
							<?php echo esc_html( $settings['address'] ); ?>
						</p>
						<div style="display:grid;gap:9px;">
							<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-emergency" style="width:100%;">
								<?php echo omid_icon( 'emergency', 15 ); ?>
								<span>اورژانس ۲۴/۷: <span dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></span></span>
							</a>
							<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" class="btn btn-glass-dark" style="width:100%;">
								<?php echo omid_icon( 'phone', 15 ); ?>
								<span>پذیرش: <span dir="ltr"><?php echo esc_html( $settings['appointment_phone'] ); ?></span></span>
							</a>
							<a href="tel:<?php echo esc_attr( $clinic_tel ); ?>" class="btn btn-gold" style="width:100%;">
								<?php echo omid_icon( 'stethoscope', 15 ); ?>
								<span>کلینیک: <span dir="ltr"><?php echo esc_html( $clinic_ph ); ?></span></span>
							</a>
						</div>
					</div>

					<div class="lux-side-card v8-spotlight">
						<h3>صفحات و راهنماهای اصلی</h3>
						<ul class="lux-side-links">
							<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><span>درباره بیمارستان و گواهینامه‌ها</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>"><span>گالری تصاویر بیمارستان</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/patient-guide/' ) ); ?>"><span>راهنمای مراجعین و طبقات</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/patients-rights/' ) ); ?>"><span>منشور حقوق بیمار</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><span>تماس با ما و نشانی</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>"><span>فهرست پزشکان</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
						</ul>
					</div>

					<div class="lux-side-card v8-spotlight">
						<h3>مسیریابی روی نقشه</h3>
						<div class="wc-nav-apps" style="margin-top:8px;">
							<a href="<?php echo esc_url( $settings['balad_url'] ?? 'https://balad.ir/p/2ZleUxrwWwggKY' ); ?>" target="_blank" rel="noopener" class="wc-nav-app-btn is-balad" style="flex:1;justify-content:center;"><?php echo omid_brand_icon( 'balad', 19 ); ?><span>بلد</span></a>
							<a href="<?php echo esc_url( $settings['neshan_url'] ?? 'https://neshan.org/maps/@35.765315,51.316083,21z,0p/places/eba9d2f904d271bcbc164c128379ae38' ); ?>" target="_blank" rel="noopener" class="wc-nav-app-btn is-neshan" style="flex:1;justify-content:center;"><?php echo omid_brand_icon( 'neshan', 19 ); ?><span>نشان</span></a>
							<a href="<?php echo esc_url( $settings['google_maps_url'] ?? 'https://maps.app.goo.gl/CPXZLBDfWECzEXa69' ); ?>" target="_blank" rel="noopener" class="wc-nav-app-btn is-gmaps" style="width:100%;justify-content:center;"><?php echo omid_brand_icon( 'google-maps', 19 ); ?><span>مسیریابی با گوگل مپ</span></a>
						</div>
					</div>
				</aside>
				<?php endif; ?>
			</div>
		</div>
	</main>
<?php endwhile; ?>
<?php
get_footer();
