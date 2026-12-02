<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Uma API externa (CEP, mapa) não respondeu — diferente de "não achei o endereço". */
final class ServicoIndisponivel extends RuntimeException
{
}
