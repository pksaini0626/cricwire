# Prompt for Antigravity: Fix UI/UX Issues in CricWire

## Context
This is a Laravel 11 + Livewire 3 cricket live scores app (CricWire) with a dark theme (#070B12 background, amber #F59E0B accent). The codebase uses Tailwind CSS, Alpine.js, and Filament for admin. Key pages: Live Scores (home), Match Detail, Schedule, News, Polls, Games, Series.

## Systematic UI/UX Issues to Fix

### 1. Design Token System (Critical)
- **Problem**: Hardcoded colors everywhere (`bg-[#111B2B]`, `text-amber-400`, `border-[#253248]`) instead of CSS custom properties
- **Fix**: Define all colors in `:root` / `[data-theme="dark"]` in `resources/css/app.css` and use `var(--cp-panel)`, `var(--cp-accent)`, etc. throughout
- **Files**: `resources/css/app.css`, `resources/css/theme.css`, all Blade views

### 2. Spacing & Typography Scale
- **Problem**: Inconsistent spacing (`p-3.5`, `p-4`, `px-3.5`, `py-2.5`), mixed font sizes (`text-xs`, `text-[11px]`, `text-sm`)
- **Fix**: Create a spacing/typography scale in Tailwind config (`tailwind.config.js`) and use consistent tokens
- **Tokens**: `space-1` through `space-8`, `text-xs`/`text-sm`/`text-base`/`text-lg`/`text-xl` only

### 3. Component Library Extraction
- **Problem**: Repeated patterns (match cards, stat pills, buttons, tables) copied across 15+ Blade files
- **Fix**: Extract to reusable Blade components in `resources/views/components/`:
  - `match-card.blade.php` (used in home, schedule, match-detail)
  - `stat-pill.blade.php` (live indicator, format badges, RR/RRR)
  - `data-table.blade.php` (batters/bowlers tables)
  - `section-card.blade.php` (rounded-2xl bg-[#111B2B] border pattern)
  - `nav-tab.blade.php` (commentary/scorecard/info tabs)

### 4. Accessibility (WCAG 2.1 AA)
- **Missing**: `aria-labels` on icon-only buttons, `role="status"` on live regions, `aria-live="polite"` on score updates
- **Missing**: Focus visible states (`focus-visible:ring-2 focus-visible:ring-amber-400`)
- **Missing**: Semantic HTML (`<main>`, `<section>`, `<article>`, `<nav>`)
- **Missing**: Color contrast verification (some slate-400 on slate-900 fails 4.5:1)

### 5. Mobile-First Responsive Patterns
- **Problem**: Desktop-first with `md:`/`lg:` overrides; mobile bottom nav overlaps content (no `pb-24`/`pb-28` on all pages)
- **Fix**: Mobile-first breakpoints; ensure all pages have `pb-24 sm:pb-12` or similar for bottom nav clearance
- **Bottom Nav**: Add `safe-area-inset-bottom` support for notched devices

### 6. Live Data UX
- **Problem**: No skeleton loaders, jarring full-row updates, no optimistic UI
- **Fix**: Add `wire:loading` skeleton states; use `wire:target` for granular updates; add subtle `transition-colors` on score changes

### 7. Performance & Polish
- **Problem**: Large inline `<style>` blocks in Blade (match-detail has 100+ lines)
- **Fix**: Move to `resources/css/components/*.css` and import via Vite
- **Problem**: Unused CSS (duplicate `.cricket-page` styles in home vs schedule)
- **Fix**: Consolidate shared styles

## Specific File-Level Fixes

### `resources/views/livewire/pages/match-detail.blade.php`
- Move inline `<style>` to `resources/css/components/match-detail.css`
- Extract recent balls slider to `<x-recent-balls :balls="$recentBalls" />`
- Extract win probability to `<x-win-probability :data="$winProb" :teams="[$teamAShort, $teamBShort]" />`
- Extract batters/bowlers tables to `<x-player-table :players="$liveBatters" type="batting" />`
- Add `aria-live="polite"` to last ball display
- Fix typo: `text-amcsber-400` → `text-amber-400` (line ~140)

### `resources/views/livewire/pages/home-live-scores.blade.php`
- Move 300+ line `<style>` block to `resources/css/components/home-dashboard.css`
- Extract pinned matches, hero bar, match feed to components
- Add skeleton loaders for `wire:poll` updates
- Ensure `pb-28` for bottom nav clearance

### `resources/views/livewire/pages/schedule-page.blade.php`
- Consolidate duplicate styles with home page
- Add `aria-label` to category pills
- Fix pin/skip buttons: add `wire:click`, `aria-pressed`, loading states

### `resources/views/components/bottom-nav.blade.php`
- Add `env("APP_ENV") === "local"` check for debug info
- Support `safe-area-inset-bottom`: `pb-[env(safe-area-inset-bottom)]`
- Add `role="navigation" aria-label="Primary"`

### `resources/css/app.css`
```css
:root {
  --cp-bg: #070B12;
  --cp-panel: #111B2B;
  --cp-surface: #0D1422;
  --cp-line: #253248;
  --cp-muted: #64748B;
  --cp-text: #F8FAFC;
  --cp-accent: #F59E0B;
  --cp-live: #EF233C;
  --cp-success: #22C55E;
  --cp-warning: #FBBF24;
  --cp-error: #EF4444;
  --cp-radius: 12px;
  --cp-radius-lg: 16px;
  --cp-transition: 150ms ease;
}
```

## Acceptance Criteria
1. Zero hardcoded hex colors in Blade files (all via `var(--cp-*)`)
2. All interactive elements have `focus-visible` styles
3. All icon-only buttons have `aria-label`
4. Live score regions have `aria-live="polite"`
5. Mobile bottom nav never overlaps content
6. No inline `<style>` blocks > 20 lines
7. Reusable components used in ≥3 places
8. Lighthouse Accessibility score ≥ 95

## How to Prompt Antigravity
> "Refactor CricWire's UI/UX per ANTIGRAVITY_UI_UX_PROMPT.md. Start with design tokens in CSS, then extract components, then fix accessibility. Work file-by-file, run tests after each change. Prioritize: 1) tokens, 2) components, 3) a11y, 4) mobile, 5) performance."
