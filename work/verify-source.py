from pathlib import Path
import hashlib,json
src=Path(r'D:\Website\FootFast')
baseline=json.loads(Path('storage/app/migration/original-files.json').read_text())
current={str(p.relative_to(src)):hashlib.sha256(p.read_bytes()).hexdigest() for p in src.rglob('*') if p.is_file()}
changed=[p for p,h in baseline.items() if current.get(p)!=h]
added=[p for p in current if p not in baseline]
result={'files_checked':len(current),'changed_or_missing':changed,'added':added,'unchanged':not changed and not added}
Path('storage/app/migration/source-verification.json').write_text(json.dumps(result,indent=2))
print(json.dumps(result))
