<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\AddCheckAction;
use Bleksak\SqliteParser\Ast\AddColumnAction;
use Bleksak\SqliteParser\Ast\AlterColumnNullAction;
use Bleksak\SqliteParser\Ast\AlterTable;
use Bleksak\SqliteParser\Ast\CreateIndex;
use Bleksak\SqliteParser\Ast\CreateTrigger;
use Bleksak\SqliteParser\Ast\CreateView;
use Bleksak\SqliteParser\Ast\CreateVirtualTable;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\Drop;
use Bleksak\SqliteParser\Ast\DropColumnAction;
use Bleksak\SqliteParser\Ast\DropConstraintAction;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Ast\Insert;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\RenameColumnAction;
use Bleksak\SqliteParser\Ast\RenameTableAction;
use Bleksak\SqliteParser\Ast\SelectSource;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Ast\Update;
use Bleksak\SqliteParser\Ast\ValuesSource;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * CREATE for non-table objects (VIEW, TRIGGER, VIRTUAL TABLE, INDEX), ALTER TABLE and DROP.
 */
final class CreateParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * Parses a CREATE statement.
     *
     * @throws ParseError
     */
    public function parseCreate(Token $startTok): StatementInterface
    {
        $this->parser->next();

        $temp = $this->parser->current()?->kind === TokenKind::Temp;

        if ($temp) {
            $this->parser->next();
        }

        $unique = false;

        if ($this->parser->current()?->kind === TokenKind::Unique) {
            $this->parser->next();
            $unique = true;
        }

        $token = $this->parser->current();

        if ($token?->kind === TokenKind::Table) {
            return $this->parser->createTable->parseCreateTable(
                $temp,
                $startTok,
            );
        }

        if ($token?->kind === TokenKind::Virtual) {
            return $this->parseCreateVirtualTable($temp, $startTok);
        }

        if ($token?->kind === TokenKind::Index) {
            if ($temp) {
                throw $this->parser->error('INDEX cannot be TEMP', $token);
            }

            return $this->parseCreateIndex($unique, $startTok);
        }

        if ($token?->kind === TokenKind::View) {
            return $this->parseCreateView($temp, $startTok);
        }

        if ($token?->kind === TokenKind::Trigger) {
            return $this->parseCreateTrigger($temp, $startTok);
        }

        throw $this->parser->error(
            'expected TABLE, VIRTUAL TABLE, INDEX, VIEW, or TRIGGER after CREATE',
            $token,
        );
    }

    /**
     * Parses `VIEW [IF NOT EXISTS] fullname [LP nm {COMMA nm} RP] AS select`.
     * Column names are bare names; COLLATE / ASC / DESC are rejected.
     *
     * @throws ParseError
     */
    private function parseCreateView(bool $temp, Token $startTok): CreateView
    {
        $this->parser->next();

        $ifNotExists = false;

        if ($this->parser->current()?->kind === TokenKind::If) {
            $this->parser->next();
            $this->parser->eat(TokenKind::Not);
            $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName();
        $db = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName();
        }

        $columns = [];

        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $this->parser->next();
            $columns = [];

            while (true) {
                $columns[] = $this->parser->parseName();

                if (!($this->parser->current()?->kind === TokenKind::Comma)) {
                    break;
                }

                $this->parser->next();
            }

            $this->parser->eat(TokenKind::RightParen);
        }

        $this->parser->eat(TokenKind::As);

        $select = $this->parser->select->parseSelect();

        return new CreateView(
            db: $db,
            name: $name,
            temp: $temp,
            ifNotExists: $ifNotExists,
            columns: $columns,
            select: $select,
            start: $startTok->start,
            end: $select->end,
        );
    }

    /**
     * Parses
     * `TRIGGER [IF NOT EXISTS] fullname [BEFORE | AFTER | INSTEAD OF]
     * trigger-event ON fullname [FOR EACH ROW] [WHEN expr]
     * BEGIN trigger-statement SEMI {trigger-statement SEMI} END`.
     * Body statements are restricted (see parseTriggerStatement).
     *
     * @throws ParseError
     */
    private function parseCreateTrigger(
        bool $temp,
        Token $startTok,
    ): CreateTrigger {
        $this->parser->next();

        $ifNotExists = false;

        if ($this->parser->current()?->kind === TokenKind::If) {
            $this->parser->next();
            $this->parser->eat(TokenKind::Not);
            $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName();
        $db = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName();
        }

        $timing = null;

        if ($this->parser->current()?->kind === TokenKind::Before) {
            $this->parser->next();
            $timing = TriggerTiming::Before;
        } elseif ($this->parser->current()?->kind === TokenKind::After) {
            $this->parser->next();
            $timing = TriggerTiming::After;
        } elseif ($this->parser->current()?->kind === TokenKind::Instead) {
            $this->parser->next();
            $this->parser->eat(TokenKind::Of);
            $timing = TriggerTiming::InsteadOf;
        }

        $eventTok = $this->parser->current();

        if ($eventTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($eventTok->kind === TokenKind::Insert) {
            $this->parser->next();
            $event = new TriggerEvent(
                kind: TriggerEventKind::Insert,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok->kind === TokenKind::Delete) {
            $this->parser->next();
            $event = new TriggerEvent(
                kind: TriggerEventKind::Delete,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok->kind === TokenKind::Update) {
            $this->parser->next();
            $columns = [];
            $end = $eventTok->end;

            if ($this->parser->current()?->kind === TokenKind::Of) {
                $this->parser->next();
                $columns = [$this->parser->parseName()];

                while ($this->parser->current()?->kind === TokenKind::Comma) {
                    $this->parser->next();
                    $columns[] = $this->parser->parseName();
                }

                $end = $columns[\count($columns) - 1]->end;
            }

            $event = new TriggerEvent(
                kind: TriggerEventKind::Update,
                columns: $columns,
                start: $eventTok->start,
                end: $end,
            );
        } else {
            throw $this->parser->error(
                'expected INSERT, DELETE, or UPDATE for the trigger event',
                $eventTok,
            );
        }

        $this->parser->eat(TokenKind::On);

        $onTable = $this->parser->parseName();
        $onTableDb = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $onTableDb = $onTable;
            $onTable = $this->parser->parseName();
        }

        $forEachRow = true;

        if ($this->parser->current()?->kind === TokenKind::For) {
            $this->parser->next();
            $this->parser->eat(TokenKind::Each);
            $this->parser->eat(TokenKind::Row);
        }

        $when = null;

        if ($this->parser->current()?->kind === TokenKind::When) {
            $this->parser->next();
            $when = $this->parser->expression->parseExpr();
        }

        $this->parser->eat(TokenKind::Begin);

        $body = [];

        while (!($this->parser->current()?->kind === TokenKind::End)) {
            $body[] = $this->parseTriggerStatement();
            $this->parser->eat(TokenKind::Semicolon);
        }

        $endTok = $this->parser->take();

        if ($body === []) {
            throw $this->parser->error(
                'expected at least one statement in the trigger body',
                $endTok,
            );
        }

        return new CreateTrigger(
            db: $db,
            name: $name,
            temp: $temp,
            ifNotExists: $ifNotExists,
            timing: $timing,
            event: $event,
            onTable: $onTable,
            onTableDb: $onTableDb,
            forEachRow: $forEachRow,
            when: $when,
            body: $body,
            start: $startTok->start,
            end: $endTok->end,
        );
    }

    /**
     * Parses one restricted statement inside a trigger body:
     * UPDATE, INSERT, DELETE, or SELECT.
     *
     * @throws ParseError
     */
    private function parseTriggerStatement(): StatementInterface
    {
        $token = $this->parser->current();

        if ($token?->kind === TokenKind::Update) {
            return $this->parseTriggerUpdate();
        }

        if ($token?->kind === TokenKind::Insert) {
            return $this->parseTriggerInsert();
        }

        if ($token?->kind === TokenKind::Delete) {
            return $this->parseTriggerDelete();
        }

        return $this->parser->select->parseSelect();
    }

    /**
     * Trigger bodies reject `INDEXED BY` / `NOT INDEXED` (reference:
     * "the INDEXED BY clause is not allowed on UPDATE or DELETE
     * statements in triggers").
     *
     * @throws ParseError
     */
    private function rejectTriggerIndexHint(): void
    {
        $token = $this->parser->current();

        if (
            $token?->kind === TokenKind::Indexed
            || $token?->kind === TokenKind::Not
            && $this->parser->peekAt(1)?->kind === TokenKind::Indexed
        ) {
            throw $this->parser->error(
                'INDEXED BY is not allowed in a trigger body',
                $token,
            );
        }
    }

    /**
     * Parses `UPDATE [or-conflict] nm SET set-list [FROM seltab] [WHERE expr]`
     * for a trigger body: no alias, no index hint, no RETURNING.
     *
     * @throws ParseError
     */
    private function parseTriggerUpdate(): Update
    {
        $startTok = $this->parser->take()->start;
        $policy = $this->parser->insert->parseOrConflict();
        $table = $this->parser->parseName();
        $this->rejectTriggerIndexHint();
        $this->parser->eat(TokenKind::Set);
        $sets = $this->parser->update->parseSetItems();
        $from = $this->parser->select->parseFrom();
        $where = null;

        if ($this->parser->current()?->kind === TokenKind::Where) {
            $this->parser->next();
            $where = $this->parser->expression->parseExpr();
        }

        $end = $sets[\count($sets) - 1]->end;

        if ($from !== []) {
            $end = $from[\count($from) - 1]->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        return new Update(
            ctes: [],
            table: $table,
            db: null,
            alias: null,
            policy: $policy,
            indexHint: null,
            sets: $sets,
            from: $from,
            where: $where,
            returning: [],
            start: $startTok,
            end: $end,
        );
    }

    /**
     * Parses `INSERT [or-conflict] INTO nm [LP nm {COMMA nm} RP] select upsert`
     * for a trigger body: unqualified table, select/VALUES source only
     * (DEFAULT VALUES is a syntax error), no RETURNING.
     *
     * @throws ParseError
     */
    private function parseTriggerInsert(): Insert
    {
        $startTok = $this->parser->take()->start;
        $policy = $this->parser->insert->parseOrConflict();
        $this->parser->eat(TokenKind::Into);
        $table = $this->parser->parseName();

        $columns = [];

        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $this->parser->next();
            $columns = [$this->parser->parseName()];

            while ($this->parser->current()?->kind === TokenKind::Comma) {
                $this->parser->next();
                $columns[] = $this->parser->parseName();
            }

            $this->parser->eat(TokenKind::RightParen);
        }

        if ($this->parser->current()?->kind === TokenKind::Values) {
            $values = $this->parser->select->parseValues();
            $source = new ValuesSource(
                rows: $values->rows,
                start: $values->start,
                end: $values->end,
            );
        } else {
            $select = $this->parser->select->parseSelect();
            $source = new SelectSource(
                select: $select,
                start: $select->start,
                end: $select->end,
            );
        }

        $upserts = [];

        while ($this->parser->current()?->kind === TokenKind::On) {
            $upserts[] = $this->parser->insert->parseUpsert();
        }

        $end = $source->end;

        if ($upserts !== []) {
            $end = $upserts[\count($upserts) - 1]->end;
        }

        return new Insert(
            ctes: [],
            table: $table,
            db: null,
            alias: null,
            policy: $policy,
            columns: $columns,
            source: $source,
            upserts: $upserts,
            returning: [],
            start: $startTok,
            end: $end,
        );
    }

    /**
     * Parses `DELETE FROM nm [WHERE expr]` for a trigger body:
     * no alias, no index hint, no RETURNING.
     *
     * @throws ParseError
     */
    private function parseTriggerDelete(): Delete
    {
        $startTok = $this->parser->take()->start;
        $this->parser->eat(TokenKind::From);
        $table = $this->parser->parseName();
        $this->rejectTriggerIndexHint();
        $where = null;

        if ($this->parser->current()?->kind === TokenKind::Where) {
            $this->parser->next();
            $where = $this->parser->expression->parseExpr();
        }

        $end = $table->end;

        if ($where !== null) {
            $end = $where->end;
        }

        return new Delete(
            ctes: [],
            table: $table,
            db: null,
            alias: null,
            indexHint: null,
            where: $where,
            returning: [],
            start: $startTok,
            end: $end,
        );
    }

    /**
     * Parses an ALTER TABLE statement with one of its nine actions.
     *
     * @throws ParseError
     */
    public function parseAlterTable(Token $spanStart): AlterTable
    {
        $this->parser->next();

        $this->parser->eat(TokenKind::Table);

        $table = $this->parser->parseName();
        $db = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $db = $table;
            $table = $this->parser->parseName();
        }

        $actionTok = $this->parser->current();

        if ($actionTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($actionTok->kind === TokenKind::Rename) {
            $this->parser->next();

            if ($this->parser->current()?->kind === TokenKind::To) {
                $this->parser->next();
                $newName = $this->parser->parseName();

                $action = new RenameTableAction(
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            } else {
                $this->skipOptionalColumn();
                $oldName = $this->parser->parseName();
                $this->parser->eat(TokenKind::To);
                $newName = $this->parser->parseName();

                $action = new RenameColumnAction(
                    oldName: $oldName,
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            }
        } elseif ($actionTok->kind === TokenKind::Add) {
            $this->parser->next();

            if ($this->parser->current()?->kind === TokenKind::Constraint) {
                $this->parser->next();
                $name = $this->parser->parseName();
                $this->parser->eat(TokenKind::Check);
                [$expr, $last] = $this->parseCheckExpr();
                $onConflict = $this->parser->insert->parseOnConflict();

                $action = new AddCheckAction(
                    name: $name,
                    expr: $expr,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $last)->end,
                );
            } elseif ($this->parser->current()?->kind === TokenKind::Check) {
                $this->parser->next();
                [$expr, $last] = $this->parseCheckExpr();
                $onConflict = $this->parser->insert->parseOnConflict();

                $action = new AddCheckAction(
                    name: null,
                    expr: $expr,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $last)->end,
                );
            } else {
                $this->skipOptionalColumn();
                $column = $this->parser->createTable->parseColumnDef();

                $action = new AddColumnAction(
                    column: $column,
                    start: $actionTok->start,
                    end: $column->end,
                );
            }
        } elseif ($actionTok->kind === TokenKind::Drop) {
            $this->parser->next();

            if ($this->parser->current()?->kind === TokenKind::Constraint) {
                $this->parser->next();
                $name = $this->parser->parseName();

                $action = new DropConstraintAction(
                    name: $name,
                    start: $actionTok->start,
                    end: $name->end,
                );
            } else {
                $this->skipOptionalColumn();
                $column = $this->parser->parseName();

                $action = new DropColumnAction(
                    column: $column,
                    start: $actionTok->start,
                    end: $column->end,
                );
            }
        } elseif ($actionTok->kind === TokenKind::Alter) {
            $this->parser->next();
            $this->skipOptionalColumn();
            $column = $this->parser->parseName();

            $setTok = $this->parser->current();

            if ($setTok === null) {
                throw $this->parser->error('unexpected end of input');
            }

            if ($setTok->kind === TokenKind::Set) {
                $this->parser->next();
                $this->parser->eat(TokenKind::Not);
                $this->parser->eat(TokenKind::Null);
                $onConflict = $this->parser->insert->parseOnConflict();

                $action = new AlterColumnNullAction(
                    column: $column,
                    notNull: true,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $setTok)->end,
                );
            } elseif ($setTok->kind === TokenKind::Drop) {
                $this->parser->next();
                $this->parser->eat(TokenKind::Not);
                $this->parser->eat(TokenKind::Null);

                $action = new AlterColumnNullAction(
                    column: $column,
                    notNull: false,
                    onConflict: null,
                    start: $actionTok->start,
                    end: $setTok->end,
                );
            } else {
                throw $this->parser->error(
                    'expected SET NOT NULL or DROP NOT NULL',
                    $setTok,
                );
            }
        } else {
            throw $this->parser->error(
                'expected an ALTER TABLE action',
                $actionTok,
            );
        }

        return new AlterTable(
            table: $table,
            db: $db,
            action: $action,
            start: $spanStart->start,
            end: $action->end,
        );
    }

    /**
     * Consumes the optional COLUMN keyword where the grammar allows it.
     *
     * @throws ParseError
     */
    private function skipOptionalColumn(): void
    {
        if (!($this->parser->current()?->kind === TokenKind::Column)) {
            return;
        }

        $this->parser->next();
    }

    /**
     * Parses `LP expr RP`, returning the expression and the closing token.
     *
     * @return array{0: AbstractExpr, 1: Token}
     *
     * @throws ParseError
     */
    private function parseCheckExpr(): array
    {
        $this->parser->eat(TokenKind::LeftParen);
        $expr = $this->parser->expression->parseExpr();

        $last = $this->parser->eat(TokenKind::RightParen);

        return [$expr, $last];
    }

    public function parseDrop(Token $spanStart): Drop
    {
        $this->parser->next();

        $token = $this->parser->current();

        $kind = match (true) {
            $token?->kind === TokenKind::Table => DropKind::Table,
            $token?->kind === TokenKind::Index => DropKind::Index,
            $token?->kind === TokenKind::View => DropKind::View,
            $token?->kind === TokenKind::Trigger => DropKind::Trigger,
            default => throw $this->parser->error(
                'expected TABLE, INDEX, VIEW, or TRIGGER after DROP',
                $token,
            ),
        };

        $this->parser->next();

        $ifExists = false;

        if ($this->parser->current()?->kind === TokenKind::If) {
            $this->parser->next();
            $this->parser->eat(TokenKind::Exists);
            $ifExists = true;
        }

        $name = $this->parser->parseName();
        $db = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName();
        }

        return new Drop(
            kind: $kind,
            name: $name,
            db: $db,
            ifExists: $ifExists,
            start: $spanStart->start,
            end: $name->end,
        );
    }

    /**
     * Parses `VIRTUAL TABLE [IF NOT EXISTS] fullname USING module [(args)]`.
     * The module argument list is stored as an opaque token stream.
     *
     * @throws ParseError
     */
    private function parseCreateVirtualTable(
        bool $temp,
        Token $startTok,
    ): CreateVirtualTable {
        $this->parser->next();

        $this->parser->eat(TokenKind::Table);

        $ifNotExists = false;

        if ($this->parser->current()?->kind === TokenKind::If) {
            $this->parser->next();
            $this->parser->eat(TokenKind::Not);
            $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName();
        $db = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName();
        }

        $this->parser->eat(TokenKind::Using);

        $module = $this->parser->parseName();
        $end = $module->end;

        $args = [];

        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $this->parser->next();

            while (true) {
                $consumed = $this->parser->take();

                if ($consumed->kind === TokenKind::RightParen) {
                    $end = $consumed->end;
                    break;
                }

                $args[] = $consumed;
            }
        }

        return new CreateVirtualTable(
            db: $db,
            name: $name,
            temp: $temp,
            ifNotExists: $ifNotExists,
            module: $module,
            args: $args,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `INDEX [IF NOT EXISTS] nm [DOT nm] ON nm LP sort-list RP
     * [WHERE expr]`.
     *
     * @throws ParseError
     */
    private function parseCreateIndex(
        bool $unique,
        Token $startTok,
    ): CreateIndex {
        $this->parser->next();

        $ifNotExists = false;

        if ($this->parser->current()?->kind === TokenKind::If) {
            $this->parser->next();
            $this->parser->eat(TokenKind::Not);
            $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName();
        $db = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName();
        }

        $this->parser->eat(TokenKind::On);

        $table = $this->parser->parseName();

        $this->parser->eat(TokenKind::LeftParen);
        $columns = $this->parser->createTable->parseSortNames();

        $rp = $this->parser->eat(TokenKind::RightParen)->end;

        $where = null;
        $end = $rp;

        if ($this->parser->current()?->kind === TokenKind::Where) {
            $this->parser->next();
            $where = $this->parser->expression->parseExpr();
            $end = $where->end;
        }

        return new CreateIndex(
            db: $db,
            name: $name,
            unique: $unique,
            ifNotExists: $ifNotExists,
            table: $table,
            columns: $columns,
            where: $where,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `nm [DOT nm] [AS nm]`.
     *
     * @return array{0: Name, 1: ?Name, 2: ?Name} table, db, alias
     */
    public function parseXFullname(): array
    {
        $table = $this->parser->parseName();
        $db = null;

        if ($this->parser->current()?->kind === TokenKind::Dot) {
            $this->parser->next();
            $db = $table;
            $table = $this->parser->parseName();
        }

        $alias = null;

        if ($this->parser->current()?->kind === TokenKind::As) {
            $this->parser->next();
            $alias = $this->parser->parseName();
        }

        return [$table, $db, $alias];
    }
}
