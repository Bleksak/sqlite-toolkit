<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api VALUES, or the comma after a row, has been consumed; the
 * opening parenthesis of the next row is expected.
 */
final class ValuesStart implements StateInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        /** Where the finished rows go. */
        public ValuesRowsHostInterface $host,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Offset of the VALUES keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The rows read so far. */
        public array $rows = [],
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return ExpressionListItemHost::begin(
            new ValuesRowHost(
                $this->host,
                $this->numbering,
                $this->start,
                $this->rows,
            ),
            [],
            $this->numbering,
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
