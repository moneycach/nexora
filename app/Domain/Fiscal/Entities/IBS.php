<?php

namespace App\Domain\Fiscal\Entities;

use App\Domain\Fiscal\Enums\TipoCompetencia;

class IBS extends Tributo
{
    public function __construct()
    {
        parent::__construct(
            'Imposto sobre Bens e Serviços',
            'ibs',
            TipoCompetencia::ESTADUAL // Simplificação para o modelo inicial
        );
    }

    public function calcular(float $baseCalculo, float $aliquota): float
    {
        return $baseCalculo * ($aliquota / 100);
    }
}
