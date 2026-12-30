(function () {
	'use strict';

	const STORAGE_KEY = 'omid_site_lang';
	const SUPPORTED = ['fa', 'en', 'ar'];
	const textNodeOriginals = new WeakMap();
	const originalDocTitle = document.title;

	function normalizeKey(str) {
		return String(str || '')
			.replace(/[يئ]/g, 'ی')
			.replace(/ك/g, 'ک')
			.replace(/\u200c/g, ' ')
			.replace(/\s+/g, ' ')
			.trim();
	}

	function faDigitsToEn(str) {
		return String(str || '')
			.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
	}

	function enDigitsToAr(str) {
		const ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
		return faDigitsToEn(str).replace(/\d/g, function (d) { return ar[Number(d)]; });
	}

	// Comprehensive exact-match dictionary (Persian normalized -> { en, ar })
	const RAW_DICT = [
		// Brand & Navigation
		['بیمارستان تخصصی و فوق تخصصی امید', 'Omid Specialized & Sub-Specialized Hospital', 'مستشفى أميد التخصصي وفوق التخصصي'],
		['بیمارستان تخصصی امید', 'Omid Specialized Hospital', 'مستشفى أميد التخصصي'],
		['بیمارستان امید', 'Omid Hospital', 'مستشفى أميد'],
		['مرکز تخصصی و فوق‌تخصصی درمان', 'Specialized & Sub-Specialized Care', 'مركز العلاج التخصصي وفوق التخصصي'],
		['مرکز تخصصی، فوق‌تخصصی و گردشگری سلامت', 'Specialized Care & Medical Tourism Center', 'مركز العلاج التخصصي والسياحة العلاجية'],
		['خانه', 'Home', 'الرئيسية'],
		['صفحه اصلی', 'Home', 'الصفحة الرئيسية'],
		['بازگشت به صفحه اصلی', 'Back to Home', 'العودة إلى الرئيسية'],
		['بخش‌ها و کلینیک‌ها', 'Departments & Clinics', 'الأقسام والعيادات'],
		['بخش‌ها و کلینیک‌های تخصصی', 'Departments & Specialized Clinics', 'الأقسام والعيادات التخصصية'],
		['پزشکان', 'Doctors', 'الأطباء'],
		['پزشکان و برنامه حضور', 'Doctors & Clinic Schedules', 'الأطباء ومواعيد الحضور'],
		['میز مراجعین', 'Patient Hub', 'بوابة المراجعين'],
		['راهنمای طبقات', 'Floor Guide', 'دليل الطوابق'],
		['درباره امید', 'About Omid', 'عن المستشفى'],
		['درباره بیمارستان امید', 'About Omid Hospital', 'عن مستشفى أميد'],
		['جواب آزمایش', 'Lab Results', 'نتائج التحاليل'],
		['نوبت‌دهی آنلاین', 'Book Appointment', 'حجز موعد أونلاين'],
		['نوبت آنلاین', 'Book Online', 'حجز أونلاين'],
		['منو', 'Menu', 'القائمة'],
		['اورژانس', 'Emergency', 'الطوارئ'],
		['منوی خدمات و راهنما', 'Services & Patient Guide', 'قائمة الخدمات والدليل'],
		['تماس فوری اورژانس ۲۴ ساعته', '24/7 Emergency Direct Line', 'اتصال الطوارئ المباشر 24/7'],
		['تماس', 'Call', 'اتصال'],
		['دریافت و پیگیری نوبت آنلاین', 'Book & Track Appointment', 'حجز ومتابعة الموعد أونلاين'],
		['خدمات پاراکلینیک و تصویربرداری', 'Paraclinic & Medical Imaging', 'الخدمات التشخيصية والتصوير الطبي'],
		['بیمه‌های طرف قرارداد', 'Partner Insurances', 'شركات التأمين المتعاقدة'],
		['کیفیت، ایمنی بیمار و اعتباربخشی', 'Quality, Patient Safety & Accreditation', 'الجودة وسلامة المرضى والاعتماد'],
		['راهنمای مراجعین و سوالات متداول', 'Patient Guide & FAQ', 'دليل المراجعين والأسئلة الشائعة'],
		['راهنمای مراجعین و طبقات', 'Patient & Floor Guide', 'دليل المراجعين والطوابق'],
		['صدای بیمار و ثبت شکایات', 'Patient Voice & Feedback', 'صوت المريض والشكاوى'],
		['منشور حقوق بیمار', 'Patient Rights Charter', 'ميثاق حقوق المريض'],
		['بیماران بین‌الملل (IPD)', 'International Patients (IPD)', 'المرضى الدوليين (IPD)'],

		// Hero Section
		['درمان دقیق، آرامشِ واقعی', 'Precision Care, True Peace of Mind', 'رعاية دقيقة وراحة حقيقية'],
		['اعتباربخشی درجه یک ملی وزارت بهداشت · غرب تهران', 'Grade-1 National Accreditation · West Tehran', 'اعتماد وطني من الدرجة الأولى · غرب طهران'],
		['اعتباربخشی درجه یک عالی وزارت بهداشت · غرب تهران', 'Grade-1 Excellent Accreditation · West Tehran', 'اعتماد وطني ممتاز من الدرجة الأولى · غرب طهران'],
		['با همکاری ۱۹۷ پزشک متخصص و فوق‌تخصص، ۲۵ بخش و کلینیک فعال، اورژانس شبانه‌روزی، بخش رویال (VIP) و واحد بیماران بین‌الملل در جنت‌آباد مرکزی تهران.', 'Featuring 197 board-certified specialists, 25 active departments & clinics, 24/7 emergency care, Royal VIP suites, and an International Patients Department in West Tehran.', 'بالتعاون مع 197 طبيباً متخصصاً واستشارياً، و25 قسماً وعيادة فعالة، وطوارئ 24 ساعة، وجناح رويال (VIP)، وقسم المرضى الدوليين في غرب طهران.'],
		['نام پزشک یا تخصص مورد نظر را بنویسید (مثلاً قلب، زنان، ارتوپدی)...', 'Search doctor name or specialty (e.g. Cardiology, OB/GYN, Orthopedics)...', 'ابحث عن اسم الطبيب أو التخصص (القلب، النسائية، العظام)...'],
		['جستجو', 'Search', 'بحث'],
		['جستجوی سریع:', 'Quick search:', 'بحث سريع:'],
		['دریافت نوبت آنلاین', 'Book Online Appointment', 'احجز موعدك أونلاين'],
		['جواب آزمایش و MRI', 'Lab & MRI Results', 'نتائج التحاليل والرنين'],
		['اورژانس شبانه‌روزی فعال', '24/7 Emergency Active', 'الطوارئ تعمل 24/7'],
		['بخش رویال (VIP)', 'Royal VIP Ward', 'جناح رويال (VIP)'],
		['مراقبت ویژه NICU', 'NICU Neonatal Care', 'العناية المركزة لحديثي الولادة NICU'],
		['پزشک متخصص', 'Specialist Doctors', 'طبيب متخصص'],
		['بخش و کلینیک', 'Departments & Clinics', 'قسم وعيادة'],
		['تخت بستری فعال', 'Active Hospital Beds', 'سرير تنويم فعال'],

		// Quick Services Dock
		['نوبت‌دهی اینترنتی', 'Online Booking', 'الحجز الإلكتروني'],
		['رزرو کلینیک و پزشک معالج', 'Book clinic & specialist visit', 'حجز العيادة والطبيب المختص'],
		['پیگیری نوبت و رسید', 'Track Appointment', 'متابعة الموعد'],
		['استعلام کد نوبت و چاپ PDF', 'Check status & print PDF slip', 'الاستعلام عن رمز الموعد وطباعة PDF'],
		['جواب آزمایش و PACS', 'Lab & PACS Results', 'نتائج المختبر وPACS'],
		['مشاهده آنلاین نتایج تشخیصی', 'View diagnostic results online', 'عرض النتائج التشخيصية أونلاين'],
		['پذیرش بیمه‌های پایه و تکمیلی', 'Basic & supplementary coverage', 'تغطية التأمين الأساسي والتكميلي'],

		// Marquee
		['اورژانس شبانه‌روزی ۲۴/۷ و تریاژ استاندارد', '24/7 Emergency & Standard Triage', 'طوارئ 24/7 وفرز طبي قياسي'],
		['مرکز قلب و عروق، CCU و آنژیوگرافی', 'Cardiology, CCU & Angiography Center', 'مركز القلب والأوعية وCCU والقسطرة'],
		['گواهی اعتباربخشی درجه یک ملی', 'Grade-1 National Accreditation Certificate', 'شهادة الاعتماد الوطني من الدرجة الأولى'],
		['تصویربرداری MRI، سی‌تی‌اسکن و PACS آنلاین', 'MRI, CT Scan & Online PACS Imaging', 'الرنين المغناطيسي والأشعة المقطعية وPACS'],
		['بخش مراقبت‌های ویژه نوزادان (NICU)', 'Neonatal Intensive Care Unit (NICU)', 'وحدة العناية المركزة لحديثي الولادة (NICU)'],
		['بخش مراقبت‌های ویژه بزرگسالان (ICU)', 'Adult Intensive Care Unit (ICU)', 'وحدة العناية المركزة للبالغين (ICU)'],
		['بلوک جراحی و لاپاراسکوپی پیشرفته', 'Advanced Surgery & Laparoscopy Suite', 'جناح الجراحة والمناظير المتقدمة'],
		['آزمایشگاه پاتوبیولوژی، مولکولی و ژنتیک', 'Pathobiology, Molecular & Genetics Lab', 'مختبر الباثولوجيا والجزيئات والوراثة'],
		['واحد رسمی بیماران بین‌الملل (IPD)', 'Licensed International Patients Unit (IPD)', 'وحدة المرضى الدوليين المعتمدة (IPD)'],
		['بخش رویال (VIP) با هتلینگ ممتاز', 'Royal VIP Ward & Luxury Hospitality', 'جناح رويال (VIP) بخدمات فندقية فاخرة'],

		// Bento Showcase
		['معماری درمان و آرامش', 'Architecture of Healing & Calm', 'هندسة العلاج والسكينة'],
		['فضاها و زیرساخت‌های واقعی بیمارستان امید', 'Real Spaces & Clinical Infrastructure at Omid Hospital', 'المرافق والبنية التحتية الحقيقية لمستشفى أميد'],
		['استانداردهای بالینی در تراز جهانی در کنار هتلینگ ممتاز و تجهیزات تصویربرداری و مراقبت ویژه', 'International clinical standards paired with refined hospitality, modern imaging, and intensive care.', 'معايير سريرية عالمية إلى جانب ضيافة فاخرة وأحدث أجهزة التصوير والعناية المركزة.'],
		['گالری کامل و گواهینامه‌ها', 'Full Gallery & Certificates', 'المعرض الكامل والشهادات'],
		['طبقه چهارم · هتلینگ ممتاز', '4th Floor · Luxury Hospitality', 'الطابق الرابع · ضيافة فاخرة'],
		['بخش رویال (VIP) بیمارستان امید', 'Omid Hospital Royal (VIP) Ward', 'جناح رويال (VIP) في مستشفى أميد'],
		['۵ اتاق اختصاصی مجهز به مانیتورینگ دائم علائم حیاتی، فضای استراحت همراه و خدمات رفاهی در سطح هتلینگ ممتاز', '5 private VIP suites with continuous vital-sign monitoring, companion lounge, and luxury hospitality.', '5 أجنحة خاصة مجهزة بمراقبة مستمرة للعلامات الحيوية واستراحة مرافق وخدمات فندقية راقية.'],
		['گردشگری سلامت (IPD)', 'Medical Tourism (IPD)', 'السياحة العلاجية (IPD)'],
		['واحد بیماران بین‌الملل و پذیرش اختصاصی', 'International Patients Unit & Concierge Desk', 'وحدة المرضى الدوليين والاستقبال الخاص'],
		['مترجم انگلیسی و عربی، برآورد شفاف هزینه درمان و پیگیری پس از ترخیص', 'Dedicated English & Arabic interpreters, transparent care plans, and post-discharge follow-up.', 'مترجمون للغتين الإنجليزية والعربية وخطط علاجية شفافة ومتابعة بعد الخروج.'],
		['پایش ۲۴/۷', '24/7 Monitoring', 'مراقبة 24/7'],
		['مراقبت‌های ویژه ICU', 'ICU Intensive Care', 'العناية المركزة ICU'],
		['تجهیزات ونتیلاتور و پایش پیوسته', 'Ventilators & continuous vital monitoring', 'أجهزة التنفس الصناعي والمراقبة المستمرة'],
		['PACS آنلاین', 'Online PACS', 'PACS أونلاين'],
		['تصویربرداری MRI و CT', 'MRI & CT Imaging', 'التصوير بالرنين والأشعة المقطعية'],
		['دسترسی آنلاین به تصاویر تشخیصی', 'Instant online access to medical scans', 'وصول مباشر للصور التشخيصية أونلاين'],

		// Unified 4-Tab Patient Hub
		['میز هوشمند مراجعین', 'Smart Patient Hub', 'منصة المراجعين الذكية'],
		['همه‌چیز برای یک مراجعه آگاهانه، در یک نگاه', 'Everything for a Smooth Visit, in One Place', 'كل ما تحتاجه لزيارة مريحة في مكان واحد'],
		['مسیر انتخاب پزشک، برنامه هفتگی کلینیک‌ها، چک‌لیست آمادگی و نقشه طبقات بیمارستان را بدون سردرگمی بررسی کنید', 'Find the right specialist, check weekly clinic hours, prepare with interactive checklists, and navigate every floor.', 'اختر الطبيب المناسب، واطلع على جدول العيادات الأسبوعي، وقائمة التحضير، وخريطة الطوابق بسهولة.'],
		['راهنمای علائم و تخصص', 'Symptom & Care Guide', 'دليل الأعراض والتخصص'],
		['برنامه هفتگی کلینیک‌ها', 'Weekly Clinic Schedule', 'الجدول الأسبوعي للعيادات'],
		['چک‌لیست آمادگی بیمار', 'Pre-Visit Checklists', 'قائمة تحضير المريض'],
		['نقشه طبقات و مسیریابی', 'Floor Map & Directions', 'خريطة الطوابق والوصول'],
		['قلب و قفسه سینه', 'Heart & Chest', 'القلب والصدر'],
		['سردرد و ستون فقرات', 'Headache & Spine', 'الصداع والعمود الفقري'],
		['زنان و بارداری', 'Women & Maternity', 'النسائية والحمل'],
		['کودکان و نوزادان', 'Pediatrics & NICU', 'الأطفال وحديثو الولادة'],
		['استخوان و مفاصل', 'Bones & Joints', 'العظام والمفاصل'],
		['گوارش، دیابت و داخلی', 'GI, Diabetes & Internal', 'الجهاز الهضمي والباطنية'],
		['چشم، گوش و حلق', 'Eye, Ear & Throat', 'العيون والأنف والأذن'],
		['جراحی و لاپاراسکوپی', 'Surgery & Laparoscopy', 'الجراحة والمناظير'],
		['مسیر پیشنهادی درمان در بیمارستان امید', 'Recommended Care Pathway at Omid Hospital', 'المسار العلاجي المقترح في مستشفى أميد'],
		['هشدار علائم اورژانسی:', 'Emergency Red-Flag Warning:', 'تحذير الأعراض الطارئة:'],
		['رزرو نوبت آنلاین', 'Book Appointment Online', 'احجز موعداً أونلاين'],
		['کلینیک تخصصی', 'Specialized Clinic', 'العيادة التخصصية'],
		['روزهای فعالیت', 'Operating Days', 'أيام العمل'],
		['شیفت', 'Shift / Hours', 'المناوبة'],
		['موقعیت', 'Location', 'الموقع'],
		['اقدام', 'Action', 'إجراء'],
		['نوبت', 'Book', 'حجز'],
		['همه روزهای هفته', 'All Days of the Week', 'جميع أيام الأسبوع'],
		['شنبه', 'Saturday', 'السبت'],
		['یکشنبه', 'Sunday', 'الأحد'],
		['دوشنبه', 'Monday', 'الإثنين'],
		['سه‌شنبه', 'Tuesday', 'الثلاثاء'],
		['چهارشنبه', 'Wednesday', 'الأربعاء'],
		['پنج‌شنبه', 'Thursday', 'الخميس'],
		['شنبه تا پنج‌شنبه', 'Saturday – Thursday', 'السبت حتى الخميس'],
		['شنبه تا چهارشنبه', 'Saturday – Wednesday', 'السبت حتى الأربعاء'],
		['جستجوی نام کلینیک (قلب، زنان، ارتوپدی...)', 'Search clinic name (Cardiology, OB/GYN, Orthopedics...)', 'ابحث عن اسم العيادة (القلب، النسائية، العظام...)'],
		['بستری و جراحی', 'Admission & Surgery', 'التنويم والجراحة'],
		['آزمایش خون و ناشتایی', 'Blood Test & Fasting', 'فحص الدم والصيام'],
		['تصویربرداری و MRI', 'Medical Imaging & MRI', 'التصوير الطبي والرنين'],
		['همکف', 'Ground Floor', 'الطابق الأرضي'],
		['طبقه اول', '1st Floor', 'الطابق الأول'],
		['طبقه دوم', '2nd Floor', 'الطابق الثاني'],
		['طبقه سوم', '3rd Floor', 'الطابق الثالث'],
		['طبقه چهارم (VIP)', '4th Floor (VIP)', 'الطابق الرابع (VIP)'],
		['مسیریابی با بلد', 'Navigate with Balad', 'التنقل عبر بلد'],
		['مسیریابی با نشان', 'Navigate with Neshan', 'التنقل عبر نشان'],
		['گوگل مپ', 'Google Maps', 'خرائط جوجل'],
		['راهنمای تصویری طبقات', 'Visual Floor Guide', 'الدليل المصور للطوابق'],
		['بلد', 'Balad', 'بلد'],
		['نشان', 'Neshan', 'نشان'],

		// Departments, Doctors, Services Sections
		['بخش‌های درمانی و کلینیک‌ها', 'Clinical Departments & Clinics', 'الأقسام العلاجية والعيادات'],
		['مراکز تخصصی، بخش‌های بستری و مراقبت‌های ویژه', 'Specialized Centers, Inpatient Wards & Intensive Care', 'المراكز التخصصية وأقسام التنويم والعناية المركزة'],
		['بخشی از ۲۵ واحد تخصصی و فوق‌تخصصی فعال بیمارستان امید با تجهیزات مدرن و کادر مجرب', 'A glimpse of Omid Hospital’s 25 active medical units equipped with modern technology and experienced teams.', 'نبذة عن 25 وحدة طبية تخصصية وفوق تخصصية مجهزة بأحدث التقنيات وكادر متمرس.'],
		['مشاهده همه ۲۵ بخش و کلینیک', 'View All 25 Departments', 'عرض جميع الـ 25 قسماً وعيادة'],
		['اطلاعات بخش و پزشکان', 'Department & Doctors Info', 'معلومات القسم والأطباء'],
		['مشاهده', 'Explore', 'عرض'],
		['پزشکان و کادر درمان', 'Physicians & Medical Staff', 'الأطباء والكادر الطبي'],
		['فهرست پزشکان متخصص و فوق‌تخصص', 'Board-Certified Specialists Directory', 'دليل الأطباء المتخصصين والاستشاريين'],
		['مشاهده تخصص، کد نظام پزشکی، روزهای حضور در کلینیک و ثبت مستقیم نوبت ویزیت', 'Browse specialties, medical council IDs, clinic schedules, and book visits directly.', 'استعرض التخصصات وأرقام النظام الطبي ومواعيد العيادة واحجز موعدك مباشرة.'],
		['همه پزشکان بیمارستان', 'All Hospital Doctors', 'جميع أطباء المستشفى'],
		['همه تخصص‌ها', 'All Specialties', 'جميع التخصصات'],
		['جستجوی نام پزشک یا تخصص...', 'Search doctor name or specialty...', 'ابحث عن اسم الطبيب أو التخصص...'],
		['جستجوی نام پزشک، تخصص، بخش یا کد نظام پزشکی...', 'Search doctor name, specialty, department, or Medical ID...', 'ابحث عن اسم الطبيب، التخصص، القسم أو الرقم الطبي...'],
		['فقط نوبت فعال', 'Active booking only', 'الحجز الفعال فقط'],
		['پاک کردن فیلتر', 'Clear Filters', 'مسح الفلاتر'],
		['رزرو نوبت', 'Book Visit', 'حجز موعد'],
		['پروفایل', 'Profile', 'الملف'],
		['مشاهده پروفایل', 'View Profile', 'عرض الملف'],
		['خدمات تشخیصی و پاراکلینیک', 'Paraclinic & Diagnostic Services', 'الخدمات التشخيصية والباراكلينيك'],
		['آزمایشگاه، تصویربرداری پزشکی و چکاپ تخصصی', 'Laboratory, Medical Imaging & Executive Checkups', 'المختبر والتصوير الطبي والفحص الشامل'],
		['مراکز تشخیصی پیشرفته با جواب‌دهی آنلاین LIS و سامانه تصاویر پزشکی PACS', 'Advanced diagnostic units featuring online LIS lab reporting and PACS medical imaging.', 'مراكز تشخيصية متقدمة مع نتائج المختبر أونلاين (LIS) ونظام الصور الطبية (PACS).'],
		['همه خدمات تشخیصی', 'All Diagnostic Services', 'جميع الخدمات التشخيصية'],
		['جزئیات', 'Details', 'التفاصيل'],
		['جزئیات خدمت', 'Service Details', 'تفاصيل الخدمة'],
		['مشاهده جزئیات بخش', 'View Department Details', 'عرض تفاصيل القسم'],

		// Appointment Reception Desk
		['واحد پذیرش الکترونیک', 'Electronic Reception Desk', 'وحدة الاستقبال الإلكتروني'],
		['نوبت‌دهی آنلاین و پیگیری وضعیت مراجعه', 'Online Appointment Booking & Visit Tracking', 'حجز المواعيد أونلاين ومتابعة حالة الزيارة'],
		['پس از ثبت درخواست، کد پیگیری اختصاصی و رسید قابل چاپ PDF صادر می‌شود و همکاران پذیرش جهت تایید نهایی زمان ویزیت با شما تماس می‌گیرند.', 'After submitting your request, an instant tracking code and printable PDF slip are issued, and our reception team contacts you to confirm the visit.', 'بعد تسجيل الطلب يصدر رمز متابعة وإيصال PDF قابل للطباعة ويتواصل معكم فريق الاستقبال لتأكيد الموعد.'],
		['تلفن پذیرش و نوبت‌دهی', 'Reception & Booking Phone', 'هاتف الاستقبال والحجز'],
		['اورژانس ۲۴ ساعته', '24/7 Emergency', 'طوارئ 24 ساعة'],
		['ساعات فعالیت کلینیک‌های تخصصی', 'Specialized Clinic Hours', 'ساعات عمل العيادات التخصصية'],
		['لطفاً در روز مراجعه، کارت ملی، دفترچه یا کد بیمه و مدارک پزشکی قبلی خود را همراه داشته باشید.', 'Please bring your national ID, insurance card/code, and previous medical records on the day of your visit.', 'يرجى إحضار بطاقة الهوية وبيانات التأمين والتقارير الطبية السابقة يوم المراجعة.'],
		['ثبت نوبت کلینیک', 'Book Clinic Visit', 'حجز موعد عيادة'],
		['پیگیری نوبت ثبت‌شده', 'Track Booked Visit', 'متابعة موعد مسجل'],
		['نام و نام خانوادگی بیمار *', 'Patient Full Name *', 'الاسم الكامل للمريض *'],
		['نام و نام خانوادگی', 'Full Name', 'الاسم الكامل'],
		['شماره تلفن همراه *', 'Mobile Number *', 'رقم الهاتف المحمول *'],
		['کد ملی', 'National ID', 'الرقم الوطني'],
		['۱۰ رقم بدون خط تیره', '10 digits without dashes', '10 أرقام بدون شرطة'],
		['بخش یا کلینیک تخصصی', 'Department or Clinic', 'القسم أو العيادة التخصصية'],
		['انتخاب بخش...', 'Select department...', 'اختر القسم...'],
		['پزشک مورد نظر (اختیاری)', 'Preferred Doctor (Optional)', 'الطبيب المطلوب (اختياري)'],
		['اولین پزشک متخصص در دسترس', 'First available specialist', 'أول طبيب متخصص متاح'],
		['شیفت مراجعه', 'Preferred Shift', 'فترة المراجعة'],
		['شیفت صبح (۹:۰۰ تا ۱۳:۰۰)', 'Morning Shift (9:00 – 13:00)', 'الفترة الصباحية (9:00 – 13:00)'],
		['شیفت عصر (۱۵:۰۰ تا ۲۰:۰۰)', 'Evening Shift (15:00 – 20:00)', 'الفترة المسائية (15:00 – 20:00)'],
		['اولین وقت خالی', 'Earliest available slot', 'أقرب موعد متاح'],
		['تاریخ پیشنهادی مراجعه', 'Preferred Visit Date', 'التاريخ المقترح للمراجعة'],
		['مثلاً ۱۴۰۵/۰۹/۲۰ یا شنبه', 'e.g. Saturday or exact date', 'مثلاً السبت أو التاريخ المطلوب'],
		['بیمه درمانی', 'Health Insurance', 'التأمين الصحي'],
		['تامین اجتماعی، سلامت، تکمیلی یا آزاد', 'Social Security, Supplementary, or Self-pay', 'الضمان الاجتماعي، تأمين تكميلي أو خاص'],
		['توضیحات تکمیلی (اختیاری)', 'Additional Notes (Optional)', 'ملاحظات إضافية (اختياري)'],
		['شرح مختصر علت مراجعه یا نیاز به خدمات ویژه...', 'Briefly describe the reason for your visit...', 'اشرح باختصار سبب الزيارة أو أي طلب خاص...'],
		['ثبت درخواست نوبت و دریافت کد پیگیری', 'Submit Booking & Get Tracking Code', 'تسجيل طلب الموعد والحصول على رمز المتابعة'],
		['با وارد کردن کد پیگیری یا شماره موبایل بیمار، وضعیت تایید نوبت و نسخه قابل چاپ رسید را مشاهده کنید.', 'Enter your tracking code or mobile number to view your appointment confirmation status and printable receipt.', 'أدخل رمز المتابعة أو رقم الهاتف لعرض حالة تأكيد الموعد والإيصال القابل للطباعة.'],
		['کد پیگیری نوبت', 'Appointment Tracking Code', 'رمز متابعة الموعد'],
		['یا شماره موبایل بیمار', 'Or Patient Mobile Number', 'أو رقم هاتف المريض'],
		['استعلام وضعیت نوبت', 'Check Appointment Status', 'الاستعلام عن حالة الموعد'],

		// Insurances & IPD Section
		['پوشش بیمه‌های پایه و تکمیلی درمان', 'Basic & Supplementary Insurance Coverage', 'تغطية التأمين الأساسي والتكميلي'],
		['پذیرش الکترونیک معرفی‌نامه بیمه‌های تکمیلی و استعلام برخط استحقاق درمان در تمامی واحدهای بستری، کلینیک و پاراکلینیک بیمارستان امید انجام می‌شود.', 'Electronic insurance referral verification and online eligibility checks are available across all inpatient, clinic, and diagnostic units.', 'يتوفر القبول الإلكتروني لتحويلات التأمين التكميلي والاستعلام الفوري في جميع وحدات التنويم والعيادات والتشخيص.'],
		['استعلام پوشش بیمه پیش از پذیرش:', 'Verify insurance coverage before admission:', 'الاستعلام عن تغطية التأمين قبل القبول:'],
		['گردشگری سلامت و پذیرش بین‌الملل', 'Medical Tourism & International Care', 'السياحة العلاجية والاستقبال الدولي'],
		['واحد بیماران بین‌الملل (IPD) و بخش رویال', 'International Patients Unit (IPD) & Royal Suites', 'وحدة المرضى الدوليين (IPD) وجناح رويال'],
		['تحت مجوز رسمی پذیرش بیماران بین‌الملل وزارت بهداشت؛ شامل مترجم اختصاصی انگلیسی و عربی، هماهنگی اقامت، اتاق‌های VIP بخش رویال و پیگیری مستمر پس از ترخیص.', 'Licensed by the Ministry of Health for international patients — offering dedicated English & Arabic interpreters, accommodation assistance, Royal VIP suites, and post-discharge follow-up.', 'بترخيص رسمي من وزارة الصحة لاستقبال المرضى الدوليين، يشمل مترجمين للإنجليزية والعربية، تنسيق الإقامة، أجنحة رويال VIP والمتابعة بعد الخروج.'],
		['پشتیبانی فارسی، انگلیسی و عربی', 'Persian, English & Arabic Support', 'دعم باللغات الفارسية والإنجليزية والعربية'],
		['دارای مجوز رسمی IPD و اتاق‌های VIP', 'Official IPD License & Private VIP Suites', 'ترخيص رسمي لـ IPD وأجنحة VIP خاصة'],
		['بخش رویال VIP', 'Royal VIP Ward', 'جناح رويال VIP'],

		// Accreditation, FAQ, Patient Voice, News, Gallery
		['گزارش سنجه‌های کیفیت', 'Quality Standards Report', 'تقرير معايير الجودة'],
		['سامانه اعتباربخشی', 'Accreditation Portal', 'نظام الاعتماد'],
		['انطباق کل سنجه‌ها', 'Overall Compliance', 'نسبة الامتثال الكلية'],
		['راهنمای مراجعین و همراهان', 'Patient & Visitor Guide', 'دليل المراجعين والمرافقين'],
		['سوالات متداول بستری، ملاقات و پذیرش', 'Admission, Visiting & Reception FAQ', 'الأسئلة الشائعة حول التنويم والزيارة والقبول'],
		['پاسخ پرسش‌های رایج مراجعین پیش از حضور در بیمارستان', 'Answers to common patient and companion questions before visiting.', 'إجابات على الأسئلة الأكثر شيوعاً قبل مراجعة المستشفى.'],
		['رسیدگی به شکایات و تکریم بیمار', 'Patient Relations & Feedback', 'رعاية حقوق المريض والشكاوى'],
		['صدای بیمار، پیشنهادها و انتقادها', 'Patient Voice, Suggestions & Complaints', 'صوت المريض، المقترحات والشكاوى'],
		['پیام شما مستقیماً در واحد رسیدگی به شکایات و بهبود کیفیت ثبت و با کد رهگیری ظرف ۴۸ ساعت بررسی می‌شود.', 'Your message is logged directly with our Quality Improvement desk and reviewed with a tracking code within 48 hours.', 'يتم تسجيل رسالتكم مباشرة في وحدة تحسين الجودة ومراجعتها برمز متابعة خلال 48 ساعة.'],
		['نوع پیام *', 'Message Type *', 'نوع الرسالة *'],
		['پیشنهاد یا قدردانی', 'Suggestion or Appreciation', 'اقتراح أو شكر وتقدير'],
		['ثبت شکایت و پیگیری', 'Complaint & Follow-up', 'تقديم شكوى ومتابعة'],
		['مشاوره بیماران بین‌الملل', 'International Patient Inquiry (IPD)', 'استشارة المرضى الدوليين (IPD)'],
		['همکاری پزشکی و سازمانی', 'Medical & Corporate Partnership', 'تعاون طبي أو مؤسسي'],
		['بخش مرتبط (اختیاری)', 'Related Department (Optional)', 'القسم المعني (اختياري)'],
		['مثلاً اورژانس، قلب، آزمایشگاه', 'e.g. Emergency, Cardiology, Lab', 'مثلاً الطوارئ، القلب، المختبر'],
		['نام و نام خانوادگی *', 'Full Name *', 'الاسم الكامل *'],
		['نام شما', 'Your Name', 'اسمك'],
		['شماره تماس *', 'Phone Number *', 'رقم الهاتف *'],
		['موضوع', 'Subject', 'الموضوع'],
		['عنوان کوتاه پیام...', 'Short subject...', 'عنوان مختصر للرسالة...'],
		['شرح پیام *', 'Message Details *', 'تفاصيل الرسالة *'],
		['متن کامل نظر یا درخواست خود را بنویسید...', 'Write your complete feedback or inquiry...', 'اكتب نص رسالتك أو استفسارك بالكامل...'],
		['ثبت پیام و دریافت کد رهگیری', 'Submit Message & Get Tracking Code', 'إرسال الرسالة والحصول على رمز المتابعة'],
		['روابط عمومی و آموزش سلامت', 'Public Relations & Health Education', 'العلاقات العامة والتثقيف الصحي'],
		['اخبار بیمارستان و مطالب آموزشی بیماران', 'Hospital News & Patient Health Guides', 'أخبار المستشفى والمقالات التثقيفية'],
		['تازه‌ترین اطلاعیه‌ها، دستاوردهای درمانی و توصیه‌های علمی پزشکان بیمارستان امید', 'Latest announcements, clinical milestones, and medical advice from Omid Hospital specialists.', 'أحدث الإعلانات والإنجازات الطبية والنصائح العلمية من أطباء مستشفى أميد.'],
		['آرشیو مقالات سلامت', 'Health Articles Archive', 'أرشيف مقالات الصحة'],
		['آموزش به بیمار', 'Patient Education', 'تثقيف المريض'],
		['مطالعه کامل', 'Read Full Article', 'اقرأ المقال كاملاً'],
		['گالری تصاویر', 'Photo Gallery', 'معرض الصور'],
		['نمایی از فضاها و تجهیزات درمانی بیمارستان امید', 'Inside Omid Hospital Spaces & Medical Equipment', 'جولة داخل مرافق وتجهيزات مستشفى أميد'],

		// Modal, Pre-Footer & Footer
		['جواب‌دهی آنلاین آزمایشگاه و تصویربرداری', 'Online Lab & Medical Imaging Results', 'نتائج المختبر والتصوير الطبي أونلاين'],
		['بیماران محترم می‌توانند با شماره قبض پذیرش و کد ملی، جواب آزمایش‌های پاتوبیولوژی (LIS) و تصاویر MRI / سی‌تی‌اسکن (PACS) خود را به‌صورت آنلاین مشاهده کنند.', 'Patients can access their pathobiology lab reports (LIS) and MRI/CT imaging (PACS) online using their admission slip number and National ID.', 'يمكن للمرضى الاطلاع على نتائج تحاليل المختبر (LIS) وصور الرنين والأشعة المقطعية (PACS) أونلاين باستخدام رقم القبول والرقم الوطني.'],
		['جواب‌دهی آزمایشگاه (LIS)', 'Laboratory Results (LIS)', 'نتائج المختبر (LIS)'],
		['نسخه PDF معتبر همراه با کد اصالت', 'Verified PDF report with authenticity code', 'نسخة PDF معتمدة مع رمز التحقق'],
		['تصاویر MRI و سی‌تی‌اسکن (PACS)', 'MRI & CT Imaging (PACS)', 'صور الرنين والأشعة المقطعية (PACS)'],
		['مشاهده آنلاین کلیشه‌ها و گزارش رادیولوژیست', 'View digital scans & radiologist report online', 'عرض الصور الرقمية وتقرير أخصائي الأشعة أونلاين'],
		['ورود', 'Open', 'دخول'],
		['پاسخگویی شبانه‌روزی و پذیرش فوری', '24/7 Support & Immediate Reception', 'خدمة على مدار الساعة واستقبال فوري'],
		['آماده خدمت‌رسانی به شما و خانواده‌تان هستیم', 'Here to Care for You and Your Family', 'نحن هنا لخدمتكم ورعاية عائلاتكم'],
		['برای دریافت نوبت کلینیک‌های تخصصی، هماهنگی بخش رویال (VIP)، بیماران بین‌الملل (IPD) یا تماس فوری با اورژانس، همین حالا اقدام کنید.', 'Book a specialized clinic visit, coordinate Royal VIP or International Patient care, or reach our 24/7 emergency desk now.', 'احجز موعداً في العيادات التخصصية، أو نسّق لجناح رويال VIP أو المرضى الدوليين، أو اتصل بالطوارئ الآن.'],
		['مشاوره واتساپ', 'WhatsApp Support', 'استشارة واتساب'],
		['پذیرش و نوبت‌دهی', 'Reception & Booking', 'الاستقبال والحجز'],
		['خط مستقیم کلینیک', 'Direct Clinic Line', 'الخط المباشر للعيادة'],
		['خدمات بیماران', 'Patient Services', 'خدمات المرضى'],
		['بخش‌ها و کلینیک‌های تخصصی (۲۵)', 'Departments & Clinics (25)', 'الأقسام والعيادات التخصصية (25)'],
		['فهرست کامل پزشکان (۱۹۷)', 'Full Doctors Directory (197)', 'دليل الأطباء الكامل (197)'],
		['مراکز تشخیصی و پاراکلینیک', 'Diagnostic & Paraclinic Centers', 'المراكز التشخيصية والباراكلينيك'],
		['راهنمای هوشمند علائم و درمان', 'Smart Symptom & Care Finder', 'دليل الأعراض والمسار العلاجي'],
		['بیمارستان و اعتباربخشی', 'Hospital & Accreditation', 'المستشفى والاعتماد'],
		['درباره بیمارستان امید و گواهینامه‌ها', 'About Omid & Accreditations', 'عن المستشفى والشهادات'],
		['گالری تصاویر فضاهای بیمارستان', 'Hospital Photo Gallery', 'معرض صور المستشفى'],
		['سنجه‌های کیفیت و اعتباربخشی', 'Quality & Accreditation Metrics', 'معايير الجودة والاعتماد'],
		['تماس با ما و دسترسی', 'Contact Us & Directions', 'اتصل بنا والوصول'],
		['پورتال پرسنل و مدیریت', 'Staff & Management Portal', 'بوابة الكادر والإدارة'],
		['اعتباربخشی و دسترسی', 'Accreditation & Directions', 'الاعتماد والوصول'],
		['دارای مجوز رسمی IPD و ایمنی بیمار', 'Licensed IPD & Patient Safety Center', 'مرخص رسمياً لـ IPD وسلامة المرضى'],

		// Inner Pages & Sidebars
		['پورتال رسمی بیمارستان تخصصی و فوق تخصصی امید', 'Official Portal of Omid Specialized Hospital', 'البوابة الرسمية لمستشفى أميد التخصصي'],
		['پزشک بیمارستان تخصصی و فوق تخصصی امید', 'Omid Specialized Hospital Physician', 'طبيب في مستشفى أميد التخصصي'],
		['جستجوی زنده و فیلتر تخصصی میان تمامی پزشکان متخصص و فوق‌تخصص بیمارستان امید در ۴۸ رشته پزشکی', 'Live search and specialty filtering across all Omid Hospital board-certified doctors in 48 fields.', 'بحث فوري وتصفية حسب التخصص بين جميع أطباء مستشفى أميد في 48 تخصصاً طبياً.'],
		['معرفی جامع بخش‌های بستری، کلینیک‌های تخصصی، مراقبت‌های ویژه (ICU/NICU)، بخش رویال (VIP) و IPD', 'Comprehensive guide to inpatient wards, specialized clinics, ICU/NICU, Royal VIP, and IPD.', 'دليل شامل لأقسام التنويم والعيادات التخصصية والعناية المركزة وجناح رويال وIPD.'],
		['هیچ پزشکی با فیلتر یا عبارت جستجوی فعلی یافت نشد.', 'No physicians matched your current search or filter.', 'لم يتم العثور على طبيب مطابق للبحث أو الفلتر الحالي.'],
		['نمایش همه پزشکان', 'Show All Doctors', 'عرض جميع الأطباء'],
		['دریافت نوبت از این پزشک', 'Book with This Doctor', 'احجز موعداً مع هذا الطبيب'],
		['تیم پزشکی بیمارستان امید', 'Omid Hospital Medical Team', 'الفريق الطبي لمستشفى أميد'],
		['پزشکان متخصص این بخش', 'Specialists in This Department', 'الأطباء المتخصصون في هذا القسم'],
		['سایر پزشکان هم‌تخصص', 'Other Specialists in This Field', 'أطباء آخرون في نفس التخصص'],
		['اطلاعات پروفایل پزشک', 'Physician Profile Info', 'معلومات ملف الطبيب'],
		['تخصص', 'Specialty', 'التخصص'],
		['بخش / کلینیک', 'Department / Clinic', 'القسم / العيادة'],
		['کد نظام پزشکی', 'Medical Council ID', 'رقم النظام الطبي'],
		['برنامه حضور', 'Clinic Schedule', 'مواعيد الحضور'],
		['سابقه بالینی', 'Clinical Experience', 'الخبرة السريرية'],
		['زبان‌ها', 'Languages', 'اللغات'],
		['مشخصات و دسترسی بخش', 'Department Info & Access', 'معلومات القسم والوصول'],
		['رئیس / مسئول بخش', 'Department Head', 'رئيس القسم'],
		['موقعیت طبقه', 'Floor Location', 'موقع الطابق'],
		['ظرفیت', 'Capacity', 'السعة'],
		['ساعات فعالیت', 'Operating Hours', 'ساعات العمل'],
		['شماره تماس', 'Phone Number', 'رقم الاتصال'],
		['نوبت‌دهی و هماهنگی فوری', 'Booking & Direct Coordination', 'الحجز والتنسيق الفوري'],
		['برای ثبت نوبت کلینیک یا راهنمایی درباره خدمات این بخش با پذیرش بیمارستان امید در ارتباط باشید.', 'Contact Omid Hospital reception to schedule a clinic appointment or inquire about this department.', 'تواصل مع استقبال مستشفى أميد لحجز موعد أو الاستفسار عن خدمات هذا القسم.'],
		['ثبت نوبت آنلاین', 'Book Online Now', 'احجز موعدك الآن'],
		['دسترسی سریع پورتال', 'Quick Portal Links', 'روابط سريعة'],
		['فهرست ۱۹۷ پزشک', '197 Doctors Directory', 'دليل 197 طبيباً'],
		['راهنمای هوشمند علائم', 'Smart Symptom Guide', 'دليل الأعراض الذكي'],
		['ارتباط سریع با بیمارستان امید', 'Quick Contact — Omid Hospital', 'اتصال سريع بمستشفى أميد'],
		['صفحات و راهنماهای اصلی', 'Key Hospital Pages', 'الصفحات والأدلة الرئيسية'],
		['گالری تصاویر بیمارستان', 'Hospital Photo Gallery', 'معرض صور المستشفى'],
		['تماس با ما و نشانی', 'Contact & Address', 'اتصل بنا والعنوان'],
		['مسیریابی روی نقشه', 'Map & Directions', 'الخريطة والاتجاهات'],
		['مسیریابی با گوگل مپ', 'Open in Google Maps', 'افتح في خرائط جوجل'],
		['ادامه مطالعه', 'Continue Reading', 'تابع القراءة'],
		['سایر مطالب آموزشی بیمارستان امید', 'More Health Guides from Omid Hospital', 'مقالات تثقيفية أخرى من مستشفى أميد'],
		['صفحه مورد نظر یافت نشد یا نشانی آن تغییر کرده است', 'The requested page could not be found or its address has changed.', 'تعذر العثور على الصفحة المطلوبة أو تم تغيير رابطها.'],
		['مسیر درمانی خود را از اینجا ادامه دهید', 'Continue Your Care Journey From Here', 'واصل رحلتك العلاجية من هنا'],
		['جستجوی ۱۹۷ پزشک', 'Search 197 Doctors', 'ابحث بين 197 طبيباً'],
		['اورژانس ۲۴/۷', '24/7 Emergency', 'طوارئ 24/7'],

		// About Us Page (v8.2)
		['۱۲ گواهینامه و افتخار', '12 Certificates & Honors', '12 شهادة وتكريماً'],
		['سال افتتاح در غرب تهران', 'Established in West Tehran', 'سنة التأسيس في غرب طهران'],
		['تخت بستری و مراقبت ویژه فعال', 'Active Inpatient & ICU Beds', 'سرير تنويم وعناية مركزة فعال'],
		['پزشک متخصص و فوق‌تخصص', 'Specialist & Sub-Specialist Doctors', 'طبيب متخصص واستشاري'],
		['بخش بستری و کلینیک تخصصی', 'Inpatient Wards & Clinics', 'قسم تنويم وعيادة تخصصية'],
		['معرفی و پیشینه بیمارستان', 'Hospital Overview & History', 'نبذة وتاريخ المستشفى'],
		['درمان دقیق، تجربه‌ای آرام و انسانی در غرب تهران', 'Precision Care & a Calm Human Experience in West Tehran', 'علاج دقيق وتجربة هادئة وإنسانية في غرب طهران'],
		['تعهد به کیفیت و ایمنی', 'Commitment to Quality & Safety', 'الالتزام بالجودة والسلامة'],
		['ارکان راهبردی بیمارستان امید', 'Strategic Pillars of Omid Hospital', 'الركائز الاستراتيجية لمستشفى أميد'],
		['رسالت، چشم‌انداز و ارزش‌های محوری ما', 'Our Mission, Vision & Core Values', 'رسالتنا ورؤيتنا وقيمنا الجوهرية'],
		['رسالت ما (Mission)', 'Our Mission', 'رسالتنا'],
		['چشم‌انداز ما (Vision)', 'Our Vision', 'رؤيتنا'],
		['ارزش‌های بالینی (Core Values)', 'Core Clinical Values', 'القيم السريرية الجوهرية'],
		['پزشکان سهامدار و مدیریت علمی', 'Shareholder Physicians & Medical Leadership', 'الأطباء المساهمون والإدارة العلمية'],
		['دکتر فروغ صالحین', 'Dr. Forough Salehin', 'د. فروغ صالحين'],
		['مشاهده فهرست کامل پزشکان', 'View Full Doctors Directory', 'عرض الدليل الكامل للأطباء'],
		['آشنایی با ۲۵ بخش و کلینیک', 'Explore 25 Departments & Clinics', 'استكشف 25 قسماً وعيادة'],
		['زیرساخت‌های درمانی', 'Clinical Infrastructure', 'البنية التحتية العلاجية'],
		['توانمندی‌ها و بخش‌های کلیدی بیمارستان امید', 'Key Capabilities & Medical Units at Omid Hospital', 'القدرات والأقسام الرئيسية في مستشفى أميد'],
		['همه ۲۵ بخش درمانی', 'All 25 Medical Units', 'جميع الـ 25 قسماً طبياً'],
		['اسناد رسمی و افتخارات', 'Official Accreditations & Honors', 'الوثائق الرسمية والتكريمات'],
		['افتخارات، مجوزها و ۱۲ گواهینامه رسمی بیمارستان امید', 'Honors, Licenses & 12 Official Certificates', 'التكريمات والتراخيص و12 شهادة رسمية لمستشفى أميد'],
		['برای بزرگ‌نمایی و مطالعه دقیق هر گواهینامه، روی تصویر آن کلیک کنید', 'Click any certificate to inspect it in full-screen Lightbox.', 'انقر على أي شهادة لتكبيرها ومشاهدتها بدقة كاملة.'],
		['تور تصویری بیمارستان امید', 'Omid Hospital Visual Tour', 'جولة مصورة في مستشفى أميد'],
		['گالری فضاها، اتاق‌های رویال و بخش‌های درمانی', 'Spaces, Royal VIP Suites & Clinical Wards Gallery', 'معرض المرافق وأجنحة رويال والأقسام العلاجية'],
		['ساختمان و لابی', 'Building & Lobby', 'المبنى واللوبي'],
		['بخش‌های ویژه و کلینیک', 'ICU, NICU & Clinics', 'العناية المركزة والعيادات'],
		['اطلاعات تماس و نشانی دقیق', 'Direct Contact & Exact Address', 'معلومات الاتصال والعنوان الدقيق'],
		['دسترسی و ارتباط مستقیم با بیمارستان امید', 'Direct Access & Contacts — Omid Hospital', 'الوصول والاتصال المباشر بمستشفى أميد'],
		['مسیریابی هوشمند و راهنمای حضور', 'Smart Navigation & Arrival Guide', 'الملاحة الذكية ودليل الوصول'],
		['با یک کلیک تا ورودی بیمارستان امید', 'One Tap to Omid Hospital Entrance', 'بنقرة واحدة حتى بوابة مستشفى أميد'],
		['نقشه و مسیریاب سخنگوی فارسی', 'Persian voice-guided city navigation', 'خرائط وملاحة صوتية داخل المدن'],
		['ترافیک زنده و بهترین مسیر شهری', 'Live traffic & fastest urban route', 'حركة المرور المباشرة وأفضل مسار'],
		['مختصات دقیق جغرافیایی (Google Maps)', 'Exact GPS coordinates on Google Maps', 'إحداثيات دقيقة عبر خرائط جوجل'],
		['صفحه تماس با ما', 'Contact Us Page', 'صفحة اتصل بنا'],

		// Nocturne v9.0 Hero Slider & Moheb-Inspired Modules
		['هویت و نوبت‌دهی', 'Overview & Booking', 'الهوية والحجز'],
		['مراقبت ویژه ICU و NICU', 'ICU & NICU Care', 'العناية المركزة ICU وNICU'],
		['تصویربرداری و آزمایشگاه', 'Imaging & Lab', 'التصوير والمختبر'],
		['کلینیک‌ها و ۱۹۷ پزشک', 'Clinics & 197 Doctors', 'العيادات و197 طبيباً'],
		['اقامت درمانی در تراز هتلینگ پنج‌ستاره', 'Five-Star Clinical Hospitality', 'إقامة علاجية بمستوى ضيافة خمس نجوم'],
		['حفاظت هوشمند در حساس‌ترین لحظه‌ها', 'Smart Care in Critical Moments', 'رعاية ذكية في أدق اللحظات'],
		['دقت تشخیصی با دسترسی برخط نتایج', 'Diagnostic Precision with Online Access', 'دقة تشخيصية مع وصول فوري للنتائج'],
		['همکاری ۱۹۷ پزشک متخصص و فوق‌تخصص', '197 Board-Certified Specialists', 'بالتعاون مع 197 طبيباً متخصصاً واستشارياً'],
		['بخش‌های ویژه ICU و NICU', 'ICU & NICU Critical Care', 'أقسام العناية المركزة ICU وNICU'],
		['مرکز تصویربرداری و پاراکلینیک', 'Imaging & Paraclinic Center', 'مركز التصوير الطبي والباراكلينيك'],
		['کادر برجسته پزشکی امید', 'Omid Distinguished Medical Team', 'الكادر الطبي المتميز في مستشفى أميد'],
		['مشاهده بخش رویال', 'Explore Royal VIP', 'استكشف جناح رويال'],
		['هماهنگی پذیرش VIP', 'Coordinate VIP Stay', 'تنسيق قبول VIP'],
		['بخش‌های مراقبت ویژه', 'Intensive Care Units', 'أقسام العناية المركزة'],
		['راهنمای پذیرش تا ترخیص', 'Admission to Discharge Guide', 'دليل القبول حتى الخروج'],
		['دریافت جواب آنلاین', 'Get Online Results', 'احصل على النتائج أونلاين'],
		['خدمات پاراکلینیک', 'Paraclinic Services', 'الخدمات التشخيصية'],
		['اورژانس ۲۴ ساعته فعال', '24/7 Emergency Active', 'الطوارئ تعمل على مدار الساعة'],
		['راهنمای گام‌به‌گام مراجعین', 'Step-by-Step Patient Guide', 'دليل المراجعين خطوة بخطوة'],
		['مسیر شفاف از پذیرش تا ترخیص در بیمارستان امید', 'Clear Journey from Admission to Discharge', 'مسار واضح من القبول حتى الخروج في مستشفى أميد'],
		['راهنمای کامل مراجعین', 'Full Patient Guide', 'الدليل الكامل للمراجعين'],
		['دریافت نوبت یا دستور بستری', 'Booking or Admission Order', 'حجز موعد أو أمر تنويم'],
		['پذیرش و استعلام آنلاین بیمه', 'Reception & Insurance Check', 'القبول والاستعلام عن التأمين'],
		['بستری و مراقبت تیم تخصصی', 'Inpatient & Specialist Care', 'التنويم ورعاية الفريق المختص'],
		['آموزش حین ترخیص و دارو', 'Discharge Education & Pharmacy', 'التثقيف عند الخروج والصيدلية'],
		['دریافت مدارک و پیگیری آنلاین', 'Medical Records & Online Follow-up', 'استلام التقارير والمتابعة أونلاين'],
		['رفاه بیمار و همراه', 'Patient & Companion Comfort', 'راحة المريض والمرافق'],
		['امکانات رفاهی و پشتیبانی بیمارستان امید', 'Hospital Amenities & Support Services', 'المرافق الخدمية والرفاهية في مستشفى أميد'],
		['چرا بیمارستان تخصصی امید؟', 'Why Omid Specialized Hospital?', 'لماذا مستشفى أميد التخصصي؟'],
		['چهار رکن اعتماد بیماران به ما', 'Four Pillars of Patient Trust', 'أربع ركائز لثقة المرضى بنا'],
		['نظرسنجی رضایتمندی مراجعین', 'Patient Satisfaction Survey', 'استبيان رضا المراجعين'],
		['تجربه حضور شما در بیمارستان امید چگونه بود؟', 'How Was Your Experience at Omid Hospital?', 'كيف كانت تجربتكم في مستشفى أميد؟'],
		['سرعت پذیرش و برخورد پرسنل', 'Reception Speed & Staff Courtesy', 'سرعة القبول وتعامل الكادر'],
		['کیفیت ویزیت پزشک و پاسخگویی', 'Physician Consultation & Clarity', 'جودة المعاينة الطبية والاستجابة'],
		['مراقبت پرستاری و توجه به بیمار', 'Nursing Care & Patient Attention', 'الرعاية التمريضية والاهتمام بالمريض'],
		['پاکیزگی، آرامش و امکانات رفاهی', 'Cleanliness, Calm & Amenities', 'النظافة والهدوء والمرافق الخدمية'],
		['ثبت امتیاز در سامانه کیفیت بیمارستان', 'Submit Rating to Quality System', 'إرسال التقييم إلى نظام الجودة'],

		// Departments & Specialties (25 Departments + Canonical Specialties)
		['اورژانس شبانه‌روزی و تریاژ', '24/7 Emergency & Triage', 'الطوارئ على مدار الساعة والفرز الطبي'],
		['قلب و عروق، CCU و آنژیوگرافی', 'Cardiology, CCU & Angiography', 'القلب والأوعية وCCU والقسطرة'],
		['جراحی عمومی و لاپاراسکوپی پیشرفته', 'General Surgery & Advanced Laparoscopy', 'الجراحة العامة والمناظير المتقدمة'],
		['مغز، اعصاب و جراحی ستون فقرات', 'Neurology, Neurosurgery & Spine', 'المخ والأعصاب وجراحة العمود الفقري'],
		['مراقبت‌های ویژه بزرگسالان (ICU)', 'Adult Intensive Care Unit (ICU)', 'العناية المركزة للبالغين (ICU)'],
		['تصویربرداری پزشکی (MRI، CT و سونوگرافی)', 'Medical Imaging (MRI, CT & Ultrasound)', 'التصوير الطبي (الرنين والمقطعية والسونار)'],
		['بخش بیماران بین‌الملل (IPD)', 'International Patients Dept (IPD)', 'قسم المرضى الدوليين (IPD)'],
		['بخش فیزیوتراپی و توانبخشی', 'Physiotherapy & Rehabilitation', 'قسم العلاج الطبيعي وإعادة التأهيل'],
		['کلینیک فوق تخصصی بیمارستان امید', 'Omid Sub-Specialty Clinic', 'العيادة فوق التخصصية في مستشفى أميد'],
		['کلینیک تخصصی زنان و بلوک زایمان', 'OB/GYN Clinic & Maternity Suite', 'عيادة النسائية وجناح الولادة'],
		['کلینیک تخصصی زنان و زایمان', 'OB/GYN Specialized Clinic', 'العيادة التخصصية للنسائية والتوليد'],
		['کلینیک تخصصی قلب و عروق', 'Cardiology Specialized Clinic', 'العيادة التخصصية للقلب والأوعية'],
		['کلینیک تخصصی اطفال و نوزادان', 'Pediatrics & Neonatology Clinic', 'عيادة الأطفال وحديثي الولادة'],
		['کلینیک تخصصی اطفال', 'Pediatrics Specialized Clinic', 'العيادة التخصصية للأطفال'],
		['کلینیک تخصصی ارتوپدی و ستون فقرات', 'Orthopedics & Spine Clinic', 'عيادة العظام والعمود الفقري'],
		['کلینیک تخصصی ارتوپدی', 'Orthopedics Specialized Clinic', 'العيادة التخصصية للعظام'],
		['کلینیک تخصصی جراحی عمومی و پستان', 'General & Breast Surgery Clinic', 'عيادة الجراحة العامة وجراحة الثدي'],
		['کلینیک تخصصی داخلی، گوارش و غدد', 'Internal Medicine, GI & Endocrinology', 'عيادة الباطنية والهضمية والغدد'],
		['کلینیک تخصصی چشم‌پزشکی و ENT', 'Ophthalmology & ENT Clinic', 'عيادة العيون والأنف والأذن والحنجرة'],
		['کلینیک تخصصی ارولوژی و کلیه', 'Urology & Nephrology Clinic', 'عيادة المسالك البولية والكلى'],
		['کلینیک تخصصی مغز و اعصاب (نورولوژی)', 'Neurology Specialized Clinic', 'عيادة المخ والأعصاب'],
		['فیزیوتراپی، شنوایی‌سنجی و تصویربرداری', 'Physiotherapy, Audiometry & Imaging', 'العلاج الطبيعي والسمعيات والتصوير'],
		['کلینیک تخصصی آنکولوژی', 'Oncology Specialized Clinic', 'العيادة التخصصية للأورام'],
		['کلینیک تخصصی اورولوژی', 'Urology Specialized Clinic', 'العيادة التخصصية للمسالك البولية'],
		['کلینیک تخصصی چشم‌پزشکی', 'Ophthalmology Specialized Clinic', 'العيادة التخصصية للعيون'],
		['کلینیک تخصصی داخلی', 'Internal Medicine Clinic', 'العيادة التخصصية للباطنية'],
		['کلینیک تخصصی روان‌پزشکی و روان‌شناسی', 'Psychiatry & Psychology Clinic', 'عيادة الطب النفسي وعلم النفس'],
		['کلینیک تخصصی ریه', 'Pulmonology Specialized Clinic', 'العيادة التخصصية لأمراض الرئة'],
		['کلینیک تخصصی غدد', 'Endocrinology Specialized Clinic', 'العيادة التخصصية للغدد الصماء'],
		['کلینیک تخصصی و فوق تخصصی ENT', 'ENT Specialized & Sub-Specialty Clinic', 'عيادة الأنف والأذن والحنجرة (ENT)'],
		['کلینیک تخصصی تغذیه', 'Clinical Nutrition Clinic', 'العيادة التخصصية للتغذية'],
		['کلینیک تخصصی شنوایی‌سنجی', 'Audiometry Specialized Clinic', 'العيادة التخصصية للسمعيات'],

		// Specialty Chips
		['زنان و زایمان', 'OB/GYN', 'النسائية والتوليد'],
		['بیهوشی و مراقبت‌های ویژه', 'Anesthesiology & Critical Care', 'التخدير والعناية المركزة'],
		['بیهوشی', 'Anesthesiology', 'التخدير'],
		['قلب و عروق', 'Cardiology', 'القلب والأوعية'],
		['جراحی عمومی', 'General Surgery', 'الجراحة العامة'],
		['ارتوپدی', 'Orthopedics', 'جراحة العظام'],
		['اطفال و NICU', 'Pediatrics & NICU', 'الأطفال وNICU'],
		['اطفال', 'Pediatrics', 'طب الأطفال'],
		['مغز و اعصاب', 'Neurology & Spine', 'المخ والأعصاب'],
		['جراحی پستان', 'Breast Surgery', 'جراحة الثدي'],
		['جراحی قفسه سینه', 'Thoracic Surgery', 'جراحة الصدر'],
		['گوش، حلق و بینی (ENT)', 'ENT (Ear, Nose & Throat)', 'الأنف والأذن والحنجرة (ENT)'],
		['ارولوژی و کلیه', 'Urology & Nephrology', 'المسالك البولية والكلى'],
		['چشم‌پزشکی', 'Ophthalmology', 'طب العيون'],
		['غدد و متابولیسم', 'Endocrinology', 'الغدد الصماء والتمثيل'],
		['ریه و تنفس', 'Pulmonology', 'أمراض الرئة والتنفس'],
		['داخلی و گوارش', 'Internal Medicine & GI', 'الباطنية والجهاز الهضمي'],
		['رادیولوژی و تصویربرداری', 'Radiology & Imaging', 'الأشعة والتصوير الطبي'],
		['فیزیوتراپی و توانبخشی', 'Physiotherapy & Rehab', 'العلاج الطبيعي والتأهيل'],
		['پاتولوژی و آزمایشگاه', 'Pathology & Lab', 'الباثولوجيا والمختبر'],
		['عفونی', 'Infectious Diseases', 'الأمراض المعدية'],
		['طب اورژانس', 'Emergency Medicine', 'طب الطوارئ'],
		['داروخانه و داروسازی', 'Pharmacy', 'الصيدلة'],
		['روان‌پزشکی و روان‌شناسی', 'Psychiatry & Psychology', 'الطب النفسي'],
		['تغذیه', 'Nutrition', 'التغذية العلاجية'],
		['شنوایی‌سنجی', 'Audiometry', 'السمعيات'],
		['آنکولوژی', 'Oncology', 'الأورام'],
		['ژنتیک', 'Genetics', 'الوراثة الطبية'],
		['دندانپزشکی', 'Dentistry', 'طب الأسنان'],
		['پزشک عمومی', 'General Practitioner', 'طبيب عام'],
		['پزشک متخصص', 'Specialist Physician', 'طبيب متخصص'],

		// Insurances
		['تامین اجتماعی', 'Social Security', 'التأمين الاجتماعي'],
		['بیمه سلامت', 'Iran Health Insurance', 'تأمين سلامت'],
		['بیمه سلامت ایرانیان', 'Iran Health Insurance', 'تأمين سلامت الإيراني'],
		['نیروهای مسلح', 'Armed Forces Insurance', 'تأمين القوات المسلحة'],
		['بیمه ایران', 'Iran Insurance', 'تأمين إيران'],
		['بیمه آسیا', 'Asia Insurance', 'تأمين آسيا'],
		['بیمه دانا', 'Dana Insurance', 'تأمين دانا'],
		['بیمه البرز', 'Alborz Insurance', 'تأمين البرز'],
		['بیمه سامان', 'Saman Insurance', 'تأمين سامان'],
		['بیمه دی', 'Day Insurance', 'تأمين دي'],
		['بیمه معلم', 'Moallem Insurance', 'تأمين معلم'],
		['بیمه رازی', 'Razi Insurance', 'تأمين رازي'],
		['بیمه سینا', 'Sina Insurance', 'تأمين سينا'],
		['بیمه پاسارگاد', 'Pasargad Insurance', 'تأمين باسارغاد'],
		['بیمه کوثر', 'Kosar Insurance', 'تأمين كوثر'],
		['بانک‌ها و شرکت نفت', 'Banks & Oil Company', 'البنوك وشركة النفط'],

		// Services & Pages Titles
		['جواب‌دهی آنلاین آزمایشگاه و نمونه‌گیری در منزل', 'Online Lab Results & Home Sampling', 'نتائج المختبر أونلاين وسحب العينات بالمنزل'],
		['تصویربرداری MRI، سی‌تی‌اسکن و PACS آنلاین', 'MRI, CT Scan & Online PACS', 'الرنين المغناطيسي والأشعة المقطعية وPACS'],
		['آندوسکوپی و کولونوسکوپی بدون درد', 'Painless Endoscopy & Colonoscopy', 'تنظير المعدة والقولون بدون ألم'],
		['چکاپ کامل سلامت و طب پیشگیری', 'Executive Full Health Checkup', 'الفحص الشامل والطب الوقائي'],
		['درباره بیمارستان تخصصی و فوق تخصصی امید', 'About Omid Specialized Hospital', 'عن مستشفى أميد التخصصي'],
		['تماس با بیمارستان امید و راهنمای دسترسی', 'Contact Omid Hospital & Directions', 'اتصل بمستشفى أميد ودليل الوصول'],
		['منشور حقوق بیمار و گیرنده خدمت', 'Patient Rights Charter', 'ميثاق حقوق المريض ومتلقي الخدمة'],
		['راهنمای مراجعین و طبقات بیمارستان امید', 'Patient & Floor Guide — Omid Hospital', 'دليل المراجعين والطوابق — مستشفى أميد'],
		['معرفی داروخانه بیمارستان امید', 'Omid Hospital Pharmacy Guide', 'دليل صيدلية مستشفى أميد'],
		['معرفی بخش مراقبت‌های ویژه (ICU) بیمارستان امید', 'Omid Hospital ICU Overview', 'نبذة عن وحدة العناية المركزة (ICU)'],
		['معرفی بخش اورژانس و بخش‌های تخصصی بیمارستان امید', 'Omid Emergency & Specialized Departments', 'قسم الطوارئ والأقسام التخصصية في مستشفى أميد'],
		['دندان‌درد چه زمانی خطرناک است؟', 'When Is a Toothache Dangerous?', 'متى يكون ألم الأسنان خطيراً؟'],
		['آشنایی با بخش‌های تخصصی بیمارستان امید', 'Guide to Omid Hospital Specialized Departments', 'التعرف على الأقسام التخصصية في مستشفى أميد'],
		['جواب‌دهی آنلاین', 'Online Reporting', 'نتائج أونلاين'],

		// v10.3 / v10.4 / v10.5 UI, Forms, Filters, Voice, Tariffs, Newsletter, Lab/PACS, Contact & Empty States
		['جستجو در سایت...', 'Search site...', 'ابحث في الموقع...'],
		['جستجو در سایت', 'Site Search', 'البحث في الموقع'],
		['پزشکی با این نام یا تخصص یافت نشد', 'No physician matched your search', 'لم يتم العثور على طبيب بهذا الاسم أو التخصص'],
		['عبارت جستجو را کوتاه‌تر وارد کنید یا فیلترها را پاک کنید تا همه پزشکان بیمارستان امید نمایش داده شوند.', 'Try a shorter search term or reset filters to view all Omid Hospital physicians.', 'أدخل عبارة بحث أقصر أو امسح الفلاتر لعرض جميع أطباء مستشفى أميد.'],
		['نمایش همه پزشکان', 'Show All Physicians', 'عرض جميع الأطباء'],
		['پاک کردن فیلترها', 'Clear Filters', 'مسح الفلاتر'],
		['جستجوی پیشرفته در صفحه پزشکان', 'Advanced Search on Doctors Page', 'البحث المتقدم في صفحة الأطباء'],
		['کد ملی *', 'National ID *', 'الرقم الوطني *'],
		['تاریخ پیشنهادی مراجعه *', 'Preferred Visit Date *', 'التاريخ المقترح للمراجعة *'],
		['انتخاب بیمه درمانی (اختیاری)...', 'Select Health Insurance (Optional)...', 'اختر التأمين الصحي (اختياري)...'],
		['آزاد (بدون بیمه)', 'Self-Pay (No Insurance)', 'دفع خاص (بدون تأمين)'],
		['سایر بیمه‌های تکمیلی', 'Other Supplementary Insurances', 'تأمينات تكميلية أخرى'],
		['صدای بیمار و ارتباط مستقیم با CRM', 'Patient Voice & Direct CRM Integration', 'صوت المريض والربط المباشر مع CRM'],
		['پیشنهادها، انتقادها و رسیدگی به شکایات', 'Suggestions, Feedback & Complaint Handling', 'المقترحات والملاحظات ومعالجة الشكاوى'],
		['پیام شما در واحد رسیدگی به شکایات ثبت، با سامانه CRM بیمارستان همگام‌سازی و با کد رهگیری اختصاصی پیگیری می‌شود.', 'Your message is registered in Patient Relations, synced with the hospital CRM, and tracked with a dedicated code.', 'يتم تسجيل رسالتك في وحدة معالجة الشكاوى ومزامنتها مع نظام CRM ومتابعتها برمز تتبع مخصص.'],
		['ثبت پیام / شکایت جدید', 'Submit New Message / Complaint', 'تسجيل رسالة / شكوى جديدة'],
		['پیگیری با کد رهگیری', 'Track by Code', 'المتابعة برمز التتبع'],
		['کد ملی (اختیاری — برای اتصال پرونده CRM)', 'National ID (Optional — for CRM linkage)', 'الرقم الوطني (اختياري — لربط ملف CRM)'],
		['ثبت پیام و دریافت کد رهگیری', 'Submit Message & Get Tracking Code', 'إرسال الرسالة والحصول على رمز التتبع'],
		['برای حفظ محرمانگی، کد رهگیری (مانند MSG-...) و شماره تماس ثبت‌شده را وارد کنید.', 'For privacy, enter your tracking code (e.g. MSG-...) and registered phone number.', 'حفاظاً على الخصوصية، أدخل رمز التتبع (مثل MSG-...) ورقم الهاتف المسجل.'],
		['کد رهگیری پیام *', 'Message Tracking Code *', 'رمز تتبع الرسالة *'],
		['شماره تماس ثبت‌شده *', 'Registered Phone Number *', 'رقم الهاتف المسجل *'],
		['استعلام وضعیت شکایت / پیام', 'Check Complaint / Message Status', 'الاستعلام عن حالة الشكوى / الرسالة'],
		['نقشه راه فاز دوم تحول دیجیتال بیمارستان امید', 'Omid Hospital Digital Transformation — Phase 2 Roadmap', 'خارطة طريق المرحلة الثانية للتحول الرقمي في مستشفى أميد'],
		['در حال آماده‌سازی فاز ۲', 'Phase 2 In Preparation', 'قيد التحضير للمرحلة الثانية'],
		['پورتال اختصاصی پزشکان (Doctor Portal)', 'Dedicated Doctor Portal', 'بوابة الأطباء المخصصة (Doctor Portal)'],
		['دسترسی امن پزشکان معالج با احراز هویت دو‌مرحله‌ای به لیست بیماران بستری، نتایج آنلاین آزمایشگاه (LIS)، تصاویر PACS و مدیریت برنامه حضور کلینیک.', 'Secure 2FA access for attending physicians to inpatient lists, online LIS lab results, PACS imaging, and clinic schedules.', 'وصول آمن للأطباء عبر المصادقة الثنائية لقائمة المرضى المنومين ونتائج المختبر وصور PACS وجدول العيادة.'],
		['سامانه رزرو آنلاین اتاق عمل (OR Booking)', 'Online Operating Room Booking (OR Booking)', 'نظام حجز غرف العمليات أونلاين (OR Booking)'],
		['ثبت و زمان‌بندی الکترونیک درخواست اتاق عمل توسط جراح، بررسی تداخل تجهیزات و بیهوشی، تایید سوپروایزر اتاق عمل و اتصال مستقیم به HIS بیمارستان.', 'Electronic OR scheduling by surgeons with equipment/anesthesia conflict checks, OR supervisor approval, and direct HIS integration.', 'جدولة إلكترونية لغرف العمليات من قبل الجراحين مع فحص تعارض الأجهزة والتخدير واعتماد المشرف والربط مع HIS.'],
		['فرم تماس مستقیم با بیمارستان امید', 'Direct Contact Form — Omid Hospital', 'نموذج الاتصال المباشر بمستشفى أميد'],
		['ارسال پیام و دریافت کد رهگیری', 'Send Message & Get Tracking Code', 'إرسال الرسالة والحصول على رمز التتبع'],
		['عضویت در خبرنامه سلامت امید', 'Subscribe to Omid Health Newsletter', 'الاشتراك في نشرة أميد الصحية'],
		['عضویت', 'Subscribe', 'اشتراك'],
		['ایمیل خود را وارد کنید...', 'Enter your email...', 'أدخل بريدك الإلكتروني...'],
		['دسترسی امن به جواب آزمایش (LIS) و تصاویر PACS', 'Secure Access to Lab Results (LIS) & PACS Imaging', 'الوصول الآمن لنتائج المختبر (LIS) وصور PACS'],
		['احراز هویت امن و دریافت لینک نتایج', 'Verify Identity & Access Results', 'التحقق الآمن والوصول للنتائج'],
		['نوع سامانه', 'Portal Type', 'نوع النظام'],
		['جواب آزمایشگاه (LIS)', 'Laboratory Results (LIS)', 'نتائج المختبر (LIS)'],
		['تصویربرداری پزشکی (PACS)', 'Medical Imaging (PACS)', 'التصوير الطبي (PACS)'],
		['کد پذیرش / قبض *', 'Admission / Receipt Code *', 'رمز القبول / الإيصال *'],
		['شماره موبایل ثبت‌شده', 'Registered Mobile Number', 'رقم الجوال المسجل'],
		['همه بیمه‌ها', 'All Insurances', 'جميع التأمينات'],
		['همه روزها', 'All Days', 'جميع الأيام'],
		['همه شیفت‌ها', 'All Shifts', 'جميع الفترات'],
		['همه پزشکان (آقا و خانم)', 'All Physicians (Male & Female)', 'جميع الأطباء (ذكور وإناث)'],
		['پزشک آقا', 'Male Physician', 'طبيب'],
		['پزشک خانم', 'Female Physician', 'طبيبة'],
		['شیفت صبح', 'Morning Shift', 'الفترة الصباحية'],
		['شیفت عصر', 'Evening Shift', 'الفترة المسائية'],
		['تعرفه‌ها و برآورد هزینه', 'Tariffs & Cost Estimator', 'التعرفات وتقدير التكلفة'],
		['تعرفه شفاف خدمات و پوشش بیمه‌ها', 'Transparent Service Tariffs & Insurance Coverage', 'تعرفات شفافة للخدمات وتغطية التأمين'],
		['تعرفه آزاد', 'Self-Pay Tariff', 'التعرفة الخاصة'],
		['تنظیمات دسترس‌پذیری', 'Accessibility Settings', 'إعدادات إمكانية الوصول'],
		['اندازه متن', 'Text Size', 'حجم الخط'],
		['کنتراست بالا', 'High Contrast', 'تباين عالٍ'],
		['کاهش حرکت', 'Reduce Motion', 'تقليل الحركة'],
		['روشن', 'On', 'مفعّل'],
		['خاموش', 'Off', 'متوقف'],
		['بازنشانی', 'Reset', 'إعادة ضبط'],
		['تومان', 'Toman', 'تومان'],
		['نظرسنجی رضایتمندی بیماران', 'Patient Satisfaction Survey', 'استبيان رضا المرضى'],
		['ثبت امتیاز و نظر بیمار', 'Submit Rating & Feedback', 'إرسال التقييم والملاحظة'],
		['نحوه برخورد و سرعت پذیرش', 'Reception Courtesy & Speed', 'تعامل وسرعة الاستقبال'],
		['توضیح و معاینه پزشک معالج', 'Physician Examination & Clarity', 'فحص وشرح الطبيب المعالج'],
		['رسیدگی تیم پرستاری', 'Nursing Team Care', 'رعاية طاقم التمريض'],
		['امکانات رفاهی و بهداشت محیط', 'Facilities & Hygiene', 'المرافق والنظافة'],
		['اخبار بیمارستان و مطالب آموزشی بیماران', 'Hospital News & Patient Education', 'أخبار المستشفى والتثقيف الصحي للمرضى'],
		['روابط عمومی و آموزش سلامت', 'Public Relations & Health Education', 'العلاقات العامة والتثقيف الصحي'],
		['آرشیو مقالات سلامت', 'Health Articles Archive', 'أرشيف المقالات الصحية'],
		['مطالعه کامل', 'Read Full Article', 'قراءة المقال كاملاً'],
		['آموزش به بیمار', 'Patient Education', 'تثقيف المريض']
	];

	const EXACT_MAP = Object.create(null);
	RAW_DICT.forEach(function (row) {
		EXACT_MAP[normalizeKey(row[0])] = { en: row[1], ar: row[2] };
	});

	// Longest-first phrase replacements for mixed/dynamic prose
	const PHRASE_REPLACEMENTS = [
		['تهران، جنت‌آباد مرکزی، خیابان شاهین شمالی، خیابان کبیری طامه، خیابان بهار', 'Tehran, Central Jannat Abad, North Shahin St, Bahar St', 'طهران، جنت آباد المركزي، شارع شاهين الشمالي، شارع بهار'],
		['تهران، جنت‌آباد مرکزی، خیابان بهار', 'Tehran, Central Jannat Abad, Bahar St', 'طهران، جنت آباد المركزي، شارع بهار'],
		['مراقبت تخصصی در غرب تهران — درمان دقیق، تجربه‌ای آرام و انسانی', 'Specialized care in West Tehran — precision treatment with a calm, human touch', 'رعاية تخصصية في غرب طهران — علاج دقيق وتجربة هادئة وإنسانية'],
		['بیمارستان تخصصی و فوق‌تخصصی امید', 'Omid Specialized & Sub-Specialized Hospital', 'مستشفى أميد التخصصي وفوق التخصصي'],
		['بیمارستان تخصصی و فوق تخصصی امید', 'Omid Specialized & Sub-Specialized Hospital', 'مستشفى أميد التخصصي وفوق التخصصي'],
		['بیمارستان امید', 'Omid Hospital', 'مستشفى أميد'],
		['تمامی حقوق محفوظ است.', 'All rights reserved.', 'جميع الحقوق محفوظة.'],
		['طبقه همکف (کلینیک جنرال)', 'Ground Floor (General Clinic)', 'الطابق الأرضي (العيادة العامة)'],
		['طبقه همکف - کلینیک جنرال', 'Ground Floor - General Clinic', 'الطابق الأرضي - العيادة العامة'],
		['طبقه همکف - پاراکلینیک', 'Ground Floor - Paraclinic', 'الطابق الأرضي - الباراكلينيك'],
		['طبقه همکف پاراکلینیک', 'Ground Floor Paraclinic', 'الطابق الأرضي الباراكلينيك'],
		['طبقه اول کلینیک', '1st Floor Clinic', 'الطابق الأول العيادات'],
		['طبقه اول - کلینیک تخصصی', '1st Floor - Specialized Clinic', 'الطابق الأول - العيادة التخصصية'],
		['طبقه کلینیک تخصصی', 'Specialized Clinic Floor', 'طابق العيادات التخصصية'],
		['طبقه چهارم بیمارستان امید', '4th Floor, Omid Hospital', 'الطابق الرابع، مستشفى أميد'],
		['صبح و عصر', 'Morning & Evening', 'صباحاً ومساءً'],
		['شنبه تا پنج‌شنبه', 'Sat – Thu', 'السبت – الخميس'],
		['شنبه تا چهارشنبه', 'Sat – Wed', 'السبت – الأربعاء'],
		['دوشنبه، چهارشنبه', 'Mon, Wed', 'الإثنين، الأربعاء'],
		['یکشنبه، سه‌شنبه', 'Sun, Tue', 'الأحد، الثلاثاء'],
		['درجه یک ملی', 'Grade-1 National', 'الدرجة الأولى الوطنية'],
		['درجه یک عالی', 'Grade-1 Excellent', 'الدرجة الأولى الممتازة'],
		['گواهی اعتباربخشی', 'Accreditation Certificate', 'شهادة الاعتماد'],
		['نظام پزشکی:', 'Medical ID:', 'الرقم الطبي:'],
		['کد پستی:', 'Postal Code:', 'الرمز البريدي:'],
		['نشانی:', 'Address:', 'العنوان:'],
		['اورژانس ۲۴/۷:', '24/7 Emergency:', 'طوارئ 24/7:'],
		['پذیرش:', 'Reception:', 'الاستقبال:'],
		['کلینیک:', 'Clinic:', 'العيادة:'],
		['خط ویژه IPD:', 'IPD Direct Line:', 'الخط المباشر لـ IPD:'],
		['بخش:', 'Dept:', 'القسم:'],
		['تخصص پیشنهادی:', 'Recommended Specialty:', 'التخصص المقترح:'],
		['مرحوم آقای دکتر ', 'Late Dr. ', 'المرحوم د. '],
		['آقای دکتر ', 'Dr. ', 'د. '],
		['خانم دکتر ', 'Dr. ', 'د. '],
		['سرکار خانم ', 'Ms. ', 'الأستاذة '],
		['جناب آقای ', 'Mr. ', 'الأستاذ '],
		['دکتر ', 'Dr. ', 'د. '],
		['پزشک ثبت‌شده', 'Registered Physicians', 'طبيباً مسجلاً'],
		['گروه تخصصی فعال', 'Active Specialties', 'تخصصاً فعالاً'],
		['مورد فعال', 'Active Items', 'عنصر فعال'],
		['تکمیل‌شده', 'Completed', 'مكتمل'],
		['در حال پایش', 'Monitoring', 'قيد المتابعة'],
		['نیازمند توجه', 'Needs Attention', 'يتطلب متابعة']
	];

	function translateString(raw, lang) {
		if (!raw || lang === 'fa') return raw;
		const leadSpace = (raw.match(/^\s*/) || [''])[0];
		const trailSpace = (raw.match(/\s*$/) || [''])[0];
		const core = raw.trim();
		if (!core) return raw;

		const norm = normalizeKey(core);

		// 1. Exact dictionary match
		if (EXACT_MAP[norm] && EXACT_MAP[norm][lang]) {
			return leadSpace + EXACT_MAP[norm][lang] + trailSpace;
		}

		// 2. Dynamic pattern translations
		const enCore = faDigitsToEn(norm);

		// "نمایش X از Y پزشک بیمارستان امید"
		let m = enCore.match(/^نمایش\s+(\d+)\s+از\s+(\d+)\s+پزشک/);
		if (m) {
			const out = lang === 'en'
				? 'Showing ' + m[1] + ' of ' + m[2] + ' Omid Hospital physicians'
				: 'عرض ' + m[1] + ' من أصل ' + m[2] + ' طبيباً في مستشفى أميد';
			return leadSpace + out + trailSpace;
		}

		// "جستجو میان 197 پزشک"
		m = enCore.match(/^جستجو میان\s+(\d+)\s+پزشک$/);
		if (m) {
			return leadSpace + (lang === 'en' ? 'Search ' + m[1] + ' Doctors' : 'ابحث بين ' + m[1] + ' طبيباً') + trailSpace;
		}

		// "همه تخصص‌ها (197)" / "همه پزشکان (197)"
		m = enCore.match(/^(همه تخصص‌ها|همه پزشکان)\s*\((\d+)\)$/);
		if (m) {
			const label = m[1] === 'همه پزشکان'
				? (lang === 'en' ? 'All Doctors' : 'جميع الأطباء')
				: (lang === 'en' ? 'All Specialties' : 'جميع التخصصات');
			return leadSpace + label + ' (' + m[2] + ')' + trailSpace;
		}

		// "تخصص (count)" e.g. "قلب و عروق (15)"
		m = enCore.match(/^(.+?)\s*\((\d+)\)$/);
		if (m) {
			const innerKey = normalizeKey(m[1]);
			if (EXACT_MAP[innerKey] && EXACT_MAP[innerKey][lang]) {
				return leadSpace + EXACT_MAP[innerKey][lang] + ' (' + m[2] + ')' + trailSpace;
			}
		}

		// "مشاهده پزشکان X" / "همه پزشکان X" / "مشاهده همه X"
		m = norm.match(/^(مشاهده پزشکان|همه پزشکان|مشاهده همه)\s+(.+)$/);
		if (m) {
			const restKey = normalizeKey(m[2]);
			const restTr = (EXACT_MAP[restKey] && EXACT_MAP[restKey][lang]) ? EXACT_MAP[restKey][lang] : translatePhrases(m[2], lang);
			if (m[1] === 'مشاهده همه') {
				return leadSpace + (lang === 'en' ? 'View All ' + restTr : 'عرض جميع ' + restTr) + trailSpace;
			}
			return leadSpace + (lang === 'en' ? 'View ' + restTr + ' Doctors' : 'عرض أطباء ' + restTr) + trailSpace;
		}

		// "تعداد تخصص‌های فعال: X"
		m = enCore.match(/^تعداد تخصص‌های فعال:\s*(\d*)$/);
		if (m) {
			return leadSpace + (lang === 'en' ? 'Active Specialties: ' + m[1] : 'التخصصات الفعالة: ' + m[1]) + trailSpace;
		}

		// "تاریخ انتشار: ..."
		m = enCore.match(/^تاریخ انتشار:\s*(.+)$/);
		if (m) {
			return leadSpace + (lang === 'en' ? 'Published: ' + m[1] : 'تاريخ النشر: ' + m[1]) + trailSpace;
		}

		// 3. Phrase / prefix replacements
		const replaced = translatePhrases(core, lang);
		return leadSpace + replaced + trailSpace;
	}

	function translatePhrases(text, lang) {
		let out = text;
		for (let i = 0; i < PHRASE_REPLACEMENTS.length; i++) {
			const row = PHRASE_REPLACEMENTS[i];
			if (out.indexOf(row[0]) !== -1) {
				out = out.split(row[0]).join(lang === 'en' ? row[1] : row[2]);
			}
		}
		if (lang === 'en') {
			out = faDigitsToEn(out);
		}
		return out;
	}

	function isSkippedNode(node) {
		const el = node.nodeType === 1 ? node : node.parentElement;
		if (!el) return true;
		const tag = el.tagName;
		if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'CODE' || tag === 'PRE' || tag === 'SVG' || tag === 'TEXTAREA') {
			return true;
		}
		if (el.closest && el.closest('.omid-lang-switcher')) {
			return true;
		}
		return false;
	}

	function applyToContainer(root, lang) {
		if (!root) return;

		// Walk text nodes
		const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
		let node;
		while ((node = walker.nextNode())) {
			if (isSkippedNode(node)) continue;
			const cur = node.nodeValue;
			if (!cur || !cur.trim()) continue;

			if (!textNodeOriginals.has(node)) {
				textNodeOriginals.set(node, cur);
			}
			const orig = textNodeOriginals.get(node);
			node.nodeValue = (lang === 'fa') ? orig : translateString(orig, lang);
		}

		// Translate key element attributes (placeholder, data-tooltip, title)
		const attrList = ['placeholder', 'data-tooltip'];
		root.querySelectorAll('input[placeholder], textarea[placeholder], [data-tooltip]').forEach(function (el) {
			if (isSkippedNode(el)) return;
			attrList.forEach(function (attr) {
				if (!el.hasAttribute(attr)) return;
				const storeAttr = 'data-omid-orig-' + attr;
				if (!el.hasAttribute(storeAttr)) {
					el.setAttribute(storeAttr, el.getAttribute(attr) || '');
				}
				const origVal = el.getAttribute(storeAttr) || '';
				el.setAttribute(attr, lang === 'fa' ? origVal : translateString(origVal, lang));
			});
		});

		// Translate <option> text inside selects cleanly
		root.querySelectorAll('select option').forEach(function (opt) {
			if (isSkippedNode(opt)) return;
			if (!opt.hasAttribute('data-omid-orig-text')) {
				opt.setAttribute('data-omid-orig-text', opt.textContent || '');
			}
			const origTxt = opt.getAttribute('data-omid-orig-text') || '';
			opt.textContent = lang === 'fa' ? origTxt : translateString(origTxt, lang);
		});
	}

	let currentLang = 'fa';

	function detectInitialLang() {
		try {
			const params = new URLSearchParams(window.location.search);
			const qLang = (params.get('lang') || '').toLowerCase();
			if (SUPPORTED.indexOf(qLang) !== -1) {
				localStorage.setItem(STORAGE_KEY, qLang);
				return qLang;
			}
			const saved = (localStorage.getItem(STORAGE_KEY) || '').toLowerCase();
			if (SUPPORTED.indexOf(saved) !== -1) {
				return saved;
			}
		} catch (_) {}
		return 'fa';
	}

	function setLanguage(lang, updateUrl) {
		const target = SUPPORTED.indexOf(lang) !== -1 ? lang : 'fa';
		currentLang = target;

		const html = document.documentElement;
		if (target === 'en') {
			html.setAttribute('lang', 'en');
			html.setAttribute('dir', 'ltr');
		} else if (target === 'ar') {
			html.setAttribute('lang', 'ar');
			html.setAttribute('dir', 'rtl');
		} else {
			html.setAttribute('lang', 'fa-IR');
			html.setAttribute('dir', 'rtl');
		}

		try {
			localStorage.setItem(STORAGE_KEY, target);
		} catch (_) {}

		if (updateUrl && window.history && window.history.replaceState) {
			try {
				const url = new URL(window.location.href);
				if (target === 'fa') {
					url.searchParams.delete('lang');
				} else {
					url.searchParams.set('lang', target);
				}
				window.history.replaceState({}, '', url.toString());
			} catch (_) {}
		}

		// Update active state on all language switcher buttons
		document.querySelectorAll('[data-site-lang]').forEach(function (btn) {
			const isActive = btn.getAttribute('data-site-lang') === target;
			btn.classList.toggle('active', isActive);
			btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
		});

		// Translate document title & full DOM
		document.title = (target === 'fa') ? originalDocTitle : translateString(originalDocTitle, target);
		applyToContainer(document.body, target);

		// Notify other interactive modules (e.g. Symptom Pathway, Doctor Filters)
		window.dispatchEvent(new CustomEvent('omid:langchange', { detail: { lang: target } }));
	}

	// Bind all [data-site-lang] buttons
	document.addEventListener('click', function (e) {
		const btn = e.target && e.target.closest ? e.target.closest('[data-site-lang]') : null;
		if (!btn) return;
		e.preventDefault();
		const nextLang = btn.getAttribute('data-site-lang') || 'fa';
		setLanguage(nextLang, true);
	});

	// Expose clean global API for dynamic components
	window.OMID_I18N = {
		getLang: function () { return currentLang; },
		setLang: function (lang) { setLanguage(lang, true); },
		translateString: function (str) { return translateString(str, currentLang); },
		translateContainer: function (el) {
			if (currentLang !== 'fa' && el) {
				applyToContainer(el, currentLang);
			}
		}
	};

	// Initialize on load (runs after deferred scripts so dynamic pathway is already mounted)
	const initLang = detectInitialLang();
	if (initLang !== 'fa') {
		setLanguage(initLang, false);
	} else {
		document.querySelectorAll('[data-site-lang]').forEach(function (btn) {
			const isActive = btn.getAttribute('data-site-lang') === 'fa';
			btn.classList.toggle('active', isActive);
			btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
		});
	}
})();
