<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A SELECT with a single integer-literal item; the statement is
 * complete and build() assembles it.
 *
 * @internal
 */
abstract class AbstractSelectIntegerItem implements StateInterface
{
    public function __construct(
        public TemporaryAstNode $node,
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    final public function build(): StatementInterface
    {
        $token = $this->node->children[0];
        \assert($token instanceof Token);

        $item = new SelectItem(
            expr: new IntegerLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            starTable: null,
            alias: null,
            start: $token->start,
            end: $token->end,
        );

        $body = new SingleSelect(
            distinct: Distinct::None,
            items: [$item],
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
