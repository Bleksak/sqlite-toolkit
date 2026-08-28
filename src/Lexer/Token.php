<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;

/**
 * @api A single lexer token: its kind, raw source text, and byte span.
 */
final readonly class Token
{
    /**
     * The 148 SQLite keywords, word => kind.
     *
     * @var array<string, TokenKind>
     */
    public const array KEYWORDS = [
        'abort' => TokenKind::Abort,
        'action' => TokenKind::Action,
        'add' => TokenKind::Add,
        'after' => TokenKind::After,
        'all' => TokenKind::All,
        'alter' => TokenKind::Alter,
        'always' => TokenKind::Always,
        'analyze' => TokenKind::Analyze,
        'and' => TokenKind::And,
        'as' => TokenKind::As,
        'asc' => TokenKind::Asc,
        'attach' => TokenKind::Attach,
        'autoincrement' => TokenKind::Autoincrement,
        'before' => TokenKind::Before,
        'begin' => TokenKind::Begin,
        'between' => TokenKind::Between,
        'by' => TokenKind::By,
        'cascade' => TokenKind::Cascade,
        'case' => TokenKind::Case,
        'cast' => TokenKind::Cast,
        'check' => TokenKind::Check,
        'collate' => TokenKind::Collate,
        'column' => TokenKind::Column,
        'commit' => TokenKind::Commit,
        'conflict' => TokenKind::Conflict,
        'constraint' => TokenKind::Constraint,
        'create' => TokenKind::Create,
        'cross' => TokenKind::Cross,
        'current' => TokenKind::Current,
        'current_date' => TokenKind::CurrentDate,
        'current_time' => TokenKind::CurrentTime,
        'current_timestamp' => TokenKind::CurrentTimestamp,
        'database' => TokenKind::Database,
        'default' => TokenKind::Default,
        'deferrable' => TokenKind::Deferrable,
        'deferred' => TokenKind::Deferred,
        'delete' => TokenKind::Delete,
        'desc' => TokenKind::Desc,
        'detach' => TokenKind::Detach,
        'distinct' => TokenKind::Distinct,
        'do' => TokenKind::Do,
        'drop' => TokenKind::Drop,
        'each' => TokenKind::Each,
        'else' => TokenKind::Else,
        'end' => TokenKind::End,
        'escape' => TokenKind::Escape,
        'except' => TokenKind::Except,
        'exclude' => TokenKind::Exclude,
        'exclusive' => TokenKind::Exclusive,
        'exists' => TokenKind::Exists,
        'explain' => TokenKind::Explain,
        'fail' => TokenKind::Fail,
        'filter' => TokenKind::Filter,
        'first' => TokenKind::First,
        'following' => TokenKind::Following,
        'for' => TokenKind::For,
        'foreign' => TokenKind::Foreign,
        'from' => TokenKind::From,
        'full' => TokenKind::Full,
        'generated' => TokenKind::Generated,
        'glob' => TokenKind::Glob,
        'group' => TokenKind::Group,
        'groups' => TokenKind::Groups,
        'having' => TokenKind::Having,
        'if' => TokenKind::If,
        'ignore' => TokenKind::Ignore,
        'immediate' => TokenKind::Immediate,
        'in' => TokenKind::In,
        'index' => TokenKind::Index,
        'indexed' => TokenKind::Indexed,
        'initially' => TokenKind::Initially,
        'inner' => TokenKind::Inner,
        'insert' => TokenKind::Insert,
        'instead' => TokenKind::Instead,
        'intersect' => TokenKind::Intersect,
        'into' => TokenKind::Into,
        'is' => TokenKind::Is,
        'isnull' => TokenKind::Isnull,
        'join' => TokenKind::Join,
        'key' => TokenKind::Key,
        'last' => TokenKind::Last,
        'left' => TokenKind::Left,
        'like' => TokenKind::Like,
        'limit' => TokenKind::Limit,
        'match' => TokenKind::Match,
        'materialized' => TokenKind::Materialized,
        'natural' => TokenKind::Natural,
        'no' => TokenKind::No,
        'not' => TokenKind::Not,
        'nothing' => TokenKind::Nothing,
        'notnull' => TokenKind::Notnull,
        'null' => TokenKind::Null,
        'nulls' => TokenKind::Nulls,
        'of' => TokenKind::Of,
        'offset' => TokenKind::Offset,
        'on' => TokenKind::On,
        'or' => TokenKind::Or,
        'order' => TokenKind::Order,
        'others' => TokenKind::Others,
        'outer' => TokenKind::Outer,
        'over' => TokenKind::Over,
        'partition' => TokenKind::Partition,
        'plan' => TokenKind::Plan,
        'pragma' => TokenKind::Pragma,
        'preceding' => TokenKind::Preceding,
        'primary' => TokenKind::Primary,
        'query' => TokenKind::Query,
        'raise' => TokenKind::Raise,
        'range' => TokenKind::Range,
        'recursive' => TokenKind::Recursive,
        'references' => TokenKind::References,
        'regexp' => TokenKind::Regexp,
        'reindex' => TokenKind::Reindex,
        'release' => TokenKind::Release,
        'rename' => TokenKind::Rename,
        'replace' => TokenKind::Replace,
        'restrict' => TokenKind::Restrict,
        'returning' => TokenKind::Returning,
        'right' => TokenKind::Right,
        'rollback' => TokenKind::Rollback,
        'row' => TokenKind::Row,
        'rows' => TokenKind::Rows,
        'savepoint' => TokenKind::Savepoint,
        'select' => TokenKind::Select,
        'set' => TokenKind::Set,
        'table' => TokenKind::Table,
        'temp' => TokenKind::Temp,
        'temporary' => TokenKind::Temp,
        'then' => TokenKind::Then,
        'ties' => TokenKind::Ties,
        'to' => TokenKind::To,
        'transaction' => TokenKind::Transaction,
        'trigger' => TokenKind::Trigger,
        'unbounded' => TokenKind::Unbounded,
        'union' => TokenKind::Union,
        'unique' => TokenKind::Unique,
        'update' => TokenKind::Update,
        'using' => TokenKind::Using,
        'vacuum' => TokenKind::Vacuum,
        'values' => TokenKind::Values,
        'view' => TokenKind::View,
        'virtual' => TokenKind::Virtual,
        'when' => TokenKind::When,
        'where' => TokenKind::Where,
        'window' => TokenKind::Window,
        'with' => TokenKind::With,
        'within' => TokenKind::Within,
        'without' => TokenKind::Without,
    ];

    public function __construct(
        public TokenKind $kind,
        public string $text,
        public int $start,
        public int $end,
    ) {}

    /** The name of a quoted token, unescaped (doubled quotes collapsed). */
    public function unquoted(): string
    {
        $inner = \substr($this->text, 1, -1);

        return match ($this->kind) {
            TokenKind::StringLiteral => \str_replace("''", "'", $inner),
            TokenKind::DoubleQuoted => \str_replace('""', '"', $inner),
            TokenKind::Backquoted => \str_replace('``', '`', $inner),
            TokenKind::Bracket => \str_replace(']]', ']', $inner),
            default => $inner,
        };
    }

    /** Hex body of a Blob token, without the X'' wrapper. */
    public function blobHex(): string
    {
        return \substr($this->text, 2, -1);
    }

    /** Name of a Variable token, without the prefix character. */
    public function varName(): string
    {
        return \substr($this->text, 1);
    }

    /** Lowercased text of a word token. */
    public function word(): string
    {
        return \strtolower($this->text);
    }

    public static function isIdentStart(string $c): bool
    {
        return (
            $c === '_'
            || $c >= 'a'
            && $c <= 'z'
            || $c >= 'A'
            && $c <= 'Z'
            || \ord($c) >= 0x80
        );
    }

    public static function isIdentChar(string $c): bool
    {
        return self::isIdentStart($c) || \ctype_digit($c);
    }

    /**
     * The ASCII bytes that may appear inside an identifier.
     *
     * The bytes from 0x80 up belong in a name too — SQLite takes them
     * as part of one so that identifiers may be written in UTF-8 — and
     * they are deliberately not here. strspn scans its whole character
     * set at the byte that stops it, and that byte is most of its work:
     * with the high range included a five-character name costs 51 ns
     * and a thirty-character one 54, so it is the stop and not the
     * length being paid for. Those 128 bytes would be charged to every
     * identifier in the input to serve the few that need them.
     */
    private const string IDENTIFIER_BYTES =
        '_'
            . 'abcdefghijklmnopqrstuvwxyz'
            . 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'
            . '0123456789';

    /**
     * Scan identifier characters starting at $pos; return the end
     * position.
     *
     * One strspn() over the byte set rather than a loop of
     * per-character checks: identifier scanning is the hottest path in
     * the lexer, and this asks the question once instead of once per
     * byte.
     */
    public static function scanEnd(string $sql, int $pos): int
    {
        $end = $pos + \strspn($sql, self::IDENTIFIER_BYTES, $pos);

        // Stopped on a high byte, so the name goes on in UTF-8: finish
        // it with the set that has those, which from here costs the few
        // names written that way and nothing else.
        if ($end < \strlen($sql) && $sql[$end] >= "\x80") {
            $end += \strspn($sql, self::identifierBytesWithHigh(), $end);
        }

        return $end;
    }

    /**
     * IDENTIFIER_BYTES and every byte from 0x80 up. Built once rather
     * than declared: a constant expression cannot spell out the high
     * range without 128 escapes.
     */
    private static function identifierBytesWithHigh(): string
    {
        static $bytes = null;

        return $bytes ??=
            self::IDENTIFIER_BYTES
            . \implode('', \array_map(\chr(...), \range(0x80, 0xFF)));
    }
}
