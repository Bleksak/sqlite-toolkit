<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
abstract class AbstractFromTerm implements StateInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public FromTermContext $pending,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    /** @return list<FromTermContext> */
    final public function completed(): array
    {
        return [...$this->terms, $this->pending];
    }

    final protected function joinOrEnd(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Comma) {
            return $this->join(
                new JoinContext(JoinType::Comma, $token->start),
                $token->end,
            );
        }

        if ($token->kind === TokenKind::Join) {
            return $this->join(
                new JoinContext(JoinType::Inner, $token->start),
                $token->end,
            );
        }

        if ($token->kind->isJoinKeyword()) {
            return new FromJoinWords(
                $this->host,
                $this->completed(),
                $this->numbering,
                [$token],
            );
        }

        return $this->finished()->next($token);
    }

    private function join(JoinContext $join, int $end): FromStart
    {
        return new FromStart(
            $this->host,
            $this->completed(),
            $this->numbering,
            $join,
            $end,
        );
    }

    private function finished(): StateInterface
    {
        return $this->host->completeFromList($this->completed());
    }
}
