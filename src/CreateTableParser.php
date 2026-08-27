<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AsSelectBody;
use Bleksak\SqliteParser\Ast\CheckConstraint;
use Bleksak\SqliteParser\Ast\CheckTableConstraint;
use Bleksak\SqliteParser\Ast\CollateConstraint;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\ColumnConstraintInterface;
use Bleksak\SqliteParser\Ast\ColumnDef;
use Bleksak\SqliteParser\Ast\ColumnListBody;
use Bleksak\SqliteParser\Ast\ConstraintNamed;
use Bleksak\SqliteParser\Ast\ConstraintNamedTable;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\DefaultConstraint;
use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Ast\ForeignKeyColumnConstraint;
use Bleksak\SqliteParser\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteParser\Ast\GeneratedColumnConstraint;
use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\NotNullConstraint;
use Bleksak\SqliteParser\Ast\NullConstraint;
use Bleksak\SqliteParser\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteParser\Ast\PrimaryKeyTableConstraint;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Ast\TableConstraintInterface;
use Bleksak\SqliteParser\Ast\TypeName;
use Bleksak\SqliteParser\Ast\UniqueConstraint;
use Bleksak\SqliteParser\Ast\UniqueTableConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * CREATE TABLE: column list, column and table constraints, foreign keys.
 */
final class CreateTableParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * Parses
     * `TABLE [IF NOT EXISTS] fullname (column-list [COMMA cons-list])
     * [table-option {COMMA table-option}]`
     * or `TABLE [IF NOT EXISTS] fullname AS select`.
     *
     * @throws ParseError
     */
    public function parseCreateTable(
        #[\SensitiveParameter]
        ?Token &$token,
        bool $temp,
        Token $startTok,
    ): CreateTable {
        $this->parser->next($token); // TABLE

        $ifNotExists = false;

        if ($token?->kind === TokenKind::If) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::Not);
            $this->parser->eat($token, TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $this->parser->next($token);
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        if ($token?->kind === TokenKind::As) {
            $this->parser->next($token);
            $select = $this->parser->select->parseSelect($token);
            $body = new AsSelectBody(
                select: $select,
                start: $select->start,
                end: $select->end,
            );

            return new CreateTable(
                name: $name,
                db: $db,
                temp: $temp,
                ifNotExists: $ifNotExists,
                body: $body,
                start: $startTok->start,
                end: $body->end,
            );
        }

        $lp = $this->parser->eat($token, TokenKind::LeftParen);
        [$columns, $constraints, $last] = $this->parseColumnList($token);
        [$options, $end] = $this->parseTableOptions($token, $last->end);

        $body = new ColumnListBody(
            columns: $columns,
            constraints: $constraints,
            options: $options,
            start: $lp->start,
            end: $end,
        );

        return new CreateTable(
            name: $name,
            db: $db,
            temp: $temp,
            ifNotExists: $ifNotExists,
            body: $body,
            start: $startTok->start,
            end: $body->end,
        );
    }

    /**
     * Parses the parenthesized `column-list [COMMA cons-list]`.
     * Columns come first, always comma-separated; commas between table
     * constraints are optional. A column cannot follow a table constraint.
     *
     * @return array{0: list<ColumnDef>, 1: list<TableConstraintInterface>, 2: ColumnDef|TableConstraintInterface}
     *
     * @throws ParseError
     */
    private function parseColumnList(
        #[\SensitiveParameter]
        ?Token &$token,
    ): array {
        $columns = [];
        $constraints = [];
        $seenConstraint = false;

        while (true) {
            if ($this->isTableConstraintStart($token)) {
                $constraint = $this->parseTableConstraint($token);
                $constraints[] = $constraint;
                $last = $constraint;
                $seenConstraint = true;

                if ($token?->kind === TokenKind::Comma) {
                    $this->parser->next($token);
                    continue;
                }

                if (
                    $token?->kind === TokenKind::RightParen
                    || $token === null
                ) {
                    break;
                }

                continue; // comma between table constraints is optional
            }

            if ($seenConstraint) {
                throw $this->parser->error('expected table constraint', $token);
            }

            $column = $this->parseColumnDef($token);
            $columns[] = $column;
            $last = $column;

            if ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                continue;
            }

            break;
        }

        $this->parser->eat($token, TokenKind::RightParen);

        return [$columns, $constraints, $last];
    }

    /**
     * Parses `STRICT` / `WITHOUT ROWID` table options after the closing
     * paren; options are comma-separated.
     *
     * @return array{0: list<string>, 1: int}
     *
     * @throws ParseError
     */
    private function parseTableOptions(
        #[\SensitiveParameter]
        ?Token &$token,
        int $last,
    ): array {
        $options = [];

        while (true) {
            if (
                $token !== null
                && $token->kind === TokenKind::Identifier
                && $token->word() === 'strict'
            ) {
                $consumed = $this->parser->next($token);
                $options[] = 'strict';
                $last = $consumed->end;
            } elseif ($token?->kind === TokenKind::Without) {
                $this->parser->next($token);
                $rowid = $token;

                if (
                    $rowid === null
                    || $rowid->kind !== TokenKind::Identifier
                    || $rowid->word() !== 'rowid'
                ) {
                    throw $this->parser->error(
                        'expected ROWID after WITHOUT',
                        $rowid,
                    );
                }

                $this->parser->next($token);
                $options[] = 'without rowid';
                $last = $rowid->end;
            } else {
                break;
            }

            if ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                continue;
            }

            break;
        }

        return [$options, $last];
    }

    /**
     * Parses `nm [typetoken] [column-constraint {column-constraint}]`.
     *
     * @throws ParseError
     */
    public function parseColumnDef(
        #[\SensitiveParameter]
        ?Token &$token,
    ): ColumnDef {
        $name = $this->parser->parseName($token);

        $type = new TypeName(
            raw: '',
            precision: null,
            scale: null,
            start: $name->end,
            end: $name->end,
        );

        if (
            $token?->kind === TokenKind::Identifier
            || $token?->kind === TokenKind::StringLiteral
        ) {
            $type = $this->parser->parseTypeName($token);
        }

        $constraints = [];

        while (true) {
            $constraint = $this->parseColumnConstraint($token);

            if ($constraint === null) {
                break;
            }

            $constraints[] = $constraint;
        }

        $end = $type->end;

        if ($constraints !== []) {
            $end = $constraints[\count($constraints) - 1]->end;
        }

        return new ColumnDef(
            name: $name,
            type: $type,
            constraints: $constraints,
            start: $name->start,
            end: $end,
        );
    }

    /**
     * Whether the token starts a table constraint.
     */
    private function isTableConstraintStart(
        #[\SensitiveParameter]
        ?Token $token,
    ): bool {
        return (
            $token?->kind === TokenKind::Constraint
            || $token?->kind === TokenKind::Primary
            || $token?->kind === TokenKind::Unique
            || $token?->kind === TokenKind::Check
            || $token?->kind === TokenKind::Foreign
        );
    }

    /**
     * Whether the token starts a column constraint body.
     */
    private function isColumnConstraintStart(
        #[\SensitiveParameter]
        ?Token $token,
    ): bool {
        return (
            $token?->kind === TokenKind::Constraint
            || $token?->kind === TokenKind::Default
            || $token?->kind === TokenKind::Null
            || $token?->kind === TokenKind::Not
            || $token?->kind === TokenKind::Primary
            || $token?->kind === TokenKind::Unique
            || $token?->kind === TokenKind::Check
            || $token?->kind === TokenKind::References
            || $token?->kind === TokenKind::Collate
            || $token?->kind === TokenKind::Generated
            || $token?->kind === TokenKind::As
        );
    }

    /**
     * Parses one column constraint, or null when the constraint list is
     * exhausted. An optional `CONSTRAINT nm` wraps the constraint.
     *
     * @throws ParseError
     */
    private function parseColumnConstraint(
        #[\SensitiveParameter]
        ?Token &$token,
    ): ?ColumnConstraintInterface {
        $start = $token;

        if ($start === null || !$this->isColumnConstraintStart($start)) {
            return null;
        }

        $name = null;

        if ($start->kind === TokenKind::Constraint) {
            $this->parser->next($token);
            $name = $this->parser->parseName($token);
            $start = $token;

            if ($start === null || !$this->isColumnConstraintStart($start)) {
                throw $this->parser->error(
                    'expected column constraint',
                    $start,
                );
            }
        }

        $constraint = $this->parseColumnConstraintBody($token, $start);

        if ($name === null) {
            return $constraint;
        }

        return new ConstraintNamed(
            name: $name,
            constraint: $constraint,
            start: $name->start,
            end: $constraint->end,
        );
    }

    /**
     * Parses the constraint body after an optional `CONSTRAINT nm`.
     *
     * @throws ParseError
     */
    private function parseColumnConstraintBody(
        #[\SensitiveParameter]
        ?Token &$token,
        Token $start,
    ): ColumnConstraintInterface {
        if ($start->kind === TokenKind::Default) {
            return $this->parseDefaultConstraint($token);
        }

        if ($start->kind === TokenKind::Null) {
            $this->parser->next($token);
            $onConflict = $this->parser->insert->parseOnConflict($token);

            return new NullConstraint(
                start: $start->start,
                end: ($onConflict ?? $start)->end,
            );
        }

        if ($start->kind === TokenKind::Not) {
            $next = $this->parser->peekAt(1);

            if (
                !($next?->kind === TokenKind::Null)
                && !($next?->kind === TokenKind::Notnull)
            ) {
                throw $this->parser->error('expected NULL after NOT', $next);
            }

            $this->parser->next($token);
            $notNull = $this->parser->next($token);
            $onConflict = $this->parser->insert->parseOnConflict($token);

            return new NotNullConstraint(
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $notNull)->end,
            );
        }

        if (
            $start->kind === TokenKind::Primary
            && $this->parser->peekAt(1)?->kind === TokenKind::Key
        ) {
            $this->parser->next($token);
            $this->parser->next($token);
            $desc = false;
            $last = $start;

            if ($token?->kind === TokenKind::Desc) {
                $last = $this->parser->next($token);
                $desc = true;
            } elseif ($token?->kind === TokenKind::Asc) {
                $last = $this->parser->next($token);
            }

            $onConflict = $this->parser->insert->parseOnConflict($token);

            if ($onConflict !== null) {
                $last = $onConflict;
            }

            $autoincrement = false;

            if ($token?->kind === TokenKind::Autoincrement) {
                $last = $this->parser->next($token);
                $autoincrement = true;
            }

            return new PrimaryKeyConstraint(
                desc: $desc,
                onConflict: $onConflict,
                autoincrement: $autoincrement,
                start: $start->start,
                end: $last->end,
            );
        }

        if ($start->kind === TokenKind::Unique) {
            $this->parser->next($token);
            $onConflict = $this->parser->insert->parseOnConflict($token);

            return new UniqueConstraint(
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $start)->end,
            );
        }

        if ($start->kind === TokenKind::Check) {
            return $this->parseCheckConstraint($token);
        }

        if ($start->kind === TokenKind::References) {
            $this->parser->next($token);

            return $this->parseForeignKeyTarget($token, $start);
        }

        if ($start->kind === TokenKind::Collate) {
            $this->parser->next($token);
            $collation = $this->parser->parseName($token);

            return new CollateConstraint(
                collation: $collation,
                start: $start->start,
                end: $collation->end,
            );
        }

        if (
            $start->kind === TokenKind::Generated
            || $start->kind === TokenKind::As
        ) {
            return $this->parseGeneratedColumnConstraint($token, $start);
        }

        throw $this->parser->error('expected column constraint', $start);
    }

    /**
     * Parses `DEFAULT` with one of: a parenthesized expression, a signed
     * term, a term, or a bare word (becoming a StringLiteral).
     *
     * @throws ParseError
     */
    private function parseDefaultConstraint(
        #[\SensitiveParameter]
        ?Token &$token,
    ): DefaultConstraint {
        $start = $this->parser->next($token); // DEFAULT

        $value = $this->parser->expression->parseUnary($token);

        // A bare word (single-part path, unquoted) is a string value.
        $bare = null;

        if ($value instanceof DotPath && \count($value->parts) === 1) {
            $first = $value->parts[0];

            if (!$first->quoted) {
                $bare = $first;
            }
        }

        if ($bare !== null) {
            $value = new StringLiteral(
                value: $bare->text,
                start: $bare->start,
                end: $bare->end,
            );
        }

        return new DefaultConstraint(
            value: $value,
            start: $start->start,
            end: $value->end,
        );
    }

    /**
     * Parses `CHECK LP expr RP`.
     *
     * @throws ParseError
     */
    private function parseCheckConstraint(
        #[\SensitiveParameter]
        ?Token &$token,
    ): CheckConstraint {
        $start = $this->parser->next($token); // CHECK
        $this->parser->eat($token, TokenKind::LeftParen);
        $expr = $this->parser->expression->parseExpr($token);
        $last = $this->parser->eat($token, TokenKind::RightParen);

        return new CheckConstraint(
            expr: $expr,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * Parses `[GENERATED ALWAYS] AS LP expr RP [STORED | VIRTUAL]`.
     *
     * @throws ParseError
     */
    private function parseGeneratedColumnConstraint(
        #[\SensitiveParameter]
        ?Token &$token,
        Token $start,
    ): GeneratedColumnConstraint {
        if ($start->kind === TokenKind::Generated) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::Always);
        }

        $this->parser->eat($token, TokenKind::As);
        $this->parser->eat($token, TokenKind::LeftParen);
        $expr = $this->parser->expression->parseExpr($token);
        $last = $this->parser->eat($token, TokenKind::RightParen);

        $stored = false;

        if (
            $token !== null
            && (
                $token->kind === TokenKind::Virtual
                || $token->kind === TokenKind::Identifier
            )
        ) {
            if ($token->kind === TokenKind::Virtual) {
                $consumed = $this->parser->next($token);
                $last = $consumed;
            } elseif ($token->word() === 'stored') {
                $consumed = $this->parser->next($token);
                $last = $consumed;
                $stored = true;
            } else {
                throw $this->parser->error('error in generated column', $token);
            }
        }

        return new GeneratedColumnConstraint(
            expr: $expr,
            stored: $stored,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * Parses the FK target:
     * `nm [DOT nm] [LP nm-list RP] [ref-args] [defer-subclause]`.
     * Called with the current token at the table name (REFERENCES already
     * consumed).
     *
     * @throws ParseError
     */
    private function parseForeignKeyTarget(
        #[\SensitiveParameter]
        ?Token &$token,
        Token $start,
    ): ForeignKeyColumnConstraint {
        $table = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $this->parser->next($token);
            $db = $table;
            $table = $this->parser->parseName($token);
        }

        $refColumns = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);
            $refColumns = $this->parseNameList($token);
            $this->parser->eat($token, TokenKind::RightParen);
        }

        [$match, $onDelete, $onUpdate, $last] = $this->parseRefArgs(
            $token,
            $table->end,
        );
        [$deferrable, $initiallyDeferred, $last] = $this->parseDeferSubclause(
            $token,
            $last,
        );

        return new ForeignKeyColumnConstraint(
            table: $table,
            db: $db,
            refColumns: $refColumns,
            match: $match,
            onDelete: $onDelete,
            onUpdate: $onUpdate,
            deferrable: $deferrable,
            initiallyDeferred: $initiallyDeferred,
            start: $start->start,
            end: $last,
        );
    }

    /**
     * Parses comma-separated names.
     *
     * @return list<Name>
     *
     * @throws ParseError
     */
    private function parseNameList(#[\SensitiveParameter] ?Token &$token): array
    {
        $names = [$this->parser->parseName($token)];

        while ($token?->kind === TokenKind::Comma) {
            $this->parser->next($token);
            $names[] = $this->parser->parseName($token);
        }

        return $names;
    }

    /**
     * Parses `MATCH nm` / `ON INSERT|DELETE|UPDATE ref-action` arguments.
     * ON INSERT is accepted but has no effect.
     *
     * @return array{0: ?Name, 1: ?ForeignKeyAction, 2: ?ForeignKeyAction, 3: int}
     *
     * @throws ParseError
     */
    private function parseRefArgs(
        #[\SensitiveParameter]
        ?Token &$token,
        int $last,
    ): array {
        $match = null;
        $onDelete = null;
        $onUpdate = null;

        while (true) {
            if ($token?->kind === TokenKind::Match) {
                $this->parser->next($token);
                $match = $this->parser->parseName($token);
                $last = $match->end;
                continue;
            }

            if ($token?->kind === TokenKind::On) {
                $this->parser->next($token);
                $what = $this->parser->next($token);

                if ($what->kind === TokenKind::Insert) {
                    $action = $this->parseRefAction($token);
                    $last = $action->end;
                    continue;
                }

                if ($what->kind === TokenKind::Delete) {
                    $onDelete = $this->parseRefAction($token);
                    $last = $onDelete->end;
                    continue;
                }

                if ($what->kind === TokenKind::Update) {
                    $onUpdate = $this->parseRefAction($token);
                    $last = $onUpdate->end;
                    continue;
                }

                throw $this->parser->error(
                    'expected INSERT, DELETE, or UPDATE after ON',
                    $what,
                );
            }

            break;
        }

        return [$match, $onDelete, $onUpdate, $last];
    }

    /**
     * Parses `SET NULL | SET DEFAULT | CASCADE | RESTRICT | NO ACTION`.
     *
     * @throws ParseError
     */
    private function parseRefAction(
        #[\SensitiveParameter]
        ?Token &$token,
    ): ForeignKeyAction {
        if ($token?->kind === TokenKind::Set) {
            $set = $this->parser->next($token);
            $what = $this->parser->next($token);

            if ($what->kind === TokenKind::Null) {
                return new ForeignKeyAction(
                    kind: ForeignKeyActionKind::SetNull,
                    start: $set->start,
                    end: $what->end,
                );
            }

            if ($what->kind === TokenKind::Default) {
                return new ForeignKeyAction(
                    kind: ForeignKeyActionKind::SetDefault,
                    start: $set->start,
                    end: $what->end,
                );
            }

            throw $this->parser->error(
                'expected NULL or DEFAULT after SET',
                $what,
            );
        }

        $first = $this->parser->next($token);

        if ($first->kind === TokenKind::Cascade) {
            return new ForeignKeyAction(
                kind: ForeignKeyActionKind::Cascade,
                start: $first->start,
                end: $first->end,
            );
        }

        if ($first->kind === TokenKind::Restrict) {
            return new ForeignKeyAction(
                kind: ForeignKeyActionKind::Restrict,
                start: $first->start,
                end: $first->end,
            );
        }

        if (
            $first->kind === TokenKind::No
            && $token?->kind === TokenKind::Action
        ) {
            $action = $this->parser->next($token);

            return new ForeignKeyAction(
                kind: ForeignKeyActionKind::NoAction,
                start: $first->start,
                end: $action->end,
            );
        }

        throw $this->parser->error('expected foreign key action', $first);
    }

    /**
     * Parses the optional `DEFERRABLE` / `INITIALLY DEFERRED|IMMEDIATE`
     * subclause following a REFERENCES.
     *
     * @return array{0: bool, 1: bool, 2: int}
     *
     * @throws ParseError
     */
    private function parseDeferSubclause(
        #[\SensitiveParameter]
        ?Token &$token,
        int $last,
    ): array {
        $deferrable = false;
        $initiallyDeferred = false;

        if ($token?->kind === TokenKind::Deferrable) {
            $last = $this->parser->next($token)->end;
            $deferrable = true;
        }

        if ($token?->kind === TokenKind::Initially) {
            $this->parser->next($token);
            $init = $this->parser->next($token);

            if ($init->kind === TokenKind::Deferred) {
                $initiallyDeferred = true;
            } elseif (!($init?->kind === TokenKind::Immediate)) {
                throw $this->parser->error(
                    'expected DEFERRED or IMMEDIATE after INITIALLY',
                    $init,
                );
            }

            $last = $init->end;
        }

        return [$deferrable, $initiallyDeferred, $last];
    }

    /**
     * Parses a table constraint: `[CONSTRAINT nm] …`, including the
     * name-only `CONSTRAINT nm` entry (constraint is null then).
     *
     * @throws ParseError
     */
    private function parseTableConstraint(
        #[\SensitiveParameter]
        ?Token &$token,
    ): TableConstraintInterface {
        $start = $token;

        if ($start === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($start->kind === TokenKind::Constraint) {
            $this->parser->next($token);
            $name = $this->parser->parseName($token);
            $next = $token;

            if (
                $next === null
                || $next->kind === TokenKind::Comma
                || $next->kind === TokenKind::RightParen
                || !$this->isTableConstraintBodyStart($next)
            ) {
                return new ConstraintNamedTable(
                    name: $name,
                    constraint: null,
                    start: $name->start,
                    end: $name->end,
                );
            }

            $constraint = $this->parseTableConstraintBody($token, $next);

            return new ConstraintNamedTable(
                name: $name,
                constraint: $constraint,
                start: $name->start,
                end: $constraint->end,
            );
        }

        return $this->parseTableConstraintBody($token, $start);
    }

    /**
     * Whether the token starts a table constraint body.
     */
    private function isTableConstraintBodyStart(
        #[\SensitiveParameter]
        ?Token $token,
    ): bool {
        return (
            $token?->kind === TokenKind::Primary
            || $token?->kind === TokenKind::Unique
            || $token?->kind === TokenKind::Check
            || $token?->kind === TokenKind::Foreign
        );
    }

    /**
     * Parses a table constraint body: PRIMARY KEY / UNIQUE / CHECK /
     * FOREIGN KEY.
     *
     * @throws ParseError
     */
    private function parseTableConstraintBody(
        #[\SensitiveParameter]
        ?Token &$token,
        Token $start,
    ): TableConstraintInterface {
        if (
            $start->kind === TokenKind::Primary
            && $this->parser->peekAt(1)?->kind === TokenKind::Key
        ) {
            $this->parser->next($token);
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::LeftParen);
            $columns = $this->parseSortNames($token);
            $autoincrement = false;

            if ($token?->kind === TokenKind::Autoincrement) {
                $this->parser->next($token);
                $autoincrement = true;
            }

            $last = $this->parser->eat($token, TokenKind::RightParen);
            $onConflict = $this->parser->insert->parseOnConflict($token);

            return new PrimaryKeyTableConstraint(
                columns: $columns,
                autoincrement: $autoincrement,
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $last)->end,
            );
        }

        if ($start->kind === TokenKind::Unique) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::LeftParen);
            $columns = $this->parseSortNames($token);
            $last = $this->parser->eat($token, TokenKind::RightParen);
            $onConflict = $this->parser->insert->parseOnConflict($token);

            return new UniqueTableConstraint(
                columns: $columns,
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $last)->end,
            );
        }

        if ($start->kind === TokenKind::Check) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::LeftParen);
            $expr = $this->parser->expression->parseExpr($token);
            $last = $this->parser->eat($token, TokenKind::RightParen);
            $onConflict = $this->parser->insert->parseOnConflict($token);

            return new CheckTableConstraint(
                expr: $expr,
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $last)->end,
            );
        }

        if (
            $start->kind === TokenKind::Foreign
            && $this->parser->peekAt(1)?->kind === TokenKind::Key
        ) {
            $this->parser->next($token);
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::LeftParen);
            $columns = $this->parseNameList($token);
            $this->parser->eat($token, TokenKind::RightParen);
            $this->parser->eat($token, TokenKind::References);
            $fk = $this->parseForeignKeyTarget($token, $start);

            return new ForeignKeyTableConstraint(
                columns: $columns,
                table: $fk->table,
                db: $fk->db,
                refColumns: $fk->refColumns,
                match: $fk->match,
                onDelete: $fk->onDelete,
                onUpdate: $fk->onUpdate,
                deferrable: $fk->deferrable,
                initiallyDeferred: $fk->initiallyDeferred,
                start: $start->start,
                end: $fk->end,
            );
        }

        throw $this->parser->error('expected table constraint', $start);
    }

    /**
     * Parses comma-separated DDL sort items: `nm [COLLATE ids] [ASC|DESC]`.
     *
     * @return list<SortItem>
     *
     * @throws ParseError
     */
    public function parseSortNames(#[\SensitiveParameter] ?Token &$token): array
    {
        $items = [$this->parseSortName($token)];

        while ($token?->kind === TokenKind::Comma) {
            $this->parser->next($token);
            $items[] = $this->parseSortName($token);
        }

        return $items;
    }

    /**
     * Parses one DDL sort item: `nm [COLLATE ids] [ASC | DESC]`.
     *
     * @throws ParseError
     */
    private function parseSortName(
        #[\SensitiveParameter]
        ?Token &$token,
    ): SortItem {
        $start = $token;

        if ($start === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $name = $this->parser->parseName($token);
        $last = $name;

        if ($token?->kind === TokenKind::Collate) {
            $this->parser->next($token);
            $collation = $this->parser->parseName($token);
            $name = new CollateExpr(
                expr: $name,
                collation: $collation,
                start: $start->start,
                end: $collation->end,
            );
            $last = $name;
        }

        $order = null;

        if ($token !== null && $token->kind === TokenKind::Asc) {
            $consumed = $this->parser->next($token);
            $last = $consumed;
            $order = SortOrder::Asc;
        } elseif ($token !== null && $token->kind === TokenKind::Desc) {
            $consumed = $this->parser->next($token);
            $last = $consumed;
            $order = SortOrder::Desc;
        }

        return new SortItem(
            expr: $name,
            order: $order,
            nulls: null,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * Parses `INDEXED BY name` | `NOT INDEXED`.
     */
    public function parseIndexHint(
        #[\SensitiveParameter]
        ?Token &$token,
    ): ?IndexHint {
        if ($token?->kind === TokenKind::Indexed) {
            $hintTok = $this->parser->next($token);

            if ($token?->kind === TokenKind::By) {
                $this->parser->next($token);
                $name = $this->parser->parseName($token);

                return new IndexHint(
                    notIndexed: false,
                    name: $name,
                    start: $hintTok->start,
                    end: $name->end,
                );
            }
        } elseif (
            $token?->kind === TokenKind::Not
            && $this->parser->peekAt(1)?->kind === TokenKind::Indexed
        ) {
            $hintTok = $this->parser->next($token);
            $indexedTok = $this->parser->next($token);

            return new IndexHint(
                notIndexed: true,
                name: null,
                start: $hintTok->start,
                end: $indexedTok->end,
            );
        }

        return null;
    }
}
