<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\CompoundOp;
use Bleksak\SqliteToolkit\Ast\Limit;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\SingleSelect;
use Bleksak\SqliteToolkit\Lexer\Token;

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

    final protected function compound(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?StateInterface {
        $op = match ($kind) {
            Token::KIND_UNION => CompoundOp::Union,
            Token::KIND_EXCEPT => CompoundOp::Except,
            Token::KIND_INTERSECT => CompoundOp::Intersect,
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
                $start,
            )
            : $chain->withTerm($this->buildBody(), $this->end)->withOperator(
                $op,
                $start,
            );

        return new SelectCompound(
            $chain,
            $this->context->numbering,
            $this->context->host,
            $end,
            $op === CompoundOp::Union,
        );
    }

    final protected function endOfSelect(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $host = $this->context->host;

        if ($host === null) {
            throw ParseError::unexpected($text, $start);
        }

        return $host->completeSelect($this->buildSelect())->next(
            $kind,
            $text,
            $start,
            $end,
        );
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
