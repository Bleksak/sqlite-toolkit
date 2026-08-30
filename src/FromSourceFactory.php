<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\FromSource;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\Select;

final class FromSourceFactory
{
    private function __construct() {}

    public static function table(Name $name, ?Name $db): FromSource
    {
        return new FromSource(
            name: $name,
            db: $db,
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: $db->start ?? $name->start,
            end: $name->end,
        );
    }

    /** @param list<AbstractExpr> $args */
    public static function function(
        Name $name,
        ?Name $db,
        array $args,
        int $end,
    ): FromSource {
        return new FromSource(
            name: $name,
            db: $db,
            funcArgs: $args,
            select: null,
            parenTerms: [],
            start: $db->start ?? $name->start,
            end: $end,
        );
    }

    public static function select(
        Select $select,
        int $start,
        int $end,
    ): FromSource {
        return new FromSource(
            name: null,
            db: null,
            funcArgs: [],
            select: $select,
            parenTerms: [],
            start: $start,
            end: $end,
        );
    }

    /** @param list<FromTermContext> $terms */
    public static function parenTerms(
        array $terms,
        int $start,
        int $end,
    ): FromSource {
        $parts = [];

        foreach ($terms as $term) {
            $parts[] = $term->toFromTerm();
        }

        return new FromSource(
            name: null,
            db: null,
            funcArgs: [],
            select: null,
            parenTerms: $parts,
            start: $start,
            end: $end,
        );
    }
}
