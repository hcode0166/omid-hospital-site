<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Authentic Hospital Media Helpers (v4.0).
 * Uses real local/uploaded photography when available; returns empty string otherwise
 * so templates render refined clinical cards/monograms instead of cartoon illustrations.
 */
function omid_resolve_local_media_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	$url = preg_replace( '#^/omid(?=/wp-content/)#', '', $url );
	if ( preg_match( '#/wp-content/uploads/(.+)$#', $url, $m ) ) {
		$disk = WP_CONTENT_DIR . '/uploads/' . $m[1];
		if ( ! file_exists( $disk ) ) {
			return '';
		}
	}
	return $url;
}

function omid_get_logo_url() {
	$settings = omid_get_settings();
	if ( ! empty( $settings['custom_logo_url'] ) && false === stripos( $settings['custom_logo_url'], 'omid.hospital' ) && false === stripos( $settings['custom_logo_url'], 'logo-placeholder' ) ) {
		$resolved = omid_resolve_local_media_url( $settings['custom_logo_url'] );
		if ( '' !== $resolved ) {
			return $resolved;
		}
	}
	return get_template_directory_uri() . '/assets/img/omid-hospital-logo.svg';
}

function omid_get_favicon_url() {
	return get_template_directory_uri() . '/assets/img/omid-hospital-favicon.svg';
}

function omid_get_showcase_photo( $key, $preferred_upload = '' ) {
	if ( '' !== $preferred_upload ) {
		$resolved = omid_resolve_local_media_url( $preferred_upload );
		if ( '' !== $resolved ) {
			return $resolved;
		}
	}
	$map = array(
		'atrium'   => 'atrium-lobby.jpg',
		'lobby'    => 'atrium-lobby.jpg',
		'royal'    => 'royal-vip.jpg',
		'vip'      => 'royal-vip.jpg',
		'imaging'  => 'imaging-mri.jpg',
		'mri'      => 'imaging-mri.jpg',
		'clinic'   => 'specialist-clinic.jpg',
		'icu'      => 'specialist-clinic.jpg',
		'nicu'     => 'royal-vip.jpg',
	);
	$file = $map[ sanitize_key( (string) $key ) ] ?? 'atrium-lobby.jpg';
	$disk = get_template_directory() . '/assets/img/showcase/' . $file;
	if ( file_exists( $disk ) ) {
		return get_template_directory_uri() . '/assets/img/showcase/' . $file;
	}
	return '';
}

function omid_get_real_hero_photo() {
	$settings = omid_get_settings();
	if ( ! empty( $settings['hero_image_url'] ) && false === stripos( $settings['hero_image_url'], 'omid.hospital' ) ) {
		$resolved = omid_resolve_local_media_url( $settings['hero_image_url'] );
		if ( '' !== $resolved ) {
			return $resolved;
		}
	}
	return omid_get_showcase_photo( 'atrium' );
}

function omid_get_real_post_photo( $post_id, $size = 'medium_large' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		$thumb = get_the_post_thumbnail_url( $post_id, $size );
		if ( $thumb ) {
			return $thumb;
		}
	}
	return '';
}

/**
 * Clean Persian initials for clinical doctor medallion when no real portrait is uploaded.
 * Strips title prefixes like "دکتر" or "پروفسور".
 */
function omid_get_doctor_initials( $name ) {
	$clean = trim( preg_replace( '/^(?:(?:جناب|سرکار|آقای|خانم|دکتر|پروفسور|Dr\.?|Prof\.?)\s+)+/u', '', (string) $name ) );
	$parts = preg_split( '/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY );
	if ( empty( $parts ) ) {
		return 'د';
	}
	$first = mb_substr( $parts[0], 0, 1, 'UTF-8' );
	$last  = isset( $parts[1] ) ? mb_substr( end( $parts ), 0, 1, 'UTF-8' ) : '';
	return trim( $first . ( $last ? ' ' . $last : '' ) );
}
