<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\CreateVirtualTable;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\VirtualTableArgument;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_LEFT_PAREN && $this->args === []) {
            return new CreateVirtualArgs(
                $this->context,
                $token->end,
                $this->module,
                [],
                1,
            );
        }

        if ($token->kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($token);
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
