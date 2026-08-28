<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A column of a tuple assignment has been consumed; the comma
 * before the next one or the closing parenthesis is expected.
 */
final class UpdateSetTupleColumn implements StateInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where the set item starts. */
        public int $itemStart,
        /** @var list<Name> The columns being assigned. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return new UpdateSetTuple(
                $this->context,
                $token->end,
                $this->itemStart,
                $this->columns,
            );
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new UpdateSetTupleClose(
            $this->context,
            $token->end,
            $this->itemStart,
            $this->columns,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
