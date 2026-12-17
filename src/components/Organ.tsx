export type OrganKind = 'brain' | 'eye' | 'nose' | 'lungs' | 'heart' | 'liver' | 'kidney' | 'spine'

const shapes: Record<OrganKind, { c1: string; c2: string; body: React.ReactNode }> = {
  brain: { c1: '#c3a6ff', c2: '#7c6cff', body: <>
    <path d="M50 18c-6-8-22-7-27 3C13 23 8 34 14 42c-6 8-2 20 8 23 2 9 14 13 22 8 4 3 12 3 16 0 8 5 20 1 22-8 10-3 14-15 8-23 6-8 1-19-9-21-5-10-21-11-27-3-1 2-3 2-4 0z" />
    <path className="organ-line" d="M52 22v52M34 34c6 2 6 8 0 11M70 34c-6 2-6 8 0 11M30 56c7-3 12 2 10 8M74 56c-7-3-12 2-10 8" />
  </> },
  eye: { c1: '#8ec5ff', c2: '#2563eb', body: <>
    <path d="M6 50C22 28 38 20 52 20s30 8 46 30c-16 22-32 30-46 30S22 72 6 50z" fillOpacity=".55" />
    <circle cx="52" cy="50" r="19" /><circle cx="52" cy="50" r="8" fill="#1d2440" fillOpacity=".85" />
    <circle cx="45" cy="42" r="4" fill="#fff" fillOpacity=".95" stroke="none" />
  </> },
  nose: { c1: '#ffd6a5', c2: '#ff8fab', body: <>
    <path d="M52 10c3 16 8 30 16 44 5 9 0 20-11 20H47c-11 0-16-11-11-20 8-14 13-28 16-44z" />
    <path className="organ-line" d="M40 62c4 4 8 4 12 0M56 62c4 4 8 4 12 0" />
    <path className="organ-spark" d="M82 24l2 6 6 2-6 2-2 6-2-6-6-2 6-2z" fill="#f5b942" stroke="none" />
  </> },
  lungs: { c1: '#a8ecff', c2: '#00b4d8', body: <>
    <path d="M52 14v24M52 30c-8 2-14 8-17 16" fill="none" strokeWidth="7" />
    <path d="M42 38c-14-4-26 8-27 26-1 15 8 24 20 22 8-1 12-8 12-18V48c0-5-2-9-5-10z" />
    <path d="M62 38c14-4 26 8 27 26 1 15-8 24-20 22-8-1-12-8-12-18V48c0-5 2-9 5-10z" />
  </> },
  heart: { c1: '#ff8fab', c2: '#ef476f', body: <>
    <path d="M52 88C28 68 14 55 14 38c0-12 9-20 20-20 8 0 15 4 18 11 3-7 10-11 18-11 11 0 20 8 20 20 0 17-14 30-38 50z" />
    <polyline className="organ-line light" points="24,50 40,50 46,38 55,62 61,50 80,50" />
  </> },
  liver: { c1: '#ffb703', c2: '#e76f51', body: <>
    <path d="M12 42c18-12 52-16 74-6 8 4 8 14 0 19-20 12-52 16-70 8-9-4-11-15-4-21z" />
    <path className="organ-line" d="M52 34c2 10 2 20-2 30M22 48c14 4 30 4 46-2" />
  </> },
  kidney: { c1: '#c77dff', c2: '#7b2cbf', body: <>
    <path d="M38 16c14 0 24 14 24 34S52 86 38 86c-12 0-20-10-20-22 0-8 4-13 4-20S18 36 18 28c0-7 8-12 20-12z" />
    <path d="M66 16c-14 0-24 14-24 34s10 36 24 36c12 0 20-10 20-22 0-8-4-13-4-20s4-8 4-16c0-7-8-12-20-12z" transform="translate(22 0) scale(.82 1)" />
    <path className="organ-line" d="M42 38c6 8 6 18 0 26" />
  </> },
  spine: { c1: '#8ec5ff', c2: '#4361ee', body: <>
    {[16, 32, 48, 64, 80].map(y => <g key={y}><rect x="34" y={y} width="36" height="11" rx="5" /><circle cx="28" cy={y + 5} r="4" /><circle cx="76" cy={y + 5} r="4" /></g>)}
  </> },
}

export function OrganArt({ organ, className = '' }: { organ: OrganKind; className?: string }) {
  const s = shapes[organ]
  const id = `og-${organ}`
  return (
    <svg viewBox="0 0 104 104" className={`organ-art organ-${organ} ${className}`} role="img" aria-label={organ}>
      <defs>
        <linearGradient id={id} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#ffffff" stopOpacity=".95" />
          <stop offset=".35" stopColor={s.c1} stopOpacity=".85" />
          <stop offset="1" stopColor={s.c2} stopOpacity=".92" />
        </linearGradient>
      </defs>
      <g fill={`url(#${id})`} stroke="#ffffff" strokeOpacity=".85" strokeWidth="2" strokeLinejoin="round" strokeLinecap="round">
        {s.body}
      </g>
      <ellipse className="organ-shine" cx="36" cy="26" rx="17" ry="8" fill="#fff" opacity=".55" transform="rotate(-24 36 26)" />
    </svg>
  )
}
