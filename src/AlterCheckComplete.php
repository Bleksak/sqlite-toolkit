<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\AddCheckAction;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::On) {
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
