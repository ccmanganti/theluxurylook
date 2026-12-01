#!/usr/bin/env python3
"""Publish the entire generated edition, never a hard-coded subset of routes.
Only generated static files can be copied/staged; application source is protected.
"""
from pathlib import Path
import hashlib
import shutil
import subprocess
import sys

ROOT=Path(__file__).resolve().parents[1]
DIST=ROOT/'preview-dist'
RESERVED={'.git','.github','app','bootstrap','config','database','docs','public','resources','routes','scripts','storage','tests','vendor','node_modules','preview-dist'}
def git(*args):
    return subprocess.check_output(['git',*args],cwd=ROOT)

def fingerprint(data):
    return hashlib.sha1(b'blob '+str(len(data)).encode()+b'\0'+data).hexdigest()

def main():
    files=sorted(p for p in DIST.rglob('*') if p.is_file())
    assert len([p for p in files if p.suffix=='.html'])>=125, 'Incomplete site build'
    paths=[]
    for p in files:
        rel=p.relative_to(DIST)
        assert rel.parts[0] not in RESERVED and not p.is_symlink(),rel
        assert rel.parts[0] in ('assets','media') or rel.as_posix() in ('.nojekyll','robots.txt','404.html','index.html') or rel.name=='index.html',rel
        dest=ROOT/rel
        assert not dest.is_symlink() and not any(parent.is_symlink() for parent in dest.parents if parent!=ROOT),rel
        dest.parent.mkdir(parents=True,exist_ok=True)
        shutil.copyfile(p,dest)
        paths.append(rel.as_posix())
    for i in range(0,len(paths),150):
        git('add','-f','--',*paths[i:i+150])
    staged={}
    for row in git('ls-files','--stage','-z').split(b'\0'):
        if not row:continue
        meta,name=row.split(b'\t',1)
        staged[name.decode()]=meta.split()[1].decode()
    for p,rel in zip(files,paths):
        assert (ROOT/rel).read_bytes()==p.read_bytes(),('copy mismatch',rel)
        assert staged.get(rel)==fingerprint(p.read_bytes()),('staged blob differs',rel)
    print(f'PASS: all {sum(p.suffix==".html" for p in files)} HTML pages and {len(files)} generated files staged and byte-verified; no source files modified.')

if __name__=='__main__':main()
