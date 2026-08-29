<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ColumnGeneratedAs implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public int $constraintStart,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack(
                new ColumnGeneratedHost(
                    $this->host,
                    $this->column,
                    $this->constraintStart,
                ),
                $this->column->numbering,
            ),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
