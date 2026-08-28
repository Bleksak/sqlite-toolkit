<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The ON of a referential action has been consumed; DELETE,
 * UPDATE or INSERT is expected. The INSERT form is accepted and has
 * no effect.
 */
final class ReferencesOn implements StateInterface
{
    public function __construct(
        /** Where the finished clause goes. */
        public ReferencesHostInterface $host,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The clause read so far. */
        public ForeignKeyContext $key,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            $token->kind !== TokenKind::Delete
            && $token->kind !== TokenKind::Update
            && $token->kind !== TokenKind::Insert
        ) {
            throw StateMachine::unexpected($token);
        }

        return new ReferencesAction(
            $this->host,
            $token->end,
            $this->key,
            $token->kind,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
