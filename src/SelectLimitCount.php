<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, the select list, an optional FROM clause, LIMIT, and
 * the limit-expression have been consumed; OFFSET, the comma of the
 * "LIMIT a, b" form, the trailing semicolon, or the end of input is
 * expected.
 */
final class SelectLimitCount extends AbstractSelectItem
{
    /**
     * @param list<FromTermContext> $fromTerms
     */
    public function __construct(
        /** Offset of the SELECT keyword. */
        int $start,
        /** Offset just after the limit-expression. */
        int $end,
        /** The ALL/DISTINCT modifier of the select. */
        Distinct $distinct,
        /** The completed from-terms of the FROM clause. */
        array $fromTerms,
        /** The WHERE expression, if one was consumed. */
        ?AbstractExpr $where,
        /** The LIMIT clause so far. */
        LimitContext $limit,
    ) {
        parent::__construct(
            start: $start,
            end: $end,
            distinct: $distinct,
            fromTerms: $fromTerms,
            where: $where,
            limit: $limit,
        );
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        \assert($this->limit !== null);

        return match ($token->kind) {
            TokenKind::Offset => new SelectLimitOffset(
                $this->start,
                $token->end,
                $this->distinct,
                $this->fromTerms,
                $this->where,
                $this->limit,
            ),
            TokenKind::Comma => new SelectLimitComma(
                $this->start,
                $token->end,
                $this->distinct,
                $this->fromTerms,
                $this->where,
                $this->limit,
            ),
            TokenKind::Semicolon => new SelectLimitCountSemicolon(
                $this->start,
                $this->end,
                $this->distinct,
                $this->fromTerms,
                $this->where,
                $this->limit,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
