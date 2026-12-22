import pathlib,hashlib,json,shutil
src=pathlib.Path(r'D:\Website\FootFast'); dst=pathlib.Path(r'D:\Website\FoodFastV2')
manifest={str(p.relative_to(src)):hashlib.sha256(p.read_bytes()).hexdigest() for p in src.rglob('*') if p.is_file()}
(dst/'storage/app/migration/original-files.json').write_text(json.dumps(manifest,indent=2),encoding='utf-8')
shutil.copy2(src/'vuthibacdk12cntt2.sql',dst/'storage/app/migration/legacy.sql')
for folder in ['upload','assetss/images']:
 shutil.copytree(src/folder,dst/'public'/folder,dirs_exist_ok=True)
font=dst/'.taste-skill/start/playbill'
(dst/'public/css').mkdir(exist_ok=True)
for name in ['font.css','OFL.txt']:
 if (font/name).exists(): shutil.copy2(font/name,dst/'public/css'/name)
print('Source manifest:',len(manifest),'files. Copied SQL and original photos to V2 only.')
