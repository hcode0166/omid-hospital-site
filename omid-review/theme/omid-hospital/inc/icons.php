<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared 3D Clinical SVG Gradients & Definitions (v13.0.0 — Clinical Clarity Edition).
 * Rendered once per page right after wp_body_open() to keep DOM lightweight while
 * giving every clinical icon cohesive 3D volumetric teal / gold / navy / ruby shading.
 */
function omid_render_icon_defs() {
	static $rendered = false;
	if ( $rendered ) {
		return;
	}
	$rendered = true;
	?>
	<svg class="omid-svg-defs" width="0" height="0" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden;pointer-events:none;">
		<defs>
			<!-- Teal 3D Volumetric Gradient -->
			<linearGradient id="omid3d-teal-fill" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="#c8f1f8"/>
				<stop offset="45%" stop-color="#22b0c9"/>
				<stop offset="100%" stop-color="#097388"/>
			</linearGradient>
			<linearGradient id="omid3d-teal-stroke" x1="0%" y1="0%" x2="0%" y2="100%">
				<stop offset="0%" stop-color="#149bb3"/>
				<stop offset="100%" stop-color="#065363"/>
			</linearGradient>

			<!-- Soft Warm Gold 3D Volumetric Gradient -->
			<linearGradient id="omid3d-gold-fill" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="#fef4d4"/>
				<stop offset="48%" stop-color="#e3b144"/>
				<stop offset="100%" stop-color="#a87618"/>
			</linearGradient>
			<linearGradient id="omid3d-gold-stroke" x1="0%" y1="0%" x2="0%" y2="100%">
				<stop offset="0%" stop-color="#cf9b2e"/>
				<stop offset="100%" stop-color="#875d0f"/>
			</linearGradient>

			<!-- Clinical Navy / Sapphire 3D Volumetric Gradient -->
			<linearGradient id="omid3d-navy-fill" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="#dbeafe"/>
				<stop offset="48%" stop-color="#2b74b9"/>
				<stop offset="100%" stop-color="#0f3c68"/>
			</linearGradient>
			<linearGradient id="omid3d-navy-stroke" x1="0%" y1="0%" x2="0%" y2="100%">
				<stop offset="0%" stop-color="#1d61a1"/>
				<stop offset="100%" stop-color="#0c2c4d"/>
			</linearGradient>

			<!-- Emergency / Cardiology Ruby 3D Volumetric Gradient -->
			<linearGradient id="omid3d-ruby-fill" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="#ffe4e8"/>
				<stop offset="48%" stop-color="#ea4562"/>
				<stop offset="100%" stop-color="#a81632"/>
			</linearGradient>
			<linearGradient id="omid3d-ruby-stroke" x1="0%" y1="0%" x2="0%" y2="100%">
				<stop offset="0%" stop-color="#d92d4c"/>
				<stop offset="100%" stop-color="#8a1026"/>
			</linearGradient>
		</defs>
	</svg>
	<?php
}

/**
 * Unified 3D Clinical & Crisp UI SVG Icon System (v13.0.0).
 * - Utility icons (menu, x, arrows, chevrons, check, search, external) render with crisp
 *   currentColor strokes so buttons and navigation always achieve sharp contrast.
 * - Clinical & feature icons render with shared 3D volumetric gradients + clean CSS depth.
 */
function omid_icon( $name, $size = 20, $class = '' ) {
	$s   = absint( $size ) ?: 20;
	$key = sanitize_key( (string) $name );

	$utility_icons = array( 'menu', 'x', 'chevron-l', 'arrow-l', 'arrow-up', 'check', 'external', 'search' );
	$is_utility    = in_array( $key, $utility_icons, true );

	$paths = array(
		'heart'       =>
			'<path class="omid-ico-fill" d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>' .
			'<path class="omid-ico-detail" d="M4.2 12H9l1.3-2.9 1.9 5.8 1.5-2.9h6.1"/>',

		'emergency'   =>
			'<rect class="omid-ico-fill" x="3" y="3" width="18" height="18" rx="5.5"/>' .
			'<path class="omid-ico-detail" d="M12 7.5v9M7.5 12h9" stroke-width="2.3"/>',

		'cross'       =>
			'<path class="omid-ico-fill" d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3z"/>',

		'activity'    =>
			'<rect class="omid-ico-fill" x="3" y="4" width="18" height="16" rx="4"/>' .
			'<path class="omid-ico-detail" d="M5.5 12h2.8l1.6-4.5 2.7 9 2.2-6.5 1.4 2h2.3"/>',

		'scan'        =>
			'<rect class="omid-ico-fill" x="6.5" y="6.5" width="11" height="11" rx="3"/>' .
			'<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/>' .
			'<line class="omid-ico-detail" x1="6" y1="12" x2="18" y2="12"/>',

		'flask'       =>
			'<path class="omid-ico-fill" d="M10 2.5v6.2a2 2 0 0 1-.26.98L4.9 19.3A1.4 1.4 0 0 0 6.1 21.5h11.8a1.4 1.4 0 0 0 1.2-2.2l-4.84-9.62a2 2 0 0 1-.26-.98V2.5"/>' .
			'<path d="M8.5 2.5h7"/>' .
			'<path class="omid-ico-detail" d="M7.2 15.8h9.6"/>' .
			'<circle class="omid-ico-dot" cx="10.4" cy="18.2" r="0.9"/>' .
			'<circle class="omid-ico-dot" cx="13.8" cy="17.8" r="1.05"/>',

		'stethoscope' =>
			'<path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/>' .
			'<path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/>' .
			'<circle class="omid-ico-fill" cx="20" cy="10" r="2.4"/>',

		'brain'       =>
			'<path class="omid-ico-fill" d="M9.5 2.5A2.5 2.5 0 0 1 12 5v14a2.5 2.5 0 0 1-4.9.45 2.5 2.5 0 0 1-2.9-3 3 3 0 0 1-.35-5.45 2.5 2.5 0 0 1 1.3-4.15 2.5 2.5 0 0 1 4.35-4.35Z"/>' .
			'<path class="omid-ico-fill" d="M14.5 2.5A2.5 2.5 0 0 0 12 5v14a2.5 2.5 0 0 0 4.9.45 2.5 2.5 0 0 0 2.9-3 3 3 0 0 0 .35-5.45 2.5 2.5 0 0 0-1.3-4.15 2.5 2.5 0 0 0-4.35-4.35Z"/>',

		'surgery'     =>
			'<rect class="omid-ico-fill" x="3.5" y="3.5" width="17" height="17" rx="5"/>' .
			'<path class="omid-ico-detail" d="M8 16l8-8M13.5 6.5l4 4M7 17l2.5-.5.5-2.5"/>',

		'baby'        =>
			'<path class="omid-ico-fill" d="M12 21s-7-4.4-7-10.2A4.8 4.8 0 0 1 12 7a4.8 4.8 0 0 1 7 3.8C19 16.6 12 21 12 21Z"/>' .
			'<circle class="omid-ico-detail" cx="12" cy="10.2" r="2.1"/>' .
			'<path class="omid-ico-detail" d="M9.4 15.2c.8-.9 1.7-1.4 2.6-1.4s1.8.5 2.6 1.4"/>',

		'calendar'    =>
			'<rect class="omid-ico-fill" x="3" y="4.5" width="18" height="17" rx="3.5"/>' .
			'<path d="M16 2.5v4M8 2.5v4"/>' .
			'<path class="omid-ico-detail" d="M3.5 10h17"/>' .
			'<circle class="omid-ico-dot" cx="8.5" cy="14.5" r="1"/>' .
			'<circle class="omid-ico-dot" cx="12" cy="14.5" r="1"/>' .
			'<circle class="omid-ico-dot" cx="15.5" cy="14.5" r="1"/>' .
			'<circle class="omid-ico-dot" cx="8.5" cy="18" r="1"/>' .
			'<circle class="omid-ico-dot" cx="12" cy="18" r="1"/>',

		'clock'       =>
			'<circle class="omid-ico-fill" cx="12" cy="12" r="9.5"/>' .
			'<path class="omid-ico-detail" d="M12 7.5V12l3.4 2"/>',

		'shield'      =>
			'<path class="omid-ico-fill" d="M12 21.5s8-3.8 8-9.8V5.2L12 2.5 4 5.2v6.5c0 6 8 9.8 8 9.8z"/>' .
			'<path class="omid-ico-detail" d="m9 12 2 2 4-4" stroke-width="2.1"/>',

		'award'       =>
			'<circle class="omid-ico-fill" cx="12" cy="8.5" r="5.8"/>' .
			'<path d="M15.48 13.1 17 21.5l-5-2.8-5 2.8 1.52-8.4"/>' .
			'<circle class="omid-ico-dot" cx="12" cy="8.5" r="1.4"/>',

		'globe'       =>
			'<circle class="omid-ico-fill" cx="12" cy="12" r="9.5"/>' .
			'<line class="omid-ico-detail" x1="2.8" y1="12" x2="21.2" y2="12"/>' .
			'<path class="omid-ico-detail" d="M12 2.5a14.5 14.5 0 0 1 3.8 9.5 14.5 14.5 0 0 1-3.8 9.5 14.5 14.5 0 0 1-3.8-9.5 14.5 14.5 0 0 1 3.8-9.5z"/>',

		'phone'       =>
			'<path class="omid-ico-fill" d="M21 16.4v2.8a1.9 1.9 0 0 1-2.08 1.9A18.8 18.8 0 0 1 10.7 18.2a18.5 18.5 0 0 1-5.7-5.7A18.8 18.8 0 0 1 2.1 4.28 1.9 1.9 0 0 1 4 2.2h2.8a1.9 1.9 0 0 1 1.9 1.63c.12.91.34 1.8.66 2.66a1.9 1.9 0 0 1-.43 2L7.7 9.72a15.2 15.2 0 0 0 5.7 5.7l1.2-1.2a1.9 1.9 0 0 1 2-.43c.86.32 1.75.54 2.66.66A1.9 1.9 0 0 1 21 16.4z"/>',

		'map-pin'     =>
			'<path class="omid-ico-fill" d="M19.5 9.8c0 5.6-7.5 11-7.5 11S4.5 15.4 4.5 9.8a7.5 7.5 0 1 1 15 0Z"/>' .
			'<circle class="omid-ico-detail" cx="12" cy="9.8" r="2.6"/>',

		'building'    =>
			'<path class="omid-ico-fill" d="M5 21V7.5L12 3.5l7 4V21Z"/>' .
			'<path d="M3 21h18"/>' .
			'<path class="omid-ico-detail" d="M9.5 21v-4a2.5 2.5 0 0 1 5 0v4M10 10.5h4M12 8.5v4"/>',

		'mail'        =>
			'<rect class="omid-ico-fill" x="2.5" y="4.5" width="19" height="15" rx="3"/>' .
			'<path class="omid-ico-detail" d="m21 7.2-8.1 5.2a1.7 1.7 0 0 1-1.8 0L3 7.2"/>',

		'user'        =>
			'<path class="omid-ico-fill" d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>' .
			'<circle class="omid-ico-fill" cx="12" cy="7.2" r="3.8"/>',

		'file-check'  =>
			'<path class="omid-ico-fill" d="M14.5 2.5H6.5a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2V7.5L14.5 2.5z"/>' .
			'<polyline class="omid-ico-detail" points="14 2.5 14 8 19.5 8"/>' .
			'<path class="omid-ico-detail" d="m9 15 2 2 4-4" stroke-width="2.1"/>',

		'clipboard'   =>
			'<path class="omid-ico-fill" d="M16 4.5h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2h2"/>' .
			'<rect class="omid-ico-fill" x="8" y="2.5" width="8" height="4" rx="1.4"/>' .
			'<path class="omid-ico-detail" d="M9 12.2h6M9 16h4"/>',

		'message'     =>
			'<path class="omid-ico-fill" d="M21 14.5a2.2 2.2 0 0 1-2.2 2.2H7.2L3.5 20.5V5.2A2.2 2.2 0 0 1 5.7 3h13.1A2.2 2.2 0 0 1 21 5.2z"/>' .
			'<circle class="omid-ico-dot" cx="8.8" cy="10" r="1"/>' .
			'<circle class="omid-ico-dot" cx="12" cy="10" r="1"/>' .
			'<circle class="omid-ico-dot" cx="15.2" cy="10" r="1"/>',

		'calculator'  =>
			'<rect class="omid-ico-fill" x="4" y="2.5" width="16" height="19" rx="3"/>' .
			'<line class="omid-ico-detail" x1="8" y1="6.8" x2="16" y2="6.8"/>' .
			'<circle class="omid-ico-dot" cx="8.5" cy="11.8" r="0.95"/>' .
			'<circle class="omid-ico-dot" cx="12" cy="11.8" r="0.95"/>' .
			'<circle class="omid-ico-dot" cx="15.5" cy="11.8" r="0.95"/>' .
			'<circle class="omid-ico-dot" cx="8.5" cy="15.8" r="0.95"/>' .
			'<circle class="omid-ico-dot" cx="12" cy="15.8" r="0.95"/>' .
			'<circle class="omid-ico-dot" cx="15.5" cy="15.8" r="0.95"/>',

		'printer'     =>
			'<path class="omid-ico-fill" d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>' .
			'<polyline points="6 9 6 3 18 3 18 9"/>' .
			'<rect class="omid-ico-detail" x="6.5" y="14" width="11" height="7" rx="1"/>',

		'sparkles'    =>
			'<path class="omid-ico-fill" d="M12 2.5l2.1 5.6L19.8 10l-5.7 2.1L12 17.8l-2.1-5.7L4.2 10l5.7-1.9L12 2.5z"/>' .
			'<circle class="omid-ico-dot" cx="19" cy="4.5" r="1.2"/>' .
			'<circle class="omid-ico-dot" cx="5" cy="19" r="1"/>',

		// Crisp UI utility icons
		'search'      => '<circle cx="11" cy="11" r="7.2"/><path d="m20.5 20.5-4.3-4.3"/>',
		'chevron-l'   => '<path d="m15 18-6-6 6-6"/>',
		'arrow-l'     => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
		'arrow-up'    => '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>',
		'menu'        => '<line x1="4" y1="6.5" x2="20" y2="6.5"/><line x1="4" y1="12" x2="17" y2="12"/><line x1="4" y1="17.5" x2="20" y2="17.5"/>',
		'x'           => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
		'check'       => '<polyline points="20 6 9 17 4 12"/>',
		'external'    => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
	);

	$body = $paths[ $key ] ?? $paths['cross'];

	if ( $is_utility ) {
		$cls = trim( 'omid-ico omid-ico-ui omid-ico--' . $key . ' ' . $class );
		return sprintf(
			'<svg class="%s" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
			esc_attr( $cls ),
			$s,
			$s,
			$body
		);
	}

	$tone = 'teal';
	if ( in_array( $key, array( 'emergency', 'heart' ), true ) ) {
		$tone = 'ruby';
	} elseif ( in_array( $key, array( 'award', 'sparkles', 'shield', 'clock' ), true ) ) {
		$tone = 'gold';
	} elseif ( in_array( $key, array( 'building', 'map-pin', 'mail', 'user', 'globe', 'printer', 'calculator' ), true ) ) {
		$tone = 'navy';
	}

	$cls = trim( 'omid-ico omid-ico-3d omid-ico-tone-' . $tone . ' omid-ico--' . $key . ' ' . $class );

	return sprintf(
		'<svg class="%s" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
		esc_attr( $cls ),
		$s,
		$s,
		$body
	);
}

/**
 * Pick an authentic clinical SVG icon name for a hospital department or service title.
 */
function omid_get_clinical_icon_name( $title ) {
	$t = mb_strtolower( (string) $title, 'UTF-8' );
	if ( preg_match( '/(اورژانس|تریاژ|تروما|emergency)/u', $t ) ) return 'emergency';
	if ( preg_match( '/(قلب|عروق|ccu|آنژیو|اکو|cardio)/u', $t ) ) return 'heart';
	if ( preg_match( '/(مغز|اعصاب|ستون\s*فقرات|نورولوژی|روان|neuro)/u', $t ) ) return 'brain';
	if ( preg_match( '/(جراحی|اتاق\s*عمل|لاپاراسکوپی|ارتوپدی|پستان|surgery)/u', $t ) ) return 'surgery';
	if ( preg_match( '/(زنان|زایمان|نوزاد|nicu|اطفال|کودک|مادر|maternity)/u', $t ) ) return 'baby';
	if ( preg_match( '/(ویژه|icu|بیهوشی|مراقبت|ریه|تنفس|فیزیوتراپی|توانبخشی)/u', $t ) ) return 'activity';
	if ( preg_match( '/(تصویربرداری|mri|ct|سی‌تی|رادیولوژی|سونوگرافی|پرتو|pacs|چشم)/u', $t ) ) return 'scan';
	if ( preg_match( '/(آزمایشگاه|پاتوبیولوژی|پاتولوژی|ژنتیک|خون|آندوسکوپی|آنکولوژی|غدد|lab)/u', $t ) ) return 'flask';
	if ( preg_match( '/(رویال|vip)/u', $t ) ) return 'award';
	if ( preg_match( '/(بین‌الملل|ipd|گردشگری)/u', $t ) ) return 'globe';
	if ( preg_match( '/(چکاپ|پیشگیری|سلامت|تغذیه)/u', $t ) ) return 'shield';
	if ( preg_match( '/(کلینیک|داخلی|اورولوژی|ent|شنوایی)/u', $t ) ) return 'stethoscope';
	return 'building';
}

/**
 * Navigation & Map Brand Icons (Inline SVG — zero missing-file risk, instant render).
 */
function omid_brand_icon( $brand, $size = 18, $class = '' ) {
	$s   = absint( $size ) ?: 18;
	$key = sanitize_key( (string) $brand );
	$cls = trim( 'omid-brand-ico omid-brand-ico--' . $key . ' ' . $class );

	$svgs = array(
		'balad'       => '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" class="%2$s" aria-hidden="true" focusable="false"><rect width="24" height="24" rx="6" fill="#2962FF"/><path d="M12 5.2c-2.9 0-5.2 2.2-5.2 5 0 3.7 4.4 7.7 4.7 8 .3.3.7.3 1 0 .3-.3 4.7-4.3 4.7-8 0-2.8-2.3-5-5.2-5zm0 7a2 2 0 1 1 0-4 2 2 0 0 1 0 4z" fill="#fff"/></svg>',
		'neshan'      => '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" class="%2$s" aria-hidden="true" focusable="false"><rect width="24" height="24" rx="6" fill="#0F4C81"/><path d="M12 4.8L17.6 18l-5.6-2.7L6.4 18 12 4.8z" fill="#38BDF8"/><path d="M12 4.8L17.6 18l-5.6-2.7V4.8z" fill="#ffffff"/></svg>',
		'google-maps' => '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" class="%2$s" aria-hidden="true" focusable="false"><path d="M12 2.5C7.9 2.5 4.5 5.8 4.5 9.9c0 5.3 6.5 11.1 7 11.5.3.2.7.2 1 0 .5-.4 7-6.2 7-11.5 0-4.1-3.4-7.4-7.5-7.4z" fill="#EA4335"/><circle cx="12" cy="9.8" r="3.1" fill="#ffffff"/><path d="M12 2.5a7.5 7.5 0 0 1 6.7 4.2l-4.2 3.1a3.1 3.1 0 0 0-2.5-3.1V2.5z" fill="#4285F4"/><path d="M18.7 6.7c.5 1 .8 2.1.8 3.2 0 2.7-1.7 5.5-3.6 7.8l-3.9-4.8a3.1 3.1 0 0 0 2.5-3.1l4.2-3.1z" fill="#34A853"/><path d="M12 12.9a3.1 3.1 0 0 1-2.5-1.2l-3.8 3.8c1.6 2.3 3.9 4.4 5.8 5.9.3.2.7.2 1 0 1-.8 2.2-2.1 3.4-3.7l-3.9-4.8z" fill="#FBBC05"/></svg>',
	);

	if ( ! isset( $svgs[ $key ] ) ) {
		return omid_icon( 'map-pin', $s, $class );
	}

	return sprintf( $svgs[ $key ], $s, esc_attr( $cls ) );
}
