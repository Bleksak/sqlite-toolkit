<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A SELECT whose select-list items are all integer literals or
 * identifiers, in any order, with at most one bare FROM table; the
 * statement is complete and build() assembles it.
 *
 * @internal
 */
abstract class AbstractSelectItem implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The table-name token of a bare FROM clause, if any. */
        public ?Token $fromTable = null,
    ) {}

    #[\Override]
    final public function build(TemporaryAstNode $temporaryAst): Select
    {
        $items = [];

        foreach ($temporaryAst->children as $child) {
            \assert($child instanceof Token);

            $items[] = new SelectItem(
                expr: self::itemExpr($child),
                starTable: null,
                alias: null,
                start: $child->start,
                end: $child->end,
            );
        }

        $from = $this->fromTable === null
            ? []
            : [self::fromTerm($this->fromTable)];

        $body = new SingleSelect(
            distinct: Distinct::None,
            items: $items,
            from: $from,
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

    /**
     * The expression a select-list item token builds. The calling
     * state guarantees the token is one of its accepted item kinds.
     */
    private static function itemExpr(Token $token): AbstractExpr
    {
        return match ($token->kind) {
            TokenKind::Integer => new IntegerLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Identifier => self::identifierExpr($token),
            default => throw new \LogicException(\sprintf(
                'unreachable: item token %s',
                $token->kind->value,
            )),
        };
    }

    /**
     * In expression position true/false are boolean literals (1 / 0)
     * that beat any column of the same name (spec 01-lexical); any
     * other identifier is a Name.
     */
    private static function identifierExpr(Token $token): AbstractExpr
    {
        return match ($token->word()) {
            'true' => new IntegerLiteral(
                value: '1',
                start: $token->start,
                end: $token->end,
            ),
            'false' => new IntegerLiteral(
                value: '0',
                start: $token->start,
                end: $token->end,
            ),
            default => new Name(
                text: $token->text,
                quoted: false,
                start: $token->start,
                end: $token->end,
            ),
        };
    }

    /** The FromTerm a bare FROM table token builds. */
    private static function fromTerm(Token $table): FromTerm
    {
        $source = new FromSource(
            name: new Name(
                text: $table->text,
                quoted: false,
                start: $table->start,
                end: $table->end,
            ),
            db: null,
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: $table->start,
            end: $table->end,
        );

        return new FromTerm(
            source: $source,
            alias: null,
            indexHint: null,
            join: null,
            start: $table->start,
            end: $table->end,
        );
    }
}
