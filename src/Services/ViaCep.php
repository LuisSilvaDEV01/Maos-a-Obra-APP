<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Http;

/** Consulta de CEP no ViaCEP (https://viacep.com.br). Não precisa de chave. */
final class ViaCep
{
    private const BASE = 'https://viacep.com.br/ws/';

    /**
     * @param string $cep 8 dígitos
     * @return array{cep: string, logradouro: string, bairro: string, cidade: string, uf: string}|null null = CEP não existe
     * @throws \App\Core\ServicoIndisponivel
     */
    public function buscar(string $cep): ?array
    {
        $dados = Http::getJson(self::BASE . $cep . '/json/');

        if ($dados === [] || isset($dados['erro'])) {
            return null;
        }

        return $this->normalizar($dados);
    }

    /**
     * Descobre o CEP a partir do endereço (usado quando o navegador informa só a rua).
     *
     * @return array{cep: string, logradouro: string, bairro: string, cidade: string, uf: string}|null
     * @throws \App\Core\ServicoIndisponivel
     */
    public function buscarPorEndereco(string $uf, string $cidade, string $logradouro): ?array
    {
        if (mb_strlen($logradouro) < 3 || mb_strlen($cidade) < 3) {
            return null;
        }

        $dados = Http::getJson(sprintf(
            '%s%s/%s/%s/json/',
            self::BASE,
            rawurlencode($uf),
            rawurlencode($cidade),
            rawurlencode($logradouro)
        ));

        return isset($dados[0]['cep']) ? $this->normalizar($dados[0]) : null;
    }

    /** @return array{cep: string, logradouro: string, bairro: string, cidade: string, uf: string} */
    private function normalizar(array $dados): array
    {
        return [
            'cep'        => (string) preg_replace('/\D/', '', (string) ($dados['cep'] ?? '')),
            'logradouro' => (string) ($dados['logradouro'] ?? ''),
            'bairro'     => (string) ($dados['bairro'] ?? ''),
            'cidade'     => (string) ($dados['localidade'] ?? ''),
            'uf'         => (string) ($dados['uf'] ?? ''),
        ];
    }
}
