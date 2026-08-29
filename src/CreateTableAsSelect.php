<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AsSelectBody;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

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
