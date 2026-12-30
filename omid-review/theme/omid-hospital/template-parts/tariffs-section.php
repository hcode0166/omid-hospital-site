<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tariffs = class_exists( 'Omid_Tariffs' ) ? Omid_Tariffs::get_tariffs() : array();
if ( empty( $tariffs ) || ! is_array( $tariffs ) ) {
	return;
}

$categories = array();
foreach ( $tariffs as $item ) {
	$cat = trim( (string) ( $item['category'] ?? '' ) );
	if ( '' !== $cat && ! in_array( $cat, $categories, true ) ) {
		$categories[] = $cat;
	}
}
?>
<!-- Interactive Approved Tariffs & Insurance Estimator -->
<section id="tariffs" class="section lux-reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="section-kicker">شفافیت هزینه‌ها و تعرفه‌های مصوب</span>
				<h2>برآورد تعرفه خدمات درمانی و سهم بیمه</h2>
				<p>مشاهده تعرفه پایه خدمات کلینیکی، تصویربرداری و جراحی همراه با محاسبه تقریبی پوشش بیمه‌های پایه و تکمیلی</p>
			</div>
			<a href="<?php echo esc_url( home_url( '/#insurances' ) ); ?>" class="btn btn-outline btn-sm">
				<span>بیمه‌های طرف قرارداد</span>
				<?php echo omid_icon( 'shield', 15 ); ?>
			</a>
		</div>

		<div class="omid-tariff-controls" role="region" aria-label="فیلتر بیمه و دسته‌بندی تعرفه‌ها">
			<div class="omid-tariff-ins-group" role="group" aria-label="انتخاب نوع بیمه">
				<button type="button" class="omid-tariff-ins-btn active" data-tariff-ins="free" aria-pressed="true">تعرفه آزاد</button>
				<button type="button" class="omid-tariff-ins-btn" data-tariff-ins="tamin" aria-pressed="false">تامین اجتماعی</button>
				<button type="button" class="omid-tariff-ins-btn" data-tariff-ins="salamat" aria-pressed="false">بیمه سلامت</button>
				<button type="button" class="omid-tariff-ins-btn" data-tariff-ins="armed" aria-pressed="false">نیروهای مسلح</button>
				<button type="button" class="omid-tariff-ins-btn" data-tariff-ins="supp" aria-pressed="false">بیمه تکمیلی</button>
			</div>

			<div class="omid-tariff-cat-group" role="group" aria-label="فیلتر دسته‌بندی خدمات">
				<button type="button" class="omid-tariff-cat-btn active" data-tariff-cat="all" aria-pressed="true">همه خدمات</button>
				<?php foreach ( $categories as $cat ) : ?>
					<button type="button" class="omid-tariff-cat-btn" data-tariff-cat="<?php echo esc_attr( $cat ); ?>" aria-pressed="false"><?php echo esc_html( $cat ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="omid-tariff-grid" id="omid-tariff-grid">
			<?php foreach ( $tariffs as $t ) :
				$base    = (int) ( $t['base'] ?? 0 );
				$tamin   = (int) ( $t['tamin'] ?? 0 );
				$salamat = (int) ( $t['salamat'] ?? 0 );
				$armed   = (int) ( $t['armed'] ?? 0 );
				$supp    = (int) ( $t['supp'] ?? 0 );
				$cat     = (string) ( $t['category'] ?? '' );
				$title   = (string) ( $t['title'] ?? '' );
				$note    = (string) ( $t['note'] ?? '' );
				?>
				<article class="omid-tariff-card v8-spotlight"
					data-cat="<?php echo esc_attr( $cat ); ?>"
					data-base="<?php echo esc_attr( (string) $base ); ?>"
					data-tamin="<?php echo esc_attr( (string) $tamin ); ?>"
					data-salamat="<?php echo esc_attr( (string) $salamat ); ?>"
					data-armed="<?php echo esc_attr( (string) $armed ); ?>"
					data-supp="<?php echo esc_attr( (string) $supp ); ?>">
					<div class="omid-tariff-card-top">
						<span class="omid-tariff-badge"><?php echo esc_html( $cat ); ?></span>
						<span class="omid-tariff-cov" data-tariff-cov-label>تعرفه آزاد</span>
					</div>
					<h3><?php echo esc_html( $title ); ?></h3>
					<?php if ( '' !== $note ) : ?>
						<p class="omid-tariff-note"><?php echo esc_html( $note ); ?></p>
					<?php endif; ?>
					<div class="omid-tariff-prices">
						<div>
							<span class="omid-tariff-price-lbl">تعرفه مصوب پایه</span>
							<strong class="omid-tariff-base"><?php echo esc_html( number_format( $base ) ); ?> <small>تومان</small></strong>
						</div>
						<div class="omid-tariff-pay-wrap">
							<span class="omid-tariff-price-lbl" data-tariff-pay-lbl>سهم تقریبی بیمار</span>
							<strong class="omid-tariff-pay" data-tariff-pay><?php echo esc_html( number_format( $base ) ); ?> <small>تومان</small></strong>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<p class="omid-tariff-disclaimer">
			<?php echo omid_icon( 'shield', 15 ); ?>
			<span>ارقام فوق برآورد پایه مطابق تعرفه‌های مصوب بوده و سهم نهایی بیمار بسته به سقف تعهدات قرارداد بیمه تکمیلی و دستور پزشک معالج در واحد پذیرش محاسبه می‌شود.</span>
		</p>
	</div>
</section>
