<?php
$settings    = omid_get_settings();
$has_acc_app = is_dir( ABSPATH . 'accreditation-app' );
$logo_url    = omid_get_logo_url();
$favicon_url = omid_get_favicon_url();
$em_tel      = preg_replace( '/[^0-9+]/', '', $settings['emergency_phone'] );
$appt_tel    = preg_replace( '/[^0-9+]/', '', $settings['appointment_phone'] );
$short_name  = ! empty( $settings['short_name'] ) ? $settings['short_name'] : 'بیمارستان امید';
?><!DOCTYPE html>
<html lang="fa-IR" dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
	<meta name="theme-color" content="#ffffff" />
	<link rel="icon" href="<?php echo esc_url( $favicon_url ); ?>" type="image/svg+xml" sizes="any" />
	<link rel="apple-touch-icon" href="<?php echo esc_url( $favicon_url ); ?>" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if ( function_exists( 'omid_render_icon_defs' ) ) { omid_render_icon_defs(); } ?>

<!-- Top Reading Progress Bar & Lightweight Subtle Animated Clinical Backdrop (v13.0) -->
<div id="omid-scroll-progress" class="omid-scroll-progress" aria-hidden="true"></div>
<div class="omid-aura-canvas" aria-hidden="true">
	<div class="omid-aura-orb omid-aura-orb--1"></div>
	<div class="omid-aura-orb omid-aura-orb--2"></div>
	<div class="omid-aura-grid"></div>
</div>

<!-- Minimal Sticky Frosted-White Hospital Header (Logo + Nav + Appointment + Lab + Mobile Toggle) -->
<header class="site-header" id="omid-site-header">
	<div class="container header-inner">
		<button type="button" id="omid-mobile-toggle" class="mobile-toggle mobile-toggle-right" aria-label="باز کردن منو" aria-expanded="false" aria-controls="omid-mobile-drawer">
			<?php echo omid_icon( 'menu', 21 ); ?>
		</button>

		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="brand">
			<div class="brand-mark">
				<?php
				$animated_logo_rel  = 'wp-content/uploads/omid-logo-animated.mp4';
				$animated_logo_path = ABSPATH . $animated_logo_rel;
				if ( file_exists( $animated_logo_path ) ) :
					$animated_logo_url = content_url( '/uploads/omid-logo-animated.mp4' );
					?>
					<video class="omid-logo-video" autoplay loop muted playsinline preload="metadata" poster="<?php echo esc_url( $logo_url ); ?>" aria-label="<?php echo esc_attr( $settings['hospital_name'] ); ?>" style="width:100%;height:100%;object-fit:contain;display:block;pointer-events:none;">
						<source src="<?php echo esc_url( $animated_logo_url ); ?>" type="video/mp4" />
					</video>
				<?php else : ?>
					<span class="omid-logo-animated" aria-hidden="false">
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $settings['hospital_name'] ); ?>" />
					</span>
				<?php endif; ?>
			</div>
			<span class="brand-divider" aria-hidden="true"></span>
			<div>
				<div class="brand-title brand-title-full"><?php echo esc_html( $settings['hospital_name'] ); ?></div>
				<div class="brand-title brand-title-short"><?php echo esc_html( $short_name ); ?></div>
				<div class="brand-sub">مرکز تخصصی و فوق‌تخصصی درمان</div>
			</div>
		</a>

		<nav class="main-nav" aria-label="منوی اصلی">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" data-nav-section="top">خانه</a>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_department' ) ); ?>" data-nav-section="departments">بخش‌ها</a>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>" data-nav-section="doctors">پزشکان</a>
			<a href="<?php echo esc_url( home_url( '/#tariffs' ) ); ?>" data-nav-section="tariffs">تعرفه‌ها</a>
			<a href="<?php echo esc_url( home_url( '/#news' ) ); ?>" data-nav-section="news">آموزش سلامت</a>
			<a href="<?php echo esc_url( home_url( '/ipd/' ) ); ?>">IPD</a>
			<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">تماس</a>
		</nav>

		<div class="header-cta">
			<button type="button" class="btn btn-outline btn-sm header-lab-btn" data-open-lab-modal>
				<?php echo omid_icon( 'flask', 15 ); ?>
				<span>جواب آزمایش</span>
			</button>
			<a href="<?php echo esc_url( home_url( '/nobat/' ) ); ?>" class="btn btn-primary btn-sm header-book-btn">
				<?php echo omid_icon( 'calendar', 15 ); ?>
				<span>نوبت‌دهی آنلاین</span>
			</a>
		</div>
	</div>
</header>

<!-- Off-Canvas Mobile Drawer -->
<div id="omid-drawer-backdrop" class="mobile-drawer-backdrop" aria-hidden="true"></div>
<aside id="omid-mobile-drawer" class="mobile-drawer" aria-label="منوی موبایل" aria-hidden="true">
	<div class="mobile-drawer-head">
		<div style="display:flex;align-items:center;gap:10px;">
			<span class="omid-logo-animated is-compact">
				<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $short_name ); ?>" class="omid-drawer-logo" />
			</span>
			<div>
				<strong style="display:block;color:var(--navy);font-size:14.2px;"><?php echo esc_html( $short_name ); ?></strong>
				<span style="font-size:11.2px;color:var(--muted);">منوی خدمات و راهنما</span>
			</div>
		</div>
		<button type="button" id="omid-drawer-close" class="mobile-drawer-close" aria-label="بستن منو">
			<?php echo omid_icon( 'x', 18 ); ?>
		</button>
	</div>

	<div class="mobile-drawer-emergency">
		<div>
			<small style="display:block;font-size:11.5px;font-weight:600;">تماس فوری اورژانس ۲۴ ساعته</small>
			<strong dir="ltr" style="font-size:15.5px;"><?php echo esc_html( $settings['emergency_phone'] ); ?></strong>
		</div>
		<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-emergency btn-sm">
			<?php echo omid_icon( 'phone', 14 ); ?>
			<span>تماس</span>
		</a>
	</div>

	<nav class="mobile-drawer-links">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo omid_icon( 'building', 17 ); ?> صفحه اصلی</a>
		<a href="<?php echo esc_url( home_url( '/nobat/' ) ); ?>"><?php echo omid_icon( 'calendar', 17 ); ?> رزرو نوبت آنلاین (شمسی)</a>
		<a href="<?php echo esc_url( home_url( '/patient-panel/' ) ); ?>"><?php echo omid_icon( 'user', 17 ); ?> پروفایل و نوبت‌های بیمار</a>
		<a href="<?php echo esc_url( home_url( '/#departments' ) ); ?>"><?php echo omid_icon( 'cross', 17 ); ?> بخش‌ها و کلینیک‌های تخصصی</a>
		<a href="<?php echo esc_url( home_url( '/#doctors' ) ); ?>"><?php echo omid_icon( 'stethoscope', 17 ); ?> پزشکان و برنامه حضور</a>
		<a href="<?php echo esc_url( home_url( '/#services' ) ); ?>"><?php echo omid_icon( 'flask', 17 ); ?> خدمات پاراکلینیک و تصویربرداری</a>
		<a href="<?php echo esc_url( home_url( '/#tariffs' ) ); ?>"><?php echo omid_icon( 'clipboard', 17 ); ?> تعرفه‌های مصوب و سهم بیمه</a>
		<a href="<?php echo esc_url( home_url( '/#insurances' ) ); ?>"><?php echo omid_icon( 'shield', 17 ); ?> بیمه‌های طرف قرارداد</a>
		<a href="<?php echo esc_url( home_url( '/#accreditation' ) ); ?>"><?php echo omid_icon( 'award', 17 ); ?> کیفیت، ایمنی بیمار و اعتباربخشی</a>
		<a href="<?php echo esc_url( home_url( '/#news' ) ); ?>"><?php echo omid_icon( 'file-check', 17 ); ?> اخبار و آموزش سلامت</a>
		<a href="<?php echo esc_url( home_url( '/#guide' ) ); ?>"><?php echo omid_icon( 'clipboard', 17 ); ?> راهنمای مراجعین و سوالات متداول</a>
		<a href="<?php echo esc_url( home_url( '/patient-guide/' ) ); ?>"><?php echo omid_icon( 'map-pin', 17 ); ?> راهنمای مراجعین و طبقات</a>
		<a href="<?php echo esc_url( home_url( '/virtual-tour/' ) ); ?>"><?php echo omid_icon( 'globe', 17 ); ?> تور مجازی بیمارستان</a>
		<a href="<?php echo esc_url( home_url( '/building-3d/' ) ); ?>"><?php echo omid_icon( 'building', 17 ); ?> مدل سه‌بعدی ساختمان</a>
		<a href="<?php echo esc_url( home_url( '/#patient-voice' ) ); ?>"><?php echo omid_icon( 'message', 17 ); ?> صدای بیمار و ثبت شکایات</a>
		<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php echo omid_icon( 'shield', 17 ); ?> درباره بیمارستان امید</a>
		<a href="<?php echo esc_url( home_url( '/patients-rights/' ) ); ?>"><?php echo omid_icon( 'file-check', 17 ); ?> منشور حقوق بیمار</a>
		<a href="<?php echo esc_url( home_url( '/ipd/' ) ); ?>"><?php echo omid_icon( 'globe', 17 ); ?> بیماران بین‌الملل (IPD)</a>
		<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo omid_icon( 'phone', 17 ); ?> تماس با بیمارستان و اورژانس</a>
	</nav>

	<div class="mobile-drawer-footer">
		<button type="button" id="omid-a11y-toggle-drawer" class="btn btn-outline" style="width:100%;" data-open-a11y-panel aria-controls="omid-a11y-panel">
			<span aria-hidden="true" style="font-weight:900;">A+</span>
			<span>تنظیمات خوانایی و دسترس‌پذیری</span>
		</button>
		<a href="<?php echo esc_url( home_url( '/nobat/' ) ); ?>" class="btn btn-primary" style="width:100%;">
			<?php echo omid_icon( 'calendar', 16 ); ?>
			<span>دریافت نوبت آنلاین (شمسی)</span>
		</a>
	</div>
</aside>
