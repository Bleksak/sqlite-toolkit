<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A column definition may take another constraint here; anything
 * that starts none ends the column.
 */
final class ColumnConstraints implements StateInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return (
            ColumnConstraint::next(
                $this,
                $token,
            ) ?? $this->host->completeColumnDef(
                $this->column,
                $this->end,
            )->next($token, $temporaryAst)
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build($temporaryAst);
    }
}
