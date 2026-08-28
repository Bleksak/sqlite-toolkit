<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SET, or the comma after a set item, has been consumed; the next
 * item is expected: a column name or a parenthesized column list.
 */
final class UpdateSet implements StateInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return new UpdateSetTuple(
                $this->context,
                $token->end,
                $token->start,
                [],
            );
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new UpdateSetColumn(
            $this->context,
            $token->end,
            $token->start,
            [ExpressionPath::name($token)],
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
