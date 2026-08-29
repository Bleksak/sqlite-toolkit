<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Enum;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
enum TokenKind: string
{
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

    case Identifier = 'identifier';
    case DoubleQuoted = 'double_quoted';
    case Backquoted = 'backquoted';
    case Bracket = 'bracket';
    case Integer = 'integer';
    case Real = 'real';
    case StringLiteral = 'string_literal';
    case Blob = 'blob';
    case Variable = 'variable';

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

    public function isKeyword(): bool
    {
        return (Token::KEYWORDS[$this->value] ?? null) !== null;
    }

    /** @var list<self> */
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

    public function isName(): bool
    {
        /** @var array<string, bool>|null $names */
        static $names = null;

        return ($names ??= self::nameTable())[$this->value] ?? false;
    }

    /** @return array<string, bool> */
    private static function nameTable(): array
    {
        $names = [];

        foreach (self::cases() as $case) {
            $names[$case->value] = match ($case) {
                self::Identifier,
                self::True,
                self::False,
                self::StringLiteral,
                self::DoubleQuoted,
                self::Backquoted,
                self::Bracket,
                    => true,
                default => $case->isKeyword()
                    && !\in_array($case, self::NEVER_NAME, true),
            };
        }

        return $names;
    }

    public function isExpressionName(): bool
    {
        return match ($this) {
            self::Raise, self::Cast => false,
            default => $this->isName() && !$this->isCtimeKeyword(),
        };
    }

    public function isJoinKeyword(): bool
    {
        return match ($this) {
            self::Cross,
            self::Full,
            self::Inner,
            self::Left,
            self::Natural,
            self::Outer,
            self::Right,
                => true,
            default => false,
        };
    }

    public function isLikeOperator(): bool
    {
        return match ($this) {
            self::Glob, self::Like, self::Regexp => true,
            default => false,
        };
    }

    public function isCtimeKeyword(): bool
    {
        return match ($this) {
            self::CurrentDate,
            self::CurrentTime,
            self::CurrentTimestamp,
                => true,
            default => false,
        };
    }
}
