<?php

declare(strict_types=1);

namespace OpenTweet\Enums;

/**
 * Valid period values for the tweet analytics endpoint.
 *
 * Numeric values represent a number of days (7 – 365).
 * Use {@see self::All} to fetch every stored data point.
 */
enum AnalyticsPeriod: string
{
    case Week    = '7';
    case Month   = '30';
    case Quarter = '90';
    case Year    = '365';
    case All     = 'all';
}
