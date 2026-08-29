<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AlterColumnNullAction;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AlterColumnNullComplete extends AbstractStatement implements
    ConflictClauseHostInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $column,
        public bool $notNull,
        public ?ConflictPolicy $policy = null,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::On && $this->notNull) {
            return new ConflictClauseOn($this, $token->end);
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw ParseError::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface {
        return new self(
            $this->context,
            $end,
            $this->column,
            $this->notNull,
            $policy,
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toAlterTable(
            new AlterColumnNullAction(
                column: $this->column,
                notNull: $this->notNull,
                onConflict: $this->policy,
                start: $this->column->start,
                end: $this->end,
            ),
            $this->end,
        );
    }
}
