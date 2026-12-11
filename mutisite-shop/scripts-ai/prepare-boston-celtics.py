#!/usr/bin/env python3
"""Prepare source-identified products, revised English copy and original image bytes."""
import argparse
from decimal import Decimal, ROUND_HALF_UP
import hashlib
import html
import json
from pathlib import Path
import re
import shutil
from PIL import Image

parser=argparse.ArgumentParser()
parser.add_argument('source',type=Path)
parser.add_argument('output',type=Path)
a=parser.parse_args(); root=a.source.resolve(); out=a.output.resolve()
out.mkdir(parents=True,exist_ok=True); (out/'assets').mkdir(exist_ok=True)
titles={int(line.split('|',1)[0]):line.split('|',1)[1] for line in (out/'edited-titles.txt').read_text().splitlines() if line.strip()}
assert set(titles)==set(range(1,127))
products=sorted((json.loads(p.read_text()) for p in root.glob('*/meta.json')),key=lambda p:p['index'])
assert len(products)==126
players=['Jayson Tatum','Jaylen Brown','Larry Bird','Sam Hauser','Derrick White','Kevin Garnett','Brian Scalabrine','Paul Pierce','Ray Allen','Rajon Rondo','Robinson','Chuck Cooper','Neemias Queta','Paul George','Baylor Scheierman','Chris Cenac Jr.','Payton Pritchard','Hugo Gonzalez','Marcus Smart','Dennis Schroder','Al Horford','Kristaps Porzingis','Jrue Holiday']
style_notes={
 'shorts': 'A shorts option for a Celtics outfit, with the team colour kept at the centre of the design. Pair with a jersey or a plain top to change the look.',
 'hockey': 'The hockey-style silhouette gives this basketball-themed piece a different look from a conventional sleeveless jersey. Keep the rest of the outfit simple to let the Celtics design stand out.',
 'baseball': 'A baseball-inspired alternative for Celtics fans. This crossover style brings the team theme into an outfit that works beyond a traditional basketball-jersey look.',
 'cropped': 'The cropped cut offers a shorter silhouette for a different take on Celtics styling. Check the listed bust measurements when choosing a size.',
 'retro': 'The throwback theme puts an earlier Celtics look at the centre of the design. Choose it for a collection built around a particular player or season, or wear it as part of an everyday fan outfit.',
 'city': 'City Edition styling offers an alternative to the regular team-colour look. The stated season and colourway help you match this listing to the design you want.',
 'statement': 'The black Statement Edition colourway gives this Celtics design a darker look. It is an easy starting point for a simple, team-focused outfit.',
 'association': 'The white Association Edition colourway offers a clean base for Celtics styling. Match the player and edition details below to the design you are looking for.',
 'icon': 'The green Icon Edition colourway keeps a familiar Celtics colour at the forefront. Use the player, season and size details to choose the right listing for your collection.',
 'other': 'A Celtics-themed option for watching a game, building a player collection or adding a team detail to an everyday outfit. Review the photos and the listed version before selecting a size.',
}
manifest={'batch':'prokitvault-boston-celtics-20261106','target_site':'https://www.courtvoro.com','category_slug':'boston-celtics','currency':'USD','hkd_per_usd':'7.8','products':[],'assets':{}}
review=[]
def money(v): return str((Decimal(str(v))/Decimal('7.8')).quantize(Decimal('.01'),rounding=ROUND_HALF_UP))
for p in products:
    title=titles[p['index']]
    if p['index']==29: title=title.replace("Women's ",'')
    if not title.startswith('Boston Celtics'): title=title.replace(' Celtics',' Boston Celtics',1)
    player=next((n for n in players if n in title),'')
    color=title.rsplit(' - ',1)[1] if ' - ' in title else ''
    color=re.sub(r' (?:Icon|City|Association|Statement|Classic) Edition$','',color)
    edition=next((x+' Edition' for x in ['Icon','City','Association','Statement','Classic'] if x+' Edition' in title),'')
    season=re.search(r'\b(?:19|20)\d{2}(?:/\d{2})?\b',title)
    season=season.group(0) if season else ''
    versions=[x for x in ['Training','Diamond','Swingman','Fast Break','Replica','Hardwood Classics','Throwback','Select Series','Maxxed Out 2.0','Pioneers','75th Anniversary','NBA Draft','Full-Button','Button-Up','Pinstripe','Mesh','Cropped','Hockey-Style','Baseball-Style','Custom'] if x in title]
    audience=next((x for x in ['Preschool','Youth',"Women's",'Big & Tall',"Men's",'Unisex'] if x in title),'')
    sizes=p['options'][0]['values']
    assert len(sizes)==len(p['variants']) and len(sizes)==len(set(sizes))
    size_letters=[s.split(':')[0] for s in sizes]
    span=' / '.join(size_letters) if len(size_letters)<=5 else size_letters[0]+'–'+size_letters[-1]
    kind='shorts' if 'Shorts' in title else 'jersey'
    subject=(player+' fan style') if player else 'Boston Celtics fan style'
    if 'Custom' in title: focus='A custom-design Boston Celtics '+kind+' with '+(edition if edition else 'team-focused')+' styling'
    elif player: focus=player+' Boston Celtics '+kind+' with '+(edition+' styling' if edition else (versions[0]+' details' if versions else 'a team-focused look'))
    else: focus='Boston Celtics '+kind+' with '+(edition+' styling' if edition else 'a distinctive team look')
    short=focus+'. '+('The '+season+' '+color.lower()+' design is ' if season else 'The '+color.lower()+' design is ')+'available in '+span+' sizes.'
    if kind=='shorts': category='shorts'
    elif 'Hockey-Style' in title: category='hockey'
    elif 'Baseball' in title or 'Button-Up' in title or 'Full-Button' in title: category='baseball'
    elif 'Cropped' in title: category='cropped'
    elif 'Hardwood Classics' in title or 'Throwback' in title or 'Pioneers' in title: category='retro'
    else: category=next((k for k in ['city','statement','association','icon'] if k.title()+' Edition' in title),'other')
    intros=[
      f'Build your Celtics outfit around this {color.lower()} {kind}'+(f' featuring {player}' if player else '')+'.',
      f'Put {subject} at the centre of your next game-day outfit with this {color.lower()} {kind}.',
      f'Choose a {color.lower()} take on {subject} with this '+(edition+' ' if edition else '')+kind+'.',
    ]
    lead=intros[(p['index']-1)%3]
    if season: lead+=f' The listing follows the {season} design theme.'
    if 'Custom' in title: lead+=' This is the custom-design listing; check the available selections and confirm any personalisation requirements with the store before ordering.'
    facts=[('Team','Boston Celtics')]
    if player: facts.append(('Player',player))
    if season: facts.append(('Season / release',season))
    if edition: facts.append(('Edition',edition))
    if versions: facts.append(('Style',', '.join(versions)))
    if color: facts.append(('Colour',color))
    if audience: facts.append(('Fit / audience',audience))
    number=re.search(r'#(\d+)',title)
    if number: facts.append(('Player number',number.group(1)))
    measure='bust' if any('bust ' in x for x in sizes) else 'chest' if any('chest ' in x for x in sizes) else ''
    sizing=(f'Use the {measure} ranges below rather than the size letter alone. Measurements shown in the size labels are in inches; compare them with your measurements before making a selection.' if measure else 'Choose from the size labels below. For youth and preschool options, the ages shown are a guide; compare the intended fit before selecting a size.')
    if not measure and not any('Age' in x or 'Yth' in x for x in sizes): sizing='Choose from the size labels below and compare your usual fit before ordering. The available options belong to this listing, so use its selector rather than a different jersey’s size range.'
    desc='<h2>'+html.escape(title)+'</h2><p>'+html.escape(lead)+'</p><h3>Product details</h3><ul>'+''.join('<li><strong>'+html.escape(k)+':</strong> '+html.escape(v)+'</li>' for k,v in facts)+'</ul><h3>Choose your size</h3><p>'+html.escape(sizing)+'</p><ul>'+''.join('<li>'+html.escape(s)+'</li>' for s in sizes)+'</ul><h3>Style notes</h3><p>'+style_notes[category]+'</p>'
    row={'source_id':p['productId'],'source_url':p['url'],'source_index':p['index'],'source_folder':p['folder'],'source_title':p['title'],'source_subtitle':p['subtitle'],'source_description_html':p['descriptionHtml'],'source_currency':'HKD','title':title,'handle':p['handle'],'sku':'PKV-'+p['productId'],'short_description':'<p>'+html.escape(short)+'</p>','description':desc,'sizes':sizes,'tags':list(dict.fromkeys(x.strip() for x in (p['tags'].split(',') if isinstance(p['tags'],str) else p['tags']) if x.strip())),'images':[],'variants':[],'personalization_pending':'Custom' in title}
    for im in p['images']:
        src=(root/p['folder']/im['file']).resolve(); assert src.is_relative_to(root) and src.is_file()
        digest=hashlib.sha256(src.read_bytes()).hexdigest()
        with Image.open(src) as image: fmt=image.format; width,height=image.size
        suffix={'JPEG':'jpg','WEBP':'webp','PNG':'png','AVIF':'avif'}[fmt]
        fn=digest+'.'+suffix
        if digest not in manifest['assets']:
            shutil.copyfile(src,out/'assets'/fn)
            manifest['assets'][digest]={'file':'assets/'+fn,'sha256':digest,'mime':{'JPEG':'image/jpeg','WEBP':'image/webp','PNG':'image/png','AVIF':'image/avif'}[fmt],'width':width,'height':height}
        if digest not in row['images']: row['images'].append(digest)
    for v in p['variants']:
        assert v['currency']=='HKD' and Decimal(v['price'])>0
        compare=v.get('compareAtPrice')
        on_sale=bool(compare) and Decimal(compare)>Decimal(v['price'])
        row['variants'].append({'source_id':v['variantId'],'sku':v['sku'] or 'PKV-V-'+v['variantId'],'size':v['options'][0],'regular_price':money(compare if on_sale else v['price']),'sale_price':money(v['price']) if on_sale else '', 'price':money(v['price']),'available':bool(v['available']),'source_inventory':v['inventory'],'source_price_hkd':str(v['price']),'source_compare_at_price_hkd':str(compare or '')})
    manifest['products'].append(row)
    review.append('## '+str(p['index'])+'. '+title+'\n\nOriginal: '+p['title']+'\n\nShort description: '+short+'\n\n'+desc+'\n')
assert sum(len(p['variants']) for p in manifest['products'])==874
all_skus=[p['sku'] for p in manifest['products']]+[v['sku'] for p in manifest['products'] for v in p['variants']]
assert len(all_skus)==len(set(all_skus))
(out/'catalog.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2))
(out/'copy-review.md').write_text('# Boston Celtics product copy\n\n'+'\n'.join(review))
print(json.dumps({'products':len(products),'variants':874,'unique_assets':len(manifest['assets']),'source_image_references':sum(len(p['images']) for p in products),'personalization_pending':sum(p['personalization_pending'] for p in manifest['products']),'currency':'USD','rate':'1 USD = 7.8 HKD','example':manifest['products'][0]['variants'][0]['price']},ensure_ascii=False))
