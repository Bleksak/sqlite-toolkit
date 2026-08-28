<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, a database-qualified FROM table,
 * and the table alias have been consumed; a comma for the next
 * from-term or the trailing semicolon is expected.
 */
final class SelectFromTableDbAliased extends AbstractSelectItem
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        int $start,
        /** Offset just after the alias. */
        int $end,
        /** The table-name token of the FROM clause. */
        ?Token $fromTable,
        /** The ALL/DISTINCT modifier of the select. */
        Distinct $distinct,
        /** The database-name token of the FROM clause. */
        ?Token $fromDb,
        /** The alias token of the FROM table. */
        Token $fromAlias,
        /** @var list<FromTermContext> */
        public array $fromTerms,
        /** The comma token joining the in-progress from-term. */
        public ?Token $fromComma,
    ) {
        parent::__construct(
            $start,
            $end,
            $fromTable,
            $distinct,
            $fromDb,
            $fromAlias,
            $fromTerms,
            $fromComma,
        );
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Comma => new SelectFromComma(
                $this->start,
                $token->end,
                $this->distinct,
                $this->completedTerms(),
                $token,
            ),
            TokenKind::Where => new ExpressionOperand(
                new ExpressionStack(),
                new SelectWhereHost(
                    $this->start,
                    $this->distinct,
                    $this->completedTerms(),
                ),
                $token->end,
            ),
            TokenKind::Limit => new SelectLimit(
                $this->start,
                $token->end,
                $this->distinct,
                $this->completedTerms(),
            ),
            TokenKind::Semicolon => new SelectFromTableSemicolon(
                $this->start,
                $this->end,
                null,
                $this->distinct,
                null,
                null,
                $this->completedTerms(),
                null,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
