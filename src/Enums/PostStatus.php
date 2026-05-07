<?php

declare(strict_types=1);

namespace OpenTweet\Enums;

enum PostStatus: string
{
    case Draft     = 'draft';
    case Scheduled = 'scheduled';
    case Posted    = 'posted';
    case Failed    = 'failed';
}
