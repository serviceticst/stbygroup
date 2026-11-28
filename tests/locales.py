#!/usr/bin/env python3
"""No dependencies: validate MO coverage for production PHP/Twig/JS and format placeholders."""
import gettext, re
from pathlib import Path
root=Path(__file__).resolve().parents[1]
keys=set()
for f in [*root.glob('*.php'),*root.glob('src/**/*.php'),*root.glob('templates/**/*.twig'),*root.glob('public/**/*.js')]:
    for a,b in re.findall(r"__\(\s*'([^']*)'\s*,\s*'stusersbygroup'\s*\)|self::tr\('([^']*)'\)",f.read_text(encoding='utf-8')):
        keys.add(a or b)
for lang in ['pt_BR','en_GB','en_US','es_ES','pt_PT']:
    assert (root/'locales'/f'{lang}.po').is_file()
    with (root/'locales'/f'{lang}.mo').open('rb') as f: catalog=gettext.GNUTranslations(f)
    for k in keys:
        assert k in catalog._catalog, (lang,k,'missing')
        t=catalog.gettext(k)
        assert t.strip() and sorted(re.findall(r'%[sd]',k))==sorted(re.findall(r'%[sd]',t)),(lang,k,'invalid')
        if lang.startswith('en_'): assert t==k,(lang,k,'English fallback differs')
    print(f'OK {lang}: {len(keys)} translated keys, format placeholders checked')
