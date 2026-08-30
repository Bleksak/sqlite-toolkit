<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\CompoundOp;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\Values;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ValuesQueryComplete implements StateInterface
{
    public function __construct(
        public Values $values,
        public ParameterNumbering $numbering,
        public int $end,
        public ?CompoundContext $compound = null,
        public ?SelectHostInterface $host = null,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $op = match ($kind) {
            Token::KIND_UNION => CompoundOp::Union,
            Token::KIND_EXCEPT => CompoundOp::Except,
            Token::KIND_INTERSECT => CompoundOp::Intersect,
            default => null,
        };

        if ($op !== null) {
            return new SelectCompound(
                $this->chain($op, $kind, $text, $start, $end),
                $this->numbering,
                $this->host,
                $end,
                $op === CompoundOp::Union,
            );
        }

        if ($kind === Token::KIND_SEMICOLON && $this->host === null) {
            return new StatementSemicolon($this->select());
        }

        if ($this->host === null) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->host->completeSelect($this->select())->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        if ($this->host === null) {
            return $this->select();
        }

        return $this->host->completeSelect($this->select())->build();
    }

    private function chain(
        CompoundOp $op,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): CompoundContext {
        if ($this->compound === null) {
            return new CompoundContext(
                $this->values,
                [],
                $op,
                $this->values->start,
                $start,
            );
        }

        return $this->compound->withTerm(
            $this->values,
            $this->end,
        )->withOperator($op, $start);
    }

    private function select(): Select
    {
        $compound = $this->compound;

        return new Select(
            ctes: [],
            recursive: false,
            body: $compound === null
                ? $this->values
                : $compound->toCompoundSelect($this->values, $this->end),
            start: $compound->start ?? $this->values->start,
            end: $this->end,
        );
    }
}
