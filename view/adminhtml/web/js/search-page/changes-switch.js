/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The "Changes only" checkbox and its label, drawn from the switch the search state works out
 * (search/search-state.js changesSwitch).
 *
 * Forced off, the box is unchecked and disabled and the label says why in its title, so the admin sees that a filter
 * of the search, not their choice, turned it off. Otherwise the box shows whether the switch is in effect. A change by
 * the admin is reported with what the box now says.
 */
define([], function () {
    'use strict';

    /**
     * @param {HTMLInputElement} input The checkbox
     * @param {HTMLElement} label The label around it
     * @param {{words: {changesForced: string}, onChoose: function(boolean), signal: AbortSignal}} options
     * @returns {{render: function({offered: boolean, checked: boolean, forced: boolean})}}
     */
    function create(input, label, options) {
        input.addEventListener('change', function () {
            options.onChoose(input.checked);
        }, {signal: options.signal});

        return Object.freeze({
            /**
             * @param {{offered: boolean, checked: boolean, forced: boolean}} view
             */
            render: function (view) {
                input.checked = view.checked;
                input.disabled = view.forced;
                if (view.forced) {
                    label.setAttribute('aria-disabled', 'true');
                    label.setAttribute('title', options.words.changesForced);

                    return;
                }
                label.removeAttribute('aria-disabled');
                label.removeAttribute('title');
            }
        });
    }

    return Object.freeze({create: create});
});
