<?php
get_header();
$settings = omid_get_settings();
$em_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
?>
<section class="lux-inner-hero">
	<div class="lux-inner-hero-bg" style="background-image:url('/wp-content/uploads/omid-real/hospital-exterior.jpg');" aria-hidden="true"></div>
	<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
	<div class="v8-hero-grid-overlay" aria-hidden="true"></div>
	<div class="container" style="text-align:center;">
		<div class="lux-eyebrow" style="margin-bottom:14px;">
			<span class="lux-eyebrow-dot"></span>
			<span>پورتال رسمی بیمارستان تخصصی و فوق تخصصی امید</span>
		</div>
		<h1 style="font-size:clamp(42px,6vw,74px);margin-bottom:8px;color:var(--gold) !important;">۴۰۴</h1>
		<p class="lux-inner-hero-sub" style="margin:0 auto;">صفحه مورد نظر یافت نشد یا نشانی آن تغییر کرده است</p>
	</div>
</section>

<main class="lux-inner-shell">
	<div class="container" style="max-width:740px;">
		<div class="lux-glass-article v8-spotlight" style="text-align:center;padding:44px 32px;">
			<div style="width:68px;height:68px;margin:0 auto 18px;border-radius:20px;background:oklch(0.76 0.12 78 / 15%);border:1px solid oklch(0.76 0.12 78 / 38%);color:var(--gold);display:flex;align-items:center;justify-content:center;">
				<?php echo omid_icon( 'search', 30 ); ?>
			</div>
			<h2 style="margin:0 0 12px;color:var(--fg);font-size:22px;font-weight:900;">مسیر درمانی خود را از اینجا ادامه دهید</h2>
			<p style="margin:0 auto 26px;max-width:520px;color:var(--fg-muted);font-size:14.8px;">
				می‌توانید به صفحه اصلی بازگردید، میان ۱۹۷ پزشک متخصص جستجو کنید یا مستقیماً نوبت کلینیک خود را ثبت نمایید.
			</p>
			<div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-gold btn-lg">
					<?php echo omid_icon( 'building', 17 ); ?>
					<span>بازگشت به صفحه اصلی</span>
				</a>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>" class="btn btn-outline btn-lg">
					<?php echo omid_icon( 'stethoscope', 17 ); ?>
					<span>جستجوی ۱۹۷ پزشک</span>
				</a>
				<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-emergency btn-lg">
					<?php echo omid_icon( 'emergency', 17 ); ?>
					<span>اورژانس ۲۴/۷</span>
				</a>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
