<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api ON CONFLICT has been consumed; the conflict target or DO is
 * expected.
 */
final class InsertOnConflict implements StateInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** The upsert clause read so far. */
        public UpsertContext $upsert,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return SortItemHost::begin(
                new UpsertTargetHost($this->context, $this->upsert),
                [],
                $this->context->numbering,
                $token->end,
            );
        }

        if ($token->kind !== TokenKind::Do) {
            throw StateMachine::unexpected($token);
        }

        return new InsertUpsertDo($this->context, $this->upsert, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
