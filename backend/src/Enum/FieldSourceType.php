<?php

declare(strict_types=1);

namespace App\Enum;

enum FieldSourceType: string
{
    case Manual = 'manual';
    case List = 'list';
    case DataSource = 'data_source';
}