// Imports the NEW products from the labbok.gr (LABBOK Greece) mirror — body
// scrubs/creams, botanica oils, lip balms, masks, sets — that aren't already in
// the store. Text/price come from the saved pages; images are downloaded from
// the live Shopify CDN (the mirror lazy-loaded them and didn't save them).
// Run from labbok-store/:  node scripts/import-labbok-gr.mjs
import { readFileSync, writeFileSync, mkdirSync, readdirSync } from 'node:fs';
import { writeFile } from 'node:fs/promises';

const MIRROR = '../labbok.gr';
const PROD_DIR = `${MIRROR}/en/products`;
const ASSET_DIR = 'assets/products';
const CDN = 'https://labbok.gr';
mkdirSync(ASSET_DIR, { recursive: true });

const ent = (s) => (s || '')
  .replace(/&#39;|&#x27;|&rsquo;/g, "'").replace(/&quot;|&#34;|&ldquo;|&rdquo;/g, '"')
  .replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>')
  .replace(/&nbsp;|&#160;| /g, ' ').replace(/&reg;/g, '®').replace(/&[a-z]+;/g, ' ').trim();
const q = (v) => v == null || v === '' ? 'NULL' : `'${String(v).replace(/\\/g, '\\\\').replace(/'/g, "''")}'`;
const meta = (h, p) => { const m = h.match(new RegExp('<meta property="' + p + '" content="([^"]*)"')); return m ? ent(m[1]) : ''; };
const slugify = (s) => s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const clean = (s) => (s || '').replace(/▼/g, ' ').replace(/►/g, '• ').replace(/'{2,}/g, '"').replace(/"{2,}/g, '"')
  .replace(/\s+/g, ' ').replace(/\s+([,.;:])/g, '$1').replace(/^["•\s]+|["\s]+$/g, '').trim();

// Products already in the store (Cyprus catalog) or draft pages — skip by title.
const SKIP = /Age Defense Mist|Energy Booster Mist|Exfoliating Gel|Guasha|Moisturizing Cream|Eye Care Combo \+ Free|^Labbok Eye Patches$|Serum All Vitamins|Super Lifting Eye|Mineral Sunscreen|Night Cream|Skin Lightening Cream|Eye Cream dark|Skin Lightening Combo|Cleansing Foam|Arnica Cream|Day Cream Hydration|Calendula|Triple Hyaluronic/i;

function bucket(title) {
  const t = title.toLowerCase();
  if (/(set|bundle|combo|box)/.test(t)) return 'Sets & Bundles';
  if (/lip balm|labbokiss/.test(t)) return 'Lip Care';
  if (/botanica/.test(t)) return 'Aromatherapy';
  if (/(mask|clay)/.test(t)) return 'Masks';
  if (/(scrub|body cream|body butter|shea butter)/.test(t)) return 'Body Care';
  if (/(micellar|milk cleansing|cleansing)/.test(t)) return 'Cleansers';
  if (/serum|drops/.test(t)) return 'Serums & Treatments';
  if (/mist/.test(t)) return 'Mists & Tonics';
  return 'Face Care';
}

const HEAD = ['Ingredients', 'How to use', 'Directions', 'Tips', 'Benefits', 'Description'];
function parseDescription(html) {
  const blocks = [...html.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)];
  let raw = '';
  for (const b of blocks) { let j; try { j = JSON.parse(b[1]); } catch { continue; } if (j && j['@type'] === 'Product' && j.description) { raw = j.description; break; } }
  if (!raw) return ['', ''];
  let d = ent(raw.replace(/\s+/g, ' ')).replace(/\s+/g, ' ').trim();
  let desc = d, ing = '';
  const idx = d.search(/\bIngredients\b/i);
  if (idx > 0) { desc = d.slice(0, idx).trim(); ing = d.slice(idx).replace(/^Ingredients\s*[:•\-\s]*/i, '').replace(/\b(How to use|Directions|Tips|Benefits)\b.*$/i, '').trim(); }
  return [clean(desc).slice(0, 1500), clean(ing).slice(0, 1200)];
}

// Gallery image base filenames (path under cdn/shop/), primary first.
function galleryPaths(html) {
  const i = html.indexOf('sf-product-media__desktop');
  const seg = i >= 0 ? html.slice(i, i + 14000) : html;
  const urls = [...seg.matchAll(/(?:data-src|src)="([^"]*cdn\/shop\/(?:files|products)\/[^"]+?\.(?:jpg|jpeg|png|webp))/gi)].map((m) => m[1]);
  const norm = (u) => u.replace(/^\.\.\/\.\.\//, '').replace(/^https?:/, '').replace(/^\/\//, '')
    .replace(/^labbok\.gr\//, '').replace(/_\{width\}x/, '').replace(/_\d+x(\d+)?/, '').split('?')[0]
    .replace(/^.*?(cdn\/shop\/)/, '$1');
  const seen = new Set(); const out = [];
  for (const u of urls) { const p = norm(u); if (/logo|placeholder|icon/i.test(p)) continue; if (!seen.has(p)) { seen.add(p); out.push(p); } }
  return out;
}

async function download(path, dest) {
  try {
    const res = await fetch(`${CDN}/${path}?width=1400`);
    if (!res.ok) return false;
    const buf = Buffer.from(await res.arrayBuffer());
    if (buf.length < 800) return false;
    await writeFile(`${ASSET_DIR}/${dest}`, buf);
    return true;
  } catch { return false; }
}

const files = readdirSync(PROD_DIR).filter((f) => f.endsWith('.html') && !f.endsWith('-1.html'));
const cats = new Set();
const productLines = [];
const seenSlug = new Set();
let n = 0, imgN = 0;

for (const file of files.sort()) {
  const html = readFileSync(`${PROD_DIR}/${file}`, 'utf8');
  const name = meta(html, 'og:title');
  if (!name || SKIP.test(name)) continue;
  let slug = slugify(name);
  if (!slug || seenSlug.has(slug)) continue; seenSlug.add(slug);

  const price = Number(meta(html, 'og:price:amount').replace(/\./g, '').replace(',', '.')) || 0;
  const [desc, ing] = parseDescription(html);
  const cat = bucket(name); cats.add(cat);
  const sizeM = name.match(/(\d+\s?ml|\d+\s?g)\b/i);
  const size = sizeM ? sizeM[1].replace(/\s+/g, '') : '';

  // primary (og:image) first, then gallery
  const ogPath = (meta(html, 'og:image:secure_url') || meta(html, 'og:image')).replace(/^https?:\/\/[^/]+\//, '').replace(/_\{width\}x|_\d+x\d*/, '').split('?')[0];
  let paths = galleryPaths(html);
  const key = (p) => p.split('/').pop();
  paths = paths.filter((p) => key(p) !== key(ogPath));
  if (ogPath.includes('cdn/shop/')) paths.unshift(ogPath);

  // product row (once)
  productLines.push(
    `INSERT IGNORE INTO labbok_products (id, category_id, name, slug, description, ingredients, size, price, old_price, is_on_offer, stock_qty) VALUES (` +
    `UUID(), (SELECT id FROM labbok_categories WHERE slug=${q(slugify(cat))}), ${q(name)}, ${q(slug)}, ${q(desc)}, ${q(ing)}, ${q(size)}, ${price}, NULL, 0, 100);`
  );
  // download + reference each image
  let sort = 0;
  for (const p of paths) {
    const ext = (p.match(/\.(jpg|jpeg|png|webp)$/i) || ['.png'])[0];
    const dest = `${slug}-${sort + 1}${ext}`;
    if (!(await download(p, dest))) continue;
    productLines.push(
      `INSERT INTO labbok_product_images (id, product_id, url, alt, is_primary, sort_order) SELECT UUID(), id, ${q('assets/products/' + dest)}, ${q(name)}, ${sort === 0 ? 1 : 0}, ${sort} FROM labbok_products WHERE slug=${q(slug)};`
    );
    sort++; imgN++;
  }
  n++;
  console.log(`  + ${name} (${cat}, €${price}, ${sort} imgs)`);
}

const out = [
  '-- GENERATED by scripts/import-labbok-gr.mjs — NEW products from labbok.gr (LABBOK Greece).',
  '-- Import AFTER the main catalog. Images downloaded from the live Shopify CDN.',
  'USE `labbok`;', 'SET NAMES utf8mb4;', '',
];
let so = 100;
for (const c of [...cats]) out.push(`INSERT IGNORE INTO labbok_categories (id, name, slug, sort_order) VALUES (UUID(), ${q(c)}, ${q(slugify(c))}, ${so++});`);
out.push('');
out.push(...productLines);
writeFileSync('database/labbok_gr_seed.sql', out.join('\n') + '\n');
console.log(`\nImported ${n} new products, ${cats.size} categories touched, ${imgN} images downloaded.`);
