// Stato dell'editor: modello, cronologia per annulla/ripeti, selezione.

import { normalize } from '../core/model.js';

const MAX_HISTORY = 150;

export class Store {
  constructor(model) {
    this.model = normalize(model);
    this.snapshot = JSON.stringify(this.model);
    this.undoStack = [];
    this.redoStack = [];
    this.selection = new Set();
    this.primary = null;
    this.listeners = new Set();
    this.revision = 0;
  }

  subscribe(fn) {
    this.listeners.add(fn);
    return () => this.listeners.delete(fn);
  }

  emit(type, info = {}) {
    for (const fn of this.listeners) fn(type, info);
  }

  /** Aggiornamento visivo senza voce di cronologia (durante un trascinamento o la digitazione) */
  preview(info = {}) {
    this.emit('preview', info);
  }

  /** Registra la modifica corrente nella cronologia */
  commit(info = {}) {
    const snap = JSON.stringify(this.model);
    if (snap === this.snapshot) {
      this.emit('preview', info);
      return false;
    }
    this.undoStack.push(this.snapshot);
    if (this.undoStack.length > MAX_HISTORY) this.undoStack.shift();
    this.redoStack = [];
    this.snapshot = snap;
    this.revision++;
    this.emit('model', info);
    return true;
  }

  undo() {
    if (!this.undoStack.length) return false;
    this.redoStack.push(this.snapshot);
    this.snapshot = this.undoStack.pop();
    this.model = JSON.parse(this.snapshot);
    this.revision++;
    this.pruneSelection();
    this.emit('model', { source: 'history' });
    return true;
  }

  redo() {
    if (!this.redoStack.length) return false;
    this.undoStack.push(this.snapshot);
    this.snapshot = this.redoStack.pop();
    this.model = JSON.parse(this.snapshot);
    this.revision++;
    this.pruneSelection();
    this.emit('model', { source: 'history' });
    return true;
  }

  /** Sostituisce l'intero modello (apertura progetto o esempio) */
  replace(model, { keepHistory = false } = {}) {
    if (keepHistory) this.undoStack.push(this.snapshot);
    else { this.undoStack = []; this.redoStack = []; }
    this.model = normalize(model);
    this.snapshot = JSON.stringify(this.model);
    this.selection.clear();
    this.primary = null;
    this.revision++;
    this.emit('model', { source: 'replace' });
    this.emit('selection', {});
  }

  // ---------------------------------------------------------------
  // Selezione: chiavi del tipo "entity:id", "relationship:id", ...
  // ---------------------------------------------------------------
  select(key, { add = false, toggle = false } = {}) {
    if (!add && !toggle) this.selection.clear();
    if (toggle && this.selection.has(key)) {
      this.selection.delete(key);
      if (this.primary === key) this.primary = [...this.selection].pop() || null;
    } else if (key) {
      this.selection.add(key);
      this.primary = key;
    }
    this.emit('selection', {});
  }

  setSelection(keys) {
    this.selection = new Set(keys);
    this.primary = keys.length ? keys[keys.length - 1] : null;
    this.emit('selection', {});
  }

  clearSelection() {
    if (!this.selection.size) return;
    this.selection.clear();
    this.primary = null;
    this.emit('selection', {});
  }

  isSelected(key) {
    return this.selection.has(key);
  }

  pruneSelection() {
    const exists = (key) => {
      const [kind, id] = key.split(':');
      const m = this.model;
      if (kind === 'entity') return m.entities.some((e) => e.id === id);
      if (kind === 'relationship') return m.relationships.some((r) => r.id === id);
      if (kind === 'note') return m.notes.some((n) => n.id === id);
      if (kind === 'generalization') return (m.generalizations || []).some((g) => g.id === id);
      if (kind === 'attribute') return m.entities.some((e) => e.attributes.some((a) => a.id === id))
        || m.relationships.some((r) => r.attributes.some((a) => a.id === id));
      return false;
    };
    for (const k of [...this.selection]) if (!exists(k)) this.selection.delete(k);
    if (this.primary && !this.selection.has(this.primary)) this.primary = [...this.selection].pop() || null;
    this.emit('selection', {});
  }

  canUndo() { return this.undoStack.length > 0; }
  canRedo() { return this.redoStack.length > 0; }
}
