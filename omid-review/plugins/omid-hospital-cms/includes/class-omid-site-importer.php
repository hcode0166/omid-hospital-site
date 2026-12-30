<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Omid Hospital Site Migration & Content/Media Importer
 * Fetches real data, pages, posts, doctors, departments, and all images from omid.hospital
 * into the new Omid Hospital WordPress CMS via timeout-safe AJAX batches.
 */
class Omid_Site_Importer {

	const OPT_QUEUE     = 'omid_importer_queue_v1';
	const OPT_DISCOVERY = 'omid_importer_discovery_v1';
	const OPT_MEDIA_MAP = 'omid_migrated_media_map_v1';
	const OPT_LOG       = 'omid_importer_log_v1';

	public static function init() {
		add_action( 'wp_ajax_omid_import_discover', array( __CLASS__, 'ajax_discover' ) );
		add_action( 'wp_ajax_omid_import_identity', array( __CLASS__, 'ajax_import_identity' ) );
		add_action( 'wp_ajax_omid_import_batch', array( __CLASS__, 'ajax_import_batch' ) );
		add_action( 'wp_ajax_omid_import_media_batch', array( __CLASS__, 'ajax_import_media_batch' ) );
		add_action( 'wp_ajax_omid_import_audit_clean', array( __CLASS__, 'ajax_audit_clean' ) );
		add_action( 'wp_ajax_omid_import_clear_demo', array( __CLASS__, 'ajax_clear_demo' ) );
		add_action( 'admin_post_omid_import_manual_zip', array( __CLASS__, 'handle_manual_zip_upload' ) );
		add_action( 'admin_post_omid_import_manual_html', array( __CLASS__, 'handle_manual_html_import' ) );
	}

	private static function verify_admin_ajax() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
		}
		check_ajax_referer( 'omid_importer_nonce', 'nonce' );
	}

	private static function normalize_digits( $str ) {
		$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( array_merge( $fa, $ar ), array_merge( $en, $en ), (string) $str );
	}

	private static function fetch_url( $url, $timeout = 25 ) {
		$args = array(
			'timeout'     => $timeout,
			'redirection' => 5,
			'sslverify'   => false,
			'headers'     => array(
				'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
				'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,application/json,*/*;q=0.8',
				'Accept-Language' => 'fa-IR,fa;q=0.9,en-US;q=0.8,en;q=0.7',
			),
		);
		$res = wp_remote_get( $url, $args );
		if ( is_wp_error( $res ) ) {
			return array( 'ok' => false, 'code' => 0, 'error' => $res->get_error_message(), 'body' => '' );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = (string) wp_remote_retrieve_body( $res );
		return array(
			'ok'           => ( $code >= 200 && $code < 300 ),
			'code'         => $code,
			'body'         => $body,
			'content_type' => (string) wp_remote_retrieve_header( $res, 'content-type' ),
			'error'        => ( $code >= 200 && $code < 300 ) ? '' : ( 'HTTP ' . $code ),
		);
	}

	private static function resolve_url( $src, $base_url ) {
		$src = trim( (string) $src );
		if ( '' === $src || 0 === strpos( $src, 'data:' ) || 0 === strpos( $src, 'javascript:' ) || 0 === strpos( $src, '#' ) || 0 === strpos( $src, 'mailto:' ) || 0 === strpos( $src, 'tel:' ) ) {
			return '';
		}
		if ( 0 === strpos( $src, '//' ) ) {
			$scheme = wp_parse_url( $base_url, PHP_URL_SCHEME ) ?: 'https';
			return $scheme . ':' . $src;
		}
		if ( preg_match( '#^https?://#i', $src ) ) {
			return $src;
		}
		$parts  = wp_parse_url( $base_url );
		$scheme = $parts['scheme'] ?? 'https';
		$host   = $parts['host'] ?? '';
		$port   = ! empty( $parts['port'] ) ? ':' . $parts['port'] : '';
		if ( '' === $host ) {
			return '';
		}
		$origin = $scheme . '://' . $host . $port;
		if ( '/' === $src[0] ) {
			return $origin . $src;
		}
		$path = $parts['path'] ?? '/';
		$dir  = rtrim( dirname( $path ), '/\\' );
		return $origin . ( $dir ? $dir : '' ) . '/' . ltrim( $src, './' );
	}

	private static function is_same_host( $url, $base_host ) {
		$h = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$b = strtolower( preg_replace( '#^www\.#i', '', $base_host ) );
		$h = preg_replace( '#^www\.#i', '', $h );
		return ( '' !== $h && $h === $b );
	}

	private static function extract_best_img_src( $img_node, $base_url ) {
		$attrs = array( 'data-large_image', 'data-src', 'data-lazy-src', 'data-original', 'data-full-url', 'src' );
		foreach ( $attrs as $a ) {
			$val = trim( (string) $img_node->getAttribute( $a ) );
			if ( '' !== $val && 0 !== stripos( $val, 'data:image' ) && false === stripos( $val, 'blank.gif' ) && false === stripos( $val, 'placeholder' ) ) {
				$resolved = self::resolve_url( $val, $base_url );
				if ( $resolved ) {
					return $resolved;
				}
			}
		}
		// Fallback: pick highest-resolution URL from srcset / data-srcset
		foreach ( array( 'data-srcset', 'srcset' ) as $sa ) {
			$ss = trim( (string) $img_node->getAttribute( $sa ) );
			if ( '' === $ss ) {
				continue;
			}
			$parts = array_filter( array_map( 'trim', explode( ',', $ss ) ) );
			$best  = '';
			$best_w = 0;
			foreach ( $parts as $p ) {
				$tokens = preg_split( '/\s+/', $p );
				$u      = $tokens[0] ?? '';
				$w      = isset( $tokens[1] ) ? (int) preg_replace( '/[^0-9]/', '', $tokens[1] ) : 1;
				if ( $u && $w >= $best_w ) {
					$best_w = $w;
					$best   = $u;
				}
			}
			if ( $best ) {
				$resolved = self::resolve_url( $best, $base_url );
				if ( $resolved ) {
					return $resolved;
				}
			}
		}
		return '';
	}

	private static function is_image_url( $url ) {
		$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( preg_match( '/\.(jpg|jpeg|png|webp|gif|svg|avif)$/i', $path ) ) {
			return true;
		}
		return false;
	}

	private static function snapshot_file_path() {
		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'omid-migrated';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		return $dir . '/snapshot.json';
	}

	private static function save_snapshot( $data ) {
		$path = self::snapshot_file_path();
		@file_put_contents( $path, wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	private static function load_dom( $html ) {
		if ( ! class_exists( 'DOMDocument' ) || '' === trim( $html ) ) {
			return null;
		}
		libxml_use_internal_errors( true );
		$dom = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		return $dom;
	}

	private static function classify_post_type( $url, $title, $hint_type = '' ) {
		$hay = mb_strtolower( urldecode( $url ) . ' ' . $title, 'UTF-8' );
		$hint = strtolower( $hint_type );

		if ( in_array( $hint, array( 'doctor', 'doctors', 'physician', 'physicians', 'team', 'omid_doctor' ), true ) ) {
			return 'omid_doctor';
		}
		if ( in_array( $hint, array( 'department', 'departments', 'clinic', 'clinics', 'ward', 'omid_department' ), true ) ) {
			return 'omid_department';
		}
		if ( in_array( $hint, array( 'service', 'services', 'paraclinic', 'omid_service' ), true ) ) {
			return 'omid_service';
		}
		if ( in_array( $hint, array( 'accreditation', 'quality', 'omid_accreditation' ), true ) ) {
			return 'omid_accreditation';
		}
		if ( 'post' === $hint ) {
			return 'post';
		}

		// Keyword classification (Persian + English)
		if ( preg_match( '/(doctor|physician|dr-|دکتر|پزشک|متخصص|فوق\s*تخصص)/u', $hay ) ) {
			return 'omid_doctor';
		}
		if ( preg_match( '/(department|clinic|ward|emergency|icu|ccu|nicu|بخش|کلینیک|اورژانس|درمانگاه|جراحی|مراقبت)/u', $hay ) ) {
			return 'omid_department';
		}
		if ( preg_match( '/(accreditation|safety|quality|اعتباربخشی|ایمنی\s*بیمار|بهبود\s*کیفیت|سنجه)/u', $hay ) ) {
			return 'omid_accreditation';
		}
		if ( preg_match( '/(service|lab|mri|ct-scan|imaging|radiology|paraclinic|آزمایشگاه|تصویربرداری|پاراکلینیک|رادیولوژی|سونوگرافی|آندوسکوپی|چکاپ|خدمات)/u', $hay ) ) {
			return 'omid_service';
		}
		if ( preg_match( '/(news|blog|article|اخبار|مقاله|مقالات|اطلاعیه|آموزش\s*به\s*بیمار)/u', $hay ) ) {
			return 'post';
		}
		return 'page';
	}

	/**
	 * Download remote image to wp-content/uploads/omid-migrated/ and register in WP Media Library.
	 */
	public static function sideload_image( $img_url, $title = '', $parent_post_id = 0, $mark_gallery = false ) {
		$img_url = trim( (string) $img_url );
		if ( '' === $img_url || ! preg_match( '#^https?://#i', $img_url ) ) {
			return array( 'ok' => false, 'id' => 0, 'url' => '' );
		}

		$media_map = get_option( self::OPT_MEDIA_MAP, array() );
		if ( ! is_array( $media_map ) ) {
			$media_map = array();
		}
		$hash = md5( $img_url );
		if ( ! empty( $media_map[ $hash ]['id'] ) && get_post( $media_map[ $hash ]['id'] ) ) {
			$existing_id  = (int) $media_map[ $hash ]['id'];
			$existing_url = wp_get_attachment_url( $existing_id );
			if ( $existing_url ) {
				return array( 'ok' => true, 'id' => $existing_id, 'url' => $existing_url, 'cached' => true );
			}
		}

		$res = self::fetch_url( $img_url, 25 );
		if ( ! $res['ok'] || empty( $res['body'] ) ) {
			return array( 'ok' => false, 'id' => 0, 'url' => '' );
		}

		$bytes = $res['body'];
		if ( strlen( $bytes ) < 256 || strlen( $bytes ) > 15 * 1024 * 1024 ) {
			return array( 'ok' => false, 'id' => 0, 'url' => '' );
		}

		// Determine extension from content-type or URL
		$ct  = strtolower( $res['content_type'] );
		$ext = strtolower( pathinfo( (string) wp_parse_url( $img_url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp', 'gif', 'svg' ), true ) ) {
			if ( false !== strpos( $ct, 'jpeg' ) || false !== strpos( $ct, 'jpg' ) ) $ext = 'jpg';
			elseif ( false !== strpos( $ct, 'png' ) ) $ext = 'png';
			elseif ( false !== strpos( $ct, 'webp' ) ) $ext = 'webp';
			elseif ( false !== strpos( $ct, 'gif' ) ) $ext = 'gif';
			elseif ( false !== strpos( $ct, 'svg' ) ) $ext = 'svg';
			else return array( 'ok' => false, 'id' => 0, 'url' => '' );
		}

		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'omid-migrated';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$raw_name  = sanitize_file_name( pathinfo( (string) wp_parse_url( $img_url, PHP_URL_PATH ), PATHINFO_FILENAME ) );
		$raw_name  = substr( $raw_name ?: 'image', 0, 50 );
		$filename  = $raw_name . '-' . substr( $hash, 0, 8 ) . '.' . $ext;
		$full_path = $dir . '/' . $filename;
		$local_url = trailingslashit( $upload['baseurl'] ) . 'omid-migrated/' . $filename;

		if ( false === @file_put_contents( $full_path, $bytes ) ) {
			return array( 'ok' => false, 'id' => 0, 'url' => '' );
		}

		$mime_map = array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
			'gif'  => 'image/gif',
			'svg'  => 'image/svg+xml',
		);

		$attach_id = wp_insert_attachment(
			array(
				'guid'           => $local_url,
				'post_mime_type' => $mime_map[ $ext ] ?? 'image/jpeg',
				'post_title'     => $title ? sanitize_text_field( $title ) : $raw_name,
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$full_path,
			$parent_post_id
		);

		if ( is_wp_error( $attach_id ) || ! $attach_id ) {
			return array( 'ok' => true, 'id' => 0, 'url' => $local_url );
		}

		if ( 'svg' !== $ext ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_generate_attachment_metadata( $attach_id, $full_path );
			if ( ! is_wp_error( $meta ) && is_array( $meta ) ) {
				wp_update_attachment_metadata( $attach_id, $meta );
			}
		}

		update_post_meta( $attach_id, '_omid_source_image_url', $img_url );
		if ( $mark_gallery ) {
			update_post_meta( $attach_id, '_omid_migrated_gallery', '1' );
		}

		$media_map[ $hash ] = array(
			'id'  => (int) $attach_id,
			'url' => $local_url,
		);
		update_option( self::OPT_MEDIA_MAP, $media_map, false );

		return array( 'ok' => true, 'id' => (int) $attach_id, 'url' => $local_url, 'cached' => false );
	}

	/**
	 * STEP 1: Discover omid.hospital structure, identity, REST API, sitemaps, links, and images.
	 */
	public static function ajax_discover() {
		self::verify_admin_ajax();
		@set_time_limit( 120 );

		$input_url = isset( $_POST['source_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['source_url'] ) ) ) : 'https://omid.hospital';
		if ( '' === $input_url ) {
			$input_url = 'https://omid.hospital';
		}
		if ( ! preg_match( '#^https?://#i', $input_url ) ) {
			$input_url = 'https://' . $input_url;
		}
		$base_url = rtrim( $input_url, '/' );

		// Try fetching homepage (with fallback to www / http)
		$candidates = array( $base_url );
		$host_only  = wp_parse_url( $base_url, PHP_URL_HOST );
		if ( $host_only && 0 !== strpos( $host_only, 'www.' ) ) {
			$candidates[] = 'https://www.' . $host_only;
		}
		$candidates[] = preg_replace( '#^https://#i', 'http://', $base_url );

		$home_res = array( 'ok' => false, 'error' => 'Not fetched' );
		foreach ( array_unique( $candidates ) as $cand ) {
			$try = self::fetch_url( $cand, 25 );
			if ( $try['ok'] && strlen( $try['body'] ) > 200 ) {
				$home_res = $try;
				$base_url = rtrim( $cand, '/' );
				break;
			}
			$home_res = $try;
		}

		if ( ! $home_res['ok'] ) {
			wp_send_json_error( array(
				'message' => 'امکان اتصال به ' . $base_url . ' از سرور میسر نشد (' . $home_res['error'] . '). مطمئن شوید سایت مبدا آنلاین است.',
			) );
		}

		$base_host = wp_parse_url( $base_url, PHP_URL_HOST );
		$html      = $home_res['body'];
		$dom       = self::load_dom( $html );

		$identity = array(
			'source_url'   => $base_url,
			'title'        => '',
			'description'  => '',
			'logo_url'     => '',
			'hero_image'   => '',
			'phones'       => array(),
			'emails'       => array(),
			'address'      => '',
			'socials'      => array(),
			'headings'     => array(),
		);

		$discovered_images = array();
		$internal_links    = array();

		if ( $dom ) {
			$xpath = new DOMXPath( $dom );

			$title_node = $xpath->query( '//title' )->item( 0 );
			if ( $title_node ) {
				$identity['title'] = trim( preg_replace( '/\s+/', ' ', $title_node->textContent ) );
			}

			$meta_desc = $xpath->query( '//meta[@name="description"]/@content | //meta[@property="og:description"]/@content' )->item( 0 );
			if ( $meta_desc ) {
				$identity['description'] = trim( $meta_desc->nodeValue );
			}

			$og_img = $xpath->query( '//meta[@property="og:image"]/@content' )->item( 0 );
			if ( $og_img ) {
				$u = self::resolve_url( $og_img->nodeValue, $base_url );
				if ( $u ) {
					$identity['hero_image'] = $u;
					$discovered_images[ $u ] = 'OG Hero Image';
				}
			}

			// Extract headings for context
			foreach ( $xpath->query( '//h1 | //h2' ) as $h ) {
				$t = trim( preg_replace( '/\s+/', ' ', $h->textContent ) );
				if ( mb_strlen( $t, 'UTF-8' ) >= 3 && mb_strlen( $t, 'UTF-8' ) <= 160 ) {
					$identity['headings'][] = $t;
				}
			}
			$identity['headings'] = array_values( array_slice( array_unique( $identity['headings'] ), 0, 25 ) );

			// Extract images & detect logo (lazy-load + srcset + Elementor aware)
			foreach ( $xpath->query( '//img' ) as $img ) {
				$u = self::extract_best_img_src( $img, $base_url );
				if ( ! $u ) {
					continue;
				}
				$alt = trim( (string) $img->getAttribute( 'alt' ) );
				$cls = strtolower( $img->getAttribute( 'class' ) . ' ' . $img->getAttribute( 'id' ) . ' ' . $u );
				if ( '' === $identity['logo_url'] && ( false !== strpos( $cls, 'logo' ) || false !== strpos( mb_strtolower( $alt, 'UTF-8' ), 'لوگو' ) || false !== strpos( mb_strtolower( $alt, 'UTF-8' ), 'امید' ) ) ) {
					$identity['logo_url'] = $u;
				}
				if ( '' === $identity['hero_image'] && false === strpos( $cls, 'logo' ) && false === strpos( $cls, 'icon' ) && false === strpos( $cls, 'flag' ) ) {
					$identity['hero_image'] = $u;
				}
				$discovered_images[ $u ] = $alt ?: 'تصویر بیمارستان امید';
			}

			// Extract <picture><source srcset="..."> and data-bg / Elementor background JSON URLs
			foreach ( $xpath->query( '//source[@srcset] | //*[@data-bg] | //*[@data-background-image]' ) as $sn ) {
				$raw_u = $sn->getAttribute( 'data-bg' ) ?: $sn->getAttribute( 'data-background-image' );
				if ( '' === $raw_u ) {
					$ss_parts = explode( ',', (string) $sn->getAttribute( 'srcset' ) );
					$last_p   = trim( (string) end( $ss_parts ) );
					$raw_u    = strtok( $last_p, ' ' );
				}
				$u = self::resolve_url( $raw_u, $base_url );
				if ( $u && self::is_image_url( $u ) ) {
					$discovered_images[ $u ] = 'تصویر بیمارستان امید';
				}
			}

			// Extract inline background-image & Elementor escaped image URLs
			if ( preg_match_all( '/background-image\s*:\s*url\((["\']?)(.*?)\1\)/i', $html, $bg_m ) ) {
				foreach ( $bg_m[2] as $bg_src ) {
					$u = self::resolve_url( $bg_src, $base_url );
					if ( $u && self::is_image_url( $u ) ) {
						$discovered_images[ $u ] = 'تصویر بنر بیمارستان';
					}
				}
			}
			if ( preg_match_all( '#https?:\\?/\\?/[^"\'\s<>\\\\]+\.(?:jpg|jpeg|png|webp)#i', $html, $raw_m ) ) {
				foreach ( array_slice( array_unique( $raw_m[0] ), 0, 180 ) as $ru ) {
					$clean_ru = str_replace( '\\/', '/', $ru );
					if ( self::is_same_host( $clean_ru, $base_host ) && ! isset( $discovered_images[ $clean_ru ] ) ) {
						$discovered_images[ $clean_ru ] = 'تصویر سایت اصلی بیمارستان امید';
					}
				}
			}

			// Extract links
			foreach ( $xpath->query( '//a[@href]' ) as $a ) {
				$href = trim( $a->getAttribute( 'href' ) );
				$text = trim( preg_replace( '/\s+/', ' ', $a->textContent ) );
				if ( 0 === stripos( $href, 'tel:' ) ) {
					$identity['phones'][] = self::normalize_digits( str_ireplace( 'tel:', '', $href ) );
					continue;
				}
				if ( 0 === stripos( $href, 'mailto:' ) ) {
					$identity['emails'][] = trim( str_ireplace( 'mailto:', '', $href ) );
					continue;
				}
				$full = self::resolve_url( $href, $base_url );
				if ( ! $full ) {
					continue;
				}
				if ( preg_match( '#(instagram\.com|t\.me|telegram\.me|wa\.me|whatsapp\.com|aparat\.com|linkedin\.com)#i', $full ) ) {
					$identity['socials'][] = $full;
					continue;
				}
				if ( self::is_same_host( $full, $base_host ) ) {
					$clean_u = strtok( $full, '#' );
					if ( preg_match( '/\.(pdf|zip|rar|doc|docx|xls|xlsx|jpg|jpeg|png|webp|svg|css|js|xml)$/i', (string) wp_parse_url( $clean_u, PHP_URL_PATH ) ) ) {
						continue;
					}
					if ( false !== stripos( $clean_u, 'wp-login' ) || false !== stripos( $clean_u, 'wp-admin' ) || false !== stripos( $clean_u, '/feed' ) || rtrim( $clean_u, '/' ) === $base_url ) {
						continue;
					}
					if ( ! isset( $internal_links[ $clean_u ] ) ) {
						$internal_links[ $clean_u ] = $text;
					}
				}
			}

			// Extract text phones / emails / address hints from body text
			$plain_text = self::normalize_digits( preg_replace( '/\s+/', ' ', $dom->textContent ) );
			if ( preg_match_all( '/(?:\+98|0098|0)\s*[-.\s]?\d{2,3}\s*[-.\s]?\d{3,4}\s*[-.\s]?\d{3,4}/', $plain_text, $pm ) ) {
				foreach ( $pm[0] as $pnum ) {
					$identity['phones'][] = trim( preg_replace( '/\s+/', '-', $pnum ) );
				}
			}
			if ( preg_match_all( '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $plain_text, $em ) ) {
				foreach ( $em[0] as $mail ) {
					$identity['emails'][] = strtolower( $mail );
				}
			}
			if ( preg_match( '/(?:آدرس|نشانی)\s*[:：]?\s*([^|•\n]{15,180})/u', $plain_text, $am ) ) {
				$identity['address'] = trim( $am[1] );
			}
		}

		$identity['phones']  = array_values( array_slice( array_unique( array_filter( $identity['phones'] ) ), 0, 8 ) );
		$identity['emails']  = array_values( array_slice( array_unique( array_filter( $identity['emails'] ) ), 0, 5 ) );
		$identity['socials'] = array_values( array_slice( array_unique( array_filter( $identity['socials'] ) ), 0, 8 ) );

		// STEP B: Check WordPress REST API on source site
		$queue        = array();
		$platform     = 'HTML / General CMS';
		$wp_media_all = array();
		$types_res    = self::fetch_url( $base_url . '/wp-json/wp/v2/types', 15 );

		if ( $types_res['ok'] ) {
			$types_json = json_decode( $types_res['body'], true );
			if ( is_array( $types_json ) && ( isset( $types_json['post'] ) || isset( $types_json['page'] ) ) ) {
				$platform = 'WordPress (REST API Detected)';
				$skip_types = array( 'attachment', 'nav_menu_item', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_font_family', 'wp_font_face', 'wp_global_styles', 'elementor_library' );

				foreach ( $types_json as $slug => $tinfo ) {
					if ( in_array( $slug, $skip_types, true ) || empty( $tinfo['rest_base'] ) ) {
						continue;
					}
					$ep  = $base_url . '/wp-json/wp/v2/' . rawurlencode( $tinfo['rest_base'] ) . '?per_page=100&_embed=1';
					$res = self::fetch_url( $ep, 20 );
					if ( ! $res['ok'] ) {
						continue;
					}
					$items = json_decode( $res['body'], true );
					if ( ! is_array( $items ) ) {
						continue;
					}
					foreach ( $items as $it ) {
						if ( empty( $it['link'] ) ) {
							continue;
						}
						$u     = $it['link'];
						$title = wp_strip_all_tags( $it['title']['rendered'] ?? '' );
						$feat  = $it['_embedded']['wp:featuredmedia'][0]['source_url'] ?? '';
						if ( $feat ) {
							$discovered_images[ $feat ] = $title;
						}
						$queue[ $u ] = array(
							'mode'        => 'wp_rest',
							'url'         => $u,
							'title'       => $title,
							'excerpt'     => wp_strip_all_tags( $it['excerpt']['rendered'] ?? '' ),
							'content'     => $it['content']['rendered'] ?? '',
							'featured'    => $feat,
							'source_type' => $slug,
							'target_type' => self::classify_post_type( $u, $title, $slug ),
							'date'        => $it['date'] ?? '',
						);
					}
				}

				// Also collect ALL WP Media Library items (paginated up to 500 images)
				for ( $mpage = 1; $mpage <= 5; $mpage++ ) {
					$m_res = self::fetch_url( $base_url . '/wp-json/wp/v2/media?per_page=100&page=' . $mpage, 20 );
					if ( ! $m_res['ok'] ) {
						break;
					}
					$m_items = json_decode( $m_res['body'], true );
					if ( ! is_array( $m_items ) || empty( $m_items ) ) {
						break;
					}
					foreach ( $m_items as $mi ) {
						if ( ! empty( $mi['source_url'] ) && 0 === strpos( (string) ( $mi['mime_type'] ?? '' ), 'image/' ) ) {
							$m_title = wp_strip_all_tags( $mi['title']['rendered'] ?? 'تصویر بیمارستان امید' );
							$wp_media_all[ $mi['source_url'] ]      = $m_title;
							$discovered_images[ $mi['source_url'] ] = $m_title;
						}
					}
					if ( count( $m_items ) < 100 ) {
						break;
					}
				}
			}
		}

		// STEP C: Sitemap discovery (complements or replaces WP REST)
		$sitemap_urls = array( $base_url . '/sitemap_index.xml', $base_url . '/sitemap.xml', $base_url . '/wp-sitemap.xml' );
		$found_locs   = array();

		foreach ( $sitemap_urls as $sm_u ) {
			$sm_res = self::fetch_url( $sm_u, 15 );
			if ( ! $sm_res['ok'] || false === stripos( $sm_res['body'], '<loc>' ) ) {
				continue;
			}
			if ( preg_match_all( '#<loc>\s*(https?://[^<\s]+)\s*</loc>#i', $sm_res['body'], $lm ) ) {
				foreach ( $lm[1] as $loc ) {
					if ( preg_match( '/\.xml$/i', $loc ) ) {
						// Child sitemap (limit to 6 child sitemaps)
						if ( count( $found_locs ) < 150 ) {
							$c_res = self::fetch_url( $loc, 12 );
							if ( $c_res['ok'] && preg_match_all( '#<loc>\s*(https?://[^<\s]+)\s*</loc>#i', $c_res['body'], $clm ) ) {
								foreach ( $clm[1] as $cloc ) {
									$found_locs[] = $cloc;
								}
							}
						}
					} else {
						$found_locs[] = $loc;
					}
				}
			}
			if ( ! empty( $found_locs ) ) {
				break;
			}
		}

		foreach ( array_slice( array_unique( $found_locs ), 0, 120 ) as $loc ) {
			if ( ! self::is_same_host( $loc, $base_host ) || rtrim( $loc, '/' ) === $base_url ) {
				continue;
			}
			if ( preg_match( '/\.(jpg|jpeg|png|webp|gif|svg|pdf|xml)$/i', (string) wp_parse_url( $loc, PHP_URL_PATH ) ) ) {
				continue;
			}
			if ( ! isset( $queue[ $loc ] ) ) {
				$lbl = $internal_links[ $loc ] ?? urldecode( basename( rtrim( (string) wp_parse_url( $loc, PHP_URL_PATH ), '/' ) ) );
				$queue[ $loc ] = array(
					'mode'        => 'html',
					'url'         => $loc,
					'title'       => $lbl,
					'source_type' => 'sitemap',
					'target_type' => self::classify_post_type( $loc, $lbl, '' ),
				);
			}
		}

		// Extract best URL from srcset & lazy attributes + crawl 2nd-level directory pages (doctors/departments/news)
		$dir_candidates = array();
		foreach ( $internal_links as $lu => $lt ) {
			$lh = mb_strtolower( urldecode( $lu ) . ' ' . $lt, 'UTF-8' );
			if ( preg_match( '/(doctor|physician|team|department|clinic|service|news|blog|gallery|پزشک|دکتر|بخش|کلینیک|خدمات|اخبار|گالری)/u', $lh ) ) {
				$dir_candidates[] = $lu;
			}
		}
		foreach ( array_slice( array_unique( $dir_candidates ), 0, 12 ) as $dir_u ) {
			$sub_res = self::fetch_url( $dir_u, 15 );
			if ( ! $sub_res['ok'] || empty( $sub_res['body'] ) ) {
				continue;
			}
			$sub_dom = self::load_dom( $sub_res['body'] );
			if ( ! $sub_dom ) {
				continue;
			}
			$sub_x = new DOMXPath( $sub_dom );
			foreach ( $sub_x->query( '//a[@href]' ) as $sa ) {
				$su = self::resolve_url( $sa->getAttribute( 'href' ), $dir_u );
				if ( $su && self::is_same_host( $su, $base_host ) ) {
					$sc = strtok( $su, '#' );
					if ( ! preg_match( '/\.(jpg|jpeg|png|webp|gif|svg|css|js|xml)$/i', (string) wp_parse_url( $sc, PHP_URL_PATH ) ) && rtrim( $sc, '/' ) !== $base_url ) {
						if ( ! isset( $internal_links[ $sc ] ) ) {
							$internal_links[ $sc ] = trim( preg_replace( '/\s+/', ' ', $sa->textContent ) );
						}
					}
				}
			}
			foreach ( $sub_x->query( '//img' ) as $si ) {
				$surl = self::extract_best_img_src( $si, $dir_u );
				if ( $surl ) {
					$discovered_images[ $surl ] = trim( (string) $si->getAttribute( 'alt' ) ) ?: 'تصویر بیمارستان امید';
				}
			}
		}

		// Add homepage + 2nd-level internal links that weren't in REST or sitemap
		foreach ( array_slice( $internal_links, 0, 220, true ) as $link_u => $link_txt ) {
			if ( ! isset( $queue[ $link_u ] ) ) {
				$queue[ $link_u ] = array(
					'mode'        => 'html',
					'url'         => $link_u,
					'title'       => $link_txt ?: urldecode( basename( rtrim( (string) wp_parse_url( $link_u, PHP_URL_PATH ), '/' ) ) ),
					'source_type' => 'nav_link',
					'target_type' => self::classify_post_type( $link_u, $link_txt, '' ),
				);
			}
		}

		$queue_list = array_values( array_slice( $queue, 0, 250 ) );
		$media_list = array();
		foreach ( array_slice( $discovered_images, 0, 450, true ) as $img_u => $img_alt ) {
			$media_list[] = array( 'url' => $img_u, 'title' => $img_alt );
		}

		$counts = array(
			'omid_department'    => 0,
			'omid_doctor'        => 0,
			'omid_service'       => 0,
			'omid_accreditation' => 0,
			'post'               => 0,
			'page'               => 0,
		);
		foreach ( $queue_list as $q ) {
			if ( isset( $counts[ $q['target_type'] ] ) ) {
				$counts[ $q['target_type'] ]++;
			}
		}

		$discovery = array(
			'scanned_at'  => current_time( 'Y-m-d H:i:s' ),
			'platform'    => $platform,
			'identity'    => $identity,
			'counts'      => $counts,
			'total_pages' => count( $queue_list ),
			'total_media' => count( $media_list ),
			'media_list'  => $media_list,
		);

		update_option( self::OPT_DISCOVERY, $discovery, false );
		update_option( self::OPT_QUEUE, $queue_list, false );

		// Save readable snapshot JSON for inspection & exact theme customization
		self::save_snapshot( array(
			'discovery'    => $discovery,
			'sample_items' => array_map( function ( $it ) {
				return array(
					'url'         => $it['url'],
					'title'       => $it['title'],
					'mode'        => $it['mode'],
					'target_type' => $it['target_type'],
				);
			}, $queue_list ),
		) );

		wp_send_json_success( array(
			'platform'    => $platform,
			'identity'    => $identity,
			'counts'      => $counts,
			'total_pages' => count( $queue_list ),
			'total_media' => count( $media_list ),
			'preview'     => array_slice( $queue_list, 0, 20 ),
		) );
	}

	/**
	 * STEP 2: Apply discovered hospital identity, phones, address, and download official logo & hero image.
	 */
	public static function ajax_import_identity() {
		self::verify_admin_ajax();
		$discovery = get_option( self::OPT_DISCOVERY, array() );
		if ( empty( $discovery['identity'] ) ) {
			wp_send_json_error( array( 'message' => 'ابتدا مرحله اسکن سایت omid.hospital را اجرا کنید.' ) );
		}

		$id       = $discovery['identity'];
		$settings = Omid_Hospital_CMS::get_hospital_settings();

		if ( ! empty( $id['title'] ) ) {
			$settings['hospital_name'] = sanitize_text_field( $id['title'] );
			update_option( 'blogname', $settings['hospital_name'] );
		}
		if ( ! empty( $id['description'] ) ) {
			$settings['tagline'] = sanitize_text_field( $id['description'] );
			update_option( 'blogdescription', $settings['tagline'] );
		}
		if ( ! empty( $id['phones'][0] ) ) {
			$settings['appointment_phone'] = sanitize_text_field( $id['phones'][0] );
			$settings['emergency_phone']   = sanitize_text_field( $id['phones'][0] );
		}
		if ( ! empty( $id['phones'][1] ) ) {
			$settings['emergency_phone'] = sanitize_text_field( $id['phones'][1] );
		}
		if ( ! empty( $id['emails'][0] ) ) {
			$settings['email'] = sanitize_email( $id['emails'][0] );
		}
		if ( ! empty( $id['address'] ) ) {
			$settings['address'] = sanitize_text_field( $id['address'] );
		}

		$logo_local = '';
		if ( ! empty( $id['logo_url'] ) ) {
			$dl = self::sideload_image( $id['logo_url'], 'لوگوی رسمی ' . $settings['hospital_name'], 0, false );
			if ( $dl['ok'] && ! empty( $dl['url'] ) ) {
				$logo_local                  = $dl['url'];
				$settings['custom_logo_url'] = $dl['url'];
			}
		}

		$hero_local = '';
		if ( ! empty( $id['hero_image'] ) ) {
			$dl = self::sideload_image( $id['hero_image'], 'تصویر اصلی ' . $settings['hospital_name'], 0, true );
			if ( $dl['ok'] && ! empty( $dl['url'] ) ) {
				$hero_local                 = $dl['url'];
				$settings['hero_image_url'] = $dl['url'];
			}
		}

		$settings['source_site_url'] = $id['source_url'];
		update_option( 'omid_hospital_settings_json', wp_json_encode( $settings, JSON_UNESCAPED_UNICODE ) );

		wp_send_json_success( array(
			'message'    => 'هویت، اطلاعات تماس و لوگو/بنر رسمی از omid.hospital با موفقیت وارد و فعال شد.',
			'logo_url'   => $logo_local,
			'hero_url'   => $hero_local,
			'settings'   => $settings,
		) );
	}

	/**
	 * Extract clean content & images from an HTML page.
	 */
	private static function parse_html_page( $html, $page_url ) {
		$dom = self::load_dom( $html );
		if ( ! $dom ) {
			return array( 'title' => '', 'content' => '', 'excerpt' => '', 'images' => array() );
		}
		$xpath = new DOMXPath( $dom );

		$title = '';
		$h1    = $xpath->query( '//h1' )->item( 0 );
		if ( $h1 ) {
			$title = trim( preg_replace( '/\s+/', ' ', $h1->textContent ) );
		}
		if ( '' === $title ) {
			$tn = $xpath->query( '//title' )->item( 0 );
			if ( $tn ) {
				$title = trim( preg_replace( '/\s+/', ' ', $tn->textContent ) );
			}
		}

		// Remove noisy nodes
		foreach ( $xpath->query( '//script | //style | //noscript | //iframe | //svg | //header | //footer | //nav | //aside | //form' ) as $rm ) {
			if ( $rm->parentNode ) {
				$rm->parentNode->removeChild( $rm );
			}
		}

		// Pick best main container
		$container = null;
		$queries   = array(
			'//main',
			'//article',
			'//*[contains(@class,"entry-content")]',
			'//*[contains(@class,"post-content")]',
			'//*[contains(@class,"page-content")]',
			'//*[@id="content"]',
			'//body',
		);
		foreach ( $queries as $q ) {
			$node = $xpath->query( $q )->item( 0 );
			if ( $node && mb_strlen( trim( $node->textContent ), 'UTF-8' ) > 60 ) {
				$container = $node;
				break;
			}
		}
		if ( ! $container ) {
			return array( 'title' => $title, 'content' => '', 'excerpt' => '', 'images' => array() );
		}

		$images = array();
		foreach ( $xpath->query( './/img', $container ) as $img ) {
			$u = self::extract_best_img_src( $img, $page_url );
			if ( $u ) {
				$images[] = $u;
				$img->setAttribute( 'src', $u );
			}
		}

		$inner_html = '';
		foreach ( $container->childNodes as $child ) {
			$inner_html .= $dom->saveHTML( $child );
		}
		$clean_html = wp_kses_post( $inner_html );
		$plain      = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $clean_html ) ) );
		$excerpt    = mb_substr( $plain, 0, 220, 'UTF-8' );

		return array(
			'title'   => $title,
			'content' => $clean_html,
			'excerpt' => $excerpt,
			'images'  => array_values( array_unique( $images ) ),
		);
	}

	/**
	 * STEP 3: Import pages/posts/doctors/departments + download their images in small AJAX batches.
	 */
	public static function ajax_import_batch() {
		self::verify_admin_ajax();
		@set_time_limit( 120 );

		$queue  = get_option( self::OPT_QUEUE, array() );
		$offset = max( 0, absint( $_POST['offset'] ?? 0 ) );
		$limit  = max( 1, min( 6, absint( $_POST['limit'] ?? 4 ) ) );

		if ( ! is_array( $queue ) || empty( $queue ) ) {
			wp_send_json_error( array( 'message' => 'صف مهاجرت خالی است. ابتدا دکمه اسکن را بزنید.' ) );
		}

		$slice    = array_slice( $queue, $offset, $limit );
		$imported = 0;
		$skipped  = 0;
		$imgs_dl  = 0;
		$details  = array();

		foreach ( $slice as $item ) {
			$url         = $item['url'];
			$target_type = $item['target_type'] ?? 'page';
			$title       = $item['title'] ?? '';
			$content     = '';
			$excerpt     = '';
			$img_urls    = array();

			// Check if already imported by source URL
			$existing = get_posts( array(
				'post_type'      => array( 'omid_department', 'omid_doctor', 'omid_service', 'omid_accreditation', 'post', 'page' ),
				'meta_key'       => '_omid_source_url',
				'meta_value'     => $url,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post_status'    => 'any',
			) );
			if ( ! empty( $existing ) ) {
				$skipped++;
				$details[] = 'تکراری (رد شد): ' . ( $title ?: $url );
				continue;
			}

			if ( 'wp_rest' === ( $item['mode'] ?? '' ) ) {
				$content = wp_kses_post( $item['content'] ?? '' );
				$excerpt = sanitize_text_field( $item['excerpt'] ?? '' );
				if ( ! empty( $item['featured'] ) ) {
					$img_urls[] = $item['featured'];
				}
				if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $im ) ) {
					foreach ( $im[1] as $iu ) {
						$r = self::resolve_url( $iu, $url );
						if ( $r ) $img_urls[] = $r;
					}
				}
			} else {
				$res = self::fetch_url( $url, 20 );
				if ( ! $res['ok'] || empty( $res['body'] ) ) {
					$skipped++;
					$details[] = 'خطای دسترسی: ' . $url;
					continue;
				}
				$parsed = self::parse_html_page( $res['body'], $url );
				if ( '' !== $parsed['title'] ) {
					$title = $parsed['title'];
				}
				$content  = $parsed['content'];
				$excerpt  = $parsed['excerpt'];
				$img_urls = $parsed['images'];
			}

			$title = trim( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $title || mb_strlen( wp_strip_all_tags( $content ), 'UTF-8' ) < 25 ) {
				$skipped++;
				$details[] = 'محتوای ناکافی: ' . ( $title ?: $url );
				continue;
			}

			// Re-classify with full title
			$target_type = self::classify_post_type( $url, $title, $item['source_type'] ?? '' );

			$post_id = wp_insert_post( array(
				'post_type'    => $target_type,
				'post_title'   => $title,
				'post_content' => $content,
				'post_excerpt' => $excerpt ?: mb_substr( wp_strip_all_tags( $content ), 0, 200, 'UTF-8' ),
				'post_status'  => 'publish',
			) );

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				$skipped++;
				continue;
			}

			update_post_meta( $post_id, '_omid_source_url', $url );
			update_post_meta( $post_id, '_omid_migrated_item', '1' );

			// Download images & rewrite content URLs locally (100% independent of omid.hospital)
			$featured_id  = 0;
			$updated_html = $content;
			foreach ( array_slice( array_unique( $img_urls ), 0, 24 ) as $iu ) {
				$dl = self::sideload_image( $iu, $title, $post_id, true );
				if ( $dl['ok'] && ! empty( $dl['url'] ) ) {
					$imgs_dl++;
					if ( ! $featured_id && ! empty( $dl['id'] ) ) {
						$featured_id = (int) $dl['id'];
					}
					$updated_html = str_replace( $iu, $dl['url'], $updated_html );
				}
			}

			// Strip external srcset / lazy attributes & rewrite remaining omid.hospital links locally
			$updated_html = preg_replace( '/\s+(srcset|data-src|data-lazy-src|data-srcset)=["\'][^"\']*["\']/i', '', $updated_html );
			$updated_html = preg_replace( '#https?://(www\.)?omid\.hospital(?:/[^\s"\'<>]*)?\.(?:jpg|jpeg|png|webp|gif|svg)#i', '', $updated_html );
			$updated_html = preg_replace( '#https?://(www\.)?omid\.hospital/#i', trailingslashit( home_url( '/' ) ), $updated_html );
			$updated_html = preg_replace( '#https?://(www\.)?omid\.hospital#i', untrailingslashit( home_url( '/' ) ), $updated_html );

			if ( $updated_html !== $content ) {
				wp_update_post( array(
					'ID'           => $post_id,
					'post_content' => $updated_html,
				) );
			}
			if ( $featured_id > 0 ) {
				set_post_thumbnail( $post_id, $featured_id );
			}

			// Extract structured metadata for Doctors & Departments
			$plain = self::normalize_digits( wp_strip_all_tags( $updated_html ) );
			if ( 'omid_doctor' === $target_type ) {
				if ( preg_match( '/نظام\s*پزشکی\s*[:：]?\s*(\d{4,7})/u', $plain, $mc ) ) {
					update_post_meta( $post_id, '_omid_medical_code', $mc[1] );
				}
				if ( preg_match( '/(فوق\s*تخصص[^\n،.]{3,50}|متخصص[^\n،.]{3,50})/u', $plain, $dg ) ) {
					update_post_meta( $post_id, '_omid_degree', trim( $dg[1] ) );
				}
				update_post_meta( $post_id, '_omid_accepting', 'yes' );
			} elseif ( 'omid_department' === $target_type ) {
				if ( preg_match( '/داخلی\s*[:：]?\s*(\d{2,5})/u', $plain, $ph ) ) {
					update_post_meta( $post_id, '_omid_dept_phone', 'داخلی ' . $ph[1] );
				}
				if ( preg_match( '/طبقه\s+([^\n،.]{2,30})/u', $plain, $fl ) ) {
					update_post_meta( $post_id, '_omid_dept_floor', 'طبقه ' . trim( $fl[1] ) );
				}
				update_post_meta( $post_id, '_omid_dept_icon', '🏥' );
			}

			$imported++;
			$details[] = '✓ ذخیره شد [' . $target_type . ']: ' . $title;
		}

		$next_offset = $offset + count( $slice );
		$done        = ( $next_offset >= count( $queue ) );

		wp_send_json_success( array(
			'imported'    => $imported,
			'skipped'     => $skipped,
			'images'      => $imgs_dl,
			'processed'   => $next_offset,
			'total'       => count( $queue ),
			'next_offset' => $next_offset,
			'done'        => $done,
			'details'     => $details,
		) );
	}

	/**
	 * STEP 4: Download remaining discovered gallery/media images in batches.
	 */
	public static function ajax_import_media_batch() {
		self::verify_admin_ajax();
		@set_time_limit( 120 );

		$discovery = get_option( self::OPT_DISCOVERY, array() );
		$media     = $discovery['media_list'] ?? array();
		$offset    = max( 0, absint( $_POST['offset'] ?? 0 ) );
		$limit     = max( 1, min( 10, absint( $_POST['limit'] ?? 6 ) ) );

		$slice = array_slice( $media, $offset, $limit );
		$ok_cnt = 0;

		foreach ( $slice as $m ) {
			if ( empty( $m['url'] ) ) {
				continue;
			}
			$dl = self::sideload_image( $m['url'], $m['title'] ?? 'تصویر بیمارستان امید', 0, true );
			if ( $dl['ok'] ) {
				$ok_cnt++;
			}
		}

		$next_offset = $offset + count( $slice );
		$done        = ( $next_offset >= count( $media ) );
		$assign_msg  = '';
		if ( $done && class_exists( 'Omid_GitHub_Media_Scanner' ) ) {
			$ar         = Omid_GitHub_Media_Scanner::auto_assign_all_photos();
			$assign_msg = $ar['summary'];
		}
		wp_send_json_success( array(
			'downloaded'  => $ok_cnt,
			'processed'   => $next_offset,
			'total'       => count( $media ),
			'next_offset' => $next_offset,
			'done'        => $done,
			'assign_msg'  => $assign_msg,
		) );
	}

	/**
	 * STEP 5: Zero-Dependency Audit & Auto-Localize (ensures 0 external links to omid.hospital remain before old site deletion).
	 */
	public static function ajax_audit_clean() {
		self::verify_admin_ajax();
		@set_time_limit( 120 );
		global $wpdb;

		$posts = $wpdb->get_results(
			"SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_content LIKE '%omid.hospital%' AND post_status != 'trash'"
		);

		$cleaned_posts = 0;
		$localized_imgs = 0;

		foreach ( $posts as $p ) {
			$html = (string) $p->post_content;
			if ( preg_match_all( '#https?://(?:www\.)?omid\.hospital[^\s"\'<>]+\.(?:jpg|jpeg|png|webp|gif|svg)#i', $html, $m ) ) {
				foreach ( array_unique( $m[0] ) as $img_u ) {
					$dl = self::sideload_image( $img_u, $p->post_title, $p->ID, true );
					if ( $dl['ok'] && ! empty( $dl['url'] ) ) {
						$html = str_replace( $img_u, $dl['url'], $html );
						$localized_imgs++;
					}
				}
			}
			$html = preg_replace( '/\s+(srcset|data-src|data-lazy-src|data-srcset)=["\'][^"\']*omid\.hospital[^"\']*["\']/i', '', $html );
			$html = preg_replace( '#https?://(?:www\.)?omid\.hospital/#i', trailingslashit( home_url( '/' ) ), $html );
			$html = preg_replace( '#https?://(?:www\.)?omid\.hospital#i', untrailingslashit( home_url( '/' ) ), $html );

			if ( $html !== $p->post_content ) {
				wp_update_post( array(
					'ID'           => (int) $p->ID,
					'post_content' => $html,
				) );
				$cleaned_posts++;
			}
		}

		// Verify settings JSON has no remote omid.hospital image URLs
		$settings = Omid_Hospital_CMS::get_hospital_settings();
		$settings_changed = false;
		foreach ( array( 'custom_logo_url', 'hero_image_url' ) as $sk ) {
			if ( ! empty( $settings[ $sk ] ) && false !== stripos( $settings[ $sk ], 'omid.hospital' ) ) {
				$dl = self::sideload_image( $settings[ $sk ], $settings['hospital_name'], 0, 'hero_image_url' === $sk );
				$settings[ $sk ] = ( $dl['ok'] && ! empty( $dl['url'] ) ) ? $dl['url'] : '';
				$settings_changed = true;
			}
		}
		if ( $settings_changed ) {
			update_option( 'omid_hospital_settings_json', wp_json_encode( $settings, JSON_UNESCAPED_UNICODE ) );
		}

		$remaining = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_content LIKE '%omid.hospital%' AND post_status = 'publish'"
		);

		wp_send_json_success( array(
			'cleaned_posts'  => $cleaned_posts,
			'localized_imgs' => $localized_imgs,
			'remaining'      => $remaining,
			'message'        => ( 0 === $remaining )
				? '✅ ممیزی استقلال کامل تایید شد! ۰ لینک وابسته به omid.hospital باقی مانده است (' . $cleaned_posts . ' مطلب پاکسازی و ' . $localized_imgs . ' تصویر لوکال شد). سایت جدید ۱۰۰٪ مستقل و آماده جایگزینی است.'
				: '⚠️ ' . $cleaned_posts . ' مطلب پاکسازی شد؛ همچنان ' . $remaining . ' مورد نیازمند بررسی دستی است.',
		) );
	}

	/**
	 * Optional: Remove initial demo seed posts so only real migrated omid.hospital items remain.
	 */
	public static function ajax_clear_demo() {
		self::verify_admin_ajax();

		$types   = array( 'omid_department', 'omid_doctor', 'omid_service', 'post' );
		$posts   = get_posts( array(
			'post_type'      => $types,
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'meta_query'     => array(
				array(
					'key'     => '_omid_migrated_item',
					'compare' => 'NOT EXISTS',
				),
			),
		) );

		$deleted = 0;
		foreach ( $posts as $p ) {
			if ( wp_delete_post( $p->ID, true ) ) {
				$deleted++;
			}
		}

		wp_send_json_success( array(
			'message' => 'تعداد ' . $deleted . ' آیتم دمو با موفقیت حذف شد. اکنون فقط محتوای واقعی بیمارستان نمایش داده می‌شود.',
			'deleted' => $deleted,
		) );
	}

	/**
	 * Manual Fallback 1: Upload a ZIP file of hospital images into Media Library & Gallery.
	 */
	public static function handle_manual_zip_upload() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'omid_manual_zip_nonce' );

		if ( empty( $_FILES['omid_images_zip']['tmp_name'] ) || ! class_exists( 'ZipArchive' ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=omid-site-importer&manual_err=zip' ) );
			exit;
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $_FILES['omid_images_zip']['tmp_name'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=omid-site-importer&manual_err=open' ) );
			exit;
		}

		$upload    = wp_upload_dir();
		$dir       = trailingslashit( $upload['basedir'] ) . 'omid-migrated';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$allowed   = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml' );
		$imported  = 0;
		$media_map = get_option( self::OPT_MEDIA_MAP, array() );
		if ( ! is_array( $media_map ) ) {
			$media_map = array();
		}

		for ( $i = 0; $i < $zip->numFiles && $imported < 150; $i++ ) {
			$entry = $zip->getNameIndex( $i );
			if ( false === $entry || '/' === substr( $entry, -1 ) || false !== strpos( $entry, '__MACOSX' ) ) {
				continue;
			}
			$ext = strtolower( pathinfo( $entry, PATHINFO_EXTENSION ) );
			if ( ! isset( $allowed[ $ext ] ) ) {
				continue;
			}
			$bytes = $zip->getFromIndex( $i );
			if ( ! $bytes || strlen( $bytes ) < 256 || strlen( $bytes ) > 15 * 1024 * 1024 ) {
				continue;
			}
			$base      = sanitize_file_name( pathinfo( $entry, PATHINFO_FILENAME ) ) ?: 'omid-photo';
			$hash      = md5( $entry . strlen( $bytes ) );
			$fname     = substr( $base, 0, 50 ) . '-' . substr( $hash, 0, 6 ) . '.' . $ext;
			$full_path = $dir . '/' . $fname;
			$local_url = trailingslashit( $upload['baseurl'] ) . 'omid-migrated/' . $fname;
			if ( false === @file_put_contents( $full_path, $bytes ) ) {
				continue;
			}
			$aid = wp_insert_attachment( array(
				'guid'           => $local_url,
				'post_mime_type' => $allowed[ $ext ],
				'post_title'     => str_replace( array( '-', '_' ), ' ', $base ),
				'post_status'    => 'inherit',
			), $full_path );
			if ( ! is_wp_error( $aid ) && $aid ) {
				if ( 'svg' !== $ext ) {
					$meta = wp_generate_attachment_metadata( $aid, $full_path );
					if ( ! is_wp_error( $meta ) && is_array( $meta ) ) {
						wp_update_attachment_metadata( $aid, $meta );
					}
				}
				update_post_meta( $aid, '_omid_migrated_gallery', '1' );
				$media_map[ $hash ] = array( 'id' => (int) $aid, 'url' => $local_url );
				$imported++;
			}
		}
		$zip->close();
		update_option( self::OPT_MEDIA_MAP, $media_map, false );
		if ( $imported > 0 && class_exists( 'Omid_GitHub_Media_Scanner' ) ) {
			Omid_GitHub_Media_Scanner::auto_assign_all_photos();
		}

		wp_safe_redirect( admin_url( 'admin.php?page=omid-site-importer&manual_zip_ok=' . $imported ) );
		exit;
	}

	/**
	 * Manual Fallback 2: Paste raw HTML saved from omid.hospital (e.g. via browser View Source / Ctrl+S).
	 */
	public static function handle_manual_html_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'omid_manual_html_nonce' );

		$raw_html = isset( $_POST['omid_raw_html'] ) ? (string) wp_unslash( $_POST['omid_raw_html'] ) : '';
		$base_url = isset( $_POST['omid_raw_base'] ) ? rtrim( trim( sanitize_text_field( wp_unslash( $_POST['omid_raw_base'] ) ) ), '/' ) : 'https://omid.hospital';
		if ( '' === trim( $raw_html ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=omid-site-importer&manual_err=html' ) );
			exit;
		}

		$parsed   = self::parse_html_page( $raw_html, $base_url );
		$settings = Omid_Hospital_CMS::get_hospital_settings();
		$plain    = self::normalize_digits( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $raw_html ) ) );

		if ( '' !== $parsed['title'] ) {
			$settings['hospital_name'] = sanitize_text_field( $parsed['title'] );
			update_option( 'blogname', $settings['hospital_name'] );
		}
		if ( preg_match( '/(?:\+98|0)\s*[-.\s]?\d{2,3}\s*[-.\s]?\d{3,4}\s*[-.\s]?\d{3,4}/', $plain, $pm ) ) {
			$settings['appointment_phone'] = trim( preg_replace( '/\s+/', '-', $pm[0] ) );
		}
		if ( preg_match( '/(?:آدرس|نشانی)\s*[:：]?\s*([^|•\n]{15,180})/u', $plain, $am ) ) {
			$settings['address'] = trim( $am[1] );
		}
		update_option( 'omid_hospital_settings_json', wp_json_encode( $settings, JSON_UNESCAPED_UNICODE ) );

		$dl_count = 0;
		foreach ( array_slice( $parsed['images'], 0, 40 ) as $iu ) {
			$dl = self::sideload_image( $iu, $parsed['title'] ?: 'تصویر بیمارستان امید', 0, true );
			if ( $dl['ok'] ) {
				$dl_count++;
			}
		}
		if ( $dl_count > 0 && class_exists( 'Omid_GitHub_Media_Scanner' ) ) {
			Omid_GitHub_Media_Scanner::auto_assign_all_photos();
		}

		wp_safe_redirect( admin_url( 'admin.php?page=omid-site-importer&manual_html_ok=' . $dl_count ) );
		exit;
	}

	public static function render_admin_page() {
		$discovery = get_option( self::OPT_DISCOVERY, array() );
		$media_map = get_option( self::OPT_MEDIA_MAP, array() );
		$nonce     = wp_create_nonce( 'omid_importer_nonce' );
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>🔄 مهاجرت هوشمند محتوا و تصاویر از omid.hospital</h1>
					<p>استخراج خودکار اطلاعات تماس، لوگو، بخش‌ها، پزشکان، خدمات، اخبار و تمام تصاویر سایت قبلی و انتقال به طراحی مدرن CMS جدید</p>
				</div>
				<div style="display:flex;gap:10px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" class="omid-btn omid-btn-glass">🌐 پیش‌نمایش سایت جدید</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-github-sync' ) ); ?>" class="omid-btn omid-btn-primary">🔒 پوش تصاویر و کد به گیت‌هاب</a>
				</div>
			</div>

			<div class="omid-stats-grid">
				<div class="omid-stat-card">
					<div class="omid-stat-label">آدرس مبدا پیش‌فرض</div>
					<div class="omid-stat-val" style="font-size:18px;" dir="ltr">omid.hospital</div>
					<span class="omid-badge omid-badge-blue"><?php echo ! empty( $discovery['platform'] ) ? esc_html( $discovery['platform'] ) : 'آماده اسکن'; ?></span>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">صفحات و مطالب کشف‌شده</div>
					<div class="omid-stat-val" id="imp-stat-pages"><?php echo intval( $discovery['total_pages'] ?? 0 ); ?></div>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">تصاویر کشف‌شده در مبدا</div>
					<div class="omid-stat-val" id="imp-stat-media"><?php echo intval( $discovery['total_media'] ?? 0 ); ?></div>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">تصاویر ذخیره‌شده در کتابخانه</div>
					<div class="omid-stat-val" id="imp-stat-saved" style="color:#0b6e75;"><?php echo is_array( $media_map ) ? count( $media_map ) : 0; ?></div>
				</div>
			</div>

			<div class="omid-card">
				<h2>🚀 گام ۱ تا ۴: اسکن و انتقال خودکار بدون تایم‌اوت (AJAX Batch)</h2>
				<div class="omid-field" style="max-width:520px;margin-bottom:16px;">
					<label>نشانی سایت قبلی جهت استخراج اطلاعات و تصاویر</label>
					<input type="url" id="omid-source-url" dir="ltr" value="https://omid.hospital" />
				</div>

				<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;">
					<button type="button" id="btn-imp-autopilot" class="omid-btn omid-btn-primary" style="background:linear-gradient(135deg,#0f5ca8,#0b6e75);">🚀 اجرای تمام‌خودکار یکجا (omid.hospital + عکس‌های گیت‌هاب + قفل امنیتی تک‌ریپو)</button>
					<button type="button" id="btn-imp-full" class="omid-btn omid-btn-dark">⚡ فقط مهاجرت کامل omid.hospital</button>
					<button type="button" id="btn-imp-discover" class="omid-btn omid-btn-outline">🔍 ۱. اسکن omid.hospital</button>
					<button type="button" id="btn-imp-identity" class="omid-btn omid-btn-outline">🏥 ۲. هویت و تماس</button>
					<button type="button" id="btn-imp-content" class="omid-btn omid-btn-outline">📄 ۳. صفحات و پزشکان</button>
					<button type="button" id="btn-imp-media" class="omid-btn omid-btn-outline">🖼️ ۴. تصاویر گالری</button>
					<button type="button" id="btn-imp-audit" class="omid-btn omid-btn-outline" style="border-color:#10b981;color:#065f46;">🛡️ ۵. ممیزی استقلال ۱۰۰٪</button>
					<button type="button" id="btn-imp-clear-demo" class="omid-btn omid-btn-outline" style="border-color:#fca5a5;color:#b91c1c;">🗑️ حذف محتوای دمو پس از انتقال</button>
				</div>

				<div id="imp-progress-wrap" style="display:none;margin-bottom:16px;">
					<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;margin-bottom:6px;">
						<span id="imp-progress-label">در حال آماده‌سازی...</span>
						<span id="imp-progress-pct">0%</span>
					</div>
					<div class="omid-progress-bar" style="height:12px;">
						<div id="imp-progress-fill" class="omid-progress-fill" style="width:0%;"></div>
					</div>
				</div>

				<div id="imp-console" style="background:#0c2340;color:#e2e8f0;border-radius:12px;padding:16px;font-family:monospace;font-size:12.5px;max-height:340px;overflow-y:auto;line-height:1.8;direction:rtl;">
					آماده دریافت اطلاعات و تصاویر از https://omid.hospital و ریپازیتوری‌های گیت‌هاب شما...
				</div>
			</div>

			<!-- GITHUB ACCOUNT REPOSITORY & HOSPITAL/DOCTOR MEDIA SCANNER (AUTO-LOCKS TO SINGLE REPO AFTER EXTRACTION) -->
			<?php $gh_scanner_locked = class_exists( 'Omid_GitHub_Media_Scanner' ) && Omid_GitHub_Media_Scanner::is_locked(); ?>
			<div class="omid-card" id="gh-scanner-card" style="border-right:4px solid <?php echo $gh_scanner_locked ? '#10b981' : '#0f5ca8'; ?>;">
				<?php if ( $gh_scanner_locked ) : ?>
					<h2 style="margin:0 0 6px;color:#065f46;">🔒 قفل امنیتی تک‌ریپازیتوری گیت‌هاب فعال است</h2>
					<p style="margin:0 0 12px;font-size:13.5px;color:#334155;">
						اسکن سایر ریپازیتوری‌های گیت‌هاب به‌صورت دائمی غیرفعال و فایل‌های موقت آن پاک شده است. سایت اکنون <strong>فقط</strong> به ریپازیتوری پرایوت اختصاصی خودش (<code>hssn3/site-original-omidhospital</code>) متصل است.
					</p>
					<div style="display:flex;gap:10px;flex-wrap:wrap;">
						<button type="button" id="btn-gh-auto-assign" class="omid-btn omid-btn-outline">✨ بازچینی هوشمند عکس‌های کتابخانه به هیرو، پزشکان و بخش‌ها</button>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-github-sync' ) ); ?>" class="omid-btn omid-btn-primary">🔑 تنظیم توکن Fine-Grained اختصاصی تک‌ریپو</a>
					</div>
					<div id="gh-scan-status" style="display:none;margin-top:12px;padding:11px 14px;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:13px;font-weight:600;"></div>
				<?php else : ?>
					<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
						<div>
							<h2 style="margin:0 0 4px;">🐙 استخراج یک‌باره عکس پزشکان و بیمارستان از گیت‌هاب (با قفل خودکار پس از پایان)</h2>
							<p style="margin:0;font-size:13px;color:#475569;">بلافاصله پس از استخراج عکس‌های بیمارستانی، دسترسی اسکن سایر ریپازیتوری‌ها به‌صورت خودکار قفل و غیرفعال می‌شود تا سایت فقط به ریپازیتوری پرایوت اختصاصی خودش (<code>site-original-omidhospital</code>) محدود بماند.</p>
						</div>
					</div>

					<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
						<button type="button" id="btn-gh-list-repos" class="omid-btn omid-btn-dark">🔍 ۱. اسکن کل ریپوهای گیت‌هاب</button>
						<button type="button" id="btn-gh-scan-hospital" class="omid-btn omid-btn-primary" style="display:none;">⚡ اسکن عکس‌های همه ریپوهای بیمارستانی</button>
						<button type="button" id="btn-gh-auto-assign" class="omid-btn omid-btn-outline">✨ تخصیص هوشمند عکس‌های کتابخانه</button>
						<button type="button" id="btn-gh-lock-now" class="omid-btn omid-btn-outline" style="border-color:#10b981;color:#065f46;">🔒 قفل دائمی روی تک‌ریپو (site-original-omidhospital)</button>
					</div>

					<div id="gh-scan-status" style="display:none;margin-bottom:14px;padding:11px 14px;border-radius:10px;background:#eef5fc;border:1px solid #cde0f5;color:#0f5ca8;font-size:13px;font-weight:600;"></div>

					<div id="gh-repos-table-wrap" style="display:none;overflow-x:auto;">
						<table class="omid-table" style="min-width:720px;">
							<thead>
								<tr>
									<th>نام ریپازیتوری</th>
									<th>توضیحات / آخرین آپدیت</th>
									<th>حجم</th>
									<th>عکس‌های کشف‌شده (پزشک / بنر / بخش / گالری)</th>
									<th>عملیات</th>
								</tr>
							</thead>
							<tbody id="gh-repos-tbody"></tbody>
						</table>
					</div>

					<div id="gh-sample-preview" style="display:none;margin-top:16px;padding:14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12.8px;color:#334155;"></div>
				<?php endif; ?>
			</div>

			<div class="omid-card" id="imp-preview-card" style="<?php echo empty( $discovery['identity'] ) ? 'display:none;' : ''; ?>">
				<h2>📋 خلاصه اطلاعات استخراج‌شده از omid.hospital</h2>
				<div id="imp-preview-body" style="font-size:13.5px;line-height:1.9;color:#334155;">
					<?php if ( ! empty( $discovery['identity'] ) ) : $id = $discovery['identity']; ?>
						<div><strong>عنوان سایت:</strong> <?php echo esc_html( $id['title'] ); ?></div>
						<div><strong>توضیحات:</strong> <?php echo esc_html( $id['description'] ); ?></div>
						<div><strong>تلفن‌های یافت‌شده:</strong> <span dir="ltr"><?php echo esc_html( implode( ' | ', $id['phones'] ?? array() ) ); ?></span></div>
						<div><strong>ایمیل‌ها:</strong> <span dir="ltr"><?php echo esc_html( implode( ' | ', $id['emails'] ?? array() ) ); ?></span></div>
						<div><strong>نشانی استخراج‌شده:</strong> <?php echo esc_html( $id['address'] ?: '—' ); ?></div>
						<div><strong>فایل اسنپ‌شات برای شخصی‌سازی دقیق طراحی:</strong> <code dir="ltr">wp-content/uploads/omid-migrated/snapshot.json</code></div>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( isset( $_GET['manual_zip_ok'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>آپلود دستی ZIP انجام شد!</strong> تعداد <?php echo intval( $_GET['manual_zip_ok'] ); ?> تصویر وارد کتابخانه رسانه و گالری صفحه اصلی شد.</p></div>
			<?php elseif ( isset( $_GET['manual_html_ok'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>پردازش HTML دستی انجام شد!</strong> اطلاعات هویتی استخراج و <?php echo intval( $_GET['manual_html_ok'] ); ?> تصویر ذخیره شد.</p></div>
			<?php endif; ?>

			<div class="omid-grid-2">
				<div class="omid-card">
					<h2>📦 روش جایگزین ۱: آپلود فایل ZIP عکس‌های بیمارستان</h2>
					<p style="font-size:13px;color:#475569;margin-top:0;">اگر فایل آرشیو عکس‌های سایت قبلی یا تصاویر واقعی بخش‌ها را روی سیستم دارید، در قالب یک فایل <code>.zip</code> آپلود کنید تا به صورت خودکار وارد گالری و کتابخانه رسانه شوند.</p>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'omid_manual_zip_nonce' ); ?>
						<input type="hidden" name="action" value="omid_import_manual_zip" />
						<div class="omid-field" style="margin-bottom:12px;">
							<input type="file" name="omid_images_zip" accept=".zip" required />
						</div>
						<button type="submit" class="omid-btn omid-btn-dark">📤 آپلود و انتقال عکس‌ها به گالری</button>
					</form>
				</div>

				<div class="omid-card">
					<h2>🧾 روش جایگزین ۲: چسباندن سورس HTML از omid.hospital</h2>
					<p style="font-size:13px;color:#475569;margin-top:0;">در صورتی که فایروال سایت قبلی اجازه اسکن خودکار نداد، صفحه اصلی را در مرورگر باز کرده (<code>Ctrl+U</code>)، سورس HTML را کپی و اینجا وارد کنید.</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'omid_manual_html_nonce' ); ?>
						<input type="hidden" name="action" value="omid_import_manual_html" />
						<input type="hidden" name="omid_raw_base" value="https://omid.hospital" />
						<div class="omid-field" style="margin-bottom:10px;">
							<textarea name="omid_raw_html" rows="3" dir="ltr" placeholder="&lt;!DOCTYPE html&gt;..." required></textarea>
						</div>
						<button type="submit" class="omid-btn omid-btn-outline">⚙️ استخراج اطلاعات و عکس‌ها از HTML</button>
					</form>
				</div>
			</div>
		</div>

		<script>
		(function(){
			const ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
			const nonce   = <?php echo wp_json_encode( $nonce ); ?>;
			const logEl   = document.getElementById('imp-console');
			const pWrap   = document.getElementById('imp-progress-wrap');
			const pLbl    = document.getElementById('imp-progress-label');
			const pPct    = document.getElementById('imp-progress-pct');
			const pFill   = document.getElementById('imp-progress-fill');

			function log(msg, color) {
				const div = document.createElement('div');
				if (color) div.style.color = color;
				div.textContent = '[' + new Date().toLocaleTimeString('fa-IR') + '] ' + msg;
				logEl.appendChild(div);
				logEl.scrollTop = logEl.scrollHeight;
			}

			function setProgress(label, pct) {
				pWrap.style.display = 'block';
				pLbl.textContent = label;
				const safe = Math.max(0, Math.min(100, Math.round(pct)));
				pPct.textContent = safe + '%';
				pFill.style.width = safe + '%';
			}

			async function callAjax(action, extra) {
				const fd = new FormData();
				fd.append('action', action);
				fd.append('nonce', nonce);
				if (extra) {
					Object.keys(extra).forEach(k => fd.append(k, extra[k]));
				}
				const res = await fetch(ajaxUrl, { method: 'POST', body: fd });
				return await res.json();
			}

			async function runDiscover() {
				const url = document.getElementById('omid-source-url').value.trim() || 'https://omid.hospital';
				setProgress('در حال اتصال و اسکن ' + url + ' ...', 12);
				log('شروع اسکن عمیق ' + url + ' (صفحه اصلی + REST API + Sitemap)...', '#5eead4');
				const json = await callAjax('omid_import_discover', { source_url: url });
				if (!json.success) {
					log('خطا در اسکن: ' + (json.data?.message || 'خطای ناشناخته'), '#fca5a5');
					return false;
				}
				const d = json.data;
				document.getElementById('imp-stat-pages').textContent = d.total_pages;
				document.getElementById('imp-stat-media').textContent = d.total_media;
				document.getElementById('imp-preview-card').style.display = 'block';
				document.getElementById('imp-preview-body').innerHTML =
					'<div><strong>پلتفرم شناسایی‌شده:</strong> ' + d.platform + '</div>' +
					'<div><strong>عنوان سایت:</strong> ' + (d.identity.title || '—') + '</div>' +
					'<div><strong>تلفن‌ها:</strong> <span dir="ltr">' + (d.identity.phones || []).join(' | ') + '</span></div>' +
					'<div><strong>ایمیل‌ها:</strong> <span dir="ltr">' + (d.identity.emails || []).join(' | ') + '</span></div>' +
					'<div><strong>بخش‌ها:</strong> ' + d.counts.omid_department + ' | <strong>پزشکان:</strong> ' + d.counts.omid_doctor + ' | <strong>خدمات:</strong> ' + d.counts.omid_service + ' | <strong>اخبار:</strong> ' + d.counts.post + ' | <strong>برگه‌ها:</strong> ' + d.counts.page + '</div>';
				log('✓ اسکن کامل شد! ' + d.total_pages + ' صفحه/مطلب و ' + d.total_media + ' تصویر کشف شد (' + d.platform + ').', '#86efac');
				setProgress('اسکن کامل شد', 25);
				return true;
			}

			async function runIdentity() {
				setProgress('در حال انتقال لوگو، تصویر اصلی و اطلاعات تماس...', 35);
				log('انتقال هویت بصری، لوگو، شماره تماس‌ها و نشانی به تنظیمات CMS...', '#5eead4');
				const json = await callAjax('omid_import_identity');
				if (!json.success) {
					log('خطا در انتقال هویت: ' + (json.data?.message || ''), '#fca5a5');
					return false;
				}
				log('✓ ' + json.data.message, '#86efac');
				return true;
			}

			async function runContentBatches() {
				let offset = 0;
				let done = false;
				while (!done) {
					const json = await callAjax('omid_import_batch', { offset: offset, limit: 4 });
					if (!json.success) {
						log('خطا در دسته محتوا: ' + (json.data?.message || ''), '#fca5a5');
						return false;
					}
					const d = json.data;
					const pct = d.total > 0 ? (35 + (d.processed / d.total) * 40) : 75;
					setProgress('انتقال مطالب و تصاویر داخل صفحات (' + d.processed + ' از ' + d.total + ')', pct);
					(d.details || []).forEach(line => log(line));
					offset = d.next_offset;
					done = d.done;
				}
				log('✓ انتقال تمامی صفحات، بخش‌ها، پزشکان و اخبار به پایان رسید.', '#86efac');
				return true;
			}

			async function runMediaBatches() {
				let offset = 0;
				let done = false;
				let totalDl = 0;
				while (!done) {
					const json = await callAjax('omid_import_media_batch', { offset: offset, limit: 6 });
					if (!json.success) {
						log('خطا در دانلود تصاویر: ' + (json.data?.message || ''), '#fca5a5');
						return false;
					}
					const d = json.data;
					totalDl += (d.downloaded || 0);
					const pct = d.total > 0 ? (75 + (d.processed / d.total) * 25) : 100;
					setProgress('ذخیره تصاویر و گالری در کتابخانه رسانه (' + d.processed + ' از ' + d.total + ')', pct);
					log('دسته تصاویر ذخیره شد: ' + d.processed + ' / ' + d.total);
					if (d.assign_msg) {
						log('✨ ' + d.assign_msg, '#fde047');
					}
					offset = d.next_offset;
					done = d.done;
				}
				document.getElementById('imp-stat-saved').textContent = totalDl;
				setProgress('مهاجرت کامل شد (100%)', 100);
				log('🎉 مهاجرت کامل شد! فایل snapshot.json ذخیره شد و تصاویر در گالری سایت و کتابخانه وردپرس آماده‌اند.', '#5eead4');
				return true;
			}

			async function runAuditClean() {
				setProgress('ممیزی استقلال کامل و حذف هرگونه وابستگی به دامنه omid.hospital...', 96);
				log('بررسی کل دیتابیس جهت اطمینان از عدم وجود لینک یا تصویر خارجی از omid.hospital...', '#5eead4');
				const json = await callAjax('omid_import_audit_clean');
				if (!json.success) {
					log('خطا در ممیزی استقلال: ' + (json.data?.message || ''), '#fca5a5');
					return false;
				}
				log(json.data.message, '#86efac');
				setProgress('مهاجرت و استقلال ۱۰۰٪ کامل شد', 100);
				return true;
			}

			// ==================== GITHUB ACCOUNT REPOS & MEDIA SCANNER ====================
			const ghStatusEl  = document.getElementById('gh-scan-status');
			const ghWrapEl    = document.getElementById('gh-repos-table-wrap');
			const ghTbodyEl   = document.getElementById('gh-repos-tbody');
			const ghSampleEl  = document.getElementById('gh-sample-preview');
			const btnScanHosp = document.getElementById('btn-gh-scan-hospital');
			let ghReposCache  = [];

			function escHtml(str) {
				return String(str || '')
					.replace(/&/g, '&amp;')
					.replace(/</g, '&lt;')
					.replace(/>/g, '&gt;')
					.replace(/"/g, '&quot;');
			}

			function setGhStatus(msg, isError) {
				if (!ghStatusEl) return;
				ghStatusEl.style.display = 'block';
				ghStatusEl.style.background = isError ? '#fef2f2' : '#eef5fc';
				ghStatusEl.style.borderColor = isError ? '#fecaca' : '#cde0f5';
				ghStatusEl.style.color = isError ? '#991b1b' : '#0f5ca8';
				ghStatusEl.textContent = msg;
			}

			async function scanSingleRepo(repoObj, rowId) {
				const cell = document.getElementById('gh-img-cell-' + rowId);
				const impBtn = document.getElementById('gh-imp-btn-' + rowId);
				if (cell) cell.innerHTML = '<span style="color:#0f5ca8;">در حال اسکن فایل‌ها...</span>';
				log('اسکن تصاویر در ریپوی گیت‌هاب: ' + repoObj.full_name + ' ...', '#5eead4');

				const json = await callAjax('omid_gh_scan_repo_images', {
					full_name: repoObj.full_name,
					branch: repoObj.default_branch || 'main'
				});
				if (!json.success) {
					if (cell) cell.innerHTML = '<span style="color:#b91c1c;">' + escHtml(json.data?.message || 'خطا') + '</span>';
					log('خطا در اسکن ' + repoObj.full_name + ': ' + (json.data?.message || ''), '#fca5a5');
					return null;
				}
				const d = json.data;
				const c = d.counts || { doctor: 0, hero: 0, department: 0, gallery: 0 };
				if (cell) {
					if (d.total === 0) {
						cell.innerHTML = '<span style="color:#64748b;">بدون تصویر مناسب</span>';
					} else {
						cell.innerHTML =
							'<div style="display:flex;gap:5px;flex-wrap:wrap;">' +
								'<span class="omid-badge omid-badge-blue">کل: ' + d.total + '</span>' +
								(c.doctor ? '<span class="omid-badge omid-badge-green">پزشک: ' + c.doctor + '</span>' : '') +
								(c.hero ? '<span class="omid-badge omid-badge-green">بنر: ' + c.hero + '</span>' : '') +
								(c.department ? '<span class="omid-badge omid-badge-blue">بخش: ' + c.department + '</span>' : '') +
								(c.gallery ? '<span class="omid-badge">گالری: ' + c.gallery + '</span>' : '') +
							'</div>';
					}
				}
				if (impBtn && d.total > 0) {
					impBtn.style.display = 'inline-flex';
					impBtn.textContent = '⬇️ ایمپورت ' + d.total + ' عکس';
				}
				if (ghSampleEl && d.sample && d.sample.length) {
					ghSampleEl.style.display = 'block';
					ghSampleEl.innerHTML =
						'<strong>نمونه مسیر عکس‌های یافت‌شده در <code dir="ltr">' + escHtml(d.full_name) + '</code>:</strong>' +
						'<div dir="ltr" style="margin-top:8px;max-height:150px;overflow-y:auto;font-family:monospace;font-size:12px;line-height:1.7;">' +
							d.sample.map(x => '[' + escHtml(x.role) + '] ' + escHtml(x.path) + ' (' + Math.round((x.size || 0) / 1024) + ' KB)').join('<br>') +
						'</div>';
				}
				log('✓ ریپو ' + d.full_name + ': ' + d.total + ' عکس (پزشک: ' + c.doctor + ' | بنر: ' + c.hero + ' | بخش: ' + c.department + ' | گالری: ' + c.gallery + ')', d.total > 0 ? '#86efac' : '#cbd5e1');
				return d;
			}

			async function importRepoImages(repoObj) {
				setProgress('آماده‌سازی لیست عکس‌های ' + repoObj.full_name + ' ...', 8);
				const scanData = await callAjax('omid_gh_scan_repo_images', {
					full_name: repoObj.full_name,
					branch: repoObj.default_branch || 'main'
				});
				if (!scanData.success || !scanData.data.total) {
					setGhStatus('عکسی در ریپازیتوری ' + repoObj.full_name + ' یافت نشد.', true);
					return;
				}
				const totalImgs = scanData.data.total;
				setGhStatus('در حال دانلود و ذخیره ' + totalImgs + ' عکس از ' + repoObj.full_name + ' در کتابخانه وردپرس...', false);
				log('شروع دانلود ' + totalImgs + ' تصویر از ' + repoObj.full_name + ' ...', '#5eead4');

				let offset = 0;
				let done = false;
				let importedTotal = 0;
				while (!done) {
					const json = await callAjax('omid_gh_import_repo_images', { offset: offset, limit: 5 });
					if (!json.success) {
						setGhStatus('خطا در ایمپورت تصاویر: ' + (json.data?.message || ''), true);
						log('خطا در ایمپورت از گیت‌هاب: ' + (json.data?.message || ''), '#fca5a5');
						return;
					}
					const d = json.data;
					importedTotal += (d.imported || 0);
					const pct = d.total > 0 ? Math.round((d.processed / d.total) * 100) : 100;
					setProgress('ایمپورت عکس‌ها از ' + repoObj.full_name + ' (' + d.processed + ' از ' + d.total + ')', pct);
					(d.details || []).forEach(line => log(line));
					if (d.assign_msg) {
						log('✨ ' + d.assign_msg, '#fde047');
						setGhStatus('✅ ایمپورت کامل شد! ' + d.assign_msg, false);
					}
					offset = d.next_offset;
					done = d.done;
				}
				const savedEl = document.getElementById('imp-stat-saved');
				if (savedEl) {
					savedEl.textContent = (parseInt(savedEl.textContent, 10) || 0) + importedTotal;
				}
				setProgress('ایمپورت عکس‌های گیت‌هاب کامل شد (100%)', 100);
			}

			async function runListGitHubRepos() {
				setGhStatus('در حال اتصال به اکانت گیت‌هاب شما و دریافت لیست تمام ریپازیتوری‌های عمومی و خصوصی...', false);
				log('شروع جستجو در تمام ریپازیتوری‌های اکانت گیت‌هاب شما...', '#5eead4');
				const json = await callAjax('omid_gh_list_repos');
				if (!json.success) {
					setGhStatus('خطا: ' + (json.data?.message || 'اتصال به گیت‌هاب برقرار نشد.'), true);
					log('خطا در لیست ریپوهای گیت‌هاب: ' + (json.data?.message || ''), '#fca5a5');
					return;
				}
				ghReposCache = json.data.repos || [];
				const hospCount = ghReposCache.filter(r => r.is_hospital).length;
				setGhStatus('✓ تعداد ' + ghReposCache.length + ' ریپازیتوری یافت شد (' + hospCount + ' ریپوی مرتبط با بیمارستان/پزشکی در بالای لیست). گزارش در wp-content/uploads/omid-migrated/github-repos-scan.json ذخیره شد.', false);
				log('✓ ' + ghReposCache.length + ' ریپازیتوری گیت‌هاب کشف شد (' + hospCount + ' پروژه بیمارستانی/پزشکی).', '#86efac');

				if (btnScanHosp && hospCount > 0) {
					btnScanHosp.style.display = 'inline-flex';
				}
				if (ghWrapEl && ghTbodyEl) {
					ghTbodyEl.innerHTML = '';
					ghReposCache.forEach(function (repo, idx) {
						const tr = document.createElement('tr');
						if (repo.is_hospital) tr.style.background = '#f0f7ff';
						tr.innerHTML =
							'<td>' +
								'<strong dir="ltr" style="display:inline-block;">' + escHtml(repo.full_name) + '</strong> ' +
								(repo.private ? '<span class="omid-badge">Private</span> ' : '<span class="omid-badge omid-badge-blue">Public</span> ') +
								(repo.is_hospital ? '<span class="omid-badge omid-badge-green">پروژه بیمارستانی</span>' : '') +
							'</td>' +
							'<td style="font-size:12.4px;color:#475569;">' +
								(repo.description ? escHtml(repo.description) + '<br>' : '') +
								'<small style="color:#64748b;">آخرین تغییر: <span dir="ltr">' + escHtml(repo.updated_at) + '</span> | شاخه: <code>' + escHtml(repo.default_branch) + '</code></small>' +
							'</td>' +
							'<td dir="ltr" style="text-align:right;font-size:12.5px;">' + Math.max(1, Math.round((repo.size_kb || 0) / 1024)) + ' MB</td>' +
							'<td id="gh-img-cell-' + idx + '"><span style="color:#94a3b8;font-size:12px;">اسکن نشده</span></td>' +
							'<td style="white-space:nowrap;">' +
								'<button type="button" class="omid-btn omid-btn-outline" style="padding:5px 10px;font-size:12px;" data-gh-scan-idx="' + idx + '">🔍 اسکن عکس‌ها</button> ' +
								'<button type="button" id="gh-imp-btn-' + idx + '" class="omid-btn omid-btn-primary" style="display:none;padding:5px 10px;font-size:12px;" data-gh-imp-idx="' + idx + '">⬇️ ایمپورت</button>' +
							'</td>';
						ghTbodyEl.appendChild(tr);
					});
					ghWrapEl.style.display = 'block';

					ghTbodyEl.querySelectorAll('[data-gh-scan-idx]').forEach(function (b) {
						b.addEventListener('click', function () {
							const i = parseInt(b.getAttribute('data-gh-scan-idx'), 10);
							if (ghReposCache[i]) scanSingleRepo(ghReposCache[i], i);
						});
					});
					ghTbodyEl.querySelectorAll('[data-gh-imp-idx]').forEach(function (b) {
						b.addEventListener('click', function () {
							const i = parseInt(b.getAttribute('data-gh-imp-idx'), 10);
							if (ghReposCache[i]) importRepoImages(ghReposCache[i]);
						});
					});
				}
			}

			const btnGhList = document.getElementById('btn-gh-list-repos');
			if (btnGhList) btnGhList.addEventListener('click', runListGitHubRepos);

			if (btnScanHosp) {
				btnScanHosp.addEventListener('click', async function () {
					const targets = ghReposCache
						.map((r, i) => ({ r, i }))
						.filter(x => x.r.is_hospital)
						.slice(0, 12);
					if (!targets.length) return;
					setGhStatus('در حال اسکن خودکار عکس‌های ' + targets.length + ' ریپازیتوری بیمارستانی...', false);
					for (let k = 0; k < targets.length; k++) {
						await scanSingleRepo(targets[k].r, targets[k].i);
					}
					setGhStatus('✓ اسکن عکس‌های همه ریپازیتوری‌های بیمارستانی انجام شد. روی دکمه «⬇️ ایمپورت» هر ریپویی که عکس پزشک/بیمارستان دارد کلیک کنید.', false);
				});
			}

			const btnGhAutoAssign = document.getElementById('btn-gh-auto-assign');
			if (btnGhAutoAssign) {
				btnGhAutoAssign.addEventListener('click', async function () {
					setGhStatus('در حال تطبیق هوشمند عکس‌های کتابخانه رسانه با بنر اصلی، پزشکان و بخش‌ها...', false);
					const json = await callAjax('omid_auto_assign_media');
					if (json.success) {
						setGhStatus('✨ ' + json.data.summary, false);
						log('✨ ' + json.data.summary, '#86efac');
					} else {
						setGhStatus('خطا در تخصیص عکس‌ها.', true);
					}
				});
			}

			async function lockSingleRepoNow() {
				log('🔒 در حال قفل کردن دائمی دسترسی اسکن و پاکسازی فایل‌های موقت...', '#fde047');
				const json = await callAjax('omid_gh_lock_single_repo');
				if (json.success) {
					log(json.data.message, '#86efac');
					setGhStatus(json.data.message, false);
					if (ghWrapEl) ghWrapEl.style.display = 'none';
					if (ghSampleEl) ghSampleEl.style.display = 'none';
					if (btnGhList) btnGhList.style.display = 'none';
					if (btnScanHosp) btnScanHosp.style.display = 'none';
					const lockBtn = document.getElementById('btn-gh-lock-now');
					if (lockBtn) lockBtn.style.display = 'none';
				} else {
					log('خطا در قفل کردن: ' + (json.data?.message || ''), '#fca5a5');
				}
			}

			const btnGhLockNow = document.getElementById('btn-gh-lock-now');
			if (btnGhLockNow) btnGhLockNow.addEventListener('click', lockSingleRepoNow);

			async function runFullAutopilot() {
				setProgress('شروع فرآیند تمام‌خودکار استخراج کامل...', 5);
				log('🚀 شروع فرآیند تمام‌خودکار: استخراج omid.hospital + جستجوی یک‌باره عکس‌های گیت‌هاب + تخصیص هوشمند + قفل امنیتی تک‌ریپو...', '#5eead4');

				// Phase 1: Extract everything from omid.hospital
				if (await runDiscover()) {
					await runIdentity();
					await runContentBatches();
					await runMediaBatches();
					await runAuditClean();
				} else {
					log('⚠️ اتصال مستقیم به omid.hospital میسر نشد؛ ادامه به مرحله استخراج عکس‌ها از ریپوهای گیت‌هاب...', '#fde047');
				}

				// Phase 2: One-time scan of GitHub hospital repos (if not already locked)
				const isLocked = <?php echo $gh_scanner_locked ? 'true' : 'false'; ?>;
				if (!isLocked) {
					await runListGitHubRepos();
					const targets = ghReposCache
						.map((r, i) => ({ r, i }))
						.filter(x => x.r.is_hospital && x.r.name !== 'site-original-omidhospital')
						.slice(0, 10);

					for (let k = 0; k < targets.length; k++) {
						const scanRes = await scanSingleRepo(targets[k].r, targets[k].i);
						if (scanRes && scanRes.total > 0) {
							await importRepoImages(targets[k].r);
						}
					}

					// Phase 3: Final smart auto-assign of all local photos
					const assignJson = await callAjax('omid_auto_assign_media');
					if (assignJson.success) {
						log('✨ ' + assignJson.data.summary, '#86efac');
					}

					// Phase 4: Permanently lock multi-repo GitHub scanner -> single private repo only
					await lockSingleRepoNow();
				}

				setProgress('تمام مراحل استخراج و قفل امنیتی با موفقیت انجام شد (100%)', 100);
				log('🎉 همه‌چیز کامل شد! سایت جدید از عکس‌های واقعی پر شده و دسترسی گیت‌هاب فقط به ریپازیتوری پرایوت اختصاصی خودش قفل شده است.', '#5eead4');
			}

			const btnAutopilot = document.getElementById('btn-imp-autopilot');
			if (btnAutopilot) btnAutopilot.addEventListener('click', runFullAutopilot);

			document.getElementById('btn-imp-discover').addEventListener('click', runDiscover);
			document.getElementById('btn-imp-identity').addEventListener('click', runIdentity);
			document.getElementById('btn-imp-content').addEventListener('click', runContentBatches);
			document.getElementById('btn-imp-media').addEventListener('click', runMediaBatches);
			document.getElementById('btn-imp-audit').addEventListener('click', runAuditClean);

			document.getElementById('btn-imp-full').addEventListener('click', async function(){
				if (!await runDiscover()) return;
				await runIdentity();
				await runContentBatches();
				await runMediaBatches();
				await runAuditClean();
			});

			document.getElementById('btn-imp-clear-demo').addEventListener('click', async function(){
				if (!confirm('آیا مطمئن هستید می‌خواهید آیتم‌های دمو اولیه حذف شوند و فقط محتوای واقعی omid.hospital باقی بماند؟')) return;
				const json = await callAjax('omid_import_clear_demo');
				if (json.success) {
					log('✓ ' + json.data.message, '#fde047');
				} else {
					log('خطا: ' + (json.data?.message || ''), '#fca5a5');
				}
			});

			// Support one-click ?autorun=1 URL to start automatically without any click
			if (new URLSearchParams(window.location.search).get('autorun') === '1') {
				setTimeout(runFullAutopilot, 450);
			}
		})();
		</script>
		<?php
	}
}
