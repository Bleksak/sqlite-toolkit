<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, the select list, an optional FROM clause, LIMIT, the
 * limit-expression, and the comma of the "LIMIT a, b" form have been
 * consumed; the offset-expression is expected.
 */
final class SelectLimitComma implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the comma. */
        public int $end,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
        /** @var list<FromTermContext> The completed from-terms. */
        public array $fromTerms,
        /** The WHERE expression, if one was consumed. */
        public ?AbstractExpr $where,
        /** The LIMIT clause so far. */
        public LimitContext $limit,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!AbstractSelectItem::isLimitValue($token->kind)) {
            throw StateMachine::unexpected($token);
        }

        return new SelectLimitAndOffset(
            $this->start,
            $token->end,
            $this->distinct,
            $this->fromTerms,
            $this->where,
            new LimitContext($this->limit->count, $token),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
