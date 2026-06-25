<?php

namespace App\Domain\Fiscal\Entities;

use App\Domain\Fiscal\Enums\TipoCompetencia;

class CBS extends Tributo
{
    public function __construct()
    {
        parent::__construct(
            'Contribuição sobre Bens e Serviços',
            'cbs',
            TipoCompetencia::FEDERAL
        );
    }

    public function calcular(float $baseCalculo, float $aliquota): float
    {
        // Lógica padrão de cálculo (pode ser sobrescrita se houver especificidades)
        return $baseCalculo * ($aliquota / 100);
    }
}
