<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class InsertTarget implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return new InsertColumns($this->context, $end);
        }

        return match ($kind) {
            Token::KIND_VALUES => new ValuesStart(
                new InsertValuesHost($this->context),
                $this->context->numbering,
                $start,
                $end,
            ),
            Token::KIND_SELECT => NestedSelect::begin(
                new InsertSelectHost($this->context),
                $this->context->numbering,
            )->next($kind, $text, $start, $end),
            Token::KIND_DEFAULT => $this->context->inTrigger
                ? throw ParseError::unexpected($text, $start)
                : new InsertDefault($this->context, $start),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
