<?php
/**
 * Plugin Name: سامانه کلینیک امید
 * Description: پروفایل بیمار، احراز هویت پیامکی فراز، رزرو شمسی، پنل منشی/مسئول کلینیک/پزشک، چت آنلاین، آمار بازدید و GA4
 * Version: 1.3.0
 */
if (!defined('ABSPATH')) exit;

class Omid_Clinic {
    const OPT = 'omid_clinic_settings';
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
        foreach (['send_otp','verify_book','patient_login','my_appointments','cancel_appt','reschedule_appt','staff_data','staff_action','add_doctor','doctor_data','chat_send','chat_poll','chat_inbox','chat_reply','doctors_by_dept','slots','update_doctor','delete_doctor','export_csv','chat_unread','first_available','submit_review','doctor_reviews','review_action','join_waitlist','waitlist_action','chat_action','dev_data','dev_action','restore_doctor'] as $a) {
            add_action('wp_ajax_omid_'.$a, [__CLASS__, 'ajax_'.$a]);
            add_action('wp_ajax_nopriv_omid_'.$a, [__CLASS__, 'ajax_'.$a]);
        }
        register_activation_hook(__FILE__, [__CLASS__, 'activate']);
    }
    public static function tables() {
        global $wpdb; $p = $wpdb->prefix.'omid_clinic_';
        return ['appt'=>$p.'appointments','otp'=>$p.'otp','chat'=>$p.'chat','views'=>$p.'pageviews','sms'=>$p.'sms_log','reviews'=>$p.'reviews','waitlist'=>$p.'waitlist','audit'=>$p.'audit_log'];
    }
    public static function activate() {
        global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php';
        $t = self::tables(); $c = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$t['appt']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, patient_id BIGINT DEFAULT 0, patient_name VARCHAR(120), mobile VARCHAR(15), doctor_id BIGINT, doctor_name VARCHAR(160), department VARCHAR(160), appt_date DATE, appt_time VARCHAR(5), status VARCHAR(20) DEFAULT 'pending', tracking VARCHAR(20), reminded TINYINT DEFAULT 0, created_at DATETIME, KEY doctor_id (doctor_id), KEY appt_date (appt_date), KEY mobile (mobile)) $c;");
        dbDelta("CREATE TABLE {$t['otp']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, mobile VARCHAR(15), code_hash VARCHAR(64), expires_at DATETIME, attempts INT DEFAULT 0, created_at DATETIME, KEY mobile (mobile)) $c;");
        dbDelta("CREATE TABLE {$t['chat']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, session_key VARCHAR(64), user_id BIGINT DEFAULT 0, name VARCHAR(120), mobile VARCHAR(15), message TEXT, sender VARCHAR(10) DEFAULT 'visitor', is_read TINYINT DEFAULT 0, created_at DATETIME, KEY session_key (session_key)) $c;");
        dbDelta("CREATE TABLE {$t['views']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, path VARCHAR(255), day DATE, views INT DEFAULT 0, UNIQUE KEY path_day (path,day)) $c;");
        dbDelta("CREATE TABLE {$t['sms']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, mobile VARCHAR(15), type VARCHAR(30), message TEXT, status VARCHAR(20), created_at DATETIME) $c;");
        dbDelta("CREATE TABLE {$t['reviews']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, doctor_id BIGINT, patient_id BIGINT DEFAULT 0, patient_name VARCHAR(120), mobile VARCHAR(15), rating TINYINT, review TEXT, status VARCHAR(20) DEFAULT 'pending', created_at DATETIME, KEY doctor_id (doctor_id), KEY status (status)) $c;");
        dbDelta("CREATE TABLE {$t['waitlist']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, patient_id BIGINT DEFAULT 0, patient_name VARCHAR(120), mobile VARCHAR(15), doctor_id BIGINT, doctor_name VARCHAR(160), department VARCHAR(160), appt_date DATE, appt_time VARCHAR(5), status VARCHAR(20) DEFAULT 'waiting', created_at DATETIME, KEY doctor_id (doctor_id), KEY status (status)) $c;");
        update_option('omid_clinic_schema','1.1');
        self::roles();
        if (!wp_next_scheduled('omid_clinic_reminders')) wp_schedule_event(time(), 'hourly', 'omid_clinic_reminders');
        if (!wp_next_scheduled('omid_clinic_backup')) wp_schedule_event(time(), 'daily', 'omid_clinic_backup');
        self::make_pages();
    }
    public static function ensure_schema() {
        if (get_option('omid_clinic_schema')==='1.3') return;
        global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php';
        $t=self::tables(); $c=$wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$t['reviews']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, doctor_id BIGINT, patient_id BIGINT DEFAULT 0, patient_name VARCHAR(120), mobile VARCHAR(15), rating TINYINT, review TEXT, status VARCHAR(20) DEFAULT 'pending', created_at DATETIME, KEY doctor_id (doctor_id), KEY status (status)) $c;");
        dbDelta("CREATE TABLE {$t['waitlist']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, patient_id BIGINT DEFAULT 0, patient_name VARCHAR(120), mobile VARCHAR(15), doctor_id BIGINT, doctor_name VARCHAR(160), department VARCHAR(160), appt_date DATE, appt_time VARCHAR(5), status VARCHAR(20) DEFAULT 'waiting', created_at DATETIME, KEY doctor_id (doctor_id), KEY status (status)) $c;");
        dbDelta("CREATE TABLE {$t['audit']} (id BIGINT AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT DEFAULT 0, actor_role VARCHAR(40) DEFAULT '', action VARCHAR(60), entity VARCHAR(40) DEFAULT '', entity_id BIGINT DEFAULT 0, details TEXT, ip_hash VARCHAR(64) DEFAULT '', created_at DATETIME, KEY action (action), KEY entity (entity,entity_id), KEY created_at (created_at)) $c;");
        $cols=$wpdb->get_col("SHOW COLUMNS FROM {$t['chat']}");
        foreach(['chat_status'=>"VARCHAR(20) DEFAULT 'open'",'assigned_role'=>"VARCHAR(30) DEFAULT 'reception'",'priority'=>"VARCHAR(10) DEFAULT 'normal'",'assigned_user'=>'BIGINT DEFAULT 0','ip_hash'=>"VARCHAR(64) DEFAULT ''"] as $col=>$def)
            if(!in_array($col,$cols,true)) $wpdb->query("ALTER TABLE {$t['chat']} ADD COLUMN $col $def");
        // 1.3: national id separates family members sharing one mobile; ip_hash feeds OTP anti-pumping limits.
        foreach([['appt','national_id',"VARCHAR(10) DEFAULT ''"],['waitlist','national_id',"VARCHAR(10) DEFAULT ''"],['otp','ip_hash',"VARCHAR(64) DEFAULT ''"]] as [$tk,$col,$def]){
            $cc=$wpdb->get_col("SHOW COLUMNS FROM {$t[$tk]}");
            if(!in_array($col,$cc,true)) $wpdb->query("ALTER TABLE {$t[$tk]} ADD COLUMN $col $def");
        }
        // 1.3: atomic slot guarantee at DB level — one active appointment per doctor/date/time.
        // Cancelled/done rows map to NULL, so they never block rebooking. Skipped (not forced)
        // if legacy duplicate active rows exist, so migration cannot break existing data.
        $acols=$wpdb->get_col("SHOW COLUMNS FROM {$t['appt']}");
        if(!in_array('slot_key',$acols,true)){
            $dup=(int)$wpdb->get_var("SELECT COUNT(*) FROM (SELECT 1 FROM {$t['appt']} WHERE status IN ('pending','confirmed') GROUP BY doctor_id,appt_date,appt_time HAVING COUNT(*)>1) d");
            if($dup===0) $wpdb->query("ALTER TABLE {$t['appt']} ADD COLUMN slot_key VARCHAR(80) GENERATED ALWAYS AS (CASE WHEN status IN ('pending','confirmed') THEN CONCAT(doctor_id,'|',appt_date,'|',appt_time) ELSE NULL END) STORED, ADD UNIQUE KEY uniq_active_slot (slot_key)");
        }
        update_option('omid_clinic_schema','1.3');
        self::make_pages();
    }
    public static function client_ip_hash() {
        $ip=sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']??''));
        return $ip ? hash('sha256',$ip) : '';
    }
    public static function mask_mobile($m) {
        $m=(string)$m; return strlen($m)>=7 ? substr($m,0,4).'***'.substr($m,-3) : '***';
    }
    /* Audit trail for sensitive actions (cancellations, CSV export, doctor archive...).
       Stores actor + role + hashed IP; mobiles are masked, never raw secrets. */
    public static function audit($action,$entity='',$entity_id=0,$details=[]) {
        global $wpdb; $t=self::tables();
        if(isset($details['mobile'])) $details['mobile']=self::mask_mobile($details['mobile']);
        $wpdb->insert($t['audit'],['actor_id'=>get_current_user_id(),'actor_role'=>self::role_of()?:'guest',
            'action'=>$action,'entity'=>$entity,'entity_id'=>(int)$entity_id,
            'details'=>wp_json_encode($details,JSON_UNESCAPED_UNICODE),'ip_hash'=>self::client_ip_hash(),
            'created_at'=>current_time('mysql')]);
    }
    /* Iranian national code: 10 digits with checksum; '' when empty, false when invalid. */
    public static function norm_national_id($v) {
        $v=preg_replace('/\D/','',strtr((string)$v,['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']));
        if($v==='') return '';
        if(!preg_match('/^\d{10}$/',$v) || preg_match('/^(\d)\1{9}$/',$v)) return false;
        $sum=0; for($i=0;$i<9;$i++) $sum+=(int)$v[$i]*(10-$i);
        $r=$sum%11; $check=$r<2?$r:11-$r;
        return $check===(int)$v[9] ? $v : false;
    }
    public static function insurances() { return ['تأمین اجتماعی','بیمه سلامت','نیروهای مسلح','بیمه تکمیلی','آزاد']; }
    public static function doctor_insurances($id) {
        $v=array_filter(array_map('trim',explode(',',(string)get_post_meta($id,'_omid_insurances',true))));
        return array_values(array_intersect($v,self::insurances()));
    }
    public static function clean_insurances($v) {
        if (is_array($v)) $v=implode(',',$v);
        $v=array_filter(array_map('trim',explode(',',(string)$v)));
        return implode(',',array_values(array_intersect($v,self::insurances())));
    }
    public static function first_available($doctor_id,$days=30) {
        global $wpdb; $t=self::tables();
        $off=array_filter(array_map('trim',explode(',',(string)get_post_meta($doctor_id,'_omid_off_dates',true))));
        $booked=[];
        $rows=$wpdb->get_results($wpdb->prepare("SELECT appt_date,appt_time FROM {$t['appt']} WHERE doctor_id=%d AND appt_date>=%s AND appt_date<=%s AND status IN ('pending','confirmed')",$doctor_id,date('Y-m-d'),date('Y-m-d',strtotime("+$days day"))));
        foreach($rows as $r)$booked[$r->appt_date.' '.$r->appt_time]=1;
        for($i=0;$i<=$days;$i++){ $d=date('Y-m-d',strtotime("+$i day"));
            if(in_array($d,$off,true)) continue;
            foreach(self::slot_times() as $time){
                if($i===0 && $time<=date('H:i')) continue;
                if(empty($booked[$d.' '.$time])) return ['date'=>$d,'time'=>$time,'jdate'=>self::jdate($d,true),'jtime'=>self::fa($time)];
            } }
        return null;
    }
    public static function doctor_rating($doctor_id) {
        global $wpdb; $t=self::tables();
        $r=$wpdb->get_row($wpdb->prepare("SELECT COUNT(*) c,AVG(rating) a FROM {$t['reviews']} WHERE doctor_id=%d AND status='approved'",$doctor_id));
        return ['count'=>(int)$r->c,'average'=>$r->c?round((float)$r->a,1):0];
    }
    public static function roles() {
        add_role('omid_patient', 'بیمار امید', ['read'=>true]);
        add_role('omid_doctor', 'پزشک امید', ['read'=>true]);
        add_role('omid_secretary', 'منشی کلینیک امید', ['read'=>true]);
        add_role('omid_clinic_manager', 'سرپرست کلینیک امید', ['read'=>true]);
        add_role('omid_reception', 'پذیرش بیمارستان امید', ['read'=>true]);
    }
    public static function make_pages() {
        $pages = [
            'nobat' => ['رزرو نوبت آنلاین', '[omid_booking]'],
            'patient-panel' => ['پروفایل بیمار', '[omid_patient_panel]'],
            'staff-panel' => ['پنل منشی و مسئول کلینیک', '[omid_staff_panel]'],
            'doctor-panel' => ['پنل پزشک', '[omid_doctor_panel]'],
            'developer-panel' => ['پنل مدیریت دولوپر', '[omid_developer_panel]'],
        ];
        foreach ($pages as $slug => $p) {
            if (!get_page_by_path($slug)) wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>$slug,'post_title'=>$p[0],'post_content'=>$p[1]]);
        }
    }
    public static function settings() {
        return wp_parse_args(get_option(self::OPT, []), [
            'faraz_api_key'=>'','faraz_line'=>'','faraz_endpoint'=>'https://api.iranpayamak.com/ws/v1/sms/pattern/normal/send',
            'pattern_otp'=>'','pattern_reminder'=>'','pattern_confirm'=>'','pattern_cancel'=>'','ga4_id'=>'',
        ]);
    }
    /* ---------- Jalali ---------- */
    public static function fa($s) { return strtr((string)$s, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']); }
    public static function jalali($gy,$gm,$gd) {
        $g_d_m=[0,31,59,90,120,151,181,212,243,273,304,334];
        $gy2 = $gm>2 ? $gy+1 : $gy;
        $days = 355666 + (365*$gy) + intval(($gy2+3)/4) - intval(($gy2+99)/100) + intval(($gy2+399)/400) + $gd + $g_d_m[$gm-1];
        $jy = -1595 + (33*intval($days/12053)); $days %= 12053;
        $jy += 4*intval($days/1461); $days %= 1461;
        if ($days>365) { $jy += intval(($days-1)/365); $days = ($days-1)%365; }
        $jm = $days<186 ? 1+intval($days/31) : 7+intval(($days-186)/30);
        $jd = 1 + ($days<186 ? $days%31 : ($days-186)%30);
        return [$jy,$jm,$jd];
    }
    public static function jdate($date, $with_day=false) {
        if (!$date) return '';
        $ts = is_numeric($date) ? $date : strtotime($date);
        [$jy,$jm,$jd] = self::jalali((int)date('Y',$ts),(int)date('n',$ts),(int)date('j',$ts));
        $months=['','فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
        $days=['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه','شنبه'];
        $out = self::fa($jd).' '.$months[$jm].' '.self::fa($jy);
        return $with_day ? $days[(int)date('w',$ts)].' '.$out : $out;
    }
    /* ---------- SMS (Faraz) ---------- */
    public static function sms($mobile, $type, $message, $vars=[]) {
        global $wpdb; $t=self::tables(); $s=self::settings();
        $pattern = $s['pattern_'.$type] ?? '';
        $status = 'test';
        if (!empty($s['faraz_api_key']) && !empty($s['faraz_line'])) {
            $body = $pattern
                ? ['code'=>$pattern,'sender'=>$s['faraz_line'],'recipient'=>$mobile,'variable'=>$vars]
                : ['sender'=>$s['faraz_line'],'recipient'=>$mobile,'message'=>$message];
            $res = wp_remote_post($s['faraz_endpoint'], [
                'timeout'=>15,
                'headers'=>['Content-Type'=>'application/json','Api-Key'=>$s['faraz_api_key']],
                'body'=>wp_json_encode($body),
            ]);
            $status = (!is_wp_error($res) && wp_remote_retrieve_response_code($res) < 300) ? 'sent' : 'failed';
        }
        $wpdb->insert($t['sms'], ['mobile'=>$mobile,'type'=>$type,'message'=>$message,'status'=>$status,'created_at'=>current_time('mysql')]);
        return $status;
    }
    public static function norm_mobile($m) {
        $m = preg_replace('/\D/','', strtr((string)$m, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']));
        if (strpos($m,'98')===0 && strlen($m)===12) $m='0'.substr($m,2);
        return preg_match('/^09\d{9}$/',$m) ? $m : '';
    }
    public static function make_otp($mobile) {
        global $wpdb; $t=self::tables(); $ip=self::client_ip_hash();
        // Per-mobile limits (existing): 3 codes / 10 min, at least 1 min apart.
        $recent=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['otp']} WHERE mobile=%s AND created_at>=DATE_SUB(NOW(),INTERVAL 10 MINUTE)",$mobile));
        if ($recent>=3) return false;
        $last=$wpdb->get_var($wpdb->prepare("SELECT created_at FROM {$t['otp']} WHERE mobile=%s ORDER BY id DESC LIMIT 1",$mobile));
        if ($last && strtotime($last)>time()-60) return false;
        // Anti SMS-pumping caps (apply in test mode too, so they are proven before Faraz goes live):
        // one mobile max 10 codes/day; one IP max 30 codes/hour, 100/day, and codes to at most
        // 10 distinct mobiles/hour (pumping = many victim numbers from one source).
        $mobile_day=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['otp']} WHERE mobile=%s AND created_at>=DATE_SUB(NOW(),INTERVAL 1 DAY)",$mobile));
        if ($mobile_day>=10) return false;
        if ($ip) {
            $ip_hour=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['otp']} WHERE ip_hash=%s AND created_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)",$ip));
            $ip_day=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['otp']} WHERE ip_hash=%s AND created_at>=DATE_SUB(NOW(),INTERVAL 1 DAY)",$ip));
            $ip_mobiles=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT mobile) FROM {$t['otp']} WHERE ip_hash=%s AND created_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)",$ip));
            $known=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['otp']} WHERE ip_hash=%s AND mobile=%s AND created_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)",$ip,$mobile));
            if ($ip_hour>=30 || $ip_day>=100 || ($ip_mobiles>=10 && !$known)) return false;
        }
        $code = (string)random_int(100000,999999);
        $wpdb->insert($t['otp'], ['mobile'=>$mobile,'code_hash'=>hash('sha256',$mobile.$code),'ip_hash'=>$ip,
            'expires_at'=>date('Y-m-d H:i:s', time()+300),'created_at'=>current_time('mysql')]);
        self::sms($mobile,'otp',"کد ورود شما به سایت بیمارستان امید: $code",['code'=>$code]);
        return $code;
    }
    public static function check_otp($mobile,$code) {
        global $wpdb; $t=self::tables();
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['otp']} WHERE mobile=%s ORDER BY id DESC LIMIT 1",$mobile));
        $bad=(int)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(attempts),0) FROM {$t['otp']} WHERE mobile=%s AND created_at>=DATE_SUB(NOW(),INTERVAL 30 MINUTE)",$mobile));
        if ($bad>=10) return false;
        if (!$row || strtotime($row->expires_at) < time() || $row->attempts >= 5) return false;
        if (!hash_equals($row->code_hash, hash('sha256',$mobile.trim((string)$code)))) {
            $wpdb->update($t['otp'],['attempts'=>$row->attempts+1],['id'=>$row->id]); return false;
        }
        $wpdb->delete($t['otp'],['id'=>$row->id]); return true;
    }
    public static function user_by_mobile($mobile) {
        $users = get_users(['meta_key'=>'omid_mobile','meta_value'=>$mobile,'number'=>1]);
        return $users ? $users[0] : null;
    }
    public static function user_by_national_id($nid) {
        if (!$nid) return null;
        $users=get_users(['meta_key'=>'omid_national_id','meta_value'=>$nid,'number'=>1]);
        return $users ? $users[0] : null;
    }
    /* One mobile may serve a whole family: when a national id is given it, not the
       mobile, decides which patient profile this is. Without it, legacy mobile
       behaviour is unchanged so existing patients are not broken. */
    public static function ensure_patient($mobile,$name='',$national_id='') {
        if ($national_id) {
            $u=self::user_by_national_id($national_id);
            if ($u) { if ($name && !$u->display_name) wp_update_user(['ID'=>$u->ID,'display_name'=>$name]); return $u; }
            $by_mobile=self::user_by_mobile($mobile);
            if ($by_mobile && !get_user_meta($by_mobile->ID,'omid_national_id',true)) {
                update_user_meta($by_mobile->ID,'omid_national_id',$national_id);
                if ($name && !$by_mobile->display_name) wp_update_user(['ID'=>$by_mobile->ID,'display_name'=>$name]);
                return $by_mobile;
            }
            $login='p_'.$mobile.'_'.substr($national_id,-4);
            $id=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(24),
                'display_name'=>$name ?: 'بیمار','role'=>'omid_patient']);
            if (is_wp_error($id)) return null;
            update_user_meta($id,'omid_mobile',$mobile);
            update_user_meta($id,'omid_national_id',$national_id);
            return get_user_by('id',$id);
        }
        $u = self::user_by_mobile($mobile);
        if ($u) { if ($name && !$u->display_name) wp_update_user(['ID'=>$u->ID,'display_name'=>$name]); return $u; }
        $id = wp_insert_user(['user_login'=>'p_'.$mobile,'user_pass'=>wp_generate_password(24),
            'display_name'=>$name ?: 'بیمار','role'=>'omid_patient']);
        if (is_wp_error($id)) return null;
        update_user_meta($id,'omid_mobile',$mobile);
        return get_user_by('id',$id);
    }
    public static function role_of($u=null) {
        $u = $u ?: wp_get_current_user();
        if (!$u || !$u->ID) return '';
        foreach(['administrator','omid_clinic_manager','omid_secretary','omid_reception','omid_doctor','omid_patient'] as $r)
            if (in_array($r,$u->roles,true)) return $r;
        return '';
    }
    public static function can($action,$u=null) {
        $role=self::role_of($u);
        $map=[
          'view_appointments'=>['administrator','omid_clinic_manager','omid_secretary','omid_reception'],
          'manage_appointments'=>['administrator','omid_clinic_manager','omid_secretary'],
          'chat'=>['administrator','omid_clinic_manager','omid_secretary','omid_reception'],
          'chat_refer'=>['administrator','omid_clinic_manager','omid_secretary','omid_reception'],
          'add_doctor'=>['administrator','omid_clinic_manager','omid_secretary'],
          'edit_doctor'=>['administrator','omid_clinic_manager'],
          'delete_doctor'=>['administrator','omid_clinic_manager'],
          'reviews'=>['administrator','omid_clinic_manager','omid_secretary'],
          'waitlist'=>['administrator','omid_clinic_manager','omid_secretary'],
          'export'=>['administrator','omid_clinic_manager'],
          'stats'=>['administrator','omid_clinic_manager','omid_secretary'],
          'developer'=>['administrator'],
        ];
        return isset($map[$action]) && in_array($role,$map[$action],true);
    }
    public static function is_staff($u=null) { return self::can('view_appointments',$u); }
    public static function is_manager($u=null) { return in_array(self::role_of($u),['administrator','omid_clinic_manager'],true); }
    public static function departments() {
        global $wpdb;
        $post_objs = get_posts(['post_type'=>'omid_department','posts_per_page'=>-1,'orderby'=>'title','order'=>'ASC']);
        $posts = wp_list_pluck($post_objs ?: [], 'post_title');
        if ($posts) return array_values(array_unique($posts));
        $names = $wpdb->get_col("SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key='_omid_dept_name' AND meta_value<>'' ORDER BY meta_value");
        return $names ?: [];
    }
    public static function specialties() {
        $terms = get_terms(['taxonomy'=>'omid_specialty','hide_empty'=>false,'orderby'=>'name']);
        if (is_wp_error($terms)) return [];
        return array_map(function($t){ return $t->name; }, $terms);
    }
    public static function doctor_specialty($id) {
        $terms = wp_get_post_terms($id, 'omid_specialty', ['fields'=>'names']);
        if ($terms && !is_wp_error($terms)) return $terms[0];
        return get_post_meta($id, '_omid_degree', true);
    }
    public static function doctors($dept='', $specialty='', $insurance='') {
        $args=['post_type'=>'omid_doctor','posts_per_page'=>-1,'orderby'=>'title','order'=>'ASC','post_status'=>'publish'];
        $meta=[];
        if ($dept) $meta[]=['key'=>'_omid_dept_name','value'=>$dept];
        if ($specialty) $meta[]=['key'=>'_omid_degree','value'=>$specialty];
        if ($meta) $args['meta_query']=$meta;
        $list = get_posts($args);
        if ($specialty) {
            $by_term = get_posts(['post_type'=>'omid_doctor','posts_per_page'=>-1,'post_status'=>'publish',
                'tax_query'=>[['taxonomy'=>'omid_specialty','field'=>'name','terms'=>$specialty]]]);
            $ids=[]; foreach($list as $d)$ids[$d->ID]=$d; foreach($by_term as $d)$ids[$d->ID]=$d;
            if ($dept) foreach($ids as $id=>$d) if (get_post_meta($id,'_omid_dept_name',true)!==$dept) unset($ids[$id]);
            $list=array_values($ids);
            usort($list,function($a,$b){return strcmp($a->post_title,$b->post_title);});
        }
        if ($insurance) $list=array_values(array_filter($list,function($d) use($insurance){return in_array($insurance,self::doctor_insurances($d->ID),true);}));
        return $list;
    }
    public static function doctor_photos() {
        $imgs=get_posts(['post_type'=>'attachment','posts_per_page'=>60,'post_mime_type'=>'image','orderby'=>'title','order'=>'ASC',
            'meta_query'=>[['key'=>'_wp_attached_file','value'=>'doctors','compare'=>'LIKE']]]);
        $out=[]; foreach($imgs as $i)$out[]=['id'=>$i->ID,'url'=>wp_get_attachment_image_url($i->ID,'thumbnail'),'title'=>$i->post_title];
        return $out;
    }
    /* ---------- AJAX helpers ---------- */
    public static function guard() { check_ajax_referer('omid_clinic','nonce'); }
    public static function ok($data=[]) { wp_send_json_success($data); }
    public static function err($msg) { wp_send_json_error(['message'=>$msg],400); }
    public static function ajax_send_otp() {
        self::guard(); $mobile=self::norm_mobile($_POST['mobile']??'');
        if (!$mobile) self::err('شماره موبایل درست نیست.');
        if (self::make_otp($mobile)===false) self::err('ارسال کد محدود شده؛ یک دقیقه صبر کنید و دوباره تلاش کنید.');
        $s=self::settings();
        self::ok(['message'=> empty($s['faraz_api_key']) ? 'حالت تست: کد در لاگ پیشخوان توسعه ثبت شد.' : 'کد پیامکی ارسال شد.']);
    }
    public static function ajax_doctors_by_dept() {
        self::guard(); $dept=sanitize_text_field($_POST['department']??'');
        $spec=sanitize_text_field($_POST['specialty']??'');
        $ins=sanitize_text_field($_POST['insurance']??'');
        if ($ins && !in_array($ins,self::insurances(),true)) self::err('بیمه معتبر نیست.');
        $out=[]; foreach (self::doctors($dept,$spec,$ins) as $d) $out[]=['id'=>$d->ID,'name'=>$d->post_title,'degree'=>self::doctor_specialty($d->ID),'department'=>get_post_meta($d->ID,'_omid_dept_name',true),'schedule'=>get_post_meta($d->ID,'_omid_schedule',true),'photo'=>get_the_post_thumbnail_url($d->ID,'thumbnail')?:'','insurances'=>self::doctor_insurances($d->ID),'rating'=>self::doctor_rating($d->ID),'first_available'=>self::first_available($d->ID)];
        self::ok(['doctors'=>$out,'insurances'=>self::insurances()]);
    }
    public static function slot_times() { return ['09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00','18:00']; }
    public static function ajax_slots() {
        self::guard(); global $wpdb; $t=self::tables();
        $doctor=(int)($_POST['doctor_id']??0); $date=sanitize_text_field($_POST['date']??'');
        if (!$doctor || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) self::err('پزشک و روز لازم است.');
        $off=array_filter(array_map('trim',explode(',',(string)get_post_meta($doctor,'_omid_off_dates',true))));
        if (in_array($date,$off,true) || $date<date('Y-m-d')) { $out=[]; foreach(self::slot_times() as $time)$out[]=['time'=>$time,'label'=>self::fa($time),'free'=>false]; self::ok(['slots'=>$out,'off'=>true]); }
        $booked=$wpdb->get_col($wpdb->prepare("SELECT appt_time FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND status IN ('pending','confirmed')",$doctor,$date));
        $out=[]; foreach (self::slot_times() as $time) $out[]=['time'=>$time,'label'=>self::fa($time),'free'=>!in_array($time,$booked)];
        self::ok(['slots'=>$out]);
    }
    public static function ajax_verify_book() {
        self::guard(); global $wpdb; $t=self::tables();
        $mobile=self::norm_mobile($_POST['mobile']??''); $name=sanitize_text_field($_POST['name']??'');
        $national_id=self::norm_national_id($_POST['national_id']??'');
        if ($national_id===false) self::err('کد ملی درست نیست.');
        $doctor_id=(int)($_POST['doctor_id']??0); $date=sanitize_text_field($_POST['date']??''); $time=sanitize_text_field($_POST['time']??'');
        if (!$mobile || !$name || !$doctor_id || !$date || !$time) self::err('همه فیلدها لازم است.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) || $date<date('Y-m-d') || !in_array($time,self::slot_times(),true)) self::err('روز یا ساعت معتبر نیست.');
        $doc_post=get_post($doctor_id);
        if (!$doc_post || $doc_post->post_type!=='omid_doctor' || $doc_post->post_status!=='publish') self::err('پزشک پیدا نشد.');
        $off=array_filter(array_map('trim',explode(',',(string)get_post_meta($doctor_id,'_omid_off_dates',true))));
        if (in_array($date,$off,true)) self::err('پزشک در این روز تعطیل است.');
        $logged = is_user_logged_in() && get_user_meta(get_current_user_id(),'omid_mobile',true)===$mobile;
        if (!$logged && !self::check_otp($mobile, $_POST['code']??'')) self::err('کد پیامکی درست نیست یا منقضی شده.');
        $lock='omid_slot_'.$doctor_id.'_'.$date.'_'.$time;
        // Atomic slot lock: the named lock serialises bookers, and the unique
        // slot_key index (schema 1.3) is the DB-level backstop if a lock times out.
        if ((int)$wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s,5)",$lock))!==1)
            self::err('سامانه شلوغ است؛ چند لحظه دیگر دوباره تلاش کنید.');
        $taken=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('pending','confirmed')",$doctor_id,$date,$time));
        if ($taken) { $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)",$lock)); self::err('این ساعت تازه پر شد؛ ساعت دیگری انتخاب کنید.'); }
        $patient=self::ensure_patient($mobile,$name,$national_id);
        $doctor=get_post($doctor_id);
        do { $tracking='OMD-'.strtoupper(wp_generate_password(8,false)); } while ($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE tracking=%s",$tracking)));
        $ins=$wpdb->insert($t['appt'],['patient_id'=>$patient?$patient->ID:0,'patient_name'=>$name,'mobile'=>$mobile,'national_id'=>$national_id,
            'doctor_id'=>$doctor_id,'doctor_name'=>$doctor?$doctor->post_title:'','department'=>get_post_meta($doctor_id,'_omid_dept_name',true),
            'appt_date'=>$date,'appt_time'=>$time,'status'=>'pending','tracking'=>$tracking,'created_at'=>current_time('mysql')]);
        $appt_id=(int)$wpdb->insert_id;
        $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)",$lock));
        if (!$ins) self::err('این ساعت تازه پر شد؛ ساعت دیگری انتخاب کنید.');
        self::audit('appointment_booked','appointment',$appt_id,['mobile'=>$mobile,'doctor_id'=>$doctor_id,'date'=>$date,'time'=>$time,'tracking'=>$tracking]);
        if ($patient) { wp_set_current_user($patient->ID); wp_set_auth_cookie($patient->ID,true); }
        $when=self::jdate($date,true).' ساعت '.self::fa($time);
        self::sms($mobile,'confirm',"نوبت شما در بیمارستان امید ثبت شد. پزشک: ".($doctor?$doctor->post_title:'')." — $when — کد رهگیری: $tracking",
            ['doctor'=>$doctor?$doctor->post_title:'','date'=>$when,'tracking'=>$tracking]);
        self::ok(['tracking'=>$tracking,'when'=>$when,'message'=>'نوبت ثبت شد.']);
    }
    public static function ajax_patient_login() {
        self::guard(); $mobile=self::norm_mobile($_POST['mobile']??'');
        $national_id=self::norm_national_id($_POST['national_id']??'');
        if ($national_id===false) self::err('کد ملی درست نیست.');
        if (!$mobile || !self::check_otp($mobile,$_POST['code']??'')) self::err('کد پیامکی درست نیست یا منقضی شده.');
        $u=$national_id ? self::ensure_patient($mobile, sanitize_text_field($_POST['name']??''), $national_id) : self::user_by_mobile($mobile);
        if (!$u) $u=self::ensure_patient($mobile, sanitize_text_field($_POST['name']??''));
        wp_set_current_user($u->ID); wp_set_auth_cookie($u->ID,true);
        self::ok(['name'=>$u->display_name,'roles'=>$u->roles]);
    }
    public static function appt_rows($where,$args=[]) {
        global $wpdb; $t=self::tables();
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM {$t['appt']} WHERE $where ORDER BY appt_date DESC, appt_time DESC LIMIT 200",...$args));
        $labels=['pending'=>'در انتظار تأیید','confirmed'=>'تأیید شده','cancelled'=>'لغو شده','done'=>'ویزیت انجام شد'];
        foreach ($rows as $r) { $r->jdate=self::jdate($r->appt_date,true); $r->jtime=self::fa($r->appt_time); $r->status_label=$labels[$r->status]??$r->status; }
        return $rows;
    }
    public static function ajax_my_appointments() {
        self::guard();
        if (!is_user_logged_in()) self::err('وارد نشده‌اید.');
        $uid=get_current_user_id();
        $mobile=get_user_meta($uid,'omid_mobile',true);
        if (isset($_POST['name'])) wp_update_user(['ID'=>$uid,'display_name'=>sanitize_text_field($_POST['name'])]);
        if (isset($_POST['national_id']) && $_POST['national_id']!=='') {
            $nid=self::norm_national_id($_POST['national_id']);
            if ($nid===false) self::err('کد ملی درست نیست.');
            $other=self::user_by_national_id($nid);
            if ($other && (int)$other->ID!==$uid) self::err('این کد ملی روی پروفایل دیگری ثبت است.');
            update_user_meta($uid,'omid_national_id',$nid);
        }
        $nid=get_user_meta($uid,'omid_national_id',true);
        // With a national id on the profile, only that person's appointments show —
        // relatives sharing the mobile no longer see each other's visits.
        $rows=$nid ? self::appt_rows('(patient_id=%d OR (mobile=%s AND national_id=%s))',[$uid,$mobile,$nid])
                   : self::appt_rows('mobile=%s',[$mobile]);
        self::ok(['appointments'=>$rows,
            'profile'=>['name'=>wp_get_current_user()->display_name,'mobile'=>self::fa($mobile),
                        'national_id'=>$nid?self::fa($nid):'']]);
    }
    public static function own_appt($id) {
        global $wpdb; $t=self::tables();
        $r=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['appt']} WHERE id=%d",$id));
        if (!$r) return null;
        if (self::is_staff()) return $r;
        $mobile=get_user_meta(get_current_user_id(),'omid_mobile',true);
        return ($mobile && $r->mobile===$mobile) ? $r : null;
    }
    public static function ajax_cancel_appt() {
        self::guard(); global $wpdb; $t=self::tables();
        $r=self::own_appt((int)($_POST['id']??0)); if (!$r) self::err('نوبت پیدا نشد.');
        if (in_array($r->status,['cancelled','done'],true)) self::err('این نوبت قابل لغو نیست.');
        $wpdb->update($t['appt'],['status'=>'cancelled'],['id'=>$r->id]);
        self::audit('appointment_cancelled','appointment',$r->id,['mobile'=>$r->mobile,'doctor_id'=>(int)$r->doctor_id,'date'=>$r->appt_date,'time'=>$r->appt_time,'tracking'=>$r->tracking,'from_status'=>$r->status,'by'=>'patient_or_staff']);
        self::notify_waitlist($r->doctor_id,$r->appt_date,$r->appt_time);
        self::sms($r->mobile,'cancel',"نوبت شما در بیمارستان امید لغو شد. کد رهگیری: {$r->tracking}",['tracking'=>$r->tracking]);
        self::ok(['message'=>'نوبت لغو شد.']);
    }
    public static function ajax_reschedule_appt() {
        self::guard(); global $wpdb; $t=self::tables();
        $r=self::own_appt((int)($_POST['id']??0)); if (!$r) self::err('نوبت پیدا نشد.');
        if (in_array($r->status,['cancelled','done'],true)) self::err('این نوبت قابل جابه‌جایی نیست.');
        $date=sanitize_text_field($_POST['date']??''); $time=sanitize_text_field($_POST['time']??'');
        if (!$date||!$time||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||$date<date('Y-m-d')||!in_array($time,self::slot_times(),true)) self::err('روز و ساعت تازه معتبر لازم است.');
        $lock='omid_slot_'.$r->doctor_id.'_'.$date.'_'.$time;
        if ((int)$wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s,5)",$lock))!==1)
            self::err('سامانه شلوغ است؛ چند لحظه دیگر دوباره تلاش کنید.');
        $taken=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('pending','confirmed') AND id<>%d",$r->doctor_id,$date,$time,$r->id));
        if ($taken) { $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)",$lock)); self::err('این ساعت پر است.'); }
        $upd=$wpdb->update($t['appt'],['appt_date'=>$date,'appt_time'=>$time,'status'=>'pending','reminded'=>0],['id'=>$r->id]);
        $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)",$lock));
        if ($upd===false) self::err('این ساعت تازه پر شد؛ ساعت دیگری انتخاب کنید.');
        self::audit('appointment_rescheduled','appointment',$r->id,['mobile'=>$r->mobile,'from'=>$r->appt_date.' '.$r->appt_time,'to'=>$date.' '.$time,'tracking'=>$r->tracking]);
        $when=self::jdate($date,true).' ساعت '.self::fa($time);
        self::sms($r->mobile,'confirm',"نوبت شما در بیمارستان امید جابه‌جا شد: $when — کد رهگیری: {$r->tracking}",['date'=>$when,'tracking'=>$r->tracking]);
        self::ok(['message'=>'نوبت جابه‌جا شد: '.$when]);
    }
    public static function stats($doctor_id=0) {
        global $wpdb; $t=self::tables(); $w=$doctor_id?"WHERE doctor_id=$doctor_id":'';
        $today=date('Y-m-d');
        $q=function($sql) use($wpdb){ return (int)$wpdb->get_var($sql); };
        return [
            'patients'=>$q("SELECT COUNT(DISTINCT mobile) FROM {$t['appt']} $w"),
            'total'=>$q("SELECT COUNT(*) FROM {$t['appt']} $w"),
            'done'=>$q("SELECT COUNT(*) FROM {$t['appt']} $w ".($w?'AND':'WHERE')." status='done'"),
            'cancelled'=>$q("SELECT COUNT(*) FROM {$t['appt']} $w ".($w?'AND':'WHERE')." status='cancelled'"),
            'today'=>$q("SELECT COUNT(*) FROM {$t['appt']} $w ".($w?'AND':'WHERE')." appt_date='$today' AND status IN ('pending','confirmed')"),
            'upcoming'=>$q("SELECT COUNT(*) FROM {$t['appt']} $w ".($w?'AND':'WHERE')." appt_date>='$today' AND status IN ('pending','confirmed')"),
        ];
    }
    public static function ajax_staff_data() {
        self::guard(); if (!self::is_staff()) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $by_doctor=$wpdb->get_results("SELECT doctor_name,COUNT(*) total,SUM(status='done') done,SUM(status='cancelled') cancelled FROM {$t['appt']} GROUP BY doctor_name ORDER BY total DESC LIMIT 20");
        $by_dept=$wpdb->get_results("SELECT department,COUNT(*) total FROM {$t['appt']} GROUP BY department ORDER BY total DESC LIMIT 20");
        $views=$wpdb->get_results("SELECT path,SUM(views) total FROM {$t['views']} GROUP BY path ORDER BY total DESC LIMIT 15");
        $today_views=(int)$wpdb->get_var($wpdb->prepare("SELECT SUM(views) FROM {$t['views']} WHERE day=%s",date('Y-m-d')));
        $patients=get_users(['role'=>'omid_patient','number'=>100]);
        $plist=[]; foreach($patients as $p)$plist[]=['name'=>$p->display_name,'mobile'=>self::fa(get_user_meta($p->ID,'omid_mobile',true))];
        self::ok(['role'=>self::role_of(),'caps'=>['manage_appointments'=>self::can('manage_appointments'),'add_doctor'=>self::can('add_doctor'),'export'=>self::can('export'),'developer'=>self::can('developer')],'appointments'=>self::appt_rows('1=1'),'stats'=>self::stats(),'by_doctor'=>$by_doctor,'by_dept'=>$by_dept,
            'by_specialty'=>$wpdb->get_results("SELECT COALESCE(NULLIF(pm.meta_value,''),'نامشخص') specialty,COUNT(*) total FROM {$t['appt']} a LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id=a.doctor_id AND pm.meta_key='_omid_degree' GROUP BY specialty ORDER BY total DESC LIMIT 20"),'unread_chat'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND is_read=0"),'views'=>$views,'today_views'=>$today_views,'patients'=>$plist,'insurances'=>self::insurances(),
            'archived_doctors'=>self::can('delete_doctor')?array_map(function($d){return ['id'=>$d->ID,'name'=>$d->post_title,'archived_at'=>get_post_meta($d->ID,'_omid_archived_at',true)];},get_posts(['post_type'=>'omid_doctor','post_status'=>'draft','posts_per_page'=>-1,'meta_query'=>[['key'=>'_omid_archived_at','compare'=>'EXISTS']]])):[],
            'reviews_pending'=>$wpdb->get_results("SELECT * FROM {$t['reviews']} WHERE status='pending' ORDER BY id DESC LIMIT 100"),
            'waitlist'=>$wpdb->get_results("SELECT * FROM {$t['waitlist']} WHERE status IN ('waiting','notified') ORDER BY id ASC LIMIT 100"),'departments'=>self::departments(),'specialties'=>self::specialties(),'photos'=>self::doctor_photos()]);
    }
    public static function ajax_staff_action() {
        self::guard(); if (!self::can('manage_appointments')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $id=(int)($_POST['id']??0); $action=sanitize_text_field($_POST['do']??'');
        $r=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['appt']} WHERE id=%d",$id)); if(!$r)self::err('نوبت پیدا نشد.');
        $map=['confirm'=>'confirmed','cancel'=>'cancelled','done'=>'done'];
        if (!isset($map[$action])) self::err('عملیات نامعتبر.');
        if (in_array($r->status,['cancelled','done'],true)) self::err('این نوبت بسته شده و قابل تغییر نیست.');
        $wpdb->update($t['appt'],['status'=>$map[$action]],['id'=>$id]);
        self::audit('appointment_'.$action,'appointment',$id,['mobile'=>$r->mobile,'doctor_id'=>(int)$r->doctor_id,'date'=>$r->appt_date,'time'=>$r->appt_time,'tracking'=>$r->tracking,'from_status'=>$r->status,'to_status'=>$map[$action]]);
        if ($action==='cancel') self::notify_waitlist($r->doctor_id,$r->appt_date,$r->appt_time);
        if ($action==='confirm') self::sms($r->mobile,'confirm',"نوبت شما در بیمارستان امید تأیید شد: ".self::jdate($r->appt_date,true)." ساعت ".self::fa($r->appt_time)." — کد رهگیری: {$r->tracking}",['tracking'=>$r->tracking]);
        if ($action==='cancel') self::sms($r->mobile,'cancel',"نوبت شما در بیمارستان امید لغو شد. کد رهگیری: {$r->tracking}",['tracking'=>$r->tracking]);
        self::ok(['message'=>'انجام شد.']);
    }
    public static function ajax_add_doctor() {
        self::guard(); if (!self::can('add_doctor')) self::err('دسترسی ندارید.');
        $name=sanitize_text_field($_POST['name']??'');
        $degree=sanitize_text_field($_POST['specialty']??($_POST['degree']??''));
        $dept=sanitize_text_field($_POST['department']??''); $mobile=self::norm_mobile($_POST['mobile']??'');
        $schedule=sanitize_text_field($_POST['schedule']??'');
        $about=sanitize_textarea_field($_POST['about']??'');
        $photo_id=(int)($_POST['photo_id']??0);
        if (!$name||!$dept||!$degree||!$mobile) self::err('نام، تخصص، بخش و موبایل پزشک لازم است.');
        if (!in_array($degree,self::specialties(),true)) self::err('تخصص را از فهرست انتخاب کنید.');
        if (!in_array($dept,self::departments(),true)) self::err('بخش را از فهرست انتخاب کنید.');
        $post_id=wp_insert_post(['post_type'=>'omid_doctor','post_status'=>'publish','post_title'=>$name,'post_content'=>$about,'post_excerpt'=>wp_trim_words($about,25)]);
        update_post_meta($post_id,'_omid_degree',$degree); update_post_meta($post_id,'_omid_dept_name',$dept);
        update_post_meta($post_id,'_omid_schedule',$schedule); update_post_meta($post_id,'_omid_accepting','yes');
        update_post_meta($post_id,'_omid_mobile',$mobile);
        update_post_meta($post_id,'_omid_insurances',self::clean_insurances($_POST['insurances']??''));
        wp_set_object_terms($post_id,$degree,'omid_specialty',false);
        if ($photo_id && get_post_type($photo_id)==='attachment') set_post_thumbnail($post_id,$photo_id);
        $u=self::user_by_mobile($mobile);
        if (!$u) {
            $uid=wp_insert_user(['user_login'=>'d_'.$mobile,'user_pass'=>wp_generate_password(24),'display_name'=>$name,'role'=>'omid_doctor']);
            if (!is_wp_error($uid)) { update_user_meta($uid,'omid_mobile',$mobile); update_user_meta($uid,'omid_doctor_post_id',$post_id); }
        } else { $u->add_role('omid_doctor'); update_user_meta($u->ID,'omid_doctor_post_id',$post_id); }
        self::ok(['message'=>'پزشک اضافه شد و با موبایل و کد پیامکی می‌تواند وارد شود.','doctor_id'=>$post_id]);
    }
    public static function ajax_doctor_data() {
        self::guard();
        if (!is_user_logged_in()) self::err('وارد نشده‌اید.');
        $post_id=(int)get_user_meta(get_current_user_id(),'omid_doctor_post_id',true);
        if (!$post_id && !current_user_can('administrator')) self::err('حساب پزشک پیدا نشد.');
        self::ok(['stats'=>self::stats($post_id),'appointments'=>$post_id?self::appt_rows('doctor_id=%d',[$post_id]):[],
            'name'=>wp_get_current_user()->display_name]);
    }
    public static function notify_waitlist($doctor_id,$date,$time) {
        global $wpdb; $t=self::tables();
        $w=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['waitlist']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status='waiting' ORDER BY id ASC LIMIT 1",$doctor_id,$date,$time));
        if (!$w) return null;
        $when=self::jdate($date,true).' ساعت '.self::fa($time);
        self::sms($w->mobile,'confirm',"ساعت نوبت بیمارستان امید خالی شد: {$w->doctor_name} — $when — برای رزرو اقدام کنید.",['doctor'=>$w->doctor_name,'date'=>$when]);
        $wpdb->update($t['waitlist'],['status'=>'notified'],['id'=>$w->id]);
        return $w;
    }
    public static function ajax_first_available() {
        self::guard();
        $doctor=(int)($_POST['doctor_id']??0); $dept=sanitize_text_field($_POST['department']??'');
        if ($doctor) {
            $doc=get_post($doctor);
            if (!$doc||$doc->post_type!=='omid_doctor'||$doc->post_status!=='publish') self::err('پزشک پیدا نشد.');
            self::ok(['doctor_id'=>$doctor,'doctor_name'=>$doc->post_title,'first_available'=>self::first_available($doctor)]);
        }
        if (!$dept) self::err('پزشک یا بخش لازم است.');
        $best=null;
        foreach (self::doctors($dept) as $d) { $f=self::first_available($d->ID); if(!$f)continue;
            $key=$f['date'].' '.$f['time'];
            if (!$best||$key<$best['key']) $best=['key'=>$key,'doctor_id'=>$d->ID,'doctor_name'=>$d->post_title,'first_available'=>$f]; }
        if ($best) unset($best['key']);
        self::ok(['department'=>$dept,'best'=>$best]);
    }
    public static function ajax_submit_review() {
        self::guard(); global $wpdb; $t=self::tables();
        if (!is_user_logged_in()) self::err('برای نظر دادن وارد پروفایل بیمار شوید.');
        $doctor=(int)($_POST['doctor_id']??0); $rating=(int)($_POST['rating']??0);
        $text=sanitize_textarea_field($_POST['review']??'');
        $doc=get_post($doctor);
        if (!$doc||$doc->post_type!=='omid_doctor'||$rating<1||$rating>5||mb_strlen($text)<3||mb_strlen($text)>1000) self::err('پزشک، امتیاز ۱ تا ۵ و متن نظر لازم است.');
        $mobile=get_user_meta(get_current_user_id(),'omid_mobile',true);
        $wpdb->insert($t['reviews'],['doctor_id'=>$doctor,'patient_id'=>get_current_user_id(),
            'patient_name'=>wp_get_current_user()->display_name,'mobile'=>$mobile,'rating'=>$rating,'review'=>$text,
            'status'=>'pending','created_at'=>current_time('mysql')]);
        self::ok(['message'=>'نظر شما ثبت شد و پس از تأیید منشی نمایش داده می‌شود.','review_id'=>$wpdb->insert_id]);
    }
    public static function ajax_doctor_reviews() {
        self::guard(); global $wpdb; $t=self::tables();
        $doctor=(int)($_POST['doctor_id']??0); if (!$doctor) self::err('پزشک لازم است.');
        $rows=$wpdb->get_results($wpdb->prepare("SELECT patient_name,rating,review,created_at FROM {$t['reviews']} WHERE doctor_id=%d AND status='approved' ORDER BY id DESC LIMIT 50",$doctor));
        foreach($rows as $r)$r->jdate=self::jdate($r->created_at);
        self::ok(['rating'=>self::doctor_rating($doctor),'reviews'=>$rows]);
    }
    public static function ajax_review_action() {
        self::guard(); if (!self::can('reviews')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $id=(int)($_POST['id']??0); $do=sanitize_text_field($_POST['do']??'');
        $map=['approve'=>'approved','reject'=>'rejected'];
        if (!isset($map[$do])||!$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['reviews']} WHERE id=%d",$id))) self::err('نظر یا عملیات معتبر نیست.');
        $wpdb->update($t['reviews'],['status'=>$map[$do]],['id'=>$id]);
        self::ok(['message'=>'انجام شد.']);
    }
    public static function ajax_join_waitlist() {
        self::guard(); global $wpdb; $t=self::tables();
        $mobile=self::norm_mobile($_POST['mobile']??''); $name=sanitize_text_field($_POST['name']??'');
        $national_id=self::norm_national_id($_POST['national_id']??'');
        if ($national_id===false) self::err('کد ملی درست نیست.');
        $doctor=(int)($_POST['doctor_id']??0); $date=sanitize_text_field($_POST['date']??''); $time=sanitize_text_field($_POST['time']??'');
        if (!$mobile||!$name||!$doctor||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||$date<date('Y-m-d')||!in_array($time,self::slot_times(),true)) self::err('همه فیلدها با روز و ساعت معتبر لازم است.');
        $doc=get_post($doctor);
        if (!$doc||$doc->post_type!=='omid_doctor'||$doc->post_status!=='publish') self::err('پزشک پیدا نشد.');
        $logged=is_user_logged_in()&&get_user_meta(get_current_user_id(),'omid_mobile',true)===$mobile;
        if (!$logged&&!self::check_otp($mobile,$_POST['code']??'')) self::err('کد پیامکی درست نیست یا منقضی شده.');
        $taken=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['appt']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('pending','confirmed')",$doctor,$date,$time));
        if (!$taken) self::err('این ساعت خالی است؛ مستقیم رزرو کنید.');
        $dup=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['waitlist']} WHERE mobile=%s AND doctor_id=%d AND appt_date=%s AND appt_time=%s AND status IN ('waiting','notified')",$mobile,$doctor,$date,$time));
        if ($dup) self::err('قبلاً در لیست انتظار این ساعت هستید.');
        $patient=self::ensure_patient($mobile,$name,$national_id);
        $wpdb->insert($t['waitlist'],['patient_id'=>$patient?$patient->ID:0,'patient_name'=>$name,'mobile'=>$mobile,'national_id'=>$national_id,
            'doctor_id'=>$doctor,'doctor_name'=>$doc->post_title,'department'=>get_post_meta($doctor,'_omid_dept_name',true),
            'appt_date'=>$date,'appt_time'=>$time,'status'=>'waiting','created_at'=>current_time('mysql')]);
        $pos=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['waitlist']} WHERE doctor_id=%d AND appt_date=%s AND appt_time=%s AND status='waiting'",$doctor,$date,$time));
        self::ok(['message'=>'در لیست انتظار ثبت شدید؛ اگر ساعت خالی شود پیامک می‌آید.','position'=>$pos,'waitlist_id'=>$wpdb->insert_id]);
    }
    public static function ajax_waitlist_action() {
        self::guard(); if (!self::can('waitlist')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $id=(int)($_POST['id']??0); $do=sanitize_text_field($_POST['do']??'');
        $w=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['waitlist']} WHERE id=%d",$id));
        if (!$w||!in_array($do,['notify','remove'],true)) self::err('مورد یا عملیات معتبر نیست.');
        if ($do==='remove') $wpdb->update($t['waitlist'],['status'=>'removed'],['id'=>$id]);
        else { $when=self::jdate($w->appt_date,true).' ساعت '.self::fa($w->appt_time);
            self::sms($w->mobile,'confirm',"درباره نوبت بیمارستان امید با پذیرش تماس بگیرید: {$w->doctor_name} — $when",['doctor'=>$w->doctor_name,'date'=>$when]);
            $wpdb->update($t['waitlist'],['status'=>'notified'],['id'=>$id]); }
        self::ok(['message'=>'انجام شد.']);
    }
    /* ---------- Chat ---------- */
    public static function ajax_chat_send() {
        self::guard(); global $wpdb; $t=self::tables();
        $key=sanitize_text_field($_POST['session_key']??''); $msg=sanitize_textarea_field($_POST['message']??'');
        if (!$key||!$msg||mb_strlen($msg)>1000) self::err('پیام خالی یا خیلی بلند است.');
        $ip=self::client_ip_hash();
        $burst=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND created_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE) AND (session_key=%s OR (ip_hash<>'' AND ip_hash=%s))",$key,$ip));
        if ($burst>=20) self::err('پیام‌ها خیلی سریع ارسال می‌شوند؛ کمی صبر کنید.');
        $wpdb->insert($t['chat'],['session_key'=>$key,'user_id'=>get_current_user_id(),'ip_hash'=>$ip,
            'name'=>sanitize_text_field($_POST['name']??''),'mobile'=>self::norm_mobile($_POST['mobile']??''),
            'message'=>$msg,'sender'=>'visitor','created_at'=>current_time('mysql')]);
        self::ok(['message'=>'پیام شما ثبت شد؛ پذیرش پاسخ می‌دهد.']);
    }
    public static function ajax_chat_poll() {
        self::guard(); global $wpdb; $t=self::tables();
        $key=sanitize_text_field($_POST['session_key']??'');
        $rows=$wpdb->get_results($wpdb->prepare("SELECT sender,message,created_at FROM {$t['chat']} WHERE session_key=%s ORDER BY id ASC LIMIT 100",$key));
        foreach($rows as $r)$r->jtime=self::jdate($r->created_at).' '.self::fa(date('H:i',strtotime($r->created_at)));
        self::ok(['messages'=>$rows]);
    }
    public static function ajax_chat_inbox() {
        self::guard(); if (!self::can('chat')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $rows=$wpdb->get_results("SELECT * FROM {$t['chat']} ORDER BY id DESC LIMIT 200");
        foreach($rows as $r)$r->jtime=self::jdate($r->created_at).' '.self::fa(date('H:i',strtotime($r->created_at)));
        self::ok(['messages'=>$rows]);
    }
    public static function ajax_chat_reply() {
        self::guard(); if (!self::can('chat')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $key=sanitize_text_field($_POST['session_key']??''); $msg=sanitize_textarea_field($_POST['message']??'');
        if (!$key||!$msg) self::err('پیام خالی است.');
        $wpdb->insert($t['chat'],['session_key'=>$key,'user_id'=>get_current_user_id(),'name'=>'پذیرش بیمارستان امید',
            'message'=>$msg,'sender'=>'staff','is_read'=>1,'created_at'=>current_time('mysql')]);
        $wpdb->update($t['chat'],['is_read'=>1],['session_key'=>$key,'sender'=>'visitor']);
        self::ok(['message'=>'پاسخ ارسال شد.']);
    }

    public static function ajax_chat_action() {
        self::guard(); if (!self::can('chat')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $key=sanitize_text_field($_POST['session_key']??''); $do=sanitize_text_field($_POST['do']??'');
        if (!$key) self::err('گفتگو لازم است.');
        $exists=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t['chat']} WHERE session_key=%s",$key));
        if (!$exists) self::err('گفتگو پیدا نشد.');
        if ($do==='read') {
            $wpdb->update($t['chat'],['is_read'=>1],['session_key'=>$key,'sender'=>'visitor']);
        } elseif ($do==='close' || $do==='open') {
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET chat_status=%s WHERE session_key=%s",$do==='close'?'closed':'open',$key));
            if ($do==='close') $wpdb->update($t['chat'],['is_read'=>1],['session_key'=>$key,'sender'=>'visitor']);
        } elseif ($do==='refer') {
            $to=sanitize_text_field($_POST['to']??'');
            if (!in_array($to,['reception','secretary','clinic_manager','doctor'],true)) self::err('مقصد ارجاع معتبر نیست.');
            $labels=['reception'=>'پذیرش','secretary'=>'منشی کلینیک','clinic_manager'=>'سرپرست کلینیک','doctor'=>'پزشک'];
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET assigned_role=%s,chat_status='open' WHERE session_key=%s",$to,$key));
            $wpdb->insert($t['chat'],['session_key'=>$key,'user_id'=>get_current_user_id(),'name'=>'پذیرش بیمارستان امید',
                'message'=>'گفتگوی شما به '.$labels[$to].' ارجاع شد.','sender'=>'staff','is_read'=>1,
                'chat_status'=>'open','assigned_role'=>$to,'created_at'=>current_time('mysql')]);
        } elseif ($do==='priority') {
            $pr=sanitize_text_field($_POST['priority']??'normal');
            if (!in_array($pr,['normal','high','urgent'],true)) self::err('اولویت معتبر نیست.');
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET priority=%s WHERE session_key=%s",$pr,$key));
        } elseif ($do==='assign_me') {
            $wpdb->query($wpdb->prepare("UPDATE {$t['chat']} SET assigned_user=%d WHERE session_key=%s",get_current_user_id(),$key));
        } else self::err('عملیات نامعتبر.');
        self::ok(['message'=>'انجام شد.']);
    }
    public static function mask($v) { $v=(string)$v; if($v==='')return 'تنظیم نشده'; return mb_substr($v,0,3).'***'.mb_substr($v,-2); }
    public static function dev_status() {
        global $wpdb,$wp_version; $t=self::tables(); $s=self::settings();
        $tables=[]; foreach($t as $name=>$table){
            $exists=(bool)$wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s",$table));
            $tables[$name]=['table'=>$table,'exists'=>$exists,'rows'=>$exists?(int)$wpdb->get_var("SELECT COUNT(*) FROM $table"):0];
        }
        $backups=[]; $dir=WP_CONTENT_DIR.'/omid-backups';
        foreach(glob($dir.'/clinic-*.sql')?:[] as $f)$backups[]=['file'=>basename($f),'size'=>filesize($f),'modified'=>self::jdate(filemtime($f)).' '.self::fa(date('H:i',filemtime($f)))];
        rsort($backups);
        return [
          'plugin_version'=>'1.3.0','schema'=>get_option('omid_clinic_schema'),'wordpress'=>$wp_version,'php'=>PHP_VERSION,
          'site_url'=>home_url('/'),'db_ok'=>(bool)$wpdb->get_var("SELECT 1"),'tables'=>$tables,
          'doctors'=>(int)wp_count_posts('omid_doctor')->publish,'departments'=>count(self::departments()),'specialties'=>count(self::specialties()),
          'sms_mode'=>empty($s['faraz_api_key'])?'test':'live-configured','faraz_key_masked'=>self::mask($s['faraz_api_key']),
          'faraz_line_masked'=>self::mask($s['faraz_line']),'ga4'=>empty($s['ga4_id'])?'تنظیم نشده — چیزی به گوگل نمی‌رود':self::mask($s['ga4_id']),
          'patterns'=>['otp'=>!empty($s['pattern_otp']),'reminder'=>!empty($s['pattern_reminder']),'confirm'=>!empty($s['pattern_confirm']),'cancel'=>!empty($s['pattern_cancel'])],
          'cron'=>['reminders'=>wp_next_scheduled('omid_clinic_reminders')?self::jdate(wp_next_scheduled('omid_clinic_reminders')):'—',
                    'backup'=>wp_next_scheduled('omid_clinic_backup')?self::jdate(wp_next_scheduled('omid_clinic_backup')):'—'],
          'backups'=>$backups,'unread_chat'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND is_read=0"),
        ];
    }
    public static function ajax_dev_data() {
        self::guard(); if (!self::can('developer')) self::err('فقط مدیر سایت به پنل دولوپر دسترسی دارد.');
        global $wpdb; $t=self::tables();
        $logs=$wpdb->get_results("SELECT id,mobile,type,message,status,created_at FROM {$t['sms']} ORDER BY id DESC LIMIT 50");
        foreach($logs as $l){$l->jdate=self::jdate($l->created_at).' '.self::fa(date('H:i',strtotime($l->created_at)));}
        $audit=$wpdb->get_results("SELECT id,actor_id,actor_role,action,entity,entity_id,details,created_at FROM {$t['audit']} ORDER BY id DESC LIMIT 50");
        foreach($audit as $a){$a->jdate=self::jdate($a->created_at).' '.self::fa(date('H:i',strtotime($a->created_at)));}
        self::ok(['status'=>self::dev_status(),'sms_logs'=>$logs,'audit_logs'=>$audit]);
    }
    public static function ajax_dev_action() {
        self::guard(); if (!self::can('developer')) self::err('فقط مدیر سایت به پنل دولوپر دسترسی دارد.');
        $do=sanitize_text_field($_POST['do']??'');
        if ($do==='backup_now') { self::auto_backup(); self::ok(['message'=>'پشتیبان جدول‌های کلینیک ساخته شد.','status'=>self::dev_status()]); }
        if ($do==='health') { self::ok(['message'=>'سلامت بررسی شد.','status'=>self::dev_status()]); }
        self::err('عملیات نامعتبر.');
    }
    public static function ajax_update_doctor() {
        self::guard(); if (!self::can('edit_doctor')) self::err('دسترسی ندارید.');
        $id=(int)($_POST['doctor_id']??0); $post=get_post($id);
        if (!$post||$post->post_type!=='omid_doctor') self::err('پزشک پیدا نشد.');
        $name=sanitize_text_field($_POST['name']??$post->post_title);
        $degree=sanitize_text_field($_POST['specialty']??''); $dept=sanitize_text_field($_POST['department']??'');
        if ($degree && !in_array($degree,self::specialties(),true)) self::err('تخصص را از فهرست انتخاب کنید.');
        if ($dept && !in_array($dept,self::departments(),true)) self::err('بخش را از فهرست انتخاب کنید.');
        wp_update_post(['ID'=>$id,'post_title'=>$name,'post_content'=>sanitize_textarea_field($_POST['about']??$post->post_content)]);
        if ($degree){update_post_meta($id,'_omid_degree',$degree);wp_set_object_terms($id,$degree,'omid_specialty',false);}
        if ($dept)update_post_meta($id,'_omid_dept_name',$dept);
        if (isset($_POST['schedule']))update_post_meta($id,'_omid_schedule',sanitize_text_field($_POST['schedule']));
        if (isset($_POST['off_dates']))update_post_meta($id,'_omid_off_dates',sanitize_text_field($_POST['off_dates']));
        if (isset($_POST['insurances']))update_post_meta($id,'_omid_insurances',self::clean_insurances($_POST['insurances']));
        $photo_id=(int)($_POST['photo_id']??0);
        if ($photo_id && get_post_type($photo_id)==='attachment') set_post_thumbnail($id,$photo_id);
        self::ok(['message'=>'پزشک به‌روز شد.']);
    }
    /* Soft archive, never hard delete: the doctor leaves every public list
       (draft status) but the record, history and appointments stay intact and
       a manager can restore the doctor at any time. */
    public static function ajax_delete_doctor() {
        self::guard(); if (!self::can('delete_doctor')) self::err('دسترسی ندارید.');
        $id=(int)($_POST['doctor_id']??0); $post=get_post($id);
        if (!$post||$post->post_type!=='omid_doctor') self::err('پزشک پیدا نشد.');
        if (get_post_meta($id,'_omid_archived_at',true)) self::err('این پزشک قبلاً آرشیو شده است.');
        update_post_meta($id,'_omid_archived_at',current_time('mysql'));
        update_post_meta($id,'_omid_archived_by',get_current_user_id());
        update_post_meta($id,'_omid_status_before_archive',$post->post_status);
        wp_update_post(['ID'=>$id,'post_status'=>'draft']);
        self::audit('doctor_archived','doctor',$id,['name'=>$post->post_title,'from_status'=>$post->post_status]);
        self::ok(['message'=>'پزشک آرشیو شد؛ از فهرست عمومی رفت ولی سابقه‌اش می‌ماند و قابل برگشت است.','archived'=>true]);
    }
    public static function ajax_restore_doctor() {
        self::guard(); if (!self::can('delete_doctor')) self::err('دسترسی ندارید.');
        $id=(int)($_POST['doctor_id']??0); $post=get_post($id);
        if (!$post||$post->post_type!=='omid_doctor') self::err('پزشک پیدا نشد.');
        if (!get_post_meta($id,'_omid_archived_at',true)) self::err('این پزشک آرشیو نشده است.');
        $back=get_post_meta($id,'_omid_status_before_archive',true)?:'publish';
        if (!in_array($back,['publish','draft','pending','private'],true)) $back='publish';
        wp_update_post(['ID'=>$id,'post_status'=>$back]);
        delete_post_meta($id,'_omid_archived_at'); delete_post_meta($id,'_omid_archived_by');
        delete_post_meta($id,'_omid_status_before_archive');
        self::audit('doctor_restored','doctor',$id,['name'=>$post->post_title,'to_status'=>$back]);
        self::ok(['message'=>'پزشک از آرشیو برگشت.','restored'=>true]);
    }
    public static function ajax_chat_unread() {
        self::guard(); if (!self::can('chat')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        self::ok(['unread'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM {$t['chat']} WHERE sender='visitor' AND is_read=0")]);
    }
    public static function ajax_export_csv() {
        self::guard(); if (!self::can('export')) self::err('دسترسی ندارید.');
        global $wpdb; $t=self::tables();
        $type=sanitize_text_field($_POST['type']??'appointments');
        if ($type==='patients') {
            $rows=$wpdb->get_results("SELECT patient_name,mobile,COUNT(*) total,SUM(status='done') done,SUM(status='cancelled') cancelled FROM {$t['appt']} GROUP BY patient_name,mobile ORDER BY total DESC",ARRAY_A);
            $head=['نام بیمار','موبایل','کل نوبت','انجام‌شده','کنسل‌شده'];
        } else {
            $rows=$wpdb->get_results("SELECT patient_name,mobile,doctor_name,department,appt_date,appt_time,status,tracking FROM {$t['appt']} ORDER BY appt_date DESC",ARRAY_A);
            foreach($rows as &$r)$r['appt_date']=self::jdate($r['appt_date'],true);
            $head=['نام بیمار','موبایل','پزشک','بخش','تاریخ شمسی','ساعت','وضعیت','کد رهگیری'];
        }
        self::audit('csv_export','export',0,['type'=>$type,'rows'=>count($rows)]);
        $csv="\xEF\xBB\xBF".implode(',',$head)."\n";
        foreach($rows as $r){$cells=[];foreach($r as $v)$cells[]='"'.str_replace('"','""',(string)$v).'"';$csv.=implode(',',$cells)."\n";}
        self::ok(['csv'=>$csv,'filename'=>'omid-'.$type.'-'.date('Y-m-d').'.csv']);
    }
    public static function auto_backup() {
        global $wpdb; $t=self::tables();
        $dir=WP_CONTENT_DIR.'/omid-backups'; if(!is_dir($dir))wp_mkdir_p($dir);
        if(!file_exists($dir.'/index.html'))file_put_contents($dir.'/index.html','');
        if(!file_exists($dir.'/.htaccess'))file_put_contents($dir.'/.htaccess',"Deny from all\n");
        $out="-- Omid clinic backup ".current_time('mysql')."\n";
        foreach($t as $table){
            $rows=$wpdb->get_results("SELECT * FROM $table",ARRAY_A);
            foreach($rows as $r){$vals=[];foreach($r as $v)$vals[]=$v===null?'NULL':"'".str_replace(["\\","'"],["\\\\","\\'"],$v)."'";
                $out.="INSERT INTO $table (`".implode('`,`',array_keys($r))."`) VALUES (".implode(',',$vals).");\n";}
        }
        file_put_contents($dir.'/clinic-'.date('Y-m-d').'.sql',$out);
        $files=glob($dir.'/clinic-*.sql'); sort($files);
        while(count($files)>7){unlink(array_shift($files));}
    }
    public static function send_reminders() {
        global $wpdb; $t=self::tables(); $tomorrow=date('Y-m-d',strtotime('+1 day'));
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM {$t['appt']} WHERE appt_date=%s AND status IN ('pending','confirmed') AND reminded=0",$tomorrow));
        foreach($rows as $r){
            $when=self::jdate($r->appt_date,true).' ساعت '.self::fa($r->appt_time);
            self::sms($r->mobile,'reminder',"یادآوری نوبت بیمارستان امید: {$r->doctor_name} — $when — کد رهگیری: {$r->tracking}",
                ['doctor'=>$r->doctor_name,'date'=>$when,'tracking'=>$r->tracking]);
            $wpdb->update($t['appt'],['reminded'=>1],['id'=>$r->id]);
        }
    }
    public static function track_view() {
        if (is_admin() || wp_doing_ajax() || is_feed()) return;
        global $wpdb; $t=self::tables();
        $path=substr(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']??'/')),0,255);
        $wpdb->query($wpdb->prepare("INSERT INTO {$t['views']} (path,day,views) VALUES (%s,%s,1) ON DUPLICATE KEY UPDATE views=views+1",$path,date('Y-m-d')));
    }
    public static function ga4() {
        $id=self::settings()['ga4_id']; if (!$id) return;
        echo '<script async src="https://www.googletagmanager.com/gtag/js?id='.esc_attr($id).'"></script>'
            .'<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","'.esc_js($id).'");</script>';
    }
    /* ---------- UI ---------- */
    public static function assets() {
        wp_register_style('omid-clinic', false); wp_enqueue_style('omid-clinic');
        wp_add_inline_style('omid-clinic', '
        .omid-box{max-width:860px;margin:20px auto;padding:22px;background:rgba(255,255,255,.92);border:1px solid #dbeafe;border-radius:18px;box-shadow:0 10px 30px rgba(18,104,179,.12);direction:rtl;font-family:inherit}
        .omid-box h2{color:#1268b3;margin-top:0}.omid-box label{display:block;margin:12px 0 5px;font-weight:700}
        .omid-box input,.omid-box select,.omid-box textarea{width:100%;padding:11px;border:1px solid #bfdbfe;border-radius:10px;box-sizing:border-box}
        .omid-btn{background:linear-gradient(135deg,#1e82d8,#1268b3);color:#fff;border:0;padding:12px 22px;border-radius:12px;cursor:pointer;font-weight:700;margin-top:14px}
        .omid-btn.alt{background:#f7961c}.omid-btn.small{padding:6px 12px;margin:2px;font-size:.85em}
        .omid-msg{margin-top:12px;padding:10px;border-radius:10px;background:#eff6ff}
        .omid-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin:14px 0}
        .omid-card{background:#eff6ff;border-radius:14px;padding:14px;text-align:center}.omid-card b{font-size:1.6em;color:#1268b3;display:block}
        .omid-table{width:100%;border-collapse:collapse;font-size:.92em}.omid-table td,.omid-table th{border-bottom:1px solid #e5e7eb;padding:8px;text-align:right}
        .omid-slot{display:inline-block;margin:4px;padding:9px 14px;border:1px solid #93c5fd;border-radius:10px;cursor:pointer;background:#fff}
        .omid-slot.sel{background:#1268b3;color:#fff}.omid-slot.off{opacity:.35;cursor:not-allowed;text-decoration:line-through}
        #omid-chat-btn{position:fixed;bottom:18px;left:18px;z-index:9999;background:linear-gradient(135deg,#f7961c,#ef8713);color:#fff;border:0;border-radius:999px;padding:13px 20px;font-weight:800;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,.25)}
        #omid-chat-panel{position:fixed;bottom:78px;left:18px;z-index:9999;width:min(340px,92vw);background:#fff;border-radius:18px;box-shadow:0 16px 40px rgba(0,0,0,.28);direction:rtl;overflow:hidden;display:none}
        #omid-chat-head{background:#1268b3;color:#fff;padding:13px 16px;font-weight:800}
        #omid-chat-msgs{height:260px;overflow:auto;padding:12px;background:#f8fafc}
        .omid-chat-m{margin:6px 0;padding:8px 11px;border-radius:12px;max-width:85%;clear:both}
        .omid-chat-m.visitor{background:#dbeafe;float:right}.omid-chat-m.staff{background:#ffedd5;float:left}
        #omid-chat-form{padding:10px;border-top:1px solid #e5e7eb}#omid-chat-form input,#omid-chat-form textarea{width:100%;margin:4px 0;padding:9px;border:1px solid #d1d5db;border-radius:9px;box-sizing:border-box}
        @media(max-width:640px){.omid-box{padding:14px;margin:10px}.omid-table{font-size:.82em}}
        ');
        wp_register_script('omid-clinic', false); wp_enqueue_script('omid-clinic');
        wp_localize_script('omid-clinic','OmidClinic',['ajax'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('omid_clinic')]);
        wp_add_inline_script('omid-clinic', self::js());
    }
    public static function js() { return <<<'JS'
window.OmidClinic=window.OmidClinic||{};
OmidClinic.post=function(action,data){data=data||{};data.action='omid_'+action;data.nonce=OmidClinic.nonce;
 return fetch(OmidClinic.ajax,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)})
 .then(r=>r.json()).then(j=>{if(!j.success)throw new Error((j.data&&j.data.message)||'خطا');return j.data;});};
OmidClinic.fa=function(s){return String(s).replace(/[0-9]/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);};
OmidClinic.esc=function(s){var d=document.createElement('div');d.textContent=String(s==null?'':s);return d.innerHTML;};
document.addEventListener('DOMContentLoaded',function(){
 var btn=document.getElementById('omid-chat-btn'),panel=document.getElementById('omid-chat-panel');
 if(!btn)return;
 var key=localStorage.getItem('omid_chat_key'); if(!key){key='c'+Date.now()+Math.random().toString(36).slice(2);localStorage.setItem('omid_chat_key',key);}
 var timer=null;
 function poll(){if(panel.style.display!=='block'||document.hidden)return;
   OmidClinic.post('chat_poll',{session_key:key}).then(function(d){
   var box=document.getElementById('omid-chat-msgs');box.innerHTML='';
   d.messages.forEach(function(m){var div=document.createElement('div');div.className='omid-chat-m '+m.sender;div.textContent=m.message;box.appendChild(div);});
   box.scrollTop=box.scrollHeight;}).catch(function(){});}
 function startPolling(){stopPolling();poll();timer=setInterval(poll,8000);}
 function stopPolling(){if(timer){clearInterval(timer);timer=null;}}
 btn.onclick=function(){var open=panel.style.display!=='block';
   panel.style.display=open?'block':'none';
   if(open)startPolling();else stopPolling();};
 document.addEventListener('visibilitychange',function(){
   if(document.hidden)stopPolling();
   else if(panel.style.display==='block')startPolling();});
 document.getElementById('omid-chat-send').onclick=function(){
   var msg=document.getElementById('omid-chat-text').value.trim();if(!msg)return;
   OmidClinic.post('chat_send',{session_key:key,message:msg,name:document.getElementById('omid-chat-name').value,mobile:document.getElementById('omid-chat-mobile').value})
   .then(function(){document.getElementById('omid-chat-text').value='';poll();});};
});
JS; }
    public static function chat_widget() {
        echo '<button id="omid-chat-btn" type="button">💬 چت با پذیرش</button>'
        .'<div id="omid-chat-panel"><div id="omid-chat-head">چت آنلاین بیمارستان امید</div>'
        .'<div id="omid-chat-msgs"></div><div id="omid-chat-form">'
        .'<input id="omid-chat-name" placeholder="نام شما"><input id="omid-chat-mobile" placeholder="شماره موبایل" inputmode="tel">'
        .'<textarea id="omid-chat-text" rows="2" placeholder="پیام شما..."></textarea>'
        .'<button class="omid-btn" id="omid-chat-send" type="button" style="width:100%">ارسال پیام</button></div></div>';
    }
    public static function shortcodes() {
        add_shortcode('omid_booking',[__CLASS__,'sc_booking']);
        add_shortcode('omid_patient_panel',[__CLASS__,'sc_patient']);
        add_shortcode('omid_staff_panel',[__CLASS__,'sc_staff']);
        add_shortcode('omid_doctor_panel',[__CLASS__,'sc_doctor']);
        add_shortcode('omid_doctors',[__CLASS__,'sc_doctors']);
        add_shortcode('omid_developer_panel',[__CLASS__,'sc_developer']);
    }
    public static function day_options($n=14) {
        $out='';
        for($i=0;$i<$n;$i++){ $ts=strtotime("+$i day"); $d=date('Y-m-d',$ts);
            $out.='<option value="'.$d.'">'.esc_html(self::jdate($d,true)).'</option>'; }
        return $out;
    }
    public static function sc_booking() {
        $depts=''; foreach(self::departments() as $d)$depts.='<option>'.esc_html($d).'</option>';
        ob_start(); ?>
        <div class="omid-box" id="omid-booking">
          <h2>رزرو نوبت آنلاین بیمارستان امید</h2>
          <p>بخش و پزشک را انتخاب کنید، روز و ساعت شمسی را بردارید و با کد پیامکی ثبت کنید.</p>
          <label>تخصص</label><select id="ob-spec"><option value="">همه تخصص‌ها</option><?php foreach(self::specialties() as $sp) echo '<option>'.esc_html($sp).'</option>'; ?></select>
          <label>بخش / کلینیک</label><select id="ob-dept"><option value="">همه بخش‌ها</option><?php echo $depts; ?></select>
          <label>پزشک</label><select id="ob-doctor"><option value="">اول بخش را انتخاب کنید</option></select>
          <div id="ob-doc-info" class="omid-msg" style="display:none"></div>
          <label>روز (تقویم شمسی)</label><select id="ob-date"><?php echo self::day_options(); ?></select>
          <label>ساعت</label><div id="ob-slots">پزشک را انتخاب کنید.</div>
          <label>نام و نام خانوادگی بیمار</label><input id="ob-name" autocomplete="name">
          <label>شماره موبایل</label><input id="ob-mobile" inputmode="tel" maxlength="11" placeholder="۰۹۱۲...">
          <button class="omid-btn alt" id="ob-send-code" type="button">ارسال کد پیامکی</button>
          <label>کد پیامکی</label><input id="ob-code" inputmode="numeric" maxlength="6">
          <button class="omid-btn" id="ob-book" type="button">ثبت نوبت</button>
          <div class="omid-msg" id="ob-msg" style="display:none"></div>
        </div>
        <script>
        (function(){var slot='';
        function msg(t){var m=document.getElementById('ob-msg');m.style.display='block';m.textContent=t;}
        function loadSlots(){var doc=document.getElementById('ob-doctor').value,date=document.getElementById('ob-date').value;
          if(!doc)return; OmidClinic.post('slots',{doctor_id:doc,date:date}).then(function(d){
            var box=document.getElementById('ob-slots');box.innerHTML='';slot='';
            d.slots.forEach(function(s){var b=document.createElement('button');b.type='button';b.className='omid-slot'+(s.free?'':' off');b.textContent=s.label;
              b.onclick=function(){if(!s.free)return;slot=s.time;box.querySelectorAll('.omid-slot').forEach(x=>x.classList.remove('sel'));b.classList.add('sel');};
              box.appendChild(b);});}).catch(e=>msg(e.message));}
        function loadDoctors(){
          OmidClinic.post('doctors_by_dept',{department:document.getElementById('ob-dept').value,specialty:document.getElementById('ob-spec').value}).then(function(d){
            var sel=document.getElementById('ob-doctor');sel.innerHTML='<option value="">انتخاب پزشک ('+OmidClinic.fa(d.doctors.length)+' پزشک)</option>';
            d.doctors.forEach(function(doc){var o=document.createElement('option');o.value=doc.id;o.textContent=doc.name+(doc.degree?' — '+doc.degree:'')+(doc.department?' | '+doc.department:'');o.dataset.schedule=doc.schedule||'';sel.appendChild(o);});
          }).catch(e=>msg(e.message));}
        document.getElementById('ob-dept').onchange=loadDoctors;
        document.getElementById('ob-spec').onchange=loadDoctors;
        loadDoctors();
        document.getElementById('ob-doctor').onchange=function(){var o=this.selectedOptions[0];
          var info=document.getElementById('ob-doc-info');info.style.display=o&&o.dataset.schedule?'block':'none';
          info.textContent=o?('برنامه کاری: '+o.dataset.schedule):'';loadSlots();};
        document.getElementById('ob-date').onchange=loadSlots;
        document.getElementById('ob-send-code').onclick=function(){
          OmidClinic.post('send_otp',{mobile:document.getElementById('ob-mobile').value}).then(d=>msg(d.message)).catch(e=>msg(e.message));};
        document.getElementById('ob-book').onclick=function(){
          if(!slot){msg('ساعت را انتخاب کنید.');return;}
          OmidClinic.post('verify_book',{name:document.getElementById('ob-name').value,mobile:document.getElementById('ob-mobile').value,
            code:document.getElementById('ob-code').value,doctor_id:document.getElementById('ob-doctor').value,
            date:document.getElementById('ob-date').value,time:slot})
          .then(function(d){msg('✅ '+d.message+' '+d.when+' — کد رهگیری: '+OmidClinic.fa(d.tracking));loadSlots();})
          .catch(e=>msg(e.message));};
        })();
        </script>
        <?php return ob_get_clean();
    }
    public static function login_box($id) {
        return '<div id="'.$id.'-login"><label>شماره موبایل</label><input id="'.$id.'-mobile" inputmode="tel" maxlength="11">'
        .'<button class="omid-btn alt" type="button" onclick="OmidClinic.post(\'send_otp\',{mobile:document.getElementById(\''.$id.'-mobile\').value}).then(d=>alert(d.message)).catch(e=>alert(e.message))">ارسال کد پیامکی</button>'
        .'<label>کد پیامکی</label><input id="'.$id.'-code" inputmode="numeric" maxlength="6">'
        .'<button class="omid-btn" type="button" id="'.$id.'-do-login">ورود</button></div>';
    }
    public static function appt_table_js() { return <<<'JS'
function omidApptTable(rows,actions){ if(!rows.length)return '<p>نوبتی ثبت نشده است.</p>';
 var h='<table class="omid-table"><tr><th>بیمار</th><th>پزشک</th><th>بخش</th><th>تاریخ شمسی</th><th>ساعت</th><th>وضعیت</th><th>کد رهگیری</th><th></th></tr>';
 rows.forEach(function(r){h+='<tr><td>'+OmidClinic.esc(r.patient_name)+'<br>'+OmidClinic.fa(r.mobile)+'</td><td>'+OmidClinic.esc(r.doctor_name)+'</td><td>'+OmidClinic.esc(r.department)+'</td><td>'+r.jdate+'</td><td>'+r.jtime+'</td><td>'+r.status_label+'</td><td>'+OmidClinic.fa(r.tracking)+'</td><td>'+actions(r)+'</td></tr>';});
 return h+'</table>';}
JS; }
    public static function sc_patient() {
        ob_start(); ?>
        <div class="omid-box"><h2>پروفایل بیمار</h2>
        <?php if(!is_user_logged_in()) echo self::login_box('op'); ?>
        <div id="op-main" style="<?php echo is_user_logged_in()?'':'display:none'; ?>">
          <label>نام و نام خانوادگی</label><input id="op-name">
          <div class="omid-msg" id="op-profile"></div>
          <button class="omid-btn" id="op-save" type="button">ذخیره پروفایل</button>
          <a class="omid-btn alt" href="<?php echo esc_url(home_url('/nobat/')); ?>" style="display:inline-block;text-decoration:none">رزرو نوبت تازه</a>
          <h3>نوبت‌های من و سابقه ویزیت</h3><div id="op-list">در حال بارگذاری...</div>
          <div id="op-resched" style="display:none"><h3>جابه‌جایی نوبت</h3>
            <label>روز تازه (شمسی)</label><select id="op-new-date"><?php echo self::day_options(); ?></select>
            <label>ساعت تازه</label><select id="op-new-time"><?php foreach(self::slot_times() as $t)echo '<option value="'.$t.'">'.self::fa($t).'</option>'; ?></select>
            <button class="omid-btn" id="op-do-resched" type="button">ثبت جابه‌جایی</button></div>
        </div><div class="omid-msg" id="op-msg" style="display:none"></div></div>
        <script><?php echo self::appt_table_js(); ?>
        (function(){var reschedId=0;
        function msg(t){var m=document.getElementById('op-msg');m.style.display='block';m.textContent=t;}
        function load(){OmidClinic.post('my_appointments',{}).then(function(d){
          document.getElementById('op-name').value=d.profile.name;
          document.getElementById('op-profile').textContent='موبایل: '+d.profile.mobile;
          document.getElementById('op-list').innerHTML=omidApptTable(d.appointments,function(r){
            if(r.status==='cancelled'||r.status==='done')return '';
            return '<button class="omid-btn small" onclick="opCancel('+r.id+')">لغو</button><button class="omid-btn small alt" onclick="opResched('+r.id+')">جابه‌جایی</button>';});
        }).catch(e=>msg(e.message));}
        window.opCancel=function(id){if(confirm('نوبت لغو شود؟'))OmidClinic.post('cancel_appt',{id:id}).then(d=>{msg(d.message);load();}).catch(e=>msg(e.message));};
        window.opResched=function(id){reschedId=id;document.getElementById('op-resched').style.display='block';};
        var rs=document.getElementById('op-do-resched'); if(rs)rs.onclick=function(){
          OmidClinic.post('reschedule_appt',{id:reschedId,date:document.getElementById('op-new-date').value,time:document.getElementById('op-new-time').value})
          .then(d=>{msg(d.message);document.getElementById('op-resched').style.display='none';load();}).catch(e=>msg(e.message));};
        var sv=document.getElementById('op-save'); if(sv)sv.onclick=function(){
          OmidClinic.post('my_appointments',{name:document.getElementById('op-name').value}).then(()=>{msg('پروفایل ذخیره شد.');load();});};
        var lg=document.getElementById('op-do-login'); if(lg)lg.onclick=function(){
          OmidClinic.post('patient_login',{mobile:document.getElementById('op-mobile').value,code:document.getElementById('op-code').value})
          .then(function(){document.getElementById('op-login').style.display='none';document.getElementById('op-main').style.display='block';load();})
          .catch(e=>msg(e.message));};
        <?php if(is_user_logged_in()) echo 'load();'; ?>
        })();</script>
        <?php return ob_get_clean();
    }
    public static function stat_cards_js() { return <<<'JS'
function omidCards(s){var items=[['بیماران',s.patients],['کل نوبت‌ها',s.total],['ویزیت انجام‌شده',s.done],['کنسل‌شده',s.cancelled],['نوبت امروز',s.today],['نوبت آینده',s.upcoming]];
 return '<div class="omid-cards">'+items.map(function(i){return '<div class="omid-card"><b>'+OmidClinic.fa(i[1])+'</b>'+i[0]+'</div>';}).join('')+'</div>';}
JS; }
    public static function sc_staff() {
        if (!self::is_staff()) return '<div class="omid-box"><h2>پنل پذیرش، منشی و سرپرست کلینیک</h2><p>برای دسترسی، با حساب پذیرش، منشی، سرپرست کلینیک یا مدیر سایت وارد شوید.</p><a class="omid-btn" href="'.esc_url(wp_login_url(get_permalink())).'">ورود</a></div>';
        ob_start(); ?>
        <div class="omid-box" style="max-width:1100px"><h2>پنل پذیرش، منشی و سرپرست کلینیک</h2><p id="os-role"></p>
          <div id="os-stats"></div>
          <h3>نوبت‌ها</h3><div id="os-list">در حال بارگذاری...</div>
          <h3>افزودن سریع پزشک</h3>
          <label>نام پزشک</label><input id="os-doc-name">
          <label>تخصص (از فهرست دسته‌بندی‌ها)</label><select id="os-doc-degree"><option value="">انتخاب تخصص</option></select>
          <label>بخش (از فهرست بخش‌ها)</label><select id="os-doc-dept"><option value="">انتخاب بخش</option></select>
          <label>عکس پروفایل (از رسانه‌های موجود پزشکان)</label><select id="os-doc-photo"><option value="">بدون عکس</option></select>
          <label>درباره پزشک و سوابق</label><textarea id="os-doc-about" rows="3"></textarea>
          <label>شماره موبایل پزشک (برای ورود با کد پیامکی)</label><input id="os-doc-mobile" inputmode="tel" maxlength="11">
          <label>بیمه‌های طرف قرارداد (با ویرگول)</label><input id="os-doc-insurances" placeholder="تأمین اجتماعی, بیمه سلامت">
          <label>برنامه کاری</label><input id="os-doc-schedule" placeholder="مثلاً شنبه تا چهارشنبه — ۹ تا ۱۸">
          <button class="omid-btn" id="os-add-doc" type="button">افزودن پزشک</button>
          <h3>نظرهای در انتظار تأیید</h3><div id="os-reviews"></div>
          <h3>لیست انتظار نوبت</h3><div id="os-waitlist"></div>
          <h3>بیماران ثبت‌شده</h3><div id="os-patients"></div>
          <h3>آمار هر پزشک و بخش</h3><div id="os-by"></div>
          <h3>بازدید سایت</h3><div id="os-views"></div>
          <h3>چت آنلاین — صندوق پذیرش</h3><div id="os-chat"></div>
          <div class="omid-msg" id="os-msg" style="display:none"></div>
        </div>
        <script><?php echo self::appt_table_js().self::stat_cards_js(); ?>
        (function(){
        function msg(t){var m=document.getElementById('os-msg');m.style.display='block';m.textContent=t;}
        function load(){OmidClinic.post('staff_data',{}).then(function(d){
          document.getElementById('os-role').textContent='نقش شما: '+({administrator:'مدیر سایت',omid_clinic_manager:'سرپرست کلینیک',omid_secretary:'منشی کلینیک',omid_reception:'پذیرش'}[d.role]||d.role);document.getElementById('os-stats').innerHTML=omidCards(d.stats);
          document.getElementById('os-list').innerHTML=omidApptTable(d.appointments,function(r){
            if(r.status==='cancelled'||r.status==='done')return '';
            return '<button class="omid-btn small" onclick="osAct('+r.id+',\'confirm\')">تأیید</button>'
              +'<button class="omid-btn small alt" onclick="osAct('+r.id+',\'done\')">انجام شد</button>'
              +'<button class="omid-btn small" style="background:#dc2626" onclick="osAct('+r.id+',\'cancel\')">لغو</button>';});
          document.getElementById('os-doc-dept').innerHTML='<option value="">انتخاب بخش</option>'+d.departments.map(x=>'<option>'+x+'</option>').join('');
          document.getElementById('os-doc-degree').innerHTML='<option value="">انتخاب تخصص</option>'+d.specialties.map(x=>'<option>'+x+'</option>').join('');
          document.getElementById('os-doc-photo').innerHTML='<option value="">بدون عکس</option>'+d.photos.map(x=>'<option value="'+x.id+'">'+x.title+'</option>').join('');
          document.getElementById('os-reviews').innerHTML=d.reviews_pending.length?d.reviews_pending.map(r=>OmidClinic.esc(r.patient_name)+' — امتیاز '+OmidClinic.fa(r.rating)+' — '+OmidClinic.esc(r.review)+' <button class="omid-btn small" onclick="osReview('+r.id+',\'approve\')">تأیید نمایش</button><button class="omid-btn small" style="background:#dc2626" onclick="osReview('+r.id+',\'reject\')">رد</button>').join('<br>'):'نظری در انتظار نیست.';
          document.getElementById('os-waitlist').innerHTML=d.waitlist.length?d.waitlist.map(w=>OmidClinic.esc(w.patient_name)+' — '+OmidClinic.esc(w.doctor_name)+' — '+OmidClinic.fa(w.appt_date)+' '+OmidClinic.fa(w.appt_time)+' — '+w.status+' <button class="omid-btn small" onclick="osWait('+w.id+',\'notify\')">اطلاع بده</button><button class="omid-btn small" style="background:#dc2626" onclick="osWait('+w.id+',\'remove\')">حذف</button>').join('<br>'):'لیست انتظار خالی است.';
          document.getElementById('os-patients').innerHTML=d.patients.length?d.patients.map(p=>OmidClinic.esc(p.name)+' — '+p.mobile).join('<br>'):'بیماری ثبت نشده.';
          var by='<table class="omid-table"><tr><th>پزشک</th><th>کل</th><th>انجام‌شده</th><th>کنسل</th></tr>';
          d.by_doctor.forEach(function(r){by+='<tr><td>'+OmidClinic.esc(r.doctor_name)+'</td><td>'+OmidClinic.fa(r.total)+'</td><td>'+OmidClinic.fa(r.done||0)+'</td><td>'+OmidClinic.fa(r.cancelled||0)+'</td></tr>';});
          by+='</table><table class="omid-table"><tr><th>بخش</th><th>نوبت</th></tr>';
          d.by_dept.forEach(function(r){by+='<tr><td>'+OmidClinic.esc(r.department)+'</td><td>'+OmidClinic.fa(r.total)+'</td></tr>';});
          document.getElementById('os-by').innerHTML=by+'</table>';
          var v='<p>بازدید امروز: <b>'+OmidClinic.fa(d.today_views)+'</b></p><table class="omid-table"><tr><th>صفحه</th><th>بازدید</th></tr>';
          d.views.forEach(function(r){v+='<tr><td dir="ltr">'+OmidClinic.esc(r.path)+'</td><td>'+OmidClinic.fa(r.total)+'</td></tr>';});
          document.getElementById('os-views').innerHTML=v+'</table>';
        }).catch(e=>msg(e.message));
        OmidClinic.post('chat_inbox',{}).then(function(d){
          var groups={}; d.messages.slice().reverse().forEach(function(m){(groups[m.session_key]=groups[m.session_key]||[]).push(m);});
          var h=''; Object.keys(groups).forEach(function(k){var ms=groups[k];var first=ms[0];
            h+='<div class="omid-msg"><b>'+OmidClinic.esc(first.name||'مهمان')+'</b> '+(first.mobile?OmidClinic.fa(first.mobile):'')+'<br>'
              +ms.map(m=>(m.sender==='staff'?'پذیرش: ':'بیمار: ')+OmidClinic.esc(m.message)+' <small>('+m.jtime+')</small>').join('<br>')
              +'<br><small>وضعیت: '+(ms[ms.length-1].chat_status==='closed'?'بسته':'باز')+' | ارجاع: '+({reception:'پذیرش',secretary:'منشی',clinic_manager:'سرپرست',doctor:'پزشک'}[ms[ms.length-1].assigned_role]||'پذیرش')+' | اولویت: '+({normal:'عادی',high:'بالا',urgent:'فوری'}[ms[ms.length-1].priority]||'عادی')+'</small>'
              +'<br><input id="os-reply-'+k+'" placeholder="پاسخ پذیرش..." style="width:70%">'
              +'<button class="omid-btn small" onclick="osReply(\''+k+'\')">ارسال پاسخ</button>'
              +'<button class="omid-btn small alt" onclick="osChat(\''+k+'\',\'read\')">خوانده شد</button>'
              +'<button class="omid-btn small" onclick="osChat(\''+k+'\',\'refer\',\'clinic_manager\')">ارجاع به سرپرست</button>'
              +'<button class="omid-btn small" onclick="osChat(\''+k+'\',\'refer\',\'doctor\')">ارجاع به پزشک</button>'
              +'<button class="omid-btn small" onclick="osChat(\''+k+'\',\'priority\',\'urgent\')">فوری</button>'
              +'<button class="omid-btn small" style="background:#dc2626" onclick="osChat(\''+k+'\',\'close\')">بستن گفتگو</button></div>';});
          document.getElementById('os-chat').innerHTML=h||'پیامی نیست.';
        }).catch(e=>msg(e.message));}
        window.osReview=function(id,do_){OmidClinic.post('review_action',{id:id,do:do_}).then(d=>{msg(d.message);load();}).catch(e=>msg(e.message));};
        window.osWait=function(id,do_){OmidClinic.post('waitlist_action',{id:id,do:do_}).then(d=>{msg(d.message);load();}).catch(e=>msg(e.message));};
        window.osAct=function(id,do_){OmidClinic.post('staff_action',{id:id,do:do_}).then(d=>{msg(d.message);load();}).catch(e=>msg(e.message));};
        window.osChat=function(k,do_,arg){var data={session_key:k,do:do_};if(do_==='refer')data.to=arg;if(do_==='priority')data.priority=arg;OmidClinic.post('chat_action',data).then(d=>{msg(d.message);load();}).catch(e=>msg(e.message));};
        window.osReply=function(k){OmidClinic.post('chat_reply',{session_key:k,message:document.getElementById('os-reply-'+k).value}).then(d=>{msg(d.message);load();}).catch(e=>msg(e.message));};
        document.getElementById('os-add-doc').onclick=function(){
          OmidClinic.post('add_doctor',{name:document.getElementById('os-doc-name').value,specialty:document.getElementById('os-doc-degree').value,
            department:document.getElementById('os-doc-dept').value,mobile:document.getElementById('os-doc-mobile').value,
            photo_id:document.getElementById('os-doc-photo').value,about:document.getElementById('os-doc-about').value,
            schedule:document.getElementById('os-doc-schedule').value,insurances:document.getElementById('os-doc-insurances').value}).then(d=>{msg(d.message);load();}).catch(e=>msg(e.message));};
        load();})();
        </script>
        <?php return ob_get_clean();
    }
    public static function sc_doctor() {
        ob_start(); ?>
        <div class="omid-box" style="max-width:1000px"><h2>پنل پزشک</h2>
        <?php if(!is_user_logged_in()) echo self::login_box('od'); ?>
        <div id="od-main" style="<?php echo is_user_logged_in()?'':'display:none'; ?>">
          <div id="od-stats"></div><h3>نوبت‌های من</h3><div id="od-list">در حال بارگذاری...</div>
        </div><div class="omid-msg" id="od-msg" style="display:none"></div></div>
        <script><?php echo self::appt_table_js().self::stat_cards_js(); ?>
        (function(){
        function msg(t){var m=document.getElementById('od-msg');m.style.display='block';m.textContent=t;}
        function load(){OmidClinic.post('doctor_data',{}).then(function(d){
          document.getElementById('od-stats').innerHTML='<p>خوش آمدید '+d.name+'</p>'+omidCards(d.stats);
          document.getElementById('od-list').innerHTML=omidApptTable(d.appointments,function(){return '';});
        }).catch(e=>msg(e.message));}
        var lg=document.getElementById('od-do-login'); if(lg)lg.onclick=function(){
          OmidClinic.post('patient_login',{mobile:document.getElementById('od-mobile').value,code:document.getElementById('od-code').value})
          .then(function(){document.getElementById('od-login').style.display='none';document.getElementById('od-main').style.display='block';load();})
          .catch(e=>msg(e.message));};
        <?php if(is_user_logged_in()) echo 'load();'; ?>
        })();</script>
        <?php return ob_get_clean();
    }

    public static function sc_developer() {
        if (!self::can('developer')) return '<div class="omid-box"><h2>پنل مدیریت دولوپر</h2><p>این پنل فقط برای مدیر سایت است.</p><a class="omid-btn" href="'.esc_url(wp_login_url(get_permalink())).'">ورود مدیر</a></div>';
        ob_start(); ?>
        <div class="omid-box" style="max-width:1100px"><h2>پنل مدیریت دولوپر — سامانه کلینیک امید</h2>
          <div id="dv-status">در حال بارگذاری...</div>
          <button class="omid-btn" id="dv-backup" type="button">ساخت پشتیبان همین حالا</button>
          <a class="omid-btn alt" style="display:inline-block;text-decoration:none" href="<?php echo esc_url(admin_url('admin.php?page=omid-clinic')); ?>">تنظیمات فراز و GA4 در پیشخوان</a>
          <h3>لاگ پیامک (حالت تست: کدها اینجا دیده می‌شوند)</h3><div id="dv-logs"></div>
          <div class="omid-msg" id="dv-msg" style="display:none"></div>
        </div>
        <script>(function(){
        function msg(t){var m=document.getElementById('dv-msg');m.style.display='block';m.textContent=t;}
        function render(d){var s=d.status;
          var h='<div class="omid-cards">'
            +'<div class="omid-card"><b>'+OmidClinic.fa(s.doctors)+'</b>پزشک</div>'
            +'<div class="omid-card"><b>'+OmidClinic.fa(s.departments)+'</b>بخش</div>'
            +'<div class="omid-card"><b>'+OmidClinic.fa(s.specialties)+'</b>تخصص</div>'
            +'<div class="omid-card"><b>'+OmidClinic.fa(s.unread_chat)+'</b>چت خوانده‌نشده</div></div>';
          h+='<table class="omid-table">'
            +'<tr><td>نسخه افزونه / شمای دیتابیس</td><td dir="ltr">'+s.plugin_version+' / '+s.schema+'</td></tr>'
            +'<tr><td>وردپرس / PHP</td><td dir="ltr">'+s.wordpress+' / '+s.php+'</td></tr>'
            +'<tr><td>دیتابیس</td><td>'+(s.db_ok?'سالم':'خطا')+'</td></tr>'
            +'<tr><td>حالت پیامک فراز</td><td>'+(s.sms_mode==='test'?'تست — پیامک واقعی نمی‌رود':'پیکربندی شده')+' | کلید: <span dir="ltr">'+OmidClinic.esc(s.faraz_key_masked)+'</span> | خط: <span dir="ltr">'+OmidClinic.esc(s.faraz_line_masked)+'</span></td></tr>'
            +'<tr><td>GA4</td><td>'+OmidClinic.esc(s.ga4)+'</td></tr>'
            +'<tr><td>کرون یادآوری / پشتیبان</td><td>'+s.cron.reminders+' / '+s.cron.backup+'</td></tr></table>';
          h+='<h3>جدول‌ها</h3><table class="omid-table"><tr><th>جدول</th><th>وضعیت</th><th>رکورد</th></tr>';
          Object.keys(s.tables).forEach(function(k){var t=s.tables[k];h+='<tr><td dir="ltr">'+t.table+'</td><td>'+(t.exists?'موجود':'نیست')+'</td><td>'+OmidClinic.fa(t.rows)+'</td></tr>';});
          h+='</table><h3>پشتیبان‌ها</h3>'+(s.backups.length?s.backups.map(b=>OmidClinic.esc(b.file)+' — '+OmidClinic.fa(Math.round(b.size/1024))+' کیلوبایت — '+b.modified).join('<br>'):'پشتیبانی نیست.');
          document.getElementById('dv-status').innerHTML=h;
          document.getElementById('dv-logs').innerHTML=d.sms_logs.length?'<table class="omid-table"><tr><th>تاریخ شمسی</th><th>موبایل</th><th>نوع</th><th>متن</th><th>وضعیت</th></tr>'
            +d.sms_logs.map(l=>'<tr><td>'+l.jdate+'</td><td>'+OmidClinic.fa(l.mobile)+'</td><td>'+OmidClinic.esc(l.type)+'</td><td>'+OmidClinic.esc(l.message)+'</td><td>'+OmidClinic.esc(l.status)+'</td></tr>').join('')+'</table>':'لاگی نیست.';
        }
        function load(){OmidClinic.post('dev_data',{}).then(render).catch(e=>msg(e.message));}
        document.getElementById('dv-backup').onclick=function(){OmidClinic.post('dev_action',{do:'backup_now'}).then(function(d){msg(d.message);load();}).catch(e=>msg(e.message));};
        load();})();</script>
        <?php return ob_get_clean();
    }
    /* ---------- Doctors directory + admin metabox ---------- */
    public static function sc_doctors() {
        $spec = sanitize_text_field($_GET['specialty'] ?? '');
        $dept = sanitize_text_field($_GET['department'] ?? '');
        $list = self::doctors($dept, $spec);
        ob_start(); ?>
        <div class="omid-box" style="max-width:1100px">
          <h2>پزشکان بیمارستان امید</h2>
          <p><?php echo esc_html(self::fa(count($list))); ?> پزشک<?php echo $spec ? ' — تخصص '.esc_html($spec) : ''; ?><?php echo $dept ? ' — '.esc_html($dept) : ''; ?></p>
          <form method="get" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px">
            <div><label>تخصص</label><select name="specialty"><option value="">همه تخصص‌ها</option>
              <?php foreach(self::specialties() as $sp) echo '<option '.selected($spec,$sp,false).'>'.esc_html($sp).'</option>'; ?></select></div>
            <div><label>بخش</label><select name="department"><option value="">همه بخش‌ها</option>
              <?php foreach(self::departments() as $dp) echo '<option '.selected($dept,$dp,false).'>'.esc_html($dp).'</option>'; ?></select></div>
            <div><label>&nbsp;</label><button class="omid-btn" type="submit" style="width:100%">فیلتر پزشکان</button></div>
          </form>
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px;margin-top:18px">
          <?php foreach($list as $d):
              $photo=get_the_post_thumbnail_url($d->ID,'medium');
              $sp=self::doctor_specialty($d->ID); $dp=get_post_meta($d->ID,'_omid_dept_name',true);
              $sample=get_post_meta($d->ID,'_omid_sample',true)==='yes'; ?>
            <article style="background:#fff;border:1px solid #dbeafe;border-radius:16px;padding:16px;text-align:center">
              <?php if($photo): ?><img src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr($d->post_title); ?>" style="width:120px;height:120px;object-fit:cover;border-radius:50%"><?php endif; ?>
              <h3 style="margin:10px 0 4px"><a href="<?php echo esc_url(get_permalink($d)); ?>"><?php echo esc_html($d->post_title); ?></a><?php echo $sample?' <small style="background:#ffedd5;border-radius:8px;padding:2px 8px">نمونه</small>':''; ?></h3>
              <div style="color:#1268b3;font-weight:700"><?php echo esc_html($sp); ?></div>
              <div><?php echo esc_html($dp); ?></div>
              <?php if($d->post_excerpt): ?><p style="font-size:.92em"><?php echo esc_html(wp_trim_words($d->post_excerpt,18)); ?></p><?php endif; ?>
              <a class="omid-btn small" style="display:inline-block;text-decoration:none" href="<?php echo esc_url(home_url('/nobat/')); ?>">رزرو نوبت</a>
            </article>
          <?php endforeach; ?>
          </div>
          <?php if(!$list) echo '<p>پزشکی با این تخصص و بخش پیدا نشد.</p>'; ?>
        </div>
        <?php return ob_get_clean();
    }
    public static function doctor_metabox() {
        add_meta_box('omid_doctor_fields','تخصص، بخش و برنامه پزشک',[__CLASS__,'doctor_metabox_html'],'omid_doctor','side','high');
    }
    public static function doctor_metabox_html($post) {
        wp_nonce_field('omid_doctor_meta','omid_doctor_nonce');
        $spec=self::doctor_specialty($post->ID); $dept=get_post_meta($post->ID,'_omid_dept_name',true);
        echo '<p><label>تخصص</label><select name="omid_specialty" style="width:100%"><option value="">انتخاب تخصص</option>';
        foreach(self::specialties() as $sp) echo '<option '.selected($spec,$sp,false).'>'.esc_html($sp).'</option>';
        echo '</select></p><p><label>بخش</label><select name="omid_department" style="width:100%"><option value="">انتخاب بخش</option>';
        foreach(self::departments() as $dp) echo '<option '.selected($dept,$dp,false).'>'.esc_html($dp).'</option>';
        echo '</select></p>';
        echo '<p><label>برنامه کاری</label><input name="omid_schedule" style="width:100%" value="'.esc_attr(get_post_meta($post->ID,'_omid_schedule',true)).'"></p>';
        echo '<p><label>موبایل پزشک</label><input name="omid_mobile" style="width:100%" value="'.esc_attr(get_post_meta($post->ID,'_omid_mobile',true)).'"></p>';
        echo '<p><label>بیمه‌های طرف قرارداد (با ویرگول)</label><input name="omid_insurances" style="width:100%" value="'.esc_attr(get_post_meta($post->ID,'_omid_insurances',true)).'"><br><small>'.esc_html(implode('، ',self::insurances())).'</small></p>';
        echo '<p>عکس پروفایل از «تصویر شاخص» و درباره پزشک از متن اصلی همین صفحه است؛ انتخاب تخصص و بخش مستقیم در فهرست پزشکان، دسته‌بندی و رزرو دیده می‌شود.</p>';
    }
    public static function save_doctor_meta($post_id) {
        if (!isset($_POST['omid_doctor_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['omid_doctor_nonce'])),'omid_doctor_meta')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post',$post_id)) return;
        $spec=sanitize_text_field($_POST['omid_specialty']??''); $dept=sanitize_text_field($_POST['omid_department']??'');
        if ($spec && in_array($spec,self::specialties(),true)) {
            update_post_meta($post_id,'_omid_degree',$spec);
            wp_set_object_terms($post_id,$spec,'omid_specialty',false);
        }
        if ($dept && in_array($dept,self::departments(),true)) update_post_meta($post_id,'_omid_dept_name',$dept);
        update_post_meta($post_id,'_omid_schedule',sanitize_text_field($_POST['omid_schedule']??''));
        update_post_meta($post_id,'_omid_mobile',self::norm_mobile($_POST['omid_mobile']??''));
        if (isset($_POST['omid_insurances'])) update_post_meta($post_id,'_omid_insurances',self::clean_insurances(sanitize_text_field(wp_unslash($_POST['omid_insurances']))));
    }
    /* ---------- Admin settings ---------- */
    public static function admin_menu() {
        add_menu_page('سامانه کلینیک امید','کلینیک امید','manage_options','omid-clinic',[__CLASS__,'settings_page'],'dashicons-heart',26);
    }
    public static function register_settings() { register_setting('omid_clinic', self::OPT); }
    public static function settings_page() {
        global $wpdb; $t=self::tables(); $s=self::settings();
        $logs=$wpdb->get_results("SELECT * FROM {$t['sms']} ORDER BY id DESC LIMIT 30");
        $fields=['faraz_api_key'=>'کلید API فراز اس‌ام‌اس','faraz_line'=>'شماره خط ارسال','faraz_endpoint'=>'آدرس API فراز',
            'pattern_otp'=>'کد پترن پیامک ورود','pattern_reminder'=>'کد پترن یادآوری نوبت',
            'pattern_confirm'=>'کد پترن تأیید نوبت','pattern_cancel'=>'کد پترن لغو نوبت','ga4_id'=>'شناسه Google Analytics (GA4)'];
        echo '<div class="wrap" dir="rtl"><h1>سامانه کلینیک امید</h1>'
            .'<p>تا وقتی کلید API و شماره خط فراز وارد نشده، پیامک واقعی ارسال نمی‌شود و کدها در لاگ زیر (حالت تست) دیده می‌شوند. '
            .'تا وقتی شناسه GA4 وارد نشده، چیزی به گوگل ارسال نمی‌شود.</p>'
            .'<p>صفحه‌ها: <a href="'.esc_url(home_url('/nobat/')).'">رزرو نوبت</a> | '
            .'<a href="'.esc_url(home_url('/patient-panel/')).'">پروفایل بیمار</a> | '
            .'<a href="'.esc_url(home_url('/staff-panel/')).'">پنل منشی و مسئول کلینیک</a> | '
            .'<a href="'.esc_url(home_url('/doctor-panel/')).'">پنل پزشک</a></p>'
            .'<form method="post" action="options.php">';
        settings_fields('omid_clinic');
        echo '<table class="form-table">';
        foreach($fields as $k=>$label){
            $type = $k==='faraz_api_key' ? 'password' : 'text';
            echo '<tr><th>'.esc_html($label).'</th><td><input type="'.$type.'" style="width:420px" name="'.self::OPT.'['.$k.']" value="'.esc_attr($s[$k]).'"></td></tr>';
        }
        echo '</table>'; submit_button('ذخیره تنظیمات'); echo '</form>';
        echo '<h2>لاگ پیامک (حالت تست و ارسال واقعی)</h2><table class="widefat"><tr><th>تاریخ شمسی</th><th>موبایل</th><th>نوع</th><th>متن</th><th>وضعیت</th></tr>';
        foreach($logs as $l) echo '<tr><td>'.esc_html(self::jdate($l->created_at)).'</td><td>'.esc_html(self::fa($l->mobile)).'</td><td>'.esc_html($l->type).'</td><td>'.esc_html($l->message).'</td><td>'.esc_html($l->status).'</td></tr>';
        echo '</table></div>';
    }
}
Omid_Clinic::init();
