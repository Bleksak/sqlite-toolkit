<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\DefaultConstraint;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ColumnDefaultSign implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public int $constraintStart,
        public UnaryOperator $sign,
        public int $signStart,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!ExpressionTerm::isTerm($token->kind)) {
            throw ParseError::unexpected($token);
        }

        $this->column->add(new DefaultConstraint(
            value: new UnaryExpr(
                op: $this->sign,
                operand: ExpressionTerm::of($token, $this->column->numbering),
                start: $this->signStart,
                end: $token->end,
            ),
            start: $this->constraintStart,
            end: $token->end,
        ));

        return new ColumnConstraints($this->host, $this->column, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
