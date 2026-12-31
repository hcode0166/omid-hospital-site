<?php
get_header();
$settings = omid_get_settings();
$em_tel   = preg_replace( '/[^0-9+]/', '', (string) ( $settings['emergency_phone'] ?? '02144426690' ) );
$appt_tel = preg_replace( '/[^0-9+]/', '', (string) ( $settings['appointment_phone'] ?? '02144480185' ) );
$ptype    = get_post_type();
if ( is_post_type_archive( 'omid_doctor' ) || is_tax( 'omid_specialty' ) ) {
	$ptype = 'omid_doctor';
} elseif ( is_post_type_archive( 'omid_department' ) ) {
	$ptype = 'omid_department';
} elseif ( is_post_type_archive( 'omid_accreditation' ) ) {
	$ptype = 'omid_accreditation';
} elseif ( is_post_type_archive( 'omid_service' ) ) {
	$ptype = 'omid_service';
}

$hero_bg_map = array(
	'omid_doctor'        => '/wp-content/uploads/omid-real/lobby-1.jpg',
	'omid_department'    => '/wp-content/uploads/omid-real/royal-14.jpg',
	'omid_service'       => '/wp-content/uploads/omid-real/dept-imaging.jpg',
	'omid_accreditation' => '/wp-content/uploads/omid-real/hospital-exterior.jpg',
);
$archive_bg  = $hero_bg_map[ $ptype ] ?? '/wp-content/uploads/omid-real/lobby-6.jpg';

$subtitle_map = array(
	'omid_doctor'        => 'جستجوی زنده و فیلتر تخصصی میان تمامی پزشکان متخصص و فوق‌تخصص بیمارستان امید به تفکیک تخصص، روز حضور، شیفت و بیمه',
	'omid_department'    => 'معرفی جامع بخش‌های بستری، کلینیک‌های تخصصی، مراقبت‌های ویژه (ICU/NICU)، بخش رویال (VIP) و IPD',
	'omid_service'       => 'خدمات تشخیصی، آزمایشگاه پاتوبیولوژی، تصویربرداری پزشکی MRI/CT و چکاپ تخصصی',
	'omid_accreditation' => 'گزارش شفاف سنجه‌های اعتباربخشی ملی، ایمنی بیمار و پایش مستمر کیفیت خدمات درمانی',
);
$archive_sub = $subtitle_map[ $ptype ] ?? 'تازه‌ترین اخبار، اطلاعیه‌ها و مطالب آموزشی پزشکان بیمارستان تخصصی و فوق‌تخصصی امید';

$doc_specs     = array();
$total_doctors = 0;
global $wp_query;
$total_items = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;

if ( 'omid_doctor' === $ptype && have_posts() ) {
	$total_doctors = (int) count( $wp_query->posts );
	foreach ( $wp_query->posts as $dpost ) {
		$d_dept = get_post_meta( $dpost->ID, '_omid_dept_name', true );
		$d_deg  = get_post_meta( $dpost->ID, '_omid_degree', true );
		$d_spec = function_exists( 'omid_normalize_doctor_specialty' )
			? omid_normalize_doctor_specialty( $d_dept, $d_deg )
			: ( $d_dept ?: 'پزشک متخصص' );
		if ( ! isset( $doc_specs[ $d_spec ] ) ) {
			$doc_specs[ $d_spec ] = 0;
		}
		$doc_specs[ $d_spec ]++;
	}
	arsort( $doc_specs );
}

$grid_class = 'grid-3';
if ( 'omid_doctor' === $ptype ) {
	$grid_class = 'v10-doc-grid';
} elseif ( 'omid_department' === $ptype ) {
	$grid_class = 'v6-dept-grid';
} elseif ( 'omid_service' === $ptype ) {
	$grid_class = 'v10-diag-grid';
}
?>

<!-- CINEMATIC ARCHIVE HERO (Lovable v10.1) -->
<section class="lux-inner-hero">
	<div class="lux-inner-hero-bg" style="background-image:url('<?php echo esc_url( $archive_bg ); ?>');" aria-hidden="true"></div>
	<div class="lux-inner-hero-overlay" aria-hidden="true"></div>
	<div class="v8-hero-grid-overlay" aria-hidden="true"></div>
	<div class="container">
		<div class="lux-inner-hero-row">
			<div>
				<nav class="lux-breadcrumb" aria-label="مسیر صفحه">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
					<span>/</span>
					<span><?php echo esc_html( get_the_archive_title() ); ?></span>
				</nav>
				<div class="lux-eyebrow" style="margin-bottom:12px;">
					<span class="lux-eyebrow-dot"></span>
					<span>پورتال رسمی بیمارستان تخصصی و فوق تخصصی امید</span>
				</div>
				<h1><?php echo esc_html( get_the_archive_title() ); ?></h1>
				<p class="lux-inner-hero-sub"><?php echo esc_html( $archive_sub ); ?></p>

				<div class="lux-inner-chips">
					<?php if ( 'omid_doctor' === $ptype ) : ?>
						<span class="lux-hero-chip is-gold"><?php echo omid_icon( 'stethoscope', 14 ); ?> <?php echo esc_html( $total_doctors ); ?> پزشک ثبت‌شده</span>
						<span class="lux-hero-chip"><?php echo omid_icon( 'award', 14 ); ?> <?php echo esc_html( count( $doc_specs ) ); ?> گروه تخصصی فعال</span>
					<?php elseif ( $total_items > 0 ) : ?>
						<span class="lux-hero-chip is-gold"><?php echo omid_icon( 'building', 14 ); ?> <?php echo esc_html( $total_items ); ?> مورد فعال</span>
					<?php endif; ?>
					<span class="lux-hero-chip"><?php echo omid_icon( 'phone', 14 ); ?> پذیرش: <span dir="ltr"><?php echo esc_html( $settings['appointment_phone'] ); ?></span></span>
				</div>
			</div>

			<div style="display:flex;gap:10px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( home_url( '/#appointment' ) ); ?>" class="btn btn-gold">
					<?php echo omid_icon( 'calendar', 16 ); ?>
					<span>نوبت‌دهی آنلاین</span>
				</a>
				<a href="tel:<?php echo esc_attr( $em_tel ); ?>" class="btn btn-glass-dark">
					<?php echo omid_icon( 'emergency', 16 ); ?>
					<span dir="ltr"><?php echo esc_html( $settings['emergency_phone'] ); ?></span>
				</a>
			</div>
		</div>
	</div>
</section>

<main class="lux-inner-shell">
	<div class="container">
		<?php if ( 'omid_doctor' === $ptype ) : ?>
			<div class="lux-archive-filter-glass v8-spotlight">
				<div class="filter-bar" style="margin-bottom:14px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
					<div class="search-box" style="flex:1 1 280px;min-width:240px;">
						<?php echo omid_icon( 'search', 16 ); ?>
						<input type="search" id="omid-doc-search" class="search-input" placeholder="جستجوی نام پزشک، تخصص، بخش یا کد نظام پزشکی..." autocomplete="off" />
					</div>

					<select id="omid-doc-spec-select" class="v10-glass-select" aria-label="فیلتر بر اساس گروه تخصصی" style="flex:0 1 220px;min-width:175px;">
						<option value="all">همه گروه‌های تخصصی (<?php echo esc_html( $total_doctors ); ?>)</option>
						<?php foreach ( $doc_specs as $spec_label => $spec_cnt ) : ?>
							<option value="<?php echo esc_attr( $spec_label ); ?>">
								<?php echo esc_html( $spec_label . ' (' . $spec_cnt . ')' ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<select id="omid-doc-ins-select" class="v10-glass-select" aria-label="فیلتر بر اساس بیمه" style="flex:0 1 175px;min-width:145px;">
						<option value="all">همه بیمه‌ها</option>
						<option value="تامین اجتماعی">تأمین اجتماعی</option>
						<option value="بیمه سلامت">بیمه سلامت</option>
						<option value="نیروهای مسلح">نیروهای مسلح</option>
						<option value="بیمه تکمیلی">بیمه‌های تکمیلی</option>
						<option value="آزاد">آزاد</option>
					</select>

					<select id="omid-doc-day-select" class="v10-glass-select" aria-label="فیلتر بر اساس روز حضور" style="flex:0 1 155px;min-width:130px;">
						<option value="all">همه روزها</option>
						<option value="sat">شنبه</option>
						<option value="sun">یکشنبه</option>
						<option value="mon">دوشنبه</option>
						<option value="tue">سه‌شنبه</option>
						<option value="wed">چهارشنبه</option>
						<option value="thu">پنج‌شنبه</option>
					</select>

					<select id="omid-doc-shift-select" class="v10-glass-select" aria-label="فیلتر بر اساس شیفت و ساعت" style="flex:0 1 160px;min-width:135px;">
						<option value="all">همه ساعات</option>
						<option value="morning">شیفت صبح (۹ تا ۱۳)</option>
						<option value="evening">شیفت عصر (۱۴ تا ۲۰)</option>
					</select>

					<select id="omid-doc-gender-select" class="v10-glass-select" aria-label="فیلتر بر اساس جنسیت پزشک" style="flex:0 1 145px;min-width:125px;">
						<option value="all">جنسیت: همه</option>
						<option value="female">پزشک خانم</option>
						<option value="male">پزشک آقا</option>
					</select>

					<label class="v10-check-pill">
						<input type="checkbox" id="omid-doc-accepting-only" />
						<span>فقط نوبت فعال</span>
					</label>

					<button type="button" id="omid-doc-reset" class="btn btn-outline btn-sm" style="display:none;">پاک کردن فیلتر</button>
				</div>

				<?php if ( ! empty( $doc_specs ) ) : ?>
					<div id="omid-doc-filters" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
						<button type="button" class="pill-btn active" data-filter="all">همه پزشکان (<?php echo esc_html( $total_doctors ); ?>)</button>
						<?php foreach ( array_slice( $doc_specs, 0, 12, true ) as $spec_label => $spec_cnt ) : ?>
							<button type="button" class="pill-btn" data-filter="<?php echo esc_attr( $spec_label ); ?>">
								<?php echo esc_html( $spec_label ); ?> <span style="opacity:.75;font-size:11.5px;">(<?php echo esc_html( $spec_cnt ); ?>)</span>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="v10-archive-meta">
					<span id="omid-doc-count" data-total="<?php echo esc_attr( $total_doctors ); ?>">
						نمایش <strong><?php echo esc_html( $total_doctors ); ?></strong> از <strong><?php echo esc_html( $total_doctors ); ?></strong> پزشک بیمارستان امید
					</span>
					<span>تعداد گروه‌های تخصصی فعال: <strong><?php echo esc_html( count( $doc_specs ) ); ?></strong></span>
				</div>
			</div>
		<?php elseif ( 'omid_department' === $ptype ) :
			$dept_types = get_terms( array( 'taxonomy' => 'omid_dept_type', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
			?>
			<div class="lux-archive-filter-glass v8-spotlight">
				<div class="filter-bar" style="margin-bottom:12px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
					<div class="search-box" style="flex:1 1 300px;min-width:240px;">
						<?php echo omid_icon( 'search', 16 ); ?>
						<input type="search" id="omid-dept-search" class="search-input" placeholder="جستجوی نام بخش، کلینیک، طبقه یا خدمات (مثلاً قلب، ICU، رویال، MRI)..." autocomplete="off" />
					</div>
					<button type="button" id="omid-dept-reset" class="btn btn-outline btn-sm" style="display:none;">پاک کردن فیلتر</button>
				</div>
				<?php if ( ! is_wp_error( $dept_types ) && ! empty( $dept_types ) ) : ?>
					<div id="omid-dept-filters" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
						<button type="button" class="pill-btn active" data-filter="all">همه بخش‌ها (<?php echo esc_html( $total_items ); ?>)</button>
						<?php foreach ( $dept_types as $dt ) : ?>
							<button type="button" class="pill-btn" data-filter="<?php echo esc_attr( $dt->slug ); ?>">
								<?php echo esc_html( $dt->name ); ?> <span style="opacity:.75;font-size:11.5px;">(<?php echo esc_html( $dt->count ); ?>)</span>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="v10-archive-meta">
					<span id="omid-dept-count" data-total="<?php echo esc_attr( $total_items ); ?>">
						نمایش <strong><?php echo esc_html( $total_items ); ?></strong> بخش و کلینیک فعال بیمارستان امید
					</span>
					<span>پذیرش و راهنمایی: <strong dir="ltr"><?php echo esc_html( $settings['appointment_phone'] ); ?></strong></span>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<div class="<?php echo esc_attr( $grid_class ); ?>">
				<?php while ( have_posts() ) : the_post();
					$pid = get_the_ID();
					if ( 'omid_doctor' === $ptype ) :
						$degree    = get_post_meta( $pid, '_omid_degree', true );
						$code      = get_post_meta( $pid, '_omid_medical_code', true );
						$schedule  = get_post_meta( $pid, '_omid_schedule', true );
						$dept_n    = get_post_meta( $pid, '_omid_dept_name', true );
						$accepting = get_post_meta( $pid, '_omid_accepting', true );
						if ( '' === $accepting ) {
							$accepting = 'yes';
						}
						$canonical = function_exists( 'omid_normalize_doctor_specialty' )
							? omid_normalize_doctor_specialty( $dept_n, $degree )
							: ( $dept_n ?: 'پزشک متخصص' );
						$real_img  = omid_get_real_post_photo( $pid, 'medium_large' );
						$initials  = omid_get_doctor_initials( get_the_title() );
						$haystack  = get_the_title() . ' ' . $degree . ' ' . $dept_n . ' ' . $canonical . ' ' . $code;
						$doc_ins   = get_post_meta( $pid, '_omid_insurances', true );
						if ( '' === $doc_ins ) {
							$doc_ins = 'تامین اجتماعی بیمه سلامت نیروهای مسلح بیمه تکمیلی آزاد';
						}
						$doc_gender = strtolower( trim( (string) get_post_meta( $pid, '_omid_gender', true ) ) );
						if ( '' === $doc_gender ) {
							$t_clean = str_replace( array( 'دکتر', 'پروفسور', 'خانم', 'آقای', 'سرکار' ), '', get_the_title() );
							$f_names = array( 'مریم', 'زهرا', 'فاطمه', 'سارا', 'نرگس', 'الهام', 'شیوا', 'لیلا', 'آزاده', 'فرزانه', 'مهسا', 'سمیه', 'ریحانه', 'شقایق', 'نگار', 'نسرین', 'منیره', 'محبوبه', 'معصومه', 'شهلا', 'ناهید', 'سهیلا', 'افسانه', 'اعظم', 'اکرم', 'صدیقه', 'طاهره', 'زهره', 'رویا', 'رؤیا', 'بیتا', 'آرزو', 'غزاله', 'هانیه', 'شبنم', 'نسترن', 'مهناز', 'فرشته', 'الهه', 'مژگان', 'مرجان', 'کتایون', 'پریسا', 'ندا', 'سحر', 'سمیرا', 'سپیده', 'سودابه', 'تهمینه', 'طناز', 'لادن', 'مینا', 'مهشید', 'مونا', 'نازنین', 'نیلوفر', 'پروین', 'سیمین', 'ثریا', 'وحیده', 'یاسمن', 'زیبا', 'حدیث', 'فائزه', 'مرضیه', 'نفیسه', 'راضیه', 'زینب', 'خدیجه', 'عاطفه', 'بهاره', 'بنفشه', 'دنیا', 'فروغ', 'گیتا', 'هستی', 'هنگامه', 'لاله', 'مائده', 'مهتاب', 'پگاه', 'راحله', 'ساناز', 'شادی', 'شیما', 'سمانه', 'تارا', 'ترانه', 'صبا', 'پریوش', 'مهین', 'شهناز', 'فریبا', 'میترا', 'ماندانا', 'آتنا', 'آیدا', 'حنانه', 'سودا', 'مهدیه' );
							$is_fem  = ( false !== mb_strpos( get_the_title(), 'خانم' ) );
							if ( ! $is_fem ) {
								$parts = preg_split( '/\s+/u', trim( $t_clean ) );
								$first = $parts[0] ?? '';
								if ( in_array( $first, $f_names, true ) ) {
									$is_fem = true;
								}
							}
							$doc_gender = $is_fem ? 'female' : 'male';
						}
						$parsed_sched = function_exists( 'omid_parse_doctor_weekly_schedule' )
							? omid_parse_doctor_weekly_schedule( $schedule )
							: array( 'days' => array( 'sat', 'sun', 'mon', 'tue', 'wed', 'thu' ), 'shift_key' => 'morning evening' );
						$doc_days     = $parsed_sched['days'];
						$doc_shift    = $parsed_sched['shift_key'];
						$sp_slugs     = wp_get_object_terms( $pid, 'omid_specialty', array( 'fields' => 'slugs' ) );
						$sp_slug_str  = ( ! is_wp_error( $sp_slugs ) && ! empty( $sp_slugs ) ) ? implode( ' ', $sp_slugs ) : '';
						?>
						<article class="v10-doc-card omid-doc-card v8-spotlight" data-doc-spec="<?php echo esc_attr( $canonical ); ?>" data-doc-spec-slug="<?php echo esc_attr( $sp_slug_str ); ?>" data-doc-accepting="<?php echo esc_attr( $accepting ); ?>" data-doc-search="<?php echo esc_attr( $haystack ); ?>" data-doc-ins="<?php echo esc_attr( $doc_ins ); ?>" data-doc-days="<?php echo esc_attr( implode( ' ', $doc_days ) ); ?>" data-doc-shift="<?php echo esc_attr( $doc_shift ); ?>" data-doc-gender="<?php echo esc_attr( $doc_gender ); ?>">
							<a href="<?php the_permalink(); ?>" class="v10-doc-media">
								<?php if ( '' !== $real_img ) : ?>
									<img src="<?php echo esc_url( $real_img ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
								<?php else : ?>
									<div class="doc-avatar-monogram" style="width:96px;height:96px;font-size:26px;" aria-hidden="true">
										<span><?php echo esc_html( $initials ); ?></span>
									</div>
								<?php endif; ?>
							</a>

							<div class="v10-doc-body">
								<h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
								<div class="v10-doc-title"><?php echo esc_html( $degree ?: $canonical ); ?></div>
								<div class="v10-doc-meta">
									<?php echo omid_icon( 'calendar', 14 ); ?>
									<span><?php echo esc_html( $schedule ?: $canonical ); ?></span>
								</div>
								<?php if ( $code ) : ?>
									<div class="v10-doc-meta" style="margin-top:-8px;">
										<?php echo omid_icon( 'shield', 13 ); ?>
										<span>نظام پزشکی: <strong dir="ltr" style="color:var(--fg);"><?php echo esc_html( $code ); ?></strong></span>
									</div>
								<?php endif; ?>

								<div class="v10-doc-actions">
									<?php if ( 'no' === $accepting ) : ?>
										<a href="<?php the_permalink(); ?>" class="btn btn-outline btn-sm" style="flex:1;">مشاهده پروفایل</a>
									<?php else : ?>
										<a href="<?php echo esc_url( add_query_arg( 'book_doctor', $pid, home_url( '/' ) ) . '#appointment' ); ?>" class="btn btn-gold btn-sm" style="flex:1;">رزرو نوبت</a>
										<a href="<?php the_permalink(); ?>" class="btn btn-outline btn-sm">پروفایل</a>
									<?php endif; ?>
								</div>
							</div>
						</article>

					<?php elseif ( 'omid_department' === $ptype ) :
						$ico_name  = omid_get_clinical_icon_name( get_the_title() );
						$organ_key = function_exists( 'omid_get_organ_key_for_title' ) ? omid_get_organ_key_for_title( get_the_title() ) : 'heart';
						$phone     = get_post_meta( $pid, '_omid_dept_phone', true );
						$floor     = get_post_meta( $pid, '_omid_dept_floor', true );
						$beds      = get_post_meta( $pid, '_omid_dept_beds', true );
						$photo     = omid_get_real_post_photo( $pid );
						$dept_hay  = get_the_title() . ' ' . get_the_excerpt() . ' ' . $floor . ' ' . $beds . ' ' . $phone;
						$dt_slugs  = wp_get_object_terms( $pid, 'omid_dept_type', array( 'fields' => 'slugs' ) );
						$dt_cat    = ( ! is_wp_error( $dt_slugs ) && ! empty( $dt_slugs ) ) ? implode( ' ', $dt_slugs ) : '';
						?>
						<article class="v6-dept-card omid-dept-card v8-spotlight" data-dept-cat="<?php echo esc_attr( $dt_cat ); ?>" data-dept-search="<?php echo esc_attr( $dept_hay ); ?>">
							<?php if ( '' !== $photo ) : ?>
								<a href="<?php the_permalink(); ?>" class="v6-dept-img-wrap">
									<img src="<?php echo esc_url( $photo ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
									<?php if ( $floor ) : ?>
										<span class="v6-dept-floor-pill"><?php echo esc_html( $floor ); ?></span>
									<?php endif; ?>
								</a>
							<?php else : ?>
								<a href="<?php the_permalink(); ?>" class="v6-dept-icon-stage">
									<span class="v8-stage-ecg" aria-hidden="true">
										<svg viewBox="0 0 420 50" preserveAspectRatio="none" fill="none">
											<path d="M0 26 H125 L138 26 L148 10 L160 42 L172 6 L184 36 L195 26 H420" stroke="rgba(242,210,139,0.22)" stroke-width="1.5"/>
											<path class="v8-ecg-glow-path" d="M0 26 H125 L138 26 L148 10 L160 42 L172 6 L184 36 L195 26 H420" stroke="#5eead4" stroke-width="2.2" stroke-linecap="round"/>
										</svg>
									</span>
									<span class="omid-dept-organ-stage" aria-hidden="true">
										<?php echo function_exists( 'omid_render_organ_svg' ) ? omid_render_organ_svg( $organ_key, 72 ) : omid_icon( $ico_name, 38 ); ?>
									</span>
									<?php if ( $floor ) : ?>
										<span class="v6-dept-floor-pill"><?php echo esc_html( $floor ); ?></span>
									<?php endif; ?>
								</a>
							<?php endif; ?>

							<div class="v6-dept-body">
								<h3 style="display:flex;align-items:center;gap:10px;">
									<span class="omid-dept-organ-wrap" aria-hidden="true">
										<?php echo function_exists( 'omid_render_organ_svg' ) ? omid_render_organ_svg( $organ_key, 40 ) : omid_icon( $ico_name, 19 ); ?>
									</span>
									<a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a>
								</h3>
								<p><?php echo esc_html( get_the_excerpt() ); ?></p>

								<?php if ( $beds || $phone ) : ?>
									<div class="meta-row" style="margin-bottom:14px;">
										<?php if ( $beds ) : ?><span class="chip chip-blue"><?php echo esc_html( $beds ); ?></span><?php endif; ?>
										<?php if ( $phone ) : ?><span class="chip" dir="ltr"><?php echo esc_html( $phone ); ?></span><?php endif; ?>
									</div>
								<?php endif; ?>

								<a href="<?php the_permalink(); ?>" class="v6-dept-foot">
									<span>اطلاعات بخش و پزشکان</span>
									<span style="display:inline-flex;align-items:center;gap:4px;">مشاهده <?php echo omid_icon( 'chevron-l', 15 ); ?></span>
								</a>
							</div>
						</article>

					<?php elseif ( 'omid_accreditation' === $ptype ) :
						$code   = get_post_meta( $pid, '_omid_acc_code', true );
						$level  = get_post_meta( $pid, '_omid_acc_level', true );
						$score  = (int) get_post_meta( $pid, '_omid_acc_score', true );
						$owner  = get_post_meta( $pid, '_omid_acc_owner', true );
						$status = get_post_meta( $pid, '_omid_acc_status', true );
						$badge  = 'completed' === $status ? array( 'تکمیل‌شده', 'chip-green' ) : ( 'attention' === $status ? array( 'نیازمند توجه', 'chip-red' ) : array( 'در حال پایش', 'chip-amber' ) );
						?>
						<article class="card v8-spotlight">
							<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
								<span class="chip chip-blue" dir="ltr"><?php echo esc_html( $code ); ?></span>
								<span class="chip <?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $level ); ?> • <?php echo esc_html( $badge[0] ); ?></span>
							</div>
							<h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
							<div class="acc-progress-track"><div class="acc-progress-fill" style="width:<?php echo esc_attr( $score ); ?>%;"></div></div>
							<div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--fg-muted);">
								<span><?php echo esc_html( $owner ); ?></span>
								<strong style="color:var(--gold);"><?php echo esc_html( $score ); ?>%</strong>
							</div>
						</article>

					<?php elseif ( 'omid_service' === $ptype ) :
						$ico_name = omid_get_clinical_icon_name( get_the_title() );
						$turn     = get_post_meta( $pid, '_omid_svc_turnaround', true );
						?>
						<a href="<?php the_permalink(); ?>" class="v10-diag-card v8-spotlight">
							<span class="v10-diag-ico"><?php echo omid_icon( $ico_name, 28 ); ?></span>
							<h3><?php the_title(); ?></h3>
							<p><?php echo esc_html( get_the_excerpt() ); ?></p>
							<span class="v10-diag-link">
								<span><?php echo $turn ? esc_html( $turn ) : 'مشاهده جزئیات'; ?></span>
								<?php echo omid_icon( 'chevron-l', 14 ); ?>
							</span>
						</a>

					<?php else :
						$photo = omid_get_real_post_photo( $pid, 'medium_large' );
						?>
						<article class="v6-dept-card v8-spotlight">
							<a href="<?php the_permalink(); ?>" class="v6-dept-img-wrap" style="height:200px;">
								<?php if ( '' !== $photo ) : ?>
									<img src="<?php echo esc_url( $photo ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
								<?php else : ?>
									<img src="/wp-content/uploads/omid-real/lobby-5.jpg" alt="<?php the_title_attribute(); ?>" loading="lazy" />
								<?php endif; ?>
								<span class="v6-dept-floor-pill"><?php echo omid_icon( 'calendar', 12 ); ?> <?php echo esc_html( omid_jalali_post_date() ); ?></span>
							</a>
							<div class="v6-dept-body">
								<h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
								<p><?php echo esc_html( get_the_excerpt() ); ?></p>
								<a href="<?php the_permalink(); ?>" class="v6-dept-foot">
									<span>مطالعه مقاله</span>
									<span style="display:inline-flex;align-items:center;gap:4px;">ادامه <?php echo omid_icon( 'chevron-l', 15 ); ?></span>
								</a>
							</div>
						</article>
					<?php endif; ?>
				<?php endwhile; ?>
			</div>

			<?php if ( 'omid_doctor' === $ptype ) : ?>
				<div id="omid-doc-empty" class="lux-glass-article" style="display:none;text-align:center;padding:34px;margin-top:20px;">
					<p style="margin:0 0 14px;font-size:15.5px;color:var(--fg);font-weight:700;">هیچ پزشکی با فیلتر یا عبارت جستجوی فعلی یافت نشد.</p>
					<button type="button" class="btn btn-gold btn-sm" onclick="var r=document.getElementById('omid-doc-reset');if(r)r.click();">نمایش همه پزشکان</button>
				</div>
			<?php elseif ( 'omid_department' === $ptype ) : ?>
				<div id="omid-dept-empty" class="lux-glass-article" style="display:none;text-align:center;padding:34px;margin-top:20px;">
					<p style="margin:0 0 14px;font-size:15.5px;color:var(--fg);font-weight:700;">هیچ بخشی با عبارت جستجوی فعلی یافت نشد.</p>
					<button type="button" class="btn btn-gold btn-sm" onclick="var r=document.getElementById('omid-dept-reset');if(r)r.click();">نمایش همه بخش‌ها</button>
				</div>
			<?php endif; ?>

			<div style="margin-top:34px;text-align:center;">
				<?php the_posts_pagination(); ?>
			</div>
		<?php else : ?>
			<div class="lux-glass-article">
				<p style="margin:0;">در حال حاضر موردی در این بخش ثبت نشده است.</p>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
