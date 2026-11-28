<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Finished = 'finished';
}
