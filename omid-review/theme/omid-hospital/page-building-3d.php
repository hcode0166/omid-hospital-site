<?php
/**
 * Template for /building-3d/ page
 */
get_header();
$settings = omid_get_settings();
$em_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$hero_bg  = content_url( '/uploads/omid-real/hospital-exterior.jpg' );
?>

<section class="lux-inner-hero">
	<div class="lux-inner-hero-bg" style="background-image:url('<?php echo esc_url( $hero_bg ); ?>');" aria-hidden="true"></div>
	<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
	<div class="v8-hero-grid-overlay" aria-hidden="true"></div>
	<div class="container">
		<div class="lux-inner-hero-row">
			<div>
				<nav class="lux-breadcrumb" aria-label="مسیر صفحه">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
					<span>/</span>
					<span>نمای سه‌بعدی ساختمان بیمارستان</span>
				</nav>
				<div class="lux-eyebrow" style="margin-bottom:12px;">
					<span class="lux-eyebrow-dot"></span>
					<span>راهنمای تعاملی طبقات و بخش‌ها</span>
				</div>
				<h1>نمای سه‌بعدی و نقشه طبقات بیمارستان امید</h1>
				<p class="lux-inner-hero-sub">طبقات ساختمان بیمارستان را بچرخانید، موقعیت دقیق اورژانس، کلینیک‌ها، NICU، ICU و بخش رویال (VIP) را بررسی کنید و مستقیم وارد تور مجازی هر طبقه شوید.</p>
			</div>

			<div style="display:flex;gap:10px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( home_url( '/virtual-tour/' ) ); ?>" class="btn btn-gold">
					<?php echo omid_icon( 'scan', 16 ); ?>
					<span>ورود به تور مجازی</span>
				</a>
				<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-glass-dark">
					<?php echo omid_icon( 'emergency', 16 ); ?>
					<span dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></span>
				</a>
			</div>
		</div>
	</div>
</section>

<main class="omid-vx-section">
	<div class="container">
		<?php echo do_shortcode( '[omid_building_3d]' ); ?>
	</div>
</main>

<?php
get_footer();
