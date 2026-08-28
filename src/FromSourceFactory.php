<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The four shapes a from-term source can take.
 *
 * @internal
 */
final class FromSourceFactory
{
    private function __construct() {}

    /** A table name, optionally database-qualified. */
    public static function table(Token $name, ?Token $db): FromSource
    {
        return new FromSource(
            name: ExpressionPath::name($name),
            db: $db === null ? null : ExpressionPath::name($db),
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: $db->start ?? $name->start,
            end: $name->end,
        );
    }

    /**
     * A table-valued function.
     *
     * @param list<AbstractExpr> $args
     */
    public static function function(
        Token $name,
        ?Token $db,
        array $args,
        int $end,
    ): FromSource {
        return new FromSource(
            name: ExpressionPath::name($name),
            db: $db === null ? null : ExpressionPath::name($db),
            funcArgs: $args,
            select: null,
            parenTerms: [],
            start: $db->start ?? $name->start,
            end: $end,
        );
    }

    /** A subquery. */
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

    /**
     * A parenthesized join.
     *
     * @param list<FromTermContext> $terms
     */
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
