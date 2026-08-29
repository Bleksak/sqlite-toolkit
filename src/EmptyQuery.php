<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

final class EmptyQuery implements StateInterface
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return (
            StatementStart::of(
                $kind,
                $text,
                $start,
                $end,
            ) ?? BareExpressionHost::begin()->next($kind, $text, $start, $end)
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete(0);
    }
}
