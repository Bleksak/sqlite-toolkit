<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\Values;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        $op = match ($token->kind) {
            TokenKind::Union => CompoundOp::Union,
            TokenKind::Except => CompoundOp::Except,
            TokenKind::Intersect => CompoundOp::Intersect,
            default => null,
        };

        if ($op !== null) {
            return new SelectCompound(
                $this->chain($op, $token),
                $this->numbering,
                $this->host,
                $token->end,
                $op === CompoundOp::Union,
            );
        }

        if ($token->kind === TokenKind::Semicolon && $this->host === null) {
            return new StatementSemicolon($this->select());
        }

        if ($this->host === null) {
            throw ParseError::unexpected($token);
        }

        return $this->host->completeSelect($this->select())->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        if ($this->host === null) {
            return $this->select();
        }

        return $this->host->completeSelect($this->select())->build();
    }

    private function chain(CompoundOp $op, Token $token): CompoundContext
    {
        if ($this->compound === null) {
            return new CompoundContext(
                $this->values,
                [],
                $op,
                $this->values->start,
                $token->start,
            );
        }

        return $this->compound->withTerm(
            $this->values,
            $this->end,
        )->withOperator($op, $token->start);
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
