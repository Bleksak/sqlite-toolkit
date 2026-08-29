<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TableKeyColumnsClose implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public bool $primary,
        /** @var list<SortItem> The constrained columns. */
        public array $columns,
        public bool $autoincrement = false,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Autoincrement && $this->primary) {
            return new self(
                $this->body,
                $token->end,
                $this->constraintStart,
                true,
                $this->columns,
                true,
            );
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
        }

        return new TableKeyComplete(
            $this->body,
            $token->end,
            $this->constraintStart,
            $this->primary,
            $this->columns,
            $this->autoincrement,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
