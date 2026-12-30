<?php
/**
 * Template Name: International Patients (IPD - EN / AR / FA)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings    = omid_get_settings();
$logo_url    = omid_get_logo_url();
$favicon_url = omid_get_favicon_url();
$init_lang = isset( $_GET['lang'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['lang'] ) ) ) : 'fa';
if ( ! in_array( $init_lang, array( 'en', 'ar', 'fa' ), true ) ) {
	$init_lang = 'fa';
}
$init_dir = ( 'en' === $init_lang ) ? 'ltr' : 'rtl';

$doctors = get_posts( array(
	'post_type'      => 'omid_doctor',
	'posts_per_page' => 8,
	'post_status'    => 'publish',
	'orderby'        => 'menu_order date',
	'order'          => 'ASC',
) );

$acc_stats = class_exists( 'Omid_Accreditation_Admin' )
	? Omid_Accreditation_Admin::get_summary_stats()
	: array( 'avg_score' => 95, 'mandatory_avg' => 94, 'total' => 8, 'completed' => 6 );

$clean_ipd_tel = preg_replace( '/[^0-9+]/', '', $settings['ipd_phone'] );
$clean_em_tel  = preg_replace( '/[^0-9+]/', '', $settings['emergency_phone'] );
?><!DOCTYPE html>
<html lang="<?php echo esc_attr( $init_lang ); ?>" dir="<?php echo esc_attr( $init_dir ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
	<meta name="theme-color" content="#ffffff" />
	<link rel="icon" href="<?php echo esc_url( $favicon_url ); ?>" type="image/svg+xml" sizes="any" />
	<script>window.OMID_IPD_INIT_LANG = <?php echo wp_json_encode( $init_lang ); ?>;</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'omid-ipd-body' ); ?>>
<?php wp_body_open(); ?>

<!-- 1. STICKY CLEAN LIGHT IPD HEADER (Language switcher moved to Drawer & Footer) -->
<header class="ipd-header">
	<div class="container ipd-header-inner">
		<a href="<?php echo esc_url( home_url( '/?lang=fa' ) ); ?>" class="brand">
			<div class="brand-logo">
				<img src="<?php echo esc_url( $logo_url ); ?>" alt="Omid Hospital" width="46" height="46" />
			</div>
			<div class="brand-text">
				<div class="brand-title" data-i18n="brandTitle">Omid Specialized Hospital</div>
				<div class="brand-sub" data-i18n="brandSub">International Patients Department (IPD)</div>
			</div>
		</a>

		<nav class="ipd-nav" aria-label="IPD Navigation">
			<a href="#ipd-journey" data-i18n="navJourney">Patient Journey</a>
			<a href="#ipd-centers" data-i18n="navCenters">Centers of Excellence</a>
			<a href="#ipd-doctors" data-i18n="navDoctors">Medical Team</a>
			<a href="#ipd-quality" data-i18n="navQuality">Accreditation</a>
			<a href="#ipd-faq" data-i18n="navFaq">FAQ</a>
		</nav>

		<div class="header-cta">
			<a href="#ipd-request" class="btn btn-primary btn-sm ipd-header-cta" data-i18n="navCta">Request Consultation</a>
			<button type="button" id="ipd-mobile-toggle" class="mobile-toggle ipd-mobile-toggle" aria-label="Menu" aria-expanded="false" aria-controls="ipd-mobile-drawer"><?php echo omid_icon( 'menu', 20 ); ?></button>
		</div>
	</div>
</header>

<!-- IPD Slide-Over Mobile Drawer (RTL/LTR Aware) -->
<div id="ipd-drawer-backdrop" class="mobile-drawer-backdrop" aria-hidden="true"></div>
<aside id="ipd-mobile-drawer" class="ipd-mobile-drawer" aria-hidden="true">
	<div class="mobile-drawer-head">
		<div style="display:flex;align-items:center;gap:10px;">
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="" width="34" height="34" style="border-radius:9px;" />
			<div>
				<strong style="display:block;color:var(--navy);font-size:14px;" data-i18n="brandTitle">Omid Hospital</strong>
				<span style="font-size:11px;color:var(--muted);" data-i18n="drawerSub">International Patients (IPD)</span>
			</div>
		</div>
		<button type="button" id="ipd-drawer-close" class="mobile-drawer-close" aria-label="Close"><?php echo omid_icon( 'x', 18 ); ?></button>
	</div>

	<div style="padding:12px 16px;border-bottom:1px solid var(--border);background:#f8fbfd;">
		<div class="ipd-lang-switcher" style="width:100%;justify-content:space-between;">
			<button type="button" class="ipd-lang-btn <?php echo 'en' === $init_lang ? 'active' : ''; ?>" data-set-lang="en">English</button>
			<button type="button" class="ipd-lang-btn <?php echo 'ar' === $init_lang ? 'active' : ''; ?>" data-set-lang="ar">العربية</button>
			<button type="button" class="ipd-lang-btn <?php echo 'fa' === $init_lang ? 'active' : ''; ?>" data-set-lang="fa">فارسی</button>
		</div>
	</div>

	<nav class="mobile-drawer-links">
		<a href="#ipd-journey" data-i18n="navJourney">Patient Journey</a>
		<a href="#ipd-centers" data-i18n="navCenters">Centers of Excellence</a>
		<a href="#ipd-doctors" data-i18n="navDoctors">Medical Team</a>
		<a href="#ipd-quality" data-i18n="navQuality">Accreditation</a>
		<a href="#ipd-faq" data-i18n="navFaq">FAQ</a>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" data-i18n="backMain">Main Persian Site</a>
	</nav>

	<div class="mobile-drawer-footer">
		<a href="#ipd-request" class="btn btn-primary" style="width:100%;" data-i18n="navCta">Free Cost Estimate</a>
	</div>
</aside>

<!-- 3. HERO -->
<section class="ipd-hero">
	<div class="container ipd-hero-grid">
		<div>
			<div class="hero-badge">✦ <span data-i18n="heroBadge">Licensed International Patients Department (IPD) • Grade 1 Excellence</span></div>
			<h1 data-i18n="heroTitle">World-Class Medical Care &amp; Safe Treatment in Iran</h1>
			<p class="ipd-hero-lead" data-i18n="heroLead">
				From online medical record review and visa invitation to VIP airport transfer, dedicated English &amp; Arabic interpreters, and post-discharge follow-up — Omid Hospital guides your entire healing journey.
			</p>
			<div class="hero-actions">
				<a href="#ipd-request" class="btn btn-primary" data-i18n="heroBtnPrimary">Request Free Cost Estimate</a>
				<a href="#ipd-centers" class="btn btn-glass" data-i18n="heroBtnSecondary">Explore Specialties</a>
			</div>
			<div class="ipd-trust-pills">
				<span class="ipd-trust-pill" data-i18n="trust1">✓ Dedicated EN / AR Interpreters</span>
				<span class="ipd-trust-pill" data-i18n="trust2">✓ Medical Visa &amp; Airport Transfer</span>
				<span class="ipd-trust-pill" data-i18n="trust3">✓ Transparent Cost Estimation</span>
				<span class="ipd-trust-pill" data-i18n="trust4">✓ JCI-Aligned Patient Safety</span>
			</div>
		</div>

		<div class="ipd-desk-card">
			<div class="hero-panel-head">
				<h3 data-i18n="deskTitle">24/7 International Patient Desk</h3>
				<span class="chip chip-green" style="font-size:11.5px;" data-i18n="deskBadge">Fast Response &lt; 24h</span>
			</div>
			<div class="ipd-desk-list">
				<div class="ipd-desk-row">
					<span class="clinical-ico-box" style="width:42px;height:42px;flex-shrink:0;"><?php echo omid_icon( 'globe', 20 ); ?></span>
					<div>
						<strong data-i18n="deskRow1Title">Direct Multilingual Coordinator</strong>
						<span data-i18n="deskRow1Sub">English, Arabic &amp; Persian medical concierge</span>
					</div>
				</div>
				<div class="ipd-desk-row">
					<span class="clinical-ico-box" style="width:42px;height:42px;flex-shrink:0;"><?php echo omid_icon( 'map-pin', 20 ); ?></span>
					<div>
						<strong data-i18n="deskRow2Title">Complete Travel &amp; Visa Support</strong>
						<span data-i18n="deskRow2Sub">Invitation letter, airport pickup &amp; hotel booking</span>
					</div>
				</div>
				<div class="ipd-desk-row">
					<span class="clinical-ico-box" style="width:42px;height:42px;flex-shrink:0;"><?php echo omid_icon( 'file-check', 20 ); ?></span>
					<div>
						<strong data-i18n="deskRow3Title">Translated Medical Reports</strong>
						<span data-i18n="deskRow3Sub">Certified English / Arabic discharge summary &amp; PACS</span>
					</div>
				</div>
			</div>
			<a href="#ipd-request" class="btn btn-primary" style="width:100%;" data-i18n="deskCta">Start Your Inquiry Now</a>
		</div>
	</div>
</section>

<!-- 4. 5-STEP PATIENT JOURNEY -->
<section id="ipd-journey" class="section">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="eyebrow" data-i18n="journeyEyebrow">Seamless Medical Travel</span>
				<h2 data-i18n="journeyTitle">Your 5-Step Treatment Journey at Omid Hospital</h2>
				<p data-i18n="journeySub">Every clinical and logistical detail is coordinated before you even board your flight.</p>
			</div>
		</div>

		<div class="ipd-steps-grid">
			<div class="ipd-step-card">
				<div class="ipd-step-num">01</div>
				<h3 data-i18n="step1Title">Medical Review &amp; Estimate</h3>
				<p data-i18n="step1Desc">Send your medical reports online and receive a specialist treatment plan and transparent cost estimate within 24 hours.</p>
			</div>
			<div class="ipd-step-card">
				<div class="ipd-step-num">02</div>
				<h3 data-i18n="step2Title">Medical Visa &amp; VIP Transfer</h3>
				<p data-i18n="step2Desc">We issue official medical visa support letters and arrange private airport pickup and nearby partner hotels.</p>
			</div>
			<div class="ipd-step-card">
				<div class="ipd-step-num">03</div>
				<h3 data-i18n="step3Title">Admission &amp; Interpreter</h3>
				<p data-i18n="step3Desc">Fast-track IPD admission with a dedicated English or Arabic medical interpreter accompanying every consultation.</p>
			</div>
			<div class="ipd-step-card">
				<div class="ipd-step-num">04</div>
				<h3 data-i18n="step4Title">Safe Clinical Care &amp; Surgery</h3>
				<p data-i18n="step4Desc">Treatment in accredited operating rooms and ICU/CCU suites with international infection control and patient safety protocols.</p>
			</div>
			<div class="ipd-step-card">
				<div class="ipd-step-num">05</div>
				<h3 data-i18n="step5Title">Translated Discharge &amp; Follow-Up</h3>
				<p data-i18n="step5Desc">Receive complete translated medical records, digital imaging, and scheduled online tele-follow-up after returning home.</p>
			</div>
		</div>
	</div>
</section>

<!-- 5. CENTERS OF EXCELLENCE & PACKAGES -->
<section id="ipd-centers" class="section section-alt">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="eyebrow" data-i18n="centersEyebrow">Centers of Excellence</span>
				<h2 data-i18n="centersTitle">Specialized Medical &amp; Surgical Packages for International Patients</h2>
				<p data-i18n="centersSub">Select a specialty to pre-fill your free treatment &amp; cost estimation request.</p>
			</div>
		</div>

		<div class="grid-3">
			<?php
			$packages = array(
				array( 'icon' => 'heart', 'k' => 'pkg1', 'topic' => 'Cardiology & Angiography (IPD)' ),
				array( 'icon' => 'surgery', 'k' => 'pkg2', 'topic' => 'Laparoscopic & General Surgery (IPD)' ),
				array( 'icon' => 'baby', 'k' => 'pkg3', 'topic' => 'Obstetrics, Gynecology & NICU (IPD)' ),
				array( 'icon' => 'brain', 'k' => 'pkg4', 'topic' => 'Neurosurgery & Spine Center (IPD)' ),
				array( 'icon' => 'scan', 'k' => 'pkg5', 'topic' => 'MRI, Multi-Slice CT & Diagnostics (IPD)' ),
				array( 'icon' => 'clipboard', 'k' => 'pkg6', 'topic' => 'Executive Full-Body VIP Checkup (IPD)' ),
			);
			foreach ( $packages as $p ) : ?>
				<article class="ipd-pkg-card">
					<div class="clinical-ico-box" style="width:48px;height:48px;margin-bottom:14px;"><?php echo omid_icon( $p['icon'], 23 ); ?></div>
					<h3 data-i18n="<?php echo esc_attr( $p['k'] . 'Title' ); ?>"></h3>
					<p data-i18n="<?php echo esc_attr( $p['k'] . 'Desc' ); ?>"></p>
					<div class="ipd-pkg-meta">
						<span class="chip chip-teal" data-i18n="<?php echo esc_attr( $p['k'] . 'Stay' ); ?>"></span>
						<span class="chip" data-i18n="<?php echo esc_attr( $p['k'] . 'Tag' ); ?>"></span>
					</div>
					<button type="button" class="btn btn-light btn-sm" style="margin-top:auto;" data-select-ipd-topic="<?php echo esc_attr( $p['topic'] ); ?>" data-i18n="pkgBtn">Request Consultation</button>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- 6. MULTILINGUAL MEDICAL TEAM (DYNAMIC FROM CMS) -->
<?php if ( ! empty( $doctors ) ) : ?>
<section id="ipd-doctors" class="section">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="eyebrow" data-i18n="docsEyebrow">Multilingual Specialists</span>
				<h2 data-i18n="docsTitle">Board-Certified Physicians Serving International Patients</h2>
				<p data-i18n="docsSub">Experienced sub-specialists fluent in English and supported by dedicated Arabic &amp; English medical interpreters.</p>
			</div>
		</div>

		<div class="grid-4">
			<?php foreach ( $doctors as $doc ) :
				$degree   = get_post_meta( $doc->ID, '_omid_degree', true );
				$code     = get_post_meta( $doc->ID, '_omid_medical_code', true );
				$langs    = get_post_meta( $doc->ID, '_omid_languages', true ) ?: 'English, Arabic (via IPD)';
				$dept_n   = get_post_meta( $doc->ID, '_omid_dept_name', true );
				$real_img = omid_get_real_post_photo( $doc->ID, 'medium' );
				$initials = omid_get_doctor_initials( $doc->post_title );
				?>
				<article class="card">
					<div class="doc-card-head">
						<?php if ( '' !== $real_img ) : ?>
							<img src="<?php echo esc_url( $real_img ); ?>" alt="<?php echo esc_attr( $doc->post_title ); ?>" class="doc-avatar-real" loading="lazy" />
						<?php else : ?>
							<div class="doc-avatar-monogram" aria-hidden="true">
								<span><?php echo esc_html( $initials ); ?></span>
								<span class="doc-verified-dot"><?php echo omid_icon( 'stethoscope', 11 ); ?></span>
							</div>
						<?php endif; ?>
						<div style="min-width:0;">
							<h3 class="doc-name"><?php echo esc_html( $doc->post_title ); ?></h3>
							<div class="doc-degree"><?php echo esc_html( $degree ); ?></div>
						</div>
					</div>
					<div class="doc-meta-line">
						<span><?php echo esc_html( $dept_n ); ?></span>
						<?php if ( $code ) : ?><span><span data-i18n="docCodeLbl">ID:</span> <strong dir="ltr"><?php echo esc_html( $code ); ?></strong></span><?php endif; ?>
					</div>
					<div class="doc-schedule">
						<?php echo omid_icon( 'globe', 14 ); ?>
						<span><strong data-i18n="docLangLbl">Languages:</strong> <?php echo esc_html( $langs ); ?></span>
					</div>
					<button type="button" class="btn btn-primary btn-sm" style="margin-top:auto;" data-select-ipd-topic="<?php echo esc_attr( 'Consultation with ' . $doc->post_title ); ?>" data-i18n="docConsultBtn">Consult via IPD</button>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 7. LIVE ACCREDITATION TRANSPARENCY -->
<section id="ipd-quality" class="section section-alt">
	<div class="container">
		<div class="acc-summary-banner" style="margin-bottom:0;">
			<div>
				<span class="hero-badge" style="margin-bottom:10px;display:inline-flex;align-items:center;gap:7px;"><?php echo omid_icon( 'award', 15 ); ?> <span data-i18n="accEyebrow">Verified Clinical Quality</span></span>
				<h2 style="margin:0 0 10px;font-size:26px;color:#fff;" data-i18n="accTitle">Transparent Hospital Accreditation &amp; Patient Safety</h2>
				<p style="margin:0;opacity:0.9;font-size:14.5px;" data-i18n="accDesc">
					Omid Hospital publishes live internal audit scores across patient identification, WHO surgical safety checklists, infection control, and medication safety.
				</p>
			</div>
			<div class="acc-metrics">
				<div class="acc-metric-box">
					<strong><?php echo esc_html( $acc_stats['avg_score'] ); ?>%</strong>
					<span data-i18n="accMetric1">Overall Compliance</span>
				</div>
				<div class="acc-metric-box">
					<strong><?php echo esc_html( $acc_stats['mandatory_avg'] ); ?>%</strong>
					<span data-i18n="accMetric2">Mandatory Standards</span>
				</div>
				<div class="acc-metric-box">
					<strong><?php echo esc_html( $settings['satisfaction_rate'] ); ?>%</strong>
					<span data-i18n="accMetric3">Patient Satisfaction</span>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- 8. IPD TREATMENT & COST ESTIMATE INTAKE FORM -->
<section id="ipd-request" class="section">
	<div class="container">
		<div class="ipd-intake-shell">
			<div>
				<div class="hero-badge" style="display:inline-flex;align-items:center;gap:7px;"><?php echo omid_icon( 'shield', 15 ); ?> <span data-i18n="formEyebrow">Free Medical Consultation</span></div>
				<h2 style="margin:0 0 12px;font-size:28px;font-weight:900;color:#fff;" data-i18n="formTitle">Request Your Personalized Treatment Plan</h2>
				<p style="margin:0 0 22px;opacity:0.9;font-size:14.8px;" data-i18n="formDesc">
					Fill out the form below. Our International Patients Desk will review your case with the relevant specialist and reply via WhatsApp or email within 24 hours.
				</p>
				<div style="display:grid;gap:10px;background:rgba(255,255,255,0.1);padding:18px;border-radius:16px;border:1px solid rgba(255,255,255,0.18);font-size:13.8px;">
					<div data-i18n="formNote1">✓ 100% Confidential Medical Review</div>
					<div data-i18n="formNote2">✓ Instant Tracking Reference Code (MSG-...)</div>
					<div data-i18n="formNote3">✓ Complete Pre-Travel Clinical Plan</div>
					<div style="margin-top:6px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.16);display:flex;align-items:center;gap:7px;">
						<?php echo omid_icon( 'phone', 15 ); ?> <span data-i18n="ipdHotlineLbl">IPD Direct Desk</span>: <strong dir="ltr"><?php echo esc_html( $settings['ipd_phone'] ); ?></strong>
					</div>
				</div>
			</div>

			<div class="portal-card">
				<form id="omid-ipd-intake-form" method="post" action="#ipd-request" novalidate>
					<input type="hidden" name="ui_lang" id="ipd-ui-lang-input" value="<?php echo esc_attr( $init_lang ); ?>" />
					<div class="form-grid">
						<div class="form-field">
							<label data-i18n="lblName">Patient Full Name *</label>
							<input type="text" name="full_name" aria-required="true" data-i18n-placeholder="phName" placeholder="e.g. Ahmed Al-Mansoor" />
						</div>
						<div class="form-field">
							<label data-i18n="lblCountry">Country / Nationality *</label>
							<input type="text" name="country" aria-required="true" data-i18n-placeholder="phCountry" placeholder="e.g. Iraq, Oman, Kuwait" />
						</div>
						<div class="form-field">
							<label data-i18n="lblPhone">WhatsApp / Phone *</label>
							<input type="text" name="phone" dir="ltr" aria-required="true" data-i18n-placeholder="phPhone" placeholder="+964 / +968 ..." />
						</div>
						<div class="form-field">
							<label data-i18n="lblPrefLang">Preferred Communication Language</label>
							<select name="preferred_lang" id="ipd-pref-lang-select">
								<option value="English">English</option>
								<option value="Arabic">العربية (Arabic)</option>
								<option value="Persian">فارسی (Persian)</option>
							</select>
						</div>
						<div class="form-field">
							<label data-i18n="lblSpecialty">Needed Medical Specialty / Package</label>
							<input type="text" name="subject" id="ipd-specialty-input" value="International Medical Consultation (IPD)" />
						</div>
						<div class="form-field">
							<label data-i18n="lblTravelDate">Estimated Travel Date</label>
							<input type="text" name="travel_date" data-i18n-placeholder="phTravelDate" placeholder="e.g. Next month / Urgent" />
						</div>
					</div>

					<div class="form-field">
						<label data-i18n="lblServices">Additional IPD Support Needed:</label>
						<div class="ipd-checkbox-grid">
							<label class="ipd-check-pill"><input type="checkbox" name="ipd_services[]" value="Medical Visa" /> <span data-i18n="srvVisa">Medical Visa Support</span></label>
							<label class="ipd-check-pill"><input type="checkbox" name="ipd_services[]" value="VIP Airport Pickup" /> <span data-i18n="srvAirport">VIP Airport Pickup</span></label>
							<label class="ipd-check-pill"><input type="checkbox" name="ipd_services[]" value="Medical Interpreter" checked /> <span data-i18n="srvInterpreter">Medical Interpreter</span></label>
							<label class="ipd-check-pill"><input type="checkbox" name="ipd_services[]" value="Companion Hotel" /> <span data-i18n="srvHotel">Companion Hotel</span></label>
						</div>
					</div>

					<div class="form-field">
						<label data-i18n="lblNotes">Medical Condition / Questions *</label>
						<textarea name="message" rows="3" aria-required="true" data-i18n-placeholder="phNotes" placeholder="Briefly describe symptoms, diagnosis, or previous reports..."></textarea>
					</div>

					<button type="submit" class="btn btn-primary" style="width:100%;" data-i18n="submitBtn">Submit IPD Request &amp; Get Tracking Code</button>
					<div id="omid-ipd-form-msg" class="form-msg"></div>
				</form>
			</div>
		</div>
	</div>
</section>

<!-- 9. IPD FAQ -->
<section id="ipd-faq" class="section section-alt">
	<div class="container" style="max-width:920px;">
		<div class="section-head">
			<div>
				<span class="eyebrow" data-i18n="faqEyebrow">International Patient Guide</span>
				<h2 data-i18n="faqTitle">Frequently Asked Questions (IPD)</h2>
			</div>
		</div>

		<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
			<div class="faq-item <?php echo 1 === $i ? 'open' : ''; ?>">
				<button type="button" class="faq-q">
					<span data-i18n="faq<?php echo $i; ?>Q"></span>
					<span class="faq-icon">+</span>
				</button>
				<div class="faq-a">
					<p style="margin:0;" data-i18n="faq<?php echo $i; ?>A"></p>
				</div>
			</div>
		<?php endfor; ?>
	</div>
</section>

<!-- 10. LOCALIZED FOOTER (With Language Switcher) -->
<footer class="site-footer" style="padding:36px 0;">
	<div class="container" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
		<div style="display:flex;align-items:center;gap:12px;">
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="" width="36" height="36" style="border-radius:9px;" />
			<span style="font-size:13.5px;color:#4b6580;" data-i18n="footerCopy">Omid Specialized &amp; Sub-Specialized Hospital — International Patients Department (IPD).</span>
		</div>
		<div class="ipd-lang-switcher is-footer" role="group" aria-label="Language Switcher">
			<button type="button" class="ipd-lang-btn <?php echo 'en' === $init_lang ? 'active' : ''; ?>" data-set-lang="en">English</button>
			<button type="button" class="ipd-lang-btn <?php echo 'ar' === $init_lang ? 'active' : ''; ?>" data-set-lang="ar">العربية</button>
			<button type="button" class="ipd-lang-btn <?php echo 'fa' === $init_lang ? 'active' : ''; ?>" data-set-lang="fa">فارسی</button>
		</div>
		<div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-outline btn-sm" data-i18n="backMain">Main Persian Site</a>
			<a href="tel:<?php echo esc_attr( $clean_ipd_tel ); ?>" class="btn btn-primary btn-sm" dir="ltr"><?php echo omid_icon( 'phone', 14 ); ?> <?php echo esc_html( $settings['ipd_phone'] ); ?></a>
		</div>
	</div>
</footer>

<?php
$wa_num = preg_replace( '/[^0-9]/', '', (string) ( $settings['whatsapp_phone'] ?? '' ) );
?>
<div class="omid-fab-dock" aria-label="IPD Quick Contact">
	<?php if ( '' !== $wa_num ) : ?>
		<a href="https://wa.me/<?php echo esc_attr( $wa_num ); ?>?text=Hello%20Omid%20Hospital%20IPD%20Desk" target="_blank" rel="noopener" class="omid-fab-btn omid-fab-wa" data-tooltip="WhatsApp IPD" aria-label="WhatsApp IPD Desk"><?php echo omid_icon( 'message', 19 ); ?></a>
	<?php endif; ?>
	<a href="tel:<?php echo esc_attr( $clean_ipd_tel ); ?>" class="omid-fab-btn omid-fab-book" data-tooltip="Call IPD Desk" aria-label="Call IPD Desk"><?php echo omid_icon( 'phone', 19 ); ?></a>
</div>

<!-- IPD Mobile Sticky Bottom Bar -->
<nav class="omid-mobile-bottom-bar ipd-mobile-bottom-bar" aria-label="IPD Mobile Navigation">
	<button type="button" class="mob-bar-item" data-open-ipd-drawer>
		<?php echo omid_icon( 'menu', 19 ); ?>
		<span data-i18n="mobMenu">Menu</span>
	</button>
	<a href="#ipd-request" class="mob-bar-item mob-bar-primary">
		<?php echo omid_icon( 'clipboard', 19 ); ?>
		<span data-i18n="mobEstimate">Consult</span>
	</a>
	<?php if ( '' !== $wa_num ) : ?>
		<a href="https://wa.me/<?php echo esc_attr( $wa_num ); ?>?text=Hello%20Omid%20Hospital%20IPD%20Desk" target="_blank" rel="noopener" class="mob-bar-item" style="background:#f0fdf4;color:#15803d;">
			<?php echo omid_icon( 'message', 19 ); ?>
			<span data-i18n="mobWhatsapp">WhatsApp</span>
		</a>
	<?php else : ?>
		<a href="#ipd-centers" class="mob-bar-item">
			<?php echo omid_icon( 'building', 19 ); ?>
			<span data-i18n="navCenters">Centers</span>
		</a>
	<?php endif; ?>
	<a href="tel:<?php echo esc_attr( $clean_ipd_tel ); ?>" class="mob-bar-item mob-bar-em">
		<?php echo omid_icon( 'phone', 19 ); ?>
		<span data-i18n="mobCall">Call IPD</span>
	</a>
</nav>

<?php wp_footer(); ?>
</body>
</html>
