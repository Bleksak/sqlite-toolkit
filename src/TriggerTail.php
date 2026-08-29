<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class TriggerTail
{
    private function __construct() {}

    public static function next(
        TriggerContext $trigger,
        Token $token,
    ): StateInterface {
        return match ($token->kind) {
            Token::KIND_FOR => new TriggerFor($trigger, $token->end),
            Token::KIND_WHEN => new ExpressionOperand(
                new ExpressionStack(
                    new TriggerWhenHost($trigger),
                    $trigger->create->numbering,
                ),
                $token->end,
            ),
            Token::KIND_BEGIN => new TriggerBody($trigger, $token->end),
            default => throw ParseError::unexpected($token),
        };
    }
}
