<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionNameDotName implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Name $first,
        public Name $second,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_DOT) {
            return new ExpressionNameDotNameDot(
                $this->stack,
                $this->first,
                $this->second,
                $end,
            );
        }

        return $this->settled()->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled()->build();
    }

    private function settled(): ExpressionOperator
    {
        $this->stack->operands[] = ExpressionPath::path(
            $this->first,
            $this->second,
        );

        return new ExpressionOperator($this->stack, $this->second->end);
    }
}
