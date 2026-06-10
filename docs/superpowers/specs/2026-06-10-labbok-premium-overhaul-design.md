# LABBOK Premium Overhaul — Design Spec

**Date:** 2026-06-10  
**Approach:** Atmospheric Depth (Approach A) — upgrade every existing section in place, add two new sections, deepen all interactions. No structural HTML skeleton changes.  
**Goal:** Make the site feel like a warm organic luxury brand (Santa Maria Novella / Susanne Kaufmann tier).

---

## 1. Global Polish

### Typography
- Section heading `h2` inside `.section-head`: increase from `38px` → `52px`
- `.section-head p` subtitle: increase from default → `17px`
- All changes are additive CSS overrides — existing breakpoints handle mobile scaling

### Color Tokens (new additions to `:root`)
```css
--gold-deep: #8b6914;      /* richer contrast accent */
--cream-warm: #f5ede0;     /* warm section backgrounds */
```

### Grain Texture
- Add a reusable `.texture` CSS class using an SVG `feTurbulence` noise filter applied as a `::before` pseudo-element
- Applied to: `.about`, `.news`, `.ritual` (new section), `.ingredients` (new section)
- Opacity: 0.04 — barely visible, adds tactile warmth

---

## 2. Hero Overhaul

### Botanical Leaves
- Add 3 more `.leaf` spans (on top of the existing 2) at varying sizes: 22px, 64px, 80px
- Positions: top-right, bottom-left, center-right — staggered `animation-delay` and `animation-duration`
- All use the existing leaf SVG path and `.leaf` CSS class

### Medallion Rings
- Add two `::before`/`::after` pseudo-rings on `.medallion`:
  - Outer ring: 105% size, 1px solid `rgba(184,154,104,0.25)`, `spinSlow 60s linear infinite`
  - Middle ring: 97% size, 1px solid `rgba(184,154,104,0.18)`, `spinSlow 45s linear infinite reverse`
- Existing dashed ring stays as innermost

### Typography
- `.hero h1` / `#heroText h1`: increase to `72px` on desktop (`font-size: clamp(42px, 6vw, 72px)` for fluid scaling)
- Add a `<hr class="hero-rule">` between eyebrow and headline: `1px solid var(--gold)`, `width: 60px`, `margin: 12px 0`

### Scrim Refinement
- Strengthen left gradient stop: `rgba(250,248,244,.95)` (was `.9`)

### Wave Divider
- At the bottom of `.hero`, insert a `<div class="hero-wave">` containing an inline SVG wave shape in `--cream-warm`
- Height: 80px, `position: absolute; bottom: -1px; left: 0; right: 0; z-index: 3`

---

## 3. "The Ritual" Section (NEW)

**Inserted between:** hero and categories grid (`#categories`)  
**ID:** `ritual`  
**Background:** `var(--cream-warm)` + `.texture` overlay

### Header
```
Eyebrow: "THE PROCESS"
Heading: "From earth to skin,
          with intention."  ← second line in Fraunces italic, color: --gold-dark
```

### Three Process Cards
Layout: `grid-template-columns: repeat(3, 1fr)`, `gap: 32px`

| Step | Label | Icon (SVG) | Description |
|------|-------|-----------|-------------|
| 01 | Harvest | Leaf / botanical | Wildcrafted and organic botanicals, sourced from trusted growers across the Mediterranean. |
| 02 | Craft | Mortar & pestle | Cold-processed in small batches in our Athens atelier, preserving every active compound. |
| 03 | Ritual | Open hands | Applied with intention. Each formula is designed to become a moment of daily self-care. |

### Card anatomy
- Faint watermark step number (`01` etc.) in `128px` Fraunces, `rgba(156,128,82,0.08)`, positioned `absolute bottom-right`
- SVG icon: `48px`, `var(--gold-dark)`
- Heading: Fraunces italic 22px
- Description: Inter 14px, `var(--muted)`

### Connectors
- A `<div class="ritual-connector">` between cards on desktop: `1px dashed var(--gold-light)`, `width: 100%`, centered vertically — hidden below 900px

### Scroll reveal
- Each card gets `.reveal` with `--d: 0ms`, `150ms`, `300ms`

---

## 4. Product Cards

### Background
```css
.card { background: linear-gradient(160deg, #fff, #faf5ec); }
```

### Border radius
```css
.card, .card .thumb { border-radius: 22px; }
```

### Product name font
```css
.card h3 { font-family: var(--serif); font-size: 16px; }
```

### Scent & Texture reveal
- New optional field `hint` in `products.js` per product (e.g. `"Light, floral · fast-absorbing"`)
- New element inside `.card .thumb`:
  ```html
  <div class="card-hint">{{ product.hint }}</div>
  ```
- CSS: fades up from bottom of thumbnail on hover, above `.quick`, below opacity `0` → `1`
- If `hint` is empty/undefined, element is not rendered

### Add button
- Replace `<button class="add-mini">+</button>` with:
  ```html
  <button class="add-mini">Add</button>
  ```
- CSS: `width: auto; min-width: 72px; height: 36px; border-radius: 18px; font-size: 11px; letter-spacing: 1px; text-transform: uppercase; padding: 0 16px`

### Hover shadow & border
```css
.card:hover {
  box-shadow: 0 28px 56px rgba(38,36,33,.14);
  border-color: rgba(184,154,104,.5);
}
```

---

## 5. "From Nature" Ingredient Spotlight (NEW)

**Inserted between:** categories grid and the products/new-in section  
**ID:** `ingredients`  
**Background:** `var(--bg)`

### Header
```
Eyebrow: "PURE INGREDIENTS"
Heading: "Nature, distilled."
```

### Four Ingredient Cards
Layout desktop: `grid-template-columns: repeat(4, 1fr)`, `gap: 20px`  
Layout mobile: horizontal scroll-snap, `grid-auto-flow: column`, `grid-auto-columns: 72vw`

| Ingredient | Gradient | Descriptor |
|-----------|----------|-----------|
| Argan Oil | `#e8d5a3 → #c9a96e` | Cold-pressed · Moroccan origin |
| Rosehip | `#e8c4b8 → #c4857a` | Wild-harvested · Chilean Andes |
| Lavender | `#d4cce8 → #9e8fc4` | Steam-distilled · Provençal fields |
| Aloe Vera | `#c8dfc8 → #8ab88a` | Organic · sun-ripened |

### Card anatomy
- Aspect ratio: `2/3` (tall and narrow)
- Border-radius: `20px`
- Botanical SVG illustration: centered, `80px`, monochrome white at `60%` opacity
- Ingredient name: Fraunces italic `32px`, white, bottom of card
- Descriptor: Inter `12px`, `rgba(255,255,255,0.75)`, below name

### Hover state
- Lifts `8px`, botanical SVG scales to `1.08x`
- Description overlay fades in: a `2-3 line` benefit text in white over a darkened gradient base (`rgba(0,0,0,0.2)` added to bottom half)

### Botanical SVGs
Simple line-art paths, inline SVG, one per ingredient. White stroke, `stroke-width: 1.2`, no fill.

---

## 6. About & Brand Film

### About section
- Padding: `78px 0` → `120px 0`
- Image panel gradient: `linear-gradient(135deg, #e8d9c0, #c9b486)`
- Add botanical watermark SVG at `15%` opacity as `::before` on `.about-img`
- Pull quote added above `.pillars`:
  ```html
  <p class="pull-quote">"Every drop is a promise to the earth."</p>
  ```
  CSS: Fraunces italic `22px`, `var(--gold-dark)`, `text-align: center`, `margin: 24px 0`

### Brand film section
- Film frame inner glow: add `box-shadow: inset 0 0 0 8px rgba(184,154,104,0.12)` alongside existing shadow
- Background gradient deepens: `linear-gradient(160deg, #ede3d2, #f5ede0)`
- Film points list gap: `13px` → `18px`

---

## 7. Footer

### Background
```css
footer { background: #1a1713; }
```

### Botanical header strip
- `<div class="foot-botanical">` inserted as first child of `<footer>`
- Full-width inline SVG: thin branch/leaf line art, gold at `20%` opacity, `height: 60px`

### Brand column additions
- Below logo: `<p class="foot-craft">Crafted in Athens · Est. 2020</p>` — small-caps, `var(--gold)`, `11px`
- Below that: `<p class="foot-trust">Trusted by 2,400+ customers across Albania</p>` — `var(--muted)`, `12px`

### Link hover
```css
footer a:hover {
  color: #fff;
  text-decoration: underline;
  text-underline-offset: 3px;
  text-decoration-color: var(--gold);
  transform: translateX(3px);
}
```

### Bottom bar
- Thin top border: `#2e2a25`
- Add a small inline leaf SVG (16px) centered between copyright text and policy links

---

## 8. Global Micro-interactions

### Scroll progress bar
- `<div id="scrollBar">` inserted as first child of `<body>`, before `.promo`
- CSS: `position: fixed; top: 0; left: 0; height: 2px; background: var(--gold); z-index: 200; width: 0%; transition: width 0.1s linear`
- JS: `window.addEventListener('scroll', () => { const pct = scrollY / (document.body.scrollHeight - innerHeight) * 100; scrollBar.style.width = pct + '%' })`

### Staggered reveal
- On `DOMContentLoaded`, find all `.reveal` elements that are direct children of grid/flex containers
- Auto-assign `style="--d: ${index * 80}ms"` if `--d` is not already set manually
- Avoids overriding any manually set delays

### Button ripple on click
- Existing `.btn::after` shine animation: add `onclick` trigger via JS that briefly re-applies the animation class
- Affects all `.btn` elements

### Cursor highlight extension
- The existing `mousemove` handler that sets `--gx/--gy` on `.card` elements: extend to also apply to `.cat-tile` and `.ingredient-card` (new class on ingredient cards)

### Language switch fade
- Wrap `i18n` text-swap logic in a 150ms CSS transition: `opacity 0 → 1` on `body` or a wrapper `#i18n-root`

### Reduced-motion
- All new animations and transitions are wrapped in `@media (prefers-reduced-motion: no-preference)` or use the existing `prefers-reduced-motion: reduce` override block

---

## Files Changed

| File | Change type |
|------|------------|
| `index.html` | Primary — CSS additions, new HTML sections, JS additions |
| `products.js` | Add optional `hint` field to each product object |

No new files required. No build step. No dependencies added.

---

## Out of Scope

- Checkout flow UI (separate concern)
- Admin panel styling
- Legal pages
- Supabase logic / backend
