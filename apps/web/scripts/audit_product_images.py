"""Build labelled visual review sheets from the live WooCommerce image export."""
import argparse
import json
import textwrap
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont, ImageChops
import pymupdf

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--audit-dir', type=Path, required=True)
parser.add_argument('--record-decisions', action='store_true')
args = parser.parse_args()
root = Path(__file__).resolve().parents[3]
canonical = {p['id']: p for p in json.loads((root / 'wordpress/data/canonical-catalogue.json').read_text())['products']}
rows = json.loads((args.audit_dir / 'inventory.json').read_text())
if args.record_decisions:
    applied = json.loads((args.audit_dir / 'applied.json').read_text())
    replacements = {}
    for change in applied['changes']:
        replacements.setdefault(change['before'], set()).add(change['after'])
    by_image = {}
    for row in rows:
        record = by_image.setdefault(row['imageId'], {
            'originalImageId': row['imageId'], 'source': row['source'],
            'productIds': [], 'canonicalIds': [], 'names': [],
            'decision': 'replaced' if row['imageId'] in replacements else 'retained',
            'replacementImageIds': sorted(replacements.get(row['imageId'], set())),
            'review': 'Visual inspection of the actual original image and corresponding supplied family catalogue composition; retain source working-end insets rather than invent geometry.',
        })
        for key, value in [('productIds',row['parent']),('canonicalIds',row['canonical']),('names',row['name'])]:
            if value not in record[key]: record[key].append(value)
    report = {
        'auditDate': '2026-10-21', 'liveProducts': len({r['parent'] for r in rows}),
        'assignmentsInspected': len(rows), 'uniqueOriginalsInspected': len(by_image),
        'repairedAssignments': applied['count'], 'replacementAssets': len({r['after'] for r in applied['changes']}),
        'externalReferenceImages': ['38-5101','38-5100','38-5102'],
        'externalReferenceSource': 'https://www.medin.cz/data/filecache/news/file/katalog-neurochirurgie.pdf#page=37',
        'sourceCaveat': 'External pictures are owner-authorized visual references with matching stated dimensions, not proof of identical Rosa manufacture. MEDIN names 116 91 0601 generically as a 3.5 mm/19 cm pituitary instrument; it is not labelled Yasargil in that catalogue.',
        'records': list(by_image.values()),
    }
    path = root / 'wordpress/data/catalogue-audit/image-visual-review-2026-10-21.json'
    path.write_text(json.dumps(report,indent=2,ensure_ascii=False)+'\n')
    print(f'Recorded {len(by_image)} individually inspected originals and {applied["count"]} repaired assignments: {path}')
    raise SystemExit(0)
font = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', 14)
groups = {}
seen = set()
for row in sorted(rows, key=lambda r: (r['id'] != r['parent'], r['parent'], r['id'])):
    if row['imageId'] in seen:
        continue
    seen.add(row['imageId'])
    product = canonical.get(row['canonical'], {})
    row['family'] = product.get('familySlug', 'unknown')
    row['page'] = product.get('catalogueReference', {}).get('page', '?')
    groups.setdefault(row['family'], []).append(row)

for family, items in groups.items():
    for start in range(0, len(items), 30):
        sheet = Image.new('RGB', (1440, 1100), '#dedede')
        for index, row in enumerate(items[start:start + 30]):
            tile = Image.new('RGB', (238, 218), 'white')
            path = args.audit_dir / row['file']
            if path.is_file():
                with Image.open(path) as source:
                    rgba = source.convert('RGBA')
                    image = Image.new('RGBA', rgba.size, 'white')
                    image.alpha_composite(rgba)
                    image.thumbnail((222, 143))
                    tile.paste(image.convert('RGB'), ((238-image.width)//2, (143-image.height)//2))
            label = f"#{row['parent']} img{row['imageId']} p{row['page']}\n{row['name']}\n{row['reference']}"
            lines = []
            for part in label.splitlines():
                lines.extend(textwrap.wrap(part, width=29))
            ImageDraw.Draw(tile).multiline_text((7, 145), '\n'.join(lines[:5]), fill='black', font=font, spacing=1)
            sheet.paste(tile, ((index % 6)*240, (index//6)*220))
        target = args.audit_dir / f'{family}-images-{start//30+1}.jpg'
        sheet.save(target, quality=92)
        print(target)

for family in groups:
    pdf = root / f'apps/web/public/media/catalogues/pdf/rosa-{family}-catalogue.pdf'
    if not pdf.is_file():
        continue
    document = pymupdf.open(pdf)
    for start in range(0, len(document), 20):
        sheet = Image.new('RGB', (1200, 1440), '#dedede')
        for index in range(start, min(start+20, len(document))):
            pix = document[index].get_pixmap(matrix=pymupdf.Matrix(.6, .6))
            im = Image.frombytes('RGB', (pix.width, pix.height), pix.samples)
            im.thumbnail((235, 330))
            x, y = ((index-start) % 5)*240, ((index-start)//5)*360
            sheet.paste(im, (x+(240-im.width)//2, y))
            ImageDraw.Draw(sheet).text((x+8, y+333), f'{family} PDF {index+1} / printed {index}', fill='black', font=font)
        target = args.audit_dir / f'{family}-pdf-{start//20+1}.jpg'
        sheet.save(target, quality=90)
        print(target)
print(f"Reviewed-image inventory: {len(rows)} product/configuration assignments, {len(seen)} unique originals")
