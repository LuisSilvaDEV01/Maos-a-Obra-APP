<?php

declare(strict_types=1);

namespace App\Core;

final class Http
{
    /**
     * GET que devolve JSON decodificado.
     * Erro 4xx (exceto 429) vira array vazio ("não achei"); falha de rede, 5xx e 429 viram exceção.
     *
     * @throws ServicoIndisponivel
     */
    public static function getJson(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => (int) Config::get('http.timeout', 8),
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 2,
            CURLOPT_USERAGENT      => (string) Config::get('http.user_agent'),
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Accept-Language: pt-BR'],
        ]);

        $corpo  = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erro   = curl_error($ch);

        if ($corpo === false) {
            throw new ServicoIndisponivel('Falha de rede: ' . $erro);
        }
        if ($status >= 500 || $status === 429) {
            throw new ServicoIndisponivel('Serviço respondeu HTTP ' . $status);
        }
        if ($status >= 400) {
            return [];
        }

        $dados = json_decode($corpo, true);
        if (!is_array($dados)) {
            throw new ServicoIndisponivel('Resposta inválida do serviço.');
        }

        return $dados;
    }
}
