<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Token\AbortToken;
use Bleksak\SqliteParser\Lexer\Token\AbstractToken;
use Bleksak\SqliteParser\Lexer\Token\ActionToken;
use Bleksak\SqliteParser\Lexer\Token\AddToken;
use Bleksak\SqliteParser\Lexer\Token\AfterToken;
use Bleksak\SqliteParser\Lexer\Token\AllToken;
use Bleksak\SqliteParser\Lexer\Token\AlterToken;
use Bleksak\SqliteParser\Lexer\Token\AlwaysToken;
use Bleksak\SqliteParser\Lexer\Token\AnalyzeToken;
use Bleksak\SqliteParser\Lexer\Token\AndToken;
use Bleksak\SqliteParser\Lexer\Token\AscToken;
use Bleksak\SqliteParser\Lexer\Token\AsToken;
use Bleksak\SqliteParser\Lexer\Token\AttachToken;
use Bleksak\SqliteParser\Lexer\Token\AutoincrementToken;
use Bleksak\SqliteParser\Lexer\Token\BackquotedToken;
use Bleksak\SqliteParser\Lexer\Token\BeforeToken;
use Bleksak\SqliteParser\Lexer\Token\BeginToken;
use Bleksak\SqliteParser\Lexer\Token\BetweenToken;
use Bleksak\SqliteParser\Lexer\Token\BitAndToken;
use Bleksak\SqliteParser\Lexer\Token\BitNotToken;
use Bleksak\SqliteParser\Lexer\Token\BitOrToken;
use Bleksak\SqliteParser\Lexer\Token\BlobToken;
use Bleksak\SqliteParser\Lexer\Token\BracketToken;
use Bleksak\SqliteParser\Lexer\Token\ByToken;
use Bleksak\SqliteParser\Lexer\Token\CascadeToken;
use Bleksak\SqliteParser\Lexer\Token\CaseToken;
use Bleksak\SqliteParser\Lexer\Token\CastToken;
use Bleksak\SqliteParser\Lexer\Token\CheckToken;
use Bleksak\SqliteParser\Lexer\Token\CollateToken;
use Bleksak\SqliteParser\Lexer\Token\ColumnToken;
use Bleksak\SqliteParser\Lexer\Token\CommaToken;
use Bleksak\SqliteParser\Lexer\Token\CommitToken;
use Bleksak\SqliteParser\Lexer\Token\ConcatToken;
use Bleksak\SqliteParser\Lexer\Token\ConflictToken;
use Bleksak\SqliteParser\Lexer\Token\ConstraintToken;
use Bleksak\SqliteParser\Lexer\Token\CreateToken;
use Bleksak\SqliteParser\Lexer\Token\CtimeKwToken;
use Bleksak\SqliteParser\Lexer\Token\CurrentToken;
use Bleksak\SqliteParser\Lexer\Token\DatabaseToken;
use Bleksak\SqliteParser\Lexer\Token\DblquotedToken;
use Bleksak\SqliteParser\Lexer\Token\DefaultToken;
use Bleksak\SqliteParser\Lexer\Token\DeferrableToken;
use Bleksak\SqliteParser\Lexer\Token\DeferredToken;
use Bleksak\SqliteParser\Lexer\Token\DeleteToken;
use Bleksak\SqliteParser\Lexer\Token\DescToken;
use Bleksak\SqliteParser\Lexer\Token\DetachToken;
use Bleksak\SqliteParser\Lexer\Token\DistinctToken;
use Bleksak\SqliteParser\Lexer\Token\DoToken;
use Bleksak\SqliteParser\Lexer\Token\DotToken;
use Bleksak\SqliteParser\Lexer\Token\DropToken;
use Bleksak\SqliteParser\Lexer\Token\EachToken;
use Bleksak\SqliteParser\Lexer\Token\ElseToken;
use Bleksak\SqliteParser\Lexer\Token\EndToken;
use Bleksak\SqliteParser\Lexer\Token\EqToken;
use Bleksak\SqliteParser\Lexer\Token\EscapeToken;
use Bleksak\SqliteParser\Lexer\Token\ExceptToken;
use Bleksak\SqliteParser\Lexer\Token\ExcludeToken;
use Bleksak\SqliteParser\Lexer\Token\ExclusiveToken;
use Bleksak\SqliteParser\Lexer\Token\ExistsToken;
use Bleksak\SqliteParser\Lexer\Token\ExplainToken;
use Bleksak\SqliteParser\Lexer\Token\FailToken;
use Bleksak\SqliteParser\Lexer\Token\FilterToken;
use Bleksak\SqliteParser\Lexer\Token\FirstToken;
use Bleksak\SqliteParser\Lexer\Token\FollowingToken;
use Bleksak\SqliteParser\Lexer\Token\ForeignToken;
use Bleksak\SqliteParser\Lexer\Token\ForToken;
use Bleksak\SqliteParser\Lexer\Token\FromToken;
use Bleksak\SqliteParser\Lexer\Token\GeneratedToken;
use Bleksak\SqliteParser\Lexer\Token\GeToken;
use Bleksak\SqliteParser\Lexer\Token\GroupsToken;
use Bleksak\SqliteParser\Lexer\Token\GroupToken;
use Bleksak\SqliteParser\Lexer\Token\GtToken;
use Bleksak\SqliteParser\Lexer\Token\HavingToken;
use Bleksak\SqliteParser\Lexer\Token\IdToken;
use Bleksak\SqliteParser\Lexer\Token\IfToken;
use Bleksak\SqliteParser\Lexer\Token\IgnoreToken;
use Bleksak\SqliteParser\Lexer\Token\ImmediateToken;
use Bleksak\SqliteParser\Lexer\Token\IndexedToken;
use Bleksak\SqliteParser\Lexer\Token\IndexToken;
use Bleksak\SqliteParser\Lexer\Token\InitiallyToken;
use Bleksak\SqliteParser\Lexer\Token\InsertToken;
use Bleksak\SqliteParser\Lexer\Token\InsteadToken;
use Bleksak\SqliteParser\Lexer\Token\IntegerToken;
use Bleksak\SqliteParser\Lexer\Token\IntersectToken;
use Bleksak\SqliteParser\Lexer\Token\InToken;
use Bleksak\SqliteParser\Lexer\Token\IntoToken;
use Bleksak\SqliteParser\Lexer\Token\IsnullToken;
use Bleksak\SqliteParser\Lexer\Token\IsToken;
use Bleksak\SqliteParser\Lexer\Token\JoinKwToken;
use Bleksak\SqliteParser\Lexer\Token\JoinToken;
use Bleksak\SqliteParser\Lexer\Token\KeyToken;
use Bleksak\SqliteParser\Lexer\Token\LastToken;
use Bleksak\SqliteParser\Lexer\Token\LeToken;
use Bleksak\SqliteParser\Lexer\Token\LikeKwToken;
use Bleksak\SqliteParser\Lexer\Token\LimitToken;
use Bleksak\SqliteParser\Lexer\Token\LpToken;
use Bleksak\SqliteParser\Lexer\Token\LShiftToken;
use Bleksak\SqliteParser\Lexer\Token\LtToken;
use Bleksak\SqliteParser\Lexer\Token\MatchToken;
use Bleksak\SqliteParser\Lexer\Token\MaterializedToken;
use Bleksak\SqliteParser\Lexer\Token\MinusToken;
use Bleksak\SqliteParser\Lexer\Token\NeToken;
use Bleksak\SqliteParser\Lexer\Token\NothingToken;
use Bleksak\SqliteParser\Lexer\Token\NotnullToken;
use Bleksak\SqliteParser\Lexer\Token\NoToken;
use Bleksak\SqliteParser\Lexer\Token\NotToken;
use Bleksak\SqliteParser\Lexer\Token\NullsToken;
use Bleksak\SqliteParser\Lexer\Token\NullToken;
use Bleksak\SqliteParser\Lexer\Token\OffsetToken;
use Bleksak\SqliteParser\Lexer\Token\OfToken;
use Bleksak\SqliteParser\Lexer\Token\OnToken;
use Bleksak\SqliteParser\Lexer\Token\OrderToken;
use Bleksak\SqliteParser\Lexer\Token\OrToken;
use Bleksak\SqliteParser\Lexer\Token\OthersToken;
use Bleksak\SqliteParser\Lexer\Token\OverToken;
use Bleksak\SqliteParser\Lexer\Token\PartitionToken;
use Bleksak\SqliteParser\Lexer\Token\PercentToken;
use Bleksak\SqliteParser\Lexer\Token\PlanToken;
use Bleksak\SqliteParser\Lexer\Token\PlusToken;
use Bleksak\SqliteParser\Lexer\Token\PragmaToken;
use Bleksak\SqliteParser\Lexer\Token\PrecedingToken;
use Bleksak\SqliteParser\Lexer\Token\PrimaryToken;
use Bleksak\SqliteParser\Lexer\Token\PtrToken;
use Bleksak\SqliteParser\Lexer\Token\QnumberToken;
use Bleksak\SqliteParser\Lexer\Token\QueryToken;
use Bleksak\SqliteParser\Lexer\Token\RaiseToken;
use Bleksak\SqliteParser\Lexer\Token\RangeToken;
use Bleksak\SqliteParser\Lexer\Token\RealToken;
use Bleksak\SqliteParser\Lexer\Token\RecursiveToken;
use Bleksak\SqliteParser\Lexer\Token\ReferencesToken;
use Bleksak\SqliteParser\Lexer\Token\ReindexToken;
use Bleksak\SqliteParser\Lexer\Token\ReleaseToken;
use Bleksak\SqliteParser\Lexer\Token\RenameToken;
use Bleksak\SqliteParser\Lexer\Token\ReplaceToken;
use Bleksak\SqliteParser\Lexer\Token\RestrictToken;
use Bleksak\SqliteParser\Lexer\Token\ReturningToken;
use Bleksak\SqliteParser\Lexer\Token\RollbackToken;
use Bleksak\SqliteParser\Lexer\Token\RowsToken;
use Bleksak\SqliteParser\Lexer\Token\RowToken;
use Bleksak\SqliteParser\Lexer\Token\RpToken;
use Bleksak\SqliteParser\Lexer\Token\RShiftToken;
use Bleksak\SqliteParser\Lexer\Token\SavepointToken;
use Bleksak\SqliteParser\Lexer\Token\SelectToken;
use Bleksak\SqliteParser\Lexer\Token\SemicolonToken;
use Bleksak\SqliteParser\Lexer\Token\SetToken;
use Bleksak\SqliteParser\Lexer\Token\SlashToken;
use Bleksak\SqliteParser\Lexer\Token\StarToken;
use Bleksak\SqliteParser\Lexer\Token\StringToken;
use Bleksak\SqliteParser\Lexer\Token\TableToken;
use Bleksak\SqliteParser\Lexer\Token\TempToken;
use Bleksak\SqliteParser\Lexer\Token\ThenToken;
use Bleksak\SqliteParser\Lexer\Token\TiesToken;
use Bleksak\SqliteParser\Lexer\Token\TokenInterface;
use Bleksak\SqliteParser\Lexer\Token\ToToken;
use Bleksak\SqliteParser\Lexer\Token\TransactionToken;
use Bleksak\SqliteParser\Lexer\Token\TriggerToken;
use Bleksak\SqliteParser\Lexer\Token\UnboundedToken;
use Bleksak\SqliteParser\Lexer\Token\UnionToken;
use Bleksak\SqliteParser\Lexer\Token\UniqueToken;
use Bleksak\SqliteParser\Lexer\Token\UpdateToken;
use Bleksak\SqliteParser\Lexer\Token\UsingToken;
use Bleksak\SqliteParser\Lexer\Token\VacuumToken;
use Bleksak\SqliteParser\Lexer\Token\ValuesToken;
use Bleksak\SqliteParser\Lexer\Token\VariableToken;
use Bleksak\SqliteParser\Lexer\Token\ViewToken;
use Bleksak\SqliteParser\Lexer\Token\VirtualToken;
use Bleksak\SqliteParser\Lexer\Token\WhenToken;
use Bleksak\SqliteParser\Lexer\Token\WhereToken;
use Bleksak\SqliteParser\Lexer\Token\WindowToken;
use Bleksak\SqliteParser\Lexer\Token\WithinToken;
use Bleksak\SqliteParser\Lexer\Token\WithoutToken;
use Bleksak\SqliteParser\Lexer\Token\WithToken;
use Bleksak\SqliteParser\ParseError;

final class Lexer implements LexerInterface
{
    /** @var array<string, class-string<AbstractToken>> */
    private const KEYWORDS = [
        'abort' => AbortToken::class,
        'action' => ActionToken::class,
        'add' => AddToken::class,
        'after' => AfterToken::class,
        'all' => AllToken::class,
        'alter' => AlterToken::class,
        'always' => AlwaysToken::class,
        'analyze' => AnalyzeToken::class,
        'and' => AndToken::class,
        'as' => AsToken::class,
        'asc' => AscToken::class,
        'attach' => AttachToken::class,
        'autoincrement' => AutoincrementToken::class,
        'before' => BeforeToken::class,
        'begin' => BeginToken::class,
        'between' => BetweenToken::class,
        'by' => ByToken::class,
        'cascade' => CascadeToken::class,
        'case' => CaseToken::class,
        'cast' => CastToken::class,
        'check' => CheckToken::class,
        'collate' => CollateToken::class,
        'column' => ColumnToken::class,
        'commit' => CommitToken::class,
        'conflict' => ConflictToken::class,
        'constraint' => ConstraintToken::class,
        'create' => CreateToken::class,
        'cross' => JoinKwToken::class,
        'current' => CurrentToken::class,
        'current_date' => CtimeKwToken::class,
        'current_time' => CtimeKwToken::class,
        'current_timestamp' => CtimeKwToken::class,
        'database' => DatabaseToken::class,
        'default' => DefaultToken::class,
        'deferrable' => DeferrableToken::class,
        'deferred' => DeferredToken::class,
        'delete' => DeleteToken::class,
        'desc' => DescToken::class,
        'detach' => DetachToken::class,
        'distinct' => DistinctToken::class,
        'do' => DoToken::class,
        'drop' => DropToken::class,
        'each' => EachToken::class,
        'else' => ElseToken::class,
        'end' => EndToken::class,
        'escape' => EscapeToken::class,
        'except' => ExceptToken::class,
        'exclude' => ExcludeToken::class,
        'exclusive' => ExclusiveToken::class,
        'exists' => ExistsToken::class,
        'explain' => ExplainToken::class,
        'fail' => FailToken::class,
        'filter' => FilterToken::class,
        'first' => FirstToken::class,
        'following' => FollowingToken::class,
        'for' => ForToken::class,
        'foreign' => ForeignToken::class,
        'from' => FromToken::class,
        'full' => JoinKwToken::class,
        'generated' => GeneratedToken::class,
        'glob' => LikeKwToken::class,
        'group' => GroupToken::class,
        'groups' => GroupsToken::class,
        'having' => HavingToken::class,
        'if' => IfToken::class,
        'ignore' => IgnoreToken::class,
        'immediate' => ImmediateToken::class,
        'in' => InToken::class,
        'index' => IndexToken::class,
        'indexed' => IndexedToken::class,
        'initially' => InitiallyToken::class,
        'inner' => JoinKwToken::class,
        'insert' => InsertToken::class,
        'instead' => InsteadToken::class,
        'intersect' => IntersectToken::class,
        'into' => IntoToken::class,
        'is' => IsToken::class,
        'isnull' => IsnullToken::class,
        'join' => JoinToken::class,
        'key' => KeyToken::class,
        'last' => LastToken::class,
        'left' => JoinKwToken::class,
        'like' => LikeKwToken::class,
        'limit' => LimitToken::class,
        'match' => MatchToken::class,
        'materialized' => MaterializedToken::class,
        'natural' => JoinKwToken::class,
        'no' => NoToken::class,
        'not' => NotToken::class,
        'nothing' => NothingToken::class,
        'notnull' => NotnullToken::class,
        'null' => NullToken::class,
        'nulls' => NullsToken::class,
        'of' => OfToken::class,
        'offset' => OffsetToken::class,
        'on' => OnToken::class,
        'or' => OrToken::class,
        'order' => OrderToken::class,
        'others' => OthersToken::class,
        'outer' => JoinKwToken::class,
        'over' => OverToken::class,
        'partition' => PartitionToken::class,
        'plan' => PlanToken::class,
        'pragma' => PragmaToken::class,
        'preceding' => PrecedingToken::class,
        'primary' => PrimaryToken::class,
        'query' => QueryToken::class,
        'raise' => RaiseToken::class,
        'range' => RangeToken::class,
        'recursive' => RecursiveToken::class,
        'references' => ReferencesToken::class,
        'regexp' => LikeKwToken::class,
        'reindex' => ReindexToken::class,
        'release' => ReleaseToken::class,
        'rename' => RenameToken::class,
        'replace' => ReplaceToken::class,
        'restrict' => RestrictToken::class,
        'returning' => ReturningToken::class,
        'right' => JoinKwToken::class,
        'rollback' => RollbackToken::class,
        'row' => RowToken::class,
        'rows' => RowsToken::class,
        'savepoint' => SavepointToken::class,
        'select' => SelectToken::class,
        'set' => SetToken::class,
        'table' => TableToken::class,
        'temp' => TempToken::class,
        'temporary' => TempToken::class,
        'then' => ThenToken::class,
        'ties' => TiesToken::class,
        'to' => ToToken::class,
        'transaction' => TransactionToken::class,
        'trigger' => TriggerToken::class,
        'unbounded' => UnboundedToken::class,
        'union' => UnionToken::class,
        'unique' => UniqueToken::class,
        'update' => UpdateToken::class,
        'using' => UsingToken::class,
        'vacuum' => VacuumToken::class,
        'values' => ValuesToken::class,
        'view' => ViewToken::class,
        'virtual' => VirtualToken::class,
        'when' => WhenToken::class,
        'where' => WhereToken::class,
        'window' => WindowToken::class,
        'with' => WithToken::class,
        'within' => WithinToken::class,
        'without' => WithoutToken::class,
    ];

    public function __construct(
        private readonly string $sql,
    ) {}

    /** @return iterable<TokenInterface> */
    #[\Override]
    public function tokens(): iterable
    {
        $sql = $this->sql;
        $len = \strlen($sql);
        $pos = 0;
        /** @var TokenInterface|null $prev */
        $prev = null;

        while ($pos < $len) {
            $c = $sql[$pos];

            if ($pos === 0 && \strncmp($sql, "\xEF\xBB\xBF", 3) === 0) {
                $pos = 3;

                continue;
            }

            if (
                $c === ' '
                || $c === "\t"
                || $c === "\n"
                || $c === "\v"
                || $c === "\f"
                || $c === "\r"
            ) {
                $pos++;

                continue;
            }

            if ($c === '-' && \substr($sql, $pos, 2) === '--') {
                $pos = $this->skipLineComment($sql, $len, $pos);

                continue;
            }

            if ($c === '/' && \substr($sql, $pos, 2) === '/*') {
                $pos = $this->skipBlockComment($sql, $len, $pos);

                continue;
            }

            if (
                ($c === 'X' || $c === 'x')
                && ($pos + 1) < $len
                && $sql[$pos + 1] === "'"
            ) {
                $token = $this->scanBlob($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                $prev = $token;

                continue;
            }

            if (
                $c === '_'
                || $c >= 'a' && $c <= 'z'
                || $c >= 'A' && $c <= 'Z'
                || \ord($c) >= 0x80
            ) {
                $start = $pos;
                $pos = $this->scanIdent($sql, $len, $pos + 1);
                $text = \substr($sql, $start, $pos - $start);
                $class = self::KEYWORDS[\strtolower($text)] ?? IdToken::class;

                if (
                    $class === OverToken::class
                    || $class === FilterToken::class
                    || $class === WindowToken::class
                ) {
                    if (!$this->isContextKeyword(
                        $class,
                        $prev,
                        $sql,
                        $len,
                        $pos,
                    )) {
                        $class = IdToken::class;
                    }
                }

                $token = new $class($text, $start, $pos);

                yield $token;

                $prev = $token;

                continue;
            }

            if (
                $c >= '0' && $c <= '9'
                || $c === '.'
                && ($pos + 1) < $len
                && $this->isDigit($sql[$pos + 1])
            ) {
                $token = $this->scanNumber($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                $prev = $token;

                continue;
            }

            if (
                $c === '?'
                || $c === ':'
                || $c === '@'
                || $c === '$'
                || $c === '#'
            ) {
                $token = $this->scanVariable($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                $prev = $token;

                continue;
            }

            if ($c === "'" || $c === '"' || $c === '`') {
                $token = $this->scanQuoted($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                $prev = $token;

                continue;
            }

            if ($c === '[') {
                $token = $this->scanBracket($sql, $len, $pos);
                $pos = $token->end;

                yield $token;

                $prev = $token;

                continue;
            }

            $token = $this->scanOperator($sql, $len, $pos);
            if ($token !== null) {
                $pos = $token->end;

                yield $token;

                $prev = $token;

                continue;
            }

            throw new ParseError(
                \sprintf('unrecognized token: %s', $c),
                $pos,
                $c,
            );
        }
    }

    private function isContextKeyword(
        string $class,
        ?TokenInterface $prev,
        string $sql,
        int $len,
        int $pos,
    ): bool {
        if ($class === FilterToken::class) {
            [$kind] = $this->peekKind($sql, $len, $pos);

            return $prev instanceof RpToken && $kind === 'lparen';
        }

        if ($class === OverToken::class) {
            [$kind] = $this->peekKind($sql, $len, $pos);

            return (
                $prev instanceof RpToken
                && ($kind === 'lparen' || $kind === 'id')
            );
        }

        [$kind, $p] = $this->peekKind($sql, $len, $pos);
        if ($kind !== 'id') {
            return false;
        }

        [$kind2] = $this->peekKind($sql, $len, $p);

        return $kind2 === 'kw:as';
    }

    /** @return array{0: string, 1: int} */
    private function peekKind(string $sql, int $len, int $pos): array
    {
        $pos = $this->skipTrivia($sql, $len, $pos);
        if ($pos >= $len) {
            return ['eof', $pos];
        }

        $c = $sql[$pos];
        if ($c === '(') {
            return ['lparen', $pos];
        }

        if (
            $c === '_'
            || $c >= 'a' && $c <= 'z'
            || $c >= 'A' && $c <= 'Z'
            || \ord($c) >= 0x80
        ) {
            $blob =
                ($c === 'X' || $c === 'x')
                && ($pos + 1) < $len
                && $sql[$pos + 1] === "'";
            if (!$blob) {
                $end = $this->scanIdent($sql, $len, $pos + 1);
                $word = \strtolower(\substr($sql, $pos, $end - $pos));

                return [
                    (self::KEYWORDS[$word] ?? null) === null
                        ? 'id'
                        : 'kw:' . $word,
                    $end,
                ];
            }
        }

        return ['other', $pos];
    }

    private function skipTrivia(string $sql, int $len, int $pos): int
    {
        while ($pos < $len) {
            $c = $sql[$pos];
            if (
                $c === ' '
                || $c === "\t"
                || $c === "\n"
                || $c === "\v"
                || $c === "\f"
                || $c === "\r"
            ) {
                $pos++;

                continue;
            }

            if ($c === '-' && \substr($sql, $pos, 2) === '--') {
                $pos = $this->skipLineComment($sql, $len, $pos);

                continue;
            }

            if ($c === '/' && \substr($sql, $pos, 2) === '/*') {
                $pos = $this->skipBlockComment($sql, $len, $pos);

                continue;
            }

            break;
        }

        return $pos;
    }

    private function scanNumber(
        string $sql,
        int $len,
        int $start,
    ): TokenInterface {
        $pos = $start;
        $sawDot = false;
        $sawExp = false;
        $sawHex = false;

        if (
            $sql[$pos] === '0'
            && ($pos + 1) < $len
            && ($sql[$pos + 1] === 'x' || $sql[$pos + 1] === 'X')
        ) {
            $sawHex = true;
            $pos += 2;
            $bodyStart = $pos;
            while (
                $pos < $len
                && ($this->isXdigit($sql[$pos]) || $sql[$pos] === '_')
            ) {
                $pos++;
            }
            if (
                $pos === $bodyStart
                || $sql[$bodyStart] === '_'
                || $sql[$pos - 1] === '_'
            ) {
                $text = \substr($sql, $start, $pos - $start);
                throw new ParseError(
                    \sprintf('unrecognized token: %s', $text),
                    $start,
                    $text,
                );
            }
        } elseif ($sql[$pos] === '.') {
            $sawDot = true;
            $pos++;
            while (
                $pos < $len
                && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
            ) {
                $pos++;
            }
        } else {
            while (
                $pos < $len
                && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
            ) {
                $pos++;
            }

            if ($pos < $len && $sql[$pos] === '.') {
                $next = ($pos + 1) < $len ? $sql[$pos + 1] : '';
                $digit = $this->isDigit($next);
                $exp = $next === 'e' || $next === 'E';
                if (
                    $digit
                    || $next === '_'
                    || $next === ''
                    || $exp && $this->expHasDigit($sql, $len, $pos + 1)
                ) {
                    $sawDot = true;
                    $pos++;
                    while (
                        $pos < $len
                        && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
                    ) {
                        $pos++;
                    }
                }
            }
        }

        if (
            !$sawHex
            && $pos < $len
            && ($sql[$pos] === 'e' || $sql[$pos] === 'E')
        ) {
            $k = $pos + 1;
            if ($k < $len && ($sql[$k] === '+' || $sql[$k] === '-')) {
                $k++;
            }
            if ($k < $len && ($this->isDigit($sql[$k]) || $sql[$k] === '_')) {
                $sawExp = true;
                $pos = $k;
                while (
                    $pos < $len
                    && ($this->isDigit($sql[$pos]) || $sql[$pos] === '_')
                ) {
                    $pos++;
                }
            } else {
                $text = \substr($sql, $start, $k - $start);
                throw new ParseError(
                    \sprintf('unrecognized token: %s', $text),
                    $start,
                    $text,
                );
            }
        }

        if ($pos < $len && $this->isIdentChar($sql[$pos])) {
            $pos = $this->scanIdent($sql, $len, $pos);
            $text = \substr($sql, $start, $pos - $start);
            throw new ParseError(
                \sprintf('unrecognized token: %s', $text),
                $start,
                $text,
            );
        }

        $text = \substr($sql, $start, $pos - $start);
        if (\str_contains($text, '_')) {
            $class = QnumberToken::class;
        } elseif ($sawHex || !$sawDot && !$sawExp) {
            $class = IntegerToken::class;
        } else {
            $class = RealToken::class;
        }

        return new $class($text, $start, $pos);
    }

    private function scanVariable(
        string $sql,
        int $len,
        int $start,
    ): TokenInterface {
        if ($sql[$start] === '?') {
            $pos = $start + 1;
            while ($pos < $len && $this->isDigit($sql[$pos])) {
                $pos++;
            }

            return new VariableToken(
                \substr($sql, $start, $pos - $start),
                $start,
                $pos,
            );
        }

        $pos = $start + 1;
        if ($pos >= $len || !$this->isIdentChar($sql[$pos])) {
            throw new ParseError(
                \sprintf('unrecognized token: %s', $sql[$start]),
                $start,
                $sql[$start],
            );
        }

        while ($pos < $len) {
            if ($this->isIdentChar($sql[$pos])) {
                $pos++;

                continue;
            }

            if (
                $sql[$pos] === ':'
                && ($pos + 1) < $len
                && $sql[$pos + 1] === ':'
                && ($pos + 2) < $len
                && $this->isIdentChar($sql[$pos + 2])
            ) {
                $pos += 2;

                continue;
            }

            break;
        }

        if ($pos < $len && $sql[$pos] === '(') {
            $close = \strpos($sql, ')', $pos);
            if ($close !== false && $close > ($pos + 1)) {
                $content = \substr($sql, $pos + 1, $close - $pos - 1);
                if (\strpbrk($content, " \t\n\v\f\r") === false) {
                    $pos = $close + 1;
                }
            }
        }

        return new VariableToken(
            \substr($sql, $start, $pos - $start),
            $start,
            $pos,
        );
    }

    private function scanQuoted(
        string $sql,
        int $len,
        int $start,
    ): TokenInterface {
        $q = $sql[$start];
        $pos = $start + 1;

        while ($pos < $len) {
            if ($sql[$pos] === $q) {
                if (($pos + 1) < $len && $sql[$pos + 1] === $q) {
                    $pos += 2;

                    continue;
                }

                $text = \substr($sql, $start, $pos + 1 - $start);

                return match ($q) {
                    "'" => new StringToken($text, $start, $pos + 1),
                    '"' => new DblquotedToken($text, $start, $pos + 1),
                    '`' => new BackquotedToken($text, $start, $pos + 1),
                };
            }

            $pos++;
        }

        throw new ParseError(
            \sprintf('unterminated string starting at offset %d', $start),
            $start,
            $q,
        );
    }

    private function scanBracket(
        string $sql,
        int $_len,
        int $start,
    ): TokenInterface {
        $close = \strpos($sql, ']', $start + 1);
        if ($close === false) {
            throw new ParseError(
                'unterminated bracket identifier',
                $start,
                '[',
            );
        }

        return new BracketToken(
            \substr($sql, $start, $close + 1 - $start),
            $start,
            $close + 1,
        );
    }

    private function scanBlob(string $sql, int $len, int $start): TokenInterface
    {
        $pos = $start + 2;
        $bodyStart = $pos;
        while ($pos < $len && $this->isXdigit($sql[$pos])) {
            $pos++;
        }

        if ($pos >= $len || $sql[$pos] !== "'") {
            throw new ParseError(
                'unterminated blob literal',
                $start,
                \substr($sql, $start, 2),
            );
        }

        if ((($pos - $bodyStart) % 2) !== 0) {
            throw new ParseError(
                \sprintf('blob literal with odd hex length: %s', \substr(
                    $sql,
                    $start,
                    $pos + 1 - $start,
                )),
                $start,
                \substr($sql, $start, $pos + 1 - $start),
            );
        }

        return new BlobToken(
            \substr($sql, $start, $pos + 1 - $start),
            $start,
            $pos + 1,
        );
    }

    private function scanOperator(
        string $sql,
        int $len,
        int $start,
    ): ?TokenInterface {
        $c = $sql[$start];
        $next = ($start + 1) < $len ? $sql[$start + 1] : '';

        if ($c === '-') {
            if (\substr($sql, $start, 3) === '->>') {
                return new PtrToken('->>', $start, $start + 3);
            }

            if (\substr($sql, $start, 2) === '->') {
                return new PtrToken('->', $start, $start + 2);
            }

            return new MinusToken('-', $start, $start + 1);
        }

        if ($c === '<') {
            return match ($next) {
                '<' => new LShiftToken('<<', $start, $start + 2),
                '=' => new LeToken('<=', $start, $start + 2),
                '>' => new NeToken('<>', $start, $start + 2),
                default => new LtToken('<', $start, $start + 1),
            };
        }

        if ($c === '>') {
            return match ($next) {
                '>' => new RShiftToken('>>', $start, $start + 2),
                '=' => new GeToken('>=', $start, $start + 2),
                default => new GtToken('>', $start, $start + 1),
            };
        }

        if ($c === '|') {
            return $next === '|'
                ? new ConcatToken('||', $start, $start + 2)
                : new BitOrToken('|', $start, $start + 1);
        }

        if ($c === '=') {
            return $next === '='
                ? new EqToken('==', $start, $start + 2)
                : new EqToken('=', $start, $start + 1);
        }

        if ($c === '!') {
            if ($next === '=') {
                return new NeToken('!=', $start, $start + 2);
            }

            throw new ParseError('unrecognized token: !', $start, '!');
        }

        return match ($c) {
            '(' => new LpToken('(', $start, $start + 1),
            ')' => new RpToken(')', $start, $start + 1),
            ',' => new CommaToken(',', $start, $start + 1),
            '.' => new DotToken('.', $start, $start + 1),
            ';' => new SemicolonToken(';', $start, $start + 1),
            '*' => new StarToken('*', $start, $start + 1),
            '+' => new PlusToken('+', $start, $start + 1),
            '/' => new SlashToken('/', $start, $start + 1),
            '%' => new PercentToken('%', $start, $start + 1),
            '&' => new BitAndToken('&', $start, $start + 1),
            '~' => new BitNotToken('~', $start, $start + 1),
            default => null,
        };
    }

    private function skipLineComment(string $sql, int $len, int $pos): int
    {
        $pos += 2;
        while ($pos < $len && $sql[$pos] !== "\n") {
            $pos++;
        }

        return $pos;
    }

    private function skipBlockComment(string $sql, int $len, int $pos): int
    {
        $pos += 2;
        while (($pos + 1) < $len && \substr($sql, $pos, 2) !== '*/') {
            $pos++;
        }

        return ($pos + 1) < $len ? $pos + 2 : $len;
    }

    private function expHasDigit(string $sql, int $len, int $k): bool
    {
        if ($k < $len && ($sql[$k] === '+' || $sql[$k] === '-')) {
            $k++;
        }

        return $k < $len && $this->isDigit($sql[$k]);
    }

    private function scanIdent(string $sql, int $len, int $pos): int
    {
        while ($pos < $len && $this->isIdentChar($sql[$pos])) {
            $pos++;
        }

        return $pos;
    }

    private function isDigit(string $c): bool
    {
        return $c >= '0' && $c <= '9';
    }

    private function isXdigit(string $c): bool
    {
        return (
            $this->isDigit($c)
            || $c >= 'a'
            && $c <= 'f'
            || $c >= 'A'
            && $c <= 'F'
        );
    }

    private function isIdentChar(string $c): bool
    {
        return (
            $c === '_'
            || $c >= 'a'
            && $c <= 'z'
            || $c >= 'A'
            && $c <= 'Z'
            || $this->isDigit($c)
            || \ord($c) >= 0x80
        );
    }
}
