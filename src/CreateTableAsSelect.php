<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AsSelectBody;
use Bleksak\SqliteToolkit\Ast\CreateTable;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateTableAsSelect extends AbstractStatement
{
    public function __construct(
        public CreateContext $context,
        public int $end,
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
        return new CreateTable(
            name: $this->context->name,
            db: $this->context->db,
            temp: $this->context->temp,
            ifNotExists: $this->context->ifNotExists,
            body: new AsSelectBody(
                select: $this->select,
                start: $this->select->start,
                end: $this->select->end,
            ),
            start: $this->context->start,
            end: $this->end,
        );
    }
}
