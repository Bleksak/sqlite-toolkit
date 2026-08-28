<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, the select list, an optional FROM clause, and a
 * complete WHERE expression have been consumed; LIMIT, the trailing
 * semicolon, or the end of input is expected.
 */
final class SelectWhereComplete extends AbstractSelectItem
{
    /**
     * @param list<FromTermContext> $fromTerms
     */
    public function __construct(
        /** Offset of the SELECT keyword. */
        int $start,
        /** Offset just after the WHERE expression. */
        int $end,
        /** The ALL/DISTINCT modifier of the select. */
        Distinct $distinct,
        /** The completed from-terms of the FROM clause. */
        array $fromTerms,
        /** The WHERE expression. */
        AbstractExpr $where,
    ) {
        parent::__construct(
            start: $start,
            end: $end,
            distinct: $distinct,
            fromTerms: $fromTerms,
            where: $where,
        );
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        \assert($this->where !== null);

        return match ($token->kind) {
            TokenKind::Limit => new SelectLimit(
                $this->start,
                $token->end,
                $this->distinct,
                $this->fromTerms,
                $this->where,
            ),
            TokenKind::Semicolon => new SelectWhereSemicolon(
                $this->start,
                $this->end,
                $this->distinct,
                $this->fromTerms,
                $this->where,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
