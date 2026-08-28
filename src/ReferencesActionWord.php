<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The first word of a two-word referential action has been
 * consumed; NULL, DEFAULT or ACTION is expected.
 */
final class ReferencesActionWord implements StateInterface
{
    public function __construct(
        /** Where the finished clause goes. */
        public ReferencesHostInterface $host,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The clause read so far. */
        public ForeignKeyContext $key,
        /** Which event the action belongs to. */
        public TokenKind $event,
        /** The first word of the action. */
        public Token $first,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $action = ForeignKeyActionWord::paired($this->first, $token);

        if ($action === null) {
            throw StateMachine::unexpected($token);
        }

        return new ReferencesTable(
            $this->host,
            $token->end,
            $this->applied($action),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    /** The clause with $action put on the event it belongs to. */
    private function applied(ForeignKeyAction $action): ForeignKeyContext
    {
        return match ($this->event) {
            TokenKind::Delete => $this->key->withOnDelete($action),
            TokenKind::Update => $this->key->withOnUpdate($action),
            // ON INSERT is accepted and ignored.
            default => $this->key,
        };
    }
}
