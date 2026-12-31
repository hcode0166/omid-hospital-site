<?php
/**
 * Plugin Name: سامانه کلینیک امید
 * Description: پروفایل بیمار، احراز هویت پیامکی فراز (حالت تست/واقعی)، رزرو شمسی، پنل پذیرش/منشی/سرپرست/پزشک/دولوپر، چت آنلاین، لیست انتظار، نظر بیمار، خروجی CSV و لاگ حسابرسی
 * Version: 1.4.2
 */
if (!defined('ABSPATH')) exit;

class Omid_Clinic {
    const OPT            = 'omid_clinic_settings';
    const PLUGIN_VERSION = '1.4.2';
    const SCHEMA_VERSION = '1.4';

    public static function init() {
        add_action('init', [__CLASS__, 'roles']);
        add_action('init', [__CLASS__, 'shortcodes']);
        add_action('init', [__CLASS__, 'ensure_schema']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('wp_footer', [__CLASS__, 'chat_widget']);
        add_action('wp_head', [__CLASS__, 'ga4']);
        add_action('template_redirect', [__CLASS__, 'track_view']);
        add_action('admin_menu', [__CLASS__, 'admin_menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('add_meta_boxes', [__CLASS__, 'doctor_metabox']);
        add_action('save_post_omid_doctor', [__CLASS__, 'save_doctor_meta']);
        add_action('omid_clinic_reminders', [__CLASS__, 'send_reminders']);
        add_action('omid_clinic_backup', [__CLASS__, 'auto_backup']);

        foreach ([
            'send_otp','verify_book','patient_login','my_appointments','cancel_appt','reschedule_appt',
            'staff_data','staff_action','add_doctor','doctor_data','chat_send','chat_poll',
            'chat_inbox','chat_reply','doctors_by_dept','slots','update_doctor','delete_doctor',
            'export_csv','chat_unread','first_available','submit_review','doctor_reviews',
            'review_action','join_waitlist','waitlist_action','chat_action','dev_data','dev_action','restore_doctor'
        ] as $a) {
            add_action('wp_ajax_omid_' . $a, [__CLASS__, 'ajax_' . $a]);
            add_action('wp_ajax_nopriv_omid_' . $a, [__CLASS__, 'ajax_' . $a]);
        }

        register_activation_hook(__FILE__, [__CLASS__, 'activate']);
    }

    public static function tables() {
        global $wpdb;
        $p = $wpdb->prefix . 'omid_clinic_';
        return [
            'appt'     => $p . 'appointments',
            'otp'      => $p . 'otp',
            'chat'     => $p . 'chat',
            'views'    => $p . 'pageviews',
            'sms'      => $p . 'sms_log',
            'reviews'  => $p . 'reviews',
            'waitlist' => $p . 'waitlist',
            'audit'    => $p . 'audit_log',
        ];
    }

    /* ---------- Timezone-safe helpers (WordPress local timezone) ----------
     * NOTE: wp_date() is filtered by the Persian calendar plugin on this site
     * and returns Jalali Y-m-d. Internal storage/comparisons must stay
     * Gregorian, so format via DateTimeImmutable (unfiltered) and convert
     * to Jalali only for display via jdate(). */
    public static function gdate($format, $ts = null) {
        $tz = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('Asia/Tehran');
        $dt = new DateTimeImmutable('@' . (null === $ts ? time() : (int) $ts));
        return $dt->setTimezone($tz)->format($format);
    }

    public static function today() {
        return self::gdate('Y-m-d');
    }

    public static function now_time() {
        return self::gdate('H:i');
    }

    public static function mysql_now() {
        return self::gdate('Y-m-d H:i:s');
    }

    public static function mysql_offset($seconds) {
        return self::gdate('Y-m-d H:i:s', time() + (int) $seconds);
    }

    public static function date_offset($days) {
        return self::gdate('Y-m-d', time() + ((int) $days * DAY_IN_SECONDS));
    }

    /* ---------- Schema & Activation ---------- */
    public static function activate() {
        self::create_tables();
        self::ensure_schema();
        self::roles();
        if (!wp_next_scheduled('omid_clinic_reminders')) {
            wp_schedule_event(time(), 'hourly', 'omid_clinic_reminders');
        }
        if (!wp_next_scheduled('omid_clinic_backup')) {
            wp_schedule_event(time(), 'daily', 'omid_clinic_backup');
        }
        self::make_pages();
    }

    private static function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $t = self::tables();
        $c = $wpdb->get_charset_collate();

        dbDelta("CREATE TABLE {$t['appt']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
patient_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
patient_name VARCHAR(120) NOT NULL DEFAULT '',
mobile VARCHAR(15) NOT NULL DEFAULT '',
national_id VARCHAR(10) NOT NULL DEFAULT '',
doctor_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
doctor_name VARCHAR(160) NOT NULL DEFAULT '',
department VARCHAR(160) NOT NULL DEFAULT '',
appt_date DATE NOT NULL,
appt_time VARCHAR(5) NOT NULL DEFAULT '',
status VARCHAR(20) NOT NULL DEFAULT 'pending',
tracking VARCHAR(20) NOT NULL DEFAULT '',
reminded TINYINT(1) NOT NULL DEFAULT 0,
created_at DATETIME NOT NULL,
PRIMARY KEY  (id),
KEY doctor_id (doctor_id),
KEY appt_date (appt_date),
KEY mobile (mobile),
KEY tracking (tracking)
) $c;");

        dbDelta("CREATE TABLE {$t['otp']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
mobile VARCHAR(15) NOT NULL DEFAULT '',
code_hash VARCHAR(64) NOT NULL DEFAULT '',
ip_hash VARCHAR(64) NOT NULL DEFAULT '',
expires_at DATETIME NOT NULL,
attempts INT(11) NOT NULL DEFAULT 0,
created_at DATETIME NOT NULL,
PRIMARY KEY  (id),
KEY mobile (mobile),
KEY ip_hash (ip_hash),
KEY created_at (created_at)
) $c;");

        dbDelta("CREATE TABLE {$t['chat']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
session_key VARCHAR(64) NOT NULL DEFAULT '',
user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
name VARCHAR(120) NOT NULL DEFAULT '',
mobile VARCHAR(15) NOT NULL DEFAULT '',
message TEXT NOT NULL,
sender VARCHAR(10) NOT NULL DEFAULT 'visitor',
is_read TINYINT(1) NOT NULL DEFAULT 0,
chat_status VARCHAR(20) NOT NULL DEFAULT 'open',
assigned_role VARCHAR(30) NOT NULL DEFAULT 'reception',
priority VARCHAR(10) NOT NULL DEFAULT 'normal',
assigned_user BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
ip_hash VARCHAR(64) NOT NULL DEFAULT '',
created_at DATETIME NOT NULL,
PRIMARY KEY  (id),
KEY session_key (session_key),
KEY sender_read (sender,is_read)
) $c;");

        dbDelta("CREATE TABLE {$t['views']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
path VARCHAR(255) NOT NULL DEFAULT '',
day DATE NOT NULL,
views INT(11) NOT NULL DEFAULT 0,
PRIMARY KEY  (id),
UNIQUE KEY path_day (path,day)
) $c;");

        dbDelta("CREATE TABLE {$t['sms']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
mobile VARCHAR(15) NOT NULL DEFAULT '',
type VARCHAR(30) NOT NULL DEFAULT '',
message TEXT NOT NULL,
status VARCHAR(20) NOT NULL DEFAULT 'test',
created_at DATETIME NOT NULL,
PRIMARY KEY  (id),
KEY created_at (created_at)
) $c;");

        dbDelta("CREATE TABLE {$t['reviews']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
doctor_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
patient_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
patient_name VARCHAR(120) NOT NULL DEFAULT '',
mobile VARCHAR(15) NOT NULL DEFAULT '',
rating TINYINT(4) NOT NULL DEFAULT 5,
review TEXT NOT NULL,
status VARCHAR(20) NOT NULL DEFAULT 'pending',
created_at DATETIME NOT NULL,
PRIMARY KEY  (id),
KEY doctor_id (doctor_id),
KEY status (status)
) $c;");

        dbDelta("CREATE TABLE {$t['waitlist']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
patient_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
patient_name VARCHAR(120) NOT NULL DEFAULT '',
mobile VARCHAR(15) NOT NULL DEFAULT '',
national_id VARCHAR(10) NOT NULL DEFAULT '',
doctor_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
doctor_name VARCHAR(160) NOT NULL DEFAULT '',
department VARCHAR(160) NOT NULL DEFAULT '',
appt_date DATE NOT NULL,
appt_time VARCHAR(5) NOT NULL DEFAULT '',
status VARCHAR(20) NOT NULL DEFAULT 'waiting',
created_at DATETIME NOT NULL,
PRIMARY KEY  (id),
KEY doctor_id (doctor_id),
KEY status (status),
KEY slot_lookup (doctor_id,appt_date,appt_time,status)
) $c;");

        dbDelta("CREATE TABLE {$t['audit']} (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
actor_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
actor_role VARCHAR(40) NOT NULL DEFAULT '',
action VARCHAR(60) NOT NULL DEFAULT '',
entity VARCHAR(40) NOT NULL DEFAULT '',
entity_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
details TEXT,
ip_hash VARCHAR(64) NOT NULL DEFAULT '',
created_at DATETIME NOT NULL,
PRIMARY KEY  (id),
KEY action (action),
KEY entity (entity,entity_id),
KEY created_at (created_at)
) $c;");
    }

    public static function ensure_schema() {
        if (get_option('omid_clinic_schema') === self::SCHEMA_VERSION) {
            return;
        }
        global $wpdb;
        $t = self::tables();
        self::create_tables();

        // Ensure extra columns exist for upgrades from 1.1 / 1.3
        $chat_cols = $wpdb->get_col("SHOW COLUMNS FROM {$t['chat']}");
        foreach ([
            'chat_status'   => "VARCHAR(20) NOT NULL DEFAULT 'open'",
            'assigned_role' => "VARCHAR(30) NOT NULL DEFAULT 'reception'",
            'priority'      => "VARCHAR(10) NOT NULL DEFAULT 'normal'",
            'assigned_user' => "BIGINT(20) UNSIGNED NOT NULL DEFAULT 0",
            'ip_hash'       => "VARCHAR(64) NOT NULL DEFAULT ''",
        ] as $col => $def) {
            if (!in_array($col, $chat_cols, true)) {
                $wpdb->query("ALTER TABLE {$t['chat']} ADD COLUMN $col $def");
            }
        }

        foreach ([
            ['appt', 'national_id', "VARCHAR(10) NOT NULL DEFAULT ''"],
            ['waitlist', 'national_id', "VARCHAR(10) NOT NULL DEFAULT ''"],
            ['otp', 'ip_hash', "VARCHAR(64) NOT NULL DEFAULT ''"],
        ] as [$tk, $col, $def]) {
            $cc = $wpdb->get_col("SHOW COLUMNS FROM {$t[$tk]}");
            if (!in_array($col, $cc, true)) {
                $wpdb->query("ALTER TABLE {$t[$tk]} ADD COLUMN $col $def");
            }
        }

        // Atomic slot guarantee at DB level: one active appointment per doctor/date/time.
        // Cancelled/done rows map to NULL, so they never block rebooking.
        $acols = $wpdb->get_col("SHOW COLUMNS FROM {$t['appt']}");
        if (!in_array('slot_key', $acols, true)) {
            $dup = (int) $wpdb->get_var("SELECT COUNT(*) FROM (SELECT 1 FROM {$t['appt']} WHERE status IN ('pending','confirmed') GROUP BY doctor_id,appt_date,appt_time HAVING COUNT(*)>1) d");
            if ($dup === 0) {
                $wpdb->query("ALTER TABLE {$t['appt']} ADD COLUMN slot_key VARCHAR(80) GENERATED ALWAYS AS (CASE WHEN status IN ('pending','confirmed') THEN CONCAT(doctor_id,'|',appt_date,'|',appt_time) ELSE NULL END) STORED, ADD UNIQUE KEY uniq_active_slot (slot_key)");
            }
        }

        update_option('omid_clinic_schema', self::SCHEMA_VERSION);
        self::make_pages();
    }

    /* ---------- Security, Masking, Audit & Normalization ---------- */
    public static function client_ip_hash() {
        $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        return $ip ? hash('sha256', $ip) : '';
    }

    public static function mask_mobile($m) {
        $m = (string) $m;
        return strlen($m) >= 7 ? substr($m, 0, 4) . '***' . substr($m, -3) : '***';
    }

    public static function mask($v) {
        $v = (string) $v;
        if ($v === '') return 'تنظیم نشده';
        return mb_substr($v, 0, 3) . '***' . mb_substr($v, -2);
    }

    /* Audit trail for sensitive actions (cancellations, CSV export, doctor archive...).
       Stores actor + role + hashed IP; mobiles are masked, never raw secrets. */
    public static function audit($action, $entity = '', $entity_id = 0, $details = []) {
        global $wpdb;
        $t = self::tables();
        if (isset($details['mobile'])) {
            $details['mobile'] = self::mask_mobile($details['mobile']);
        }
        $wpdb->insert($t['audit'], [
            'actor_id'   => get_current_user_id(),
            'actor_role' => self::role_of() ?: 'guest',
            'action'     => sanitize_key($action),
            'entity'     => sanitize_key($entity),
            'entity_id'  => (int) $entity_id,
            'details'    => wp_json_encode($details, JSON_UNESCAPED_UNICODE),
            'ip_hash'    => self::client_ip_hash(),
            'created_at' => self::mysql_now(),
        ]);
    }

    public static function normalize_digits($s) {
        return strtr((string) $s, [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        ]);
    }

    /* Iranian national code: 10 digits with checksum; '' when empty, false when invalid. */
    public static function norm_national_id($v) {
        $v = preg_replace('/\D/', '', self::normalize_digits($v));
        if ($v === '') return '';
        if (!preg_match('/^\d{10}$/', $v) || preg_match('/^(\d)\1{9}$/', $v)) return false;
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $v[$i] * (10 - $i);
        }
        $r     = $sum % 11;
        $check = $r < 2 ? $r : 11 - $r;
        return $check === (int) $v[9] ? $v : false;
    }

    public static function norm_mobile($m) {
        $m = preg_replace('/\D/', '', self::normalize_digits($m));
        if (strpos($m, '98') === 0 && strlen($m) === 12) {
            $m = '0' . substr($m, 2);
        }
        return preg_match('/^09\d{9}$/', $m) ? $m : '';
    }

    public static function valid_session_key($k) {
        return (bool) preg_match('/^[a-zA-Z0-9_-]{8,64}$/', (string) $k);
    }

    public static function csv_safe($v) {
        $s = (string) $v;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $s = "'" . $s;
        }
        return '"' . str_replace('"', '""', $s) . '"';
    }

    /* ---------- Domain Data & Insurances ---------- */
    public static function insurances() {
        return ['تأمین اجتماعی','بیمه سلامت','نیروهای مسلح','بیمه تکمیلی','آزاد'];
    }

    public static function doctor_insurances($id) {
        $v = array_filter(array_map('trim', explode(',', (string) get_post_meta($id, '_omid_insurances', true))));
        return array_values(array_intersect($v, self::insurances()));
    }

    public static function clean_insurances($v) {
        if (is_array($v)) $v = implode(',', $v);
        $v = array_filter(array_map('trim', explode(',', (string) $v)));
        return implode(',', array_values(array_intersect($v, self::insurances())));
    }

    public static function slot_times() {
        return ['09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00','18:00'];
    }

    public static function status_labels() {
        return [
            'pending'   => 'در انتظار تأیید',
            'confirmed' => 'تأیید شده',
            'cancelled' => 'لغو شده',
            'done'      => 'ویزیت انجام شد',
        ];
    }

    public static function waitlist_labels() {
        return [
            'waiting'  => 'در انتظار',
            'notified' => 'اطلاع داده شد',
            'removed'  => 'حذف شده',
        ];
    }

    public static function is_slot_in_past($date, $time) {
        $today = self::today();
        if ($date < $today) return true;
        if ($date === $today && $time <= self::now_time()) return true;
        return false;
    }

    // Clinic booking runs Saturday-Thursday (footer + doctor schedules); Friday is closed.
    public static function is_clinic_closed($date) {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', (string) $date);
        return $dt && '5' === $dt->format('w'); // Friday
    }

    public static function first_available($doctor_id, $days = 30, $prefetched_booked = null) {
        global $wpdb;
        $t     = self::tables();
        $today = self::today();
        $now   = self::now_time();
        $off   = array_filter(array_map('trim', explode(',', (string) get_post_meta($doctor_id, '_omid_off_dates', true))));
        if ($prefetched_booked !== null) {
            $booked = $prefetched_booked[$doctor_id] ?? [];
        } else {
            $booked = [];
            $rows   = $wpdb->get_results($wpdb->prepare(
                "SELECT appt_date,appt_time FROM {$t['appt']} WHERE doctor_id=%d AND appt_date>=%s AND appt_date<=%s AND status IN ('pending','confirmed')",
                $doctor_id,
                $today,
                self::date_offset($days)
            ));
            foreach ($rows as $r) {
                $booked[$r->appt_date . ' ' . $r->appt_time] = 1;
            }
        }
        for ($i = 0; $i <= $days; $i++) {
            $d = self::date_offset($i);
            if (in_array($d, $off, true) || self::is_clinic_closed($d)) continue;
            foreach (self::slot_times() as $time) {
                if ($i === 0 && $time <= $now) continue;
                if (empty($booked[$d . ' ' . $time])) {
                    return [
                        'date'  => $d,
                        'time'  => $time,
                        'jdate' => self::jdate($d, true),
                        'jtime' => self::fa($time),
                    ];
                }
            }
        }
        return null;
    }

    public static function doctor_rating($doctor_id) {
        global $wpdb;
        $t = self::tables();
        $r = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) c,AVG(rating) a FROM {$t['reviews']} WHERE doctor_id=%d AND status='approved'",
            $doctor_id
        ));
        return ['count' => (int) ($r->c ?? 0), 'average' => ($r && $r->c) ? round((float) $r->a, 1) : 0];
    }

    public static function roles() {
        add_role('omid_patient', 'بیمار امید', ['read' => true]);
        add_role('omid_doctor', 'پزشک امید', ['read' => true]);
        add_role('omid_secretary', 'منشی کلینیک امید', ['read' => true]);
        add_role('omid_clinic_manager', 'سرپرست کلینیک امید', ['read' => true]);
        add_role('omid_reception', 'پذیرش بیمارستان امید', ['read' => true]);
    }

    public static function make_pages() {
        $pages = [
            'nobat'           => ['رزرو نوبت آنلاین', '[omid_booking]'],
            'patient-panel'   => ['پروفایل بیمار', '[omid_patient_panel]'],
            'staff-panel'     => ['پنل منشی و مسئول کلینیک', '[omid_staff_panel]'],
            'doctor-panel'    => ['پنل پزشک', '[omid_doctor_panel]'],
            'developer-panel' => ['پنل مدیریت دولوپر', '[omid_developer_panel]'],
        ];
        foreach ($pages as $slug => $p) {
            if (!get_page_by_path($slug)) {
                wp_insert_post([
                    'post_type'    => 'page',
                    'post_status'  => 'publish',
                    'post_name'    => $slug,
                    'post_title'   => $p[0],
                    'post_content' => $p[1],
                ]);
            }
        }
    }

    public static function settings() {
        return wp_parse_args(get_option(self::OPT, []), [
            'faraz_api_key'    => '',
            'faraz_line'       => '',
            'faraz_endpoint'   => 'https://api.iranpayamak.com/ws/v1/sms/pattern/normal/send',
            'pattern_otp'      => '',
            'pattern_reminder' => '',
            'pattern_confirm'  => '',
            'pattern_cancel'   => '',
            'ga4_id'           => '',
        ]);
    }

    public static function sanitize_settings($in) {
        $in  = is_array($in) ? $in : [];
        $out = self::settings();
        foreach (['faraz_api_key','faraz_line','pattern_otp','pattern_reminder','pattern_confirm','pattern_cancel','ga4_id'] as $k) {
            if (isset($in[$k])) {
                $out[$k] = trim(sanitize_text_field($in[$k]));
            }
        }
        if (isset($in['faraz_endpoint'])) {
            $ep = esc_url_raw(trim($in['faraz_endpoint']));
            $out['faraz_endpoint'] = $ep ?: 'https://api.iranpayamak.com/ws/v1/sms/pattern/normal/send';
        }
        return $out;
    }

    /* ---------- Jalali ---------- */
    public static function fa($s) {
        return strtr((string) $s, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
    }

    public static function jalali($gy, $gm, $gd) {
        $g_d_m = [0,31,59,90,120,151,181,212,243,273,304,334];
        $gy2   = $gm > 2 ? $gy + 1 : $gy;
        $days  = 355666 + (365 * $gy) + intval(($gy2 + 3) / 4) - intval(($gy2 + 99) / 100) + intval(($gy2 + 399) / 400) + $gd + $g_d_m[$gm - 1];
        $jy    = -1595 + (33 * intval($days / 12053));
        $days %= 12053;
        $jy   += 4 * intval($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy   += intval(($days - 1) / 365);
            $days  = ($days - 1) % 365;
        }
        $jm = $days < 186 ? 1 + intval($days / 31) : 7 + intval(($days - 186) / 30);
        $jd = 1 + ($days < 186 ? $days % 31 : ($days - 186) % 30);
        return [$jy, $jm, $jd];
    }

    public static function jdate($date, $with_day = false) {
        if (!$date) return '';
        if (is_numeric($date)) {
            $y = (int) self::gdate('Y', (int) $date);
            $m = (int) self::gdate('n', (int) $date);
            $d = (int) self::gdate('j', (int) $date);
            $w = (int) self::gdate('w', (int) $date);
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $date, $mt)) {
            $y = (int) $mt[1];
            $m = (int) $mt[2];
            $d = (int) $mt[3];
            if ($y >= 1300 && $y <= 1500) {
                // Already Jalali (legacy rows / filtered wp_date output): do not convert twice.
                $months = ['','فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
                $days   = ['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه','شنبه'];
                $out    = self::fa($d) . ' ' . ($months[$m] ?? '') . ' ' . self::fa($y);
                if (!$with_day) return $out;
                $w = 0;
                if (class_exists('Omid_Jalali')) {
                    [$gy, $gm, $gd] = Omid_Jalali::jalali_to_gregorian($y, $m, $d);
                    $w = (int) gmdate('w', gmmktime(12, 0, 0, $gm, $gd, $gy));
                }
                return $days[$w] . ' ' . $out;
            }
            $w = (int) date('w', mktime(12, 0, 0, $m, $d, $y));
        } else {
            $ts = strtotime((string) $date);
            if (!$ts) return '';
            $y = (int) date('Y', $ts);
            $m = (int) date('n', $ts);
            $d = (int) date('j', $ts);
            $w = (int) date('w', $ts);
        }
        [$jy, $jm, $jd] = self::jalali($y, $m, $d);
        $months = ['','فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
        $days   = ['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه','شنبه'];
        $out    = self::fa($jd) . ' ' . $months[$jm] . ' ' . self::fa($jy);
        return $with_day ? $days[$w] . ' ' . $out : $out;
    }

    public static function jdatetime($dt) {
        if (!$dt) return '—';
        $time = '';
        if (preg_match('/\b(\d{2}:\d{2})/', (string) $dt, $m)) {
            $time = ' ' . self::fa($m[1]);
        } elseif (is_numeric($dt)) {
            $time = ' ' . self::fa(self::gdate('H:i', (int) $dt));
        }
        return self::jdate($dt) . $time;
    }

    /* ---------- SMS (Faraz — Test mode when API key/line empty) ---------- */
    public static function sms($mobile, $type, $message, $vars = []) {
        global $wpdb;
        $t       = self::tables();
        $s       = self::settings();
        $pattern = $s['pattern_' . $type] ?? '';
        $status  = 'test';
        if (!empty($s['faraz_api_key']) && !empty($s['faraz_line'])) {
            $body = $pattern
                ? ['code' => $pattern, 'sender' => $s['faraz_line'], 'recipient' => $mobile, 'variable' => $vars]
                : ['sender' => $s['faraz_line'], 'recipient' => $mobile, 'message' => $message];
            $res = wp_remote_post($s['faraz_endpoint'], [
                'timeout' => 15,
                'headers' => ['Content-Type' => 'application/json', 'Api-Key' => $s['faraz_api_key']],
                'body'    => wp_json_encode($body),
            ]);
            $status = (!is_wp_error($res) && wp_remote_retrieve_response_code($res) < 300) ? 'sent' : 'failed';
        }
        $wpdb->insert($t['sms'], [
            'mobile'     => $mobile,
            'type'       => $type,
            'message'    => $message,
            'status'     => $status,
            'created_at' => self::mysql_now(),
        ]);
        return $status;
    }

    public static function make_otp($mobile) {
        global $wpdb;
        $t  = self::tables();
        $ip = self::client_ip_hash();

        $ten_min_ago = self::mysql_offset(-600);
        $one_min_ago = self::mysql_offset(-60);
        $one_hr_ago  = self::mysql_offset(-3600);
        $one_day_ago = self::mysql_offset(-86400);

        // Per-mobile limits: 3 codes / 10 min, at least 1 min apart, max 10/day.
        $recent = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['otp']} WHERE mobile=%s AND created_at>=%s",
            $mobile,
            $ten_min_ago
        ));
        if ($recent >= 3) return false;

        $last = $wpdb->get_var($wpdb->prepare(
            "SELECT created_at FROM {$t['otp']} WHERE mobile=%s ORDER BY id DESC LIMIT 1",
            $mobile
        ));
        if ($last && $last > $one_min_ago) return false;

        $mobile_day = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['otp']} WHERE mobile=%s AND created_at>=%s",
            $mobile,
            $one_day_ago
        ));
        if ($mobile_day >= 10) return false;

        // Anti SMS-pumping caps (apply in test mode too):
        // one IP max 30 codes/hour, 100/day, and codes to at most 10 distinct mobiles/hour.
        if ($ip) {
            $ip_hour = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$t['otp']} WHERE ip_hash=%s AND created_at>=%s",
                $ip,
                $one_hr_ago
            ));
            $ip_day = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$t['otp']} WHERE ip_hash=%s AND created_at>=%s",
                $ip,
                $one_day_ago
            ));
            $ip_mobiles = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT mobile) FROM {$t['otp']} WHERE ip_hash=%s AND created_at>=%s",
                $ip,
                $one_hr_ago
            ));
            $known = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$t['otp']} WHERE ip_hash=%s AND mobile=%s AND created_at>=%s",
                $ip,
                $mobile,
                $one_hr_ago
            ));
            if ($ip_hour >= 30 || $ip_day >= 100 || ($ip_mobiles >= 10 && !$known)) {
                return false;
            }
        }

        $code = (string) random_int(100000, 999999);
        $wpdb->insert($t['otp'], [
            'mobile'     => $mobile,
            'code_hash'  => hash('sha256', $mobile . $code),
            'ip_hash'    => $ip,
            'expires_at' => self::mysql_offset(300),
            'created_at' => self::mysql_now(),
        ]);
        self::sms($mobile, 'otp', "کد ورود شما به سایت بیمارستان امید: $code", ['code' => $code]);
        return $code;
    }

    public static function check_otp($mobile, $code) {
        global $wpdb;
        $t    = self::tables();
        $code = preg_replace('/\D/', '', self::normalize_digits($code));
        if (strlen($code) !== 6) return false;

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$t['otp']} WHERE mobile=%s ORDER BY id DESC LIMIT 1",
            $mobile
        ));
        $bad = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(attempts),0) FROM {$t['otp']} WHERE mobile=%s AND created_at>=%s",
            $mobile,
            self::mysql_offset(-1800)
        ));
        if ($bad >= 10) return false;
        if (!$row || $row->code_hash === '' || $row->expires_at < self::mysql_now() || (int) $row->attempts >= 5) return false;

        if (!hash_equals($row->code_hash, hash('sha256', $mobile . $code))) {
            $wpdb->update($t['otp'], ['attempts' => (int) $row->attempts + 1], ['id' => $row->id]);
            return false;
        }
        // Mark consumed rather than deleting so 60s cooldown & anti-pumping counts stay intact
        $wpdb->update($t['otp'], ['code_hash' => '', 'expires_at' => '1970-01-01 00:00:00'], ['id' => $row->id]);
        return true;
    }

    /* ---------- Users & Roles ---------- */
    public static function user_by_mobile($mobile) {
        $users = get_users(['meta_key' => 'omid_mobile', 'meta_value' => $mobile, 'number' => 1]);
        return $users ? $users[0] : null;
    }

    public static function user_by_national_id($nid) {
        if (!$nid) return null;
        $users = get_users(['meta_key' => 'omid_national_id', 'meta_value' => $nid, 'number' => 1]);
        return $users ? $users[0] : null;
    }

    /* One mobile may serve a whole family: when a national id is given it, not the
       mobile, decides which patient profile this is. Without it, legacy mobile
       behaviour is unchanged so existing patients are not broken. */
    public static function ensure_patient($mobile, $name = '', $national_id = '') {
        if ($national_id) {
            $u = self::user_by_national_id($national_id);
            if ($u) {
                if ($name && (!$u->display_name || $u->display_name === 'بیمار')) {
                    wp_update_user(['ID' => $u->ID, 'display_name' => $name]);
                }
                return $u;
            }
            $by_mobile = self::user_by_mobile($mobile);
            if ($by_mobile && self::role_of($by_mobile) === 'omid_patient' && !get_user_meta($by_mobile->ID, 'omid_national_id', true)) {
                update_user_meta($by_mobile->ID, 'omid_national_id', $national_id);
                if ($name && (!$by_mobile->display_name || $by_mobile->display_name === 'بیمار')) {
                    wp_update_user(['ID' => $by_mobile->ID, 'display_name' => $name]);
                }
                return $by_mobile;
            }
            $login = 'p_' . $mobile . '_' . substr(hash('sha256', $national_id), 0, 8);
            $id    = wp_insert_user([
                'user_login'   => $login,
                'user_pass'    => wp_generate_password(24),
                'display_name' => $name ?: 'بیمار',
                'role'         => 'omid_patient',
            ]);
            if (is_wp_error($id)) return null;
            update_user_meta($id, 'omid_mobile', $mobile);
            update_user_meta($id, 'omid_national_id', $national_id);
            return get_user_by('id', $id);
        }

        $u = self::user_by_mobile($mobile);
        if ($u) {
            if ($name && (!$u->display_name || $u->display_name === 'بیمار')) {
                wp_update_user(['ID' => $u->ID, 'display_name' => $name]);
            }
            return $u;
        }
        $id = wp_insert_user([
            'user_login'   => 'p_' . $mobile,
            'user_pass'    => wp_generate_password(24),
            'display_name' => $name ?: 'بیمار',
            'role'         => 'omid_patient',
        ]);
        if (is_wp_error($id)) return null;
        update_user_meta($id, 'omid_mobile', $mobile);
        return get_user_by('id', $id);
    }

    public static function role_of($u = null) {
        $u = $u ?: wp_get_current_user();
        if (!$u || !$u->ID) return '';
        foreach (['administrator','omid_clinic_manager','omid_secretary','omid_reception','omid_doctor','omid_patient'] as $r) {
            if (in_array($r, (array) $u->roles, true)) return $r;
        }
        return '';
    }

    public static function can($action, $u = null) {
        $role = self::role_of($u);
        $map  = [
            'view_appointments'   => ['administrator','omid_clinic_manager','omid_secretary','omid_reception'],
            'manage_appointments' => ['administrator','omid_clinic_manager','omid_secretary'],
            'chat'                => ['administrator','omid_clinic_manager','omid_secretary','omid_reception'],
            'chat_refer'          => ['administrator','omid_clinic_manager','omid_secretary','omid_reception'],
            'add_doctor'          => ['administrator','omid_clinic_manager','omid_secretary'],
            'edit_doctor'         => ['administrator','omid_clinic_manager'],
            'delete_doctor'       => ['administrator','omid_clinic_manager'],
            'reviews'             => ['administrator','omid_clinic_manager','omid_secretary'],
            'waitlist'            => ['administrator','omid_clinic_manager','omid_secretary'],
            'export'              => ['administrator','omid_clinic_manager'],
            'stats'               => ['administrator','omid_clinic_manager','omid_secretary'],
            'developer'           => ['administrator'],
        ];
        return isset($map[$action]) && in_array($role, $map[$action], true);
    }

    public static function is_staff($u = null) {
        return self::can('view_appointments', $u);
    }

    public static function is_manager($u = null) {
        return in_array(self::role_of($u), ['administrator','omid_clinic_manager'], true);
    }

    /* ---------- Departments, Specialties, Doctors ---------- */
    public static function departments() {
        global $wpdb;
        $post_objs = get_posts(['post_type' => 'omid_department', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);
        $posts     = wp_list_pluck($post_objs ?: [], 'post_title');
        if ($posts) return array_values(array_unique($posts));
        $names = $wpdb->get_col("SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key='_omid_dept_name' AND meta_value<>'' ORDER BY meta_value");
        return $names ?: [];
    }

    public static function specialties() {
        $terms = get_terms(['taxonomy' => 'omid_specialty', 'hide_empty' => false, 'orderby' => 'name']);
        if (is_wp_error($terms)) return [];
        return array_map(function ($t) { return $t->name; }, $terms);
    }

    public static function doctor_specialty($id) {
        $terms = wp_get_post_terms($id, 'omid_specialty', ['fields' => 'names']);
        if ($terms && !is_wp_error($terms)) return $terms[0];
        return (string) get_post_meta($id, '_omid_degree', true);
    }

    public static function doctors($dept = '', $specialty = '', $insurance = '') {
        $args = ['post_type' => 'omid_doctor', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => 'publish'];
        $meta = [];
        if ($dept) $meta[] = ['key' => '_omid_dept_name', 'value' => $dept];
        if ($specialty) $meta[] = ['key' => '_omid_degree', 'value' => $specialty];
        if ($meta) $args['meta_query'] = $meta;
        $list = get_posts($args);
        if ($specialty) {
            $by_term = get_posts([
                'post_type'      => 'omid_doctor',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'tax_query'      => [['taxonomy' => 'omid_specialty', 'field' => 'name', 'terms' => $specialty]],
            ]);
            $ids = [];
            foreach ($list as $d) $ids[$d->ID] = $d;
            foreach ($by_term as $d) $ids[$d->ID] = $d;
            if ($dept) {
                foreach ($ids as $id => $d) {
                    if (get_post_meta($id, '_omid_dept_name', true) !== $dept) unset($ids[$id]);
                }
            }
            $list = array_values($ids);
            usort($list, function ($a, $b) { return strcmp($a->post_title, $b->post_title); });
        }
        if ($insurance) {
            $list = array_values(array_filter($list, function ($d) use ($insurance) {
                return in_array($insurance, self::doctor_insurances($d->ID), true);
            }));
        }
        return $list;
    }

    public static function doctor_photos() {
        $imgs = get_posts([
            'post_type'      => 'attachment',
            'posts_per_page' => 60,
            'post_mime_type' => 'image',
            'orderby'        => 'title',
            'order'          => 'ASC',
            'meta_query'     => [['key' => '_wp_attached_file', 'value' => 'doctors', 'compare' => 'LIKE']],
        ]);
        $out = [];
        foreach ($imgs as $i) {
            $out[] = ['id' => $i->ID, 'url' => wp_get_attachment_image_url($i->ID, 'thumbnail'), 'title' => $i->post_title];
        }
        return $out;
    }

    /* ---------- AJAX helpers ---------- */
    public static function guard() {
        check_ajax_referer('omid_clinic', 'nonce');
    }

    public static function ok($data = []) {
        wp_send_json_success($data);
    }

    public static function err($msg, $code = 400) {
        wp_send_json_error(['message' => $msg], $code);
    }

    public static function ajax_send_otp() {
        self::guard();
        $mobile = self::norm_mobile($_POST['mobile'] ?? '');
        if (!$mobile) self::err('شماره موبایل درست نیست (۱۱ رقم با شروع ۰۹).');
        if (self::make_otp($mobile) === false) {
            self::err('ارسال کد محدود شده؛ یک دقیقه صبر کنید و دوباره تلاش کنید.');
        }
        $s = self::settings();
        self::ok([
            'message' => empty($s['faraz_api_key'])
                ? 'حالت تست: کد ورود در لاگ پنل دولوپر/پیشخوان ثبت شد (پیامک واقعی ارسال نشد).'
                : 'کد پیامکی ارسال شد.',
        ]);
    }

    public static function ajax_doctors_by_dept() {
        self::guard();
        global $wpdb;
        $t    = self::tables();
        $dept = sanitize_text_field(wp_unslash($_POST['department'] ?? ''));
        $spec = sanitize_text_field(wp_unslash($_POST['specialty'] ?? ''));
        $ins  = sanitize_text_field(wp_unslash($_POST['insurance'] ?? ''));
        if ($ins && !in_array($ins, self::insurances(), true)) {
            self::err('بیمه معتبر نیست.');
        }

        $docs = self::doctors($dept, $spec, $ins);
        $ids  = wp_list_pluck($docs, 'ID');

        // Bulk prefetch to eliminate N+1 queries across 203 doctors (600+ queries -> ~4 queries)
        $ratings_map = [];
        $booked_map  = [];
        if ($ids) {
            update_meta_cache('post', $ids);
            update_object_term_cache($ids, 'omid_doctor');

            $r_rows = $wpdb->get_results("SELECT doctor_id, COUNT(*) c, AVG(rating) a FROM {$t['reviews']} WHERE status='approved' GROUP BY doctor_id");
            foreach ($r_rows as $r) {
                $ratings_map[(int) $r->doctor_id] = ['count' => (int) $r->c, 'average' => round((float) $r->a, 1)];
            }

            $today = self::today();
            $end   = self::date_offset(30);
            $b_rows = $wpdb->get_results($wpdb->prepare(
                "SELECT doctor_id, appt_date, appt_time FROM {$t['appt']} WHERE appt_date>=%s AND appt_date<=%s AND status IN ('pending','confirmed')",
                $today,
                $end
            ));
            foreach ($b_rows as $b) {
                $booked_map[(int) $b->doctor_id][$b->appt_date . ' ' . $b->appt_time] = 1;
            }
        }

        $out = [];
        foreach ($docs as $d) {
            $out[] = [
                'id'              => $d->ID,
                'name'            => $d->post_title,
                'degree'          => self::doctor_specialty($d->ID),
                'department'      => (string) get_post_meta($d->ID, '_omid_dept_name', true),
                'schedule'        => (string) get_post_meta($d->ID, '_omid_schedule', true),
                'photo'           => get_the_post_thumbnail_url($d->ID, 'thumbnail') ?: '',
                'insurances'      => self::doctor_insurances($d->ID),
                'rating'          => $ratings_map[$d->ID] ?? ['count' => 0, 'average' => 0],
                'first_available' => self::first_available($d->ID, 30, $booked_map),
            ];
        }
        self::ok(['doctors' => $out, 'insurances' => self::insurances()]);
    }

    public static function ajax_slots() {
        self::guard();
        global $wpdb;
        $t      = self::tables();
        $doctor = (int) ($_POST['doctor_id'] ?? 0);
        $date   = sanitize_text_field(wp_unslash($_POST['date'] ?? ''));
        if (!$doctor || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            self::err('پزشک و روز لازم است.');
        }
        $doc_post = get_post($doctor);
        if (!$doc_post || $doc_post->post_type !== 'omid_doctor' || $doc_post->post_status !== 'publish') {
            self::err('پزشک پیدا نشد.');
        }

        $off   = array_filter(array_map('trim', explode(',', (string) get_post_meta($doctor, '_omid_off_dates', true))));
        $today = self::today();
        $now   = self::now_time();
        if (in_array($date, $off, true) || $date < $today || self::is_clinic_closed($date)) {
            $out = [];
            foreach (self::slot_times() as $time) {
                $out[] = ['time' => $time, 'label' => self::fa($time), 'free' => false, 'booked' => false, 'past' => true];
            }
            self::ok(['slots' => $out, 'off' => true]);
        }

        $booked = $wpdb->get_col($wpdb->prepare(
            "SELECT appt_time FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND status IN ('pending','confirmed')",
            $doctor,
            $date
        ));
        $out = [];
        foreach (self::slot_times() as $time) {
            $is_past   = ($date === $today && $time <= $now);
            $is_booked = in_array($time, $booked, true);
            $out[]     = [
                'time'   => $time,
                'label'  => self::fa($time),
                'free'   => !$is_past && !$is_booked,
                'booked' => $is_booked && !$is_past,
                'past'   => $is_past,
            ];
        }
        self::ok(['slots' => $out, 'off' => false]);
    }

    public static function ajax_verify_book() {
        self::guard();
        global $wpdb;
        $t           = self::tables();
        $mobile      = self::norm_mobile($_POST['mobile'] ?? '');
        $name        = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $national_id = self::norm_national_id($_POST['national_id'] ?? '');
        if ($national_id === false) self::err('کد ملی درست نیست (۱۰ رقم معتبر).');

        $doctor_id = (int) ($_POST['doctor_id'] ?? 0);
        $date      = sanitize_text_field(wp_unslash($_POST['date'] ?? ''));
        $time      = sanitize_text_field(wp_unslash($_POST['time'] ?? ''));
        if (!$mobile || !$name || !$doctor_id || !$date || !$time) {
            self::err('همه فیلدهای ضروری لازم است.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($time, self::slot_times(), true) || self::is_slot_in_past($date, $time) || $date > self::date_offset(60)) {
            self::err('روز یا ساعت معتبر نیست (یا زمان آن گذشته است).');
        }

        $doc_post = get_post($doctor_id);
        if (!$doc_post || $doc_post->post_type !== 'omid_doctor' || $doc_post->post_status !== 'publish') {
            self::err('پزشک پیدا نشد.');
        }
        $off = array_filter(array_map('trim', explode(',', (string) get_post_meta($doctor_id, '_omid_off_dates', true))));
        if (in_array($date, $off, true)) {
            self::err('پزشک در این روز تعطیل است.');
        }
        if (self::is_clinic_closed($date)) {
            self::err('کلینیک در روز جمعه تعطیل است؛ شنبه تا پنج‌شنبه انتخاب کنید.');
        }

        // Logged-in patient with matching mobile (and non-conflicting national_id) can book without re-OTP
        $cur_uid    = get_current_user_id();
        $cur_role   = self::role_of();
        $cur_mobile = $cur_uid ? (string) get_user_meta($cur_uid, 'omid_mobile', true) : '';
        $cur_nid    = $cur_uid ? (string) get_user_meta($cur_uid, 'omid_national_id', true) : '';
        $same_person = ($cur_uid > 0 && $cur_mobile === $mobile && ($national_id === '' || $cur_nid === '' || $cur_nid === $national_id));
        if (!$same_person && !self::check_otp($mobile, $_POST['code'] ?? '')) {
            self::err('کد پیامکی درست نیست یا منقضی شده.');
        }

        $lock = 'omid_slot_' . $doctor_id . '_' . $date . '_' . $time;
        if ((int) $wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s,5)", $lock)) !== 1) {
            self::err('سامانه شلوغ است؛ چند لحظه دیگر دوباره تلاش کنید.');
        }

        $taken = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('pending','confirmed')",
            $doctor_id,
            $date,
            $time
        ));
        if ($taken) {
            $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock));
            self::err('این ساعت تازه پر شد؛ ساعت دیگری انتخاب کنید یا در لیست انتظار ثبت شوید.');
        }

        $patient = self::ensure_patient($mobile, $name, $national_id);
        do {
            $tracking = 'OMD-' . strtoupper(wp_generate_password(8, false));
        } while ($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE tracking=%s", $tracking)));

        $ins = $wpdb->insert($t['appt'], [
            'patient_id'   => $patient ? $patient->ID : 0,
            'patient_name' => $name,
            'mobile'       => $mobile,
            'national_id'  => $national_id,
            'doctor_id'    => $doctor_id,
            'doctor_name'  => $doc_post->post_title,
            'department'   => (string) get_post_meta($doctor_id, '_omid_dept_name', true),
            'appt_date'    => $date,
            'appt_time'    => $time,
            'status'       => 'pending',
            'tracking'     => $tracking,
            'created_at'   => self::mysql_now(),
        ]);
        $appt_id = (int) $wpdb->insert_id;
        $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock));

        if (!$ins) {
            self::err('این ساعت تازه پر شد؛ ساعت دیگری انتخاب کنید.');
        }

        self::audit('appointment_booked', 'appointment', $appt_id, [
            'mobile'    => $mobile,
            'doctor_id' => $doctor_id,
            'date'      => $date,
            'time'      => $time,
            'tracking'  => $tracking,
        ]);

        // Only switch auth cookie if visitor was anonymous or already a patient (never overwrite staff/admin session)
        if ($patient && (!$cur_uid || $cur_role === 'omid_patient')) {
            wp_set_current_user($patient->ID);
            wp_set_auth_cookie($patient->ID, true);
        }

        $when = self::jdate($date, true) . ' ساعت ' . self::fa($time);
        self::sms(
            $mobile,
            'confirm',
            "نوبت شما در بیمارستان امید ثبت شد. پزشک: {$doc_post->post_title} — $when — کد رهگیری: $tracking",
            ['doctor' => $doc_post->post_title, 'date' => $when, 'tracking' => $tracking]
        );

        self::ok(['id' => $appt_id, 'tracking' => $tracking, 'when' => $when, 'message' => 'نوبت ثبت شد.']);
    }

    public static function ajax_patient_login() {
        self::guard();
        $mobile      = self::norm_mobile($_POST['mobile'] ?? '');
        $national_id = self::norm_national_id($_POST['national_id'] ?? '');
        if ($national_id === false) self::err('کد ملی درست نیست.');
        if (!$mobile || !self::check_otp($mobile, $_POST['code'] ?? '')) {
            self::err('کد پیامکی درست نیست یا منقضی شده.');
        }

        $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $u    = $national_id ? self::ensure_patient($mobile, $name, $national_id) : self::user_by_mobile($mobile);
        if (!$u) {
            $u = self::ensure_patient($mobile, $name);
        }
        if (!$u) {
            self::err('خطا در ایجاد پروفایل کاربری.');
        }

        // Security hardening: SMS OTP login is strictly for patients and doctors, never admin/staff accounts
        $u_role = self::role_of($u);
        if (!in_array($u_role, ['omid_patient', 'omid_doctor'], true)) {
            self::err('ورود کارکنان و مدیران فقط از طریق صفحه ورود امنیتی سیستم انجام می‌شود.', 403);
        }

        wp_set_current_user($u->ID);
        wp_set_auth_cookie($u->ID, true);
        self::ok(['name' => $u->display_name, 'roles' => $u->roles]);
    }

    public static function appt_rows($where, $args = []) {
        global $wpdb;
        $t   = self::tables();
        $sql = "SELECT * FROM {$t['appt']} WHERE $where ORDER BY appt_date DESC, appt_time DESC LIMIT 200";
        $rows = $args ? $wpdb->get_results($wpdb->prepare($sql, ...$args)) : $wpdb->get_results($sql);
        $labels = self::status_labels();
        foreach ($rows as $r) {
            $r->jdate        = self::jdate($r->appt_date, true);
            $r->jtime        = self::fa($r->appt_time);
            $r->status_label = $labels[$r->status] ?? $r->status;
        }
        return $rows;
    }

    public static function ajax_my_appointments() {
        self::guard();
        if (!is_user_logged_in()) self::err('وارد نشده‌اید.', 401);

        $uid    = get_current_user_id();
        $mobile = (string) get_user_meta($uid, 'omid_mobile', true);

        if (isset($_POST['name'])) {
            $new_name = sanitize_text_field(wp_unslash($_POST['name']));
            if ($new_name !== '') {
                wp_update_user(['ID' => $uid, 'display_name' => $new_name]);
            }
        }
        if (isset($_POST['national_id']) && $_POST['national_id'] !== '') {
            $nid = self::norm_national_id($_POST['national_id']);
            if ($nid === false) self::err('کد ملی درست نیست.');
            $other = self::user_by_national_id($nid);
            if ($other && (int) $other->ID !== $uid) {
                self::err('این کد ملی روی پروفایل دیگری ثبت است.');
            }
            update_user_meta($uid, 'omid_national_id', $nid);
        }

        $nid = (string) get_user_meta($uid, 'omid_national_id', true);
        if ($nid) {
            $rows = self::appt_rows('(patient_id=%d OR (mobile=%s AND national_id=%s))', [$uid, $mobile, $nid]);
        } else {
            $rows = $mobile
                ? self::appt_rows('(patient_id=%d OR (mobile=%s AND national_id=%s))', [$uid, $mobile, ''])
                : self::appt_rows('patient_id=%d', [$uid]);
        }

        $user = get_user_by('id', $uid);
        self::ok([
            'appointments' => $rows,
            'profile'      => [
                'name'            => $user ? $user->display_name : '',
                'mobile'          => $mobile ? self::fa($mobile) : '',
                'raw_mobile'      => $mobile,
                'national_id'     => $nid ? self::fa($nid) : '',
                'raw_national_id' => $nid,
            ],
        ]);
    }

    public static function own_appt($id) {
        if (!is_user_logged_in()) return null;
        global $wpdb;
        $t = self::tables();
        $r = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['appt']} WHERE id=%d", (int) $id));
        if (!$r) return null;

        // Only staff with manage_appointments (secretary/manager/admin) can modify others' appointments; reception CANNOT.
        if (self::can('manage_appointments')) return $r;

        $uid    = get_current_user_id();
        $mobile = (string) get_user_meta($uid, 'omid_mobile', true);
        $nid    = (string) get_user_meta($uid, 'omid_national_id', true);

        if ((int) $r->patient_id === $uid) return $r;
        if ($nid !== '') {
            return ($mobile && $r->mobile === $mobile && $r->national_id === $nid) ? $r : null;
        }
        return ($mobile && $r->mobile === $mobile && empty($r->national_id)) ? $r : null;
    }

    public static function ajax_cancel_appt() {
        self::guard();
        if (!is_user_logged_in()) self::err('وارد نشده‌اید.', 401);
        global $wpdb;
        $t = self::tables();
        $r = self::own_appt((int) ($_POST['id'] ?? 0));
        if (!$r) self::err('نوبت پیدا نشد یا دسترسی ندارید.', 403);
        if (in_array($r->status, ['cancelled', 'done'], true)) {
            self::err('این نوبت قابل لغو نیست.');
        }

        $wpdb->update($t['appt'], ['status' => 'cancelled'], ['id' => $r->id]);
        self::audit('appointment_cancelled', 'appointment', $r->id, [
            'mobile'      => $r->mobile,
            'doctor_id'   => (int) $r->doctor_id,
            'date'        => $r->appt_date,
            'time'        => $r->appt_time,
            'tracking'    => $r->tracking,
            'from_status' => $r->status,
            'by'          => self::role_of() ?: 'patient',
        ]);
        self::notify_waitlist($r->doctor_id, $r->appt_date, $r->appt_time);
        self::sms($r->mobile, 'cancel', "نوبت شما در بیمارستان امید لغو شد. کد رهگیری: {$r->tracking}", ['tracking' => $r->tracking]);
        self::ok(['message' => 'نوبت لغو شد.']);
    }

    public static function ajax_reschedule_appt() {
        self::guard();
        if (!is_user_logged_in()) self::err('وارد نشده‌اید.', 401);
        global $wpdb;
        $t = self::tables();
        $r = self::own_appt((int) ($_POST['id'] ?? 0));
        if (!$r) self::err('نوبت پیدا نشد یا دسترسی ندارید.', 403);
        if (in_array($r->status, ['cancelled', 'done'], true)) {
            self::err('این نوبت قابل جابه‌جایی نیست.');
        }

        $date = sanitize_text_field(wp_unslash($_POST['date'] ?? ''));
        $time = sanitize_text_field(wp_unslash($_POST['time'] ?? ''));
        if (!$date || !$time || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($time, self::slot_times(), true) || self::is_slot_in_past($date, $time) || $date > self::date_offset(60)) {
            self::err('روز و ساعت تازه معتبر لازم است.');
        }
        if ($r->appt_date === $date && $r->appt_time === $time) {
            self::err('روز و ساعت تازه با زمان فعلی یکی است.');
        }

        $doc_post = get_post((int) $r->doctor_id);
        if (!$doc_post || $doc_post->post_type !== 'omid_doctor' || $doc_post->post_status !== 'publish') {
            self::err('این پزشک در حال حاضر فعال نیست.');
        }
        $off = array_filter(array_map('trim', explode(',', (string) get_post_meta($r->doctor_id, '_omid_off_dates', true))));
        if (in_array($date, $off, true)) {
            self::err('پزشک در روز انتخاب‌شده تعطیل است.');
        }
        if (self::is_clinic_closed($date)) {
            self::err('کلینیک در روز جمعه تعطیل است؛ شنبه تا پنج‌شنبه انتخاب کنید.');
        }

        $lock = 'omid_slot_' . $r->doctor_id . '_' . $date . '_' . $time;
        if ((int) $wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s,5)", $lock)) !== 1) {
            self::err('سامانه شلوغ است؛ چند لحظه دیگر دوباره تلاش کنید.');
        }

        $taken = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('pending','confirmed') AND id<>%d",
            $r->doctor_id,
            $date,
            $time,
            $r->id
        ));
        if ($taken) {
            $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock));
            self::err('این ساعت پر است.');
        }

        $old_date = $r->appt_date;
        $old_time = $r->appt_time;
        $upd = $wpdb->update($t['appt'], [
            'appt_date' => $date,
            'appt_time' => $time,
            'status'    => 'pending',
            'reminded'  => 0,
        ], ['id' => $r->id]);
        $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock));

        if ($upd === false) {
            self::err('این ساعت تازه پر شد؛ ساعت دیگری انتخاب کنید.');
        }

        // Notify waitlist for the OLD freed slot
        self::notify_waitlist($r->doctor_id, $old_date, $old_time);

        self::audit('appointment_rescheduled', 'appointment', $r->id, [
            'mobile'   => $r->mobile,
            'from'     => $old_date . ' ' . $old_time,
            'to'       => $date . ' ' . $time,
            'tracking' => $r->tracking,
        ]);
        $when = self::jdate($date, true) . ' ساعت ' . self::fa($time);
        self::sms($r->mobile, 'confirm', "نوبت شما در بیمارستان امید جابه‌جا شد: $when — کد رهگیری: {$r->tracking}", ['date' => $when, 'tracking' => $r->tracking]);
        self::ok(['message' => 'نوبت جابه‌جا شد: ' . $when]);
    }

    public static function stats($doctor_id = 0) {
        global $wpdb;
        $t         = self::tables();
        $doctor_id = (int) $doctor_id;
        $today     = self::today();
        if ($doctor_id > 0) {
            return [
                'patients'  => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT mobile) FROM {$t['appt']} WHERE doctor_id=%d", $doctor_id)),
                'total'     => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d", $doctor_id)),
                'done'      => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND status='done'", $doctor_id)),
                'cancelled' => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND status='cancelled'", $doctor_id)),
                'today'     => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND status IN ('pending','confirmed')", $doctor_id, $today)),
                'upcoming'  => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date>=%s AND status IN ('pending','confirmed')", $doctor_id, $today)),
            ];
        }
        return [
            'patients'  => (int) $wpdb->get_var("SELECT COUNT(DISTINCT mobile) FROM {$t['appt']}"),
            'total'     => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t['appt']}"),
            'done'      => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t['appt']} WHERE status='done'"),
            'cancelled' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t['appt']} WHERE status='cancelled'"),
            'today'     => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE appt_date=%s AND status IN ('pending','confirmed')", $today)),
            'upcoming'  => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE appt_date>=%s AND status IN ('pending','confirmed')", $today)),
        ];
    }

    public static function ajax_staff_data() {
        self::guard();
        if (!self::is_staff()) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t = self::tables();

        $caps = [
            'view_appointments'   => self::can('view_appointments'),
            'manage_appointments' => self::can('manage_appointments'),
            'chat'                => self::can('chat'),
            'chat_refer'          => self::can('chat_refer'),
            'add_doctor'          => self::can('add_doctor'),
            'edit_doctor'         => self::can('edit_doctor'),
            'delete_doctor'       => self::can('delete_doctor'),
            'reviews'             => self::can('reviews'),
            'waitlist'            => self::can('waitlist'),
            'export'              => self::can('export'),
            'stats'               => self::can('stats'),
            'developer'           => self::can('developer'),
        ];

        $payload = [
            'role'         => self::role_of(),
            'caps'         => $caps,
            'appointments' => self::appt_rows('1=1'),
            'unread_chat'  => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND is_read=0"),
            // Default empty for roles without permissions (prevents data leak to reception)
            'stats'            => null,
            'by_doctor'        => [],
            'by_dept'          => [],
            'by_specialty'     => [],
            'views'            => [],
            'today_views'      => 0,
            'patients'         => [],
            'insurances'       => self::insurances(),
            'archived_doctors' => [],
            'active_doctors'   => [],
            'reviews_pending'  => [],
            'waitlist'         => [],
            'departments'      => [],
            'specialties'      => [],
            'photos'           => [],
        ];

        if ($caps['stats']) {
            $payload['stats']        = self::stats();
            $payload['by_doctor']    = $wpdb->get_results("SELECT doctor_name,COUNT(*) total,SUM(status='done') done,SUM(status='cancelled') cancelled FROM {$t['appt']} GROUP BY doctor_name ORDER BY total DESC LIMIT 20");
            $payload['by_dept']      = $wpdb->get_results("SELECT department,COUNT(*) total FROM {$t['appt']} GROUP BY department ORDER BY total DESC LIMIT 20");
            $payload['by_specialty'] = $wpdb->get_results("SELECT COALESCE(NULLIF(pm.meta_value,''),'نامشخص') specialty,COUNT(*) total FROM {$t['appt']} a LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id=a.doctor_id AND pm.meta_key='_omid_degree' GROUP BY specialty ORDER BY total DESC LIMIT 20");
            $payload['views']        = $wpdb->get_results("SELECT path,SUM(views) total FROM {$t['views']} GROUP BY path ORDER BY total DESC LIMIT 15");
            $payload['today_views']  = (int) $wpdb->get_var($wpdb->prepare("SELECT SUM(views) FROM {$t['views']} WHERE day=%s", self::today()));
            $patients = get_users(['role' => 'omid_patient', 'number' => 100]);
            foreach ($patients as $p) {
                $nid = (string) get_user_meta($p->ID, 'omid_national_id', true);
                $payload['patients'][] = [
                    'name'        => $p->display_name,
                    'mobile'      => self::fa(get_user_meta($p->ID, 'omid_mobile', true)),
                    'national_id' => $nid ? self::fa($nid) : '—',
                ];
            }
        }

        if ($caps['add_doctor'] || $caps['edit_doctor']) {
            $payload['departments'] = self::departments();
            $payload['specialties'] = self::specialties();
            $payload['photos']      = self::doctor_photos();
        }

        if ($caps['reviews']) {
            $revs = $wpdb->get_results("SELECT * FROM {$t['reviews']} WHERE status='pending' ORDER BY id DESC LIMIT 100");
            foreach ($revs as $rv) {
                $rv->jdate       = self::jdate($rv->created_at);
                $rv->doctor_name = get_the_title((int) $rv->doctor_id) ?: ('پزشک #' . $rv->doctor_id);
            }
            $payload['reviews_pending'] = $revs;
        }

        if ($caps['waitlist']) {
            $wl_labels = self::waitlist_labels();
            $wl        = $wpdb->get_results("SELECT * FROM {$t['waitlist']} WHERE status IN ('waiting','notified') ORDER BY id ASC LIMIT 100");
            foreach ($wl as $w) {
                $w->jdate        = self::jdate($w->appt_date, true);
                $w->jtime        = self::fa($w->appt_time);
                $w->status_label = $wl_labels[$w->status] ?? $w->status;
            }
            $payload['waitlist'] = $wl;
        }

        if ($caps['delete_doctor']) {
            $arch = get_posts([
                'post_type'      => 'omid_doctor',
                'post_status'    => 'draft',
                'posts_per_page' => -1,
                'meta_query'     => [['key' => '_omid_archived_at', 'compare' => 'EXISTS']],
            ]);
            foreach ($arch as $d) {
                $at = (string) get_post_meta($d->ID, '_omid_archived_at', true);
                $payload['archived_doctors'][] = [
                    'id'          => $d->ID,
                    'name'        => $d->post_title,
                    'department'  => (string) get_post_meta($d->ID, '_omid_dept_name', true),
                    'specialty'   => self::doctor_specialty($d->ID),
                    'archived_at' => $at,
                    'jdate'       => self::jdatetime($at),
                ];
            }
            $active = get_posts([
                'post_type'      => 'omid_doctor',
                'post_status'    => 'publish',
                'posts_per_page' => 250,
                'orderby'        => 'title',
                'order'          => 'ASC',
            ]);
            $aids = wp_list_pluck($active, 'ID');
            if ($aids) {
                update_meta_cache('post', $aids);
                update_object_term_cache($aids, 'omid_doctor');
            }
            foreach ($active as $d) {
                $payload['active_doctors'][] = [
                    'id'         => $d->ID,
                    'name'       => $d->post_title,
                    'department' => (string) get_post_meta($d->ID, '_omid_dept_name', true),
                    'specialty'  => self::doctor_specialty($d->ID),
                    'schedule'   => (string) get_post_meta($d->ID, '_omid_schedule', true),
                    'off_dates'  => (string) get_post_meta($d->ID, '_omid_off_dates', true),
                ];
            }
        }

        self::ok($payload);
    }

    public static function ajax_staff_action() {
        self::guard();
        if (!self::can('manage_appointments')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t      = self::tables();
        $id     = (int) ($_POST['id'] ?? 0);
        $action = sanitize_text_field(wp_unslash($_POST['do'] ?? ''));
        $r      = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['appt']} WHERE id=%d", $id));
        if (!$r) self::err('نوبت پیدا نشد.');

        $map = ['confirm' => 'confirmed', 'cancel' => 'cancelled', 'done' => 'done'];
        if (!isset($map[$action])) self::err('عملیات نامعتبر.');
        if (in_array($r->status, ['cancelled', 'done'], true)) {
            self::err('این نوبت بسته شده و قابل تغییر نیست.');
        }

        $wpdb->update($t['appt'], ['status' => $map[$action]], ['id' => $id]);
        self::audit('appointment_' . $action, 'appointment', $id, [
            'mobile'      => $r->mobile,
            'doctor_id'   => (int) $r->doctor_id,
            'date'        => $r->appt_date,
            'time'        => $r->appt_time,
            'tracking'    => $r->tracking,
            'from_status' => $r->status,
            'to_status'   => $map[$action],
        ]);
        if ($action === 'cancel') {
            self::notify_waitlist($r->doctor_id, $r->appt_date, $r->appt_time);
            self::sms($r->mobile, 'cancel', "نوبت شما در بیمارستان امید لغو شد. کد رهگیری: {$r->tracking}", ['tracking' => $r->tracking]);
        }
        if ($action === 'confirm') {
            self::sms($r->mobile, 'confirm', "نوبت شما در بیمارستان امید تأیید شد: " . self::jdate($r->appt_date, true) . " ساعت " . self::fa($r->appt_time) . " — کد رهگیری: {$r->tracking}", ['tracking' => $r->tracking]);
        }
        self::ok(['message' => 'انجام شد.']);
    }

    public static function ajax_add_doctor() {
        self::guard();
        if (!self::can('add_doctor')) self::err('دسترسی ندارید.', 403);
        $name     = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $degree   = sanitize_text_field(wp_unslash($_POST['specialty'] ?? ($_POST['degree'] ?? '')));
        $dept     = sanitize_text_field(wp_unslash($_POST['department'] ?? ''));
        $mobile   = self::norm_mobile($_POST['mobile'] ?? '');
        $schedule = sanitize_text_field(wp_unslash($_POST['schedule'] ?? ''));
        $about    = sanitize_textarea_field(wp_unslash($_POST['about'] ?? ''));
        $photo_id = (int) ($_POST['photo_id'] ?? 0);

        if (!$name || !$dept || !$degree || !$mobile) {
            self::err('نام، تخصص، بخش و موبایل پزشک لازم است.');
        }
        if (!in_array($degree, self::specialties(), true)) self::err('تخصص را از فهرست انتخاب کنید.');
        if (!in_array($dept, self::departments(), true)) self::err('بخش را از فهرست انتخاب کنید.');

        $post_id = wp_insert_post([
            'post_type'    => 'omid_doctor',
            'post_status'  => 'publish',
            'post_title'   => $name,
            'post_content' => $about,
            'post_excerpt' => wp_trim_words($about, 25),
        ], true);
        if (is_wp_error($post_id) || !$post_id) {
            self::err('ثبت پزشک انجام نشد.');
        }

        update_post_meta($post_id, '_omid_degree', $degree);
        update_post_meta($post_id, '_omid_dept_name', $dept);
        update_post_meta($post_id, '_omid_schedule', $schedule);
        update_post_meta($post_id, '_omid_accepting', 'yes');
        update_post_meta($post_id, '_omid_mobile', $mobile);
        update_post_meta($post_id, '_omid_insurances', self::clean_insurances($_POST['insurances'] ?? ''));
        wp_set_object_terms($post_id, $degree, 'omid_specialty', false);
        if ($photo_id && get_post_type($photo_id) === 'attachment') {
            set_post_thumbnail($post_id, $photo_id);
        }

        $u = self::user_by_mobile($mobile);
        if (!$u) {
            $uid = wp_insert_user([
                'user_login'   => 'd_' . $mobile,
                'user_pass'    => wp_generate_password(24),
                'display_name' => $name,
                'role'         => 'omid_doctor',
            ]);
            if (!is_wp_error($uid)) {
                update_user_meta($uid, 'omid_mobile', $mobile);
                update_user_meta($uid, 'omid_doctor_post_id', $post_id);
            }
        } else {
            if (!in_array(self::role_of($u), ['administrator', 'omid_clinic_manager', 'omid_secretary', 'omid_reception'], true)) {
                $u->add_role('omid_doctor');
                update_user_meta($u->ID, 'omid_doctor_post_id', $post_id);
            }
        }

        self::audit('doctor_added', 'doctor', $post_id, ['name' => $name, 'department' => $dept, 'specialty' => $degree, 'mobile' => $mobile]);
        self::ok(['message' => 'پزشک اضافه شد و با موبایل و کد پیامکی می‌تواند وارد شود.', 'doctor_id' => $post_id]);
    }

    public static function ajax_doctor_data() {
        self::guard();
        if (!is_user_logged_in()) self::err('وارد نشده‌اید.', 401);
        $post_id = (int) get_user_meta(get_current_user_id(), 'omid_doctor_post_id', true);
        if (!$post_id && !current_user_can('administrator')) {
            self::err('حساب پزشک پیدا نشد.', 403);
        }
        self::ok([
            'stats'        => self::stats($post_id),
            'appointments' => $post_id ? self::appt_rows('doctor_id=%d', [$post_id]) : [],
            'name'         => wp_get_current_user()->display_name,
        ]);
    }

    public static function notify_waitlist($doctor_id, $date, $time) {
        global $wpdb;
        $t = self::tables();
        $w = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$t['waitlist']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status='waiting' ORDER BY id ASC LIMIT 1",
            (int) $doctor_id,
            $date,
            $time
        ));
        if (!$w) return null;
        $when = self::jdate($date, true) . ' ساعت ' . self::fa($time);
        self::sms(
            $w->mobile,
            'confirm',
            "ساعت نوبت بیمارستان امید خالی شد: {$w->doctor_name} — $when — برای رزرو اقدام کنید.",
            ['doctor' => $w->doctor_name, 'date' => $when]
        );
        $wpdb->update($t['waitlist'], ['status' => 'notified'], ['id' => $w->id]);
        return $w;
    }

    public static function ajax_first_available() {
        self::guard();
        $doctor = (int) ($_POST['doctor_id'] ?? 0);
        $dept   = sanitize_text_field(wp_unslash($_POST['department'] ?? ''));
        if ($doctor) {
            $doc = get_post($doctor);
            if (!$doc || $doc->post_type !== 'omid_doctor' || $doc->post_status !== 'publish') {
                self::err('پزشک پیدا نشد.');
            }
            self::ok(['doctor_id' => $doctor, 'doctor_name' => $doc->post_title, 'first_available' => self::first_available($doctor)]);
        }
        if (!$dept) self::err('پزشک یا بخش لازم است.');

        global $wpdb;
        $t      = self::tables();
        $docs   = self::doctors($dept);
        $booked = [];
        $rows   = $wpdb->get_results($wpdb->prepare(
            "SELECT doctor_id, appt_date, appt_time FROM {$t['appt']} WHERE appt_date>=%s AND appt_date<=%s AND status IN ('pending','confirmed')",
            self::today(),
            self::date_offset(30)
        ));
        foreach ($rows as $b) {
            $booked[(int) $b->doctor_id][$b->appt_date . ' ' . $b->appt_time] = 1;
        }
        $best = null;
        foreach ($docs as $d) {
            $f = self::first_available($d->ID, 30, $booked);
            if (!$f) continue;
            $key = $f['date'] . ' ' . $f['time'];
            if (!$best || $key < $best['key']) {
                $best = ['key' => $key, 'doctor_id' => $d->ID, 'doctor_name' => $d->post_title, 'first_available' => $f];
            }
        }
        if ($best) unset($best['key']);
        self::ok(['department' => $dept, 'best' => $best]);
    }

    public static function ajax_submit_review() {
        self::guard();
        global $wpdb;
        $t = self::tables();
        if (!is_user_logged_in()) self::err('برای نظر دادن وارد پروفایل بیمار شوید.', 401);

        $doctor = (int) ($_POST['doctor_id'] ?? 0);
        $rating = (int) ($_POST['rating'] ?? 0);
        $text   = sanitize_textarea_field(wp_unslash($_POST['review'] ?? ''));
        $doc    = get_post($doctor);
        if (!$doc || $doc->post_type !== 'omid_doctor' || $doc->post_status !== 'publish' || $rating < 1 || $rating > 5 || mb_strlen($text) < 3 || mb_strlen($text) > 1000) {
            self::err('پزشک معتبر، امتیاز ۱ تا ۵ و متن نظر (حداقل ۳ کاراکتر) لازم است.');
        }

        $uid = get_current_user_id();
        $dup = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['reviews']} WHERE doctor_id=%d AND patient_id=%d AND created_at>=%s",
            $doctor,
            $uid,
            self::mysql_offset(-86400)
        ));
        if ($dup > 0) {
            self::err('شما امروز برای این پزشک نظر ثبت کرده‌اید.');
        }

        $mobile = (string) get_user_meta($uid, 'omid_mobile', true);
        $wpdb->insert($t['reviews'], [
            'doctor_id'    => $doctor,
            'patient_id'   => $uid,
            'patient_name' => wp_get_current_user()->display_name,
            'mobile'       => $mobile,
            'rating'       => $rating,
            'review'       => $text,
            'status'       => 'pending',
            'created_at'   => self::mysql_now(),
        ]);
        $rid = (int) $wpdb->insert_id;
        self::audit('review_submitted', 'review', $rid, ['doctor_id' => $doctor, 'rating' => $rating, 'mobile' => $mobile]);
        self::ok(['message' => 'نظر شما ثبت شد و پس از تأیید منشی نمایش داده می‌شود.', 'review_id' => $rid]);
    }

    public static function ajax_doctor_reviews() {
        self::guard();
        global $wpdb;
        $t      = self::tables();
        $doctor = (int) ($_POST['doctor_id'] ?? 0);
        if (!$doctor) self::err('پزشک لازم است.');
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT patient_name,rating,review,created_at FROM {$t['reviews']} WHERE doctor_id=%d AND status='approved' ORDER BY id DESC LIMIT 50",
            $doctor
        ));
        foreach ($rows as $r) {
            $r->jdate = self::jdate($r->created_at);
        }
        self::ok(['rating' => self::doctor_rating($doctor), 'reviews' => $rows]);
    }

    public static function ajax_review_action() {
        self::guard();
        if (!self::can('reviews')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t   = self::tables();
        $id  = (int) ($_POST['id'] ?? 0);
        $do  = sanitize_text_field(wp_unslash($_POST['do'] ?? ''));
        $map = ['approve' => 'approved', 'reject' => 'rejected'];
        if (!isset($map[$do]) || !$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['reviews']} WHERE id=%d", $id))) {
            self::err('نظر یا عملیات معتبر نیست.');
        }
        $wpdb->update($t['reviews'], ['status' => $map[$do]], ['id' => $id]);
        self::audit('review_' . $do, 'review', $id, ['status' => $map[$do]]);
        self::ok(['message' => 'انجام شد.']);
    }

    public static function ajax_join_waitlist() {
        self::guard();
        global $wpdb;
        $t           = self::tables();
        $mobile      = self::norm_mobile($_POST['mobile'] ?? '');
        $name        = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $national_id = self::norm_national_id($_POST['national_id'] ?? '');
        if ($national_id === false) self::err('کد ملی درست نیست.');

        $doctor = (int) ($_POST['doctor_id'] ?? 0);
        $date   = sanitize_text_field(wp_unslash($_POST['date'] ?? ''));
        $time   = sanitize_text_field(wp_unslash($_POST['time'] ?? ''));
        if (!$mobile || !$name || !$doctor || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($time, self::slot_times(), true) || self::is_slot_in_past($date, $time) || $date > self::date_offset(60)) {
            self::err('همه فیلدها با روز و ساعت معتبر لازم است.');
        }
        $doc = get_post($doctor);
        if (!$doc || $doc->post_type !== 'omid_doctor' || $doc->post_status !== 'publish') {
            self::err('پزشک پیدا نشد.');
        }
        $off = array_filter(array_map('trim', explode(',', (string) get_post_meta($doctor, '_omid_off_dates', true))));
        if (in_array($date, $off, true)) {
            self::err('پزشک در این روز تعطیل است.');
        }
        if (self::is_clinic_closed($date)) {
            self::err('کلینیک در روز جمعه تعطیل است؛ شنبه تا پنج‌شنبه انتخاب کنید.');
        }

        $cur_uid    = get_current_user_id();
        $cur_mobile = $cur_uid ? (string) get_user_meta($cur_uid, 'omid_mobile', true) : '';
        $cur_nid    = $cur_uid ? (string) get_user_meta($cur_uid, 'omid_national_id', true) : '';
        $same_person = ($cur_uid > 0 && $cur_mobile === $mobile && ($national_id === '' || $cur_nid === '' || $cur_nid === $national_id));
        if (!$same_person && !self::check_otp($mobile, $_POST['code'] ?? '')) {
            self::err('کد پیامکی درست نیست یا منقضی شده.');
        }

        $taken = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('pending','confirmed')",
            $doctor,
            $date,
            $time
        ));
        if (!$taken) self::err('این ساعت خالی است؛ مستقیم رزرو کنید.');

        $dup = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['waitlist']} WHERE mobile=%s AND national_id=%s AND doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('waiting','notified')",
            $mobile,
            $national_id,
            $doctor,
            $date,
            $time
        ));
        if ($dup) self::err('قبلاً در لیست انتظار این ساعت هستید.');

        $patient = self::ensure_patient($mobile, $name, $national_id);
        $wpdb->insert($t['waitlist'], [
            'patient_id'   => $patient ? $patient->ID : 0,
            'patient_name' => $name,
            'mobile'       => $mobile,
            'national_id'  => $national_id,
            'doctor_id'    => $doctor,
            'doctor_name'  => $doc->post_title,
            'department'   => (string) get_post_meta($doctor, '_omid_dept_name', true),
            'appt_date'    => $date,
            'appt_time'    => $time,
            'status'       => 'waiting',
            'created_at'   => self::mysql_now(),
        ]);
        $wid = (int) $wpdb->insert_id;
        $pos = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['waitlist']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status='waiting'",
            $doctor,
            $date,
            $time
        ));
        self::audit('waitlist_joined', 'waitlist', $wid, ['mobile' => $mobile, 'doctor_id' => $doctor, 'date' => $date, 'time' => $time]);
        self::ok(['message' => 'در لیست انتظار ثبت شدید؛ اگر ساعت خالی شود پیامک می‌آید.', 'position' => $pos, 'waitlist_id' => $wid]);
    }

    public static function ajax_waitlist_action() {
        self::guard();
        if (!self::can('waitlist')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t  = self::tables();
        $id = (int) ($_POST['id'] ?? 0);
        $do = sanitize_text_field(wp_unslash($_POST['do'] ?? ''));
        $w  = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['waitlist']} WHERE id=%d", $id));
        if (!$w || !in_array($do, ['notify', 'remove'], true)) {
            self::err('مورد یا عملیات معتبر نیست.');
        }
        if ($do === 'remove') {
            $wpdb->update($t['waitlist'], ['status' => 'removed'], ['id' => $id]);
        } else {
            $when = self::jdate($w->appt_date, true) . ' ساعت ' . self::fa($w->appt_time);
            self::sms($w->mobile, 'confirm', "درباره نوبت بیمارستان امید با پذیرش تماس بگیرید: {$w->doctor_name} — $when", ['doctor' => $w->doctor_name, 'date' => $when]);
            $wpdb->update($t['waitlist'], ['status' => 'notified'], ['id' => $id]);
        }
        self::audit('waitlist_' . $do, 'waitlist', $id, ['mobile' => $w->mobile, 'doctor_id' => (int) $w->doctor_id]);
        self::ok(['message' => 'انجام شد.']);
    }

    /* ---------- Chat ---------- */
    public static function ajax_chat_send() {
        self::guard();
        global $wpdb;
        $t   = self::tables();
        $key = sanitize_text_field(wp_unslash($_POST['session_key'] ?? ''));
        $msg = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        if (!self::valid_session_key($key)) self::err('شناسه گفتگوی معتبر لازم است.');
        if (!$msg || mb_strlen($msg) > 1000) self::err('پیام خالی یا خیلی بلند است.');

        $ip    = self::client_ip_hash();
        $burst = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND created_at>=%s AND (session_key=%s OR (ip_hash<>'' AND ip_hash=%s))",
            self::mysql_offset(-60),
            $key,
            $ip
        ));
        if ($burst >= 20) self::err('پیام‌ها خیلی سریع ارسال می‌شوند؛ کمی صبر کنید.');

        // Preserve existing thread routing metadata (assigned_role/priority/assigned_user) and reopen if closed
        $prev = $wpdb->get_row($wpdb->prepare("SELECT assigned_role,priority,assigned_user FROM {$t['chat']} WHERE session_key=%s ORDER BY id DESC LIMIT 1", $key));
        $assigned_role = $prev ? $prev->assigned_role : 'reception';
        $priority      = $prev ? $prev->priority : 'normal';
        $assigned_user = $prev ? (int) $prev->assigned_user : 0;

        $wpdb->insert($t['chat'], [
            'session_key'   => $key,
            'user_id'       => get_current_user_id(),
            'ip_hash'       => $ip,
            'name'          => sanitize_text_field(wp_unslash($_POST['name'] ?? '')),
            'mobile'        => self::norm_mobile($_POST['mobile'] ?? ''),
            'message'       => $msg,
            'sender'        => 'visitor',
            'chat_status'   => 'open',
            'assigned_role' => $assigned_role,
            'priority'      => $priority,
            'assigned_user' => $assigned_user,
            'created_at'    => self::mysql_now(),
        ]);
        if ($prev) {
            $wpdb->update($t['chat'], ['chat_status' => 'open'], ['session_key' => $key]);
        }
        self::ok(['message' => 'پیام شما ثبت شد؛ پذیرش پاسخ می‌دهد.']);
    }

    public static function ajax_chat_poll() {
        self::guard();
        global $wpdb;
        $t   = self::tables();
        $key = sanitize_text_field(wp_unslash($_POST['session_key'] ?? ''));
        if (!self::valid_session_key($key)) {
            self::ok(['messages' => []]);
        }
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT sender,message,chat_status,assigned_role,created_at FROM {$t['chat']} WHERE session_key=%s ORDER BY id ASC LIMIT 100",
            $key
        ));
        foreach ($rows as $r) {
            $r->jtime = self::jdatetime($r->created_at);
        }
        self::ok(['messages' => $rows]);
    }

    public static function ajax_chat_inbox() {
        self::guard();
        if (!self::can('chat')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t    = self::tables();
        $rows = $wpdb->get_results("SELECT * FROM {$t['chat']} ORDER BY id DESC LIMIT 200");
        foreach ($rows as $r) {
            $r->jtime = self::jdatetime($r->created_at);
        }
        self::ok(['messages' => $rows]);
    }

    public static function ajax_chat_reply() {
        self::guard();
        if (!self::can('chat')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t   = self::tables();
        $key = sanitize_text_field(wp_unslash($_POST['session_key'] ?? ''));
        $msg = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
        if (!self::valid_session_key($key)) self::err('شناسه گفتگو معتبر نیست.');
        if (!$msg || mb_strlen($msg) > 2000) self::err('پیام خالی یا خیلی بلند است.');

        $prev = $wpdb->get_row($wpdb->prepare("SELECT chat_status,assigned_role,priority,assigned_user FROM {$t['chat']} WHERE session_key=%s ORDER BY id DESC LIMIT 1", $key));
        if (!$prev) self::err('گفتگو پیدا نشد.');

        $wpdb->insert($t['chat'], [
            'session_key'   => $key,
            'user_id'       => get_current_user_id(),
            'name'          => 'پذیرش بیمارستان امید',
            'message'       => $msg,
            'sender'        => 'staff',
            'is_read'       => 1,
            'chat_status'   => $prev->chat_status ?: 'open',
            'assigned_role' => $prev->assigned_role ?: 'reception',
            'priority'      => $prev->priority ?: 'normal',
            'assigned_user' => (int) $prev->assigned_user,
            'created_at'    => self::mysql_now(),
        ]);
        $wpdb->update($t['chat'], ['is_read' => 1], ['session_key' => $key, 'sender' => 'visitor']);
        self::ok(['message' => 'پاسخ ارسال شد.']);
    }

    public static function ajax_chat_action() {
        self::guard();
        if (!self::can('chat')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t   = self::tables();
        $key = sanitize_text_field(wp_unslash($_POST['session_key'] ?? ''));
        $do  = sanitize_text_field(wp_unslash($_POST['do'] ?? ''));
        if (!self::valid_session_key($key)) self::err('گفتگو لازم است.');

        $prev = $wpdb->get_row($wpdb->prepare("SELECT chat_status,assigned_role,priority,assigned_user FROM {$t['chat']} WHERE session_key=%s ORDER BY id DESC LIMIT 1", $key));
        if (!$prev) self::err('گفتگو پیدا نشد.');

        if ($do === 'read') {
            $wpdb->update($t['chat'], ['is_read' => 1], ['session_key' => $key, 'sender' => 'visitor']);
        } elseif ($do === 'close' || $do === 'open') {
            $st = ($do === 'close') ? 'closed' : 'open';
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET chat_status=%s WHERE session_key=%s", $st, $key));
            if ($do === 'close') {
                $wpdb->update($t['chat'], ['is_read' => 1], ['session_key' => $key, 'sender' => 'visitor']);
            }
            self::audit('chat_' . $do, 'chat', 0, ['session_key' => $key]);
        } elseif ($do === 'refer') {
            $to = sanitize_text_field(wp_unslash($_POST['to'] ?? ''));
            if (!in_array($to, ['reception', 'secretary', 'clinic_manager', 'doctor'], true)) {
                self::err('مقصد ارجاع معتبر نیست.');
            }
            $labels = ['reception' => 'پذیرش', 'secretary' => 'منشی کلینیک', 'clinic_manager' => 'سرپرست کلینیک', 'doctor' => 'پزشک'];
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET assigned_role=%s,chat_status='open' WHERE session_key=%s", $to, $key));
            $wpdb->insert($t['chat'], [
                'session_key'   => $key,
                'user_id'       => get_current_user_id(),
                'name'          => 'پذیرش بیمارستان امید',
                'message'       => 'گفتگوی شما به ' . $labels[$to] . ' ارجاع شد.',
                'sender'        => 'staff',
                'is_read'       => 1,
                'chat_status'   => 'open',
                'assigned_role' => $to,
                'priority'      => $prev->priority ?: 'normal',
                'assigned_user' => (int) $prev->assigned_user,
                'created_at'    => self::mysql_now(),
            ]);
            self::audit('chat_referred', 'chat', 0, ['session_key' => $key, 'to' => $to]);
        } elseif ($do === 'priority') {
            $pr = sanitize_text_field(wp_unslash($_POST['priority'] ?? 'normal'));
            if (!in_array($pr, ['normal', 'high', 'urgent'], true)) self::err('اولویت معتبر نیست.');
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET priority=%s WHERE session_key=%s", $pr, $key));
        } elseif ($do === 'assign_me') {
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET assigned_user=%d WHERE session_key=%s", get_current_user_id(), $key));
        } else {
            self::err('عملیات نامعتبر.');
        }
        self::ok(['message' => 'انجام شد.']);
    }

    public static function ajax_chat_unread() {
        self::guard();
        if (!self::can('chat')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t = self::tables();
        self::ok(['unread' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND is_read=0")]);
    }

    /* ---------- Developer Status, Doctors Update/Archive/Restore, CSV Export ---------- */
    public static function dev_status() {
        global $wpdb, $wp_version;
        $t      = self::tables();
        $s      = self::settings();
        $tables = [];
        foreach ($t as $name => $table) {
            $exists        = (bool) $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
            $tables[$name] = ['table' => $table, 'exists' => $exists, 'rows' => $exists ? (int) $wpdb->get_var("SELECT COUNT(*) FROM $table") : 0];
        }
        $backups = [];
        $dir     = WP_CONTENT_DIR . '/omid-backups';
        foreach (glob($dir . '/clinic-*.sql') ?: [] as $f) {
            $backups[] = ['file' => basename($f), 'size' => filesize($f), 'modified' => self::jdatetime(filemtime($f))];
        }
        rsort($backups);

        return [
            'plugin_version'    => self::PLUGIN_VERSION,
            'schema'            => get_option('omid_clinic_schema'),
            'wordpress'         => $wp_version,
            'php'               => PHP_VERSION,
            'site_url'          => home_url('/'),
            'db_ok'             => (bool) $wpdb->get_var("SELECT 1"),
            'tables'            => $tables,
            'doctors'           => (int) (wp_count_posts('omid_doctor')->publish ?? 0),
            'departments'       => count(self::departments()),
            'specialties'       => count(self::specialties()),
            'sms_mode'          => empty($s['faraz_api_key']) ? 'test' : 'live-configured',
            'faraz_key_masked'  => self::mask($s['faraz_api_key']),
            'faraz_line_masked' => self::mask($s['faraz_line']),
            'ga4'               => empty($s['ga4_id']) ? 'تنظیم نشده — چیزی به گوگل نمی‌رود' : self::mask($s['ga4_id']),
            'patterns'          => [
                'otp'      => !empty($s['pattern_otp']),
                'reminder' => !empty($s['pattern_reminder']),
                'confirm'  => !empty($s['pattern_confirm']),
                'cancel'   => !empty($s['pattern_cancel']),
            ],
            'cron' => [
                'reminders' => wp_next_scheduled('omid_clinic_reminders') ? self::jdatetime(wp_next_scheduled('omid_clinic_reminders')) : '—',
                'backup'    => wp_next_scheduled('omid_clinic_backup') ? self::jdatetime(wp_next_scheduled('omid_clinic_backup')) : '—',
            ],
            'backups'     => $backups,
            'unread_chat' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND is_read=0"),
        ];
    }

    public static function ajax_dev_data() {
        self::guard();
        if (!self::can('developer')) self::err('فقط مدیر سایت به پنل دولوپر دسترسی دارد.', 403);
        global $wpdb;
        $t    = self::tables();
        $logs = $wpdb->get_results("SELECT id,mobile,type,message,status,created_at FROM {$t['sms']} ORDER BY id DESC LIMIT 50");
        foreach ($logs as $l) {
            $l->jdate = self::jdatetime($l->created_at);
        }
        $audit = $wpdb->get_results("SELECT id,actor_id,actor_role,action,entity,entity_id,details,created_at FROM {$t['audit']} ORDER BY id DESC LIMIT 50");
        foreach ($audit as $a) {
            $a->jdate = self::jdatetime($a->created_at);
        }
        self::ok(['status' => self::dev_status(), 'sms_logs' => $logs, 'audit_logs' => $audit]);
    }

    public static function ajax_dev_action() {
        self::guard();
        if (!self::can('developer')) self::err('فقط مدیر سایت به پنل دولوپر دسترسی دارد.', 403);
        $do = sanitize_text_field(wp_unslash($_POST['do'] ?? ''));
        if ($do === 'backup_now') {
            self::auto_backup();
            self::audit('manual_backup', 'system', 0, []);
            self::ok(['message' => 'پشتیبان جدول‌های کلینیک ساخته شد.', 'status' => self::dev_status()]);
        }
        if ($do === 'health') {
            self::ok(['message' => 'سلامت بررسی شد.', 'status' => self::dev_status()]);
        }
        self::err('عملیات نامعتبر.');
    }

    public static function ajax_update_doctor() {
        self::guard();
        if (!self::can('edit_doctor')) self::err('دسترسی ندارید.', 403);
        $id   = (int) ($_POST['doctor_id'] ?? 0);
        $post = get_post($id);
        if (!$post || $post->post_type !== 'omid_doctor') self::err('پزشک پیدا نشد.');

        $name   = sanitize_text_field(wp_unslash($_POST['name'] ?? $post->post_title));
        $degree = sanitize_text_field(wp_unslash($_POST['specialty'] ?? ''));
        $dept   = sanitize_text_field(wp_unslash($_POST['department'] ?? ''));
        if ($degree && !in_array($degree, self::specialties(), true)) self::err('تخصص را از فهرست انتخاب کنید.');
        if ($dept && !in_array($dept, self::departments(), true)) self::err('بخش را از فهرست انتخاب کنید.');

        wp_update_post([
            'ID'           => $id,
            'post_title'   => $name ?: $post->post_title,
            'post_content' => sanitize_textarea_field(wp_unslash($_POST['about'] ?? $post->post_content)),
        ]);
        if ($degree) {
            update_post_meta($id, '_omid_degree', $degree);
            wp_set_object_terms($id, $degree, 'omid_specialty', false);
        }
        if ($dept) update_post_meta($id, '_omid_dept_name', $dept);
        if (isset($_POST['schedule'])) update_post_meta($id, '_omid_schedule', sanitize_text_field(wp_unslash($_POST['schedule'])));
        if (isset($_POST['off_dates'])) update_post_meta($id, '_omid_off_dates', sanitize_text_field(wp_unslash($_POST['off_dates'])));
        if (isset($_POST['insurances'])) update_post_meta($id, '_omid_insurances', self::clean_insurances($_POST['insurances']));
        $photo_id = (int) ($_POST['photo_id'] ?? 0);
        if ($photo_id && get_post_type($photo_id) === 'attachment') set_post_thumbnail($id, $photo_id);

        self::audit('doctor_updated', 'doctor', $id, ['name' => $name ?: $post->post_title]);
        self::ok(['message' => 'اطلاعات پزشک به‌روز شد.']);
    }

    /* Soft archive, never hard delete: doctor leaves public lists (draft status)
       while record, history and appointments stay intact and restorable. */
    public static function ajax_delete_doctor() {
        self::guard();
        if (!self::can('delete_doctor')) self::err('دسترسی ندارید.', 403);
        $id   = (int) ($_POST['doctor_id'] ?? 0);
        $post = get_post($id);
        if (!$post || $post->post_type !== 'omid_doctor') self::err('پزشک پیدا نشد.');
        if (get_post_meta($id, '_omid_archived_at', true)) self::err('این پزشک قبلاً آرشیو شده است.');

        update_post_meta($id, '_omid_archived_at', self::mysql_now());
        update_post_meta($id, '_omid_archived_by', get_current_user_id());
        update_post_meta($id, '_omid_status_before_archive', $post->post_status);
        wp_update_post(['ID' => $id, 'post_status' => 'draft']);

        self::audit('doctor_archived', 'doctor', $id, ['name' => $post->post_title, 'from_status' => $post->post_status]);
        self::ok(['message' => 'پزشک آرشیو شد؛ از فهرست عمومی رفت ولی سابقه‌اش می‌ماند و قابل برگشت است.', 'archived' => true]);
    }

    public static function ajax_restore_doctor() {
        self::guard();
        if (!self::can('delete_doctor')) self::err('دسترسی ندارید.', 403);
        $id   = (int) ($_POST['doctor_id'] ?? 0);
        $post = get_post($id);
        if (!$post || $post->post_type !== 'omid_doctor') self::err('پزشک پیدا نشد.');
        if (!get_post_meta($id, '_omid_archived_at', true)) self::err('این پزشک آرشیو نشده است.');

        $back = (string) get_post_meta($id, '_omid_status_before_archive', true) ?: 'publish';
        if (!in_array($back, ['publish', 'draft', 'pending', 'private'], true)) $back = 'publish';
        wp_update_post(['ID' => $id, 'post_status' => $back]);
        delete_post_meta($id, '_omid_archived_at');
        delete_post_meta($id, '_omid_archived_by');
        delete_post_meta($id, '_omid_status_before_archive');

        self::audit('doctor_restored', 'doctor', $id, ['name' => $post->post_title, 'to_status' => $back]);
        self::ok(['message' => 'پزشک از آرشیو برگشت.', 'restored' => true]);
    }

    public static function ajax_export_csv() {
        self::guard();
        if (!self::can('export')) self::err('دسترسی ندارید.', 403);
        global $wpdb;
        $t    = self::tables();
        $type = sanitize_text_field(wp_unslash($_POST['type'] ?? 'appointments'));
        if (!in_array($type, ['appointments', 'patients'], true)) {
            $type = 'appointments';
        }
        $labels = self::status_labels();

        if ($type === 'patients') {
            $rows = $wpdb->get_results("SELECT patient_name,mobile,national_id,COUNT(*) total,SUM(status='done') done,SUM(status='cancelled') cancelled FROM {$t['appt']} GROUP BY patient_name,mobile,national_id ORDER BY total DESC", ARRAY_A);
            $head = ['نام بیمار','موبایل','کد ملی','کل نوبت','انجام‌شده','کنسل‌شده'];
        } else {
            $rows = $wpdb->get_results("SELECT patient_name,mobile,national_id,doctor_name,department,appt_date,appt_time,status,tracking FROM {$t['appt']} ORDER BY appt_date DESC, appt_time DESC", ARRAY_A);
            foreach ($rows as &$r) {
                $r['appt_date'] = self::jdate($r['appt_date'], true);
                $r['appt_time'] = self::fa($r['appt_time']);
                $r['status']    = $labels[$r['status']] ?? $r['status'];
            }
            unset($r);
            $head = ['نام بیمار','موبایل','کد ملی','پزشک','بخش','تاریخ شمسی','ساعت','وضعیت','کد رهگیری'];
        }

        self::audit('csv_export', 'export', 0, ['type' => $type, 'rows' => count($rows)]);
        $csv = "\xEF\xBB\xBF" . implode(',', array_map([__CLASS__, 'csv_safe'], $head)) . "\n";
        foreach ($rows as $r) {
            $csv .= implode(',', array_map([__CLASS__, 'csv_safe'], array_values($r))) . "\n";
        }
        [$jy, $jm, $jd] = self::jalali((int) self::gdate('Y'), (int) self::gdate('n'), (int) self::gdate('j'));
        $jstamp         = sprintf('%04d-%02d-%02d', $jy, $jm, $jd);
        self::ok(['csv' => $csv, 'filename' => 'omid-' . $type . '-' . $jstamp . '.csv']);
    }

    public static function auto_backup() {
        global $wpdb;
        $t   = self::tables();
        $dir = WP_CONTENT_DIR . '/omid-backups';
        if (!is_dir($dir)) wp_mkdir_p($dir);
        if (!file_exists($dir . '/index.html')) file_put_contents($dir . '/index.html', '');
        if (!file_exists($dir . '/.htaccess')) {
            file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }
        $out = "-- Omid clinic backup " . self::mysql_now() . "\n";
        foreach ($t as $table) {
            $rows = $wpdb->get_results("SELECT * FROM $table", ARRAY_A);
            foreach ($rows as $r) {
                $vals = [];
                foreach ($r as $v) {
                    if ($v === null) {
                        $vals[] = 'NULL';
                    } else {
                        $esc    = str_replace(["\\", "'", "\r", "\n", "\0"], ["\\\\", "\\'", "\\r", "\\n", "\\0"], (string) $v);
                        $vals[] = "'" . $esc . "'";
                    }
                }
                $out .= "INSERT INTO `$table` (`" . implode('`,`', array_keys($r)) . "`) VALUES (" . implode(',', $vals) . ");\n";
            }
        }
        file_put_contents($dir . '/clinic-' . self::today() . '.sql', $out);
        $files = glob($dir . '/clinic-*.sql') ?: [];
        sort($files);
        while (count($files) > 7) {
            @unlink(array_shift($files));
        }
    }

    public static function send_reminders() {
        global $wpdb;
        $t        = self::tables();
        $tomorrow = self::date_offset(1);
        $rows     = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$t['appt']} WHERE appt_date=%s AND status IN ('pending','confirmed') AND reminded=0",
            $tomorrow
        ));
        foreach ($rows as $r) {
            $when = self::jdate($r->appt_date, true) . ' ساعت ' . self::fa($r->appt_time);
            self::sms(
                $r->mobile,
                'reminder',
                "یادآوری نوبت بیمارستان امید: {$r->doctor_name} — $when — کد رهگیری: {$r->tracking}",
                ['doctor' => $r->doctor_name, 'date' => $when, 'tracking' => $r->tracking]
            );
            $wpdb->update($t['appt'], ['reminded' => 1], ['id' => $r->id]);
        }
    }

    public static function track_view() {
        if (is_admin() || wp_doing_ajax() || is_feed()) return;
        global $wpdb;
        $t    = self::tables();
        $path = substr(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'] ?? '/')), 0, 255);
        $wpdb->query($wpdb->prepare(
            "INSERT INTO {$t['views']} (path,day,views) VALUES (%s,%s,1) ON DUPLICATE KEY UPDATE views=views+1",
            $path,
            self::today()
        ));
    }

    public static function ga4() {
        $id = self::settings()['ga4_id'];
        if (!$id) return;
        echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr($id) . '"></script>'
            . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","' . esc_js($id) . '");</script>';
    }

    /* ---------- Frontend Assets (Luminous Frosted-Glass + Soft 3D, Zero Mobile Overflow) ---------- */
    public static function assets() {
        wp_register_style('omid-clinic', false, [], self::PLUGIN_VERSION);
        wp_enqueue_style('omid-clinic');
        wp_add_inline_style('omid-clinic', '
        .omid-box{
            max-width:min(920px,100%);min-width:0;margin:24px auto;padding:28px;direction:rtl;font-family:inherit;
            background:linear-gradient(155deg,rgba(255,255,255,.94) 0%,rgba(245,250,252,.88) 100%);
            backdrop-filter:blur(14px) saturate(135%);-webkit-backdrop-filter:blur(14px) saturate(135%);
            border:1px solid rgba(11,132,158,.18);border-radius:24px;
            box-shadow:0 18px 42px -18px rgba(13,37,63,.16),0 2px 6px rgba(11,132,158,.06),inset 0 1px 0 rgba(255,255,255,.96);
            color:#0d253f;box-sizing:border-box;width:100%;overflow-wrap:break-word;
        }
        .omid-box *{box-sizing:border-box}
        .omid-box h2{color:#0d253f;margin:0 0 8px;font-size:clamp(1.25rem,2.4vw,1.65rem);font-weight:900}
        .omid-box h3{color:#0b5e78;margin:22px 0 10px;font-size:1.08rem;font-weight:800}
        .omid-sub{color:#49627a;margin:0 0 18px;font-size:.94rem;line-height:1.8}
        .omid-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .omid-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
        .omid-field{display:flex;flex-direction:column;gap:6px;min-width:0}
        .omid-box label{display:block;margin:0;font-weight:700;font-size:.88rem;color:#16304b}
        .omid-box input,.omid-box select,.omid-box textarea{
            width:100%;max-width:100%;padding:11px 13px;border:1px solid rgba(11,132,158,.24);
            border-radius:13px;background:rgba(255,255,255,.92);color:#0d253f;font:inherit;font-size:.94rem;
            transition:border-color .18s ease,box-shadow .18s ease,background .18s ease;min-height:44px;
        }
        .omid-box input:focus,.omid-box select:focus,.omid-box textarea:focus{
            outline:none;border-color:#0b849e;background:#fff;box-shadow:0 0 0 3px rgba(11,132,158,.14);
        }
        .omid-btn{
            display:inline-flex;align-items:center;justify-content:center;gap:6px;
            background:linear-gradient(135deg,#0b849e 0%,#145da0 100%);color:#fff;border:0;
            padding:11px 20px;border-radius:13px;cursor:pointer;font:inherit;font-weight:800;font-size:.92rem;
            margin-top:12px;min-height:44px;text-decoration:none;
            box-shadow:0 10px 22px -10px rgba(11,132,158,.55),inset 0 1px 0 rgba(255,255,255,.28);
            transition:transform .16s ease,box-shadow .16s ease,filter .16s ease;
        }
        .omid-btn:hover{transform:translateY(-1px);filter:brightness(1.04);color:#fff;box-shadow:0 14px 26px -10px rgba(11,132,158,.62)}
        .omid-btn.alt{background:linear-gradient(135deg,#d8a136 0%,#b8821d 100%);color:#0d253f;box-shadow:0 10px 22px -10px rgba(200,150,46,.52)}
        .omid-btn.alt:hover{color:#0d253f}
        .omid-btn.ghost{background:rgba(255,255,255,.88);color:#0d253f;border:1px solid rgba(11,132,158,.24);box-shadow:0 4px 12px -6px rgba(13,37,63,.12)}
        .omid-btn.danger{background:linear-gradient(135deg,#dc2626 0%,#b91c1c 100%);color:#fff;box-shadow:0 8px 18px -8px rgba(220,38,38,.45)}
        .omid-btn.small{padding:7px 12px;margin:2px;font-size:.82rem;min-height:36px;border-radius:10px}
        .omid-actions-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:12px}
        .omid-msg{
            margin-top:14px;padding:12px 15px;border-radius:14px;
            background:rgba(230,246,250,.85);border:1px solid rgba(11,132,158,.22);color:#0d253f;font-size:.92rem;line-height:1.75;
        }
        .omid-msg.is-err{background:#fff1f2;border-color:rgba(220,38,38,.28);color:#991b1b}
        .omid-msg.is-ok{background:#ecfdf5;border-color:rgba(13,138,122,.28);color:#065f46}
        .omid-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:12px;margin:16px 0}
        .omid-card{
            background:linear-gradient(145deg,rgba(255,255,255,.94),rgba(236,248,252,.86));
            border:1px solid rgba(11,132,158,.16);border-radius:16px;padding:15px 12px;text-align:center;
            box-shadow:0 10px 24px -16px rgba(13,37,63,.16),inset 0 1px 0 rgba(255,255,255,.95);
        }
        .omid-card b{font-size:1.55rem;color:#0b849e;display:block;line-height:1.25;margin-bottom:4px}
        .omid-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0;padding:6px;background:rgba(234,244,248,.82);border:1px solid rgba(11,132,158,.14);border-radius:16px}
        .omid-tab{
            border:0;background:transparent;color:#3b556e;padding:9px 14px;border-radius:11px;cursor:pointer;
            font:inherit;font-weight:700;font-size:.88rem;min-height:40px;transition:all .16s ease;
        }
        .omid-tab.is-active{background:linear-gradient(135deg,#0b849e,#145da0);color:#fff;box-shadow:0 8px 18px -8px rgba(11,132,158,.55)}
        .omid-pane{display:none}.omid-pane.is-active{display:block}
        .omid-table-wrap{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:14px;border:1px solid rgba(11,132,158,.14);background:rgba(255,255,255,.88);margin:10px 0}
        .omid-table{width:100%;border-collapse:collapse;font-size:.88rem;min-width:540px}
        .omid-table th{background:#edf7fa;color:#0d253f;font-weight:800;white-space:nowrap}
        .omid-table td,.omid-table th{border-bottom:1px solid rgba(13,37,63,.08);padding:10px 11px;text-align:right;vertical-align:middle}
        .omid-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.78rem;font-weight:700;background:#e6f6fa;color:#076478}
        .omid-badge.ok{background:#dcfce7;color:#166534}.omid-badge.warn{background:#fef3c7;color:#92400e}.omid-badge.err{background:#fee2e2;color:#991b1b}
        .omid-slots-grid{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
        .omid-slot{
            padding:9px 14px;border:1px solid rgba(11,132,158,.28);border-radius:12px;cursor:pointer;
            background:rgba(255,255,255,.94);color:#0d253f;font:inherit;font-weight:700;min-height:42px;
            box-shadow:0 4px 10px -6px rgba(13,37,63,.14);transition:all .16s ease;
        }
        .omid-slot:hover:not(.past){border-color:#0b849e;transform:translateY(-1px)}
        .omid-slot.sel{background:linear-gradient(135deg,#0b849e,#145da0);color:#fff;border-color:transparent;box-shadow:0 8px 18px -8px rgba(11,132,158,.6)}
        .omid-slot.booked{background:#fffbeb;border-color:rgba(200,150,46,.45);color:#92400e}
        .omid-slot.booked.sel-wait{background:#d97706;color:#fff;border-color:transparent}
        .omid-slot.past{opacity:.38;cursor:not-allowed;text-decoration:line-through}
        .omid-panel-card{
            background:linear-gradient(155deg,rgba(255,255,255,.94),rgba(245,250,252,.86));border:1px solid rgba(10,126,150,.15);border-radius:18px;
            padding:18px;margin:12px 0;min-width:0;max-width:100%;overflow:hidden;
            box-shadow:0 12px 28px -18px rgba(10,34,57,.16),inset 0 1px 0 rgba(255,255,255,.96);
        }
        .omid-stepper{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 20px;min-width:0;max-width:100%}
        .omid-step{
            display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:14px;min-width:0;
            background:rgba(234,244,248,.75);border:1px solid rgba(10,126,150,.12);color:#526b84;font-size:.84rem;font-weight:700;
            transition:all .2s ease;
        }
        .omid-step i{
            width:24px;height:24px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;
            font-style:normal;font-weight:900;font-size:.8rem;background:#fff;color:#526b84;flex-shrink:0;
            box-shadow:0 2px 6px rgba(10,34,57,.08);
        }
        .omid-step.is-active{background:linear-gradient(135deg,#0a7e96,#125491);color:#fff;border-color:transparent;box-shadow:0 10px 22px -12px rgba(10,126,150,.6)}
        .omid-step.is-active i{background:rgba(255,255,255,.22);color:#fff}
        .omid-step.is-done{background:#ecfdf5;border-color:rgba(13,138,122,.28);color:#065f46}
        .omid-step.is-done i{background:#0d8a7a;color:#fff}
        .omid-doc-card{
            display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:14px;padding:15px 16px;border-radius:18px;
            background:linear-gradient(145deg,rgba(255,255,255,.96),rgba(234,246,251,.9));
            border:1px solid rgba(10,126,150,.2);box-shadow:0 12px 26px -16px rgba(10,34,57,.16),inset 0 1px 0 rgba(255,255,255,.96);
        }
        .omid-doc-avatar{
            width:56px;height:56px;border-radius:16px;flex-shrink:0;overflow:hidden;
            background:linear-gradient(135deg,#0a7e96,#125491);color:#fff;font-weight:900;font-size:1.1rem;
            display:flex;align-items:center;justify-content:center;box-shadow:0 8px 18px -8px rgba(10,74,104,.4);
        }
        .omid-doc-avatar img{width:100%;height:100%;object-fit:cover;display:block}
        .omid-doc-meta{flex:1;min-width:180px}
        .omid-doc-meta strong{display:block;font-size:1rem;color:#0a2239;font-weight:900}
        .omid-doc-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
        .omid-date-strip{display:flex;gap:8px;width:100%;max-width:100%;min-width:0;overflow-x:auto;-webkit-overflow-scrolling:touch;padding:4px 2px 10px;scrollbar-width:thin;margin-top:8px}
        .omid-date-card{
            flex:0 0 auto;min-width:94px;padding:10px 12px;border-radius:14px;cursor:pointer;text-align:center;
            background:rgba(255,255,255,.94);border:1px solid rgba(10,126,150,.2);color:#0a2239;font:inherit;
            box-shadow:0 6px 14px -10px rgba(10,34,57,.16);transition:all .16s ease;
        }
        .omid-date-card span{display:block;font-size:.76rem;color:#526b84;font-weight:700}
        .omid-date-card b{display:block;font-size:.9rem;margin-top:2px;font-weight:900}
        .omid-date-card:hover{border-color:#0a7e96;transform:translateY(-1px)}
        .omid-date-card.is-sel{background:linear-gradient(135deg,#0a7e96,#125491);color:#fff;border-color:transparent;box-shadow:0 10px 20px -10px rgba(10,126,150,.6)}
        .omid-date-card.is-sel span{color:rgba(255,255,255,.85)}
        .omid-slot-legend{display:flex;flex-wrap:wrap;gap:12px;margin:6px 0 8px;font-size:.8rem;color:#526b84;font-weight:600}
        .omid-slot-legend i{display:inline-block;width:10px;height:10px;border-radius:50%;margin-left:5px;vertical-align:middle}
        .omid-receipt{
            margin-top:16px;padding:20px;border-radius:20px;
            background:linear-gradient(145deg,#ffffff 0%,#ecfdf5 100%);
            border:1.5px solid rgba(13,138,122,.32);box-shadow:0 16px 36px -18px rgba(6,95,70,.22);
        }
        .omid-receipt-code{
            display:inline-block;margin:8px 0;padding:8px 16px;border-radius:12px;background:#0a2239;color:#fff;
            font-size:1.15rem;font-weight:900;letter-spacing:1.2px;direction:ltr;
        }
        #omid-chat-btn{
            position:fixed;bottom:18px;left:18px;z-index:9999;
            background:linear-gradient(135deg,#0a7e96 0%,#125491 100%);color:#fff;border:1px solid rgba(255,255,255,.35);
            border-radius:999px;padding:12px 18px;font:inherit;font-weight:800;font-size:.9rem;cursor:pointer;
            box-shadow:0 12px 28px -8px rgba(10,126,150,.55);display:inline-flex;align-items:center;gap:8px;min-height:46px;
        }
        #omid-chat-panel{
            position:fixed;bottom:76px;left:18px;z-index:9999;width:min(350px,calc(100vw - 24px));
            background:rgba(255,255,255,.96);backdrop-filter:blur(16px);border:1px solid rgba(10,126,150,.2);
            border-radius:20px;box-shadow:0 24px 54px -16px rgba(10,34,57,.32);direction:rtl;overflow:hidden;display:none;
        }
        #omid-chat-head{background:linear-gradient(135deg,#0a7e96,#125491);color:#fff;padding:13px 16px;font-weight:800;display:flex;justify-content:space-between;align-items:center}
        #omid-chat-close{background:none;border:0;color:#fff;font-size:20px;cursor:pointer;padding:0 4px;line-height:1}
        #omid-chat-msgs{height:240px;overflow:auto;padding:12px;background:#f5fafc;display:flex;flex-direction:column;gap:8px}
        .omid-chat-m{padding:9px 12px;border-radius:14px;max-width:86%;font-size:.88rem;line-height:1.7;word-break:break-word}
        .omid-chat-m.visitor{background:linear-gradient(135deg,#0a7e96,#125491);color:#fff;align-self:flex-start;border-bottom-right-radius:4px}
        .omid-chat-m.staff{background:#fff;border:1px solid rgba(10,126,150,.18);color:#0a2239;align-self:flex-end;border-bottom-left-radius:4px}
        #omid-chat-form{padding:10px;border-top:1px solid rgba(10,34,57,.08);background:#fff}
        #omid-chat-form input,#omid-chat-form textarea{width:100%;margin:4px 0;padding:9px 11px;border:1px solid rgba(10,126,150,.24);border-radius:10px;font:inherit;font-size:.88rem;box-sizing:border-box}
        @media(max-width:768px){
            .omid-box{padding:16px;margin:12px auto;border-radius:18px}
            .omid-grid,.omid-grid-3,.omid-stepper{grid-template-columns:minmax(0,1fr)}
            #omid-chat-btn{bottom:78px;left:12px;padding:10px 14px;font-size:.84rem}
            #omid-chat-panel{bottom:134px;left:12px;width:calc(100vw - 24px)}
        }
        ');

        // Header (not footer): shortcode inline scripts in the body use OmidClinic immediately.
        wp_register_script('omid-clinic', false, [], self::PLUGIN_VERSION, false);
        wp_enqueue_script('omid-clinic');
        wp_localize_script('omid-clinic', 'OmidClinic', [
            'ajax'  => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('omid_clinic'),
        ]);
        wp_add_inline_script('omid-clinic', self::js());
    }

    public static function js() {
        return <<<'JS'
window.OmidClinic=window.OmidClinic||{};
OmidClinic.post=function(action,data){
  data=data||{};data.action='omid_'+action;data.nonce=OmidClinic.nonce;
  return fetch(OmidClinic.ajax,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)})
    .then(function(r){return r.json();})
    .then(function(j){if(!j||!j.success)throw new Error((j&&j.data&&j.data.message)||'خطا در ارتباط با سامانه');return j.data;});
};
OmidClinic.fa=function(s){return String(s==null?'':s).replace(/[0-9]/g,function(d){return '۰۱۲۳۴۵۶۷۸۹'[d];});};
OmidClinic.esc=function(s){var d=document.createElement('div');d.textContent=String(s==null?'':s);return d.innerHTML;};
OmidClinic.setMsg=function(el,text,kind){
  if(!el)return;
  el.style.display='block';
  el.className='omid-msg'+(kind==='err'?' is-err':(kind==='ok'?' is-ok':''));
  el.textContent=text;
};
OmidClinic.genKey=function(){
  if(window.crypto&&crypto.getRandomValues){
    var b=new Uint8Array(16);crypto.getRandomValues(b);
    return 'c_'+Array.from(b,function(x){return x.toString(16).padStart(2,'0');}).join('');
  }
  return 'c_'+Date.now().toString(36)+'_'+Math.random().toString(36).slice(2,12);
};
document.addEventListener('DOMContentLoaded',function(){
  var btn=document.getElementById('omid-chat-btn'),panel=document.getElementById('omid-chat-panel');
  if(!btn||!panel)return;
  var key=localStorage.getItem('omid_chat_key');
  if(!key||!/^[a-zA-Z0-9_-]{8,64}$/.test(key)){key=OmidClinic.genKey();localStorage.setItem('omid_chat_key',key);}
  var timer=null;
  function poll(){
    if(panel.style.display!=='block'||document.hidden)return;
    OmidClinic.post('chat_poll',{session_key:key}).then(function(d){
      var box=document.getElementById('omid-chat-msgs');box.innerHTML='';
      (d.messages||[]).forEach(function(m){
        var div=document.createElement('div');
        div.className='omid-chat-m '+(m.sender==='staff'?'staff':'visitor');
        div.textContent=m.message;
        box.appendChild(div);
      });
      box.scrollTop=box.scrollHeight;
    }).catch(function(){});
  }
  function startPolling(){stopPolling();poll();timer=setInterval(poll,8000);}
  function stopPolling(){if(timer){clearInterval(timer);timer=null;}}
  function toggle(force){
    var open=typeof force==='boolean'?force:(panel.style.display!=='block');
    panel.style.display=open?'block':'none';
    btn.setAttribute('aria-expanded',open?'true':'false');
    if(open)startPolling();else stopPolling();
  }
  btn.onclick=function(){toggle();};
  var closeBtn=document.getElementById('omid-chat-close');
  if(closeBtn)closeBtn.onclick=function(){toggle(false);};
  document.addEventListener('visibilitychange',function(){
    if(document.hidden)stopPolling();
    else if(panel.style.display==='block')startPolling();
  });
  document.getElementById('omid-chat-send').onclick=function(){
    var txtEl=document.getElementById('omid-chat-text');
    var msg=txtEl.value.trim();if(!msg)return;
    var errEl=document.getElementById('omid-chat-err');
    if(errEl)errEl.style.display='none';
    OmidClinic.post('chat_send',{
      session_key:key,message:msg,
      name:document.getElementById('omid-chat-name').value,
      mobile:document.getElementById('omid-chat-mobile').value
    }).then(function(){txtEl.value='';poll();})
      .catch(function(e){if(errEl)OmidClinic.setMsg(errEl,e.message,'err');});
  };
});
JS;
    }

    public static function chat_widget() {
        echo '<button id="omid-chat-btn" type="button" aria-expanded="false" aria-controls="omid-chat-panel">💬 چت با پذیرش</button>'
            . '<div id="omid-chat-panel" role="dialog" aria-label="چت آنلاین بیمارستان امید">'
            . '<div id="omid-chat-head"><span>چت آنلاین بیمارستان امید</span><button type="button" id="omid-chat-close" aria-label="بستن">×</button></div>'
            . '<div id="omid-chat-msgs"></div>'
            . '<div id="omid-chat-form">'
            . '<input id="omid-chat-name" placeholder="نام شما (اختیاری)">'
            . '<input id="omid-chat-mobile" placeholder="شماره موبایل (اختیاری)" inputmode="tel" dir="ltr">'
            . '<textarea id="omid-chat-text" rows="2" placeholder="پیام خود را بنویسید..."></textarea>'
            . '<div id="omid-chat-err" class="omid-msg is-err" style="display:none;margin:4px 0;padding:6px 9px;font-size:.8rem"></div>'
            . '<button class="omid-btn" id="omid-chat-send" type="button" style="width:100%;margin-top:6px">ارسال پیام</button>'
            . '</div></div>';
    }

    /* ---------- Shortcodes ---------- */
    public static function shortcodes() {
        add_shortcode('omid_booking', [__CLASS__, 'sc_booking']);
        add_shortcode('omid_patient_panel', [__CLASS__, 'sc_patient']);
        add_shortcode('omid_staff_panel', [__CLASS__, 'sc_staff']);
        add_shortcode('omid_doctor_panel', [__CLASS__, 'sc_doctor']);
        add_shortcode('omid_doctors', [__CLASS__, 'sc_doctors']);
        add_shortcode('omid_developer_panel', [__CLASS__, 'sc_developer']);
    }

    public static function day_options($n = 14) {
        $out = ''; $added = 0;
        for ($i = 0; $added < $n && $i < $n + 7; $i++) {
            $d = self::date_offset($i);
            if (self::is_clinic_closed($d)) continue; // no Friday clinic booking
            $out .= '<option value="' . esc_attr($d) . '">' . esc_html(self::jdate($d, true)) . '</option>';
            $added++;
        }
        return $out;
    }

    public static function sc_booking() {
        $depts = '';
        foreach (self::departments() as $d) $depts .= '<option>' . esc_html($d) . '</option>';
        $specs = '';
        foreach (self::specialties() as $sp) $specs .= '<option>' . esc_html($sp) . '</option>';
        $ins = '';
        foreach (self::insurances() as $in) $ins .= '<option>' . esc_html($in) . '</option>';

        $pre_doc   = (int) ($_GET['doctor_id'] ?? 0);
        $logged    = is_user_logged_in();
        $cur_u     = $logged ? wp_get_current_user() : null;
        $cur_mob   = $logged ? (string) get_user_meta($cur_u->ID, 'omid_mobile', true) : '';
        $cur_nid   = $logged ? (string) get_user_meta($cur_u->ID, 'omid_national_id', true) : '';
        $cur_name  = ($logged && $cur_u) ? $cur_u->display_name : '';

        // Build tactile Jalali date cards data (14 days)
        $date_cards = ''; $card_i = 0;
        for ($i = 0; $card_i < 14 && $i < 21; $i++) {
            $d      = self::date_offset($i);
            if (self::is_clinic_closed($d)) continue; // no Friday clinic booking
            $card_i++;
            $full   = self::jdate($d, true);
            $parts  = explode(' ', $full);
            $wday   = $parts[0] ?? '';
            $dm     = implode(' ', array_slice($parts, 1, 2));
            $selcls = ($card_i === 1) ? ' is-sel' : '';
            $date_cards .= '<button type="button" class="omid-date-card' . $selcls . '" data-ob-day="' . esc_attr($d) . '"><span>' . esc_html($wday) . '</span><b>' . esc_html($dm) . '</b></button>';
        }

        ob_start(); ?>
        <div class="omid-box" id="omid-booking">
          <h2>رزرو نوبت آنلاین بیمارستان امید</h2>
          <p class="omid-sub">در سه گام ساده پزشک، روز و ساعت شمسی را انتخاب و کد رهگیری آنی دریافت کنید. برای ساعت‌های پر می‌توانید در لیست انتظار ثبت شوید.</p>

          <div class="omid-stepper" id="ob-stepper" aria-label="مراحل رزرو">
            <div class="omid-step is-active" data-step="1"><i>۱</i><span>انتخاب تخصص و پزشک</span></div>
            <div class="omid-step" data-step="2"><i>۲</i><span>تقویم شمسی و ساعت</span></div>
            <div class="omid-step" data-step="3"><i>۳</i><span>تایید پیامکی و رسید</span></div>
          </div>

          <div class="omid-panel-card" style="margin-top:0">
            <div class="omid-grid-3">
              <div class="omid-field"><label for="ob-spec">تخصص</label><select id="ob-spec"><option value="">همه تخصص‌ها</option><?php echo $specs; ?></select></div>
              <div class="omid-field"><label for="ob-dept">بخش / کلینیک</label><select id="ob-dept"><option value="">همه بخش‌ها</option><?php echo $depts; ?></select></div>
              <div class="omid-field"><label for="ob-ins">بیمه طرف قرارداد</label><select id="ob-ins"><option value="">همه بیمه‌ها</option><?php echo $ins; ?></select></div>
            </div>

            <div class="omid-grid" style="margin-top:14px">
              <div class="omid-field"><label for="ob-doctor">پزشک</label><select id="ob-doctor"><option value="">در حال بارگذاری پزشکان...</option></select></div>
              <div class="omid-field"><label for="ob-date">روز مراجعه (تقویم شمسی)</label><select id="ob-date"><?php echo self::day_options(); ?></select></div>
            </div>

            <div id="ob-doc-info" style="display:none"></div>
          </div>

          <div class="omid-panel-card">
            <label>انتخاب سریع روز (تقویم شمسی)</label>
            <div class="omid-date-strip" id="ob-date-strip" role="listbox" aria-label="انتخاب تاریخ شمسی"><?php echo $date_cards; ?></div>

            <div style="margin-top:12px">
              <label>انتخاب ساعت ویزیت</label>
              <div class="omid-slot-legend">
                <span><i style="background:#0a7e96"></i>انتخاب‌شده</span>
                <span><i style="background:#ffffff;border:1px solid #0a7e96"></i>آزاد</span>
                <span><i style="background:#f59e0b"></i>پر (کلیک برای لیست انتظار)</span>
                <span><i style="background:#cbd5e1"></i>زمان گذشته</span>
              </div>
              <div id="ob-slots" class="omid-slots-grid">ابتدا پزشک را انتخاب کنید.</div>
            </div>
          </div>

          <div class="omid-panel-card">
            <div class="omid-grid-3">
              <div class="omid-field"><label for="ob-name">نام و نام خانوادگی بیمار *</label><input id="ob-name" autocomplete="name" value="<?php echo esc_attr($cur_name); ?>"></div>
              <div class="omid-field"><label for="ob-mobile">شماره موبایل *</label><input id="ob-mobile" inputmode="tel" dir="ltr" maxlength="11" placeholder="0912..." value="<?php echo esc_attr($cur_mob); ?>"></div>
              <div class="omid-field"><label for="ob-nid">کد ملی (اختیاری)</label><input id="ob-nid" inputmode="numeric" dir="ltr" maxlength="10" placeholder="۱۰ رقم (اختیاری)" value="<?php echo esc_attr($cur_nid); ?>"></div>
            </div>

            <?php if ($cur_mob) : ?>
              <div class="omid-msg is-ok" style="margin-top:12px">وارد حساب خود شده‌اید؛ برای همین شماره موبایل نیازی به دریافت کد پیامکی جدید نیست.</div>
            <?php endif; ?>

            <div class="omid-grid" style="margin-top:14px;align-items:end">
              <div class="omid-field"><label for="ob-code">کد پیامکی ورود</label><input id="ob-code" inputmode="numeric" dir="ltr" maxlength="6" placeholder="۶ رقم"></div>
              <div class="omid-actions-row" style="margin-top:0">
                <button class="omid-btn alt" id="ob-send-code" type="button" style="margin-top:0">ارسال کد پیامکی</button>
                <button class="omid-btn" id="ob-book" type="button" style="margin-top:0">ثبت قطعی نوبت</button>
                <button class="omid-btn alt" id="ob-waitlist" type="button" style="display:none;margin-top:0">ثبت در لیست انتظار این ساعت</button>
              </div>
            </div>
          </div>

          <div class="omid-msg" id="ob-msg" style="display:none"></div>
          <div class="omid-receipt" id="ob-receipt" style="display:none"></div>
        </div>
        <script>
        (function(){
          var slot='', waitSlot='', preDoc=<?php echo (int) $pre_doc; ?>, docsMap={};
          var msgEl=document.getElementById('ob-msg');
          var recEl=document.getElementById('ob-receipt');
          var bookBtn=document.getElementById('ob-book');
          var waitBtn=document.getElementById('ob-waitlist');
          var dateSel=document.getElementById('ob-date');
          var dateStrip=document.getElementById('ob-date-strip');
          try{
            var qp=new URLSearchParams(window.location.search);
            if(qp.get('spec')){var spEl=document.getElementById('ob-spec');if(spEl)spEl.value=qp.get('spec');}
            if(qp.get('dept')){var dpEl=document.getElementById('ob-dept');if(dpEl)dpEl.value=qp.get('dept');}
          }catch(e){}

          function setStep(n){
            document.querySelectorAll('#ob-stepper .omid-step').forEach(function(el){
              var s=Number(el.dataset.step);
              el.classList.remove('is-active','is-done');
              if(s<n)el.classList.add('is-done');
              else if(s===n)el.classList.add('is-active');
            });
          }
          function msg(t,k){OmidClinic.setMsg(msgEl,t,k);}
          function syncDateCards(){
            var v=dateSel.value;
            dateStrip.querySelectorAll('[data-ob-day]').forEach(function(c){
              c.classList.toggle('is-sel',c.dataset.obDay===v);
            });
          }
          dateStrip.addEventListener('click',function(e){
            var c=e.target.closest('[data-ob-day]');if(!c)return;
            dateSel.value=c.dataset.obDay;syncDateCards();loadSlots();
          });

          function renderDocCard(doc){
            var info=document.getElementById('ob-doc-info');
            if(!doc){info.style.display='none';info.innerHTML='';return;}
            var ini=(doc.name||'').replace(/^(دکتر|پروفسور)\s+/,'').trim().slice(0,2)||'پ';
            var av=doc.photo?'<img src="'+OmidClinic.esc(doc.photo)+'" alt="">':OmidClinic.esc(ini);
            var chips='';
            if(doc.degree)chips+='<span class="omid-badge">'+OmidClinic.esc(doc.degree)+'</span>';
            if(doc.department)chips+='<span class="omid-badge">'+OmidClinic.esc(doc.department)+'</span>';
            if(doc.first_available)chips+='<span class="omid-badge ok">اولین نوبت خالی: '+OmidClinic.esc(doc.first_available.jdate)+' ساعت '+OmidClinic.esc(doc.first_available.jtime)+'</span>';
            if(doc.rating&&doc.rating.count)chips+='<span class="omid-badge warn">★ '+OmidClinic.fa(doc.rating.average)+' ('+OmidClinic.fa(doc.rating.count)+' نظر)</span>';
            if(doc.insurances&&doc.insurances.length)chips+='<span class="omid-badge">بیمه‌ها: '+OmidClinic.esc(doc.insurances.join('، '))+'</span>';
            info.style.display='block';
            info.innerHTML='<div class="omid-doc-card"><div class="omid-doc-avatar">'+av+'</div><div class="omid-doc-meta"><strong>'+OmidClinic.esc(doc.name)+'</strong>'
              +(doc.schedule?'<div style="font-size:.82rem;color:#526b84;margin-top:2px">برنامه کاری: '+OmidClinic.esc(doc.schedule)+'</div>':'')
              +'<div class="omid-doc-chips">'+chips+'</div></div></div>';
          }

          function loadSlots(){
            var doc=document.getElementById('ob-doctor').value, date=dateSel.value;
            var box=document.getElementById('ob-slots');
            slot=''; waitSlot=''; waitBtn.style.display='none'; bookBtn.style.display='';
            if(!doc){box.textContent='ابتدا پزشک را انتخاب کنید.';setStep(1);return;}
            setStep(2);
            box.textContent='در حال دریافت ساعت‌ها...';
            OmidClinic.post('slots',{doctor_id:doc,date:date}).then(function(d){
              box.innerHTML='';
              if(d.off){box.textContent='پزشک در این روز پذیرش ندارد.';return;}
              (d.slots||[]).forEach(function(s){
                var b=document.createElement('button');b.type='button';
                b.className='omid-slot'+(s.past?' past':(s.booked?' booked':''));
                b.textContent=s.label+(s.booked?' (پر — انتظار)':'');
                b.onclick=function(){
                  if(s.past)return;
                  box.querySelectorAll('.omid-slot').forEach(function(x){x.classList.remove('sel','sel-wait');});
                  setStep(3);
                  if(s.free){
                    slot=s.time; waitSlot=''; b.classList.add('sel');
                    bookBtn.style.display=''; waitBtn.style.display='none';
                  }else if(s.booked){
                    slot=''; waitSlot=s.time; b.classList.add('sel-wait');
                    bookBtn.style.display='none'; waitBtn.style.display='';
                    msg('این ساعت پر است. برای اطلاع‌رسانی خودکار هنگام خالی‌شدن، دکمه «ثبت در لیست انتظار این ساعت» را بزنید.');
                  }
                };
                box.appendChild(b);
              });
            }).catch(function(e){msg(e.message,'err');});
          }
          function loadDoctors(){
            OmidClinic.post('doctors_by_dept',{
              department:document.getElementById('ob-dept').value,
              specialty:document.getElementById('ob-spec').value,
              insurance:document.getElementById('ob-ins').value
            }).then(function(d){
              var sel=document.getElementById('ob-doctor');
              sel.innerHTML=''; docsMap={};
              var def=document.createElement('option');
              def.value=''; def.textContent='انتخاب پزشک ('+OmidClinic.fa(d.doctors.length)+' پزشک)';
              sel.appendChild(def);
              d.doctors.forEach(function(doc){
                docsMap[String(doc.id)]=doc;
                var o=document.createElement('option');
                o.value=doc.id;
                o.textContent=doc.name+(doc.degree?' — '+doc.degree:'')+(doc.department?' | '+doc.department:'');
                sel.appendChild(o);
              });
              if(preDoc&&docsMap[String(preDoc)]){sel.value=String(preDoc);preDoc=0;sel.onchange();}
              else{renderDocCard(null);loadSlots();}
            }).catch(function(e){msg(e.message,'err');});
          }
          document.getElementById('ob-dept').onchange=loadDoctors;
          document.getElementById('ob-spec').onchange=loadDoctors;
          document.getElementById('ob-ins').onchange=loadDoctors;
          loadDoctors();
          document.getElementById('ob-doctor').onchange=function(){
            renderDocCard(docsMap[this.value]||null);
            loadSlots();
          };
          dateSel.onchange=function(){syncDateCards();loadSlots();};
          document.getElementById('ob-send-code').onclick=function(){
            OmidClinic.post('send_otp',{mobile:document.getElementById('ob-mobile').value})
              .then(function(d){msg(d.message,'ok');}).catch(function(e){msg(e.message,'err');});
          };
          bookBtn.onclick=function(){
            if(!slot){msg('لطفاً یک ساعت خالی انتخاب کنید.','err');return;}
            var docObj=docsMap[document.getElementById('ob-doctor').value];
            OmidClinic.post('verify_book',{
              name:document.getElementById('ob-name').value,
              mobile:document.getElementById('ob-mobile').value,
              national_id:document.getElementById('ob-nid').value,
              code:document.getElementById('ob-code').value,
              doctor_id:document.getElementById('ob-doctor').value,
              date:dateSel.value,
              time:slot
            }).then(function(d){
              msg('✅ '+d.message+' '+d.when+' — کد رهگیری: '+OmidClinic.fa(d.tracking),'ok');
              recEl.style.display='block';
              recEl.innerHTML='<div style="font-weight:900;color:#065f46;font-size:1.05rem">رسید دیجیتال نوبت بیمارستان امید</div>'
                +'<div style="margin-top:6px;color:#1a334d;font-size:.9rem">پزشک: <b>'+OmidClinic.esc(docObj?docObj.name:'')+'</b> · زمان: <b>'+OmidClinic.esc(d.when)+'</b></div>'
                +'<div class="omid-receipt-code">'+OmidClinic.esc(d.tracking)+'</div>'
                +'<div class="omid-actions-row"><button type="button" class="omid-btn ghost small" id="ob-copy-trk">کپی کد رهگیری</button>'
                +'<a class="omid-btn small" href="<?php echo esc_url(home_url('/patient-panel/')); ?>">مشاهده در پروفایل بیمار</a></div>';
              var cp=document.getElementById('ob-copy-trk');
              if(cp&&navigator.clipboard)cp.onclick=function(){navigator.clipboard.writeText(d.tracking);cp.textContent='کپی شد ✓';};
              loadSlots();
            }).catch(function(e){msg(e.message,'err');});
          };
          waitBtn.onclick=function(){
            if(!waitSlot){msg('ابتدا یک ساعت پر انتخاب کنید.','err');return;}
            OmidClinic.post('join_waitlist',{
              name:document.getElementById('ob-name').value,
              mobile:document.getElementById('ob-mobile').value,
              national_id:document.getElementById('ob-nid').value,
              code:document.getElementById('ob-code').value,
              doctor_id:document.getElementById('ob-doctor').value,
              date:dateSel.value,
              time:waitSlot
            }).then(function(d){
              msg('✅ '+d.message+' (رتبه شما در صف: '+OmidClinic.fa(d.position)+')','ok');
            }).catch(function(e){msg(e.message,'err');});
          };
        })();
        </script>
        <?php return ob_get_clean();
    }

    public static function login_box($id, $with_nid = false) {
        $nid_html = $with_nid
            ? '<div class="omid-field"><label for="' . $id . '-nid">کد ملی (اختیاری — برای اعضای خانواده با موبایل مشترک)</label><input id="' . $id . '-nid" inputmode="numeric" dir="ltr" maxlength="10" placeholder="۱۰ رقم (اختیاری)"></div>'
            : '';
        return '<div id="' . $id . '-login" class="omid-panel-card">'
            . '<div class="omid-grid">'
            . '<div class="omid-field"><label for="' . $id . '-mobile">شماره موبایل</label><input id="' . $id . '-mobile" inputmode="tel" dir="ltr" maxlength="11" placeholder="0912..."></div>'
            . '<div class="omid-field"><label for="' . $id . '-code">کد پیامکی</label><input id="' . $id . '-code" inputmode="numeric" dir="ltr" maxlength="6" placeholder="۶ رقم"></div>'
            . $nid_html
            . '</div>'
            . '<div class="omid-actions-row">'
            . '<button class="omid-btn alt" type="button" id="' . $id . '-send-otp">ارسال کد پیامکی</button>'
            . '<button class="omid-btn" type="button" id="' . $id . '-do-login">ورود</button>'
            . '</div></div>';
    }

    public static function appt_table_js() {
        return <<<'JS'
function omidApptTable(rows,actions){
  if(!rows||!rows.length)return '<p class="omid-sub">نوبتی ثبت نشده است.</p>';
  var h='<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>بیمار</th><th>پزشک</th><th>بخش</th><th>تاریخ شمسی</th><th>ساعت</th><th>وضعیت</th><th>کد رهگیری</th><th>عملیات</th></tr></thead><tbody>';
  rows.forEach(function(r){
    var cls=r.status==='confirmed'||r.status==='done'?'ok':(r.status==='cancelled'?'err':'warn');
    h+='<tr><td>'+OmidClinic.esc(r.patient_name)+'<br><small dir="ltr">'+OmidClinic.esc(OmidClinic.fa(r.mobile))+'</small></td>'
      +'<td>'+OmidClinic.esc(r.doctor_name)+'</td>'
      +'<td>'+OmidClinic.esc(r.department)+'</td>'
      +'<td>'+OmidClinic.esc(r.jdate)+'</td>'
      +'<td>'+OmidClinic.esc(r.jtime)+'</td>'
      +'<td><span class="omid-badge '+cls+'">'+OmidClinic.esc(r.status_label)+'</span></td>'
      +'<td dir="ltr">'+OmidClinic.esc(OmidClinic.fa(r.tracking))+'</td>'
      +'<td>'+actions(r)+'</td></tr>';
  });
  return h+'</tbody></table></div>';
}
JS;
    }

    public static function sc_patient() {
        ob_start(); ?>
        <div class="omid-box">
          <h2>پروفایل بیمار</h2>
          <?php if (!is_user_logged_in()) echo self::login_box('op', true); ?>
          <div id="op-main" style="<?php echo is_user_logged_in() ? '' : 'display:none'; ?>">
            <div class="omid-panel-card">
              <div class="omid-grid">
                <div class="omid-field"><label for="op-name">نام و نام خانوادگی</label><input id="op-name"></div>
                <div class="omid-field"><label for="op-profile-nid">کد ملی (اختیاری)</label><input id="op-profile-nid" inputmode="numeric" dir="ltr" maxlength="10" placeholder="۱۰ رقم (اختیاری)"></div>
              </div>
              <div class="omid-msg" id="op-profile"></div>
              <div class="omid-actions-row">
                <button class="omid-btn" id="op-save" type="button">ذخیره پروفایل</button>
                <a class="omid-btn alt" href="<?php echo esc_url(home_url('/nobat/')); ?>">رزرو نوبت تازه</a>
              </div>
            </div>

            <h3>نوبت‌های من و سابقه ویزیت</h3>
            <div id="op-list">در حال بارگذاری...</div>

            <div id="op-resched" class="omid-panel-card" style="display:none">
              <h3 style="margin-top:0">جابه‌جایی نوبت</h3>
              <div class="omid-grid">
                <div class="omid-field"><label for="op-new-date">روز تازه (شمسی)</label><select id="op-new-date"><?php echo self::day_options(); ?></select></div>
                <div class="omid-field"><label for="op-new-time">ساعت تازه</label><select id="op-new-time"><?php foreach (self::slot_times() as $t) echo '<option value="' . esc_attr($t) . '">' . esc_html(self::fa($t)) . '</option>'; ?></select></div>
              </div>
              <div class="omid-actions-row">
                <button class="omid-btn" id="op-do-resched" type="button">ثبت جابه‌جایی</button>
                <button class="omid-btn ghost" id="op-cancel-resched" type="button">انصراف</button>
              </div>
            </div>

            <div id="op-review-box" class="omid-panel-card" style="display:none">
              <h3 style="margin-top:0">ثبت نظر درباره پزشک</h3>
              <p id="op-review-doc" class="omid-sub" style="margin-bottom:10px"></p>
              <div class="omid-grid">
                <div class="omid-field"><label for="op-review-rating">امتیاز (۱ تا ۵)</label>
                  <select id="op-review-rating">
                    <option value="5">۵ — عالی</option>
                    <option value="4">۴ — خوب</option>
                    <option value="3">۳ — متوسط</option>
                    <option value="2">۲ — ضعیف</option>
                    <option value="1">۱ — خیلی ضعیف</option>
                  </select>
                </div>
                <div class="omid-field"><label for="op-review-text">متن نظر شما</label><textarea id="op-review-text" rows="2" placeholder="تجربه ویزیت خود را بنویسید..."></textarea></div>
              </div>
              <div class="omid-actions-row">
                <button class="omid-btn" id="op-send-review" type="button">ارسال نظر</button>
                <button class="omid-btn ghost" id="op-close-review" type="button">بستن</button>
              </div>
            </div>
          </div>
          <div class="omid-msg" id="op-msg" style="display:none"></div>
        </div>
        <script><?php echo self::appt_table_js(); ?>
        (function(){
          var reschedId=0, reschedDoc=0, reviewDoc=0;
          var msgEl=document.getElementById('op-msg');
          function msg(t,k){OmidClinic.setMsg(msgEl,t,k);}
          function loadReschedSlots(){
            if(!reschedDoc)return;
            var sel=document.getElementById('op-new-time');
            OmidClinic.post('slots',{doctor_id:reschedDoc,date:document.getElementById('op-new-date').value}).then(function(d){
              sel.innerHTML='';
              var free=(d.slots||[]).filter(function(s){return s.free;});
              if(!free.length){var o=document.createElement('option');o.value='';o.textContent='ساعت خالی در این روز نیست';sel.appendChild(o);return;}
              free.forEach(function(s){var o=document.createElement('option');o.value=s.time;o.textContent=s.label;sel.appendChild(o);});
            }).catch(function(){});
          }
          function load(){
            OmidClinic.post('my_appointments',{}).then(function(d){
              document.getElementById('op-name').value=d.profile.name||'';
              document.getElementById('op-profile-nid').value=d.profile.raw_national_id||'';
              document.getElementById('op-profile').textContent='موبایل: '+(d.profile.mobile||'—')+(d.profile.national_id?' | کد ملی: '+d.profile.national_id:'');
              document.getElementById('op-list').innerHTML=omidApptTable(d.appointments,function(r){
                var btns='';
                if(r.status!=='cancelled'&&r.status!=='done'){
                  btns+='<button type="button" class="omid-btn small danger" data-op-cancel="'+r.id+'">لغو</button>'
                       +'<button type="button" class="omid-btn small alt" data-op-resched="'+r.id+'" data-op-doc="'+r.doctor_id+'">جابه‌جایی</button>';
                }
                btns+='<button type="button" class="omid-btn small ghost" data-op-review="'+r.doctor_id+'" data-op-docname="'+OmidClinic.esc(r.doctor_name)+'">ثبت نظر</button>';
                return btns;
              });
            }).catch(function(e){msg(e.message,'err');});
          }
          document.getElementById('op-list').addEventListener('click',function(e){
            var c=e.target.closest('[data-op-cancel]');
            if(c){if(confirm('نوبت لغو شود؟'))OmidClinic.post('cancel_appt',{id:c.dataset.opCancel}).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;}
            var r=e.target.closest('[data-op-resched]');
            if(r){reschedId=r.dataset.opResched;reschedDoc=r.dataset.opDoc;document.getElementById('op-resched').style.display='block';loadReschedSlots();return;}
            var rv=e.target.closest('[data-op-review]');
            if(rv){reviewDoc=rv.dataset.opReview;document.getElementById('op-review-doc').textContent='پزشک: '+(rv.dataset.opDocname||'');document.getElementById('op-review-box').style.display='block';}
          });
          document.getElementById('op-new-date').onchange=loadReschedSlots;
          document.getElementById('op-cancel-resched').onclick=function(){document.getElementById('op-resched').style.display='none';};
          document.getElementById('op-close-review').onclick=function(){document.getElementById('op-review-box').style.display='none';};
          document.getElementById('op-do-resched').onclick=function(){
            OmidClinic.post('reschedule_appt',{id:reschedId,date:document.getElementById('op-new-date').value,time:document.getElementById('op-new-time').value})
              .then(function(d){msg(d.message,'ok');document.getElementById('op-resched').style.display='none';load();})
              .catch(function(e){msg(e.message,'err');});
          };
          document.getElementById('op-send-review').onclick=function(){
            OmidClinic.post('submit_review',{doctor_id:reviewDoc,rating:document.getElementById('op-review-rating').value,review:document.getElementById('op-review-text').value})
              .then(function(d){msg(d.message,'ok');document.getElementById('op-review-text').value='';document.getElementById('op-review-box').style.display='none';})
              .catch(function(e){msg(e.message,'err');});
          };
          document.getElementById('op-save').onclick=function(){
            OmidClinic.post('my_appointments',{name:document.getElementById('op-name').value,national_id:document.getElementById('op-profile-nid').value})
              .then(function(){msg('پروفایل ذخیره شد.','ok');load();}).catch(function(e){msg(e.message,'err');});
          };
          var sendBtn=document.getElementById('op-send-otp');
          if(sendBtn)sendBtn.onclick=function(){
            OmidClinic.post('send_otp',{mobile:document.getElementById('op-mobile').value})
              .then(function(d){msg(d.message,'ok');}).catch(function(e){msg(e.message,'err');});
          };
          var lg=document.getElementById('op-do-login');
          if(lg)lg.onclick=function(){
            var nidEl=document.getElementById('op-nid');
            OmidClinic.post('patient_login',{mobile:document.getElementById('op-mobile').value,code:document.getElementById('op-code').value,national_id:nidEl?nidEl.value:''})
              .then(function(){document.getElementById('op-login').style.display='none';document.getElementById('op-main').style.display='block';load();})
              .catch(function(e){msg(e.message,'err');});
          };
          <?php if (is_user_logged_in()) echo 'load();'; ?>
        })();
        </script>
        <?php return ob_get_clean();
    }

    public static function stat_cards_js() {
        return <<<'JS'
function omidCards(s){
  if(!s)return '';
  var items=[['بیماران',s.patients],['کل نوبت‌ها',s.total],['ویزیت انجام‌شده',s.done],['کنسل‌شده',s.cancelled],['نوبت امروز',s.today],['نوبت آینده',s.upcoming]];
  return '<div class="omid-cards">'+items.map(function(i){return '<div class="omid-card"><b>'+OmidClinic.fa(i[1])+'</b>'+OmidClinic.esc(i[0])+'</div>';}).join('')+'</div>';
}
JS;
    }

    public static function sc_staff() {
        if (!self::is_staff()) {
            return '<div class="omid-box"><h2>پنل پذیرش، منشی و سرپرست کلینیک</h2><p class="omid-sub">برای دسترسی، با حساب پذیرش، منشی، سرپرست کلینیک یا مدیر سایت وارد شوید.</p><a class="omid-btn" href="' . esc_url(wp_login_url(get_permalink())) . '">ورود به حساب کارکنان</a></div>';
        }
        ob_start(); ?>
        <div class="omid-box" style="max-width:1120px" id="omid-staff-app">
          <h2>پنل پذیرش، منشی و سرپرست کلینیک</h2>
          <p id="os-role" class="omid-sub"></p>
          <div id="os-stats"></div>

          <div class="omid-tabs" id="os-tabs" role="tablist">
            <button type="button" class="omid-tab is-active" data-tab="appts">نوبت‌ها</button>
            <button type="button" class="omid-tab" data-tab="chat">صندوق چت <span id="os-chat-badge" class="omid-badge" style="margin-right:4px">۰</span></button>
            <button type="button" class="omid-tab" data-tab="doctors" id="os-tab-doctors" style="display:none">مدیریت پزشکان</button>
            <button type="button" class="omid-tab" data-tab="reviews" id="os-tab-reviews" style="display:none">نظرات</button>
            <button type="button" class="omid-tab" data-tab="waitlist" id="os-tab-waitlist" style="display:none">لیست انتظار</button>
            <button type="button" class="omid-tab" data-tab="reports" id="os-tab-reports" style="display:none">آمار و گزارش</button>
          </div>

          <div class="omid-msg" id="os-msg" style="display:none"></div>

          <!-- Tab: Appointments -->
          <div class="omid-pane is-active" data-pane="appts">
            <div class="omid-actions-row" id="os-export-bar" style="display:none;margin-bottom:10px">
              <button type="button" class="omid-btn alt small" data-export="appointments">⬇ خروجی CSV نوبت‌ها</button>
              <button type="button" class="omid-btn ghost small" data-export="patients">⬇ خروجی CSV بیماران</button>
            </div>
            <div id="os-list">در حال بارگذاری...</div>
          </div>

          <!-- Tab: Chat Inbox -->
          <div class="omid-pane" data-pane="chat">
            <div id="os-chat">در حال بارگذاری گفتگوها...</div>
          </div>

          <!-- Tab: Doctors Management -->
          <div class="omid-pane" data-pane="doctors">
            <div class="omid-panel-card" id="os-add-doc-card">
              <h3 style="margin-top:0">افزودن سریع پزشک</h3>
              <div class="omid-grid">
                <div class="omid-field"><label for="os-doc-name">نام پزشک *</label><input id="os-doc-name"></div>
                <div class="omid-field"><label for="os-doc-mobile">شماره موبایل پزشک *</label><input id="os-doc-mobile" inputmode="tel" dir="ltr" maxlength="11"></div>
                <div class="omid-field"><label for="os-doc-degree">تخصص *</label><select id="os-doc-degree"><option value="">انتخاب تخصص</option></select></div>
                <div class="omid-field"><label for="os-doc-dept">بخش *</label><select id="os-doc-dept"><option value="">انتخاب بخش</option></select></div>
                <div class="omid-field"><label for="os-doc-photo">عکس پروفایل</label><select id="os-doc-photo"><option value="">بدون عکس</option></select></div>
                <div class="omid-field"><label for="os-doc-insurances">بیمه‌های طرف قرارداد (با ویرگول)</label><input id="os-doc-insurances" placeholder="تأمین اجتماعی, بیمه سلامت"></div>
                <div class="omid-field"><label for="os-doc-schedule">برنامه کاری</label><input id="os-doc-schedule" placeholder="شنبه تا چهارشنبه — ۹ تا ۱۸"></div>
                <div class="omid-field"><label for="os-doc-about">درباره پزشک و سوابق</label><textarea id="os-doc-about" rows="2"></textarea></div>
              </div>
              <button class="omid-btn" id="os-add-doc" type="button">افزودن پزشک</button>
            </div>
            <div id="os-mgr-docs" style="display:none">
              <h3>پزشکان فعال (آرشیو نرم)</h3>
              <div id="os-active-docs"></div>
              <h3>پزشکان آرشیوشده (قابل بازگردانی)</h3>
              <div id="os-archived-docs"></div>
            </div>
          </div>

          <!-- Tab: Reviews -->
          <div class="omid-pane" data-pane="reviews">
            <div id="os-reviews"></div>
          </div>

          <!-- Tab: Waitlist -->
          <div class="omid-pane" data-pane="waitlist">
            <div id="os-waitlist"></div>
          </div>

          <!-- Tab: Reports & Stats -->
          <div class="omid-pane" data-pane="reports">
            <h3>آمار هر پزشک و بخش</h3><div id="os-by"></div>
            <h3>بیماران ثبت‌شده</h3><div id="os-patients"></div>
            <h3>بازدید سایت</h3><div id="os-views"></div>
          </div>
        </div>
        <script><?php echo self::appt_table_js() . self::stat_cards_js(); ?>
        (function(){
          var msgEl=document.getElementById('os-msg');
          function msg(t,k){OmidClinic.setMsg(msgEl,t,k);}
          document.getElementById('os-tabs').addEventListener('click',function(e){
            var b=e.target.closest('[data-tab]');if(!b)return;
            document.querySelectorAll('#os-tabs .omid-tab').forEach(function(x){x.classList.remove('is-active');});
            document.querySelectorAll('#omid-staff-app .omid-pane').forEach(function(x){x.classList.remove('is-active');});
            b.classList.add('is-active');
            var p=document.querySelector('#omid-staff-app .omid-pane[data-pane="'+b.dataset.tab+'"]');
            if(p)p.classList.add('is-active');
          });
          function fillSelect(sel,items,placeholder,isObj){
            sel.innerHTML='';
            var o0=document.createElement('option');o0.value='';o0.textContent=placeholder;sel.appendChild(o0);
            (items||[]).forEach(function(x){
              var o=document.createElement('option');
              if(isObj){o.value=x.id;o.textContent=x.title;}else{o.value=x;o.textContent=x;}
              sel.appendChild(o);
            });
          }
          function load(){
            OmidClinic.post('staff_data',{}).then(function(d){
              var caps=d.caps||{};
              var rNames={administrator:'مدیر سایت',omid_clinic_manager:'سرپرست کلینیک',omid_secretary:'منشی کلینیک',omid_reception:'پذیرش'};
              document.getElementById('os-role').textContent='نقش شما: '+(rNames[d.role]||d.role);
              document.getElementById('os-chat-badge').textContent=OmidClinic.fa(d.unread_chat||0);
              document.getElementById('os-stats').innerHTML=caps.stats?omidCards(d.stats):'';
              document.getElementById('os-export-bar').style.display=caps.export?'flex':'none';
              document.getElementById('os-tab-doctors').style.display=(caps.add_doctor||caps.delete_doctor)?'':'none';
              document.getElementById('os-tab-reviews').style.display=caps.reviews?'':'none';
              document.getElementById('os-tab-waitlist').style.display=caps.waitlist?'':'none';
              document.getElementById('os-tab-reports').style.display=caps.stats?'':'none';
              document.getElementById('os-mgr-docs').style.display=caps.delete_doctor?'block':'none';

              document.getElementById('os-list').innerHTML=omidApptTable(d.appointments,function(r){
                if(!caps.manage_appointments||r.status==='cancelled'||r.status==='done')return '—';
                return '<button type="button" class="omid-btn small" data-os-act="confirm" data-id="'+r.id+'">تأیید</button>'
                  +'<button type="button" class="omid-btn small alt" data-os-act="done" data-id="'+r.id+'">انجام شد</button>'
                  +'<button type="button" class="omid-btn small danger" data-os-act="cancel" data-id="'+r.id+'">لغو</button>';
              });

              if(caps.add_doctor||caps.edit_doctor){
                fillSelect(document.getElementById('os-doc-dept'),d.departments,'انتخاب بخش',false);
                fillSelect(document.getElementById('os-doc-degree'),d.specialties,'انتخاب تخصص',false);
                fillSelect(document.getElementById('os-doc-photo'),d.photos,'بدون عکس',true);
              }
              if(caps.delete_doctor){
                var act=d.active_doctors||[];
                document.getElementById('os-active-docs').innerHTML=act.length
                  ?'<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>نام پزشک</th><th>تخصص</th><th>بخش</th><th>عملیات</th></tr></thead><tbody>'
                    +act.slice(0,50).map(function(doc){
                      return '<tr><td>'+OmidClinic.esc(doc.name)+'</td><td>'+OmidClinic.esc(doc.specialty)+'</td><td>'+OmidClinic.esc(doc.department)+'</td>'
                        +'<td><button type="button" class="omid-btn small danger" data-doc-archive="'+doc.id+'">آرشیو نرم</button></td></tr>';
                    }).join('')+'</tbody></table></div>'
                  :'<p class="omid-sub">پزشک فعالی نیست.</p>';
                var arch=d.archived_doctors||[];
                document.getElementById('os-archived-docs').innerHTML=arch.length
                  ?'<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>نام پزشک</th><th>تخصص</th><th>تاریخ آرشیو</th><th>عملیات</th></tr></thead><tbody>'
                    +arch.map(function(doc){
                      return '<tr><td>'+OmidClinic.esc(doc.name)+'</td><td>'+OmidClinic.esc(doc.specialty)+'</td><td>'+OmidClinic.esc(doc.jdate)+'</td>'
                        +'<td><button type="button" class="omid-btn small" data-doc-restore="'+doc.id+'">بازگردانی</button></td></tr>';
                    }).join('')+'</tbody></table></div>'
                  :'<p class="omid-sub">پزشک آرشیوشده‌ای نیست.</p>';
              }
              if(caps.reviews){
                document.getElementById('os-reviews').innerHTML=(d.reviews_pending&&d.reviews_pending.length)
                  ?d.reviews_pending.map(function(r){
                    return '<div class="omid-panel-card"><b>'+OmidClinic.esc(r.patient_name)+'</b> — '+OmidClinic.esc(r.doctor_name)+' — امتیاز '+OmidClinic.fa(r.rating)+' ('+OmidClinic.esc(r.jdate)+')<p style="margin:6px 0">'+OmidClinic.esc(r.review)+'</p>'
                      +'<button type="button" class="omid-btn small" data-rev-act="approve" data-id="'+r.id+'">تأیید نمایش</button>'
                      +'<button type="button" class="omid-btn small danger" data-rev-act="reject" data-id="'+r.id+'">رد</button></div>';
                  }).join('')
                  :'<p class="omid-sub">نظری در انتظار تأیید نیست.</p>';
              }
              if(caps.waitlist){
                document.getElementById('os-waitlist').innerHTML=(d.waitlist&&d.waitlist.length)
                  ?'<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>بیمار</th><th>پزشک</th><th>تاریخ شمسی</th><th>ساعت</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>'
                    +d.waitlist.map(function(w){
                      return '<tr><td>'+OmidClinic.esc(w.patient_name)+'</td><td>'+OmidClinic.esc(w.doctor_name)+'</td><td>'+OmidClinic.esc(w.jdate)+'</td><td>'+OmidClinic.esc(w.jtime)+'</td><td><span class="omid-badge">'+OmidClinic.esc(w.status_label)+'</span></td>'
                        +'<td><button type="button" class="omid-btn small" data-wl-act="notify" data-id="'+w.id+'">اطلاع بده</button>'
                        +'<button type="button" class="omid-btn small danger" data-wl-act="remove" data-id="'+w.id+'">حذف</button></td></tr>';
                    }).join('')+'</tbody></table></div>'
                  :'<p class="omid-sub">لیست انتظار خالی است.</p>';
              }
              if(caps.stats){
                document.getElementById('os-patients').innerHTML=(d.patients&&d.patients.length)
                  ?'<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>نام</th><th>موبایل</th><th>کد ملی</th></tr></thead><tbody>'
                    +d.patients.map(function(p){return '<tr><td>'+OmidClinic.esc(p.name)+'</td><td dir="ltr">'+OmidClinic.esc(p.mobile)+'</td><td dir="ltr">'+OmidClinic.esc(p.national_id)+'</td></tr>';}).join('')+'</tbody></table></div>'
                  :'<p class="omid-sub">بیماری ثبت نشده است.</p>';
                var by='<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>پزشک</th><th>کل</th><th>انجام‌شده</th><th>کنسل</th></tr></thead><tbody>';
                (d.by_doctor||[]).forEach(function(r){by+='<tr><td>'+OmidClinic.esc(r.doctor_name)+'</td><td>'+OmidClinic.fa(r.total)+'</td><td>'+OmidClinic.fa(r.done||0)+'</td><td>'+OmidClinic.fa(r.cancelled||0)+'</td></tr>';});
                by+='</tbody></table></div><div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>بخش</th><th>نوبت</th></tr></thead><tbody>';
                (d.by_dept||[]).forEach(function(r){by+='<tr><td>'+OmidClinic.esc(r.department)+'</td><td>'+OmidClinic.fa(r.total)+'</td></tr>';});
                document.getElementById('os-by').innerHTML=by+'</tbody></table></div>';
                var v='<p>بازدید امروز: <b>'+OmidClinic.fa(d.today_views||0)+'</b></p><div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>صفحه</th><th>بازدید</th></tr></thead><tbody>';
                (d.views||[]).forEach(function(r){v+='<tr><td dir="ltr">'+OmidClinic.esc(r.path)+'</td><td>'+OmidClinic.fa(r.total)+'</td></tr>';});
                document.getElementById('os-views').innerHTML=v+'</tbody></table></div>';
              }
            }).catch(function(e){msg(e.message,'err');});

            OmidClinic.post('chat_inbox',{}).then(function(d){
              var groups={};
              (d.messages||[]).slice().reverse().forEach(function(m){(groups[m.session_key]=groups[m.session_key]||[]).push(m);});
              var roleMap={reception:'پذیرش',secretary:'منشی',clinic_manager:'سرپرست',doctor:'پزشک'};
              var prMap={normal:'عادی',high:'بالا',urgent:'فوری'};
              var h='';
              Object.keys(groups).forEach(function(k){
                var ms=groups[k], first=ms[0], last=ms[ms.length-1], ek=OmidClinic.esc(k);
                h+='<div class="omid-panel-card" data-chat-card="'+ek+'">'
                  +'<div><b>'+OmidClinic.esc(first.name||'مهمان')+'</b> '+(first.mobile?'<small dir="ltr">'+OmidClinic.esc(OmidClinic.fa(first.mobile))+'</small>':'')+'</div>'
                  +'<div style="margin:8px 0">'+ms.map(function(m){return '<div><b>'+(m.sender==='staff'?'پذیرش':'بیمار')+':</b> '+OmidClinic.esc(m.message)+' <small style="color:#64748b">('+OmidClinic.esc(m.jtime)+')</small></div>';}).join('')+'</div>'
                  +'<div style="margin-bottom:8px"><span class="omid-badge">'+(last.chat_status==='closed'?'بسته':'باز')+'</span> '
                  +'<span class="omid-badge">ارجاع: '+OmidClinic.esc(roleMap[last.assigned_role]||'پذیرش')+'</span> '
                  +'<span class="omid-badge '+(last.priority==='urgent'?'err':'')+'">اولویت: '+OmidClinic.esc(prMap[last.priority]||'عادی')+'</span></div>'
                  +'<div class="omid-actions-row">'
                  +'<input data-chat-input="'+ek+'" placeholder="پاسخ پذیرش..." style="flex:1;min-width:180px">'
                  +'<button type="button" class="omid-btn small" data-chat-reply="'+ek+'">ارسال پاسخ</button>'
                  +'<button type="button" class="omid-btn small alt" data-chat-act="read" data-key="'+ek+'">خوانده شد</button>'
                  +'<button type="button" class="omid-btn small ghost" data-chat-act="refer" data-arg="clinic_manager" data-key="'+ek+'">ارجاع به سرپرست</button>'
                  +'<button type="button" class="omid-btn small ghost" data-chat-act="refer" data-arg="doctor" data-key="'+ek+'">ارجاع به پزشک</button>'
                  +'<button type="button" class="omid-btn small alt" data-chat-act="priority" data-arg="urgent" data-key="'+ek+'">فوری</button>'
                  +'<button type="button" class="omid-btn small danger" data-chat-act="close" data-key="'+ek+'">بستن</button>'
                  +'</div></div>';
              });
              document.getElementById('os-chat').innerHTML=h||'<p class="omid-sub">پیامی ثبت نشده است.</p>';
            }).catch(function(e){msg(e.message,'err');});
          }

          document.getElementById('omid-staff-app').addEventListener('click',function(e){
            var act=e.target.closest('[data-os-act]');
            if(act){OmidClinic.post('staff_action',{id:act.dataset.id,do:act.dataset.osAct}).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;}
            var rv=e.target.closest('[data-rev-act]');
            if(rv){OmidClinic.post('review_action',{id:rv.dataset.id,do:rv.dataset.revAct}).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;}
            var wl=e.target.closest('[data-wl-act]');
            if(wl){OmidClinic.post('waitlist_action',{id:wl.dataset.id,do:wl.dataset.wlAct}).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;}
            var da=e.target.closest('[data-doc-archive]');
            if(da){if(confirm('این پزشک به آرشیو نرم منتقل شود؟'))OmidClinic.post('delete_doctor',{doctor_id:da.dataset.docArchive}).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;}
            var dr=e.target.closest('[data-doc-restore]');
            if(dr){OmidClinic.post('restore_doctor',{doctor_id:dr.dataset.docRestore}).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;}
            var ex=e.target.closest('[data-export]');
            if(ex){
              OmidClinic.post('export_csv',{type:ex.dataset.export}).then(function(d){
                var blob=new Blob([d.csv],{type:'text/csv;charset=utf-8;'});
                var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=d.filename||'export.csv';a.click();
                msg('فایل CSV با موفقیت دانلود شد.','ok');
              }).catch(function(err){msg(err.message,'err');});return;
            }
            var cr=e.target.closest('[data-chat-reply]');
            if(cr){
              var card=cr.closest('[data-chat-card]');
              var inp=card?card.querySelector('[data-chat-input]'):null;
              OmidClinic.post('chat_reply',{session_key:cr.dataset.chatReply,message:inp?inp.value:''}).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;
            }
            var ca=e.target.closest('[data-chat-act]');
            if(ca){
              var data={session_key:ca.dataset.key,do:ca.dataset.chatAct};
              if(ca.dataset.chatAct==='refer')data.to=ca.dataset.arg;
              if(ca.dataset.chatAct==='priority')data.priority=ca.dataset.arg;
              OmidClinic.post('chat_action',data).then(function(d){msg(d.message,'ok');load();}).catch(function(err){msg(err.message,'err');});return;
            }
          });

          document.getElementById('os-add-doc').onclick=function(){
            OmidClinic.post('add_doctor',{
              name:document.getElementById('os-doc-name').value,
              specialty:document.getElementById('os-doc-degree').value,
              department:document.getElementById('os-doc-dept').value,
              mobile:document.getElementById('os-doc-mobile').value,
              photo_id:document.getElementById('os-doc-photo').value,
              about:document.getElementById('os-doc-about').value,
              schedule:document.getElementById('os-doc-schedule').value,
              insurances:document.getElementById('os-doc-insurances').value
            }).then(function(d){msg(d.message,'ok');load();}).catch(function(e){msg(e.message,'err');});
          };
          load();
        })();
        </script>
        <?php return ob_get_clean();
    }

    public static function sc_doctor() {
        ob_start(); ?>
        <div class="omid-box" style="max-width:1000px">
          <h2>پنل پزشک</h2>
          <?php if (!is_user_logged_in()) echo self::login_box('od', false); ?>
          <div id="od-main" style="<?php echo is_user_logged_in() ? '' : 'display:none'; ?>">
            <div id="od-stats"></div>
            <h3>نوبت‌های من</h3>
            <div id="od-list">در حال بارگذاری...</div>
          </div>
          <div class="omid-msg" id="od-msg" style="display:none"></div>
        </div>
        <script><?php echo self::appt_table_js() . self::stat_cards_js(); ?>
        (function(){
          var msgEl=document.getElementById('od-msg');
          function msg(t,k){OmidClinic.setMsg(msgEl,t,k);}
          function load(){
            OmidClinic.post('doctor_data',{}).then(function(d){
              document.getElementById('od-stats').innerHTML='<p class="omid-sub">خوش آمدید <b>'+OmidClinic.esc(d.name)+'</b></p>'+omidCards(d.stats);
              document.getElementById('od-list').innerHTML=omidApptTable(d.appointments,function(){return '—';});
            }).catch(function(e){msg(e.message,'err');});
          }
          var sendBtn=document.getElementById('od-send-otp');
          if(sendBtn)sendBtn.onclick=function(){
            OmidClinic.post('send_otp',{mobile:document.getElementById('od-mobile').value})
              .then(function(d){msg(d.message,'ok');}).catch(function(e){msg(e.message,'err');});
          };
          var lg=document.getElementById('od-do-login');
          if(lg)lg.onclick=function(){
            OmidClinic.post('patient_login',{mobile:document.getElementById('od-mobile').value,code:document.getElementById('od-code').value})
              .then(function(){document.getElementById('od-login').style.display='none';document.getElementById('od-main').style.display='block';load();})
              .catch(function(e){msg(e.message,'err');});
          };
          <?php if (is_user_logged_in()) echo 'load();'; ?>
        })();
        </script>
        <?php return ob_get_clean();
    }

    public static function sc_developer() {
        if (!self::can('developer')) {
            return '<div class="omid-box"><h2>پنل مدیریت دولوپر</h2><p class="omid-sub">این پنل فقط برای مدیر سایت است.</p><a class="omid-btn" href="' . esc_url(wp_login_url(get_permalink())) . '">ورود مدیر</a></div>';
        }
        ob_start(); ?>
        <div class="omid-box" style="max-width:1120px">
          <h2>پنل مدیریت دولوپر — سامانه کلینیک امید</h2>
          <div id="dv-status">در حال بارگذاری...</div>
          <div class="omid-actions-row">
            <button class="omid-btn" id="dv-backup" type="button">ساخت پشتیبان همین حالا</button>
            <a class="omid-btn alt" href="<?php echo esc_url(admin_url('admin.php?page=omid-clinic')); ?>">تنظیمات فراز و GA4 در پیشخوان</a>
          </div>
          <h3>لاگ پیامک (حالت تست: کدها اینجا دیده می‌شوند)</h3>
          <div id="dv-logs"></div>
          <h3>لاگ حسابرسی (۵۰ رویداد اخیر)</h3>
          <div id="dv-audit"></div>
          <div class="omid-msg" id="dv-msg" style="display:none"></div>
        </div>
        <script>
        (function(){
          var msgEl=document.getElementById('dv-msg');
          function msg(t,k){OmidClinic.setMsg(msgEl,t,k);}
          function render(d){
            var s=d.status;
            var h='<div class="omid-cards">'
              +'<div class="omid-card"><b>'+OmidClinic.fa(s.doctors)+'</b>پزشک فعال</div>'
              +'<div class="omid-card"><b>'+OmidClinic.fa(s.departments)+'</b>بخش</div>'
              +'<div class="omid-card"><b>'+OmidClinic.fa(s.specialties)+'</b>تخصص</div>'
              +'<div class="omid-card"><b>'+OmidClinic.fa(s.unread_chat)+'</b>چت خوانده‌نشده</div></div>';
            h+='<div class="omid-table-wrap"><table class="omid-table"><tbody>'
              +'<tr><td>نسخه افزونه / شمای دیتابیس</td><td dir="ltr">'+OmidClinic.esc(s.plugin_version)+' / '+OmidClinic.esc(s.schema)+'</td></tr>'
              +'<tr><td>وردپرس / PHP</td><td dir="ltr">'+OmidClinic.esc(s.wordpress)+' / '+OmidClinic.esc(s.php)+'</td></tr>'
              +'<tr><td>دیتابیس</td><td>'+(s.db_ok?'<span class="omid-badge ok">سالم</span>':'<span class="omid-badge err">خطا</span>')+'</td></tr>'
              +'<tr><td>حالت پیامک فراز</td><td>'+(s.sms_mode==='test'?'تست — پیامک واقعی نمی‌رود':'پیکربندی شده')+' | کلید: <span dir="ltr">'+OmidClinic.esc(s.faraz_key_masked)+'</span> | خط: <span dir="ltr">'+OmidClinic.esc(s.faraz_line_masked)+'</span></td></tr>'
              +'<tr><td>GA4</td><td>'+OmidClinic.esc(s.ga4)+'</td></tr>'
              +'<tr><td>کرون یادآوری / پشتیبان</td><td>'+OmidClinic.esc(s.cron.reminders)+' / '+OmidClinic.esc(s.cron.backup)+'</td></tr></tbody></table></div>';
            h+='<h3>جدول‌ها</h3><div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>جدول</th><th>وضعیت</th><th>رکورد</th></tr></thead><tbody>';
            Object.keys(s.tables).forEach(function(k){var t=s.tables[k];h+='<tr><td dir="ltr">'+OmidClinic.esc(t.table)+'</td><td>'+(t.exists?'موجود':'نیست')+'</td><td>'+OmidClinic.fa(t.rows)+'</td></tr>';});
            h+='</tbody></table></div><h3>پشتیبان‌ها</h3>'+(s.backups.length?s.backups.map(function(b){return OmidClinic.esc(b.file)+' — '+OmidClinic.fa(Math.round(b.size/1024))+' کیلوبایت — '+OmidClinic.esc(b.modified);}).join('<br>'):'<p class="omid-sub">پشتیبانی ساخته نشده است.</p>');
            document.getElementById('dv-status').innerHTML=h;
            document.getElementById('dv-logs').innerHTML=d.sms_logs.length
              ?'<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>تاریخ شمسی</th><th>موبایل</th><th>نوع</th><th>متن</th><th>وضعیت</th></tr></thead><tbody>'
                +d.sms_logs.map(function(l){return '<tr><td>'+OmidClinic.esc(l.jdate)+'</td><td dir="ltr">'+OmidClinic.esc(OmidClinic.fa(l.mobile))+'</td><td>'+OmidClinic.esc(l.type)+'</td><td>'+OmidClinic.esc(l.message)+'</td><td><span class="omid-badge">'+OmidClinic.esc(l.status)+'</span></td></tr>';}).join('')+'</tbody></table></div>'
              :'<p class="omid-sub">لاگ پیامکی ثبت نشده است.</p>';
            var au=d.audit_logs||[];
            document.getElementById('dv-audit').innerHTML=au.length
              ?'<div class="omid-table-wrap"><table class="omid-table"><thead><tr><th>تاریخ شمسی</th><th>نقش</th><th>عملیات</th><th>موجودیت</th><th>جزئیات</th></tr></thead><tbody>'
                +au.map(function(a){return '<tr><td>'+OmidClinic.esc(a.jdate)+'</td><td>'+OmidClinic.esc(a.actor_role)+'</td><td dir="ltr">'+OmidClinic.esc(a.action)+'</td><td dir="ltr">'+OmidClinic.esc(a.entity)+' #'+OmidClinic.fa(a.entity_id)+'</td><td dir="ltr" style="font-size:.8rem">'+OmidClinic.esc(a.details)+'</td></tr>';}).join('')+'</tbody></table></div>'
              :'<p class="omid-sub">لاگ حسابرسی خالی است.</p>';
          }
          function load(){OmidClinic.post('dev_data',{}).then(render).catch(function(e){msg(e.message,'err');});}
          document.getElementById('dv-backup').onclick=function(){
            OmidClinic.post('dev_action',{do:'backup_now'}).then(function(d){msg(d.message,'ok');load();}).catch(function(e){msg(e.message,'err');});
          };
          load();
        })();
        </script>
        <?php return ob_get_clean();
    }

    /* ---------- Doctors directory + admin metabox ---------- */
    public static function sc_doctors() {
        $spec = sanitize_text_field(wp_unslash($_GET['specialty'] ?? ''));
        $dept = sanitize_text_field(wp_unslash($_GET['department'] ?? ''));
        $ins  = sanitize_text_field(wp_unslash($_GET['insurance'] ?? ''));
        $list = self::doctors($dept, $spec, $ins);
        ob_start(); ?>
        <div class="omid-box" style="max-width:1120px">
          <h2>پزشکان بیمارستان امید</h2>
          <p class="omid-sub"><?php echo esc_html(self::fa(count($list))); ?> پزشک<?php echo $spec ? ' — تخصص ' . esc_html($spec) : ''; ?><?php echo $dept ? ' — ' . esc_html($dept) : ''; ?><?php echo $ins ? ' — ' . esc_html($ins) : ''; ?></p>
          <form method="get" class="omid-grid-3" style="align-items:end">
            <div class="omid-field"><label>تخصص</label><select name="specialty"><option value="">همه تخصص‌ها</option>
              <?php foreach (self::specialties() as $sp) echo '<option ' . selected($spec, $sp, false) . '>' . esc_html($sp) . '</option>'; ?></select></div>
            <div class="omid-field"><label>بخش</label><select name="department"><option value="">همه بخش‌ها</option>
              <?php foreach (self::departments() as $dp) echo '<option ' . selected($dept, $dp, false) . '>' . esc_html($dp) . '</option>'; ?></select></div>
            <div class="omid-field"><label>بیمه</label><select name="insurance"><option value="">همه بیمه‌ها</option>
              <?php foreach (self::insurances() as $in) echo '<option ' . selected($ins, $in, false) . '>' . esc_html($in) . '</option>'; ?></select></div>
            <div style="grid-column:1 / -1"><button class="omid-btn" type="submit">فیلتر پزشکان</button></div>
          </form>
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px;margin-top:18px">
          <?php foreach ($list as $d) :
              $photo  = get_the_post_thumbnail_url($d->ID, 'medium');
              $sp     = self::doctor_specialty($d->ID);
              $dp     = (string) get_post_meta($d->ID, '_omid_dept_name', true);
              $sample = get_post_meta($d->ID, '_omid_sample', true) === 'yes'; ?>
            <article class="omid-panel-card" style="text-align:center;margin:0">
              <?php if ($photo) : ?><img src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr($d->post_title); ?>" loading="lazy" style="width:110px;height:110px;object-fit:cover;border-radius:50%"><?php endif; ?>
              <h3 style="margin:10px 0 4px"><a href="<?php echo esc_url(get_permalink($d)); ?>"><?php echo esc_html($d->post_title); ?></a><?php echo $sample ? ' <span class="omid-badge warn">نمونه</span>' : ''; ?></h3>
              <div style="color:#0b849e;font-weight:700;font-size:.9rem"><?php echo esc_html($sp); ?></div>
              <div style="color:#49627a;font-size:.86rem"><?php echo esc_html($dp); ?></div>
              <?php if ($d->post_excerpt) : ?><p style="font-size:.86rem;color:#49627a"><?php echo esc_html(wp_trim_words($d->post_excerpt, 18)); ?></p><?php endif; ?>
              <a class="omid-btn small" href="<?php echo esc_url(add_query_arg('doctor_id', $d->ID, home_url('/nobat/'))); ?>">رزرو نوبت</a>
            </article>
          <?php endforeach; ?>
          </div>
          <?php if (!$list) echo '<p class="omid-sub">پزشکی با این فیلترها پیدا نشد.</p>'; ?>
        </div>
        <?php return ob_get_clean();
    }

    public static function doctor_metabox() {
        add_meta_box('omid_doctor_fields', 'تخصص، بخش و برنامه پزشک', [__CLASS__, 'doctor_metabox_html'], 'omid_doctor', 'side', 'high');
    }

    public static function doctor_metabox_html($post) {
        wp_nonce_field('omid_doctor_meta', 'omid_doctor_nonce');
        $spec = self::doctor_specialty($post->ID);
        $dept = (string) get_post_meta($post->ID, '_omid_dept_name', true);
        echo '<p><label>تخصص</label><select name="omid_specialty" style="width:100%"><option value="">انتخاب تخصص</option>';
        foreach (self::specialties() as $sp) echo '<option ' . selected($spec, $sp, false) . '>' . esc_html($sp) . '</option>';
        echo '</select></p><p><label>بخش</label><select name="omid_department" style="width:100%"><option value="">انتخاب بخش</option>';
        foreach (self::departments() as $dp) echo '<option ' . selected($dept, $dp, false) . '>' . esc_html($dp) . '</option>';
        echo '</select></p>';
        echo '<p><label>برنامه کاری</label><input name="omid_schedule" style="width:100%" value="' . esc_attr((string) get_post_meta($post->ID, '_omid_schedule', true)) . '"></p>';
        echo '<p><label>موبایل پزشک</label><input name="omid_mobile" style="width:100%" value="' . esc_attr((string) get_post_meta($post->ID, '_omid_mobile', true)) . '"></p>';
        echo '<p><label>بیمه‌های طرف قرارداد (با ویرگول)</label><input name="omid_insurances" style="width:100%" value="' . esc_attr((string) get_post_meta($post->ID, '_omid_insurances', true)) . '"><br><small>' . esc_html(implode('، ', self::insurances())) . '</small></p>';
        echo '<p>عکس پروفایل از «تصویر شاخص» و درباره پزشک از متن اصلی همین صفحه است؛ انتخاب تخصص و بخش مستقیم در فهرست پزشکان، دسته‌بندی و رزرو دیده می‌شود.</p>';
    }

    public static function save_doctor_meta($post_id) {
        if (!isset($_POST['omid_doctor_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['omid_doctor_nonce'])), 'omid_doctor_meta')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        $spec = sanitize_text_field(wp_unslash($_POST['omid_specialty'] ?? ''));
        $dept = sanitize_text_field(wp_unslash($_POST['omid_department'] ?? ''));
        if ($spec && in_array($spec, self::specialties(), true)) {
            update_post_meta($post_id, '_omid_degree', $spec);
            wp_set_object_terms($post_id, $spec, 'omid_specialty', false);
        }
        if ($dept && in_array($dept, self::departments(), true)) {
            update_post_meta($post_id, '_omid_dept_name', $dept);
        }
        update_post_meta($post_id, '_omid_schedule', sanitize_text_field(wp_unslash($_POST['omid_schedule'] ?? '')));
        update_post_meta($post_id, '_omid_mobile', self::norm_mobile($_POST['omid_mobile'] ?? ''));
        if (isset($_POST['omid_insurances'])) {
            update_post_meta($post_id, '_omid_insurances', self::clean_insurances(sanitize_text_field(wp_unslash($_POST['omid_insurances']))));
        }
    }

    /* ---------- Admin settings ---------- */
    public static function admin_menu() {
        add_menu_page('سامانه کلینیک امید', 'کلینیک امید', 'manage_options', 'omid-clinic', [__CLASS__, 'settings_page'], 'dashicons-heart', 26);
    }

    public static function register_settings() {
        register_setting('omid_clinic', self::OPT, ['sanitize_callback' => [__CLASS__, 'sanitize_settings']]);
    }

    public static function settings_page() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $t      = self::tables();
        $s      = self::settings();
        $logs   = $wpdb->get_results("SELECT * FROM {$t['sms']} ORDER BY id DESC LIMIT 30");
        $fields = [
            'faraz_api_key'    => 'کلید API فراز اس‌ام‌اس',
            'faraz_line'       => 'شماره خط ارسال',
            'faraz_endpoint'   => 'آدرس API فراز',
            'pattern_otp'      => 'کد پترن پیامک ورود',
            'pattern_reminder' => 'کد پترن یادآوری نوبت',
            'pattern_confirm'  => 'کد پترن تأیید نوبت',
            'pattern_cancel'   => 'کد پترن لغو نوبت',
            'ga4_id'           => 'شناسه Google Analytics (GA4)',
        ];
        echo '<div class="wrap" dir="rtl"><h1>سامانه کلینیک امید (v' . esc_html(self::PLUGIN_VERSION) . ')</h1>'
            . '<p>تا وقتی کلید API و شماره خط فراز وارد نشده، پیامک واقعی ارسال نمی‌شود و کدها در لاگ زیر (حالت تست) دیده می‌شوند. '
            . 'تا وقتی شناسه GA4 وارد نشده، چیزی به گوگل ارسال نمی‌شود.</p>'
            . '<p>صفحه‌ها: <a href="' . esc_url(home_url('/nobat/')) . '">رزرو نوبت</a> | '
            . '<a href="' . esc_url(home_url('/patient-panel/')) . '">پروفایل بیمار</a> | '
            . '<a href="' . esc_url(home_url('/staff-panel/')) . '">پنل منشی و مسئول کلینیک</a> | '
            . '<a href="' . esc_url(home_url('/doctor-panel/')) . '">پنل پزشک</a> | '
            . '<a href="' . esc_url(home_url('/developer-panel/')) . '">پنل دولوپر</a></p>'
            . '<form method="post" action="options.php">';
        settings_fields('omid_clinic');
        echo '<table class="form-table">';
        foreach ($fields as $k => $label) {
            $type = $k === 'faraz_api_key' ? 'password' : 'text';
            echo '<tr><th>' . esc_html($label) . '</th><td><input type="' . $type . '" style="width:420px;max-width:100%" name="' . self::OPT . '[' . esc_attr($k) . ']" value="' . esc_attr($s[$k]) . '"></td></tr>';
        }
        echo '</table>';
        submit_button('ذخیره تنظیمات');
        echo '</form>';
        echo '<h2>لاگ پیامک (حالت تست و ارسال واقعی)</h2><table class="widefat"><tr><th>تاریخ شمسی</th><th>موبایل</th><th>نوع</th><th>متن</th><th>وضعیت</th></tr>';
        foreach ($logs as $l) {
            echo '<tr><td>' . esc_html(self::jdatetime($l->created_at)) . '</td><td>' . esc_html(self::fa($l->mobile)) . '</td><td>' . esc_html($l->type) . '</td><td>' . esc_html($l->message) . '</td><td>' . esc_html($l->status) . '</td></tr>';
        }
        echo '</table></div>';
    }
}
Omid_Clinic::init();
