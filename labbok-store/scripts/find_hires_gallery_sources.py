"""Match each imported product photo to its highest-resolution copy in the
local site mirrors, using a perceptual hash (dHash).

Why this exists: scripts/import-from-mirror.mjs picks a gallery image URL from
the Shopify <img srcset>, preferring an unsuffixed (full-size) URL but FALLING
BACK to the first srcset candidate — which is the smallest variant. That left
~217 gallery images at under 700px (many at 240px). The importer also renamed
everything to <slug>-N.ext, so the filename link back to the mirror is gone.
dHash is resolution-independent, so it re-establishes the mapping by pixels.

Run this to produce a plan, eyeball the pairs, then copy the mirror file over
the matching source image KEEPING OUR FILENAME (labbok_product_images.url
references it) and re-run clean_product_photos.py.

  python scripts/find_hires_gallery_sources.py plan.json

The importer renamed mirror files to <slug>-N.ext, so the filename link is
gone; but the *pixels* are the same photo, just at a different size. dHash is
resolution-independent, so it re-establishes the mapping.

Prints a report only — writes nothing.
"""
import json, sys
from pathlib import Path
from PIL import Image
Image.MAX_IMAGE_PIXELS = None

REPO = Path(__file__).resolve().parents[2]
OURS = REPO / "labbok-store/assets/products-original"
MIRRORS = [REPO / "labbokcy.com", REPO / "labbok.gr"]
EXT = {".jpg", ".jpeg", ".png", ".webp"}


def dhash(path, size=16):
    """64*? bit difference hash, plus (w,h). Robust to rescaling."""
    im = Image.open(path)
    w, h = im.size
    try:
        im.draft("L", (size * 4, size * 4))   # fast JPEG downscale
    except Exception:
        pass
    g = im.convert("L").resize((size + 1, size), Image.LANCZOS)
    px = g.load()
    bits = 0
    for y in range(size):
        for x in range(size):
            bits = (bits << 1) | (1 if px[x, y] > px[x + 1, y] else 0)
    return bits, w, h


def load(folder, recurse):
    out = []
    it = folder.rglob("*") if recurse else folder.iterdir()
    for p in it:
        if p.suffix.lower() not in EXT or not p.is_file():
            continue
        try:
            b, w, h = dhash(p)
        except Exception:
            continue
        out.append({"path": p, "hash": b, "w": w, "h": h})
    return out


print("hashing mirrors ...", flush=True)
mirror = []
for mp in MIRRORS:
    got = load(mp, True); print(f"  {mp.name}: {len(got)}", flush=True); mirror += got
print(f"  {len(mirror)} mirror images", flush=True)
print("hashing ours ...", flush=True)
ours = load(OURS, False)
print(f"  {len(ours)} imported images", flush=True)

MAXD = 24          # 256-bit hash; allow for resampling/compression differences
results, upgrades = [], []
for o in ours:
    oa = o["w"] / o["h"]
    best = None
    for m in mirror:
        d = bin(o["hash"] ^ m["hash"]).count("1")
        if d > MAXD:
            continue
        ma = m["w"] / m["h"]
        if abs(ma - oa) / oa > 0.06:      # same framing only
            continue
        cand = (d, -max(m["w"], m["h"]), m)
        if best is None or cand[:2] < best[:2]:
            best = cand
    if best is None:
        results.append((o, None, 0))
        continue
    m = best[2]
    gain = max(m["w"], m["h"]) / max(o["w"], o["h"])
    results.append((o, m, gain))
    if gain >= 1.25:
        upgrades.append((o, m, gain))

small = [r for r in results if max(r[0]['w'], r[0]['h']) < 700]
small_up = [r for r in small if r[2] >= 1.25]
print(f"\nof the {len(small)} LOW-RES imports (<700px): {len(small_up)} can be upgraded")
matched = [r for r in results if r[1]]
print(f"\nmatched {len(matched)}/{len(ours)} to a mirror image")
print(f"UPGRADEABLE (mirror >=1.25x bigger): {len(upgrades)}")
tot_old = sum(max(o['w'], o['h']) for o, _, _ in upgrades)
if upgrades:
    print(f"  median gain: {sorted(g for _,_,g in upgrades)[len(upgrades)//2]:.1f}x")
    print("  biggest wins:")
    for o, m, g in sorted(upgrades, key=lambda r: -r[2])[:10]:
        print(f"    {max(o['w'],o['h']):>5}px -> {max(m['w'],m['h']):>5}px  ({g:>4.1f}x)  "
              f"{o['path'].name[:44]:46} <= {m['path'].name[:40]}")

out = [{"ours": str(o["path"]), "mirror": str(m["path"]),
        "old": max(o["w"], o["h"]), "new": max(m["w"], m["h"]), "gain": round(g, 2)}
       for o, m, g in upgrades]
Path(sys.argv[1]).write_text(json.dumps(out, indent=1), encoding="utf-8")
print(f"\nwrote plan -> {sys.argv[1]}")
