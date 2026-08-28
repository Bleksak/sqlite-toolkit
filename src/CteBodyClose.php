<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The select of a definition has been consumed; its closing
 * parenthesis is expected.
 */
final class CteBodyClose implements StateInterface
{
    public function __construct(
        /** The WITH clause read so far. */
        public CteContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset of the opening parenthesis. */
        public int $parenStart,
        /** The definition select. */
        public Select $select,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        $name = Invariant::present(
            $this->context->name,
            'the common table expression name',
        );

        return new CteDefined(
            $this->context->withDefinition(new Cte(
                name: $name,
                columns: $this->context->columns,
                materialized: $this->context->materialized,
                select: $this->select,
                start: $name->start,
                end: $token->end,
            )),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
