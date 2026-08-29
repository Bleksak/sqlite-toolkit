<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class PragmaParenSign implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public Name $name,
        public ?Name $db,
        public UnaryOperator $sign,
        public int $signStart,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!ExpressionTerm::isTerm($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new PragmaParenValue(
            $this->start,
            $token->end,
            $this->name,
            $this->db,
            new UnaryExpr(
                op: $this->sign,
                operand: ExpressionTerm::of($token, new ParameterNumbering()),
                start: $this->signStart,
                end: $token->end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
