<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\JoinType;
use Bleksak\SqliteToolkit\Lexer\Token;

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

    final protected function joinOrEnd(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return $this->join(new JoinContext(JoinType::Comma, $start), $end);
        }

        if ($kind === Token::KIND_JOIN) {
            return $this->join(new JoinContext(JoinType::Inner, $start), $end);
        }

        if (Token::isJoinKeyword($kind)) {
            return new FromJoinWords(
                $this->host,
                $this->completed(),
                $this->numbering,
                [new Token($kind, $text, $start, $end)],
            );
        }

        return $this->finished()->next($kind, $text, $start, $end);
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
