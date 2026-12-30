<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Omid Hospital Virtual Tour & 3D Building Spatial Module
 * Modular, non-destructive, zero external dependencies unless GLB model is uploaded.
 */

function omid_is_virtual_tour_request() {
	if ( is_page( 'virtual-tour' ) || is_page_template( 'page-virtual-tour.php' ) ) {
		return true;
	}
	if ( get_query_var( 'omid_virtual_tour' ) === '1' ) {
		return true;
	}
	return false;
}

function omid_is_building_3d_request() {
	if ( is_page( 'building-3d' ) || is_page_template( 'page-building-3d.php' ) ) {
		return true;
	}
	if ( get_query_var( 'omid_building_3d' ) === '1' ) {
		return true;
	}
	return false;
}

function omid_register_spatial_routes() {
	add_rewrite_rule( '^virtual-tour/?$', 'index.php?omid_virtual_tour=1', 'top' );
	add_rewrite_rule( '^building-3d/?$', 'index.php?omid_building_3d=1', 'top' );
}
add_action( 'init', 'omid_register_spatial_routes' );

function omid_register_spatial_query_vars( $vars ) {
	$vars[] = 'omid_virtual_tour';
	$vars[] = 'omid_building_3d';
	return $vars;
}
add_filter( 'query_vars', 'omid_register_spatial_query_vars' );

function omid_spatial_template_include( $template ) {
	if ( omid_is_virtual_tour_request() ) {
		$tpl = get_template_directory() . '/page-virtual-tour.php';
		if ( file_exists( $tpl ) ) {
			status_header( 200 );
			return $tpl;
		}
	}
	if ( omid_is_building_3d_request() ) {
		$tpl = get_template_directory() . '/page-building-3d.php';
		if ( file_exists( $tpl ) ) {
			status_header( 200 );
			return $tpl;
		}
	}
	return $template;
}
add_filter( 'template_include', 'omid_spatial_template_include', 99 );

function omid_enqueue_spatial_assets() {
	wp_enqueue_style(
		'omid-spatial-style',
		get_template_directory_uri() . '/assets/css/omid-spatial.css',
		array( 'omid-hospital-style' ),
		OMID_THEME_VERSION
	);
	wp_enqueue_script(
		'omid-spatial-js',
		get_template_directory_uri() . '/assets/js/omid-spatial.js',
		array(),
		OMID_THEME_VERSION,
		true
	);
}

add_action( 'wp_enqueue_scripts', function () {
	if ( omid_is_virtual_tour_request() || omid_is_building_3d_request() ) {
		omid_enqueue_spatial_assets();
	}
}, 25 );

function omid_spatial_defer_script( $tag, $handle ) {
	if ( ! is_admin() && 'omid-spatial-js' === $handle && false === strpos( $tag, ' defer' ) ) {
		return str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'omid_spatial_defer_script', 15, 2 );

function omid_get_virtual_tour_config() {
	$upload_dir    = wp_upload_dir();
	$base_dir      = trailingslashit( $upload_dir['basedir'] ) . 'omid-virtual-tour/';
	$base_url      = trailingslashit( $upload_dir['baseurl'] ) . 'omid-virtual-tour/';
	$manifest_path = $base_dir . 'config/tour-manifest.json';

	$data = array(
		'version'      => '1.0.0',
		'hospital'     => 'بیمارستان تخصصی و فوق‌تخصصی امید',
		'defaultScene' => 'lobby',
		'embedUrl'     => '',
		'scenes'       => array(),
	);

	if ( file_exists( $manifest_path ) ) {
		$raw = file_get_contents( $manifest_path );
		$dec = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( is_array( $dec ) ) {
			$data = array_merge( $data, $dec );
		}
	}

	// Auto-detect local embed index.html if placed in uploads/omid-virtual-tour/embed/
	$local_embed = $base_dir . 'embed/index.html';
	if ( empty( $data['embedUrl'] ) && file_exists( $local_embed ) ) {
		$data['embedUrl'] = $base_url . 'embed/index.html';
	}

	// Resolve each scene's real uploaded 360 asset if present, otherwise fallback to verified hospital photo
	if ( ! empty( $data['scenes'] ) && is_array( $data['scenes'] ) ) {
		foreach ( $data['scenes'] as $idx => $scene ) {
			$file_name    = isset( $scene['file'] ) ? basename( (string) $scene['file'] ) : '';
			$has_custom   = '' !== $file_name && file_exists( $base_dir . 'scenes/' . $file_name );
			$resolved_url = $has_custom
				? ( $base_url . 'scenes/' . $file_name )
				: ( (string) ( $scene['fallbackImage'] ?? content_url( '/uploads/omid-real/lobby-6.jpg' ) ) );

			$data['scenes'][ $idx ]['resolvedImage'] = $resolved_url;
			$data['scenes'][ $idx ]['isCustom360']   = $has_custom;
		}
	}

	$data['building3dUrl']  = home_url( '/building-3d/' );
	$data['appointmentUrl'] = home_url( '/#appointment' );
	return $data;
}

function omid_get_building_3d_config() {
	$upload_dir  = wp_upload_dir();
	$base_dir    = trailingslashit( $upload_dir['basedir'] ) . 'omid-3d-building/';
	$base_url    = trailingslashit( $upload_dir['baseurl'] ) . 'omid-3d-building/';
	$floors_path = $base_dir . 'hotspots/floors.json';

	$data = array(
		'version' => '1.0.0',
		'hospital'=> 'بیمارستان تخصصی و فوق‌تخصصی امید',
		'models'  => array(
			'desktop' => $base_url . 'models/hospital-main.glb',
			'mobile'  => $base_url . 'models/hospital-mobile.glb',
		),
		'poster'  => file_exists( $base_dir . 'posters/building-poster.jpg' )
			? ( $base_url . 'posters/building-poster.jpg' )
			: content_url( '/uploads/omid-real/hospital-exterior.jpg' ),
		'floors'  => array(),
	);

	if ( file_exists( $floors_path ) ) {
		$raw = file_get_contents( $floors_path );
		$dec = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( is_array( $dec ) ) {
			$data = array_merge( $data, $dec );
		}
	}

	$has_desktop_glb = file_exists( $base_dir . 'models/hospital-main.glb' );
	$has_mobile_glb  = file_exists( $base_dir . 'models/hospital-mobile.glb' );

	$data['hasDesktopGlb']  = $has_desktop_glb;
	$data['hasMobileGlb']   = $has_mobile_glb;
	$data['hasAnyGlb']      = ( $has_desktop_glb || $has_mobile_glb );
	$data['virtualTourUrl'] = home_url( '/virtual-tour/' );
	$data['appointmentUrl'] = home_url( '/#appointment' );
	$data['departmentsUrl'] = get_post_type_archive_link( 'omid_department' );

	return $data;
}

function omid_render_virtual_tour_shortcode() {
	omid_enqueue_spatial_assets();
	$config = omid_get_virtual_tour_config();
	$scenes = is_array( $config['scenes'] ) ? $config['scenes'] : array();
	$json   = wp_json_encode( $config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

	ob_start();
	?>
	<div class="omid-spatial-app omid-tour-app" data-omid-virtual-tour>
		<script type="application/json" class="omid-spatial-config"><?php echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>

		<div class="omid-spatial-topbar">
			<div class="omid-spatial-badge-group">
				<span class="omid-spatial-pill is-live">بازدید تعاملی ۳۶۰°</span>
				<span class="omid-spatial-pill" data-tour-floor-badge>طبقه همکف</span>
			</div>
			<div class="omid-spatial-toolbar" role="toolbar" aria-label="کنترل‌های تور مجازی">
				<?php if ( ! empty( $config['embedUrl'] ) ) : ?>
					<button type="button" class="omid-sp-btn" data-tour-toggle-embed>نمای ۳۶۰° اختصاصی</button>
				<?php endif; ?>
				<button type="button" class="omid-sp-btn" data-tour-autopan aria-pressed="true" title="چرخش خودکار">چرخش خودکار</button>
				<button type="button" class="omid-sp-btn" data-tour-zoom-in title="بزرگ‌نمایی">+</button>
				<button type="button" class="omid-sp-btn" data-tour-zoom-out title="کوچک‌نمایی">−</button>
				<button type="button" class="omid-sp-btn" data-tour-reset title="بازنشانی نما">بازنشانی</button>
				<button type="button" class="omid-sp-btn is-accent" data-tour-fullscreen title="تمام‌صفحه">تمام‌صفحه</button>
			</div>
		</div>

		<div class="omid-tour-stage" data-tour-stage tabindex="0" aria-label="نمایشگر تور مجازی بیمارستان امید">
			<div class="omid-tour-pan-layer" data-tour-pan-layer>
				<img src="<?php echo esc_url( $scenes[0]['resolvedImage'] ?? content_url( '/uploads/omid-real/lobby-6.jpg' ) ); ?>"
					alt="<?php echo esc_attr( $scenes[0]['title'] ?? 'لابی بیمارستان امید' ); ?>"
					class="omid-tour-img"
					data-tour-img
					draggable="false" />
				<div class="omid-tour-hotspots" data-tour-hotspots></div>
			</div>

			<?php if ( ! empty( $config['embedUrl'] ) ) : ?>
				<div class="omid-tour-embed-layer" data-tour-embed-layer hidden>
					<iframe src="<?php echo esc_url( $config['embedUrl'] ); ?>" title="تور مجازی ۳۶۰ درجه بیمارستان امید" allowfullscreen loading="lazy"></iframe>
				</div>
			<?php endif; ?>

			<div class="omid-tour-drag-hint" aria-hidden="true">برای گردش در فضا تصویر را بکشید یا روی نقاط تعاملی کلیک کنید</div>

			<div class="omid-tour-hud">
				<div class="omid-tour-hud-info">
					<h2 data-tour-title><?php echo esc_html( $scenes[0]['title'] ?? 'لابی و پذیرش اصلی' ); ?></h2>
					<p data-tour-subtitle><?php echo esc_html( $scenes[0]['subtitle'] ?? '' ); ?></p>
				</div>
				<div class="omid-tour-hud-actions">
					<a href="<?php echo esc_url( home_url( '/building-3d/' ) ); ?>" class="btn btn-glass-dark btn-sm" data-tour-3d-link>مشاهده در ساختمان سه‌بعدی</a>
					<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="btn btn-gold btn-sm">نوبت‌دهی آنلاین</a>
				</div>
			</div>
		</div>

		<div class="omid-tour-strip" role="tablist" aria-label="انتخاب بخش‌های تور مجازی">
			<?php foreach ( $scenes as $idx => $scene ) : ?>
				<button type="button"
					class="omid-tour-thumb <?php echo 0 === $idx ? 'is-active' : ''; ?>"
					data-tour-scene-btn="<?php echo esc_attr( $scene['id'] ); ?>"
					role="tab"
					aria-selected="<?php echo 0 === $idx ? 'true' : 'false'; ?>">
					<img src="<?php echo esc_url( $scene['resolvedImage'] ); ?>" alt="<?php echo esc_attr( $scene['title'] ); ?>" loading="lazy" />
					<span class="omid-tour-thumb-meta">
						<small><?php echo esc_html( $scene['floor'] ?? '' ); ?></small>
						<strong><?php echo esc_html( $scene['title'] ?? '' ); ?></strong>
					</span>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'omid_virtual_tour', 'omid_render_virtual_tour_shortcode' );

function omid_render_building_3d_shortcode() {
	omid_enqueue_spatial_assets();
	$config = omid_get_building_3d_config();
	$floors = is_array( $config['floors'] ) ? $config['floors'] : array();
	$json   = wp_json_encode( $config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

	ob_start();
	?>
	<div class="omid-spatial-app omid-b3d-app" data-omid-building-3d>
		<script type="application/json" class="omid-spatial-config"><?php echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>

		<div class="omid-spatial-topbar">
			<div class="omid-spatial-badge-group">
				<span class="omid-spatial-pill is-live">مدل معماری سه‌بعدی طبقات</span>
				<span class="omid-spatial-pill" data-b3d-mode-badge>
					<?php echo ! empty( $config['hasAnyGlb'] ) ? 'مدل GLB آماده است' : 'نمای سه‌بعدی تعاملی (۵ طبقه)'; ?>
				</span>
			</div>
			<div class="omid-spatial-toolbar" role="toolbar" aria-label="کنترل‌های مدل سه‌بعدی">
				<?php if ( ! empty( $config['hasAnyGlb'] ) ) : ?>
					<button type="button" class="omid-sp-btn is-accent" data-b3d-toggle-glb>حالت مدل GLB</button>
				<?php endif; ?>
				<button type="button" class="omid-sp-btn" data-b3d-explode aria-pressed="false">نمای انفجاری طبقات</button>
				<button type="button" class="omid-sp-btn" data-b3d-autorotate aria-pressed="false">چرخش خودکار</button>
				<button type="button" class="omid-sp-btn" data-b3d-reset>بازنشانی زاویه</button>
			</div>
		</div>

		<div class="omid-b3d-grid">
			<!-- Left/Right Interactive 3D Viewport -->
			<div class="omid-b3d-viewport" data-b3d-viewport tabindex="0" aria-label="نمای سه‌بعدی ساختمان بیمارستان امید">
				<div class="omid-b3d-scene" data-b3d-scene>
					<div class="omid-b3d-tower" data-b3d-tower>
						<div class="omid-b3d-base-shadow" aria-hidden="true"></div>
						<?php foreach ( $floors as $index => $fl ) : ?>
							<button type="button"
								class="omid-b3d-slab <?php echo 0 === $index ? 'is-selected' : ''; ?>"
								data-b3d-slab="<?php echo esc_attr( $fl['id'] ); ?>"
								data-floor-level="<?php echo esc_attr( (string) ( $fl['level'] ?? $index ) ); ?>"
								style="--slab-level:<?php echo esc_attr( (string) ( $fl['level'] ?? $index ) ); ?>;--slab-accent:<?php echo esc_attr( $fl['accent'] ?? '#0b849e' ); ?>;"
								aria-label="<?php echo esc_attr( ( $fl['label'] ?? '' ) . ' - ' . ( $fl['shortTitle'] ?? '' ) ); ?>">
								<span class="omid-b3d-slab-top">
									<span class="omid-b3d-slab-code"><?php echo esc_html( $fl['code'] ?? '' ); ?></span>
									<span class="omid-b3d-slab-name"><?php echo esc_html( $fl['label'] ?? '' ); ?></span>
									<span class="omid-b3d-slab-hint"><?php echo esc_html( $fl['shortTitle'] ?? '' ); ?></span>
								</span>
								<span class="omid-b3d-slab-front" aria-hidden="true"></span>
								<span class="omid-b3d-slab-side" aria-hidden="true"></span>
							</button>
						<?php endforeach; ?>
						<div class="omid-b3d-roof" aria-hidden="true">
							<span>بیمارستان امید</span>
						</div>
					</div>
				</div>

				<?php if ( ! empty( $config['hasAnyGlb'] ) ) : ?>
					<div class="omid-b3d-glb-stage" data-b3d-glb-stage hidden></div>
				<?php endif; ?>

				<div class="omid-b3d-controls-hint" aria-hidden="true">
					برای چرخاندن ساختمان ماوس یا انگشت را بکشید · روی هر طبقه کلیک کنید
				</div>
			</div>

			<!-- Floor Selector & Live Details Panel -->
			<aside class="omid-b3d-inspector" aria-label="جزئیات طبقه انتخاب‌شده">
				<div class="omid-b3d-floor-pills" role="tablist" aria-label="انتخاب طبقه">
					<?php foreach ( array_reverse( $floors ) as $fl ) : ?>
						<button type="button"
							class="omid-b3d-pill <?php echo ( $fl['id'] === ( $floors[0]['id'] ?? 'fl-0' ) ) ? 'is-active' : ''; ?>"
							data-b3d-select="<?php echo esc_attr( $fl['id'] ); ?>"
							role="tab">
							<span class="omid-b3d-pill-code"><?php echo esc_html( $fl['code'] ?? '' ); ?></span>
							<span><?php echo esc_html( $fl['label'] ?? '' ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>

				<div class="omid-b3d-card" data-b3d-details>
					<?php $first = $floors[0] ?? array(); ?>
					<div class="omid-b3d-card-media">
						<img src="<?php echo esc_url( $first['image'] ?? content_url( '/uploads/omid-real/lobby-6.jpg' ) ); ?>"
							alt="<?php echo esc_attr( $first['label'] ?? 'طبقه همکف' ); ?>"
							data-b3d-img />
						<span class="omid-b3d-card-code" data-b3d-code><?php echo esc_html( $first['code'] ?? 'GF' ); ?></span>
					</div>
					<div class="omid-b3d-card-body">
						<h3 data-b3d-title><?php echo esc_html( $first['label'] ?? 'طبقه همکف' ); ?></h3>
						<p class="omid-b3d-card-sub" data-b3d-sub><?php echo esc_html( $first['shortTitle'] ?? '' ); ?></p>

						<div class="omid-b3d-units" data-b3d-units>
							<?php foreach ( (array) ( $first['units'] ?? array() ) as $u ) : ?>
								<div class="omid-b3d-unit <?php echo ( ( $u['style'] ?? '' ) === 'red' ) ? 'is-emergency' : ''; ?>">
									<div>
										<strong><?php echo esc_html( $u['title'] ?? '' ); ?></strong>
										<span><?php echo esc_html( $u['desc'] ?? '' ); ?></span>
									</div>
									<?php if ( ! empty( $u['badge'] ) ) : ?>
										<span class="omid-b3d-unit-badge" dir="ltr"><?php echo esc_html( $u['badge'] ); ?></span>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>

						<div class="omid-b3d-card-actions">
							<a href="<?php echo esc_url( add_query_arg( 'scene', ( $first['tourSceneId'] ?? 'lobby' ), home_url( '/virtual-tour/' ) ) ); ?>" class="btn btn-primary btn-sm" data-b3d-tour-link>
								بازدید ۳۶۰° این طبقه
							</a>
							<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="btn btn-gold btn-sm">
								دریافت نوبت
							</a>
						</div>
					</div>
				</div>
			</aside>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'omid_building_3d', 'omid_render_building_3d_shortcode' );
