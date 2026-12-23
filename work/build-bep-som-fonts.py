"""Build local Latin/Vietnamese WOFF2 faces from the official Google Fonts sources.
Requires fontTools and Brotli; uses a task-local cached Brotli installation when present.
"""
from pathlib import Path
import sys, json, hashlib, unicodedata, io
sys.path.insert(0,str(Path.home()/'.codex/cache/font-build-python'))
from fontTools.ttLib import TTFont
from fontTools import subset
from fontTools.varLib.instancer import instantiateVariableFont
root=Path(__file__).resolve().parents[1]
source=root/'work/font-sources'; target=root/'public/fonts/bep-som'
faces=[
 ('BeVietnamPro-Regular.ttf','Be Vietnam Pro','normal','400','be-vietnam-pro-regular.woff2','bevietnampro'),
 ('BeVietnamPro-Medium.ttf','Be Vietnam Pro','normal','500','be-vietnam-pro-medium.woff2','bevietnampro'),
 ('BeVietnamPro-SemiBold.ttf','Be Vietnam Pro','normal','600','be-vietnam-pro-semibold.woff2','bevietnampro'),
 ('BeVietnamPro-Bold.ttf','Be Vietnam Pro','normal','700','be-vietnam-pro-bold.woff2','bevietnampro'),
 ('NotoSerifDisplay.ttf','Noto Serif Display','normal','400 700','noto-serif-display-roman.woff2','notoserifdisplay'),
 ('NotoSerifDisplay-Italic.ttf','Noto Serif Display','italic','400 700','noto-serif-display-italic.woff2','notoserifdisplay')]
chars=set()
for start,end in [(0x20,0x24F),(0x300,0x36F),(0x1E00,0x1EFF),(0x2000,0x206F),(0x20A0,0x20CF),(0x2100,0x214F),(0x2190,0x21FF),(0xFB00,0xFB06),(0xFEFF,0xFEFF),(0xFFFD,0xFFFD)]:chars.update(range(start,end+1))
probe='Đánh thức vị giác. Bếp Sớm ăâđêôơư ĂÂĐÊÔƠƯ àáảãạ ằắẳẵặ ầấẩẫậ èéẻẽẹ ềếểễệ ìíỉĩị òóỏõọ ồốổỗộ ờớởỡợ ùúủũụ ừứửữự ỳýỷỹỵ ÀÁẢÃẠ ẰẮẲẴẶ ẦẤẨẪẬ ÈÉẺẼẸ ỀẾỂỄỆ ÌÍỈĨỊ ÒÓỎÕỌ ỒỐỔỖỘ ỜỚỞỠỢ ÙÚỦŨỤ ỪỨỬỮỰ ỲÝỶỸỴ 1234567890 ₫'
rules=[];inventory=[]
for filename,family,style,weight,out,directory in faces:
 font=TTFont(source/filename)
 if 'fvar' in font:
  instantiateVariableFont(font,{'wdth':100},inplace=True)
  # Reload the serialized instance so empty gvar entries are normalized before subsetting.
  buffer=io.BytesIO();font.save(buffer);buffer.seek(0);font=TTFont(buffer)
 options=subset.Options();options.layout_features=['*'];options.notdef_glyph=True;options.notdef_outline=True;options.recommended_glyphs=True
 sub=subset.Subsetter(options=options);sub.populate(unicodes=chars);sub.subset(font)
 font.flavor='woff2';font.save(target/out);font.close()
 check=TTFont(target/out);coverage=check.getBestCmap()
 missing={c for normalization in ['NFC','NFD'] for c in unicodedata.normalize(normalization,probe) if ord(c) not in coverage}
 assert not missing,(out,missing);check.close()
 rules.append(f"@font-face{{font-family:'{family}';font-style:{style};font-weight:{weight};font-display:swap;src:url('../fonts/bep-som/{out}') format('woff2')}}")
 original=filename
 if directory=='notoserifdisplay':original='NotoSerifDisplay'+('-Italic' if style=='italic' else '')+'[wdth,wght].ttf'
 inventory.append({'file':out,'family':family,'style':style,'weight':weight,'source':'https://github.com/google/fonts/tree/main/ofl/'+directory,'sourceFile':original,'sourceSHA256':hashlib.sha256((source/filename).read_bytes()).hexdigest(),'bytes':(target/out).stat().st_size,'vietnameseNFCandNFD':True})
(root/'public/css/font.css').write_text('/* Self-hosted OFL fonts. Source and licenses: ../fonts/bep-som/. */\n'+'\n'.join(rules)+"\n:root{--font-body:'Be Vietnam Pro','Segoe UI',sans-serif;--font-display:'Noto Serif Display',Georgia,serif;--font:var(--font-body)}\n.ts-title{font-family:var(--font-display);font-weight:500;letter-spacing:-.025em}\n",encoding='utf-8')
(target/'sources.json').write_text(json.dumps(inventory,indent=2,ensure_ascii=False)+'\n',encoding='utf-8')
print(json.dumps({'faces':len(faces),'bytes':sum(i['bytes'] for i in inventory),'VietnameseNFCandNFD':True}))
