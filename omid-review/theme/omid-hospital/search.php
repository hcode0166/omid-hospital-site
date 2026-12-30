<?php
get_header();
$settings = omid_get_settings();
$em_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$q        = trim( (string) get_search_query() );
global $wp_query;
$found    = ( '' !== $q && isset( $wp_query->found_posts ) ) ? (int) $wp_query->found_posts : 0;
?>
<section class="lux-inner-hero">
	<div class="lux-inner-hero-bg" style="background-image:url('<?php echo esc_url( content_url( '/uploads/omid-real/lobby-6.jpg' ) ); ?>');" aria-hidden="true"></div>
	<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
	<div class="v8-hero-grid-overlay" aria-hidden="true"></div>
	<div class="container">
		<div class="lux-inner-hero-row">
			<div>
				<nav class="lux-breadcrumb" aria-label="مسیر صفحه">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
					<span>/</span>
					<span>جستجوی سایت</span>
				</nav>
				<h1><?php echo '' !== $q ? esc_html( 'نتایج جستجو برای: «' . $q . '»' ) : 'جستجو در وب‌سایت بیمارستان امید'; ?></h1>
				<p class="lux-inner-hero-sub">جستجوی یکپارچه در میان پزشکان، بخش‌ها و کلینیک‌ها، خدمات تشخیصی، راهنمای بیمار و مقالات سلامت</p>
			</div>
			<div style="display:flex;gap:10px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="btn btn-gold"><?php echo omid_icon( 'calendar', 16 ); ?><span>نوبت‌دهی آنلاین</span></a>
				<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-glass-dark"><?php echo omid_icon( 'emergency', 16 ); ?><span dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></span></a>
			</div>
		</div>
	</div>
</section>

<main class="lux-inner-shell">
	<div class="container">
		<div class="lux-archive-filter-glass v8-spotlight" style="margin-bottom:24px;">
			<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" id="omid-site-search-form" novalidate style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
				<div class="search-box" style="flex:1 1 280px;">
					<?php echo omid_icon( 'search', 16 ); ?>
					<input type="search" name="s" id="omid-site-search-input" class="search-input" value="<?php echo esc_attr( $q ); ?>" placeholder="عبارت مورد نظر را وارد کنید (مثلاً قلب، MRI، دکتر، رویال...)" aria-required="true" />
				</div>
				<button type="submit" class="btn btn-gold">جستجو</button>
			</form>
			<div id="omid-site-search-msg" class="form-msg" style="margin-top:8px;"></div>
			<div class="v10-archive-meta" style="margin-top:12px;">
				<?php if ( '' === $q ) : ?>
					<span>لطفاً حداقل یک کلیدواژه برای جستجو وارد کنید.</span>
				<?php else : ?>
					<span>تعداد نتایج یافت‌شده: <strong><?php echo esc_html( $found ); ?></strong> مورد</span>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( '' !== $q && have_posts() ) : ?>
			<div class="v6-dept-grid">
				<?php while ( have_posts() ) : the_post();
					$pt     = get_post_type();
					$pt_obj = get_post_type_object( $pt );
					$pt_lbl = ( $pt_obj && ! empty( $pt_obj->labels->singular_name ) ) ? $pt_obj->labels->singular_name : 'محتوا';
					?>
					<article class="v6-dept-card v8-spotlight">
						<div class="v6-dept-body">
							<span class="chip chip-blue" style="margin-bottom:8px;display:inline-flex;"><?php echo esc_html( $pt_lbl ); ?></span>
							<h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt() ?: wp_strip_all_tags( get_the_content() ), 22 ) ); ?></p>
							<a href="<?php the_permalink(); ?>" class="v6-dept-foot">
								<span>مشاهده صفحه</span>
								<span style="display:inline-flex;align-items:center;gap:4px;">ادامه <?php echo omid_icon( 'chevron-l', 15 ); ?></span>
							</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<div style="margin-top:28px;text-align:center;"><?php the_posts_pagination(); ?></div>
		<?php elseif ( '' !== $q ) : ?>
			<div class="lux-glass-article" style="text-align:center;padding:32px;">
				<p style="margin:0 0 14px;">نتیجه‌ای برای «<strong><?php echo esc_html( $q ); ?></strong>» یافت نشد. می‌توانید از فهرست پزشکان یا بخش‌ها جستجو کنید.</p>
				<div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
					<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>" class="btn btn-gold btn-sm">فهرست پزشکان</a>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_department' ) ); ?>" class="btn btn-outline btn-sm">بخش‌ها و کلینیک‌ها</a>
				</div>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
