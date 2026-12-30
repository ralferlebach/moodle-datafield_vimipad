// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Tests for the adapter between a database entry and the editor.
 *
 * @module     datafield_vimipad/tests/field
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init} from '../../amd/src/field.js';

describe('database field adapter', () => {
    let mountValue;
    let names;

    beforeEach(() => {
        mountValue = jest.fn();
        window.require = (modules, callback) => {
            names = modules;
            callback({mountValue});
        };
        window.M = {str: {'mod_vimipad': {known: 'Known'}}};
        document.body.innerHTML = '<input id="value" type="hidden" value=\'{"nodes":[]}\'><div id="editor"></div>';
    });

    afterEach(() => {
        delete window.IntersectionObserver;
        delete global.IntersectionObserver;
    });

    test('the entry form gets an editable map at once and mirrors every edit', () => {
        global.IntersectionObserver = jest.fn();
        init('editor', 'value', 'flow', '{"allowedshapes":["rect"]}', false);
        expect(names).toEqual(['mod_vimipad/editor_lazy']);
        expect(global.IntersectionObserver).not.toHaveBeenCalled();
        const [element, config] = mountValue.mock.calls[0];
        expect(element.id).toBe('editor');
        expect(config).toMatchObject({
            value: '{"nodes":[]}', profile: 'flow', readonly: false, formconfigs: {allowedshapes: ['rect']},
            showViewToggle: true,
        });
        config.onChange('{"nodes":[1]}');
        expect(document.getElementById('value').value).toBe('{"nodes":[1]}');
        expect(config.getString('known')).toBe('Known');
        expect(config.getString('unknown')).toBeUndefined();
        delete window.M;
        expect(config.getString('known')).toBeUndefined();
    });

    test('a listed map is mounted read-only once it comes into view', () => {
        const observer = {observe: jest.fn(), disconnect: jest.fn()};
        let report;
        global.IntersectionObserver = jest.fn((callback) => {
            report = callback;
            return observer;
        });
        init('editor', 'value', 'conceptmap', '', true);
        expect(observer.observe).toHaveBeenCalledWith(document.getElementById('editor'));
        report([{isIntersecting: false}], observer);
        expect(mountValue).not.toHaveBeenCalled();
        report([{isIntersecting: true}], observer);
        expect(observer.disconnect).toHaveBeenCalledTimes(1);
        expect(mountValue).toHaveBeenCalledTimes(1);
        expect(mountValue.mock.calls[0][1].readonly).toBe(true);
    });

    test('a browser without that feature shows the map at once', () => {
        init('editor', 'value', 'conceptmap', '', true);
        expect(mountValue).toHaveBeenCalledTimes(1);
    });

    test('an empty value and a broken configuration still give an editor', () => {
        document.getElementById('value').value = '';
        init('editor', 'value', 'conceptmap', '{broken', false);
        expect(mountValue.mock.calls[0][1]).toMatchObject({value: '', formconfigs: undefined});
    });

    test('nothing happens when the field is not on the page', () => {
        init('elsewhere', 'value', 'conceptmap', '', false);
        init('editor', 'elsewhere', 'conceptmap', '', false);
        expect(mountValue).not.toHaveBeenCalled();
    });
});
