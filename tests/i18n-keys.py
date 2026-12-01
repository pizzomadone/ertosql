# Controlla le traduzioni:
#  1. le chiavi usate nel codice (t('...')) devono esistere in lang/en.php, la lingua di riferimento;
#  2. ogni altra lingua deve avere esattamente le stesse chiavi dell'inglese
#     e gli stessi segnaposto {nome} in ogni frase.
# Uso: python3 tests/i18n-keys.py
import re, json, subprocess, glob, sys, os

def load(lang):
    return json.loads(subprocess.check_output(['php', '-r', f'echo json_encode(require "lang/{lang}.php");']))

def flatten(node, prefix=''):
    out = {}
    for k, v in node.items():
        key = f'{prefix}.{k}' if prefix else k
        if isinstance(v, dict):
            out.update(flatten(v, key))
        else:
            out[key] = v
    return out

used = {}
for f in glob.glob('app/**/*.php', recursive=True) + glob.glob('public/assets/js/**/*.js', recursive=True):
    s = open(f, encoding='utf-8').read()
    for m in re.finditer(r"""\bt\(\s*['"]([a-z_]+\.[a-zA-Z0-9_.]+)['"]""", s):
        used.setdefault(m.group(1), f)

ref = flatten(load('en'))
problems = 0
# le chiavi che finiscono con _ sono prefissi dinamici (es. editor.tool_ + nome)
for k in sorted(k for k in used if not k.endswith('_') and k not in ref):
    print(f'en: manca {k}  (usata in {used[k]})'); problems += 1
for k in sorted(k for k in used if k.endswith('_') and not any(r.startswith(k) for r in ref)):
    print(f'en: nessuna chiave con prefisso {k}  (usato in {used[k]})'); problems += 1

ph = re.compile(r'\{[a-z_]+\}')
for f in sorted(glob.glob('lang/*.php')):
    lang = os.path.basename(f)[:-4]
    if lang == 'en':
        continue
    cur = flatten(load(lang))
    for k in sorted(set(ref) - set(cur)):
        print(f'{lang}: manca {k}'); problems += 1
    for k in sorted(set(cur) - set(ref)):
        print(f'{lang}: chiave in più {k}'); problems += 1
    for k in sorted(set(ref) & set(cur)):
        if isinstance(ref[k], str) and isinstance(cur[k], str) and set(ph.findall(ref[k])) != set(ph.findall(cur[k])):
            print(f'{lang}: segnaposto diversi in {k}: {sorted(set(ph.findall(cur[k])))} invece di {sorted(set(ph.findall(ref[k])))}'); problems += 1

print(f'{len(used)} chiavi usate nel codice, {len(ref)} chiavi in inglese, {problems} problemi', file=sys.stderr)
sys.exit(1 if problems else 0)
