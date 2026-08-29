<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;

/** @api */
final readonly class Token
{
    /** @var array<string, TokenKind> */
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

    public function blobHex(): string
    {
        return \substr($this->text, 2, -1);
    }

    public function varName(): string
    {
        return \substr($this->text, 1);
    }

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

    private const string IDENTIFIER_BYTES =
        '_'
            . 'abcdefghijklmnopqrstuvwxyz'
            . 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'
            . '0123456789';

    public static function scanEnd(string $sql, int $pos): int
    {
        $end = $pos + \strspn($sql, self::IDENTIFIER_BYTES, $pos);

        if ($end < \strlen($sql) && $sql[$end] >= "\x80") {
            $end += \strspn($sql, self::identifierBytesWithHigh(), $end);
        }

        return $end;
    }

    private static function identifierBytesWithHigh(): string
    {
        static $bytes = null;

        return $bytes ??=
            self::IDENTIFIER_BYTES
            . \implode('', \array_map(\chr(...), \range(0x80, 0xFF)));
    }
}
