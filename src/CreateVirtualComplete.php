<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\CreateVirtualTable;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The module of a CREATE VIRTUAL TABLE has been consumed; its
 * argument list, the trailing semicolon, or the end of input is
 * expected.
 */
final class CreateVirtualComplete extends AbstractStatement
{
    /** @param list<Token> $args */
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The module name. */
        public Name $module,
        /** The module arguments, as written. */
        public array $args = [],
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen && $this->args === []) {
            return new CreateVirtualArgs(
                $this->context,
                $token->end,
                $this->module,
                [],
                1,
            );
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new CreateVirtualTable(
            db: $this->context->db,
            name: $this->context->name(),
            temp: $this->context->temp,
            ifNotExists: $this->context->ifNotExists,
            module: $this->module,
            args: $this->args,
            start: $this->context->start,
            end: $this->end,
        );
    }
}
