<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * What may follow the table a trigger watches: FOR EACH ROW, WHEN,
 * and then the BEGIN that opens its body.
 *
 * @internal
 */
final class TriggerTail
{
    private function __construct() {}

    public static function next(
        TriggerContext $trigger,
        Token $token,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::For => new TriggerFor($trigger, $token->end),
            TokenKind::When => new ExpressionOperand(
                new ExpressionStack($trigger->create->numbering),
                new TriggerWhenHost($trigger),
                $token->end,
            ),
            TokenKind::Begin => new TriggerBody($trigger, $token->end),
            default => throw StateMachine::unexpected($token),
        };
    }
}
