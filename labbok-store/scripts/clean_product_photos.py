#!/usr/bin/env python3
"""
Clean up LABBOK product photos for the catalogue:

  AI background removal (rembg)  ->  clean background (white or transparent)
  ->  auto-crop to the product   ->  consistent square framing + padding
  ->  soft contact shadow        ->  gentle sharpen/contrast  ->  save

The PRODUCT is never regenerated, only cut out and recomposited, so every
label / word / colour on the packaging stays pixel-accurate. Originals in
assets/products/ are read-only; results are written to a separate folder.

Usage (from labbok-store/):
  python scripts/clean_product_photos.py --limit 4                 # test on first 4
  python scripts/clean_product_photos.py --files a.png b.jpg       # test on specific files
  python scripts/clean_product_photos.py                           # process everything
  python scripts/clean_product_photos.py --transparent             # transparent PNGs instead of white
Options:
  --in DIR         input folder   (default assets/products)
  --out DIR        output folder  (default assets/products-clean)
  --size N         MAX output square size in px (default 2000); never upscales
  --min-size N     floor for very small sources (default 700); 0 disables
  --fill F         fraction of the frame the product fills (default 0.82)
  --transparent    keep alpha (PNG) instead of compositing on white
  --no-shadow      skip the contact shadow
  --alpha-matting  slower, cleaner edges (good for fuzzy/soft product edges)
  --model NAME     rembg model (default u2net; try isnet-general-use)
"""
import argparse, io, os, sys, time
from pathlib import Path

from PIL import Image, ImageFilter, ImageEnhance, ImageOps, ImageDraw
Image.MAX_IMAGE_PIXELS = None  # trust our own product files

IMG_EXTS = {".jpg", ".jpeg", ".png", ".webp"}


def build_session(model: str):
    from rembg import new_session
    return new_session(model)


def cut_out(im: Image.Image, session, alpha_matting: bool) -> Image.Image:
    """Return an RGBA image of the product with the background removed."""
    from rembg import remove
    out = remove(
        im.convert("RGBA"),
        session=session,
        alpha_matting=alpha_matting,
        alpha_matting_foreground_threshold=240,
        alpha_matting_background_threshold=15,
        alpha_matting_erode_size=11,
        post_process_mask=True,
    )
    return out.convert("RGBA")


def contact_shadow(canvas: int, prod: Image.Image, ox: int, oy: int) -> Image.Image:
    """A soft elliptical shadow pooled under the product's base.

    Offsetting the whole silhouette downwards (the obvious approach) reads as a
    grey ghost of the bottle rather than a shadow, which is very visible on tall
    products. Real studio shots pool the shadow where the product MEETS the
    surface, so we measure the product's width across its bottom rows and lay a
    blurred ellipse there instead.
    """
    a = prod.getchannel("A")
    w, h = prod.size
    foot = a.crop((0, int(h * 0.92), w, h))          # bottom 8% == the contact edge
    fb = foot.getbbox()
    if fb is None:                                    # fully transparent base -> no shadow
        return Image.new("RGBA", (canvas, canvas), (0, 0, 0, 0))
    base_w = max(fb[2] - fb[0], int(w * 0.25))
    cx = ox + (fb[0] + fb[2]) // 2
    cy = oy + h

    sh = Image.new("L", (canvas, canvas), 0)
    rx = int(base_w * 0.62)
    ry = max(3, int(base_w * 0.10))                   # squashed: it lies on the ground
    ImageDraw.Draw(sh).ellipse([cx - rx, cy - ry, cx + rx, cy + ry], fill=105)
    sh = sh.filter(ImageFilter.GaussianBlur(max(3, int(base_w * 0.055))))

    layer = Image.new("RGBA", (canvas, canvas), (35, 28, 22, 0))   # warm brand ink
    layer.putalpha(sh)
    return layer


def frame_square(cut: Image.Image, cap: int, floor: int, fill: float,
                 transparent: bool, shadow: bool):
    """Auto-crop to the product, centre it in a square, add shadow, flatten.

    Returns (image, mode) where mode is "down" | "native" | "up" — that decides
    how much sharpening is safe later.

    `floor` keeps pathological cases usable: a few sources are so small that the
    product crop lands under 100px, and product.php swaps gallery images into the
    LARGE main viewer, so those need a modest upscale. It is capped well below the
    old blanket 1200px so nothing gets a 5x blow-up.

    The frame is built at the product's NATIVE pixel size and only ever shrunk:
    `cap` is a maximum, never a target. Forcing every photo up to a fixed size
    turned 240px gallery thumbnails into 1200px mush — enlarging cannot add
    detail it can only soften, so small sources now stay small and sharp.
    """
    alpha = cut.getchannel("A")
    bbox = alpha.getbbox()
    if bbox is None:                      # nothing detected -> just return padded original
        bbox = (0, 0, cut.width, cut.height)
    prod = cut.crop(bbox)
    w, h = prod.size

    # Canvas sized so the product fills `fill` of the largest dimension.
    canvas = max(int(round(max(w, h) / fill)), max(w, h) + 2)
    ox, oy = (canvas - w) // 2, (canvas - h) // 2

    base = Image.new("RGBA", (canvas, canvas), (0, 0, 0, 0) if transparent else (255, 255, 255, 255))

    if shadow and not transparent:
        base = Image.alpha_composite(base, contact_shadow(canvas, prod, ox, oy))

    layer = Image.new("RGBA", (canvas, canvas), (0, 0, 0, 0))
    layer.paste(prod, (ox, oy), prod)
    base = Image.alpha_composite(base, layer)

    if canvas > cap:                                  # too big -> downscale (safe, adds crispness)
        return base.resize((cap, cap), Image.LANCZOS), "down"
    if floor and canvas < floor:                      # very small source -> modest, unsharpened upscale
        return base.resize((floor, floor), Image.LANCZOS), "up"
    return base, "native"


def enhance(im: Image.Image, transparent: bool, mode: str) -> Image.Image:
    """Conservative polish — preserve brand colours, just crisp it up a touch.

    Sharpening is scale-aware: a downscaled image can take a real unsharp pass,
    but native/small images must not be stacked with two sharpeners or the
    labels pick up crunchy halos.
    """
    if transparent:
        rgb, a = im.convert("RGB"), im.getchannel("A")
    else:
        rgb, a = im.convert("RGB"), None
    rgb = ImageEnhance.Contrast(rgb).enhance(1.03)
    if mode == "down":        # resampling down already adds bite; a real pass is safe
        rgb = rgb.filter(ImageFilter.UnsharpMask(radius=1.6, percent=65, threshold=3))
    elif mode == "native":
        rgb = rgb.filter(ImageFilter.UnsharpMask(radius=1.0, percent=30, threshold=4))
    # mode == "up": deliberately NO sharpening — it only carves halos into
    # interpolated pixels, which is exactly what made the old output look mushy.
    if a is not None:
        rgb = rgb.convert("RGBA"); rgb.putalpha(a)
    return rgb


def save(im: Image.Image, dst: Path, transparent: bool):
    ext = dst.suffix.lower()
    dst.parent.mkdir(parents=True, exist_ok=True)
    if transparent:
        dst = dst.with_suffix(".png")
        im.save(dst, "PNG", optimize=True)
    elif ext in (".jpg", ".jpeg"):
        im.convert("RGB").save(dst, "JPEG", quality=94, optimize=True, progressive=True)
    elif ext == ".webp":
        im.convert("RGB").save(dst, "WEBP", quality=94, method=6)
    else:  # .png -> keep filename, flat RGB (no alpha) on white
        im.convert("RGB").save(dst, "PNG", optimize=True)
    return dst


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--in", dest="indir", default="assets/products")
    ap.add_argument("--out", dest="outdir", default="assets/products-clean")
    ap.add_argument("--size", type=int, default=2000)   # CAP, not a target: never upscales
    ap.add_argument("--min-size", dest="min_size", type=int, default=700)  # floor for tiny sources
    ap.add_argument("--fill", type=float, default=0.82)
    ap.add_argument("--limit", type=int, default=0)
    ap.add_argument("--files", nargs="*", default=None)
    ap.add_argument("--transparent", action="store_true")
    ap.add_argument("--no-shadow", dest="shadow", action="store_false")
    ap.add_argument("--alpha-matting", action="store_true")
    ap.add_argument("--model", default="u2net")
    args = ap.parse_args()

    indir, outdir = Path(args.indir), Path(args.outdir)
    if args.files:
        files = [indir / f for f in args.files]
    else:
        files = sorted(p for p in indir.iterdir() if p.suffix.lower() in IMG_EXTS)
        if args.limit:
            files = files[: args.limit]

    if not files:
        print("No input images found in", indir); sys.exit(1)

    print(f"rembg model: {args.model} | {len(files)} image(s) | "
          f"{'transparent PNG' if args.transparent else 'white background'} | out: {outdir}")
    session = build_session(args.model)

    ok = fail = 0
    t0 = time.time()
    for i, src in enumerate(files, 1):
        try:
            im = Image.open(src)
            im = ImageOps.exif_transpose(im)
            cut = cut_out(im, session, args.alpha_matting)
            framed, mode = frame_square(cut, args.size, args.min_size, args.fill,
                                        args.transparent, args.shadow)
            final = enhance(framed, args.transparent, mode)
            dst = save(final, outdir / src.name, args.transparent)
            ok += 1
            print(f"[{i}/{len(files)}] {src.name} -> {dst.name} {final.size[0]}px [{mode}]")
        except Exception as e:
            fail += 1
            print(f"[{i}/{len(files)}] FAILED {src.name}: {e}")
    print(f"\nDone: {ok} ok, {fail} failed in {time.time()-t0:.1f}s -> {outdir}")


if __name__ == "__main__":
    main()
