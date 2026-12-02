<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Http;

/**
 * Geocodificação com OpenStreetMap/Nominatim (https://nominatim.org). Não precisa de chave.
 * Política de uso: no máximo 1 requisição por segundo e User-Agent identificando o app.
 */
final class Nominatim
{
    private const BASE = 'https://nominatim.openstreetmap.org/';

    private float $ultimaConsulta = 0.0;

    /**
     * Endereço -> coordenadas. Tenta do mais preciso (rua + número) ao menos (só o CEP).
     * Só aceita resultado dentro do mesmo estado (UF) informado.
     *
     * @param array{cep: string, logradouro: string, numero: string, cidade: string, uf: string} $endereco
     * @return array{lat: float, lng: float}|null null = endereço não encontrado
     * @throws \App\Core\ServicoIndisponivel
     */
    public function geocodificar(array $endereco): ?array
    {
        $tentativas = [];

        if (preg_match('/\d/', $endereco['numero'])) {
            $tentativas[] = [
                'street' => trim($endereco['numero'] . ' ' . $endereco['logradouro']),
                'city'   => $endereco['cidade'],
                'state'  => $endereco['uf'],
            ];
        }
        $tentativas[] = [
            'street' => $endereco['logradouro'],
            'city'   => $endereco['cidade'],
            'state'  => $endereco['uf'],
        ];
        $tentativas[] = [
            'postalcode' => substr($endereco['cep'], 0, 5) . '-' . substr($endereco['cep'], 5),
            'state'      => $endereco['uf'],
        ];

        foreach ($tentativas as $params) {
            $this->respeitarLimite();

            $resultados = Http::getJson(self::BASE . 'search?' . http_build_query($params + [
                'country'       => 'Brasil',
                'countrycodes'  => 'br',
                'format'        => 'jsonv2',
                'addressdetails' => 1,
                'limit'         => 3,
            ]));

            foreach ($resultados as $r) {
                $a = $r['address'] ?? [];
                $ufResultado = isset($a['ISO3166-2-lvl4']) ? substr((string) $a['ISO3166-2-lvl4'], 3) : null;

                if (($a['country_code'] ?? '') === 'br' && ($ufResultado === null || $ufResultado === $endereco['uf'])) {
                    return ['lat' => round((float) $r['lat'], 7), 'lng' => round((float) $r['lon'], 7)];
                }
            }
        }

        return null;
    }

    /**
     * Coordenadas -> endereço.
     *
     * @return array{pais: string, cep: string, logradouro: string, numero: string, bairro: string, cidade: string, uf: string}|null
     * @throws \App\Core\ServicoIndisponivel
     */
    public function reverso(float $lat, float $lng): ?array
    {
        $this->respeitarLimite();

        $dados = Http::getJson(self::BASE . 'reverse?' . http_build_query([
            'lat'            => $lat,
            'lon'            => $lng,
            'zoom'           => 18,
            'format'         => 'jsonv2',
            'addressdetails' => 1,
        ]));

        if (isset($dados['error']) || empty($dados['address'])) {
            return null;
        }

        $a = $dados['address'];

        return [
            'pais'       => (string) ($a['country_code'] ?? ''),
            'cep'        => (string) preg_replace('/\D/', '', (string) ($a['postcode'] ?? '')),
            'logradouro' => (string) ($a['road'] ?? ''),
            'numero'     => (string) ($a['house_number'] ?? ''),
            'bairro'     => (string) ($a['suburb'] ?? $a['neighbourhood'] ?? $a['quarter'] ?? $a['city_district'] ?? ''),
            'cidade'     => (string) ($a['city'] ?? $a['town'] ?? $a['village'] ?? $a['municipality'] ?? ''),
            'uf'         => isset($a['ISO3166-2-lvl4']) ? substr((string) $a['ISO3166-2-lvl4'], 3) : '',
        ];
    }

    private function respeitarLimite(): void
    {
        $espera = 1.1 - (microtime(true) - $this->ultimaConsulta);
        if ($this->ultimaConsulta > 0 && $espera > 0) {
            usleep((int) ($espera * 1_000_000));
        }
        $this->ultimaConsulta = microtime(true);
    }
}
