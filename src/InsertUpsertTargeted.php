<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The conflict target of an upsert is closed; its WHERE or DO is
 * expected.
 */
final class InsertUpsertTargeted implements StateInterface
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
        if ($token->kind === TokenKind::Where) {
            return UpsertTargetWhereHost::begin(
                $this->context,
                $this->upsert,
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
