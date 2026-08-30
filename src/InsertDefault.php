<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\DefaultValues;
use Bleksak\SqliteToolkit\Lexer\Token;

final class InsertDefault implements StateInterface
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
        if ($kind !== Token::KIND_VALUES) {
            throw ParseError::unexpected($text, $start);
        }

        $this->context->source = new DefaultValues(
            start: $this->end,
            end: $end,
        );

        return new InsertDefaultValues($this->context, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
