<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\AddCheckAction;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AlterCheckComplete extends AbstractStatement implements
    ConflictClauseHostInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public int $actionStart,
        public ?Name $name,
        public AbstractExpr $expr,
        public ?ConflictPolicy $policy = null,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_ON) {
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
            $this->actionStart,
            $this->name,
            $this->expr,
            $policy,
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toAlterTable(
            new AddCheckAction(
                name: $this->name,
                expr: $this->expr,
                onConflict: $this->policy,
                start: $this->actionStart,
                end: $this->end,
            ),
            $this->end,
        );
    }
}
