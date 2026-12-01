# Rigenera le immagini del sito:
#  - public/assets/img/og/og-<lingua>.png  anteprima dei link (1200x630)
#  - public/assets/img/icon-*.png, apple-touch-icon.png  icone
# Requisiti: Python 3 con playwright (pip install playwright; playwright install chromium) e PHP.
# Uso, dalla cartella del repository:
#   php -S 127.0.0.1:8090 -t .   (in un altro terminale)
#   python3 tools/make-images.py
import asyncio, json, subprocess, os
from playwright.async_api import async_playwright

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BASE = 'http://127.0.0.1:8090'

def strings(lang):
    out = subprocess.check_output(['php', '-r', f'echo json_encode(require "lang/{lang}.php");'], cwd=ROOT)
    return json.loads(out)

async def main():
    langs = sorted(f[:-4] for f in os.listdir(os.path.join(ROOT, 'lang')) if f.endswith('.php'))
    async with async_playwright() as p:
        b = await p.chromium.launch()
        page = await b.new_page(viewport={'width': 1200, 'height': 630})
        for lang in langs:
            s = strings(lang)
            await page.goto(BASE + '/tools/og-image.html')
            await page.wait_for_function('window.ogReady === true')
            await page.evaluate('([l, s, t, d]) => window.renderOG(l, s, t, d)', [lang, s, s['home']['title'], s['meta']['og_subtitle']])
            await page.wait_for_timeout(300)
            await page.screenshot(path=os.path.join(ROOT, 'public/assets/img/og', f'og-{lang}.png'))
            print('og', lang)
        for name, size in [('icon-32.png', 32), ('apple-touch-icon.png', 180), ('icon-192.png', 192), ('icon-512.png', 512)]:
            pad = 0 if size <= 32 else round(size * 0.12)
            bg = 'transparent' if size <= 32 else '#ffffff'
            html = f'<html><body style="margin:0;background:{bg}"><img src="{BASE}/public/assets/img/logo.svg" style="display:block;width:{size - 2 * pad}px;height:{size - 2 * pad}px;padding:{pad}px"></body></html>'
            await page.set_viewport_size({'width': size, 'height': size})
            await page.set_content(html)
            await page.wait_for_timeout(200)
            await page.screenshot(path=os.path.join(ROOT, 'public/assets/img', name), omit_background=(size <= 32))
            print('icon', name)
        await b.close()

asyncio.run(main())
