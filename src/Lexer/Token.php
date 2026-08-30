<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Lexer;

/**
 * Not readonly, unlike the AST it feeds. A readonly property is written
 * through zend_std_write_property rather than the inline assignment, and
 * a token is built for every word and every bracket in the input, so the
 * check costs more here than anywhere else in the parser. Nothing writes
 * to a token after the lexer hands it over.
 */
final class Token
{
    /**
     * Token kinds are plain integers rather than an enum because every
     * token in a statement is compared against them. Comparing two
     * integers is inlined; comparing two enum instances is a call into
     * zend_is_identical, and a kind reaches a dozen of those on the way
     * down a match. Integers also index a table directly, which is how
     * the states that dispatch on a kind now choose their branch.
     *
     * Anything typed `Token::KIND_*` takes one of these and nothing else.
     */
    public const int KIND_ABORT = 1;
    public const int KIND_ACTION = 2;
    public const int KIND_ADD = 3;
    public const int KIND_AFTER = 4;
    public const int KIND_ALL = 5;
    public const int KIND_ALTER = 6;
    public const int KIND_ALWAYS = 7;
    public const int KIND_ANALYZE = 8;
    public const int KIND_AND = 9;
    public const int KIND_AS = 10;
    public const int KIND_ASC = 11;
    public const int KIND_ATTACH = 12;
    public const int KIND_AUTOINCREMENT = 13;
    public const int KIND_BEFORE = 14;
    public const int KIND_BEGIN = 15;
    public const int KIND_BETWEEN = 16;
    public const int KIND_BY = 17;
    public const int KIND_CASCADE = 18;
    public const int KIND_CASE = 19;
    public const int KIND_CAST = 20;
    public const int KIND_CHECK = 21;
    public const int KIND_COLLATE = 22;
    public const int KIND_COLUMN = 23;
    public const int KIND_COMMIT = 24;
    public const int KIND_CONFLICT = 25;
    public const int KIND_CONSTRAINT = 26;
    public const int KIND_CREATE = 27;
    public const int KIND_CROSS = 28;
    public const int KIND_CURRENT = 29;
    public const int KIND_CURRENT_DATE = 30;
    public const int KIND_CURRENT_TIME = 31;
    public const int KIND_CURRENT_TIMESTAMP = 32;
    public const int KIND_DATABASE = 33;
    public const int KIND_DEFAULT = 34;
    public const int KIND_DEFERRABLE = 35;
    public const int KIND_DEFERRED = 36;
    public const int KIND_DELETE = 37;
    public const int KIND_DESC = 38;
    public const int KIND_DETACH = 39;
    public const int KIND_DISTINCT = 40;
    public const int KIND_DO = 41;
    public const int KIND_DROP = 42;
    public const int KIND_EACH = 43;
    public const int KIND_ELSE = 44;
    public const int KIND_END = 45;
    public const int KIND_ESCAPE = 46;
    public const int KIND_EXCEPT = 47;
    public const int KIND_EXCLUDE = 48;
    public const int KIND_EXCLUSIVE = 49;
    public const int KIND_EXISTS = 50;
    public const int KIND_EXPLAIN = 51;
    public const int KIND_FAIL = 52;
    public const int KIND_FALSE = 53;
    public const int KIND_FILTER = 54;
    public const int KIND_FIRST = 55;
    public const int KIND_FOLLOWING = 56;
    public const int KIND_FOR = 57;
    public const int KIND_FOREIGN = 58;
    public const int KIND_FROM = 59;
    public const int KIND_FULL = 60;
    public const int KIND_GENERATED = 61;
    public const int KIND_GLOB = 62;
    public const int KIND_GROUP = 63;
    public const int KIND_GROUPS = 64;
    public const int KIND_HAVING = 65;
    public const int KIND_IF = 66;
    public const int KIND_IGNORE = 67;
    public const int KIND_IMMEDIATE = 68;
    public const int KIND_IN = 69;
    public const int KIND_INDEX = 70;
    public const int KIND_INDEXED = 71;
    public const int KIND_INITIALLY = 72;
    public const int KIND_INNER = 73;
    public const int KIND_INSERT = 74;
    public const int KIND_INSTEAD = 75;
    public const int KIND_INTERSECT = 76;
    public const int KIND_INTO = 77;
    public const int KIND_IS = 78;
    public const int KIND_ISNULL = 79;
    public const int KIND_JOIN = 80;
    public const int KIND_KEY = 81;
    public const int KIND_LAST = 82;
    public const int KIND_LEFT = 83;
    public const int KIND_LIKE = 84;
    public const int KIND_LIMIT = 85;
    public const int KIND_MATCH = 86;
    public const int KIND_MATERIALIZED = 87;
    public const int KIND_NATURAL = 88;
    public const int KIND_NO = 89;
    public const int KIND_NOT = 90;
    public const int KIND_NOTHING = 91;
    public const int KIND_NOTNULL = 92;
    public const int KIND_NULL = 93;
    public const int KIND_NULLS = 94;
    public const int KIND_OF = 95;
    public const int KIND_OFFSET = 96;
    public const int KIND_ON = 97;
    public const int KIND_OR = 98;
    public const int KIND_ORDER = 99;
    public const int KIND_OTHERS = 100;
    public const int KIND_OUTER = 101;
    public const int KIND_OVER = 102;
    public const int KIND_PARTITION = 103;
    public const int KIND_PLAN = 104;
    public const int KIND_PRAGMA = 105;
    public const int KIND_PRECEDING = 106;
    public const int KIND_PRIMARY = 107;
    public const int KIND_QUERY = 108;
    public const int KIND_RAISE = 109;
    public const int KIND_RANGE = 110;
    public const int KIND_RECURSIVE = 111;
    public const int KIND_REFERENCES = 112;
    public const int KIND_REGEXP = 113;
    public const int KIND_REINDEX = 114;
    public const int KIND_RELEASE = 115;
    public const int KIND_RENAME = 116;
    public const int KIND_REPLACE = 117;
    public const int KIND_RESTRICT = 118;
    public const int KIND_RETURNING = 119;
    public const int KIND_RIGHT = 120;
    public const int KIND_ROLLBACK = 121;
    public const int KIND_ROW = 122;
    public const int KIND_ROWS = 123;
    public const int KIND_SAVEPOINT = 124;
    public const int KIND_SELECT = 125;
    public const int KIND_SET = 126;
    public const int KIND_TABLE = 127;
    public const int KIND_TEMP = 128;
    public const int KIND_THEN = 129;
    public const int KIND_TIES = 130;
    public const int KIND_TO = 131;
    public const int KIND_TRANSACTION = 132;
    public const int KIND_TRIGGER = 133;
    public const int KIND_TRUE = 134;
    public const int KIND_UNBOUNDED = 135;
    public const int KIND_UNION = 136;
    public const int KIND_UNIQUE = 137;
    public const int KIND_UPDATE = 138;
    public const int KIND_USING = 139;
    public const int KIND_VACUUM = 140;
    public const int KIND_VALUES = 141;
    public const int KIND_VIEW = 142;
    public const int KIND_VIRTUAL = 143;
    public const int KIND_WHEN = 144;
    public const int KIND_WHERE = 145;
    public const int KIND_WINDOW = 146;
    public const int KIND_WITH = 147;
    public const int KIND_WITHIN = 148;
    public const int KIND_WITHOUT = 149;

    public const int KIND_IDENTIFIER = 150;
    public const int KIND_DOUBLE_QUOTED = 151;
    public const int KIND_BACKQUOTED = 152;
    public const int KIND_BRACKET = 153;
    public const int KIND_INTEGER = 154;
    public const int KIND_REAL = 155;
    public const int KIND_STRING_LITERAL = 156;
    public const int KIND_BLOB = 157;
    public const int KIND_VARIABLE = 158;

    public const int KIND_COMMA = 159;
    public const int KIND_DOT = 160;
    public const int KIND_SEMICOLON = 161;
    public const int KIND_LEFT_PAREN = 162;
    public const int KIND_RIGHT_PAREN = 163;
    public const int KIND_STAR = 164;
    public const int KIND_PLUS = 165;
    public const int KIND_MINUS = 166;
    public const int KIND_SLASH = 167;
    public const int KIND_PERCENT = 168;
    public const int KIND_BIT_AND = 169;
    public const int KIND_BIT_OR = 170;
    public const int KIND_BIT_NOT = 171;
    public const int KIND_CONCAT = 172;
    public const int KIND_EQUAL = 173;
    public const int KIND_NOT_EQUAL = 174;
    public const int KIND_LESS_THAN = 175;
    public const int KIND_LESS_EQUAL = 176;
    public const int KIND_GREATER_THAN = 177;
    public const int KIND_GREATER_EQUAL = 178;
    public const int KIND_LEFT_SHIFT = 179;
    public const int KIND_RIGHT_SHIFT = 180;
    public const int KIND_POINTER = 181;

    private const int KIND_COUNT = 181;

    /** @var array<string, Token::KIND_*> */
    public const array KEYWORDS = [
        'abort' => self::KIND_ABORT,
        'action' => self::KIND_ACTION,
        'add' => self::KIND_ADD,
        'after' => self::KIND_AFTER,
        'all' => self::KIND_ALL,
        'alter' => self::KIND_ALTER,
        'always' => self::KIND_ALWAYS,
        'analyze' => self::KIND_ANALYZE,
        'and' => self::KIND_AND,
        'as' => self::KIND_AS,
        'asc' => self::KIND_ASC,
        'attach' => self::KIND_ATTACH,
        'autoincrement' => self::KIND_AUTOINCREMENT,
        'before' => self::KIND_BEFORE,
        'begin' => self::KIND_BEGIN,
        'between' => self::KIND_BETWEEN,
        'by' => self::KIND_BY,
        'cascade' => self::KIND_CASCADE,
        'case' => self::KIND_CASE,
        'cast' => self::KIND_CAST,
        'check' => self::KIND_CHECK,
        'collate' => self::KIND_COLLATE,
        'column' => self::KIND_COLUMN,
        'commit' => self::KIND_COMMIT,
        'conflict' => self::KIND_CONFLICT,
        'constraint' => self::KIND_CONSTRAINT,
        'create' => self::KIND_CREATE,
        'cross' => self::KIND_CROSS,
        'current' => self::KIND_CURRENT,
        'current_date' => self::KIND_CURRENT_DATE,
        'current_time' => self::KIND_CURRENT_TIME,
        'current_timestamp' => self::KIND_CURRENT_TIMESTAMP,
        'database' => self::KIND_DATABASE,
        'default' => self::KIND_DEFAULT,
        'deferrable' => self::KIND_DEFERRABLE,
        'deferred' => self::KIND_DEFERRED,
        'delete' => self::KIND_DELETE,
        'desc' => self::KIND_DESC,
        'detach' => self::KIND_DETACH,
        'distinct' => self::KIND_DISTINCT,
        'do' => self::KIND_DO,
        'drop' => self::KIND_DROP,
        'each' => self::KIND_EACH,
        'else' => self::KIND_ELSE,
        'end' => self::KIND_END,
        'escape' => self::KIND_ESCAPE,
        'except' => self::KIND_EXCEPT,
        'exclude' => self::KIND_EXCLUDE,
        'exclusive' => self::KIND_EXCLUSIVE,
        'exists' => self::KIND_EXISTS,
        'explain' => self::KIND_EXPLAIN,
        'fail' => self::KIND_FAIL,
        'filter' => self::KIND_FILTER,
        'first' => self::KIND_FIRST,
        'following' => self::KIND_FOLLOWING,
        'for' => self::KIND_FOR,
        'foreign' => self::KIND_FOREIGN,
        'from' => self::KIND_FROM,
        'full' => self::KIND_FULL,
        'generated' => self::KIND_GENERATED,
        'glob' => self::KIND_GLOB,
        'group' => self::KIND_GROUP,
        'groups' => self::KIND_GROUPS,
        'having' => self::KIND_HAVING,
        'if' => self::KIND_IF,
        'ignore' => self::KIND_IGNORE,
        'immediate' => self::KIND_IMMEDIATE,
        'in' => self::KIND_IN,
        'index' => self::KIND_INDEX,
        'indexed' => self::KIND_INDEXED,
        'initially' => self::KIND_INITIALLY,
        'inner' => self::KIND_INNER,
        'insert' => self::KIND_INSERT,
        'instead' => self::KIND_INSTEAD,
        'intersect' => self::KIND_INTERSECT,
        'into' => self::KIND_INTO,
        'is' => self::KIND_IS,
        'isnull' => self::KIND_ISNULL,
        'join' => self::KIND_JOIN,
        'key' => self::KIND_KEY,
        'last' => self::KIND_LAST,
        'left' => self::KIND_LEFT,
        'like' => self::KIND_LIKE,
        'limit' => self::KIND_LIMIT,
        'match' => self::KIND_MATCH,
        'materialized' => self::KIND_MATERIALIZED,
        'natural' => self::KIND_NATURAL,
        'no' => self::KIND_NO,
        'not' => self::KIND_NOT,
        'nothing' => self::KIND_NOTHING,
        'notnull' => self::KIND_NOTNULL,
        'null' => self::KIND_NULL,
        'nulls' => self::KIND_NULLS,
        'of' => self::KIND_OF,
        'offset' => self::KIND_OFFSET,
        'on' => self::KIND_ON,
        'or' => self::KIND_OR,
        'order' => self::KIND_ORDER,
        'others' => self::KIND_OTHERS,
        'outer' => self::KIND_OUTER,
        'over' => self::KIND_OVER,
        'partition' => self::KIND_PARTITION,
        'plan' => self::KIND_PLAN,
        'pragma' => self::KIND_PRAGMA,
        'preceding' => self::KIND_PRECEDING,
        'primary' => self::KIND_PRIMARY,
        'query' => self::KIND_QUERY,
        'raise' => self::KIND_RAISE,
        'range' => self::KIND_RANGE,
        'recursive' => self::KIND_RECURSIVE,
        'references' => self::KIND_REFERENCES,
        'regexp' => self::KIND_REGEXP,
        'reindex' => self::KIND_REINDEX,
        'release' => self::KIND_RELEASE,
        'rename' => self::KIND_RENAME,
        'replace' => self::KIND_REPLACE,
        'restrict' => self::KIND_RESTRICT,
        'returning' => self::KIND_RETURNING,
        'right' => self::KIND_RIGHT,
        'rollback' => self::KIND_ROLLBACK,
        'row' => self::KIND_ROW,
        'rows' => self::KIND_ROWS,
        'savepoint' => self::KIND_SAVEPOINT,
        'select' => self::KIND_SELECT,
        'set' => self::KIND_SET,
        'table' => self::KIND_TABLE,
        'temp' => self::KIND_TEMP,
        'temporary' => self::KIND_TEMP,
        'then' => self::KIND_THEN,
        'ties' => self::KIND_TIES,
        'to' => self::KIND_TO,
        'transaction' => self::KIND_TRANSACTION,
        'trigger' => self::KIND_TRIGGER,
        'unbounded' => self::KIND_UNBOUNDED,
        'union' => self::KIND_UNION,
        'unique' => self::KIND_UNIQUE,
        'update' => self::KIND_UPDATE,
        'using' => self::KIND_USING,
        'vacuum' => self::KIND_VACUUM,
        'values' => self::KIND_VALUES,
        'view' => self::KIND_VIEW,
        'virtual' => self::KIND_VIRTUAL,
        'when' => self::KIND_WHEN,
        'where' => self::KIND_WHERE,
        'window' => self::KIND_WINDOW,
        'with' => self::KIND_WITH,
        'within' => self::KIND_WITHIN,
        'without' => self::KIND_WITHOUT,
    ];

    /**
     * Keywords that can never stand in for a name, however the grammar
     * would otherwise allow one.
     *
     * @var list<Token::KIND_*>
     */
    private const array NEVER_NAME = [
        self::KIND_ADD,
        self::KIND_ALL,
        self::KIND_ALTER,
        self::KIND_AND,
        self::KIND_AS,
        self::KIND_AUTOINCREMENT,
        self::KIND_BETWEEN,
        self::KIND_CASE,
        self::KIND_CHECK,
        self::KIND_COLLATE,
        self::KIND_COMMIT,
        self::KIND_CONSTRAINT,
        self::KIND_CREATE,
        self::KIND_DEFAULT,
        self::KIND_DEFERRABLE,
        self::KIND_DELETE,
        self::KIND_DISTINCT,
        self::KIND_DROP,
        self::KIND_ELSE,
        self::KIND_ESCAPE,
        self::KIND_EXCEPT,
        self::KIND_EXISTS,
        self::KIND_FOREIGN,
        self::KIND_FROM,
        self::KIND_GROUP,
        self::KIND_HAVING,
        self::KIND_IN,
        self::KIND_INDEX,
        self::KIND_INSERT,
        self::KIND_INTERSECT,
        self::KIND_INTO,
        self::KIND_IS,
        self::KIND_ISNULL,
        self::KIND_JOIN,
        self::KIND_LIMIT,
        self::KIND_NOT,
        self::KIND_NOTHING,
        self::KIND_NOTNULL,
        self::KIND_NULL,
        self::KIND_ON,
        self::KIND_OR,
        self::KIND_ORDER,
        self::KIND_PRIMARY,
        self::KIND_REFERENCES,
        self::KIND_RETURNING,
        self::KIND_SELECT,
        self::KIND_SET,
        self::KIND_TABLE,
        self::KIND_THEN,
        self::KIND_TO,
        self::KIND_TRANSACTION,
        self::KIND_UNION,
        self::KIND_UNIQUE,
        self::KIND_UPDATE,
        self::KIND_USING,
        self::KIND_VALUES,
        self::KIND_WHEN,
        self::KIND_WHERE,
        self::KIND_WINDOW,
        self::KIND_OVER,
        self::KIND_FILTER,
    ];

    /** @var list<Token::KIND_*> */
    private const array ALWAYS_NAME = [
        self::KIND_IDENTIFIER,
        self::KIND_TRUE,
        self::KIND_FALSE,
        self::KIND_STRING_LITERAL,
        self::KIND_DOUBLE_QUOTED,
        self::KIND_BACKQUOTED,
        self::KIND_BRACKET,
    ];

    /** @param Token::KIND_* $kind */
    public function __construct(
        public int $kind,
        public string $text,
        public int $start,
        public int $end,
    ) {}

    /** @param Token::KIND_* $kind */
    public static function unquotedText(int $kind, string $text): string
    {
        $inner = \substr($text, 1, -1);

        return match ($kind) {
            self::KIND_STRING_LITERAL => \str_replace("''", "'", $inner),
            self::KIND_DOUBLE_QUOTED => \str_replace('""', '"', $inner),
            self::KIND_BACKQUOTED => \str_replace('``', '`', $inner),
            self::KIND_BRACKET => \str_replace(']]', ']', $inner),
            default => $inner,
        };
    }

    public function unquoted(): string
    {
        return self::unquotedText($this->kind, $this->text);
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

    /** @param Token::KIND_* $kind */
    public static function isKeyword(int $kind): bool
    {
        return self::keywordKinds()[$kind] ?? false;
    }

    /** @param Token::KIND_* $kind */
    public static function isName(int $kind): bool
    {
        /** @var list<bool>|null $names */
        static $names = null;

        if ($names === null) {
            $names = self::keywordKinds();

            foreach (self::NEVER_NAME as $never) {
                $names[$never] = false;
            }

            foreach (self::ALWAYS_NAME as $always) {
                $names[$always] = true;
            }
        }

        return $names[$kind] ?? false;
    }

    /** @param Token::KIND_* $kind */
    public static function isExpressionName(int $kind): bool
    {
        return match ($kind) {
            self::KIND_RAISE, self::KIND_CAST => false,
            default => self::isName($kind) && !self::isCtimeKeyword($kind),
        };
    }

    /** @param Token::KIND_* $kind */
    public static function isJoinKeyword(int $kind): bool
    {
        return match ($kind) {
            self::KIND_CROSS,
            self::KIND_FULL,
            self::KIND_INNER,
            self::KIND_LEFT,
            self::KIND_NATURAL,
            self::KIND_OUTER,
            self::KIND_RIGHT,
                => true,
            default => false,
        };
    }

    /** @param Token::KIND_* $kind */
    public static function isLikeOperator(int $kind): bool
    {
        return match ($kind) {
            self::KIND_GLOB, self::KIND_LIKE, self::KIND_REGEXP => true,
            default => false,
        };
    }

    /** @param Token::KIND_* $kind */
    public static function isCtimeKeyword(int $kind): bool
    {
        return match ($kind) {
            self::KIND_CURRENT_DATE,
            self::KIND_CURRENT_TIME,
            self::KIND_CURRENT_TIMESTAMP,
                => true,
            default => false,
        };
    }

    /**
     * Indexed by kind so the predicates cost an array offset. Packed,
     * hence the unused slot at zero.
     *
     * @return list<bool>
     */
    private static function keywordKinds(): array
    {
        /** @var list<bool>|null $keywords */
        static $keywords = null;

        if ($keywords === null) {
            $keywords = \array_fill(0, self::KIND_COUNT + 1, false);

            foreach (self::KEYWORDS as $kind) {
                $keywords[$kind] = true;
            }
        }

        return $keywords;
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
