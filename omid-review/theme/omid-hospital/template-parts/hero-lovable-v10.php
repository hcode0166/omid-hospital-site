<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings      = omid_get_settings();
$hero_photo    = omid_get_real_hero_photo();
$em_tel        = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$hero_bg       = '' !== $hero_photo ? $hero_photo : '/wp-content/uploads/omid-real/hospital-exterior.jpg';
$lobby_img     = ! empty( $settings['showcase_lobby_url'] ) ? $settings['showcase_lobby_url'] : '/wp-content/uploads/omid-real/lobby-6.jpg';
$royal_img     = ! empty( $settings['showcase_royal_url'] ) ? $settings['showcase_royal_url'] : '/wp-content/uploads/omid-real/royal-14.jpg';
$nicu_img      = ! empty( $settings['showcase_nicu_url'] ) ? $settings['showcase_nicu_url'] : '/wp-content/uploads/omid-real/dept-nicu.jpg';
$icu_img       = '/wp-content/uploads/omid-real/dept-icu.jpg';
$imaging_img   = '/wp-content/uploads/omid-real/dept-imaging.jpg';

$hero_title    = ! empty( $settings['hero_title'] ) ? $settings['hero_title'] : $settings['hospital_name'];
$hero_accent   = ! empty( $settings['hero_accent'] ) ? $settings['hero_accent'] : 'درمان دقیق، آرامشِ واقعی';
$hero_subtitle = ! empty( $settings['hero_subtitle'] ) ? $settings['hero_subtitle'] : 'با ۱۹۷+ پزشک متخصص و فوق‌تخصص، تجهیزات تشخیصی پیشرفته و اورژانس شبانه‌روزی، در جنت‌آباد تهران کنار شما هستیم.';
$spec_terms    = get_terms( array( 'taxonomy' => 'omid_specialty', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );

$stage_slides = array(
	array(
		'bg'    => $hero_bg,
		'img'   => $lobby_img,
		'title' => 'لابی اصلی و پذیرش بیمارستان امید',
		'sub'   => 'فضایی آرام، روشن و هوشمند در جنت‌آباد مرکزی',
		'href'  => home_url( '/about/' ),
	),
	array(
		'bg'    => $royal_img,
		'img'   => $royal_img,
		'title' => 'بخش رویال (VIP) بیمارستان امید',
		'sub'   => '۵ سوئیت اختصاصی با استاندارد هتلینگ ممتاز',
		'href'  => home_url( '/departments/royal-ward/' ),
	),
	array(
		'bg'    => $nicu_img,
		'img'   => $nicu_img,
		'title' => 'بخش مراقبت‌های ویژه نوزادان (NICU)',
		'sub'   => 'تجهیزات پیشرفته انکوباتور و تیم فوق‌تخصصی نوزادان',
		'href'  => get_post_type_archive_link( 'omid_department' ),
	),
	array(
		'bg'    => $imaging_img,
		'img'   => $imaging_img,
		'title' => 'مرکز تصویربرداری MRI و سی‌تی‌اسکن',
		'sub'   => 'تصویربرداری دقیق با دسترسی آنلاین تصاویر PACS',
		'href'  => home_url( '/#services' ),
	),
	array(
		'bg'    => $icu_img,
		'img'   => $icu_img,
		'title' => 'بخش مراقبت‌های ویژه بزرگسالان (ICU)',
		'sub'   => 'پایش مرکزی ۲۴ ساعته و تجهیزات تنفسی پیشرفته',
		'href'  => get_post_type_archive_link( 'omid_department' ),
	),
);
?>

<!-- 1. LUMINOUS CLINICAL GLASS HERO + CLEAN SHOWCASE SLIDER (v13.0.0) -->
<section id="home" class="v10-hero" data-v10-slider>
	<div class="v10-hero-bg-layer" aria-hidden="true">
		<?php foreach ( $stage_slides as $idx => $sl ) : ?>
			<div class="v10-hero-bg-slide <?php echo 0 === $idx ? 'is-active' : ''; ?>" data-v10-bg="<?php echo esc_attr( $idx ); ?>">
				<img src="<?php echo esc_url( $sl['bg'] ); ?>" alt="" <?php echo 0 === $idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?> />
			</div>
		<?php endforeach; ?>
	</div>
	<div class="v10-hero-scrim" aria-hidden="true"></div>

	<div class="container v10-hero-grid">
		<div class="v10-hero-content-card">
			<span class="v10-hero-badge">
				<?php echo omid_icon( 'shield', 18 ); ?>
				<span>اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?> وزارت بهداشت</span>
			</span>

			<h1 class="v10-hero-title">
				<span><?php echo esc_html( $hero_title ); ?></span>
				<span class="v10-text-shine"><?php echo esc_html( $hero_accent ); ?></span>
			</h1>

			<p class="v10-hero-lead"><?php echo esc_html( $hero_subtitle ); ?></p>

			<?php if ( ! is_wp_error( $spec_terms ) && ! empty( $spec_terms ) ) : ?>
				<div class="v10-tags-row" aria-label="تخصص‌های پرتقاضا">
					<?php foreach ( array_slice( $spec_terms, 0, 5 ) as $sp ) : ?>
						<button type="button" class="hero-tag-btn" data-quick-spec="<?php echo esc_attr( $sp->slug ); ?>">
							<?php echo esc_html( $sp->name ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="v10-hero-ctas">
				<a href="#appointment" class="btn btn-gold btn-lg" data-open-portal-tab="book">
					<?php echo omid_icon( 'calendar', 18 ); ?>
					<span>دریافت نوبت آنلاین</span>
				</a>
				<button type="button" class="btn btn-outline btn-lg" data-open-lab-modal>
					<?php echo omid_icon( 'scan', 18 ); ?>
					<span>جواب آزمایش و MRI</span>
				</button>
			</div>
		</div>

		<!-- Clean Frosted Glass Showcase Slider + Glassmorphic Counters -->
		<div class="v10-stage-wrap">
			<div class="v10-stage-card">
				<div class="v10-stage-viewport">
					<?php foreach ( $stage_slides as $idx => $sl ) : ?>
						<a href="<?php echo esc_url( $sl['href'] ); ?>" class="v10-stage-slide <?php echo 0 === $idx ? 'is-active' : ''; ?>" data-v10-slide="<?php echo esc_attr( $idx ); ?>" aria-hidden="<?php echo 0 === $idx ? 'false' : 'true'; ?>">
							<img src="<?php echo esc_url( $sl['img'] ); ?>" alt="<?php echo esc_attr( $sl['title'] ); ?>" <?php echo 0 === $idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?> />
							<div class="v10-stage-slide-cap">
								<div>
									<strong><?php echo esc_html( $sl['title'] ); ?></strong>
									<span><?php echo esc_html( $sl['sub'] ); ?></span>
								</div>
								<?php echo omid_icon( 'chevron-l', 16 ); ?>
							</div>
						</a>
					<?php endforeach; ?>
				</div>

				<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="v10-stage-emergency">
					<span class="v9-radar-dot"></span>
					<span>اورژانس ۲۴/۷ فعال</span>
				</a>
			</div>

			<div class="v10-stage-nav">
				<div class="v10-stage-dots" role="tablist" aria-label="انتخاب اسلاید">
					<?php foreach ( $stage_slides as $idx => $sl ) : ?>
						<button type="button" class="v10-stage-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>" data-v10-goto="<?php echo esc_attr( $idx ); ?>" aria-label="<?php echo esc_attr( $sl['title'] ); ?>" aria-selected="<?php echo 0 === $idx ? 'true' : 'false'; ?>">
							<i></i>
						</button>
					<?php endforeach; ?>
				</div>
				<div class="v10-stage-arrows">
					<button type="button" class="v10-stage-arrow" data-v10-prev aria-label="اسلاید قبلی">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
					</button>
					<button type="button" class="v10-stage-arrow" data-v10-next aria-label="اسلاید بعدی">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
					</button>
				</div>
			</div>

			<div class="v10-hero-counters">
				<div class="v10-counter-card">
					<strong class="v6-stat-num">۱۹۷+</strong>
					<span>پزشک متخصص</span>
				</div>
				<div class="v10-counter-card">
					<strong class="v6-stat-num">۲۵</strong>
					<span>بخش و کلینیک</span>
				</div>
				<div class="v10-counter-card">
					<strong class="v6-stat-num"><?php echo esc_html( $settings['beds_count'] ); ?>+</strong>
					<span>تخت بستری</span>
				</div>
			</div>
		</div>
	</div>
</section>
