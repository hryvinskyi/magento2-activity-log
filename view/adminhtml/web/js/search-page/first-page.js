/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The first page of the search shown, for what the page says around the results: the counts of a filtered search
 * and how many activities "Changes only" hides.
 *
 * The timeline reads that page anyway and reports it (report); the page mounts it asking for the count of what
 * "Changes only" hides. While the grid is shown, a one-activity page is asked for here (follow with "grid"), with that
 * count, when the search has filters or "Changes only" is in effect; otherwise the first page holds nothing to say.
 * Only the latest search's page is handed on (onPage): a newer search gives up the older request, and a page of
 * another search is dropped. A request leaves nothing behind once it settled: its hold on the page's signal is
 * released. A failure the page did not ask for is reported.
 */
define([], function () {
    'use strict';

    /**
     * @param {{search: {page: function(Object, AbortSignal): Promise<Object>}, report: function(*),
     *     signal: AbortSignal, onPage: function(Object, Object)}} options onPage: told the search and its first page
     * @returns {{follow: function(Object, string), report: function(Object, Object)}}
     */
    function create(options) {
        var latest = null,
            request = null;

        /**
         * @param {Object} search
         * @returns {boolean}
         */
        function hasSomethingToSay(search) {
            return search.chips.length > 0 || search.changesOnly;
        }

        /**
         * The search shown now
         *
         * @param {{chips: Array<Object>, range: {from: number, to: number}, changesOnly: boolean}} search
         * @param {string} view "timeline" (its first page is reported) or "grid" (the page is asked for here)
         */
        function follow(search, view) {
            var mine,
                stop,
                settled;

            if (request !== null) {
                request.abort();
                request = null;
            }
            latest = search;
            if (view !== 'grid' || !hasSomethingToSay(search) || options.signal.aborted) {
                return;
            }
            mine = new AbortController();
            request = mine;
            stop = function () {
                mine.abort();
            };
            settled = function () {
                options.signal.removeEventListener('abort', stop);
                if (request === mine) {
                    request = null;
                }
            };
            options.signal.addEventListener('abort', stop, {once: true});
            options.search.page({
                range: {from: search.range.from, to: search.range.to},
                chips: search.chips,
                changesOnly: search.changesOnly,
                countHidden: true,
                cursor: null,
                limit: 1
            }, mine.signal).then(function (page) {
                settled();
                if (latest === search) {
                    options.onPage(search, page);
                }
            }, function (failure) {
                settled();
                if (latest === search && !(failure && failure.kind === 'aborted')) {
                    options.report(failure);
                }
            });
        }

        /**
         * The first page of a search, as the timeline read it
         *
         * @param {Object} search
         * @param {Object} page
         */
        function report(search, page) {
            if (latest === search) {
                options.onPage(search, page);
            }
        }

        return Object.freeze({follow: follow, report: report});
    }

    return Object.freeze({create: create});
});
