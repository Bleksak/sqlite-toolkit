<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The AS of a definition has been consumed; a materialization
 * hint or the opening parenthesis of its select is expected.
 */
final class CteAs implements StateInterface
{
    public function __construct(
        /** The WITH clause read so far. */
        public CteContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Materialized) {
            return new CteMaterializedHint(
                $this->context->withMaterialized(CteMaterialized::Yes),
                $token->end,
            );
        }

        if ($token->kind === TokenKind::Not) {
            return new CteNotMaterialized($this->context, $token->end);
        }

        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return NestedSelect::begin(
            new CteBodyHost($this->context, $token->start),
            $this->context->numbering,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
