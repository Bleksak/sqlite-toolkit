<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Parameter extends AbstractExpr
{
    /**
     * @param string $prefix '?' ':' '@' '$' '#'
     * @param string $name '' for bare ?, digits for ?N
     * @param int|null $index 1-based, assigned by the parser
     */
    public function __construct(
        public string $prefix,
        public string $name,
        public ?int $index,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * A parameter is the one thing the walk is looking for, so it
     * answers with itself rather than being searched for.
     *
     * @return list<self>
     */
    #[\Override]
    public function parameters(): array
    {
        return [$this];
    }

    public static function create(
        string $name = '',
        string $prefix = ':',
        ?int $index = null,
    ): self {
        return new self($prefix, $name, $index, 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->prefix . $this->name;
    }
}
