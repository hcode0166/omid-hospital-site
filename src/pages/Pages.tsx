import { useMemo, useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import { articles, departments, doctors, services } from '../data/site'
import { ArticleCard, DeptCard, DoctorCard } from '../components/Cards'
import { Reveal, SectionHead } from '../components/Layout'
import { OrganArt, type OrganKind } from '../components/Organ'

export function Doctors() {
  const [params] = useSearchParams()
  const [q, setQ] = useState(params.get('q') ?? '')
  const [dept, setDept] = useState('all')
  const list = useMemo(() => doctors.filter(d =>
    (dept === 'all' || d.dept === dept) &&
    (!q.trim() || (d.name + d.spec).includes(q.trim()))
  ), [q, dept])
  return (
    <section className="section wrap page-top">
      <SectionHead kicker="پزشکان" title="پزشک خود را پیدا کنید" sub="داده نمونه — جست‌وجو بر اساس نام، تخصص و بخش" />
      <div className="filters glass">
        <input value={q} onChange={e => setQ(e.target.value)} placeholder="نام یا تخصص…" aria-label="جست‌وجوی پزشک" />
        <select value={dept} onChange={e => setDept(e.target.value)} aria-label="بخش درمانی">
          <option value="all">همه بخش‌ها</option>
          {departments.map(d => <option key={d.slug} value={d.slug}>{d.name}</option>)}
        </select>
      </div>
      {list.length
        ? <div className="grid g3">{list.map(d => <DoctorCard key={d.id} d={d} />)}</div>
        : <div className="glass empty">پزشکی با این مشخصات پیدا نشد. <button className="linklike" onClick={() => { setQ(''); setDept('all') }}>پاک‌کردن فیلتر</button></div>}
    </section>
  )
}

export function Departments() {
  return (
    <section className="section wrap page-top">
      <SectionHead kicker="بخش‌های درمانی" title="بخش‌های بیمارستان امید" sub="هر بخش را انتخاب کنید تا پزشکان و خدمات آن را ببینید" />
      <div className="grid g4">{departments.map((d, i) => <Reveal key={d.slug} delay={i * 50}><DeptCard d={d} /></Reveal>)}</div>
    </section>
  )
}

export function DepartmentDetail() {
  const { slug } = useParams()
  const dept = departments.find(d => d.slug === slug)
  if (!dept) return <section className="section wrap page-top"><div className="glass empty">بخش پیدا نشد. <Link to="/departments">بازگشت به بخش‌ها</Link></div></section>
  const docs = doctors.filter(d => d.dept === slug)
  return (
    <section className="section wrap page-top">
      <Reveal className="glass detail-hero">
        {'organ' in dept && dept.organ
          ? <span className="organ-badge big"><OrganArt organ={dept.organ as OrganKind} /></span>
          : <span className="icon3d big" style={{ background: `linear-gradient(145deg, ${dept.color}, ${dept.color}99)` }}>{dept.icon}</span>}
        <div><span className="kicker">بخش درمانی</span><h1>{dept.name}</h1><p>{dept.desc}</p>
          <p className="muted">{dept.doctors} پزشک متخصص · پذیرش همه‌روزه ۷ تا ۲۲ · ملاقات ۱۵ تا ۱۷</p>
          <Link to="/appointment" className="btn btn-primary">رزرو نوبت این بخش</Link>
        </div>
      </Reveal>
      <SectionHead kicker="پزشکان بخش" title={`پزشکان ${dept.name}`} />
      {docs.length
        ? <div className="grid g3">{docs.map(d => <DoctorCard key={d.id} d={d} />)}</div>
        : <div className="glass empty">فهرست پزشکان این بخش به‌زودی تکمیل می‌شود. برای نوبت با پذیرش تماس بگیرید.</div>}
    </section>
  )
}

export function Appointment() {
  const [params] = useSearchParams()
  const [doctor, setDoctor] = useState(params.get('doctor') ?? '')
  const [name, setName] = useState('')
  const [phone, setPhone] = useState('')
  const [date, setDate] = useState('')
  const [done, setDone] = useState('')
  const [err, setErr] = useState('')
  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    if (!doctor) return setErr('پزشک را انتخاب کنید.')
    if (name.trim().length < 3) return setErr('نام و نام خانوادگی را کامل وارد کنید.')
    if (!/^09\d{9}$/.test(phone.replace(/\D/g, ''))) return setErr('شماره موبایل معتبر با ۰۹ شروع شود.')
    if (!date) return setErr('تاریخ مراجعه را انتخاب کنید.')
    setErr('')
    setDone(`OMD-${Math.floor(100000 + Math.random() * 900000)}`)
  }
  return (
    <section className="section wrap page-top narrow">
      <SectionHead kicker="نوبت‌دهی آنلاین" title="رزرو نوبت پزشک" sub="فرم نمونه — نوبت واقعی ثبت نمی‌شود" />
      {done ? (
        <Reveal className="glass success">
          <span className="icon3d big soft">✓</span>
          <h2>درخواست نوبت ثبت شد</h2>
          <p>کد پیگیری نمونه: <b dir="ltr">{done}</b></p>
          <p className="muted">در نسخه واقعی، پیامک تأیید و امکان لغو/تغییر نوبت فعال می‌شود.</p>
          <button className="btn btn-ghost" onClick={() => setDone('')}>رزرو نوبت دیگر</button>
        </Reveal>
      ) : (
        <form className="glass form" onSubmit={submit} noValidate>
          <label>پزشک
            <select value={doctor} onChange={e => setDoctor(e.target.value)}>
              <option value="">انتخاب کنید…</option>
              {doctors.map(d => <option key={d.id} value={d.id}>{d.name} — {d.spec}</option>)}
            </select>
          </label>
          <label>نام و نام خانوادگی<input value={name} onChange={e => setName(e.target.value)} placeholder="مثلاً سارا محمدی" /></label>
          <label>شماره موبایل<input value={phone} onChange={e => setPhone(e.target.value)} placeholder="09xxxxxxxxx" inputMode="tel" dir="ltr" /></label>
          <label>تاریخ مراجعه<input type="date" value={date} onChange={e => setDate(e.target.value)} /></label>
          {err && <p className="error" role="alert">{err}</p>}
          <button className="btn btn-primary big" type="submit">ثبت درخواست نوبت</button>
        </form>
      )}
    </section>
  )
}

export function Articles() {
  return (
    <section className="section wrap page-top">
      <SectionHead kicker="آموزش سلامت" title="مقالات پزشکی" sub="راهنمای ساده، معتبر و کاربردی برای بیماران و خانواده‌ها" />
      <div className="grid g3">{articles.map((a, i) => <Reveal key={a.slug} delay={i * 50}><ArticleCard a={a} /></Reveal>)}</div>
    </section>
  )
}

export function ArticleDetail() {
  const { slug } = useParams()
  const a = articles.find(x => x.slug === slug)
  if (!a) return <section className="section wrap page-top"><div className="glass empty">مقاله پیدا نشد. <Link to="/articles">بازگشت به مقالات</Link></div></section>
  return (
    <article className="section wrap page-top narrow">
      <span className="chip">{a.cat}</span>
      <h1 className="article-title">{a.title}</h1>
      <p className="muted">{a.date} · مطالعه {a.read} · بازبینی: تیم آموزش بیمار</p>
      <div className="glass article-body">
        <p><b>پاسخ کوتاه:</b> {a.excerpt}</p>
        <h2>چه زمانی باید مراجعه کرد؟</h2>
        <p>اگر نشانه‌ها شدید، ناگهانی یا رو به بدترشدن هستند، مراجعه را به تعویق نیندازید. در علائم اورژانسی با اورژانس تماس بگیرید یا مستقیم به بیمارستان مراجعه کنید.</p>
        <div className="warn">⚠ علائم هشدار را جدی بگیرید؛ این متن جایگزین تشخیص پزشک نیست.</div>
        <h2>قدم بعدی چیست؟</h2>
        <p>برای بررسی دقیق، نوبت متخصص بگیرید و مدارک و آزمایش‌های قبلی را همراه داشته باشید.</p>
        <div className="cta-actions">
          <Link to="/appointment" className="btn btn-primary">رزرو نوبت</Link>
          <Link to="/doctors" className="btn btn-ghost">مشاهده پزشکان</Link>
        </div>
        <p className="muted small">منبع: راهنماهای سازمان جهانی بهداشت و مراجع معتبر پزشکی · سلب مسئولیت: محتوای آموزشی است و جایگزین ویزیت نیست.</p>
      </div>
    </article>
  )
}

export function Services() {
  return (
    <section className="section wrap page-top">
      <SectionHead kicker="خدمات آنلاین" title="خدمات بیمار، آنلاین و امن" sub="جواب آزمایش، تصویربرداری، پورتال بیمار و تعرفه و بیمه" />
      <div className="grid g3">
        {services.map(s => (
          <Link key={s.name} to={s.to} className="glass card service-card">
            <span className="icon3d soft">{s.icon}</span><h3>{s.name}</h3><p>{s.desc}</p><span className="card-meta">شروع ←</span>
          </Link>
        ))}
      </div>
      <Reveal className="glass info-band">
        <h2>تعرفه و بیمه</h2>
        <p>بیمه‌های پایه و تکمیلی اصلی طرف قرارداد هستند. تعرفه خدمات پس از تأیید نهایی در همین صفحه منتشر می‌شود؛ برای برآورد هزینه با پذیرش تماس بگیرید.</p>
      </Reveal>
    </section>
  )
}

export function Contact() {
  const [sent, setSent] = useState(false)
  return (
    <section className="section wrap page-top narrow">
      <SectionHead kicker="تماس و صدای بیمار" title="با ما در تماس باشید" sub="پیشنهاد، شکایت یا پرسش خود را ثبت کنید؛ کد پیگیری می‌گیرید" />
      <div className="grid g3 contact-cards">
        <div className="glass card"><h3>⚡ اورژانس</h3><p>شبانه‌روزی، همه‌روزه</p><a href="tel:+982100000000">تماس فوری</a></div>
        <div className="glass card"><h3>☎ پذیرش</h3><p dir="ltr">۰۲۱-۰۰۰۰ ۰۰۰۰</p><p className="muted">۷ صبح تا ۱۰ شب</p></div>
        <div className="glass card"><h3>⌖ نشانی</h3><p>تهران، خیابان نمونه، پلاک ۱۲۳</p><p className="muted">نمونه طراحی</p></div>
      </div>
      {sent
        ? <Reveal className="glass success"><span className="icon3d big soft">✓</span><h2>پیام شما ثبت شد</h2><p className="muted">کد پیگیری نمونه برای شما صادر شد.</p></Reveal>
        : (
          <form className="glass form" onSubmit={e => { e.preventDefault(); setSent(true) }}>
            <label>نام<input required placeholder="نام شما" /></label>
            <label>شماره تماس<input required placeholder="09xxxxxxxxx" inputMode="tel" dir="ltr" /></label>
            <label>پیام<textarea required rows={4} placeholder="پیشنهاد یا شکایت خود را بنویسید…" /></label>
            <button className="btn btn-primary big" type="submit">ثبت پیام</button>
          </form>
        )}
    </section>
  )
}
