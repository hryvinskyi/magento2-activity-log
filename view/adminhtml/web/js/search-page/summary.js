/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The line beside the search options that sums up a filtered search: "2 filters · 12 matching changes overall, 8 in
 * range". It is empty while the search has no filter.
 *
 * The filters are counted at once; the overall counts come from the search's first page
 * (search-page/first-page.js). The matches are called changes while "Changes only" is in effect, and activities
 * otherwise, when they need not record any change.
 */
define([
    'Hryvinskyi_ActivityLog/js/search/wording'
], function (wording) {
    'use strict';

    /**
     * @param {HTMLElement} element The summary element
     * @param {{words: Object<string, string>, formatNumber: function(number): string,
     *     countText: function({count: number, atLeast: boolean}): string}} options words: the page's wording
     *     (filtersOne/Many, overallOne/Many for changes, overallActivityOne/Many for activities)
     * @returns {{show: function(Object, ?Object)}}
     */
    function create(element, options) {
        var words = options.words;

        /**
         * @param {{count: number, atLeast: boolean}} overall
         * @param {boolean} changesOnly
         * @returns {string}
         */
        function overallWording(overall, changesOnly) {
            var one = overall.count === 1 && !overall.atLeast;

            if (changesOnly) {
                return one ? words.overallOne : words.overallMany;
            }

            return one ? words.overallActivityOne : words.overallActivityMany;
        }

        /**
         * Sums up a search
         *
         * @param {{chips: Array<Object>, changesOnly: boolean}} search
         * @param {?Object} page The search's first page, null while it is not known
         */
        function show(search, page) {
            var filters = wording.count(search.chips.length, words.filtersOne, words.filtersMany,
                    options.formatNumber),
                overall = page === null ? null : page.overall,
                total = page === null ? null : page.total;

            if (search.chips.length === 0) {
                element.textContent = '';

                return;
            }
            element.textContent = overall === null || total === null
                ? filters
                : filters + ' · ' + wording.fill(
                    overallWording(overall, search.changesOnly),
                    options.countText(overall),
                    options.countText(total)
                );
        }

        return Object.freeze({show: show});
    }

    return Object.freeze({create: create});
});
