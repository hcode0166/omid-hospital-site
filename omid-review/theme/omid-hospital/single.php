<?php
get_header();
$settings = omid_get_settings();
$em_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$appt_tel = preg_replace( '/[^0-9+]/', '', (string) ( $settings['appointment_phone'] ?? '02144480185' ) );

while ( have_posts() ) :
	the_post();
	$pid         = get_the_ID();
	$ptype       = get_post_type();
	$archive_url = get_post_type_archive_link( $ptype );
	$ptype_obj   = get_post_type_object( $ptype );
	$ptype_label = ( $ptype_obj && ! empty( $ptype_obj->labels->name ) ) ? $ptype_obj->labels->name : 'اخبار و مقالات';
	$feat_photo  = omid_get_real_post_photo( $pid, 'large' );
	$has_hero_bg = ( '' !== $feat_photo && 'omid_doctor' !== $ptype ) || ( 'omid_department' !== $ptype );
	$hero_bg     = ( '' !== $feat_photo && 'omid_doctor' !== $ptype ) ? $feat_photo : ( 'omid_department' === $ptype ? '' : '/wp-content/uploads/omid-real/lobby-6.jpg' );

	// Doctor-specific metadata
	$doc_degree    = get_post_meta( $pid, '_omid_degree', true );
	$doc_dept      = get_post_meta( $pid, '_omid_dept_name', true );
	$doc_code      = get_post_meta( $pid, '_omid_medical_code', true );
	$doc_schedule  = get_post_meta( $pid, '_omid_schedule', true );
	$doc_exp       = get_post_meta( $pid, '_omid_experience', true );
	$doc_langs     = get_post_meta( $pid, '_omid_languages', true );
	$doc_accepting = get_post_meta( $pid, '_omid_accepting', true );
	$doc_photo     = ( 'omid_doctor' === $ptype ) ? omid_get_real_post_photo( $pid, 'medium' ) : '';
	$doc_initials  = ( 'omid_doctor' === $ptype ) ? omid_get_doctor_initials( get_the_title() ) : '';

	// Department-specific metadata
	$dept_floor = get_post_meta( $pid, '_omid_dept_floor', true );
	$dept_phone = get_post_meta( $pid, '_omid_dept_phone', true );
	$dept_head  = get_post_meta( $pid, '_omid_dept_head', true );
	$dept_beds  = get_post_meta( $pid, '_omid_dept_beds', true );
	$dept_hours = get_post_meta( $pid, '_omid_dept_hours', true );
	?>

	<!-- CINEMATIC SINGLE HERO (v8.0) -->
	<section class="lux-inner-hero">
		<?php if ( '' !== $hero_bg ) : ?>
			<div class="lux-inner-hero-bg" style="background-image:url('<?php echo esc_url( $hero_bg ); ?>');" aria-hidden="true"></div>
		<?php endif; ?>
		<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
		<div class="v8-hero-grid-overlay" aria-hidden="true"></div>
		<?php if ( '' === $hero_bg ) : ?>
			<div class="v8-hero-ecg-ribbon" style="bottom:16px;opacity:0.52;" aria-hidden="true">
				<svg viewBox="0 0 1200 60" preserveAspectRatio="none" fill="none">
					<path d="M0 32 H260 L282 32 L294 12 L308 50 L322 6 L336 44 L348 32 H610 L632 32 L644 14 L658 48 L672 8 L686 42 L698 32 H960 L982 32 L994 14 L1008 48 L1022 8 L1036 42 L1048 32 H1200" stroke="rgba(148,197,245,0.22)" stroke-width="1.5"/>
					<path class="v8-ecg-glow-path" d="M0 32 H260 L282 32 L294 12 L308 50 L322 6 L336 44 L348 32 H610 L632 32 L644 14 L658 48 L672 8 L686 42 L698 32 H960 L982 32 L994 14 L1008 48 L1022 8 L1036 42 L1048 32 H1200" stroke="#5eead4" stroke-width="2.4" stroke-linecap="round"/>
				</svg>
			</div>
		<?php endif; ?>

		<div class="container">
			<nav class="lux-breadcrumb" aria-label="مسیر صفحه">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
				<?php if ( $archive_url && 'post' !== $ptype ) : ?>
					<span>/</span>
					<a href="<?php echo esc_url( $archive_url ); ?>"><?php echo esc_html( $ptype_label ); ?></a>
				<?php endif; ?>
				<span>/</span>
				<span><?php the_title(); ?></span>
			</nav>

			<?php if ( 'omid_doctor' === $ptype ) : ?>
				<div class="lux-doc-hero-card">
					<?php if ( '' !== $doc_photo ) : ?>
						<img src="<?php echo esc_url( $doc_photo ); ?>" alt="<?php the_title_attribute(); ?>" class="lux-doc-hero-avatar" />
					<?php else : ?>
						<div class="doc-avatar-monogram" style="width:104px;height:104px;font-size:28px;border:3px solid var(--lux-gold-light);">
							<span><?php echo esc_html( $doc_initials ); ?></span>
						</div>
					<?php endif; ?>

					<div style="flex:1;min-width:240px;">
						<div class="lux-eyebrow" style="margin-bottom:10px;">
							<span class="lux-eyebrow-dot"></span>
							<span>پزشک بیمارستان تخصصی و فوق تخصصی امید</span>
						</div>
						<h1><?php the_title(); ?></h1>
						<div class="lux-inner-chips">
							<?php if ( $doc_degree ) : ?><span class="lux-hero-chip is-gold"><?php echo omid_icon( 'stethoscope', 14 ); ?> <?php echo esc_html( $doc_degree ); ?></span><?php endif; ?>
							<?php if ( $doc_dept ) : ?><span class="lux-hero-chip"><?php echo esc_html( $doc_dept ); ?></span><?php endif; ?>
							<?php if ( $doc_code ) : ?><span class="lux-hero-chip">نظام پزشکی: <strong dir="ltr"><?php echo esc_html( $doc_code ); ?></strong></span><?php endif; ?>
						</div>
					</div>
				</div>
			<?php else : ?>
				<div class="lux-eyebrow" style="margin-bottom:10px;">
					<span class="lux-eyebrow-dot"></span>
					<span><?php echo esc_html( $ptype_label ); ?> — بیمارستان امید</span>
				</div>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="lux-inner-hero-sub"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>

				<div class="lux-inner-chips">
					<?php if ( 'omid_department' === $ptype ) :
						$dt_names = wp_get_object_terms( $pid, 'omid_dept_type', array( 'fields' => 'names' ) );
						if ( ! is_wp_error( $dt_names ) && ! empty( $dt_names ) ) : ?>
							<span class="lux-hero-chip is-gold"><?php echo omid_icon( 'building', 14 ); ?> <?php echo esc_html( $dt_names[0] ); ?></span>
						<?php endif; ?>
						<?php if ( $dept_floor ) : ?><span class="lux-hero-chip is-gold"><?php echo omid_icon( 'map-pin', 14 ); ?> <?php echo esc_html( $dept_floor ); ?></span><?php endif; ?>
						<?php if ( $dept_phone ) : ?><span class="lux-hero-chip"><?php echo omid_icon( 'phone', 14 ); ?> <span dir="ltr"><?php echo esc_html( $dept_phone ); ?></span></span><?php endif; ?>
						<?php if ( $dept_hours ) : ?><span class="lux-hero-chip"><?php echo omid_icon( 'clock', 14 ); ?> <?php echo esc_html( $dept_hours ); ?></span><?php endif; ?>
					<?php elseif ( 'post' === $ptype ) : ?>
						<span class="lux-hero-chip is-gold"><?php echo omid_icon( 'calendar', 14 ); ?> تاریخ انتشار: <?php echo esc_html( omid_jalali_post_date() ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<main class="lux-inner-shell">
		<div class="container">
			<div class="lux-article-layout">
				<!-- Main Frosted-Glass Article Card -->
				<article class="lux-glass-article">
					<?php if ( 'omid_accreditation' === $ptype ) :
						$score      = (int) get_post_meta( $pid, '_omid_acc_score', true );
						$status     = get_post_meta( $pid, '_omid_acc_status', true );
						$audit_date = get_post_meta( $pid, '_omid_acc_audit_date', true );
						$evidences  = (int) get_post_meta( $pid, '_omid_acc_evidences', true );
						$plan       = get_post_meta( $pid, '_omid_acc_action_plan', true );
						$st_lbl     = 'completed' === $status ? 'تکمیل‌شده و مستند' : ( 'attention' === $status ? 'نیازمند توجه' : 'در حال پایش' );
						?>
						<div class="meta-row" style="margin-bottom:14px;">
							<?php if ( $v = get_post_meta( $pid, '_omid_acc_code', true ) ) : ?><span class="chip chip-blue" dir="ltr"><?php echo esc_html( $v ); ?></span><?php endif; ?>
							<?php if ( $v = get_post_meta( $pid, '_omid_acc_level', true ) ) : ?><span class="chip">سطح: <?php echo esc_html( $v ); ?></span><?php endif; ?>
							<?php if ( $v = get_post_meta( $pid, '_omid_acc_owner', true ) ) : ?><span class="chip">مسئول: <?php echo esc_html( $v ); ?></span><?php endif; ?>
							<span class="chip chip-green"><?php echo esc_html( $st_lbl ); ?></span>
							<?php if ( $audit_date ) : ?><span class="chip">آخرین ممیزی: <?php echo esc_html( $audit_date ); ?></span><?php endif; ?>
							<?php if ( $evidences > 0 ) : ?><span class="chip"><?php echo esc_html( $evidences ); ?> مستند تاییدشده</span><?php endif; ?>
						</div>
						<div class="acc-progress-track"><div class="acc-progress-fill" style="width:<?php echo esc_attr( $score ); ?>%;"></div></div>
						<div style="font-size:13.4px;font-weight:800;color:var(--gold);margin-bottom:20px;">درصد تحقق سنجه: <?php echo esc_html( $score ); ?>%</div>
						<?php if ( $plan ) : ?>
							<div class="v10-notice-info">
								<strong><?php echo omid_icon( 'clipboard', 15 ); ?> برنامه اقدام اصلاحی و یادداشت ممیز:</strong><br><?php echo esc_html( $plan ); ?>
							</div>
						<?php endif; ?>

					<?php elseif ( 'omid_service' === $ptype ) :
						$turnaround = get_post_meta( $pid, '_omid_svc_turnaround', true );
						$insurance  = get_post_meta( $pid, '_omid_svc_insurance', true );
						$prep       = get_post_meta( $pid, '_omid_svc_prep', true );
						?>
						<div class="meta-row" style="margin-bottom:20px;">
							<?php if ( $turnaround ) : ?><span class="chip chip-blue"><?php echo omid_icon( 'clock', 14 ); ?> <?php echo esc_html( $turnaround ); ?></span><?php endif; ?>
							<?php if ( $insurance ) : ?><span class="chip chip-green"><?php echo omid_icon( 'shield', 14 ); ?> <?php echo esc_html( $insurance ); ?></span><?php endif; ?>
						</div>
						<?php if ( $prep ) : ?>
							<div class="v10-notice-amber">
								<strong><?php echo omid_icon( 'shield', 15 ); ?> آمادگی لازم پیش از مراجعه:</strong><br><?php echo esc_html( $prep ); ?>
							</div>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( has_post_thumbnail() && 'omid_doctor' !== $ptype ) : ?>
						<div style="margin-bottom:24px;border-radius:16px;overflow:hidden;border:1px solid var(--border);box-shadow:var(--lux-shadow-card);">
							<?php the_post_thumbnail( 'large', array( 'style' => 'width:100%;max-height:420px;object-fit:cover;display:block;' ) ); ?>
						</div>
					<?php endif; ?>

					<div class="lux-article-prose">
						<?php the_content(); ?>
					</div>

					<?php if ( 'omid_doctor' === $ptype ) :
						$parsed_week = function_exists( 'omid_parse_doctor_weekly_schedule' )
							? omid_parse_doctor_weekly_schedule( $doc_schedule )
							: array( 'rows' => array(), 'shift_key' => 'morning evening', 'shift_lbl' => 'صبح و عصر', 'hours_lbl' => '' );
						$doc_ins_list = array_filter( array_map( 'trim', explode( '،', (string) ( $settings['insurances'] ?? '' ) ) ) );
						// Auto-match closest department_id for direct doctor booking
						$matched_dept_id = 0;
						$doc_canon_spec  = function_exists( 'omid_normalize_doctor_specialty' )
							? omid_normalize_doctor_specialty( $doc_dept, $doc_degree )
							: $doc_dept;
						$all_depts_for_doc = get_posts( array( 'post_type' => 'omid_department', 'posts_per_page' => -1, 'post_status' => 'publish' ) );
						foreach ( $all_depts_for_doc as $dd ) {
							$dd_spec = function_exists( 'omid_normalize_doctor_specialty' ) ? omid_normalize_doctor_specialty( $dd->post_title ) : $dd->post_title;
							if ( $dd_spec === $doc_canon_spec ) {
								$matched_dept_id = (int) $dd->ID;
								break;
							}
						}
						$doc_shift_mode = 'both';
						if ( 'morning' === ( $parsed_week['shift_key'] ?? '' ) ) {
							$doc_shift_mode = 'morning';
						} elseif ( 'evening' === ( $parsed_week['shift_key'] ?? '' ) ) {
							$doc_shift_mode = 'evening';
						}
						?>
						<!-- Doctor Plus: Weekly Clinic Attendance Schedule Grid -->
						<div class="v10-guide-module omid-doc-schedule-module" id="doctor-weekly-schedule" style="margin-top:26px;">
							<span class="section-kicker">برنامه هفتگی حضور پزشک در کلینیک</span>
							<h2 style="margin:0 0 8px;font-size:20px;font-weight:900;color:var(--fg);border:0;padding:0;">روزها و ساعات ویزیت <?php the_title(); ?></h2>
							<p style="margin:0 0 14px;font-size:13.4px;color:var(--fg-muted);">
								<?php echo esc_html( $doc_schedule ?: 'شنبه تا پنج‌شنبه — هماهنگی با پذیرش کلینیک تخصصی' ); ?>
							</p>
							<?php if ( ! empty( $parsed_week['rows'] ) ) : ?>
								<div class="omid-doc-week-grid">
									<?php foreach ( $parsed_week['rows'] as $wrow ) : ?>
										<div class="omid-doc-day-cell <?php echo ! empty( $wrow['active'] ) ? 'is-active' : 'is-off'; ?>">
											<strong><?php echo esc_html( $wrow['label'] ); ?></strong>
											<span><?php echo esc_html( $wrow['shift'] ); ?></span>
											<?php if ( ! empty( $wrow['active'] ) && ! empty( $wrow['hours'] ) ) : ?>
												<small dir="ltr"><?php echo esc_html( $wrow['hours'] ); ?></small>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<?php if ( 'no' !== $doc_accepting ) : ?>
							<!-- Doctor Plus: Direct Inline Shamsi Appointment Booking on Doctor Profile -->
							<div class="v10-guide-module omid-doc-inline-book" id="doctor-direct-booking" style="margin-top:24px;">
								<span class="section-kicker">نوبت‌دهی آنلاین مستقیم (تقویم شمسی)</span>
								<h2 style="margin:0 0 8px;font-size:20px;font-weight:900;color:var(--fg);border:0;padding:0;">رزرو نوبت مستقیم از <?php the_title(); ?></h2>
								<p style="margin:0 0 16px;font-size:13.4px;color:var(--fg-muted);">تاریخ مراجعه را از تقویم شمسی انتخاب کنید تا کد پیگیری اختصاصی و رسید چاپی فوری برای شما صادر شود.</p>
								<form id="omid-doc-profile-booking-form" method="post" action="#doctor-direct-booking" novalidate data-doc-shift="<?php echo esc_attr( $doc_shift_mode ); ?>">
									<input type="hidden" name="doctor_id" value="<?php echo esc_attr( $pid ); ?>" />
									<input type="hidden" name="department_id" value="<?php echo esc_attr( $matched_dept_id ); ?>" />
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
											<label>کد ملی ۱۰ رقمی *</label>
											<input type="text" name="national_code" dir="ltr" aria-required="true" inputmode="numeric" maxlength="10" placeholder="۱۰ رقم بدون خط تیره" />
										</div>
										<div class="form-field">
											<label>تاریخ پیشنهادی مراجعه (شمسی) *</label>
											<input type="text" name="preferred_date" data-jalali-picker="1" inputmode="numeric" dir="ltr" autocomplete="off" aria-required="true" placeholder="انتخاب از تقویم شمسی (۱۴۰۵/۱۰/۰۵)" />
										</div>
										<div class="form-field">
											<label>شیفت مراجعه</label>
											<select name="time_slot">
												<?php if ( 'evening' !== $doc_shift_mode ) : ?>
													<option value="شیفت صبح (۹ تا ۱۳)">شیفت صبح (۹:۰۰ تا ۱۳:۰۰)</option>
												<?php endif; ?>
												<?php if ( 'morning' !== $doc_shift_mode ) : ?>
													<option value="شیفت عصر (۱۵ تا ۲۰)">شیفت عصر (۱۵:۰۰ تا ۲۰:۰۰)</option>
												<?php endif; ?>
												<option value="اولین وقت خالی">اولین وقت خالی</option>
											</select>
										</div>
										<div class="form-field">
											<label>بیمه درمانی</label>
											<select name="insurance">
												<option value="">انتخاب بیمه (اختیاری)...</option>
												<option value="آزاد">آزاد (بدون بیمه)</option>
												<?php foreach ( $doc_ins_list as $ins_opt ) : ?>
													<option value="<?php echo esc_attr( $ins_opt ); ?>"><?php echo esc_html( $ins_opt ); ?></option>
												<?php endforeach; ?>
												<option value="بیمه تکمیلی">سایر بیمه‌های تکمیلی</option>
											</select>
										</div>
									</div>
									<div class="form-field">
										<label>توضیحات تکمیلی (اختیاری)</label>
										<textarea name="notes" rows="2" placeholder="شرح مختصر علت مراجعه..."></textarea>
									</div>
									<div id="omid-doc-capacity-indicator" class="omid-capacity-pill" aria-live="polite" style="display:none;"></div>
									<button type="submit" class="btn btn-gold btn-lg" style="width:100%;">ثبت نوبت مستقیم و دریافت کد پیگیری</button>
									<div id="omid-doc-booking-msg" class="form-msg"></div>
								</form>
							</div>
						<?php endif; ?>
					<?php endif; ?>

					<?php
					$book_url = home_url( '/#appointment' );
					if ( 'omid_doctor' === $ptype ) {
						$book_url = '#doctor-direct-booking';
					} elseif ( 'omid_department' === $ptype ) {
						$book_url = add_query_arg( 'book_dept', $pid, home_url( '/' ) ) . '#appointment';
					}
					?>

					<div style="margin-top:30px;padding-top:20px;border-top:1px solid var(--border);display:flex;gap:10px;flex-wrap:wrap;">
						<?php if ( 'no' !== $doc_accepting ) : ?>
							<a href="<?php echo esc_url( $book_url ); ?>" class="btn btn-primary">
								<?php echo omid_icon( 'calendar', 16 ); ?>
								<span><?php echo 'omid_doctor' === $ptype ? 'دریافت نوبت از این پزشک' : 'دریافت نوبت آنلاین'; ?></span>
							</a>
						<?php endif; ?>
						<?php if ( 'omid_doctor' === $ptype ) : ?>
							<button type="button" class="btn btn-outline js-omid-copy-link" data-copy-url="<?php echo esc_url( get_permalink( $pid ) ); ?>">کپی لینک پروفایل</button>
						<?php endif; ?>
						<?php if ( $archive_url && 'post' !== $ptype ) : ?>
							<a href="<?php echo esc_url( $archive_url ); ?>" class="btn btn-secondary">مشاهده همه <?php echo esc_html( $ptype_label ); ?></a>
						<?php endif; ?>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-outline">بازگشت به صفحه اصلی</a>
					</div>

					<?php
					// Dynamic Related Doctors on Department or Doctor Single Page (v7.1)
					if ( function_exists( 'omid_get_doctors_by_specialty_label' ) && in_array( $ptype, array( 'omid_department', 'omid_doctor' ), true ) ) :
						$lookup_seed = ( 'omid_department' === $ptype ) ? get_the_title() : ( $doc_dept ?: $doc_degree );
						$rel_res     = omid_get_doctors_by_specialty_label( $lookup_seed, ( 'omid_department' === $ptype ? 8 : 4 ), ( 'omid_doctor' === $ptype ? $pid : 0 ) );
						$rel_docs    = $rel_res['doctors'];
						$rel_spec    = $rel_res['specialty'];
						if ( ! empty( $rel_docs ) ) :
							$doctors_arch = get_post_type_archive_link( 'omid_doctor' );
							?>
							<div style="margin-top:36px;padding-top:28px;border-top:1px solid var(--border);">
								<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
									<div>
										<span class="section-kicker" style="margin-bottom:4px;">تیم پزشکی بیمارستان امید</span>
										<h2 style="margin:0;font-size:20px;color:var(--navy);border:0;padding:0;">
											<?php echo 'omid_department' === $ptype ? 'پزشکان متخصص این بخش' : 'سایر پزشکان هم‌تخصص'; ?>
										</h2>
									</div>
									<a href="<?php echo esc_url( add_query_arg( 'spec', $rel_spec, $doctors_arch ) ); ?>" class="btn btn-outline btn-sm">
										<span>همه پزشکان <?php echo esc_html( $rel_spec ); ?></span>
										<?php echo omid_icon( 'arrow-l', 14 ); ?>
									</a>
								</div>

								<div class="grid-2" style="gap:16px;">
									<?php foreach ( $rel_docs as $rdoc ) :
										$r_deg  = get_post_meta( $rdoc->ID, '_omid_degree', true );
										$r_img  = omid_get_real_post_photo( $rdoc->ID, 'medium' );
										$r_init = omid_get_doctor_initials( $rdoc->post_title );
										$r_book = add_query_arg( 'book_doctor', $rdoc->ID, home_url( '/' ) ) . '#appointment';
										?>
										<div class="card v8-spotlight" style="padding:16px;margin:0;">
											<div class="doc-card-head" style="margin-bottom:12px;">
												<?php if ( '' !== $r_img ) : ?>
													<img src="<?php echo esc_url( $r_img ); ?>" alt="<?php echo esc_attr( $rdoc->post_title ); ?>" class="doc-avatar-real" style="object-position:top center;" loading="lazy" />
												<?php else : ?>
													<div class="doc-avatar-monogram" aria-hidden="true">
														<span><?php echo esc_html( $r_init ); ?></span>
													</div>
												<?php endif; ?>
												<div style="min-width:0;">
													<h3 class="doc-name" style="margin:0 0 3px;font-size:15px;"><a href="<?php echo esc_url( get_permalink( $rdoc->ID ) ); ?>" style="color:inherit;"><?php echo esc_html( $rdoc->post_title ); ?></a></h3>
													<div class="doc-degree" style="font-size:12.4px;color:var(--gold);"><?php echo esc_html( $r_deg ?: $rel_spec ); ?></div>
												</div>
											</div>
											<div class="doc-actions">
												<a href="<?php echo esc_url( $r_book ); ?>" class="btn btn-gold btn-sm" style="flex:1;">رزرو نوبت</a>
												<a href="<?php echo esc_url( get_permalink( $rdoc->ID ) ); ?>" class="btn btn-outline btn-sm">پروفایل</a>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>
					<?php elseif ( 'post' === $ptype ) :
						$rel_posts = get_posts( array(
							'post_type'      => 'post',
							'posts_per_page' => 3,
							'post_status'    => 'publish',
							'post__not_in'   => array( $pid ),
						) );
						if ( ! empty( $rel_posts ) ) : ?>
							<div style="margin-top:36px;padding-top:28px;border-top:1px solid var(--border);">
								<span class="section-kicker" style="margin-bottom:4px;">ادامه مطالعه</span>
								<h2 style="margin:0 0 16px;font-size:20px;color:var(--navy);border:0;padding:0;">سایر مطالب آموزشی بیمارستان امید</h2>
								<div class="grid-3" style="gap:14px;">
									<?php foreach ( $rel_posts as $rp ) :
										$rp_img = omid_get_real_post_photo( $rp->ID, 'medium' );
										?>
										<a href="<?php echo esc_url( get_permalink( $rp->ID ) ); ?>" class="card" style="padding:14px;display:flex;flex-direction:column;gap:8px;">
											<?php if ( '' !== $rp_img ) : ?>
												<img src="<?php echo esc_url( $rp_img ); ?>" alt="<?php echo esc_attr( $rp->post_title ); ?>" style="width:100%;height:110px;object-fit:cover;border-radius:10px;" loading="lazy" />
											<?php endif; ?>
											<strong style="font-size:13.8px;color:var(--navy);line-height:1.5;"><?php echo esc_html( $rp->post_title ); ?></strong>
										</a>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</article>

				<!-- Sticky Executive Clinical Sidebar -->
				<aside class="lux-inner-sidebar">
					<?php if ( 'omid_doctor' === $ptype ) : ?>
						<div class="lux-side-card">
							<h3>اطلاعات پروفایل پزشک</h3>
							<div class="lux-side-kv">
								<?php if ( $doc_degree ) : ?><div class="lux-side-kv-row"><span>تخصص</span><strong><?php echo esc_html( $doc_degree ); ?></strong></div><?php endif; ?>
								<?php if ( $doc_dept ) : ?><div class="lux-side-kv-row"><span>بخش / کلینیک</span><strong><?php echo esc_html( $doc_dept ); ?></strong></div><?php endif; ?>
								<?php if ( $doc_code ) : ?><div class="lux-side-kv-row"><span>کد نظام پزشکی</span><strong dir="ltr"><?php echo esc_html( $doc_code ); ?></strong></div><?php endif; ?>
								<?php if ( $doc_schedule ) : ?><div class="lux-side-kv-row"><span>برنامه حضور</span><strong><?php echo esc_html( $doc_schedule ); ?></strong></div><?php endif; ?>
								<?php if ( $doc_exp ) : ?><div class="lux-side-kv-row"><span>سابقه بالینی</span><strong><?php echo esc_html( $doc_exp ); ?></strong></div><?php endif; ?>
								<?php if ( $doc_langs ) : ?><div class="lux-side-kv-row"><span>زبان‌ها</span><strong><?php echo esc_html( $doc_langs ); ?></strong></div><?php endif; ?>
							</div>
						</div>
					<?php elseif ( 'omid_department' === $ptype ) : ?>
						<div class="lux-side-card">
							<h3>مشخصات و دسترسی بخش</h3>
							<div class="lux-side-kv">
								<?php if ( $dept_head ) : ?><div class="lux-side-kv-row"><span>رئیس / مسئول بخش</span><strong><?php echo esc_html( $dept_head ); ?></strong></div><?php endif; ?>
								<?php if ( $dept_floor ) : ?><div class="lux-side-kv-row"><span>موقعیت طبقه</span><strong><?php echo esc_html( $dept_floor ); ?></strong></div><?php endif; ?>
								<?php if ( $dept_beds ) : ?><div class="lux-side-kv-row"><span>ظرفیت</span><strong><?php echo esc_html( $dept_beds ); ?></strong></div><?php endif; ?>
								<?php if ( $dept_hours ) : ?><div class="lux-side-kv-row"><span>ساعات فعالیت</span><strong><?php echo esc_html( $dept_hours ); ?></strong></div><?php endif; ?>
								<?php if ( $dept_phone ) : ?><div class="lux-side-kv-row"><span>شماره تماس</span><strong dir="ltr"><?php echo esc_html( $dept_phone ); ?></strong></div><?php endif; ?>
							</div>
						</div>
					<?php endif; ?>

					<div class="lux-side-card is-dark">
						<h3>نوبت‌دهی و هماهنگی فوری</h3>
						<p style="margin:0 0 14px;font-size:13px;color:rgba(226,236,248,0.88);line-height:1.8;">
							برای ثبت نوبت کلینیک یا راهنمایی درباره خدمات این بخش با پذیرش بیمارستان امید در ارتباط باشید.
						</p>
						<div style="display:grid;gap:9px;">
							<a href="<?php echo esc_url( $book_url ); ?>" class="btn btn-gold" style="width:100%;">
								<?php echo omid_icon( 'calendar', 16 ); ?>
								<span>ثبت نوبت آنلاین</span>
							</a>
							<a href="tel:<?php echo esc_attr( $appt_tel ); ?>" class="btn btn-glass-dark" style="width:100%;">
								<?php echo omid_icon( 'phone', 15 ); ?>
								<span dir="ltr"><?php echo esc_html( $settings['appointment_phone'] ); ?></span>
							</a>
							<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-emergency" style="width:100%;">
								<?php echo omid_icon( 'emergency', 15 ); ?>
								<span>اورژانس ۲۴/۷: <span dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></span></span>
							</a>
						</div>
					</div>

					<div class="lux-side-card">
						<h3>دسترسی سریع پورتال</h3>
						<ul class="lux-side-links">
							<li><a href="<?php echo esc_url( get_post_type_archive_link( 'omid_doctor' ) ); ?>"><span>فهرست ۱۹۷ پزشک</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( get_post_type_archive_link( 'omid_department' ) ); ?>"><span>بخش‌ها و کلینیک‌ها</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/patient-guide/' ) ); ?>"><span>راهنمای مراجعین و طبقات</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/#care-pathway' ) ); ?>"><span>راهنمای هوشمند علائم</span><?php echo omid_icon( 'chevron-l', 15 ); ?></a></li>
						</ul>
					</div>
				</aside>
			</div>
		</div>
	</main>
<?php endwhile; ?>
<?php
get_footer();
