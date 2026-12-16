<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Model\Search;

use Hryvinskyi\ActivityLog\Api\Search\RestrictedSearchKeyInterface;
use Hryvinskyi\ActivityLog\Api\Search\SearchKeyDescriptionInterface;
use Magento\Framework\AuthorizationInterface;

/**
 * The search keys the admin asking may be offered, in the pool's order
 *
 * A description that names an ACL resource (RestrictedSearchKeyInterface with a non-empty resource) is offered only
 * while the admin's role holds it; every other description is offered to every role that may view the journal. The
 * search bar's key list and its suggested values, the filters panel and the search bar's placeholder read their keys
 * from here, never from the pool itself.
 */
class OfferedKeyDescriptions
{
    /**
     * @param KeyDescriptionPool $keyDescriptionPool
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        private readonly KeyDescriptionPool $keyDescriptionPool,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    /**
     * Every description the admin may be offered, by sort order, then key
     *
     * @return list<SearchKeyDescriptionInterface>
     */
    public function all(): array
    {
        return array_values(array_filter($this->keyDescriptionPool->all(), $this->isOffered(...)));
    }

    /**
     * Whether the admin's role holds the permission the key requires, if it requires one
     *
     * @param SearchKeyDescriptionInterface $description
     * @return bool
     */
    private function isOffered(SearchKeyDescriptionInterface $description): bool
    {
        if (!$description instanceof RestrictedSearchKeyInterface || $description->getAclResource() === '') {
            return true;
        }

        return $this->authorization->isAllowed($description->getAclResource());
    }
}
