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
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A SELECT whose select-list items are all stars, qualified stars,
 * integer literals (a TRUE/FALSE boolean literal is one of them) or
 * identifiers, in any order, each with an optional alias, with an
 * optional ALL/DISTINCT modifier and at most one bare FROM table;
 * the statement is complete and build() assembles it.
 *
 * The item nodes of the temporary tree hold an item token and, when
 * consumed, the alias token or the star token of a qualified star
 * right after it.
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
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct = Distinct::None,
        /** The database-name token of a qualified FROM table, if any. */
        public ?Token $fromDb = null,
        /** The alias token of the FROM table, if consumed. */
        public ?Token $fromAlias = null,
    ) {}

    #[\Override]
    final public function build(TemporaryAstNode $temporaryAst): Select
    {
        $items = [];

        foreach ($temporaryAst->children as $child) {
            \assert($child instanceof TemporaryAstNode);
            $item = $child->children[0];
            \assert($item instanceof Token);
            $second = $child->children[1] ?? null;
            \assert($second === null || $second instanceof Token);

            if ($second !== null && $second->kind === TokenKind::Star) {
                // A qualified star: a name token followed by a star
                // and, when an alias was consumed, the alias token.
                $alias = $child->children[2] ?? null;
                \assert($alias === null || $alias instanceof Token);

                $items[] = new SelectItem(
                    expr: null,
                    starTable: self::nameOf($item),
                    alias: $alias === null ? null : self::nameOf($alias),
                    start: $item->start,
                    end: $alias?->end ?? $second->end,
                );

                continue;
            }

            $items[] = new SelectItem(
                expr: self::itemExpr($item),
                starTable: null,
                alias: $second === null ? null : self::nameOf($second),
                start: $item->start,
                end: $second?->end ?? $item->end,
            );
        }

        $from = $this->fromTable === null
            ? []
            : [self::fromTerm(
                $this->fromTable,
                $this->fromDb,
                $this->fromAlias,
            )];

        $body = new SingleSelect(
            distinct: $this->distinct,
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
     * Pushes the just-consumed item token as a new item node (a
     * child node whose first child is the item token); an alias
     * token, when consumed, is appended to the same node.
     */
    public static function addItem(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): void {
        $node = new TemporaryAstNode();
        $node->children[] = $token;
        $temporaryAst->children[] = $node;
    }

    /**
     * Appends the just-consumed alias token (or the star token of a
     * qualified star) to the last item node.
     */
    public static function addToLastItem(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): void {
        $last = \array_key_last($temporaryAst->children);
        \assert($last !== null);
        $node = $temporaryAst->children[$last];
        \assert($node instanceof TemporaryAstNode);
        $node->children[] = $token;
    }

    /**
     * The expression a select-list item token builds. The calling
     * state guarantees the token is one of its accepted item kinds.
     * TRUE/FALSE are boolean literals: 1 / 0.
     */
    private static function itemExpr(Token $token): AbstractExpr
    {
        return match ($token->kind) {
            TokenKind::Integer => new IntegerLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::True => new IntegerLiteral(
                value: '1',
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::False => new IntegerLiteral(
                value: '0',
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Identifier => new Name(
                text: $token->text,
                quoted: false,
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Star => new Star(start: $token->start, end: $token->end),
            default => throw new \LogicException(\sprintf(
                'unreachable: item token %s',
                $token->kind->value,
            )),
        };
    }

    /** The Name a name token (alias, qualified-star table) builds. */
    private static function nameOf(Token $token): Name
    {
        $text = match ($token->kind) {
            TokenKind::StringLiteral,
            TokenKind::DoubleQuoted,
            TokenKind::Backquoted,
            TokenKind::Bracket,
                => $token->unquoted(),
            default => $token->text,
        };

        return new Name(
            text: $text,
            quoted: $text !== $token->text,
            start: $token->start,
            end: $token->end,
        );
    }

    /**
     * The FromTerm of the FROM clause: a table name, possibly
     * database-qualified, with the optional alias when consumed.
     */
    private static function fromTerm(
        Token $table,
        ?Token $db,
        ?Token $alias,
    ): FromTerm {
        $source = new FromSource(
            name: self::nameOf($table),
            db: $db === null ? null : self::nameOf($db),
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: $table->start,
            end: $table->end,
        );

        return new FromTerm(
            source: $source,
            alias: $alias === null ? null : self::nameOf($alias),
            indexHint: null,
            join: null,
            start: $table->start,
            end: $alias?->end ?? $table->end,
        );
    }
}
