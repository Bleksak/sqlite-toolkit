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
        ?Token &$token,
        Token $startTok,
    ): StatementInterface {
        $token = $this->parser->next();

        $temp = $token?->kind === TokenKind::Temp;

        if ($temp) {
            $token = $this->parser->next();
        }

        $unique = false;

        if ($token?->kind === TokenKind::Unique) {
            $token = $this->parser->next();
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
        ?Token &$token,
        bool $temp,
        Token $startTok,
    ): CreateView {
        $token = $this->parser->next();

        $ifNotExists = false;

        if ($token?->kind === TokenKind::If) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::Not);
            $token = $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        $columns = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();
            $columns = [];

            while (true) {
                $columns[] = $this->parser->parseName($token);

                if (!($token?->kind === TokenKind::Comma)) {
                    break;
                }

                $token = $this->parser->next();
            }

            $token = $this->parser->eat(TokenKind::RightParen);
        }

        $token = $this->parser->eat(TokenKind::As);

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
        ?Token &$token,
        bool $temp,
        Token $startTok,
    ): CreateTrigger {
        $token = $this->parser->next();

        $ifNotExists = false;

        if ($token?->kind === TokenKind::If) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::Not);
            $token = $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        $timing = null;

        if ($token?->kind === TokenKind::Before) {
            $token = $this->parser->next();
            $timing = TriggerTiming::Before;
        } elseif ($token?->kind === TokenKind::After) {
            $token = $this->parser->next();
            $timing = TriggerTiming::After;
        } elseif ($token?->kind === TokenKind::Instead) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::Of);
            $timing = TriggerTiming::InsteadOf;
        }

        $eventTok = $token;

        if ($eventTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($eventTok->kind === TokenKind::Insert) {
            $token = $this->parser->next();
            $event = new TriggerEvent(
                kind: TriggerEventKind::Insert,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok->kind === TokenKind::Delete) {
            $token = $this->parser->next();
            $event = new TriggerEvent(
                kind: TriggerEventKind::Delete,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok->kind === TokenKind::Update) {
            $token = $this->parser->next();
            $columns = [];
            $end = $eventTok->end;

            if ($token?->kind === TokenKind::Of) {
                $token = $this->parser->next();
                $columns = [$this->parser->parseName($token)];

                while ($token?->kind === TokenKind::Comma) {
                    $token = $this->parser->next();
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

        $token = $this->parser->eat(TokenKind::On);

        $onTable = $this->parser->parseName($token);
        $onTableDb = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $onTableDb = $onTable;
            $onTable = $this->parser->parseName($token);
        }

        $forEachRow = true;

        if ($token?->kind === TokenKind::For) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::Each);
            $token = $this->parser->eat(TokenKind::Row);
        }

        $when = null;

        if ($token?->kind === TokenKind::When) {
            $token = $this->parser->next();
            $when = $this->parser->expression->parseExpr($token);
        }

        $token = $this->parser->eat(TokenKind::Begin);

        $body = [];

        while (!($token?->kind === TokenKind::End)) {
            $body[] = $this->parseTriggerStatement($token);
            $token = $this->parser->eat(TokenKind::Semicolon);
        }

        \assert($token instanceof Token);
        $endTok = $token;
        $token = $this->parser->next();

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
    private function parseTriggerStatement(?Token &$token): StatementInterface
    {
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
    private function rejectTriggerIndexHint(?Token &$token): void
    {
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
    private function parseTriggerUpdate(?Token &$token): Update
    {
        \assert($token instanceof Token);
        $startTok = $token->start;
        $token = $this->parser->next();
        $policy = $this->parser->insert->parseOrConflict($token);
        $table = $this->parser->parseName($token);
        $this->rejectTriggerIndexHint($token);
        $token = $this->parser->eat(TokenKind::Set);
        $sets = $this->parser->update->parseSetItems($token);
        $from = $this->parser->select->parseFrom($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $token = $this->parser->next();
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
    private function parseTriggerInsert(?Token &$token): Insert
    {
        \assert($token instanceof Token);
        $startTok = $token->start;
        $token = $this->parser->next();
        $policy = $this->parser->insert->parseOrConflict($token);
        $token = $this->parser->eat(TokenKind::Into);
        $table = $this->parser->parseName($token);

        $columns = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();
            $columns = [$this->parser->parseName($token)];

            while ($token?->kind === TokenKind::Comma) {
                $token = $this->parser->next();
                $columns[] = $this->parser->parseName($token);
            }

            $token = $this->parser->eat(TokenKind::RightParen);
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
    private function parseTriggerDelete(?Token &$token): Delete
    {
        \assert($token instanceof Token);
        $startTok = $token->start;
        $token = $this->parser->next();
        $token = $this->parser->eat(TokenKind::From);
        $table = $this->parser->parseName($token);
        $this->rejectTriggerIndexHint($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $token = $this->parser->next();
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
            start: $startTok,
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
        ?Token &$token,
        Token $spanStart,
    ): AlterTable {
        $token = $this->parser->next();

        $token = $this->parser->eat(TokenKind::Table);

        $table = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $db = $table;
            $table = $this->parser->parseName($token);
        }

        $actionTok = $token;

        if ($actionTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($actionTok->kind === TokenKind::Rename) {
            $token = $this->parser->next();

            if ($token?->kind === TokenKind::To) {
                $token = $this->parser->next();
                $newName = $this->parser->parseName($token);

                $action = new RenameTableAction(
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            } else {
                $this->skipOptionalColumn($token);
                $oldName = $this->parser->parseName($token);
                $token = $this->parser->eat(TokenKind::To);
                $newName = $this->parser->parseName($token);

                $action = new RenameColumnAction(
                    oldName: $oldName,
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            }
        } elseif ($actionTok->kind === TokenKind::Add) {
            $token = $this->parser->next();

            if ($token?->kind === TokenKind::Constraint) {
                $token = $this->parser->next();
                $name = $this->parser->parseName($token);
                $token = $this->parser->eat(TokenKind::Check);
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
                $token = $this->parser->next();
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
            $token = $this->parser->next();

            if ($token?->kind === TokenKind::Constraint) {
                $token = $this->parser->next();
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
            $token = $this->parser->next();
            $this->skipOptionalColumn($token);
            $column = $this->parser->parseName($token);

            $setTok = $token;

            if ($setTok === null) {
                throw $this->parser->error('unexpected end of input');
            }

            if ($setTok->kind === TokenKind::Set) {
                $token = $this->parser->next();
                $token = $this->parser->eat(TokenKind::Not);
                $token = $this->parser->eat(TokenKind::Null);
                $onConflict = $this->parser->insert->parseOnConflict($token);

                $action = new AlterColumnNullAction(
                    column: $column,
                    notNull: true,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $setTok)->end,
                );
            } elseif ($setTok->kind === TokenKind::Drop) {
                $token = $this->parser->next();
                $token = $this->parser->eat(TokenKind::Not);
                $token = $this->parser->eat(TokenKind::Null);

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
    private function skipOptionalColumn(?Token &$token): void
    {
        if (!($token?->kind === TokenKind::Column)) {
            return;
        }

        $token = $this->parser->next();
    }

    /**
     * Parses `LP expr RP`, returning the expression and the closing token.
     *
     * @return array{0: AbstractExpr, 1: Token}
     *
     * @throws ParseError
     */
    private function parseCheckExpr(?Token &$token): array
    {
        $token = $this->parser->eat(TokenKind::LeftParen);
        $expr = $this->parser->expression->parseExpr($token);
        \assert($token instanceof Token);

        $last = $token;
        $token = $this->parser->eat(TokenKind::RightParen);

        return [$expr, $last];
    }

    public function parseDrop(?Token &$token, Token $spanStart): Drop
    {
        $token = $this->parser->next();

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

        $token = $this->parser->next();

        $ifExists = false;

        if ($token?->kind === TokenKind::If) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::Exists);
            $ifExists = true;
        }

        $name = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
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
        ?Token &$token,
        bool $temp,
        Token $startTok,
    ): CreateVirtualTable {
        $token = $this->parser->next();

        $token = $this->parser->eat(TokenKind::Table);

        $ifNotExists = false;

        if ($token?->kind === TokenKind::If) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::Not);
            $token = $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        $token = $this->parser->eat(TokenKind::Using);

        $module = $this->parser->parseName($token);
        $end = $module->end;

        $args = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();

            while (true) {
                \assert($token instanceof Token);
                $consumed = $token;
                $token = $this->parser->next();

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
        ?Token &$token,
        bool $unique,
        Token $startTok,
    ): CreateIndex {
        $token = $this->parser->next();

        $ifNotExists = false;

        if ($token?->kind === TokenKind::If) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::Not);
            $token = $this->parser->eat(TokenKind::Exists);
            $ifNotExists = true;
        }

        $name = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        $token = $this->parser->eat(TokenKind::On);

        $table = $this->parser->parseName($token);

        $token = $this->parser->eat(TokenKind::LeftParen);
        $columns = $this->parser->createTable->parseSortNames($token);
        \assert($token instanceof Token);

        $rp = $token->end;
        $token = $this->parser->eat(TokenKind::RightParen);

        $where = null;
        $end = $rp;

        if ($token?->kind === TokenKind::Where) {
            $token = $this->parser->next();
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
    public function parseXFullname(?Token &$token): array
    {
        $table = $this->parser->parseName($token);
        $db = null;

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $db = $table;
            $table = $this->parser->parseName($token);
        }

        $alias = null;

        if ($token?->kind === TokenKind::As) {
            $token = $this->parser->next();
            $alias = $this->parser->parseName($token);
        }

        return [$table, $db, $alias];
    }
}
