<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_Settings {

	public static function init() {
		add_action( 'admin_post_omid_save_hospital_settings', array( __CLASS__, 'handle_save' ) );
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_settings_nonce' );

		$fields = array(
			'hospital_name',
			'short_name',
			'tagline',
			'hero_title',
			'hero_accent',
			'hero_subtitle',
			'emergency_phone',
			'appointment_phone',
			'clinic_phone',
			'ipd_phone',
			'whatsapp_phone',
			'fax_number',
			'recruitment_phone',
			'email',
			'address',
			'postal_code',
			'visiting_hours',
			'clinic_hours',
			'beds_count',
			'icu_beds_count',
			'doctors_count',
			'departments_count',
			'annual_surgeries',
			'satisfaction_rate',
			'accreditation_grade',
			'accreditation_year',
			'lab_portal_url',
			'pacs_portal_url',
			'crm_feedback_api_url',
			'map_url',
			'balad_url',
			'neshan_url',
			'google_maps_url',
			'custom_logo_url',
			'hero_image_url',
			'showcase_lobby_url',
			'showcase_royal_url',
			'showcase_nicu_url',
			'insurances',
		);

		$data = array();
		foreach ( $fields as $f ) {
			$data[ $f ] = sanitize_text_field( wp_unslash( $_POST[ $f ] ?? '' ) );
		}

		// Homepage Section Visibility & Integration Toggles
		foreach ( array( 'show_bento', 'show_patient_hub', 'show_accreditation', 'show_gallery', 'crm_sync_enabled' ) as $toggle ) {
			$data[ $toggle ] = ! empty( $_POST[ $toggle ] ) ? '1' : '0';
		}

		update_option( 'omid_hospital_settings_json', wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) );
		if ( ! empty( $data['hospital_name'] ) ) {
			update_option( 'blogname', $data['hospital_name'] );
		}
		if ( ! empty( $data['tagline'] ) ) {
			update_option( 'blogdescription', $data['tagline'] );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=omid-hospital-settings&saved=1' ) );
		exit;
	}

	private static function render_media_field( $name, $label, $value, $placeholder = '/omid/wp-content/uploads/...' ) {
		$id = 'omid-media-' . esc_attr( $name );
		?>
		<div class="omid-field">
			<label for="<?php echo $id; ?>"><?php echo esc_html( $label ); ?></label>
			<div style="display:flex;gap:8px;align-items:center;">
				<input type="text" dir="ltr" id="<?php echo $id; ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" style="flex:1;" />
				<button type="button" class="omid-btn omid-btn-outline omid-media-pick" data-target="#<?php echo $id; ?>" data-preview="#<?php echo $id; ?>-prev" style="white-space:nowrap;">انتخاب عکس</button>
			</div>
			<div id="<?php echo $id; ?>-prev" style="margin-top:8px;">
				<?php if ( '' !== trim( (string) $value ) ) : ?>
					<img src="<?php echo esc_url( $value ); ?>" alt="" style="max-height:64px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;padding:2px;" />
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	public static function render_admin_page() {
		$s = Omid_Hospital_CMS::get_hospital_settings();
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>تنظیمات جامع، هویت بصری و نمایش بخش‌های بیمارستان امید</h1>
					<p>مدیریت تیترهای صفحه اصلی، اطلاعات تماس، شماره‌های مستقیم، لینک مسیریابی بلد/نشان/گوگل مپ، تصاویر شاخص و نمایش/مخفی‌سازی بخش‌ها</p>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" class="omid-btn omid-btn-glass">مشاهده سایت زنده ↗</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager' ) ); ?>" class="omid-btn omid-btn-gold">میز مراجعین و گالری</a>
				</div>
			</div>

			<?php if ( ! empty( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>تمامی تنظیمات بیمارستان با موفقیت ذخیره و در کل وب‌سایت اعمال شد.</strong></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'omid_settings_nonce' ); ?>
				<input type="hidden" name="action" value="omid_save_hospital_settings" />

				<!-- Card 1: Identity & Contact -->
				<div class="omid-card">
					<h2>هویت، اطلاعات تماس و نشانی</h2>
					<div class="omid-form-grid">
						<div class="omid-field">
							<label>نام رسمی بیمارستان</label>
							<input type="text" name="hospital_name" value="<?php echo esc_attr( $s['hospital_name'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>نام کوتاه (هدر موبایل)</label>
							<input type="text" name="short_name" value="<?php echo esc_attr( $s['short_name'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>شعار / زیرعنوان تخصصی</label>
							<input type="text" name="tagline" value="<?php echo esc_attr( $s['tagline'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>شماره تماس اورژانس شبانه‌روزی</label>
							<input type="text" dir="ltr" name="emergency_phone" value="<?php echo esc_attr( $s['emergency_phone'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تلفن پذیرش و نوبت‌دهی</label>
							<input type="text" dir="ltr" name="appointment_phone" value="<?php echo esc_attr( $s['appointment_phone'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>شماره مستقیم کلینیک تخصصی</label>
							<input type="text" dir="ltr" name="clinic_phone" value="<?php echo esc_attr( $s['clinic_phone'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تلفن واحد بیماران بین‌الملل (IPD)</label>
							<input type="text" dir="ltr" name="ipd_phone" value="<?php echo esc_attr( $s['ipd_phone'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>شماره واتساپ (با کد کشور بدون +)</label>
							<input type="text" dir="ltr" name="whatsapp_phone" value="<?php echo esc_attr( $s['whatsapp_phone'] ); ?>" placeholder="989120000000" />
						</div>
						<div class="omid-field">
							<label>شماره فکس</label>
							<input type="text" dir="ltr" name="fax_number" value="<?php echo esc_attr( $s['fax_number'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تلفن استخدام و همکاری</label>
							<input type="text" dir="ltr" name="recruitment_phone" value="<?php echo esc_attr( $s['recruitment_phone'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>پست الکترونیک رسمی</label>
							<input type="email" dir="ltr" name="email" value="<?php echo esc_attr( $s['email'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>کد پستی</label>
							<input type="text" dir="ltr" name="postal_code" value="<?php echo esc_attr( $s['postal_code'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>ساعات ملاقات بیماران</label>
							<input type="text" name="visiting_hours" value="<?php echo esc_attr( $s['visiting_hours'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>ساعات فعالیت کلینیک‌ها</label>
							<input type="text" name="clinic_hours" value="<?php echo esc_attr( $s['clinic_hours'] ); ?>" />
						</div>
					</div>
					<div class="omid-field" style="margin-top:16px;">
						<label>نشانی کامل بیمارستان</label>
						<input type="text" name="address" value="<?php echo esc_attr( $s['address'] ); ?>" />
					</div>
				</div>

				<!-- Card 2: Hero Copy & Visual Media Picker -->
				<div class="omid-card">
					<h2>تیترهای صفحه اصلی و تصاویر شاخص (کتابخانه رسانه)</h2>
					<div class="omid-form-grid">
						<div class="omid-field">
							<label>تیتر اصلی Hero (خط اول)</label>
							<input type="text" name="hero_title" value="<?php echo esc_attr( $s['hero_title'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تیتر طلایی Hero (خط دوم)</label>
							<input type="text" name="hero_accent" value="<?php echo esc_attr( $s['hero_accent'] ); ?>" />
						</div>
					</div>
					<div class="omid-field" style="margin:14px 0 18px;">
						<label>توضیح زیر تیتر Hero</label>
						<textarea name="hero_subtitle" rows="2"><?php echo esc_textarea( $s['hero_subtitle'] ); ?></textarea>
					</div>

					<div class="omid-form-grid">
						<?php self::render_media_field( 'custom_logo_url', 'لوگوی رسمی بیمارستان', $s['custom_logo_url'] ); ?>
						<?php self::render_media_field( 'hero_image_url', 'تصویر پس‌زمینه Hero (ساختمان بیمارستان)', $s['hero_image_url'] ); ?>
						<?php self::render_media_field( 'showcase_lobby_url', 'تصویر اصلی استیج Hero (لابی)', $s['showcase_lobby_url'] ); ?>
						<?php self::render_media_field( 'showcase_royal_url', 'تصویر کارت بخش رویال VIP', $s['showcase_royal_url'] ); ?>
						<?php self::render_media_field( 'showcase_nicu_url', 'تصویر کارت بخش NICU', $s['showcase_nicu_url'] ); ?>
					</div>
				</div>

				<!-- Card 3: Stats, Portals, Navigation Apps & Section Toggles -->
				<div class="omid-card">
					<h2>آمار عملکرد، پورتال‌های آنلاین و مسیریابی</h2>
					<div class="omid-form-grid">
						<div class="omid-field">
							<label>درجه اعتباربخشی</label>
							<input type="text" name="accreditation_grade" value="<?php echo esc_attr( $s['accreditation_grade'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>سال / دوره اعتباربخشی</label>
							<input type="text" name="accreditation_year" value="<?php echo esc_attr( $s['accreditation_year'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تعداد کل تخت‌های بستری</label>
							<input type="text" name="beds_count" value="<?php echo esc_attr( $s['beds_count'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تخت‌های ویژه (ICU / CCU / NICU)</label>
							<input type="text" name="icu_beds_count" value="<?php echo esc_attr( $s['icu_beds_count'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تعداد پزشکان متخصص</label>
							<input type="text" name="doctors_count" value="<?php echo esc_attr( $s['doctors_count'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>تعداد بخش‌ها و کلینیک‌ها</label>
							<input type="text" name="departments_count" value="<?php echo esc_attr( $s['departments_count'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>لینک جواب‌دهی آزمایشگاه (LIS)</label>
							<input type="text" dir="ltr" name="lab_portal_url" value="<?php echo esc_attr( $s['lab_portal_url'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>لینک تصاویر پزشکی (PACS)</label>
							<input type="text" dir="ltr" name="pacs_portal_url" value="<?php echo esc_attr( $s['pacs_portal_url'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>آدرس API سامانه CRM (ارسال شکایت و صدای بیمار)</label>
							<input type="text" dir="ltr" name="crm_feedback_api_url" value="<?php echo esc_attr( $s['crm_feedback_api_url'] ?? 'https://hsssn.ir/crm/api/feedback' ); ?>" placeholder="https://hsssn.ir/crm/api/feedback" />
							<label style="display:flex;align-items:center;gap:6px;margin-top:6px;font-weight:500;">
								<input type="checkbox" name="crm_sync_enabled" value="1" <?php checked( (string) ( $s['crm_sync_enabled'] ?? '1' ), '1' ); ?> />
								<span>ارسال خودکار شکایات و صدای بیمار به CRM</span>
							</label>
						</div>
						<div class="omid-field">
							<label>لینک مسیریابی بلد (Balad)</label>
							<input type="text" dir="ltr" name="balad_url" value="<?php echo esc_attr( $s['balad_url'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>لینک مسیریابی نشان (Neshan)</label>
							<input type="text" dir="ltr" name="neshan_url" value="<?php echo esc_attr( $s['neshan_url'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>لینک گوگل مپ (Google Maps)</label>
							<input type="text" dir="ltr" name="google_maps_url" value="<?php echo esc_attr( $s['google_maps_url'] ); ?>" />
						</div>
						<div class="omid-field">
							<label>لینک پیش‌فرض نقشه</label>
							<input type="text" dir="ltr" name="map_url" value="<?php echo esc_attr( $s['map_url'] ); ?>" />
						</div>
					</div>

					<div class="omid-field" style="margin-top:16px;">
						<label>بیمه‌های طرف قرارداد (با ویرگول فارسی «،» جدا کنید)</label>
						<textarea name="insurances" rows="3"><?php echo esc_textarea( $s['insurances'] ); ?></textarea>
					</div>

					<div style="margin-top:20px;padding-top:16px;border-top:1px solid #eef2f6;">
						<label style="display:block;font-weight:800;font-size:13.5px;color:#071726;margin-bottom:10px;">نمایش / مخفی‌سازی بخش‌های صفحه اصلی:</label>
						<div style="display:flex;flex-wrap:wrap;gap:14px;">
							<label style="display:inline-flex;align-items:center;gap:7px;background:#f8fafc;border:1px solid #e2e8f0;padding:8px 14px;border-radius:10px;cursor:pointer;">
								<input type="checkbox" name="show_bento" value="1" <?php checked( $s['show_bento'] ?? '1', '1' ); ?> />
								<span>نمایش گالری فضاها (Bento)</span>
							</label>
							<label style="display:inline-flex;align-items:center;gap:7px;background:#f8fafc;border:1px solid #e2e8f0;padding:8px 14px;border-radius:10px;cursor:pointer;">
								<input type="checkbox" name="show_patient_hub" value="1" <?php checked( $s['show_patient_hub'] ?? '1', '1' ); ?> />
								<span>نمایش میز هوشمند مراجعین</span>
							</label>
							<label style="display:inline-flex;align-items:center;gap:7px;background:#f8fafc;border:1px solid #e2e8f0;padding:8px 14px;border-radius:10px;cursor:pointer;">
								<input type="checkbox" name="show_accreditation" value="1" <?php checked( $s['show_accreditation'] ?? '1', '1' ); ?> />
								<span>نمایش بخش اعتباربخشی ملی</span>
							</label>
							<label style="display:inline-flex;align-items:center;gap:7px;background:#f8fafc;border:1px solid #e2e8f0;padding:8px 14px;border-radius:10px;cursor:pointer;">
								<input type="checkbox" name="show_gallery" value="1" <?php checked( $s['show_gallery'] ?? '1', '1' ); ?> />
								<span>نمایش گالری تصاویر پایین صفحه</span>
							</label>
						</div>
					</div>

					<div style="margin-top:24px;">
						<button type="submit" class="omid-btn omid-btn-primary" style="padding:11px 24px;font-size:14px;">ذخیره تمامی تنظیمات بیمارستان</button>
					</div>
				</div>
			</form>
		</div>

		<script>
		jQuery(function($){
			$('.omid-media-pick').on('click', function(e){
				e.preventDefault();
				var targetSel = $(this).data('target');
				var prevSel   = $(this).data('preview');
				var frame = wp.media({ title: 'انتخاب تصویر از کتابخانه رسانه بیمارستان امید', button: { text: 'استفاده از این تصویر' }, multiple: false });
				frame.on('select', function(){
					var att = frame.state().get('selection').first().toJSON();
					$(targetSel).val(att.url);
					$(prevSel).html('<img src="' + att.url + '" style="max-height:64px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;padding:2px;" />');
				});
				frame.open();
			});
		});
		</script>
		<?php
	}
}
