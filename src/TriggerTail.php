<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class TriggerTail
{
    private function __construct() {}

    public static function next(
        TriggerContext $trigger,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_FOR => new TriggerFor($trigger, $end),
            Token::KIND_WHEN => ExpressionState::operand(
                new ExpressionStack(
                    new TriggerWhenHost($trigger),
                    $trigger->create->numbering,
                ),
                $end,
            ),
            Token::KIND_BEGIN => new TriggerBody($trigger, $end),
            default => throw ParseError::unexpected($text, $start),
        };
    }
}
