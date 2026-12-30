<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_Seed {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_seed_demo_content' ), 50 );
		add_action( 'init', array( __CLASS__, 'maybe_seed_ipd_page' ), 55 );
		add_action( 'init', array( __CLASS__, 'maybe_seed_institutional_pages' ), 60 );
	}

	public static function maybe_seed_institutional_pages() {
		if ( get_option( 'omid_cms_seeded_pages_v1' ) === '1' ) {
			return;
		}
		update_option( 'omid_cms_seeded_pages_v1', '1' );

		$pages = array(
			array(
				'slug'    => 'about',
				'title'   => 'درباره بیمارستان تخصصی و فوق تخصصی امید',
				'content' => '<h2>رسالت و چشم‌انداز بیمارستان امید</h2><p>بیمارستان تخصصی و فوق تخصصی امید با هدف ارائه خدمات تشخیصی، درمانی و جراحی در تراز استانداردهای ملی و بین‌المللی اعتباربخشی بنیان‌گذاری شده است. بهره‌گیری از اعضای هیئت علمی مجرب، تجهیزات تصویربرداری و جراحی روز دنیا و استقرار نظام شفاف ایمنی بیمار، محور اصلی فعالیت‌های این مرکز است.</p><h3>ارزش‌های محوری</h3><ul><li><strong>ایمنی بیمار در اولویت نخست:</strong> اجرای کامل چک‌لیست ایمنی جراحی WHO و استانداردهای کنترل عفونت.</li><li><strong>شفافیت کیفیت و تعرفه‌ها:</strong> انتشار زنده شاخص‌های اعتباربخشی و برآورد شفاف هزینه‌های درمان.</li><li><strong>تکریم گیرنده خدمت:</strong> پاسخگویی مستمر از طریق سامانه صدای بیمار و واحد بیماران بین‌الملل (IPD).</li></ul>',
			),
			array(
				'slug'    => 'patients-rights',
				'title'   => 'منشور حقوق بیمار و گیرنده خدمت',
				'content' => '<p>بیمارستان تخصصی و فوق تخصصی امید خود را ملزم به رعایت کامل ۵ محور اصلی منشور حقوق بیمار (ابلاغی وزارت بهداشت، درمان و آموزش پزشکی) در تمامی بخش‌های بستری، سرپایی و اورژانس می‌داند:</p><ol><li><strong>دریافت مطلوب خدمات سلامت:</strong> ارائه خدمات شایسته، محترمانه و بدون تبعیض با رعایت استانداردهای علمی روز.</li><li><strong>دریافت اطلاعات به نحو مطلوب و کافی:</strong> اطلاع شفاف بیمار از تشخیص، روش‌های درمان، عوارض احتمالی و تعرفه‌های مصوب پیش از اخذ رضایت آگاهانه.</li><li><strong>حق انتخاب و تصمیم‌گیری آزادانه:</strong> حق انتخاب پزشک معالج، دریافت نظر مشورتی دوم و مشارکت فعال در فرآیند درمان.</li><li><strong>احترام به حریم خصوصی و اصل رازداری:</strong> حفظ محرمانگی کامل پرونده الکترونیک، اطلاعات بالینی و حریم فیزیکی بیمار.</li><li><strong>دسترسی به نظام کارآمد رسیدگی به شکایات:</strong> امکان ثبت مستقیم شکایات، پیشنهادها و قدردانی از طریق بخش «صدای بیمار» در سایت و پیگیری حداکثر ۴۸ ساعته با کد رهگیری.</li></ol>',
			),
			array(
				'slug'    => 'contact',
				'title'   => 'تماس با بیمارستان امید و راهنمای دسترسی',
				'content' => '<p>واحد پذیرش و اطلاعات بیمارستان تخصصی و فوق تخصصی امید به صورت ۲۴ ساعته پاسخگوی مراجعین، بیماران و همراهان گرامی است.</p><ul><li><strong>اورژانس شبانه‌روزی:</strong> پذیرش ۲۴ ساعته بیماران حاد، قلبی، مغزی و تروما در طبقه همکف (ورودی اختصاصی اورژانس).</li><li><strong>پذیرش کلینیک‌های تخصصی:</strong> شنبه تا پنجشنبه از ساعت ۸:۰۰ تا ۲۰:۰۰.</li><li><strong>واحد بیماران بین‌الملل (IPD):</strong> پاسخگویی چندزبانه (انگلیسی، عربی و فارسی) از طریق پورتال اختصاصی IPD.</li><li><strong>ساعات ملاقات:</strong> بخش‌های عمومی همه‌روزه ۱۵:۰۰ تا ۱۷:۰۰ و بخش‌های ویژه (ICU/CCU) ۱۵:۳۰ تا ۱۶:۳۰.</li></ul>',
			),
		);

		foreach ( $pages as $pg ) {
			if ( ! get_page_by_path( $pg['slug'] ) ) {
				wp_insert_post( array(
					'post_type'    => 'page',
					'post_title'   => $pg['title'],
					'post_name'    => $pg['slug'],
					'post_content' => $pg['content'],
					'post_status'  => 'publish',
				) );
			}
		}
	}

	public static function maybe_seed_ipd_page() {
		if ( get_option( 'omid_cms_seeded_ipd_v1' ) === '1' ) {
			return;
		}
		update_option( 'omid_cms_seeded_ipd_v1', '1' );

		$existing = get_page_by_path( 'ipd' );
		if ( ! $existing ) {
			$pid = wp_insert_post( array(
				'post_type'    => 'page',
				'post_title'   => 'International Patients Department (IPD)',
				'post_name'    => 'ipd',
				'post_content' => 'Dedicated multilingual International Patients Department (English / Arabic / Persian) portal for Omid Hospital.',
				'post_status'  => 'publish',
			) );
			if ( $pid && ! is_wp_error( $pid ) ) {
				update_post_meta( $pid, '_wp_page_template', 'page-ipd.php' );
			}
		} else {
			update_post_meta( $existing->ID, '_wp_page_template', 'page-ipd.php' );
		}
	}

	private static function post_exists_by_title( $title, $post_type ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = %s AND post_status != 'trash' LIMIT 1",
				$title,
				$post_type
			)
		);
	}

	public static function maybe_seed_demo_content() {
		if ( get_option( 'omid_cms_seeded_v2' ) === '1' ) {
			return;
		}
		update_option( 'omid_cms_seeded_v2', '1' );

		// 1. Departments & Clinics
		$departments = array(
			array(
				'title'   => 'اورژانس شبانه‌روزی و تریاژ',
				'excerpt' => 'پذیرش ۲۴ ساعته بیماران حاد، احیای قلبی ریوی، مسمومیت‌ها و تروما با استاندارد تریاژ ۵ سطحی ESI.',
				'floor'   => 'طبقه همکف - ورودی اختصاصی اورژانس',
				'phone'   => 'داخلی ۱۱۰',
				'head'    => 'دکتر رضا کریمی',
				'beds'    => '۲۸ تخت اورژانس و احیا',
				'hours'   => '۲۴ ساعته شبانه‌روزی',
				'icon'    => '🚑',
				'cat'     => 'اورژانس و ویژه',
			),
			array(
				'title'   => 'قلب و عروق، CCU و آنژیوگرافی',
				'excerpt' => 'کلینیک تخصصی قلب، اکوکاردیوگرافی داپلر، تست ورزش، هولتر ریتم و کت‌لب پیشرفته آنژیوپلاستی.',
				'floor'   => 'طبقه دوم - بال شرقی',
				'phone'   => 'داخلی ۲۱۰',
				'head'    => 'دکتر مریم حسینی',
				'beds'    => '۲۴ تخت CCU و بستری قلب',
				'hours'   => 'کلینیک ۸ تا ۲۰ | بستری ۲۴ ساعته',
				'icon'    => '❤️',
				'cat'     => 'بخش‌های تخصصی',
			),
			array(
				'title'   => 'جراحی عمومی و لاپاراسکوپی پیشرفته',
				'excerpt' => '۶ اتاق عمل مدرن با فیلتراسیون هوای HEPA، جراحی‌های کم‌تهاجمی، گوارش و انکوسرجری.',
				'floor'   => 'طبقه سوم - بلوک جراحی',
				'phone'   => 'داخلی ۳۱۰',
				'head'    => 'دکتر امیرحسین مرادی',
				'beds'    => '۳۶ تخت جراحی و ریکاوری',
				'hours'   => '۲۴ ساعته',
				'icon'    => '🩺',
				'cat'     => 'بخش‌های تخصصی',
			),
			array(
				'title'   => 'زنان، زایمان و مراقبت ویژه نوزادان (NICU)',
				'excerpt' => 'بلوک زایمان طبیعی ایمن (LDR)، مراقبت‌های بارداری پرخطر و بخش ویژه نوزادان با انکوباتورهای مدرن.',
				'floor'   => 'طبقه چهارم - بال غربی',
				'phone'   => 'داخلی ۴۱۰',
				'head'    => 'دکتر سارا ناصری',
				'beds'    => '۳۰ تخت بستری و ۱۲ تخت NICU',
				'hours'   => '۲۴ ساعته',
				'icon'    => '👶',
				'cat'     => 'بخش‌های تخصصی',
			),
			array(
				'title'   => 'مغز، اعصاب و جراحی ستون فقرات',
				'excerpt' => 'تشخیص و درمان سکته مغزی (کد ۷۲۴)، نوار مغز (EEG)، جراحی دیسک و تومورهای مغزی.',
				'floor'   => 'طبقه پنجم - بال شرقی',
				'phone'   => 'داخلی ۵۱۰',
				'head'    => 'دکتر کامران شهابی',
				'beds'    => '۲۶ تخت بستری و ICU اعصاب',
				'hours'   => '۲۴ ساعته',
				'icon'    => '🧠',
				'cat'     => 'بخش‌های تخصصی',
			),
			array(
				'title'   => 'مراقبت‌های ویژه بزرگسالان (ICU)',
				'excerpt' => 'بخش مراقبت‌های ویژه جنرال و جراحی مجهز به ونتیلاتورهای هوشمند و مانیتورینگ مرکزی.',
				'floor'   => 'طبقه سوم - بال شمالی',
				'phone'   => 'داخلی ۳۵۰',
				'head'    => 'دکتر فرهاد رستگاری',
				'beds'    => '۱۸ تخت ICU ایزوله و استاندارد',
				'hours'   => '۲۴ ساعته شبانه‌روزی',
				'icon'    => '🫀',
				'cat'     => 'اورژانس و ویژه',
			),
			array(
				'title'   => 'تصویربرداری پزشکی (MRI، CT و سونوگرافی)',
				'excerpt' => 'MRI ۱.۵ تسلا کم‌صدا، سی‌تی‌اسکن مولتی‌اسلایس، ماموگرافی دیجیتال و دسترسی آنلاین به تصاویر PACS.',
				'floor'   => 'طبقه زیرهمکف - مرکز پاراکلینیک',
				'phone'   => 'داخلی ۱۵۰',
				'head'    => 'دکتر بهرام شریفی',
				'beds'    => 'پذیرش سرپایی و بستری',
				'hours'   => '۷:۳۰ تا ۲۲:۰۰ (اورژانس ۲۴ ساعته)',
				'icon'    => '🩻',
				'cat'     => 'پاراکلینیک و تشخیصی',
			),
			array(
				'title'   => 'آزمایشگاه پاتوبیولوژی، مولکولی و ژنتیک',
				'excerpt' => 'انجام تمامی آزمایش‌های تخصصی، هورمونی، پاتولوژی و PCR تحت کنترل کیفی روزانه با جواب‌دهی آنلاین.',
				'floor'   => 'طبقه همکف - بال شمالی',
				'phone'   => 'داخلی ۱۲۵',
				'head'    => 'دکتر لیلا محمدی',
				'beds'    => 'پاسخ‌دهی ۲۴ ساعته و نمونه‌گیری در منزل',
				'hours'   => '۲۴ ساعته شبانه‌روزی',
				'icon'    => '🔬',
				'cat'     => 'پاراکلینیک و تشخیصی',
			),
		);

		foreach ( $departments as $idx => $d ) {
			if ( self::post_exists_by_title( $d['title'], 'omid_department' ) ) {
				continue;
			}
			$pid = wp_insert_post( array(
				'post_type'    => 'omid_department',
				'post_title'   => $d['title'],
				'post_excerpt' => $d['excerpt'],
				'post_content' => '<p>' . $d['excerpt'] . '</p><p>این بخش با بهره‌گیری از استانداردهای ملی اعتباربخشی، پروتکل‌های به‌روز ایمنی بیمار و تیم پرستاری و پزشکی مجرب، خدمات تشخیصی و درمانی را به صورت مستمر ارائه می‌دهد.</p>',
				'post_status'  => 'publish',
				'menu_order'   => $idx + 1,
			) );
			if ( $pid && ! is_wp_error( $pid ) ) {
				update_post_meta( $pid, '_omid_dept_floor', $d['floor'] );
				update_post_meta( $pid, '_omid_dept_phone', $d['phone'] );
				update_post_meta( $pid, '_omid_dept_head', $d['head'] );
				update_post_meta( $pid, '_omid_dept_beds', $d['beds'] );
				update_post_meta( $pid, '_omid_dept_hours', $d['hours'] );
				update_post_meta( $pid, '_omid_dept_icon', $d['icon'] );
				wp_set_object_terms( $pid, $d['cat'], 'omid_dept_type' );
			}
		}

		// 2. Doctors Directory
		$doctors = array(
			array(
				'title'    => 'دکتر مریم حسینی',
				'degree'   => 'فوق تخصص قلب و عروق و اینترونشن',
				'code'     => '118420',
				'dept'     => 'قلب و عروق',
				'spec'     => 'قلب و عروق',
				'schedule' => 'شنبه، دوشنبه، چهارشنبه ۹ تا ۱۳',
				'exp'      => '۱۶ سال سابقه بالینی و آنژیوگرافی',
				'langs'    => 'فارسی، انگلیسی',
			),
			array(
				'title'    => 'دکتر امیرحسین مرادی',
				'degree'   => 'متخصص جراحی عمومی و لاپاراسکوپی پیشرفته',
				'code'     => '109355',
				'dept'     => 'جراحی عمومی',
				'spec'     => 'جراحی عمومی',
				'schedule' => 'یکشنبه و سه‌شنبه ۱۰ تا ۱۴',
				'exp'      => '۱۴ سال سابقه جراحی کم‌تهاجمی',
				'langs'    => 'فارسی، انگلیسی، عربی',
			),
			array(
				'title'    => 'دکتر سارا ناصری',
				'degree'   => 'جراح و متخصص زنان، زایمان و نازایی',
				'code'     => '132910',
				'dept'     => 'زنان و زایمان',
				'spec'     => 'زنان و زایمان',
				'schedule' => 'شنبه تا سه‌شنبه ۱۶ تا ۲۰',
				'exp'      => '۱۲ سال سابقه تخصصی بارداری پرخطر',
				'langs'    => 'فارسی، انگلیسی',
			),
			array(
				'title'    => 'دکتر کامران شهابی',
				'degree'   => 'فوق تخصص جراحی مغز، اعصاب و ستون فقرات',
				'code'     => '102480',
				'dept'     => 'مغز و اعصاب',
				'spec'     => 'مغز و اعصاب',
				'schedule' => 'دوشنبه و چهارشنبه ۱۵ تا ۱۹',
				'exp'      => '۱۹ سال سابقه جراحی میکروسکوپی',
				'langs'    => 'فارسی، انگلیسی، آلمانی',
			),
			array(
				'title'    => 'دکتر رضا کریمی',
				'degree'   => 'متخصص طب اورژانس و مدیریت بحران',
				'code'     => '141780',
				'dept'     => 'اورژانس شبانه‌روزی',
				'spec'     => 'طب اورژانس',
				'schedule' => 'پایش و حضور شبانه‌روزی در بخش اورژانس',
				'exp'      => '۱۱ سال سابقه طب اورژانس و تروما',
				'langs'    => 'فارسی، انگلیسی',
			),
			array(
				'title'    => 'دکتر بهرام شریفی',
				'degree'   => 'متخصص رادیولوژی و تصویربرداری مداخله‌ای',
				'code'     => '125610',
				'dept'     => 'تصویربرداری پزشکی',
				'spec'     => 'رادیولوژی',
				'schedule' => 'شنبه تا پنجشنبه ۸ تا ۱۴',
				'exp'      => '۱۵ سال سابقه MRI و CT تخصصی',
				'langs'    => 'فارسی، انگلیسی',
			),
			array(
				'title'    => 'دکتر نیلوفر رادمنش',
				'degree'   => 'فوق تخصص گوارش، کبد و آندوسکوپی',
				'code'     => '137845',
				'dept'     => 'داخلی و گوارش',
				'spec'     => 'داخلی و گوارش',
				'schedule' => 'یکشنبه، سه‌شنبه، پنجشنبه ۹ تا ۱۳',
				'exp'      => '۱۳ سال سابقه آندوسکوپی و کولونوسکوپی',
				'langs'    => 'فارسی، انگلیسی',
			),
			array(
				'title'    => 'دکتر فرهاد رستگاری',
				'degree'   => 'فوق تخصص مراقبت‌های ویژه (ICU) و بیهوشی',
				'code'     => '114290',
				'dept'     => 'مراقبت‌های ویژه ICU',
				'spec'     => 'مراقبت‌های ویژه',
				'schedule' => 'پایش مستمر بخش‌های ویژه و مشاوره پیش از عمل',
				'exp'      => '۱۷ سال سابقه بیهوشی و ICU',
				'langs'    => 'فارسی، انگلیسی',
			),
		);

		foreach ( $doctors as $idx => $doc ) {
			if ( self::post_exists_by_title( $doc['title'], 'omid_doctor' ) ) {
				continue;
			}
			$pid = wp_insert_post( array(
				'post_type'    => 'omid_doctor',
				'post_title'   => $doc['title'],
				'post_excerpt' => $doc['degree'],
				'post_content' => '<p>' . $doc['title'] . '، ' . $doc['degree'] . ' با ' . $doc['exp'] . ' و عضو هیئت درمان بیمارستان تخصصی و فوق تخصصی امید.</p><p>امکان رزرو نوبت ویزیت کلینیک و مشاوره تخصصی از طریق سامانه نوبت‌دهی آنلاین بیمارستان فراهم است.</p>',
				'post_status'  => 'publish',
				'menu_order'   => $idx + 1,
			) );
			if ( $pid && ! is_wp_error( $pid ) ) {
				update_post_meta( $pid, '_omid_degree', $doc['degree'] );
				update_post_meta( $pid, '_omid_medical_code', $doc['code'] );
				update_post_meta( $pid, '_omid_dept_name', $doc['dept'] );
				update_post_meta( $pid, '_omid_schedule', $doc['schedule'] );
				update_post_meta( $pid, '_omid_experience', $doc['exp'] );
				update_post_meta( $pid, '_omid_languages', $doc['langs'] );
				update_post_meta( $pid, '_omid_accepting', 'yes' );
				wp_set_object_terms( $pid, $doc['spec'], 'omid_specialty' );
			}
		}

		// 3. Accreditation Standards
		$standards = array(
			array(
				'title'      => 'شناسایی صحیح بیمار با دو شناسه پیش از هر اقدام درمانی',
				'code'       => 'PS-01.01',
				'level'      => 'الزامی',
				'score'      => 98,
				'owner'      => 'کمیته ایمنی بیمار',
				'status'     => 'completed',
				'axis'       => 'ایمنی بیمار',
				'audit_date' => '۱۴۰۵/۰۹/۰۵',
				'evidences'  => 9,
				'plan'       => 'اجرای ۱۰۰٪ دستبند بارکددار در تمامی بخش‌های بستری و پاراکلینیک.',
			),
			array(
				'title'      => 'اجرای چک‌لیست ایمنی جراحی سازمان جهانی بهداشت (WHO)',
				'code'       => 'PS-01.08',
				'level'      => 'الزامی',
				'score'      => 95,
				'owner'      => 'کمیته اتاق عمل و ایمنی بیمار',
				'status'     => 'completed',
				'axis'       => 'ایمنی بیمار',
				'audit_date' => '۱۴۰۵/۰۹/۰۸',
				'evidences'  => 11,
				'plan'       => 'ثبت الکترونیک Time-Out پیش از برش جراحی در HIS.',
			),
			array(
				'title'      => 'رعایت پنج موقعیت بهداشت دست و پایش عفونت‌های بیمارستانی',
				'code'       => 'IPC-02.04',
				'level'      => 'الزامی',
				'score'      => 93,
				'owner'      => 'واحد پیشگیری و کنترل عفونت',
				'status'     => 'completed',
				'axis'       => 'کنترل عفونت',
				'audit_date' => '۱۴۰۵/۰۹/۰۲',
				'evidences'  => 14,
				'plan'       => 'ارزیابی ماهانه نرخ انطباق بهداشت دست در بخش‌های ویژه.',
			),
			array(
				'title'      => 'مدیریت ایمن داروهای پرخطر (High-Alert) و LASA',
				'code'       => 'MM-03.02',
				'level'      => 'الزامی',
				'score'      => 89,
				'owner'      => 'کمیته دارو، درمان و تجهیزات پزشکی',
				'status'     => 'in_progress',
				'axis'       => 'مدیریت دارو',
				'audit_date' => '۱۴۰۵/۰۹/۱۰',
				'evidences'  => 7,
				'plan'       => 'تکمیل چک دوگانه دیجیتال در شیفت شب بخش جراحی.',
			),
			array(
				'title'      => 'مستندسازی کامل پرونده الکترونیک و محرمانگی اطلاعات سلامت',
				'code'       => 'HIM-04.01',
				'level'      => 'اساسی',
				'score'      => 96,
				'owner'      => 'مدیریت اطلاعات سلامت و فناوری اطلاعات',
				'status'     => 'completed',
				'axis'       => 'مدیریت اطلاعات',
				'audit_date' => '۱۴۰۵/۰۸/۲۸',
				'evidences'  => 10,
				'plan'       => 'پایش دسترسی نقش‌محور (RBAC) و بکاپ رمزنگاری‌شده روزانه.',
			),
			array(
				'title'      => 'اخذ رضایت آگاهانه و استقرار منشور حقوق گیرنده خدمت',
				'code'       => 'PR-05.01',
				'level'      => 'اساسی',
				'score'      => 97,
				'owner'      => 'واحد رسیدگی به شکایات و حقوق بیمار',
				'status'     => 'completed',
				'axis'       => 'حقوق بیمار',
				'audit_date' => '۱۴۰۵/۰۹/۰۱',
				'evidences'  => 8,
				'plan'       => 'پاسخ‌دهی حداکثر ۴۸ ساعته به پیام‌های ثبت‌شده در سامانه صدای بیمار.',
			),
			array(
				'title'      => 'آمادگی پاسخ به بحران، بلایا و کدهای اضطراری (۹۹ / ۲۴۷ / ۷۲۴)',
				'code'       => 'EM-06.03',
				'level'      => 'الزامی',
				'score'      => 91,
				'owner'      => 'کمیته بحران و پدافند غیرعامل',
				'status'     => 'in_progress',
				'axis'       => 'مدیریت و رهبری',
				'audit_date' => '۱۴۰۵/۰۹/۱۱',
				'evidences'  => 12,
				'plan'       => 'برگزاری مانور فصلی تخلیه اضطراری و زمان‌سنجی کد احیا.',
			),
			array(
				'title'      => 'نگهداری پیشگیرانه (PM) و کالیبراسیون سالانه تجهیزات پزشکی',
				'code'       => 'FMS-07.02',
				'level'      => 'پیشرفته',
				'score'      => 94,
				'owner'      => 'واحد مهندسی پزشکی',
				'status'     => 'completed',
				'axis'       => 'مدیریت و رهبری',
				'audit_date' => '۱۴۰۵/۰۸/۲۵',
				'evidences'  => 15,
				'plan'       => 'نصب برچسب QR شناسنامه و تاریخ کالیبراسیون روی تمامی دستگاه‌های حیاتی.',
			),
		);

		foreach ( $standards as $st ) {
			if ( self::post_exists_by_title( $st['title'], 'omid_accreditation' ) ) {
				continue;
			}
			$pid = wp_insert_post( array(
				'post_type'    => 'omid_accreditation',
				'post_title'   => $st['title'],
				'post_excerpt' => 'کد سنجه ' . $st['code'] . ' — سطح ' . $st['level'] . ' — مسئول: ' . $st['owner'],
				'post_content' => '<p>سنجه اعتباربخشی <strong>' . $st['code'] . '</strong> در محور «' . $st['axis'] . '» تحت پایش مستمر ' . $st['owner'] . ' قرار دارد.</p><p><strong>برنامه اقدام و پایش:</strong> ' . $st['plan'] . '</p>',
				'post_status'  => 'publish',
			) );
			if ( $pid && ! is_wp_error( $pid ) ) {
				update_post_meta( $pid, '_omid_acc_code', $st['code'] );
				update_post_meta( $pid, '_omid_acc_level', $st['level'] );
				update_post_meta( $pid, '_omid_acc_score', $st['score'] );
				update_post_meta( $pid, '_omid_acc_owner', $st['owner'] );
				update_post_meta( $pid, '_omid_acc_status', $st['status'] );
				update_post_meta( $pid, '_omid_acc_audit_date', $st['audit_date'] );
				update_post_meta( $pid, '_omid_acc_evidences', $st['evidences'] );
				update_post_meta( $pid, '_omid_acc_action_plan', $st['plan'] );
				wp_set_object_terms( $pid, $st['axis'], 'omid_acc_axis' );
			}
		}

		// 4. Paraclinical & Diagnostic Services
		$services = array(
			array(
				'title'      => 'جواب‌دهی آنلاین آزمایشگاه و نمونه‌گیری در منزل',
				'excerpt'    => 'انجام کلیه آزمایش‌های تخصصی، ژنتیک و پاتولوژی با امکان دریافت نسخه PDF جواب از پورتال بیمار.',
				'icon'       => '🧪',
				'turnaround' => '۲ الی ۲۴ ساعت',
				'insurance'  => 'کلیه بیمه‌های پایه و تکمیلی',
				'prep'       => 'برای آزمایش‌های قند و چربی خون، ۸ تا ۱۲ ساعت ناشتایی (مصرف آب مجاز است) ضروری است.',
			),
			array(
				'title'      => 'تصویربرداری MRI، سی‌تی‌اسکن و PACS آنلاین',
				'excerpt'    => 'دستگاه‌های کم‌اشعه و مدرن همراه با گزارش رادیولوژیست و مشاهده آنلاین کلیشه تصاویر.',
				'icon'       => '🩻',
				'turnaround' => 'گزارش رسمی ظرف ۲۴ ساعت',
				'insurance'  => 'طرف قرارداد بیمه‌های پایه و تکمیلی',
				'prep'       => 'همراه داشتن نسخه پزشک، سوابق تصویربرداری قبلی و عدم همراه داشتن اشیاء فلزی در MRI.',
			),
			array(
				'title'      => 'آندوسکوپی و کولونوسکوپی بدون درد',
				'excerpt'    => 'انجام پروسیجرهای تشخیصی و درمانی گوارش تحت آرام‌بخشی ایمن با حضور متخصص بیهوشی.',
				'icon'       => '🔎',
				'turnaround' => 'تحویل گزارش بلافاصله پس از ریکاوری',
				'insurance'  => 'تحت پوشش بیمه‌های پایه و تکمیلی',
				'prep'       => 'رعایت رژیم پاکسازی ۲۴ ساعت پیش از کولونوسکوپی و همراه داشتن یک نفر همراه.',
			),
			array(
				'title'      => 'چکاپ کامل سلامت و طب پیشگیری',
				'excerpt'    => 'پکیج‌های تخصصی چکاپ قلب، بانوان، آقایان و مدیران شامل آزمایش، اکو، سونوگرافی و ویزیت فوق‌تخصص.',
				'icon'       => '📋',
				'turnaround' => 'انجام کامل در یک نیم‌روز',
				'insurance'  => 'بیمه تکمیلی و تعرفه پکیج سازمانی',
				'prep'       => 'مراجعه ساعت ۸ صبح به صورت ناشتا با هماهنگی قبلی واحد پذیرش چکاپ.',
			),
		);

		foreach ( $services as $idx => $sv ) {
			if ( self::post_exists_by_title( $sv['title'], 'omid_service' ) ) {
				continue;
			}
			$pid = wp_insert_post( array(
				'post_type'    => 'omid_service',
				'post_title'   => $sv['title'],
				'post_excerpt' => $sv['excerpt'],
				'post_content' => '<p>' . $sv['excerpt'] . '</p><p><strong>آمادگی پیش از مراجعه:</strong> ' . $sv['prep'] . '</p>',
				'post_status'  => 'publish',
				'menu_order'   => $idx + 1,
			) );
			if ( $pid && ! is_wp_error( $pid ) ) {
				update_post_meta( $pid, '_omid_svc_icon', $sv['icon'] );
				update_post_meta( $pid, '_omid_svc_turnaround', $sv['turnaround'] );
				update_post_meta( $pid, '_omid_svc_insurance', $sv['insurance'] );
				update_post_meta( $pid, '_omid_svc_prep', $sv['prep'] );
			}
		}

		// 5. Patient Guide FAQs
		$faqs = array(
			array(
				'q' => 'مدارک مورد نیاز برای پذیرش بستری در بیمارستان امید چیست؟',
				'a' => 'اصل کارت ملی یا شناسنامه بیمار، دفترچه یا کد بیمه پایه و معرفی‌نامه آنلاین بیمه تکمیلی، دستور بستری پزشک معالج و سوابق آزمایش‌ها و تصویربرداری‌های قبلی.',
			),
			array(
				'q' => 'چگونه می‌توانم وضعیت نوبت اینترنتی خود را پیگیری کنم؟',
				'a' => 'بلافاصله پس از ثبت نوبت در سایت، یک کد پیگیری اختصاصی (با پیشوند OMD) به شما نمایش داده می‌شود. در بخش «پیگیری نوبت» همین صفحه، با وارد کردن کد پیگیری یا شماره موبایل می‌توانید وضعیت تایید و یادداشت پذیرش را مشاهده کنید.',
			),
			array(
				'q' => 'ساعات ملاقات بیماران بستری و بخش‌های ویژه چگونه است؟',
				'a' => 'ساعات ملاقات بخش‌های عمومی همه‌روزه از ساعت ۱۵:۰۰ تا ۱۷:۰۰ و بخش‌های ویژه (ICU/CCU) از ساعت ۱۵:۳۰ تا ۱۶:۳۰ با رعایت کامل پروتکل‌های کنترل عفونت است.',
			),
			array(
				'q' => 'آیا امکان پذیرش بیماران بین‌الملل (IPD) و ترجمه مدارک وجود دارد؟',
				'a' => 'بله، واحد بیماران بین‌الملل (IPD) بیمارستان امید دارای مجوز رسمی بوده و خدمات مترجم اختصاصی (عربی و انگلیسی)، برآورد هزینه پیش از سفر، ترانسفر و پیگیری پس از ترخیص ارائه می‌دهد.',
			),
			array(
				'q' => 'چگونه می‌توانم شکایت، پیشنهاد یا قدردانی خود را ثبت کنم؟',
				'a' => 'از طریق بخش «صدای بیمار و حقوق گیرنده خدمت» در پایین صفحه اصلی، پیام شما مستقیماً به دفتر بهبود کیفیت و رسیدگی به شکایات ارسال و با کد رهگیری پیگیری می‌شود.',
			),
		);

		foreach ( $faqs as $idx => $fq ) {
			if ( self::post_exists_by_title( $fq['q'], 'omid_faq' ) ) {
				continue;
			}
			wp_insert_post( array(
				'post_type'    => 'omid_faq',
				'post_title'   => $fq['q'],
				'post_content' => '<p>' . $fq['a'] . '</p>',
				'post_status'  => 'publish',
				'menu_order'   => $idx + 1,
			) );
		}

		// 6. News & Patient Education
		$news_items = array(
			array(
				'title'   => 'کسب گواهی اعتباربخشی درجه یک عالی در ارزیابی ملی بیمارستان‌ها',
				'excerpt' => 'بیمارستان تخصصی امید با کسب میانگین انطباق بالای ۹۴٪ در سنجه‌های ایمنی بیمار و کیفیت درمان موفق به دریافت درجه یک عالی شد.',
				'content' => '<p>در پی ارزیابی جامع تیم ممیزی اعتباربخشی، بیمارستان تخصصی و فوق تخصصی امید در محورهای ایمنی بیمار، کنترل عفونت، مدیریت دارو و حقوق گیرنده خدمت بالاترین امتیاز را کسب کرد.</p>',
			),
			array(
				'title'   => 'راه‌اندازی بخش آنژیوگرافی دیجیتال و مراقبت‌های ویژه قلبی نسل جدید',
				'excerpt' => 'دستگاه کت‌لب کم‌اشعه با دقت تصویربرداری بالا در طبقه دوم بال شرقی بیمارستان امید به بهره‌برداری رسید.',
				'content' => '<p>با هدف کاهش زمان طلایی رسیدگی به بیماران سکته قلبی حاد (کد ۲۴۷)، بخش کت‌لب و CCU بیمارستان امید به پیشرفته‌ترین سیستم آنژیوگرافی دیجیتال مجهز شد.</p>',
			),
			array(
				'title'   => 'راهنمای کامل آمادگی بیماران پیش از عمل جراحی و ایمنی بیهوشی',
				'excerpt' => 'توصیه‌های کلیدی متخصصین بیهوشی درباره ناشتایی، داروهای مصرفی روزانه و مدارک لازم پیش از مراجعه به بلوک جراحی.',
				'content' => '<p>رعایت ۸ ساعت ناشتایی، اطلاع‌رسانی دقیق داروهای رقیق‌کننده خون به پزشک بیهوشی و همراه داشتن لیست حساسیت‌های دارویی، کلید یک جراحی کاملاً ایمن است.</p>',
			),
		);

		foreach ( $news_items as $ni ) {
			if ( self::post_exists_by_title( $ni['title'], 'post' ) ) {
				continue;
			}
			wp_insert_post( array(
				'post_type'    => 'post',
				'post_title'   => $ni['title'],
				'post_excerpt' => $ni['excerpt'],
				'post_content' => $ni['content'],
				'post_status'  => 'publish',
			) );
		}
	}
}
