/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

/* global __, jQuery */

(() => {
    'use strict';

    // GLPI's public ADD_JAVASCRIPT hook serves this file from the plugin path.
    // Resolve against that URL so installations in a subdirectory also work.
    const scriptUrl = document.currentScript?.src;
    if (!scriptUrl) {
        return;
    }
    const endpoint = new URL('../validation-questions', scriptUrl);
    if (endpoint.origin !== window.location.origin) {
        return;
    }

    const namePattern = /^config\[glpi-form-destination-commonitilfield-validationfield\]\[(\d+|__INDEX__)\]\[specific_question_ids\](?:\[\])?$/;
    const destinations = new WeakMap();
    let scheduled = false;

    function questionsSelects(container) {
        return Array.from(container.querySelectorAll('select[name]'))
            .filter(select => namePattern.test(select.name));
    }

    function registerSelect(state, select, initial = false, isTemplate = false) {
        let entry = state.selects.get(select);
        if (entry) {
            lockSelect(state, select, isTemplate);
            return entry;
        }
        entry = {
            initial,
            originalIndex: namePattern.exec(select.name)?.[1],
            hydrated: false,
        };
        state.selects.set(select, entry);
        // Missing saved plugin choices make an initial dropdown incomplete.
        // Lock live dropdowns until hydration, preserving any native disabled
        // state. Template dropdowns must stay enabled when copied into a row.
        lockSelect(state, select, isTemplate);
        jQuery(select).on('select2:opening.stugValidation', event => {
            if (state.pending || state.failed) {
                event.preventDefault();
            }
        });
        return entry;
    }

    function lockSelect(state, select, isTemplate) {
        // GLPI's strategy controller may enable a visible select after this
        // bridge starts. Reapply the temporary lock until all choices exist.
        if ((state.pending || state.failed) && !isTemplate && !select.disabled) {
            state.disabledSelects.add(select);
            select.disabled = true;
        }
    }

    function addQuestions(state, select, isTemplate = false) {
        const entry = registerSelect(state, select, false, isTemplate);
        if (entry.hydrated || !state.data) {
            return;
        }
        const index = entry.originalIndex;
        if (index === undefined) {
            return;
        }

        // Before hydration the plugin options do not exist, so they cannot have
        // been intentionally removed. Merge them once with the current native
        // selection, even if GLPI changed it while loading. Keep the original
        // row index in case native code renumbers rows during that interval.
        const restore = !isTemplate && entry.initial;
        const stored = restore ? state.data.selected_by_index[index] ?? [] : [];
        const selected = new Set(Array.from(select.selectedOptions, option => option.value));
        for (const id of stored) {
            selected.add(String(id));
        }

        for (const question of state.data.questions) {
            const id = String(question.id);
            if (!/^[1-9]\d*$/.test(id) || typeof question.text !== 'string') {
                continue;
            }
            const existing = Array.from(select.options).find(option => option.value === id);
            if (!existing) {
                // Option creates text, never HTML, from an administrator's title.
                const chosen = !isTemplate && selected.has(id);
                const option = new Option(question.text, id, chosen, chosen);
                option.dataset.stugValidationQuestion = '1';
                select.add(option);
            } else if (restore && selected.has(id)) {
                existing.selected = true;
            }
        }

        entry.hydrated = true;
        select.dataset.stugValidationReady = '1';
        if (!isTemplate) {
            jQuery(select).trigger('change.select2');
        }
    }

    function refresh(state) {
        for (const select of questionsSelects(state.form)) {
            addQuestions(state, select);
        }
        // Native "Combine with another option" copies this template and replaces
        // __INDEX__. Include our options in it without any stored selection.
        for (const template of state.form.querySelectorAll('template[data-glpi-itildestination-field-config-template]')) {
            for (const select of questionsSelects(template.content)) {
                addQuestions(state, select, true);
            }
        }
    }

    async function load(state, container) {
        const controller = new AbortController();
        const timer = window.setTimeout(() => controller.abort(), 15000);
        try {
            const token = document.querySelector('meta[property="glpi:csrf_token"]')?.content;
            if (!token) {
                throw new Error('Missing native CSRF token.');
            }
            const response = await fetch(endpoint.href, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    'X-Glpi-Csrf-Token': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new URLSearchParams({
                    form_id: container.dataset.form,
                    destination_id: container.dataset.formDestination,
                }),
                signal: controller.signal,
            });
            const data = await response.json();
            if (!response.ok || !Array.isArray(data.questions) || !data.selected_by_index || typeof data.selected_by_index !== 'object') {
                throw new Error(__('Approval choices were not loaded.', 'stusersbygroup'));
            }
            if (!state.form.isConnected) {
                return;
            }
            state.data = data;
            refresh(state);
            state.pending = false;
            state.status.remove();
            for (const select of state.disabledSelects) {
                select.disabled = false;
            }
            state.disabledSelects.clear();
            for (const button of state.disabledButtons) {
                button.disabled = false;
            }
        } catch (_) {
            if (state.form.isConnected) {
                state.pending = false;
                state.failed = true;
                state.status.className = 'alert alert-danger mt-2';
                state.status.setAttribute('role', 'alert');
                state.status.textContent = __('Unable to load approval questions. Reload the page before saving.', 'stusersbygroup');
            }
        } finally {
            window.clearTimeout(timer);
        }
    }

    function initialize(form, container) {
        const selects = questionsSelects(form);
        const updateButtons = Array.from(form.querySelectorAll('button[name="update"]'));
        if (selects.length === 0 || updateButtons.length === 0) {
            return;
        }
        const status = document.createElement('div');
        status.className = 'small text-body mt-2';
        status.setAttribute('role', 'status');
        status.textContent = __('Loading approval questions...', 'stusersbygroup');
        const section = selects[0].closest('.ITILValidation')?.querySelector('.card-body') ?? form;
        section.append(status);

        const state = {
            form,
            selects: new WeakMap(),
            data: null,
            pending: true,
            failed: false,
            status,
            disabledSelects: new Set(),
            disabledButtons: updateButtons.filter(button => !button.disabled),
        };
        destinations.set(form, state);
        for (const select of selects) {
            registerSelect(state, select, true);
        }

        // Until saved plugin options have been restored, a native submit would
        // omit those IDs. Preserve the persisted selection on loading failures.
        for (const button of state.disabledButtons) {
            button.disabled = true;
        }
        form.addEventListener('submit', event => {
            if (event.submitter?.name === 'purge' || event.submitter?.name === 'duplicate') {
                return;
            }
            if (state.pending || state.failed) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
        void load(state, container);
    }

    function scan() {
        scheduled = false;
        for (const container of document.querySelectorAll('#glpi-destinations-accordion [data-form][data-form-destination]')) {
            if (!/^[1-9]\d*$/.test(container.dataset.form ?? '') || !/^[1-9]\d*$/.test(container.dataset.formDestination ?? '')) {
                continue;
            }
            const form = container.querySelector('form[id^="form-destination-"]');
            if (!form) {
                continue;
            }
            const state = destinations.get(form);
            if (state) {
                refresh(state); // Newly inserted native strategy rows only.
            } else {
                initialize(form, container);
            }
        }
    }

    function schedule() {
        if (!scheduled) {
            scheduled = true;
            window.requestAnimationFrame(scan);
        }
    }

    function start() {
        if (typeof jQuery === 'undefined') {
            return;
        }
        // Native editor URL is supplied by Form::getFormURL() in both GLPI
        // 11.0.8 and 11.0.13. Do not observe unrelated pages globally.
        if (!window.location.pathname.endsWith('/front/form/form.form.php')
            && !document.getElementById('glpi-destinations-accordion')) {
            return;
        }
        scan();
        new MutationObserver(schedule).observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['disabled'],
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, {once: true});
    } else {
        start();
    }
})();
