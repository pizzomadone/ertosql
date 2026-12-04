# Controlla che ERtoSQL resti chiuso nella sua cartella (es. ~/ertosql.com):
#  1. nessun .cpanel.yml (il deploy di cPanel copierebbe file altrove nell'account);
#  2. nessun percorso verso altre cartelle dell'account o del server nel codice;
#  3. public/index.php cerca l'app solo nella cartella padre.
# Uso: python3 tests/confinement.py
import glob, os, re, sys

problems = []

for f in sorted(set(glob.glob('**/.cpanel.yml', recursive=True) + glob.glob('.cpanel.yml'))):
    problems.append(f'{f}: non deve esistere (il deploy di cPanel scrive fuori dalla cartella)')

forbidden = [
    (r'ertosql_app', 'cartella fuori dal repository'),
    (r'public_html', "cartella del dominio principale dell'account"),
    (r'''getenv\(\s*['"]HOME['"]|\$_SERVER\[\s*['"]HOME['"]|\$HOME''', 'cartella home dell\'account'),
    (r'sys_get_temp_dir|tempnam\s*\(|tmpfile\s*\(', 'cartella temporanea del server'),
    (r'''['"]/tmp\b''', 'cartella temporanea del server'),
    (r'''ERTOSQL_ROOT\s*\.\s*['"]/\.\.''', 'risale sopra la cartella dell\'app'),
    (r'dirname\(\s*ERTOSQL_ROOT', 'risale sopra la cartella dell\'app'),
    (r'dirname\(\s*__DIR__\s*,\s*[3-9]', 'risale troppo nelle cartelle'),
]
files = [f for pat in ('app/**/*.php', 'cli/**/*.php', 'config/defaults.php', 'public/**/*.php', '**/.htaccess')
         for f in glob.glob(pat, recursive=True)]
files = sorted(set(f for f in files if not f.startswith(('tests/', 'node_modules/'))))
for f in files:
    for n, line in enumerate(open(f, encoding='utf-8'), 1):
        for pat, why in forbidden:
            if re.search(pat, line):
                problems.append(f'{f}:{n}: {why}: {line.strip()}')

index = open('public/index.php', encoding='utf-8').read()
if not re.search(r"\$appRoot\s*=\s*dirname\(__DIR__\);", index) or 'candidates' in index:
    problems.append('public/index.php: deve cercare l\'app solo in dirname(__DIR__)')

for p in problems:
    print(p)
print(f'{len(problems)} problemi, {len(files)} file controllati')
sys.exit(1 if problems else 0)
