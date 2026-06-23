// Imports real products, full image galleries, and clean text from the saved
// labbokcy.com mirror.  Run from labbok-store/:  node scripts/import-from-mirror.mjs
import { readFileSync, writeFileSync, mkdirSync, copyFileSync, existsSync, readdirSync, rmSync } from 'node:fs';
import { extname } from 'node:path';

const MIRROR = '../labbokcy.com';
const PROD_DIR = `${MIRROR}/en/products`;
const FILES_DIR = `${MIRROR}/cdn/shop/files`;
const ASSET_DIR = 'assets/products';
rmSync(ASSET_DIR, { recursive: true, force: true });
mkdirSync(ASSET_DIR, { recursive: true });

const ent = (s) => (s || '')
  .replace(/&#39;|&#x27;|&rsquo;/g, "'").replace(/&quot;|&#34;|&ldquo;|&rdquo;/g, '"')
  .replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>')
  .replace(/&nbsp;|&#160;| /g, ' ').replace(/&[a-z]+;/g, ' ').trim();
const q = (v) => v == null || v === '' ? 'NULL' : `'${String(v).replace(/\\/g, '\\\\').replace(/'/g, "''")}'`;
const meta = (html, prop) => { const m = html.match(new RegExp('<meta property="' + prop + '" content="([^"]*)"')); return m ? ent(m[1]) : ''; };
const slugify = (s) => s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

function bucket(slug) {
  const s = slug.toLowerCase();
  if (/(set|bundle|kit|combo|box)/.test(s)) return 'Sets & Bundles';
  if (s.includes('eye')) return 'Eye Care';            // eye creams/serums/patches together
  if (s.includes('essential-oil')) return 'Essential Oils';
  if (s.includes('serum')) return 'Serums & Treatments';
  if (s.includes('mist')) return 'Mists & Tonics';
  if (/(cleansing|foam|exfoliating|micellar|cleanser)/.test(s)) return 'Cleansers';
  if (/(sunscreen|spf|\bsun\b)/.test(s)) return 'Sun Care';
  if (/(shampoo|hair|conditioner)/.test(s)) return 'Hair Care';
  if (/(mask|masque)/.test(s)) return 'Masks';
  if (/(body|arnica|hand)/.test(s)) return 'Body Care';
  return 'Face Care';
}

// Map a CDN filename to the local mirror file (mirror adds -1/-2 dedup suffixes).
function findLocal(name) {
  if (!name) return null;
  const clean = name.split('?')[0];
  const ext = extname(clean);
  const stem = clean.slice(0, -ext.length);
  const cands = [clean, `${stem.replace(/-\d+$/, '')}${ext}`, `${stem}-1${ext}`, `${stem.replace(/-\d+$/, '')}-1${ext}`];
  for (const c of cands) if (existsSync(`${FILES_DIR}/${c}`)) return `${FILES_DIR}/${c}`;
  return null;
}

// All gallery images, in order, deduped by resolution-stripped filename.
function galleryFilenames(html) {
  const tags = [...html.matchAll(/<img\b[^>]*class="[^"]*product-media__image[^"]*"[^>]*>/g)].map((m) => m[0]);
  const pick = (tag) => {
    let cands = [];
    const ss = tag.match(/(?:data-srcset|srcset)="([^"]+)"/);
    if (ss) ss[1].split(',').forEach((p) => { const u = p.trim().split(/\s+/)[0]; if (u) cands.push(u); });
    const sr = tag.match(/(?:data-src|src)="([^"]+)"/); if (sr) cands.push(sr[1]);
    cands = cands.filter((u) => /cdn\/shop\/files\//.test(u)).map((u) => u.replace(/^\/\//, 'https://').split('?')[0]);
    const full = cands.find((u) => !/_\d+x/.test(u.split('/').pop()));
    return (full || cands[0] || '').split('/').pop();
  };
  const key = (fn) => fn.replace(/_\d+x(\d+)?/, '').replace(/-\d+(\.\w+)$/, '$1');
  const seen = new Set(); const out = [];
  for (const t of tags) { const fn = pick(t); if (fn && !seen.has(key(fn))) { seen.add(key(fn)); out.push(fn); } }
  return out;
}

// Split the JSON-LD description into the main copy + an ingredients section,
// using the theme's "Heading ▼ content" accordion markers.
const HEAD = ['Ingredients', 'Συστατικά', 'How to use', 'Πώς να το χρησιμοποιήσετε', 'Οδηγίες χρήσης', 'Οδηγίες', 'Χρήση', 'Tips', 'Συμβουλές', 'Benefits', 'Πλεονεκτήματα', 'Οφέλη', 'Description', 'Περιγραφή'];
function parseDescription(html) {
  const blocks = [...html.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)];
  let raw = '';
  for (const b of blocks) { let j; try { j = JSON.parse(b[1]); } catch { continue; } if (j && j['@type'] === 'Product' && j.description) { raw = j.description; break; } }
  if (!raw) return ['', ''];
  let d = ent(raw.replace(/\s+/g, ' ')).replace(/\s+/g, ' ').trim();
  const parts = d.split('▼');
  if (parts.length === 1) return [clean(d), ''];
  const sections = [];
  let heading = 'Description';
  for (let i = 0; i < parts.length; i++) {
    let seg = parts[i].trim();
    let next = null;
    if (i < parts.length - 1) {
      for (const h of HEAD) { if (seg.toLowerCase().endsWith(h.toLowerCase())) { next = h; seg = seg.slice(0, -h.length).trim(); break; } }
    }
    sections.push({ heading, content: seg });
    heading = next || 'More';
  }
  let desc = (sections.find((s) => s.heading === 'Description') || sections[0]).content;
  const ingSec = sections.find((s) => /ingredient|συστατ/i.test(s.heading));
  let ing = ingSec ? ingSec.content : '';
  // Fallback for products that list ingredients inline ("Key ingredients: ..."),
  // not in a ▼ accordion: split them out of the description.
  if (!ing) {
    const m = desc.search(/\b(Key ingredients|Ingredients|Συστατικά)\b/i);
    if (m > 0) {
      ing = desc.slice(m).replace(/^\s*(Key ingredients|Ingredients|Συστατικά)\s*[:►•\-\s]*/i, '');
      ing = ing.replace(/\b(How to use|Πώς να|Οδηγίες|Directions|Tips|Συμβουλές|Benefits|Οφέλη)\b.*$/i, '').trim();
      desc = desc.slice(0, m).trim();
    }
  }
  return [clean(desc), clean(ing)];
}
const clean = (s) => (s || '')
  .replace(/▼/g, ' ').replace(/►/g, '• ')
  .replace(/'{2,}/g, '"').replace(/"{2,}/g, '"')          // ''X'' typographic → "
  .replace(/(^|\s)α(?=\s)/g, '$1a').replace(/(^|\s)ο(?=\s)/g, '$1o') // stray Greek letters used as Latin
  .replace(/\s+/g, ' ').replace(/\s+([,.;:])/g, '$1')
  .replace(/^["•\s]+|["\s]+$/g, '').trim();

// English overrides for products whose source description is in Greek.
const OVERRIDES = (() => {
  try { return JSON.parse(readFileSync('scripts/overrides.json', 'utf8')); } catch { return {}; }
})();

const files = readdirSync(PROD_DIR).filter((f) => f.endsWith('.html') && !f.endsWith('-1.html'));
const out = [
  '-- GENERATED by scripts/import-from-mirror.mjs from the labbokcy.com mirror.',
  '-- Real Labbok Cyprus catalog with full image galleries. Import AFTER labbok_schema.sql.',
  'USE `labbok`;',
  'SET NAMES utf8mb4;',   // critical: keep ✔️ / quotes / em-dashes intact on import
  '',
];
const cats = new Set();
const seenSlug = new Set();
const productLines = [];
let n = 0, imgTotal = 0;

for (const file of files.sort()) {
  const html = readFileSync(`${PROD_DIR}/${file}`, 'utf8');
  let name = meta(html, 'og:title');
  if (!name) continue;
  // normalise: ''Quoted'' → "Quoted"; stray Greek capital Omicron inside Latin words (Οil → Oil)
  name = name.replace(/'{2,}/g, '"').replace(/Ο(?=[A-Za-z])/g, 'O').replace(/\s+/g, ' ').trim();
  let slug = slugify(file.replace(/\.html$/, ''));
  if (seenSlug.has(slug)) continue; seenSlug.add(slug);

  const price = Number(meta(html, 'og:price:amount').replace(/\./g, '').replace(',', '.')) || 0;
  let [desc, ing] = parseDescription(html);
  const ov = OVERRIDES[slug];
  if (ov) {
    if (ov.name) name = ov.name;
    if (ov.description) desc = ov.description;
    if (ov.ingredients !== undefined) ing = ov.ingredients;
  }
  const cat = (ov && ov.category) ? ov.category : bucket(slug);
  cats.add(cat);
  if (ov && ov.slug) slug = ov.slug;   // cleaner URL slug (after lookup/category)
  const sizeM = name.match(/(\d+\s?ml|\d+\s?g)\b/i);
  const size = sizeM ? sizeM[1].replace(/\s+/g, '') : '';

  productLines.push(
    `INSERT IGNORE INTO labbok_products ` +
    `(id, category_id, name, slug, description, ingredients, size, price, old_price, is_on_offer, stock_qty) VALUES (` +
    `UUID(), (SELECT id FROM labbok_categories WHERE slug=${q(slugify(cat))}), ` +
    `${q(name)}, ${q(slug)}, ${q(desc)}, ${q(ing)}, ${q(size)}, ${price}, NULL, 0, 100);`
  );

  // gallery: primary = og:image, then the rest in order
  const primary = (meta(html, 'og:image:secure_url') || meta(html, 'og:image')).split('/').pop().split('?')[0];
  let names = galleryFilenames(html);
  const pkey = (f) => f.replace(/_\d+x(\d+)?/, '').replace(/-\d+(\.\w+)$/, '$1');
  names = names.filter((f) => pkey(f) !== pkey(primary)); // avoid dup of primary
  names.unshift(primary);

  let sort = 0;
  for (const fn of names) {
    const local = findLocal(fn);
    if (!local) continue;
    const ext = extname(local);
    const dest = `${slug}-${sort + 1}${ext}`;
    try { copyFileSync(local, `${ASSET_DIR}/${dest}`); } catch { continue; }
    const rel = `assets/products/${dest}`;
    productLines.push(
      `INSERT INTO labbok_product_images (id, product_id, url, alt, is_primary, sort_order) ` +
      `SELECT UUID(), id, ${q(rel)}, ${q(name)}, ${sort === 0 ? 1 : 0}, ${sort} FROM labbok_products WHERE slug=${q(slug)};`
    );
    sort++; imgTotal++;
  }
  n++;
}

let so = 0;
for (const c of [...cats]) out.push(`INSERT IGNORE INTO labbok_categories (id, name, slug, sort_order) VALUES (UUID(), ${q(c)}, ${q(slugify(c))}, ${so++});`);
out.push('');
out.push(...productLines);
writeFileSync('database/labbok_seed_catalog.sql', out.join('\n') + '\n');
console.log(`Imported ${n} products, ${cats.size} categories, ${imgTotal} gallery images.`);
