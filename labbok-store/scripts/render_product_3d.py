#!/usr/bin/env python3
"""
Cut a product out and render it as if it were standing on a surface.

This is the third attempt at the cutout look and it targets the three specific
complaints about the first two:

  "cut"            -> isnet-general-use with alpha matting instead of u2net, and the
                      product is never resampled up, so edges stay intact rather than
                      clipping where the product met its old backdrop.
  "not symmetrical"-> every product is scaled by HEIGHT to the same fraction of the frame
                      and set on a shared baseline, so a tall bottle and a squat tub relate
                      to each other the way they would on a real shelf.
  "not 3d"         -> a real contact shadow: a tight, dark occlusion core exactly where the
                      product meets the surface, plus a wide soft pool around it. That
                      contact darkening is what makes an object read as PLACED. The earlier
                      version offset the whole silhouette (a grey ghost of the bottle) and
                      then a mirror reflection, which read as flat and dated.

Nothing is regenerated — the product is the original pixels, so labels stay exact.

Usage (from labbok-store/):
  python scripts/render_product_3d.py OUTDIR file1 file2 ...
  python scripts/render_product_3d.py OUTDIR --all
"""
import sys
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter, ImageEnhance, ImageOps
Image.MAX_IMAGE_PIXELS = None

SRC = Path("assets/products-source")
MODEL = "isnet-general-use"
CAP = 1600          # max output edge; never upscales past the product's own resolution
FILL_H = 0.66       # product height as a fraction of the frame
BASELINE = 0.86     # where the product's feet sit, as a fraction of frame height
EXT = {".png", ".jpg", ".jpeg", ".webp"}


def cut(path, session, matting=True):
    from rembg import remove
    im = ImageOps.exif_transpose(Image.open(path)).convert("RGBA")
    out = remove(im, session=session, alpha_matting=matting,
                 alpha_matting_foreground_threshold=252,
                 alpha_matting_background_threshold=6,
                 alpha_matting_erode_size=3,          # small: large erode is what ate edges
                 post_process_mask=True)
    return out.convert("RGBA")


def drop_fragments(img, keep_ratio=0.35):
    """Delete stray cut-out pieces that are not the product.

    A matting model happily keeps anything that is not background, which on styled
    shots means award badges, a slice of the podium the bottle stood on, or a prop.
    Those survive as small islands far from the product and read as debris floating on
    the white. Keep the largest island plus anything at least `keep_ratio` of its area,
    so genuine multi-item shots (a combo of two bottles) survive while badges and
    backdrop crumbs do not.
    """
    import numpy as np
    from scipy import ndimage
    a = np.asarray(img.getchannel("A"))
    lab, n = ndimage.label(a > 12)
    if n <= 1:
        return img, 0
    areas = ndimage.sum(a > 12, lab, range(1, n + 1))
    biggest = areas.max()
    keep = {i + 1 for i, ar in enumerate(areas) if ar >= biggest * keep_ratio}
    if len(keep) == n:
        return img, 0
    mask = np.isin(lab, list(keep))
    out = np.array(img)
    out[..., 3] = np.where(mask, out[..., 3], 0)
    return Image.fromarray(out, "RGBA"), n - len(keep)


def base_width(alpha):
    """Width of the product across its lowest rows — where it touches the surface."""
    w, h = alpha.size
    foot = alpha.crop((0, int(h * 0.94), w, h))
    bb = foot.getbbox()
    if not bb:
        bb = (0, 0, w, h)
    return max(bb[2] - bb[0], int(w * 0.18)), (bb[0] + bb[2]) // 2


def render(cut_img, keep_ratio=0.35, transparent=False):
    cut_img, dropped = drop_fragments(cut_img, keep_ratio)
    if dropped:
        print(f"      dropped {dropped} stray piece(s)")
    a = cut_img.getchannel("A")
    bb = a.getbbox()
    if bb is None:
        return None
    prod = cut_img.crop(bb)
    pw, ph = prod.size

    # Frame from the product's own resolution — only ever shrink.
    size = min(CAP, max(int(ph / FILL_H), int(pw / 0.86), 320))
    th = int(size * FILL_H)
    s = th / ph
    if pw * s > size * 0.86:
        s = size * 0.86 / pw
    prod = prod.resize((max(1, int(pw * s)), max(1, int(ph * s))), Image.LANCZOS)
    pw, ph = prod.size
    ox = (size - pw) // 2
    oy = int(size * BASELINE) - ph

    if transparent:
        # No painted background at all: the card (#f3efe8) and the carousel band (#e8ddd0)
        # are different colours, so any baked-in colour is wrong in one of them. The shadow
        # is drawn straight onto alpha so it tints whatever sits behind it.
        canvas = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    else:
        canvas = Image.new("RGB", (size, size), (255, 255, 255))
        floor = Image.new("L", (size, size), 0)
        fd = ImageDraw.Draw(floor)
        for i in range(int(size * 0.30)):
            y = int(size * BASELINE) + i
            if y >= size:
                break
            fd.line([(0, y), (size, y)], fill=int(14 * (i / (size * 0.30))))
        floor = floor.filter(ImageFilter.GaussianBlur(size * 0.02))
        canvas = Image.composite(Image.new("RGB", (size, size), (226, 220, 211)), canvas, floor)
        canvas = canvas.convert("RGBA")

    bw, bcx = base_width(prod.getchannel("A"))
    cx, cy = ox + bcx, oy + ph

    def shade(mask, rgb, blur):
        """Lay a soft shadow that works on any backdrop colour."""
        m = mask.filter(ImageFilter.GaussianBlur(blur))
        layer = Image.new("RGBA", (size, size), rgb + (0,))
        layer.putalpha(m)
        return layer

    pool = Image.new("L", (size, size), 0)
    rx, ry = int(bw * 0.95), max(4, int(size * 0.030))
    ImageDraw.Draw(pool).ellipse([cx - rx, cy - ry, cx + rx, cy + ry], fill=86)
    canvas = Image.alpha_composite(canvas, shade(pool, (58, 50, 42), size * 0.030))

    core = Image.new("L", (size, size), 0)
    rx2, ry2 = int(bw * 0.50), max(2, int(size * 0.009))
    ImageDraw.Draw(core).ellipse([cx - rx2, cy - ry2, cx + rx2, cy + ry2], fill=150)
    canvas = Image.alpha_composite(canvas, shade(core, (34, 28, 23), size * 0.007))

    canvas.alpha_composite(prod, (ox, oy))
    if transparent:
        return canvas                      # keep alpha; the page supplies the backdrop
    out = canvas.convert("RGB")
    return ImageEnhance.Contrast(out).enhance(1.02)


def main():
    import argparse
    ap = argparse.ArgumentParser()
    ap.add_argument("outdir")
    ap.add_argument("files", nargs="*")
    ap.add_argument("--model", default=MODEL)
    ap.add_argument("--no-matting", dest="matting", action="store_false")
    ap.add_argument("--keep-ratio", type=float, default=0.35)
    ap.add_argument("--transparent", action="store_true")
    a = ap.parse_args()
    outdir = Path(a.outdir)
    outdir.mkdir(parents=True, exist_ok=True)
    args = a.files
    files = ([p for p in sorted(SRC.iterdir()) if p.suffix.lower() in EXT]
             if args == ["--all"] else [SRC / a for a in args])

    from rembg import new_session
    session = new_session(a.model)
    print(f"model {a.model} | matting={a.matting} keep={a.keep_ratio} | "
          f"{len(files)} image(s) -> {outdir}", flush=True)
    for i, f in enumerate(files, 1):
        if not f.exists():
            print(f"  missing {f.name}")
            continue
        img = render(cut(f, session, a.matting), a.keep_ratio, a.transparent)
        if img is None:
            print(f"  no subject found: {f.name}")
            continue
        dst = outdir / (f.stem + ".png")
        img.save(dst, "PNG", optimize=True)
        print(f"  [{i}/{len(files)}] {f.name} -> {dst.name} {img.size[0]}px", flush=True)


if __name__ == "__main__":
    main()
