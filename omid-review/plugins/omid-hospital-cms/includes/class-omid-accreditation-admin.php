<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_Accreditation_Admin {

	public static function init() {
		add_action( 'admin_post_omid_quick_update_acc', array( __CLASS__, 'handle_quick_update' ) );
	}

	public static function get_summary_stats() {
		$posts = get_posts( array(
			'post_type'      => 'omid_accreditation',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
		) );

		$total           = count( $posts );
		$sum             = 0;
		$completed       = 0;
		$in_progress     = 0;
		$attention       = 0;
		$mandatory_sum   = 0;
		$mandatory_cnt   = 0;
		$axes_map        = array();

		foreach ( $posts as $p ) {
			$score  = (int) get_post_meta( $p->ID, '_omid_acc_score', true );
			$level  = (string) get_post_meta( $p->ID, '_omid_acc_level', true );
			$status = (string) get_post_meta( $p->ID, '_omid_acc_status', true );
			$sum   += $score;

			if ( 'completed' === $status ) {
				$completed++;
			} elseif ( 'attention' === $status ) {
				$attention++;
			} else {
				$in_progress++;
			}

			if ( 'الزامی' === $level ) {
				$mandatory_sum += $score;
				$mandatory_cnt++;
			}

			$terms = wp_get_object_terms( $p->ID, 'omid_acc_axis' );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				foreach ( $terms as $t ) {
					if ( ! isset( $axes_map[ $t->slug ] ) ) {
						$axes_map[ $t->slug ] = array(
							'slug'  => $t->slug,
							'name'  => $t->name,
							'sum'   => 0,
							'count' => 0,
						);
					}
					$axes_map[ $t->slug ]['sum']   += $score;
					$axes_map[ $t->slug ]['count'] += 1;
				}
			}
		}

		$axes = array();
		foreach ( $axes_map as $ax ) {
			$axes[] = array(
				'slug'  => $ax['slug'],
				'name'  => $ax['name'],
				'count' => $ax['count'],
				'avg'   => $ax['count'] > 0 ? (int) round( $ax['sum'] / $ax['count'] ) : 0,
			);
		}

		return array(
			'total'         => $total,
			'avg_score'     => $total > 0 ? (int) round( $sum / $total ) : 0,
			'mandatory_avg' => $mandatory_cnt > 0 ? (int) round( $mandatory_sum / $mandatory_cnt ) : 0,
			'completed'     => $completed,
			'in_progress'   => $in_progress,
			'attention'     => $attention,
			'axes'          => $axes,
			'posts'         => $posts,
		);
	}

	public static function handle_quick_update() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_acc_quick_update' );

		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( $post_id > 0 && 'omid_accreditation' === get_post_type( $post_id ) ) {
			$score       = max( 0, min( 100, intval( $_POST['score'] ?? 0 ) ) );
			$status      = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'in_progress' ) );
			$audit_date  = sanitize_text_field( wp_unslash( $_POST['audit_date'] ?? '' ) );
			$action_plan = sanitize_text_field( wp_unslash( $_POST['action_plan'] ?? '' ) );

			if ( ! in_array( $status, array( 'completed', 'in_progress', 'attention' ), true ) ) {
				$status = 'in_progress';
			}

			update_post_meta( $post_id, '_omid_acc_score', $score );
			update_post_meta( $post_id, '_omid_acc_status', $status );
			if ( '' !== $audit_date ) {
				update_post_meta( $post_id, '_omid_acc_audit_date', $audit_date );
			}
			update_post_meta( $post_id, '_omid_acc_action_plan', $action_plan );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=omid-accreditation-hub&updated=1' ) );
		exit;
	}

	public static function render_admin_page() {
		$stats       = self::get_summary_stats();
		$has_acc_app = is_dir( ABSPATH . 'accreditation-app' );
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>🏆 داشبورد جامع ممیزی و اعتباربخشی بیمارستان امید</h1>
					<p>پایش زنده سنجه‌های الزامی، اساسی و پیشرفته + ویرایش سریع امتیاز و اقدامات اصلاحی کمیته‌ها</p>
				</div>
				<div style="display:flex;gap:10px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=omid_accreditation' ) ); ?>" class="omid-btn omid-btn-primary">➕ افزودن سنجه جدید</a>
					<?php if ( $has_acc_app ) : ?>
						<a href="<?php echo esc_url( home_url( '/accreditation-app/' ) ); ?>" target="_blank" class="omid-btn omid-btn-glass">🚀 باز کردن اپلیکیشن اعتباربخشی</a>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( ! empty( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>امتیاز و وضعیت ممیزی سنجه با موفقیت به‌روزرسانی شد.</strong></p></div>
			<?php endif; ?>

			<div class="omid-stats-grid">
				<div class="omid-stat-card">
					<div class="omid-stat-label">میانگین کل انطباق</div>
					<div class="omid-stat-val" style="color:#0b6e75;"><?php echo esc_html( $stats['avg_score'] ); ?>%</div>
					<div class="omid-progress-bar"><div class="omid-progress-fill" style="width:<?php echo esc_attr( $stats['avg_score'] ); ?>%;"></div></div>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">انطباق سنجه‌های الزامی (Mandatory)</div>
					<div class="omid-stat-val" style="color:#0c2340;"><?php echo esc_html( $stats['mandatory_avg'] ); ?>%</div>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">سنجه‌های تکمیل‌شده</div>
					<div class="omid-stat-val" style="color:#166534;"><?php echo esc_html( $stats['completed'] ); ?></div>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">در حال اقدام اصلاحی / نیازمند توجه</div>
					<div class="omid-stat-val" style="color:#b45309;"><?php echo esc_html( $stats['in_progress'] + $stats['attention'] ); ?></div>
				</div>
			</div>

			<div class="omid-card">
				<h2>📋 جدول ویرایش سریع امتیاز و ممیزی سنجه‌ها</h2>
				<table class="omid-table">
					<thead>
						<tr>
							<th>کد</th>
							<th>عنوان سنجه و مسئول</th>
							<th>محور / سطح</th>
							<th>امتیاز (%)</th>
							<th>وضعیت ممیزی</th>
							<th>اقدام اصلاحی کوتاه</th>
							<th>ثبت</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $stats['posts'] as $p ) :
							$code        = get_post_meta( $p->ID, '_omid_acc_code', true );
							$level       = get_post_meta( $p->ID, '_omid_acc_level', true );
							$score       = (int) get_post_meta( $p->ID, '_omid_acc_score', true );
							$owner       = get_post_meta( $p->ID, '_omid_acc_owner', true );
							$status      = get_post_meta( $p->ID, '_omid_acc_status', true );
							$audit_date  = get_post_meta( $p->ID, '_omid_acc_audit_date', true );
							$action_plan = get_post_meta( $p->ID, '_omid_acc_action_plan', true );
							$terms       = wp_get_object_terms( $p->ID, 'omid_acc_axis', array( 'fields' => 'names' ) );
							$axis_name   = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? implode( '، ', $terms ) : 'عمومی';
							?>
							<tr>
								<td dir="ltr" style="text-align:right;"><code><?php echo esc_html( $code ); ?></code></td>
								<td>
									<strong><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( $p->post_title ); ?></a></strong>
									<div style="font-size:12px;color:#64748b;"><?php echo esc_html( $owner ); ?> <?php echo $audit_date ? '• آخرین ممیزی: ' . esc_html( $audit_date ) : ''; ?></div>
								</td>
								<td>
									<span class="omid-badge omid-badge-blue"><?php echo esc_html( $axis_name ); ?></span><br>
									<small style="color:#475569;"><?php echo esc_html( $level ); ?></small>
								</td>
								<td colspan="4">
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
										<?php wp_nonce_field( 'omid_acc_quick_update' ); ?>
										<input type="hidden" name="action" value="omid_quick_update_acc" />
										<input type="hidden" name="post_id" value="<?php echo esc_attr( $p->ID ); ?>" />
										<input type="number" name="score" min="0" max="100" value="<?php echo esc_attr( $score ); ?>" style="width:72px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:8px;" />
										<select name="status" style="padding:6px 8px;border:1px solid #cbd5e1;border-radius:8px;">
											<option value="completed" <?php selected( $status, 'completed' ); ?>>تکمیل‌شده</option>
											<option value="in_progress" <?php selected( $status, 'in_progress' ); ?>>در حال پایش</option>
											<option value="attention" <?php selected( $status, 'attention' ); ?>>نیازمند توجه</option>
										</select>
										<input type="text" name="action_plan" value="<?php echo esc_attr( $action_plan ); ?>" placeholder="یادداشت / اقدام اصلاحی..." style="flex:1;min-width:160px;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;" />
										<button type="submit" class="omid-btn omid-btn-primary" style="padding:6px 12px;">ذخیره</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}
}
