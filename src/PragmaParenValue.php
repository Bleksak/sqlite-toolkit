<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The value inside the parentheses of a PRAGMA has been consumed;
 * the closing parenthesis is expected.
 */
final class PragmaParenValue implements StateInterface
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
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new PragmaSet(
            $this->start,
            $token->end,
            $this->name,
            $this->db,
            $this->value,
            $this->word,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
