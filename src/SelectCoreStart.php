<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\Distinct;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SelectCoreStart implements StateInterface
{
    public function __construct(
        public SelectContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_ALL => $this->modifier(
                Distinct::All,
                $kind,
                $text,
                $start,
                $end,
            ),
            Token::KIND_DISTINCT => $this->modifier(
                Distinct::Distinct,
                $kind,
                $text,
                $start,
                $end,
            ),
            default => SelectItemHost::begin($this->context, $this->end)->next(
                $kind,
                $text,
                $start,
                $end,
            ),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function modifier(
        Distinct $distinct,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $this->context->distinct = $distinct;

        return $distinct === Distinct::All
            ? new SelectAllStart($this->context, $end)
            : new SelectDistinctStart($this->context, $end);
    }
}
