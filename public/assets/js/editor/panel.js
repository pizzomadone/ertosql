// Pannello delle proprietà dell'elemento selezionato.

import { t, getLang } from '../core/i18n.js';
import { h } from '../ui/dom.js';
import {
  findEntity, findRelationship, findNote, findAttribute, relationshipsOf, relKind, setRelKind,
  removeEntity, removeRelationship, removeAttribute, removeNote, newAttribute, nextName, uid, renameEntity, defaultKeyName, ENTITY_COLORS,
} from '../core/model.js';
import { guessType, COMMON_TYPES } from '../core/types.js';
import { grammarFor } from '../core/grammar.js';
import { noun } from '../core/reading.js';
import { exampleList } from '../core/examples.js';

export class Panel {
  constructor(root, { store, canvas, onLoadExample, onNotation }) {
    this.root = root;
    this.store = store;
    this.canvas = canvas;
    this.onLoadExample = onLoadExample;
    this.onNotation = onNotation;
    if (!document.getElementById('sql-types')) {
      document.body.append(h('datalist', { id: 'sql-types' }, COMMON_TYPES.map((v) => h('option', { value: v }))));
    }
  }

  get model() {
    return this.store.model;
  }

  commit(rerender = false) {
    this.store.commit({ source: 'panel' });
    if (rerender) this.render();
  }

  preview() {
    this.store.preview({ source: 'panel' });
  }

  render() {
    const keep = this.captureFocus();
    this.root.innerHTML = '';
    const sel = this.store.selection;
    if (sel.size > 1) this.renderMultiple();
    else if (!this.store.primary) this.renderProject();
    else {
      const [kind, id] = this.store.primary.split(':');
      if (kind === 'entity') this.renderEntity(findEntity(this.model, id));
      else if (kind === 'relationship') this.renderRelationship(findRelationship(this.model, id));
      else if (kind === 'note') this.renderNote(findNote(this.model, id));
      else if (kind === 'attribute') {
        const f = findAttribute(this.model, id);
        if (!f) this.renderProject();
        else if (f.ownerKind === 'entity') this.renderEntity(f.owner, id);
        else this.renderRelationship(f.owner, id);
      } else this.renderProject();
    }
    this.restoreFocus(keep);
  }

  captureFocus() {
    const el = document.activeElement;
    if (!el || !this.root.contains(el) || !el.dataset.focusKey) return null;
    return { key: el.dataset.focusKey, start: el.selectionStart, end: el.selectionEnd };
  }

  restoreFocus(keep) {
    if (!keep) return;
    const el = this.root.querySelector(`[data-focus-key="${CSS.escape(keep.key)}"]`);
    if (!el) return;
    el.focus();
    try { if (keep.start !== null && keep.start !== undefined) el.setSelectionRange(keep.start, keep.end); } catch (e) { /* non testuale */ }
  }

  focusField(key) {
    const el = this.root.querySelector(`[data-focus-key="${CSS.escape(key)}"]`);
    if (el) {
      el.focus();
      if (el.select) el.select();
    }
  }

  // ---------------------------------------------------------------
  // Componenti
  // ---------------------------------------------------------------
  head(label, title) {
    return h('div', { class: 'panel-head' }, h('span', { class: 'panel-kind' }, label), title ? h('h2', { class: 'panel-title' }, title) : null);
  }

  field(label, control, hint) {
    return h('label', { class: 'field' }, h('span', { class: 'field-label' }, label), control, hint ? h('span', { class: 'field-hint' }, hint) : null);
  }

  textInput(value, focusKey, onInput, attrs = {}) {
    return h('input', {
      type: 'text', class: 'input', value: value || '', 'data-focus-key': focusKey, maxlength: 100,
      oninput: (ev) => { onInput(ev.target.value); this.preview(); },
      onchange: () => this.commit(),
      onkeydown: (ev) => { if (ev.key === 'Enter') ev.target.blur(); },
      ...attrs,
    });
  }

  toggle(label, pressed, onToggle, { title = '', disabled = false } = {}) {
    return h('button', {
      type: 'button', class: 'chip', 'aria-pressed': pressed ? 'true' : 'false', title: title || null, disabled,
      onclick: () => { onToggle(!pressed); },
    }, label);
  }

  attributesEditor(owner, ownerKind, currentId) {
    const wrap = h('div', { class: 'attrs' });
    const isNN = ownerKind === 'relationship' && relKind(owner) === 'N:N';
    owner.attributes.forEach((a, i) => {
      const row = h('div', { class: 'attr-row' + (a.id === currentId ? ' is-current' : ''), 'data-attr': a.id });
      const name = h('input', {
        type: 'text', class: 'input attr-name', value: a.name, placeholder: t('editor.attr_name'),
        'aria-label': t('editor.attr_name'), 'data-focus-key': 'attr-name-' + a.id, maxlength: 100,
        oninput: (ev) => {
          a.name = ev.target.value;
          if (a.typeAuto) {
            a.type = guessType(a.name, a.pk);
            const tf = row.querySelector('.attr-type');
            if (tf) tf.value = a.type;
          }
          this.preview();
        },
        onchange: () => this.commit(),
        onkeydown: (ev) => {
          if (ev.key === 'Enter') {
            ev.preventDefault();
            this.commit();
            const next = owner.attributes[i + 1];
            if (next) this.focusField('attr-name-' + next.id);
            else addAttr();
          }
        },
      });
      const type = h('input', {
        type: 'text', class: 'input attr-type', value: a.type, list: 'sql-types', placeholder: t('editor.attr_type'),
        'aria-label': t('editor.attr_type'), 'data-focus-key': 'attr-type-' + a.id, maxlength: 40, spellcheck: 'false',
        oninput: (ev) => { a.type = ev.target.value.toUpperCase().replace(/\s+/g, ' '); a.typeAuto = false; this.preview(); },
        onchange: () => this.commit(),
      });
      const del = h('button', {
        type: 'button', class: 'icon-btn', 'aria-label': t('editor.attr_delete', { name: a.name || '?' }), title: t('common.delete'),
        onclick: () => { removeAttribute(this.model, a.id); this.store.pruneSelection(); this.commit(true); },
      }, '×');

      const flags = h('div', { class: 'attr-flags' });
      if (ownerKind === 'entity' || isNN) {
        flags.append(this.toggle(t('editor.flag_pk'), a.pk, (v) => {
          a.pk = v;
          if (v) { a.multi = false; a.required = false; }
          else a.auto = false;
          if (a.typeAuto) a.type = guessType(a.name, a.pk);
          this.commit(true);
        }, { title: t('editor.flag_pk_title') }));
      }
      if (!a.pk) {
        flags.append(this.toggle(t('editor.flag_required'), a.required, (v) => { a.required = v; this.commit(true); }, { title: t('editor.flag_required_title') }));
        flags.append(this.toggle(t('editor.flag_unique'), a.unique, (v) => { a.unique = v; this.commit(true); }, { title: t('editor.flag_unique_title') }));
      }
      if (ownerKind === 'entity' && !a.pk) {
        flags.append(this.toggle(t('editor.flag_multi'), a.multi, (v) => { a.multi = v; this.commit(true); }, { title: t('editor.flag_multi_title') }));
      }
      if (ownerKind === 'entity' && a.pk) {
        flags.append(this.toggle(t('editor.flag_auto'), a.auto, (v) => {
          a.auto = v;
          if (v && !/INT/i.test(a.type)) { a.type = 'INT'; a.typeAuto = false; }
          this.commit(true);
        }, { title: t('editor.flag_auto_title') }));
      }
      const move = (dir) => {
        const j = i + dir;
        if (j < 0 || j >= owner.attributes.length) return;
        const list = owner.attributes;
        [list[i], list[j]] = [list[j], list[i]];
        this.commit(true);
      };
      flags.append(h('span', { class: 'spacer' }),
        h('button', { type: 'button', class: 'icon-btn icon-small', disabled: i === 0, 'aria-label': t('editor.move_up'), title: t('editor.move_up'), onclick: () => move(-1) }, '↑'),
        h('button', { type: 'button', class: 'icon-btn icon-small', disabled: i === owner.attributes.length - 1, 'aria-label': t('editor.move_down'), title: t('editor.move_down'), onclick: () => move(1) }, '↓'));

      row.append(h('div', { class: 'attr-main' }, name, type, del), flags);
      wrap.append(row);
    });

    const addAttr = () => {
      let name;
      let pk = false;
      if (ownerKind === 'entity' && !owner.attributes.length) {
        name = defaultKeyName(t('editor.default_pk'), owner.name);
        pk = true;
      } else name = nextName(owner.attributes, t('editor.default_attribute'));
      const a = newAttribute(name, { pk });
      owner.attributes.push(a);
      this.commit(true);
      this.focusField('attr-name-' + a.id);
    };
    wrap.append(h('button', { type: 'button', class: 'btn btn-ghost btn-small btn-add', onclick: addAttr }, t('editor.add_attribute')));
    if (!owner.attributes.length) {
      wrap.prepend(h('p', { class: 'field-hint' }, ownerKind === 'entity' ? t('editor.no_attributes_entity') : t('editor.no_attributes_rel')));
    }
    return wrap;
  }

  actions(...buttons) {
    return h('div', { class: 'panel-actions' }, buttons);
  }

  // ---------------------------------------------------------------
  // Progetto (nessuna selezione)
  // ---------------------------------------------------------------
  renderProject() {
    const m = this.model;
    const notation = h('div', { class: 'notation-pick', role: 'radiogroup', 'aria-label': t('editor.notation') },
      ['box', 'chen', 'crow'].map((n) => h('button', {
        type: 'button', role: 'radio', class: 'notation-option', 'aria-checked': m.notation === n ? 'true' : 'false',
        onclick: () => this.onNotation(n),
      }, h('span', { class: 'notation-icon notation-icon-' + n, 'aria-hidden': 'true' }), h('span', {}, t('editor.notation_' + n)))));

    const settings = [];
    if (m.notation === 'chen') {
      settings.push(this.field(t('editor.cardinality_style'), h('select', {
        class: 'select',
        onchange: (ev) => { m.settings.cardinality = ev.target.value; this.commit(); },
      }, h('option', { value: 'minmax', selected: m.settings.cardinality !== 'simple' ? 'selected' : null }, t('editor.cardinality_minmax')),
      h('option', { value: 'simple', selected: m.settings.cardinality === 'simple' ? 'selected' : null }, t('editor.cardinality_simple')))));
    } else if (m.notation === 'crow') {
      settings.push(h('label', { class: 'check' }, h('input', {
        type: 'checkbox', checked: m.settings.showRelNames !== false,
        onchange: (ev) => { m.settings.showRelNames = ev.target.checked; this.commit(); },
      }), ' ', t('editor.show_rel_names')));
      settings.push(h('p', { class: 'field-hint' }, t('editor.crow_hint')));
    } else {
      settings.push(h('label', { class: 'check' }, h('input', {
        type: 'checkbox', checked: m.settings.showTypes,
        onchange: (ev) => { m.settings.showTypes = ev.target.checked; this.commit(); },
      }), ' ', t('editor.show_types')));
    }
    settings.push(h('label', { class: 'check' }, h('input', {
      type: 'checkbox', checked: this.canvas.snap,
      onchange: (ev) => {
        this.canvas.snap = ev.target.checked;
        try { localStorage.setItem('ertosql_snap', ev.target.checked ? '1' : '0'); } catch (e) { /* ignorato */ }
      },
    }), ' ', t('editor.snap')));

    const examples = h('ul', { class: 'examples-list' }, exampleList().map((ex) => h('li', {},
      h('button', { type: 'button', class: 'linkish', onclick: () => this.onLoadExample(ex.key) }, ex.title),
      h('span', { class: 'muted' }, ' — ', t('editor.notation_short_' + ex.notation)))));

    const shortcuts = [
      ['V', t('editor.tool_select')], ['E', t('editor.tool_entity')], ['A', t('editor.tool_relationship')],
      ['T', t('editor.tool_attribute')], ['C', t('editor.tool_note')], ['Canc', t('common.delete')],
      ['Ctrl+Z', t('editor.undo')], ['Ctrl+S', t('common.save')], ['F', t('editor.fit')],
    ];

    this.root.append(
      this.head(t('editor.project')),
      h('section', { class: 'panel-section' }, h('h3', {}, t('editor.notation')), notation, settings),
      h('section', { class: 'panel-section' },
        h('p', { class: 'muted' }, t('editor.counts', { entities: m.entities.length, relationships: m.relationships.length, notes: m.notes.length }))),
      h('section', { class: 'panel-section' }, h('h3', {}, t('editor.examples')), examples),
      h('section', { class: 'panel-section' }, h('h3', {}, t('editor.how_to')),
        h('ol', { class: 'howto' }, [1, 2, 3, 4].map((i) => h('li', {}, t('editor.howto_' + i))))),
      h('section', { class: 'panel-section' }, h('h3', {}, t('editor.shortcuts')),
        h('dl', { class: 'shortcuts' }, shortcuts.map(([k, v]) => [h('dt', {}, h('kbd', {}, k)), h('dd', {}, v)])),
        h('p', { class: 'field-hint' }, t('editor.navigation_hint'))),
    );
  }

  // ---------------------------------------------------------------
  // Entità
  // ---------------------------------------------------------------
  renderEntity(e, currentAttrId) {
    if (!e) return this.renderProject();
    const rels = relationshipsOf(this.model, e.id);
    const relList = rels.length ? h('ul', { class: 'rel-list' }, rels.map((r) => {
      const other = r.ends.find((en) => en.entity !== e.id) || r.ends[0];
      const oe = findEntity(this.model, other.entity);
      return h('li', {}, h('button', {
        type: 'button', class: 'linkish', onclick: () => this.store.select('relationship:' + r.id),
      }, (r.name || '—') + ' → ' + (oe ? oe.name : '?') + ' (' + relKind(r) + ')'));
    })) : h('p', { class: 'field-hint' }, t('editor.no_relationships'));

    this.root.append(
      this.head(t('editor.kind_entity'), e.name || '—'),
      h('section', { class: 'panel-section' },
        this.field(t('editor.name'), this.textInput(e.name, 'entity-name', (v) => { renameEntity(e, v, t('editor.default_pk')); })),
        h('div', { class: 'field' }, h('span', { class: 'field-label' }, t('editor.entity_color')),
          h('div', { class: 'swatches', role: 'radiogroup', 'aria-label': t('editor.entity_color') },
            ENTITY_COLORS.map((c) => h('button', {
              type: 'button', role: 'radio', class: 'swatch swatch-e-' + c,
              'aria-checked': (e.color || 'blue') === c ? 'true' : 'false',
              'aria-label': t('editor.ecolor_' + c), title: t('editor.ecolor_' + c),
              onclick: () => { e.color = c === 'blue' ? null : c; this.commit(true); },
            }))))),
      h('section', { class: 'panel-section' }, h('h3', {}, t('editor.attributes')), this.attributesEditor(e, 'entity', currentAttrId)),
      h('section', { class: 'panel-section' }, h('h3', {}, t('editor.relationships')), relList),
      this.actions(
        h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: () => this.duplicateEntity(e) }, t('editor.duplicate')),
        h('button', {
          type: 'button', class: 'btn btn-danger btn-small',
          onclick: () => { removeEntity(this.model, e.id); this.store.clearSelection(); this.commit(true); },
        }, t('editor.delete_entity'))),
    );
    if (currentAttrId) {
      setTimeout(() => {
        const row = this.root.querySelector(`[data-attr="${CSS.escape(currentAttrId)}"]`);
        if (row) row.scrollIntoView({ block: 'nearest' });
      }, 0);
    }
  }

  duplicateEntity(e) {
    const copy = JSON.parse(JSON.stringify(e));
    copy.id = uid('e');
    copy.name = nextName(this.model.entities, e.name || t('editor.default_entity'));
    copy.x += 40;
    copy.y += 40;
    copy.attributes.forEach((a) => { a.id = uid('a'); });
    this.model.entities.push(copy);
    this.store.select('entity:' + copy.id);
    this.commit(true);
  }

  // ---------------------------------------------------------------
  // Associazione
  // ---------------------------------------------------------------
  renderRelationship(r, currentAttrId) {
    if (!r) return this.renderProject();
    const m = this.model;
    const g = grammarFor(getLang());
    const entName = (id) => { const x = findEntity(m, id); return x ? x.name || '—' : '?'; };
    const kind = relKind(r);
    const A = entName(r.ends[0].entity);
    const B = entName(r.ends[1].entity);

    const kindSeg = h('div', { class: 'seg', role: 'group', 'aria-label': t('editor.rel_kind') },
      ['1:1', '1:N', 'N:1', 'N:N'].map((k) => h('button', {
        type: 'button', class: 'seg-btn', 'aria-pressed': kind === k ? 'true' : 'false',
        onclick: () => { setRelKind(r, k); this.commit(true); },
      }, k)));

    const endBlock = (i) => {
      const en = r.ends[i];
      const other = r.ends[1 - i];
      const subj = entName(en.entity);
      const obj = entName(other.entity);
      const subjG = g.gender(subj);
      const objG = g.gender(obj);
      const entitySelect = h('select', {
        class: 'select select-entity', 'aria-label': t('editor.end_entity'),
        onchange: (ev) => { en.entity = ev.target.value; r.x = null; r.y = null; this.commit(true); },
      }, m.entities.map((e) => h('option', { value: e.id, selected: e.id === en.entity ? 'selected' : null }, e.name || '—')));
      const modal = h('select', {
        class: 'select select-inline', 'aria-label': t('editor.participation'),
        onchange: (ev) => { en.min = Number(ev.target.value); if (en.min === 0) en.identifying = false; this.commit(true); },
      }, h('option', { value: '0', selected: en.min === 0 ? 'selected' : null }, t('reading.may')),
      h('option', { value: '1', selected: en.min === 1 ? 'selected' : null }, t('reading.must')));
      const qty = h('select', {
        class: 'select select-inline', 'aria-label': t('editor.max_cardinality'),
        onchange: (ev) => { en.max = ev.target.value; if (en.max !== '1') en.identifying = false; this.commit(true); },
      }, h('option', { value: '1', selected: en.max === '1' ? 'selected' : null }, t('reading.link_one_' + objG)),
      h('option', { value: 'N', selected: en.max === 'N' ? 'selected' : null }, t('reading.link_many_' + objG)));
      const objLabel = noun(obj, en.max === 'N', { ...g, lowerNouns: false });

      // La frase segue il modello della lingua: "Each {subject} {modal} be linked to {quantity} {object}"
      const parts = { subject: h('strong', {}, subj), modal, quantity: qty, object: h('strong', {}, objLabel) };
      const sentence = h('p', { class: 'end-sentence' },
        t('editor.end_sentence_' + subjG).split(/(\{\w+\})/).filter(Boolean).map((piece) => {
          const m = piece.match(/^\{(\w+)\}$/);
          return m && parts[m[1]] ? parts[m[1]] : piece;
        }));

      const block = h('fieldset', { class: 'end-block' },
        h('legend', {}, h('span', { class: 'end-num' }, i === 0 ? t('editor.side_a') : t('editor.side_b')), entitySelect),
        sentence,
        h('div', { class: 'end-extra' },
          this.field(t('editor.role'), this.textInput(en.role, 'role-' + i, (v) => { en.role = v; }, { placeholder: t('editor.role_placeholder') }))));
      if (en.max === '1' && en.min === 1 && r.ends[0].entity !== r.ends[1].entity) {
        block.append(h('label', { class: 'check' }, h('input', {
          type: 'checkbox', checked: en.identifying,
          onchange: (ev) => {
            en.identifying = ev.target.checked;
            if (en.identifying) other.identifying = false;
            this.commit(true);
          },
        }), ' ', t('editor.identifying', { weak: subj, owner: obj })));
      }
      return block;
    };

    const subjIdx = r.direction === 1 ? 1 : 0;
    const direction = h('div', { class: 'direction' },
      h('span', {}, t('editor.direction'), ' ', h('strong', {}, entName(r.ends[subjIdx].entity) + ' → ' + entName(r.ends[1 - subjIdx].entity))),
      h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: () => { r.direction = r.direction === 1 ? 0 : 1; this.commit(true); } }, t('editor.invert')));

    const sections = [
      this.head(t('editor.kind_relationship'), r.name || '—'),
      h('section', { class: 'panel-section' },
        this.field(t('editor.rel_name'), this.textInput(r.name, 'rel-name', (v) => { r.name = v; }, { placeholder: t('editor.rel_name_placeholder') })),
        this.field(t('editor.inverse'), this.textInput(r.inverse, 'rel-inverse', (v) => { r.inverse = v; }, { placeholder: t('editor.inverse_placeholder') }), t('editor.inverse_hint')),
        direction),
      h('section', { class: 'panel-section' },
        h('h3', {}, t('editor.rel_kind'), ' ', h('span', { class: 'muted' }, A + ' – ' + B)),
        kindSeg, endBlock(0), endBlock(1)),
    ];
    if (kind === '1:1') {
      sections.push(h('section', { class: 'panel-section' }, this.field(t('editor.fk_side'), h('select', {
        class: 'select',
        onchange: (ev) => { r.fkSide = ev.target.value === 'auto' ? 'auto' : Number(ev.target.value); this.commit(); },
      }, h('option', { value: 'auto', selected: r.fkSide === 'auto' ? 'selected' : null }, t('editor.fk_side_auto')),
      h('option', { value: '0', selected: r.fkSide === 0 ? 'selected' : null }, t('editor.fk_side_in', { name: A })),
      h('option', { value: '1', selected: r.fkSide === 1 ? 'selected' : null }, t('editor.fk_side_in', { name: B }))))));
    }
    sections.push(h('section', { class: 'panel-section' }, h('h3', {}, t('editor.rel_attributes')),
      kind === 'N:N' ? h('p', { class: 'field-hint' }, t('editor.rel_attr_nn_hint')) : null,
      this.attributesEditor(r, 'relationship', currentAttrId)));
    const acts = [];
    if (r.x !== null && r.x !== undefined) {
      acts.push(h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: () => { r.x = null; r.y = null; r.attrBox = null; this.commit(); } }, t('editor.reset_position')));
    }
    acts.push(h('button', {
      type: 'button', class: 'btn btn-danger btn-small',
      onclick: () => { removeRelationship(m, r.id); this.store.clearSelection(); this.commit(true); },
    }, t('editor.delete_relationship')));
    sections.push(this.actions(...acts));
    this.root.append(...sections);
  }

  // ---------------------------------------------------------------
  // Commento
  // ---------------------------------------------------------------
  renderNote(n) {
    if (!n) return this.renderProject();
    const m = this.model;
    const text = h('textarea', {
      class: 'input textarea', rows: 6, 'data-focus-key': 'note-text', maxlength: 2000,
      oninput: (ev) => { n.text = ev.target.value; this.preview(); },
      onchange: () => this.commit(),
    });
    text.value = n.text;
    const colors = h('div', { class: 'swatches', role: 'radiogroup', 'aria-label': t('editor.note_color') },
      ['yellow', 'blue', 'green', 'pink'].map((c) => h('button', {
        type: 'button', role: 'radio', class: 'swatch swatch-' + c, 'aria-checked': n.color === c ? 'true' : 'false',
        'aria-label': t('editor.color_' + c), title: t('editor.color_' + c),
        onclick: () => { n.color = c; this.commit(true); },
      })));
    const current = n.target ? n.target.kind + ':' + n.target.id : '';
    const opt = (value, label) => h('option', { value, selected: value === current ? 'selected' : null }, label);
    const target = h('select', {
      class: 'select',
      onchange: (ev) => {
        const v = ev.target.value;
        n.target = v ? { kind: v.split(':')[0], id: v.split(':')[1] } : null;
        this.commit();
      },
    }, opt('', t('editor.note_free')),
    h('optgroup', { label: t('editor.entities') }, m.entities.map((e) => opt('entity:' + e.id, e.name || '—'))),
    m.relationships.length ? h('optgroup', { label: t('editor.relationships') }, m.relationships.map((r) => opt('relationship:' + r.id, r.name || '—'))) : null,
    h('optgroup', { label: t('editor.attributes') }, m.entities.flatMap((e) => e.attributes.map((a) => opt('attribute:' + a.id, (e.name || '?') + '.' + (a.name || '?'))))));

    this.root.append(
      this.head(t('editor.kind_note')),
      h('section', { class: 'panel-section' },
        this.field(t('editor.note_text'), text),
        this.field(t('editor.note_target'), target, t('editor.note_target_hint')),
        h('div', { class: 'field' }, h('span', { class: 'field-label' }, t('editor.note_color')), colors)),
      this.actions(h('button', {
        type: 'button', class: 'btn btn-danger btn-small',
        onclick: () => { removeNote(m, n.id); this.store.clearSelection(); this.commit(true); },
      }, t('editor.delete_note'))),
    );
  }

  renderMultiple() {
    const n = this.store.selection.size;
    this.root.append(
      this.head(t('editor.multiple', { count: n })),
      h('section', { class: 'panel-section' }, h('p', { class: 'field-hint' }, t('editor.multiple_hint'))),
      this.actions(h('button', {
        type: 'button', class: 'btn btn-danger btn-small',
        onclick: () => this.deleteSelection(),
      }, t('editor.delete_selected'))),
    );
  }

  deleteSelection() {
    const m = this.model;
    for (const key of [...this.store.selection]) {
      const [kind, id] = key.split(':');
      if (kind === 'entity') removeEntity(m, id);
      else if (kind === 'relationship') removeRelationship(m, id);
      else if (kind === 'note') removeNote(m, id);
      else if (kind === 'attribute') removeAttribute(m, id);
    }
    this.store.selection.clear();
    this.store.primary = null;
    this.store.commit({ source: 'panel' });
    this.store.emit('selection', {});
  }
}
