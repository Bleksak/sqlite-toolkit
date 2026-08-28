<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\Join;
use Bleksak\SqliteParser\Ast\Limit;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state in which the select is a complete statement: everything
 * read so far is in the context, and build() assembles it.
 *
 * The FROM clause is the one part still under construction here — its
 * in-progress term lives in the scratch fields until a comma or the
 * end of the clause completes it.
 *
 * @internal
 */
abstract class AbstractCompleteSelect implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The table-name token of the in-progress from-term, if any. */
        public ?Token $fromTable = null,
        /** Its database-name token, if the table is qualified. */
        public ?Token $fromDb = null,
        /** Its alias token, if one was consumed. */
        public ?Token $fromAlias = null,
        /** The comma token that joined it, if it is not the first. */
        public ?Token $fromComma = null,
    ) {}

    #[\Override]
    final public function build(TemporaryAstNode $temporaryAst): Select
    {
        $from = [];

        foreach ($this->completedTerms() as $term) {
            $from[] = self::fromTerm($term);
        }

        $body = new SingleSelect(
            distinct: $this->context->distinct,
            items: $this->context->items,
            from: $from,
            where: $this->context->where,
            groupBy: [],
            having: null,
            window: [],
            orderBy: [],
            limit: self::limitNode($this->context->limit),
            start: $this->context->start,
            end: $this->end,
        );

        return new Select(
            ctes: [],
            recursive: false,
            body: $body,
            start: $this->context->start,
            end: $this->end,
        );
    }

    /**
     * The from-terms of a complete FROM clause: the terms so far plus
     * the in-progress one, which is complete once joined or
     * terminated. Empty when the select has no FROM clause.
     *
     * @return list<FromTermContext>
     */
    final public function completedTerms(): array
    {
        if ($this->fromTable === null) {
            return $this->context->fromTerms;
        }

        return [
            ...$this->context->fromTerms,
            new FromTermContext(
                $this->fromTable,
                $this->fromDb,
                $this->fromAlias,
                $this->fromComma,
            ),
        ];
    }

    /**
     * The state after $token, which no clause of this select accepts.
     * At the top level that is a syntax error; nested, it is the
     * token that ends the select, and the enclosing host consumes it.
     */
    final protected function endOfSelect(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $host = $this->context->host;

        if ($host === null) {
            throw StateMachine::unexpected($token);
        }

        return $host->completeSelect($this->build($temporaryAst))->next(
            $token,
            $temporaryAst,
        );
    }

    /** The context with the FROM clause closed. */
    final public function closedContext(): SelectContext
    {
        return $this->context->withFromTerms($this->completedTerms());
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
            name: ExpressionPath::name($table),
            db: $term->db === null ? null : ExpressionPath::name($term->db),
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: $table->start,
            end: $table->end,
        );

        return new FromTerm(
            source: $source,
            alias: $term->alias === null
                ? null
                : ExpressionPath::name($term->alias),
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
    private static function limitNode(?LimitContext $limit): ?Limit
    {
        if ($limit === null) {
            return null;
        }

        return new Limit(
            count: $limit->count,
            offset: $limit->offset,
            start: $limit->count->start,
            end: $limit->offset->end ?? $limit->count->end,
        );
    }
}
