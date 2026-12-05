#!/usr/bin/env python3
from pathlib import Path
import json
from PIL import Image

root=Path(__file__).resolve().parents[1]
file=root/'public/media/portfolio/manifest.json'
assert file.is_file()
manifest=json.loads(file.read_text())
assert manifest
for source,row in manifest.items():
    if row['status']=='unavailable':
        assert 'variants' not in row
        continue
    assert row['status']=='original' and len(row['variants'])==3
    for w,p in row['variants'].items():
        path=root/'public'/p
        assert path.is_file() and path.resolve().is_relative_to(root/'public/media/portfolio')
        with Image.open(path) as im:
            assert im.format=='WEBP' and im.width<=int(w) and im.width==row['widths'][w] and im.height<=3200
print('PASS: responsive portfolio archive provenance and image dimensions.')
