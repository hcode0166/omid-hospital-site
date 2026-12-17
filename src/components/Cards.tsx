import { Link } from 'react-router-dom'
import type { departments, doctors, articles } from '../data/site'
import { OrganArt, type OrganKind } from './Organ'

export function DeptCard({ d }: { d: typeof departments[number] }) {
  return (
    <Link to={`/departments/${d.slug}`} className="glass card dept-card">
      {'organ' in d && d.organ
        ? <span className="organ-badge"><OrganArt organ={d.organ as OrganKind} /></span>
        : <span className="icon3d" style={{ background: `linear-gradient(145deg, ${d.color}, ${d.color}99)`, boxShadow: `0 14px 28px -8px ${d.color}88, inset 0 2px 3px #ffffffaa` }}>{d.icon}</span>}
      <h3>{d.name}</h3>
      <p>{d.desc}</p>
      <span className="card-meta">{d.doctors} پزشک متخصص ←</span>
    </Link>
  )
}

export function DoctorCard({ d }: { d: typeof doctors[number] }) {
  return (
    <article className="glass card doctor-card">
      <div className="avatar" style={{ background: `linear-gradient(150deg, hsl(${d.hue} 85% 78%), hsl(${d.hue + 40} 80% 62%))` }}>{d.initials}</div>
      <h3>{d.name}</h3>
      <p className="spec">{d.spec}</p>
      <p className="muted small">روزهای حضور: {d.days}</p>
      <div className="doctor-meta"><span>★ {d.rating}</span><span>{d.visits} ویزیت</span></div>
      <Link to={`/appointment?doctor=${d.id}`} className="btn btn-soft">رزرو نوبت</Link>
    </article>
  )
}

export function ArticleCard({ a }: { a: typeof articles[number] }) {
  return (
    <Link to={`/articles/${a.slug}`} className="glass card article-card">
      <div className="article-art" style={{ background: `linear-gradient(140deg, hsl(${a.hue} 90% 88%), hsl(${a.hue + 50} 85% 72%))` }}>
        <span className="chip">{a.cat}</span>
        <i className="art-orb" />
      </div>
      <h3>{a.title}</h3>
      <p>{a.excerpt}</p>
      <span className="card-meta">{a.date} · مطالعه {a.read} ←</span>
    </Link>
  )
}
