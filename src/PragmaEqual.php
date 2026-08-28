<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The "=" of a PRAGMA has been consumed; its value is expected: a
 * signed number, a literal, or a bare word such as ON or WAL.
 */
final class PragmaEqual implements StateInterface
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
        if ($token->kind === TokenKind::Plus) {
            return new PragmaSign(
                $this->start,
                $token->end,
                $this->name,
                $this->db,
                UnaryOperator::Plus,
                $token->start,
            );
        }

        if ($token->kind === TokenKind::Minus) {
            return new PragmaSign(
                $this->start,
                $token->end,
                $this->name,
                $this->db,
                UnaryOperator::Minus,
                $token->start,
            );
        }

        if (ExpressionTerm::isTerm($token->kind)) {
            return new PragmaSet(
                $this->start,
                $token->end,
                $this->name,
                $this->db,
                ExpressionTerm::of($token, new ParameterNumbering()),
            );
        }

        if (
            !$token->kind->isKeyword()
            && $token->kind !== TokenKind::Identifier
        ) {
            throw StateMachine::unexpected($token);
        }

        return new PragmaSet(
            $this->start,
            $token->end,
            $this->name,
            $this->db,
            null,
            $token->text,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
