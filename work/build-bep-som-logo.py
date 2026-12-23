"""Trace the approved, extracted logo into compact flat vector paths."""
from pathlib import Path
from collections import defaultdict
from PIL import Image
import numpy as np
import json

root = Path(__file__).resolve().parents[1]
source = root / 'docs/branding/bep-som-extracted-source.png'
pixels = np.asarray(Image.open(source).convert('RGBA'))

def simplify(points, tolerance=0.7):
    if len(points) < 3:
        return points
    start, end = points[0], points[-1]
    delta = end - start
    norm = np.linalg.norm(delta)
    if norm:
        distances = np.abs(delta[0] * (start[1] - points[:, 1]) - (start[0] - points[:, 0]) * delta[1]) / norm
    else:
        distances = np.linalg.norm(points - start, axis=1)
    index = int(np.argmax(distances))
    if distances[index] <= tolerance:
        return points[[0, -1]]
    return np.concatenate((simplify(points[:index + 1])[:-1], simplify(points[index:])))

def trace(mask):
    padded = np.pad(mask, 1)
    edges = defaultdict(list)
    top = mask & ~padded[:-2, 1:-1]
    right = mask & ~padded[1:-1, 2:]
    bottom = mask & ~padded[2:, 1:-1]
    left = mask & ~padded[1:-1, :-2]
    for y, x in zip(*np.where(top)): edges[(int(x), int(y))].append((int(x + 1), int(y)))
    for y, x in zip(*np.where(right)): edges[(int(x + 1), int(y))].append((int(x + 1), int(y + 1)))
    for y, x in zip(*np.where(bottom)): edges[(int(x + 1), int(y + 1))].append((int(x), int(y + 1)))
    for y, x in zip(*np.where(left)): edges[(int(x), int(y + 1))].append((int(x), int(y)))
    polygons = []
    while edges:
        start = next(iter(edges))
        point, points = start, [start]
        while True:
            next_point = edges[point].pop()
            if not edges[point]: del edges[point]
            points.append(next_point)
            point = next_point
            if point == start: break
        data = np.asarray(points, dtype=float)
        area = abs(np.sum(data[:-1, 0] * data[1:, 1] - data[1:, 0] * data[:-1, 1])) / 2
        if area > 24:
            polygons.append(simplify(data))
    return polygons

def path(polygons):
    return ''.join('M' + ' '.join(f'{x:g},{y:g}' for x, y in polygon[:-1]) + 'Z' for polygon in polygons)

opaque = pixels[:, :, 3] >= 128
brown = trace(opaque & (pixels[:, :, 0] < 150))
orange = trace(opaque & (pixels[:, :, 0] >= 150))
all_points = np.concatenate(brown + orange)
low, high = all_points.min(axis=0) - 12, all_points.max(axis=0) + 12
width, height = high - low
viewbox = f'{low[0]:g} {low[1]:g} {width:g} {height:g}'
svg = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{viewbox}"><path fill="#673c26" fill-rule="evenodd" d="{path(brown)}"/><path fill="#c76b35" fill-rule="evenodd" d="{path(orange)}"/></svg>'
(root / 'public/brand/bep-som-logo.svg').write_text(svg, encoding='utf-8')

# The first capital B is the approved wordmark's compact browser-tab mark.
outer = max((p for p in brown if p[:, 1].max() < pixels.shape[0] * 0.55 and p[:, 0].min() < pixels.shape[1] * 0.2), key=lambda p: np.ptp(p[:, 0]) * np.ptp(p[:, 1]))
bmin, bmax = outer.min(axis=0), outer.max(axis=0)
initial = [p for p in brown if np.all(p.min(axis=0) >= bmin) and np.all(p.max(axis=0) <= bmax)]
side = max(bmax - bmin) + 45
center = (bmin + bmax) / 2
icon_viewbox = f'{center[0]-side/2:g} {center[1]-side/2:g} {side:g} {side:g}'
mark = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{icon_viewbox}"><path fill="#673c26" fill-rule="evenodd" d="{path(initial)}"/></svg>'
(root / 'public/brand/mark.svg').write_text(mark, encoding='utf-8')
favicon = mark.replace('<path ', '<style>path{fill:#673c26}@media(prefers-color-scheme:dark){path{fill:#f0e1ce}}</style><path ')
(root / 'public/brand/favicon.svg').write_text(favicon, encoding='utf-8')
(root / 'public/brand/favicon-bep-som.svg').write_text(favicon, encoding='utf-8')
email_logo = Image.open(source).convert('RGBA')
email_logo.thumbnail((240, 240), Image.Resampling.LANCZOS)
email_logo.save(root / 'public/brand/bep-som-logo.png', optimize=True)
print(json.dumps({'logo_bytes':len(svg.encode()),'viewbox':viewbox,'favicon_bytes':len(favicon.encode()),'initial_bounds':[bmin.tolist(),bmax.tolist()]}))
