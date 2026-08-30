<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\CreateView;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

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
