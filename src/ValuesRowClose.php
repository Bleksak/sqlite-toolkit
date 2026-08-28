<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The expressions of a VALUES row have been consumed; its
 * closing parenthesis is expected.
 */
final class ValuesRowClose implements StateInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        /** Where the finished rows go. */
        public ValuesRowsHostInterface $host,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Offset of the VALUES keyword. */
        public int $start,
        /** The rows read so far, this one included. */
        public array $rows,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new ValuesRowsDone(
            $this->host,
            $this->numbering,
            $this->start,
            $token->end,
            $this->rows,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->start);
    }
}
