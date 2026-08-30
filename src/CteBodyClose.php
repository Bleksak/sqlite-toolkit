<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CteBodyClose implements StateInterface
{
    public function __construct(
        public CteContext $context,
        public int $end,
        public int $parenStart,
        public CteDefinitionContext $definition,
        public Select $select,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new CteDefined(
            $this->context->withDefinition($this->definition->toCte(
                $this->select,
                $end,
            )),
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
