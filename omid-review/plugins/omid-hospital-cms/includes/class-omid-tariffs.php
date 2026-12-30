<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_Tariffs {

	const OPTION_KEY = 'omid_hospital_tariffs_json';

	public static function init() {
		add_action( 'admin_post_omid_save_tariffs', array( __CLASS__, 'handle_save' ) );
	}

	public static function get_default_tariffs() {
		return array(
			array(
				'id'       => 'visit_sub',
				'category' => 'کلینیک تخصصی',
				'title'    => 'ویزیت پزشک فوق‌تخصص در کلینیک',
				'base'     => 480000,
				'tamin'    => 65,
				'salamat'  => 65,
				'armed'    => 75,
				'supp'     => 90,
				'note'     => 'بر اساس تعرفه مصوب سال ۱۴۰۵ (تومان)',
			),
			array(
				'id'       => 'mri_15t',
				'category' => 'تصویربرداری',
				'title'    => 'تصویربرداری MRI بدون تزریق (۱.۵ تسلا)',
				'base'     => 2850000,
				'tamin'    => 60,
				'salamat'  => 60,
				'armed'    => 70,
				'supp'     => 90,
				'note'     => 'شامل لوح دیجیتال و دسترسی آنلاین PACS',
			),
			array(
				'id'       => 'ct_multi',
				'category' => 'تصویربرداری',
				'title'    => 'سی‌تی‌اسکن مولتی‌اسلایس با گزارش تخصصی',
				'base'     => 1950000,
				'tamin'    => 60,
				'salamat'  => 60,
				'armed'    => 70,
				'supp'     => 90,
				'note'     => 'تحویل گزارش رسمی ظرف ۲۴ ساعت',
			),
			array(
				'id'       => 'echo_cardio',
				'category' => 'قلب و عروق',
				'title'    => 'اکوکاردیوگرافی رنگی داپلر + نوار قلب',
				'base'     => 1650000,
				'tamin'    => 65,
				'salamat'  => 65,
				'armed'    => 75,
				'supp'     => 90,
				'note'     => 'انجام توسط فوق‌تخصص قلب و عروق',
			),
			array(
				'id'       => 'angio_diag',
				'category' => 'قلب و عروق',
				'title'    => 'آنژیوگرافی تشخیصی عروق کرونر (کت‌لب)',
				'base'     => 18500000,
				'tamin'    => 70,
				'salamat'  => 70,
				'armed'    => 80,
				'supp'     => 95,
				'note'     => 'شامل بستری کوتاه‌مدت و پایش CCU',
			),
			array(
				'id'       => 'laparo_gen',
				'category' => 'جراحی',
				'title'    => 'جراحی لاپاراسکوپی کیسه صفرا (بستری ۲ روزه)',
				'base'     => 29000000,
				'tamin'    => 65,
				'salamat'  => 65,
				'armed'    => 75,
				'supp'     => 92,
				'note'     => 'برآورد پایه شامل اتاق عمل و بیهوشی',
			),
			array(
				'id'       => 'delivery_ldr',
				'category' => 'زنان و زایمان',
				'title'    => 'زایمان طبیعی ایمن در بلوک اختصاصی LDR',
				'base'     => 24000000,
				'tamin'    => 65,
				'salamat'  => 65,
				'armed'    => 80,
				'supp'     => 90,
				'note'     => 'شامل مراقبت مادر و معاینه متخصص نوزادان',
			),
			array(
				'id'       => 'checkup_vip',
				'category' => 'چکاپ و پیشگیری',
				'title'    => 'پکیج چکاپ کامل سلامت (آزمایش + اکو + سونو)',
				'base'     => 6900000,
				'tamin'    => 35,
				'salamat'  => 35,
				'armed'    => 45,
				'supp'     => 80,
				'note'     => 'انجام کامل در یک نیم‌روز با پذیرایی',
			),
		);
	}

	public static function get_tariffs() {
		$raw = get_option( self::OPTION_KEY, '' );
		if ( is_string( $raw ) && '' !== $raw ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) && ! empty( $decoded ) ) {
				return $decoded;
			}
		}
		return self::get_default_tariffs();
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_tariffs_nonce' );

		$titles = $_POST['t_title'] ?? array();
		$cats   = $_POST['t_cat'] ?? array();
		$bases  = $_POST['t_base'] ?? array();
		$tamins = $_POST['t_tamin'] ?? array();
		$sals   = $_POST['t_salamat'] ?? array();
		$armeds = $_POST['t_armed'] ?? array();
		$supps  = $_POST['t_supp'] ?? array();
		$notes  = $_POST['t_note'] ?? array();

		$items = array();
		if ( is_array( $titles ) ) {
			foreach ( $titles as $i => $t ) {
				$clean_title = sanitize_text_field( wp_unslash( $t ) );
				if ( '' === $clean_title ) {
					continue;
				}
				$items[] = array(
					'id'       => 'item_' . ( count( $items ) + 1 ),
					'category' => sanitize_text_field( wp_unslash( $cats[ $i ] ?? 'عمومی' ) ),
					'title'    => $clean_title,
					'base'     => max( 0, absint( preg_replace( '/[^0-9]/', '', (string) ( $bases[ $i ] ?? 0 ) ) ) ),
					'tamin'    => min( 100, max( 0, intval( $tamins[ $i ] ?? 60 ) ) ),
					'salamat'  => min( 100, max( 0, intval( $sals[ $i ] ?? 60 ) ) ),
					'armed'    => min( 100, max( 0, intval( $armeds[ $i ] ?? 70 ) ) ),
					'supp'     => min( 100, max( 0, intval( $supps[ $i ] ?? 90 ) ) ),
					'note'     => sanitize_text_field( wp_unslash( $notes[ $i ] ?? '' ) ),
				);
			}
		}

		if ( ! empty( $items ) ) {
			update_option( self::OPTION_KEY, wp_json_encode( $items, JSON_UNESCAPED_UNICODE ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=omid-tariffs&saved=1' ) );
		exit;
	}

	public static function render_admin_page() {
		$items = self::get_tariffs();
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>💳 مدیریت تعرفه‌های درمانی و محاسبه‌گر برآورد هزینه</h1>
					<p>تنظیم تعرفه مصوب (تومان) و درصد پوشش بیمه‌های پایه و تکمیلی برای نمایش زنده در سایت</p>
				</div>
				<div>
					<a href="<?php echo esc_url( home_url( '/#tariffs' ) ); ?>" target="_blank" class="omid-btn omid-btn-glass">🌐 مشاهده محاسبه‌گر در سایت</a>
				</div>
			</div>

			<?php if ( ! empty( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>جدول تعرفه‌ها با موفقیت ذخیره و در محاسبه‌گر سایت به‌روزرسانی شد.</strong></p></div>
			<?php endif; ?>

			<div class="omid-card">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'omid_tariffs_nonce' ); ?>
					<input type="hidden" name="action" value="omid_save_tariffs" />

					<table class="omid-table" id="omid-tariffs-table">
						<thead>
							<tr>
								<th>دسته</th>
								<th>عنوان خدمت / جراحی</th>
								<th>تعرفه آزاد (تومان)</th>
								<th>تامین اجتماعی (%)</th>
								<th>سلامت (%)</th>
								<th>نیروهای مسلح (%)</th>
								<th>با تکمیلی (%)</th>
								<th>توضیح کوتاه</th>
							</tr>
						</thead>
						<tbody id="omid-tariffs-tbody">
							<?php foreach ( $items as $it ) : ?>
								<tr>
									<td><input type="text" name="t_cat[]" value="<?php echo esc_attr( $it['category'] ); ?>" style="width:110px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" /></td>
									<td><input type="text" name="t_title[]" value="<?php echo esc_attr( $it['title'] ); ?>" style="width:220px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" /></td>
									<td><input type="number" name="t_base[]" value="<?php echo esc_attr( $it['base'] ); ?>" style="width:120px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>
									<td><input type="number" min="0" max="100" name="t_tamin[]" value="<?php echo esc_attr( $it['tamin'] ); ?>" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>
									<td><input type="number" min="0" max="100" name="t_salamat[]" value="<?php echo esc_attr( $it['salamat'] ); ?>" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>
									<td><input type="number" min="0" max="100" name="t_armed[]" value="<?php echo esc_attr( $it['armed'] ); ?>" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>
									<td><input type="number" min="0" max="100" name="t_supp[]" value="<?php echo esc_attr( $it['supp'] ); ?>" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>
									<td><input type="text" name="t_note[]" value="<?php echo esc_attr( $it['note'] ); ?>" style="width:180px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" /></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
						<button type="button" id="btn-add-tariff-row" class="omid-btn omid-btn-outline">➕ افزودن ردیف تعرفه جدید</button>
						<button type="submit" class="omid-btn omid-btn-primary">💾 ذخیره جدول تعرفه‌ها</button>
					</div>
				</form>
			</div>
		</div>
		<script>
		document.getElementById('btn-add-tariff-row').addEventListener('click', function(){
			const tr = document.createElement('tr');
			tr.innerHTML =
				'<td><input type="text" name="t_cat[]" placeholder="دسته" style="width:110px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" /></td>' +
				'<td><input type="text" name="t_title[]" placeholder="عنوان خدمت جدید..." style="width:220px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" /></td>' +
				'<td><input type="number" name="t_base[]" value="1000000" style="width:120px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>' +
				'<td><input type="number" min="0" max="100" name="t_tamin[]" value="65" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>' +
				'<td><input type="number" min="0" max="100" name="t_salamat[]" value="65" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>' +
				'<td><input type="number" min="0" max="100" name="t_armed[]" value="75" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>' +
				'<td><input type="number" min="0" max="100" name="t_supp[]" value="90" style="width:65px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" dir="ltr" /></td>' +
				'<td><input type="text" name="t_note[]" placeholder="توضیح کوتاه" style="width:180px;padding:6px;border:1px solid #cbd5e1;border-radius:8px;" /></td>';
			document.getElementById('omid-tariffs-tbody').appendChild(tr);
		});
		</script>
		<?php
	}
}
