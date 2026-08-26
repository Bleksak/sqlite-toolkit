<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Attach extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public AbstractExpr $filename,
        public Name $alias,
        public ?AbstractExpr $key,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part('ATTACH DATABASE', $indent),
                $this->part($this->filename, $indent),
                $this->part('AS ' . $this->alias->toQuery($indent), $indent),
                $this->part(
                    $this->key === null
                        ? ''
                        : 'KEY ' . $this->part($this->key, $indent),
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
