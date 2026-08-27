<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\TypeName;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token;
use Bleksak\SqliteParser\Lexer\TokenStream;

final class Parser
{
    private TokenStream $tokens;

    private string $sql = '';

    /** @var list<Parameter> */
    private array $seenParameters = [];

    /**
     * Named parameters by prefix.name, for first-appearance dedupe.
     *
     * @var array<string, Parameter>
     */
    private array $parameterMap = [];

    public readonly ExpressionParser $expression;
    public readonly WindowParser $window;
    public readonly SelectParser $select;
    public readonly CreateParser $create;
    public readonly CreateTableParser $createTable;
    public readonly InsertParser $insert;
    public readonly UpdateParser $update;
    public readonly DeleteParser $delete;
    public readonly AdminParser $admin;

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

        if ($this->current()?->kind === TokenKind::Semicolon) {
            $this->next();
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

        $expr = $this->expression->parseExpr();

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

        while (($token = $this->current()) !== null) {
            if ($token->kind === TokenKind::Semicolon) {
                $this->next();

                continue;
            }

            $statements[] = $this->parseStatementCore();

            if ($this->current()?->kind === TokenKind::Semicolon) {
                $this->next();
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
        $this->tokens = new TokenStream(
            new Lexer($sql)->tokens(),
            \strlen($sql),
        );
        $this->sql = $sql;
        $this->seenParameters = [];
        $this->parameterMap = [];
    }

    /**
     * The token at the cursor, or null at the end of the input.
     */
    public function current(): ?Token
    {
        return $this->tokens->current();
    }

    /**
     * Looks $offset tokens ahead without consuming.
     */
    public function peekAt(int $offset): ?Token
    {
        return $this->tokens->peekAt($offset);
    }

    /**
     * Advances the cursor and returns the new current token (null at
     * end of input).
     *
     * @throws ParseError
     */
    public function next(): ?Token
    {
        return $this->tokens->next();
    }

    /**
     * Consumes the current token and returns it.
     *
     * @throws ParseError
     */
    public function take(): Token
    {
        return $this->tokens->take();
    }

    /**
     * Asserts the current token's kind, consumes it, and returns it.
     *
     * @throws ParseError
     */
    public function eat(TokenKind $kind): Token
    {
        return $this->tokens->eat($kind);
    }

    /**
     * @throws ParseError
     */
    private function expectEof(): void
    {
        $token = $this->current();

        if ($token !== null) {
            throw $this->error('unexpected trailing input', $token);
        }
    }

    /**
     * @throws ParseError
     */
    private function parseStatementCore(): StatementInterface
    {
        $token = $this->current();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if ($token->kind === TokenKind::Explain) {
            return $this->admin->parseExplain();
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
        $token = $this->current();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $spanStart = $token;

        if ($token->kind === TokenKind::Begin) {
            return $this->admin->parseBegin($spanStart);
        }

        if (
            $token->kind === TokenKind::Commit
            || $token->kind === TokenKind::End
        ) {
            return $this->admin->parseCommit($spanStart);
        }

        if ($token->kind === TokenKind::Rollback) {
            return $this->admin->parseRollback($spanStart);
        }

        if ($token->kind === TokenKind::Savepoint) {
            return $this->admin->parseSavepoint($spanStart);
        }

        if ($token->kind === TokenKind::Release) {
            return $this->admin->parseRelease($spanStart);
        }

        if ($token->kind === TokenKind::Attach) {
            return $this->admin->parseAttach($spanStart);
        }

        if ($token->kind === TokenKind::Detach) {
            return $this->admin->parseDetach($spanStart);
        }

        if ($token->kind === TokenKind::Pragma) {
            return $this->admin->parsePragma($spanStart);
        }

        if ($token->kind === TokenKind::Vacuum) {
            return $this->admin->parseVacuum($spanStart);
        }

        if ($token->kind === TokenKind::Reindex) {
            return $this->admin->parseReindex($spanStart);
        }

        if ($token->kind === TokenKind::Analyze) {
            return $this->admin->parseAnalyze($spanStart);
        }

        if ($token->kind === TokenKind::Create) {
            return $this->create->parseCreate($spanStart);
        }

        if ($token->kind === TokenKind::Drop) {
            return $this->create->parseDrop($spanStart);
        }

        if ($token->kind === TokenKind::Alter) {
            return $this->create->parseAlterTable($spanStart);
        }

        $ctes = [];
        $recursive = false;

        if ($token->kind === TokenKind::With) {
            $this->eat(TokenKind::With);
            [$ctes, $recursive] = $this->select->parseCtes();

            $token = $this->current();

            if ($token === null) {
                throw $this->error('unexpected end of input');
            }
        }

        if (
            $token->kind === TokenKind::Insert
            || $token->kind === TokenKind::Replace
        ) {
            return $this->insert->parseInsert($ctes, $spanStart);
        }

        if ($token->kind === TokenKind::Update) {
            return $this->update->parseUpdate($ctes, $spanStart);
        }

        if ($token->kind === TokenKind::Delete) {
            return $this->delete->parseDelete($ctes, $spanStart);
        }

        return $this->select->parseSelectCore($ctes, $recursive, $spanStart);
    }

    /**
     * @throws ParseError
     */
    public function parseName(): Name
    {
        $consumed = $this->take();

        if (!$this->isName($consumed)) {
            throw $this->error('expected name', $consumed);
        }

        $quoted =
            $consumed->kind === TokenKind::DoubleQuoted
            || $consumed->kind === TokenKind::Backquoted
            || $consumed->kind === TokenKind::Bracket
            || $consumed->kind === TokenKind::StringLiteral;

        return new Name(
            text: $quoted ? $consumed->unquoted() : $consumed->text,
            quoted: $quoted,
            start: $consumed->start,
            end: $consumed->end,
        );
    }

    /**
     * @throws ParseError
     */
    public function parseTypeName(): TypeName
    {
        $name = $this->take();
        $precision = null;
        $scale = null;
        $last = $name;

        // Multi-word type names (e.g. DOUBLE PRECISION).
        while (
            $this->current()?->kind === TokenKind::Identifier
            || $this->current()?->kind === TokenKind::StringLiteral
        ) {
            $last = $this->take();
        }

        if ($this->current()?->kind === TokenKind::LeftParen) {
            $this->eat(TokenKind::LeftParen);

            $intTok = $this->current();
            \assert($intTok instanceof Token);
            $text = $intTok->text;
            $this->eat(TokenKind::Integer);
            $precision = (int) $text;

            if ($this->current()?->kind === TokenKind::Comma) {
                $this->eat(TokenKind::Comma);

                $intTok2 = $this->current();
                \assert($intTok2 instanceof Token);
                $this->eat(TokenKind::Integer);
                $scale = (int) $intTok2->text;
            }

            $last = $this->eat(TokenKind::RightParen);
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
    public function isName(?Token $token): bool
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
    public function isExprName(?Token $token): bool
    {
        return $this->isName($token) && !($token?->kind === TokenKind::Raise);
    }

    /**
     * Whether the token starts a join clause (a bare join keyword only
     * counts when it is actually followed by JOIN).
     */
    public function isJoinStart(?Token $token): bool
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
    public function error(string $what, ?Token $token = null): ParseError
    {
        $offset = $token->start ?? \strlen($this->sql);

        return new ParseError($what, $offset, $token?->text);
    }

    /**
     * Registers a parameter token. Named parameters are deduplicated by
     * prefix.name; bare ? parameters are positional and never deduped.
     */
    public function parameter(Token $token): Parameter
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
}
