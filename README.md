# سایت بیمارستان امید — نمونه سندباکس

پروژه واقعی چندفایلی React + Vite + TypeScript، فارسی و راست‌چین با فونت وزیرمتن.
الهام سبکی از مدل Vibrant در motionsites.ai (کلینیک آرام، هیروی سه‌بعدی شفاف، پالت لاوندر/صورتی/آبی) — طراحی اصل است و کپی نیست.
داده‌ها نمونه‌اند و به سایت واقعی وصل نیست.

## اجرا

```bash
npm install
npm run dev      # توسعه: http://localhost:5173
npm run build    # خروجی production در dist/
npm run preview  # پیش‌نمایش خروجی build
```

## صفحه‌ها

- `/` صفحه اصلی پریمیوم موشن‌دار
- `/doctors` پزشکان با جست‌وجو و فیلتر بخش
- `/departments` و `/departments/:slug` بخش‌ها و جزئیات هر بخش
- `/appointment` نوبت‌دهی با اعتبارسنجی و کد پیگیری نمونه
- `/articles` و `/articles/:slug` مقالات آموزش سلامت
- `/services` خدمات آنلاین، تعرفه و بیمه
- `/contact` تماس و صدای بیمار

## ساختار

- `src/data/site.ts` داده‌های نمونه
- `src/components/` چیدمان، هدر/فوتر و کارت‌ها
- `src/pages/` صفحه اصلی و صفحه‌های داخلی
- `src/styles.css` سیستم طراحی شیشه‌ای و موشن
