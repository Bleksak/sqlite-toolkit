<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api DEFERRABLE has been consumed; an INITIALLY clause may follow.
 * The clause applies to the foreign key it comes after.
 */
final class ColumnDeferrable implements StateInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Whether the key is deferrable. */
        public bool $deferrable,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Initially) {
            return new ColumnInitially(
                $this->host,
                $this->column,
                $token->end,
                $this->deferrable,
            );
        }

        $this->column->defer($this->deferrable, false, $this->end);

        return new ColumnConstraints(
            $this->host,
            $this->column,
            $this->end,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        $this->column->defer($this->deferrable, false, $this->end);

        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build($temporaryAst);
    }
}
