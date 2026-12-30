<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_GitHub_Sync {

	const OPTION_META = 'omid_github_sync_meta';
	const OPTION_LOGS = 'omid_github_sync_logs';

	public static function init() {
		add_action( 'admin_post_omid_github_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_omid_github_ensure_repo', array( __CLASS__, 'handle_ensure_repo' ) );
		add_action( 'admin_post_omid_github_push_all', array( __CLASS__, 'handle_push_all' ) );
		add_action( 'admin_post_omid_github_import_source', array( __CLASS__, 'handle_import_source' ) );
		add_action( 'admin_post_omid_github_full_bootstrap', array( __CLASS__, 'handle_full_bootstrap' ) );
	}

	/**
	 * Secure secret file outside public_html so GitHub PAT is never pushed to GitHub.
	 */
	private static function secret_file_path() {
		$wp_root  = rtrim( ABSPATH, '/\\' );
		$pub_html = dirname( $wp_root );
		$home_dir = dirname( $pub_html );
		return $home_dir . '/omid-private/github-config.json';
	}

	private static function read_secret_file() {
		$path = self::secret_file_path();
		if ( @is_readable( $path ) ) {
			$raw = @file_get_contents( $path );
			if ( $raw ) {
				$data = json_decode( $raw, true );
				if ( is_array( $data ) ) {
					return $data;
				}
			}
		}
		return array();
	}

	private static function write_secret_file( $data ) {
		$path = self::secret_file_path();
		$dir  = dirname( $path );
		if ( ! @is_dir( $dir ) ) {
			@wp_mkdir_p( $dir );
		}
		$json = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return ( false !== @file_put_contents( $path, $json ) );
	}

	public static function get_settings() {
		$meta   = get_option( self::OPTION_META, array() );
		$secret = self::read_secret_file();
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}

		$defaults = array(
			'token'              => '',
			'owner'              => 'hssn3',
			'repo_owner'         => 'hssn3',
			'repo_name'          => 'site-original-omidhospital',
			'branch'             => 'main',
			'visibility'         => 'private',
			'is_private'         => true,
			'source_repo'        => 'hssn3/hospital-accreditation-platform',
			'repo_description'   => 'Omid Hospital Official WordPress CMS v4.0, Clinical Theme, Accreditation Platform & Media Assets',
			'repo_url'           => '',
			'last_sync_at'       => '',
			'last_push'          => '',
			'last_commit_sha'    => '',
			'last_commit_url'    => '',
			'source_imported_at' => '',
			'source_app_url'     => '',
		);

		$merged = wp_parse_args( $meta, $defaults );

		// Secret file outside public_html always takes precedence
		foreach ( array( 'token', 'owner', 'repo_name', 'branch', 'visibility', 'source_repo', 'repo_description' ) as $k ) {
			if ( ! empty( $secret[ $k ] ) ) {
				$merged[ $k ] = $secret[ $k ];
			}
		}

		// Sync aliases for dashboard compatibility
		$merged['repo_owner'] = $merged['owner'];
		$merged['is_private'] = ( 'private' === $merged['visibility'] );
		$merged['last_push']  = $merged['last_sync_at'];

		return $merged;
	}

	private static function save_meta( $updates ) {
		$meta = get_option( self::OPTION_META, array() );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		unset( $updates['token'] );
		$merged = array_merge( $meta, $updates );
		update_option( self::OPTION_META, $merged );
	}

	private static function append_log( $entry ) {
		$logs = get_option( self::OPTION_LOGS, array() );
		if ( ! is_array( $logs ) ) {
			$logs = array();
		}
		array_unshift( $logs, $entry );
		$logs = array_slice( $logs, 0, 25 );
		update_option( self::OPTION_LOGS, $logs );
	}

	private static function api_request( $method, $endpoint, $token, $body = null, $timeout = 45 ) {
		$url  = ( 0 === strpos( $endpoint, 'http' ) ) ? $endpoint : 'https://api.github.com' . $endpoint;
		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => $timeout,
			'headers' => array(
				'Authorization'        => 'Bearer ' . trim( $token ),
				'Accept'               => 'application/vnd.github+json',
				'X-GitHub-Api-Version' => '2022-11-28',
				'User-Agent'           => 'Omid-Hospital-WordPress-CMS/1.0',
			),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}

		$res = wp_remote_request( $url, $args );
		if ( is_wp_error( $res ) ) {
			return array( 'ok' => false, 'code' => 0, 'error' => $res->get_error_message(), 'data' => null );
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$raw  = wp_remote_retrieve_body( $res );
		$json = json_decode( $raw, true );

		if ( $code >= 200 && $code < 300 ) {
			return array( 'ok' => true, 'code' => $code, 'data' => $json, 'raw' => $raw );
		}

		$msg = ( is_array( $json ) && ! empty( $json['message'] ) ) ? $json['message'] : ( 'HTTP ' . $code );
		if ( is_array( $json ) && ! empty( $json['errors'] ) ) {
			$msg .= ' — ' . wp_json_encode( $json['errors'], JSON_UNESCAPED_UNICODE );
		}
		return array( 'ok' => false, 'code' => $code, 'error' => $msg, 'data' => $json );
	}

	private static function sanitize_repo_slug( $name ) {
		$name = strtolower( trim( $name ) );
		$name = preg_replace( '/[^a-z0-9._-]+/', '-', $name );
		$name = trim( $name, '-.' );
		return $name ?: 'site-original-omidhospital';
	}

	/**
	 * Create or verify the private GitHub repository.
	 * Supports both Classic PATs and Single-Repo Fine-Grained PATs (github_pat_...) without requiring /user scope.
	 */
	public static function ensure_private_repository( $settings = null ) {
		$s = $settings ?: self::get_settings();
		if ( empty( $s['token'] ) ) {
			return array( 'ok' => false, 'error' => 'توکن گیت‌هاب تنظیم نشده است.' );
		}

		$owner   = trim( (string) ( $s['owner'] ?? '' ) );
		$repo    = self::sanitize_repo_slug( $s['repo_name'] );
		$created = false;

		// Only call /user if owner is missing (Fine-Grained single-repo PATs work directly on /repos/{owner}/{repo})
		if ( '' === $owner ) {
			$user_res = self::api_request( 'GET', '/user', $s['token'] );
			if ( ! $user_res['ok'] || empty( $user_res['data']['login'] ) ) {
				return array( 'ok' => false, 'error' => 'خطا در احراز هویت توکن گیت‌هاب: ' . $user_res['error'] );
			}
			$owner = $user_res['data']['login'];
		}

		$check = self::api_request( 'GET', '/repos/' . rawurlencode( $owner ) . '/' . rawurlencode( $repo ), $s['token'] );

		if ( $check['ok'] ) {
			$repo_data = $check['data'];
			if ( empty( $repo_data['private'] ) ) {
				self::api_request( 'PATCH', '/repos/' . rawurlencode( $owner ) . '/' . rawurlencode( $repo ), $s['token'], array( 'private' => true ) );
			}
		} elseif ( 404 === $check['code'] ) {
			// Verify authenticated login before creating if needed
			$user_res = self::api_request( 'GET', '/user', $s['token'] );
			if ( $user_res['ok'] && ! empty( $user_res['data']['login'] ) ) {
				$owner = $user_res['data']['login'];
			}
			$create = self::api_request( 'POST', '/user/repos', $s['token'], array(
				'name'        => $repo,
				'description' => $s['repo_description'],
				'private'     => true,
				'auto_init'   => true,
			) );
			if ( ! $create['ok'] ) {
				return array( 'ok' => false, 'error' => 'خطا در ساخت ریپازیتوری پرایوت (اگر از Fine-Grained PAT استفاده می‌کنید، ابتدا ریپوی پرایوت ' . $owner . '/' . $repo . ' را در گیت‌هاب بسازید): ' . $create['error'] );
			}
			$repo_data = $create['data'];
			$created   = true;
			sleep( 1 );
		} else {
			return array( 'ok' => false, 'error' => 'خطا در بررسی ریپازیتوری ' . $owner . '/' . $repo . ': ' . $check['error'] );
		}

		$branch                     = ! empty( $repo_data['default_branch'] ) ? $repo_data['default_branch'] : 'main';
		$secret                     = self::read_secret_file();
		$secret['owner']            = $owner;
		$secret['repo_name']        = $repo;
		$secret['branch']           = $branch;
		$secret['token']            = $s['token'];
		$secret['visibility']       = 'private';
		$secret['source_repo']      = $s['source_repo'];
		$secret['repo_description'] = $s['repo_description'];
		self::write_secret_file( $secret );

		$html_url = ! empty( $repo_data['html_url'] ) ? $repo_data['html_url'] : ( 'https://github.com/' . $owner . '/' . $repo );
		self::save_meta( array(
			'owner'     => $owner,
			'repo_name' => $repo,
			'branch'    => $branch,
			'repo_url'  => $html_url,
		) );

		return array(
			'ok'      => true,
			'created' => $created,
			'owner'   => $owner,
			'repo'    => $repo,
			'branch'  => $branch,
			'url'     => $html_url,
		);
	}

	/**
	 * Collect all project code & media files (strictly excluding secrets, wp-config, logs).
	 */
	public static function collect_project_files( $scopes = array( 'theme', 'plugin', 'uploads', 'config', 'accreditation_app' ) ) {
		$wp_root = rtrim( ABSPATH, '/\\' );
		$files   = array();

		$exclude_names = array(
			'.DS_Store', 'Thumbs.db', 'wp-config.php', 'wp-config-sample.php',
			'debug.log', 'error_log', '.env', 'github-config.json',
		);
		$exclude_exts = array( 'bak', 'log', 'tmp', 'swp', 'sql' );

		$scan_dirs = array();
		if ( in_array( 'theme', $scopes, true ) ) {
			$scan_dirs['wp-content/themes/omid-hospital'] = $wp_root . '/wp-content/themes/omid-hospital';
		}
		if ( in_array( 'plugin', $scopes, true ) ) {
			$scan_dirs['wp-content/plugins/omid-hospital-cms'] = $wp_root . '/wp-content/plugins/omid-hospital-cms';
		}
		if ( in_array( 'uploads', $scopes, true ) ) {
			$scan_dirs['wp-content/uploads'] = $wp_root . '/wp-content/uploads';
		}
		if ( in_array( 'accreditation_app', $scopes, true ) && is_dir( $wp_root . '/accreditation-app' ) ) {
			$scan_dirs['accreditation-app'] = $wp_root . '/accreditation-app';
		}

		foreach ( $scan_dirs as $prefix => $dir_path ) {
			if ( ! is_dir( $dir_path ) ) {
				continue;
			}
			$it = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $dir_path, RecursiveDirectoryIterator::SKIP_DOTS )
			);
			foreach ( $it as $file_info ) {
				if ( ! $file_info->isFile() ) {
					continue;
				}
				$basename = $file_info->getFilename();
				$ext      = strtolower( pathinfo( $basename, PATHINFO_EXTENSION ) );
				if ( in_array( $basename, $exclude_names, true ) || in_array( $ext, $exclude_exts, true ) ) {
					continue;
				}
				if ( false !== stripos( $basename, 'secret' ) || false !== stripos( $basename, '.bak' ) ) {
					continue;
				}
				$full = $file_info->getPathname();
				if ( false !== strpos( $full, '/.git/' ) || false !== strpos( $full, '/node_modules/' ) ) {
					continue;
				}
				if ( $file_info->getSize() > 25 * 1024 * 1024 ) {
					continue;
				}
				$rel       = ltrim( str_replace( '\\', '/', substr( $full, strlen( $dir_path ) ) ), '/' );
				$repo_path = $prefix . '/' . $rel;
				$is_image  = in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'avif' ), true );
				$files[ $repo_path ] = array(
					'disk_path' => $full,
					'size'      => $file_info->getSize(),
					'is_image'  => $is_image,
				);
			}
		}

		if ( in_array( 'config', $scopes, true ) && is_file( $wp_root . '/.htaccess' ) ) {
			$files['.htaccess'] = array(
				'disk_path' => $wp_root . '/.htaccess',
				'size'      => filesize( $wp_root . '/.htaccess' ),
				'is_image'  => false,
			);
		}

		return $files;
	}

	/**
	 * Push all project code, images, and changes as an atomic commit to the Private GitHub Repo.
	 */
	public static function push_project_to_github( $commit_message = '', $scopes = array( 'theme', 'plugin', 'uploads', 'config', 'accreditation_app' ) ) {
		@set_time_limit( 300 );
		@ini_set( 'memory_limit', '512M' );

		$s         = self::get_settings();
		$repo_info = self::ensure_private_repository( $s );
		if ( ! $repo_info['ok'] ) {
			return $repo_info;
		}

		$token  = $s['token'];
		$owner  = $repo_info['owner'];
		$repo   = $repo_info['repo'];
		$branch = $repo_info['branch'];
		$base   = '/repos/' . rawurlencode( $owner ) . '/' . rawurlencode( $repo );

		$ref_res = self::api_request( 'GET', $base . '/git/ref/heads/' . rawurlencode( $branch ), $token );
		if ( ! $ref_res['ok'] || empty( $ref_res['data']['object']['sha'] ) ) {
			return array( 'ok' => false, 'error' => 'خطا در دریافت شاخه ' . $branch . ': ' . $ref_res['error'] );
		}
		$head_sha = $ref_res['data']['object']['sha'];

		$commit_res = self::api_request( 'GET', $base . '/git/commits/' . $head_sha, $token );
		if ( ! $commit_res['ok'] || empty( $commit_res['data']['tree']['sha'] ) ) {
			return array( 'ok' => false, 'error' => 'خطا در خواندن آخرین کامیت: ' . $commit_res['error'] );
		}
		$base_tree_sha = $commit_res['data']['tree']['sha'];

		$remote_shas = array();
		$tree_res    = self::api_request( 'GET', $base . '/git/trees/' . $base_tree_sha . '?recursive=1', $token );
		if ( $tree_res['ok'] && ! empty( $tree_res['data']['tree'] ) ) {
			foreach ( $tree_res['data']['tree'] as $item ) {
				if ( isset( $item['type'], $item['path'], $item['sha'] ) && 'blob' === $item['type'] ) {
					$remote_shas[ $item['path'] ] = $item['sha'];
				}
			}
		}

		$local_files = self::collect_project_files( $scopes );

		$theme_obj     = wp_get_theme();
		$theme_ver     = $theme_obj->get( 'Version' ) ?: '4.0.0';
		$cms_ver       = defined( 'OMID_CMS_VERSION' ) ? OMID_CMS_VERSION : '3.0.0';
		$virtual_files = array(
			'.gitignore'         => "wp-config.php\n*.bak\n*.log\n.env\nomid-private/\nnode_modules/\n.DS_Store\n",
			'README.md'          => "# Omid Hospital Official WordPress CMS (`" . $repo . "`)\n\n"
				. "- **Live URL:** " . home_url( '/' ) . "\n"
				. "- **Theme Version:** " . $theme_ver . "\n"
				. "- **CMS Plugin Version:** " . $cms_ver . "\n"
				. "- **Reference Accreditation Repo:** https://github.com/" . $s['source_repo'] . "\n"
				. "- **Visibility:** Private\n"
				. "- **Last Sync:** " . gmdate( 'Y-m-d H:i:s' ) . " UTC\n\n"
				. "Includes custom clinical theme (`wp-content/themes/omid-hospital`), hospital CMS plugin (`wp-content/plugins/omid-hospital-cms`), uploaded images/media (`wp-content/uploads`), and accreditation platform assets (`accreditation-app`).\n",
			'omid-manifest.json' => wp_json_encode( array(
				'site_url'       => home_url( '/' ),
				'synced_at_utc'  => gmdate( 'c' ),
				'wp_version'     => get_bloginfo( 'version' ),
				'active_theme'   => $theme_obj->get( 'Name' ),
				'theme_version'  => $theme_ver,
				'cms_version'    => $cms_ver,
				'departments'    => (int) wp_count_posts( 'omid_department' )->publish,
				'doctors'        => (int) wp_count_posts( 'omid_doctor' )->publish,
				'accreditations' => (int) wp_count_posts( 'omid_accreditation' )->publish,
			), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
		);

		$tree_entries = array();
		$uploaded_cnt = 0;
		$reused_cnt   = 0;
		$images_cnt   = 0;

		foreach ( $local_files as $repo_path => $meta ) {
			$raw = @file_get_contents( $meta['disk_path'] );
			if ( false === $raw ) {
				continue;
			}
			// Never push files containing GitHub PATs (Classic or Fine-Grained)
			if ( ! $meta['is_image'] && preg_match( '/(ghp_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{20,})/', $raw ) ) {
				continue;
			}
			if ( $meta['is_image'] ) {
				$images_cnt++;
			}

			$local_sha = sha1( 'blob ' . strlen( $raw ) . "\0" . $raw );
			if ( isset( $remote_shas[ $repo_path ] ) && $remote_shas[ $repo_path ] === $local_sha ) {
				$blob_sha = $local_sha;
				$reused_cnt++;
			} else {
				$blob_res = self::api_request( 'POST', $base . '/git/blobs', $token, array(
					'content'  => base64_encode( $raw ),
					'encoding' => 'base64',
				) );
				if ( ! $blob_res['ok'] || empty( $blob_res['data']['sha'] ) ) {
					return array( 'ok' => false, 'error' => 'خطا در آپلود فایل ' . $repo_path . ': ' . $blob_res['error'] );
				}
				$blob_sha = $blob_res['data']['sha'];
				$uploaded_cnt++;
			}

			$tree_entries[] = array(
				'path' => $repo_path,
				'mode' => '100644',
				'type' => 'blob',
				'sha'  => $blob_sha,
			);
		}

		foreach ( $virtual_files as $vpath => $vcontent ) {
			$local_sha = sha1( 'blob ' . strlen( $vcontent ) . "\0" . $vcontent );
			if ( isset( $remote_shas[ $vpath ] ) && $remote_shas[ $vpath ] === $local_sha ) {
				$blob_sha = $local_sha;
				$reused_cnt++;
			} else {
				$blob_res = self::api_request( 'POST', $base . '/git/blobs', $token, array(
					'content'  => base64_encode( $vcontent ),
					'encoding' => 'base64',
				) );
				if ( ! $blob_res['ok'] || empty( $blob_res['data']['sha'] ) ) {
					return array( 'ok' => false, 'error' => 'خطا در آپلود ' . $vpath . ': ' . $blob_res['error'] );
				}
				$blob_sha = $blob_res['data']['sha'];
				$uploaded_cnt++;
			}
			$tree_entries[] = array(
				'path' => $vpath,
				'mode' => '100644',
				'type' => 'blob',
				'sha'  => $blob_sha,
			);
		}

		$new_tree_res = self::api_request( 'POST', $base . '/git/trees', $token, array(
			'tree' => $tree_entries,
		) );
		if ( ! $new_tree_res['ok'] || empty( $new_tree_res['data']['sha'] ) ) {
			return array( 'ok' => false, 'error' => 'خطا در ساخت Tree گیت‌هاب: ' . $new_tree_res['error'] );
		}
		$new_tree_sha = $new_tree_res['data']['sha'];

		$msg = trim( $commit_message );
		if ( '' === $msg ) {
			$msg = 'Deploy Omid Hospital CMS & Media (' . gmdate( 'Y-m-d H:i' ) . ' UTC)';
		}
		$new_commit_res = self::api_request( 'POST', $base . '/git/commits', $token, array(
			'message' => $msg,
			'tree'    => $new_tree_sha,
			'parents' => array( $head_sha ),
		) );
		if ( ! $new_commit_res['ok'] || empty( $new_commit_res['data']['sha'] ) ) {
			return array( 'ok' => false, 'error' => 'خطا در ثبت کامیت: ' . $new_commit_res['error'] );
		}
		$new_commit_sha = $new_commit_res['data']['sha'];

		$upd_res = self::api_request( 'PATCH', $base . '/git/refs/heads/' . rawurlencode( $branch ), $token, array(
			'sha'   => $new_commit_sha,
			'force' => false,
		) );
		if ( ! $upd_res['ok'] ) {
			return array( 'ok' => false, 'error' => 'خطا در به‌روزرسانی شاخه ' . $branch . ': ' . $upd_res['error'] );
		}

		$commit_url = 'https://github.com/' . $owner . '/' . $repo . '/commit/' . $new_commit_sha;
		$now_str    = current_time( 'Y-m-d H:i:s' );

		self::save_meta( array(
			'last_sync_at'    => $now_str,
			'last_commit_sha' => substr( $new_commit_sha, 0, 8 ),
			'last_commit_url' => $commit_url,
			'repo_url'        => 'https://github.com/' . $owner . '/' . $repo,
		) );

		self::append_log( array(
			'time'     => $now_str,
			'sha'      => substr( $new_commit_sha, 0, 8 ),
			'url'      => $commit_url,
			'message'  => $msg,
			'uploaded' => $uploaded_cnt,
			'reused'   => $reused_cnt,
			'images'   => $images_cnt,
			'total'    => count( $tree_entries ),
			'status'   => 'success',
		) );

		return array(
			'ok'       => true,
			'sha'      => substr( $new_commit_sha, 0, 8 ),
			'url'      => $commit_url,
			'uploaded' => $uploaded_cnt,
			'reused'   => $reused_cnt,
			'images'   => $images_cnt,
			'total'    => count( $tree_entries ),
		);
	}

	/**
	 * Download & extract hssn3/hospital-accreditation-platform into /omid/accreditation-app/
	 */
	public static function import_source_repository() {
		@set_time_limit( 240 );
		$s      = self::get_settings();
		$source = trim( $s['source_repo'], '/ ' );
		$source = preg_replace( '#^https?://github\.com/#i', '', $source );
		$source = preg_replace( '#\.git$#i', '', $source );

		if ( false === strpos( $source, '/' ) ) {
			return array( 'ok' => false, 'error' => 'فرمت ریپازیتوری مرجع باید owner/repo باشد.' );
		}

		$headers = array(
			'Accept'               => 'application/vnd.github+json',
			'X-GitHub-Api-Version' => '2022-11-28',
			'User-Agent'           => 'Omid-Hospital-WordPress-CMS/1.0',
		);
		if ( ! empty( $s['token'] ) ) {
			$headers['Authorization'] = 'Bearer ' . trim( $s['token'] );
		}

		$zip_url = 'https://api.github.com/repos/' . $source . '/zipball';
		$res     = wp_remote_get( $zip_url, array(
			'timeout'     => 120,
			'redirection' => 5,
			'headers'     => $headers,
		) );

		if ( is_wp_error( $res ) ) {
			return array( 'ok' => false, 'error' => 'خطا در دانلود ریپازیتوری مرجع: ' . $res->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code < 200 || $code >= 300 ) {
			return array( 'ok' => false, 'error' => 'گیت‌هاب کد خطای HTTP ' . $code . ' برای ریپازیتوری مرجع برگرداند.' );
		}

		$zip_bytes = wp_remote_retrieve_body( $res );
		if ( empty( $zip_bytes ) ) {
			return array( 'ok' => false, 'error' => 'فایل آرشیو دریافت‌شده خالی است.' );
		}

		if ( ! class_exists( 'ZipArchive' ) ) {
			return array( 'ok' => false, 'error' => 'افزونه PHP ZipArchive روی سرور فعال نیست.' );
		}

		$tmp_zip = wp_tempnam( 'omid-source-repo.zip' );
		file_put_contents( $tmp_zip, $zip_bytes );

		$dest_dir = rtrim( ABSPATH, '/\\' ) . '/accreditation-app';
		if ( ! is_dir( $dest_dir ) ) {
			wp_mkdir_p( $dest_dir );
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp_zip ) ) {
			@unlink( $tmp_zip );
			return array( 'ok' => false, 'error' => 'امکان باز کردن فایل zip وجود ندارد.' );
		}

		$extracted = 0;
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$entry = $zip->getNameIndex( $i );
			if ( false === $entry ) {
				continue;
			}
			$slash = strpos( $entry, '/' );
			if ( false === $slash ) {
				continue;
			}
			$rel = substr( $entry, $slash + 1 );
			if ( '' === $rel || false !== strpos( $rel, '..' ) ) {
				continue;
			}
			$target = $dest_dir . '/' . $rel;
			if ( '/' === substr( $entry, -1 ) ) {
				wp_mkdir_p( $target );
				continue;
			}
			wp_mkdir_p( dirname( $target ) );
			$stream = $zip->getStream( $entry );
			if ( $stream ) {
				$out = fopen( $target, 'wb' );
				if ( $out ) {
					stream_copy_to_stream( $stream, $out );
					fclose( $out );
					$extracted++;
				}
				fclose( $stream );
			}
		}

		$zip->close();
		@unlink( $tmp_zip );

		$app_url = home_url( '/accreditation-app/' );
		self::save_meta( array(
			'source_imported_at' => current_time( 'Y-m-d H:i:s' ),
			'source_app_url'     => $app_url,
		) );

		return array(
			'ok'        => true,
			'extracted' => $extracted,
			'app_url'   => $app_url,
		);
	}

	public static function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'omid_github_save_settings' );

		$current     = self::get_settings();
		$token_input = isset( $_POST['github_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['github_token'] ) ) ) : '';
		$repo_name   = isset( $_POST['repo_name'] ) ? self::sanitize_repo_slug( wp_unslash( $_POST['repo_name'] ) ) : $current['repo_name'];
		$branch      = isset( $_POST['branch'] ) ? sanitize_text_field( wp_unslash( $_POST['branch'] ) ) : 'main';
		$source_repo = isset( $_POST['source_repo'] ) ? sanitize_text_field( wp_unslash( $_POST['source_repo'] ) ) : $current['source_repo'];
		$desc        = isset( $_POST['repo_description'] ) ? sanitize_text_field( wp_unslash( $_POST['repo_description'] ) ) : $current['repo_description'];

		$final_token = ( '' !== $token_input ) ? $token_input : $current['token'];

		$secret_payload = array(
			'token'            => $final_token,
			'owner'            => $current['owner'],
			'repo_name'        => $repo_name,
			'branch'           => $branch ?: 'main',
			'visibility'       => 'private',
			'source_repo'      => $source_repo,
			'repo_description' => $desc,
			'updated_at'       => gmdate( 'c' ),
		);

		self::write_secret_file( $secret_payload );
		self::save_meta( array(
			'repo_name'        => $repo_name,
			'branch'           => $branch ?: 'main',
			'source_repo'      => $source_repo,
			'repo_description' => $desc,
		) );

		wp_safe_redirect( add_query_arg( array( 'page' => 'omid-github-sync', 'notice' => 'saved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_ensure_repo() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'omid_github_ensure_repo' );

		$res = self::ensure_private_repository();
		set_transient( 'omid_gh_flash_' . get_current_user_id(), $res, 60 );
		wp_safe_redirect( add_query_arg( array( 'page' => 'omid-github-sync', 'notice' => 'ensure' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_push_all() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'omid_github_push_all' );

		$msg    = isset( $_POST['commit_message'] ) ? sanitize_text_field( wp_unslash( $_POST['commit_message'] ) ) : '';
		$scopes = ( isset( $_POST['scopes'] ) && is_array( $_POST['scopes'] ) )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['scopes'] ) )
			: array( 'theme', 'plugin', 'uploads', 'config', 'accreditation_app' );

		$res = self::push_project_to_github( $msg, $scopes );
		set_transient( 'omid_gh_flash_' . get_current_user_id(), $res, 60 );
		wp_safe_redirect( add_query_arg( array( 'page' => 'omid-github-sync', 'notice' => 'push' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_import_source() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'omid_github_import_source' );

		$res = self::import_source_repository();
		set_transient( 'omid_gh_flash_' . get_current_user_id(), $res, 60 );
		wp_safe_redirect( add_query_arg( array( 'page' => 'omid-github-sync', 'notice' => 'import' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_full_bootstrap() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'omid_github_full_bootstrap' );

		// 1. Ensure Private Repository exists
		$repo_res = self::ensure_private_repository();
		if ( ! $repo_res['ok'] ) {
			set_transient( 'omid_gh_flash_' . get_current_user_id(), $repo_res, 60 );
			wp_safe_redirect( add_query_arg( array( 'page' => 'omid-github-sync', 'notice' => 'bootstrap' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		// 2. Import reference hospital-accreditation-platform repository
		$imp_res = self::import_source_repository();

		// 3. Push full project (code + images + accreditation app) to Private GitHub Repo
		$push_res = self::push_project_to_github(
			'Release v4.0: Omid Hospital Clinical Theme, WordPress CMS, Accreditation Platform & Media',
			array( 'theme', 'plugin', 'uploads', 'config', 'accreditation_app' )
		);

		if ( $push_res['ok'] ) {
			$push_res['bootstrap_summary'] = sprintf(
				'ریپوی پرایوت %s آماده شد | فایل‌های پروژه مرجع: %d | فایل‌های پوش‌شده به گیت‌هاب: %d',
				$repo_res['url'],
				! empty( $imp_res['extracted'] ) ? (int) $imp_res['extracted'] : 0,
				(int) $push_res['total']
			);
		}

		set_transient( 'omid_gh_flash_' . get_current_user_id(), $push_res, 60 );
		wp_safe_redirect( add_query_arg( array( 'page' => 'omid-github-sync', 'notice' => 'bootstrap' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render_admin_page() {
		$s     = self::get_settings();
		$logs  = get_option( self::OPTION_LOGS, array() );
		$flash = get_transient( 'omid_gh_flash_' . get_current_user_id() );
		if ( false !== $flash ) {
			delete_transient( 'omid_gh_flash_' . get_current_user_id() );
		}

		$scan        = self::collect_project_files( array( 'theme', 'plugin', 'uploads', 'config', 'accreditation_app' ) );
		$img_count   = 0;
		$total_bytes = 0;
		foreach ( $scan as $f ) {
			if ( $f['is_image'] ) {
				$img_count++;
			}
			$total_bytes += (int) $f['size'];
		}
		$masked_token = ! empty( $s['token'] ) ? ( substr( $s['token'], 0, 8 ) . str_repeat( '•', 20 ) . substr( $s['token'], -4 ) ) : '';
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>🔒 همگام‌سازی گیت‌هاب پرایوت و مدیریت ریپازیتوری پروژه</h1>
					<p>ایجاد خودکار ریپازیتوری پرایوت <strong><?php echo esc_html( $s['repo_name'] ); ?></strong> و ارسال تمام کدها، تصاویر و تغییرات پس از هر مرحله دولوپ</p>
				</div>
				<div>
					<?php if ( ! empty( $s['repo_url'] ) ) : ?>
						<a href="<?php echo esc_url( $s['repo_url'] ); ?>" target="_blank" class="omid-btn omid-btn-outline">🔗 باز کردن ریپازیتوری در گیت‌هاب</a>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( isset( $_GET['notice'] ) && 'saved' === $_GET['notice'] ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>تنظیمات و توکن گیت‌هاب با موفقیت ذخیره شد (در مسیر امن خارج از public_html).</strong></p></div>
			<?php endif; ?>

			<?php if ( is_array( $flash ) ) : ?>
				<?php if ( ! empty( $flash['ok'] ) ) : ?>
					<div class="notice notice-success is-dismissible">
						<p>
							<strong>عملیات با موفقیت انجام شد!</strong>
							<?php if ( ! empty( $flash['bootstrap_summary'] ) ) : ?>
								<?php echo esc_html( $flash['bootstrap_summary'] ); ?> —
								<a href="<?php echo esc_url( $flash['url'] ); ?>" target="_blank">مشاهده کامیت در گیت‌هاب</a>
							<?php elseif ( ! empty( $flash['created'] ) ) : ?>
								ریپازیتوری پرایوت جدید ساخته شد: <a href="<?php echo esc_url( $flash['url'] ); ?>" target="_blank"><?php echo esc_html( $flash['url'] ); ?></a>
							<?php elseif ( ! empty( $flash['sha'] ) ) : ?>
								کامیت جدید <code><?php echo esc_html( $flash['sha'] ); ?></code> ثبت شد (<?php echo intval( $flash['uploaded'] ); ?> فایل جدید/تغییریافته، <?php echo intval( $flash['images'] ); ?> تصویر، مجموع <?php echo intval( $flash['total'] ); ?> فایل) —
								<a href="<?php echo esc_url( $flash['url'] ); ?>" target="_blank">مشاهده کامیت در گیت‌هاب</a>
							<?php elseif ( ! empty( $flash['extracted'] ) ) : ?>
								تعداد <?php echo intval( $flash['extracted'] ); ?> فایل از ریپازیتوری مرجع دریافت شد:
								<a href="<?php echo esc_url( $flash['app_url'] ); ?>" target="_blank"><?php echo esc_html( $flash['app_url'] ); ?></a>
							<?php elseif ( ! empty( $flash['url'] ) ) : ?>
								اتصال به ریپازیتوری پرایوت تایید شد: <a href="<?php echo esc_url( $flash['url'] ); ?>" target="_blank"><?php echo esc_html( $flash['url'] ); ?></a>
							<?php endif; ?>
						</p>
					</div>
				<?php else : ?>
					<div class="notice notice-error is-dismissible"><p><strong>خطا:</strong> <?php echo esc_html( $flash['error'] ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>

			<div class="omid-stats-grid">
				<div class="omid-stat-card">
					<div class="omid-stat-label">فایل‌های آماده ارسال (کد + قالب + افزونه)</div>
					<div class="omid-stat-val"><?php echo intval( count( $scan ) ); ?></div>
					<span class="omid-badge omid-badge-blue">حجم کل: <?php echo esc_html( size_format( $total_bytes ) ); ?></span>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">تعداد تصاویر و مدیاهای پروژه</div>
					<div class="omid-stat-val"><?php echo intval( $img_count ); ?></div>
					<span class="omid-badge omid-badge-green">شامل uploads + تصاویر قالب</span>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">حالت انتشار گیت‌هاب</div>
					<div class="omid-stat-val" style="font-size:22px;">🔒 Private</div>
					<span class="omid-badge omid-badge-green" dir="ltr"><?php echo esc_html( $s['repo_name'] ); ?></span>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">آخرین همگام‌سازی موفق</div>
					<div class="omid-stat-val" style="font-size:16px;"><?php echo ! empty( $s['last_sync_at'] ) ? esc_html( $s['last_sync_at'] ) : 'هنوز پوش نشده'; ?></div>
					<?php if ( ! empty( $s['last_commit_url'] ) ) : ?>
						<a href="<?php echo esc_url( $s['last_commit_url'] ); ?>" target="_blank">کامیت <?php echo esc_html( $s['last_commit_sha'] ); ?> ←</a>
					<?php endif; ?>
				</div>
			</div>

			<div class="omid-card">
				<h2>🚀 انتشار کد، تصاویر و تغییرات به گیت‌هاب پرایوت</h2>
				<p style="color:#475569;margin-top:0;">
					با زدن دکمه زیر، ابتدا وجود ریپازیتوری پرایوت <code><?php echo esc_html( $s['repo_name'] ); ?></code> بررسی (و در صورت نبود به صورت <strong>Private</strong> ساخته) می‌شود، سپس تمام کدهای قالب، افزونه، تصاویر و تغییرات به صورت امن به گیت‌هاب ارسال می‌شوند.
					<br><small style="color:#0f766e;">✓ امنیت: فایل <code>wp-config.php</code> و فایل توکن گیت‌هاب (<code>omid-private</code>) هرگز به گیت‌هاب ارسال نمی‌شوند.</small>
				</p>

				<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="omid_github_full_bootstrap" />
						<?php wp_nonce_field( 'omid_github_full_bootstrap' ); ?>
						<button type="submit" class="omid-btn omid-btn-primary">⚡ راه‌اندازی یکجا: ساخت ریپو پرایوت + دریافت ریپو مرجع + اولین پوش کامل</button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="omid_github_ensure_repo" />
						<?php wp_nonce_field( 'omid_github_ensure_repo' ); ?>
						<button type="submit" class="omid-btn omid-btn-dark">🔒 ساخت / بررسی ریپازیتوری پرایوت (<?php echo esc_html( $s['repo_name'] ); ?>)</button>
					</form>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="border-top:1px solid #e2e8f0;padding-top:18px;">
					<input type="hidden" name="action" value="omid_github_push_all" />
					<?php wp_nonce_field( 'omid_github_push_all' ); ?>

					<div class="omid-field" style="margin-bottom:14px;">
						<label>پیام کامیت (توضیح تغییرات این مرحله دولوپ)</label>
						<input type="text" name="commit_message" value="Release v4.0: Omid Hospital Clinical Theme, CMS & Media" placeholder="مثال: Release v4.0: Omid Hospital Clinical Theme, CMS & Media" />
					</div>

					<div class="omid-field" style="margin-bottom:16px;">
						<label>بخش‌های شامل همگام‌سازی:</label>
						<div style="display:flex;gap:16px;flex-wrap:wrap;">
							<label style="font-weight:500;"><input type="checkbox" name="scopes[]" value="theme" checked /> قالب بیمارستان (omid-hospital)</label>
							<label style="font-weight:500;"><input type="checkbox" name="scopes[]" value="plugin" checked /> افزونه CMS (omid-hospital-cms)</label>
							<label style="font-weight:500;"><input type="checkbox" name="scopes[]" value="uploads" checked /> تمام تصاویر و مدیا (uploads)</label>
							<label style="font-weight:500;"><input type="checkbox" name="scopes[]" value="accreditation_app" checked /> پروژه مرجع اعتباربخشی</label>
							<label style="font-weight:500;"><input type="checkbox" name="scopes[]" value="config" checked /> فایل .htaccess</label>
						</div>
					</div>

					<button type="submit" class="omid-btn omid-btn-primary">🚀 ارسال کامل کد پروژه + تمام تصاویر به گیت‌هاب پرایوت</button>
				</form>
			</div>

			<div class="omid-card">
				<h2>📥 اتصال و دریافت از ریپازیتوری مرجع (hospital-accreditation-platform)</h2>
				<p style="color:#475569;margin-top:0;">
					ریپازیتوری مرجع تنظیم‌شده: <a href="https://github.com/<?php echo esc_attr( $s['source_repo'] ); ?>" target="_blank" dir="ltr">https://github.com/<?php echo esc_html( $s['source_repo'] ); ?></a>
					<?php if ( ! empty( $s['source_imported_at'] ) ) : ?>
						| آخرین دریافت: <strong><?php echo esc_html( $s['source_imported_at'] ); ?></strong>
						(<a href="<?php echo esc_url( $s['source_app_url'] ); ?>" target="_blank">باز کردن مسیر /omid/accreditation-app/</a>)
					<?php endif; ?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="omid_github_import_source" />
					<?php wp_nonce_field( 'omid_github_import_source' ); ?>
					<button type="submit" class="omid-btn omid-btn-outline">📥 دانلود و استقرار فایل‌های hospital-accreditation-platform در مسیر /omid/accreditation-app</button>
				</form>
			</div>

			<div class="omid-card">
				<h2>🔑 تنظیمات توکن گیت‌هاب و نام ریپازیتوری (قابل تغییر در هر زمان)</h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="omid_github_save_settings" />
					<?php wp_nonce_field( 'omid_github_save_settings' ); ?>

					<div class="omid-form-grid">
						<div class="omid-field">
							<label>توکن دسترسی شخصی گیت‌هاب (پیشنهاد امنیتی: Fine-Grained PAT فقط برای یک ریپو)</label>
							<input type="password" name="github_token" value="" placeholder="<?php echo esc_attr( $masked_token ?: 'github_pat_... یا ghp_...' ); ?>" dir="ltr" autocomplete="new-password" />
							<small style="color:#64748b;display:block;margin-top:6px;">
								<?php echo ! empty( $s['token'] ) ? '✓ توکن ذخیره شده (' . esc_html( $masked_token ) . ') — برای محدود کردن دسترسی فقط به همین یک ریپو، در گیت‌هاب یک Fine-Grained Token با انتخاب Only select repositories ← site-original-omidhospital بسازید و اینجا جایگزین کنید.' : 'توکن وارد نشده است.'; ?>
							</small>
						</div>
						<div class="omid-field">
							<label>نام ریپازیتوری پرایوت (انگلیسی بدون غلط املایی)</label>
							<input type="text" name="repo_name" value="<?php echo esc_attr( $s['repo_name'] ); ?>" dir="ltr" />
						</div>
						<div class="omid-field">
							<label>شاخه پیش‌فرض (Branch)</label>
							<input type="text" name="branch" value="<?php echo esc_attr( $s['branch'] ); ?>" dir="ltr" />
						</div>
						<div class="omid-field">
							<label>ریپازیتوری مرجع (owner/repo)</label>
							<input type="text" name="source_repo" value="<?php echo esc_attr( $s['source_repo'] ); ?>" dir="ltr" />
						</div>
					</div>

					<div class="omid-field" style="margin-top:14px;">
						<label>توضیحات ریپازیتوری</label>
						<input type="text" name="repo_description" value="<?php echo esc_attr( $s['repo_description'] ); ?>" dir="ltr" />
					</div>

					<div style="margin-top:18px;">
						<button type="submit" class="omid-btn omid-btn-primary">💾 ذخیره توکن و تنظیمات گیت‌هاب</button>
					</div>
				</form>
			</div>

			<div class="omid-card">
				<h2>📜 تاریخچه ارسال‌ها (Push History)</h2>
				<?php if ( empty( $logs ) ) : ?>
					<p style="color:#64748b;">هنوز هیچ ارسالی ثبت نشده است. از دکمه «راه‌اندازی یکجا» یا «ارسال کامل کد پروژه» در بالا استفاده کنید.</p>
				<?php else : ?>
					<table class="widefat striped" style="direction:rtl;text-align:right;">
						<thead>
							<tr>
								<th>تاریخ و ساعت</th>
								<th>شناسه کامیت</th>
								<th>پیام تغییرات</th>
								<th>فایل جدید/ویرایش</th>
								<th>تعداد تصاویر</th>
								<th>مجموع فایل‌ها</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $logs as $log ) : ?>
								<tr>
									<td><?php echo esc_html( $log['time'] ); ?></td>
									<td><a href="<?php echo esc_url( $log['url'] ); ?>" target="_blank"><code><?php echo esc_html( $log['sha'] ); ?></code></a></td>
									<td><?php echo esc_html( $log['message'] ); ?></td>
									<td><?php echo intval( $log['uploaded'] ); ?></td>
									<td><?php echo intval( $log['images'] ); ?></td>
									<td><?php echo intval( $log['total'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
