<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Resposta;
use App\Models\Cartao;
use PDOException;

/**
 * Cartões para pagamento online. O número completo e o CVV NUNCA chegam aqui: o navegador confere
 * o cartão e manda só bandeira, 4 últimos dígitos, titular e validade. Quando entrar um gateway
 * de pagamento, o token dele é que será guardado.
 */
final class CartaoController
{
    public const BANDEIRAS = ['Visa', 'Mastercard', 'Elo', 'American Express', 'Hipercard'];

    public function __construct(private Cartao $cartoes = new Cartao())
    {
    }

    /** GET api/cartoes.php */
    public function listar(): never
    {
        $usuario = Auth::exigirApi();

        Resposta::json(['ok' => true, 'cartoes' => $this->cartoes->listar($usuario['id']), 'maximo' => Cartao::MAX_POR_USUARIO]);
    }

    /** POST api/cartoes.php  (acao = criar | padrao | remover) */
    public function acao(array $entrada): never
    {
        $usuario = Auth::exigirApi();

        if (!Csrf::requisicaoValida()) {
            Resposta::erro('Sessão expirada. Recarregue a página e tente de novo.', 419);
        }

        match ($entrada['acao'] ?? '') {
            'criar'   => $this->criar($usuario['id'], $entrada),
            'padrao'  => $this->padrao($usuario['id'], $entrada),
            'remover' => $this->remover($usuario['id'], $entrada),
            default   => Resposta::erro('Ação inválida.', 422),
        };
    }

    private function criar(int $usuarioId, array $in): never
    {
        $erros = [];

        $tipo = (string) ($in['tipo'] ?? '');
        if (!in_array($tipo, ['credito', 'debito'], true)) {
            $erros['tipo'] = 'Escolha crédito ou débito.';
        }

        $bandeira = (string) ($in['bandeira'] ?? '');
        if (!in_array($bandeira, self::BANDEIRAS, true)) {
            $erros['numero'] = 'Não reconhecemos a bandeira desse cartão.';
        }

        $ultimos4 = (string) ($in['ultimos4'] ?? '');
        if (!preg_match('/^\d{4}$/', $ultimos4)) {
            $erros['numero'] = 'Número de cartão inválido.';
        }

        $titular = trim((string) preg_replace('/\s+/', ' ', (string) ($in['titular'] ?? '')));
        if (mb_strlen($titular) < 3 || mb_strlen($titular) > 80 || !preg_match('/^[\p{L} \'.-]+$/u', $titular)) {
            $erros['titular'] = 'Digite o nome como está no cartão.';
        }

        $mes = filter_var($in['validade_mes'] ?? null, FILTER_VALIDATE_INT);
        $ano = filter_var($in['validade_ano'] ?? null, FILTER_VALIDATE_INT);
        $anoAtual = (int) date('Y');
        $mesAtual = (int) date('n');
        if ($mes === false || $ano === false || $mes < 1 || $mes > 12 || $ano < $anoAtual || $ano > $anoAtual + 20) {
            $erros['validade'] = 'Validade inválida.';
        } elseif ($ano === $anoAtual && $mes < $mesAtual) {
            $erros['validade'] = 'Esse cartão está vencido.';
        }

        $apelido = trim((string) ($in['apelido'] ?? ''));
        if (mb_strlen($apelido) > 40) {
            $erros['apelido'] = 'O apelido pode ter no máximo 40 letras.';
        }

        if ($this->cartoes->contar($usuarioId) >= Cartao::MAX_POR_USUARIO) {
            Resposta::erro('Você já tem ' . Cartao::MAX_POR_USUARIO . ' cartões. Remova um para adicionar outro.', 422);
        }

        if ($erros) {
            Resposta::erro('Confira os campos destacados.', 422, $erros);
        }

        try {
            $this->cartoes->criar($usuarioId, [
                'tipo'         => $tipo,
                'bandeira'     => $bandeira,
                'ultimos4'     => $ultimos4,
                'titular'      => mb_strtoupper($titular),
                'validade_mes' => $mes,
                'validade_ano' => $ano,
                'apelido'      => $apelido !== '' ? $apelido : null,
                'padrao'       => !empty($in['padrao']),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Resposta::erro('Esse cartão já está salvo.', 422, ['numero' => 'Esse cartão já está salvo.']);
            }
            throw $e;
        }

        Resposta::json(['ok' => true, 'mensagem' => 'Cartão salvo!', 'cartoes' => $this->cartoes->listar($usuarioId)], 201);
    }

    private function padrao(int $usuarioId, array $in): never
    {
        $id = filter_var($in['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || !$this->cartoes->definirPadrao($usuarioId, $id)) {
            Resposta::erro('Cartão não encontrado.', 404);
        }

        Resposta::json(['ok' => true, 'mensagem' => 'Cartão principal atualizado.', 'cartoes' => $this->cartoes->listar($usuarioId)]);
    }

    private function remover(int $usuarioId, array $in): never
    {
        $id = filter_var($in['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || !$this->cartoes->remover($usuarioId, $id)) {
            Resposta::erro('Cartão não encontrado.', 404);
        }

        Resposta::json(['ok' => true, 'mensagem' => 'Cartão removido.', 'cartoes' => $this->cartoes->listar($usuarioId)]);
    }
}
