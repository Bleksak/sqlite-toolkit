<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectCompound implements StateInterface
{
    public function __construct(
        public CompoundContext $compound,
        public ParameterNumbering $numbering,
        public ?SelectHostInterface $host,
        public int $end,
        public bool $allowsAll = false,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($this->allowsAll && $token->kind === TokenKind::All) {
            return new self(
                $this->compound->withOperator(
                    CompoundOp::UnionAll,
                    $this->compound->opStart,
                ),
                $this->numbering,
                $this->host,
                $token->end,
            );
        }

        if ($token->kind === TokenKind::Values) {
            return ValuesQueryHost::begin(
                $this->numbering,
                $token->start,
                $token->end,
                $this->compound,
                $this->host,
            );
        }

        if ($token->kind !== TokenKind::Select) {
            throw ParseError::unexpected($token);
        }

        $context = new SelectContext(
            $token->start,
            $this->numbering,
            $this->host,
        );
        $context->compound = $this->compound;

        return new SelectCoreStart($context, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
