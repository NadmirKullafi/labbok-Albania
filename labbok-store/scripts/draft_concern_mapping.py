#!/usr/bin/env python3
"""
Draft the "Bli sipas shqetësimit" (shop-by-concern) product mapping from each
product's OWN copy, and emit a migration plus a human review file.

Why: the hand-written mapping in labbok_concerns_seed.sql put the same sets and
bundles into nearly every concern (Hydration & Radiance Set was in 7 of 8), tagged
cleansers as "Mbushje" and lip balms as "Fortësim", and left 24 of 58 published
products untagged. The filter query in shop.php was always correct — the data was not.

Every tag here must be earned by a keyword found in the product's own name,
description or ingredients, so the claim traces back to existing brand copy rather
than being invented. Two guards stop the old noise problem:
  * a product is capped at MAX_PER_PRODUCT concerns (highest scoring win)
  * a name hit outweighs a description hit, so "Anti-Aging Day Cream" lands in
    Anti-Age rather than in whatever its description mentions in passing

This DRAFTS only. Review concern-mapping-review.txt, then apply the SQL.

Usage (from labbok-store/):
  C:/xampp/php/php.exe -r "..."     # not needed; this is pure python + mysql client
  python scripts/draft_concern_mapping.py
"""
import re
import subprocess
from pathlib import Path

MYSQL = r"C:/xampp/mysql/bin/mysql.exe"
DB = "labbok"
MAX_PER_PRODUCT = 3          # a product belongs to its strongest few concerns, not 6-7
MIN_SCORE = 3               # WEAK (single-signal) matches are excluded; a name hit scores 6
MAX_PER_CONCERN = 12        # a concern page must stay a curated shortlist, not the catalogue
MIGRATION = Path("database/labbok_migration_2026_07d_concerns.sql")
REVIEW = Path("database/concern-mapping-review.txt")

# slug -> (label, keywords). Keywords are matched case-insensitively as substrings.
CONCERNS = {
    "hidratim":  ("Hidratim (hydration)",
                  ["hydrat", "moistur", "hyaluronic", "dehydrat", "dry skin", "thirst", "ectoin"]),
    "anti-age":  ("Anti-Age",
                  ["anti-aging", "antiaging", "anti aging", "wrinkle", "ageing", "aging",
                   "youthful", "rejuven", "collagen", "mature skin", "age defense"]),
    "shkelqim":  ("Shkëlqim (glow/radiance)",
                  ["glow", "radian", "luminous", "dull", "vitamin c", "revitaliz", "illuminat"]),
    "qetesues":  ("Qetësues (soothing)",
                  ["sooth", "calm", "calendula", "chamomile", "arnica", "irritat",
                   "redness", "inflamm", "oat "]),
    "mbushje":   ("Mbushje (plumping/volume)",
                  ["plump", "volumiz", "volume", "densit", "fuller", "filling"]),
    "fortesim":  ("Fortësim (firming)",
                  ["firm", "lift", "elastic", "tighten", "sagg"]),   # NOT "peptide": it dragged
                                                                       # the lightening serums in here
    "ndjeshme":  ("Lëkurë e ndjeshme (sensitive)",
                  ["sensitive", "gentle", "mild", "rosacea", "delicate", "hypoallergen",
                   "fragrance-free", "fragrance free"]),
    "ton":       ("Ton i njëtrajtshëm (even tone)",
                  ["lightening", "even tone", "eventone", "even-tone", "pigment", "dark spot",
                   "discolor", "melasma", "brighten", "spot correct"]),
}


def q(sql):
    out = subprocess.run([MYSQL, "-u", "root", "--default-character-set=utf8mb4", "-N", "-B",
                          "-e", sql], capture_output=True, text=True, encoding="utf-8")
    if out.returncode:
        raise SystemExit("mysql failed: " + out.stderr[:400])
    return [l.replace("\r", "").split("\t") for l in out.stdout.splitlines() if l.strip()]


rows = q(f"""SELECT p.slug, p.name,
                    REPLACE(REPLACE(COALESCE(p.description,''),'\\n',' '),'\\t',' '),
                    REPLACE(REPLACE(COALESCE(p.ingredients,''),'\\n',' '),'\\t',' ')
             FROM {DB}.labbok_products p WHERE p.is_published = 1 ORDER BY p.name;""")

proposal, unmatched = {}, []
for slug, name, desc, ing in rows:
    nlow, blow = name.lower(), (desc + " " + ing).lower()
    scores = {}
    for ck, (_, kws) in CONCERNS.items():
        s = sum(6 for k in kws if k in nlow) + sum(1 for k in kws if k in blow)
        if s:
            scores[ck] = s
    if not scores:
        unmatched.append((slug, name))
        continue
    strong = [(ck, sc) for ck, sc in sorted(scores.items(), key=lambda kv: -kv[1]) if sc >= MIN_SCORE]
    if not strong:
        unmatched.append((slug, name))
        continue
    for ck, sc in strong[:MAX_PER_PRODUCT]:
        proposal.setdefault(ck, []).append((slug, name, sc))

# Keep each concern a shortlist: strongest matches win, the tail is dropped.
for ck in list(proposal):
    proposal[ck] = sorted(proposal[ck], key=lambda t: -t[2])[:MAX_PER_CONCERN]
tagged = {s for v in proposal.values() for s, _, _ in v}
dropped = [(r[0], r[1]) for r in rows if r[0] not in tagged]
unmatched = sorted({(s, n) for s, n in unmatched + dropped})
lines = ["LABBOK — proposed 'Bli sipas shqetësimit' mapping (DRAFT — review before applying)",
         "=" * 78,
         "Every product below matched a keyword in its own name/description/ingredients.",
         "STRONG = matched in the product NAME. ok = several description hits. WEAK = one weak",
         "signal, most likely to be wrong — read these first and delete what does not belong.",
         f"A product is capped at {MAX_PER_PRODUCT} concerns. Name matches outweigh description matches.",
         ""]
for ck, (label, _) in CONCERNS.items():
    items = sorted(proposal.get(ck, []), key=lambda t: -t[2])
    lines.append(f"### {label}  —  {len(items)} products")
    for slug, name, sc in items:
        tag = "STRONG" if sc >= 6 else ("ok    " if sc >= 3 else "WEAK  ")
        lines.append(f"    {tag} [{sc:>3}] {name}")
    lines.append("")
lines.append(f"### NOT TAGGED — {len(unmatched)} products (no concern keyword in their copy)")
for slug, name in unmatched:
    lines.append(f"    {name}")
REVIEW.write_text("\n".join(lines) + "\n", encoding="utf-8")

sql = ["-- Re-curated 'Bli sipas shqetësimit' mapping.",
       "-- Generated by scripts/draft_concern_mapping.py from each product's own copy.",
       "-- Replaces the seed mapping, which tagged the same sets/bundles into nearly every",
       "-- concern and left 24 published products untagged. Import with utf8mb4.",
       "", "USE `labbok`;", "SET NAMES utf8mb4;", "",
       "DELETE FROM `labbok_product_concerns`;", ""]
for ck, items in proposal.items():
    if not items:
        continue
    slugs = ", ".join("'" + s.replace("'", "''") + "'" for s, _, _ in sorted(items))
    sql.append(f"-- {CONCERNS[ck][0]} ({len(items)} products)")
    sql.append("INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)")
    sql.append("SELECT p.id, c.id FROM `labbok_products` p "
               f"JOIN `labbok_concerns` c ON c.slug = '{ck}'")
    sql.append(f"WHERE p.slug IN ({slugs});")
    sql.append("")

# A homepage tile leading to an empty result page is worse than no tile, so the migration
# also syncs is_active: concerns left with no products are hidden, concerns that have
# products are shown. Re-running restores a concern the moment its products come back.
empty = [ck for ck in CONCERNS if not proposal.get(ck)]
filled = [ck for ck in CONCERNS if proposal.get(ck)]
sql.append("-- Hide concerns that ended up with no products; show the ones that have some.")
if empty:
    sql.append("UPDATE `labbok_concerns` SET `is_active` = 0 WHERE `slug` IN ("
               + ", ".join("'" + c + "'" for c in empty) + ");")
if filled:
    sql.append("UPDATE `labbok_concerns` SET `is_active` = 1 WHERE `slug` IN ("
               + ", ".join("'" + c + "'" for c in filled) + ");")
sql.append("")

MIGRATION.write_text("\n".join(sql) + "\n", encoding="utf-8")

total = sum(len(v) for v in proposal.values())
print(f"products: {len(rows)} | tagged: {len(rows)-len(unmatched)} | untagged: {len(unmatched)} | tags: {total}")
for ck, (label, _) in CONCERNS.items():
    print(f"   {len(proposal.get(ck,[])):>3}  {label}")
print(f"\nreview -> {REVIEW}\nmigration (NOT applied) -> {MIGRATION}")
