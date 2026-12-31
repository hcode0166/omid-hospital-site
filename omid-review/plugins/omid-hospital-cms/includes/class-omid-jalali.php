<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exact Zero-Dependency Jalali (Shamsi) Calendar Engine for Omid Hospital (v5.1.0)
 * - Exact Gregorian <-> Jalali conversion (including leap years)
 * - Persian month/weekday formatting & digit normalization
 * - Safe booking date parser & range validator (today .. +120 days)
 */
class Omid_Jalali {

	const MONTHS = array(
		1  => 'فروردین',
		2  => 'اردیبهشت',
		3  => 'خرداد',
		4  => 'تیر',
		5  => 'مرداد',
		6  => 'شهریور',
		7  => 'مهر',
		8  => 'آبان',
		9  => 'آذر',
		10 => 'دی',
		11 => 'بهمن',
		12 => 'اسفند',
	);

	const WEEKDAYS = array(
		0 => 'یکشنبه',
		1 => 'دوشنبه',
		2 => 'سه‌شنبه',
		3 => 'چهارشنبه',
		4 => 'پنج‌شنبه',
		5 => 'جمعه',
		6 => 'شنبه',
	);

	public static function to_en( $str ) {
		$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( $ar, $en, str_replace( $fa, $en, (string) $str ) );
	}

	public static function to_fa( $str ) {
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		return str_replace( $en, $fa, (string) $str );
	}

	public static function gregorian_to_jalali( $gy, $gm, $gd ) {
		$gy  = (int) $gy;
		$gm  = (int) $gm;
		$gd  = (int) $gd;
		$gdm = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
		$gy2 = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
		$days = 355666 + ( 365 * $gy ) + (int) floor( ( $gy2 + 3 ) / 4 ) - (int) floor( ( $gy2 + 99 ) / 100 ) + (int) floor( ( $gy2 + 399 ) / 400 ) + $gd + $gdm[ $gm - 1 ];
		$jy   = -1595 + ( 33 * (int) floor( $days / 12053 ) );
		$days %= 12053;
		$jy   += 4 * (int) floor( $days / 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$jy   += (int) floor( ( $days - 1 ) / 365 );
			$days = ( $days - 1 ) % 365;
		}
		if ( $days < 186 ) {
			$jm = 1 + (int) floor( $days / 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + (int) floor( ( $days - 186 ) / 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}
		return array( $jy, $jm, $jd );
	}

	public static function jalali_to_gregorian( $jy, $jm, $jd ) {
		$jy   = (int) $jy;
		$jm   = (int) $jm;
		$jd   = (int) $jd;
		$jy  += 1595;
		$days = -355668 + ( 365 * $jy ) + ( (int) floor( $jy / 33 ) * 8 ) + (int) floor( ( ( $jy % 33 ) + 3 ) / 4 ) + $jd + ( ( $jm < 7 ) ? ( $jm - 1 ) * 31 : ( ( $jm - 7 ) * 30 ) + 186 );
		$gy   = 400 * (int) floor( $days / 146097 );
		$days %= 146097;
		if ( $days > 36524 ) {
			$gy   += 100 * (int) floor( --$days / 36524 );
			$days %= 36524;
			if ( $days >= 365 ) {
				$days++;
			}
		}
		$gy   += 4 * (int) floor( $days / 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$gy   += (int) floor( ( $days - 1 ) / 365 );
			$days = ( $days - 1 ) % 365;
		}
		$gd  = $days + 1;
		$sal = array( 0, 31, ( ( ( $gy % 4 === 0 ) && ( $gy % 100 !== 0 ) ) || ( $gy % 400 === 0 ) ) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
		$gm  = 1;
		for ( ; $gm <= 12 && $gd > $sal[ $gm ]; $gm++ ) {
			$gd -= $sal[ $gm ];
		}
		return array( $gy, $gm, $gd );
	}

	public static function is_jalali_leap( $jy ) {
		$g1 = self::jalali_to_gregorian( (int) $jy, 12, 30 );
		$j1 = self::gregorian_to_jalali( $g1[0], $g1[1], $g1[2] );
		return ( (int) $j1[0] === (int) $jy && (int) $j1[1] === 12 && (int) $j1[2] === 30 );
	}

	public static function days_in_jalali_month( $jy, $jm ) {
		$jm = (int) $jm;
		if ( $jm >= 1 && $jm <= 6 ) {
			return 31;
		}
		if ( $jm >= 7 && $jm <= 11 ) {
			return 30;
		}
		if ( 12 === $jm ) {
			return self::is_jalali_leap( (int) $jy ) ? 30 : 29;
		}
		return 0;
	}

	public static function is_valid_jalali( $jy, $jm, $jd ) {
		$jy = (int) $jy;
		$jm = (int) $jm;
		$jd = (int) $jd;
		if ( $jy < 1300 || $jy > 1500 || $jm < 1 || $jm > 12 || $jd < 1 ) {
			return false;
		}
		return $jd <= self::days_in_jalali_month( $jy, $jm );
	}

	/** Gregorian Y-m-d in the site timezone, bypassing the Persian wp_date filter. */
	public static function gregorian( $format, $ts = null ) {
		$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'Asia/Tehran' );
		$dt = new DateTimeImmutable( '@' . ( null === $ts ? time() : (int) $ts ) );
		return $dt->setTimezone( $tz )->format( $format );
	}

	public static function today_iso() {
		return self::gregorian( 'Y-m-d' );
	}

	public static function today_jalali( $persian_digits = false ) {
		$parts = explode( '-', self::today_iso() );
		list( $jy, $jm, $jd ) = self::gregorian_to_jalali( (int) $parts[0], (int) $parts[1], (int) $parts[2] );
		$out = sprintf( '%04d/%02d/%02d', $jy, $jm, $jd );
		return $persian_digits ? self::to_fa( $out ) : $out;
	}

	public static function current_jalali_year( $persian_digits = true ) {
		$parts = explode( '-', self::today_iso() );
		list( $jy ) = self::gregorian_to_jalali( (int) $parts[0], (int) $parts[1], (int) $parts[2] );
		return $persian_digits ? self::to_fa( (string) $jy ) : (string) $jy;
	}

	/**
	 * Convert a Gregorian timestamp or YYYY-MM-DD / MySQL datetime to Jalali.
	 */
	public static function format_from_gregorian( $raw, $long = false, $persian_digits = true ) {
		$s = trim( self::to_en( (string) $raw ) );
		if ( '' === $s ) {
			return '';
		}
		// Already Jalali YYYY/MM/DD
		if ( preg_match( '/^(1[34]\\d{2})[\\/-](\\d{1,2})[\\/-](\\d{1,2})/', $s, $m ) ) {
			$jy = (int) $m[1];
			$jm = (int) $m[2];
			$jd = (int) $m[3];
			if ( ! self::is_valid_jalali( $jy, $jm, $jd ) ) {
				return (string) $raw;
			}
			list( $gy, $gm, $gd ) = self::jalali_to_gregorian( $jy, $jm, $jd );
			return self::build_label( $jy, $jm, $jd, $gy, $gm, $gd, $long, $persian_digits );
		}
		if ( preg_match( '/^(\\d{4})-(\\d{2})-(\\d{2})/', $s, $m ) ) {
			$gy = (int) $m[1];
			$gm = (int) $m[2];
			$gd = (int) $m[3];
			if ( ! checkdate( $gm, $gd, $gy ) ) {
				return (string) $raw;
			}
			list( $jy, $jm, $jd ) = self::gregorian_to_jalali( $gy, $gm, $gd );
			return self::build_label( $jy, $jm, $jd, $gy, $gm, $gd, $long, $persian_digits );
		}
		$ts = strtotime( $s );
		if ( false !== $ts ) {
			$gy = (int) gmdate( 'Y', $ts );
			$gm = (int) gmdate( 'm', $ts );
			$gd = (int) gmdate( 'd', $ts );
			list( $jy, $jm, $jd ) = self::gregorian_to_jalali( $gy, $gm, $gd );
			return self::build_label( $jy, $jm, $jd, $gy, $gm, $gd, $long, $persian_digits );
		}
		return (string) $raw;
	}

	private static function build_label( $jy, $jm, $jd, $gy, $gm, $gd, $long, $persian_digits ) {
		if ( $long ) {
			$dow  = (int) gmdate( 'w', gmmktime( 12, 0, 0, $gm, $gd, $gy ) );
			$wday = self::WEEKDAYS[ $dow ] ?? '';
			$mtxt = self::MONTHS[ $jm ] ?? '';
			$out  = trim( sprintf( '%s %d %s %04d', $wday, $jd, $mtxt, $jy ) );
		} else {
			$out = sprintf( '%04d/%02d/%02d', $jy, $jm, $jd );
		}
		return $persian_digits ? self::to_fa( $out ) : $out;
	}

	/**
	 * Parse either Jalali (YYYY/MM/DD or YYYY-MM-DD, 13xx/14xx) or Gregorian (YYYY-MM-DD)
	 * and optionally validate within today .. +$max_days.
	 */
	public static function parse_date_input( $raw, $enforce_booking_window = true, $max_days = 120 ) {
		$d = trim( self::to_en( (string) $raw ) );
		if ( '' === $d ) {
			return array( 'ok' => false, 'message' => 'انتخاب تاریخ مراجعه از تقویم شمسی الزامی است.' );
		}

		$gy = 0;
		$gm = 0;
		$gd = 0;
		$jy = 0;
		$jm = 0;
		$jd = 0;

		if ( preg_match( '/^(1[34]\\d{2})[\\/-](\\d{1,2})[\\/-](\\d{1,2})$/', $d, $m ) ) {
			$jy = (int) $m[1];
			$jm = (int) $m[2];
			$jd = (int) $m[3];
			if ( ! self::is_valid_jalali( $jy, $jm, $jd ) ) {
				return array( 'ok' => false, 'message' => 'تاریخ شمسی واردشده معتبر نیست (فرمت صحیح: ۱۴۰۵/۱۰/۰۱).' );
			}
			list( $gy, $gm, $gd ) = self::jalali_to_gregorian( $jy, $jm, $jd );
		} elseif ( preg_match( '/^(20\\d{2})[-\\/](\\d{1,2})[-\\/](\\d{1,2})$/', $d, $m ) ) {
			$gy = (int) $m[1];
			$gm = (int) $m[2];
			$gd = (int) $m[3];
			if ( ! checkdate( $gm, $gd, $gy ) ) {
				return array( 'ok' => false, 'message' => 'تاریخ انتخاب‌شده معتبر نیست.' );
			}
			list( $jy, $jm, $jd ) = self::gregorian_to_jalali( $gy, $gm, $gd );
		} else {
			return array( 'ok' => false, 'message' => 'فرمت تاریخ معتبر نیست. لطفاً تاریخ را از تقویم شمسی انتخاب کنید.' );
		}

		$iso    = sprintf( '%04d-%02d-%02d', $gy, $gm, $gd );
		$jalali = sprintf( '%04d/%02d/%02d', $jy, $jm, $jd );

		if ( $enforce_booking_window ) {
			$today = self::today_iso();
			$max_d = gmdate( 'Y-m-d', strtotime( $today . ' +' . absint( $max_days ) . ' days' ) );
			if ( $iso < $today ) {
				return array( 'ok' => false, 'message' => 'تاریخ مراجعه نمی‌تواند در گذشته باشد.' );
			}
			if ( $iso > $max_d ) {
				return array( 'ok' => false, 'message' => 'حداکثر بازه رزرو نوبت آنلاین تا ۴ ماه آینده است.' );
			}
		}

		return array(
			'ok'        => true,
			'jalali'    => $jalali,
			'jalali_fa' => self::to_fa( $jalali ),
			'label_fa'  => self::build_label( $jy, $jm, $jd, $gy, $gm, $gd, true, true ),
			'iso'       => $iso,
		);
	}
}
