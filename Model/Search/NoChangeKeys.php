<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Model\Search;

use Hryvinskyi\ActivityLog\Api\Data\Search\SearchCriterionInterface;

/**
 * The search keys whose matches record no changes, so a filter on one switches "Changes only" off while it is there
 *
 * A module whose key finds activities of a channel that records no changes adds the key to the "keys" argument of
 * this type. The search page then shows every activity while such a filter is in the search, and gives the admin's
 * choice of the switch back once the filter is gone. The list names keys, not conditions: every module serving a
 * listed key is affected, a channel that records changes included.
 *
 * @api
 */
class NoChangeKeys
{
    /**
     * @var list<string>
     */
    private readonly array $keys;

    /**
     * @param array<string,string> $keys Item name => search key
     * @throws \InvalidArgumentException When an item is not a search key
     */
    public function __construct(array $keys = [])
    {
        $listed = [];
        foreach ($keys as $name => $key) {
            if (preg_match(SearchCriterionInterface::KEY_PATTERN, $key) !== 1) {
                throw new \InvalidArgumentException(sprintf('Item "%s" ("%s") is not a search key.', $name, $key));
            }
            $listed[] = $key;
        }
        $this->keys = array_values(array_unique($listed));
    }

    /**
     * The keys whose matches record no changes, possibly none
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return $this->keys;
    }
}
