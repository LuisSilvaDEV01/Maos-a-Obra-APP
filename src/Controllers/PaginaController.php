<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Pagina;
use App\Models\Cartao;
use App\Models\Categoria;
use App\Models\Servico;
use App\Models\Usuario;

/** Reúne os dados de cada página logada e entrega para a versão certa (contratante ou prestador). */
final class PaginaController
{
    public static function home(): never
    {
        $usuario = Auth::exigir();

        Pagina::renderizar('home', [
            'secao'      => 'home',
            'categorias' => $usuario['tipo'] === 'cliente' ? (new Categoria())->listar() : [],
            'mapa'       => [
                'chave'  => (string) Config::get('google.maps_key', ''),
                'mapId'  => (string) Config::get('google.map_id', 'DEMO_MAP_ID'),
                'raio'   => (int) Config::get('mapa.raio_padrao', 30),
                'raioMax' => (int) Config::get('mapa.raio_max', 100),
            ],
            'recentes'   => (new Servico())->ultimos($usuario['id'], $usuario['tipo'], 3),
            'totalServicos' => (new Servico())->contar($usuario['id'], $usuario['tipo']),
            'totalCartoes'  => (new Cartao())->contar($usuario['id']),
            'statusDocumento' => $usuario['tipo'] === 'prestador' ? (new Usuario())->statusDocumento($usuario['id']) : null,
        ]);
    }

    public static function perfil(): never
    {
        Auth::exigir();

        Pagina::renderizar('perfil', [
            'secao'      => 'perfil',
            'categorias' => (new Categoria())->listar(),
        ]);
    }

    public static function historico(): never
    {
        $usuario = Auth::exigir();

        Pagina::renderizar('historico', [
            'secao'    => 'historico',
            'servicos' => (new Servico())->ultimos($usuario['id'], $usuario['tipo'], 50),
        ]);
    }

    public static function pagamentos(): never
    {
        $usuario = Auth::exigir();

        Pagina::renderizar('pagamentos', [
            'secao'  => 'pagamentos',
            'maximo' => Cartao::MAX_POR_USUARIO,
        ]);
    }
}
