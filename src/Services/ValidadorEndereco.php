<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Geo;
use App\Core\ServicoIndisponivel;
use App\Core\Texto;
use App\Core\Validacao;

/**
 * Valida o endereço de verdade: formato dos campos, CEP existente (ViaCEP), cidade/UF batendo com o CEP
 * e rua localizada no mapa (Nominatim). Se veio do GPS do navegador, confere se as coordenadas
 * estão perto do endereço informado. Usado no cadastro e na edição do perfil.
 */
final class ValidadorEndereco
{
    public const UFS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    /** Distância máxima entre o GPS do navegador e o endereço informado. */
    private const DISTANCIA_MAX_KM = 30;

    public function __construct(
        private ViaCep $viaCep = new ViaCep(),
        private Nominatim $nominatim = new Nominatim(),
    ) {
    }

    /**
     * @param array<string, mixed> $in
     * @return array{0: ?array<string, mixed>, 1: array<string, string>} [endereço validado | null, erros por campo]
     * @throws ServicoIndisponivel
     */
    public function validar(array $in): array
    {
        $erros = $this->validarFormato($in, $campos);
        if ($erros) {
            return [null, $erros];
        }

        ['cep' => $cep, 'logradouro' => $logradouro, 'numero' => $numero, 'complemento' => $complemento,
         'bairro' => $bairro, 'cidade' => $cidade, 'uf' => $uf] = $campos;

        // 1) O CEP existe e é da cidade/UF informadas?
        $porCep = $this->viaCep->buscar($cep);
        if ($porCep === null) {
            return [null, ['cep' => 'Esse CEP não existe.']];
        }
        if ($porCep['uf'] !== $uf) {
            return [null, ['uf' => "Esse CEP é de {$porCep['cidade']}/{$porCep['uf']}."]];
        }
        if (Texto::normalizar($porCep['cidade']) !== Texto::normalizar($cidade)) {
            return [null, ['cidade' => "Esse CEP é de {$porCep['cidade']}/{$porCep['uf']}."]];
        }

        // 2) A rua existe no mapa? (devolve as coordenadas)
        $ponto = $this->nominatim->geocodificar([
            'cep'        => $cep,
            'logradouro' => $logradouro,
            'numero'     => $numero,
            'cidade'     => $porCep['cidade'],
            'uf'         => $porCep['uf'],
        ]);
        if ($ponto === null) {
            return [null, ['logradouro' => 'Não encontramos esse endereço no mapa. Confira a rua, o número e o CEP.']];
        }

        // 3) Veio do GPS? Então as coordenadas do navegador precisam bater com o endereço.
        $origem = 'digitado';
        $lat = $ponto['lat'];
        $lng = $ponto['lng'];

        if (($in['origem_localizacao'] ?? '') === 'navegador') {
            $latNav = filter_var($in['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
            $lngNav = filter_var($in['longitude'] ?? null, FILTER_VALIDATE_FLOAT);

            if ($latNav === false || $lngNav === false || abs($latNav) > 90 || abs($lngNav) > 180) {
                return [null, ['localizacao' => 'Não deu para usar a localização do navegador. Digite o endereço.']];
            }
            if (Geo::distanciaKm($latNav, $lngNav, $lat, $lng) > self::DISTANCIA_MAX_KM) {
                return [null, ['localizacao' => 'A localização do navegador não bate com o endereço informado. Confira os dados.']];
            }

            $origem = 'navegador';
            $lat = round($latNav, 7);
            $lng = round($lngNav, 7);
        }

        return [[
            'cep'         => $cep,
            'logradouro'  => $logradouro,
            'numero'      => mb_strtoupper($numero),
            'complemento' => $complemento !== '' ? $complemento : null,
            'bairro'      => $bairro,
            'cidade'      => $porCep['cidade'],
            'uf'          => $porCep['uf'],
            'latitude'    => $lat,
            'longitude'   => $lng,
            'origem'      => $origem,
        ], []];
    }

    /**
     * Confere só o formato dos campos (sem chamar serviços externos).
     *
     * @param array<string, mixed> $in
     * @param array<string, string>|null $campos campos já limpos
     * @return array<string, string> erros por campo
     */
    public function validarFormato(array $in, ?array &$campos = null): array
    {
        $erros = [];

        $cep = Validacao::soDigitos($in['cep'] ?? '');
        if ($erro = Validacao::cep($cep)) {
            $erros['cep'] = $erro;
        }

        $logradouro = trim((string) ($in['logradouro'] ?? ''));
        if (mb_strlen($logradouro) < 3 || mb_strlen($logradouro) > 160) {
            $erros['logradouro'] = 'Digite o nome da rua.';
        }

        $numero = trim((string) ($in['numero'] ?? ''));
        if (!preg_match('/^(\d[\dA-Za-z\/\- ]{0,9}|s\/?n)$/i', $numero)) {
            $erros['numero'] = 'Digite o número (ou S/N).';
        }

        $complemento = trim((string) ($in['complemento'] ?? ''));
        if (mb_strlen($complemento) > 80) {
            $erros['complemento'] = 'Complemento muito grande (máximo 80 letras).';
        }

        $bairro = trim((string) ($in['bairro'] ?? ''));
        if (mb_strlen($bairro) < 2 || mb_strlen($bairro) > 80) {
            $erros['bairro'] = 'Digite o bairro.';
        }

        $cidade = trim((string) ($in['cidade'] ?? ''));
        if (mb_strlen($cidade) < 2 || mb_strlen($cidade) > 80) {
            $erros['cidade'] = 'Digite sua cidade.';
        }

        $uf = strtoupper(trim((string) ($in['uf'] ?? '')));
        if (!in_array($uf, self::UFS, true)) {
            $erros['uf'] = 'Escolha o estado.';
        }

        $campos = compact('cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf');

        return $erros;
    }
}
