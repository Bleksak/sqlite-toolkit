<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AlterColumnNullAction;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_ON && $this->notNull) {
            return new ConflictClauseOn($this, $end);
        }

        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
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
