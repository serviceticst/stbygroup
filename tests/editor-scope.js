/* Isolated Node VM test of start-up scoping, not a real browser test. */
'use strict';
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../public/js/validation-questions.js'), 'utf8');
function exercise(pathname, accordion, jquery = true, script = 'https://example.invalid/plugins/stusersbygroup/js/validation-questions.js') {
    let observers = 0, scans = 0;
    const context = {
        URL,
        window: {location: {pathname, origin: 'https://example.invalid'}},
        document: {
            currentScript: {src: script}, readyState: 'complete', body: {},
            getElementById: id => id === 'glpi-destinations-accordion' && accordion ? {} : null,
            querySelectorAll: () => { scans++; return []; },
        },
        MutationObserver: class { observe() { observers++; } },
    };
    if (jquery) context.jQuery = () => {};
    vm.runInNewContext(source, context);
    return [observers, scans];
}
assert.deepEqual(exercise('/front/ticket.form.php', false), [0, 0]);
assert.deepEqual(exercise('/front/form/form.form.php', false), [1, 1]);
assert.deepEqual(exercise('/glpi/front/form/form.form.php', false), [1, 1]);
assert.deepEqual(exercise('/future-editor', true), [1, 1]);
assert.deepEqual(exercise('/front/form/form.form.php', false, false), [0, 0]);
assert.deepEqual(exercise('/front/form/form.form.php', true, true, 'https://other.invalid/js/validation-questions.js'), [0, 0]);
console.log('OK 6 simulated DOM scope checks; no actual browser execution');
