<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Model\Search\Query;

/**
 * Which channels a query looks at
 */
enum ChannelScope
{
    /** The channels the request asks for: those that record changes when it is "changes only", otherwise all */
    case Requested;

    /** Only the channels that record no changes, whatever the request asks; with none recording changes, all */
    case WithoutChanges;
}
