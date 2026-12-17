import { useEffect, useState } from 'react'
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom'

const nav = [
  { to: '/', label: 'خانه' },
  { to: '/departments', label: 'بخش‌ها' },
  { to: '/doctors', label: 'پزشکان' },
  { to: '/services', label: 'خدمات آنلاین' },
  { to: '/articles', label: 'مقالات' },
  { to: '/contact', label: 'تماس' },
]

export function Reveal({ children, delay = 0, className = '' }: { children: React.ReactNode; delay?: number; className?: string }) {
  const [ref, setRef] = useState<HTMLDivElement | null>(null)
  const [shown, setShown] = useState(false)
  useEffect(() => {
    if (!ref) return
    const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { setShown(true); io.disconnect() } }, { threshold: 0.05, rootMargin: '120px' })
    io.observe(ref)
    return () => io.disconnect()
  }, [ref])
  return <div ref={setRef} className={`reveal ${shown ? 'in' : ''} ${className}`} style={{ transitionDelay: `${delay}ms` }}>{children}</div>
}

export function SectionHead({ kicker, title, sub }: { kicker: string; title: string; sub?: string }) {
  return (
    <Reveal className="sec-head">
      <span className="kicker">{kicker}</span>
      <h2>{title}</h2>
      {sub && <p>{sub}</p>}
    </Reveal>
  )
}

export default function Layout() {
  const [open, setOpen] = useState(false)
  const loc = useLocation()
  useEffect(() => { setOpen(false); window.scrollTo({ top: 0 }) }, [loc.pathname])
  return (
    <div className="app">
      <div className="bg-orbs" aria-hidden="true"><i className="o1" /><i className="o2" /><i className="o3" /></div>
      <header className="header">
        <div className="wrap header-in">
          <Link to="/" className="brand">
            <img className="brand-logo" src={`${import.meta.env.BASE_URL}omid-hospital-logo.svg`} alt="لوگوی بیمارستان امید" />
            <span className="brand-text"><b>بیمارستان امید</b><small>تخصصی و فوق تخصصی</small></span>
          </Link>
          <nav className="nav" aria-label="ناوبری اصلی">
            {nav.map(n => <NavLink key={n.to} to={n.to} end={n.to === '/'} className={({ isActive }) => isActive ? 'on' : ''}>{n.label}</NavLink>)}
          </nav>
          <div className="header-actions">
            <a className="btn btn-ghost emergency" href="tel:+982100000000">⚡ اورژانس</a>
            <Link className="btn btn-primary" to="/appointment">نوبت‌دهی</Link>
            <button className="burger" aria-label="منو" aria-expanded={open} onClick={() => setOpen(!open)}>{open ? '✕' : '☰'}</button>
          </div>
        </div>
        {open && (
          <nav className="drawer" aria-label="منوی موبایل">
            {nav.map(n => <NavLink key={n.to} to={n.to} end={n.to === '/'}>{n.label}</NavLink>)}
            <Link to="/appointment" className="btn btn-primary">نوبت‌دهی آنلاین</Link>
            <a href="tel:+982100000000" className="btn btn-ghost">⚡ تماس اورژانس</a>
          </nav>
        )}
      </header>
      <main><Outlet /></main>
      <footer className="footer">
        <div className="wrap footer-grid">
          <div>
            <Link to="/" className="brand"><img className="brand-logo footer-logo" src={`${import.meta.env.BASE_URL}omid-hospital-logo.svg`} alt="لوگوی بیمارستان امید" /><span className="brand-text"><b>بیمارستان امید</b><small>مراقبت، امید و سلامت</small></span></Link>
            <p className="muted">نمونه طراحی — داده‌ها نمونه‌اند و به سایت واقعی وصل نیست.</p>
          </div>
          <div><h4>دسترسی سریع</h4>{nav.map(n => <Link key={n.to} to={n.to}>{n.label}</Link>)}</div>
          <div><h4>خدمات بیمار</h4><Link to="/appointment">نوبت‌دهی</Link><Link to="/services">جواب آزمایش</Link><Link to="/services">تصویربرداری</Link><Link to="/contact">صدای بیمار</Link></div>
          <div><h4>تماس</h4><p>تهران، خیابان نمونه، پلاک ۱۲۳</p><p dir="ltr">۰۲۱-۰۰۰۰ ۰۰۰۰</p><p>اورژانس: شبانه‌روزی</p></div>
        </div>
        <div className="wrap footer-base">© ۱۴۰۵ بیمارستان امید — نمونه طراحی سندباکس</div>
      </footer>
      <nav className="dock" aria-label="دسترسی سریع موبایل">
        <Link to="/appointment">▣<span>نوبت</span></Link>
        <Link to="/doctors">☺<span>پزشکان</span></Link>
        <a href="tel:+982100000000" className="dock-em">⚡<span>اورژانس</span></a>
        <Link to="/services">◈<span>آزمایش</span></Link>
        <Link to="/contact">✎<span>تماس</span></Link>
      </nav>
    </div>
  )
}
