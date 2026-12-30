<?php
/**
 * Template for /virtual-tour/ page
 */
get_header();
$settings = omid_get_settings();
$em_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$hero_bg  = content_url( '/uploads/omid-real/lobby-1.jpg' );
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
					<span>تور مجازی بیمارستان امید</span>
				</nav>
				<div class="lux-eyebrow" style="margin-bottom:12px;">
					<span class="lux-eyebrow-dot"></span>
					<span>بازدید آنلاین و تعاملی فضاهای درمانی</span>
				</div>
				<h1>تور مجازی بیمارستان تخصصی و فوق‌تخصصی امید</h1>
				<p class="lux-inner-hero-sub">پیش از مراجعه حضوری، بخش‌های پذیرش، تصویربرداری MRI، کلینیک‌های تخصصی، NICU، ICU و بخش رویال (VIP) را به‌صورت تعاملی ببینید.</p>
			</div>

			<div style="display:flex;gap:10px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( home_url( '/building-3d/' ) ); ?>" class="btn btn-gold">
					<?php echo omid_icon( 'building', 16 ); ?>
					<span>نمای سه‌بعدی ساختمان</span>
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
		<?php echo do_shortcode( '[omid_virtual_tour]' ); ?>
	</div>
</main>

<?php
get_footer();
