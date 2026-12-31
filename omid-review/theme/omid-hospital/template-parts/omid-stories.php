<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** Instagram-highlight style stories built from real departments. */
$omid_story_depts = get_posts( array(
	'post_type'      => 'omid_department',
	'post_status'    => 'publish',
	'posts_per_page' => 14,
	'orderby'        => 'menu_order title',
	'order'          => 'ASC',
) );
if ( ! $omid_story_depts ) {
	return;
}
$omid_story_imgs = array( 'dept-icu.jpg', 'dept-nicu.jpg', 'dept-imaging.jpg', 'dept-maternity.jpg', 'dept-internal.jpg', 'dept-clinic.webp', 'dept-physiotherapy.jpg', 'dept-royal.jpg', 'lobby-6.jpg', 'hospital-exterior.jpg' );
?>
<section class="omid-stories" aria-label="هایلایت بخش‌های بیمارستان">
	<div class="container">
		<div class="omid-stories-row" id="omid-stories-row">
			<?php foreach ( $omid_story_depts as $i => $dept ) :
				$photo = function_exists( 'omid_get_real_post_photo' ) ? omid_get_real_post_photo( $dept->ID ) : '';
				if ( '' === $photo ) {
					$cand  = content_url( '/uploads/omid-real/' . $omid_story_imgs[ $i % count( $omid_story_imgs ) ] );
					$photo = function_exists( 'omid_resolve_local_media_url' ) ? omid_resolve_local_media_url( $cand ) : '';
				}
				$ico_name = function_exists( 'omid_get_clinical_icon_name' ) ? omid_get_clinical_icon_name( $dept->post_title ) : 'building';
				$short    = mb_strlen( $dept->post_title, 'UTF-8' ) > 22 ? mb_substr( $dept->post_title, 0, 22, 'UTF-8' ) . '…' : $dept->post_title;
				?>
				<button type="button" class="omid-story" data-story-open
					data-title="<?php echo esc_attr( $dept->post_title ); ?>"
					data-text="<?php echo esc_attr( wp_trim_words( get_the_excerpt( $dept->ID ), 28, '…' ) ); ?>"
					data-img="<?php echo esc_url( $photo ?: ( function_exists( 'omid_get_logo_url' ) ? omid_get_logo_url() : '' ) ); ?>"
					data-href="<?php echo esc_url( get_permalink( $dept->ID ) ); ?>">
					<span class="omid-story-ring">
						<?php if ( '' !== $photo ) : ?>
							<img src="<?php echo esc_url( $photo ); ?>" alt="" loading="lazy" />
						<?php else : ?>
							<span class="omid-story-emblem" aria-hidden="true"><?php echo function_exists( 'omid_icon' ) ? omid_icon( $ico_name, 26 ) : '🏥'; ?></span>
						<?php endif; ?>
					</span>
					<span class="omid-story-label"><?php echo esc_html( $short ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="omid-story-viewer" id="omid-story-viewer" hidden role="dialog" aria-modal="true" aria-label="مشاهده هایلایت">
		<div class="omid-story-card">
			<div class="omid-story-progress"><span id="omid-story-bar"></span></div>
			<button type="button" class="omid-story-close" data-story-close aria-label="بستن">×</button>
			<img id="omid-story-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="" />
			<div class="omid-story-cap">
				<strong id="omid-story-title"></strong>
				<p id="omid-story-text"></p>
				<a id="omid-story-link" class="btn btn-primary btn-sm" href="#">مشاهده بخش</a>
			</div>
			<button type="button" class="omid-story-nav is-prev" data-story-prev aria-label="قبلی">›</button>
			<button type="button" class="omid-story-nav is-next" data-story-next aria-label="بعدی">‹</button>
		</div>
	</div>
</section>
