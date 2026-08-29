<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\GeneratedColumnConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if ($token->kind->isName()) {
            $word = $token->word();

            if ($word !== 'stored' && $word !== TokenKind::Virtual->value) {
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
        )->next($token);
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
