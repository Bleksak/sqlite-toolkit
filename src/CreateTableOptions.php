<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The body of a CREATE TABLE is closed; its table options, the
 * trailing semicolon, or the end of input is expected. An unknown
 * word there is an error, while the same word inside the parens
 * would just be a column name.
 */
final class CreateTableOptions extends AbstractStatement
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Semicolon) {
            return $this->semicolon();
        }

        if ($token->kind === TokenKind::Comma) {
            return new CreateTableOption($this->body, $token->end);
        }

        // Options are comma-separated: "STRICT WITHOUT ROWID" without
        // one is a syntax error, though each word alone is an option.
        if ($this->body->options !== []) {
            throw StateMachine::unexpected($token);
        }

        return new CreateTableOption($this->body, $this->end)->next(
            $token,
            $temporaryAst,
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->body->toCreateTable(
            $this->body->toColumnList($this->end),
            $this->end,
        );
    }
}
