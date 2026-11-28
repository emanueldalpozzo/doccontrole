<?php

namespace App\Enums;

enum SectionType: string
{
    case Axis = 'axis';
    case Indicator = 'indicator';
    case Criterion = 'criterion';
    case SubCriterion = 'sub_criterion';
    case LegalRequirement = 'legal_requirement';
}
