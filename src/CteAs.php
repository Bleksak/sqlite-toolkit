<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\CteMaterialized;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CteAs implements StateInterface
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
        if ($kind === Token::KIND_MATERIALIZED) {
            return new CteMaterializedHint(
                $this->context,
                $end,
                $this->definition->withMaterialized(CteMaterialized::Yes),
            );
        }

        if ($kind === Token::KIND_NOT) {
            return new CteNotMaterialized(
                $this->context,
                $end,
                $this->definition,
            );
        }

        if ($kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return NestedSelect::begin(
            new CteBodyHost($this->context, $start, $this->definition),
            $this->context->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
