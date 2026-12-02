<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Resposta;
use App\Core\ServicoIndisponivel;
use App\Core\Validacao;
use App\Models\Categoria;
use App\Models\Usuario;
use App\Services\ArmazenamentoDocumento;
use App\Services\ValidadorEndereco;
use PDOException;
use Throwable;

final class CadastroController
{
    public function __construct(
        private Usuario $usuarios = new Usuario(),
        private Categoria $categorias = new Categoria(),
        private ValidadorEndereco $endereco = new ValidadorEndereco(),
        private ArmazenamentoDocumento $documentos = new ArmazenamentoDocumento(),
    ) {
    }

    /** GET api/categorias.php */
    public function categorias(): never
    {
        Resposta::json(['ok' => true, 'categorias' => $this->categorias->listar()]);
    }

    /**
     * POST api/cadastro.php (multipart/form-data). Se der certo, já deixa a pessoa logada.
     *
     * @param array<string, mixed> $entrada $_POST
     * @param array<string, mixed> $arquivos $_FILES
     */
    public function salvar(array $entrada, array $arquivos): never
    {
        if (!Csrf::valido($entrada['csrf_token'] ?? null)) {
            Resposta::erro('Sessão expirada. Recarregue a página e tente de novo.', 419);
        }

        try {
            [$dados, $categoriaId, $erros] = $this->validarConta($entrada);

            if ($dados['tipo'] === 'prestador' && ($erroDoc = $this->documentos->validar($arquivos['documento'] ?? null))) {
                $erros['documento'] = $erroDoc;
            }

            [$endereco, $errosEndereco] = $this->endereco->validar($entrada);
            $erros += $errosEndereco;
        } catch (ServicoIndisponivel $e) {
            error_log($e->getMessage());
            Resposta::erro('Não conseguimos conferir seus dados agora. Tente de novo em instantes.', 503);
        }

        if ($erros) {
            Resposta::erro('Confira os campos destacados.', 422, $erros);
        }

        $documento = null;

        try {
            if ($dados['tipo'] === 'prestador') {
                $documento = $this->documentos->salvar($arquivos['documento']);
            }

            $usuarioId = $this->usuarios->criar($dados, $endereco, $categoriaId, $documento);
        } catch (Throwable $e) {
            if ($documento !== null) {
                $this->documentos->remover($documento['arquivo']);
            }

            // 23000 = UNIQUE violado (alguém cadastrou o mesmo e-mail/celular no meio do caminho)
            if ($e instanceof PDOException && $e->getCode() === '23000') {
                $campo = str_contains((string) ($e->errorInfo[2] ?? ''), 'telefone') ? 'telefone' : 'email';
                Resposta::erro('Confira os campos destacados.', 422, [
                    $campo => $campo === 'telefone' ? 'Esse celular já tem cadastro.' : 'Esse e-mail já tem cadastro.',
                ]);
            }

            throw $e;
        }

        Auth::entrar($usuarioId);

        Resposta::json([
            'ok'       => true,
            'mensagem' => $dados['tipo'] === 'prestador'
                ? 'Cadastro feito! Recebemos seu documento e seu endereço.'
                : 'Cadastro feito! Já já você encontra o profissional certo.',
            'redirect' => 'home.php',
        ], 201);
    }

    /**
     * @param array<string, mixed> $in
     * @return array{0: array<string, string>, 1: ?int, 2: array<string, string>}
     * @throws ServicoIndisponivel
     */
    private function validarConta(array $in): array
    {
        $erros = [];

        $tipo = (string) ($in['tipo'] ?? '');
        if (!in_array($tipo, ['cliente', 'prestador'], true)) {
            $erros['tipo'] = 'Escolha se você quer contratar ou prestar serviço.';
        }

        $nome = trim((string) ($in['nome'] ?? ''));
        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
            $erros['nome'] = 'Digite seu nome completo.';
        }

        $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
        if ($erro = Validacao::email($email)) {
            $erros['email'] = $erro;
        } elseif ($this->usuarios->emailExiste($email)) {
            $erros['email'] = 'Esse e-mail já tem cadastro.';
        }

        $telefone = Validacao::soDigitos($in['telefone'] ?? '');
        if ($erro = Validacao::celular($telefone)) {
            $erros['telefone'] = $erro;
        } elseif ($this->usuarios->telefoneExiste($telefone)) {
            $erros['telefone'] = 'Esse celular já tem cadastro.';
        }

        $senha = (string) ($in['senha'] ?? '');
        if ($erro = Validacao::senha($senha)) {
            $erros['senha'] = $erro;
        }
        if (!hash_equals($senha, (string) ($in['senha_confirmacao'] ?? ''))) {
            $erros['senha_confirmacao'] = 'As senhas não são iguais.';
        }

        $categoriaId = null;
        if ($tipo === 'prestador') {
            $id = filter_var($in['categoria_id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || !$this->categorias->existe($id)) {
                $erros['categoria_id'] = 'Escolha o seu ofício.';
            } else {
                $categoriaId = $id;
            }
        }

        $dados = compact('nome', 'email', 'senha', 'telefone', 'tipo');

        return [$dados, $categoriaId, $erros];
    }
}
