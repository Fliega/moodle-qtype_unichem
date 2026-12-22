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
/**
 * Draws a complex and connects the picture with the fields of its positions. The fields also work by themselves.
 *
 * @module     qtype_unichem/complex
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {string} Namespace of SVG elements. */
const NAMESPACE = 'http://www.w3.org/2000/svg';

/** @type {number[]} Place of the metal in the picture. */
const CENTRE = [220, 165];

/** @type {number} Length of a bond in the plane of the picture. */
const LENGTH = 115;

/** @type {number} How far a position has to be out of the plane to be drawn with a wedge. */
const DEPTH = 0.4;

/** @type {number} Largest distance between a click and the position it belongs to. */
const REACH = 60;

/**
 * Make an SVG element.
 *
 * @param {string} name Name of the element.
 * @param {Object} attributes Attributes.
 * @param {string} text Text in the element.
 * @returns {SVGElement}
 */
const make = (name, attributes, text = '') => {
    const element = document.createElementNS(NAMESPACE, name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    element.textContent = text;
    return element;
};

/**
 * Picture of a complex. All colours come from the style sheet.
 */
class Picture {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/complex_picture.
     */
    constructor(root) {
        this.config = JSON.parse(root.dataset.uchComplex);
        this.svg = root.querySelector('.uch-diagram');
        this.geometry = this.config.geometry;
        this.tokens = this.config.tokens;
        this.active = -1;
        this.show();
    }

    /**
     * Positions of the current geometry.
     *
     * @returns {number[][]} To the right, down, and towards the viewer.
     */
    getSites() {
        return this.config.geometries[this.geometry]?.sites ?? [];
    }

    /**
     * Names of the positions.
     *
     * @returns {string[]}
     */
    getNames() {
        return this.config.geometries[this.geometry]?.names ?? [];
    }

    /**
     * Place on the way from the metal to a position.
     *
     * @param {number[]} site Position.
     * @param {number} share 0 for the metal, 1 for the position.
     * @returns {number[]}
     */
    getPlace([x, y], share) {
        return [CENTRE[0] + share * LENGTH * x, CENTRE[1] + share * LENGTH * y];
    }

    /**
     * Draw everything, from the back to the front.
     */
    show() {
        const sites = this.getSites();
        const order = sites.map((site, index) => index).sort((one, other) => sites[one][2] - sites[other][2]);
        this.svg.replaceChildren(
            ...order.map((index) => this.drawBond(sites[index])),
            ...this.drawChelates(sites),
            make('text', {x: CENTRE[0], y: CENTRE[1] + 7, 'text-anchor': 'middle', 'class': 'uch-metal'}, this.config.metal),
            ...order.flatMap((index) => this.drawSite(sites[index], index)),
        );
    }

    /**
     * Draw a bond: a wedge if it comes towards the viewer, dashes if it goes away.
     *
     * @param {number[]} site Position.
     * @returns {SVGElement}
     */
    drawBond(site) {
        const size = Math.hypot(site[0], site[1]) * LENGTH;
        const [start, end] = [18 / size, 1 - 16 / size];
        const [from, to] = [this.getPlace(site, start), this.getPlace(site, end)];
        const across = [-site[1] * LENGTH / size, site[0] * LENGTH / size];
        const beside = ([x, y], width) => `${(x + across[0] * width).toFixed(1)} ${(y + across[1] * width).toFixed(1)}`;
        if (site[2] > DEPTH) {
            return make('path', {d: `M${from.join(' ')}L${beside(to, 5)}L${beside(to, -5)}Z`, 'class': 'uch-wedge'});
        }
        if (site[2] < -DEPTH) {
            const dashes = Array.from({length: 8}, (value, index) => {
                const place = this.getPlace(site, start + (end - start) * (index + 0.5) / 8);
                const width = 1 + 4 * (index + 0.5) / 8;
                return `M${beside(place, width)}L${beside(place, -width)}`;
            });
            return make('path', {d: dashes.join(''), 'class': 'uch-axis uch-bond'});
        }
        return make('path', {d: `M${from.join(' ')}L${to.join(' ')}`, 'class': 'uch-axis uch-bond'});
    }

    /**
     * Whether two positions are on opposite sides of the metal.
     *
     * @param {number[]} one Position.
     * @param {number[]} other Position.
     * @returns {boolean}
     */
    areOpposite(one, other) {
        return one.every((value, index) => Math.abs(value + other[index]) < 0.01);
    }

    /**
     * Draw lines between the donor atoms of each chelate.
     *
     * @param {number[][]} sites Positions.
     * @returns {SVGElement[]}
     */
    drawChelates(sites) {
        const chelates = {};
        sites.forEach((site, index) => {
            const [name, letter] = (this.tokens[index] ?? '').split(' ');
            if (letter) {
                (chelates[`${name} ${letter}`] ??= []).push(site);
            }
        });
        return Object.values(chelates).flatMap((ends) => {
            const pairs = ends.flatMap((one, index) => ends.slice(index + 1).map((other) => [one, other]));
            const near = pairs.filter(([one, other]) => !this.areOpposite(one, other));
            // Three donor atoms are connected in a row, so two lines are enough.
            return near.slice(0, ends.length - 1).map(([one, other]) => {
                // The line bends outwards a little, but stays inside of the ligands.
                const control = this.getPlace([one[0] + other[0], one[1] + other[1]], 0.75);
                const [from, to] = [one, other].map((site) => this.getPlace(site, 0.86));
                return make('path', {
                    d: `M${from.join(' ')}Q${control.join(' ')} ${to.join(' ')}`, 'class': 'uch-chelate',
                });
            });
        });
    }

    /**
     * Draw what is at a position.
     *
     * @param {number[]} site Position.
     * @param {number} index Index of the position.
     * @returns {SVGElement[]}
     */
    drawSite(site, index) {
        const [x, y] = this.getPlace(site, 1.05);
        const label = this.config.labels[this.tokens[index]];
        const parts = [];
        if (index === this.active) {
            parts.push(make('circle', {cx: x, cy: y, r: 17, 'class': 'uch-current-site'}));
        }
        if (this.config.marks?.includes(index)) {
            const outwards = Math.abs(site[0]) < 0.3 ? 0 : Math.sign(site[0]);
            parts.push(make('circle', {cx: x + 8 * outwards, cy: y, r: 22, 'class': 'uch-wrong'}));
        }
        if (!label) {
            parts.push(
                make('circle', {cx: x, cy: y, r: 12, 'class': 'uch-free'}),
                make('text', {x, y: y + 5, 'text-anchor': 'middle', 'class': 'uch-axistext'}, String(index + 1)),
            );
            return parts;
        }
        // The text starts at the bond and goes outwards, so that it does not cover the bond.
        const direction = Math.abs(site[0]) < 0.3 ? 0 : Math.sign(site[0]);
        const side = ['end', 'middle', 'start'][direction + 1];
        parts.push(make('text', {x: x - 6 * direction, y: y + 6, 'text-anchor': side, 'class': 'uch-ligand'}, label));
        return parts;
    }

    /**
     * Position next to a place on the screen.
     *
     * @param {MouseEvent} event Event.
     * @returns {number} Index, -1 if there is none.
     */
    find(event) {
        const {x, y} = new DOMPoint(event.clientX, event.clientY).matrixTransform(this.svg.getScreenCTM().inverse());
        const distances = this.getSites().map((site) => {
            const place = this.getPlace(site, 1.05);
            return Math.hypot(place[0] - x, place[1] - y);
        });
        const nearest = Math.min(...distances);
        return nearest <= REACH ? distances.indexOf(nearest) : -1;
    }
}

/**
 * A complex that students build.
 */
class Builder {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/complex_task.
     * @param {Picture} picture Picture.
     */
    constructor(root, picture) {
        this.picture = picture;
        this.rows = [...root.querySelectorAll('[data-uch-site]')];
        this.selects = this.rows.map((row) => row.querySelector('select'));
        this.geometry = root.querySelector('[data-uch-geometry] select');
        this.buttons = [...root.querySelectorAll('[data-uch-token]')];
        this.token = null;

        this.selects.forEach((select, index) => {
            select.addEventListener('change', () => this.show());
            select.addEventListener('focus', () => this.setActive(index));
            select.addEventListener('blur', () => this.setActive(-1));
        });
        this.geometry?.addEventListener('change', () => this.show());
        this.buttons.forEach((button) => button.addEventListener('click', () => this.choose(button)));
        const tools = root.querySelector('.uch-ligands');
        if (tools) {
            tools.hidden = false;
            picture.svg.classList.add('uch-clickable');
            picture.svg.addEventListener('click', (event) => this.place(picture.find(event)));
        }
        this.show();
    }

    /**
     * Show the answer.
     */
    show() {
        if (this.geometry) {
            this.picture.geometry = this.geometry.value;
        }
        const names = this.picture.getNames();
        this.rows.forEach((row, index) => {
            row.hidden = index >= names.length;
            row.querySelector('[data-uch-sitename]').textContent = names[index] ?? '';
        });
        this.picture.tokens = this.selects.map((select) => select.value);
        this.picture.show();
    }

    /**
     * Mark a position in the picture.
     *
     * @param {number} index Index of the position, -1 for none.
     */
    setActive(index) {
        this.picture.active = index;
        this.picture.show();
    }

    /**
     * Choose the ligand that clicks in the picture put at a position. A second click lets it go.
     *
     * @param {HTMLElement} chosen Button.
     */
    choose(chosen) {
        this.token = this.token === chosen.dataset.uchToken ? null : chosen.dataset.uchToken;
        this.buttons.forEach((button) => {
            const isChosen = button.dataset.uchToken === this.token;
            button.classList.toggle('active', isChosen);
            button.setAttribute('aria-pressed', String(isChosen));
        });
    }

    /**
     * Put the chosen ligand at a position. Without one, go to the field of the position.
     *
     * @param {number} index Index of the position, -1 for none.
     */
    place(index) {
        const select = this.selects[index];
        if (!select) {
            return;
        }
        if (this.token === null) {
            select.focus();
            return;
        }
        select.value = this.token;
        select.dispatchEvent(new Event('change', {bubbles: true}));
    }
}

/**
 * Start a picture that does not change.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<Picture|null>} Null if there is no such element.
 */
export const initPicture = async(id) => {
    const root = document.getElementById(id);
    return root ? new Picture(root) : null;
};

/**
 * Start a complex with its fields.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const picture = await initPicture(`${id}-picture`);
    const root = document.getElementById(id);
    if (picture && root.querySelector('[data-uch-site]')) {
        new Builder(root, picture);
    }
};
