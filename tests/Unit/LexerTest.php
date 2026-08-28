<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token;
use Bleksak\SqliteParser\ParseError;
use Bleksak\SqliteParser\Parser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LexerTest extends TestCase
{
    /** @return list<Token> */
    private function tokenize(string $sql): array
    {
        return \array_values(\iterator_to_array(new Lexer($sql)->tokens()));
    }

    /**
     * The chunk the lexer hands over is a batch, not a window: where
     * its edge falls must not change a single token. These walk an
     * input long enough to cross several edges and compare the chunked
     * stream against the flat one token for token.
     */
    public function testChunkBoundariesDoNotChangeTheTokenStream(): void
    {
        // Long enough for several chunks, and with the words that are
        // keywords only in one position spread through it, so an edge
        // lands between one and the token it is decided by.
        $sql = \str_repeat(
            'SELECT sum(a) OVER (PARTITION BY b) AS over, window, filter '
            . "FROM t WHERE x IN ('y', 'z');\n",
            300,
        );

        $flat = $this->tokenize($sql);
        $chunked = [];

        foreach (new Lexer($sql)->tokenChunks() as $chunk) {
            foreach ($chunk as $token) {
                $chunked[] = $token;
            }
        }

        self::assertGreaterThan(4096, \count($flat), 'crosses several chunks');
        self::assertEquals($flat, $chunked);
    }

    public function testStatementSpanningChunksParsesAsOneStatement(): void
    {
        // One statement far longer than a chunk: the machine must not
        // notice where the lexer stopped to hand tokens over.
        $columns = \implode(', ', \array_map(
            static fn(int $i): string => "c{$i} + {$i}",
            \range(1, 5000),
        ));

        $nodes = new Parser()->parse("SELECT {$columns} FROM t");

        self::assertCount(1, $nodes);
        self::assertInstanceOf(Select::class, $nodes[0]);

        $body = $nodes[0]->body;

        self::assertInstanceOf(SingleSelect::class, $body);
        self::assertCount(5000, $body->items);
    }

    public function testChunkEdgeOnAStatementTerminator(): void
    {
        // Walk the edge across a statement boundary: with a chunk of
        // 1024, padding the first statement by one token at a time puts
        // the edge on the semicolon, either side of it, and past it.
        for ($pad = 1018; $pad <= 1030; $pad++) {
            $filler = \implode(' + ', \array_fill(0, $pad, '1'));
            $sql = "SELECT {$filler}; SELECT 2; SELECT 3";

            $nodes = new Parser()->parse($sql);

            self::assertCount(3, $nodes, "padding {$pad}");
        }
    }

    public function testSelectOne(): void
    {
        $tokens = $this->tokenize('SELECT 1');
        self::assertCount(2, $tokens);
        self::assertSame(TokenKind::Select, $tokens[0]->kind);
        self::assertSame('SELECT', $tokens[0]->text);
        self::assertSame(TokenKind::Integer, $tokens[1]->kind);
        self::assertSame('1', $tokens[1]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: TokenKind, 2: string}>
     */
    public static function numbers(): iterable
    {
        yield 'separator' => [
            'SELECT 1_0',
            TokenKind::Integer,
            '10',
        ];
        yield 'many separators' => [
            'SELECT 1_0_0_0',
            TokenKind::Integer,
            '1000',
        ];
        yield 'separator and dot' => [
            'SELECT 1_0_0.2',
            TokenKind::Real,
            '100.2',
        ];
        yield 'separator and exponent' => [
            'SELECT 1_0e2',
            TokenKind::Real,
            '10e2',
        ];
        yield 'trailing dot' => ['SELECT 1.0', TokenKind::Real, '1.0'];
        yield 'dot' => ['SELECT 1.2', TokenKind::Real, '1.2'];
        yield 'exponent' => ['SELECT 1e2', TokenKind::Real, '1e2'];
        yield 'negative exponent' => ['SELECT 1e-2', TokenKind::Real, '1e-2'];
        yield 'leading dot' => ['SELECT .5', TokenKind::Real, '.5'];
        yield 'trailing dot at end' => ['SELECT 1.', TokenKind::Real, '1.'];
        yield 'dot exponent' => ['SELECT 1.e5', TokenKind::Real, '1.e5'];
        yield 'dot exponent signed' => [
            'SELECT 1.e+5',
            TokenKind::Real,
            '1.e+5',
        ];
        yield 'hex integer' => ['SELECT 0x1F', TokenKind::Integer, '31'];
        yield 'hex separator' => [
            'SELECT 0x1_F',
            TokenKind::Integer,
            '31',
        ];
    }

    #[DataProvider('numbers')]
    public function testNumbers(
        string $sql,
        TokenKind $class,
        string $text,
    ): void {
        $tokens = $this->tokenize($sql);
        self::assertCount(2, $tokens);
        self::assertSame(TokenKind::Select, $tokens[0]->kind);
        self::assertSame($class, $tokens[1]->kind);
        self::assertSame($text, $tokens[1]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: TokenKind, 2: string}>
     */
    public static function identifiers(): iterable
    {
        yield 'bare' => ['SELECT a', TokenKind::Identifier, 'a'];
        yield 'mixed case with digits' => [
            'SELECT AbC123',
            TokenKind::Identifier,
            'AbC123',
        ];
        yield 'underscore start' => ['SELECT _x', TokenKind::Identifier, '_x'];
        // A name may be written in UTF-8, and scanEnd() scans the
        // ASCII bytes first and only reaches for the high ones when it
        // stops on one — so where the high bytes sit in the name, and
        // whether ASCII resumes after them, are all separate paths.
        yield 'utf-8 run is one token' => [
            'SELECT héllo',
            TokenKind::Identifier,
            'héllo',
        ];
        yield 'utf-8 at the start of a name' => [
            'SELECT über',
            TokenKind::Identifier,
            'über',
        ];
        yield 'ascii resumes after utf-8' => [
            'SELECT café1',
            TokenKind::Identifier,
            'café1',
        ];
        yield 'utf-8 and ascii alternating' => [
            'SELECT ünïcödé_name',
            TokenKind::Identifier,
            'ünïcödé_name',
        ];
        yield 'utf-8 at the end of the input' => [
            'SELECT naïvé',
            TokenKind::Identifier,
            'naïvé',
        ];
    }

    public function testUtf8NameEndsAtPunctuation(): void
    {
        $tokens = $this->tokenize('SELECT 日本語,x FROM t');

        self::assertSame(
            ['SELECT', '日本語', ',', 'x', 'FROM', 't'],
            \array_map(static fn(Token $t): string => $t->text, $tokens),
        );
    }

    #[DataProvider('identifiers')]
    public function testIdentifiers(
        string $sql,
        TokenKind $class,
        string $text,
    ): void {
        $tokens = $this->tokenize($sql);
        self::assertCount(2, $tokens);
        self::assertSame(TokenKind::Select, $tokens[0]->kind);
        self::assertSame($class, $tokens[1]->kind);
        self::assertSame($text, $tokens[1]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: TokenKind, 2: string}>
     */
    public static function booleanKinds(): iterable
    {
        yield 'lower' => ['SELECT true', TokenKind::True, 'true'];
        yield 'upper' => ['SELECT FALSE', TokenKind::False, 'FALSE'];
        yield 'mixed case' => ['SELECT TrUe', TokenKind::True, 'TrUe'];
    }

    #[DataProvider('booleanKinds')]
    public function testBooleanKinds(
        string $sql,
        TokenKind $class,
        string $text,
    ): void {
        $tokens = $this->tokenize($sql);
        self::assertCount(2, $tokens);
        self::assertSame(TokenKind::Select, $tokens[0]->kind);
        self::assertSame($class, $tokens[1]->kind);
        self::assertSame($text, $tokens[1]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: int}>
     */
    public static function skippedText(): iterable
    {
        yield 'tabs and newlines' => ["SELECT\t1\n", 2];
        yield 'line comment' => ["SELECT -- hi\n1", 2];
        yield 'line comment at end' => ['SELECT 1 -- tail', 2];
        yield 'block comment' => ['SELECT /* a b */ 1', 2];
        yield 'unclosed block comment' => ['SELECT 1 /* unclosed', 2];
        yield 'bom at start' => ["\xEF\xBB\xBFSELECT 1", 2];
    }

    #[DataProvider('skippedText')]
    public function testSkippedText(string $sql, int $count): void
    {
        $tokens = $this->tokenize($sql);
        self::assertCount($count, $tokens);
        self::assertSame(TokenKind::Select, $tokens[0]->kind);
        self::assertSame(TokenKind::Integer, $tokens[1]->kind);
    }

    /**
     * @return iterable<string, array{0: string, 1: TokenKind, 2: string}>
     */
    public static function operators(): iterable
    {
        yield 'double eq' => ['==', TokenKind::Equal, '=='];
        yield 'not eq bang' => ['!=', TokenKind::NotEqual, '!='];
        yield 'not eq angle' => ['<>', TokenKind::NotEqual, '<>'];
        yield 'lt' => ['<', TokenKind::LessThan, '<'];
        yield 'le' => ['<=', TokenKind::LessEqual, '<='];
        yield 'gt' => ['>', TokenKind::GreaterThan, '>'];
        yield 'ge' => ['>=', TokenKind::GreaterEqual, '>='];
        yield 'concat' => ['||', TokenKind::Concat, '||'];
        yield 'bit or' => ['|', TokenKind::BitOr, '|'];
        yield 'bit and' => ['&', TokenKind::BitAnd, '&'];
        yield 'lshift' => ['<<', TokenKind::LeftShift, '<<'];
        yield 'rshift' => ['>>', TokenKind::RightShift, '>>'];
        yield 'bit not' => ['~', TokenKind::BitNot, '~'];
        yield 'ptr' => ['->', TokenKind::Pointer, '->'];
        yield 'ptr double' => ['->>', TokenKind::Pointer, '->>'];
        yield 'minus' => ['-', TokenKind::Minus, '-'];
        yield 'lp' => ['(', TokenKind::LeftParen, '('];
        yield 'rp' => [')', TokenKind::RightParen, ')'];
        yield 'comma' => [',', TokenKind::Comma, ','];
        yield 'dot' => ['.', TokenKind::Dot, '.'];
        yield 'semicolon' => [';', TokenKind::Semicolon, ';'];
        yield 'star' => ['*', TokenKind::Star, '*'];
        yield 'plus' => ['+', TokenKind::Plus, '+'];
        yield 'slash' => ['/', TokenKind::Slash, '/'];
        yield 'percent' => ['%', TokenKind::Percent, '%'];
    }

    #[DataProvider('operators')]
    public function testOperators(
        string $sql,
        TokenKind $class,
        string $text,
    ): void {
        $tokens = $this->tokenize($sql);
        self::assertCount(1, $tokens);
        self::assertSame($class, $tokens[0]->kind);
        self::assertSame($text, $tokens[0]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function variables(): iterable
    {
        yield 'question' => ['?', '?'];
        yield 'question indexed' => ['?7', '?7'];
        yield 'colon' => [':name', ':name'];
        yield 'at' => ['@x', '@x'];
        yield 'dollar' => ['$x', '$x'];
        yield 'hash' => ['#h', '#h'];
        yield 'at with collate mark' => ['@a::b', '@a::b'];
        yield 'colon tcl args' => [':x(1)', ':x(1)'];
        yield 'dollar tcl args' => ['$x(1,2)', '$x(1,2)'];
    }

    #[DataProvider('variables')]
    public function testVariables(string $sql, string $text): void
    {
        $tokens = $this->tokenize($sql);
        self::assertCount(1, $tokens);
        self::assertSame(TokenKind::Variable, $tokens[0]->kind);
        self::assertSame($text, $tokens[0]->text);
    }

    public function testStringEscapedQuote(): void
    {
        $tokens = $this->tokenize("SELECT 'it''s'");
        self::assertSame(TokenKind::StringLiteral, $tokens[1]->kind);
        self::assertSame("'it''s'", $tokens[1]->text);
    }

    public function testStringBackslashOrdinary(): void
    {
        $tokens = $this->tokenize("SELECT 'a\\nb'");
        self::assertSame(TokenKind::StringLiteral, $tokens[1]->kind);
        self::assertSame("'a\\nb'", $tokens[1]->text);
    }

    public function testDblquoted(): void
    {
        $tokens = $this->tokenize('SELECT "a b"');
        self::assertSame(TokenKind::DoubleQuoted, $tokens[1]->kind);
        self::assertSame('"a b"', $tokens[1]->text);
    }

    public function testDblquotedEscaped(): void
    {
        $tokens = $this->tokenize('SELECT "a""b"');
        self::assertSame(TokenKind::DoubleQuoted, $tokens[1]->kind);
        self::assertSame('"a""b"', $tokens[1]->text);
    }

    public function testBracketed(): void
    {
        $tokens = $this->tokenize('SELECT [tab]');
        self::assertSame(TokenKind::Bracket, $tokens[1]->kind);
        self::assertSame('[tab]', $tokens[1]->text);
    }

    public function testBackquoted(): void
    {
        $tokens = $this->tokenize('SELECT `c`');
        self::assertSame(TokenKind::Backquoted, $tokens[1]->kind);
        self::assertSame('`c`', $tokens[1]->text);
    }

    public function testBlobs(): void
    {
        foreach (["X'FF01'", "x'ff01'"] as $sql) {
            $tokens = $this->tokenize($sql);
            self::assertCount(1, $tokens);
            self::assertSame(TokenKind::Blob, $tokens[0]->kind);
            self::assertSame($sql, $tokens[0]->text);
        }
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function errors(): iterable
    {
        yield 'number followed by ident' => ['SELECT 1x'];
        yield 'dangling exponent' => ['SELECT 1e'];
        yield 'dangling exponent sign' => ['SELECT 1e-'];
        yield 'dangling exponent after real' => ['SELECT 1.5e'];
        yield 'hex without digits' => ['SELECT 0x'];
        yield 'bare bang' => ['SELECT !'];
        yield 'nul byte' => ['SELECT ' . "\0"];
        yield 'unterminated string' => ["SELECT 'abc"];
        yield 'unterminated dquoted' => ['SELECT "abc'];
        yield 'unterminated bracket' => ['SELECT [abc'];
        yield 'bare dollar' => ['SELECT $'];
        yield 'bare at' => ['SELECT @'];
        yield 'bare colon' => ['SELECT :'];
        yield 'dollar paren only' => ['SELECT $(1)'];
        yield 'blob odd length' => ["X'FFF'"];
        yield 'blob unterminated' => ["X'FF"];
        yield 'double separator' => ['SELECT 1__0'];
        yield 'separator after dot' => ['SELECT 1._0'];
        yield 'separator before e' => ['SELECT 1_e5'];
        yield 'separator in exponent' => ['SELECT 1_0e_5'];
    }

    #[DataProvider('errors')]
    public function testErrors(string $sql): void
    {
        $this->expectException(ParseError::class);
        $this->tokenize($sql);
    }

    public function testOffsets(): void
    {
        $tokens = $this->tokenize(' SELECT 1');
        self::assertSame(1, $tokens[0]?->start);
        self::assertSame(7, $tokens[0]?->end);
        self::assertSame(8, $tokens[1]?->start);
        self::assertSame(9, $tokens[1]?->end);
    }

    public function testDotAfterDigitsBelongsToTheNumber(): void
    {
        // The dot is part of the number whatever follows it, so "1.x"
        // is one illegal token rather than 1, "." and x. The engine
        // agrees: it reports unrecognized token: "1.x".
        $this->expectException(ParseError::class);
        $this->tokenize('SELECT 1.x');
    }

    public function testTrailingDotBeforeAComma(): void
    {
        $tokens = $this->tokenize('SELECT 1., 2');
        self::assertSame(TokenKind::Real, $tokens[1]->kind);
        self::assertSame('1.', $tokens[1]->text);
        self::assertSame(TokenKind::Comma, $tokens[2]->kind);
    }

    public function testDotDotNumberSequence(): void
    {
        $tokens = $this->tokenize('SELECT 1.2.3');
        self::assertCount(3, $tokens);
        self::assertSame(TokenKind::Real, $tokens[1]->kind);
        self::assertSame('1.2', $tokens[1]->text);
        self::assertSame(TokenKind::Real, $tokens[2]->kind);
        self::assertSame('.3', $tokens[2]->text);
    }

    public function testKeywordMixedCase(): void
    {
        $tokens = $this->tokenize('SeLeCt 1');
        self::assertSame(TokenKind::Select, $tokens[0]->kind);
        self::assertSame('SeLeCt', $tokens[0]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: TokenKind}>
     */
    public static function keywords(): iterable
    {
        yield 'ABORT' => [
            'abort',
            TokenKind::Abort,
        ];
        yield 'ACTION' => [
            'action',
            TokenKind::Action,
        ];
        yield 'ADD' => [
            'add',
            TokenKind::Add,
        ];
        yield 'AFTER' => [
            'after',
            TokenKind::After,
        ];
        yield 'ALL' => [
            'all',
            TokenKind::All,
        ];
        yield 'ALTER' => [
            'alter',
            TokenKind::Alter,
        ];
        yield 'ALWAYS' => [
            'always',
            TokenKind::Always,
        ];
        yield 'ANALYZE' => [
            'analyze',
            TokenKind::Analyze,
        ];
        yield 'AND' => [
            'and',
            TokenKind::And,
        ];
        yield 'AS' => ['as', TokenKind::As];
        yield 'ASC' => [
            'asc',
            TokenKind::Asc,
        ];
        yield 'ATTACH' => [
            'attach',
            TokenKind::Attach,
        ];
        yield 'AUTOINCREMENT' => [
            'autoincrement',
            TokenKind::Autoincrement,
        ];
        yield 'BEFORE' => [
            'before',
            TokenKind::Before,
        ];
        yield 'BEGIN' => [
            'begin',
            TokenKind::Begin,
        ];
        yield 'BETWEEN' => [
            'between',
            TokenKind::Between,
        ];
        yield 'BY' => ['by', TokenKind::By];
        yield 'CASCADE' => [
            'cascade',
            TokenKind::Cascade,
        ];
        yield 'CASE' => [
            'case',
            TokenKind::Case,
        ];
        yield 'CAST' => [
            'cast',
            TokenKind::Cast,
        ];
        yield 'CHECK' => [
            'check',
            TokenKind::Check,
        ];
        yield 'COLLATE' => [
            'collate',
            TokenKind::Collate,
        ];
        yield 'COLUMN' => [
            'column',
            TokenKind::Column,
        ];
        yield 'COMMIT' => [
            'commit',
            TokenKind::Commit,
        ];
        yield 'CONFLICT' => [
            'conflict',
            TokenKind::Conflict,
        ];
        yield 'CONSTRAINT' => [
            'constraint',
            TokenKind::Constraint,
        ];
        yield 'CREATE' => [
            'create',
            TokenKind::Create,
        ];
        yield 'CROSS' => [
            'cross',
            TokenKind::Cross,
        ];
        yield 'CURRENT' => [
            'current',
            TokenKind::Current,
        ];
        yield 'CURRENT_DATE' => [
            'current_date',
            TokenKind::CurrentDate,
        ];
        yield 'CURRENT_TIME' => [
            'current_time',
            TokenKind::CurrentTime,
        ];
        yield 'CURRENT_TIMESTAMP' => [
            'current_timestamp',
            TokenKind::CurrentTimestamp,
        ];
        yield 'DATABASE' => [
            'database',
            TokenKind::Database,
        ];
        yield 'DEFAULT' => [
            'default',
            TokenKind::Default,
        ];
        yield 'DEFERRED' => [
            'deferred',
            TokenKind::Deferred,
        ];
        yield 'DEFERRABLE' => [
            'deferrable',
            TokenKind::Deferrable,
        ];
        yield 'DELETE' => [
            'delete',
            TokenKind::Delete,
        ];
        yield 'DESC' => [
            'desc',
            TokenKind::Desc,
        ];
        yield 'DETACH' => [
            'detach',
            TokenKind::Detach,
        ];
        yield 'DISTINCT' => [
            'distinct',
            TokenKind::Distinct,
        ];
        yield 'DO' => ['do', TokenKind::Do];
        yield 'DROP' => [
            'drop',
            TokenKind::Drop,
        ];
        yield 'EACH' => [
            'each',
            TokenKind::Each,
        ];
        yield 'ELSE' => [
            'else',
            TokenKind::Else,
        ];
        yield 'END' => [
            'end',
            TokenKind::End,
        ];
        yield 'ESCAPE' => [
            'escape',
            TokenKind::Escape,
        ];
        yield 'EXCEPT' => [
            'except',
            TokenKind::Except,
        ];
        yield 'EXCLUDE' => [
            'exclude',
            TokenKind::Exclude,
        ];
        yield 'EXCLUSIVE' => [
            'exclusive',
            TokenKind::Exclusive,
        ];
        yield 'EXISTS' => [
            'exists',
            TokenKind::Exists,
        ];
        yield 'EXPLAIN' => [
            'explain',
            TokenKind::Explain,
        ];
        yield 'FAIL' => [
            'fail',
            TokenKind::Fail,
        ];
        yield 'FIRST' => [
            'first',
            TokenKind::First,
        ];
        yield 'FOLLOWING' => [
            'following',
            TokenKind::Following,
        ];
        yield 'FOR' => [
            'for',
            TokenKind::For,
        ];
        yield 'FOREIGN' => [
            'foreign',
            TokenKind::Foreign,
        ];
        yield 'FROM' => [
            'from',
            TokenKind::From,
        ];
        yield 'FULL' => [
            'full',
            TokenKind::Full,
        ];
        yield 'GENERATED' => [
            'generated',
            TokenKind::Generated,
        ];
        yield 'GLOB' => [
            'glob',
            TokenKind::Glob,
        ];
        yield 'GROUP' => [
            'group',
            TokenKind::Group,
        ];
        yield 'GROUPS' => [
            'groups',
            TokenKind::Groups,
        ];
        yield 'HAVING' => [
            'having',
            TokenKind::Having,
        ];
        yield 'IF' => ['if', TokenKind::If];
        yield 'IGNORE' => [
            'ignore',
            TokenKind::Ignore,
        ];
        yield 'IMMEDIATE' => [
            'immediate',
            TokenKind::Immediate,
        ];
        yield 'IN' => ['in', TokenKind::In];
        yield 'INDEX' => [
            'index',
            TokenKind::Index,
        ];
        yield 'INDEXED' => [
            'indexed',
            TokenKind::Indexed,
        ];
        yield 'INITIALLY' => [
            'initially',
            TokenKind::Initially,
        ];
        yield 'INNER' => [
            'inner',
            TokenKind::Inner,
        ];
        yield 'INSERT' => [
            'insert',
            TokenKind::Insert,
        ];
        yield 'INSTEAD' => [
            'instead',
            TokenKind::Instead,
        ];
        yield 'INTERSECT' => [
            'intersect',
            TokenKind::Intersect,
        ];
        yield 'INTO' => [
            'into',
            TokenKind::Into,
        ];
        yield 'IS' => ['is', TokenKind::Is];
        yield 'ISNULL' => [
            'isnull',
            TokenKind::Isnull,
        ];
        yield 'JOIN' => [
            'join',
            TokenKind::Join,
        ];
        yield 'KEY' => [
            'key',
            TokenKind::Key,
        ];
        yield 'LAST' => [
            'last',
            TokenKind::Last,
        ];
        yield 'LEFT' => [
            'left',
            TokenKind::Left,
        ];
        yield 'LIKE' => [
            'like',
            TokenKind::Like,
        ];
        yield 'LIMIT' => [
            'limit',
            TokenKind::Limit,
        ];
        yield 'MATCH' => [
            'match',
            TokenKind::Match,
        ];
        yield 'MATERIALIZED' => [
            'materialized',
            TokenKind::Materialized,
        ];
        yield 'NATURAL' => [
            'natural',
            TokenKind::Natural,
        ];
        yield 'NO' => ['no', TokenKind::No];
        yield 'NOT' => [
            'not',
            TokenKind::Not,
        ];
        yield 'NOTHING' => [
            'nothing',
            TokenKind::Nothing,
        ];
        yield 'NOTNULL' => [
            'notnull',
            TokenKind::Notnull,
        ];
        yield 'NULL' => [
            'null',
            TokenKind::Null,
        ];
        yield 'NULLS' => [
            'nulls',
            TokenKind::Nulls,
        ];
        yield 'OF' => ['of', TokenKind::Of];
        yield 'OFFSET' => [
            'offset',
            TokenKind::Offset,
        ];
        yield 'ON' => ['on', TokenKind::On];
        yield 'OR' => ['or', TokenKind::Or];
        yield 'ORDER' => [
            'order',
            TokenKind::Order,
        ];
        yield 'OTHERS' => [
            'others',
            TokenKind::Others,
        ];
        yield 'OUTER' => [
            'outer',
            TokenKind::Outer,
        ];
        yield 'PARTITION' => [
            'partition',
            TokenKind::Partition,
        ];
        yield 'PLAN' => [
            'plan',
            TokenKind::Plan,
        ];
        yield 'PRAGMA' => [
            'pragma',
            TokenKind::Pragma,
        ];
        yield 'PRECEDING' => [
            'preceding',
            TokenKind::Preceding,
        ];
        yield 'PRIMARY' => [
            'primary',
            TokenKind::Primary,
        ];
        yield 'QUERY' => [
            'query',
            TokenKind::Query,
        ];
        yield 'RAISE' => [
            'raise',
            TokenKind::Raise,
        ];
        yield 'RANGE' => [
            'range',
            TokenKind::Range,
        ];
        yield 'RECURSIVE' => [
            'recursive',
            TokenKind::Recursive,
        ];
        yield 'REFERENCES' => [
            'references',
            TokenKind::References,
        ];
        yield 'REGEXP' => [
            'regexp',
            TokenKind::Regexp,
        ];
        yield 'REINDEX' => [
            'reindex',
            TokenKind::Reindex,
        ];
        yield 'RELEASE' => [
            'release',
            TokenKind::Release,
        ];
        yield 'RENAME' => [
            'rename',
            TokenKind::Rename,
        ];
        yield 'REPLACE' => [
            'replace',
            TokenKind::Replace,
        ];
        yield 'RESTRICT' => [
            'restrict',
            TokenKind::Restrict,
        ];
        yield 'RETURNING' => [
            'returning',
            TokenKind::Returning,
        ];
        yield 'RIGHT' => [
            'right',
            TokenKind::Right,
        ];
        yield 'ROLLBACK' => [
            'rollback',
            TokenKind::Rollback,
        ];
        yield 'ROW' => [
            'row',
            TokenKind::Row,
        ];
        yield 'ROWS' => [
            'rows',
            TokenKind::Rows,
        ];
        yield 'SAVEPOINT' => [
            'savepoint',
            TokenKind::Savepoint,
        ];
        yield 'SELECT' => [
            'select',
            TokenKind::Select,
        ];
        yield 'SET' => [
            'set',
            TokenKind::Set,
        ];
        yield 'TABLE' => [
            'table',
            TokenKind::Table,
        ];
        yield 'TEMP' => [
            'temp',
            TokenKind::Temp,
        ];
        yield 'TEMPORARY' => [
            'temporary',
            TokenKind::Temp,
        ];
        yield 'THEN' => [
            'then',
            TokenKind::Then,
        ];
        yield 'TIES' => [
            'ties',
            TokenKind::Ties,
        ];
        yield 'TO' => ['to', TokenKind::To];
        yield 'TRANSACTION' => [
            'transaction',
            TokenKind::Transaction,
        ];
        yield 'TRIGGER' => [
            'trigger',
            TokenKind::Trigger,
        ];
        yield 'UNBOUNDED' => [
            'unbounded',
            TokenKind::Unbounded,
        ];
        yield 'UNION' => [
            'union',
            TokenKind::Union,
        ];
        yield 'UNIQUE' => [
            'unique',
            TokenKind::Unique,
        ];
        yield 'UPDATE' => [
            'update',
            TokenKind::Update,
        ];
        yield 'USING' => [
            'using',
            TokenKind::Using,
        ];
        yield 'VACUUM' => [
            'vacuum',
            TokenKind::Vacuum,
        ];
        yield 'VALUES' => [
            'values',
            TokenKind::Values,
        ];
        yield 'VIEW' => [
            'view',
            TokenKind::View,
        ];
        yield 'VIRTUAL' => [
            'virtual',
            TokenKind::Virtual,
        ];
        yield 'WHEN' => [
            'when',
            TokenKind::When,
        ];
        yield 'WHERE' => [
            'where',
            TokenKind::Where,
        ];
        yield 'WITH' => [
            'with',
            TokenKind::With,
        ];
        yield 'WITHIN' => [
            'within',
            TokenKind::Within,
        ];
        yield 'WITHOUT' => [
            'without',
            TokenKind::Without,
        ];
    }

    #[DataProvider('keywords')]
    public function testKeyword(string $word, TokenKind $class): void
    {
        $tokens = $this->tokenize($word);
        self::assertCount(1, $tokens);
        self::assertSame($class, $tokens[0]->kind);
        self::assertSame($word, $tokens[0]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: int, 2: TokenKind, 3: string}>
     */
    public static function contextSensitive(): iterable
    {
        yield 'over after rp and lp' => [
            'SELECT count(*) OVER (PARTITION BY x) FROM t',
            5,
            TokenKind::Over,
            'OVER',
        ];
        yield 'over after rp and ident' => [
            'SELECT sum(x) over y FROM t',
            5,
            TokenKind::Over,
            'over',
        ];
        yield 'over skips comment between' => [
            'SELECT count(*)/*c*/OVER (x) FROM t',
            5,
            TokenKind::Over,
            'OVER',
        ];
        yield 'over without rp before is id' => [
            'SELECT over x FROM t',
            1,
            TokenKind::Identifier,
            'over',
        ];
        yield 'over then true keyword is id' => [
            'SELECT sum(x) over FROM t',
            5,
            TokenKind::Identifier,
            'over',
        ];
        yield 'filter after rp and lp' => [
            'SELECT sum(x) FILTER (WHERE c > 0) FROM t',
            5,
            TokenKind::Filter,
            'FILTER',
        ];
        yield 'filter then ident is id' => [
            'SELECT sum(x) filter y FROM t',
            5,
            TokenKind::Identifier,
            'filter',
        ];
        yield 'window ident as' => [
            'SELECT x FROM t WINDOW w AS (ORDER BY x)',
            4,
            TokenKind::Window,
            'WINDOW',
        ];
        yield 'window lowercase' => [
            'select x from t window w as (order by x)',
            4,
            TokenKind::Window,
            'window',
        ];
        yield 'window then true keyword is id' => [
            'SELECT window FROM t',
            1,
            TokenKind::Identifier,
            'window',
        ];
        yield 'window without as is id' => [
            'SELECT x FROM t WINDOW w ORDER BY x',
            4,
            TokenKind::Identifier,
            'WINDOW',
        ];
    }

    #[DataProvider('contextSensitive')]
    public function testContextSensitive(
        string $sql,
        int $i,
        TokenKind $class,
        string $text,
    ): void {
        $tokens = $this->tokenize($sql);
        self::assertSame($class, $tokens[$i]->kind);
        self::assertSame($text, $tokens[$i]?->text);
    }
}
