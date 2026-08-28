<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, the select list, an optional FROM clause, and a
 * complete LIMIT clause with an offset have been consumed; the
 * trailing semicolon or the end of input is expected.
 */
final class SelectLimitAndOffset extends AbstractSelectItem
{
    /**
     * @param list<FromTermContext> $fromTerms
     */
    public function __construct(
        /** Offset of the SELECT keyword. */
        int $start,
        /** Offset just after the offset-expression. */
        int $end,
        /** The ALL/DISTINCT modifier of the select. */
        Distinct $distinct,
        /** The completed from-terms of the FROM clause. */
        array $fromTerms,
        /** The WHERE expression, if one was consumed. */
        ?AbstractExpr $where,
        /** The LIMIT clause. */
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

        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return new SelectLimitAndOffsetSemicolon(
            $this->start,
            $this->end,
            $this->distinct,
            $this->fromTerms,
            $this->where,
            $this->limit,
        );
    }
}
