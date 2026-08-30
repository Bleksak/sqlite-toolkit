<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WithStart implements StateInterface
{
    public function __construct(
        public CteContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_RECURSIVE) {
            return new CteStart($this->context->recursive(), $end);
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new CteNamed(
            $this->context,
            $end,
            new CteDefinitionContext(ExpressionPath::name(
                $kind,
                $text,
                $start,
                $end,
            )),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
