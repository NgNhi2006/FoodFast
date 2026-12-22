from pathlib import Path
import re
for p in Path('resources/views').rglob('*.blade.php'):
    s=p.read_text(encoding='utf-8')
    size=360 if p.name=='product.blade.php' else 720
    s=re.sub(r"asset\('upload/'\.([^()]+)\)",lambda m:r'\App\Support\FoodImage::url('+m.group(1)+','+str(size)+')',s)
    s=s.replace("asset('upload/a1.jpg')",r"\App\Support\FoodImage::url('a1.jpg')").replace("asset('upload/a3.jpg')",r"\App\Support\FoodImage::url('a3.jpg')")
    p.write_text(s,encoding='utf-8')
