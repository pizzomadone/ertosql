// Pannello dei risultati: modello logico, SQL, lettura del modello, avvisi.
// Usato dall'editor, dalla pagina di condivisione e dalla demo in home.

import { t } from '../core/i18n.js';
import { convert } from '../core/convert.js';
import { generateSQL, DIALECTS, DEFAULT_SQL_OPTIONS } from '../core/sql.js';
import { readModel, readHierarchies } from '../core/reading.js';
import { generateMermaid, generateDBML, EXPORT_FORMATS } from '../core/exports.js';
import { h, esc, copyText, downloadText, fileName, toast } from './dom.js';

const SQL_KEYWORDS = new Set(`CREATE TABLE PRIMARY KEY FOREIGN REFERENCES NOT NULL UNIQUE ON DELETE UPDATE CASCADE SET DROP IF
EXISTS ALTER ADD CONSTRAINT DATABASE USE ENGINE DEFAULT CHARSET CHARACTER COLLATE PRAGMA AUTO_INCREMENT IDENTITY
AUTOINCREMENT GO RESTRICT NO ACTION FOREIGN_KEY_CHECKS foreign_keys OFF`.split(/\s+/).map((s) => s.toUpperCase()));
const SQL_TYPES = /^(INT|INTEGER|BIGINT|SMALLINT|TINYINT|SERIAL|BIGSERIAL|SMALLSERIAL|DECIMAL|NUMERIC|FLOAT|REAL|DOUBLE|PRECISION|BOOLEAN|BIT|CHAR|VARCHAR|NVARCHAR|TEXT|DATE|TIME|DATETIME|DATETIME2|TIMESTAMP|YEAR|BLOB|BYTEA|VARBINARY|MAX|UUID|UNIQUEIDENTIFIER|JSON|JSONB)$/i;

/** Evidenziazione minima della sintassi SQL */
export function highlightSQL(sql) {
  const out = [];
  const re = /(--[^\n]*)|('(?:[^']|'')*')|(`[^`]*`|"[^"]*"|\[[^\]]*\])|(\b\d+\b)|([A-Za-z_][A-Za-z0-9_]*)|(\s+)|([^\s\w])/g;
  let m;
  while ((m = re.exec(sql))) {
    if (m[1]) out.push(`<span class="tok-comment">${esc(m[1])}</span>`);
    else if (m[2]) out.push(`<span class="tok-string">${esc(m[2])}</span>`);
    else if (m[3]) out.push(`<span class="tok-ident">${esc(m[3])}</span>`);
    else if (m[4]) out.push(`<span class="tok-number">${esc(m[4])}</span>`);
    else if (m[5]) {
      const w = m[5];
      if (SQL_KEYWORDS.has(w.toUpperCase())) out.push(`<span class="tok-kw">${esc(w)}</span>`);
      else if (SQL_TYPES.test(w)) out.push(`<span class="tok-type">${esc(w)}</span>`);
      else out.push(esc(w));
    } else out.push(esc(m[0]));
  }
  return out.join('');
}

function loadSqlOptions() {
  try {
    const raw = localStorage.getItem('ertosql_sql_options');
    if (raw) return { ...DEFAULT_SQL_OPTIONS, ...JSON.parse(raw) };
  } catch (e) { /* storage non disponibile */ }
  return { ...DEFAULT_SQL_OPTIONS };
}
function loadFormat() {
  try {
    const v = localStorage.getItem('ertosql_export_format');
    if (v && EXPORT_FORMATS[v]) return v;
  } catch (e) { /* storage non disponibile */ }
  return 'mermaid';
}
function saveSqlOptions(o) {
  try { localStorage.setItem('ertosql_sql_options', JSON.stringify(o)); } catch (e) { /* ignorato */ }
}

export class OutputPanel {
  /**
   * @param {HTMLElement} root
   * @param {{ getTitle: Function, onSelect?: Function, onEvent?: Function, tabs?: string[], compact?: boolean }} opts
   */
  constructor(root, opts) {
    this.root = root;
    this.opts = opts;
    this.tabs = opts.tabs || ['model', 'sql', 'formats', 'reading', 'warnings'];
    this.active = opts.initialTab || 'sql';
    this.modelView = 'text';
    this.sqlOptions = loadSqlOptions();
    this.format = loadFormat();
    this.formatCode = '';
    this.result = null;
    this.model = null;
    this.sql = '';
    this.build();
  }

  build() {
    this.root.classList.add('out');
    this.tabBar = h('div', { class: 'out-tabs', role: 'tablist' });
    this.tabButtons = {};
    for (const key of this.tabs) {
      const btn = h('button', {
        type: 'button', class: 'out-tab', role: 'tab', id: 'tab-' + key, 'aria-controls': 'pane-' + key,
        onclick: () => this.show(key),
      }, h('span', {}, t(key + '.tab')), key === 'warnings' ? h('span', { class: 'badge', hidden: true }) : null);
      this.tabButtons[key] = btn;
      this.tabBar.append(btn);
    }
    if (this.opts.extraTabBar) this.tabBar.append(this.opts.extraTabBar);
    this.panes = {};
    const body = h('div', { class: 'out-body' });
    for (const key of this.tabs) {
      const pane = h('div', { class: 'out-pane', role: 'tabpanel', id: 'pane-' + key, 'aria-labelledby': 'tab-' + key, hidden: true });
      this.panes[key] = pane;
      body.append(pane);
    }
    this.root.append(this.tabBar, body);
    if (this.panes.sql) this.buildSqlToolbar();
    if (this.panes.model) this.buildModelToolbar();
    if (this.panes.formats) this.buildFormatsToolbar();
    this.show(this.tabs.includes(this.active) ? this.active : this.tabs[0]);
  }

  show(key) {
    this.active = key;
    for (const k of this.tabs) {
      const on = k === key;
      this.tabButtons[k].setAttribute('aria-selected', on ? 'true' : 'false');
      this.tabButtons[k].classList.toggle('is-active', on);
      this.panes[k].hidden = !on;
    }
    this.renderActive();
  }

  buildModelToolbar() {
    const seg = h('div', { class: 'seg seg-small', role: 'group' });
    const mk = (view, label) => h('button', {
      type: 'button', class: 'seg-btn', 'aria-pressed': this.modelView === view ? 'true' : 'false',
      onclick: () => {
        this.modelView = view;
        seg.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', b === btnMap[view] ? 'true' : 'false'));
        this.renderModel();
      },
    }, label);
    const btnMap = { text: mk('text', t('model.view_text')), tables: mk('tables', t('model.view_tables')) };
    seg.append(btnMap.text, btnMap.tables);
    this.modelContent = h('div', { class: 'model-content' });
    this.panes.model.append(h('div', { class: 'out-toolbar' }, seg,
      h('span', { class: 'legend' },
        h('u', {}, 'PK'), ' ', t('model.legend_pk'), '  ', h('i', { class: 'fk' }, 'FK'), ' ', t('model.legend_fk'))),
      this.modelContent);
  }

  buildSqlToolbar() {
    const o = this.sqlOptions;
    const dialect = h('select', { class: 'select', 'aria-label': t('sql.dialect'), onchange: (ev) => { o.dialect = ev.target.value; this.sqlChanged(); } },
      Object.entries(DIALECTS).map(([k, label]) => h('option', { value: k, selected: o.dialect === k ? 'selected' : null }, label)));

    const check = (key, label) => h('label', { class: 'check' },
      h('input', { type: 'checkbox', checked: o[key], onchange: (ev) => { o[key] = ev.target.checked; this.sqlChanged(); } }), ' ', label);
    const select = (key, label, options) => h('label', { class: 'field-inline' }, h('span', {}, label),
      h('select', { class: 'select', onchange: (ev) => { o[key] = ev.target.value; this.sqlChanged(); } },
        options.map(([v, l]) => h('option', { value: v, selected: o[key] === v ? 'selected' : null }, l))));

    const panel = h('div', { class: 'popover', hidden: true },
      check('dropTables', t('sql.opt_drop')),
      check('createDatabase', t('sql.opt_create_db')),
      check('comments', t('sql.opt_comments')),
      check('asciiNames', t('sql.opt_ascii')),
      select('quote', t('sql.opt_quote'), [['auto', t('sql.quote_auto')], ['always', t('sql.quote_always')], ['never', t('sql.quote_never')]]),
      select('fkMode', t('sql.opt_fk_mode'), [['inline', t('sql.fk_inline')], ['alter', t('sql.fk_alter')]]),
      select('onDelete', t('sql.opt_on_delete'), [['', t('sql.action_none')], ['CASCADE', 'CASCADE'], ['SET NULL', 'SET NULL'], ['RESTRICT', 'RESTRICT']]),
      select('onUpdate', t('sql.opt_on_update'), [['', t('sql.action_none')], ['CASCADE', 'CASCADE']]));
    const optBtn = h('button', {
      type: 'button', class: 'btn btn-ghost btn-small', 'aria-expanded': 'false',
      onclick: (ev) => {
        ev.stopPropagation();
        panel.hidden = !panel.hidden;
        optBtn.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
      },
    }, t('sql.options'));
    document.addEventListener('click', (ev) => {
      if (!panel.hidden && !panel.contains(ev.target) && ev.target !== optBtn) {
        panel.hidden = true;
        optBtn.setAttribute('aria-expanded', 'false');
      }
    });

    const copyBtn = h('button', {
      type: 'button', class: 'btn btn-primary btn-small',
      onclick: async () => {
        if (await copyText(this.sql)) {
          toast(t('common.copied'));
          if (this.opts.onEvent) this.opts.onEvent('sql_copy', o.dialect);
        }
      },
    }, t('sql.copy'));
    const dlBtn = h('button', {
      type: 'button', class: 'btn btn-ghost btn-small',
      onclick: () => {
        downloadText(this.sql, fileName(this.opts.getTitle(), 'sql'), 'application/sql');
        if (this.opts.onEvent) this.opts.onEvent('sql_download', o.dialect);
      },
    }, t('sql.download'));

    this.sqlCode = h('code', {});
    this.panes.sql.append(
      h('div', { class: 'out-toolbar' }, dialect, h('div', { class: 'popover-wrap' }, optBtn, panel), h('span', { class: 'spacer' }), copyBtn, dlBtn),
      h('pre', { class: 'code', tabindex: '0' }, this.sqlCode));
  }

  buildFormatsToolbar() {
    const seg = h('div', { class: 'seg seg-small', role: 'group' });
    const btns = {};
    for (const [key, f] of Object.entries(EXPORT_FORMATS)) {
      btns[key] = h('button', {
        type: 'button', class: 'seg-btn', 'aria-pressed': this.format === key ? 'true' : 'false',
        onclick: () => {
          this.format = key;
          try { localStorage.setItem('ertosql_export_format', key); } catch (e) { /* ignorato */ }
          Object.entries(btns).forEach(([k, b]) => b.setAttribute('aria-pressed', k === key ? 'true' : 'false'));
          this.renderFormats();
        },
      }, f.label);
      seg.append(btns[key]);
    }
    const copyBtn = h('button', {
      type: 'button', class: 'btn btn-primary btn-small',
      onclick: async () => {
        if (await copyText(this.formatCode)) {
          toast(t('common.copied'));
          if (this.opts.onEvent) this.opts.onEvent('format_copy', this.format);
        }
      },
    }, t('formats.copy'));
    this.formatDl = h('button', {
      type: 'button', class: 'btn btn-ghost btn-small',
      onclick: () => {
        const f = EXPORT_FORMATS[this.format];
        downloadText(this.formatCode, fileName(this.opts.getTitle(), f.ext), f.mime);
        if (this.opts.onEvent) this.opts.onEvent('format_download', this.format);
      },
    });
    this.formatHint = h('p', { class: 'hint format-hint' });
    this.formatCodeEl = h('code', {});
    this.panes.formats.append(
      h('div', { class: 'out-toolbar' }, seg, h('span', { class: 'spacer' }), copyBtn, this.formatDl),
      this.formatHint,
      h('pre', { class: 'code', tabindex: '0' }, this.formatCodeEl));
  }

  /** Testo nel formato scelto (anche per il menu File) */
  formatText(format = this.format) {
    if (!this.result) return '';
    const o = { title: this.opts.getTitle(), ascii: this.sqlOptions.asciiNames !== false };
    return format === 'dbml' ? generateDBML(this.result, this.model, o) : generateMermaid(this.result, this.model, o);
  }

  /** Codice SQL aggiornato, anche se la scheda SQL non è aperta */
  sqlText() {
    if (!this.result) return '';
    return generateSQL(this.result, this.opts.getTitle(), this.sqlOptions);
  }

  renderFormats() {
    if (!this.result || !this.formatCodeEl) return;
    const f = EXPORT_FORMATS[this.format];
    this.formatDl.textContent = t('formats.download', { ext: f.ext });
    this.formatHint.textContent = t('formats.hint_' + this.format);
    if (!this.result.tables.length) {
      this.formatCode = '';
      this.formatCodeEl.textContent = t('formats.empty');
      return;
    }
    this.formatCode = this.formatText();
    this.formatCodeEl.textContent = this.formatCode;
  }

  sqlChanged() {
    saveSqlOptions(this.sqlOptions);
    this.renderSQL();
  }

  /** Aggiorna tutto a partire dal modello */
  update(model) {
    this.model = model;
    this.result = convert(model);
    const badge = this.tabButtons.warnings && this.tabButtons.warnings.querySelector('.badge');
    if (badge) {
      const n = this.result.warnings.filter((w) => w.level !== 'info').length;
      badge.hidden = n === 0;
      badge.textContent = String(n);
      badge.classList.toggle('badge-error', this.result.warnings.some((w) => w.level === 'error'));
    }
    this.renderActive();
    return this.result;
  }

  renderActive() {
    if (!this.result) return;
    if (this.active === 'model') this.renderModel();
    else if (this.active === 'sql') this.renderSQL();
    else if (this.active === 'formats') this.renderFormats();
    else if (this.active === 'reading') this.renderReading();
    else if (this.active === 'warnings') this.renderWarnings();
  }

  select(target) {
    if (target && this.opts.onSelect) this.opts.onSelect(target);
  }

  renderSQL() {
    if (!this.result || !this.sqlCode) return;
    this.sql = generateSQL(this.result, this.opts.getTitle(), this.sqlOptions);
    this.sqlCode.innerHTML = highlightSQL(this.sql);
  }

  renderModel() {
    const res = this.result;
    const box = this.modelContent;
    if (!res || !box) return;
    box.innerHTML = '';
    if (!res.tables.length) {
      box.append(h('p', { class: 'empty-note' }, t('model.empty')));
      return;
    }
    const nameOf = (key) => (res.byKey.get(key) || {}).name || '?';
    const fkCols = (tb) => new Set(tb.fks.flatMap((f) => f.columns));

    if (this.modelView === 'text') {
      const list = h('ul', { class: 'schema' });
      for (const tb of res.tables) {
        const fks = fkCols(tb);
        const cols = [];
        tb.columns.forEach((c, i) => {
          let node = document.createTextNode(c.name);
          if (fks.has(c.name)) node = h('i', { class: 'fk' }, node);
          if (c.pk) node = h('u', {}, node);
          cols.push(node);
          if (i < tb.columns.length - 1) cols.push(', ');
        });
        list.append(h('li', {},
          h('button', { type: 'button', class: 'linkish tbl', onclick: () => this.select(tb.source) }, tb.name),
          ' (', cols, ')'));
      }
      const integrity = h('ul', { class: 'integrity' });
      for (const tb of res.tables) {
        for (const fk of tb.fks) {
          integrity.append(h('li', {},
            fk.columns.map((c) => tb.name + '.' + c).join(', '), ' → ',
            fk.refColumns.map((c) => nameOf(fk.refTable) + '.' + c).join(', ')));
        }
      }
      box.append(list, h('h3', { class: 'out-h' }, t('model.integrity')),
        integrity.children.length ? integrity : h('p', { class: 'empty-note' }, t('model.no_integrity')));
    } else {
      const grid = h('div', { class: 'tables-grid' });
      for (const tb of res.tables) {
        const fkBy = new Map();
        tb.fks.forEach((fk) => fk.columns.forEach((c, i) => fkBy.set(c, { table: nameOf(fk.refTable), column: fk.refColumns[i] })));
        const rows = tb.columns.map((c) => {
          const ref = fkBy.get(c.name);
          return h('tr', {},
            h('td', { class: c.pk ? 'is-pk' : '' }, c.name),
            h('td', { class: 'mono' }, c.type),
            h('td', {}, c.pk ? h('span', { class: 'key key-pk' }, 'PK') : null, ref ? h('span', { class: 'key key-fk', title: t('model.references', ref) }, 'FK') : null),
            h('td', { class: 'muted' }, c.nullable ? 'NULL' : ''));
        });
        let origin = '';
        if (tb.kind === 'entity') {
          origin = tb.withNames && tb.withNames.length
            ? t('model.from_entity_with', { name: tb.sourceName || tb.name, others: tb.withNames.join(', ') })
            : t('model.from_entity', { name: tb.sourceName || tb.name });
        }
        else if (tb.kind === 'relationship') origin = t('model.from_relationship', { name: tb.sourceName || tb.name });
        else origin = t('model.from_multivalued', { name: tb.sourceName });
        grid.append(h('div', { class: 'table-card' },
          h('button', { type: 'button', class: 'table-card-head', onclick: () => this.select(tb.source) },
            h('strong', {}, tb.name), h('span', {}, origin)),
          h('table', {}, h('tbody', {}, rows))));
      }
      box.append(grid);
    }

    if (res.constraints.length) {
      box.append(h('h3', { class: 'out-h' }, t('model.unrepresented')),
        h('p', { class: 'hint' }, t('model.unrepresented_hint')),
        h('ul', { class: 'constraints' }, res.constraints.map((c) =>
          h('li', {}, h('button', { type: 'button', class: 'linkish', onclick: () => this.select(c.target) }, t('model.constraint_' + c.code, c.params))))));
    }
  }

  renderReading() {
    const pane = this.panes.reading;
    pane.innerHTML = '';
    const items = readModel(this.model);
    const hierarchies = readHierarchies(this.model);
    if (!items.length && !hierarchies.length) {
      pane.append(h('p', { class: 'empty-note' }, t('reading.empty')));
      return;
    }
    const list = h('div', { class: 'reading' });
    let missingInverse = false;
    const nameOf = (id) => { const e = this.model.entities.find((x) => x.id === id); return (e && e.name) || '—'; };
    for (const { rel, sentences } of items) {
      if (rel.name.trim() && !rel.inverse.trim()) missingInverse = true;
      list.append(h('div', { class: 'reading-item' },
        h('button', { type: 'button', class: 'linkish reading-rel', onclick: () => this.select({ kind: 'relationship', id: rel.id }) },
          rel.name || (nameOf(rel.ends[0].entity) + ' – ' + nameOf(rel.ends[1].entity))),
        h('p', {}, sentences[0]), h('p', {}, sentences[1])));
    }
    for (const { gen, sentences } of hierarchies) {
      list.append(h('div', { class: 'reading-item' },
        h('button', { type: 'button', class: 'linkish reading-rel', onclick: () => this.select({ kind: 'generalization', id: gen.id }) }, t('reading.gen_title', { parent: nameOf(gen.parent) })),
        sentences.map((s) => h('p', {}, s))));
    }
    pane.append(list);
    if (missingInverse) pane.append(h('p', { class: 'hint' }, t('reading.hint_inverse')));
  }

  renderWarnings() {
    const pane = this.panes.warnings;
    pane.innerHTML = '';
    const list = this.result.warnings;
    if (!list.length) {
      pane.append(h('p', { class: 'empty-note ok-note' }, t('warnings.none')));
      return;
    }
    const order = { error: 0, warning: 1, info: 2 };
    const sorted = list.slice().sort((a, b) => order[a.level] - order[b.level]);
    pane.append(h('ul', { class: 'warnings' }, sorted.map((w) => h('li', { class: 'w-' + w.level },
      h('span', { class: 'w-level' }, t('warnings.level_' + w.level)),
      h('button', { type: 'button', class: 'linkish', onclick: () => this.select(w.target) }, t('warnings.' + w.code, w.params))))));
  }
}
