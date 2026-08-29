<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionNameDot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Name $first,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_STAR) {
            return $this->qualifiedStar($kind, $text, $start, $end);
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new ExpressionNameDotName(
            $this->stack,
            $this->first,
            ExpressionPath::name($kind, $text, $start, $end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function qualifiedStar(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (
            !$this->stack->host instanceof StarHostInterface
            || !$this->stack->atStart()
        ) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->stack->host->qualifiedStar($this->first, $end);
    }
}
