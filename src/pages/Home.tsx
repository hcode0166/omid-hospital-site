import { useMemo, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { articles, departments, doctors, faqs, services, stats, testimonials } from '../data/site'
import { ArticleCard, DeptCard, DoctorCard } from '../components/Cards'
import { Reveal, SectionHead } from '../components/Layout'
import BodyMap from '../components/BodyMap'

function HeroArt() {
  return (
    <div className="hero-art" aria-hidden="true">
      <div className="orb-core">
        <svg viewBox="0 0 200 200" className="orb-svg">
          <defs>
            <radialGradient id="g1" cx="35%" cy="30%"><stop offset="0%" stopColor="#ffffff" stopOpacity=".95" /><stop offset="45%" stopColor="#a5d8ff" stopOpacity=".55" /><stop offset="100%" stopColor="#7c6cff" stopOpacity=".25" /></radialGradient>
            <linearGradient id="g2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stopColor="#ff8fab" /><stop offset="1" stopColor="#ff5d8f" /></linearGradient>
          </defs>
          <circle cx="100" cy="100" r="86" fill="url(#g1)" />
          <circle cx="100" cy="100" r="86" fill="none" stroke="#ffffff" strokeOpacity=".7" strokeWidth="1.5" />
          <ellipse cx="100" cy="100" rx="86" ry="34" fill="none" stroke="#ffffff" strokeOpacity=".45" />
          <ellipse cx="100" cy="100" rx="34" ry="86" fill="none" stroke="#ffffff" strokeOpacity=".35" />
          <path d="M100 138c-26-20-42-33-42-52 0-13 10-22 22-22 8 0 16 5 20 12 4-7 12-12 20-12 12 0 22 9 22 22 0 19-16 32-42 52z" fill="url(#g2)" opacity=".92" />
          <polyline points="58,102 84,102 94,84 108,118 116,102 144,102" fill="none" stroke="#fff" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round" />
          <ellipse cx="70" cy="52" rx="26" ry="13" fill="#fff" opacity=".65" transform="rotate(-24 70 52)" />
        </svg>
        <span className="ring r1" /><span className="ring r2" />
      </div>
      <div className="float-card fc1"><b>اورژانس ۲۴/۷</b><span>تیم آماده، بدون معطلی</span></div>
      <div className="float-card fc2"><b>★ ۴.۹ رضایت</b><span>از ۱۲٬۰۰۰+ بیمار</span></div>
      <div className="float-card fc3"><b>نوبت آنلاین</b><span>رزرو در چند دقیقه</span></div>
    </div>
  )
}

export default function Home() {
  const [q, setQ] = useState('')
  const [openFaq, setOpenFaq] = useState(0)
  const nav = useNavigate()
  const found = useMemo(() => q.trim() ? doctors.filter(d => (d.name + d.spec).includes(q.trim())).slice(0, 4) : [], [q])
  return (
    <>
      <section className="hero">
        <div className="wrap hero-grid">
          <div className="hero-copy">
            <span className="kicker">بیمارستان تخصصی و فوق تخصصی امید</span>
            <h1>مراقبتی آرام،<br /><em>امیدی روشن</em> برای سلامت شما</h1>
            <p>تیم‌های تخصصی قلب، مغز و اعصاب، زنان، کودکان و ارتوپدی با نوبت‌دهی آنلاین، اورژانس شبانه‌روزی و همراهی در تمام مسیر درمان.</p>
            <form className="search glass" onSubmit={e => { e.preventDefault(); nav(`/doctors?q=${encodeURIComponent(q)}`) }}>
              <input value={q} onChange={e => setQ(e.target.value)} placeholder="نام پزشک یا تخصص را جست‌وجو کنید…" aria-label="جست‌وجوی پزشک" />
              <button className="btn btn-primary" type="submit">جست‌وجو</button>
              {found.length > 0 && (
                <div className="search-results">
                  {found.map(d => <Link key={d.id} to={`/appointment?doctor=${d.id}`}>{d.name}<small>{d.spec}</small></Link>)}
                </div>
              )}
            </form>
            <div className="chips">
              {['قلب', 'زنان', 'کودکان', 'ارتوپدی', 'مغز و اعصاب'].map(c => <button key={c} onClick={() => nav(`/doctors?q=${encodeURIComponent(c)}`)}>{c}</button>)}
            </div>
            <div className="hero-cta">
              <Link to="/appointment" className="btn btn-primary big">رزرو نوبت آنلاین</Link>
              <Link to="/departments" className="btn btn-ghost big">مشاهده بخش‌ها</Link>
            </div>
          </div>
          <HeroArt />
        </div>
        <div className="wrap">
          <div className="stats glass">
            {stats.map(s => <div key={s.label}><b>{s.num}</b><span>{s.label}</span></div>)}
          </div>
        </div>
      </section>

      <BodyMap />

      <section className="section wrap">
        <SectionHead kicker="بخش‌های درمانی" title="تخصصی برای هر نیاز درمانی" sub="بیش از ۳۰ بخش تخصصی و فوق تخصصی با تیم‌های مجرب و تجهیزات روز" />
        <div className="grid g4">{departments.map((d, i) => <Reveal key={d.slug} delay={i * 60}><DeptCard d={d} /></Reveal>)}</div>
      </section>

      <section className="section wrap">
        <SectionHead kicker="پزشکان منتخب" title="پزشکان بیمارستان امید" sub="داده نمونه — برای رزرو، پزشک را انتخاب کنید" />
        <div className="grid g4">{doctors.slice(0, 4).map((d, i) => <Reveal key={d.id} delay={i * 60}><DoctorCard d={d} /></Reveal>)}</div>
        <div className="center"><Link to="/doctors" className="btn btn-ghost">همه پزشکان ←</Link></div>
      </section>

      <section className="section wrap">
        <SectionHead kicker="خدمات آنلاین" title="بدون مراجعه حضوری، کارتان انجام می‌شود" />
        <div className="grid g3">
          {services.map((s, i) => (
            <Reveal key={s.name} delay={i * 60}>
              <Link to={s.to} className="glass card service-card">
                <span className="icon3d soft">{s.icon}</span>
                <h3>{s.name}</h3><p>{s.desc}</p><span className="card-meta">شروع ←</span>
              </Link>
            </Reveal>
          ))}
        </div>
      </section>

      <section className="section wrap">
        <SectionHead kicker="آموزش سلامت" title="مقالات پزشکی بیمارستان" sub="راهنمای ساده و معتبر برای تصمیم بهتر در سلامت" />
        <div className="grid g3">{articles.slice(0, 3).map((a, i) => <Reveal key={a.slug} delay={i * 60}><ArticleCard a={a} /></Reveal>)}</div>
        <div className="center"><Link to="/articles" className="btn btn-ghost">همه مقالات ←</Link></div>
      </section>

      <section className="section wrap">
        <SectionHead kicker="تجربه بیماران" title="بیماران ما چه می‌گویند؟" />
        <div className="grid g3">
          {testimonials.map((t, i) => (
            <Reveal key={t.name} delay={i * 60}>
              <figure className="glass card quote"><div className="stars">★★★★★</div><blockquote>{t.text}</blockquote><figcaption>{t.name} · {t.dept}</figcaption></figure>
            </Reveal>
          ))}
        </div>
      </section>

      <section className="section wrap narrow">
        <SectionHead kicker="پرسش‌های متداول" title="پاسخ پرسش‌های شما" />
        <div className="faq">
          {faqs.map((f, i) => (
            <div key={f.q} className={`glass faq-item ${openFaq === i ? 'open' : ''}`}>
              <button onClick={() => setOpenFaq(openFaq === i ? -1 : i)} aria-expanded={openFaq === i}>{f.q}<span>{openFaq === i ? '−' : '+'}</span></button>
              {openFaq === i && <p>{f.a}</p>}
            </div>
          ))}
        </div>
      </section>

      <section className="wrap">
        <Reveal className="cta glass">
          <div><h2>برای سلامتی‌تان همین امروز قدم بردارید</h2><p>نوبت آنلاین بگیرید یا با اورژانس شبانه‌روزی تماس بگیرید.</p></div>
          <div className="cta-actions"><Link to="/appointment" className="btn btn-primary big">رزرو نوبت</Link><a href="tel:+982100000000" className="btn btn-ghost big">⚡ اورژانس</a></div>
        </Reveal>
      </section>
    </>
  )
}
