<?php

namespace App\Enum;

enum ProductType: string
{
    case Scpi = 'SCPI';
    case Fcpi = 'FCPI';
    case AssuranceVie = 'ASSURANCE_VIE';
    case Girardin = 'GIRARDIN';
}
