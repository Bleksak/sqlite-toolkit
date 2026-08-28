<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\DoNothing;
use Bleksak\SqliteParser\Ast\Upsert;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The DO of an upsert has been consumed; NOTHING or UPDATE is
 * expected.
 */
final class InsertUpsertDo implements StateInterface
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
        if ($token->kind === TokenKind::Nothing) {
            $this->context->upserts[] = new Upsert(
                target: $this->upsert->target,
                targetWhere: $this->upsert->targetWhere,
                action: new DoNothing(start: $this->end, end: $token->end),
                start: $this->upsert->start,
                end: $token->end,
            );

            return new InsertUpsertDone(
                $this->context,
                $this->upsert->targeted,
                $token->end,
            );
        }

        if ($token->kind !== TokenKind::Update) {
            throw StateMachine::unexpected($token);
        }

        return new InsertUpsertUpdate(
            $this->context,
            $this->upsert,
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
