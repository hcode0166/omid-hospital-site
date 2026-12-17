import { useState } from 'react'
import { Link } from 'react-router-dom'
import { departments, doctors } from '../data/site'
import { DoctorCard } from './Cards'
import { OrganArt, type OrganKind } from './Organ'
import { Reveal, SectionHead } from './Layout'

// ترتیب از بالا به پایین بدن: مغز، چشم و بینی، ریه، قلب، کبد، کلیه، ستون فقرات
const bodyOrder: { organ: OrganKind; slug: string; label: string; top: string; side: string }[] = [
  { organ: 'brain', slug: 'neurology', label: 'مغز و اعصاب', top: '10%', side: '50%' },
  { organ: 'eye', slug: 'ophthalmology', label: 'چشم', top: '23%', side: '34%' },
  { organ: 'nose', slug: 'ent-nose', label: 'بینی و عمل بینی', top: '23%', side: '66%' },
  { organ: 'lungs', slug: 'pulmonology', label: 'ریه', top: '36%', side: '50%' },
  { organ: 'heart', slug: 'cardiology', label: 'قلب', top: '49%', side: '50%' },
  { organ: 'liver', slug: 'hepatology', label: 'کبد', top: '62%', side: '38%' },
  { organ: 'kidney', slug: 'nephrology', label: 'کلیه', top: '62%', side: '64%' },
  { organ: 'spine', slug: 'orthopedics', label: 'ستون فقرات و ارتوپدی', top: '78%', side: '50%' },
]

export default function BodyMap() {
  const [selected, setSelected] = useState(bodyOrder[0])
  const dept = departments.find(d => d.slug === selected.slug)
  const docs = doctors.filter(d => d.dept === selected.slug)
  return (
    <section className="section wrap" id="body-map">
      <SectionHead kicker="انتخاب تخصص با نقشه بدن" title="روی اندام مورد نظر بزنید" sub="از مغز تا ستون فقرات؛ هر اندام را انتخاب کنید تا پزشک متخصص همان بخش را ببینید" />
      <div className="body-map-grid">
        <Reveal className="glass body-map">
          <svg className="body-silhouette" viewBox="0 0 300 640" aria-hidden="true">
            <defs>
              <linearGradient id="body-g" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stopColor="#dbeafe" stopOpacity=".8" />
                <stop offset=".55" stopColor="#ede9fe" stopOpacity=".65" />
                <stop offset="1" stopColor="#ffe4ec" stopOpacity=".7" />
              </linearGradient>
            </defs>
            <circle cx="150" cy="62" r="46" fill="url(#body-g)" stroke="#fff" strokeWidth="2" />
            <path d="M118 104c-34 10-52 34-56 78l-10 150c-2 26 34 30 40 4l16-118v300c0 30 40 30 40 0V392h4v126c0 30 40 30 40 0V218l16 118c6 26 42 22 40-4l-10-150c-4-44-22-68-56-78-18 12-46 12-64 0z"
              fill="url(#body-g)" stroke="#fff" strokeWidth="2" strokeLinejoin="round" />
          </svg>
          {bodyOrder.map(item => (
            <button key={item.organ} type="button"
              className={`organ-hotspot ${selected.organ === item.organ ? 'on' : ''}`}
              style={{ top: item.top, insetInlineStart: item.side }}
              onClick={() => setSelected(item)}
              aria-pressed={selected.organ === item.organ}
              aria-label={`انتخاب تخصص ${item.label}`}>
              <OrganArt organ={item.organ} />
              <span>{item.label}</span>
            </button>
          ))}
        </Reveal>
        <Reveal className="body-map-panel" delay={100}>
          <div className="glass body-map-head">
            <span className="organ-badge big"><OrganArt organ={selected.organ} /></span>
            <div>
              <span className="kicker">{selected.label}</span>
              <h3>{dept?.name}</h3>
              <p>{dept?.desc}</p>
              <Link to={`/departments/${selected.slug}`} className="card-meta">مشاهده بخش {dept?.name} ←</Link>
            </div>
          </div>
          {docs.length
            ? <div className="body-map-docs">{docs.map(d => <DoctorCard key={d.id} d={d} />)}</div>
            : <div className="glass empty">پزشک متخصص این بخش به‌زودی معرفی می‌شود.</div>}
        </Reveal>
      </div>
    </section>
  )
}
