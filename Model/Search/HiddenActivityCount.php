<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Model\Search;

use Hryvinskyi\ActivityLog\Api\Data\Search\SearchCountInterface;
use Hryvinskyi\ActivityLog\Api\Data\Search\SearchPageInterface;
use Hryvinskyi\ActivityLog\Api\Data\Search\SearchRequestInterface;
use Hryvinskyi\ActivityLog\Api\Search\HiddenActivityCountInterface;

/**
 * Counts what "changes only" hides from the first page of a search, with the filters resolved as the search does
 */
class HiddenActivityCount implements HiddenActivityCountInterface
{
    /**
     * @param CriteriaResolver $criteriaResolver
     * @param SearchCounter $counter
     * @param ChangeChannels $changeChannels
     */
    public function __construct(
        private readonly CriteriaResolver $criteriaResolver,
        private readonly SearchCounter $counter,
        private readonly ChangeChannels $changeChannels
    ) {
    }

    /**
     * @inheritDoc
     */
    public function count(SearchRequestInterface $request, SearchPageInterface $page): ?SearchCountInterface
    {
        if ($request->getCursor() !== null || !$request->isChangesOnly() || $this->changeChannels->codes() === []) {
            return null;
        }

        return $this->counter->withoutChangesInRange(
            $request,
            $this->criteriaResolver->resolve($request),
            $page->getTotal()
        );
    }
}
