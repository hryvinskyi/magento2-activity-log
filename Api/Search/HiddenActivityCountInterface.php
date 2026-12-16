<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Api\Search;

use Hryvinskyi\ActivityLog\Api\Data\Search\SearchCountInterface;
use Hryvinskyi\ActivityLog\Api\Data\Search\SearchPageInterface;
use Hryvinskyi\ActivityLog\Api\Data\Search\SearchRequestInterface;

/**
 * How many activities "changes only" hides from the first page of a search
 *
 * The count covers the activities in the request's range that match all its filters and whose channel records no
 * changes. It is bounded like the search's own total: exact for the range alone; with filters counted up to 10,000,
 * past which (or when the value search stopped at its candidate limit) it says "at least".
 *
 * It is asked beside the page the search answered for the same request, so that what the page already counted is not
 * counted again: for a search without filters over a range that has ended by the server's time, the page's exact
 * total is the changes in the range. A range that ends later has its changes counted again, so that a change recorded
 * after the page was counted is never taken for a hidden activity.
 *
 * @api
 */
interface HiddenActivityCountInterface
{
    /**
     * The activities the request's "changes only" hides, or null when it hides nothing to count
     *
     * Null for a page after the first (the request has a cursor), for a request that is not "changes only", and
     * while no channel records changes (the switch then keeps everything).
     *
     * @param SearchRequestInterface $request
     * @param SearchPageInterface $page The page ActivitySearchInterface::search() answered for the same request
     * @return SearchCountInterface|null
     */
    public function count(SearchRequestInterface $request, SearchPageInterface $page): ?SearchCountInterface;
}
