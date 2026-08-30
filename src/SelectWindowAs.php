<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SelectWindowAs implements StateInterface
{
    public function __construct(
        public SelectContext $context,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new WindowSpecStart(
            new SelectWindowHost($this->context, $this->name),
            new WindowSpecContext($start, $this->context->numbering),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
