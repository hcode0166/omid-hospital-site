<?php
/**
 * Dedicated Flagship About Us Template (slug: about) — v8.2.0
 * Complete institutional profile, history, mission/vision/values, shareholder leadership,
 * clinical capabilities, 12 official certificates (with Lightbox), hospital spaces gallery,
 * and direct navigation with official Balad, Neshan, and Google Maps icons.
 */
get_header();

$settings      = omid_get_settings();
$em_tel        = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$appt_tel      = preg_replace( '/[^0-9+]/', '', (string) ( $settings['appointment_phone'] ?? '02144480185' ) );
$clinic_tel    = preg_replace( '/[^0-9+]/', '', (string) ( $settings['clinic_phone'] ?? '02144491904' ) );
$balad_url     = ! empty( $settings['balad_url'] ) ? $settings['balad_url'] : 'https://balad.ir/p/2ZleUxrwWwggKY';
$neshan_url    = ! empty( $settings['neshan_url'] ) ? $settings['neshan_url'] : 'https://neshan.org/maps/@35.765315,51.316083,21z,0p/places/eba9d2f904d271bcbc164c128379ae38';
$gmaps_url     = ! empty( $settings['google_maps_url'] ) ? $settings['google_maps_url'] : 'https://maps.app.goo.gl/CPXZLBDfWECzEXa69';
$doctors_count = (int) ( wp_count_posts( 'omid_doctor' )->publish ?? 197 );
$depts_count   = (int) ( wp_count_posts( 'omid_department' )->publish ?? 25 );
$acc_stats     = class_exists( 'Omid_Accreditation_Admin' )
	? Omid_Accreditation_Admin::get_summary_stats()
	: array( 'avg_score' => 95, 'total' => 8, 'completed' => 6 );

$certificates = array(
	array(
		'img'   => '/wp-content/uploads/omid-real/cert-accreditation.jpeg',
		'title' => 'گواهی اعتباربخشی ملی بیمارستان‌ها',
		'tag'   => 'وزارت بهداشت',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/cert-ipd.jpg',
		'title' => 'مجوز رسمی پذیرش بیماران بین‌الملل (IPD)',
		'tag'   => 'گردشگری سلامت',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/cert-laparoscopy.jpg',
		'title' => 'گواهینامه مرکز لاپاراسکوپی پایه',
		'tag'   => 'جراحی کم‌تهاجمی',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-12.jpg',
		'title' => 'پروانه بهره‌برداری ساختمان بیمارستان',
		'tag'   => 'مجوز رسمی',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-5.jpg',
		'title' => 'پلاک معاینه فنی ساختمان',
		'tag'   => 'ایمنی سازه',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-6.jpg',
		'title' => 'گواهی معاینه فنی و ایمنی ساختمان',
		'tag'   => 'ایمنی ساختمان',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-7.jpg',
		'title' => 'تقدیرنامه ایمن‌سازی و بهداشت',
		'tag'   => 'کنترل عفونت',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-9.jpg',
		'title' => 'تقدیرنامه خدمات درمانی دوران کرونا',
		'tag'   => 'مدیریت بحران',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-30002.jpg',
		'title' => 'لوح تقدیر مقابله با کووید-۱۹',
		'tag'   => 'تکریم کادر درمان',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-4.jpg',
		'title' => 'لوح تبریک هفته سلامت',
		'tag'   => 'آموزش سلامت',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-30001.jpg',
		'title' => 'لوح تبریک و گرامیداشت روز پزشک',
		'tag'   => 'پزشکان امید',
	),
	array(
		'img'   => '/wp-content/uploads/omid-real/certs/cert-3.jpg',
		'title' => 'تقدیرنامه کیفیت خدمات درمانی',
		'tag'   => 'ارتقای کیفیت',
	),
);

$spaces_gallery = array(
	array( 'img' => '/wp-content/uploads/omid-real/hospital-exterior.jpg', 'title' => 'نمای بیرونی بیمارستان تخصصی امید', 'cat' => 'lobby' ),
	array( 'img' => '/wp-content/uploads/omid-real/lobby-6.jpg', 'title' => 'لابی اصلی و پذیرش بیمارستان', 'cat' => 'lobby' ),
	array( 'img' => '/wp-content/uploads/omid-real/lobby-1.jpg', 'title' => 'فضای انتظار و راهنمای مراجعین', 'cat' => 'lobby' ),
	array( 'img' => '/wp-content/uploads/omid-real/lobby-4.jpg', 'title' => 'بخش پذیرش و راهنمایی بیماران', 'cat' => 'lobby' ),
	array( 'img' => '/wp-content/uploads/omid-real/lobby-5.jpg', 'title' => 'معماری داخلی لابی بیمارستان امید', 'cat' => 'lobby' ),
	array( 'img' => '/wp-content/uploads/omid-real/royal-14.jpg', 'title' => 'سوئیت اختصاصی بخش رویال (VIP)', 'cat' => 'royal' ),
	array( 'img' => '/wp-content/uploads/omid-real/royal-13.jpg', 'title' => 'فضای هتلینگ بخش رویال', 'cat' => 'royal' ),
	array( 'img' => '/wp-content/uploads/omid-real/certs/royal-10.jpg', 'title' => 'اتاق بستری ممتاز بخش رویال', 'cat' => 'royal' ),
	array( 'img' => '/wp-content/uploads/omid-real/certs/royal-15.jpg', 'title' => 'امکانات رفاهی همراه در بخش رویال', 'cat' => 'royal' ),
	array( 'img' => '/wp-content/uploads/omid-real/dept-icu.jpg', 'title' => 'بخش مراقبت‌های ویژه بزرگسالان (ICU)', 'cat' => 'clinical' ),
	array( 'img' => '/wp-content/uploads/omid-real/dept-nicu.jpg', 'title' => 'بخش مراقبت‌های ویژه نوزادان (NICU)', 'cat' => 'clinical' ),
	array( 'img' => '/wp-content/uploads/omid-real/dept-imaging.jpg', 'title' => 'مرکز تصویربرداری پزشکی MRI و سی‌تی‌اسکن', 'cat' => 'clinical' ),
	array( 'img' => '/wp-content/uploads/omid-real/gallery/clinic-1.jpg', 'title' => 'کلینیک‌های تخصصی و فوق‌تخصصی امید', 'cat' => 'clinical' ),
	array( 'img' => '/wp-content/uploads/omid-real/dept-physiotherapy.jpg', 'title' => 'بخش فیزیوتراپی و توانبخشی', 'cat' => 'clinical' ),
);
?>

<!-- 1. CINEMATIC ARCHITECTURAL ABOUT HERO -->
<section class="lux-inner-hero about-hero">
	<div class="lux-inner-hero-bg" style="background-image:url('/wp-content/uploads/omid-real/hospital-exterior.jpg');" aria-hidden="true"></div>
	<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
	<div class="v8-hero-grid-overlay" aria-hidden="true"></div>

	<div class="container">
		<div class="lux-inner-hero-row">
			<div>
				<nav class="lux-breadcrumb" aria-label="مسیر صفحه">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
					<span>/</span>
					<span>درباره بیمارستان امید</span>
				</nav>
				<div class="lux-eyebrow" style="margin-bottom:12px;">
					<span class="lux-eyebrow-dot"></span>
					<span>تأسیس پاییز ۱۳۹۵ · گواهی اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?> وزارت بهداشت</span>
				</div>
				<h1>درباره بیمارستان تخصصی و فوق تخصصی امید</h1>
				<p class="lux-inner-hero-sub">
					مرکز درمانی پیشرفته غرب تهران با بهره‌گیری از مدرن‌ترین تجهیزات پزشکی، کادر علمی برجسته و بالاترین استانداردهای ایمنی بیمار در خدمات کلینیکی، پاراکلینیکی، بستری، مراقبت‌های ویژه و بخش رویال (VIP).
				</p>
			</div>

			<div style="display:flex;gap:10px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="btn btn-gold">
					<?php echo omid_icon( 'calendar', 16 ); ?>
					<span>دریافت نوبت آنلاین</span>
				</a>
				<a href="#about-certs" class="btn btn-glass-dark">
					<?php echo omid_icon( 'award', 16 ); ?>
					<span>۱۲ گواهینامه و افتخار</span>
				</a>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>" class="btn btn-glass-dark">
					<?php echo omid_icon( 'stethoscope', 16 ); ?>
					<span>فهرست <?php echo esc_html( $doctors_count ); ?> پزشک</span>
				</a>
			</div>
		</div>
	</div>
</section>

<main class="lux-inner-shell about-shell">
	<div class="container">

		<!-- 2. FLOATING KPI STATS STRIP -->
		<div class="about-kpi-grid lux-reveal">
			<div class="about-kpi-card v8-spotlight">
				<span class="about-kpi-ico"><?php echo omid_icon( 'building', 22 ); ?></span>
				<div>
					<strong class="v6-stat-num">۱۳۹۵</strong>
					<span>سال افتتاح در غرب تهران</span>
				</div>
			</div>
			<div class="about-kpi-card v8-spotlight">
				<span class="about-kpi-ico"><?php echo omid_icon( 'activity', 22 ); ?></span>
				<div>
					<strong class="v6-stat-num"><?php echo esc_html( $settings['beds_count'] ); ?>+</strong>
					<span>تخت بستری و مراقبت ویژه فعال</span>
				</div>
			</div>
			<div class="about-kpi-card v8-spotlight">
				<span class="about-kpi-ico"><?php echo omid_icon( 'stethoscope', 22 ); ?></span>
				<div>
					<strong class="v6-stat-num"><?php echo esc_html( $doctors_count ); ?>+</strong>
					<span>پزشک متخصص و فوق‌تخصص</span>
				</div>
			</div>
			<div class="about-kpi-card v8-spotlight">
				<span class="about-kpi-ico"><?php echo omid_icon( 'award', 22 ); ?></span>
				<div>
					<strong class="v6-stat-num"><?php echo esc_html( $depts_count ); ?></strong>
					<span>بخش بستری و کلینیک تخصصی</span>
				</div>
			</div>
		</div>

		<!-- 3. HOSPITAL STORY, TIMELINE & ARCHITECTURAL COLLAGE -->
		<section class="about-section lux-reveal">
			<div class="about-story-grid">
				<div class="lux-glass-article" style="margin:0;">
					<span class="section-kicker">معرفی و پیشینه بیمارستان</span>
					<h2 style="margin:0 0 14px;font-size:clamp(22px,2.4vw,28px);color:var(--navy);">درمان دقیق، تجربه‌ای آرام و انسانی در غرب تهران</h2>
					<div class="lux-article-prose">
						<p>
							<strong>بیمارستان تخصصی و فوق‌تخصصی امید تهران</strong> در پاییز سال ۱۳۹۵ با هدف ارائه خدمات پزشکی و پرستاری منطبق با استانداردهای روز ملی و بین‌المللی در منطقه غرب تهران (جنت‌آباد مرکزی، خیابان بهار) افتتاح شد.
						</p>
						<p>
							این مجموعه درمانی شامل بخش‌های کلینیکی، پاراکلینیکی، بستری و سرپایی است و با تکیه بر <strong><?php echo esc_html( $settings['beds_count'] ); ?> تخت خواب فعال</strong>، همکاری <strong><?php echo esc_html( $doctors_count ); ?> پزشک متخصص و فوق‌تخصص</strong>، کادر پرستاری متعهد و تجهیزات پیشرفته تشخیصی و جراحی، خدمات درمانی شبانه‌روزی و مطلوب را در تراز بین‌المللی ارائه می‌دهد.
						</p>
					</div>

					<div class="about-timeline">
						<div class="about-tl-item">
							<span class="about-tl-year">۱۳۹۵</span>
							<div>
								<strong>افتتاح و آغاز به کار در غرب تهران</strong>
								<p>راه‌اندازی ساختمان مدرن بیمارستان امید با بخش‌های اورژانس، بستری، اتاق عمل و کلینیک‌های تخصصی.</p>
							</div>
						</div>
						<div class="about-tl-item">
							<span class="about-tl-year">توسعه بالینی</span>
							<div>
								<strong>تجهیز بخش‌های ویژه ICU، CCU، NICU و لاپاراسکوپی</strong>
								<p>توسعه جراحی‌های کم‌تهاجمی، تصویربرداری پیشرفته MRI/CT و راه‌اندازی آزمایشگاه پاتوبیولوژی و ژنتیک.</p>
							</div>
						</div>
						<div class="about-tl-item">
							<span class="about-tl-year">تراز جهانی</span>
							<div>
								<strong>اخذ مجوز رسمی IPD و افتتاح بخش رویال (VIP)</strong>
								<p>ایجاد ۵ سوئیت اختصاصی هتلینگ ممتاز در طبقه چهارم و راه‌اندازی واحد رسمی پذیرش بیماران بین‌الملل.</p>
							</div>
						</div>
						<div class="about-tl-item">
							<span class="about-tl-year"><?php echo esc_html( $settings['accreditation_year'] ); ?></span>
							<div>
								<strong>کسب گواهی اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?> (انطباق <?php echo esc_html( $acc_stats['avg_score'] ); ?>%)</strong>
								<p>ممیزی مستمر ایمنی بیمار، کنترل عفونت و نوسازی هوشمند خدمات آنلاین نوبت‌دهی و پاسخگویی مراجعین.</p>
							</div>
						</div>
					</div>
				</div>

				<div class="about-collage-col">
					<div class="about-collage-card">
						<a href="/wp-content/uploads/omid-real/hospital-exterior.jpg" class="about-collage-main" data-omid-lightbox>
							<img src="/wp-content/uploads/omid-real/hospital-exterior.jpg" alt="نمای بیرونی بیمارستان تخصصی و فوق تخصصی امید" loading="lazy" />
							<span class="gallery-tile-cap">ساختمان بیمارستان تخصصی امید — جنت‌آباد مرکزی</span>
						</a>
						<div class="about-collage-row">
							<a href="/wp-content/uploads/omid-real/lobby-6.jpg" class="about-collage-sub" data-omid-lightbox>
								<img src="/wp-content/uploads/omid-real/lobby-6.jpg" alt="لابی اصلی بیمارستان امید" loading="lazy" />
								<span class="gallery-tile-cap">لابی اصلی و پذیرش</span>
							</a>
							<a href="/wp-content/uploads/omid-real/royal-14.jpg" class="about-collage-sub" data-omid-lightbox>
								<img src="/wp-content/uploads/omid-real/royal-14.jpg" alt="بخش رویال VIP بیمارستان امید" loading="lazy" />
								<span class="gallery-tile-cap">بخش رویال (VIP)</span>
							</a>
						</div>
					</div>

					<div class="v6-glass-panel is-dark-glass" style="padding:24px 26px;">
						<span class="section-kicker" style="color:var(--gold-light);margin-bottom:6px;">تعهد به کیفیت و ایمنی</span>
						<h3 style="margin:0 0 8px;color:#fff;font-size:18px;">اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?></h3>
						<p style="margin:0 0 14px;color:rgba(226,236,248,0.88);font-size:13.4px;line-height:1.85;">
							تمامی فرآیندهای بالینی، چک‌لیست‌های ایمنی جراحی، کنترل عفونت و حفظ کرامت بیمار تحت ممیزی مستمر قرار دارند.
						</p>
						<div style="display:flex;gap:8px;flex-wrap:wrap;">
							<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_accreditation' ) ); ?>" class="btn btn-gold btn-sm">گزارش سنجه‌های کیفیت</a>
							<a href="<?php echo esc_url( home_url( '/patients-rights/' ) ); ?>" class="btn btn-glass-dark btn-sm">منشور حقوق بیمار</a>
						</div>
					</div>
				</div>
			</div>
		</section>

		<!-- 4. MISSION, VISION & CORE CLINICAL VALUES -->
		<section class="about-section lux-reveal">
			<div class="section-head">
				<div>
					<span class="section-kicker">ارکان راهبردی بیمارستان امید</span>
					<h2>رسالت، چشم‌انداز و ارزش‌های محوری ما</h2>
				</div>
			</div>

			<div class="grid-3">
				<article class="card about-pillar-card v8-spotlight">
					<span class="about-pillar-ico"><?php echo omid_icon( 'heart', 24 ); ?></span>
					<h3>رسالت ما (Mission)</h3>
					<p>
						ارائه خدمات جامع پیشگیری، تشخیص، درمان و توانبخشی مبتنی بر دانش روز پزشکی، ایمنی کامل بیمار و تکریم کرامت انسانی برای تمامی مراجعین داخلی و بین‌المللی به‌صورت شبانه‌روزی.
					</p>
				</article>
				<article class="card about-pillar-card v8-spotlight">
					<span class="about-pillar-ico"><?php echo omid_icon( 'sparkles', 24 ); ?></span>
					<h3>چشم‌انداز ما (Vision)</h3>
					<p>
						تبدیل شدن به مرجع نخست درمان ایمن، جراحی‌های کم‌تهاجمی، مراقبت‌های ویژه و گردشگری سلامت در غرب تهران با ترکیب فناوری هوشمند و تجربه‌ای آرامش‌بخش برای بیمار و همراه.
					</p>
				</article>
				<article class="card about-pillar-card v8-spotlight">
					<span class="about-pillar-ico"><?php echo omid_icon( 'shield', 24 ); ?></span>
					<h3>ارزش‌های بالینی (Core Values)</h3>
					<ul class="about-values-list">
						<li><?php echo omid_icon( 'check', 14 ); ?><span>اولویت مطلق ایمنی بیمار و کنترل عفونت</span></li>
						<li><?php echo omid_icon( 'check', 14 ); ?><span>اخلاق حرفه‌ای، رازداری و احترام به حقوق بیمار</span></li>
						<li><?php echo omid_icon( 'check', 14 ); ?><span>دقت تشخیصی با تجهیزات مدرن و تیم هم‌افزا</span></li>
						<li><?php echo omid_icon( 'check', 14 ); ?><span>پاسخگویی شفاف، سریع و شبانه‌روزی (۲۴/۷)</span></li>
					</ul>
				</article>
			</div>
		</section>

		<!-- 5. SHAREHOLDER LEADERSHIP & MEDICAL TEAM SPOTLIGHT -->
		<section class="about-section lux-reveal">
			<div class="about-leader-card">
				<div class="about-leader-photo">
					<img src="/wp-content/uploads/omid-real/dr-salehin-about.jpg" alt="دکتر فروغ صالحین — متخصص زنان و زایمان و پزشک سهامدار بیمارستان امید" loading="lazy" />
				</div>
				<div class="about-leader-body">
					<span class="section-kicker">پزشکان سهامدار و مدیریت علمی</span>
					<h2>دکتر فروغ صالحین</h2>
					<div class="about-leader-role">متخصص زنان و زایمان · پزشک سهامدار بیمارستان تخصصی و فوق تخصصی امید</div>
					<p>
						بیمارستان تخصصی و فوق‌تخصصی امید با همت جمعی از برجسته‌ترین پزشکان سهامدار، اعضای هیئت علمی و متخصصان باسابقه کشور بنیان‌گذاری شده است. نظارت مستقیم تیم پزشکی سهامدار بر استانداردهای اتاق عمل، بخش‌های مراقبت ویژه (ICU و NICU)، بلوک زایمان، کلینیک‌های تخصصی و بخش بیماران بین‌الملل (IPD)، تضمین‌کننده کیفیت پایدار درمان و آرامش خاطر بیماران است.
					</p>
					<div class="about-leader-highlights">
						<div class="about-hl-chip"><?php echo omid_icon( 'baby', 16 ); ?><span>مدیریت بخش NICU: <strong>دکتر اسدالله فغانی</strong></span></div>
						<div class="about-hl-chip"><?php echo omid_icon( 'globe', 16 ); ?><span>رئیس بخش IPD: <strong>دکتر مصطفی حسینی</strong></span></div>
						<div class="about-hl-chip"><?php echo omid_icon( 'stethoscope', 16 ); ?><span>کادر درمان: <strong><?php echo esc_html( $doctors_count ); ?> پزشک متخصص و فوق‌تخصص</strong></span></div>
					</div>
					<div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px;">
						<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>" class="btn btn-primary btn-sm">
							<?php echo omid_icon( 'stethoscope', 15 ); ?>
							<span>مشاهده فهرست کامل پزشکان</span>
						</a>
						<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_department' ) ); ?>" class="btn btn-outline btn-sm">
							<span>آشنایی با ۲۵ بخش و کلینیک</span>
						</a>
					</div>
				</div>
			</div>
		</section>

		<!-- 6. CLINICAL INFRASTRUCTURE & CAPABILITIES -->
		<section class="about-section lux-reveal">
			<div class="section-head">
				<div>
					<span class="section-kicker">زیرساخت‌های درمانی</span>
					<h2>توانمندی‌ها و بخش‌های کلیدی بیمارستان امید</h2>
					<p>پوشش جامع زنجیره درمان از تشخیص دقیق پاراکلینیکی تا جراحی‌های پیشرفته و مراقبت‌های ویژه</p>
				</div>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_department' ) ); ?>" class="btn btn-outline btn-sm">
					<span>همه ۲۵ بخش درمانی</span>
					<?php echo omid_icon( 'arrow-l', 15 ); ?>
				</a>
			</div>

			<div class="grid-3">
				<div class="card about-cap-card v8-spotlight">
					<span class="clinical-ico-box is-emergency"><?php echo omid_icon( 'emergency', 22 ); ?></span>
					<h3>اورژانس شبانه‌روزی و تریاژ</h3>
					<p>پذیرش فوری ۲۴ ساعته با تریاژ استاندارد پنج‌سطحی، اتاق احیای مجهز و دسترسی مستقیم به تصویربرداری و اتاق عمل.</p>
				</div>
				<div class="card about-cap-card v8-spotlight">
					<span class="clinical-ico-box"><?php echo omid_icon( 'activity', 22 ); ?></span>
					<h3>مراقبت‌های ویژه (ICU / CCU / NICU)</h3>
					<p>بخش‌های تخصصی مراقبت ویژه بزرگسالان، قلب و نوزادان نارس با مانیتورینگ پیوسته و تیم پرستاری ویژه.</p>
				</div>
				<div class="card about-cap-card v8-spotlight">
					<span class="clinical-ico-box"><?php echo omid_icon( 'surgery', 22 ); ?></span>
					<h3>اتاق‌های عمل و لاپاراسکوپی پیشرفته</h3>
					<p>انجام جراحی‌های تخصصی، کم‌تهاجمی، ارتوپدی، ستون فقرات، زنان، ارولوژی و جراحی پستان با کنترل عفونت استاندارد.</p>
				</div>
				<div class="card about-cap-card v8-spotlight">
					<span class="clinical-ico-box"><?php echo omid_icon( 'stethoscope', 22 ); ?></span>
					<h3>۱۷ کلینیک تخصصی و فوق‌تخصصی</h3>
					<p>حضور منظم متخصصان قلب، زنان، اطفال، داخلی، غدد، ارتوپدی، چشم، ENT، ریه، آنکولوژی، نورولوژی و تغذیه.</p>
				</div>
				<div class="card about-cap-card v8-spotlight">
					<span class="clinical-ico-box"><?php echo omid_icon( 'scan', 22 ); ?></span>
					<h3>تصویربرداری، آزمایشگاه و فیزیوتراپی</h3>
					<p>MRI، سی‌تی‌اسکن، سونوگرافی، آزمایشگاه پاتوبیولوژی و ژنتیک همراه با جواب‌دهی آنلاین LIS و تصاویر PACS.</p>
				</div>
				<div class="card about-cap-card v8-spotlight">
					<span class="clinical-ico-box"><?php echo omid_icon( 'award', 22 ); ?></span>
					<h3>بخش رویال (VIP) و بیماران بین‌الملل</h3>
					<p>۵ سوئیت اختصاصی VIP با هتلینگ ممتاز در طبقه چهارم به همراه واحد دارای مجوز رسمی گردشگری سلامت (IPD).</p>
				</div>
			</div>
		</section>

		<!-- 7. ALL 12 OFFICIAL CERTIFICATES & ACCREDITATIONS (WITH LIGHTBOX) -->
		<section id="about-certs" class="about-section lux-reveal">
			<div class="section-head">
				<div>
					<span class="section-kicker">اسناد رسمی و افتخارات</span>
					<h2>افتخارات، مجوزها و ۱۲ گواهینامه رسمی بیمارستان امید</h2>
					<p>برای بزرگ‌نمایی و مطالعه دقیق هر گواهینامه، روی تصویر آن کلیک کنید</p>
				</div>
			</div>

			<div class="about-certs-grid">
				<?php foreach ( $certificates as $cert ) : ?>
					<a href="<?php echo esc_url( $cert['img'] ); ?>" class="about-cert-card v8-spotlight" data-omid-lightbox>
						<div class="about-cert-img-wrap">
							<img src="<?php echo esc_url( $cert['img'] ); ?>" alt="<?php echo esc_attr( $cert['title'] ); ?>" loading="lazy" />
							<span class="about-cert-tag"><?php echo esc_html( $cert['tag'] ); ?></span>
						</div>
						<div class="about-cert-body">
							<strong class="gallery-tile-cap"><?php echo esc_html( $cert['title'] ); ?></strong>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		</section>

		<!-- 8. FILTERABLE REAL HOSPITAL SPACES GALLERY (WITH LIGHTBOX) -->
		<section id="about-gallery" class="about-section lux-reveal">
			<div class="section-head">
				<div>
					<span class="section-kicker">تور تصویری بیمارستان امید</span>
					<h2>گالری فضاها، اتاق‌های رویال و بخش‌های درمانی</h2>
					<p>تصاویر واقعی از نمای ساختمان، لابی، سوئیت‌های رویال (VIP) و بخش‌های تخصصی بیمارستان</p>
				</div>
				<div class="filter-pills" id="about-gallery-filters">
					<button type="button" class="pill-btn active" data-about-filter="all">همه فضاها (<?php echo count( $spaces_gallery ); ?>)</button>
					<button type="button" class="pill-btn" data-about-filter="lobby">ساختمان و لابی</button>
					<button type="button" class="pill-btn" data-about-filter="royal">بخش رویال VIP</button>
					<button type="button" class="pill-btn" data-about-filter="clinical">بخش‌های ویژه و کلینیک</button>
				</div>
			</div>

			<div class="grid-4">
				<?php foreach ( $spaces_gallery as $sp ) : ?>
					<a href="<?php echo esc_url( $sp['img'] ); ?>" class="gallery-tile about-gal-item" data-about-cat="<?php echo esc_attr( $sp['cat'] ); ?>" data-omid-lightbox>
						<img src="<?php echo esc_url( $sp['img'] ); ?>" alt="<?php echo esc_attr( $sp['title'] ); ?>" loading="lazy" />
						<span class="gallery-tile-cap"><?php echo esc_html( $sp['title'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>

		<!-- 9. ACCESS, OFFICIAL CONTACT INFO & NAVIGATION APPS (BALAD, NESHAN, GOOGLE MAPS) -->
		<section class="about-section lux-reveal" style="margin-bottom:10px;">
			<div class="grid-2" style="align-items:stretch;">
				<div class="v6-glass-panel">
					<span class="section-kicker">اطلاعات تماس و نشانی دقیق</span>
					<h2 style="margin:0 0 10px;font-size:23px;color:var(--navy);">دسترسی و ارتباط مستقیم با بیمارستان امید</h2>
					<p style="margin:0 0 18px;font-size:14px;color:var(--muted);">
						<?php echo esc_html( $settings['address'] ); ?>
					</p>

					<div class="lux-side-kv" style="margin-top:0;">
						<div class="lux-side-kv-row"><span>اورژانس شبانه‌روزی (۲۴/۷)</span><a href="tel:<?php echo esc_attr( $em_tel ); ?>" dir="ltr" style="font-weight:800;color:#fca5a5;"><?php echo esc_html( $settings['emergency_phone'] ); ?></a></div>
						<div class="lux-side-kv-row"><span>تلفن پذیرش و نوبت‌دهی</span><a href="tel:<?php echo esc_attr( $appt_tel ); ?>" dir="ltr" style="font-weight:800;color:var(--fg);"><?php echo esc_html( $settings['appointment_phone'] ); ?></a></div>
						<div class="lux-side-kv-row"><span>خط مستقیم کلینیک تخصصی</span><a href="tel:<?php echo esc_attr( $clinic_tel ); ?>" dir="ltr" style="font-weight:800;color:var(--gold);"><?php echo esc_html( $settings['clinic_phone'] ?? '021-44491904' ); ?></a></div>
						<div class="lux-side-kv-row"><span>فکس / همکاری و استخدام</span><strong dir="ltr"><?php echo esc_html( ( $settings['fax_number'] ?? '021-44492187' ) . ' · ' . ( $settings['recruitment_phone'] ?? '021-45839710' ) ); ?></strong></div>
						<div class="lux-side-kv-row"><span>ساعات ملاقات بیماران</span><strong><?php echo esc_html( $settings['visiting_hours'] ); ?></strong></div>
						<div class="lux-side-kv-row"><span>پست الکترونیک رسمی</span><strong dir="ltr"><?php echo esc_html( $settings['email'] ); ?></strong></div>
					</div>
				</div>

				<div class="v6-glass-panel is-dark-glass">
					<span class="section-kicker" style="color:var(--gold-light);">مسیریابی هوشمند و راهنمای حضور</span>
					<h2 style="margin:0 0 10px;font-size:23px;color:#fff;">با یک کلیک تا ورودی بیمارستان امید</h2>
					<p style="margin:0 0 18px;font-size:14px;color:rgba(226,236,248,0.88);line-height:1.9;">
						برای مسیریابی دقیق به بیمارستان تخصصی و فوق‌تخصصی امید در جنت‌آباد مرکزی، اپلیکیشن نقشه دلخواه خود را انتخاب کنید:
					</p>

					<div class="about-nav-cards">
						<a href="<?php echo esc_url( $balad_url ); ?>" target="_blank" rel="noopener" class="about-nav-card is-balad">
							<?php echo omid_brand_icon( 'balad', 28 ); ?>
							<div>
								<strong>مسیریابی با بلد</strong>
								<span>نقشه و مسیریاب سخنگوی فارسی</span>
							</div>
							<?php echo omid_icon( 'external', 16 ); ?>
						</a>
						<a href="<?php echo esc_url( $neshan_url ); ?>" target="_blank" rel="noopener" class="about-nav-card is-neshan">
							<?php echo omid_brand_icon( 'neshan', 28 ); ?>
							<div>
								<strong>مسیریابی با نشان</strong>
								<span>ترافیک زنده و بهترین مسیر شهری</span>
							</div>
							<?php echo omid_icon( 'external', 16 ); ?>
						</a>
						<a href="<?php echo esc_url( $gmaps_url ); ?>" target="_blank" rel="noopener" class="about-nav-card is-gmaps">
							<?php echo omid_brand_icon( 'google-maps', 28 ); ?>
							<div>
								<strong>مسیریابی با گوگل مپ</strong>
								<span>مختصات دقیق جغرافیایی (Google Maps)</span>
							</div>
							<?php echo omid_icon( 'external', 16 ); ?>
						</a>
					</div>

					<div style="margin-top:auto;padding-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
						<a href="<?php echo esc_url( home_url( '/patient-guide/' ) ); ?>" class="btn btn-gold btn-sm">راهنمای مراجعین و طبقات</a>
						<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>" class="btn btn-glass-dark btn-sm">صفحه تماس با ما</a>
					</div>
				</div>
			</div>
		</section>

	</div>
</main>

<?php
get_footer();
