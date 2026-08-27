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
    public function parseCreate(
        #[\SensitiveParameter]
        ?Token &$token,
        Token $startTok,
    ): StatementInterface {
        $this->parser->next($token); // CREATE

        $temp = $token?->kind === TokenKind::Temp;

        if ($temp) {
            $this->parser->next($token);
        }

        $unique = false;

        if ($token?->kind === TokenKind::Unique) {
            $this->parser->next($token);
            $unique = true;
        }

        if ($token?->kind === TokenKind::Table) {
            return $this->parser->createTable->parseCreateTable(
                $token,
                $temp,
                $startTok,
            );
        }

        if ($token?->kind === TokenKind::Virtual) {
            return $this->parseCreateVirtualTable($token, $temp, $startTok);
        }

        if ($token?->kind === TokenKind::Index) {
            if ($temp) {
                throw $this->parser->error('INDEX cannot be TEMP', $token);
            }

            return $this->parseCreateIndex($token, $unique, $startTok);
        }

        if ($token?->kind === TokenKind::View) {
            return $this->parseCreateView($token, $temp, $startTok);
        }

        if ($token?->kind === TokenKind::Trigger) {
            return $this->parseCreateTrigger($token, $temp, $startTok);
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
    private function parseCreateView(
        #[\SensitiveParameter]
        ?Token &$token,
        bool $temp,
        Token $startTok,
    ): CreateView {
        $this->parser->next($token); // VIEW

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

        $columns = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);
            $columns = [];

            while (true) {
                $columns[] = $this->parser->parseName($token);

                if (!($token?->kind === TokenKind::Comma)) {
                    break;
                }

                $this->parser->next($token);
            }

            $this->parser->eat($token, TokenKind::RightParen);
        }

        $this->parser->eat($token, TokenKind::As);

        $select = $this->parser->select->parseSelect($token);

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
        #[\SensitiveParameter]
        ?Token &$token,
        bool $temp,
        Token $startTok,
    ): CreateTrigger {
        $this->parser->next($token); // TRIGGER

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

        $timing = null;

        if ($token?->kind === TokenKind::Before) {
            $this->parser->next($token);
            $timing = TriggerTiming::Before;
        } elseif ($token?->kind === TokenKind::After) {
            $this->parser->next($token);
            $timing = TriggerTiming::After;
        } elseif ($token?->kind === TokenKind::Instead) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::Of);
            $timing = TriggerTiming::InsteadOf;
        }

        $eventTok = $token;

        if ($eventTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($eventTok->kind === TokenKind::Insert) {
            $this->parser->next($token);
            $event = new TriggerEvent(
                kind: TriggerEventKind::Insert,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok->kind === TokenKind::Delete) {
            $this->parser->next($token);
            $event = new TriggerEvent(
                kind: TriggerEventKind::Delete,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok->kind === TokenKind::Update) {
            $this->parser->next($token);
            $columns = [];
            $end = $eventTok->end;

            if ($token?->kind === TokenKind::Of) {
                $this->parser->next($token);
                $columns = [$this->parser->parseName($token)];

                while ($token?->kind === TokenKind::Comma) {
                    $this->parser->next($token);
                    $columns[] = $this->parser->parseName($token);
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

        $this->parser->eat($token, TokenKind::On);

        $onTable = $this->parser->parseName($token);
        $onTableDb = null;

        if ($token?->kind === TokenKind::Dot) {
            $this->parser->next($token);
            $onTableDb = $onTable;
            $onTable = $this->parser->parseName($token);
        }

        $forEachRow = true;

        if ($token?->kind === TokenKind::For) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::Each);
            $this->parser->eat($token, TokenKind::Row);
        }

        $when = null;

        if ($token?->kind === TokenKind::When) {
            $this->parser->next($token);
            $when = $this->parser->expression->parseExpr($token);
        }

        $this->parser->eat($token, TokenKind::Begin);

        $body = [];

        while (!($token?->kind === TokenKind::End)) {
            $body[] = $this->parseTriggerStatement($token);
            $this->parser->eat($token, TokenKind::Semicolon);
        }

        $endTok = $this->parser->next($token); // END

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
    private function parseTriggerStatement(
        #[\SensitiveParameter]
        ?Token &$token,
    ): StatementInterface {
        if ($token?->kind === TokenKind::Update) {
            return $this->parseTriggerUpdate($token);
        }

        if ($token?->kind === TokenKind::Insert) {
            return $this->parseTriggerInsert($token);
        }

        if ($token?->kind === TokenKind::Delete) {
            return $this->parseTriggerDelete($token);
        }

        return $this->parser->select->parseSelect($token);
    }

    /**
     * Trigger bodies reject `INDEXED BY` / `NOT INDEXED` (reference:
     * "the INDEXED BY clause is not allowed on UPDATE or DELETE
     * statements in triggers").
     *
     * @throws ParseError
     */
    private function rejectTriggerIndexHint(
        #[\SensitiveParameter]
        ?Token &$token,
    ): void {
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
    private function parseTriggerUpdate(
        #[\SensitiveParameter]
        ?Token &$token,
    ): Update {
        $startTok = $this->parser->next($token); // UPDATE
        $policy = $this->parser->insert->parseOrConflict($token);
        $table = $this->parser->parseName($token);
        $this->rejectTriggerIndexHint($token);
        $this->parser->eat($token, TokenKind::Set);
        $sets = $this->parser->update->parseSetItems($token);
        $from = $this->parser->select->parseFrom($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $this->parser->next($token);
            $where = $this->parser->expression->parseExpr($token);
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
            start: $startTok->start,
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
    private function parseTriggerInsert(
        #[\SensitiveParameter]
        ?Token &$token,
    ): Insert {
        $startTok = $this->parser->next($token); // INSERT
        $policy = $this->parser->insert->parseOrConflict($token);
        $this->parser->eat($token, TokenKind::Into);
        $table = $this->parser->parseName($token);

        $columns = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);
            $columns = [$this->parser->parseName($token)];

            while ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                $columns[] = $this->parser->parseName($token);
            }

            $this->parser->eat($token, TokenKind::RightParen);
        }

        if ($token?->kind === TokenKind::Values) {
            $values = $this->parser->select->parseValues($token);
            $source = new ValuesSource(
                rows: $values->rows,
                start: $values->start,
                end: $values->end,
            );
        } else {
            $select = $this->parser->select->parseSelect($token);
            $source = new SelectSource(
                select: $select,
                start: $select->start,
                end: $select->end,
            );
        }

        $upserts = [];

        while ($token?->kind === TokenKind::On) {
            $upserts[] = $this->parser->insert->parseUpsert($token);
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
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `DELETE FROM nm [WHERE expr]` for a trigger body:
     * no alias, no index hint, no RETURNING.
     *
     * @throws ParseError
     */
    private function parseTriggerDelete(
        #[\SensitiveParameter]
        ?Token &$token,
    ): Delete {
        $startTok = $this->parser->next($token); // DELETE
        $this->parser->eat($token, TokenKind::From);
        $table = $this->parser->parseName($token);
        $this->rejectTriggerIndexHint($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $this->parser->next($token);
            $where = $this->parser->expression->parseExpr($token);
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
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `DROP {TABLE|INDEX|VIEW|TRIGGER} [IF EXISTS] nm`.
     *
     * @throws ParseError
     */
    /**
     * Parses an ALTER TABLE statement with one of its nine actions.
     *
     * @throws ParseError
     */
    public function parseAlterTable(
        #[\SensitiveParameter]
        ?Token &$token,
        Token $spanStart,
    ): AlterTable {
        $this->parser->next($token); // ALTER

        $this->parser->eat($token, TokenKind::Table);

        $table = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $this->parser->next($token);
            $db = $table;
            $table = $this->parser->parseName($token);
        }

        $actionTok = $token;

        if ($actionTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($actionTok->kind === TokenKind::Rename) {
            $this->parser->next($token); // RENAME

            if ($token?->kind === TokenKind::To) {
                $this->parser->next($token);
                $newName = $this->parser->parseName($token);

                $action = new RenameTableAction(
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            } else {
                $this->skipOptionalColumn($token);
                $oldName = $this->parser->parseName($token);
                $this->parser->eat($token, TokenKind::To);
                $newName = $this->parser->parseName($token);

                $action = new RenameColumnAction(
                    oldName: $oldName,
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            }
        } elseif ($actionTok->kind === TokenKind::Add) {
            $this->parser->next($token); // ADD

            if ($token?->kind === TokenKind::Constraint) {
                $this->parser->next($token);
                $name = $this->parser->parseName($token);
                $this->parser->eat($token, TokenKind::Check);
                [$expr, $last] = $this->parseCheckExpr($token);
                $onConflict = $this->parser->insert->parseOnConflict($token);

                $action = new AddCheckAction(
                    name: $name,
                    expr: $expr,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $last)->end,
                );
            } elseif ($token?->kind === TokenKind::Check) {
                $this->parser->next($token);
                [$expr, $last] = $this->parseCheckExpr($token);
                $onConflict = $this->parser->insert->parseOnConflict($token);

                $action = new AddCheckAction(
                    name: null,
                    expr: $expr,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $last)->end,
                );
            } else {
                $this->skipOptionalColumn($token);
                $column = $this->parser->createTable->parseColumnDef($token);

                $action = new AddColumnAction(
                    column: $column,
                    start: $actionTok->start,
                    end: $column->end,
                );
            }
        } elseif ($actionTok->kind === TokenKind::Drop) {
            $this->parser->next($token); // DROP

            if ($token?->kind === TokenKind::Constraint) {
                $this->parser->next($token);
                $name = $this->parser->parseName($token);

                $action = new DropConstraintAction(
                    name: $name,
                    start: $actionTok->start,
                    end: $name->end,
                );
            } else {
                $this->skipOptionalColumn($token);
                $column = $this->parser->parseName($token);

                $action = new DropColumnAction(
                    column: $column,
                    start: $actionTok->start,
                    end: $column->end,
                );
            }
        } elseif ($actionTok->kind === TokenKind::Alter) {
            $this->parser->next($token); // ALTER
            $this->skipOptionalColumn($token);
            $column = $this->parser->parseName($token);

            $setTok = $token;

            if ($setTok === null) {
                throw $this->parser->error('unexpected end of input');
            }

            if ($setTok->kind === TokenKind::Set) {
                $this->parser->next($token); // SET
                $this->parser->eat($token, TokenKind::Not);
                $this->parser->eat($token, TokenKind::Null);
                $onConflict = $this->parser->insert->parseOnConflict($token);

                $action = new AlterColumnNullAction(
                    column: $column,
                    notNull: true,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $setTok)->end,
                );
            } elseif ($setTok->kind === TokenKind::Drop) {
                $this->parser->next($token); // DROP
                $this->parser->eat($token, TokenKind::Not);
                $this->parser->eat($token, TokenKind::Null);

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
    private function skipOptionalColumn(
        #[\SensitiveParameter]
        ?Token &$token,
    ): void {
        if (!($token?->kind === TokenKind::Column)) {
            return;
        }

        $this->parser->next($token);
    }

    /**
     * Parses `LP expr RP`, returning the expression and the closing token.
     *
     * @return array{0: AbstractExpr, 1: Token}
     *
     * @throws ParseError
     */
    private function parseCheckExpr(
        #[\SensitiveParameter]
        ?Token &$token,
    ): array {
        $this->parser->eat($token, TokenKind::LeftParen);
        $expr = $this->parser->expression->parseExpr($token);
        $last = $this->parser->eat($token, TokenKind::RightParen);

        return [$expr, $last];
    }

    public function parseDrop(
        #[\SensitiveParameter]
        ?Token &$token,
        Token $spanStart,
    ): Drop {
        $this->parser->next($token); // DROP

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

        $this->parser->next($token); // kind keyword

        $ifExists = false;

        if ($token?->kind === TokenKind::If) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::Exists);
            $ifExists = true;
        }

        $name = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $this->parser->next($token);
            $db = $name;
            $name = $this->parser->parseName($token);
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
        #[\SensitiveParameter]
        ?Token &$token,
        bool $temp,
        Token $startTok,
    ): CreateVirtualTable {
        $this->parser->next($token); // VIRTUAL

        $this->parser->eat($token, TokenKind::Table);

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

        $this->parser->eat($token, TokenKind::Using);

        $module = $this->parser->parseName($token);
        $end = $module->end;

        $args = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);

            while (true) {
                $consumed = $this->parser->next($token);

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
        #[\SensitiveParameter]
        ?Token &$token,
        bool $unique,
        Token $startTok,
    ): CreateIndex {
        $this->parser->next($token); // INDEX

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

        $this->parser->eat($token, TokenKind::On);

        $table = $this->parser->parseName($token);

        $this->parser->eat($token, TokenKind::LeftParen);
        $columns = $this->parser->createTable->parseSortNames($token);
        $rp = $this->parser->eat($token, TokenKind::RightParen);

        $where = null;
        $end = $rp->end;

        if ($token?->kind === TokenKind::Where) {
            $this->parser->next($token);
            $where = $this->parser->expression->parseExpr($token);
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
    public function parseXFullname(#[\SensitiveParameter] ?Token &$token): array
    {
        $table = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $this->parser->next($token);
            $db = $table;
            $table = $this->parser->parseName($token);
        }

        $alias = null;

        if ($token?->kind === TokenKind::As) {
            $this->parser->next($token);
            $alias = $this->parser->parseName($token);
        }

        return [$table, $db, $alias];
    }
}
