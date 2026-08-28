<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AsSelectBody;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The select of a CREATE TABLE … AS has been consumed; the
 * trailing semicolon or the end of input is expected.
 */
final class CreateTableAsSelect extends AbstractStatement
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The select the table is built from. */
        public Select $select,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new CreateTable(
            name: $this->context->name(),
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
