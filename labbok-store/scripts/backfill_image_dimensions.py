#!/usr/bin/env python3
"""
Record each product image's pixel dimensions in labbok_product_images.

Needed because the homepage carousel prefers the brand's styled gallery
photography over the transparent cutout, but a chunk of that gallery was
imported at 240px — five of the twelve featured products were being blown up
from 240px to card size. Dimensions in the database let the query prefer a
styled shot only when it is actually sharp enough and fall back to the
(high-resolution) primary otherwise, instead of trading sharpness for styling.

Also useful later for width/height attributes on <img>, which stop the layout
shifting as photos load.

Run after adding or replacing product images:
  python scripts/backfill_image_dimensions.py
"""
import subprocess
from pathlib import Path

from PIL import Image
Image.MAX_IMAGE_PIXELS = None

MYSQL = r"C:/xampp/mysql/bin/mysql.exe"
DB = "labbok"
STORE = Path(__file__).resolve().parents[1]


def sql(q, fetch=True):
    args = [MYSQL, "-u", "root", "--default-character-set=utf8mb4"]
    if fetch:
        args += ["-N", "-B"]
    args += ["-e", q]
    out = subprocess.run(args, capture_output=True, text=True, encoding="utf-8")
    if out.returncode:
        raise SystemExit("mysql failed: " + (out.stderr or "")[:400])
    return out.stdout


rows = [l.split("\t") for l in sql(
    f"SELECT id, url FROM {DB}.labbok_product_images;").replace("\r", "").splitlines() if "\t" in l]

updates, missing, unchanged = [], 0, 0
for img_id, url in rows:
    f = STORE / url
    if not f.is_file():
        missing += 1
        continue
    try:
        w, h = Image.open(f).size
    except Exception:
        missing += 1
        continue
    updates.append((img_id, w, h))

# One multi-row statement per chunk keeps this to a handful of round-trips.
CHUNK = 200
for i in range(0, len(updates), CHUNK):
    part = updates[i:i + CHUNK]
    cases_w = " ".join(f"WHEN '{i_}' THEN {w}" for i_, w, _ in part)
    cases_h = " ".join(f"WHEN '{i_}' THEN {h}" for i_, _, h in part)
    ids = ", ".join(f"'{i_}'" for i_, _, _ in part)
    sql(f"UPDATE {DB}.labbok_product_images "
        f"SET width = CASE id {cases_w} END, height = CASE id {cases_h} END "
        f"WHERE id IN ({ids});", fetch=False)

print(f"përmasa të shkruara: {len(updates)} | skedarë që mungojnë: {missing}")
# ASCII only: the mysql client emits console-codepage bytes that break utf-8 decoding.
done = sql(f"SELECT COUNT(*) FROM {DB}.labbok_product_images WHERE width IS NOT NULL;")
print(f"rows with dimensions: {(done or '').strip()}")
