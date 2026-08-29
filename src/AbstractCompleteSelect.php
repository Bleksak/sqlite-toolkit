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

/** @internal */
abstract class AbstractCompleteSelect implements StateInterface
{
    public function __construct(
        public SelectContext $context,
        public int $end,
    ) {}

    #[\Override]
    final public function build(): AbstractAstNode
    {
        $host = $this->context->host;

        return $host === null
            ? $this->buildSelect()
            : $host->completeSelect($this->buildSelect())->build();
    }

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

    final protected function endOfSelect(Token $token): StateInterface
    {
        $host = $this->context->host;

        if ($host === null) {
            throw ParseError::unexpected($token);
        }

        return $host->completeSelect($this->buildSelect())->next($token);
    }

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
