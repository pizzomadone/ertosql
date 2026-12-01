// Pagina "I miei progetti": duplica, elimina, copia il link di condivisione.

import { readPageConfig, t } from '../core/i18n.js';
import { api, toast, confirmDialog, copyText, modal, h } from '../ui/dom.js';

const cfg = readPageConfig();
const base = (cfg.base || '/').replace(/\/?$/, '/');

document.querySelectorAll('.project [data-action]').forEach((btn) => {
  btn.addEventListener('click', async () => {
    const card = btn.closest('[data-project-id]');
    const id = card.dataset.projectId;
    const action = btn.dataset.action;
    try {
      if (action === 'delete') {
        if (!(await confirmDialog(t('dashboard.delete_confirm', { title: btn.dataset.title }), { okLabel: t('common.delete'), danger: true }))) return;
        await api(base + 'api/projects/' + id + '/delete', { method: 'POST', body: {}, csrf: cfg.csrf });
        card.remove();
        toast(t('dashboard.deleted'));
        if (!document.querySelector('.project')) location.reload();
      } else if (action === 'duplicate') {
        const res = await api(base + 'api/projects/' + id + '/duplicate', { method: 'POST', body: {}, csrf: cfg.csrf });
        location.href = res.project.editUrl;
      } else if (action === 'share') {
        const input = h('input', { class: 'input', type: 'text', readonly: true, value: btn.dataset.url, onfocus: (ev) => ev.target.select() });
        const body = [
          h('p', {}, btn.dataset.enabled === '1' ? t('share.link_label') : t('share.disabled')),
          h('div', { class: 'input-row' }, input, h('button', {
            type: 'button', class: 'btn btn-primary',
            onclick: async () => { if (await copyText(input.value)) toast(t('common.copied')); },
          }, t('share.copy_link'))),
        ];
        modal({ title: t('share.title'), body });
      }
    } catch (e) {
      toast(e.message, 'error');
    }
  });
});
