# Elenca le chiavi di traduzione usate nel codice e segnala quelle mancanti in lang/it.php
import re, json, subprocess, glob, sys
used = {}
for f in glob.glob('app/**/*.php', recursive=True) + glob.glob('public/assets/js/**/*.js', recursive=True):
    s = open(f, encoding='utf-8').read()
    for m in re.finditer(r"""\bt\(\s*['"]([a-z_]+\.[a-zA-Z0-9_.]+)['"]""", s):
        used.setdefault(m.group(1), f)
data = json.loads(subprocess.check_output(['php', '-r', 'echo json_encode(require "lang/it.php");']))
def has(key):
    node = data
    for p in key.split('.'):
        if not isinstance(node, dict) or p not in node: return False
        node = node[p]
    return isinstance(node, str)
# le chiavi che finiscono con _ sono prefissi dinamici (es. editor.tool_ + nome)
missing = sorted(k for k in used if not k.endswith('_') and not has(k))
for k in missing: print(k, '\t', used[k])
print(len(used), 'chiavi usate,', len(missing), 'mancanti', file=sys.stderr)
