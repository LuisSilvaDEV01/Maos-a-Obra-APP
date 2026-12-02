<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

/** Cartões salvos. Só guardamos bandeira, 4 últimos dígitos, titular e validade — nunca o número completo nem o CVV. */
final class Cartao
{
    public const MAX_POR_USUARIO = 5;

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /** @return array<int, array<string, mixed>> */
    public function listar(int $usuarioId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, tipo, bandeira, ultimos4, titular, validade_mes, validade_ano, apelido, padrao
               FROM cartoes WHERE usuario_id = :id ORDER BY padrao DESC, id DESC'
        );
        $stmt->execute(['id' => $usuarioId]);

        return array_map(static function (array $l): array {
            return [
                'id'           => (int) $l['id'],
                'tipo'         => $l['tipo'],
                'bandeira'     => $l['bandeira'],
                'ultimos4'     => $l['ultimos4'],
                'titular'      => $l['titular'],
                'validade_mes' => (int) $l['validade_mes'],
                'validade_ano' => (int) $l['validade_ano'],
                'apelido'      => $l['apelido'],
                'padrao'       => (bool) $l['padrao'],
            ];
        }, $stmt->fetchAll());
    }

    public function contar(int $usuarioId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM cartoes WHERE usuario_id = :id');
        $stmt->execute(['id' => $usuarioId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{tipo: string, bandeira: string, ultimos4: string, titular: string,
     *              validade_mes: int, validade_ano: int, apelido: ?string, padrao: bool} $c
     * @throws \PDOException 23000 se o cartão já estiver cadastrado
     */
    public function criar(int $usuarioId, array $c): int
    {
        $this->pdo->beginTransaction();

        try {
            // O primeiro cartão sempre vira o padrão.
            $padrao = $c['padrao'] || $this->contar($usuarioId) === 0;

            if ($padrao) {
                $this->pdo->prepare('UPDATE cartoes SET padrao = 0 WHERE usuario_id = :id')
                    ->execute(['id' => $usuarioId]);
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO cartoes (usuario_id, tipo, bandeira, ultimos4, titular, validade_mes, validade_ano, apelido, padrao)
                 VALUES (:usuario_id, :tipo, :bandeira, :ultimos4, :titular, :validade_mes, :validade_ano, :apelido, :padrao)'
            );
            $stmt->execute([
                'usuario_id'   => $usuarioId,
                'tipo'         => $c['tipo'],
                'bandeira'     => $c['bandeira'],
                'ultimos4'     => $c['ultimos4'],
                'titular'      => $c['titular'],
                'validade_mes' => $c['validade_mes'],
                'validade_ano' => $c['validade_ano'],
                'apelido'      => $c['apelido'],
                'padrao'       => $padrao ? 1 : 0,
            ]);
            $id = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function definirPadrao(int $usuarioId, int $cartaoId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare('SELECT 1 FROM cartoes WHERE id = :id AND usuario_id = :usuario');
            $stmt->execute(['id' => $cartaoId, 'usuario' => $usuarioId]);
            if (!$stmt->fetchColumn()) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->prepare('UPDATE cartoes SET padrao = 0 WHERE usuario_id = :id')->execute(['id' => $usuarioId]);
            $this->pdo->prepare('UPDATE cartoes SET padrao = 1 WHERE id = :id')->execute(['id' => $cartaoId]);
            $this->pdo->commit();

            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Remove o cartão (só se for do usuário). Se era o padrão, o mais recente restante assume. */
    public function remover(int $usuarioId, int $cartaoId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare('SELECT padrao FROM cartoes WHERE id = :id AND usuario_id = :usuario');
            $stmt->execute(['id' => $cartaoId, 'usuario' => $usuarioId]);
            $linha = $stmt->fetch();
            if (!$linha) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->prepare('DELETE FROM cartoes WHERE id = :id AND usuario_id = :usuario')
                ->execute(['id' => $cartaoId, 'usuario' => $usuarioId]);

            if ((int) $linha['padrao'] === 1) {
                $this->pdo->prepare(
                    'UPDATE cartoes SET padrao = 1 WHERE usuario_id = :usuario ORDER BY id DESC LIMIT 1'
                )->execute(['usuario' => $usuarioId]);
            }

            $this->pdo->commit();

            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
