# LABBOK Premium Overhaul — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Transform LABBOK's existing storefront into a warm organic luxury experience matching the Santa Maria Novella / Susanne Kaufmann tier, through CSS upgrades, two new sections, richer interactions, and micro-animation polish.

**Architecture:** All changes live in `index.html` (CSS additions appended to the `<style>` block, HTML inserted at defined anchor points, JS appended before the closing `</script>`). `products.js` gets an optional `hint` field per product. No new files, no build step.

**Tech Stack:** Plain HTML5, CSS3, vanilla JS — Fraunces + Inter fonts already loaded. No dependencies added.

---

### Task 1: Global CSS tokens + grain texture

**Files:**
- Modify: `index.html` — append to end of `<style>` block (before `</style>`)

- [ ] **Step 1: Add new tokens and grain texture CSS**

Find `</style>` in `index.html` and insert immediately before it:

```css
  /* ── PREMIUM OVERHAUL: Global tokens ── */
  :root {
    --gold-deep: #8b6914;
    --cream-warm: #f5ede0;
  }
  .texture { position: relative; }
  .texture::before {
    content: "";
    position: absolute;
    inset: 0;
    opacity: 0.035;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
    pointer-events: none;
    z-index: 0;
  }
  .section-head h2 { font-size: 52px; }
  .section-head p { font-size: 17px; }
```

- [ ] **Step 2: Verify in browser**

Open `index.html` in a browser. All section headings (Shop, New In, Bestsellers, About) should be visibly larger. No layout breakage. DevTools `:root` should show `--gold-deep` and `--cream-warm`.

- [ ] **Step 3: Commit**

```bash
git add index.html
git commit -m "feat: add premium global CSS tokens and grain texture"
```

---

### Task 2: Hero overhaul CSS

**Files:**
- Modify: `index.html` — append to `<style>` block

- [ ] **Step 1: Add hero overhaul CSS**

Append after Task 1 additions, still before `</style>`:

```css
  /* ── PREMIUM OVERHAUL: Hero ── */
  #heroText h1 { font-size: clamp(42px, 6vw, 72px); }
  .hero-rule { border: none; border-top: 1px solid var(--gold); width: 60px; margin: 12px 0; }
  .hero-scrim { background: linear-gradient(115deg, rgba(250,248,244,.95), rgba(250,248,244,.45) 42%, rgba(250,248,244,.05) 70%, transparent); }
  .medallion::after {
    content: "";
    position: absolute;
    width: 105%;
    aspect-ratio: 1;
    border-radius: 50%;
    border: 1px solid rgba(184,154,104,.22);
    animation: spinSlow 60s linear infinite;
    pointer-events: none;
  }
  .medallion-ring2 {
    position: absolute;
    width: 97%;
    aspect-ratio: 1;
    border-radius: 50%;
    border: 1px solid rgba(184,154,104,.16);
    animation: spinSlow 45s linear infinite reverse;
    pointer-events: none;
  }
  .hero-wave {
    position: absolute;
    bottom: -1px;
    left: 0;
    right: 0;
    z-index: 3;
    line-height: 0;
  }
  .hero-wave svg { display: block; width: 100%; }
  @media(max-width:760px) { #heroText h1 { font-size: clamp(36px, 8vw, 44px); } }
```

- [ ] **Step 2: Verify CSS loaded**

Refresh browser. Hero h1 should be noticeably larger. No console errors.

- [ ] **Step 3: Commit**

```bash
git add index.html
git commit -m "feat: hero overhaul CSS — larger h1, medallion rings, wave divider"
```

---

### Task 3: Hero overhaul HTML

**Files:**
- Modify: `index.html` — hero section body and hero slide JS template

- [ ] **Step 1: Add three extra botanical leaves**

Find the two existing `<span class="leaf"...>` elements in the hero section. Add three more spans immediately after them, before `<div class="wrap grid">`:

```html
  <span class="leaf" style="width:80px;height:80px;top:12%;right:8%;--r:15deg;animation-duration:13s;animation-delay:1.2s">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M5 21c0-9 4-15 14-16C18 14 13 19 5 21z"/><path d="M5 21C9 15 13 12 18 10"/></svg>
  </span>
  <span class="leaf" style="width:28px;height:28px;top:60%;left:3%;--r:-10deg;animation-duration:10s;animation-delay:2s">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M5 21c0-9 4-15 14-16C18 14 13 19 5 21z"/><path d="M5 21C9 15 13 12 18 10"/></svg>
  </span>
  <span class="leaf" style="width:50px;height:50px;top:40%;right:22%;--r:40deg;animation-duration:15s;animation-delay:.3s">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M5 21c0-9 4-15 14-16C18 14 13 19 5 21z"/><path d="M5 21C9 15 13 12 18 10"/></svg>
  </span>
```

- [ ] **Step 2: Add medallion-ring2 inside .medallion**

Find `<div class="medallion">` and add `<div class="medallion-ring2"></div>` as its first child:

```html
<div class="medallion"><div class="medallion-ring2"></div><img id="heroMedImg" src="logo.png" alt="LABBOK"></div>
```

- [ ] **Step 3: Add hero-rule to the hero slide JS template**

Search in the `<script>` block for where `#heroText` innerHTML is set (search for `heroText.innerHTML`). Find the template string and insert `<hr class="hero-rule">` between the tag element and the `<h1>`. The modified template should look like:

```javascript
heroText.innerHTML = `<div class="hero-tag hero-slide">${t(slide.tag)}</div><hr class="hero-rule"><h1 class="hero-slide">${t(slide.h1)}</h1>...`
```

(Keep all existing attributes and content — only add `<hr class="hero-rule">` between the tag div and the h1.)

- [ ] **Step 4: Add wave divider at bottom of hero**

Find the closing `</section>` of `<section class="hero" id="home">`. Add the wave div immediately before it:

```html
  <div class="hero-wave">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 80" preserveAspectRatio="none">
      <path d="M0,40 C360,80 1080,0 1440,40 L1440,80 L0,80 Z" fill="#f5ede0"/>
    </svg>
  </div>
```

- [ ] **Step 5: Verify in browser**

Reload. Expect: 5 floating leaves, two extra concentric rings on the medallion, a gold horizontal rule above the h1, and a wave shape at the hero's bottom edge.

- [ ] **Step 6: Commit**

```bash
git add index.html
git commit -m "feat: hero HTML — extra leaves, medallion rings, hero-rule, wave divider"
```

---

### Task 4: "The Ritual" section

**Files:**
- Modify: `index.html` — CSS + new section HTML

- [ ] **Step 1: Add ritual section CSS**

Append to `<style>` block:

```css
  /* ── PREMIUM OVERHAUL: Ritual section ── */
  .ritual { background: var(--cream-warm); padding: 96px 0; }
  .ritual .section-head { margin-bottom: 56px; }
  .ritual .section-head h2 em { font-style: italic; color: var(--gold-dark); }
  .ritual-grid {
    display: grid;
    grid-template-columns: 1fr auto 1fr auto 1fr;
    align-items: start;
  }
  .ritual-card {
    background: rgba(255,255,255,.55);
    border: 1px solid rgba(184,154,104,.2);
    border-radius: 20px;
    padding: 40px 32px 36px;
    position: relative;
    overflow: hidden;
    text-align: center;
    transition: transform .4s var(--ease), box-shadow .4s var(--ease);
  }
  .ritual-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); }
  .ritual-num {
    position: absolute;
    bottom: -10px;
    right: 12px;
    font-family: var(--serif);
    font-size: 120px;
    line-height: 1;
    color: rgba(156,128,82,.07);
    pointer-events: none;
    user-select: none;
    font-weight: 600;
  }
  .ritual-icon { width: 56px; height: 56px; margin: 0 auto 18px; color: var(--gold-dark); }
  .ritual-icon svg { width: 100%; height: 100%; }
  .ritual-card h3 { font-family: var(--serif); font-size: 22px; font-weight: 500; margin-bottom: 12px; }
  .ritual-card h3 em { font-style: italic; color: var(--gold-dark); }
  .ritual-card p { font-size: 14px; color: var(--muted); line-height: 1.7; position: relative; z-index: 1; }
  .ritual-connector {
    align-self: center;
    width: 40px;
    height: 1px;
    border-top: 1px dashed var(--gold-light);
    margin: 0 8px;
    margin-top: -60px;
  }
  @media(max-width:900px) {
    .ritual-grid { grid-template-columns: 1fr; gap: 24px; }
    .ritual-connector { display: none; }
  }
```

- [ ] **Step 2: Insert ritual section HTML**

Find the line `<section id="categories"` (the categories/shop grid section). Insert the following block immediately before it:

```html
<section id="ritual" class="ritual texture">
  <div class="wrap">
    <div class="section-head reveal">
      <p class="kick">The Process</p>
      <h2>From earth to skin,<br><em>with intention.</em></h2>
    </div>
    <div class="ritual-grid">
      <div class="ritual-card reveal" style="--d:0ms">
        <span class="ritual-num">01</span>
        <div class="ritual-icon">
          <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4">
            <path d="M10 42c0-16 7-27 26-29C34 26 22 36 10 42z"/>
            <path d="M10 42c7-11 16-17 24-21"/>
          </svg>
        </div>
        <h3><em>Harvest</em></h3>
        <p>Wildcrafted and organic botanicals, sourced from trusted growers across the Mediterranean.</p>
      </div>
      <div class="ritual-connector"></div>
      <div class="ritual-card reveal" style="--d:150ms">
        <span class="ritual-num">02</span>
        <div class="ritual-icon">
          <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4">
            <ellipse cx="24" cy="36" rx="14" ry="6"/>
            <path d="M10 36V28L24 14L38 28V36"/>
            <path d="M18 24l6-5 6 5"/>
            <path d="M24 36V14"/>
          </svg>
        </div>
        <h3><em>Craft</em></h3>
        <p>Cold-processed in small batches in our Athens atelier, preserving every active compound.</p>
      </div>
      <div class="ritual-connector"></div>
      <div class="ritual-card reveal" style="--d:300ms">
        <span class="ritual-num">03</span>
        <div class="ritual-icon">
          <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4">
            <path d="M12 30c0-6.6 5.4-12 12-12s12 5.4 12 12"/>
            <path d="M8 34c0 5.5 7.2 10 16 10s16-4.5 16-10"/>
            <path d="M24 18v-6M17 21l-4-4M31 21l4-4"/>
          </svg>
        </div>
        <h3><em>Ritual</em></h3>
        <p>Applied with intention. Each formula is designed to become a moment of daily self-care.</p>
      </div>
    </div>
  </div>
</section>
```

- [ ] **Step 3: Verify in browser**

Reload. A new warm-cream section "From earth to skin, with intention." appears between the hero wave and the shop categories. Three cards with SVG icons, watermark numbers 01/02/03, dashed connectors on desktop. Cards stagger-reveal on scroll.

- [ ] **Step 4: Commit**

```bash
git add index.html
git commit -m "feat: add The Ritual brand story section"
```

---

### Task 5: Product cards premium CSS + button

**Files:**
- Modify: `index.html` — CSS + card render JS function

- [ ] **Step 1: Add product card premium CSS**

Append to `<style>` block:

```css
  /* ── PREMIUM OVERHAUL: Product cards ── */
  .card { background: linear-gradient(160deg, #fff, #faf5ec); border-radius: 22px; }
  .card .thumb { border-radius: 22px 22px 0 0; }
  .card h3 { font-family: var(--serif); font-size: 16px; }
  .card:hover { box-shadow: 0 28px 56px rgba(38,36,33,.14); border-color: rgba(184,154,104,.5); }
  .add-mini { width: auto; min-width: 72px; height: 36px; border-radius: 18px; font-size: 11px; letter-spacing: 1px; text-transform: uppercase; padding: 0 16px; }
  .card-hint {
    position: absolute;
    left: 12px;
    right: 12px;
    bottom: 52px;
    background: rgba(38,36,33,.78);
    color: rgba(255,255,255,.9);
    text-align: center;
    padding: 7px 10px;
    border-radius: 20px;
    font-size: 11px;
    letter-spacing: .5px;
    font-style: italic;
    opacity: 0;
    transform: translateY(8px);
    transition: .35s var(--ease);
    backdrop-filter: blur(4px);
    pointer-events: none;
    z-index: 3;
  }
  .card:hover .card-hint { opacity: 1; transform: translateY(0); }
```

- [ ] **Step 2: Change add button label from "+" to "Add"**

Search for `add-mini` in the JS card render function. Find:
```javascript
`<button class="add-mini"...>+</button>`
```
Change to:
```javascript
`<button class="add-mini"...>Add</button>`
```

- [ ] **Step 3: Add card-hint element to card render**

In the same card render template, inside the `.thumb` div after the `.quick` element, add:
```javascript
${p.hint ? `<div class="card-hint">${p.hint}</div>` : ''}
```

- [ ] **Step 4: Verify in browser**

Reload. Cards show warm gradient background, rounder corners, serif product names, "Add" pill button. (Hint overlay invisible until Task 6 adds the hint data.)

- [ ] **Step 5: Commit**

```bash
git add index.html
git commit -m "feat: product cards premium CSS — gradient bg, serif name, Add button, hint slot"
```

---

### Task 6: Add hint field to products.js

**Files:**
- Modify: `products.js`

- [ ] **Step 1: Add hint field to every product**

Open `products.js`. For every product object in the `PRODUCTS` array, add a `"hint"` field after `"desc_sq"`. The pattern is `"[texture/feel] · [benefit moment]"`. Assign based on product type:

- Moisturisers / creams → `"Rich, velvety · melts on contact"`
- Day creams → `"Silky, lightweight · morning ritual"`
- Lightening / brightening → `"Creamy, brightening · evening ritual"`
- Serums → `"Watery, dewy · instant plump"`
- Oils → `"Dry-touch, golden · luxurious glow"`
- Eye creams → `"Featherlight · cooling on application"`
- Body products → `"Silky smooth · fast-absorbing"`
- Scrubs / exfoliants → `"Gently granular · skin-awakening"`

Read all product `name` values in `products.js` and assign the most fitting hint to each. Every product must have a non-empty `hint`.

- [ ] **Step 2: Verify in browser**

Reload. Hover any product card — a small italic text should fade up just above the "Quick view" bar (e.g. "Silky, lightweight · morning ritual").

- [ ] **Step 3: Commit**

```bash
git add products.js
git commit -m "feat: add sensory hint field to all products"
```

---

### Task 7: "From Nature" Ingredient Spotlight section

**Files:**
- Modify: `index.html` — CSS + new section HTML

- [ ] **Step 1: Add ingredient section CSS**

Append to `<style>` block:

```css
  /* ── PREMIUM OVERHAUL: Ingredients section ── */
  .ingredients { padding: 96px 0; background: var(--bg); }
  .ingredients-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
  }
  .ingr-card {
    border-radius: 20px;
    aspect-ratio: 2/3;
    position: relative;
    overflow: hidden;
    transition: transform .4s var(--ease), box-shadow .4s var(--ease);
  }
  .ingr-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-lg); }
  .ingr-bg {
    position: absolute;
    inset: 0;
    transition: transform .5s var(--ease);
  }
  .ingr-card:hover .ingr-bg { transform: scale(1.04); }
  .ingr-illus {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -60%);
    width: 80px;
    height: 80px;
    opacity: .65;
    transition: transform .5s var(--ease), opacity .4s var(--ease);
  }
  .ingr-card:hover .ingr-illus { transform: translate(-50%, -60%) scale(1.08); opacity: .8; }
  .ingr-bottom {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 60px 20px 22px;
    background: linear-gradient(0deg, rgba(0,0,0,.35), transparent);
  }
  .ingr-name { font-family: var(--serif); font-size: 28px; font-style: italic; color: #fff; font-weight: 500; line-height: 1.1; margin-bottom: 4px; }
  .ingr-sub { font-size: 11px; color: rgba(255,255,255,.75); letter-spacing: .5px; }
  .ingr-desc {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: rgba(0,0,0,.22);
    color: #fff;
    font-size: 13px;
    line-height: 1.6;
    text-align: center;
    opacity: 0;
    transition: opacity .35s var(--ease);
    backdrop-filter: blur(2px);
  }
  .ingr-card:hover .ingr-desc { opacity: 1; }
  @media(max-width:900px) {
    .ingredients-grid {
      grid-auto-flow: column;
      grid-template-columns: unset;
      grid-auto-columns: 72vw;
      overflow-x: auto;
      scroll-snap-type: x mandatory;
      padding-bottom: 12px;
    }
    .ingr-card { scroll-snap-align: start; }
  }
```

- [ ] **Step 2: Insert ingredient section HTML**

Find the first products/new-in section (search for `id="newin"`). Insert the following immediately before it:

```html
<section id="ingredients" class="ingredients">
  <div class="wrap">
    <div class="section-head reveal">
      <p class="kick">Pure Ingredients</p>
      <h2>Nature, <em style="font-style:italic;color:var(--gold-dark)">distilled.</em></h2>
    </div>
    <div class="ingredients-grid">

      <div class="ingr-card reveal" style="--d:0ms">
        <div class="ingr-bg" style="background:linear-gradient(160deg,#e8d5a3,#c9a96e)"></div>
        <svg class="ingr-illus" viewBox="0 0 80 80" fill="none" stroke="white" stroke-width="1.2">
          <path d="M40 70C22 56 14 36 22 14c10 14 16 34 18 56z"/>
          <path d="M40 70C58 56 66 36 58 14c-10 14-16 34-18 56z"/>
          <path d="M40 70V24"/>
          <circle cx="40" cy="14" r="6"/>
          <path d="M34 20c-4-2-8-1-10 2"/>
          <path d="M46 20c4-2 8-1 10 2"/>
        </svg>
        <div class="ingr-bottom">
          <p class="ingr-name">Argan Oil</p>
          <p class="ingr-sub">Cold-pressed · Moroccan origin</p>
        </div>
        <div class="ingr-desc">Rich in vitamin E and fatty acids, deeply nourishes and restores the skin barrier.</div>
      </div>

      <div class="ingr-card reveal" style="--d:80ms">
        <div class="ingr-bg" style="background:linear-gradient(160deg,#e8c4b8,#c4857a)"></div>
        <svg class="ingr-illus" viewBox="0 0 80 80" fill="none" stroke="white" stroke-width="1.2">
          <circle cx="40" cy="46" r="16"/>
          <path d="M34 30C34 22 46 22 46 30"/>
          <path d="M26 36C20 28 24 17 33 19"/>
          <path d="M54 36C60 28 56 17 47 19"/>
          <path d="M40 62V72"/>
          <path d="M36 68l4 4 4-4"/>
        </svg>
        <div class="ingr-bottom">
          <p class="ingr-name">Rosehip</p>
          <p class="ingr-sub">Wild-harvested · Chilean Andes</p>
        </div>
        <div class="ingr-desc">Naturally rich in retinoids and vitamin C, brightens and fades discolouration over time.</div>
      </div>

      <div class="ingr-card reveal" style="--d:160ms">
        <div class="ingr-bg" style="background:linear-gradient(160deg,#d4cce8,#9e8fc4)"></div>
        <svg class="ingr-illus" viewBox="0 0 80 80" fill="none" stroke="white" stroke-width="1.2">
          <path d="M40 74V38"/>
          <path d="M40 38C36 31 31 27 33 20c2 4 5 10 7 18z"/>
          <path d="M40 38C44 31 49 27 47 20c-2 4-5 10-7 18z"/>
          <path d="M40 50C36 43 31 39 33 32c2 4 5 10 7 18z"/>
          <path d="M40 50C44 43 49 39 47 32c-2 4-5 10-7 18z"/>
          <path d="M28 58l12-16 12 16"/>
        </svg>
        <div class="ingr-bottom">
          <p class="ingr-name">Lavender</p>
          <p class="ingr-sub">Steam-distilled · Provençal fields</p>
        </div>
        <div class="ingr-desc">Calms inflammation and soothes sensitive skin with its naturally anti-bacterial properties.</div>
      </div>

      <div class="ingr-card reveal" style="--d:240ms">
        <div class="ingr-bg" style="background:linear-gradient(160deg,#c8dfc8,#8ab88a)"></div>
        <svg class="ingr-illus" viewBox="0 0 80 80" fill="none" stroke="white" stroke-width="1.2">
          <path d="M40 74C30 60 24 44 28 24c4 10 10 28 12 50z"/>
          <path d="M40 74C50 60 56 44 52 24c-4 10-10 28-12 50z"/>
          <path d="M40 74C32 57 20 45 14 40c12 4 22 18 26 34z"/>
          <path d="M40 74C48 57 60 45 66 40c-12 4-22 18-26 34z"/>
          <path d="M40 74V28"/>
        </svg>
        <div class="ingr-bottom">
          <p class="ingr-name">Aloe Vera</p>
          <p class="ingr-sub">Organic · sun-ripened</p>
        </div>
        <div class="ingr-desc">Intensely hydrating and cooling, accelerates healing and locks moisture deep into skin layers.</div>
      </div>

    </div>
  </div>
</section>
```

- [ ] **Step 3: Verify in browser**

Reload. A new section titled "Nature, distilled." appears with four tall coloured cards (amber, rose, violet, green). Hover each — botanical illustration scales slightly and a description fades in. On mobile viewport, cards scroll horizontally with snap.

- [ ] **Step 4: Commit**

```bash
git add index.html
git commit -m "feat: add From Nature ingredient spotlight section"
```

---

### Task 8: About & Brand Film upgrades

**Files:**
- Modify: `index.html` — CSS + HTML edits in about and film sections

- [ ] **Step 1: Add about/film upgrade CSS**

Append to `<style>` block:

```css
  /* ── PREMIUM OVERHAUL: About & Film ── */
  .about { padding: 120px 0; }
  .about-img { background: linear-gradient(135deg, #e8d9c0, #c9b486); }
  .about-img::before {
    content: "";
    position: absolute;
    inset: 0;
    opacity: .14;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 120 120' xmlns='http://www.w3.org/2000/svg' fill='none' stroke='%238b6914' stroke-width='1'%3E%3Cpath d='M20 100C20 60 40 30 90 20C80 60 55 85 20 100z'/%3E%3Cpath d='M20 100C40 75 60 60 80 48'/%3E%3C/svg%3E");
    background-size: 80px 80px;
    border-radius: 18px;
    pointer-events: none;
    z-index: 1;
  }
  .pull-quote {
    font-family: var(--serif);
    font-size: 22px;
    font-style: italic;
    color: var(--gold-dark);
    text-align: center;
    margin: 28px 0 24px;
    line-height: 1.4;
  }
  .film { background: linear-gradient(160deg, #ede3d2, #f5ede0); }
  .film-frame::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: 26px;
    box-shadow: inset 0 0 0 8px rgba(184,154,104,.12);
    pointer-events: none;
    z-index: 2;
  }
  .film-points { gap: 18px; }
```

- [ ] **Step 2: Add pull quote to about section**

Find `.pillars` div inside the about section (`<div class="pillars">`). Insert the pull quote immediately before it:

```html
<p class="pull-quote">"Every drop is a promise to the earth."</p>
```

- [ ] **Step 3: Verify in browser**

Reload. About section has more vertical breathing room. Image panel shows a tiled leaf watermark. A gold italic quote appears above the four pillars. Brand film section has a warmer background and the phone frame has a subtle inner glow.

- [ ] **Step 4: Commit**

```bash
git add index.html
git commit -m "feat: about and brand film premium upgrades — padding, watermark, pull quote, film glow"
```

---

### Task 9: Footer upgrades

**Files:**
- Modify: `index.html` — CSS + HTML edits in footer

- [ ] **Step 1: Add footer upgrade CSS**

Append to `<style>` block:

```css
  /* ── PREMIUM OVERHAUL: Footer ── */
  footer { background: #1a1713; }
  .foot-botanical { width: 100%; line-height: 0; opacity: .2; margin-bottom: 48px; }
  .foot-botanical svg { display: block; width: 100%; }
  .foot-craft { font-size: 11px; font-variant: small-caps; letter-spacing: 1.5px; color: var(--gold); margin: 6px 0 4px; }
  .foot-trust { font-size: 12px; color: #7a736a; margin-bottom: 0; }
  footer a:hover { color: #fff; text-decoration: underline; text-underline-offset: 3px; text-decoration-color: var(--gold); transform: translateX(3px); }
  .foot-leaf { display: inline-block; margin: 0 12px; vertical-align: middle; opacity: .5; }
```

- [ ] **Step 2: Add botanical strip as first child of footer**

Find `<footer>`. Add as its very first child:

```html
  <div class="foot-botanical">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 60" preserveAspectRatio="none" fill="none" stroke="#b89a68" stroke-width="1">
      <path d="M0 40C120 20 240 50 360 30C480 10 600 50 720 30C840 10 960 50 1080 30C1200 10 1320 50 1440 30"/>
      <path d="M180 30C190 15 200 8 195 2C192 8 188 16 180 30z"/>
      <path d="M540 20C550 5 560-2 555-8C552-2 548 6 540 20z"/>
      <path d="M900 25C910 10 920 3 915-3C912 3 908 11 900 25z"/>
      <path d="M1260 28C1270 13 1280 6 1275 0C1272 6 1268 14 1260 28z"/>
    </svg>
  </div>
```

- [ ] **Step 3: Add craft and trust lines to footer brand column**

Find the footer's first grid column — the one containing the logo `<img>`. After the logo `<img>` tag, add:

```html
<p class="foot-craft">Crafted in Athens · Est. 2020</p>
<p class="foot-trust">Trusted by 2,400+ customers across Albania</p>
```

- [ ] **Step 4: Add leaf separator to footer bottom bar**

Find the `.copy` div at the very bottom of `<footer>`. Add a leaf SVG span in the middle of its content (between copyright text and the legal links):

```html
<span class="foot-leaf"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 21c0-9 4-15 14-16C18 14 13 19 5 21z"/></svg></span>
```

- [ ] **Step 5: Verify in browser**

Reload. Footer is darker/richer. A wavy botanical line strip appears at the top. Brand column shows "Crafted in Athens" in small-caps gold and a trust line. Footer links show gold underline on hover. A small leaf sits in the copyright bar.

- [ ] **Step 6: Commit**

```bash
git add index.html
git commit -m "feat: premium footer — dark bg, botanical strip, craft/trust lines, leaf separator"
```

---

### Task 10: Global micro-interactions JS

**Files:**
- Modify: `index.html` — scroll bar HTML + JS additions

- [ ] **Step 1: Add scroll progress bar element**

Find `<body>`. Add as its very first child (before the `.promo` div):

```html
<div id="scrollBar" style="position:fixed;top:0;left:0;height:2px;background:var(--gold);z-index:200;width:0%;transition:width .1s linear;pointer-events:none"></div>
```

- [ ] **Step 2: Add all micro-interaction JS**

Find the closing `</script>` tag at the bottom of the page. Insert before it:

```javascript
// ── PREMIUM OVERHAUL: Micro-interactions ──

// Scroll progress bar
(function() {
  var bar = document.getElementById('scrollBar');
  if (!bar) return;
  window.addEventListener('scroll', function() {
    var total = document.body.scrollHeight - window.innerHeight;
    bar.style.width = (total > 0 ? (window.scrollY / total) * 100 : 0) + '%';
  }, { passive: true });
})();

// Auto-stagger .reveal children inside grids
(function() {
  var containers = document.querySelectorAll(
    '.ritual-grid, .ingredients-grid, .products, .cat-tiles, .reasons-grid'
  );
  containers.forEach(function(grid) {
    grid.querySelectorAll(':scope > .reveal').forEach(function(el, i) {
      if (!el.style.getPropertyValue('--d')) {
        el.style.setProperty('--d', (i * 80) + 'ms');
      }
    });
  });
})();

// Button ripple on click — re-triggers the shine animation
(function() {
  document.querySelectorAll('.btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      btn.style.animation = 'none';
      void btn.offsetHeight;
      btn.style.animation = '';
    });
  });
})();

// Cursor highlight on ingredient cards and category tiles
(function() {
  var style = document.createElement('style');
  style.textContent = '.ingr-card::after,.cat-tile::after{content:"";position:absolute;inset:0;background:radial-gradient(circle at var(--gx,50%) var(--gy,40%),rgba(255,255,255,.18),transparent 55%);opacity:0;transition:opacity .3s;pointer-events:none;z-index:4}.ingr-card:hover::after,.cat-tile:hover::after{opacity:1}';
  document.head.appendChild(style);
  document.querySelectorAll('.ingr-card, .cat-tile').forEach(function(card) {
    card.addEventListener('mousemove', function(e) {
      var r = card.getBoundingClientRect();
      card.style.setProperty('--gx', ((e.clientX - r.left) / r.width * 100) + '%');
      card.style.setProperty('--gy', ((e.clientY - r.top) / r.height * 100) + '%');
    });
  });
})();

// Language switch fade — wraps the existing toggleLang function
(function() {
  var orig = window.toggleLang;
  if (typeof orig !== 'function') return;
  window.toggleLang = function() {
    document.body.style.transition = 'opacity .15s ease';
    document.body.style.opacity = '0';
    setTimeout(function() {
      orig();
      document.body.style.opacity = '1';
      setTimeout(function() { document.body.style.transition = ''; }, 160);
    }, 150);
  };
})();
```

- [ ] **Step 3: Verify in browser**

Reload and check each interaction:
1. **Scroll bar** — a gold 2px line fills left-to-right from the very top of the viewport as you scroll
2. **Staggered reveal** — ritual cards and ingredient cards reveal with 80ms offsets between them on scroll
3. **Button ripple** — clicking any `.btn` (e.g. "Shop Now" in hero) triggers the shine sweep animation
4. **Cursor highlight** — hovering ingredient cards and category tiles shows a soft radial light following the cursor
5. **Lang fade** — clicking the EN/SQ toggle fades the page out and back in during the language switch

- [ ] **Step 4: Commit**

```bash
git add index.html
git commit -m "feat: global micro-interactions — scroll bar, stagger reveal, ripple, cursor, lang fade"
```

---

## Summary

| Task | Files | New HTML |
|------|-------|----------|
| 1 | index.html | — |
| 2 | index.html | — |
| 3 | index.html | 5 leaf spans, medallion-ring2 div, hero-rule hr, hero-wave div |
| 4 | index.html | `#ritual` section |
| 5 | index.html | card-hint div in card render |
| 6 | products.js | — |
| 7 | index.html | `#ingredients` section |
| 8 | index.html | pull-quote p |
| 9 | index.html | foot-botanical div, foot-craft p, foot-trust p, foot-leaf span |
| 10 | index.html | scrollBar div |
