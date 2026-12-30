<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transparent Animated Anatomical Organ SVGs (v13.1.0)
 * Pure transparent background, crisp clinical vector paths, GPU-friendly CSS animations.
 */

function omid_get_organ_key_for_title( $title ) {
	$t = mb_strtolower( (string) $title, 'UTF-8' );
	if ( preg_match( '/(مغز|اعصاب|ستون\s*فقرات|نورولوژی|روان|neuro)/u', $t ) ) {
		return 'brain';
	}
	if ( preg_match( '/(چشم|بینایی|اپتومتری|ophthalm)/u', $t ) ) {
		return 'eye';
	}
	if ( preg_match( '/(گوش|حلق|بینی|ent|شنوایی|ادیومتری)/u', $t ) ) {
		return 'ent';
	}
	if ( preg_match( '/(ریه|تنفس|pulmon|icu|مراقبت‌های ویژه بزرگسالان|بیهوشی)/u', $t ) ) {
		return 'lungs';
	}
	if ( preg_match( '/(قلب|عروق|ccu|آنژیو|اکو|cardio|اورژانس|تریاژ)/u', $t ) ) {
		return 'heart';
	}
	if ( preg_match( '/(اورولوژی|ارولوژی|کلیه|نفرولوژی|urol)/u', $t ) ) {
		return 'kidney';
	}
	if ( preg_match( '/(گوارش|داخلی|جراحی عمومی|لاپاراسکوپی|تغذیه|غدد|آنکولوژی)/u', $t ) ) {
		return 'stomach';
	}
	if ( preg_match( '/(زنان|زایمان|نوزاد|nicu|اطفال|کودک|مادر)/u', $t ) ) {
		return 'womb';
	}
	if ( preg_match( '/(ارتوپدی|فیزیوتراپی|توانبخشی|استخوان|مفاصل)/u', $t ) ) {
		return 'bone';
	}
	if ( preg_match( '/(تصویربرداری|mri|ct|رادیولوژی|سونوگرافی)/u', $t ) ) {
		return 'scan';
	}
	if ( preg_match( '/(آزمایشگاه|پاتوبیولوژی|پاتولوژی|ژنتیک|داروخانه)/u', $t ) ) {
		return 'dna';
	}
	return 'heart';
}

function omid_render_organ_svg( $organ_key, $size = 44, $extra_class = '' ) {
	$s   = absint( $size ) ?: 44;
	$key = sanitize_key( (string) $organ_key );

	$svgs = array(
		'brain' =>
			'<g class="omid-organ-part omid-organ-brain-hemispheres">' .
				'<path d="M24 10c-4.8 0-8.5 2.7-9.6 6.7-3 .9-5.2 3.7-5.2 7 0 2.5 1.2 4.7 3.1 6.1-.4 1.2-.6 2.4-.5 3.7.4 4.1 3.9 7.2 8.1 7.2 1.8 0 3.3-.6 4.1-1.6V10z" fill="rgba(11,132,158,0.14)" stroke="#0b849e" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' .
				'<path d="M24 10c4.8 0 8.5 2.7 9.6 6.7 3 .9 5.2 3.7 5.2 7 0 2.5-1.2 4.7-3.1 6.1.4 1.2.6 2.4.5 3.7-.4 4.1-3.9 7.2-8.1 7.2-1.8 0-3.3-.6-4.1-1.6V10z" fill="rgba(20,93,160,0.12)" stroke="#145da0" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' .
				'<path class="omid-organ-pulse-line" d="M18 16.5c-2.2.8-3.4 2.5-3 4.5M14.5 25c2.2-.5 3.8.6 4.4 2.5M16.5 33c1.9.8 3.8.4 5-1" fill="none" stroke="#0b849e" stroke-width="1.5" stroke-linecap="round"/>' .
				'<path class="omid-organ-pulse-line" d="M30 16.5c2.2.8 3.4 2.5 3 4.5M33.5 25c-2.2-.5-3.8.6-4.4 2.5M31.5 33c-1.9.8-3.8.4-5-1" fill="none" stroke="#145da0" stroke-width="1.5" stroke-linecap="round"/>' .
				'<circle class="omid-organ-spark omid-spark-1" cx="17.5" cy="21" r="1.7" fill="#0b849e"/>' .
				'<circle class="omid-organ-spark omid-spark-2" cx="30.5" cy="24" r="1.7" fill="#c8962e"/>' .
				'<circle class="omid-organ-spark omid-spark-3" cx="20.5" cy="32" r="1.5" fill="#145da0"/>' .
			'</g>',

		'eye' =>
			'<g class="omid-organ-part omid-organ-eye-wrap">' .
				'<path d="M5.5 24C9.5 16.2 16 12.5 24 12.5S38.5 16.2 42.5 24C38.5 31.8 32 35.5 24 35.5S9.5 31.8 5.5 24Z" fill="rgba(11,132,158,0.10)" stroke="#0b849e" stroke-width="1.9" stroke-linejoin="round"/>' .
				'<g class="omid-organ-iris">' .
					'<circle cx="24" cy="24" r="7.5" fill="rgba(20,93,160,0.18)" stroke="#145da0" stroke-width="1.7"/>' .
					'<circle cx="24" cy="24" r="3.4" fill="#0d253f"/>' .
					'<circle cx="26.4" cy="21.6" r="1.3" fill="#ffffff"/>' .
				'</g>' .
				'<path class="omid-organ-scan-arc" d="M16.5 24a7.5 7.5 0 0 1 7.5-7.5" fill="none" stroke="#c8962e" stroke-width="1.8" stroke-linecap="round"/>' .
			'</g>',

		'ent' =>
			'<g class="omid-organ-part omid-organ-ent-wrap">' .
				'<path d="M21 10c-2.5 6-5.5 12.2-6.5 16.5-.8 3.2 1.2 5.7 4.4 5.7 1.7 0 3.2-.6 4.4-1.5 1.1.9 2.4 1.5 4 1.5 2.5 0 4.2-1.9 3.7-4.5" fill="rgba(11,132,158,0.12)" stroke="#0b849e" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' .
				'<path d="M27.5 13c4.2.5 7.5 4 7.5 8.4 0 3.6-1.8 6.4-3.7 8.4-1.4 1.5-2.3 3.4-2.8 5.2" fill="none" stroke="#145da0" stroke-width="1.8" stroke-linecap="round"/>' .
				'<path class="omid-organ-wave omid-wave-1" d="M35.5 16.5c2 1.8 2 5.2 0 7" fill="none" stroke="#c8962e" stroke-width="1.7" stroke-linecap="round"/>' .
				'<path class="omid-organ-wave omid-wave-2" d="M39 14c3.2 3.2 3.2 8.8 0 12" fill="none" stroke="#0b849e" stroke-width="1.6" stroke-linecap="round"/>' .
				'<circle cx="19" cy="28.5" r="1.3" fill="#0d253f"/>' .
			'</g>',

		'lungs' =>
			'<g class="omid-organ-part omid-organ-lungs-wrap">' .
				'<path d="M24 8v13M24 21l-5 4M24 21l5 4" fill="none" stroke="#0d253f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' .
				'<path class="omid-lung-left" d="M20.5 16.5c-4.5.8-9.5 6.4-10.5 14.5-.6 4.6 1.5 7.8 5.2 7.8 2.8 0 5.3-1.7 5.8-4.5l.4-15.6c0-1.3-.3-2.3-.9-2.2z" fill="rgba(11,132,158,0.16)" stroke="#0b849e" stroke-width="1.85" stroke-linejoin="round"/>' .
				'<path class="omid-lung-right" d="M27.5 16.5c4.5.8 9.5 6.4 10.5 14.5.6 4.6-1.5 7.8-5.2 7.8-2.8 0-5.3-1.7-5.8-4.5l-.4-15.6c0-1.3.3-2.3.9-2.2z" fill="rgba(20,93,160,0.14)" stroke="#145da0" stroke-width="1.85" stroke-linejoin="round"/>' .
				'<path d="M22.2 12h3.6M22.2 15h3.6" stroke="#0b849e" stroke-width="1.4" stroke-linecap="round"/>' .
			'</g>',

		'heart' =>
			'<g class="omid-organ-part omid-organ-heart-wrap">' .
				'<path d="M24 39.5S9.5 30.8 9.5 19.6C9.5 14.2 13.7 10 18.8 10c2.6 0 4.7 1.3 5.2 3.1.5-1.8 2.6-3.1 5.2-3.1 5.1 0 9.3 4.2 9.3 9.6 0 11.2-14.5 19.9-14.5 19.9z" fill="rgba(212,43,74,0.14)" stroke="#d42b4a" stroke-width="1.9" stroke-linejoin="round"/>' .
				'<path class="omid-heart-ecg" d="M12.5 23.5h5.2l2.2-5.2 3.2 9.8 2.6-6.2 1.8 1.6h8" fill="none" stroke="#d42b4a" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' .
			'</g>',

		'stomach' =>
			'<g class="omid-organ-part omid-organ-stomach-wrap">' .
				'<path d="M22 9v5.5c0 2.5-1.8 4.2-4.6 4.6-4.8.7-8.4 4.8-8.4 10 0 6 4.7 10.4 11 10.4 6.6 0 12.2-3.2 14.8-8.7 1.8-3.8 1.7-8.8-.3-12.1-1.6-2.7-4.8-4.2-7.8-3.4-1.6.4-2.7 1.8-2.7 3.4" fill="rgba(11,132,158,0.14)" stroke="#0b849e" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' .
				'<path class="omid-organ-pulse-line" d="M16 28.5c2.2 2.4 6.5 2.8 9.8.6 1.8-1.2 3-3 3.4-5" fill="none" stroke="#c8962e" stroke-width="1.7" stroke-linecap="round"/>' .
				'<path d="M20 39.5c0 1.8 1 3 2.5 3.5" fill="none" stroke="#145da0" stroke-width="1.7" stroke-linecap="round"/>' .
			'</g>',

		'kidney' =>
			'<g class="omid-organ-part omid-organ-kidney-wrap">' .
				'<path d="M19.5 13c-4.5 0-8.5 4.2-8.5 10.5S14.8 34 19.3 34c2.4 0 3.7-1.6 3.7-3.6 0-1.8-1.2-2.8-1.2-4.4 0-1.6 1.2-2.6 1.2-4.4 0-2-1.3-3.6-3.5-3.6z" fill="rgba(11,132,158,0.16)" stroke="#0b849e" stroke-width="1.85" stroke-linejoin="round"/>' .
				'<path d="M28.5 13c4.5 0 8.5 4.2 8.5 10.5S33.2 34 28.7 34c-2.4 0-3.7-1.6-3.7-3.6 0-1.8 1.2-2.8 1.2-4.4 0-1.6-1.2-2.6-1.2-4.4 0-2 1.3-3.6 3.5-3.6z" fill="rgba(20,93,160,0.14)" stroke="#145da0" stroke-width="1.85" stroke-linejoin="round"/>' .
				'<path d="M21.5 24c1.2 1.6 1.6 6.5 1.6 14M26.5 24c-1.2 1.6-1.6 6.5-1.6 14" fill="none" stroke="#c8962e" stroke-width="1.6" stroke-linecap="round"/>' .
			'</g>',

		'womb' =>
			'<g class="omid-organ-part omid-organ-womb-wrap">' .
				'<path d="M24 14c-4.2 0-7.5 3.1-7.5 7.4 0 5.1 4.2 9.2 7.5 12.6 3.3-3.4 7.5-7.5 7.5-12.6 0-4.3-3.3-7.4-7.5-7.4z" fill="rgba(200,150,46,0.16)" stroke="#c8962e" stroke-width="1.85" stroke-linejoin="round"/>' .
				'<path d="M16.5 18.5c-4.5-1.8-8.2-.2-9 3M31.5 18.5c4.5-1.8 8.2-.2 9 3" fill="none" stroke="#0b849e" stroke-width="1.8" stroke-linecap="round"/>' .
				'<circle class="omid-organ-spark omid-spark-1" cx="24" cy="22.5" r="2.6" fill="#0b849e"/>' .
				'<path d="M24 34v5.5" stroke="#145da0" stroke-width="1.8" stroke-linecap="round"/>' .
			'</g>',

		'bone' =>
			'<g class="omid-organ-part omid-organ-bone-wrap">' .
				'<path d="M15.5 11.5a3.5 3.5 0 0 1 6.2 1.5l10.8 10.8a3.5 3.5 0 1 1 2 6.2 3.5 3.5 0 1 1-6.2-2L17.5 17.2a3.5 3.5 0 1 1-2-5.7z" fill="rgba(11,132,158,0.14)" stroke="#0b849e" stroke-width="1.85" stroke-linejoin="round"/>' .
				'<circle class="omid-organ-spark omid-spark-2" cx="24" cy="24" r="3" fill="none" stroke="#c8962e" stroke-width="1.7"/>' .
			'</g>',

		'scan' =>
			'<g class="omid-organ-part omid-organ-scan-wrap">' .
				'<rect x="11" y="11" width="26" height="26" rx="7" fill="rgba(11,132,158,0.10)" stroke="#0b849e" stroke-width="1.8"/>' .
				'<circle cx="24" cy="24" r="7.5" fill="rgba(20,93,160,0.12)" stroke="#145da0" stroke-width="1.7"/>' .
				'<line class="omid-scan-beam" x1="12" y1="24" x2="36" y2="24" stroke="#c8962e" stroke-width="2" stroke-linecap="round"/>' .
			'</g>',

		'dna' =>
			'<g class="omid-organ-part omid-organ-dna-wrap">' .
				'<path d="M16 10c0 7 16 7 16 14s-16 7-16 14" fill="none" stroke="#0b849e" stroke-width="2" stroke-linecap="round"/>' .
				'<path d="M32 10c0 7-16 7-16 14s16 7 16 14" fill="none" stroke="#145da0" stroke-width="2" stroke-linecap="round"/>' .
				'<line x1="18.5" y1="14" x2="29.5" y2="14" stroke="#c8962e" stroke-width="1.6" stroke-linecap="round"/>' .
				'<line x1="20" y1="24" x2="28" y2="24" stroke="#c8962e" stroke-width="1.6" stroke-linecap="round"/>' .
				'<line x1="18.5" y1="34" x2="29.5" y2="34" stroke="#c8962e" stroke-width="1.6" stroke-linecap="round"/>' .
			'</g>',
	);

	$body = isset( $svgs[ $key ] ) ? $svgs[ $key ] : $svgs['heart'];
	$cls  = trim( 'omid-organ-svg omid-organ--' . $key . ' ' . $extra_class );

	return sprintf(
		'<svg class="%s" width="%d" height="%d" viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false">%s</svg>',
		esc_attr( $cls ),
		$s,
		$s,
		$body
	);
}
