<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$settings         = omid_get_settings();
$doctors_arch_url = get_post_type_archive_link( 'omid_doctor' );
$depts_arch_url   = get_post_type_archive_link( 'omid_department' );

$show_hub   = '0' !== (string) ( $settings['show_patient_hub'] ?? '1' );

$balad_url  = ! empty( $settings['balad_url'] ) ? $settings['balad_url'] : 'https://balad.ir/p/2ZleUxrwWwggKY';
$neshan_url = ! empty( $settings['neshan_url'] ) ? $settings['neshan_url'] : 'https://neshan.org/maps/@35.765315,51.316083,21z,0p/places/eba9d2f904d271bcbc164c128379ae38';
$gmaps_url  = ! empty( $settings['google_maps_url'] ) ? $settings['google_maps_url'] : 'https://maps.app.goo.gl/CPXZLBDfWECzEXa69';

$clinic_rows = class_exists( 'Omid_Portal_Manager' ) ? Omid_Portal_Manager::get_clinic_schedule() : array();
$checklists  = class_exists( 'Omid_Portal_Manager' ) ? Omid_Portal_Manager::get_checklists() : array();
$floors_data = class_exists( 'Omid_Portal_Manager' ) ? Omid_Portal_Manager::get_floor_guide() : array();
?>

<?php if ( $show_hub ) : ?>
<!-- 2B. UNIFIED INTERACTIVE PATIENT HUB (4 TABS MANAGED FROM ADMIN PANEL) -->
<section id="patient-hub" class="section section-white lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">میز هوشمند مراجعین</span>
				<h2>همه‌چیز برای یک مراجعه آگاهانه، در یک نگاه</h2>
				<p>مسیر انتخاب پزشک، برنامه هفتگی کلینیک‌ها، چک‌لیست آمادگی و نقشه طبقات بیمارستان را بدون سردرگمی بررسی کنید</p>
			</div>
			<a href="<?php echo esc_url( $doctors_arch_url ); ?>" class="btn btn-primary btn-sm">
				<span>جستجو میان <?php echo esc_html( $settings['doctors_count'] ); ?> پزشک</span>
				<?php echo omid_icon( 'arrow-l', 15 ); ?>
			</a>
		</div>

		<div class="v6-hub-card">
			<div class="v6-hub-nav" role="tablist" aria-label="میز هوشمند مراجعین">
				<button type="button" class="v6-hub-tab active" data-hub-target="hub-pathway" role="tab" aria-selected="true">
					<?php echo omid_icon( 'stethoscope', 17 ); ?>
					<span>راهنمای علائم و تخصص</span>
				</button>
				<button type="button" class="v6-hub-tab" data-hub-target="hub-schedule" role="tab" aria-selected="false">
					<?php echo omid_icon( 'calendar', 17 ); ?>
					<span>برنامه هفتگی کلینیک‌ها</span>
				</button>
				<button type="button" class="v6-hub-tab" data-hub-target="hub-prep" role="tab" aria-selected="false">
					<?php echo omid_icon( 'clipboard', 17 ); ?>
					<span>چک‌لیست آمادگی بیمار</span>
				</button>
				<button type="button" class="v6-hub-tab" data-hub-target="hub-floors" role="tab" aria-selected="false">
					<?php echo omid_icon( 'map-pin', 17 ); ?>
					<span>نقشه طبقات و مسیریابی</span>
				</button>
			</div>

			<div class="v6-hub-body">
				<!-- TAB 1: SYMPTOM-TO-CARE PATHWAY -->
				<div id="care-pathway" class="v6-hub-pane active" data-hub-pane="hub-pathway">
					<div class="wc-symptom-grid">
						<div class="wc-symptom-pills" role="tablist" aria-label="انتخاب علامت یا نیاز درمانی">
							<button type="button" class="wc-symptom-btn active" data-symptom-key="heart">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'heart', 18 ); ?></span>
								<span>قلب و قفسه سینه</span>
							</button>
							<button type="button" class="wc-symptom-btn" data-symptom-key="neuro">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'brain', 18 ); ?></span>
								<span>سردرد و ستون فقرات</span>
							</button>
							<button type="button" class="wc-symptom-btn" data-symptom-key="women">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'shield', 18 ); ?></span>
								<span>زنان و بارداری</span>
							</button>
							<button type="button" class="wc-symptom-btn" data-symptom-key="kids">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'baby', 18 ); ?></span>
								<span>کودکان و نوزادان</span>
							</button>
							<button type="button" class="wc-symptom-btn" data-symptom-key="ortho">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'activity', 18 ); ?></span>
								<span>استخوان و مفاصل</span>
							</button>
							<button type="button" class="wc-symptom-btn" data-symptom-key="internal">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'stethoscope', 18 ); ?></span>
								<span>گوارش، دیابت و داخلی</span>
							</button>
							<button type="button" class="wc-symptom-btn" data-symptom-key="ent_eye">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'scan', 18 ); ?></span>
								<span>چشم، گوش و حلق</span>
							</button>
							<button type="button" class="wc-symptom-btn" data-symptom-key="surgery">
								<span class="wc-symptom-ico"><?php echo omid_icon( 'surgery', 18 ); ?></span>
								<span>جراحی و لاپاراسکوپی</span>
							</button>
						</div>

						<div id="omid-pathway-result" class="wc-pathway-card" data-doctors-url="<?php echo esc_url( $doctors_arch_url ); ?>"></div>
					</div>
				</div>

				<!-- TAB 2: WEEKLY CLINIC SCHEDULE (DYNAMIC FROM ADMIN PANEL) -->
				<div id="clinic-schedule" class="v6-hub-pane" data-hub-pane="hub-schedule">
					<div class="wc-schedule-toolbar" style="border-radius:14px;border:1px solid var(--border);margin-bottom:16px;">
						<div class="search-box" style="min-width:240px;flex:1 1 260px;">
							<?php echo omid_icon( 'search', 15 ); ?>
							<input type="search" id="omid-schedule-search" class="search-input" placeholder="جستجوی نام کلینیک (قلب، زنان، ارتوپدی...)" />
						</div>
						<select id="omid-schedule-day" class="v10-glass-select" aria-label="فیلتر بر اساس روز هفته">
							<option value="all">همه روزهای هفته</option>
							<option value="sat">شنبه</option>
							<option value="sun">یکشنبه</option>
							<option value="mon">دوشنبه</option>
							<option value="tue">سه‌شنبه</option>
							<option value="wed">چهارشنبه</option>
							<option value="thu">پنج‌شنبه</option>
						</select>
					</div>

					<div class="wc-schedule-table-scroll" style="border:1px solid var(--border);border-radius:16px;">
						<table class="wc-schedule-table">
							<thead>
								<tr>
									<th>کلینیک تخصصی</th>
									<th>روزهای فعالیت</th>
									<th>شیفت</th>
									<th>موقعیت</th>
									<th>اقدام</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $clinic_rows as $cr ) :
									$spec_link   = ! empty( $cr['spec'] ) ? add_query_arg( 'spec', $cr['spec'], $doctors_arch_url ) : $doctors_arch_url;
									$badge_class = ( ( $cr['shift_type'] ?? '' ) === 'both' ) ? 'is-both' : '';
									?>
									<tr class="wc-schedule-row" data-sched-text="<?php echo esc_attr( ( $cr['title'] ?? '' ) . ' ' . ( $cr['days_label'] ?? '' ) . ' ' . ( $cr['floor'] ?? '' ) ); ?>" data-sched-days="<?php echo esc_attr( $cr['days'] ?? '' ); ?>">
										<td><strong style="color:var(--navy);"><?php echo esc_html( $cr['title'] ?? '' ); ?></strong></td>
										<td><?php echo esc_html( $cr['days_label'] ?? '' ); ?></td>
										<td><span class="wc-shift-badge <?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( $cr['shift'] ?? '' ); ?></span></td>
										<td><?php echo esc_html( $cr['floor'] ?? '' ); ?></td>
										<td>
											<div style="display:flex;gap:6px;flex-wrap:wrap;">
												<a href="<?php echo esc_url( $spec_link ); ?>" class="btn btn-outline btn-sm">پزشکان</a>
												<a href="#appointment" class="btn btn-primary btn-sm" data-open-portal-tab="book">نوبت</a>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>

				<!-- TAB 3: INTERACTIVE PRE-VISIT CHECKLISTS (DYNAMIC FROM ADMIN PANEL) -->
				<div id="wayfinding-prep" class="v6-hub-pane" data-hub-pane="hub-prep" data-wc-tabs>
					<div class="wc-tabs-row" style="margin-top:0;">
						<button type="button" class="wc-tab-btn active" data-target="prep-admit">بستری و جراحی</button>
						<button type="button" class="wc-tab-btn" data-target="prep-lab">آزمایش خون و ناشتایی</button>
						<button type="button" class="wc-tab-btn" data-target="prep-mri">تصویربرداری و MRI</button>
					</div>

					<?php
					$cl_map = array(
						'prep-admit' => array( 'key' => 'admit', 'active' => true ),
						'prep-lab'   => array( 'key' => 'lab', 'active' => false ),
						'prep-mri'   => array( 'key' => 'mri', 'active' => false ),
					);
					foreach ( $cl_map as $pane_id => $meta ) :
						$items = (array) ( $checklists[ $meta['key'] ] ?? array() );
						?>
						<div class="wc-pane <?php echo $meta['active'] ? 'active' : ''; ?>" data-pane="<?php echo esc_attr( $pane_id ); ?>">
							<div class="wc-checklist">
								<?php foreach ( $items as $idx => $line ) : ?>
									<label class="wc-check-item">
										<input type="checkbox" data-check-id="<?php echo esc_attr( $meta['key'] . '-' . ( $idx + 1 ) ); ?>" />
										<span><?php echo esc_html( $line ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<!-- TAB 4: FLOOR WAYFINDER & NAVIGATION APPS (DYNAMIC FROM ADMIN PANEL) -->
				<div class="v6-hub-pane" data-hub-pane="hub-floors" data-wc-tabs>
					<div class="wc-tabs-row" style="margin-top:0;">
						<?php $f_idx = 0; foreach ( $floors_data as $fkey => $fdata ) : ?>
							<button type="button" class="wc-tab-btn <?php echo 0 === $f_idx ? 'active' : ''; ?>" data-target="<?php echo esc_attr( $fkey ); ?>">
								<?php echo esc_html( $fdata['label'] ?? $fkey ); ?>
							</button>
						<?php $f_idx++; endforeach; ?>
					</div>

					<?php $f_idx = 0; foreach ( $floors_data as $fkey => $fdata ) : ?>
						<div class="wc-pane <?php echo 0 === $f_idx ? 'active' : ''; ?>" data-pane="<?php echo esc_attr( $fkey ); ?>">
							<div class="wc-floor-list">
								<?php foreach ( (array) ( $fdata['units'] ?? array() ) as $u ) :
									$b_style = ( ( $u['style'] ?? '' ) === 'red' ) ? 'chip-red' : ( ( ( $u['style'] ?? '' ) === 'blue' ) ? 'chip-blue' : '' );
									$badge   = $u['badge'] ?? '';
									$is_num  = (bool) preg_match( '/^[0-9\-\+]+$/', $badge );
									?>
									<div class="wc-floor-unit">
										<div>
											<strong><?php echo esc_html( $u['title'] ?? '' ); ?></strong>
											<span><?php echo esc_html( $u['desc'] ?? '' ); ?></span>
										</div>
										<?php if ( '' !== $badge ) : ?>
											<span class="chip <?php echo esc_attr( $b_style ); ?>" <?php echo $is_num ? 'dir="ltr"' : ''; ?>><?php echo esc_html( $badge ); ?></span>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php $f_idx++; endforeach; ?>

					<div class="wc-nav-apps" style="margin-top:18px;padding-top:14px;border-top:1px solid var(--border);">
						<a href="<?php echo esc_url( $balad_url ); ?>" target="_blank" rel="noopener" class="wc-nav-app-btn is-balad"><?php echo omid_brand_icon( 'balad', 19 ); ?><span>مسیریابی با بلد</span></a>
						<a href="<?php echo esc_url( $neshan_url ); ?>" target="_blank" rel="noopener" class="wc-nav-app-btn is-neshan"><?php echo omid_brand_icon( 'neshan', 19 ); ?><span>مسیریابی با نشان</span></a>
						<a href="<?php echo esc_url( $gmaps_url ); ?>" target="_blank" rel="noopener" class="wc-nav-app-btn is-gmaps"><?php echo omid_brand_icon( 'google-maps', 19 ); ?><span>گوگل مپ</span></a>
						<a href="<?php echo esc_url( home_url( '/patient-guide/' ) ); ?>" class="wc-nav-app-btn"><?php echo omid_icon( 'clipboard', 15 ); ?><span>راهنمای تصویری طبقات</span></a>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>
