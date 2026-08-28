<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A CREATE TABLE body entry is complete; the comma before the
 * next one or the closing parenthesis is expected. Commas between
 * table constraints are optional.
 */
final class CreateTableEntry implements StateInterface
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
        if ($token->kind === TokenKind::Comma) {
            return new CreateTableColumns($this->body, $token->end);
        }

        if ($token->kind !== TokenKind::RightParen) {
            return new CreateTableColumns($this->body, $this->end)->next(
                $token,
                $temporaryAst,
            );
        }

        return new CreateTableOptions($this->body, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
