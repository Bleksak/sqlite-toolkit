<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\UnaryExpr;

final class PragmaParenSign implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public Name $name,
        public ?Name $db,
        public UnaryOperator $sign,
        public int $signStart,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!(ExpressionTerm::KINDS[$kind] ?? false)) {
            throw ParseError::unexpected($text, $start);
        }

        return new PragmaParenValue(
            $this->start,
            $end,
            $this->name,
            $this->db,
            new UnaryExpr(
                op: $this->sign,
                operand: ExpressionTerm::of(
                    $kind,
                    $text,
                    $start,
                    $end,
                    new ParameterNumbering(),
                ),
                start: $this->signStart,
                end: $end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
