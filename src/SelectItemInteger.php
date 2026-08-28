<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT and a single integer-literal item have been consumed;
 * the trailing semicolon is optional.
 */
final class SelectItemInteger extends AbstractSelectIntegerItem
{
    #[\Override]
    public function next(Token $token, StateMachine $machine): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Semicolon => new SelectItemIntegerSemicolon(
                $this->node,
                $this->start,
                $this->end,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
