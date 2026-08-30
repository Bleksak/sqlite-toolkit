<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Tests;

use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\SingleSelect;
use Bleksak\SqliteToolkit\Lexer\Lexer;
use Bleksak\SqliteToolkit\Lexer\Token;
use Bleksak\SqliteToolkit\ParseError;
use Bleksak\SqliteToolkit\Parser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LexerTest extends TestCase
{
    /** @return list<Token> */
    private function tokenize(string $sql): array
    {
        return \array_values(\iterator_to_array(new Lexer($sql)->tokens()));
    }

    public function testChunkBoundariesDoNotChangeTheTokenStream(): void
    {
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
        self::assertSame(Token::KIND_SELECT, $tokens[0]->kind);
        self::assertSame('SELECT', $tokens[0]->text);
        self::assertSame(Token::KIND_INTEGER, $tokens[1]->kind);
        self::assertSame('1', $tokens[1]->text);
    }

    /** @return iterable<string, array{0: string, 1: Token::KIND_*, 2: string}> */
    public static function numbers(): iterable
    {
        yield 'separator' => [
            'SELECT 1_0',
            Token::KIND_INTEGER,
            '10',
        ];
        yield 'many separators' => [
            'SELECT 1_0_0_0',
            Token::KIND_INTEGER,
            '1000',
        ];
        yield 'separator and dot' => [
            'SELECT 1_0_0.2',
            Token::KIND_REAL,
            '100.2',
        ];
        yield 'separator and exponent' => [
            'SELECT 1_0e2',
            Token::KIND_REAL,
            '10e2',
        ];
        yield 'trailing dot' => ['SELECT 1.0', Token::KIND_REAL, '1.0'];
        yield 'dot' => ['SELECT 1.2', Token::KIND_REAL, '1.2'];
        yield 'exponent' => ['SELECT 1e2', Token::KIND_REAL, '1e2'];
        yield 'negative exponent' => ['SELECT 1e-2', Token::KIND_REAL, '1e-2'];
        yield 'leading dot' => ['SELECT .5', Token::KIND_REAL, '.5'];
        yield 'trailing dot at end' => ['SELECT 1.', Token::KIND_REAL, '1.'];
        yield 'dot exponent' => ['SELECT 1.e5', Token::KIND_REAL, '1.e5'];
        yield 'dot exponent signed' => [
            'SELECT 1.e+5',
            Token::KIND_REAL,
            '1.e+5',
        ];
        yield 'hex integer' => ['SELECT 0x1F', Token::KIND_INTEGER, '31'];
        yield 'hex separator' => [
            'SELECT 0x1_F',
            Token::KIND_INTEGER,
            '31',
        ];
    }

    #[DataProvider('numbers')]
    public function testNumbers(string $sql, int $class, string $text): void
    {
        $tokens = $this->tokenize($sql);
        self::assertCount(2, $tokens);
        self::assertSame(Token::KIND_SELECT, $tokens[0]->kind);
        self::assertSame($class, $tokens[1]->kind);
        self::assertSame($text, $tokens[1]->text);
    }

    /** @return iterable<string, array{0: string, 1: Token::KIND_*, 2: string}> */
    public static function identifiers(): iterable
    {
        yield 'bare' => ['SELECT a', Token::KIND_IDENTIFIER, 'a'];
        yield 'mixed case with digits' => [
            'SELECT AbC123',
            Token::KIND_IDENTIFIER,
            'AbC123',
        ];
        yield 'underscore start' => ['SELECT _x', Token::KIND_IDENTIFIER, '_x'];
        yield 'utf-8 run is one token' => [
            'SELECT héllo',
            Token::KIND_IDENTIFIER,
            'héllo',
        ];
        yield 'utf-8 at the start of a name' => [
            'SELECT über',
            Token::KIND_IDENTIFIER,
            'über',
        ];
        yield 'ascii resumes after utf-8' => [
            'SELECT café1',
            Token::KIND_IDENTIFIER,
            'café1',
        ];
        yield 'utf-8 and ascii alternating' => [
            'SELECT ünïcödé_name',
            Token::KIND_IDENTIFIER,
            'ünïcödé_name',
        ];
        yield 'utf-8 at the end of the input' => [
            'SELECT naïvé',
            Token::KIND_IDENTIFIER,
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
    public function testIdentifiers(string $sql, int $class, string $text): void
    {
        $tokens = $this->tokenize($sql);
        self::assertCount(2, $tokens);
        self::assertSame(Token::KIND_SELECT, $tokens[0]->kind);
        self::assertSame($class, $tokens[1]->kind);
        self::assertSame($text, $tokens[1]->text);
    }

    /** @return iterable<string, array{0: string, 1: Token::KIND_*, 2: string}> */
    public static function booleanKinds(): iterable
    {
        yield 'lower' => ['SELECT true', Token::KIND_TRUE, 'true'];
        yield 'upper' => ['SELECT FALSE', Token::KIND_FALSE, 'FALSE'];
        yield 'mixed case' => ['SELECT TrUe', Token::KIND_TRUE, 'TrUe'];
    }

    #[DataProvider('booleanKinds')]
    public function testBooleanKinds(
        string $sql,
        int $class,
        string $text,
    ): void {
        $tokens = $this->tokenize($sql);
        self::assertCount(2, $tokens);
        self::assertSame(Token::KIND_SELECT, $tokens[0]->kind);
        self::assertSame($class, $tokens[1]->kind);
        self::assertSame($text, $tokens[1]->text);
    }

    /** @return iterable<string, array{0: string, 1: int}> */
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
        self::assertSame(Token::KIND_SELECT, $tokens[0]->kind);
        self::assertSame(Token::KIND_INTEGER, $tokens[1]->kind);
    }

    /** @return iterable<string, array{0: string, 1: Token::KIND_*, 2: string}> */
    public static function operators(): iterable
    {
        yield 'double eq' => ['==', Token::KIND_EQUAL, '=='];
        yield 'not eq bang' => ['!=', Token::KIND_NOT_EQUAL, '!='];
        yield 'not eq angle' => ['<>', Token::KIND_NOT_EQUAL, '<>'];
        yield 'lt' => ['<', Token::KIND_LESS_THAN, '<'];
        yield 'le' => ['<=', Token::KIND_LESS_EQUAL, '<='];
        yield 'gt' => ['>', Token::KIND_GREATER_THAN, '>'];
        yield 'ge' => ['>=', Token::KIND_GREATER_EQUAL, '>='];
        yield 'concat' => ['||', Token::KIND_CONCAT, '||'];
        yield 'bit or' => ['|', Token::KIND_BIT_OR, '|'];
        yield 'bit and' => ['&', Token::KIND_BIT_AND, '&'];
        yield 'lshift' => ['<<', Token::KIND_LEFT_SHIFT, '<<'];
        yield 'rshift' => ['>>', Token::KIND_RIGHT_SHIFT, '>>'];
        yield 'bit not' => ['~', Token::KIND_BIT_NOT, '~'];
        yield 'ptr' => ['->', Token::KIND_POINTER, '->'];
        yield 'ptr double' => ['->>', Token::KIND_POINTER, '->>'];
        yield 'minus' => ['-', Token::KIND_MINUS, '-'];
        yield 'lp' => ['(', Token::KIND_LEFT_PAREN, '('];
        yield 'rp' => [')', Token::KIND_RIGHT_PAREN, ')'];
        yield 'comma' => [',', Token::KIND_COMMA, ','];
        yield 'dot' => ['.', Token::KIND_DOT, '.'];
        yield 'semicolon' => [';', Token::KIND_SEMICOLON, ';'];
        yield 'star' => ['*', Token::KIND_STAR, '*'];
        yield 'plus' => ['+', Token::KIND_PLUS, '+'];
        yield 'slash' => ['/', Token::KIND_SLASH, '/'];
        yield 'percent' => ['%', Token::KIND_PERCENT, '%'];
    }

    #[DataProvider('operators')]
    public function testOperators(string $sql, int $class, string $text): void
    {
        $tokens = $this->tokenize($sql);
        self::assertCount(1, $tokens);
        self::assertSame($class, $tokens[0]->kind);
        self::assertSame($text, $tokens[0]->text);
    }

    /** @return iterable<string, array{0: string, 1: string}> */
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
        self::assertSame(Token::KIND_VARIABLE, $tokens[0]->kind);
        self::assertSame($text, $tokens[0]->text);
    }

    public function testStringEscapedQuote(): void
    {
        $tokens = $this->tokenize("SELECT 'it''s'");
        self::assertSame(Token::KIND_STRING_LITERAL, $tokens[1]->kind);
        self::assertSame("'it''s'", $tokens[1]->text);
    }

    public function testStringBackslashOrdinary(): void
    {
        $tokens = $this->tokenize("SELECT 'a\\nb'");
        self::assertSame(Token::KIND_STRING_LITERAL, $tokens[1]->kind);
        self::assertSame("'a\\nb'", $tokens[1]->text);
    }

    public function testDblquoted(): void
    {
        $tokens = $this->tokenize('SELECT "a b"');
        self::assertSame(Token::KIND_DOUBLE_QUOTED, $tokens[1]->kind);
        self::assertSame('"a b"', $tokens[1]->text);
    }

    public function testDblquotedEscaped(): void
    {
        $tokens = $this->tokenize('SELECT "a""b"');
        self::assertSame(Token::KIND_DOUBLE_QUOTED, $tokens[1]->kind);
        self::assertSame('"a""b"', $tokens[1]->text);
    }

    public function testBracketed(): void
    {
        $tokens = $this->tokenize('SELECT [tab]');
        self::assertSame(Token::KIND_BRACKET, $tokens[1]->kind);
        self::assertSame('[tab]', $tokens[1]->text);
    }

    public function testBackquoted(): void
    {
        $tokens = $this->tokenize('SELECT `c`');
        self::assertSame(Token::KIND_BACKQUOTED, $tokens[1]->kind);
        self::assertSame('`c`', $tokens[1]->text);
    }

    public function testBlobs(): void
    {
        foreach (["X'FF01'", "x'ff01'"] as $sql) {
            $tokens = $this->tokenize($sql);
            self::assertCount(1, $tokens);
            self::assertSame(Token::KIND_BLOB, $tokens[0]->kind);
            self::assertSame($sql, $tokens[0]->text);
        }
    }

    /** @return iterable<string, array{0: string}> */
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
        $this->expectException(ParseError::class);
        $this->tokenize('SELECT 1.x');
    }

    public function testTrailingDotBeforeAComma(): void
    {
        $tokens = $this->tokenize('SELECT 1., 2');
        self::assertSame(Token::KIND_REAL, $tokens[1]->kind);
        self::assertSame('1.', $tokens[1]->text);
        self::assertSame(Token::KIND_COMMA, $tokens[2]->kind);
    }

    public function testDotDotNumberSequence(): void
    {
        $tokens = $this->tokenize('SELECT 1.2.3');
        self::assertCount(3, $tokens);
        self::assertSame(Token::KIND_REAL, $tokens[1]->kind);
        self::assertSame('1.2', $tokens[1]->text);
        self::assertSame(Token::KIND_REAL, $tokens[2]->kind);
        self::assertSame('.3', $tokens[2]->text);
    }

    public function testKeywordMixedCase(): void
    {
        $tokens = $this->tokenize('SeLeCt 1');
        self::assertSame(Token::KIND_SELECT, $tokens[0]->kind);
        self::assertSame('SeLeCt', $tokens[0]->text);
    }

    /** @return iterable<string, array{0: string, 1: Token::KIND_*}> */
    public static function keywords(): iterable
    {
        yield 'ABORT' => [
            'abort',
            Token::KIND_ABORT,
        ];
        yield 'ACTION' => [
            'action',
            Token::KIND_ACTION,
        ];
        yield 'ADD' => [
            'add',
            Token::KIND_ADD,
        ];
        yield 'AFTER' => [
            'after',
            Token::KIND_AFTER,
        ];
        yield 'ALL' => [
            'all',
            Token::KIND_ALL,
        ];
        yield 'ALTER' => [
            'alter',
            Token::KIND_ALTER,
        ];
        yield 'ALWAYS' => [
            'always',
            Token::KIND_ALWAYS,
        ];
        yield 'ANALYZE' => [
            'analyze',
            Token::KIND_ANALYZE,
        ];
        yield 'AND' => [
            'and',
            Token::KIND_AND,
        ];
        yield 'AS' => ['as', Token::KIND_AS];
        yield 'ASC' => [
            'asc',
            Token::KIND_ASC,
        ];
        yield 'ATTACH' => [
            'attach',
            Token::KIND_ATTACH,
        ];
        yield 'AUTOINCREMENT' => [
            'autoincrement',
            Token::KIND_AUTOINCREMENT,
        ];
        yield 'BEFORE' => [
            'before',
            Token::KIND_BEFORE,
        ];
        yield 'BEGIN' => [
            'begin',
            Token::KIND_BEGIN,
        ];
        yield 'BETWEEN' => [
            'between',
            Token::KIND_BETWEEN,
        ];
        yield 'BY' => ['by', Token::KIND_BY];
        yield 'CASCADE' => [
            'cascade',
            Token::KIND_CASCADE,
        ];
        yield 'CASE' => [
            'case',
            Token::KIND_CASE,
        ];
        yield 'CAST' => [
            'cast',
            Token::KIND_CAST,
        ];
        yield 'CHECK' => [
            'check',
            Token::KIND_CHECK,
        ];
        yield 'COLLATE' => [
            'collate',
            Token::KIND_COLLATE,
        ];
        yield 'COLUMN' => [
            'column',
            Token::KIND_COLUMN,
        ];
        yield 'COMMIT' => [
            'commit',
            Token::KIND_COMMIT,
        ];
        yield 'CONFLICT' => [
            'conflict',
            Token::KIND_CONFLICT,
        ];
        yield 'CONSTRAINT' => [
            'constraint',
            Token::KIND_CONSTRAINT,
        ];
        yield 'CREATE' => [
            'create',
            Token::KIND_CREATE,
        ];
        yield 'CROSS' => [
            'cross',
            Token::KIND_CROSS,
        ];
        yield 'CURRENT' => [
            'current',
            Token::KIND_CURRENT,
        ];
        yield 'CURRENT_DATE' => [
            'current_date',
            Token::KIND_CURRENT_DATE,
        ];
        yield 'CURRENT_TIME' => [
            'current_time',
            Token::KIND_CURRENT_TIME,
        ];
        yield 'CURRENT_TIMESTAMP' => [
            'current_timestamp',
            Token::KIND_CURRENT_TIMESTAMP,
        ];
        yield 'DATABASE' => [
            'database',
            Token::KIND_DATABASE,
        ];
        yield 'DEFAULT' => [
            'default',
            Token::KIND_DEFAULT,
        ];
        yield 'DEFERRED' => [
            'deferred',
            Token::KIND_DEFERRED,
        ];
        yield 'DEFERRABLE' => [
            'deferrable',
            Token::KIND_DEFERRABLE,
        ];
        yield 'DELETE' => [
            'delete',
            Token::KIND_DELETE,
        ];
        yield 'DESC' => [
            'desc',
            Token::KIND_DESC,
        ];
        yield 'DETACH' => [
            'detach',
            Token::KIND_DETACH,
        ];
        yield 'DISTINCT' => [
            'distinct',
            Token::KIND_DISTINCT,
        ];
        yield 'DO' => ['do', Token::KIND_DO];
        yield 'DROP' => [
            'drop',
            Token::KIND_DROP,
        ];
        yield 'EACH' => [
            'each',
            Token::KIND_EACH,
        ];
        yield 'ELSE' => [
            'else',
            Token::KIND_ELSE,
        ];
        yield 'END' => [
            'end',
            Token::KIND_END,
        ];
        yield 'ESCAPE' => [
            'escape',
            Token::KIND_ESCAPE,
        ];
        yield 'EXCEPT' => [
            'except',
            Token::KIND_EXCEPT,
        ];
        yield 'EXCLUDE' => [
            'exclude',
            Token::KIND_EXCLUDE,
        ];
        yield 'EXCLUSIVE' => [
            'exclusive',
            Token::KIND_EXCLUSIVE,
        ];
        yield 'EXISTS' => [
            'exists',
            Token::KIND_EXISTS,
        ];
        yield 'EXPLAIN' => [
            'explain',
            Token::KIND_EXPLAIN,
        ];
        yield 'FAIL' => [
            'fail',
            Token::KIND_FAIL,
        ];
        yield 'FIRST' => [
            'first',
            Token::KIND_FIRST,
        ];
        yield 'FOLLOWING' => [
            'following',
            Token::KIND_FOLLOWING,
        ];
        yield 'FOR' => [
            'for',
            Token::KIND_FOR,
        ];
        yield 'FOREIGN' => [
            'foreign',
            Token::KIND_FOREIGN,
        ];
        yield 'FROM' => [
            'from',
            Token::KIND_FROM,
        ];
        yield 'FULL' => [
            'full',
            Token::KIND_FULL,
        ];
        yield 'GENERATED' => [
            'generated',
            Token::KIND_GENERATED,
        ];
        yield 'GLOB' => [
            'glob',
            Token::KIND_GLOB,
        ];
        yield 'GROUP' => [
            'group',
            Token::KIND_GROUP,
        ];
        yield 'GROUPS' => [
            'groups',
            Token::KIND_GROUPS,
        ];
        yield 'HAVING' => [
            'having',
            Token::KIND_HAVING,
        ];
        yield 'IF' => ['if', Token::KIND_IF];
        yield 'IGNORE' => [
            'ignore',
            Token::KIND_IGNORE,
        ];
        yield 'IMMEDIATE' => [
            'immediate',
            Token::KIND_IMMEDIATE,
        ];
        yield 'IN' => ['in', Token::KIND_IN];
        yield 'INDEX' => [
            'index',
            Token::KIND_INDEX,
        ];
        yield 'INDEXED' => [
            'indexed',
            Token::KIND_INDEXED,
        ];
        yield 'INITIALLY' => [
            'initially',
            Token::KIND_INITIALLY,
        ];
        yield 'INNER' => [
            'inner',
            Token::KIND_INNER,
        ];
        yield 'INSERT' => [
            'insert',
            Token::KIND_INSERT,
        ];
        yield 'INSTEAD' => [
            'instead',
            Token::KIND_INSTEAD,
        ];
        yield 'INTERSECT' => [
            'intersect',
            Token::KIND_INTERSECT,
        ];
        yield 'INTO' => [
            'into',
            Token::KIND_INTO,
        ];
        yield 'IS' => ['is', Token::KIND_IS];
        yield 'ISNULL' => [
            'isnull',
            Token::KIND_ISNULL,
        ];
        yield 'JOIN' => [
            'join',
            Token::KIND_JOIN,
        ];
        yield 'KEY' => [
            'key',
            Token::KIND_KEY,
        ];
        yield 'LAST' => [
            'last',
            Token::KIND_LAST,
        ];
        yield 'LEFT' => [
            'left',
            Token::KIND_LEFT,
        ];
        yield 'LIKE' => [
            'like',
            Token::KIND_LIKE,
        ];
        yield 'LIMIT' => [
            'limit',
            Token::KIND_LIMIT,
        ];
        yield 'MATCH' => [
            'match',
            Token::KIND_MATCH,
        ];
        yield 'MATERIALIZED' => [
            'materialized',
            Token::KIND_MATERIALIZED,
        ];
        yield 'NATURAL' => [
            'natural',
            Token::KIND_NATURAL,
        ];
        yield 'NO' => ['no', Token::KIND_NO];
        yield 'NOT' => [
            'not',
            Token::KIND_NOT,
        ];
        yield 'NOTHING' => [
            'nothing',
            Token::KIND_NOTHING,
        ];
        yield 'NOTNULL' => [
            'notnull',
            Token::KIND_NOTNULL,
        ];
        yield 'NULL' => [
            'null',
            Token::KIND_NULL,
        ];
        yield 'NULLS' => [
            'nulls',
            Token::KIND_NULLS,
        ];
        yield 'OF' => ['of', Token::KIND_OF];
        yield 'OFFSET' => [
            'offset',
            Token::KIND_OFFSET,
        ];
        yield 'ON' => ['on', Token::KIND_ON];
        yield 'OR' => ['or', Token::KIND_OR];
        yield 'ORDER' => [
            'order',
            Token::KIND_ORDER,
        ];
        yield 'OTHERS' => [
            'others',
            Token::KIND_OTHERS,
        ];
        yield 'OUTER' => [
            'outer',
            Token::KIND_OUTER,
        ];
        yield 'PARTITION' => [
            'partition',
            Token::KIND_PARTITION,
        ];
        yield 'PLAN' => [
            'plan',
            Token::KIND_PLAN,
        ];
        yield 'PRAGMA' => [
            'pragma',
            Token::KIND_PRAGMA,
        ];
        yield 'PRECEDING' => [
            'preceding',
            Token::KIND_PRECEDING,
        ];
        yield 'PRIMARY' => [
            'primary',
            Token::KIND_PRIMARY,
        ];
        yield 'QUERY' => [
            'query',
            Token::KIND_QUERY,
        ];
        yield 'RAISE' => [
            'raise',
            Token::KIND_RAISE,
        ];
        yield 'RANGE' => [
            'range',
            Token::KIND_RANGE,
        ];
        yield 'RECURSIVE' => [
            'recursive',
            Token::KIND_RECURSIVE,
        ];
        yield 'REFERENCES' => [
            'references',
            Token::KIND_REFERENCES,
        ];
        yield 'REGEXP' => [
            'regexp',
            Token::KIND_REGEXP,
        ];
        yield 'REINDEX' => [
            'reindex',
            Token::KIND_REINDEX,
        ];
        yield 'RELEASE' => [
            'release',
            Token::KIND_RELEASE,
        ];
        yield 'RENAME' => [
            'rename',
            Token::KIND_RENAME,
        ];
        yield 'REPLACE' => [
            'replace',
            Token::KIND_REPLACE,
        ];
        yield 'RESTRICT' => [
            'restrict',
            Token::KIND_RESTRICT,
        ];
        yield 'RETURNING' => [
            'returning',
            Token::KIND_RETURNING,
        ];
        yield 'RIGHT' => [
            'right',
            Token::KIND_RIGHT,
        ];
        yield 'ROLLBACK' => [
            'rollback',
            Token::KIND_ROLLBACK,
        ];
        yield 'ROW' => [
            'row',
            Token::KIND_ROW,
        ];
        yield 'ROWS' => [
            'rows',
            Token::KIND_ROWS,
        ];
        yield 'SAVEPOINT' => [
            'savepoint',
            Token::KIND_SAVEPOINT,
        ];
        yield 'SELECT' => [
            'select',
            Token::KIND_SELECT,
        ];
        yield 'SET' => [
            'set',
            Token::KIND_SET,
        ];
        yield 'TABLE' => [
            'table',
            Token::KIND_TABLE,
        ];
        yield 'TEMP' => [
            'temp',
            Token::KIND_TEMP,
        ];
        yield 'TEMPORARY' => [
            'temporary',
            Token::KIND_TEMP,
        ];
        yield 'THEN' => [
            'then',
            Token::KIND_THEN,
        ];
        yield 'TIES' => [
            'ties',
            Token::KIND_TIES,
        ];
        yield 'TO' => ['to', Token::KIND_TO];
        yield 'TRANSACTION' => [
            'transaction',
            Token::KIND_TRANSACTION,
        ];
        yield 'TRIGGER' => [
            'trigger',
            Token::KIND_TRIGGER,
        ];
        yield 'UNBOUNDED' => [
            'unbounded',
            Token::KIND_UNBOUNDED,
        ];
        yield 'UNION' => [
            'union',
            Token::KIND_UNION,
        ];
        yield 'UNIQUE' => [
            'unique',
            Token::KIND_UNIQUE,
        ];
        yield 'UPDATE' => [
            'update',
            Token::KIND_UPDATE,
        ];
        yield 'USING' => [
            'using',
            Token::KIND_USING,
        ];
        yield 'VACUUM' => [
            'vacuum',
            Token::KIND_VACUUM,
        ];
        yield 'VALUES' => [
            'values',
            Token::KIND_VALUES,
        ];
        yield 'VIEW' => [
            'view',
            Token::KIND_VIEW,
        ];
        yield 'VIRTUAL' => [
            'virtual',
            Token::KIND_VIRTUAL,
        ];
        yield 'WHEN' => [
            'when',
            Token::KIND_WHEN,
        ];
        yield 'WHERE' => [
            'where',
            Token::KIND_WHERE,
        ];
        yield 'WITH' => [
            'with',
            Token::KIND_WITH,
        ];
        yield 'WITHIN' => [
            'within',
            Token::KIND_WITHIN,
        ];
        yield 'WITHOUT' => [
            'without',
            Token::KIND_WITHOUT,
        ];
    }

    #[DataProvider('keywords')]
    public function testKeyword(string $word, int $class): void
    {
        $tokens = $this->tokenize($word);
        self::assertCount(1, $tokens);
        self::assertSame($class, $tokens[0]->kind);
        self::assertSame($word, $tokens[0]->text);
    }

    /** @return iterable<string, array{0: string, 1: int, 2: Token::KIND_*, 3: string}> */
    public static function contextSensitive(): iterable
    {
        yield 'over after rp and lp' => [
            'SELECT count(*) OVER (PARTITION BY x) FROM t',
            5,
            Token::KIND_OVER,
            'OVER',
        ];
        yield 'over after rp and ident' => [
            'SELECT sum(x) over y FROM t',
            5,
            Token::KIND_OVER,
            'over',
        ];
        yield 'over skips comment between' => [
            'SELECT count(*)/*c*/OVER (x) FROM t',
            5,
            Token::KIND_OVER,
            'OVER',
        ];
        yield 'over without rp before is id' => [
            'SELECT over x FROM t',
            1,
            Token::KIND_IDENTIFIER,
            'over',
        ];
        yield 'over then true keyword is id' => [
            'SELECT sum(x) over FROM t',
            5,
            Token::KIND_IDENTIFIER,
            'over',
        ];
        yield 'filter after rp and lp' => [
            'SELECT sum(x) FILTER (WHERE c > 0) FROM t',
            5,
            Token::KIND_FILTER,
            'FILTER',
        ];
        yield 'filter then ident is id' => [
            'SELECT sum(x) filter y FROM t',
            5,
            Token::KIND_IDENTIFIER,
            'filter',
        ];
        yield 'window ident as' => [
            'SELECT x FROM t WINDOW w AS (ORDER BY x)',
            4,
            Token::KIND_WINDOW,
            'WINDOW',
        ];
        yield 'window lowercase' => [
            'select x from t window w as (order by x)',
            4,
            Token::KIND_WINDOW,
            'window',
        ];
        yield 'window then true keyword is id' => [
            'SELECT window FROM t',
            1,
            Token::KIND_IDENTIFIER,
            'window',
        ];
        yield 'window without as is id' => [
            'SELECT x FROM t WINDOW w ORDER BY x',
            4,
            Token::KIND_IDENTIFIER,
            'WINDOW',
        ];
    }

    #[DataProvider('contextSensitive')]
    public function testContextSensitive(
        string $sql,
        int $i,
        int $class,
        string $text,
    ): void {
        $tokens = $this->tokenize($sql);
        self::assertSame($class, $tokens[$i]->kind);
        self::assertSame($text, $tokens[$i]?->text);
    }
}
