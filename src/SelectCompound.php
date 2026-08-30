<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\CompoundOp;
use Bleksak\SqliteToolkit\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($this->allowsAll && $kind === Token::KIND_ALL) {
            return new self(
                $this->compound->withOperator(
                    CompoundOp::UnionAll,
                    $this->compound->opStart,
                ),
                $this->numbering,
                $this->host,
                $end,
            );
        }

        if ($kind === Token::KIND_VALUES) {
            return ValuesQueryHost::begin(
                $this->numbering,
                $start,
                $end,
                $this->compound,
                $this->host,
            );
        }

        if ($kind !== Token::KIND_SELECT) {
            throw ParseError::unexpected($text, $start);
        }

        $context = new SelectContext($start, $this->numbering, $this->host);
        $context->compound = $this->compound;

        return new SelectCoreStart($context, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
