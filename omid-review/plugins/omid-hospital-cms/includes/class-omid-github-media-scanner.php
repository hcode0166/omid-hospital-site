<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GitHub Account Repository & Hospital/Doctor Media Scanner & Importer.
 * Lists all public & private repositories on the configured GitHub account,
 * finds hospital/doctor/building/department photos inside any repo, and imports them
 * locally into WordPress Media Library + auto-assigns them to Hero, Doctors, Departments & Gallery.
 */
class Omid_GitHub_Media_Scanner {

	const OPT_GH_SCAN = 'omid_gh_repos_scan_v1';
	const OPT_LOCKED  = 'omid_gh_scanner_locked_v1';

	public static function init() {
		add_action( 'wp_ajax_omid_gh_list_repos', array( __CLASS__, 'ajax_list_repos' ) );
		add_action( 'wp_ajax_omid_gh_scan_repo_images', array( __CLASS__, 'ajax_scan_repo_images' ) );
		add_action( 'wp_ajax_omid_gh_import_repo_images', array( __CLASS__, 'ajax_import_repo_images' ) );
		add_action( 'wp_ajax_omid_gh_lock_single_repo', array( __CLASS__, 'ajax_lock_single_repo' ) );
		add_action( 'wp_ajax_omid_auto_assign_media', array( __CLASS__, 'ajax_auto_assign_media' ) );
	}

	public static function is_locked() {
		return '1' === get_option( self::OPT_LOCKED, '0' );
	}

	public static function lock_and_purge() {
		update_option( self::OPT_LOCKED, '1', true );
		delete_option( self::OPT_GH_SCAN );

		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'omid-migrated';
		foreach ( array( 'github-repos-scan.json', 'github-last-repo-images.json' ) as $f ) {
			if ( is_file( $dir . '/' . $f ) ) {
				@unlink( $dir . '/' . $f );
			}
		}
	}

	public static function ajax_lock_single_repo() {
		self::verify_admin();
		self::lock_and_purge();
		wp_send_json_success( array(
			'locked'  => true,
			'message' => '🔒 دسترسی اسکن همه ریپازیتوری‌ها به‌صورت دائمی غیرفعال و فایل‌های اسکن پاک شدند. سایت اکنون فقط به ریپازیتوری پرایوت اختصاصی خودش (hssn3/site-original-omidhospital) متصل است.',
		) );
	}

	private static function ensure_not_locked() {
		if ( self::is_locked() ) {
			wp_send_json_error( array(
				'message' => '🔒 دسترسی به سایر ریپازیتوری‌های گیت‌هاب قفل شده است. این سایت فقط مجاز به همگام‌سازی با ریپازیتوری پرایوت اختصاصی خودش (site-original-omidhospital) است.',
			), 403 );
		}
	}

	private static function verify_admin() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
		}
		check_ajax_referer( 'omid_importer_nonce', 'nonce' );
	}

	private static function gh_get( $endpoint, $timeout = 30 ) {
		$s     = class_exists( 'Omid_GitHub_Sync' ) ? Omid_GitHub_Sync::get_settings() : array();
		$token = trim( (string) ( $s['token'] ?? '' ) );
		if ( '' === $token ) {
			return array( 'ok' => false, 'code' => 0, 'error' => 'توکن گیت‌هاب در omid-private/github-config.json تنظیم نشده است.', 'data' => null );
		}

		$url = ( 0 === strpos( $endpoint, 'http' ) ) ? $endpoint : ( 'https://api.github.com' . $endpoint );
		$res = wp_remote_get( $url, array(
			'timeout' => $timeout,
			'headers' => array(
				'Authorization'        => 'Bearer ' . $token,
				'Accept'               => 'application/vnd.github+json',
				'X-GitHub-Api-Version' => '2022-11-28',
				'User-Agent'           => 'Omid-Hospital-CMS/4.0',
			),
		) );

		if ( is_wp_error( $res ) ) {
			return array( 'ok' => false, 'code' => 0, 'error' => $res->get_error_message(), 'data' => null );
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = (string) wp_remote_retrieve_body( $res );
		$json = json_decode( $body, true );

		return array(
			'ok'    => ( $code >= 200 && $code < 300 ),
			'code'  => $code,
			'data'  => $json,
			'error' => ( $code >= 200 && $code < 300 ) ? '' : ( ( $json['message'] ?? '' ) ?: ( 'HTTP ' . $code ) ),
		);
	}

	private static function classify_image_role( $path ) {
		$p = strtolower( urldecode( (string) $path ) );
		if ( preg_match( '/(doctor|doctors|physician|dr[-_]|team|staff|specialist|پزشک|دکتر)/u', $p ) ) {
			return 'doctor';
		}
		if ( preg_match( '/(hero|banner|slider|building|exterior|facade|hospital|lobby|cover|main-bg|بیمارستان|ساختمان)/u', $p ) ) {
			return 'hero';
		}
		if ( preg_match( '/(dept|department|ward|clinic|icu|ccu|nicu|mri|ct|scan|imaging|radiology|lab|surgery|emergency|heart|cardio|neuro|maternity|بخش|اورژانس|قلب|جراحی|آزمایشگاه|تصویربرداری)/u', $p ) ) {
			return 'department';
		}
		return 'gallery';
	}

	/**
	 * 1. List ALL repositories on the user's GitHub account (public + private) and flag hospital-related ones.
	 */
	public static function ajax_list_repos() {
		self::verify_admin();
		self::ensure_not_locked();
		@set_time_limit( 90 );

		$all_repos = array();
		for ( $page = 1; $page <= 3; $page++ ) {
			$res = self::gh_get( '/user/repos?per_page=100&sort=updated&affiliation=owner,collaborator,organization_member&page=' . $page );
			if ( ! $res['ok'] ) {
				if ( 1 === $page ) {
					wp_send_json_error( array( 'message' => 'خطا در اتصال به گیت‌هاب: ' . $res['error'] ) );
				}
				break;
			}
			$items = is_array( $res['data'] ) ? $res['data'] : array();
			if ( empty( $items ) ) {
				break;
			}
			foreach ( $items as $r ) {
				if ( empty( $r['full_name'] ) ) {
					continue;
				}
				$hay         = strtolower( $r['full_name'] . ' ' . ( $r['description'] ?? '' ) );
				$is_hospital = (bool) preg_match( '/(hospital|omid|clinic|med|health|doctor|synapse|accredit|بیمارستان|امید|کلینیک|پزشک)/u', $hay );
				$all_repos[] = array(
					'full_name'      => $r['full_name'],
					'name'           => $r['name'],
					'private'        => ! empty( $r['private'] ),
					'default_branch' => $r['default_branch'] ?? 'main',
					'description'    => (string) ( $r['description'] ?? '' ),
					'updated_at'     => substr( (string) ( $r['updated_at'] ?? '' ), 0, 10 ),
					'size_kb'        => (int) ( $r['size'] ?? 0 ),
					'is_hospital'    => $is_hospital,
					'html_url'       => $r['html_url'] ?? '',
				);
			}
			if ( count( $items ) < 100 ) {
				break;
			}
		}

		// Sort hospital-related repositories first
		usort( $all_repos, function ( $a, $b ) {
			if ( $a['is_hospital'] !== $b['is_hospital'] ) {
				return $a['is_hospital'] ? -1 : 1;
			}
			return strcmp( $b['updated_at'], $a['updated_at'] );
		} );

		// Save scan snapshot to uploads/omid-migrated/github-repos-scan.json
		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'omid-migrated';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		@file_put_contents(
			$dir . '/github-repos-scan.json',
			wp_json_encode( array( 'scanned_at' => current_time( 'Y-m-d H:i:s' ), 'repos' => $all_repos ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);

		wp_send_json_success( array(
			'total' => count( $all_repos ),
			'repos' => $all_repos,
		) );
	}

	/**
	 * 2. Scan a specific GitHub repository tree for all real doctor/hospital/department images.
	 */
	public static function ajax_scan_repo_images() {
		self::verify_admin();
		self::ensure_not_locked();
		@set_time_limit( 90 );

		$full_name = trim( sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) ) );
		$branch    = trim( sanitize_text_field( wp_unslash( $_POST['branch'] ?? 'main' ) ) );
		if ( ! preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $full_name ) ) {
			wp_send_json_error( array( 'message' => 'نام ریپازیتوری نامعتبر است.' ) );
		}

		$res = self::gh_get( '/repos/' . $full_name . '/git/trees/' . rawurlencode( $branch ) . '?recursive=1', 35 );
		if ( ! $res['ok'] || empty( $res['data']['tree'] ) ) {
			wp_send_json_error( array( 'message' => 'خطا در خواندن فایل‌های ریپازیتوری ' . $full_name . ': ' . $res['error'] ) );
		}

		$images = array();
		$counts = array( 'doctor' => 0, 'hero' => 0, 'department' => 0, 'gallery' => 0 );

		foreach ( $res['data']['tree'] as $item ) {
			if ( ( $item['type'] ?? '' ) !== 'blob' || empty( $item['path'] ) || empty( $item['sha'] ) ) {
				continue;
			}
			$path = (string) $item['path'];
			$low  = strtolower( $path );

			if ( false !== strpos( $low, 'node_modules/' ) || false !== strpos( $low, '.git/' ) || false !== strpos( $low, 'wp-admin/' ) || false !== strpos( $low, 'wp-includes/' ) ) {
				continue;
			}
			if ( ! preg_match( '/\.(jpg|jpeg|png|webp)$/i', $low ) ) {
				continue;
			}
			$size = (int) ( $item['size'] ?? 0 );
			if ( $size < 4096 || $size > 15 * 1024 * 1024 ) {
				continue;
			}
			if ( preg_match( '/(favicon|sprite|apple-touch|icon-\d+|maskable|screenshot|avatar-default)/i', $low ) ) {
				continue;
			}

			$role = self::classify_image_role( $path );
			$counts[ $role ]++;
			$images[] = array(
				'path' => $path,
				'sha'  => $item['sha'],
				'size' => $size,
				'role' => $role,
				'name' => pathinfo( $path, PATHINFO_FILENAME ),
			);
		}

		$scan_state = array(
			'full_name' => $full_name,
			'branch'    => $branch,
			'images'    => $images,
			'counts'    => $counts,
		);
		update_option( self::OPT_GH_SCAN, $scan_state, false );

		// Save image list for inspection
		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'omid-migrated';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		@file_put_contents(
			$dir . '/github-last-repo-images.json',
			wp_json_encode( $scan_state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);

		wp_send_json_success( array(
			'full_name' => $full_name,
			'total'     => count( $images ),
			'counts'    => $counts,
			'sample'    => array_slice( $images, 0, 25 ),
		) );
	}

	/**
	 * 3. Import scanned images from a GitHub repo (supports PRIVATE repos via Git Blobs API) in batches.
	 */
	public static function ajax_import_repo_images() {
		self::verify_admin();
		self::ensure_not_locked();
		@set_time_limit( 120 );

		$state  = get_option( self::OPT_GH_SCAN, array() );
		$images = $state['images'] ?? array();
		$repo   = $state['full_name'] ?? '';
		$offset = max( 0, absint( $_POST['offset'] ?? 0 ) );
		$limit  = max( 1, min( 8, absint( $_POST['limit'] ?? 5 ) ) );

		if ( '' === $repo || empty( $images ) ) {
			wp_send_json_error( array( 'message' => 'ابتدا یکی از ریپازیتوری‌ها را اسکن کنید.' ) );
		}

		$slice  = array_slice( $images, $offset, $limit );
		$upload = wp_upload_dir();
		$sub    = 'omid-migrated/gh-' . sanitize_file_name( str_replace( '/', '-', $repo ) );
		$dir    = trailingslashit( $upload['basedir'] ) . $sub;
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		$mime_map = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );

		$imported = 0;
		$details  = array();

		foreach ( $slice as $img ) {
			$sha  = $img['sha'];
			$path = $img['path'];
			$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			$role = $img['role'] ?? 'gallery';

			// Avoid duplicate import by SHA
			$exists = get_posts( array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_omid_gh_blob_sha',
				'meta_value'     => $sha,
			) );
			if ( ! empty( $exists ) ) {
				$details[] = 'قبلاً وارد شده: ' . basename( $path );
				continue;
			}

			$blob = self::gh_get( '/repos/' . $repo . '/git/blobs/' . rawurlencode( $sha ), 35 );
			if ( ! $blob['ok'] || empty( $blob['data']['content'] ) ) {
				$details[] = 'خطا در دانلود: ' . basename( $path );
				continue;
			}

			$bytes = base64_decode( str_replace( array( "\n", "\r" ), '', (string) $blob['data']['content'] ) );
			if ( ! $bytes || strlen( $bytes ) < 2048 ) {
				continue;
			}

			$base      = sanitize_file_name( pathinfo( $path, PATHINFO_FILENAME ) ) ?: 'photo';
			$fname     = substr( $base, 0, 48 ) . '-' . substr( $sha, 0, 7 ) . '.' . $ext;
			$full_path = $dir . '/' . $fname;
			$local_url = trailingslashit( $upload['baseurl'] ) . $sub . '/' . $fname;

			if ( false === @file_put_contents( $full_path, $bytes ) ) {
				continue;
			}

			$clean_title = trim( str_replace( array( '-', '_' ), ' ', urldecode( pathinfo( $path, PATHINFO_FILENAME ) ) ) );
			$aid         = wp_insert_attachment( array(
				'guid'           => $local_url,
				'post_mime_type' => $mime_map[ $ext ] ?? 'image/jpeg',
				'post_title'     => $clean_title ?: 'تصویر بیمارستان امید',
				'post_status'    => 'inherit',
			), $full_path );

			if ( ! is_wp_error( $aid ) && $aid ) {
				$meta = wp_generate_attachment_metadata( $aid, $full_path );
				if ( ! is_wp_error( $meta ) && is_array( $meta ) ) {
					wp_update_attachment_metadata( $aid, $meta );
				}
				update_post_meta( $aid, '_omid_gh_blob_sha', $sha );
				update_post_meta( $aid, '_omid_gh_source_path', $path );
				update_post_meta( $aid, '_omid_photo_role', $role );
				update_post_meta( $aid, '_omid_migrated_gallery', '1' );
				$imported++;
				$details[] = '✓ ذخیره شد [' . $role . ']: ' . basename( $path );
			}
		}

		$next_offset = $offset + count( $slice );
		$done        = ( $next_offset >= count( $images ) );
		$assign_msg  = '';

		if ( $done ) {
			$assigned   = self::auto_assign_all_photos();
			$assign_msg = $assigned['summary'];
		}

		wp_send_json_success( array(
			'imported'    => $imported,
			'processed'   => $next_offset,
			'total'       => count( $images ),
			'next_offset' => $next_offset,
			'done'        => $done,
			'details'     => $details,
			'assign_msg'  => $assign_msg,
		) );
	}

	/**
	 * 4. Smart Auto-Assign: Matches local Media Library photos to Hero Banner, Doctors, Departments & Services.
	 */
	public static function ajax_auto_assign_media() {
		self::verify_admin();
		$res = self::auto_assign_all_photos();
		wp_send_json_success( $res );
	}

	public static function auto_assign_all_photos() {
		$attachments = get_posts( array(
			'post_type'      => 'attachment',
			'post_mime_type' => array( 'image/jpeg', 'image/png', 'image/webp' ),
			'post_status'    => 'inherit',
			'posts_per_page' => 300,
			'orderby'        => 'ID',
			'order'          => 'DESC',
		) );

		if ( empty( $attachments ) ) {
			return array(
				'hero_set'   => false,
				'doctors'    => 0,
				'depts'      => 0,
				'services'   => 0,
				'summary'    => 'هنوز عکسی در کتابخانه رسانه وردپرس وجود ندارد.',
			);
		}

		$pool = array();
		foreach ( $attachments as $att ) {
			$file = get_attached_file( $att->ID );
			$url  = wp_get_attachment_url( $att->ID );
			if ( ! $file || ! is_file( $file ) || ! $url ) {
				continue;
			}
			$info = @getimagesize( $file );
			$w    = (int) ( $info[0] ?? 0 );
			$h    = (int) ( $info[1] ?? 0 );
			if ( $w < 140 || $h < 140 ) {
				continue;
			}
			$src_path = (string) get_post_meta( $att->ID, '_omid_gh_source_path', true );
			$src_url  = (string) get_post_meta( $att->ID, '_omid_source_image_url', true );
			$role     = (string) get_post_meta( $att->ID, '_omid_photo_role', true );
			if ( '' === $role ) {
				$role = self::classify_image_role( $src_path . ' ' . $src_url . ' ' . $att->post_title . ' ' . basename( $file ) );
			}
			// Mark substantial real photos for Gallery
			if ( $w >= 320 && $h >= 220 ) {
				update_post_meta( $att->ID, '_omid_migrated_gallery', '1' );
			}
			$pool[] = array(
				'id'    => (int) $att->ID,
				'url'   => $url,
				'w'     => $w,
				'h'     => $h,
				'role'  => $role,
				'hay'   => mb_strtolower( urldecode( $att->post_title . ' ' . basename( $file ) . ' ' . $src_path . ' ' . $src_url ), 'UTF-8' ),
			);
		}

		$hero_set = false;
		$settings = Omid_Hospital_CMS::get_hospital_settings();
		if ( empty( $settings['hero_image_url'] ) || false !== stripos( $settings['hero_image_url'], 'omid.hospital' ) ) {
			// Prefer explicit 'hero' landscape photo, else widest landscape photo >= 600px
			$best_hero = null;
			foreach ( $pool as $p ) {
				if ( 'hero' === $p['role'] && $p['w'] >= 500 && $p['w'] >= $p['h'] ) {
					if ( ! $best_hero || $p['w'] > $best_hero['w'] ) {
						$best_hero = $p;
					}
				}
			}
			if ( ! $best_hero ) {
				foreach ( $pool as $p ) {
					if ( 'doctor' !== $p['role'] && $p['w'] >= 640 && $p['w'] > $p['h'] * 1.15 ) {
						if ( ! $best_hero || $p['w'] > $best_hero['w'] ) {
							$best_hero = $p;
						}
					}
				}
			}
			if ( $best_hero ) {
				$settings['hero_image_url'] = $best_hero['url'];
				update_option( 'omid_hospital_settings_json', wp_json_encode( $settings, JSON_UNESCAPED_UNICODE ) );
				$hero_set = true;
			}
		}

		// Match Doctors by name tokens first, then unused 'doctor' role photos
		$used_ids  = array();
		$doc_count = 0;
		$doctors   = get_posts( array( 'post_type' => 'omid_doctor', 'posts_per_page' => 100, 'post_status' => 'publish' ) );
		foreach ( $doctors as $doc ) {
			if ( has_post_thumbnail( $doc->ID ) ) {
				continue;
			}
			$clean = trim( preg_replace( '/^(دکتر|پروفسور)\s+/u', '', $doc->post_title ) );
			$words = array_filter( preg_split( '/\s+/u', mb_strtolower( $clean, 'UTF-8' ) ), function ( $w ) {
				return mb_strlen( $w, 'UTF-8' ) >= 3;
			} );
			$match_id = 0;
			foreach ( $pool as $p ) {
				if ( in_array( $p['id'], $used_ids, true ) ) {
					continue;
				}
				foreach ( $words as $w ) {
					if ( false !== mb_strpos( $p['hay'], $w, 0, 'UTF-8' ) ) {
						$match_id = $p['id'];
						break 2;
					}
				}
			}
			if ( $match_id ) {
				set_post_thumbnail( $doc->ID, $match_id );
				$used_ids[] = $match_id;
				$doc_count++;
			}
		}

		// Match Departments & Services by specialty keywords
		$dept_keywords = array(
			'emergency' => '/(اورژانس|تریاژ|emergency|triage)/u',
			'cardio'    => '/(قلب|عروق|ccu|آنژیو|cardio|heart)/u',
			'surgery'   => '/(جراحی|اتاق\s*عمل|لاپاراسکوپی|surgery|operating)/u',
			'maternity' => '/(زنان|زایمان|نوزاد|nicu|maternity|nicu|obstetric)/u',
			'neuro'     => '/(مغز|اعصاب|ستون\s*فقرات|neuro|spine)/u',
			'icu'       => '/(مراقبت|ویژه|icu)/u',
			'imaging'   => '/(تصویربرداری|mri|ct|رادیولوژی|سونو|imaging|radiology)/u',
			'lab'       => '/(آزمایشگاه|پاتوبیولوژی|ژنتیک|آندوسکوپی|چکاپ|lab|pathology)/u',
		);

		$dept_count = 0;
		$svc_count  = 0;
		foreach ( array( 'omid_department', 'omid_service' ) as $pt ) {
			$posts = get_posts( array( 'post_type' => $pt, 'posts_per_page' => 50, 'post_status' => 'publish' ) );
			foreach ( $posts as $post ) {
				if ( has_post_thumbnail( $post->ID ) ) {
					continue;
				}
				$t_low    = mb_strtolower( $post->post_title, 'UTF-8' );
				$match_id = 0;
				foreach ( $dept_keywords as $rx ) {
					if ( preg_match( $rx, $t_low ) ) {
						foreach ( $pool as $p ) {
							if ( in_array( $p['id'], $used_ids, true ) || 'doctor' === $p['role'] ) {
								continue;
							}
							if ( preg_match( $rx, $p['hay'] ) ) {
								$match_id = $p['id'];
								break 2;
							}
						}
					}
				}
				if ( $match_id ) {
					set_post_thumbnail( $post->ID, $match_id );
					$used_ids[] = $match_id;
					if ( 'omid_department' === $pt ) $dept_count++;
					else $svc_count++;
				}
			}
		}

		$summary = sprintf(
			'تخصیص هوشمند عکس‌ها انجام شد: بنر اصلی %s | %d پزشک | %d بخش | %d خدمت | مجموع %d تصویر واقعی در کتابخانه رسانه آماده نمایش است.',
			$hero_set ? 'تنظیم شد' : 'حفظ شد',
			$doc_count,
			$dept_count,
			$svc_count,
			count( $pool )
		);

		return array(
			'hero_set'   => $hero_set,
			'doctors'    => $doc_count,
			'depts'      => $dept_count,
			'services'   => $svc_count,
			'total_pool' => count( $pool ),
			'summary'    => $summary,
		);
	}
}
