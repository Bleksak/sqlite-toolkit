<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\CreateView;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class CreateViewComplete extends AbstractStatement
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        /** @var list<Name> The view column names. */
        public array $columns,
        public Select $select,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new CreateView(
            db: $this->context->db,
            name: $this->context->name,
            temp: $this->context->temp,
            ifNotExists: $this->context->ifNotExists,
            columns: $this->columns,
            select: $this->select,
            start: $this->context->start,
            end: $this->end,
        );
    }
}
