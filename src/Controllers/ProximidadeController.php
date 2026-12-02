<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Resposta;
use App\Models\Categoria;
use App\Models\Proximidade;

final class ProximidadeController
{
    public function __construct(
        private Proximidade $proximidade = new Proximidade(),
        private Categoria $categorias = new Categoria(),
    ) {
    }

    /** GET api/proximos.php?raio=30&categoria=3 — o centro é sempre o endereço de quem está logado. */
    public function listar(array $consulta): never
    {
        $usuario = Auth::exigirApi();

        $max = (int) Config::get('mapa.raio_max', 100);
        $raio = filter_var($consulta['raio'] ?? null, FILTER_VALIDATE_INT);
        $raio = ($raio === false || $raio < 1) ? (int) Config::get('mapa.raio_padrao', 30) : min($raio, $max);

        $categoria = null;
        if ($usuario['tipo'] === 'cliente' && ($consulta['categoria'] ?? '') !== '') {
            $id = filter_var($consulta['categoria'], FILTER_VALIDATE_INT);
            if ($id === false || !$this->categorias->existe($id)) {
                Resposta::erro('Ofício inválido.', 422);
            }
            $categoria = $id;
        }

        $itens = $this->proximidade->buscar($usuario, (float) $raio, $categoria, (int) Config::get('mapa.limite', 40));

        Resposta::json([
            'ok'     => true,
            'papel'  => $usuario['tipo'],
            'raio'   => $raio,
            'centro' => [
                // O próprio endereço da pessoa; é dela mesma, então pode voltar exato.
                'lat' => $usuario['latitude'] === null ? null : (float) $usuario['latitude'],
                'lng' => $usuario['longitude'] === null ? null : (float) $usuario['longitude'],
            ],
            'itens'  => $itens,
        ]);
    }
}
