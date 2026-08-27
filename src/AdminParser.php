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
    public function parseBegin(?Token &$token, Token $startTok): Begin
    {
        $token = $this->parser->next();

        $mode = BeginMode::Deferred;
        $end = $startTok->end;

        if (
            $token !== null
            && (
                $token->kind === TokenKind::Deferred
                || $token->kind === TokenKind::Immediate
                || $token->kind === TokenKind::Exclusive
            )
        ) {
            \assert($token instanceof Token);
            $consumed = $token;
            $token = $this->parser->next();
            $end = $consumed->end;

            $mode = match (true) {
                $consumed->kind === TokenKind::Immediate
                    => BeginMode::Immediate,
                $consumed->kind === TokenKind::Exclusive
                    => BeginMode::Exclusive,
                default => BeginMode::Deferred,
            };
        } elseif (
            $token !== null
            && !($token->kind === TokenKind::Transaction)
            && !($token->kind === TokenKind::Semicolon)
        ) {
            throw $this->parser->error('expected transaction mode', $token);
        }

        $txTok = $token;

        if ($txTok !== null && $txTok->kind === TokenKind::Transaction) {
            $token = $this->parser->next();
            $end = $txTok->end;
        }

        $name = null;

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName($token);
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
    public function parseCommit(?Token &$token, Token $startTok): Commit
    {
        $token = $this->parser->next();

        $end = $startTok->end;

        $txTok = $token;

        if ($txTok !== null && $txTok->kind === TokenKind::Transaction) {
            $token = $this->parser->next();
            $end = $txTok->end;
        }

        $name = null;

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName($token);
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
    public function parseRollback(
        ?Token &$token,
        Token $startTok,
    ): StatementInterface {
        $token = $this->parser->next();

        $end = $startTok->end;

        $txTok = $token;

        if ($txTok !== null && $txTok->kind === TokenKind::Transaction) {
            $token = $this->parser->next();
            $end = $txTok->end;
        }

        if ($token?->kind === TokenKind::To) {
            return $this->parseRollbackTo($token, $startTok);
        }

        $name = null;

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName($token);
            $end = $name->end;
        }

        return new Rollback(name: $name, start: $startTok->start, end: $end);
    }

    /**
     * Parses `TO [SAVEPOINT] nm` after ROLLBACK [TRANSACTION].
     *
     * @throws ParseError
     */
    public function parseRollbackTo(?Token &$token, Token $startTok): RollbackTo
    {
        $token = $this->parser->next();

        if ($token?->kind === TokenKind::Savepoint) {
            $token = $this->parser->next();
        }

        $name = $this->parser->parseName($token);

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
    public function parseSavepoint(?Token &$token, Token $startTok): Savepoint
    {
        $token = $this->parser->next();
        $name = $this->parser->parseName($token);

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
    public function parseRelease(
        ?Token &$token,
        Token $startTok,
    ): ReleaseSavepoint {
        $token = $this->parser->next();

        if ($token?->kind === TokenKind::Savepoint) {
            $token = $this->parser->next();
        }

        $name = $this->parser->parseName($token);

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
    public function parseAttach(?Token &$token, Token $startTok): Attach
    {
        $token = $this->parser->next();

        if ($token?->kind === TokenKind::Database) {
            $token = $this->parser->next();
        }

        $filename = $this->parser->expression->parseExpr($token);
        $token = $this->parser->eat(TokenKind::As);
        $alias = $this->parser->parseName($token);
        $key = null;

        if ($token?->kind === TokenKind::Key) {
            $token = $this->parser->next();
            $key = $this->parser->expression->parseExpr($token);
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
    public function parseDetach(?Token &$token, Token $startTok): Detach
    {
        $token = $this->parser->next();

        if ($token?->kind === TokenKind::Database) {
            $token = $this->parser->next();
        }

        if (
            $token?->kind === TokenKind::Identifier
            || $token?->kind === TokenKind::DoubleQuoted
            || $token?->kind === TokenKind::Backquoted
            || $token?->kind === TokenKind::Bracket
        ) {
            $name = $this->parser->parseName($token);
        } else {
            $name = $this->parser->expression->parseExpr($token);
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
    public function parsePragma(?Token &$token, Token $startTok): Pragma
    {
        $token = $this->parser->next();
        $name = $this->parser->parseName($token);

        if ($token?->kind === TokenKind::Dot) {
            $token = $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName($token);
        } else {
            $db = null;
        }

        $value = null;
        $word = null;
        $end = $name->end;

        if ($token?->kind === TokenKind::Equal) {
            $token = $this->parser->next();
            [$value, $word, $end] = $this->parsePragmaValue($token);
        } elseif ($token?->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();
            [$value, $word] = $this->parsePragmaValue($token);
            \assert($token instanceof Token);
            $end = $token->end;
            $token = $this->parser->eat(TokenKind::RightParen);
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
    private function parsePragmaValue(?Token &$token): array
    {
        if (
            $token?->kind === TokenKind::Plus
            || $token?->kind === TokenKind::Minus
            || $token?->kind === TokenKind::Integer
            || $token?->kind === TokenKind::Real
        ) {
            $expr = $this->parser->expression->parseUnary($token);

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
            \assert($token instanceof Token);
            $consumed = $token;
            $token = $this->parser->next();

            return [null, $consumed->text, $consumed->end];
        }

        throw $this->parser->error('expected pragma value', $token);
    }

    /**
     * Parses `VACUUM [nm] [INTO expr]`.
     *
     * @throws ParseError
     */
    public function parseVacuum(?Token &$token, Token $startTok): Vacuum
    {
        $token = $this->parser->next();

        $db = null;

        if ($token !== null && $this->parser->isName($token)) {
            $db = $this->parser->parseName($token);
        }

        $into = null;

        if ($token?->kind === TokenKind::Into) {
            $token = $this->parser->next();
            $into = $this->parser->expression->parseExpr($token);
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
    public function parseReindex(?Token &$token, Token $startTok): Reindex
    {
        $token = $this->parser->next();

        $name = null;
        $db = null;

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName($token);

            if ($token?->kind === TokenKind::Dot) {
                $token = $this->parser->next();
                $db = $name;
                $name = $this->parser->parseName($token);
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
    public function parseAnalyze(?Token &$token, Token $startTok): Analyze
    {
        $token = $this->parser->next();

        $name = null;
        $db = null;

        if ($token !== null && $this->parser->isName($token)) {
            $name = $this->parser->parseName($token);

            if ($token?->kind === TokenKind::Dot) {
                $token = $this->parser->next();
                $db = $name;
                $name = $this->parser->parseName($token);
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
    public function parseExplain(?Token &$token): Explain
    {
        \assert($token instanceof Token);
        $kw = $token->start;
        $token = $this->parser->next();
        $queryPlan = false;

        if (
            $token?->kind === TokenKind::Query
            && $this->parser->peekAt(1)?->kind === TokenKind::Plan
        ) {
            $token = $this->parser->next();
            $token = $this->parser->next();
            $queryPlan = true;
        }

        $statement = $this->parser->parseCmd($token);

        return new Explain(
            queryPlan: $queryPlan,
            statement: $statement,
            start: $kw,
            end: $statement->end,
        );
    }
}
