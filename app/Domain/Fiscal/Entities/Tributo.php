<?php

namespace App\Domain\Fiscal\Entities;

use App\Domain\Fiscal\Contracts\TributoInterface;
use App\Domain\Fiscal\Enums\TipoCompetencia;

abstract class Tributo implements TributoInterface
{
    protected string $nome;
    protected string $codigo;
    protected TipoCompetencia $competencia;

    public function __construct(string $nome, string $codigo, TipoCompetencia $competencia)
    {
        $this->nome = $nome;
        $this->codigo = $codigo;
        $this->competencia = $competencia;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getCompetencia(): TipoCompetencia
    {
        return $this->competencia;
    }

    abstract public function calcular(float $baseCalculo, float $aliquota): float;
}
