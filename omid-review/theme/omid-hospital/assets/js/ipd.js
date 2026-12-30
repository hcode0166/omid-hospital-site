(function () {
	'use strict';

	const I18N = {
		en: {
			dir: 'ltr',
			pageTitle: 'International Patients Department (IPD) — Omid Hospital',
			brandTitle: 'Omid Specialized Hospital',
			brandSub: 'International Patients Department (IPD)',
			backMain: 'Main Persian Site',
			emergencyLbl: '24/7 Emergency',
			ipdHotlineLbl: 'IPD Direct Desk',
			navJourney: 'Patient Journey',
			navCenters: 'Centers of Excellence',
			navDoctors: 'Medical Team',
			navQuality: 'Accreditation',
			navFaq: 'FAQ',
			navCta: 'Free Cost Estimate',

			heroBadge: 'Licensed International Patients Department (IPD) • Grade 1 Excellence',
			heroTitle: 'World-Class Medical Care & Safe Treatment in Iran',
			heroLead: 'From online medical record review and visa invitation to VIP airport transfer, dedicated English & Arabic interpreters, and post-discharge follow-up — Omid Hospital guides your entire healing journey.',
			heroBtnPrimary: 'Request Free Cost Estimate',
			heroBtnSecondary: 'Explore Specialties',
			trust1: '✓ Dedicated EN / AR Interpreters',
			trust2: '✓ Medical Visa & Airport Transfer',
			trust3: '✓ Transparent Cost Estimation',
			trust4: '✓ JCI-Aligned Patient Safety',

			deskTitle: '24/7 International Patient Desk',
			deskBadge: 'Fast Response < 24h',
			deskRow1Title: 'Direct Multilingual Coordinator',
			deskRow1Sub: 'English, Arabic & Persian medical concierge',
			deskRow2Title: 'Complete Travel & Visa Support',
			deskRow2Sub: 'Invitation letter, airport pickup & hotel booking',
			deskRow3Title: 'Translated Medical Reports',
			deskRow3Sub: 'Certified English / Arabic discharge summary & PACS',
			deskCta: 'Start Your Inquiry Now',

			journeyEyebrow: 'Seamless Medical Travel',
			journeyTitle: 'Your 5-Step Treatment Journey at Omid Hospital',
			journeySub: 'Every clinical and logistical detail is coordinated before you even board your flight.',
			step1Title: 'Medical Review & Estimate',
			step1Desc: 'Send your medical reports online and receive a specialist treatment plan and transparent cost estimate within 24 hours.',
			step2Title: 'Medical Visa & VIP Transfer',
			step2Desc: 'We issue official medical visa support letters and arrange private airport pickup and nearby partner hotels.',
			step3Title: 'Admission & Interpreter',
			step3Desc: 'Fast-track IPD admission with a dedicated English or Arabic medical interpreter accompanying every consultation.',
			step4Title: 'Safe Clinical Care & Surgery',
			step4Desc: 'Treatment in accredited operating rooms and ICU/CCU suites with international infection control and patient safety protocols.',
			step5Title: 'Translated Discharge & Follow-Up',
			step5Desc: 'Receive complete translated medical records, digital imaging, and scheduled online tele-follow-up after returning home.',

			centersEyebrow: 'Centers of Excellence',
			centersTitle: 'Specialized Medical & Surgical Packages for International Patients',
			centersSub: 'Select a specialty to pre-fill your free treatment & cost estimation request.',
			pkgBtn: 'Request Estimate',
			pkg1Title: 'Cardiology, Angiography & Cardiac Care',
			pkg1Desc: 'Advanced Cath-Lab angiography, stenting, echocardiography, stress testing, and 24/7 CCU monitoring.',
			pkg1Stay: 'Stay: 2–5 Days',
			pkg1Tag: 'Cath-Lab & CCU',
			pkg2Title: 'Advanced Laparoscopic & General Surgery',
			pkg2Desc: 'Minimally invasive gallbladder, hernia, gastrointestinal, and bariatric procedures in HEPA-filtered ORs.',
			pkg2Stay: 'Stay: 2–4 Days',
			pkg2Tag: 'Minimally Invasive',
			pkg3Title: 'Obstetrics, Gynecology & NICU Care',
			pkg3Desc: 'High-risk pregnancy management, specialized gynecologic surgeries, LDR suites, and Level-III NICU.',
			pkg3Stay: 'Stay: 2–5 Days',
			pkg3Tag: 'Mother & Baby',
			pkg4Title: 'Neurosurgery & Spine Center',
			pkg4Desc: 'Microscopic spine disc surgery, neuro-navigation brain procedures, and dedicated Neuro-ICU recovery.',
			pkg4Stay: 'Stay: 4–7 Days',
			pkg4Tag: 'Microsurgery',
			pkg5Title: 'MRI, Multi-Slice CT & Digital Diagnostics',
			pkg5Desc: 'Low-dose CT, quiet 1.5T MRI, Doppler ultrasound, pathology & genetics with instant digital PACS access.',
			pkg5Stay: 'Same-Day / 24h',
			pkg5Tag: 'Online PACS & LIS',
			pkg6Title: 'Executive Full-Body Medical Checkup',
			pkg6Desc: 'Comprehensive 1-day preventive health screening with lab panels, cardiac echo, imaging, and specialist review.',
			pkg6Stay: 'Duration: 1 Day',
			pkg6Tag: 'VIP Concierge',

			docsEyebrow: 'Multilingual Specialists',
			docsTitle: 'Board-Certified Physicians Serving International Patients',
			docsSub: 'Experienced sub-specialists fluent in English and supported by dedicated Arabic & English medical interpreters.',
			docCodeLbl: 'Medical Council ID:',
			docLangLbl: 'Languages:',
			docConsultBtn: 'Consult via IPD',

			accEyebrow: 'Verified Clinical Quality',
			accTitle: 'Transparent Hospital Accreditation & Patient Safety',
			accDesc: 'Omid Hospital publishes live internal audit scores across patient identification, WHO surgical safety checklists, infection control, and medication safety.',
			accMetric1: 'Overall Compliance',
			accMetric2: 'Mandatory Standards',
			accMetric3: 'Patient Satisfaction',

			formEyebrow: 'Free Consultation & Cost Estimate',
			formTitle: 'Request Your Personalized Treatment Plan',
			formDesc: 'Fill out the form below. Our International Patients Desk will review your case with the relevant specialist and reply via WhatsApp or email within 24 hours.',
			formNote1: '✓ 100% Confidential Medical Review',
			formNote2: '✓ Instant Tracking Reference Code (MSG-...)',
			formNote3: '✓ No Obligation Cost Estimate Before Travel',
			lblName: 'Patient Full Name *',
			phName: 'e.g. Ahmed Al-Mansoor',
			lblCountry: 'Country / Nationality *',
			phCountry: 'e.g. Iraq, Oman, Kuwait, UAE, UK',
			lblPhone: 'WhatsApp / Phone (with country code) *',
			phPhone: '+964 / +968 / +44 ...',
			lblPrefLang: 'Preferred Communication Language',
			lblSpecialty: 'Needed Medical Specialty / Package',
			lblTravelDate: 'Estimated Travel Date',
			phTravelDate: 'e.g. Next month / Urgent',
			lblServices: 'Additional IPD Support Needed:',
			srvVisa: 'Medical Visa Support',
			srvAirport: 'VIP Airport Pickup',
			srvInterpreter: 'Medical Interpreter',
			srvHotel: 'Companion Hotel',
			lblNotes: 'Medical Condition / Questions *',
			phNotes: 'Briefly describe symptoms, diagnosis, or previous reports...',
			submitBtn: 'Submit IPD Request & Get Tracking Code',
			submittingMsg: 'Submitting your international patient request...',
			errNetwork: 'Connection error. Please try again or contact our IPD desk directly.',

			faqEyebrow: 'International Patient Guide',
			faqTitle: 'Frequently Asked Questions (IPD)',
			faq1Q: 'How long does it take to receive a treatment plan and cost estimate?',
			faq1A: 'Once you submit your inquiry and medical summary, our specialist team reviews your case and sends an itemized cost estimate and estimated length of stay within 24 hours.',
			faq2Q: 'Do you provide Arabic and English interpreters during hospitalization?',
			faq2A: 'Yes. A dedicated Arabic or English medical coordinator accompanies you from airport arrival through admission, doctor consultations, surgery briefings, and discharge.',
			faq3Q: 'Can Omid Hospital assist with a Medical Visa and airport transfer?',
			faq3A: 'Yes. As a licensed IPD medical center, we issue official treatment invitation letters for medical visas and provide private VIP airport transfer and partner hotel arrangements.',
			faq4Q: 'Will I receive my medical reports and imaging in English or Arabic?',
			faq4A: 'All international patients receive a translated discharge summary, surgical report, pathology/lab results, and digital imaging (PACS) in English or Arabic for seamless follow-up at home.',

			footerCopy: 'Omid Specialized & Sub-Specialized Hospital — International Patients Department (IPD). All rights reserved.',
			drawerSub: 'International Patients (IPD)',
			mobMenu: 'Menu',
			mobEstimate: 'Estimate',
			mobWhatsapp: 'WhatsApp',
			mobCall: 'Call IPD'
		},
		ar: {
			dir: 'rtl',
			pageTitle: 'قسم المرضى الدوليين (IPD) — مستشفى أميد التخصصي',
			brandTitle: 'مستشفى أميد التخصصي',
			brandSub: 'قسم المرضى الدوليين والسياحة العلاجية (IPD)',
			backMain: 'الموقع الرئيسي (الفارسية)',
			emergencyLbl: 'الطوارئ 24 ساعة',
			ipdHotlineLbl: 'مكتب المرضى الدوليين',
			navJourney: 'رحلة العلاج',
			navCenters: 'التخصصات والباقات',
			navDoctors: 'الفريق الطبي',
			navQuality: 'الاعتماد والجودة',
			navFaq: 'الأسئلة الشائعة',
			navCta: 'طلب تقدير التكلفة مجاناً',

			heroBadge: 'قسم معتمد رسمياً للمرضى الدوليين (IPD) • درجة الاعتماد الأولى الممتازة',
			heroTitle: 'رعاية طبية عالمية وعلاج آمن في مستشفى أميد',
			heroLead: 'من تقييم التقارير الطبية مجاناً وإصدار دعوة التأشيرة العلاجية حتى الاستقبال في المطار، ومترجم عربي مرافق طوال فترة العلاج، والمتابعة الطبية بعد العودة إلى بلدكم.',
			heroBtnPrimary: 'احصل على تقدير التكلفة مجاناً',
			heroBtnSecondary: 'استعراض التخصصات',
			trust1: '✓ مترجم طبي عربي وإنجليزي مرافق',
			trust2: '✓ تسهيل التأشيرة العلاجية واستقبال المطار',
			trust3: '✓ شفافية كاملة في تقدير التكاليف',
			trust4: '✓ معايير سلامة المرضى والاعتماد الدولي',

			deskTitle: 'مكتب تنسيق المرضى الدوليين 24/7',
			deskBadge: 'استجابة خلال 24 ساعة',
			deskRow1Title: 'منسق طبي ناطق بالعربية والإنجليزية',
			deskRow1Sub: 'مرافقة كاملة في جميع الاستشارات والفحوصات',
			deskRow2Title: 'دعم السفر والتأشيرة والإقامة',
			deskRow2Sub: 'خطاب دعوة طبي، نقل VIP من المطار وحجز الفندق',
			deskRow3Title: 'تقارير طبية مترجمة ومعتمدة',
			deskRow3Sub: 'ملخص الخروج والصور الشعاعية باللغة العربية أو الإنجليزية',
			deskCta: 'ابدأ طلب الاستشارة الآن',

			journeyEyebrow: 'تجربة علاجية متكاملة',
			journeyTitle: 'رحلتكم العلاجية في مستشفى أميد عبر 5 خطوات واضحة',
			journeySub: 'ننسق كافة التفاصيل الطبية واللوجستية قبل وصولكم لضمان راحتكم وسلامتكم.',
			step1Title: 'تقييم الملف وتقدير التكلفة',
			step1Desc: 'أرسل تقاريرك الطبية عبر الإنترنت واحصل على خطة علاجية من الاستشاري وتقدير شفاف للتكلفة خلال 24 ساعة.',
			step2Title: 'التأشيرة العلاجية واستقبال VIP',
			step2Desc: 'إصدار خطاب الدعوة للتأشيرة الطبية، وتنسيق الاستقبال الخاص من المطار وحجز الإقامة القريبة من المستشفى.',
			step3Title: 'القبول السريع والمترجم المرافق',
			step3Desc: 'إجراءات دخول ميسرة لقسم IPD مع مترجم طبي ناطق بالعربية أو الإنجليزية يرافق المريض في كل خطوة.',
			step4Title: 'العلاج والجراحة وفق أعلى معايير الأمان',
			step4Desc: 'غرف عمليات حديثة وعناية مركزة ICU/CCU خاضعة لبروتوكولات مكافحة العدوى وسلامة المرضى.',
			step5Title: 'تقرير خروج مترجم ومتابعة عن بُعد',
			step5Desc: 'تسليم التقارير والفحوصات الرقمية مترجمة مع متابعة طبية إلكترونية مستمرة بعد العودة إلى الوطن.',

			centersEyebrow: 'مراكز التميز الطبي',
			centersTitle: 'التخصصات وباقات السياحة العلاجية للمرضى الدوليين',
			centersSub: 'اختر التخصص المطلوب لتعبئة نموذج طلب الخطة العلاجية وتقدير التكلفة مباشرة.',
			pkgBtn: 'طلب تقدير التكلفة',
			pkg1Title: 'أمراض القلب، القسطرة والعناية القلبية',
			pkg1Desc: 'قسطرة القلب التشخيصية والعلاجية، تركيب الدعامات، تخطيط صدى القلب ومراقبة CCU على مدار الساعة.',
			pkg1Stay: 'الإقامة: 2–5 أيام',
			pkg1Tag: 'قسطرة و CCU',
			pkg2Title: 'الجراحة العامة وجراحة المناظير المتقدمة',
			pkg2Desc: 'جراحات المرارة، الفتق، الجهاز الهضمي والسمنة بأقل تدخل جراحي في غرف عمليات بنظام HEPA.',
			pkg2Stay: 'الإقامة: 2–4 أيام',
			pkg2Tag: 'جراحة بالمنظار',
			pkg3Title: 'النسائية، التوليد والعناية بحديثي الولادة',
			pkg3Desc: 'متابعة الحمل عالي الخطورة، الجراحات النسائية التخصصية، أجنحة الولادة LDR ووحدة NICU المتطورة.',
			pkg3Stay: 'الإقامة: 2–5 أيام',
			pkg3Tag: 'الأم والطفل',
			pkg4Title: 'جراحة المخ والأعصاب والعمود الفقري',
			pkg4Desc: 'الجراحة المجهرية لانزلاق الغضروف والعمود الفقري، وجراحات الدماغ مع عناية مركزة عصبية متخصصة.',
			pkg4Stay: 'الإقامة: 4–7 أيام',
			pkg4Tag: 'جراحة مجهرية',
			pkg5Title: 'التصوير بالرنين المغناطيسي والأشعة المقطعية',
			pkg5Desc: 'رنين مغناطيسي 1.5 تسلا، أشعة مقطعية متعددة الشرائح، ومختبرات جينية مع عرض النتائج رقمياً.',
			pkg5Stay: 'نفس اليوم / 24 ساعة',
			pkg5Tag: 'نتائج رقمية PACS',
			pkg6Title: 'الفحص الطبي الشامل (VIP Checkup)',
			pkg6Desc: 'باقة فحص شامل في يوم واحد تشمل التحاليل المخبرية، فحص القلب، السونار واستشارة الاستشاريين.',
			pkg6Stay: 'المدة: يوم واحد',
			pkg6Tag: 'خدمة VIP',

			docsEyebrow: 'نخبة الاستشاريين',
			docsTitle: 'أطباء متخصصون في خدمة المرضى الدوليين',
			docsSub: 'كادر طبي ذو خبرة سريرية عالية مع دعم مترجمين طبيين باللغتين العربية والإنجليزية.',
			docCodeLbl: 'رقم النظام الطبي:',
			docLangLbl: 'اللغات:',
			docConsultBtn: 'طلب استشارة IPD',

			accEyebrow: 'جودة سريرية موثقة',
			accTitle: 'الشفافية في الاعتماد المستشفي وسلامة المرضى',
			accDesc: 'يعرض مستشفى أميد نتائج التدقيق الداخلي بشكل مباشر في محاور التعرف الصحيح على المريض، قائمة سلامة الجراحة، مكافحة العدوى وسلامة الدواء.',
			accMetric1: 'متوسط الامتثال العام',
			accMetric2: 'المعايير الإلزامية',
			accMetric3: 'نسبة رضا المرضى',

			formEyebrow: 'استشارة وتقدير تكلفة مجاني',
			formTitle: 'اطلب خطتك العلاجية وتقدير التكلفة الآن',
			formDesc: 'يرجى تعبئة النموذج أدناه ليقوم مكتب المرضى الدوليين بمراجعة حالتكم مع الطبيب المختص والتواصل معكم عبر واتساب خلال 24 ساعة.',
			formNote1: '✓ مراجعة طبية سرية ومجانية بالكامل',
			formNote2: '✓ رمز متابعة فوري للطلب (MSG-...)',
			formNote3: '✓ تقدير واضح للتكاليف قبل السفر',
			lblName: 'الاسم الكامل للمريض *',
			phName: 'مثال: أحمد المنصور',
			lblCountry: 'الدولة / الجنسية *',
			phCountry: 'مثال: العراق، عُمان، الكويت، الإمارات',
			lblPhone: 'رقم واتساب / الهاتف (مع رمز الدولة) *',
			phPhone: '+964 / +968 / +965 ...',
			lblPrefLang: 'لغة التواصل المفضلة',
			lblSpecialty: 'التخصص الطبي أو الباقة المطلوبة',
			lblTravelDate: 'تاريخ السفر المقترح',
			phTravelDate: 'مثال: الشهر القادم / عاجل',
			lblServices: 'خدمات الدعم الإضافية المطلوبة:',
			srvVisa: 'تسهيل التأشيرة الطبية',
			srvAirport: 'استقبال خاص من المطار',
			srvInterpreter: 'مترجم طبي مرافق',
			srvHotel: 'حجز فندق للمرافق',
			lblNotes: 'وصف الحالة الطبية أو الاستفسار *',
			phNotes: 'اذكر باختصار الأعراض، التشخيص السابق أو أي استفسارات...',
			submitBtn: 'إرسال طلب العلاج والحصول على رمز المتابعة',
			submittingMsg: 'جاري تسجيل طلبكم في مكتب المرضى الدوليين...',
			errNetwork: 'حدث خطأ في الاتصال بالخادم. يرجى المحاولة مرة أخرى.',

			faqEyebrow: 'دليل المريض الدولي',
			faqTitle: 'الأسئلة الشائعة لقسم المرضى الدوليين (IPD)',
			faq1Q: 'كم يستغرق الحصول على الخطة العلاجية وتقدير التكلفة؟',
			faq1A: 'بعد إرسال الاستفسار والتقارير الطبية، يقوم الفريق التخصصي بدراسة الحالة وإرسال خطة العلاج والتكلفة التقديرية ومدة الإقامة المتوقعة خلال 24 ساعة.',
			faq2Q: 'هل يتوفر مترجم عربي مرافق طوال فترة الإقامة بالمستشفى؟',
			faq2A: 'نعم، يرافقكم منسق ومترجم طبي ناطق باللغة العربية منذ الوصول إلى المطار وخلال القبول والاستشارات الطبية والعملية وحتى الخروج.',
			faq3Q: 'هل يساعد مستشفى أميد في استخراج التأشيرة الطبية والنقل من المطار؟',
			faq3A: 'نعم، نصدر خطابات دعوة طبية رسمية للتأشيرة العلاجية ونوفر خدمة الاستقبال الخاص من المطار وتنسيق الفنادق القريبة من المستشفى.',
			faq4Q: 'هل سأحصل على التقارير الطبية والصور الشعاعية باللغة العربية أو الإنجليزية؟',
			faq4A: 'يحصل جميع المرضى الدوليين على ملخص خروج وتقارير مختبر وأشعة مترجمة ومعتمدة باللغة العربية أو الإنجليزية لسهولة المتابعة في بلدهم.',

			footerCopy: 'مستشفى أميد التخصصي وفوق التخصصي — قسم المرضى الدوليين (IPD). جميع الحقوق محفوظة.',
			drawerSub: 'قسم المرضى الدوليين (IPD)',
			mobMenu: 'القائمة',
			mobEstimate: 'التكلفة',
			mobWhatsapp: 'واتساب',
			mobCall: 'اتصال IPD'
		},
		fa: {
			dir: 'rtl',
			pageTitle: 'واحد بیماران بین‌الملل (IPD) — بیمارستان تخصصی امید',
			brandTitle: 'بیمارستان تخصصی امید',
			brandSub: 'واحد بیماران بین‌الملل و گردشگری سلامت (IPD)',
			backMain: 'بازگشت به سایت اصلی',
			emergencyLbl: 'اورژانس ۲۴ ساعته',
			ipdHotlineLbl: 'میز مستقیم IPD',
			navJourney: 'مسیر درمان',
			navCenters: 'بخش‌ها و پکیج‌ها',
			navDoctors: 'تیم پزشکی',
			navQuality: 'اعتباربخشی',
			navFaq: 'سوالات متداول',
			navCta: 'درخواست برآورد هزینه',

			heroBadge: 'دارای مجوز رسمی واحد بیماران بین‌الملل (IPD) • اعتباربخشی درجه یک عالی',
			heroTitle: 'خدمات درمانی استاندارد بین‌المللی و گردشگری سلامت در بیمارستان امید',
			heroLead: 'از بررسی آنلاین مدارک پزشکی و برآورد شفاف هزینه تا هماهنگی ویزای درمانی، ترانسفر فرودگاهی VIP، مترجم اختصاصی انگلیسی و عربی و پیگیری پس از ترخیص.',
			heroBtnPrimary: 'درخواست مشاوره و برآورد هزینه',
			heroBtnSecondary: 'مشاهده پکیج‌های درمانی',
			trust1: '✓ مترجم اختصاصی انگلیسی و عربی',
			trust2: '✓ ویزای درمانی و ترانسفر فرودگاهی',
			trust3: '✓ برآورد شفاف هزینه پیش از سفر',
			trust4: '✓ استانداردهای ایمنی بیمار و اعتباربخشی',

			deskTitle: 'میز هماهنگی ۲۴ ساعته بیماران بین‌الملل',
			deskBadge: 'پاسخگویی زیر ۲۴ ساعت',
			deskRow1Title: 'هماهنگ‌کننده چندزبانه اختصاصی',
			deskRow1Sub: 'پشتیبانی کامل به زبان‌های انگلیسی، عربی و فارسی',
			deskRow2Title: 'پشتیبانی کامل سفر، ویزا و اقامت',
			deskRow2Sub: 'دعوت‌نامه پزشکی، ترانسفر VIP و رزرو هتل همراه',
			deskRow3Title: 'پرونده و گزارش‌های پزشکی ترجمه‌شده',
			deskRow3Sub: 'خلاصه پرونده معتبر به انگلیسی/عربی + تصاویر PACS',
			deskCta: 'ثبت درخواست پذیرش IPD',

			journeyEyebrow: 'تجربه ایمن گردشگری سلامت',
			journeyTitle: 'مسیر ۵ مرحله‌ای درمان بیماران بین‌الملل در بیمارستان امید',
			journeySub: 'تمامی هماهنگی‌های بالینی و اقامتی پیش از سفر شما توسط تیم IPD انجام می‌شود.',
			step1Title: 'بررسی مدارک و برآورد هزینه',
			step1Desc: 'ارسال آنلاین سوابق پزشکی و دریافت طرح درمان پزشک متخصص و برآورد شفاف هزینه ظرف ۲۴ ساعت.',
			step2Title: 'ویزای درمانی و ترانسفر VIP',
			step2Desc: 'صدور معرفی‌نامه رسمی ویزای پزشکی، استقبال فرودگاهی اختصاصی و هماهنگی هتل‌های همکار.',
			step3Title: 'پذیرش سریع و مترجم اختصاصی',
			step3Desc: 'پذیرش ویژه بدون معطلی همراه با مترجم مسلط به عربی یا انگلیسی در تمام جلسات ویزیت.',
			step4Title: 'درمان و جراحی با ایمنی استاندارد',
			step4Desc: 'انجام درمان در اتاق‌های عمل پیشرفته و بخش‌های ویژه ICU/CCU با پروتکل‌های کنترل عفونت.',
			step5Title: 'ترخیص ترجمه‌شده و پیگیری آنلاین',
			step5Desc: 'ارائه خلاصه پرونده ترجمه‌شده، تصاویر دیجیتال و پیگیری آنلاین وضعیت بیمار پس از بازگشت.',

			centersEyebrow: 'مراکز تخصصی و پکیج‌ها',
			centersTitle: 'مراکز پیشرفته درمانی و پکیج‌های بیماران بین‌الملل',
			centersSub: 'با انتخاب هر تخصص، فرم برآورد هزینه به صورت خودکار برای همان بخش آماده می‌شود.',
			pkgBtn: 'درخواست برآورد هزینه',
			pkg1Title: 'قلب و عروق، آنژیوگرافی و مراقبت‌های قلبی',
			pkg1Desc: 'کت‌لب پیشرفته آنژیوگرافی و استنت‌گذاری، اکوکاردیوگرافی تخصصی و بخش CCU شبانه‌روزی.',
			pkg1Stay: 'بستری: ۲ تا ۵ روز',
			pkg1Tag: 'کت‌لب و CCU',
			pkg2Title: 'جراحی عمومی و لاپاراسکوپی کم‌تهاجمی',
			pkg2Desc: 'جراحی‌های کیسه صفرا، فتق، گوارش و جراحی چاقی در اتاق‌های عمل با تهویه HEPA.',
			pkg2Stay: 'بستری: ۲ تا ۴ روز',
			pkg2Tag: 'کم‌تهاجمی',
			pkg3Title: 'زنان، زایمان و مراقبت ویژه نوزادان (NICU)',
			pkg3Desc: 'مدیریت بارداری پرخطر، جراحی‌های تخصصی زنان، بلوک LDR و بخش ویژه نوزادان سطح ۳.',
			pkg3Stay: 'بستری: ۲ تا ۵ روز',
			pkg3Tag: 'مادر و نوزاد',
			pkg4Title: 'جراحی مغز، اعصاب و ستون فقرات',
			pkg4Desc: 'جراحی میکروسکوپی دیسک و ستون فقرات، جراحی‌های مغز و ریکاوری در ICU تخصصی اعصاب.',
			pkg4Stay: 'بستری: ۴ تا ۷ روز',
			pkg4Tag: 'میکروسرجری',
			pkg5Title: 'MRI، سی‌تی‌اسکن و آزمایشگاه تخصصی',
			pkg5Desc: 'MRI ۱.۵ تسلا، سی‌تی‌اسکن کم‌اشعه و آزمایش‌های ژنتیک همراه با تحویل آنلاین PACS و LIS.',
			pkg5Stay: 'همان روز / ۲۴ ساعت',
			pkg5Tag: 'PACS و LIS آنلاین',
			pkg6Title: 'چکاپ کامل سلامت VIP (یک‌روزه)',
			pkg6Desc: 'پکیج کامل غربالگری در یک نیم‌روز شامل آزمایش‌های کامل، اکو قلب، سونوگرافی و ویزیت فوق‌تخصص.',
			pkg6Stay: 'مدت: ۱ روز',
			pkg6Tag: 'پکیج VIP',

			docsEyebrow: 'تیم پزشکی چندزبانه',
			docsTitle: 'پزشکان متخصص و فوق تخصص همکار واحد IPD',
			docsSub: 'متخصصین مجرب مسلط به زبان انگلیسی با همراهی مترجمین تخصصی عربی و انگلیسی.',
			docCodeLbl: 'نظام پزشکی:',
			docLangLbl: 'زبان‌ها:',
			docConsultBtn: 'درخواست مشاوره IPD',

			accEyebrow: 'کیفیت تاییدشده بالینی',
			accTitle: 'شفافیت اعتباربخشی بیمارستانی و ایمنی بیمار',
			accDesc: 'بیمارستان امید شاخص‌های زنده ممیزی داخلی شامل شناسایی صحیح بیمار، چک‌لیست ایمنی جراحی WHO، کنترل عفونت و ایمنی دارو را شفاف منتشر می‌کند.',
			accMetric1: 'میانگین کل انطباق',
			accMetric2: 'سنجه‌های الزامی',
			accMetric3: 'رضایتمندی بیماران',

			formEyebrow: 'مشاوره و برآورد هزینه رایگان',
			formTitle: 'ثبت درخواست طرح درمان و پذیرش بیماران بین‌الملل',
			formDesc: 'فرم زیر را تکمیل کنید تا کارشناسان واحد IPD پرونده را با پزشک متخصص بررسی و ظرف ۲۴ ساعت از طریق واتساپ یا ایمیل پاسخ دهند.',
			formNote1: '✓ بررسی کاملاً محرمانه توسط پزشک متخصص',
			formNote2: '✓ دریافت فوری کد رهگیری اختصاصی (MSG-...)',
			formNote3: '✓ برآورد شفاف هزینه پیش از برنامه‌ریزی سفر',
			lblName: 'نام و نام خانوادگی بیمار *',
			phName: 'مثلاً احمد المنصور',
			lblCountry: 'کشور / تابعیت *',
			phCountry: 'مثلاً عراق، عمان، کویت، امارات',
			lblPhone: 'شماره واتساپ / تماس (با کد کشور) *',
			phPhone: '+964 / +968 / +98 ...',
			lblPrefLang: 'زبان ترجیحی ارتباط',
			lblSpecialty: 'تخصص یا پکیج درمانی مورد نیاز',
			lblTravelDate: 'زمان تقریبی سفر',
			phTravelDate: 'مثلاً ماه آینده / فوری',
			lblServices: 'خدمات پشتیبانی مورد نیاز:',
			srvVisa: 'هماهنگی ویزای درمانی',
			srvAirport: 'ترانسفر فرودگاهی VIP',
			srvInterpreter: 'مترجم پزشکی همراه',
			srvHotel: 'رزرو هتل همراهان',
			lblNotes: 'شرح وضعیت پزشکی یا سوالات *',
			phNotes: 'علائم، تشخیص قبلی یا درخواست خود را به صورت خلاصه بنویسید...',
			submitBtn: 'ثبت درخواست IPD و دریافت کد رهگیری',
			submittingMsg: 'در حال ثبت درخواست در واحد بیماران بین‌الملل...',
			errNetwork: 'خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.',

			faqEyebrow: 'راهنمای بیماران بین‌الملل',
			faqTitle: 'سوالات متداول واحد IPD',
			faq1Q: 'دریافت طرح درمان و برآورد هزینه چقدر زمان می‌برد؟',
			faq1A: 'پس از ارسال فرم و خلاصه مدارک، پزشک متخصص پرونده را بررسی کرده و طرح درمان، مدت اقامت و برآورد شفاف هزینه ظرف ۲۴ ساعت ارسال می‌شود.',
			faq2Q: 'آیا در طول بستری مترجم عربی و انگلیسی در اختیار بیمار قرار می‌گیرد؟',
			faq2A: 'بله، هماهنگ‌کننده و مترجم تخصصی از لحظه ورود در فرودگاه تا پذیرش، ویزیت پزشک، جراحی و ترخیص همراه بیمار خواهد بود.',
			faq3Q: 'آیا بیمارستان در اخذ ویزای درمانی و ترانسفر فرودگاهی کمک می‌کند؟',
			faq3A: 'بله، دعوت‌نامه رسمی جهت اخذ ویزای درمانی صادر شده و ترانسفر اختصاصی فرودگاه و رزرو هتل‌های نزدیک بیمارستان هماهنگ می‌شود.',
			faq4Q: 'آیا گزارش‌های پزشکی و تصاویر به زبان انگلیسی یا عربی تحویل داده می‌شود؟',
			faq4A: 'تمامی بیماران بین‌الملل خلاصه پرونده ترجمه‌شده، جواب آزمایش‌ها و تصاویر دیجیتال PACS را به زبان انگلیسی یا عربی دریافت می‌کنند.',

			footerCopy: 'بیمارستان تخصصی و فوق تخصصی امید — واحد بیماران بین‌الملل (IPD). تمامی حقوق محفوظ است.',
			drawerSub: 'واحد بیماران بین‌الملل (IPD)',
			mobMenu: 'منو',
			mobEstimate: 'برآورد هزینه',
			mobWhatsapp: 'واتساپ',
			mobCall: 'تماس IPD'
		}
	};

	let currentLang = (window.OMID_IPD_INIT_LANG && I18N[window.OMID_IPD_INIT_LANG]) ? window.OMID_IPD_INIT_LANG : 'fa';

	function applyLanguage(lang, updateUrl) {
		if (!I18N[lang]) lang = 'fa';
		currentLang = lang;
		const dict = I18N[lang];

		document.documentElement.lang = lang;
		document.documentElement.dir = dict.dir;
		document.title = dict.pageTitle;

		document.querySelectorAll('[data-i18n]').forEach(function (el) {
			const key = el.getAttribute('data-i18n');
			if (dict[key] !== undefined) {
				el.textContent = dict[key];
			}
		});

		document.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) {
			const key = el.getAttribute('data-i18n-placeholder');
			if (dict[key] !== undefined) {
				el.setAttribute('placeholder', dict[key]);
			}
		});

		document.querySelectorAll('.ipd-lang-btn').forEach(function (btn) {
			btn.classList.toggle('active', btn.getAttribute('data-set-lang') === lang);
		});

		const uiLangInput = document.getElementById('ipd-ui-lang-input');
		if (uiLangInput) uiLangInput.value = lang;

		const prefLangSelect = document.getElementById('ipd-pref-lang-select');
		if (prefLangSelect && (lang === 'en' || lang === 'ar' || lang === 'fa')) {
			prefLangSelect.value = lang === 'en' ? 'English' : (lang === 'ar' ? 'Arabic' : 'Persian');
		}

		try {
			localStorage.setItem('omid_ipd_lang', lang);
		} catch (e) {}

		if (updateUrl && window.history && window.history.replaceState) {
			const url = new URL(window.location.href);
			url.searchParams.set('lang', lang);
			window.history.replaceState({}, '', url.toString());
		}
	}

	document.querySelectorAll('[data-set-lang]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const targetLang = btn.getAttribute('data-set-lang');
			applyLanguage(targetLang, true);
		});
	});

	// Pre-fill specialty when clicking package or doctor CTA
	document.querySelectorAll('[data-select-ipd-topic]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const topic = btn.getAttribute('data-select-ipd-topic');
			const subjectInput = document.getElementById('ipd-specialty-input');
			if (subjectInput && topic) {
				subjectInput.value = topic;
			}
			const target = document.getElementById('ipd-request');
			if (target) target.scrollIntoView({ behavior: 'smooth' });
		});
	});

	// FAQ Accordion
	document.querySelectorAll('.faq-q').forEach(function (qBtn) {
		qBtn.addEventListener('click', function () {
			const item = qBtn.closest('.faq-item');
			if (item) item.classList.toggle('open');
		});
	});

	// AJAX Form Submission (connects to existing Omid_Appointments::handle_ajax_inquiry)
	const ipdForm = document.getElementById('omid-ipd-intake-form');
	const ipdMsg = document.getElementById('omid-ipd-form-msg');
	const IPD_ERRS = {
		fa: {
			name: 'لطفاً نام و نام خانوادگی بیمار را وارد کنید (حداقل ۲ حرف).',
			country: 'لطفاً کشور یا ملیت بیمار را وارد کنید.',
			phone: 'شماره تماس یا واتساپ واردشده معتبر نیست؛ لطفاً شماره موبایل ۱۱ رقمی (با شروع 09) یا شماره بین‌المللی معتبر وارد کنید.',
			message: 'لطفاً شرح وضعیت پزشکی یا درخواست خود را بنویسید (حداقل ۵ کاراکتر).',
			summary: 'لطفاً خطاهای مشخص‌شده در فرم را اصلاح کنید.'
		},
		en: {
			name: 'Please enter the patient full name (at least 2 characters).',
			country: 'Please enter the patient country or nationality.',
			phone: 'Please enter a valid WhatsApp or phone number (8 to 15 digits, with country code).',
			message: 'Please briefly describe the medical condition or question (at least 5 characters).',
			summary: 'Please fix the highlighted fields before submitting.'
		},
		ar: {
			name: 'يرجى إدخال الاسم الكامل للمريض (حرفان على الأقل).',
			country: 'يرجى إدخال البلد أو الجنسية.',
			phone: 'يرجى إدخال رقم هاتف أو واتساب صحيح مع رمز الدولة (٨ إلى ١٥ رقماً).',
			message: 'يرجى كتابة وصف موجز للحالة الطبية أو الاستفسار (٥ أحرف على الأقل).',
			summary: 'يرجى تصحيح الحقول المحددة قبل الإرسال.'
		}
	};

	function toEnDigits(str) {
		return String(str || '')
			.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
	}
	function isValidIpdPhone(raw) {
		const d = toEnDigits(raw).replace(/[\s\-()]/g, '');
		return /^09\d{9}$/.test(d) || /^\+?[0-9]{8,15}$/.test(d);
	}
	function clearIpdFieldErrors() {
		if (!ipdForm) return;
		ipdForm.querySelectorAll('.omid-field-err').forEach(function (el) { el.remove(); });
		ipdForm.querySelectorAll('.is-invalid').forEach(function (el) {
			el.classList.remove('is-invalid');
			el.removeAttribute('aria-invalid');
		});
	}
	function setIpdFieldError(name, text) {
		if (!ipdForm) return;
		const input = ipdForm.querySelector('[name="' + name + '"]');
		if (!input) return;
		input.classList.add('is-invalid');
		input.setAttribute('aria-invalid', 'true');
		const wrap = input.closest('.form-field') || input.parentElement;
		if (!wrap) return;
		let err = wrap.querySelector('.omid-field-err');
		if (!err) {
			err = document.createElement('span');
			err.className = 'omid-field-err';
			err.setAttribute('role', 'alert');
			wrap.appendChild(err);
		}
		err.textContent = text;
	}
	function clearStaleIpdBanner() {
		if (ipdMsg && ipdMsg.dataset.msgType === 'error') {
			ipdMsg.style.display = 'none';
			ipdMsg.textContent = '';
			delete ipdMsg.dataset.msgType;
		}
	}

	if (ipdForm) {
		ipdForm.setAttribute('novalidate', 'novalidate');
		ipdForm.querySelectorAll('input, select, textarea').forEach(function (el) {
			const ev = (el.tagName === 'SELECT' || el.type === 'checkbox') ? 'change' : 'input';
			el.addEventListener(ev, function () {
				el.classList.remove('is-invalid');
				el.removeAttribute('aria-invalid');
				const wrap = el.closest('.form-field') || el.parentElement;
				const err = wrap ? wrap.querySelector('.omid-field-err') : null;
				if (err) err.remove();
				clearStaleIpdBanner();
			});
		});

		ipdForm.addEventListener('submit', async function (e) {
			e.preventDefault();
			clearIpdFieldErrors();
			const dict = I18N[currentLang] || I18N.fa;
			const errs = IPD_ERRS[currentLang] || IPD_ERRS.fa;

			const nameVal = ((ipdForm.querySelector('[name="full_name"]') || {}).value || '').trim();
			const countryVal = ((ipdForm.querySelector('[name="country"]') || {}).value || '').trim();
			const phoneVal = ((ipdForm.querySelector('[name="phone"]') || {}).value || '').trim();
			const msgVal = ((ipdForm.querySelector('[name="message"]') || {}).value || '').trim();

			let hasErr = false;
			if (nameVal.length < 2) { setIpdFieldError('full_name', errs.name); hasErr = true; }
			if (countryVal.length < 2) { setIpdFieldError('country', errs.country); hasErr = true; }
			if (!isValidIpdPhone(phoneVal)) { setIpdFieldError('phone', errs.phone); hasErr = true; }
			if (msgVal.length < 5) { setIpdFieldError('message', errs.message); hasErr = true; }

			if (hasErr) {
				if (ipdMsg) {
					ipdMsg.dataset.msgType = 'error';
					ipdMsg.style.display = 'block';
					ipdMsg.style.background = '#fee2e2';
					ipdMsg.style.color = '#991b1b';
					ipdMsg.textContent = errs.summary;
				}
				const firstBad = ipdForm.querySelector('.is-invalid');
				if (firstBad) firstBad.focus();
				return;
			}

			if (ipdMsg) {
				ipdMsg.dataset.msgType = 'info';
				ipdMsg.style.display = 'block';
				ipdMsg.style.background = '#e0f2fe';
				ipdMsg.style.color = '#075985';
				ipdMsg.textContent = dict.submittingMsg;
			}

			const fd = new FormData(ipdForm);
			fd.set('ui_lang', currentLang);
			fd.append('action', 'omid_submit_inquiry');
			fd.append('inquiry_type', 'ipd');
			fd.append('nonce', window.OMID_APP ? window.OMID_APP.nonce : '');

			try {
				const res = await fetch(window.OMID_APP ? window.OMID_APP.ajaxUrl : '/omid/wp-admin/admin-ajax.php', {
					method: 'POST',
					body: fd
				});
				const json = await res.json();
				if (json.success) {
					ipdMsg.dataset.msgType = 'success';
					ipdMsg.style.background = '#dcfce7';
					ipdMsg.style.color = '#166534';
					ipdMsg.textContent = json.data.message;
					ipdForm.reset();
					applyLanguage(currentLang, false);
				} else {
					if (json.data && json.data.field_errors) {
						Object.keys(json.data.field_errors).forEach(function (k) {
							setIpdFieldError(k, json.data.field_errors[k]);
						});
					}
					ipdMsg.dataset.msgType = 'error';
					ipdMsg.style.background = '#fee2e2';
					ipdMsg.style.color = '#991b1b';
					ipdMsg.textContent = (json.data && json.data.message) ? json.data.message : dict.errNetwork;
				}
			} catch (err) {
				ipdMsg.dataset.msgType = 'error';
				ipdMsg.style.background = '#fee2e2';
				ipdMsg.style.color = '#991b1b';
				ipdMsg.textContent = dict.errNetwork;
			}
		});
	}

	// IPD Off-Canvas Mobile Drawer (RTL/LTR aware)
	const ipdMobToggle = document.getElementById('ipd-mobile-toggle');
	const ipdDrawer = document.getElementById('ipd-mobile-drawer');
	const ipdBackdrop = document.getElementById('ipd-drawer-backdrop');
	const ipdClose = document.getElementById('ipd-drawer-close');

	function setIpdDrawer(isOpen) {
		if (!ipdDrawer) return;
		ipdDrawer.classList.toggle('open', isOpen);
		ipdDrawer.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
		if (ipdBackdrop) {
			ipdBackdrop.classList.toggle('open', isOpen);
			ipdBackdrop.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
		}
		if (ipdMobToggle) {
			ipdMobToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
		}
		document.body.classList.toggle('omid-lock-scroll', isOpen);
	}

	if (ipdMobToggle && ipdDrawer) {
		ipdMobToggle.addEventListener('click', function () {
			setIpdDrawer(!ipdDrawer.classList.contains('open'));
		});
		if (ipdClose) ipdClose.addEventListener('click', function () { setIpdDrawer(false); });
		if (ipdBackdrop) ipdBackdrop.addEventListener('click', function () { setIpdDrawer(false); });
		document.querySelectorAll('[data-open-ipd-drawer]').forEach(function (b) {
			b.addEventListener('click', function () { setIpdDrawer(true); });
		});
		ipdDrawer.querySelectorAll('a').forEach(function (a) {
			a.addEventListener('click', function () { setIpdDrawer(false); });
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && ipdDrawer.classList.contains('open')) setIpdDrawer(false);
		});
	}

	// Initialize language on load
	applyLanguage(currentLang, false);
})();
