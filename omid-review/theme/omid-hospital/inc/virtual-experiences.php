<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Omid Hospital — Virtual Tour & 3D Building Explorer Module
 * Non-destructive, zero external CDN dependencies, auto-upgrades when 360/GLB assets are uploaded.
 */

function omid_vx_enqueue_assets() {
	$ver = defined( 'OMID_THEME_VERSION' ) ? OMID_THEME_VERSION : '13.3.0';
	wp_enqueue_style(
		'omid-virtual-experiences-css',
		get_template_directory_uri() . '/assets/css/virtual-experiences.css',
		array( 'omid-hospital-style' ),
		$ver . '.1'
	);
	wp_enqueue_script(
		'omid-virtual-experiences-js',
		get_template_directory_uri() . '/assets/js/virtual-experiences.js',
		array(),
		$ver . '.1',
		true
	);
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_page( array( 'virtual-tour', 'building-3d' ) ) ) {
		omid_vx_enqueue_assets();
	}
}, 25 );

function omid_get_virtual_tour_manifest() {
	$manifest_path = ABSPATH . 'wp-content/uploads/omid-virtual-tour/config/tour-manifest.json';
	$data          = array();

	if ( file_exists( $manifest_path ) && is_readable( $manifest_path ) ) {
		$decoded = json_decode( (string) file_get_contents( $manifest_path ), true );
		if ( is_array( $decoded ) ) {
			$data = $decoded;
		}
	}

	if ( empty( $data['scenes'] ) || ! is_array( $data['scenes'] ) ) {
		$data = array(
			'version'      => '1.0.0',
			'hospital'     => 'بیمارستان تخصصی و فوق‌تخصصی امید',
			'defaultScene' => 'lobby',
			'embedUrl'     => '',
			'scenes'       => array(
				array(
					'id'           => 'lobby',
					'title'        => 'لابی و پذیرش اصلی',
					'floor'        => 'همکف',
					'badge'        => 'پذیرش',
					'description'  => 'لابی و پذیرش اصلی بیمارستان امید.',
					'file'         => 'lobby.jpg',
					'previewImage' => content_url( '/uploads/omid-real/lobby-1.jpg' ),
					'hotspots'     => array(),
				),
			),
		);
	}

	$scenes_dir = ABSPATH . 'wp-content/uploads/omid-virtual-tour/scenes/';
	$scenes_url = content_url( '/uploads/omid-virtual-tour/scenes/' );
	$embed_file = ABSPATH . 'wp-content/uploads/omid-virtual-tour/embed/index.html';
	$embed_src  = '';

	if ( ! empty( $data['embedUrl'] ) && is_string( $data['embedUrl'] ) ) {
		$embed_src = esc_url_raw( $data['embedUrl'] );
	} elseif ( file_exists( $embed_file ) ) {
		$embed_src = content_url( '/uploads/omid-virtual-tour/embed/index.html' );
	}

	$dedicated_count = 0;
	foreach ( $data['scenes'] as &$scene ) {
		$fname    = ! empty( $scene['file'] ) ? basename( (string) $scene['file'] ) : '';
		$has_360  = ( '' !== $fname && file_exists( $scenes_dir . $fname ) );
		$fallback = ! empty( $scene['previewImage'] ) ? (string) $scene['previewImage'] : content_url( '/uploads/omid-real/lobby-1.jpg' );

		$scene['hasDedicated360'] = $has_360;
		$scene['activeImageUrl']  = $has_360 ? ( $scenes_url . rawurlencode( $fname ) ) : $fallback;
		if ( $has_360 ) {
			$dedicated_count++;
		}
	}
	unset( $scene );

	$data['resolvedEmbedUrl'] = $embed_src;
	$data['dedicatedCount']   = $dedicated_count;
	return $data;
}

function omid_get_building_3d_config() {
	$json_path = ABSPATH . 'wp-content/uploads/omid-3d-building/hotspots/floors.json';
	$data      = array();

	if ( file_exists( $json_path ) && is_readable( $json_path ) ) {
		$decoded = json_decode( (string) file_get_contents( $json_path ), true );
		if ( is_array( $decoded ) ) {
			$data = $decoded;
		}
	}

	if ( empty( $data['floors'] ) || ! is_array( $data['floors'] ) ) {
		$data['floors'] = array();
	}

	$desktop_glb = ABSPATH . 'wp-content/uploads/omid-3d-building/models/hospital-main.glb';
	$mobile_glb  = ABSPATH . 'wp-content/uploads/omid-3d-building/models/hospital-mobile.glb';

	$data['hasDesktopModel'] = file_exists( $desktop_glb );
	$data['hasMobileModel']  = file_exists( $mobile_glb );
	$data['virtualTourUrl']  = home_url( '/virtual-tour/' );
	$data['departmentsUrl']  = get_post_type_archive_link( 'omid_department' );
	return $data;
}

function omid_render_virtual_tour_shortcode() {
	omid_vx_enqueue_assets();
	$manifest = omid_get_virtual_tour_manifest();
	$scenes   = $manifest['scenes'];
	$first    = $scenes[0];
	$has_emb  = ! empty( $manifest['resolvedEmbedUrl'] );

	ob_start();
	?>
	<div class="omid-vx-shell" data-omid-virtual-tour>
		<script type="application/json" data-omid-vt-config><?php echo wp_json_encode( $manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>

		<div class="omid-vx-topbar">
			<div class="omid-vx-meta">
				<span class="omid-vx-pill" data-vt-floor><?php echo esc_html( ( $first['floor'] ?? '' ) . ( ! empty( $first['badge'] ) ? ' · ' . $first['badge'] : '' ) ); ?></span>
				<span class="omid-vx-pill is-gold" data-vt-asset-badge>
					<?php echo $manifest['dedicatedCount'] > 0 ? 'نمای ۳۶۰ درجه اختصاصی فعال' : 'نمای واقعی بیمارستان (آماده دریافت پانوراما ۳۶۰°)'; ?>
				</span>
			</div>

			<div class="omid-vx-controls">
				<button type="button" class="omid-vx-btn" data-vt-action="autorotate">چرخش خودکار</button>
				<button type="button" class="omid-vx-btn" data-vt-action="zoom-in" aria-label="بزرگ‌نمایی">بزرگ‌نمایی +</button>
				<button type="button" class="omid-vx-btn" data-vt-action="zoom-out" aria-label="کوچک‌نمایی">کوچک‌نمایی −</button>
				<button type="button" class="omid-vx-btn" data-vt-action="reset">نمای پیش‌فرض</button>
				<button type="button" class="omid-vx-btn" data-vt-action="fullscreen">تمام‌صفحه</button>
				<?php if ( $has_emb ) : ?>
					<button type="button" class="omid-vx-btn" data-vt-action="toggle-embed">حالت Embed تعاملی</button>
				<?php endif; ?>
			</div>
		</div>

		<div class="omid-vt-stage-wrap" data-vt-stage-wrap>
			<div class="omid-vt-viewport" data-vt-viewport role="region" aria-label="نمایشگر تور مجازی بیمارستان امید">
				<div class="omid-vt-canvas-layer" data-vt-layer>
					<div class="omid-vt-pano-bg" data-vt-pano style="background-image:url('<?php echo esc_url( $first['activeImageUrl'] ); ?>');"></div>
				</div>
				<div class="omid-vt-vignette" aria-hidden="true"></div>
				<div class="omid-vt-hotspots" data-vt-hotspots></div>

				<div class="omid-vt-hud-top">
					<span class="omid-vt-compass">
						<span>زاویه دید:</span>
						<strong dir="ltr" data-vt-angle>180°</strong>
					</span>
					<span class="omid-vt-compass">برای گردش در فضا، تصویر را بکشید یا روی نقاط راهنما کلیک کنید</span>
				</div>

				<div class="omid-vt-hud-bottom">
					<div class="omid-vt-scene-info">
						<h2 data-vt-title><?php echo esc_html( $first['title'] ?? '' ); ?></h2>
						<p data-vt-desc><?php echo esc_html( $first['description'] ?? '' ); ?></p>
					</div>
					<div style="display:flex;flex-wrap:wrap;gap:8px;">
						<a href="<?php echo esc_url( home_url( '/building-3d/' ) ); ?>" class="btn btn-glass-dark btn-sm">نمای سه‌بعدی طبقات</a>
						<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="btn btn-gold btn-sm">دریافت نوبت آنلاین</a>
					</div>
				</div>
			</div>

			<?php if ( $has_emb ) : ?>
				<div data-vt-embed-wrap hidden>
					<iframe class="omid-vt-embed-frame" src="<?php echo esc_url( $manifest['resolvedEmbedUrl'] ); ?>" title="تور مجازی تعاملی بیمارستان امید" allowfullscreen loading="lazy"></iframe>
				</div>
			<?php endif; ?>
		</div>

		<div class="omid-vt-thumbs" role="list" aria-label="انتخاب فضای بیمارستان">
			<?php foreach ( $scenes as $idx => $sc ) : ?>
				<button
					type="button"
					class="omid-vt-thumb<?php echo 0 === $idx ? ' is-active' : ''; ?>"
					data-vt-scene="<?php echo esc_attr( $sc['id'] ); ?>"
					aria-pressed="<?php echo 0 === $idx ? 'true' : 'false'; ?>"
				>
					<div class="omid-vt-thumb-img">
						<img src="<?php echo esc_url( $sc['activeImageUrl'] ); ?>" alt="<?php echo esc_attr( $sc['title'] ); ?>" loading="lazy" />
						<span class="omid-vt-thumb-floor"><?php echo esc_html( $sc['floor'] ?? '' ); ?></span>
					</div>
					<div class="omid-vt-thumb-body">
						<strong><?php echo esc_html( $sc['title'] ); ?></strong>
						<span><?php echo esc_html( $sc['badge'] ?? '' ); ?></span>
					</div>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="omid-vx-asset-note">
			<strong>مسیر بارگذاری فایل‌های ۳۶۰ درجه:</strong>
			با قرار دادن تصاویر پانورامای Equirectangular در مسیر <code>wp-content/uploads/omid-virtual-tour/scenes/</code> (مانند <code>lobby.jpg</code>، <code>imaging.jpg</code>، <code>icu.jpg</code>) یا قرار دادن خروجی تور تعاملی در <code>wp-content/uploads/omid-virtual-tour/embed/index.html</code>، نمایشگر به‌صورت خودکار به حالت ۳۶۰° ارتقا می‌یابد.
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'omid_virtual_tour', 'omid_render_virtual_tour_shortcode' );

function omid_render_building_3d_shortcode() {
	omid_vx_enqueue_assets();
	$cfg    = omid_get_building_3d_config();
	$floors = $cfg['floors'];
	if ( empty( $floors ) ) {
		return '<p>اطلاعات طبقات ساختمان در دسترس نیست.</p>';
	}

	$default_floor = $floors[ count( $floors ) - 1 ];
	ob_start();
	?>
	<div class="omid-vx-shell" data-omid-building-3d>
		<script type="application/json" data-omid-b3d-config><?php echo wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>

		<div class="omid-vx-topbar">
			<div class="omid-vx-meta">
				<span class="omid-vx-pill">ساختمان ۵ طبقه بیمارستان امید (همکف تا طبقه چهارم VIP)</span>
				<span class="omid-vx-pill <?php echo ( $cfg['hasDesktopModel'] || $cfg['hasMobileModel'] ) ? 'is-live' : 'is-gold'; ?>">
					<?php echo ( $cfg['hasDesktopModel'] || $cfg['hasMobileModel'] ) ? 'مدل GLB شناسایی شد' : 'ماکت تعاملی سه‌بعدی فعال (آماده دریافت GLB)'; ?>
				</span>
			</div>

			<div class="omid-vx-controls">
				<button type="button" class="omid-vx-btn is-active" data-b3d-action="explode">نمای فشرده طبقات</button>
				<button type="button" class="omid-vx-btn" data-b3d-action="rot-left">چرخش به چپ ↺</button>
				<button type="button" class="omid-vx-btn" data-b3d-action="rot-right">چرخش به راست ↻</button>
				<button type="button" class="omid-vx-btn" data-b3d-action="reset">بازنشانی زاویه</button>
			</div>
		</div>

		<div class="omid-b3d-grid">
			<div class="omid-b3d-stage" data-b3d-stage role="region" aria-label="ماکت سه‌بعدی ساختمان بیمارستان امید">
				<div class="omid-b3d-stage-grid" aria-hidden="true"></div>

				<div class="omid-b3d-scene">
					<div class="omid-b3d-tower" data-b3d-tower>
						<?php foreach ( $floors as $fl ) : ?>
							<button
								type="button"
								class="omid-b3d-slab"
								data-b3d-slab="<?php echo esc_attr( $fl['id'] ); ?>"
								data-level="<?php echo esc_attr( (string) ( $fl['level'] ?? 0 ) ); ?>"
								data-accent="<?php echo esc_attr( $fl['accent'] ?? 'teal' ); ?>"
								aria-pressed="<?php echo ( $fl['id'] === $default_floor['id'] ) ? 'true' : 'false'; ?>"
							>
								<span class="omid-b3d-slab-head">
									<span class="omid-b3d-slab-title"><?php echo esc_html( $fl['label'] ); ?></span>
									<span class="omid-b3d-slab-code"><?php echo esc_html( $fl['code'] ?? '' ); ?></span>
								</span>
								<span class="omid-b3d-slab-sub"><?php echo esc_html( $fl['shortLabel'] ?? '' ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="omid-b3d-stage-foot">
					<span>برای چرخش سه‌بعدی، ماکت را بکشید و روی هر طبقه کلیک کنید</span>
					<span>۱۱۵ تخت فعال · ۱۹۷ پزشک · ۲۵ بخش</span>
				</div>
			</div>

			<aside class="omid-b3d-inspector" aria-live="polite">
				<div class="omid-b3d-floor-nav" role="tablist" aria-label="انتخاب طبقه">
					<?php foreach ( $floors as $fl ) : ?>
						<button
							type="button"
							class="omid-b3d-floor-pill<?php echo ( $fl['id'] === $default_floor['id'] ) ? ' is-active' : ''; ?>"
							data-b3d-floor-btn="<?php echo esc_attr( $fl['id'] ); ?>"
							aria-pressed="<?php echo ( $fl['id'] === $default_floor['id'] ) ? 'true' : 'false'; ?>"
						>
							<?php echo esc_html( $fl['label'] ); ?>
						</button>
					<?php endforeach; ?>
				</div>

				<div class="omid-b3d-preview">
					<img src="<?php echo esc_url( $default_floor['previewImage'] ?? $cfg['poster'] ); ?>" alt="<?php echo esc_attr( $default_floor['label'] ); ?>" data-b3d-preview-img />
					<span class="omid-b3d-preview-badge" data-b3d-preview-badge><?php echo esc_html( ( $default_floor['code'] ?? '' ) . ' · ' . $default_floor['label'] ); ?></span>
				</div>

				<div class="omid-b3d-inspector-body">
					<h2 data-b3d-floor-title><?php echo esc_html( $default_floor['label'] ); ?></h2>
					<p style="margin:0;font-size:13px;color:#64748b;" data-b3d-floor-sub><?php echo esc_html( $default_floor['shortLabel'] ?? '' ); ?></p>

					<div class="omid-b3d-units" data-b3d-units></div>

					<div class="omid-b3d-actions">
						<a href="<?php echo esc_url( home_url( '/virtual-tour/#scene=' . rawurlencode( $default_floor['tourScene'] ?? 'lobby' ) ) ); ?>" class="btn btn-gold btn-sm" data-b3d-tour-link style="justify-content:center;">
							مشاهده در تور مجازی
						</a>
						<a href="<?php echo esc_url( $cfg['departmentsUrl'] ?: home_url( '/#departments' ) ); ?>" class="btn btn-outline btn-sm" style="justify-content:center;">
							فهرست ۲۵ بخش
						</a>
					</div>
				</div>
			</aside>
		</div>

		<div class="omid-vx-asset-note">
			<strong>مسیر بارگذاری مدل سه‌بعدی (GLB):</strong>
			فایل‌های مدل سه‌بعدی دسکتاپ و موبایل را در مسیر <code>wp-content/uploads/omid-3d-building/models/hospital-main.glb</code> و <code>hospital-mobile.glb</code> و فایل نقاط راهنما را در <code>wp-content/uploads/omid-3d-building/hotspots/floors.json</code> مدیریت کنید. نوع MIME برای <code>.glb</code> و <code>.gltf</code> در <code>.htaccess</code> فعال شده است.
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'omid_building_3d', 'omid_render_building_3d_shortcode' );
