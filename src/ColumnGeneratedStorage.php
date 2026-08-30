<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\GeneratedColumnConstraint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ColumnGeneratedStorage implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public int $constraintStart,
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (Token::isName($kind)) {
            $word = \strtolower($text);

            if ($word !== 'stored' && $word !== 'virtual') {
                throw new ParseError(
                    'error in generated column',
                    $start,
                    $text,
                );
            }

            $this->add($word === 'stored', $end);

            return new ColumnConstraints($this->host, $this->column, $end);
        }

        $this->add(false, $this->end);

        return new ColumnConstraints(
            $this->host,
            $this->column,
            $this->end,
        )->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        $this->add(false, $this->end);

        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build();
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
