"""Reproduce source-verified image repairs; preserve complete bodies and separate tip insets."""
import argparse
import json
import io
import hashlib
import textwrap
from pathlib import Path

import pymupdf
from PIL import Image, ImageChops, ImageOps, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[3]
MEDIA = ROOT / 'apps/web/public/media'
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--apply-mappings', action='store_true')
parser.add_argument('--review-dir', type=Path, default=Path('/tmp/rosa-product-image-audit'))
parser.add_argument('--external-catalogue', type=Path, default=Path('/tmp/rosa-product-image-audit/medin-neurosurgery.pdf'))
args = parser.parse_args()
sources = {
    MEDIA / 'catalogues/pdf/rosa-knives-catalogue.pdf': 'babb328d97f5dda7cf3903bc716828ddb2589c9cf64de522294973b099b49175',
    MEDIA / 'catalogues/pdf/rosa-chisels-catalogue.pdf': '52ed46c5e88008566e0ee5c65e87dc853bf6a928e05625f5d382724071c5b3a0',
    MEDIA / 'catalogues/pdf/rosa-punches-catalogue.pdf': '124db1af5b108bb1439b76750b23f7dd4aaa050cfe9f5d225bf49426ff0ff09f',
    args.external_catalogue: '5707b31ecde50914bba2e88c0c531cb00d7864dbae8c6e743b173532d7cdee15',
}
for path, expected_hash in sources.items():
    if not path.is_file() or hashlib.sha256(path.read_bytes()).hexdigest() != expected_hash:
        parser.error(f'Missing or changed reviewed source: {path}. Retrieve the documented PDF before extracting fixed page/object coordinates.')
repairs = {}

def trim(image):
    rgba = image.convert('RGBA')
    rgb = Image.new('RGBA', rgba.size, 'white')
    rgb.alpha_composite(rgba)
    rgb = rgb.convert('RGB')
    box = ImageChops.difference(rgb, Image.new('RGB', rgb.size, 'white')).convert('L').point(lambda p: 255 if p > 12 else 0).getbbox()
    if box is None:
        raise ValueError('Empty source image')
    return ImageOps.expand(rgb.crop(box), border=12, fill='white')

def crop_pdf(family, physical, box, reference_scale=1.6):
    doc = pymupdf.open(MEDIA / f'catalogues/pdf/rosa-{family}-catalogue.pdf')
    clip = pymupdf.Rect(*(value/reference_scale for value in box))
    pix = doc[physical-1].get_pixmap(matrix=pymupdf.Matrix(5, 5), clip=clip)
    return trim(Image.frombytes('RGB', (pix.width, pix.height), pix.samples))

def fit(image, width, height):
    result = image.copy()
    result.thumbnail((width, height), Image.Resampling.LANCZOS)
    return result

def compose(body, inset=None, horizontal=False):
    canvas = Image.new('RGB', (1400, 1400), 'white')
    if horizontal:
        main = fit(trim(body), 1280, 800)
        canvas.paste(main, ((1400-main.width)//2, 500+(800-main.height)//2))
        detail = fit(trim(inset), 1050, 330)
        canvas.paste(detail, ((1400-detail.width)//2, 80+(330-detail.height)//2))
    else:
        main = fit(trim(body).rotate(-22, expand=True, resample=Image.Resampling.BICUBIC, fillcolor='white'), 1000 if inset else 1200, 1200)
        region_width = 1000 if inset else 1400
        canvas.paste(main, ((region_width-main.width)//2, (1400-main.height)//2))
        if inset is not None:
            detail = fit(trim(inset), 360, 440)
            canvas.paste(detail, (1010+(360-detail.width)//2, 90))
    return canvas

def save(family, asset, image, source, note):
    directory = MEDIA / f'catalogue-preview/{family}/reviewed-20261021'
    directory.mkdir(parents=True, exist_ok=True)
    for extension, quality in [('webp', 92), ('avif', 88)]:
        image.save(directory / f'{asset}.{extension}', quality=quality)
    repairs[asset] = {
        'mediaAssetId': asset,
        'mediaPath': f'/media/catalogue-preview/{family}/reviewed-20261021/{asset}.avif',
        'mediaFallbackPath': f'/media/catalogue-preview/{family}/reviewed-20261021/{asset}.webp',
        'mediaSourceUrl': source,
        'mediaReviewNote': note,
    }

for asset, box, name in [
    ('owner-codman', (118,135,200,583), 'Codman: complete straight black-handled instrument, upper-left 36-7101 block; corrects crossed Lambotte artwork'),
    ('owner-lambotte', (158,738,228,1325), 'Lambotte: complete straight all-metal instrument, lower-left 36-7201 block; corrects crossed Codman artwork'),
]:
    save('chisels', asset, compose(crop_pdf('chisels', 6, box)), 'apps/web/public/media/catalogues/pdf/rosa-chisels-catalogue.pdf#page=6', f'exact · owner-supplied-source · {name}; visually matched to physical page 6')

buck = crop_pdf('knives', 8, (100,166,140,553))
save('knives', 'knives-buck-knife-head-options-16cm', compose(buck), 'apps/web/public/media/catalogues/pdf/rosa-knives-catalogue.pdf#page=8', 'exact · owner-supplied-source · complete Buck 16 cm instrument at the left of its own reference block; replaces detached-tip montage; visually matched to physical page 8')
ballenger = crop_pdf('knives', 8, (153,744,215,1254))
data = json.loads((ROOT / 'wordpress/data/canonical-catalogue.json').read_text())
for product in data['products']:
    if product['id'] not in ['product-knives-buck-knife-head-options-16cm', 'product-knives-ballenger-20cm']:
        continue
    body = buck if product['id'].endswith('16cm') else ballenger
    for option in product['catalogueCodes']:
        asset = option['mediaAssetId']
        if asset in repairs:
            continue
        inset = Image.open(ROOT / 'apps/web/public' / option['mediaFallbackPath'].lstrip('/'))
        save('knives', asset, compose(body, inset), option['mediaSourceUrl'], 'exact · owner-supplied-source · complete shared instrument from its own source block with separately displayed, unchanged configuration detail; no tip or shaft splicing; visually matched to physical page 8')

punch = Image.open(MEDIA / 'catalogue-preview/punches/punches-ferris-smith-cushing.webp')
for profile in range(1,4):
    asset = f'punches-ferris-smith-cushing-profile-{profile}'
    inset = Image.open(MEDIA / f'catalogue-preview/punches/{asset}.webp')
    save('punches', asset, compose(punch, inset, horizontal=True), 'apps/web/public/media/catalogues/pdf/rosa-punches-catalogue.pdf#page=11', 'exact · owner-supplied-source · complete shared Ferris-Smith-Cushing instrument and separate unchanged selected profile/opening detail; no geometry splicing; visually matched to physical page 11')

oldberg_pdf = pymupdf.open(MEDIA / 'catalogues/pdf/rosa-punches-catalogue.pdf')
# Object 165 is the lower, explicitly labelled OLDBERG body; 167 is CASPAR.
oldberg = trim(Image.open(io.BytesIO(oldberg_pdf.extract_image(165)['image'])))
canvas = Image.new('RGB', (1400,1000), 'white')
oldberg = fit(oldberg, 1260, 860)
canvas.paste(oldberg, ((1400-oldberg.width)//2, (1000-oldberg.height)//2))
save('punches', 'punches-oldberg-sharp-pituitary-rongeur', canvas, 'apps/web/public/media/catalogues/pdf/rosa-punches-catalogue.pdf#page=15', 'exact · owner-supplied-source · complete labelled Oldberg instrument without the unrelated-looking diameter-circle display; visually matched to physical page 15')

if args.external_catalogue.is_file():
    external = pymupdf.open(args.external_catalogue)
    external_source = 'https://www.medin.cz/data/filecache/news/file/katalog-neurochirurgie.pdf#page=37'
    for asset, xref, model, description in [
        ('punches-landolt-sharp-pituitary-rongeur-diameter-2-2', 229, '116 91 0600', 'Landolt pituitary instrument, 2.2 mm, 19 cm'),
        ('punches-yasargil-sharp-pituitary-rongeur-diameter-3-5', 229, '116 91 0601', 'pituitary instrument, 3.5 mm, 19 cm; dimension-matched reference for the Yasargil entry'),
        ('punches-landolt-tumor-grasping-forceps-diameter-9', 230, '116 91 0602', 'Landolt pituitary grasping instrument, 9 mm, 20 cm'),
    ]:
        photo = trim(Image.open(io.BytesIO(external.extract_image(xref)['image'])))
        canvas = Image.new('RGB', (1400,1000), 'white')
        photo = fit(photo, 1260, 860)
        canvas.paste(photo, ((1400-photo.width)//2, (1000-photo.height)//2))
        save('punches', asset, canvas, external_source, f'reference-match · owner-authorized web source on 2026-10-21 · MEDIN {model}: {description}; complete source photograph, not a diameter diagram; representative image, not a claim of Rosa manufacturer affiliation')
        repairs[asset]['mediaReferenceOnly'] = True

manifest = ROOT / 'wordpress/data/catalogue-audit/image-repairs-2026-10-21.json'
manifest.write_text(json.dumps({'date':'2026-10-21','repairs':repairs}, indent=2)+'\n')
sheet = Image.new('RGB', (1500, ((len(repairs)+5)//6)*250), '#ddd')
font = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', 13)
for index, (asset, repair) in enumerate(repairs.items()):
    tile = Image.new('RGB', (248,248), 'white')
    picture = Image.open(ROOT / 'apps/web/public' / repair['mediaFallbackPath'].lstrip('/'))
    picture.thumbnail((230,195))
    tile.paste(picture, ((248-picture.width)//2,(195-picture.height)//2))
    ImageDraw.Draw(tile).multiline_text((4,198), '\n'.join(textwrap.wrap(asset, width=31)), fill='black', font=font)
    sheet.paste(tile, ((index%6)*250,(index//6)*250))
sheet.save(args.review_dir / 'repairs-contact.jpg', quality=93)
if args.apply_mappings:
    for path in [ROOT / 'wordpress/data/canonical-catalogue.json', ROOT / 'wordpress/wp-content/plugins/rosa-medical-core/data/canonical-catalogue.json']:
        document = json.loads(path.read_text())
        for product in document['products']:
            for entry in [product, *product.get('catalogueCodes', [])]:
                asset = entry.get('mediaAssetId') or Path(entry.get('mediaPath', '')).stem
                if asset in repairs:
                    entry.update(repairs[asset])
        path.write_text(json.dumps(document, indent=2, ensure_ascii=False)+'\n')
print(f'Prepared {len(repairs)} source-backed complete-image assets; mappings applied: {args.apply_mappings}')
