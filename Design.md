cat << 'EOF' > DESIGN.md
# Design System — SIAKAD YAPESDAI (`yapesdai.online`)

## 1. Visual Aesthetic & Brand Identity
- **Style:** Clean, formal, minimalist iOS/macOS-inspired interface tailored for multi-unit educational institutions (SMK Al Mu'allim Kesugihan, Ponpes Al Fiel Kesugihan, MTs/Wustho, MA/Ulya).
- **Brand Palette:**
  - Primary Brand Header & Actions: Deep Navy (`#0B3B78` / `blue-900`) paired with Gold/Amber accents (`#FACC15` / `amber-400`) for primary CTAs and active tab indicators.
  - Base Canvas: `#F8FAFC` (`slate-50`) with crisp solid white cards (`#FFFFFF`, `border-slate-200`).
  - Text Contrast: `#0F172A` (`slate-900`) for primary headings/data and `#475569` (`slate-600`) for secondary descriptions.
- **Anti-Slop Rules:**
  - STRICTLY NO generic AI purple/indigo gradients (`from-purple-*`, `to-indigo-*`) or neon glow shadows.
  - STRICTLY NO decorative sparkle (`✨`), rocket (`🚀`), or random emojis inside UI labels, buttons, or headings.
  - Use modular tab switching (`activeTab`) and compact card grids to avoid excessive vertical scrolling.

## 2. Hero Slider & Art-Directed Images
- **3-Tier Portrait Hero Images:** Hero slide images use custom 3-tier vertical compositions (top, middle, bottom). Preserve `bg-cover bg-center` / `object-cover object-center` ratios so desktop views crop cleanly to the center tier while mobile views display the full vertical composition.
- **Readability & Navigation:**
  - Apply a smooth dark gradient overlay (`bg-gradient-to-t from-slate-950/90 via-slate-900/60 to-slate-900/35`) over hero images so white titles and gold kickers stay sharp across bright photo areas.
  - Hide prev/next slider arrows on mobile (`hidden md:flex`) so they never overlap hero headings on narrow screens; rely on touch swipe and pagination dots on mobile.

## 3. Typography & Semantic Badges
- **Numbers & Data:** Always apply `tabular-nums` on NISN, student counts, Rupiah fee amounts, attendance totals, and report card grades (`KKM 75`).
- **Status Badges:**
  - Success / Tuntas / Dibuka / Lunas: `bg-emerald-50 text-emerald-700 border-emerald-200`
  - Warning / Cicilan / Belum Lengkap: `bg-amber-50 text-amber-700 border-amber-200`
  - Danger / Belum Tuntas (Under KKM 75) / Tunggakan: `bg-rose-50 text-rose-700 border-rose-200`
  - Info / Jenjang Badge: `bg-sky-50 text-sky-700 border-sky-200`

## 4. Mobile Responsiveness & A4 Print Isolation
- **Navigation & Tables (`antislop-layoutmobile`):**
  - Keep mobile navigation labels concise (`text-xs sm:text-sm`) with proper spacing so menu links never clip against CTA buttons.
  - Wrap every admin/teacher data table in `overflow-x-auto` with `whitespace-nowrap` on compact cells to prevent horizontal page overflow on mobile.
- **A4 Print Views (Rapor Umum, Rapor Kepesantrenan, Kartu Login):**
  - Strictly isolate print styles inside `@media print` (`bg-white text-black shadow-none`) so UI updates never alter A4 margins, watermarks, or signature blocks.
EOF
## 5. Sticky Header & Scroll Offset
- **Zero Header Overlap:** Every page below the sticky/fixed navigation header must reserve sufficient top padding (pt-*) and anchor targets (#beranda, #program, etc.) must include matching scroll-mt-* offsets so clicking nav links never hides content or unit tabs underneath the header on either desktop or mobile.

## 6. Automated Self-Audit Rules (Zero Manual Prompting)
Whenever asked to audit any page, automatically inspect and fix these without waiting for user hints:
- **Hero & Carousel Controls:** Ensure prev/next arrows (left-4 / ight-4) never touch or sit within 16px of hero text blocks on desktop, and remain hidden on mobile (hidden md:flex).
- **Auth & Registration Cards (/login, /register):** Use compact vertical spacing (py-2, space-y-3) or a clean 2-column grid on desktop (md:grid-cols-2) for long forms so the submit button stays visible without excessive scrolling.
- **Admin Dashboard & Data Tables:** Preserve clean card metrics (	abular-nums), keep sidebar navigation collapsible on mobile, and wrap all tables in overflow-x-auto.
