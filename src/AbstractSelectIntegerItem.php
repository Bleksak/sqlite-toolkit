<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A SELECT whose select-list items are all integer literals; the
 * statement is complete and build() assembles it.
 *
 * @internal
 */
abstract class AbstractSelectIntegerItem implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    final public function build(TemporaryAstNode $temporaryAst): Select
    {
        $items = [];

        foreach ($temporaryAst->children as $child) {
            \assert($child instanceof Token);

            $items[] = new SelectItem(
                expr: new IntegerLiteral(
                    value: \str_replace('_', '', $child->text),
                    start: $child->start,
                    end: $child->end,
                ),
                starTable: null,
                alias: null,
                start: $child->start,
                end: $child->end,
            );
        }

        $body = new SingleSelect(
            distinct: Distinct::None,
            items: $items,
            from: [],
            where: null,
            groupBy: [],
            having: null,
            window: [],
            orderBy: [],
            limit: null,
            start: $this->start,
            end: $this->end,
        );

        return new Select(
            ctes: [],
            recursive: false,
            body: $body,
            start: $this->start,
            end: $this->end,
        );
    }
}
