<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class SelectFromHost implements FromListHostInterface
{
    public function __construct(
        public SelectContext $context,
    ) {}

    #[\Override]
    public function completeFromList(array $terms): StateInterface
    {
        $this->context->fromTerms = $terms;

        return new SelectFromComplete(
            $this->context,
            $terms[\count($terms) - 1]->end,
        );
    }

    public static function begin(SelectContext $context, int $end): FromStart
    {
        return new FromStart(
            new self($context),
            [],
            $context->numbering,
            null,
            $end,
        );
    }
}
