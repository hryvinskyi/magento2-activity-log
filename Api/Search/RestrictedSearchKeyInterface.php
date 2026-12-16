<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Api\Search;

/**
 * A search key offered only to an admin whose role holds a permission
 *
 * A key description that also implements this interface is left out of the search bar's key list and the filters
 * panel for an admin whose role lacks the resource. It does not stop a search by the key: the conditions that serve the
 * key check what the admin may see themselves.
 *
 * @api
 */
interface RestrictedSearchKeyInterface
{
    /**
     * The ACL resource the admin's role must hold to be offered the key
     *
     * Such as "Vendor_Module::resource"; an empty string offers the key to every role that may view the journal.
     *
     * @return string
     */
    public function getAclResource(): string;
}
