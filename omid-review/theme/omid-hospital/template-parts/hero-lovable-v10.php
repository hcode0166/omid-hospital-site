<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings      = omid_get_settings();
$em_tel        = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$hero_title    = ! empty( $settings['hero_title'] ) ? $settings['hero_title'] : $settings['hospital_name'];
$hero_accent   = ! empty( $settings['hero_accent'] ) ? $settings['hero_accent'] : 'درمان دقیق، آرامشِ واقعی';
$hero_subtitle = ! empty( $settings['hero_subtitle'] ) ? $settings['hero_subtitle'] : 'مرکز تخصصی و فوق‌تخصصی در غرب تهران؛ ترکیب استانداردهای اعتباربخشی درجه یک، فناوری تصویربرداری مدرن و نوبت‌دهی هوشمند شمسی.';

$spec_terms = get_terms( array( 'taxonomy' => 'omid_specialty', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
$dept_posts = get_posts( array( 'post_type' => 'omid_department', 'posts_per_page' => 25, 'post_status' => 'publish', 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
$live_docs  = (int) ( wp_count_posts( 'omid_doctor' )->publish ?? 203 );
$live_depts = (int) ( wp_count_posts( 'omid_department' )->publish ?? 25 );
$live_specs = ( ! is_wp_error( $spec_terms ) && is_array( $spec_terms ) ) ? count( $spec_terms ) : 32;

$photo = function ( $key, $upload = '' ) {
	return function_exists( 'omid_get_showcase_photo' ) ? omid_get_showcase_photo( $key, $upload ) : '';
};

$slides = array(
	array(
		'img'   => $photo( 'atrium', ! empty( $settings['showcase_lobby_url'] ) ? $settings['showcase_lobby_url'] : '/wp-content/uploads/omid-real/lobby-6.jpg' ),
		'tag'   => 'معماری درمان · جنت‌آباد مرکزی',
		'title' => 'لابی روشن و پذیرش هوشمند بیمارستان امید',
		'sub'   => 'فضایی آرام و آفتاب‌گیر با پذیرش الکترونیک، راهنمای بیماران و دسترسی فوری به ۲۵ بخش و کلینیک.',
	),
	array(
		'img'   => $photo( 'royal', ! empty( $settings['showcase_royal_url'] ) ? $settings['showcase_royal_url'] : '/wp-content/uploads/omid-real/royal-14.jpg' ),
		'tag'   => 'طبقه چهارم · هتلینگ ممتاز',
		'title' => 'سوئیت‌های اختصاصی بخش رویال (VIP)',
		'sub'   => 'آرامش هتلی در کنار استانداردهای ایمنی بیمار، نور طبیعی و مراقبت پرستاری اختصاصی برای بیمار و همراه.',
	),
	array(
		'img'   => $photo( 'imaging', '/wp-content/uploads/omid-real/dept-imaging.jpg' ),
		'tag'   => 'پاراکلینیک و تشخیص دقیق',
		'title' => 'مرکز تصویربرداری MRI، سی‌تی‌اسکن و PACS',
		'sub'   => 'تصویربرداری دقیق با دستگاه‌های کم‌دوز، گزارش‌دهی سریع متخصصان و مشاهده آنلاین تصاویر و جواب آزمایش.',
	),
	array(
		'img'   => $photo( 'clinic', '/wp-content/uploads/omid-real/dept-icu.jpg' ),
		'tag'   => '۲۰۳ پزشک · ۳۲ تخصص فعال',
		'title' => 'کلینیک تخصصی و فوق‌تخصصی امید',
		'sub'   => 'نوبت‌دهی آنلاین با تقویم شمسی، نمایش نخستین ساعت آزاد هر پزشک و ثبت خودکار در لیست انتظار.',
	),
);
$fa = function ( $v ) {
	return class_exists( 'Omid_Clinic' ) ? Omid_Clinic::fa( $v ) : (string) $v;
};
?>

<!-- 1. FLAGSHIP ARCHITECTURAL HERO SLIDER + FROSTED GLASS PANEL (v15.0) -->
<section id="home" class="v15-hero" data-v15-hero aria-label="معرفی بیمارستان تخصصی امید">
	<!-- Full-Bleed Architectural Photography Slides -->
	<div class="v15-hero-media" aria-hidden="true">
		<?php foreach ( $slides as $idx => $sl ) : ?>
			<div
				class="v15-hero-slide<?php echo 0 === $idx ? ' is-active' : ''; ?>"
				data-v15-slide="<?php echo esc_attr( $idx ); ?>"
				data-tag="<?php echo esc_attr( $sl['tag'] ); ?>"
				data-title="<?php echo esc_attr( $sl['title'] ); ?>"
				data-sub="<?php echo esc_attr( $sl['sub'] ); ?>"
				aria-hidden="<?php echo 0 === $idx ? 'false' : 'true'; ?>"
			>
				<?php if ( '' !== $sl['img'] ) : ?>
					<img src="<?php echo esc_url( $sl['img'] ); ?>" alt="<?php echo esc_attr( $sl['title'] ); ?>" <?php echo 0 === $idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?> />
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<div class="v15-hero-scrim"></div>
	</div>

	<div class="container v15-hero-inner">
		<div class="v15-hero-grid">
			<!-- Primary Translucent Frosted-Glass Editorial Card -->
			<div class="v15-glass-editorial">
				<div class="v15-eyebrow-line">
					<span>اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?> وزارت بهداشت</span>
					<span class="v15-sep" aria-hidden="true">·</span>
					<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="v15-em-inline">اورژانس ۲۴/۷: <b dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></b></a>
				</div>

				<h1 class="v15-hero-h1">
					<?php echo esc_html( $hero_title ); ?>
					<span class="v15-hero-subaccent"><?php echo esc_html( $hero_accent ); ?></span>
				</h1>

				<p class="v15-hero-lead"><?php echo esc_html( $hero_subtitle ); ?></p>

				<div class="v15-hero-actions">
					<a href="<?php echo esc_url( home_url( '/nobat/' ) ); ?>" class="v15-btn-primary">
						<?php echo omid_icon( 'calendar', 18 ); ?>
						<span>رزرو نوبت آنلاین (شمسی)</span>
					</a>
					<a href="<?php echo esc_url( home_url( '/patient-panel/' ) ); ?>" class="v15-btn-glass">
						<?php echo omid_icon( 'user', 18 ); ?>
						<span>پروفایل و نوبت‌های من</span>
					</a>
				</div>

				<div class="v15-hero-metrics" aria-label="آمار بیمارستان">
					<div class="v15-metric">
						<strong><?php echo esc_html( $fa( $live_docs ?: 203 ) ); ?></strong>
						<span>پزشک متخصص</span>
					</div>
					<div class="v15-metric">
						<strong><?php echo esc_html( $fa( $live_depts ?: 25 ) ); ?></strong>
						<span>بخش و کلینیک</span>
					</div>
					<div class="v15-metric">
						<strong><?php echo esc_html( $fa( $live_specs ?: 32 ) ); ?></strong>
						<span>تخصص فعال</span>
					</div>
				</div>
			</div>

			<!-- Floating Frosted-Glass Slide Story Card & Controls -->
			<div class="v15-slide-deck">
				<div class="v15-slide-card">
					<div class="v15-slide-card-top">
						<span class="v15-slide-tag" data-v15-cap-tag><?php echo esc_html( $slides[0]['tag'] ); ?></span>
						<span class="v15-slide-counter" data-v15-counter>۱ / ۴</span>
					</div>
					<strong class="v15-slide-title" data-v15-cap-title><?php echo esc_html( $slides[0]['title'] ); ?></strong>
					<p class="v15-slide-sub" data-v15-cap-sub><?php echo esc_html( $slides[0]['sub'] ); ?></p>

					<div class="v15-slide-progress" aria-hidden="true"><span data-v15-progress></span></div>

					<div class="v15-slide-controls">
						<div class="v15-slide-thumbs" role="tablist" aria-label="اسلایدهای بیمارستان">
							<?php foreach ( $slides as $idx => $sl ) : ?>
								<button
									type="button"
									class="v15-thumb-btn<?php echo 0 === $idx ? ' is-active' : ''; ?>"
									data-v15-thumb="<?php echo esc_attr( $idx ); ?>"
									aria-label="<?php echo esc_attr( $sl['title'] ); ?>"
									aria-selected="<?php echo 0 === $idx ? 'true' : 'false'; ?>"
								>
									<?php if ( '' !== $sl['img'] ) : ?>
										<img src="<?php echo esc_url( $sl['img'] ); ?>" alt="" loading="lazy" />
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
						<div class="v15-slide-arrows">
							<button type="button" class="v15-arrow-btn" data-v15-prev aria-label="اسلاید قبلی">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
							</button>
							<button type="button" class="v15-arrow-btn" data-v15-next aria-label="اسلاید بعدی">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
							</button>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Floating Frosted-Glass Quick-Book Bar -->
		<form id="v15-quick-book" class="v15-quick-bar" action="<?php echo esc_url( home_url( '/nobat/' ) ); ?>" method="get">
			<div class="v15-qb-field">
				<label for="v15-qb-spec">انتخاب تخصص</label>
				<select id="v15-qb-spec" name="spec">
					<option value="">همه تخصص‌ها (<?php echo esc_html( $fa( $live_specs ?: 32 ) ); ?> تخصص)</option>
					<?php if ( ! is_wp_error( $spec_terms ) && ! empty( $spec_terms ) ) : ?>
						<?php foreach ( $spec_terms as $sp ) : ?>
							<option value="<?php echo esc_attr( $sp->name ); ?>"><?php echo esc_html( $sp->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</div>
			<div class="v15-qb-field">
				<label for="v15-qb-dept">بخش یا کلینیک</label>
				<select id="v15-qb-dept" name="dept">
					<option value="">همه بخش‌ها (<?php echo esc_html( $fa( $live_depts ?: 25 ) ); ?> بخش)</option>
					<?php foreach ( $dept_posts as $dp ) : ?>
						<option value="<?php echo esc_attr( $dp->post_title ); ?>"><?php echo esc_html( $dp->post_title ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="v15-qb-cta">
				<button type="submit" class="v15-btn-gold">
					<?php echo omid_icon( 'calendar', 17 ); ?>
					<span>مشاهده نوبت‌های آزاد شمسی</span>
				</button>
			</div>
		</form>
	</div>
</section>
