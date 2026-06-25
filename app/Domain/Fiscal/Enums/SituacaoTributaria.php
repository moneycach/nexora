<?php

namespace App\Domain\Fiscal\Enums;

enum SituacaoTributaria: string
{
    // CSTs genéricos para o novo modelo (Exemplo, sujeitos a alteração pela Lei Complementar)
    case TRIBUTADA_INTEGRALMENTE = '01';
    case TRIBUTADA_ISENTA = '02';
    case TRIBUTADA_IMUNE = '03';
    case TRIBUTADA_COM_REDUCAO = '04';
    case TRIBUTADA_DIFERIDA = '05';
    case SUSPENSA = '06';
}
