<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Enum;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The kind of a lexer token.
 */
enum TokenKind: string
{
    // ------------------------------------------------------------------ keywords

    case Abort = 'abort';
    case Action = 'action';
    case Add = 'add';
    case After = 'after';
    case All = 'all';
    case Alter = 'alter';
    case Always = 'always';
    case Analyze = 'analyze';
    case And = 'and';
    case As = 'as';
    case Asc = 'asc';
    case Attach = 'attach';
    case Autoincrement = 'autoincrement';
    case Before = 'before';
    case Begin = 'begin';
    case Between = 'between';
    case By = 'by';
    case Cascade = 'cascade';
    case Case = 'case';
    case Cast = 'cast';
    case Check = 'check';
    case Collate = 'collate';
    case Column = 'column';
    case Commit = 'commit';
    case Conflict = 'conflict';
    case Constraint = 'constraint';
    case Create = 'create';
    case Cross = 'cross';
    case Current = 'current';
    case CurrentDate = 'current_date';
    case CurrentTime = 'current_time';
    case CurrentTimestamp = 'current_timestamp';
    case Database = 'database';
    case Default = 'default';
    case Deferrable = 'deferrable';
    case Deferred = 'deferred';
    case Delete = 'delete';
    case Desc = 'desc';
    case Detach = 'detach';
    case Distinct = 'distinct';
    case Do = 'do';
    case Drop = 'drop';
    case Each = 'each';
    case Else = 'else';
    case End = 'end';
    case Escape = 'escape';
    case Except = 'except';
    case Exclude = 'exclude';
    case Exclusive = 'exclusive';
    case Exists = 'exists';
    case Explain = 'explain';
    case Fail = 'fail';
    case False = 'false';
    case Filter = 'filter';
    case First = 'first';
    case Following = 'following';
    case For = 'for';
    case Foreign = 'foreign';
    case From = 'from';
    case Full = 'full';
    case Generated = 'generated';
    case Glob = 'glob';
    case Group = 'group';
    case Groups = 'groups';
    case Having = 'having';
    case If = 'if';
    case Ignore = 'ignore';
    case Immediate = 'immediate';
    case In = 'in';
    case Index = 'index';
    case Indexed = 'indexed';
    case Initially = 'initially';
    case Inner = 'inner';
    case Insert = 'insert';
    case Instead = 'instead';
    case Intersect = 'intersect';
    case Into = 'into';
    case Is = 'is';
    case Isnull = 'isnull';
    case Join = 'join';
    case Key = 'key';
    case Last = 'last';
    case Left = 'left';
    case Like = 'like';
    case Limit = 'limit';
    case Match = 'match';
    case Materialized = 'materialized';
    case Natural = 'natural';
    case No = 'no';
    case Not = 'not';
    case Nothing = 'nothing';
    case Notnull = 'notnull';
    case Null = 'null';
    case Nulls = 'nulls';
    case Of = 'of';
    case Offset = 'offset';
    case On = 'on';
    case Or = 'or';
    case Order = 'order';
    case Others = 'others';
    case Outer = 'outer';
    case Over = 'over';
    case Partition = 'partition';
    case Plan = 'plan';
    case Pragma = 'pragma';
    case Preceding = 'preceding';
    case Primary = 'primary';
    case Query = 'query';
    case Raise = 'raise';
    case Range = 'range';
    case Recursive = 'recursive';
    case References = 'references';
    case Regexp = 'regexp';
    case Reindex = 'reindex';
    case Release = 'release';
    case Rename = 'rename';
    case Replace = 'replace';
    case Restrict = 'restrict';
    case Returning = 'returning';
    case Right = 'right';
    case Rollback = 'rollback';
    case Row = 'row';
    case Rows = 'rows';
    case Savepoint = 'savepoint';
    case Select = 'select';
    case Set = 'set';
    case Table = 'table';
    case Temp = 'temp';
    case Then = 'then';
    case Ties = 'ties';
    case To = 'to';
    case Transaction = 'transaction';
    case Trigger = 'trigger';
    case True = 'true';
    case Unbounded = 'unbounded';
    case Union = 'union';
    case Unique = 'unique';
    case Update = 'update';
    case Using = 'using';
    case Vacuum = 'vacuum';
    case Values = 'values';
    case View = 'view';
    case Virtual = 'virtual';
    case When = 'when';
    case Where = 'where';
    case Window = 'window';
    case With = 'with';
    case Within = 'within';
    case Without = 'without';

    // -------------------------------------------------------- identifiers, literals
    case Identifier = 'identifier';
    case DoubleQuoted = 'double_quoted';
    case Backquoted = 'backquoted';
    case Bracket = 'bracket';
    case Integer = 'integer';
    case Real = 'real';
    case StringLiteral = 'string_literal';
    case Blob = 'blob';
    case Variable = 'variable';

    // ------------------------------------------------------------- punctuation, operators
    case Comma = ',';
    case Dot = '.';
    case Semicolon = ';';
    case LeftParen = '(';
    case RightParen = ')';
    case Star = '*';
    case Plus = '+';
    case Minus = '-';
    case Slash = '/';
    case Percent = '%';
    case BitAnd = '&';
    case BitOr = '|';
    case BitNot = '~';
    case Concat = '||';
    case Equal = '=';
    case NotEqual = '<>';
    case LessThan = '<';
    case LessEqual = '<=';
    case GreaterThan = '>';
    case GreaterEqual = '>=';
    case LeftShift = '<<';
    case RightShift = '>>';
    case Pointer = '->';

    /** Whether this case is a SQLite keyword (one of the 148). */
    public function isKeyword(): bool
    {
        return (Token::KEYWORDS[$this->value] ?? null) !== null;
    }

    /**
     * The 58 never-name keywords, plus the keyword forms of the
     * context-sensitive words (never names; their demoted identifier
     * forms are).
     *
     * @var list<self>
     */
    private const array NEVER_NAME = [
        self::Add,
        self::All,
        self::Alter,
        self::And,
        self::As,
        self::Autoincrement,
        self::Between,
        self::Case,
        self::Check,
        self::Collate,
        self::Commit,
        self::Constraint,
        self::Create,
        self::Default,
        self::Deferrable,
        self::Delete,
        self::Distinct,
        self::Drop,
        self::Else,
        self::Escape,
        self::Except,
        self::Exists,
        self::Foreign,
        self::From,
        self::Group,
        self::Having,
        self::In,
        self::Index,
        self::Insert,
        self::Intersect,
        self::Into,
        self::Is,
        self::Isnull,
        self::Join,
        self::Limit,
        self::Not,
        self::Nothing,
        self::Notnull,
        self::Null,
        self::On,
        self::Or,
        self::Order,
        self::Primary,
        self::References,
        self::Returning,
        self::Select,
        self::Set,
        self::Table,
        self::Then,
        self::To,
        self::Transaction,
        self::Union,
        self::Unique,
        self::Update,
        self::Using,
        self::Values,
        self::When,
        self::Where,
        self::Window,
        self::Over,
        self::Filter,
    ];

    /**
     * Whether this token kind is a legal name (alias, table, column
     * or pragma name): any identifier (quoted or not), a string
     * literal, TRUE/FALSE, or a keyword outside the never-name set.
     */
    public function isName(): bool
    {
        return match ($this) {
            self::Identifier,
            self::True,
            self::False,
            self::StringLiteral,
            self::DoubleQuoted,
            self::Backquoted,
            self::Bracket,
                => true,
            default => $this->isKeyword()
                && !\in_array($this, self::NEVER_NAME, true),
        };
    }

    /**
     * Whether this token kind starts an expression as a bare column
     * reference or a call name: isName() minus RAISE and CAST, which
     * start forms of their own, and minus the CURRENT_* words, which
     * are literal terms. This is what makes "SELECT cast FROM t" a
     * syntax error while "SELECT like FROM t" is a column reference.
     */
    public function isExpressionName(): bool
    {
        return match ($this) {
            self::Raise, self::Cast => false,
            default => $this->isName() && !$this->isCtimeKeyword(),
        };
    }

    /** Cross, full, inner, left, natural, outer, right. */
    public function isJoinKeyword(): bool
    {
        return \in_array(
            $this,
            [
                self::Cross,
                self::Full,
                self::Inner,
                self::Left,
                self::Natural,
                self::Outer,
                self::Right,
            ],
            true,
        );
    }

    /** Glob, like, regexp. */
    public function isLikeOperator(): bool
    {
        return \in_array($this, [self::Glob, self::Like, self::Regexp], true);
    }

    /** Current_date, current_time, current_timestamp. */
    public function isCtimeKeyword(): bool
    {
        return \in_array(
            $this,
            [self::CurrentDate, self::CurrentTime, self::CurrentTimestamp],
            true,
        );
    }

    /** Window, over, filter: keywords only in specific positions. */
    public function isContextSensitive(): bool
    {
        return (
            $this === self::Window
            || $this === self::Over
            || $this === self::Filter
        );
    }
}
