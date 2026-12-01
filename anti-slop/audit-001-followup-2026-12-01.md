# UI audit 001 follow-up

Date: 2026-12-01

All approved findings from `audit-001-2026-12-01.md` were implemented.

## Changes by module

### 1. Public SPMB

- Shortened the default pathway descriptions in `resources/js/Pages/Welcome.jsx`.
- Added `resources/js/Components/isRegistrationStatusOpen.js` to handle boolean, numeric, and common text status values.
- Disabled registration CTAs in the public header, hero fallback, program cards, pathway cards, and the final registration action when registration is unavailable. The controls use the label “Pendaftaran Ditutup” and disabled styling.
- Kept custom CMS slide destinations active so existing CMS links are preserved.

### 2. Auth/Register

- Added tabular number styling to NIK, NISN, and phone fields in `resources/js/Pages/Auth/Register.jsx`, and the identifier field in `resources/js/Pages/Auth/Login.jsx`.
- Kept registration form submission and backend behavior unchanged.

### 3. Dasbor, admin, guru, and shared components

- Updated the Tailwind blue-family aliases to use a navy scale based on the DESIGN.md palette. This applies to existing blue and indigo utilities across the pages and components without changing their data or routes.
- Set tabular numeric figures for page text and form controls in `resources/css/app.css`; added an explicit numeric style to the shared KPI value.
- Updated shared primary, secondary, and navigation controls to use navy and gold tokens.
- Kept existing `overflow-x-auto` wrappers on data tables. Print-document tables remain unchanged to preserve their print layouts.

## Files changed

- `resources/js/Pages/Welcome.jsx`
- `resources/js/Pages/Auth/Register.jsx`
- `resources/js/Pages/Auth/Login.jsx`
- `resources/js/Components/PublicSiteHeader.jsx`
- `resources/js/Components/PrimaryButton.jsx`
- `resources/js/Components/SecondaryButton.jsx`
- `resources/js/Components/NavLink.jsx`
- `resources/js/Components/StatisticCard.jsx`
- `resources/js/Components/isRegistrationStatusOpen.js`
- `resources/css/app.css`
- `tailwind.config.js`

## Verification

- `npm run build`: passed, 1,080 modules transformed.
- The built CSS contains the tabular numeric rule and navy-mapped blue-family utilities.
- The shared browser page resolves to the separate `smk-yapesdai.test` app, whose page reports a MySQL-backed request failure (HTTP 500). It was not used to claim visual or click-through verification for this workspace.
