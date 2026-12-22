// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Fields of the visual editor, built from the descriptions of the class qtype_unichem\local\studio\schema.
 *
 * @module     qtype_unichem/studio_fields
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fill, getFreeName, make, makeButton, readNumber, setValue, write} from 'qtype_unichem/studio_dom';
import {renderTable} from 'qtype_unichem/studio_table';

/** @type {Object<string, string>} Methods by the kind of the field. */
const METHODS = {
    text: 'renderInput', number: 'renderInput', numbers: 'renderInput', area: 'renderInput', lines: 'renderInput',
    ligands: 'renderInput', flag: 'renderFlag', choice: 'renderChoice', group: 'renderGroup', entries: 'renderEntries',
    cells: 'renderCells', ask: 'renderAsk', structures: 'renderStructures', smiles: 'renderStructures',
    structure: 'renderStructure', drawing: 'renderStructure', trace: 'renderTrace', positions: 'renderPositions',
    either: 'renderEither',
};

/** @type {Object<string, string>} Hints below fields, as names of texts. */
const HINTS = {numbers: 'studionumbers', lines: 'studiolines', ligands: 'studioligands'};

/**
 * Write the ligands as lines.
 *
 * @param {Array} ligands Names, or objects with name and donors.
 * @returns {string}
 */
const writeLigands = (ligands) => (Array.isArray(ligands) ? ligands : [])
    .map((ligand) => (ligand?.donors ? `${ligand.name}: ${ligand.donors.join(', ')}` : write(ligand?.name ?? ligand)))
    .join('\n');

/**
 * Read lines without the empty ones.
 *
 * @param {string} text Text.
 * @returns {string[]}
 */
const readLines = (text) => text.split('\n').map((line) => line.trim()).filter(Boolean);

/**
 * Read a ligand.
 *
 * @param {string} line Name, possibly with a colon and donor atoms.
 * @returns {string|Object}
 */
const readLigand = (line) => {
    const [name, donors] = line.split(':').map((part) => part.trim());
    return donors ? {name, donors: donors.split(/[\s,]+/)} : name;
};

/**
 * Ways to fill the positions of a complex.
 *
 * @param {Array} ligands Names, or objects with name and donors.
 * @param {number} count Number of positions.
 * @returns {string[]} As in the class qtype_unichem\local\complex\ligand.
 */
const listTokens = (ligands, count) => (Array.isArray(ligands) ? ligands : []).flatMap((ligand) => {
    if (!ligand?.donors) {
        return [write(ligand?.name ?? ligand)];
    }
    const donors = [...new Set(ligand.donors)];
    const size = Math.floor(count / ligand.donors.length);
    const letters = Array.from({length: size}, (value, index) => String.fromCharCode(97 + index));
    return letters.flatMap((letter) => donors.map((donor) => `${ligand.name} ${letter}${donors.length > 1 ? ` ${donor}` : ''}`));
});

/**
 * Builds fields. Each gets the object that holds its value, and a context with these properties:
 * path (keys that lead to the object), scopes (the part and the entries around the field) and change (see {@see Studio.change}).
 */
export class Fields {
    /**
     * Constructor.
     *
     * @param {string} id Start of the ids of elements.
     * @param {Object} sites Positions of the geometries.
     * @param {Object<string, string>} texts Texts by name.
     * @param {Function} draw Opens the drawing area for the structure at a path.
     */
    constructor(id, sites, texts, draw) {
        this.id = id;
        this.sites = sites;
        this.texts = texts;
        this.draw = draw;
        this.open = new Set();
    }

    /**
     * Id of the element for a value.
     *
     * @param {Array} path Keys that lead to the value.
     * @returns {string}
     */
    getId(path) {
        return [this.id, ...path].join('-');
    }

    /**
     * Whether a field belongs to the values around it.
     *
     * @param {Object} field Field.
     * @param {Object[]} scopes The part and the entries around the field.
     * @returns {boolean}
     */
    isShown(field, scopes) {
        const {when} = field;
        return !when || scopes[scopes.length - (when.above ? 2 : 1)]?.[when.key] === when.value;
    }

    /**
     * Remove values that no longer belong to the values around them.
     *
     * @param {Object[]} fields Fields.
     * @param {Object} owner Object with the values.
     * @param {Object[]} scopes The part and the entries around the fields.
     */
    prune(fields, owner, scopes) {
        fields.forEach((field) => {
            const value = owner[field.key];
            if (!this.isShown(field, scopes)) {
                delete owner[field.key];
            } else if (field.kind === 'group' && value) {
                this.prune(field.fields, value, scopes);
            } else if (field.kind === 'entries' && Array.isArray(value)) {
                value.forEach((entry) => this.prune(field.fields, entry, [...scopes, entry]));
            } else if (field.kind === 'positions' && value) {
                const names = this.getSites(owner).map((site) => site.value);
                Object.keys(value).filter((name) => !names.includes(name)).forEach((name) => delete value[name]);
            }
        });
    }

    /**
     * Build a field.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the value.
     * @param {Object} context Context.
     * @returns {HTMLElement|null} Null if the field does not belong to the values around it.
     */
    render(field, owner, context) {
        return this.isShown(field, context.scopes) ? this[METHODS[field.kind]](field, owner, context) : null;
    }

    /**
     * Build several fields.
     *
     * @param {Object[]} fields Fields.
     * @param {Object} owner Object with the values.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderAll(fields, owner, context) {
        return make('div', {'class': 'uch-studio-fields'}, ...fields.map((field) => this.render(field, owner, context)));
    }

    /**
     * Put a label and possibly a hint to a control.
     *
     * @param {string} label Label.
     * @param {HTMLElement} control Control with an id.
     * @param {string} hint Hint, possibly empty.
     * @param {boolean} isWide Whether the field takes the whole width.
     * @returns {HTMLElement}
     */
    wrap(label, control, hint = '', isWide = false) {
        const hintid = control.id + '-hint';
        if (hint) {
            control.setAttribute('aria-describedby', hintid);
        }
        return make(
            'div', {'class': 'uch-studio-field' + (isWide ? ' uch-wide-field' : '')},
            make('label', {'for': control.id}, label),
            control,
            hint ? make('div', {id: hintid, 'class': 'form-text small'}, hint) : null
        );
    }

    /**
     * Put a frame with a name around controls.
     *
     * @param {string} label Name.
     * @param {...(Node|null)} children Contents.
     * @returns {HTMLElement}
     */
    frame(label, ...children) {
        return make('fieldset', {'class': 'uch-studio-group'}, make('legend', {}, label), ...children);
    }

    /**
     * What a text field shows.
     *
     * @param {Object} field Field.
     * @param {*} value Value.
     * @returns {string}
     */
    toText(field, value) {
        const {kind} = field;
        if (kind === 'ligands') {
            return writeLigands(value);
        }
        return kind === 'lines' && Array.isArray(value) ? value.join('\n') : write(value);
    }

    /**
     * The value of a text field.
     *
     * @param {Object} field Field.
     * @param {string} text Text.
     * @returns {*}
     */
    fromText(field, text) {
        const {kind, single} = field;
        switch (kind) {
            case 'number':
                return readNumber(text);
            case 'numbers': {
                const numbers = text.split(/[\s,;]+/).filter(Boolean).map(readNumber);
                return single && numbers.length === 1 ? numbers[0] : numbers;
            }
            case 'lines':
                return readLines(text);
            case 'ligands':
                return readLines(text).map(readLigand);
            default:
                return text.trim();
        }
    }

    /**
     * Build a text field.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the value.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderInput(field, owner, context) {
        const isLong = ['area', 'lines', 'ligands'].includes(field.kind);
        const attributes = {id: this.getId([...context.path, field.key]), 'class': 'form-control', autocomplete: 'off'};
        const input = make(isLong ? 'textarea' : 'input', isLong ? {...attributes, rows: field.kind === 'area' ? 2 : 4}
            : {...attributes, type: 'text', inputmode: field.kind === 'number' ? 'decimal' : null});
        input.value = this.toText(field, owner[field.key]);
        input.addEventListener('change', () => context.change(
            () => setValue(owner, field.key, this.fromText(field, input.value)),
            // The positions of a complex offer these ligands.
            field.kind === 'ligands'
        ));
        return this.wrap(field.label, input, this.texts[HINTS[field.kind]], isLong);
    }

    /**
     * Build a checkbox.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the value.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderFlag(field, owner, context) {
        const id = this.getId([...context.path, field.key]);
        const input = make('input', {type: 'checkbox', id, 'class': 'form-check-input'});
        input.checked = owner[field.key] ?? field.default;
        input.addEventListener('change', () => context.change(
            () => setValue(owner, field.key, input.checked === field.default ? '' : input.checked)
        ));
        return make(
            'div', {'class': 'uch-studio-field'},
            make('div', {'class': 'form-check'}, input, make('label', {'for': id, 'class': 'form-check-label'}, field.label))
        );
    }

    /**
     * Build a list to choose from.
     *
     * @param {string} id Id.
     * @param {Object[]} options Choices with value and text.
     * @param {string} value Chosen value. One that is not among the choices, such as a placeholder, is added.
     * @param {boolean} isOptional Whether there is an empty choice.
     * @returns {HTMLSelectElement}
     */
    makeSelect(id, options, value, isOptional) {
        const known = options.some((option) => option.value === value);
        const select = make(
            'select', {id, 'class': 'form-select form-control'},
            isOptional || value === '' ? make('option', {value: ''}, this.texts.choose) : null,
            known || value === '' ? null : make('option', {value}, value),
            ...options.map((option) => make('option', {value: option.value}, option.text))
        );
        select.value = value;
        return select;
    }

    /**
     * Build a choice.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the value.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderChoice(field, owner, context) {
        const id = this.getId([...context.path, field.key]);
        const select = this.makeSelect(id, field.options, write(owner[field.key] ?? field.default), field.default === null);
        select.addEventListener('change', () => context.change(
            () => setValue(owner, field.key, select.value === field.default ? '' : select.value),
            field.rules
        ));
        return this.wrap(field.label, select);
    }

    /**
     * Build fields that belong together.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the values.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderGroup(field, owner, context) {
        const value = owner[field.key] ?? {};
        const change = (edit, isNew) => context.change(() => {
            edit();
            // The group itself may be missing, and must not stay behind empty.
            setValue(owner, field.key, Object.keys(value).length ? value : '');
        }, isNew);
        const fields = this.renderAll(field.fields, value, {...context, path: [...context.path, field.key], change});
        return this.frame(field.label, fields);
    }

    /**
     * Describe an entry in one line.
     *
     * @param {Object} field Field of the list.
     * @param {Object} entry Entry.
     * @returns {string}
     */
    summarise(field, entry) {
        const texts = field.summary.map((key) => {
            const options = field.fields.find((one) => one.key === key)?.options ?? [];
            return options.find((option) => option.value === entry?.[key])?.text ?? write(entry?.[key]);
        });
        return texts.filter(Boolean).join(', ');
    }

    /**
     * Build one entry of a list. Its fields are made when it is opened, as there can be many entries.
     *
     * @param {Object} field Field of the list.
     * @param {Object[]} entries All entries.
     * @param {number} index Index of the entry.
     * @param {Object} context Context of the list, with its path.
     * @returns {HTMLElement}
     */
    renderEntry(field, entries, index, context) {
        const entry = entries[index];
        const path = [...context.path, index];
        const id = this.getId(path);
        const name = `${index + 1}. ${this.summarise(field, entry)}`;
        const body = make('div', {'class': 'uch-studio-body'});
        const card = make('details', {'class': 'uch-studio-card'}, make('summary', {id: id + '-title'}, name), body);
        const move = (distance) => context.change(() => {
            entries.splice(index + distance, 0, ...entries.splice(index, 1));
            this.open.delete(id);
        }, true, this.getId([...context.path, index + distance]) + '-title');
        const remove = () => context.change(() => {
            entries.splice(index, 1);
            this.open.delete(id);
        }, true, this.getId(context.path) + '-add');
        const show = () => {
            if (!body.childElementCount) {
                body.append(
                    this.renderAll(field.fields, entry, {...context, path, scopes: [...context.scopes, entry]}),
                    make(
                        'div', {'class': 'uch-studio-buttons'},
                        index ? makeButton(this.texts.studioup, () => move(-1)) : null,
                        index < entries.length - 1 ? makeButton(this.texts.studiodown, () => move(1)) : null,
                        makeButton(this.texts.studioremove, remove, {'class': 'btn btn-outline-danger btn-sm'})
                    )
                );
            }
        };
        card.open = this.open.has(id);
        if (card.open) {
            show();
        }
        card.addEventListener('toggle', () => {
            this.open[card.open ? 'add' : 'delete'](id);
            if (card.open) {
                show();
            }
        });
        return card;
    }

    /**
     * Build a list of entries.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the list.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderEntries(field, owner, context) {
        const entries = Array.isArray(owner[field.key]) ? owner[field.key] : [];
        const path = [...context.path, field.key];
        const add = () => {
            const entry = structuredClone(field.start);
            if (field.id) {
                entry[field.id] = getFreeName(entry[field.id], entries, field.id);
            }
            const id = this.getId([...path, entries.length]);
            this.open.add(id);
            context.change(() => {
                entries.push(entry);
                owner[field.key] = entries;
            }, true, id + '-title');
        };
        return this.frame(
            field.label,
            ...entries.map((entry, index) => this.renderEntry(field, entries, index, {...context, path})),
            makeButton(fill(this.texts.studioaddentry, {a: field.label}), add, {id: this.getId(path) + '-add'})
        );
    }

    /**
     * Build the cells of a table and single results.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the cells.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderCells(field, owner, context) {
        const details = {...field, label: this.texts.studio_cells};
        return make('div', {}, renderTable(this, field, owner, context), this.renderEntries(details, owner, context));
    }

    /**
     * Build the choice of what students are asked for.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the weights.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderAsk(field, owner, context) {
        const weights = owner[field.key] ?? {[field.default]: 1};
        const set = (key, value) => context.change(() => {
            setValue(weights, key, value);
            owner[field.key] = weights;
        });
        const rows = field.options.map(({value: key, text}) => {
            const id = this.getId([...context.path, field.key, key]);
            const box = make('input', {type: 'checkbox', id, 'class': 'form-check-input'});
            const weight = make('input', {
                type: 'text', id: id + '-weight', 'class': 'form-control', inputmode: 'decimal', autocomplete: 'off',
                'aria-label': fill(this.texts.studioweightof, {a: text}),
            });
            box.checked = key in weights;
            weight.value = write(weights[key]);
            weight.disabled = !box.checked;
            box.addEventListener('change', () => {
                weight.disabled = !box.checked;
                weight.value = box.checked ? '1' : '';
                set(key, box.checked ? 1 : '');
            });
            weight.addEventListener('change', () => {
                weight.value = weight.value.trim() || '1';
                set(key, readNumber(weight.value));
            });
            return make(
                'div', {'class': 'uch-studio-ask'},
                make('div', {'class': 'form-check'}, box, make('label', {'for': id, 'class': 'form-check-label'}, text)),
                weight
            );
        });
        return this.frame(field.label, ...rows);
    }

    /**
     * Build the row of a structure: a field for its SMILES, or what was drawn, and buttons.
     *
     * @param {string} label Name.
     * @param {*} value SMILES, drawing or undefined.
     * @param {Object} context Context whose path leads to the structure.
     * @param {Object} actions Function set, function remove if the structure can be removed, and whether it canDraw and canWrite.
     * @returns {HTMLElement}
     */
    makeStructure(label, value, context, actions) {
        const {set, remove = null, canDraw = true, canWrite = true} = actions;
        const id = this.getId(context.path);
        const isDrawn = Boolean(value) && typeof value === 'object';
        const text = isDrawn || !canWrite
            ? make('output', {id, 'class': 'uch-studio-drawn'}, isDrawn
                ? fill(this.texts.studiodrawn, {a: value.atoms?.length ?? 0}) : this.texts.studionotset)
            : make('input', {type: 'text', id, 'class': 'form-control font-monospace', autocomplete: 'off', spellcheck: 'false'});
        if (text.tagName === 'INPUT') {
            text.value = write(value);
            text.addEventListener('change', () => context.change(() => set(text.value.trim())));
        }
        const drawing = canDraw ? makeButton(
            this.texts.studiodraw,
            () => this.draw(context.path),
            {'aria-label': fill(this.texts.studiodrawname, {a: label})}
        ) : null;
        const removal = remove && value !== undefined ? makeButton(
            this.texts.studioremove,
            () => context.change(remove, true, id),
            {'class': 'btn btn-outline-danger btn-sm', 'aria-label': fill(this.texts.studioremovename, {a: label})}
        ) : null;
        return make(
            'div', {'class': 'uch-studio-field uch-wide-field'},
            make('label', {'for': id}, label),
            make('div', {'class': 'uch-studio-structure'}, text, drawing, removal)
        );
    }

    /**
     * Build a single structure or drawing.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the structure.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderStructure(field, owner, context) {
        return this.makeStructure(field.label, owner[field.key], {...context, path: [...context.path, field.key]}, {
            set: (value) => setValue(owner, field.key, value),
            remove: () => delete owner[field.key],
            canWrite: field.kind === 'structure',
        });
    }

    /**
     * Build a list of structures.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the list.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderStructures(field, owner, context) {
        const list = Array.isArray(owner[field.key]) ? owner[field.key] : [''];
        const path = [...context.path, field.key];
        const rows = list.map((value, index) => this.makeStructure(
            fill(this.texts.studiorightstructure, {a: index + 1}),
            value,
            {...context, path: [...path, index]},
            {
                set: (text) => {
                    list[index] = text;
                    owner[field.key] = list;
                },
                remove: list.length > 1 ? () => list.splice(index, 1) : null,
                canDraw: field.kind === 'structures',
            }
        ));
        const add = () => context.change(() => {
            list.push('');
            owner[field.key] = list;
        }, true, this.getId([...path, list.length]));
        return this.frame(field.label, ...rows, makeButton(this.texts.studioaddstructure, add));
    }

    /**
     * Build the line of a measured curve, which can only be removed here.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the curve.
     * @param {Object} context Context.
     * @returns {HTMLElement|null} Null if there is none.
     */
    renderTrace(field, owner, context) {
        const trace = owner[field.key];
        return trace ? this.frame(
            field.label,
            make('span', {}, fill(this.texts.studiotrace, {a: trace.values?.length ?? 0}) + ' '),
            makeButton(this.texts.studioremove, () => context.change(() => delete owner[field.key], true))
        ) : null;
    }

    /**
     * Positions of the geometry of a complex.
     *
     * @param {Object} complex Complex.
     * @returns {Object[]} With value and text.
     */
    getSites(complex) {
        return this.sites[complex.geometry] ?? [];
    }

    /**
     * Build the choice of a ligand for each position of a complex.
     *
     * @param {Object} field Field.
     * @param {Object} owner Complex.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderPositions(field, owner, context) {
        const sites = this.getSites(owner);
        const options = listTokens(owner.ligands, sites.length).map((token) => ({value: token, text: token}));
        const positions = owner[field.key] ?? {};
        const selects = sites.map(({value: site, text}) => {
            const select = this.makeSelect(this.getId([...context.path, field.key, site]), options, write(positions[site]), true);
            select.addEventListener('change', () => context.change(() => {
                setValue(positions, site, select.value);
                owner[field.key] = positions;
            }));
            return this.wrap(text, select);
        });
        return this.frame(field.label, make('div', {'class': 'uch-studio-fields'}, ...selects));
    }

    /**
     * Build the choice between two kinds of data, and the fields of the chosen one.
     *
     * @param {Object} field Field.
     * @param {Object} owner Object with the data.
     * @param {Object} context Context.
     * @returns {HTMLElement}
     */
    renderEither(field, owner, context) {
        const chosen = field.fields.find(({key}) => key in owner);
        const id = this.getId([...context.path, field.key]);
        const options = field.fields.map(({key, label}) => ({value: key, text: label}));
        const select = this.makeSelect(id, options, chosen?.key ?? '', false);
        select.addEventListener('change', () => context.change(() => field.fields.forEach(({key, initial}) => {
            setValue(owner, key, key === select.value ? structuredClone(initial) : '');
        }), true, id));
        return make(
            'div', {'class': 'uch-wide-field'},
            this.wrap(field.label, select),
            chosen ? this.render(chosen, owner, context) : null
        );
    }
}
