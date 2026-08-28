<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The pragma name has been consumed. A dot makes it the database
 * and the next name the pragma; "=" or a parenthesis gives it a
 * value; anything else is a getter.
 */
final class PragmaNamed extends AbstractStatement
{
    public function __construct(
        /** Offset of the PRAGMA keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The pragma name. */
        public Name $name,
        /** The database name, if the pragma is qualified. */
        public ?Name $db = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Dot && $this->db === null) {
            return new PragmaDot($this->start, $token->end, $this->name);
        }

        if ($token->kind === TokenKind::Equal) {
            return new PragmaEqual(
                $this->start,
                $token->end,
                $this->name,
                $this->db,
            );
        }

        if ($token->kind === TokenKind::LeftParen) {
            return new PragmaParen(
                $this->start,
                $token->end,
                $this->name,
                $this->db,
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
        return new Pragma(
            name: $this->name,
            db: $this->db,
            value: null,
            word: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
