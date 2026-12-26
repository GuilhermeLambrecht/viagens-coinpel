<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * O que o log de atividade registra.
 */
enum ActivityAction: string
{
    use HasOptions;

    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Blocked = 'blocked';
    case Unblocked = 'unblocked';
    case Received = 'received';
    case ReceiptUndone = 'receipt_undone';
    case Refunded = 'refunded';
    case RefundUndone = 'refund_undone';
    case LoggedIn = 'logged_in';
    case LoggedOut = 'logged_out';
    case LoginFailed = 'login_failed';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Cadastro',
            self::Updated => 'Edição',
            self::Deleted => 'Exclusão',
            self::Blocked => 'Bloqueio',
            self::Unblocked => 'Desbloqueio',
            self::Received => 'Recebimento',
            self::ReceiptUndone => 'Recebimento desfeito',
            self::Refunded => 'Reembolso',
            self::RefundUndone => 'Reembolso desfeito',
            self::LoggedIn => 'Entrada no sistema',
            self::LoggedOut => 'Saída do sistema',
            self::LoginFailed => 'Tentativa recusada',
        };
    }

    /**
     * O que a pessoa fez. Nas mudanças, é o começo da frase, como em "Editou o motorista Carlos".
     */
    public function phrase(): string
    {
        return match ($this) {
            self::Created => 'Cadastrou',
            self::Updated => 'Editou',
            self::Deleted => 'Deletou',
            self::Blocked => 'Bloqueou',
            self::Unblocked => 'Desbloqueou',
            self::Received => 'Recebeu',
            self::ReceiptUndone => 'Marcou como não recebido',
            self::Refunded => 'Fez',
            self::RefundUndone => 'Desfez',
            self::LoggedIn => 'Entrou no sistema',
            self::LoggedOut => 'Saiu do sistema',
            self::LoginFailed => 'Tentou entrar no sistema',
        };
    }
}
