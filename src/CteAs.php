<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Lexer\Token;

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
