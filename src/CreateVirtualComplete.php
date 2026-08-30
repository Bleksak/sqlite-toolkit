<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\CreateVirtualTable;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Ast\VirtualTableArgument;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateVirtualComplete extends AbstractStatement
{
    /** @param list<VirtualTableArgument> $args */
    public function __construct(
        public CreateContext $context,
        public int $end,
        public Name $module,
        public array $args = [],
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN && $this->args === []) {
            return new CreateVirtualArgs(
                $this->context,
                $end,
                $this->module,
                [],
                1,
            );
        }

        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new CreateVirtualTable(
            db: $this->context->db,
            name: $this->context->name,
            temp: $this->context->temp,
            ifNotExists: $this->context->ifNotExists,
            module: $this->module,
            args: $this->args,
            start: $this->context->start,
            end: $this->end,
        );
    }
}
