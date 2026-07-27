#!/usr/bin/env python3
"""
Shrink the delivered weight of assets/products/ without touching composition.

This is pure optimisation — resize-cap plus re-encode. Unlike
clean_product_photos.py there is no cutout, no background replacement and no
sharpening, so the brand's original gallery photography is preserved exactly
as shot; only pixels-per-file and encoder settings change.

Why it is needed: gallery images come straight from the site mirror at up to
3840px and are served to a 5-column thumbnail grid, so product pages were
pulling several MB (worst case 8.4MB) of images that render a few hundred
pixels wide.

Filenames and extensions are preserved — labbok_product_images.url references
them, so nothing in the database changes.

Usage (from labbok-store/):
  python scripts/optimize_product_images.py --dry-run     # report only
  python scripts/optimize_product_images.py               # apply
Options:
  --dir DIR    folder to optimise (default assets/products)
  --max N      longest-edge cap in px (default 1600)
  --quality N  JPEG/WebP quality (default 88)
  --dry-run    report the saving without writing
"""
import argparse
from pathlib import Path

from PIL import Image, ImageOps
Image.MAX_IMAGE_PIXELS = None

EXT = {".jpg", ".jpeg", ".png", ".webp"}


def optimise(path: Path, cap: int, quality: int, dry: bool):
    before = path.stat().st_size
    im = Image.open(path)
    im = ImageOps.exif_transpose(im)
    ext = path.suffix.lower()

    resized = False
    if max(im.size) > cap:
        s = cap / max(im.size)
        im = im.resize((max(1, round(im.width * s)), max(1, round(im.height * s))), Image.LANCZOS)
        resized = True

    if dry:
        # Encode to memory to measure the real saving without touching the file.
        import io
        buf = io.BytesIO()
        _encode(im, ext, quality, buf)
        return before, buf.tell(), resized

    tmp = path.with_suffix(path.suffix + ".tmp")
    _encode(im, ext, quality, tmp)
    after = tmp.stat().st_size
    if after < before:                 # never make a file bigger
        tmp.replace(path)
    else:
        tmp.unlink()
        after = before
    return before, after, resized


def _encode(im: Image.Image, ext: str, quality: int, target):
    if ext in (".jpg", ".jpeg"):
        im.convert("RGB").save(target, "JPEG", quality=quality, optimize=True, progressive=True)
    elif ext == ".webp":
        im.convert("RGB").save(target, "WEBP", quality=quality, method=6)
    else:
        # PNG: keep it lossless, but drop to a palette when the image genuinely
        # has few colours (flat product-on-white shots) — photographs stay RGB.
        out = im.convert("RGBA") if im.mode in ("RGBA", "LA", "P") else im.convert("RGB")
        if out.mode == "RGB":
            pal = out.quantize(colors=256, method=Image.MEDIANCUT)
            if len(set(out.getdata())) <= 256:
                out = pal
        out.save(target, "PNG", optimize=True, compress_level=9)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dir", default="assets/products")
    ap.add_argument("--max", type=int, default=1600)
    ap.add_argument("--quality", type=int, default=88)
    ap.add_argument("--dry-run", action="store_true")
    a = ap.parse_args()

    files = sorted(p for p in Path(a.dir).iterdir() if p.suffix.lower() in EXT)
    tb = ta = n = shrunk = 0
    for p in files:
        try:
            b, af, rz = optimise(p, a.max, a.quality, a.dry_run)
        except Exception as e:
            print(f"  FAILED {p.name}: {e}")
            continue
        tb += b; ta += af; n += 1
        if af < b * 0.98:
            shrunk += 1
    verb = "would save" if a.dry_run else "saved"
    print(f"{n} files | {shrunk} shrunk | {tb/1e6:.1f} MB -> {ta/1e6:.1f} MB "
          f"({verb} {(tb-ta)/1e6:.1f} MB, {100*(tb-ta)/tb:.0f}%)")


if __name__ == "__main__":
    main()
