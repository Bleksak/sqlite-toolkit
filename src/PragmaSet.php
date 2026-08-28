<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The value of a PRAGMA has been consumed; the trailing semicolon
 * or the end of input is expected.
 */
final class PragmaSet extends AbstractStatement
{
    public function __construct(
        /** Offset of the PRAGMA keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The pragma name. */
        public Name $name,
        /** The database name, if the pragma is qualified. */
        public ?Name $db,
        /** The value, when it is an expression. */
        public ?AbstractExpr $value = null,
        /** The value, when it is a bare word such as ON. */
        public ?string $word = null,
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
        return new Pragma(
            name: $this->name,
            db: $this->db,
            value: $this->value,
            word: $this->word,
            start: $this->start,
            end: $this->end,
        );
    }
}
