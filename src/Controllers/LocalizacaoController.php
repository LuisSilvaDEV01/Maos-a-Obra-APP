<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Resposta;
use App\Core\ServicoIndisponivel;
use App\Core\Validacao;
use App\Services\Nominatim;
use App\Services\ViaCep;

/** Endpoints auxiliares do formulário: preencher endereço por CEP e pela localização do navegador. */
final class LocalizacaoController
{
    public function __construct(
        private ViaCep $viaCep = new ViaCep(),
        private Nominatim $nominatim = new Nominatim(),
    ) {
    }

    /** GET api/cep.php?cep=01310100 */
    public function cep(string $cep): never
    {
        $cep = Validacao::soDigitos($cep);

        if ($erro = Validacao::cep($cep)) {
            Resposta::erro($erro, 422);
        }

        try {
            $endereco = $this->viaCep->buscar($cep);
        } catch (ServicoIndisponivel $e) {
            error_log($e->getMessage());
            Resposta::erro('Não deu para consultar o CEP agora. Digite o endereço.', 503);
        }

        if ($endereco === null) {
            Resposta::erro('Esse CEP não existe.', 404);
        }

        Resposta::json(['ok' => true, 'endereco' => $endereco]);
    }

    /** GET api/reverso.php?lat=-23.56&lng=-46.65 — coordenadas do navegador -> endereço */
    public function reverso(string $lat, string $lng): never
    {
        $lat = filter_var($lat, FILTER_VALIDATE_FLOAT);
        $lng = filter_var($lng, FILTER_VALIDATE_FLOAT);

        if ($lat === false || $lng === false || abs($lat) > 90 || abs($lng) > 180) {
            Resposta::erro('Localização inválida.', 422);
        }

        try {
            $endereco = $this->nominatim->reverso($lat, $lng);

            if ($endereco !== null && $endereco['pais'] === 'br' && $endereco['cep'] === '' && $endereco['logradouro'] !== '') {
                // O mapa nem sempre traz o CEP: tenta descobrir pelo nome da rua.
                $porRua = $this->viaCep->buscarPorEndereco($endereco['uf'], $endereco['cidade'], $endereco['logradouro']);
                if ($porRua !== null) {
                    $endereco['cep'] = $porRua['cep'];
                    $endereco['bairro'] = $endereco['bairro'] ?: $porRua['bairro'];
                }
            }
        } catch (ServicoIndisponivel $e) {
            error_log($e->getMessage());
            Resposta::erro('Não deu para buscar seu endereço agora. Digite ele abaixo.', 503);
        }

        if ($endereco === null) {
            Resposta::erro('Não achamos um endereço para o seu ponto. Digite ele abaixo.', 404);
        }
        if ($endereco['pais'] !== 'br') {
            Resposta::erro('Por enquanto só atendemos endereços no Brasil.', 422);
        }

        unset($endereco['pais']);
        Resposta::json(['ok' => true, 'endereco' => $endereco]);
    }
}
