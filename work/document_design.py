from pathlib import Path
import json,datetime,math
root=Path(r'D:\Website\FoodFastV2')
assert not (root/'DESIGN.md').exists()
overview='FoodFast uses a photographic menu language: real meal images, clear names and prices, and direct controls. Dark brown typography provides structure while FoodFast orange marks emphasis and white or pale peach surfaces keep ordering legible.\n\nThe same visual vocabulary continues into management with denser tables and forms. Existing supplied photographs and the FoodFast logo remain the product imagery; Familjen Grotesk is served locally with its OFL license.'
chars=['Real meal photography leads the product presentation.','Brown text and orange emphasis sit on quiet light surfaces.','Rounded controls remain distinct from rectangular photographic composition.','Storefront spacing opens up; management tables keep records compact.']
rules=[{'name':'The Price Pair Rule','body':'Show the current price in strong orange text; show the previous price smaller and struck through only when it exceeds the current price.','section':'colors'},{'name':'The One Family Rule','body':'Use the local Familjen Grotesk family across shopping and management, with role changes carried by size and weight.','section':'typography'},{'name':'The Flat Surface Rule','body':'Separate ordinary content through surface color, spacing and thin borders; reserve the observed soft shadow for the account dropdown.','section':'elevation'}]
dos=['Do retain the supplied FoodFast logo and existing meal photographs.','Do give forms visible labels and controls the shared keyboard focus ring.','Do preserve the hierarchy of meal image, name, current price and add action.','Do collapse shopping grids and management navigation for smaller viewports.']
donts=["Don't replace real prices, names or supplied photographs with invented content.","Don't apply the account dropdown shadow to every product tile.","Don't treat decorative hover motion as necessary to complete a task."]
front='''---
name: FoodFast V2
description: A photographic food menu with consistent shopping and management controls
colors:
  ink: "#2a211c"
  muted: "#6e6259"
  orange: "#dd6418"
  orange-dark: "#ac4309"
  peach: "#fff1e5"
  surface: "#f7f7f4"
  line: "#e7e3dd"
  white: "#ffffff"
  danger: "#b32222"
  success-text: "#185f3b"
  success-surface: "#e8f5ec"
typography:
  display:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "clamp(60px, 6.7vw, 88px)"
    fontWeight: 680
    lineHeight: 0.99
    letterSpacing: "-0.035em"
  headline:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "clamp(25px, 2.6vw, 36px)"
    fontWeight: 650
    lineHeight: 1.15
    letterSpacing: "-0.025em"
  title:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "18px"
    fontWeight: 600
    lineHeight: 1.4
  body:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "14px"
    fontWeight: 500
rounded:
  field: "8px"
  control: "10px"
  compact-surface: "12px"
  photo: "14px"
  chip: "100px"
spacing:
  tight: "8px"
  small: "12px"
  regular: "20px"
  group: "25px"
  large: "30px"
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.white}"
    rounded: "{rounded.control}"
    padding: "13px 23px"
    height: "50px"
  button-light:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "13px 23px"
  input:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.field}"
    padding: "11px 14px"
    height: "48px"
  category-chip:
    textColor: "{colors.ink}"
    rounded: "{rounded.chip}"
    padding: "9px 20px"
  category-chip-selected:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.white}"
    rounded: "{rounded.chip}"
    padding: "9px 20px"
---
'''
body=f'''# Design System: FoodFast V2

## Overview

**Creative North Star: "The Photographic Food Menu"**

{overview}

**Key Characteristics:**
'''+''.join('- '+s+'\n' for s in chars)+'''
## Colors

### Primary

FoodFast orange provides brand emphasis, while its darker companion carries current prices, selected navigation and readable accents on light surfaces.

### Neutral

Brown ink carries primary text and dark buttons; muted brown carries supporting copy. White, peach and the quiet near-white surface create distinct sections without added ornament. The line token separates tables, forms and content.

### Feedback

Success uses green text on a pale green surface. Danger uses dark red for errors and destructive actions.

'''+f"**The {rules[0]['name'].removeprefix('The ')}.** {rules[0]['body']}\n"+'''
## Typography

The local Familjen Grotesk variable face is the main family; Segoe UI and sans-serif are fallback faces. Font CSS and OFL.txt live in public/css. Vietnamese copy remains in sentence case.

Display type serves the opening; ordinary page titles use the base heading clamp. At mobile widths the opening is 64px and ordinary page titles settle near 36px. Product names use the title role; product prices are 19px on desktop and 16px on phones. Management uses a compact 14px body, 13px tables and 12px table headings.

'''+f"**The {rules[1]['name'].removeprefix('The ')}.** {rules[1]['body']}\n"+'''
## Layout

Shopping content has a centered 1240px maximum width and 80px combined outer clearance on desktop. At 1100px that clearance becomes 48px; at 600px it becomes 36px. Product grids show four columns, three below 850px and two below 600px. Shopping page sections use 48px top and 75px bottom spacing; mobile uses 30px and 45px.

The header is 92px tall, 78px below 850px and 72px below 600px. Navigation folds into an explicit menu button below 850px. Category controls scroll horizontally on phones.

Management keeps a 246px fixed sidebar on wide screens, reduced to 210px and then 185px, with a 38px work area inset. At 600px the sidebar becomes a top navigation row, work area inset becomes 18px, and tables retain horizontal scrolling. Forms use two columns and collapse to one on phones.

## Elevation & Depth

Ordinary surfaces are flat. Form panels and checkout use tonal fills; table shells and order panels use thin boundaries. The account dropdown alone uses a soft offset shadow (0 10px 30px with translucent brown).

'''+f"**The {rules[2]['name'].removeprefix('The ')}.** {rules[2]['body']}\n"+'''
## Shapes

Photographs and large panels use the photo radius. Inputs use the smaller field radius, buttons use the control radius and compact table containers use the compact-surface radius. Category chips are pill-shaped. Product photographs are rectangular, cropped with object-fit: cover.

## Components

### Buttons

Dark filled buttons carry main actions; white buttons serve dark or colored regions; outlined buttons carry secondary and cancellation actions. Buttons are semibold, with a 0.2s background transition. Shared keyboard focus is a 3px burnt-orange outline offset by 4px. Disabled buttons reduce opacity and show a waiting cursor.

### Inputs / Fields

White fields have a thin muted border, visible labels, and the field radius. Focus changes the border toward orange. Text areas resize vertically. Error messages use red text, while grouped errors and success messages use full tinted panels.

### Navigation

Desktop shopping links use medium weight and an orange underline for the current destination. Mobile navigation is explicitly expanded and collapsed. The account dropdown reveals account, management and logout actions. Admin navigation marks the selected section with a peach fill and dark orange text.

### Chips

Category chips have a light border at rest. The selected chip is filled with brown ink and white text. Their surface becomes peach on hover.

### Cards / Containers

Meal tiles keep image and copy outside a surrounding panel. The photo is the visual container; name, price and add action sit below it. The add action uses peach with a dark orange icon and a 40px desktop target. Product image and hero hover effects are disabled when reduced motion is requested.

### Product Gallery

A large image is paired with four available thumbnail buttons. The selected thumbnail has an orange border and an explicit pressed state; choosing another thumbnail replaces the large image.

### Asset Provenance

Meal images under public/upload and the logo under public/assetss/images were supplied by the existing FootFast project. No new photographic origin or license is inferred. Original files remain untouched. Local Familjen Grotesk font CSS is distributed with its OFL.txt license.

## Do's and Don'ts

### Do:
'''+''.join('- '+s+'\n' for s in dos)+'''
### Don't:
'''+''.join('- '+s+'\n' for s in donts)
(root/'DESIGN.md').write_text(front+body,encoding='utf-8')
colors={'ink':'#2a211c','muted':'#6e6259','orange':'#dd6418','orange-dark':'#ac4309','peach':'#fff1e5','surface':'#f7f7f4','line':'#e7e3dd','white':'#ffffff','danger':'#b32222','success-text':'#185f3b','success-surface':'#e8f5ec'}
def ramp(h):
 rgb=[int(h[i:i+2],16)/255 for i in (1,3,5)]
 r,g,b=[x/12.92 if x<=.04045 else ((x+.055)/1.055)**2.4 for x in rgb]
 l=(.4122214708*r+.5363325363*g+.0514459929*b)**(1/3);m=(.2119034982*r+.6806995451*g+.1073969566*b)**(1/3);s=(.0883024619*r+.2817188376*g+.6299787005*b)**(1/3)
 a=1.9779984951*l-2.428592205*m+.4505937099*s;bb=.0259040371*l+.7827717662*m-.808675766*s
 C=math.hypot(a,bb);H=math.degrees(math.atan2(bb,a))%360
 return [f'oklch({L:.2f} {min(C,.14)*max(.15,1-abs(L-.55)*1.9):.4f} {H:.1f})' for L in [.15,.26,.38,.49,.61,.72,.84,.95]]
focus=':focus-visible{outline:3px solid #ba4e10;outline-offset:4px}'
components=[]
def component(name,kind,ref,html,css):
 components.append({'name':name,'kind':kind,'refersTo':ref,'description':name+' as implemented in FoodFast.','html':html,'css':css})
base='font-family:var(--font,"Familjen Grotesk",sans-serif);font-size:16px;'
component('Primary button','button','button-primary','<button class="ds-primary">Khám phá thực đơn</button>','.ds-primary{'+base+'background:var(--ink,#2a211c);color:#fff;border:0;border-radius:10px;padding:13px 23px;min-height:50px;font-weight:600;cursor:pointer;transition:background .2s}.ds-primary:hover{background:#513827}.ds-primary'+focus)
component('Light button','button','button-light','<button class="ds-light">Chọn món</button>','.ds-light{'+base+'background:#fff;color:var(--ink,#2a211c);border:0;border-radius:10px;padding:13px 23px;min-height:50px;font-weight:600;cursor:pointer}.ds-light:hover{background:#ffe9d7}.ds-light'+focus)
component('Outline button','button','button-outline','<button class="ds-outline">Trở về danh sách</button>','.ds-outline{'+base+'background:transparent;color:var(--ink,#2a211c);border:1px solid #cfc6bc;border-radius:10px;padding:13px 23px;min-height:50px;font-weight:600;cursor:pointer}.ds-outline:hover{background:var(--peach,#fff1e5)}.ds-outline'+focus)
component('Input field','input','input','<label class="ds-label">Họ và tên<input class="ds-input" placeholder="Nhập họ tên"></label>','.ds-label{'+base+'display:grid;gap:7px;font-size:14px;font-weight:500;color:var(--ink,#2a211c)}.ds-input{'+base+'background:#fff;color:var(--ink,#2a211c);border:1px solid #d4cdc5;border-radius:8px;padding:11px 14px;min-height:48px}.ds-input:focus{border-color:var(--orange,#dd6418)}.ds-input'+focus)
component('Shopping navigation','nav','navigation','<nav class="ds-nav"><a class="ds-active" href="#menu">Thực đơn</a><a href="#contact">Liên hệ</a></nav>','.ds-nav{'+base+'display:flex;gap:28px}.ds-nav a{color:var(--ink,#2a211c);padding:10px 0;text-decoration:none;font-weight:500}.ds-nav a:hover,.ds-nav a.ds-active{color:var(--orange-dark,#ac4309)}.ds-nav a.ds-active{border-bottom:2px solid var(--orange,#dd6418)}.ds-nav a'+focus)
component('Category chip','chip','category-chip','<button class="ds-chip">Hamberger</button>','.ds-chip{'+base+'background:#fff;border:1px solid var(--line,#e7e3dd);color:var(--ink,#2a211c);border-radius:100px;padding:9px 20px;min-height:43px;font-size:14px;cursor:pointer}.ds-chip:hover{background:var(--peach,#fff1e5)}.ds-chip'+focus)
component('Selected category chip','chip','category-chip-selected','<button class="ds-selected">Tất cả món</button>','.ds-selected{'+base+'background:var(--ink,#2a211c);color:#fff;border:1px solid var(--ink,#2a211c);border-radius:100px;padding:9px 20px;min-height:43px;font-size:14px;cursor:pointer}.ds-selected:hover{background:#513827}.ds-selected'+focus)
component('Meal tile','card','meal-tile','<article class="ds-meal"><a href="#meal">Hamberger phô mai</a><div><strong>41.000đ</strong><button aria-label="Thêm Hamberger phô mai"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 5v14M5 12h14"/></svg></button></div></article>','.ds-meal{'+base+'max-width:280px;color:var(--ink,#2a211c)}.ds-meal a{font-size:18px;font-weight:600;text-decoration:none;color:inherit}.ds-meal a:hover{color:var(--orange-dark,#ac4309)}.ds-meal>div{display:flex;justify-content:space-between;align-items:center;margin-top:12px}.ds-meal strong{font-size:19px;color:var(--orange-dark,#ac4309)}.ds-meal button{display:grid;place-items:center;width:40px;height:40px;border:0;border-radius:10px;background:var(--peach,#fff1e5);color:var(--orange-dark,#ac4309);cursor:pointer}.ds-meal button:hover{background:#fbd9bd}.ds-meal a'+focus+'.ds-meal button'+focus)
doc={'schemaVersion':2,'generatedAt':datetime.datetime.now(datetime.timezone.utc).isoformat(),'title':'Design System: FoodFast V2','extensions':{'colorMeta':{k:{'role':'primary' if 'orange' in k else 'neutral','displayName':k.replace('-',' ').title(),'tonalRamp':ramp(v)} for k,v in colors.items()},'typographyMeta':{'display':{'displayName':'Menu display','purpose':'Large opening copy.'},'body':{'displayName':'Shopping body','purpose':'Readable Vietnamese copy.'}},'shadows':[{'name':'account-dropdown','value':'0 10px 30px #2a211c20','purpose':'Separate the open account menu from underlying content.'}],'motion':[{'name':'control-background','value':'background .2s','purpose':'Button and category feedback.'},{'name':'product-photo','value':'transform .35s, filter .35s','purpose':'Optional photo hover feedback; disabled under reduced motion.'}],'breakpoints':[{'name':n,'value':v} for n,v in [('mobile','600px'),('compact','850px'),('tablet','1100px'),('wide','1500px')]]},'components':components,'narrative':{'northStar':'The Photographic Food Menu','overview':overview,'keyCharacteristics':chars,'rules':rules,'dos':dos,'donts':donts}}
(root/'.impeccable/design.json').write_text(json.dumps(doc,ensure_ascii=False,indent=2),encoding='utf-8')
print('Wrote DESIGN.md and .impeccable/design.json; 8 live component snippets.')
