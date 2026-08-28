<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, the select list, an optional FROM clause, and LIMIT
 * have been consumed; the limit-expression is expected.
 */
final class SelectLimit implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after LIMIT. */
        public int $end,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
        /** @var list<FromTermContext> The completed from-terms. */
        public array $fromTerms,
        /** The WHERE expression, if one was consumed. */
        public ?AbstractExpr $where = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!AbstractSelectItem::isLimitValue($token->kind)) {
            throw StateMachine::unexpected($token);
        }

        return new SelectLimitCount(
            $this->start,
            $token->end,
            $this->distinct,
            $this->fromTerms,
            $this->where,
            new LimitContext($token),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
