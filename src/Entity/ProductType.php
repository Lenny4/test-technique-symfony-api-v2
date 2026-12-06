<?php

namespace App\Entity;

enum ProductType: string
{
    case Scpi = 'SCPI';
    case Fcpi = 'FCPI';
    case AssuranceVie = 'ASSURANCE_VIE';
    case Girardin = 'GIRARDIN';
}
