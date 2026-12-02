<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Resposta;
use App\Core\ServicoIndisponivel;
use App\Core\Texto;
use App\Core\Validacao;
use App\Models\Categoria;
use App\Models\Usuario;
use App\Services\ValidadorEndereco;
use PDOException;

final class PerfilController
{
    public function __construct(
        private Usuario $usuarios = new Usuario(),
        private Categoria $categorias = new Categoria(),
        private ValidadorEndereco $endereco = new ValidadorEndereco(),
    ) {
    }

    /** POST api/perfil.php — contratante edita nome/celular/endereço; prestador também ofício e "sobre". */
    public function atualizar(array $entrada): never
    {
        $usuario = Auth::exigirApi();

        if (!Csrf::requisicaoValida()) {
            Resposta::erro('Sessão expirada. Recarregue a página e tente de novo.', 419);
        }

        $erros = [];

        $nome = trim((string) ($entrada['nome'] ?? ''));
        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
            $erros['nome'] = 'Digite seu nome completo.';
        }

        $telefone = Validacao::soDigitos($entrada['telefone'] ?? '');
        if ($erro = Validacao::celular($telefone)) {
            $erros['telefone'] = $erro;
        } elseif ($this->usuarios->telefoneExiste($telefone, $usuario['id'])) {
            $erros['telefone'] = 'Esse celular já tem cadastro.';
        }

        $prestador = null;
        if ($usuario['tipo'] === 'prestador') {
            $categoriaId = filter_var($entrada['categoria_id'] ?? null, FILTER_VALIDATE_INT);
            $sobre = trim((string) ($entrada['sobre'] ?? ''));

            if ($categoriaId === false || !$this->categorias->existe($categoriaId)) {
                $erros['categoria_id'] = 'Escolha o seu ofício.';
            }
            if (mb_strlen($sobre) > 300) {
                $erros['sobre'] = 'O texto pode ter no máximo 300 letras.';
            }

            if (!isset($erros['categoria_id']) && !isset($erros['sobre'])) {
                $prestador = ['categoria_id' => $categoriaId, 'sobre' => $sobre !== '' ? $sobre : null];
            }
        }

        // Endereço: só confere de novo (CEP + mapa) se mudou ou se veio do GPS.
        $enderecoNovo = null;
        try {
            if ($this->enderecoMudou($usuario, $entrada)) {
                [$enderecoNovo, $errosEndereco] = $this->endereco->validar($entrada);
                $erros += $errosEndereco;
            }
        } catch (ServicoIndisponivel $e) {
            error_log($e->getMessage());
            Resposta::erro('Não conseguimos conferir seu endereço agora. Tente de novo em instantes.', 503);
        }

        if ($erros) {
            Resposta::erro('Confira os campos destacados.', 422, $erros);
        }

        $enderecoFinal = $enderecoNovo ?? [
            'cep'         => $usuario['cep'],
            'logradouro'  => $usuario['logradouro'],
            'numero'      => $usuario['numero'],
            'complemento' => $usuario['complemento'],
            'bairro'      => $usuario['bairro'],
            'cidade'      => $usuario['cidade'],
            'uf'          => $usuario['uf'],
            'latitude'    => $usuario['latitude'],
            'longitude'   => $usuario['longitude'],
            'origem'      => $usuario['origem'],
        ];

        try {
            $this->usuarios->atualizarPerfil($usuario['id'], ['nome' => $nome, 'telefone' => $telefone], $enderecoFinal, $prestador);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Resposta::erro('Confira os campos destacados.', 422, ['telefone' => 'Esse celular já tem cadastro.']);
            }
            throw $e;
        }

        Resposta::json(['ok' => true, 'mensagem' => 'Perfil atualizado!', 'nome' => Texto::nomePublico($nome)]);
    }

    /** @param array<string, mixed> $usuario @param array<string, mixed> $in */
    private function enderecoMudou(array $usuario, array $in): bool
    {
        if (($in['origem_localizacao'] ?? '') === 'navegador') {
            return true;
        }

        $igual = static fn (mixed $a, mixed $b): bool => Texto::normalizar((string) $a) === Texto::normalizar((string) $b);

        return Validacao::soDigitos($in['cep'] ?? '') !== (string) $usuario['cep']
            || !$igual($in['logradouro'] ?? '', $usuario['logradouro'])
            || !$igual($in['numero'] ?? '', $usuario['numero'])
            || !$igual($in['complemento'] ?? '', $usuario['complemento'] ?? '')
            || !$igual($in['bairro'] ?? '', $usuario['bairro'])
            || !$igual($in['cidade'] ?? '', $usuario['cidade'])
            || strtoupper(trim((string) ($in['uf'] ?? ''))) !== $usuario['uf'];
    }
}
