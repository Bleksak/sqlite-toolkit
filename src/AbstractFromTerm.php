<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state in which the current from-term is complete enough to be
 * followed by a join or by the end of the list. What may still be
 * added to the term itself differs per state — the order is alias,
 * then index hint, then ON or USING — but the tail is the same.
 *
 * @internal
 */
abstract class AbstractFromTerm implements StateInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        /** Where the finished list goes. */
        public FromListHostInterface $host,
        /** The terms completed before this one. */
        public array $terms,
        /** The term being read. */
        public FromTermContext $pending,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->finished()->build($temporaryAst);
    }

    /**
     * The terms so far including the one being read.
     *
     * @return list<FromTermContext>
     */
    final public function completed(): array
    {
        return [...$this->terms, $this->pending];
    }

    /**
     * The state after $token, which is neither part of this term nor
     * an alias for it: a join operator starts the next term, anything
     * else ends the list.
     */
    final protected function joinOrEnd(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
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

        return $this->finished()->next($token, $temporaryAst);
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
