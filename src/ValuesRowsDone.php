<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A VALUES row is closed; the comma before the next row or the
 * end of the rows is expected.
 */
final class ValuesRowsDone implements StateInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        /** Where the finished rows go. */
        public ValuesRowsHostInterface $host,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Offset of the VALUES keyword. */
        public int $start,
        /** Offset just after the closing parenthesis. */
        public int $end,
        /** The rows read so far. */
        public array $rows,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return new ValuesStart(
                $this->host,
                $this->numbering,
                $this->start,
                $token->end,
                $this->rows,
            );
        }

        return $this->finished()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->finished()->build($temporaryAst);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeValuesRows(
            $this->rows,
            $this->start,
            $this->end,
        );
    }
}
