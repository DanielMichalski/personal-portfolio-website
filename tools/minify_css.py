#!/usr/bin/env python3
"""Builds the minified stylesheets in www/css from their readable sources in css-src.

    python3 tools/minify_css.py          write the files
    python3 tools/minify_css.py --check  fail when a file is out of date (used by CI)

It only removes comments and whitespace that CSS ignores, so the page looks exactly the same.
"""
import pathlib
import re
import sys

root = pathlib.Path(__file__).resolve().parent.parent
targets = {
    'css-src/style.css': 'www/css/style.min.css',
    'css-src/magnific-popup.css': 'www/css/magnific/magnific-popup.min.css',
}


def minify(css):
    strings = []

    def keep(match):
        strings.append(match.group(0))
        return '\0%d\0' % (len(strings) - 1)

    css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    css = re.sub(r'"(?:\\.|[^"\\])*"|\'(?:\\.|[^\'\\])*\'', keep, css)
    css = re.sub(r'\s+', ' ', css)
    css = re.sub(r' ?([{};,]) ?', r'\1', css)
    css = re.sub(r':\s+', ':', css)
    css = css.replace(';}', '}')
    css = css.strip()
    return re.sub('\0(\\d+)\0', lambda m: strings[int(m.group(1))], css) + '\n'


failed = False
for source, target in targets.items():
    result = minify((root / source).read_text(encoding='utf-8'))
    path = root / target
    if '--check' in sys.argv:
        if not path.exists() or path.read_text(encoding='utf-8') != result:
            print('%s is out of date, run tools/minify_css.py' % target)
            failed = True
    else:
        path.write_text(result, encoding='utf-8')
        print('%s: %d bytes' % (target, len(result.encode())))
sys.exit(1 if failed else 0)
