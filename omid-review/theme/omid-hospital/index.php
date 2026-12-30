<?php
get_header();
$settings = omid_get_settings();
$em_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$page_h1  = is_archive() ? get_the_archive_title() : 'اخبار، اطلاعیه‌ها و آموزش سلامت';
?>
<section class="lux-inner-hero">
	<div class="lux-inner-hero-bg" style="background-image:url('/wp-content/uploads/omid-real/lobby-6.jpg');" aria-hidden="true"></div>
	<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
	<div class="v8-hero-grid-overlay" aria-hidden="true"></div>
	<div class="container">
		<div class="lux-inner-hero-row">
			<div>
				<nav class="lux-breadcrumb" aria-label="مسیر صفحه">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
					<span>/</span>
					<span><?php echo esc_html( $page_h1 ); ?></span>
				</nav>
				<div class="lux-eyebrow" style="margin-bottom:10px;">
					<span class="lux-eyebrow-dot"></span>
					<span>روابط عمومی و آموزش سلامت بیمارستان امید</span>
				</div>
				<h1><?php echo esc_html( $page_h1 ); ?></h1>
				<p class="lux-inner-hero-sub">تازه‌ترین اطلاعیه‌ها، دستاوردهای درمانی و توصیه‌های علمی پزشکان متخصص بیمارستان امید</p>
			</div>
			<div style="display:flex;gap:10px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="btn btn-gold">
					<?php echo omid_icon( 'calendar', 16 ); ?>
					<span>نوبت‌دهی آنلاین</span>
				</a>
				<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-glass-dark">
					<?php echo omid_icon( 'emergency', 16 ); ?>
					<span dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></span>
				</a>
			</div>
		</div>
	</div>
</section>

<main class="lux-inner-shell">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="v6-dept-grid">
				<?php while ( have_posts() ) : the_post();
					$photo = omid_get_real_post_photo( get_the_ID(), 'medium_large' );
					?>
					<article class="v6-dept-card v8-spotlight">
						<a href="<?php the_permalink(); ?>" class="v6-dept-img-wrap">
							<?php if ( '' !== $photo ) : ?>
								<img src="<?php echo esc_url( $photo ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
							<?php else : ?>
								<img src="/wp-content/uploads/omid-real/lobby-4.jpg" alt="<?php the_title_attribute(); ?>" loading="lazy" />
							<?php endif; ?>
							<span class="v6-dept-floor-pill"><?php echo omid_icon( 'calendar', 12 ); ?> <?php echo esc_html( get_the_date( 'Y/m/d' ) ); ?></span>
						</a>
						<div class="v6-dept-body">
							<h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html( get_the_excerpt() ); ?></p>
							<a href="<?php the_permalink(); ?>" class="v6-dept-foot">
								<span>مطالعه مقاله کامل</span>
								<span style="display:inline-flex;align-items:center;gap:4px;">مشاهده <?php echo omid_icon( 'chevron-l', 15 ); ?></span>
							</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<div style="margin-top:34px;text-align:center;">
				<?php the_posts_pagination(); ?>
			</div>
		<?php else : ?>
			<div class="lux-glass-article" style="text-align:center;">
				<p style="margin:0;">در حال حاضر مطلبی برای نمایش وجود ندارد.</p>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
