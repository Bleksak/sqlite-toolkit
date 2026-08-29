<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CteAs implements StateInterface
{
    public function __construct(
        public CteContext $context,
        public int $end,
        public CteDefinitionContext $definition,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_MATERIALIZED) {
            return new CteMaterializedHint(
                $this->context,
                $token->end,
                $this->definition->withMaterialized(CteMaterialized::Yes),
            );
        }

        if ($token->kind === Token::KIND_NOT) {
            return new CteNotMaterialized(
                $this->context,
                $token->end,
                $this->definition,
            );
        }

        if ($token->kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($token);
        }

        return NestedSelect::begin(
            new CteBodyHost($this->context, $token->start, $this->definition),
            $this->context->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
