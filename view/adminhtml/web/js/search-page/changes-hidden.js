/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The note beside "Changes only" that says how many activities the switch hides — "2,929 activities without changes
 * are hidden" — with a "Show them" button.
 *
 * The count is the one the search's first page carries, written as the results write a bounded count ("10,000+"). The
 * note is hidden when nothing was counted, when nothing is hidden, and when the switch is not in effect, and it is
 * cleared while a new search loads, so a count never stands beside a search it does not belong to. "Show them" asks
 * the page to switch "Changes only" off.
 */
define([
    'Hryvinskyi_ActivityLog/js/search/wording'
], function (wording) {
    'use strict';

    /**
     * @param {HTMLElement} element The note: holds [data-role="changes-hidden-text"] and the
     *     [data-role="show-hidden"] button
     * @param {{words: {hiddenOne: string, hiddenMany: string, showHidden: string},
     *     formatCount: function({count: number, atLeast: boolean}): string, onShow: function(),
     *     signal: AbortSignal}} options
     * @returns {{show: function(Object, Object), clear: function()}}
     */
    function create(element, options) {
        var text = element.querySelector('[data-role="changes-hidden-text"]'),
            button = element.querySelector('[data-role="show-hidden"]');

        button.textContent = options.words.showHidden;
        button.addEventListener('click', function () {
            options.onShow();
        }, {signal: options.signal});

        /** Hides the note. */
        function clear() {
            element.hidden = true;
            text.textContent = '';
        }

        /**
         * Says what the search's "Changes only" hides, if anything
         *
         * @param {{hidden: ?{count: number, atLeast: boolean}}} page The search's first page
         * @param {{changesOnly: boolean}} search
         */
        function show(page, search) {
            var hidden = page.hidden;

            if (!search.changesOnly || hidden === null || hidden.count === 0) {
                clear();

                return;
            }
            text.textContent = wording.fill(
                hidden.count === 1 && !hidden.atLeast ? options.words.hiddenOne : options.words.hiddenMany,
                options.formatCount(hidden)
            );
            element.hidden = false;
        }

        return Object.freeze({show: show, clear: clear});
    }

    return Object.freeze({create: create});
});
