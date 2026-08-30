<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\CteMaterialized;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CteNotMaterialized implements StateInterface
{
    public function __construct(
        public CteContext $context,
        public int $end,
        public CteDefinitionContext $definition,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_MATERIALIZED) {
            throw ParseError::unexpected($text, $start);
        }

        return new CteMaterializedHint(
            $this->context,
            $end,
            $this->definition->withMaterialized(CteMaterialized::No),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
