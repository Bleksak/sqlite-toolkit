<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\FloatLiteral;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\Join;
use Bleksak\SqliteParser\Ast\Limit;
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
 * optional ALL/DISTINCT modifier and a FROM clause of comma-
 * separated table terms, each optionally database-qualified and
 * aliased, an optional WHERE expression, and an optional LIMIT
 * clause; the statement is complete and build() assembles it.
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
        /** @var list<FromTermContext> */
        public array $fromTerms = [],
        /** The comma token joining the in-progress from-term, if any. */
        public ?Token $fromComma = null,
        /** The WHERE expression, if one was consumed. */
        public ?AbstractExpr $where = null,
        /** The LIMIT clause, if one was consumed. */
        public ?LimitContext $limit = null,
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
                    end: $alias->end ?? $second->end,
                );

                continue;
            }

            $items[] = new SelectItem(
                expr: self::itemExpr($item),
                starTable: null,
                alias: $second === null ? null : self::nameOf($second),
                start: $item->start,
                end: $second->end ?? $item->end,
            );
        }

        $from = [];

        foreach ($this->completedTerms() as $term) {
            $from[] = self::fromTerm($term);
        }

        $body = new SingleSelect(
            distinct: $this->distinct,
            items: $items,
            from: $from,
            where: $this->where,
            groupBy: [],
            having: null,
            window: [],
            orderBy: [],
            limit: $this->limit === null ? null : self::limitNode($this->limit),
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
     * Whether a token is a limit-expression: an integer or real
     * literal, a TRUE/FALSE boolean literal, or a bound parameter.
     * The spec allows any expression there; the general expression
     * grammar is not parsed yet.
     */
    public static function isLimitValue(TokenKind $kind): bool
    {
        return match ($kind) {
            TokenKind::Integer,
            TokenKind::Real,
            TokenKind::True,
            TokenKind::False,
            TokenKind::Variable,
                => true,
            default => false,
        };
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
     * The completed from-terms: the terms so far plus the in-
     * progress term, which is complete once joined or terminated.
     * Empty when the select has no FROM clause.
     *
     * @return list<FromTermContext>
     */
    final protected function completedTerms(): array
    {
        if ($this->fromTable === null) {
            return $this->fromTerms;
        }

        return [
            ...$this->fromTerms,
            new FromTermContext(
                $this->fromTable,
                $this->fromDb,
                $this->fromAlias,
                $this->fromComma,
            ),
        ];
    }

    /**
     * The FromTerm a completed from-term context builds: a table
     * name, possibly database-qualified, with the optional alias
     * and, for non-first terms, the comma join.
     */
    private static function fromTerm(FromTermContext $term): FromTerm
    {
        $table = $term->table;
        $end = $term->alias->end ?? $table->end;

        $source = new FromSource(
            name: self::nameOf($table),
            db: $term->db === null ? null : self::nameOf($term->db),
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: $table->start,
            end: $table->end,
        );

        return new FromTerm(
            source: $source,
            alias: $term->alias === null ? null : self::nameOf($term->alias),
            indexHint: null,
            join: $term->joinToken === null
                ? null
                : new Join(
                    type: JoinType::Comma,
                    on: null,
                    using: [],
                    start: $term->joinToken->start,
                    end: $end,
                ),
            start: $table->start,
            end: $end,
        );
    }

    /** The Limit a completed LIMIT clause builds. */
    private static function limitNode(LimitContext $limit): Limit
    {
        $numbering = new ParameterNumbering();

        return new Limit(
            count: self::limitExpr($limit->count, $numbering),
            offset: $limit->offset === null
                ? null
                : self::limitExpr($limit->offset, $numbering),
            start: $limit->count->start,
            end: $limit->offset->end ?? $limit->count->end,
        );
    }

    /**
     * The expression a limit-expression token builds. The calling
     * state guarantees isLimitValue() accepts the token.
     */
    private static function limitExpr(
        Token $token,
        ParameterNumbering $numbering,
    ): AbstractExpr {
        return match ($token->kind) {
            TokenKind::Real => new FloatLiteral(
                value: \str_replace('_', '', $token->text),
                start: $token->start,
                end: $token->end,
            ),
            TokenKind::Variable => $numbering->parameter($token),
            default => self::itemExpr($token),
        };
    }
}
