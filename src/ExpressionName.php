<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionName implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return new ExpressionCallOpen(
                $this->stack,
                $this->stack->openCallFrame(
                    $start,
                    new CallContext($this->name),
                ),
                $end,
            );
        }

        if ($kind === Token::KIND_DOT) {
            return new ExpressionNameDot($this->stack, $this->name, $end);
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
        $this->stack->operands[] = $this->name;

        return new ExpressionOperator($this->stack, $this->name->end);
    }
}
