<?php

namespace App\Domain\Fiscal\Enums;

enum TipoCompetencia: string
{
    case FEDERAL = 'federal';
    case ESTADUAL = 'estadual';
    case MUNICIPAL = 'municipal';
}
