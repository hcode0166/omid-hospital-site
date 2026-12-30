<?php
get_header();
$settings    = omid_get_settings();
$has_acc_app = is_dir( ABSPATH . 'accreditation-app' );
$insurances  = array_filter( array_map( 'trim', explode( '،', $settings['insurances'] ) ) );
$em_tel      = preg_replace( '/[^0-9+]/', '', (string) $settings['emergency_phone'] );
$appt_tel    = preg_replace( '/[^0-9+]/', '', (string) $settings['appointment_phone'] );

$all_departments = get_posts( array(
	'post_type'      => 'omid_department',
	'posts_per_page' => -1,
	'post_status'    => 'publish',
	'orderby'        => 'menu_order date',
	'order'          => 'ASC',
) );
$departments = array_slice( $all_departments, 0, 9 );

$all_doctors = get_posts( array(
	'post_type'      => 'omid_doctor',
	'posts_per_page' => -1,
	'post_status'    => 'publish',
	'orderby'        => 'menu_order date',
	'order'          => 'ASC',
) );

// Prefer doctors with real portraits for the homepage editorial showcase
$doctors_with_photo = array();
$doctors_rest       = array();
foreach ( $all_doctors as $d ) {
	if ( 'no' === get_post_meta( $d->ID, '_omid_accepting', true ) ) {
		continue;
	}
	if ( '' !== omid_get_real_post_photo( $d->ID, 'medium' ) ) {
		$doctors_with_photo[] = $d;
	} else {
		$doctors_rest[] = $d;
	}
}
$featured_doctors = array_slice( array_merge( $doctors_with_photo, $doctors_rest ), 0, 8 );

$acc_stats = class_exists( 'Omid_Accreditation_Admin' )
	? Omid_Accreditation_Admin::get_summary_stats()
	: array( 'total' => 0, 'avg_score' => 95, 'mandatory_avg' => 96, 'completed' => 0, 'axes' => array(), 'posts' => array() );

$services = get_posts( array(
	'post_type'      => 'omid_service',
	'posts_per_page' => 4,
	'post_status'    => 'publish',
	'orderby'        => 'menu_order date',
	'order'          => 'ASC',
) );

$faqs = get_posts( array(
	'post_type'      => 'omid_faq',
	'posts_per_page' => 6,
	'post_status'    => 'publish',
	'orderby'        => 'menu_order date',
	'order'          => 'ASC',
) );

$news = get_posts( array(
	'post_type'      => 'post',
	'posts_per_page' => 6,
	'post_status'    => 'publish',
) );

$spec_terms  = get_terms( array( 'taxonomy' => 'omid_specialty', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
$depts_url   = get_post_type_archive_link( 'omid_department' );
$doctors_url = get_post_type_archive_link( 'omid_doctor' );
?>

<!-- 1. FLAGSHIP ARCHITECTURAL HERO SLIDER + FROSTED GLASS PANEL (v15.0) -->
<?php get_template_part( 'template-parts/hero-lovable-v10' ); ?>

<!-- 2. FLOATING 4-CARD QUICK SERVICES DOCK -->
<div class="v10-dock-wrap">
	<div class="v10-dock-grid">
		<a href="<?php echo esc_url( home_url( '/nobat/' ) ); ?>" class="v10-dock-card v8-spotlight">
			<span class="v10-dock-ico"><?php echo omid_icon( 'calendar', 24 ); ?></span>
			<span class="v10-dock-title">نوبت‌دهی اینترنتی شمسی</span>
			<span class="v10-dock-sub">رزرو آنی کلینیک و لیست انتظار</span>
		</a>
		<a href="<?php echo esc_url( home_url( '/patient-panel/' ) ); ?>" class="v10-dock-card v8-spotlight">
			<span class="v10-dock-ico"><?php echo omid_icon( 'file-check', 24 ); ?></span>
			<span class="v10-dock-title">پروفایل و پیگیری نوبت</span>
			<span class="v10-dock-sub">لغو، جابه‌جایی و رسید دیجیتال</span>
		</a>
		<button type="button" class="v10-dock-card v8-spotlight" data-open-lab-modal>
			<span class="v10-dock-ico"><?php echo omid_icon( 'flask', 24 ); ?></span>
			<span class="v10-dock-title">جواب آزمایش و PACS</span>
			<span class="v10-dock-sub">مشاهده آنلاین آزمایش، MRI و CT</span>
		</button>
		<a href="#insurances" class="v10-dock-card v8-spotlight">
			<span class="v10-dock-ico"><?php echo omid_icon( 'shield', 24 ); ?></span>
			<span class="v10-dock-title">بیمه‌های طرف قرارداد</span>
			<span class="v10-dock-sub">پذیرش الکترونیک پایه و تکمیلی</span>
		</a>
	</div>
</div>

<!-- 3. CLINICAL DEPARTMENTS & SPECIALIZED WARDS (INTERACTIVE CAROUSEL) -->
<section id="departments" class="section lux-reveal" data-v15-carousel>
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">بخش‌ها و کلینیک‌ها</span>
				<h2><?php echo esc_html( $settings['departments_count'] ); ?> بخش و کلینیک فعال</h2>
				<p>از مراقبت‌های ویژه و جراحی‌های کم‌تهاجمی تا کلینیک‌های تخصصی با تجهیزات روز</p>
			</div>
			<div class="v15-head-tools">
				<div class="v15-carousel-nav">
					<button type="button" class="v15-cbtn" data-v15-cprev aria-label="قبلی">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
					</button>
					<button type="button" class="v15-cbtn" data-v15-cnext aria-label="بعدی">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
					</button>
				</div>
				<a href="<?php echo esc_url( $depts_url ); ?>" class="btn btn-outline btn-sm">
					<span>همه <?php echo esc_html( $settings['departments_count'] ); ?> بخش</span>
					<?php echo omid_icon( 'arrow-l', 15 ); ?>
				</a>
			</div>
		</div>

		<div class="v15-carousel-track v15-dept-track" data-v15-track>
			<?php foreach ( array_slice( $departments, 0, 9 ) as $dept ) :
				$ico_name  = omid_get_clinical_icon_name( $dept->post_title );
				$organ_key = function_exists( 'omid_get_organ_key_for_title' ) ? omid_get_organ_key_for_title( $dept->post_title ) : 'heart';
				$floor     = get_post_meta( $dept->ID, '_omid_dept_floor', true );
				$phone     = get_post_meta( $dept->ID, '_omid_dept_phone', true );
				$photo     = omid_get_real_post_photo( $dept->ID );
				?>
				<article class="v6-dept-card v15-slide-item v8-spotlight">
					<?php if ( '' !== $photo ) : ?>
						<a href="<?php echo esc_url( get_permalink( $dept->ID ) ); ?>" class="v6-dept-img-wrap">
							<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $dept->post_title ); ?>" loading="lazy" />
							<?php if ( $floor ) : ?>
								<span class="v6-dept-floor-pill"><?php echo esc_html( $floor ); ?></span>
							<?php endif; ?>
						</a>
					<?php else : ?>
						<a href="<?php echo esc_url( get_permalink( $dept->ID ) ); ?>" class="v6-dept-icon-stage">
							<span class="omid-dept-organ-stage" aria-hidden="true">
								<?php echo function_exists( 'omid_render_organ_svg' ) ? omid_render_organ_svg( $organ_key, 64 ) : omid_icon( $ico_name, 34 ); ?>
							</span>
							<?php if ( $floor ) : ?>
								<span class="v6-dept-floor-pill"><?php echo esc_html( $floor ); ?></span>
							<?php endif; ?>
						</a>
					<?php endif; ?>

					<div class="v6-dept-body">
						<h3 style="display:flex;align-items:center;gap:10px;">
							<span class="omid-dept-organ-wrap" aria-hidden="true">
								<?php echo function_exists( 'omid_render_organ_svg' ) ? omid_render_organ_svg( $organ_key, 36 ) : omid_icon( $ico_name, 18 ); ?>
							</span>
							<a href="<?php echo esc_url( get_permalink( $dept->ID ) ); ?>" style="color:inherit;"><?php echo esc_html( $dept->post_title ); ?></a>
						</h3>
						<p><?php echo esc_html( get_the_excerpt( $dept->ID ) ); ?></p>

						<a href="<?php echo esc_url( get_permalink( $dept->ID ) ); ?>" class="v6-dept-foot">
							<span><?php echo $phone ? esc_html( $phone ) : 'اطلاعات بخش و پزشکان'; ?></span>
							<span style="display:inline-flex;align-items:center;gap:4px;">مشاهده <?php echo omid_icon( 'chevron-l', 15 ); ?></span>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- 4. DOCTORS DIRECTORY (INTERACTIVE SLIDER CAROUSEL) -->
<section id="doctors" class="section lux-reveal" data-v15-carousel>
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">تیم پزشکی</span>
				<h2>پزشکان متخصص و فوق‌تخصص امید</h2>
				<p>انتخاب تخصص و رزرو آنلاین نوبت از میان <?php echo esc_html( $settings['doctors_count'] ); ?> پزشک فعال</p>
			</div>
			<div class="v15-head-tools">
				<div class="v15-carousel-nav">
					<button type="button" class="v15-cbtn" data-v15-cprev aria-label="قبلی">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
					</button>
					<button type="button" class="v15-cbtn" data-v15-cnext aria-label="بعدی">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
					</button>
				</div>
				<a href="<?php echo esc_url( $doctors_url ); ?>" class="btn btn-outline btn-sm">
					<span>همه <?php echo esc_html( $settings['doctors_count'] ); ?> پزشک</span>
					<?php echo omid_icon( 'arrow-l', 15 ); ?>
				</a>
			</div>
		</div>

		<div class="filter-bar">
			<div id="omid-doc-filters" class="filter-pills">
				<button type="button" class="pill-btn active" data-filter="all">همه تخصص‌ها</button>
				<?php if ( ! is_wp_error( $spec_terms ) && ! empty( $spec_terms ) ) : ?>
					<?php foreach ( array_slice( $spec_terms, 0, 7 ) as $sp ) : ?>
						<button type="button" class="pill-btn" data-filter="<?php echo esc_attr( $sp->slug ); ?>"><?php echo esc_html( $sp->name ); ?></button>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
			<div class="search-box">
				<?php echo omid_icon( 'search', 16 ); ?>
				<input type="search" id="omid-doc-search" class="search-input" placeholder="نام پزشک یا تخصص..." />
			</div>
		</div>

		<div class="omid-doc-toolbar" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:-6px 0 18px;font-size:13.4px;color:var(--fg-muted);">
			<div id="omid-doc-count" data-total="<?php echo esc_attr( count( $all_doctors ) ); ?>">
				نمایش <strong style="color:var(--gold);"><?php echo esc_html( count( $featured_doctors ) ); ?></strong> پزشک منتخب از <strong><?php echo esc_html( count( $all_doctors ) ); ?></strong> پزشک بیمارستان امید
			</div>
			<button type="button" id="omid-doc-reset" class="btn btn-outline btn-sm" style="display:none;">پاک کردن فیلترها</button>
		</div>

		<div id="omid-home-doc-grid" class="v15-carousel-track v15-doc-track" data-v15-track>
			<?php foreach ( $featured_doctors as $doc ) :
				$degree    = get_post_meta( $doc->ID, '_omid_degree', true );
				$code      = get_post_meta( $doc->ID, '_omid_medical_code', true );
				$dept_n    = get_post_meta( $doc->ID, '_omid_dept_name', true );
				$schedule  = get_post_meta( $doc->ID, '_omid_schedule', true );
				$real_img  = omid_get_real_post_photo( $doc->ID, 'medium_large' );
				$initials  = omid_get_doctor_initials( $doc->post_title );
				$sp_slugs  = wp_get_object_terms( $doc->ID, 'omid_specialty', array( 'fields' => 'slugs' ) );
				$sp_names  = wp_get_object_terms( $doc->ID, 'omid_specialty', array( 'fields' => 'names' ) );
				$spec_attr = ( ! is_wp_error( $sp_slugs ) ) ? implode( ' ', $sp_slugs ) : '';
				$sp_n_str  = ( ! is_wp_error( $sp_names ) ) ? implode( ' ', $sp_names ) : '';
				$haystack  = trim( $doc->post_title . ' ' . $degree . ' ' . $dept_n . ' ' . $sp_n_str . ' ' . $code );
				?>
				<article class="v10-doc-card omid-doc-card v8-spotlight" data-doc-spec="<?php echo esc_attr( $spec_attr ); ?>" data-doc-search="<?php echo esc_attr( $haystack ); ?>">
					<a href="<?php echo esc_url( get_permalink( $doc->ID ) ); ?>" class="v10-doc-media">
						<?php if ( '' !== $real_img ) : ?>
							<img src="<?php echo esc_url( $real_img ); ?>" alt="<?php echo esc_attr( $doc->post_title ); ?>" loading="lazy" />
						<?php else : ?>
							<div class="doc-avatar-monogram" style="width:96px;height:96px;font-size:26px;" aria-hidden="true">
								<span><?php echo esc_html( $initials ); ?></span>
							</div>
						<?php endif; ?>
					</a>

					<div class="v10-doc-body">
						<h3><a href="<?php echo esc_url( get_permalink( $doc->ID ) ); ?>" style="color:inherit;"><?php echo esc_html( $doc->post_title ); ?></a></h3>
						<div class="v10-doc-title"><?php echo esc_html( $degree ?: ( $dept_n ?: 'پزشک متخصص' ) ); ?></div>
						<div class="v10-doc-meta">
							<?php echo omid_icon( 'calendar', 14 ); ?>
							<span><?php echo esc_html( $schedule ?: ( $dept_n ?: 'کلینیک تخصصی امید' ) ); ?></span>
						</div>

						<div class="v10-doc-actions">
							<button type="button" class="btn btn-gold btn-sm" style="flex:1;" data-book-doctor="<?php echo esc_attr( $doc->ID ); ?>">دریافت نوبت</button>
							<a href="<?php echo esc_url( get_permalink( $doc->ID ) ); ?>" class="btn btn-outline btn-sm">پروفایل</a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div id="omid-doc-empty" class="omid-empty-state" style="display:none;" role="status" aria-live="polite">
			<div style="font-size:16px;font-weight:800;color:var(--fg);margin-bottom:6px;">پزشکی با این نام یا تخصص یافت نشد</div>
			<p style="margin:0 0 14px;font-size:13.5px;color:var(--fg-muted);">عبارت جستجو را کوتاه‌تر وارد کنید یا فیلترها را پاک کنید تا همه پزشکان بیمارستان امید نمایش داده شوند.</p>
			<div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
				<button type="button" class="btn btn-gold btn-sm" data-omid-doc-reset>نمایش همه پزشکان</button>
				<a href="<?php echo esc_url( $doctors_url ); ?>" class="btn btn-outline btn-sm">جستجوی پیشرفته در صفحه پزشکان</a>
			</div>
		</div>

		<?php
		$home_docs_index = array();
		foreach ( $all_doctors as $d_item ) {
			$d_deg   = (string) get_post_meta( $d_item->ID, '_omid_degree', true );
			$d_code  = (string) get_post_meta( $d_item->ID, '_omid_medical_code', true );
			$d_dept  = (string) get_post_meta( $d_item->ID, '_omid_dept_name', true );
			$d_sched = (string) get_post_meta( $d_item->ID, '_omid_schedule', true );
			$d_img   = omid_get_real_post_photo( $d_item->ID, 'medium_large' );
			$d_init  = omid_get_doctor_initials( $d_item->post_title );
			$d_slugs = wp_get_object_terms( $d_item->ID, 'omid_specialty', array( 'fields' => 'slugs' ) );
			$d_names = wp_get_object_terms( $d_item->ID, 'omid_specialty', array( 'fields' => 'names' ) );
			$s_str   = ( ! is_wp_error( $d_slugs ) ) ? implode( ' ', $d_slugs ) : '';
			$n_str   = ( ! is_wp_error( $d_names ) ) ? implode( ' ', $d_names ) : '';
			$home_docs_index[] = array(
				'id'       => (int) $d_item->ID,
				'title'    => $d_item->post_title,
				'url'      => get_permalink( $d_item->ID ),
				'degree'   => $d_deg ?: ( $d_dept ?: 'پزشک متخصص' ),
				'dept'     => $d_dept,
				'schedule' => $d_sched ?: ( $d_dept ?: 'کلینیک تخصصی امید' ),
				'photo'    => $d_img,
				'initials' => $d_init,
				'slugs'    => $s_str,
				'haystack' => trim( $d_item->post_title . ' ' . $d_deg . ' ' . $d_dept . ' ' . $n_str . ' ' . $d_code ),
			);
		}
		?>
		<script>window.OMID_ALL_DOCTORS = <?php echo wp_json_encode( $home_docs_index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?>;window.OMID_DOCTORS_URL = <?php echo wp_json_encode( $doctors_url ); ?>;</script>
	</div>
</section>

<!-- 7. DIAGNOSTIC & PARACLINIC SERVICES (4-COL LOVABLE TEAL ICON CARDS) -->
<?php if ( ! empty( $services ) ) : ?>
<section id="services" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">خدمات تشخیصی</span>
				<h2>تشخیص دقیق، پایه درمان درست</h2>
				<p>مراکز پاراکلینیک با جواب‌دهی آنلاین LIS و مشاهده تصاویر پزشکی PACS</p>
			</div>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_service' ) ); ?>" class="btn btn-outline btn-sm">
				<span>همه خدمات تشخیصی</span>
				<?php echo omid_icon( 'arrow-l', 15 ); ?>
			</a>
		</div>

		<div class="v10-diag-grid">
			<?php foreach ( $services as $sv ) :
				$ico_name   = omid_get_clinical_icon_name( $sv->post_title );
				$turnaround = get_post_meta( $sv->ID, '_omid_svc_turnaround', true );
				?>
				<a href="<?php echo esc_url( get_permalink( $sv->ID ) ); ?>" class="v10-diag-card v8-spotlight">
					<span class="v10-diag-ico"><?php echo omid_icon( $ico_name, 28 ); ?></span>
					<h3><?php echo esc_html( $sv->post_title ); ?></h3>
					<p><?php echo esc_html( get_the_excerpt( $sv->ID ) ); ?></p>
					<span class="v10-diag-link">
						<span><?php echo $turnaround ? esc_html( $turnaround ) : 'مشاهده جزئیات'; ?></span>
						<?php echo omid_icon( 'chevron-l', 14 ); ?>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 8. ONLINE BOOKING & TRACKING (EXACT LOVABLE 1.4fr / 1fr SPLIT) -->
<section id="appointment" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">نوبت‌دهی آنلاین</span>
				<h2>نوبت خود را در چند ثانیه ثبت کنید</h2>
				<p>پس از ثبت، کد پیگیری اختصاصی صادر می‌شود و واحد پذیرش جهت تایید ساعت دقیق با شما تماس می‌گیرد</p>
			</div>
		</div>

		<div class="v10-booking-grid">
			<!-- Left/Start: Full Dynamic WordPress Booking Form -->
			<div class="v10-booking-card v8-spotlight">
				<form id="omid-booking-form" method="post" action="#appointment" novalidate>
					<div class="form-grid">
						<div class="form-field">
							<label>نام و نام خانوادگی بیمار *</label>
							<input type="text" name="patient_name" aria-required="true" placeholder="نام و نام خانوادگی" />
						</div>
						<div class="form-field">
							<label>شماره تلفن همراه *</label>
							<input type="tel" name="phone" dir="ltr" aria-required="true" inputmode="numeric" maxlength="11" placeholder="0912xxxxxxx" />
						</div>
						<div class="form-field">
							<label>کد ملی *</label>
							<input type="text" name="national_code" dir="ltr" aria-required="true" inputmode="numeric" maxlength="10" placeholder="۱۰ رقم بدون خط تیره" />
						</div>
						<div class="form-field">
							<label>بخش یا کلینیک تخصصی</label>
							<select name="department_id">
								<option value="0">انتخاب بخش...</option>
								<?php foreach ( $all_departments as $d ) :
									$dept_spec_lbl = function_exists( 'omid_normalize_doctor_specialty' ) ? omid_normalize_doctor_specialty( $d->post_title ) : $d->post_title;
									?>
									<option value="<?php echo esc_attr( $d->ID ); ?>" data-spec-label="<?php echo esc_attr( $dept_spec_lbl ); ?>"><?php echo esc_html( $d->post_title ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-field">
							<label>پزشک مورد نظر (اختیاری)</label>
							<select name="doctor_id">
								<option value="0">اولین پزشک متخصص در دسترس</option>
								<?php foreach ( $all_doctors as $doc ) :
									if ( 'no' === get_post_meta( $doc->ID, '_omid_accepting', true ) ) {
										continue;
									}
									$doc_sp       = (string) get_post_meta( $doc->ID, '_omid_dept_name', true );
									$doc_deg      = (string) get_post_meta( $doc->ID, '_omid_degree', true );
									$doc_spec_lbl = function_exists( 'omid_normalize_doctor_specialty' ) ? omid_normalize_doctor_specialty( $doc_sp, $doc_deg ) : $doc_sp;
									$doc_sched    = (string) get_post_meta( $doc->ID, '_omid_schedule', true );
									$doc_shift    = 'both';
									if ( false !== mb_strpos( $doc_sched, 'صبح' ) && false === mb_strpos( $doc_sched, 'عصر' ) ) {
										$doc_shift = 'morning';
									} elseif ( false !== mb_strpos( $doc_sched, 'عصر' ) && false === mb_strpos( $doc_sched, 'صبح' ) ) {
										$doc_shift = 'evening';
									}
									$label = $doc->post_title . ( $doc_sp ? ' — ' . $doc_sp : '' );
									?>
									<option value="<?php echo esc_attr( $doc->ID ); ?>" data-dept-name="<?php echo esc_attr( $doc_sp ); ?>" data-spec-label="<?php echo esc_attr( $doc_spec_lbl ); ?>" data-shift="<?php echo esc_attr( $doc_shift ); ?>"><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-field">
							<label>شیفت مراجعه</label>
							<select name="time_slot">
								<option value="شیفت صبح (۹ تا ۱۳)">شیفت صبح (۹:۰۰ تا ۱۳:۰۰)</option>
								<option value="شیفت عصر (۱۵ تا ۲۰)">شیفت عصر (۱۵:۰۰ تا ۲۰:۰۰)</option>
								<option value="اولین وقت خالی">اولین وقت خالی</option>
							</select>
						</div>
						<div class="form-field">
							<label>تاریخ پیشنهادی مراجعه (شمسی) *</label>
							<input type="text" name="preferred_date" data-jalali-picker="1" inputmode="numeric" dir="ltr" autocomplete="off" aria-required="true" placeholder="انتخاب از تقویم شمسی (مثلاً ۱۴۰۵/۱۰/۰۵)" />
						</div>
						<div class="form-field">
							<label>بیمه درمانی</label>
							<select name="insurance">
								<option value="">انتخاب بیمه درمانی (اختیاری)...</option>
								<option value="آزاد">آزاد (بدون بیمه)</option>
								<?php foreach ( $insurances as $ins_opt ) : ?>
									<option value="<?php echo esc_attr( $ins_opt ); ?>"><?php echo esc_html( $ins_opt ); ?></option>
								<?php endforeach; ?>
								<option value="بیمه تکمیلی">سایر بیمه‌های تکمیلی</option>
							</select>
						</div>
					</div>
					<div class="form-field">
						<label>توضیحات تکمیلی (اختیاری)</label>
						<textarea name="notes" rows="2" placeholder="شرح مختصر علت مراجعه یا نیاز به خدمات ویژه..."></textarea>
					</div>
					<div id="omid-capacity-indicator" class="omid-capacity-pill" aria-live="polite" style="display:none;"></div>
					<button type="submit" class="btn btn-gold btn-lg" style="width:100%;">ثبت نوبت و دریافت کد پیگیری</button>
					<div id="omid-booking-msg" class="form-msg"></div>
				</form>
			</div>

			<!-- Right/End: Instant Appointment Tracker & Direct Reception Info -->
			<div class="v10-booking-card v8-spotlight" id="omid-track-panel">
				<h3 style="margin:0 0 8px;font-size:18px;display:flex;align-items:center;gap:9px;color:var(--fg);">
					<span style="color:var(--gold);display:inline-flex;"><?php echo omid_icon( 'file-check', 22 ); ?></span>
					<span>پیگیری، لغو و تغییر زمان نوبت</span>
				</h3>
				<p style="margin:0 0 18px;font-size:13.4px;color:var(--fg-muted);">
					با کد پیگیری یا شماره موبایل، وضعیت تایید نوبت، سوابق نوبت‌ها، جابه‌جایی زمان، لغو آنلاین و رسید PDF را مدیریت کنید.
				</p>

				<form id="omid-track-form" method="post" action="#omid-track-panel" novalidate>
					<div class="form-field">
						<label>کد پیگیری نوبت</label>
						<input type="text" name="tracking_code" dir="ltr" placeholder="OMD-261215-XXXX" />
					</div>
					<div class="form-field">
						<label>شماره موبایل بیمار (جهت سوابق، لغو یا تغییر زمان)</label>
						<input type="text" name="phone" dir="ltr" placeholder="0912xxxxxxx" />
					</div>
					<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
						<button type="submit" class="btn btn-gold" style="width:100%;">استعلام وضعیت</button>
						<button type="button" id="btn-patient-history" class="btn btn-outline" style="width:100%;">سوابق نوبت‌های من</button>
					</div>
					<div id="omid-track-msg" class="form-msg"></div>
					<div id="omid-track-result" class="track-result-card"></div>
					<div id="omid-history-result" class="omid-history-list" style="display:none;"></div>
				</form>

				<div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--border);display:grid;gap:10px;font-size:13.4px;">
					<div style="display:flex;justify-content:space-between;align-items:center;">
						<span style="color:var(--fg-muted);">نوبت تلفنی و پذیرش:</span>
						<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" dir="ltr" style="font-weight:800;color:var(--fg);"><?php echo esc_html( $settings['appointment_phone'] ); ?></a>
					</div>
					<div style="display:flex;justify-content:space-between;align-items:center;">
						<span style="color:var(--fg-muted);">اورژانس ۲۴ ساعته:</span>
						<a href="tel:<?php echo esc_attr( $em_tel ); ?>" dir="ltr" style="font-weight:800;color:#fca5a5;"><?php echo esc_html( $settings['emergency_phone'] ); ?></a>
					</div>
					<div style="display:flex;justify-content:space-between;align-items:center;">
						<span style="color:var(--fg-muted);">ساعات کلینیک:</span>
						<strong style="color:var(--gold);font-size:12.6px;"><?php echo esc_html( $settings['clinic_hours'] ); ?></strong>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- 8. ARCHITECTURAL SPACES (REAL DAYLIGHT PHOTOGRAPHY + FROSTED GLASS CAPTIONS) -->
<?php if ( '0' !== (string) ( $settings['show_bento'] ?? '1' ) ) : ?>
<section id="omid-experience" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">معماری درمان</span>
				<h2>فضاهایی برای آرامش واقعی</h2>
				<p>تلفیق استانداردهای ملی اعتباربخشی با محیطی مدرن، آرام و همراه‌محور در غرب تهران</p>
			</div>
			<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>" class="btn btn-outline btn-sm">
				<span>درباره امید و گواهینامه‌ها</span>
				<?php echo omid_icon( 'arrow-l', 15 ); ?>
			</a>
		</div>

		<?php
		$bento_tiles = array(
			array(
				'href'  => home_url( '/departments/royal-ward/' ),
				'cls'   => 'is-big',
				'key'   => 'royal',
				'img'   => '/wp-content/uploads/omid-real/royal-14.jpg',
				'title' => 'بخش رویال VIP',
				'sub'   => 'سوئیت‌های اختصاصی با آرامش هتلی و پرستاری اختصاصی',
			),
			array(
				'href'  => home_url( '/about/' ),
				'cls'   => '',
				'key'   => 'atrium',
				'img'   => '/wp-content/uploads/omid-real/lobby-1.jpg',
				'title' => 'لابی و پذیرش هوشمند',
				'sub'   => 'فضایی روشن، آفتاب‌گیر و راهنمای پذیرش الکترونیک',
			),
			array(
				'href'  => $depts_url,
				'cls'   => '',
				'key'   => 'clinic',
				'img'   => '/wp-content/uploads/omid-real/dept-icu.jpg',
				'title' => 'کلینیک‌های تخصصی و ویژه',
				'sub'   => 'اتاق‌های مشاوره مدرن، پایش شبانه‌روزی و تیم متخصص',
			),
			array(
				'href'  => $depts_url,
				'cls'   => 'is-wide',
				'key'   => 'imaging',
				'img'   => '/wp-content/uploads/omid-real/dept-imaging.jpg',
				'title' => 'تصویربرداری MRI و CT',
				'sub'   => 'تشخیص دقیق و سریع با دسترسی آنلاین تصاویر PACS',
			),
		);
		?>
		<div class="v10-bento-grid">
			<?php foreach ( $bento_tiles as $tile ) :
				$tile_img = function_exists( 'omid_get_showcase_photo' ) ? omid_get_showcase_photo( $tile['key'], $tile['img'] ) : '';
				?>
				<a href="<?php echo esc_url( $tile['href'] ); ?>" class="v10-bento-tile <?php echo esc_attr( $tile['cls'] ); ?>">
					<?php if ( '' !== $tile_img ) : ?>
						<img src="<?php echo esc_url( $tile_img ); ?>" alt="<?php echo esc_attr( $tile['title'] ); ?>" loading="lazy" />
					<?php endif; ?>
					<div class="v10-bento-cap">
						<strong><?php echo esc_html( $tile['title'] ); ?></strong>
						<span><?php echo esc_html( $tile['sub'] ); ?></span>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 11. INSURANCE PARTNERS (CLEAN GLASS PILLS — NO PRICES/TARIFFS) -->
<?php get_template_part( 'template-parts/tariffs-section' ); ?>

<section id="insurances" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">بیمه‌ها</span>
				<h2>بیمه‌های طرف قرارداد</h2>
				<p>پذیرش الکترونیک بیمه‌های پایه و تکمیلی در تمامی بخش‌های بستری، کلینیک و پاراکلینیک</p>
			</div>
			<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" class="btn btn-outline btn-sm">
				<?php echo omid_icon( 'phone', 14 ); ?>
				<span>استعلام بیمه: <span dir="ltr"><?php echo esc_html( $settings['appointment_phone'] ); ?></span></span>
			</a>
		</div>

		<div class="insurances-strip">
			<?php foreach ( $insurances as $ins ) : ?>
				<span class="insurance-tag" style="padding:10px 18px;border-radius:999px;font-size:14px;">
					<?php echo omid_icon( 'shield', 16 ); ?>
					<span><?php echo esc_html( $ins ); ?></span>
				</span>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- 12. ACCREDITATION & CLINICAL QUALITY (EXACT LOVABLE FRAMED CERTIFICATE) -->
<?php if ( '0' !== (string) ( $settings['show_accreditation'] ?? '1' ) ) : ?>
<?php $cert_img = function_exists( 'omid_resolve_local_media_url' ) ? omid_resolve_local_media_url( '/wp-content/uploads/omid-real/cert-accreditation.jpeg' ) : ''; ?>
<section id="accreditation" class="section lux-reveal">
	<div class="container">
		<div class="v10-accred-card v8-spotlight">
			<?php if ( '' !== $cert_img ) : ?>
				<a href="<?php echo esc_url( $cert_img ); ?>" data-omid-lightbox>
					<img src="<?php echo esc_url( $cert_img ); ?>" alt="گواهی اعتباربخشی ملی بیمارستان امید" class="v10-accred-cert" loading="lazy" />
				</a>
			<?php else : ?>
				<div class="v14-cert-fallback" aria-label="گواهی اعتباربخشی ملی درجه یک وزارت بهداشت">
					<div class="v14-cert-seal"><?php echo omid_icon( 'award', 34 ); ?></div>
					<span class="v14-cert-tag">وزارت بهداشت، درمان و آموزش پزشکی</span>
					<strong>گواهی اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?></strong>
					<div class="v14-cert-score"><?php echo esc_html( $acc_stats['avg_score'] ); ?>% <span>انطباق سنجه‌های ایمنی</span></div>
					<small>دوره <?php echo esc_html( $settings['accreditation_year'] ); ?> · بیمارستان تخصصی و فوق‌تخصصی امید</small>
				</div>
			<?php endif; ?>
			<div>
				<span class="section-kicker">کیفیت و ایمنی بیمار — دوره <?php echo esc_html( $settings['accreditation_year'] ); ?></span>
				<h2 style="margin:0 0 12px;font-size:clamp(24px,2.8vw,34px);font-weight:900;">گواهی اعتباربخشی <?php echo esc_html( $settings['accreditation_grade'] ); ?> وزارت بهداشت</h2>
				<p style="margin:0 0 20px;color:var(--fg-muted);font-size:15px;line-height:1.95;">
					<?php echo esc_html( $settings['hospital_name'] ); ?> با همکاری <?php echo esc_html( $settings['doctors_count'] ); ?>+ پزشک متخصص، <?php echo esc_html( $settings['departments_count'] ); ?> بخش و کلینیک فعال و میانگین انطباق <strong style="color:var(--gold);"><?php echo esc_html( $acc_stats['avg_score'] ); ?>%</strong> در سنجه‌های اعتباربخشی ملی، ایمنی بیمار و کنترل عفونت را به‌صورت مستمر پایش می‌کند.
				</p>
				<div style="display:flex;gap:10px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( home_url( '/about/#about-certs' ) ); ?>" class="btn btn-gold btn-sm">مشاهده ۱۲ گواهینامه رسمی</a>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'omid_accreditation' ) ); ?>" class="btn btn-outline btn-sm">گزارش سنجه‌های کیفیت</a>
					<?php if ( $has_acc_app ) : ?>
						<a href="<?php echo esc_url( home_url( '/accreditation-app/' ) ); ?>" class="btn btn-outline btn-sm">سامانه اعتباربخشی</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 13. HOSPITAL NEWS & PATIENT EDUCATION -->
<?php if ( ! empty( $news ) ) : ?>
<?php $news_fallback_img = function_exists( 'omid_resolve_local_media_url' ) ? omid_resolve_local_media_url( content_url( '/uploads/omid-real/lobby-5.jpg' ) ) : ''; ?>
<section id="news" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">روابط عمومی و آموزش سلامت</span>
				<h2>اخبار بیمارستان و مطالب آموزشی بیماران</h2>
				<p>تازه‌ترین اطلاعیه‌ها، دستاوردهای درمانی و توصیه‌های علمی پزشکان بیمارستان امید</p>
			</div>
			<?php
			$posts_page_id    = (int) get_option( 'page_for_posts' );
			$news_archive_url = $posts_page_id > 0 ? get_permalink( $posts_page_id ) : home_url( '/?post_type=post' );
			?>
			<a href="<?php echo esc_url( $news_archive_url ); ?>" class="btn btn-outline btn-sm">
				<span>آرشیو مقالات سلامت</span>
				<?php echo omid_icon( 'arrow-l', 15 ); ?>
			</a>
		</div>

		<div class="v6-dept-grid">
			<?php foreach ( $news as $n ) :
				$n_photo = omid_get_real_post_photo( $n->ID, 'medium_large' );
				$n_src   = '' !== $n_photo ? $n_photo : $news_fallback_img;
				?>
				<article class="v6-dept-card v8-spotlight">
					<a href="<?php echo esc_url( get_permalink( $n->ID ) ); ?>" class="v6-dept-img-wrap" style="height:200px;">
						<?php if ( '' !== $n_src ) : ?>
							<img src="<?php echo esc_url( $n_src ); ?>" alt="<?php echo esc_attr( $n->post_title ); ?>" loading="lazy" />
						<?php else : ?>
							<div class="v14-news-fallback" aria-hidden="true">
								<span class="v14-news-fallback-ico"><?php echo omid_icon( 'stethoscope', 28 ); ?></span>
								<small>آموزش سلامت · بیمارستان امید</small>
							</div>
						<?php endif; ?>
						<span class="v6-dept-floor-pill"><?php echo omid_icon( 'calendar', 12 ); ?> <?php echo esc_html( omid_jalali_post_date( $n->ID ) ); ?></span>
					</a>
					<div class="v6-dept-body">
						<h3><a href="<?php echo esc_url( get_permalink( $n->ID ) ); ?>" style="color:inherit;"><?php echo esc_html( $n->post_title ); ?></a></h3>
						<p><?php echo esc_html( get_the_excerpt( $n->ID ) ); ?></p>
						<a href="<?php echo esc_url( get_permalink( $n->ID ) ); ?>" class="v6-dept-foot">
							<span>آموزش به بیمار</span>
							<span style="display:inline-flex;align-items:center;gap:4px;">مطالعه کامل <?php echo omid_icon( 'chevron-l', 15 ); ?></span>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 14. REAL HOSPITAL PHOTO GALLERY -->
<?php
$gallery_imgs = get_posts( array(
	'post_type'      => 'attachment',
	'post_mime_type' => 'image',
	'post_status'    => 'inherit',
	'posts_per_page' => 8,
	'meta_key'       => '_omid_migrated_gallery',
	'meta_value'     => '1',
) );
if ( '0' !== (string) ( $settings['show_gallery'] ?? '1' ) && ! empty( $gallery_imgs ) ) :
?>
<section id="gallery" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">گالری</span>
				<h2>نگاهی به بیمارستان امید</h2>
			</div>
			<a href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>" class="btn btn-outline btn-sm">
				<span>گالری کامل</span>
				<?php echo omid_icon( 'arrow-l', 15 ); ?>
			</a>
		</div>
		<div class="grid-4">
			<?php
			$gallery_label_map = array(
				'hospital-exterior' => 'نمای بیرونی بیمارستان امید',
				'emergency'         => 'اورژانس شبانه‌روزی و تریاژ',
				'surgery'           => 'بلوک اتاق‌های عمل و جراحی',
				'dept-nicu'         => 'مراقبت‌های ویژه نوزادان (NICU)',
				'dept-icu'          => 'مراقبت‌های ویژه بزرگسالان (ICU)',
				'dept-imaging'      => 'مرکز تصویربرداری MRI و CT',
				'dept-maternity'    => 'بخش زنان و بلوک زایمان',
				'dept-royal'        => 'سوئیت‌های بخش رویال (VIP)',
				'lobby'             => 'لابی و پذیرش بیمارستان امید',
				'royal'             => 'بخش رویال (VIP) بیمارستان امید',
				'clinic'            => 'کلینیک تخصصی و فوق‌تخصصی',
				'physiotherapy'     => 'بخش فیزیوتراپی و توانبخشی',
				'internal'          => 'بخش بستری داخلی و جراحی',
			);
			foreach ( $gallery_imgs as $gimg ) :
				$g_full = wp_get_attachment_url( $gimg->ID );
				$g_url  = wp_get_attachment_image_url( $gimg->ID, 'medium_large' ) ?: $g_full;
				if ( ! $g_url ) continue;
				$g_cap = trim( (string) $gimg->post_title );
				if ( '' === $g_cap || preg_match( '/^omid\s+media\b/i', $g_cap ) || preg_match( '/^[a-z0-9_\-\s]+$/i', $g_cap ) ) {
					$g_cap  = 'فضای درمانی بیمارستان امید';
					$g_file = strtolower( (string) basename( (string) $g_full ) );
					foreach ( $gallery_label_map as $needle => $fa_lbl ) {
						if ( false !== strpos( $g_file, $needle ) ) {
							$g_cap = $fa_lbl;
							break;
						}
					}
				}
				?>
				<a href="<?php echo esc_url( $g_full ); ?>" target="_blank" class="gallery-tile">
					<img src="<?php echo esc_url( $g_url ); ?>" alt="<?php echo esc_attr( $g_cap ); ?>" loading="lazy" />
					<span class="gallery-tile-cap"><?php echo esc_html( $g_cap ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 15. FAQ & PATIENT VOICE -->
<section id="guide" class="section lux-reveal">
	<div class="container">
		<div class="grid-2" style="align-items:start;">
			<div>
				<span class="section-kicker">سوالات متداول</span>
				<h2 style="margin:0 0 18px;font-size:clamp(24px,2.8vw,34px);font-weight:900;">پاسخ پرسش‌های رایج</h2>

				<?php foreach ( $faqs as $idx => $fq ) : ?>
					<div class="faq-item <?php echo 0 === $idx ? 'open' : ''; ?>">
						<button type="button" class="faq-q">
							<span><?php echo esc_html( $fq->post_title ); ?></span>
							<span class="faq-icon">+</span>
						</button>
						<div class="faq-a">
							<?php echo wp_kses_post( wpautop( $fq->post_content ) ); ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div id="patient-voice" class="v10-booking-card v8-spotlight">
				<span class="section-kicker">صدای بیمار و ارتباط مستقیم با CRM</span>
				<h3 style="font-size:22px;margin:0 0 8px;">پیشنهادها، انتقادها و رسیدگی به شکایات</h3>
				<p style="margin:0 0 14px;font-size:13.8px;color:var(--fg-muted);">
					پیام شما در واحد رسیدگی به شکایات ثبت، با سامانه CRM بیمارستان همگام‌سازی و با کد رهگیری اختصاصی پیگیری می‌شود.
				</p>

				<div class="omid-voice-tabs" role="tablist" aria-label="ثبت یا پیگیری صدای بیمار" style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
					<button type="button" class="pill-btn active" data-voice-tab="submit" role="tab" aria-selected="true">ثبت پیام / شکایت جدید</button>
					<button type="button" class="pill-btn" data-voice-tab="track" role="tab" aria-selected="false">پیگیری با کد رهگیری</button>
				</div>

				<div data-voice-pane="submit">
					<form id="omid-inquiry-form" method="post" action="#patient-voice" novalidate>
						<div class="form-grid">
							<div class="form-field">
								<label>نوع پیام *</label>
								<select name="inquiry_type">
									<option value="feedback">پیشنهاد یا قدردانی</option>
									<option value="complaint">ثبت شکایت و پیگیری</option>
									<option value="ipd">مشاوره بیماران بین‌الملل</option>
									<option value="cooperation">همکاری پزشکی و سازمانی</option>
								</select>
							</div>
							<div class="form-field">
								<label>بخش مرتبط (اختیاری)</label>
								<input type="text" name="department_name" placeholder="مثلاً اورژانس، قلب، آزمایشگاه" />
							</div>
							<div class="form-field">
								<label>نام و نام خانوادگی *</label>
								<input type="text" name="full_name" aria-required="true" placeholder="نام شما" />
							</div>
							<div class="form-field">
								<label>شماره تماس *</label>
								<input type="tel" name="phone" dir="ltr" aria-required="true" inputmode="numeric" placeholder="0912xxxxxxx" />
							</div>
							<div class="form-field">
								<label>کد ملی (اختیاری — برای اتصال پرونده CRM)</label>
								<input type="text" name="national_code" dir="ltr" inputmode="numeric" maxlength="10" placeholder="۱۰ رقم بدون خط تیره" />
							</div>
							<div class="form-field">
								<label>موضوع</label>
								<input type="text" name="subject" placeholder="عنوان کوتاه پیام..." />
							</div>
						</div>
						<div class="form-field">
							<label>شرح پیام *</label>
							<textarea name="message" rows="3" aria-required="true" placeholder="متن کامل نظر یا درخواست خود را بنویسید..."></textarea>
						</div>
						<button type="submit" class="btn btn-gold" style="width:100%;">ثبت پیام و دریافت کد رهگیری</button>
						<div id="omid-inquiry-msg" class="form-msg"></div>
					</form>
				</div>

				<div data-voice-pane="track" style="display:none;">
					<form id="omid-inquiry-track-form" method="post" action="#patient-voice" novalidate>
						<p style="margin:0 0 12px;font-size:13px;color:var(--fg-muted);">
							برای حفظ محرمانگی، کد رهگیری (مانند <code dir="ltr">MSG-...</code>) و شماره تماس ثبت‌شده را وارد کنید.
						</p>
						<div class="form-grid">
							<div class="form-field">
								<label>کد رهگیری پیام *</label>
								<input type="text" name="tracking_code" dir="ltr" aria-required="true" placeholder="MSG-261215-XXXX" />
							</div>
							<div class="form-field">
								<label>شماره تماس ثبت‌شده *</label>
								<input type="text" name="phone" dir="ltr" aria-required="true" placeholder="0912xxxxxxx" />
							</div>
						</div>
						<button type="submit" class="btn btn-gold" style="width:100%;">استعلام وضعیت شکایت / پیام</button>
						<div id="omid-inquiry-track-msg" class="form-msg"></div>
						<div id="omid-inquiry-track-result" class="track-result-card"></div>
					</form>
				</div>
			</div>
		</div>

		<!-- Phase 2 Digital Roadmap Strip: Doctor Portal & OR Booking -->
		<div class="omid-phase2-strip v8-spotlight" id="digital-roadmap" style="margin-top:28px;">
			<div class="omid-phase2-head">
				<span class="section-kicker">نقشه راه فاز دوم تحول دیجیتال بیمارستان امید</span>
				<span class="chip chip-blue">در حال آماده‌سازی فاز ۲</span>
			</div>
			<div class="omid-phase2-grid">
				<div class="omid-phase2-card">
					<strong>پورتال اختصاصی پزشکان (Doctor Portal)</strong>
					<p>دسترسی امن پزشکان معالج با احراز هویت دو‌مرحله‌ای به لیست بیماران بستری، نتایج آنلاین آزمایشگاه (LIS)، تصاویر PACS و مدیریت برنامه حضور کلینیک.</p>
				</div>
				<div class="omid-phase2-card">
					<strong>سامانه رزرو آنلاین اتاق عمل (OR Booking)</strong>
					<p>ثبت و زمان‌بندی الکترونیک درخواست اتاق عمل توسط جراح، بررسی تداخل تجهیزات و بیهوشی، تایید سوپروایزر اتاق عمل و اتصال مستقیم به HIS بیمارستان.</p>
				</div>
			</div>
		</div>
	</div>
</section>

<?php get_footer(); ?>
