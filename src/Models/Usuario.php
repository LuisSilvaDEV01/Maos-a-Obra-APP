<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

final class Usuario
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function emailExiste(string $email): bool
    {
        return $this->existe('email', $email);
    }

    /** @param int|null $exceto id do próprio usuário (ao editar o perfil) */
    public function telefoneExiste(string $telefone, ?int $exceto = null): bool
    {
        return $this->existe('telefone', $telefone, $exceto);
    }

    /**
     * Usuário completo (conta + endereço + dados de prestador), ou null.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.nome, u.email, u.telefone, u.tipo, u.criado_em,
                    e.cep, e.logradouro, e.numero, e.complemento, e.bairro, e.cidade, e.uf,
                    e.latitude, e.longitude, e.origem,
                    p.categoria_id, p.sobre, c.nome AS categoria
               FROM usuarios u
               LEFT JOIN enderecos e   ON e.usuario_id = u.id
               LEFT JOIN prestadores p ON p.usuario_id = u.id
               LEFT JOIN categorias c  ON c.id = p.categoria_id
              WHERE u.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $linha = $stmt->fetch();

        return $linha ?: null;
    }

    /** @return array{id: int, senha_hash: string}|null */
    public function buscarParaLogin(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, senha_hash FROM usuarios WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $linha = $stmt->fetch();

        return $linha ? ['id' => (int) $linha['id'], 'senha_hash' => $linha['senha_hash']] : null;
    }

    public function atualizarSenhaHash(int $id, string $hash): void
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET senha_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $hash, 'id' => $id]);
    }

    /** Status do documento enviado pelo prestador (pendente/aprovado/rejeitado), ou null se não enviou. */
    public function statusDocumento(int $id): ?string
    {
        $stmt = $this->pdo->prepare('SELECT status FROM documentos WHERE usuario_id = :id ORDER BY id DESC LIMIT 1');
        $stmt->execute(['id' => $id]);
        $status = $stmt->fetchColumn();

        return $status === false ? null : (string) $status;
    }

    /**
     * Cria usuário + endereço (+ perfil de prestador e documento, se for o caso) numa transação:
     * ou grava tudo, ou não grava nada.
     *
     * @param array{nome: string, email: string, senha: string, telefone: string, tipo: string} $dados
     * @param array{cep: string, logradouro: string, numero: string, complemento: ?string, bairro: string,
     *              cidade: string, uf: string, latitude: float, longitude: float, origem: string} $endereco
     * @param array{arquivo: string, nome_original: string, tamanho: int}|null $documento
     * @return int id do usuário criado
     */
    public function criar(array $dados, array $endereco, ?int $categoriaId = null, ?array $documento = null): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha_hash, telefone, tipo)
                 VALUES (:nome, :email, :senha_hash, :telefone, :tipo)'
            );
            $stmt->execute([
                'nome'       => $dados['nome'],
                'email'      => $dados['email'],
                'senha_hash' => password_hash($dados['senha'], PASSWORD_DEFAULT),
                'telefone'   => $dados['telefone'],
                'tipo'       => $dados['tipo'],
            ]);
            $id = (int) $this->pdo->lastInsertId();

            $this->inserirEndereco($id, $endereco);

            if ($dados['tipo'] === 'prestador') {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO prestadores (usuario_id, categoria_id) VALUES (:usuario_id, :categoria_id)'
                );
                $stmt->execute(['usuario_id' => $id, 'categoria_id' => $categoriaId]);

                if ($documento !== null) {
                    $this->inserirDocumento($id, $documento);
                }
            }

            $this->pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Atualiza o perfil numa transação.
     *
     * @param array{nome: string, telefone: string} $dados
     * @param array<string, mixed> $endereco endereço completo já validado (com latitude/longitude/origem)
     * @param array{categoria_id: int, sobre: ?string}|null $prestador só para quem é prestador
     */
    public function atualizarPerfil(int $id, array $dados, array $endereco, ?array $prestador = null): void
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare('UPDATE usuarios SET nome = :nome, telefone = :telefone WHERE id = :id');
            $stmt->execute(['nome' => $dados['nome'], 'telefone' => $dados['telefone'], 'id' => $id]);

            $stmt = $this->pdo->prepare(
                'UPDATE enderecos
                    SET cep = :cep, logradouro = :logradouro, numero = :numero, complemento = :complemento,
                        bairro = :bairro, cidade = :cidade, uf = :uf,
                        latitude = :latitude, longitude = :longitude, origem = :origem
                  WHERE usuario_id = :usuario_id'
            );
            $stmt->execute([
                'cep'         => $endereco['cep'],
                'logradouro'  => $endereco['logradouro'],
                'numero'      => $endereco['numero'],
                'complemento' => $endereco['complemento'],
                'bairro'      => $endereco['bairro'],
                'cidade'      => $endereco['cidade'],
                'uf'          => $endereco['uf'],
                'latitude'    => $endereco['latitude'],
                'longitude'   => $endereco['longitude'],
                'origem'      => $endereco['origem'],
                'usuario_id'  => $id,
            ]);

            if ($prestador !== null) {
                $stmt = $this->pdo->prepare(
                    'UPDATE prestadores SET categoria_id = :categoria_id, sobre = :sobre WHERE usuario_id = :id'
                );
                $stmt->execute([
                    'categoria_id' => $prestador['categoria_id'],
                    'sobre'        => $prestador['sobre'],
                    'id'           => $id,
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function inserirEndereco(int $usuarioId, array $e): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO enderecos (usuario_id, cep, logradouro, numero, complemento, bairro, cidade, uf, latitude, longitude, origem)
             VALUES (:usuario_id, :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :uf, :latitude, :longitude, :origem)'
        );
        $stmt->execute([
            'usuario_id'  => $usuarioId,
            'cep'         => $e['cep'],
            'logradouro'  => $e['logradouro'],
            'numero'      => $e['numero'],
            'complemento' => $e['complemento'],
            'bairro'      => $e['bairro'],
            'cidade'      => $e['cidade'],
            'uf'          => $e['uf'],
            'latitude'    => $e['latitude'],
            'longitude'   => $e['longitude'],
            'origem'      => $e['origem'],
        ]);
    }

    private function inserirDocumento(int $usuarioId, array $d): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO documentos (usuario_id, nome_original, arquivo, tamanho)
             VALUES (:usuario_id, :nome_original, :arquivo, :tamanho)'
        );
        $stmt->execute([
            'usuario_id'    => $usuarioId,
            'nome_original' => $d['nome_original'],
            'arquivo'       => $d['arquivo'],
            'tamanho'       => $d['tamanho'],
        ]);
    }

    private function existe(string $coluna, string $valor, ?int $exceto = null): bool
    {
        // $coluna vem só de chamadas internas fixas (email/telefone), nunca do usuário.
        $sql = "SELECT 1 FROM usuarios WHERE {$coluna} = :valor";
        $params = ['valor' => $valor];

        if ($exceto !== null) {
            $sql .= ' AND id <> :exceto';
            $params['exceto'] = $exceto;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetchColumn();
    }
}
