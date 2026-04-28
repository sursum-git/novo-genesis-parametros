<?php

declare(strict_types=1);

namespace App\Enum;

enum ConditionFieldType: string
{
    case Text = 'text';
    case Number = 'number';
    case Boolean = 'boolean';
    case Date = 'date';
    case Option = 'option';
    case Parameter = 'parameter';
}
