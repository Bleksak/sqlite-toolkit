<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT has been consumed; the ALL/DISTINCT modifier or the
 * first select-list item is expected.
 */
final class SelectCoreStart implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after SELECT. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::All => $this->modifier(Distinct::All, $token),
            TokenKind::Distinct => $this->modifier(Distinct::Distinct, $token),
            default => SelectItemHost::begin($this->context, $this->end)->next(
                $token,
                $temporaryAst,
            ),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    private function modifier(Distinct $distinct, Token $token): StateInterface
    {
        $this->context->distinct = $distinct;

        return $distinct === Distinct::All
            ? new SelectAllStart($this->context, $token->end)
            : new SelectDistinctStart($this->context, $token->end);
    }
}
