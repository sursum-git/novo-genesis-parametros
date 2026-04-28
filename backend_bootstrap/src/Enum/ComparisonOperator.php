<?php

declare(strict_types=1);

namespace App\Enum;

enum ComparisonOperator: string
{
    case Equals = 'equals';
    case NotEquals = 'not_equals';
    case GreaterThan = 'greater_than';
    case GreaterOrEqual = 'greater_or_equal';
    case LessThan = 'less_than';
    case LessOrEqual = 'less_or_equal';
    case Contains = 'contains';
    case InSet = 'in_set';
    case IsTrue = 'is_true';
    case IsFalse = 'is_false';
}
