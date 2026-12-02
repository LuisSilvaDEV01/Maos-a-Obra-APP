<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Geo;
use App\Core\Texto;
use PDO;

/**
 * Quem está perto de quem. O contratante enxerga prestadores; o prestador enxerga contratantes.
 *
 * Privacidade: o centro da busca é sempre o endereço de quem pergunta (nunca vem do navegador),
 * o nome sai abreviado ("Carlos B."), a distância é arredondada e os pins são "encaixados" numa grade
 * de ~330 m — ninguém descobre a casa de outra pessoa pelo mapa.
 */
final class Proximidade
{
    /** Grade (em graus) usada para esconder a posição exata nos pins. */
    private const GRADE = 0.003;

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @param array<string, mixed> $usuario quem está buscando (com latitude/longitude do próprio endereço)
     * @return array<int, array<string, mixed>> ordenados do mais perto para o mais longe
     */
    public function buscar(array $usuario, float $raioKm, ?int $categoriaId, int $limite): array
    {
        if ($usuario['latitude'] === null || $usuario['longitude'] === null) {
            return [];
        }

        $lat = (float) $usuario['latitude'];
        $lng = (float) $usuario['longitude'];
        $procuraPrestador = $usuario['tipo'] === 'cliente';

        // Caixa em volta do ponto: o banco descarta o que está longe antes de calcularmos a distância exata.
        $dLat = $raioKm / 111.0;
        $dLng = $raioKm / (111.0 * max(0.01, cos(deg2rad($lat))));

        $sql = 'SELECT u.id, u.nome, e.bairro, e.cidade, e.latitude, e.longitude'
            . ($procuraPrestador ? ', c.nome AS categoria, c.id AS categoria_id, p.sobre' : '')
            . ' FROM usuarios u
                JOIN enderecos e ON e.usuario_id = u.id'
            . ($procuraPrestador
                ? ' JOIN prestadores p ON p.usuario_id = u.id JOIN categorias c ON c.id = p.categoria_id'
                : '')
            . ' WHERE u.tipo = :tipo
                  AND u.id <> :eu
                  AND e.latitude  BETWEEN :lat_min AND :lat_max
                  AND e.longitude BETWEEN :lng_min AND :lng_max';

        $params = [
            'tipo'    => $procuraPrestador ? 'prestador' : 'cliente',
            'eu'      => $usuario['id'],
            'lat_min' => $lat - $dLat,
            'lat_max' => $lat + $dLat,
            'lng_min' => $lng - $dLng,
            'lng_max' => $lng + $dLng,
        ];

        if ($procuraPrestador && $categoriaId !== null) {
            $sql .= ' AND p.categoria_id = :categoria';
            $params['categoria'] = $categoriaId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $achados = [];
        foreach ($stmt->fetchAll() as $linha) {
            $distancia = Geo::distanciaKm($lat, $lng, (float) $linha['latitude'], (float) $linha['longitude']);
            if ($distancia > $raioKm) {
                continue;
            }

            $item = [
                'id'        => (int) $linha['id'],
                'nome'      => Texto::nomePublico($linha['nome']),
                'bairro'    => $linha['bairro'],
                'cidade'    => $linha['cidade'],
                'distancia' => round($distancia, 1),
                'lat'       => round(round((float) $linha['latitude'] / self::GRADE) * self::GRADE, 5),
                'lng'       => round(round((float) $linha['longitude'] / self::GRADE) * self::GRADE, 5),
                '_ordem'    => $distancia,
            ];

            if ($procuraPrestador) {
                $item['categoria'] = $linha['categoria'];
                $item['categoria_id'] = (int) $linha['categoria_id'];
                $item['sobre'] = $linha['sobre'];
            }

            $achados[] = $item;
        }

        usort($achados, static fn (array $a, array $b): int => $a['_ordem'] <=> $b['_ordem']);

        return array_map(static function (array $i): array {
            unset($i['_ordem']);
            return $i;
        }, array_slice($achados, 0, $limite));
    }
}
