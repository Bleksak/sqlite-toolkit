<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\GeneratedColumnConstraint;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A generated column expression is closed; STORED or VIRTUAL may
 * follow. Any other word there is an error — the reference rejects it
 * with "error in generated column" — while nothing at all means
 * VIRTUAL.
 */
final class ColumnGeneratedStorage implements StateInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** The generating expression. */
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind->isName()) {
            $word = $token->word();

            if ($word !== 'stored' && $word !== 'virtual') {
                throw new ParseError(
                    'error in generated column',
                    $token->start,
                    $token->text,
                );
            }

            $this->add($word === 'stored', $token->end);

            return new ColumnConstraints(
                $this->host,
                $this->column,
                $token->end,
            );
        }

        $this->add(false, $this->end);

        return new ColumnConstraints(
            $this->host,
            $this->column,
            $this->end,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        $this->add(false, $this->end);

        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build($temporaryAst);
    }

    private function add(bool $stored, int $end): void
    {
        $this->column->add(new GeneratedColumnConstraint(
            expr: $this->expr,
            stored: $stored,
            start: $this->constraintStart,
            end: $end,
        ));
    }
}
