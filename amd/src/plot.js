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
 * Diagram of a spectrum or a curve as SVG. All colours come from the style sheet.
 *
 * @module     qtype_unichem/plot
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fromLegs, fromStops} from 'qtype_unichem/curves';

/** @type {string} Namespace of SVG elements. */
const NAMESPACE = 'http://www.w3.org/2000/svg';

/** @type {Object<string, number>} Space around the drawing for axes and labels. */
const MARGIN = {left: 56, right: 16, top: 42, bottom: 48};

/** @type {number} Number of named ticks from which on every other name moves down. */
const CROWDED = 6;

/** @type {number} Largest zoom. */
const MAX_ZOOM = 1000;

/** @type {number} How far the pointer moves before it selects a part. */
const DRAG_START = 8;

/** @type {number} Distance in widths from which on a line adds nothing that can be seen. */
const REACH = 300;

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
 * Round values for the ticks of an axis.
 *
 * @param {number} from Smallest value.
 * @param {number} to Largest value.
 * @param {number} count Number of ticks wanted.
 * @returns {string[]} Values with the same number of decimal places.
 */
const getTicks = (from, to, count) => {
    const rough = (to - from) / count;
    const power = 10 ** Math.floor(Math.log10(rough));
    const step = [1, 2, 5, 10].map((factor) => factor * power).find((one) => one >= rough * 0.999);
    const digits = Math.max(0, -Math.floor(Math.log10(step) + 1e-9));
    const ticks = [];
    for (let index = Math.ceil(from / step - 1e-6); index * step <= to + step * 1e-6; index++) {
        // Adding 0 turns a negative zero into a plain one.
        ticks.push((index * step + 0).toFixed(digits));
    }
    return ticks;
};

/**
 * A diagram.
 */
export class Plot {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/plot.
     */
    constructor(root) {
        this.root = root;
        this.config = JSON.parse(root.dataset.uchPlot);
        this.svg = root.querySelector('.uch-diagram');
        this.status = root.querySelector('.uch-plotstatus');
        this.view = [...this.config.axis];
        this.marks = (this.config.marks ?? []).map((mark, index) => ({...mark, text: String(index + 1)}));
        this.active = '';
        this.drag = null;
        this.onPlace = null;
        this.heights = (this.config.trace?.values ?? '').split(' ').map(Number);
        root.querySelectorAll('[data-uch-zoom]').forEach((button) =>
            button.addEventListener('click', () => this.handleButton(button.dataset.uchZoom)));
        this.svg.addEventListener('pointerdown', (event) => this.startDrag(event));
        this.svg.addEventListener('pointermove', (event) => this.moveDrag(event));
        this.svg.addEventListener('pointerup', (event) => this.endDrag(event));
        this.svg.addEventListener('pointercancel', () => {
            this.drag = null;
            this.show();
        });
        this.show();
    }

    /**
     * Column of a position.
     *
     * @param {number} value Position on the axis.
     * @returns {number}
     */
    getColumn(value) {
        const [left, right] = this.view;
        return MARGIN.left + (value - left) / (right - left) * (this.config.width - MARGIN.left - MARGIN.right);
    }

    /**
     * Position of a column.
     *
     * @param {number} column Column.
     * @returns {number} Position on the axis, not outside of the view.
     */
    getValue(column) {
        const [left, right] = this.view;
        const share = (column - MARGIN.left) / (this.config.width - MARGIN.left - MARGIN.right);
        return left + Math.min(1, Math.max(0, share)) * (right - left);
    }

    /**
     * Row of a height.
     *
     * @param {number} value Height.
     * @returns {number}
     */
    getRow(value) {
        const [low, high] = this.range;
        return this.config.height - MARGIN.bottom - (value - low) / (high - low) * this.getInnerHeight();
    }

    /**
     * Height of the drawing between the axes.
     *
     * @returns {number}
     */
    getInnerHeight() {
        return this.config.height - MARGIN.top - MARGIN.bottom;
    }

    /**
     * Height of the simulated spectrum at a position.
     *
     * @param {number} value Position.
     * @param {number} narrowest Smallest width that can be seen.
     * @returns {number}
     */
    getHeight(value, narrowest) {
        const isBands = this.config.kind === 'bands';
        return this.config.lines.reduce((sum, [place, height, width]) => {
            const distance = (value - place) / Math.max(width, narrowest);
            if (Math.abs(distance) > REACH) {
                return sum;
            }
            const share = height / (1 + distance * distance);
            return isBands ? sum * (1 - share / 100) : sum + share;
        }, isBands ? 100 : 0);
    }

    /**
     * Points of the curve in the view.
     *
     * @returns {number[][]} Positions and heights.
     */
    getPoints() {
        const {kind, points, trace, width} = this.config;
        const [low, high] = [Math.min(...this.view), Math.max(...this.view)];
        if (kind === 'curve') {
            return points;
        }
        if (kind === 'trace') {
            const step = (trace.to - trace.from) / (this.heights.length - 1);
            // One more point on each side, so that the line reaches the edges.
            return this.heights.map((height, index) => [trace.from + index * step, height])
                .filter(([place]) => place >= low - step && place <= high + step);
        }
        const pixel = (high - low) / (width - MARGIN.left - MARGIN.right);
        const count = 2 * (width - MARGIN.left - MARGIN.right);
        return Array.from({length: count + 1}, (value, index) => {
            const place = low + (high - low) * index / count;
            return [place, this.getHeight(place, 0.7 * pixel)];
        });
    }

    /**
     * Lines besides the main curve.
     *
     * @returns {number[][][]} Lines with their points.
     */
    getLines() {
        const {curves, legs, stops} = this.config;
        return [...(curves ?? []), ...fromLegs(legs ?? []), ...fromStops(stops ?? [])];
    }

    /**
     * Lowest and highest value of the vertical axis.
     *
     * @param {number[][]} points Points in the view.
     * @returns {number[]}
     */
    getRange(points) {
        const {kind, range} = this.config;
        if (range) {
            return range;
        }
        if (kind === 'bands' || kind === 'sticks') {
            return [0, 100];
        }
        const heights = points.map(([, height]) => height);
        const low = kind === 'trace' ? Math.min(...heights) : 0;
        const high = Math.max(...heights);
        return high > low ? [low, high] : [low, low + 1];
    }

    /**
     * Draw everything.
     */
    show() {
        const curve = this.config.kind === 'sticks' ? [] : this.getPoints();
        this.range = this.getRange(curve);
        const parts = [...this.drawAxes(), ...this.drawSticks()];
        const lines = [curve, ...this.getLines()].filter((points) => points.length);
        parts.push(...lines.map((points) => this.drawCurve(points, 'uch-curve')));
        // The student's own profile next to the right one.
        parts.push(...fromStops(this.config.own ?? []).map((points) => this.drawCurve(points, 'uch-own-curve')));
        parts.push(...this.drawDots(), ...this.drawLabels(), ...this.drawMarks());
        if (this.drag?.isMoving) {
            const [from, to] = [this.drag.start, this.drag.last].map(({x}) => this.getColumn(this.getValue(x)));
            parts.push(make('rect', {
                x: Math.min(from, to), y: MARGIN.top, width: Math.abs(to - from), height: this.getInnerHeight(),
                'class': 'uch-chosen',
            }));
        }
        const clip = make('clipPath', {id: `${this.root.id}-clip`});
        clip.append(make('rect', {
            x: MARGIN.left, y: MARGIN.top - 2,
            width: this.config.width - MARGIN.left - MARGIN.right, height: this.getInnerHeight() + 4,
        }));
        this.svg.replaceChildren(clip, ...parts);
    }

    /**
     * Draw a line through points.
     *
     * @param {Array[]} points Places with their heights.
     * @param {string} name Class.
     * @returns {SVGElement}
     */
    drawCurve(points, name) {
        const path = points.map(([place, height]) => `${this.getColumn(place).toFixed(1)} ${this.getRow(height).toFixed(1)}`);
        return make('path', {d: 'M' + path.join('L'), 'class': name, 'clip-path': `url(#${this.root.id}-clip)`});
    }

    /**
     * Draw the axes with their ticks and names.
     *
     * @returns {SVGElement[]}
     */
    drawAxes() {
        const {width, height, xlabel, ylabel} = this.config;
        const [left, right, top, bottom] = [MARGIN.left, width - MARGIN.right, MARGIN.top, height - MARGIN.bottom];
        const line = (x1, y1, x2, y2, name) => make('line', {x1, y1, x2, y2, 'class': name});
        const text = (x, y, anchor, content) => make('text', {x, y, 'text-anchor': anchor, 'class': 'uch-axistext'}, content);
        const parts = [line(left, bottom, right, bottom, 'uch-axis')];
        const named = (ticks) => ticks.map((tick) => [Number(tick), tick]);
        const xticks = this.config.xticks ?? named(getTicks(Math.min(...this.view), Math.max(...this.view), 10));
        const isCrowded = this.config.xticks?.length > CROWDED;
        xticks.forEach(([value, name], index) => {
            const x = this.getColumn(value);
            if (this.config.kind === 'curve') {
                parts.push(line(x, top, x, bottom, 'uch-grid'));
            }
            const row = bottom + (isCrowded && index % 2 ? 30 : 17);
            parts.push(line(x, bottom, x, bottom + 5, 'uch-axis'), text(x, row, 'middle', name));
        });
        parts.push(text((left + right) / 2, height - 8, 'middle', xlabel));
        if (!ylabel) {
            return parts;
        }
        parts.push(line(left, top, left, bottom, 'uch-axis'));
        (this.config.yticks ?? named(getTicks(...this.range, 7))).forEach(([value, name]) => {
            const y = this.getRow(value);
            parts.push(line(left - 5, y, left, y, 'uch-axis'), text(left - 9, y + 4, 'end', name));
            if (this.config.kind === 'curve') {
                parts.push(line(left, y, right, y, 'uch-grid'));
            }
        });
        const middle = (top + bottom) / 2;
        const name = text(14, middle, 'middle', ylabel);
        name.setAttribute('transform', `rotate(-90 14 ${middle})`);
        return [...parts, name];
    }

    /**
     * Draw the peaks of a mass spectrum.
     *
     * @returns {SVGElement[]}
     */
    drawSticks() {
        if (this.config.kind !== 'sticks') {
            return [];
        }
        const highest = Math.max(...this.config.lines.map(([, height]) => height), 1e-9);
        return this.config.lines.filter(([place]) => this.isVisible(place)).map(([place, height]) => {
            const x = this.getColumn(place);
            return make('line', {
                x1: x, y1: this.getRow(0), x2: x, y2: this.getRow(100 * height / highest), 'class': 'uch-curve uch-stick',
            });
        });
    }

    /**
     * Whether a position is in the view.
     *
     * @param {number} value Position.
     * @returns {boolean}
     */
    isVisible(value) {
        return value >= Math.min(...this.view) && value <= Math.max(...this.view);
    }

    /**
     * Draw the letters and integrals above the peaks.
     *
     * @returns {SVGElement[]}
     */
    drawLabels() {
        const labels = (this.config.labels ?? []).filter(({x, text, area}) => (text || area) && this.isVisible(x));
        return labels.flatMap(({x, text, area}) => {
            const column = this.getColumn(x);
            const isActive = text !== '' && text === this.active;
            const parts = [];
            if (isActive) {
                parts.push(make('line', {
                    x1: column, y1: MARGIN.top - 6, x2: column, y2: this.config.height - MARGIN.bottom, 'class': 'uch-guide',
                }));
                parts.push(make('circle', {cx: column, cy: 11, r: 10, 'class': 'uch-ring'}));
            }
            parts.push(make('text', {x: column, y: 16, 'text-anchor': 'middle', 'class': 'uch-letter'}, text));
            if (area) {
                parts.push(make('text', {x: column, y: 33, 'text-anchor': 'middle', 'class': 'uch-axistext'}, `${area}H`));
            }
            return parts;
        });
    }

    /**
     * Draw measured points and names in the picture.
     *
     * @returns {SVGElement[]}
     */
    drawDots() {
        const {dots, stops, texts} = this.config;
        const tops = (stops ?? []).map(({energy}, index) => [index + 1, energy]).filter(([, energy]) => energy !== null);
        const isInside = ([, y]) => y >= this.range[0] && y <= this.range[1];
        return [
            ...[...(dots ?? []), ...tops].filter(isInside).map(([x, y]) =>
                make('circle', {cx: this.getColumn(x), cy: this.getRow(y), r: 4, 'class': 'uch-dot'})),
            ...(texts ?? []).map(({x, y, text}) =>
                make('text', {x: this.getColumn(x), y: this.getRow(y) + 5, 'text-anchor': 'middle', 'class': 'uch-letter'}, text)),
        ];
    }

    /**
     * Draw the points that were placed on a curve.
     *
     * @returns {SVGElement[]}
     */
    drawMarks() {
        const isInside = ({x, y}) => this.isVisible(x) && y >= this.range[0] && y <= this.range[1];
        return this.marks.filter(isInside).flatMap(({x, y, text}) => {
            const [column, row] = [this.getColumn(x), this.getRow(y)];
            const name = 'uch-point' + (text === this.active ? ' uch-active' : '');
            return [
                make('circle', {cx: column, cy: row, r: 5, 'class': name}),
                make('text', {x: column + 9, y: row - 8, 'class': 'uch-letter'}, text),
            ];
        });
    }

    /**
     * Mark a peak or a point as the one that is being worked on.
     *
     * @param {string} text Its letter or number.
     */
    setActive(text) {
        this.active = text;
        this.show();
    }

    /**
     * Set the points on a curve.
     *
     * @param {Object[]} marks Points with x, y and text.
     */
    setMarks(marks) {
        this.marks = marks;
        this.show();
    }

    /**
     * Set the points of an energy profile.
     *
     * @param {Object[]} stops Points with energy (number or null) and transition.
     */
    setStops(stops) {
        this.config.stops = stops;
        this.show();
    }

    /**
     * Set the changes of a gas.
     *
     * @param {Object[]} legs Changes with from, to and bent.
     */
    setLegs(legs) {
        this.config.legs = legs;
        this.show();
    }

    /**
     * Show another diagram.
     *
     * @param {Object} config Picture and its settings.
     * @param {string} label Description for screen readers.
     */
    change(config, label) {
        this.config = config;
        this.view = [...config.axis];
        this.svg.setAttribute('aria-label', label);
        this.show();
    }

    /**
     * Change the part that is shown.
     *
     * @param {number} from One end.
     * @param {number} to Other end.
     */
    zoom(from, to) {
        const [left, right] = this.config.axis;
        const [low, high] = [Math.min(left, right), Math.max(left, right)];
        const size = Math.min(high - low, Math.max((high - low) / MAX_ZOOM, Math.abs(to - from)));
        const start = Math.min(high - size, Math.max(low, (from + to) / 2 - size / 2));
        this.view = left > right ? [start + size, start] : [start, start + size];
        this.show();
        const digits = size < 1 ? 3 : 2;
        this.status.textContent = this.view.map((value) => String(Number(value.toFixed(digits)))).join(' \u2013 ')
            + ` ${this.config.xlabel}`;
    }

    /**
     * Use a button.
     *
     * @param {string} action Action of the button.
     */
    handleButton(action) {
        const [left, right] = this.view;
        const size = right - left;
        const ends = {
            'in': [left + size / 4, right - size / 4],
            out: [left - size / 2, right + size / 2],
            left: [left - size / 2, right - size / 2],
            right: [left + size / 2, right + size / 2],
            all: this.config.axis,
        };
        this.zoom(...ends[action]);
    }

    /**
     * Place of a pointer in the picture.
     *
     * @param {PointerEvent} event Event.
     * @returns {Object}
     */
    getPointer(event) {
        const {x, y} = new DOMPoint(event.clientX, event.clientY).matrixTransform(this.svg.getScreenCTM().inverse());
        return {x, y};
    }

    /**
     * A button or finger goes down.
     *
     * @param {PointerEvent} event Event.
     */
    startDrag(event) {
        if (event.isPrimary && event.button === 0) {
            const start = this.getPointer(event);
            this.svg.setPointerCapture(event.pointerId);
            this.drag = {start, last: start, isMoving: false};
        }
    }

    /**
     * The pointer moves.
     *
     * @param {PointerEvent} event Event.
     */
    moveDrag(event) {
        if (!this.drag || this.config.kind === 'curve') {
            return;
        }
        this.drag.last = this.getPointer(event);
        this.drag.isMoving = this.drag.isMoving || Math.abs(this.drag.last.x - this.drag.start.x) > DRAG_START;
        if (this.drag.isMoving) {
            this.show();
        }
    }

    /**
     * The button or finger goes up.
     *
     * @param {PointerEvent} event Event.
     */
    endDrag(event) {
        const drag = this.drag;
        this.drag = null;
        if (!drag) {
            return;
        }
        const end = this.getPointer(event);
        if (drag.isMoving) {
            this.zoom(this.getValue(drag.start.x), this.getValue(end.x));
        } else if (this.onPlace) {
            const [low, high] = this.range;
            const share = (this.config.height - MARGIN.bottom - end.y) / this.getInnerHeight();
            this.onPlace({x: this.getValue(end.x), y: low + Math.min(1, Math.max(0, share)) * (high - low)});
        }
    }
}

/**
 * Start a diagram.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<Plot|null>} Null if there is no such element.
 */
export const init = async(id) => {
    const root = document.getElementById(id);
    return root ? new Plot(root) : null;
};
