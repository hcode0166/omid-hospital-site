<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_CPT {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_action( 'init', array( __CLASS__, 'register_taxonomies' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_boxes' ) );

		// Admin list columns for cleaner hospital CMS management
		add_filter( 'manage_omid_doctor_posts_columns', array( __CLASS__, 'doctor_columns' ) );
		add_action( 'manage_omid_doctor_posts_custom_column', array( __CLASS__, 'doctor_column_data' ), 10, 2 );
		add_filter( 'manage_omid_accreditation_posts_columns', array( __CLASS__, 'acc_columns' ) );
		add_action( 'manage_omid_accreditation_posts_custom_column', array( __CLASS__, 'acc_column_data' ), 10, 2 );
		add_filter( 'manage_omid_department_posts_columns', array( __CLASS__, 'dept_columns' ) );
		add_action( 'manage_omid_department_posts_custom_column', array( __CLASS__, 'dept_column_data' ), 10, 2 );
	}

	public static function register_post_types() {
		register_post_type( 'omid_department', array(
			'labels'       => array(
				'name'          => 'بخش‌ها و کلینیک‌ها',
				'singular_name' => 'بخش درمانی',
				'add_new_item'  => 'افزودن بخش جدید',
				'edit_item'     => 'ویرایش بخش',
				'all_items'     => 'همه بخش‌ها',
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'departments' ),
			'menu_icon'    => 'dashicons-building',
			'menu_position'=> 21,
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			'show_in_rest' => true,
		) );

		register_post_type( 'omid_doctor', array(
			'labels'       => array(
				'name'          => 'پزشکان بیمارستان',
				'singular_name' => 'پزشک',
				'add_new_item'  => 'افزودن پزشک جدید',
				'edit_item'     => 'ویرایش پزشک',
				'all_items'     => 'همه پزشکان',
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'doctors' ),
			'menu_icon'    => 'dashicons-id',
			'menu_position'=> 22,
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			'show_in_rest' => true,
		) );

		register_post_type( 'omid_accreditation', array(
			'labels'       => array(
				'name'          => 'اعتباربخشی و استانداردها',
				'singular_name' => 'سنجه اعتباربخشی',
				'add_new_item'  => 'افزودن سنجه اعتباربخشی',
				'edit_item'     => 'ویرایش سنجه',
				'all_items'     => 'همه سنجه‌ها',
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'accreditation' ),
			'menu_icon'    => 'dashicons-awards',
			'menu_position'=> 23,
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'show_in_rest' => true,
		) );

		register_post_type( 'omid_service', array(
			'labels'       => array(
				'name'          => 'خدمات درمانی و پاراکلینیک',
				'singular_name' => 'خدمت درمانی',
				'add_new_item'  => 'افزودن خدمت جدید',
				'edit_item'     => 'ویرایش خدمت',
				'all_items'     => 'همه خدمات',
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'services' ),
			'menu_icon'    => 'dashicons-plus-alt',
			'menu_position'=> 24,
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			'show_in_rest' => true,
		) );

		register_post_type( 'omid_faq', array(
			'labels'       => array(
				'name'          => 'راهنمای بیمار و سوالات متداول',
				'singular_name' => 'سوال متداول',
				'add_new_item'  => 'افزودن راهنما / سوال',
				'edit_item'     => 'ویرایش راهنما',
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_icon'    => 'dashicons-editor-help',
			'menu_position'=> 25,
			'supports'     => array( 'title', 'editor', 'page-attributes' ),
			'show_in_rest' => true,
		) );
	}

	public static function register_taxonomies() {
		register_taxonomy( 'omid_specialty', 'omid_doctor', array(
			'label'        => 'تخصص‌های پزشکی',
			'hierarchical' => true,
			'rewrite'      => array( 'slug' => 'specialty' ),
			'show_in_rest' => true,
		) );

		register_taxonomy( 'omid_dept_type', 'omid_department', array(
			'label'        => 'دسته‌بندی بخش',
			'hierarchical' => true,
			'rewrite'      => array( 'slug' => 'department-type' ),
			'show_in_rest' => true,
		) );

		register_taxonomy( 'omid_acc_axis', 'omid_accreditation', array(
			'label'        => 'محورهای اعتباربخشی',
			'hierarchical' => true,
			'rewrite'      => array( 'slug' => 'accreditation-axis' ),
			'show_in_rest' => true,
		) );

		register_taxonomy( 'omid_faq_cat', 'omid_faq', array(
			'label'        => 'دسته راهنمای بیمار',
			'hierarchical' => true,
			'show_in_rest' => true,
		) );
	}

	public static function add_meta_boxes() {
		add_meta_box( 'omid_doctor_meta', 'اطلاعات تخصصی و برنامه حضور پزشک', array( __CLASS__, 'render_doctor_meta' ), 'omid_doctor', 'normal', 'high' );
		add_meta_box( 'omid_dept_meta', 'مشخصات بخش بیمارستانی', array( __CLASS__, 'render_dept_meta' ), 'omid_department', 'normal', 'high' );
		add_meta_box( 'omid_acc_meta', 'جزئیات سنجه، امتیاز و ممیزی اعتباربخشی', array( __CLASS__, 'render_acc_meta' ), 'omid_accreditation', 'normal', 'high' );
		add_meta_box( 'omid_service_meta', 'جزئیات خدمت درمانی و آمادگی بیمار', array( __CLASS__, 'render_service_meta' ), 'omid_service', 'normal', 'high' );
	}

	public static function render_doctor_meta( $post ) {
		wp_nonce_field( 'omid_save_meta', 'omid_meta_nonce' );
		$medical_code = get_post_meta( $post->ID, '_omid_medical_code', true );
		$degree       = get_post_meta( $post->ID, '_omid_degree', true );
		$schedule     = get_post_meta( $post->ID, '_omid_schedule', true );
		$dept_name    = get_post_meta( $post->ID, '_omid_dept_name', true );
		$experience   = get_post_meta( $post->ID, '_omid_experience', true );
		$languages    = get_post_meta( $post->ID, '_omid_languages', true );
		$accepting    = get_post_meta( $post->ID, '_omid_accepting', true );
		?>
		<div class="omid-form-grid" style="direction:rtl;">
			<div class="omid-field">
				<label>کد نظام پزشکی</label>
				<input type="text" dir="ltr" name="omid_medical_code" value="<?php echo esc_attr( $medical_code ); ?>" placeholder="مثلاً 145280" />
			</div>
			<div class="omid-field">
				<label>درجه علمی / فوق‌تخصص</label>
				<input type="text" name="omid_degree" value="<?php echo esc_attr( $degree ); ?>" placeholder="فوق تخصص قلب و عروق" />
			</div>
			<div class="omid-field">
				<label>بخش / کلینیک مرتبط</label>
				<input type="text" name="omid_dept_name" value="<?php echo esc_attr( $dept_name ); ?>" placeholder="کلینیک قلب و آنژیوگرافی" />
			</div>
			<div class="omid-field">
				<label>روزها و ساعات حضور</label>
				<input type="text" name="omid_schedule" value="<?php echo esc_attr( $schedule ); ?>" placeholder="شنبه، دوشنبه، چهارشنبه ۹ تا ۱۳" />
			</div>
			<div class="omid-field">
				<label>سابقه فعالیت بالینی</label>
				<input type="text" name="omid_experience" value="<?php echo esc_attr( $experience ); ?>" placeholder="۱۶ سال سابقه تخصصی" />
			</div>
			<div class="omid-field">
				<label>زبان‌های مسلط (برای بیماران بین‌الملل IPD)</label>
				<input type="text" name="omid_languages" value="<?php echo esc_attr( $languages ); ?>" placeholder="فارسی، انگلیسی، عربی" />
			</div>
			<div class="omid-field">
				<label>وضعیت پذیرش نوبت آنلاین</label>
				<select name="omid_accepting">
					<option value="yes" <?php selected( $accepting ?: 'yes', 'yes' ); ?>>فعال — پذیرش نوبت آنلاین</option>
					<option value="no" <?php selected( $accepting, 'no' ); ?>>فقط ارجاع داخلی / بستری</option>
				</select>
			</div>
		</div>
		<?php
	}

	public static function render_dept_meta( $post ) {
		wp_nonce_field( 'omid_save_meta', 'omid_meta_nonce' );
		$floor   = get_post_meta( $post->ID, '_omid_dept_floor', true );
		$phone   = get_post_meta( $post->ID, '_omid_dept_phone', true );
		$head    = get_post_meta( $post->ID, '_omid_dept_head', true );
		$beds    = get_post_meta( $post->ID, '_omid_dept_beds', true );
		$icon    = get_post_meta( $post->ID, '_omid_dept_icon', true );
		$hours   = get_post_meta( $post->ID, '_omid_dept_hours', true );
		?>
		<div class="omid-form-grid" style="direction:rtl;">
			<div class="omid-field">
				<label>طبقه / موقعیت در بیمارستان</label>
				<input type="text" name="omid_dept_floor" value="<?php echo esc_attr( $floor ); ?>" placeholder="طبقه دوم - بال شرقی" />
			</div>
			<div class="omid-field">
				<label>تلفن داخلی</label>
				<input type="text" name="omid_dept_phone" value="<?php echo esc_attr( $phone ); ?>" placeholder="داخلی ۲۱۰" />
			</div>
			<div class="omid-field">
				<label>رئیس بخش / سرپرستار</label>
				<input type="text" name="omid_dept_head" value="<?php echo esc_attr( $head ); ?>" />
			</div>
			<div class="omid-field">
				<label>ظرفیت تخت / پذیرش</label>
				<input type="text" name="omid_dept_beds" value="<?php echo esc_attr( $beds ); ?>" placeholder="۳۲ تخت فعال" />
			</div>
			<div class="omid-field">
				<label>ساعات فعالیت</label>
				<input type="text" name="omid_dept_hours" value="<?php echo esc_attr( $hours ); ?>" placeholder="۲۴ ساعته شبانه‌روزی" />
			</div>
			<div class="omid-field">
				<label>نماد / آیکون بخش</label>
				<input type="text" name="omid_dept_icon" value="<?php echo esc_attr( $icon ); ?>" placeholder="🏥" />
			</div>
		</div>
		<?php
	}

	public static function render_acc_meta( $post ) {
		wp_nonce_field( 'omid_save_meta', 'omid_meta_nonce' );
		$code        = get_post_meta( $post->ID, '_omid_acc_code', true );
		$level       = get_post_meta( $post->ID, '_omid_acc_level', true );
		$score       = get_post_meta( $post->ID, '_omid_acc_score', true );
		$owner       = get_post_meta( $post->ID, '_omid_acc_owner', true );
		$status      = get_post_meta( $post->ID, '_omid_acc_status', true );
		$audit_date  = get_post_meta( $post->ID, '_omid_acc_audit_date', true );
		$evidences   = get_post_meta( $post->ID, '_omid_acc_evidences', true );
		$action_plan = get_post_meta( $post->ID, '_omid_acc_action_plan', true );
		?>
		<div class="omid-form-grid" style="direction:rtl;">
			<div class="omid-field">
				<label>کد استاندارد / سنجه</label>
				<input type="text" dir="ltr" name="omid_acc_code" value="<?php echo esc_attr( $code ); ?>" placeholder="PS-01.02" />
			</div>
			<div class="omid-field">
				<label>سطح سنجه</label>
				<select name="omid_acc_level">
					<option value="الزامی" <?php selected( $level, 'الزامی' ); ?>>الزامی (Mandatory)</option>
					<option value="اساسی" <?php selected( $level, 'اساسی' ); ?>>اساسی (Core)</option>
					<option value="پیشرفته" <?php selected( $level, 'پیشرفته' ); ?>>پیشرفته (Advanced)</option>
				</select>
			</div>
			<div class="omid-field">
				<label>درصد تحقق (۰ تا ۱۰۰)</label>
				<input type="number" min="0" max="100" name="omid_acc_score" value="<?php echo esc_attr( $score !== '' ? $score : 90 ); ?>" />
			</div>
			<div class="omid-field">
				<label>مسئول پیگیری / کمیته</label>
				<input type="text" name="omid_acc_owner" value="<?php echo esc_attr( $owner ); ?>" placeholder="دفتر بهبود کیفیت و ایمنی بیمار" />
			</div>
			<div class="omid-field">
				<label>وضعیت ممیزی داخلی</label>
				<select name="omid_acc_status">
					<option value="completed" <?php selected( $status, 'completed' ); ?>>تکمیل‌شده و مستند</option>
					<option value="in_progress" <?php selected( $status, 'in_progress' ); ?>>در حال اقدام اصلاحی</option>
					<option value="attention" <?php selected( $status, 'attention' ); ?>>نیازمند توجه فوری</option>
				</select>
			</div>
			<div class="omid-field">
				<label>تاریخ آخرین ممیزی داخلی</label>
				<input type="text" name="omid_acc_audit_date" value="<?php echo esc_attr( $audit_date ); ?>" placeholder="۱۴۰۵/۰۹/۱۰" />
			</div>
			<div class="omid-field">
				<label>تعداد مستندات و شواهد بارگذاری‌شده</label>
				<input type="number" min="0" name="omid_acc_evidences" value="<?php echo esc_attr( $evidences !== '' ? $evidences : 4 ); ?>" />
			</div>
		</div>
		<div class="omid-field" style="direction:rtl;margin-top:14px;">
			<label>برنامه اقدام اصلاحی / یادداشت ممیز</label>
			<textarea name="omid_acc_action_plan" rows="3" placeholder="توضیحات ممیزی و اقدامات اصلاحی جهت ارتقای امتیاز..."><?php echo esc_textarea( $action_plan ); ?></textarea>
		</div>
		<?php
	}

	public static function render_service_meta( $post ) {
		wp_nonce_field( 'omid_save_meta', 'omid_meta_nonce' );
		$icon       = get_post_meta( $post->ID, '_omid_svc_icon', true );
		$turnaround = get_post_meta( $post->ID, '_omid_svc_turnaround', true );
		$insurance  = get_post_meta( $post->ID, '_omid_svc_insurance', true );
		$prep       = get_post_meta( $post->ID, '_omid_svc_prep', true );
		?>
		<div class="omid-form-grid" style="direction:rtl;">
			<div class="omid-field">
				<label>نماد / آیکون خدمت</label>
				<input type="text" name="omid_svc_icon" value="<?php echo esc_attr( $icon ); ?>" placeholder="🔬" />
			</div>
			<div class="omid-field">
				<label>زمان آماده شدن جواب / مدت انجام</label>
				<input type="text" name="omid_svc_turnaround" value="<?php echo esc_attr( $turnaround ); ?>" placeholder="حداکثر ۲۴ ساعت (جواب‌دهی آنلاین)" />
			</div>
			<div class="omid-field">
				<label>پوشش بیمه‌ای</label>
				<input type="text" name="omid_svc_insurance" value="<?php echo esc_attr( $insurance ); ?>" placeholder="تحت پوشش بیمه‌های پایه و تکمیلی" />
			</div>
		</div>
		<div class="omid-field" style="direction:rtl;margin-top:14px;">
			<label>آمادگی‌های لازم بیمار پیش از مراجعه</label>
			<textarea name="omid_svc_prep" rows="3" placeholder="ناشتایی ۸ ساعته، همراه داشتن نسخه و کارت ملی..."><?php echo esc_textarea( $prep ); ?></textarea>
		</div>
		<?php
	}

	public static function save_meta_boxes( $post_id ) {
		if ( ! isset( $_POST['omid_meta_nonce'] ) || ! wp_verify_nonce( $_POST['omid_meta_nonce'], 'omid_save_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$text_map = array(
			'omid_medical_code'  => '_omid_medical_code',
			'omid_degree'        => '_omid_degree',
			'omid_dept_name'     => '_omid_dept_name',
			'omid_schedule'      => '_omid_schedule',
			'omid_experience'    => '_omid_experience',
			'omid_languages'     => '_omid_languages',
			'omid_accepting'     => '_omid_accepting',
			'omid_dept_floor'    => '_omid_dept_floor',
			'omid_dept_phone'    => '_omid_dept_phone',
			'omid_dept_head'     => '_omid_dept_head',
			'omid_dept_beds'     => '_omid_dept_beds',
			'omid_dept_hours'    => '_omid_dept_hours',
			'omid_dept_icon'     => '_omid_dept_icon',
			'omid_acc_code'      => '_omid_acc_code',
			'omid_acc_level'     => '_omid_acc_level',
			'omid_acc_score'     => '_omid_acc_score',
			'omid_acc_owner'     => '_omid_acc_owner',
			'omid_acc_status'    => '_omid_acc_status',
			'omid_acc_audit_date'=> '_omid_acc_audit_date',
			'omid_acc_evidences' => '_omid_acc_evidences',
			'omid_svc_icon'      => '_omid_svc_icon',
			'omid_svc_turnaround'=> '_omid_svc_turnaround',
			'omid_svc_insurance' => '_omid_svc_insurance',
		);

		foreach ( $text_map as $field => $meta_key ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
			}
		}

		$textarea_map = array(
			'omid_acc_action_plan' => '_omid_acc_action_plan',
			'omid_svc_prep'        => '_omid_svc_prep',
		);
		foreach ( $textarea_map as $field => $meta_key ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $meta_key, sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) );
			}
		}
	}

	public static function doctor_columns( $cols ) {
		return array(
			'cb'       => $cols['cb'],
			'title'    => 'نام پزشک',
			'degree'   => 'تخصص / درجه علمی',
			'dept'     => 'بخش مرتبط',
			'med_code' => 'نظام پزشکی',
			'schedule' => 'برنامه حضور',
		);
	}

	public static function doctor_column_data( $col, $post_id ) {
		if ( 'degree' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_degree', true ) ?: '—' );
		if ( 'dept' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_dept_name', true ) ?: '—' );
		if ( 'med_code' === $col ) echo '<code>' . esc_html( get_post_meta( $post_id, '_omid_medical_code', true ) ?: '—' ) . '</code>';
		if ( 'schedule' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_schedule', true ) ?: '—' );
	}

	public static function dept_columns( $cols ) {
		return array(
			'cb'    => $cols['cb'],
			'title' => 'نام بخش',
			'head'  => 'مسئول بخش',
			'floor' => 'طبقه / موقعیت',
			'phone' => 'داخلی',
			'beds'  => 'ظرفیت',
		);
	}

	public static function dept_column_data( $col, $post_id ) {
		if ( 'head' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_dept_head', true ) ?: '—' );
		if ( 'floor' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_dept_floor', true ) ?: '—' );
		if ( 'phone' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_dept_phone', true ) ?: '—' );
		if ( 'beds' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_dept_beds', true ) ?: '—' );
	}

	public static function acc_columns( $cols ) {
		return array(
			'cb'       => $cols['cb'],
			'acc_code' => 'کد سنجه',
			'title'    => 'عنوان استاندارد / سنجه',
			'level'    => 'سطح',
			'score'    => 'درصد تحقق',
			'owner'    => 'مسئول پیگیری',
			'status'   => 'وضعیت ممیزی',
		);
	}

	public static function acc_column_data( $col, $post_id ) {
		if ( 'acc_code' === $col ) echo '<code>' . esc_html( get_post_meta( $post_id, '_omid_acc_code', true ) ?: '—' ) . '</code>';
		if ( 'level' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_acc_level', true ) ?: '—' );
		if ( 'score' === $col ) {
			$sc = (int) get_post_meta( $post_id, '_omid_acc_score', true );
			echo '<strong>' . esc_html( $sc ) . '%</strong>';
		}
		if ( 'owner' === $col ) echo esc_html( get_post_meta( $post_id, '_omid_acc_owner', true ) ?: '—' );
		if ( 'status' === $col ) {
			$st = get_post_meta( $post_id, '_omid_acc_status', true );
			echo 'completed' === $st ? '✅ تکمیل‌شده' : ( 'attention' === $st ? '⚠️ نیازمند توجه' : '🔄 در حال پایش' );
		}
	}
}
