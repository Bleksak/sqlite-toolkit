<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Analyze;
use Bleksak\SqliteParser\Ast\Attach;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\Explain;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\Reindex;
use Bleksak\SqliteParser\Ast\ReleaseSavepoint;
use Bleksak\SqliteParser\Ast\Rollback;
use Bleksak\SqliteParser\Ast\RollbackTo;
use Bleksak\SqliteParser\Ast\Savepoint;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Transaction, maintenance and utility statements: BEGIN, COMMIT, ROLLBACK, SAVEPOINT, RELEASE, ATTACH, DETACH, PRAGMA, VACUUM, REINDEX, ANALYZE, EXPLAIN.
 */
final class AdminParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * Parses `BEGIN [mode] [TRANSACTION [nm]]`.
     *
     * @throws ParseError
     */
    public function parseBegin(Token $startTok): Begin
    {
        $this->parser->advance();

        $mode = BeginMode::Deferred;
        $end = $startTok->end;
        $token = $this->parser->peek();

        if (
            $token !== null
            && (
                $token->kind === TokenKind::Deferred
                || $token->kind === TokenKind::Immediate
                || $token->kind === TokenKind::Exclusive
            )
        ) {
            $this->parser->advance();
            $end = $token->end;

            $mode = match (true) {
                $token->kind === TokenKind::Immediate => BeginMode::Immediate,
                $token->kind === TokenKind::Exclusive => BeginMode::Exclusive,
                default => BeginMode::Deferred,
            };
        } elseif (
            $token !== null
            && !($token->kind === TokenKind::Transaction)
            && !($token->kind === TokenKind::Semicolon)
        ) {
            throw $this->parser->error('expected transaction mode', $token);
        }

        $txTok = $this->parser->peek();

        if ($txTok !== null && $txTok->kind === TokenKind::Transaction) {
            $this->parser->advance();
            $end = $txTok->end;
        }

        $name = null;
        $token = $this->parser->peek();

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName();
            $end = $name->end;
        }

        return new Begin(
            mode: $mode,
            name: $name,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `COMMIT [TRANSACTION [nm]]` (END is an alias for COMMIT).
     *
     * @throws ParseError
     */
    public function parseCommit(Token $startTok): Commit
    {
        $this->parser->advance();

        $end = $startTok->end;

        $txTok = $this->parser->peek();

        if ($txTok !== null && $txTok->kind === TokenKind::Transaction) {
            $this->parser->advance();
            $end = $txTok->end;
        }

        $name = null;
        $token = $this->parser->peek();

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName();
            $end = $name->end;
        }

        return new Commit(name: $name, start: $startTok->start, end: $end);
    }

    /**
     * Parses `ROLLBACK [TRANSACTION] [nm]` or `ROLLBACK [TRANSACTION]
     * TO [SAVEPOINT] nm`.
     *
     * @throws ParseError
     */
    public function parseRollback(Token $startTok): StatementInterface
    {
        $this->parser->advance();

        $end = $startTok->end;

        $txTok = $this->parser->peek();

        if ($txTok !== null && $txTok->kind === TokenKind::Transaction) {
            $this->parser->advance();
            $end = $txTok->end;
        }

        if ($this->parser->peek()?->kind === TokenKind::To) {
            return $this->parseRollbackTo($startTok);
        }

        $name = null;
        $token = $this->parser->peek();

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName();
            $end = $name->end;
        }

        return new Rollback(name: $name, start: $startTok->start, end: $end);
    }

    /**
     * Parses `TO [SAVEPOINT] nm` after ROLLBACK [TRANSACTION].
     *
     * @throws ParseError
     */
    public function parseRollbackTo(Token $startTok): RollbackTo
    {
        $this->parser->advance();

        if ($this->parser->peek()?->kind === TokenKind::Savepoint) {
            $this->parser->advance();
        }

        $name = $this->parser->parseName();

        return new RollbackTo(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `SAVEPOINT nm`.
     *
     * @throws ParseError
     */
    public function parseSavepoint(Token $startTok): Savepoint
    {
        $this->parser->advance();
        $name = $this->parser->parseName();

        return new Savepoint(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `RELEASE [SAVEPOINT] nm`.
     *
     * @throws ParseError
     */
    public function parseRelease(Token $startTok): ReleaseSavepoint
    {
        $this->parser->advance();

        if ($this->parser->peek()?->kind === TokenKind::Savepoint) {
            $this->parser->advance();
        }

        $name = $this->parser->parseName();

        return new ReleaseSavepoint(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `ATTACH [DATABASE] expr AS nm [KEY expr]`.
     *
     * @throws ParseError
     */
    public function parseAttach(Token $startTok): Attach
    {
        $this->parser->advance();

        if ($this->parser->peek()?->kind === TokenKind::Database) {
            $this->parser->advance();
        }

        $filename = $this->parser->expression->parseExpr();
        $this->parser->expect(TokenKind::As);
        $alias = $this->parser->parseName();
        $key = null;

        if ($this->parser->peek()?->kind === TokenKind::Key) {
            $this->parser->advance();
            $key = $this->parser->expression->parseExpr();
        }

        return new Attach(
            filename: $filename,
            alias: $alias,
            key: $key,
            start: $startTok->start,
            end: ($key ?? $alias)->end,
        );
    }

    /**
     * Parses `DETACH [DATABASE] expr`.
     *
     * @throws ParseError
     */
    public function parseDetach(Token $startTok): Detach
    {
        $this->parser->advance();

        if ($this->parser->peek()?->kind === TokenKind::Database) {
            $this->parser->advance();
        }

        $token = $this->parser->peek();

        if (
            $token?->kind === TokenKind::Identifier
            || $token?->kind === TokenKind::DoubleQuoted
            || $token?->kind === TokenKind::Backquoted
            || $token?->kind === TokenKind::Bracket
        ) {
            $name = $this->parser->parseName();
        } else {
            $name = $this->parser->expression->parseExpr();
        }

        return new Detach(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `PRAGMA nm [DOT nm] [EQ|LP value RP]`.
     *
     * @throws ParseError
     */
    public function parsePragma(Token $startTok): Pragma
    {
        $this->parser->advance();
        $name = $this->parser->parseName();

        if ($this->parser->peek()?->kind === TokenKind::Dot) {
            $this->parser->advance();
            $db = $name;
            $name = $this->parser->parseName();
        } else {
            $db = null;
        }

        $value = null;
        $word = null;
        $end = $name->end;
        $token = $this->parser->peek();

        if ($token?->kind === TokenKind::Equal) {
            $this->parser->advance();
            [$value, $word, $end] = $this->parsePragmaValue();
        } elseif ($token?->kind === TokenKind::LeftParen) {
            $this->parser->advance();
            [$value, $word] = $this->parsePragmaValue();
            $end = $this->parser->expect(TokenKind::RightParen)->end;
        } elseif (
            $token !== null
            && !($token?->kind === TokenKind::Semicolon)
        ) {
            throw $this->parser->error('expected = or (', $token);
        }

        return new Pragma(
            name: $name,
            db: $db,
            value: $value,
            word: $word,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses a pragma value: a (signed) number becomes an expression, a
     * word (ON / DELETE / DEFAULT or a plain id) is kept as text.
     *
     * @return array{0: ?AbstractExpr, 1: ?string, 2: int} value, word, end
     *
     * @throws ParseError
     */
    private function parsePragmaValue(): array
    {
        $token = $this->parser->peek();

        if (
            $token?->kind === TokenKind::Plus
            || $token?->kind === TokenKind::Minus
            || $token?->kind === TokenKind::Integer
            || $token?->kind === TokenKind::Real
        ) {
            $expr = $this->parser->expression->parseUnary();

            return [$expr, null, $expr->end];
        }

        if (
            $token !== null
            && (
                $this->parser->isName($token)
                || $token->kind === TokenKind::On
                || $token->kind === TokenKind::Default
                || $token->kind === TokenKind::Delete
            )
        ) {
            $this->parser->advance();

            return [null, $token->text, $token->end];
        }

        throw $this->parser->error('expected pragma value', $token);
    }

    /**
     * Parses `VACUUM [nm] [INTO expr]`.
     *
     * @throws ParseError
     */
    public function parseVacuum(Token $startTok): Vacuum
    {
        $this->parser->advance();

        $db = null;
        $token = $this->parser->peek();

        if ($token !== null && $this->parser->isName($token)) {
            $db = $this->parser->parseName();
        }

        $into = null;

        if ($this->parser->peek()?->kind === TokenKind::Into) {
            $this->parser->advance();
            $into = $this->parser->expression->parseExpr();
        }

        return new Vacuum(
            db: $db,
            into: $into,
            start: $startTok->start,
            end: ($into ?? $db ?? $startTok)->end,
        );
    }

    /**
     * Parses `REINDEX [nm [DOT nm]]`.
     *
     * @throws ParseError
     */
    public function parseReindex(Token $startTok): Reindex
    {
        $this->parser->advance();

        $name = null;
        $db = null;
        $token = $this->parser->peek();

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName();

            if ($this->parser->peek()?->kind === TokenKind::Dot) {
                $this->parser->advance();
                $db = $name;
                $name = $this->parser->parseName();
            }
        }

        return new Reindex(
            name: $name,
            db: $db,
            start: $startTok->start,
            end: ($name ?? $startTok)->end,
        );
    }

    /**
     * Parses `ANALYZE [nm [DOT nm]]`.
     *
     * @throws ParseError
     */
    public function parseAnalyze(Token $startTok): Analyze
    {
        $this->parser->advance();

        $name = null;
        $db = null;
        $token = $this->parser->peek();

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName();

            if ($this->parser->peek()?->kind === TokenKind::Dot) {
                $this->parser->advance();
                $db = $name;
                $name = $this->parser->parseName();
            }
        }

        return new Analyze(
            name: $name,
            db: $db,
            start: $startTok->start,
            end: ($name ?? $startTok)->end,
        );
    }

    /**
     * @throws ParseError
     */
    public function parseExplain(): Explain
    {
        $kw = $this->parser->advance();
        $queryPlan = false;

        if (
            $this->parser->peek()?->kind === TokenKind::Query
            && $this->parser->peekAt(1)?->kind === TokenKind::Plan
        ) {
            $this->parser->advance();
            $this->parser->advance();
            $queryPlan = true;
        }

        $statement = $this->parser->parseCmd();

        return new Explain(
            queryPlan: $queryPlan,
            statement: $statement,
            start: $kw->start,
            end: $statement->end,
        );
    }
}
