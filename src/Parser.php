<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\AlterTable;
use Bleksak\SqliteParser\Ast\Analyze;
use Bleksak\SqliteParser\Ast\Attach;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\ColumnDef;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\Drop;
use Bleksak\SqliteParser\Ast\Explain;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Ast\Insert;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\Reindex;
use Bleksak\SqliteParser\Ast\ReleaseSavepoint;
use Bleksak\SqliteParser\Ast\RollbackTo;
use Bleksak\SqliteParser\Ast\Savepoint;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\TypeName;
use Bleksak\SqliteParser\Ast\Update;
use Bleksak\SqliteParser\Ast\Upsert;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\Ast\Values;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Ast\WindowSpec;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token;

final class Parser
{
    /** @var list<Token> */
    private array $tokens = [];

    private int $pos = 0;

    private string $sql = '';

    /** @var list<Parameter> */
    private array $seenParameters = [];

    /**
     * Named parameters by prefix.name, for first-appearance dedupe.
     *
     * @var array<string, Parameter>
     */
    private array $parameterMap = [];

    private ExpressionParser $expression;
    private WindowParser $window;
    private SelectParser $select;
    private CreateParser $create;
    private CreateTableParser $createTable;
    private InsertParser $insert;
    private UpdateParser $update;
    private DeleteParser $delete;
    private AdminParser $admin;

    public function __construct()
    {
        $this->expression = new ExpressionParser($this);
        $this->window = new WindowParser($this);
        $this->select = new SelectParser($this);
        $this->create = new CreateParser($this);
        $this->createTable = new CreateTableParser($this);
        $this->insert = new InsertParser($this);
        $this->update = new UpdateParser($this);
        $this->delete = new DeleteParser($this);
        $this->admin = new AdminParser($this);
    }

    /**
     * Parses a single command. The trailing semicolon is optional and is
     * synthesized at EOF.
     *
     * @throws ParseError
     */
    public function parseStatement(string $sql): StatementInterface
    {
        $this->reset($sql);

        $statement = $this->parseStatementCore();

        if ($this->peek()?->kind === TokenKind::Semicolon) {
            $this->advance();
        }

        $this->expectEof();

        return $statement;
    }

    /**
     * Parses a single expression without a surrounding statement.
     *
     * @throws ParseError
     */
    public function parseExpression(string $sql): AbstractExpr
    {
        $this->reset($sql);

        $expr = $this->parseExpr();

        $this->expectEof();

        return $expr;
    }

    /**
     * Parses a script of semicolon-separated statements.
     *
     * @return list<StatementInterface>
     *
     * @throws ParseError
     */
    public function parseScript(string $sql): array
    {
        $this->reset($sql);

        $statements = [];

        while ($this->peek() !== null) {
            if ($this->peek()?->kind === TokenKind::Semicolon) {
                $this->advance();
                continue;
            }

            $statements[] = $this->parseStatementCore();

            if ($this->peek()?->kind === TokenKind::Semicolon) {
                $this->advance();
            }
        }

        return $statements;
    }

    /**
     * @return list<Parameter>
     */
    public function getParameters(): array
    {
        return $this->seenParameters;
    }

    private function reset(string $sql): void
    {
        $this->tokens = new Lexer($sql)->tokens();
        $this->pos = 0;
        $this->sql = $sql;
        $this->seenParameters = [];
        $this->parameterMap = [];
    }

    /**
     * @throws ParseError
     */
    private function parseStatementCore(): StatementInterface
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if ($token->kind === TokenKind::Explain) {
            return $this->parseExplain();
        }

        return $this->parseCmd();
    }

    /**
     * Parses one statement form after any EXPLAIN prefix.
     *
     * @throws ParseError
     */
    public function parseCmd(): StatementInterface
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $spanStart = $token;

        if ($token->kind === TokenKind::Begin) {
            return $this->parseBegin($spanStart);
        }

        if (
            $token?->kind === TokenKind::Commit
            || $token?->kind === TokenKind::End
        ) {
            return $this->parseCommit($spanStart);
        }

        if ($token?->kind === TokenKind::Rollback) {
            return $this->parseRollback($spanStart);
        }

        if ($token?->kind === TokenKind::Savepoint) {
            return $this->parseSavepoint($spanStart);
        }

        if ($token?->kind === TokenKind::Release) {
            return $this->parseRelease($spanStart);
        }

        if ($token?->kind === TokenKind::Attach) {
            return $this->parseAttach($spanStart);
        }

        if ($token?->kind === TokenKind::Detach) {
            return $this->parseDetach($spanStart);
        }

        if ($token?->kind === TokenKind::Pragma) {
            return $this->parsePragma($spanStart);
        }

        if ($token?->kind === TokenKind::Vacuum) {
            return $this->parseVacuum($spanStart);
        }

        if ($token?->kind === TokenKind::Reindex) {
            return $this->parseReindex($spanStart);
        }

        if ($token?->kind === TokenKind::Analyze) {
            return $this->parseAnalyze($spanStart);
        }

        if ($token?->kind === TokenKind::Create) {
            return $this->parseCreate($spanStart);
        }

        if ($token?->kind === TokenKind::Drop) {
            return $this->parseDrop($spanStart);
        }

        if ($token?->kind === TokenKind::Alter) {
            return $this->parseAlterTable($spanStart);
        }

        $ctes = [];
        $recursive = false;

        if ($token?->kind === TokenKind::With) {
            $this->advance();
            [$ctes, $recursive] = $this->parseCtes();
            $token = $this->peek();
        }

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if (
            $token?->kind === TokenKind::Insert
            || $token?->kind === TokenKind::Replace
        ) {
            return $this->parseInsert($ctes, $spanStart);
        }

        if ($token?->kind === TokenKind::Update) {
            return $this->parseUpdate($ctes, $spanStart);
        }

        if ($token?->kind === TokenKind::Delete) {
            return $this->parseDelete($ctes, $spanStart);
        }

        return $this->parseSelectCore($ctes, $recursive, $spanStart);
    }

    public function peek(): ?Token
    {
        return $this->tokens[$this->pos] ?? null;
    }

    public function peekAt(int $offset): ?Token
    {
        return $this->tokens[$this->pos + $offset] ?? null;
    }

    public function advance(): Token
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $this->pos++;

        return $token;
    }

    /**
     * @throws ParseError
     */
    public function expect(TokenKind $kind): Token
    {
        $token = $this->advance();

        if ($token->kind !== $kind) {
            throw $this->error(
                \sprintf(
                    'expected %s, got %s',
                    $kind->value,
                    $token->kind->value,
                ),
                $token,
            );
        }

        return $token;
    }

    /**
     * @throws ParseError
     */
    private function expectEof(): void
    {
        $token = $this->peek();

        if ($token !== null) {
            throw $this->error('unexpected trailing input', $token);
        }
    }

    /**
     * @throws ParseError
     */
    public function parseName(): Name
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if (!$this->isName($token)) {
            throw $this->error('expected name', $token);
        }

        $this->advance();

        $quoted =
            $token->kind === TokenKind::DoubleQuoted
            || $token->kind === TokenKind::Backquoted
            || $token->kind === TokenKind::Bracket
            || $token->kind === TokenKind::StringLiteral;

        return new Name(
            text: $quoted ? $token->unquoted() : $token->text,
            quoted: $quoted,
            start: $token->start,
            end: $token->end,
        );
    }

    /**
     * @throws ParseError
     */
    public function parseTypeName(): TypeName
    {
        $name = $this->advance();
        $precision = null;
        $scale = null;
        $last = $name;

        // Multi-word type names (e.g. DOUBLE PRECISION).
        while (
            $this->peek()?->kind === TokenKind::Identifier
            || $this->peek()?->kind === TokenKind::StringLiteral
        ) {
            $last = $this->advance();
        }

        if ($this->peek()?->kind === TokenKind::LeftParen) {
            $this->advance();
            $intTok = $this->expect(TokenKind::Integer);
            $precision = (int) $intTok->text;

            if ($this->peek()?->kind === TokenKind::Comma) {
                $this->advance();
                $intTok2 = $this->expect(TokenKind::Integer);
                $scale = (int) $intTok2->text;
            }

            $last = $this->expect(TokenKind::RightParen);
        }

        return new TypeName(
            raw: \substr($this->sql, $name->start, $last->end - $name->start),
            precision: $precision,
            scale: $scale,
            start: $name->start,
            end: $last->end,
        );
    }

    /**
     * Whether the token is a legal name in alias / table / column-name /
     * pragma-name position: an identifier (quoted or not), a string
     * literal, or any keyword not in NEVER_NAME.
     */
    public function isName(#[\SensitiveParameter] ?Token $token): bool
    {
        if (
            $token?->kind === TokenKind::Identifier
            || $token?->kind === TokenKind::DoubleQuoted
            || $token?->kind === TokenKind::Backquoted
            || $token?->kind === TokenKind::Bracket
            || $token?->kind === TokenKind::StringLiteral
        ) {
            return true;
        }

        return (
            $token?->kind->isKeyword()
            && !($token?->kind === TokenKind::Window)
            && !($token?->kind === TokenKind::Over)
            && !($token?->kind === TokenKind::Filter)
            && !\in_array($token->kind, self::NEVER_NAME, true)
        );
    }

    /**
     * Whether the token can start a bare name in an expression position
     * (column reference or call name). CAST / CURRENT_* are unreachable
     * here (parsed as their expression forms first); RAISE is excluded
     * because it is a legal alias / column name but never a call name.
     */
    public function isExprName(#[\SensitiveParameter] ?Token $token): bool
    {
        return $this->isName($token) && !($token?->kind === TokenKind::Raise);
    }

    /**
     * Whether the token starts a join clause (a bare join keyword only
     * counts when it is actually followed by JOIN).
     */
    public function isJoinStart(#[\SensitiveParameter] ?Token $token): bool
    {
        if ($token === null) {
            return false;
        }

        if ($token->kind === TokenKind::Join) {
            return true;
        }

        if (!$token->kind->isJoinKeyword()) {
            return false;
        }

        if (
            $token->kind === TokenKind::Cross
            || $token->kind === TokenKind::Natural
        ) {
            return $this->peekAt(1)?->kind === TokenKind::Join;
        }

        if (
            $token->kind === TokenKind::Left
            || $token->kind === TokenKind::Right
            || $token->kind === TokenKind::Full
            || $token->kind === TokenKind::Inner
        ) {
            $next = $this->peekAt(1);

            if ($next?->kind === TokenKind::Join) {
                return true;
            }

            return (
                $next?->kind === TokenKind::Outer
                && $this->peekAt(2)?->kind === TokenKind::Join
            );
        }

        return false;
    }

    /**
     * @throws ParseError
     */
    public function error(
        string $what,
        #[\SensitiveParameter]
        ?Token $token = null,
    ): ParseError {
        $offset = $token?->start;

        if ($offset === null) {
            $last = $this->tokens[\count($this->tokens) - 1] ?? null;
            $offset = $last->end ?? 0;
        }

        return new ParseError($what, $offset, $token?->text);
    }

    /**
     * Registers a parameter token. Named parameters are deduplicated by
     * prefix.name; bare ? parameters are positional and never deduped.
     */
    public function parameter(#[\SensitiveParameter] Token $token): Parameter
    {
        $prefix = $token->text[0];
        $name = $token->varName();
        $key = $prefix . $name;

        if ($key !== '?' && isset($this->parameterMap[$key])) {
            return $this->parameterMap[$key];
        }

        $parameter = new Parameter(
            prefix: $prefix,
            name: $name,
            index: \count($this->seenParameters) + 1,
            start: $token->start,
            end: $token->end,
        );

        if ($key !== '?') {
            $this->parameterMap[$key] = $parameter;
        }

        $this->seenParameters[] = $parameter;

        return $parameter;
    }

    /** Raw SQL span between two absolute offsets. */
    public function sqlSpan(int $start, int $end): string
    {
        return \substr($this->sql, $start, $end - $start);
    }

    /**
     * Keyword tokens that are never legal names (engine-verified for 3.54).
     *
     * @var list<TokenKind>
     */
    private const array NEVER_NAME = [
        TokenKind::Add,
        TokenKind::All,
        TokenKind::Alter,
        TokenKind::And,
        TokenKind::As,
        TokenKind::Autoincrement,
        TokenKind::Between,
        TokenKind::Case,
        TokenKind::Check,
        TokenKind::Collate,
        TokenKind::Commit,
        TokenKind::Constraint,
        TokenKind::Create,
        TokenKind::Default,
        TokenKind::Deferrable,
        TokenKind::Delete,
        TokenKind::Distinct,
        TokenKind::Drop,
        TokenKind::Else,
        TokenKind::Escape,
        TokenKind::Except,
        TokenKind::Exists,
        TokenKind::Foreign,
        TokenKind::From,
        TokenKind::Group,
        TokenKind::Having,
        TokenKind::In,
        TokenKind::Index,
        TokenKind::Insert,
        TokenKind::Intersect,
        TokenKind::Into,
        TokenKind::Is,
        TokenKind::Isnull,
        TokenKind::Join,
        TokenKind::Limit,
        TokenKind::Not,
        TokenKind::Nothing,
        TokenKind::Notnull,
        TokenKind::Null,
        TokenKind::On,
        TokenKind::Or,
        TokenKind::Order,
        TokenKind::Primary,
        TokenKind::References,
        TokenKind::Returning,
        TokenKind::Select,
        TokenKind::Set,
        TokenKind::Table,
        TokenKind::Then,
        TokenKind::To,
        TokenKind::Transaction,
        TokenKind::Union,
        TokenKind::Unique,
        TokenKind::Update,
        TokenKind::Using,
        TokenKind::Values,
        TokenKind::When,
        TokenKind::Where,
    ];

    public function parseExpr(): AbstractExpr
    {
        return $this->expression->parseExpr();
    }

    /**
     * @throws ParseError
     */
    public function parseUnary(): AbstractExpr
    {
        return $this->expression->parseUnary();
    }

    /**
     * @throws ParseError
     */
    public function parseWindowRef(): WindowRef
    {
        return $this->window->parseWindowRef();
    }

    /**
     * @throws ParseError
     */
    public function parseWindowSpec(): WindowSpec
    {
        return $this->window->parseWindowSpec();
    }

    /**
     * @throws ParseError
     */
    public function parseSelect(): Select
    {
        return $this->select->parseSelect();
    }

    /**
     * @param list<Cte> $ctes
     */
    public function parseSelectCore(
        array $ctes,
        bool $recursive,
        Token $startTok,
    ): Select {
        return $this->select->parseSelectCore($ctes, $recursive, $startTok);
    }

    /**
     * Parses the CTE list after WITH.
     *
     * @return array{0: list<Cte>, 1: bool}
     *
     * @throws ParseError
     */
    public function parseCtes(): array
    {
        return $this->select->parseCtes();
    }

    /**
     * @return list<FromTerm>
     *
     * @throws ParseError
     */
    public function parseFrom(): array
    {
        return $this->select->parseFrom();
    }

    /**
     * @throws ParseError
     */
    public function parseValues(): Values
    {
        return $this->select->parseValues();
    }

    /**
     * @return list<SelectItem>
     */
    public function parseSelectItems(): array
    {
        return $this->select->parseSelectItems();
    }

    /**
     * @return list<SortItem>
     *
     * @throws ParseError
     */
    public function parseSortItems(): array
    {
        return $this->select->parseSortItems();
    }

    /**
     * Parses a CREATE statement.
     *
     * @throws ParseError
     */
    public function parseCreate(Token $startTok): StatementInterface
    {
        return $this->create->parseCreate($startTok);
    }

    public function parseDrop(Token $spanStart): Drop
    {
        return $this->create->parseDrop($spanStart);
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
    public function parseAlterTable(Token $spanStart): AlterTable
    {
        return $this->create->parseAlterTable($spanStart);
    }

    /**
     * Parses `nm [DOT nm] [AS nm]`.
     *
     * @return array{0: Name, 1: ?Name, 2: ?Name} table, db, alias
     */
    public function parseXFullname(): array
    {
        return $this->create->parseXFullname();
    }

    /**
     * Parses
     * `TABLE [IF NOT EXISTS] fullname (column-list [COMMA cons-list])
     * [table-option {COMMA table-option}]`
     * or `TABLE [IF NOT EXISTS] fullname AS select`.
     *
     * @throws ParseError
     */
    public function parseCreateTable(bool $temp, Token $startTok): CreateTable
    {
        return $this->createTable->parseCreateTable($temp, $startTok);
    }

    /**
     * Parses `nm [typetoken] [column-constraint {column-constraint}]`.
     *
     * @throws ParseError
     */
    public function parseColumnDef(): ColumnDef
    {
        return $this->createTable->parseColumnDef();
    }

    /**
     * Parses comma-separated DDL sort items: `nm [COLLATE ids] [ASC|DESC]`.
     *
     * @return list<SortItem>
     *
     * @throws ParseError
     */
    public function parseSortNames(): array
    {
        return $this->createTable->parseSortNames();
    }

    /**
     * Parses `INDEXED BY name` | `NOT INDEXED`.
     */
    public function parseIndexHint(): ?IndexHint
    {
        return $this->createTable->parseIndexHint();
    }

    /**
     * @param list<Cte> $ctes
     */
    public function parseInsert(array $ctes, Token $startTok): Insert
    {
        return $this->insert->parseInsert($ctes, $startTok);
    }

    /**
     * @throws ParseError
     */
    public function parseUpsert(): Upsert
    {
        return $this->insert->parseUpsert();
    }

    /**
     * Parses the optional `ON CONFLICT <conflict-type>`.
     *
     * @throws ParseError
     */
    public function parseOnConflict(): ?ConflictPolicy
    {
        return $this->insert->parseOnConflict();
    }

    /**
     * Parses the optional `OR <conflict-type>` after the INSERT/UPDATE keyword.
     */
    public function parseOrConflict(): ?ConflictPolicy
    {
        return $this->insert->parseOrConflict();
    }

    /**
     * @param list<Cte> $ctes
     */
    public function parseUpdate(array $ctes, Token $startTok): Update
    {
        return $this->update->parseUpdate($ctes, $startTok);
    }

    /**
     * @return list<SelectItem>
     */
    public function parseReturning(): array
    {
        return $this->update->parseReturning();
    }

    /**
     * @return list<SetItem>
     *
     * @throws ParseError
     */
    public function parseSetItems(): array
    {
        return $this->update->parseSetItems();
    }

    /**
     * @param list<Cte> $ctes
     */
    public function parseDelete(array $ctes, Token $startTok): Delete
    {
        return $this->delete->parseDelete($ctes, $startTok);
    }

    /**
     * Parses `BEGIN [mode] [TRANSACTION [nm]]`.
     *
     * @throws ParseError
     */
    public function parseBegin(Token $startTok): Begin
    {
        return $this->admin->parseBegin($startTok);
    }

    /**
     * Parses `COMMIT [TRANSACTION [nm]]` (END is an alias for COMMIT).
     *
     * @throws ParseError
     */
    public function parseCommit(Token $startTok): Commit
    {
        return $this->admin->parseCommit($startTok);
    }

    /**
     * Parses `ROLLBACK [TRANSACTION] [nm]` or `ROLLBACK [TRANSACTION]
     * TO [SAVEPOINT] nm`.
     *
     * @throws ParseError
     */
    public function parseRollback(Token $startTok): StatementInterface
    {
        return $this->admin->parseRollback($startTok);
    }

    /**
     * Parses `TO [SAVEPOINT] nm` after ROLLBACK [TRANSACTION].
     *
     * @throws ParseError
     */
    public function parseRollbackTo(Token $startTok): RollbackTo
    {
        return $this->admin->parseRollbackTo($startTok);
    }

    /**
     * Parses `SAVEPOINT nm`.
     *
     * @throws ParseError
     */
    public function parseSavepoint(Token $startTok): Savepoint
    {
        return $this->admin->parseSavepoint($startTok);
    }

    /**
     * Parses `RELEASE [SAVEPOINT] nm`.
     *
     * @throws ParseError
     */
    public function parseRelease(Token $startTok): ReleaseSavepoint
    {
        return $this->admin->parseRelease($startTok);
    }

    /**
     * Parses `ATTACH [DATABASE] expr AS nm [KEY expr]`.
     *
     * @throws ParseError
     */
    public function parseAttach(Token $startTok): Attach
    {
        return $this->admin->parseAttach($startTok);
    }

    /**
     * Parses `DETACH [DATABASE] expr`.
     *
     * @throws ParseError
     */
    public function parseDetach(Token $startTok): Detach
    {
        return $this->admin->parseDetach($startTok);
    }

    /**
     * Parses `PRAGMA nm [DOT nm] [EQ|LP value RP]`.
     *
     * @throws ParseError
     */
    public function parsePragma(Token $startTok): Pragma
    {
        return $this->admin->parsePragma($startTok);
    }

    /**
     * Parses `VACUUM [nm] [INTO expr]`.
     *
     * @throws ParseError
     */
    public function parseVacuum(Token $startTok): Vacuum
    {
        return $this->admin->parseVacuum($startTok);
    }

    /**
     * Parses `REINDEX [nm [DOT nm]]`.
     *
     * @throws ParseError
     */
    public function parseReindex(Token $startTok): Reindex
    {
        return $this->admin->parseReindex($startTok);
    }

    /**
     * Parses `ANALYZE [nm [DOT nm]]`.
     *
     * @throws ParseError
     */
    public function parseAnalyze(Token $startTok): Analyze
    {
        return $this->admin->parseAnalyze($startTok);
    }

    /**
     * @throws ParseError
     */
    public function parseExplain(): Explain
    {
        return $this->admin->parseExplain();
    }
}
