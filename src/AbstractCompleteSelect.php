<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Limit;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state in which the select is a complete statement: everything
 * read so far is in the context, and build() assembles it.
 *
 * @internal
 */
abstract class AbstractCompleteSelect implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    final public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        $host = $this->context->host;

        // A nested select ends where its input ends too, not only at a
        // token the enclosing statement takes over on.
        return $host === null
            ? $this->buildSelect()
            : $host->completeSelect($this->buildSelect())->build($temporaryAst);
    }

    /** The Select this state has read. */
    final public function buildSelect(): Select
    {
        $compound = $this->context->compound;

        return new Select(
            ctes: $this->context->ctes,
            recursive: $this->context->recursive,
            body: $compound === null
                ? $this->buildBody()
                : $compound->toCompoundSelect($this->buildBody(), $this->end),
            start: $compound->start ?? $this->context->start,
            end: $this->end,
        );
    }

    /** The query body of this one select, without its compound chain. */
    final public function buildBody(): SingleSelect
    {
        $from = [];

        foreach ($this->context->fromTerms as $term) {
            $from[] = $term->toFromTerm();
        }

        return new SingleSelect(
            distinct: $this->context->distinct,
            items: $this->context->items,
            from: $from,
            where: $this->context->where,
            groupBy: $this->context->groupBy,
            having: $this->context->having,
            window: $this->context->window,
            orderBy: $this->context->orderBy,
            limit: self::limitNode($this->context->limit),
            start: $this->context->start,
            end: $this->end,
        );
    }

    /**
     * The state that reads the next term of a compound chain, when
     * $token is a compound operator. The chain is flat and left to
     * right, so the body read so far simply becomes another term.
     */
    final protected function compound(Token $token): ?StateInterface
    {
        $op = match ($token->kind) {
            TokenKind::Union => CompoundOp::Union,
            TokenKind::Except => CompoundOp::Except,
            TokenKind::Intersect => CompoundOp::Intersect,
            default => null,
        };

        if ($op === null) {
            return null;
        }

        $chain = $this->context->compound;

        $chain = $chain === null
            ? new CompoundContext(
                $this->buildBody(),
                [],
                $op,
                $this->context->start,
                $token->start,
            )
            : $chain->withTerm($this->buildBody(), $this->end)->withOperator(
                $op,
                $token->start,
            );

        return new SelectCompound(
            $chain,
            $this->context->numbering,
            $this->context->host,
            $token->end,
            $op === CompoundOp::Union,
        );
    }

    /**
     * The state after $token, which no clause of this select accepts.
     * At the top level that is a syntax error; nested, it is the
     * token that ends the select, and the enclosing host consumes it.
     */
    final protected function endOfSelect(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $host = $this->context->host;

        if ($host === null) {
            throw StateMachine::unexpected($token);
        }

        return $host->completeSelect($this->buildSelect())->next(
            $token,
            $temporaryAst,
        );
    }

    /** The Limit a completed LIMIT clause builds. */
    private static function limitNode(?LimitContext $limit): ?Limit
    {
        if ($limit === null) {
            return null;
        }

        return new Limit(
            count: $limit->count,
            offset: $limit->offset,
            start: $limit->count->start,
            end: $limit->offset->end ?? $limit->count->end,
        );
    }
}
