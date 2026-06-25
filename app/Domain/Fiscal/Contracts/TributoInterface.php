<?php

namespace App\Domain\Fiscal\Contracts;

interface TributoInterface
{
    public function getNome(): string;
    public function getCodigo(): string;
    public function calcular(float $baseCalculo, float $aliquota): float;
}
