<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The sign of a parenthesized PRAGMA value has been consumed; the
 * number is expected.
 */
final class PragmaParenSign implements StateInterface
{
    public function __construct(
        /** Offset of the PRAGMA keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The pragma name. */
        public Name $name,
        /** The database name, if the pragma is qualified. */
        public ?Name $db,
        /** The sign before the number. */
        public UnaryOperator $sign,
        /** Offset of the sign. */
        public int $signStart,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!ExpressionTerm::isTerm($token->kind)) {
            throw StateMachine::unexpected($token);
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
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
