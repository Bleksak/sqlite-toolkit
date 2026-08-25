<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token\BackquotedToken;
use Bleksak\SqliteParser\Lexer\Token\BitAndToken;
use Bleksak\SqliteParser\Lexer\Token\BitNotToken;
use Bleksak\SqliteParser\Lexer\Token\BitOrToken;
use Bleksak\SqliteParser\Lexer\Token\BlobToken;
use Bleksak\SqliteParser\Lexer\Token\BracketToken;
use Bleksak\SqliteParser\Lexer\Token\CommaToken;
use Bleksak\SqliteParser\Lexer\Token\ConcatToken;
use Bleksak\SqliteParser\Lexer\Token\DotToken;
use Bleksak\SqliteParser\Lexer\Token\DoubleQuotedToken;
use Bleksak\SqliteParser\Lexer\Token\EqualToken;
use Bleksak\SqliteParser\Lexer\Token\GreaterEqualToken;
use Bleksak\SqliteParser\Lexer\Token\GreaterThanToken;
use Bleksak\SqliteParser\Lexer\Token\IdentifierToken;
use Bleksak\SqliteParser\Lexer\Token\IntegerToken;
use Bleksak\SqliteParser\Lexer\Token\LeftParenToken;
use Bleksak\SqliteParser\Lexer\Token\LeftShiftToken;
use Bleksak\SqliteParser\Lexer\Token\LessEqualToken;
use Bleksak\SqliteParser\Lexer\Token\LessThanToken;
use Bleksak\SqliteParser\Lexer\Token\MinusToken;
use Bleksak\SqliteParser\Lexer\Token\NotEqualToken;
use Bleksak\SqliteParser\Lexer\Token\NumberWithSeparatorsToken;
use Bleksak\SqliteParser\Lexer\Token\PercentToken;
use Bleksak\SqliteParser\Lexer\Token\PlusToken;
use Bleksak\SqliteParser\Lexer\Token\PointerToken;
use Bleksak\SqliteParser\Lexer\Token\RealToken;
use Bleksak\SqliteParser\Lexer\Token\RightParenToken;
use Bleksak\SqliteParser\Lexer\Token\RightShiftToken;
use Bleksak\SqliteParser\Lexer\Token\SelectToken;
use Bleksak\SqliteParser\Lexer\Token\SemicolonToken;
use Bleksak\SqliteParser\Lexer\Token\SlashToken;
use Bleksak\SqliteParser\Lexer\Token\StarToken;
use Bleksak\SqliteParser\Lexer\Token\StringToken;
use Bleksak\SqliteParser\Lexer\Token\VariableToken;
use Bleksak\SqliteParser\ParseError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function iterator_to_array;

final class LexerTest extends TestCase
{
    public function testSelectOne(): void
    {
        $tokens = iterator_to_array(new Lexer('SELECT 1')->tokens(), false);
        self::assertCount(2, $tokens);
        self::assertSame(SelectToken::class, $tokens[0]::class);
        self::assertSame('SELECT', $tokens[0]->text);
        self::assertSame(IntegerToken::class, $tokens[1]::class);
        self::assertSame('1', $tokens[1]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string, 2: string}>
     */
    public static function numbers(): iterable
    {
        yield 'separator' => [
            'SELECT 1_0',
            NumberWithSeparatorsToken::class,
            '1_0',
        ];
        yield 'many separators' => [
            'SELECT 1_0_0_0',
            NumberWithSeparatorsToken::class,
            '1_0_0_0',
        ];
        yield 'separator and dot' => [
            'SELECT 1_0_0.2',
            NumberWithSeparatorsToken::class,
            '1_0_0.2',
        ];
        yield 'double separator' => [
            'SELECT 1__0',
            NumberWithSeparatorsToken::class,
            '1__0',
        ];
        yield 'separator in exponent' => [
            'SELECT 1_0e_5',
            NumberWithSeparatorsToken::class,
            '1_0e_5',
        ];
        yield 'separator and exponent' => [
            'SELECT 1_0e2',
            NumberWithSeparatorsToken::class,
            '1_0e2',
        ];
        yield 'trailing dot' => ['SELECT 1.0', RealToken::class, '1.0'];
        yield 'dot' => ['SELECT 1.2', RealToken::class, '1.2'];
        yield 'exponent' => ['SELECT 1e2', RealToken::class, '1e2'];
        yield 'negative exponent' => ['SELECT 1e-2', RealToken::class, '1e-2'];
        yield 'leading dot' => ['SELECT .5', RealToken::class, '.5'];
        yield 'trailing dot at end' => ['SELECT 1.', RealToken::class, '1.'];
        yield 'hex integer' => ['SELECT 0x1F', IntegerToken::class, '0x1F'];
        yield 'hex separator' => [
            'SELECT 0x1_F',
            NumberWithSeparatorsToken::class,
            '0x1_F',
        ];
    }

    #[DataProvider('numbers')]
    public function testNumbers(string $sql, string $class, string $text): void
    {
        $tokens = iterator_to_array(new Lexer($sql)->tokens(), false);
        self::assertCount(2, $tokens);
        self::assertSame(SelectToken::class, $tokens[0]::class);
        self::assertSame($class, $tokens[1]::class);
        self::assertSame($text, $tokens[1]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string, 2: string}>
     */
    public static function identifiers(): iterable
    {
        yield 'bare' => ['SELECT a', IdentifierToken::class, 'a'];
        yield 'mixed case with digits' => [
            'SELECT AbC123',
            IdentifierToken::class,
            'AbC123',
        ];
        yield 'underscore start' => ['SELECT _x', IdentifierToken::class, '_x'];
        yield 'utf-8 run is one token' => [
            'SELECT héllo',
            IdentifierToken::class,
            'héllo',
        ];
    }

    #[DataProvider('identifiers')]
    public function testIdentifiers(
        string $sql,
        string $class,
        string $text,
    ): void {
        $tokens = iterator_to_array(new Lexer($sql)->tokens(), false);
        self::assertCount(2, $tokens);
        self::assertSame(SelectToken::class, $tokens[0]::class);
        self::assertSame($class, $tokens[1]::class);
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
        $tokens = iterator_to_array(new Lexer($sql)->tokens(), false);
        self::assertCount($count, $tokens);
        self::assertSame(SelectToken::class, $tokens[0]::class);
        self::assertSame(IntegerToken::class, $tokens[1]::class);
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string, 2: string}>
     */
    public static function operators(): iterable
    {
        yield 'double eq' => ['==', EqualToken::class, '=='];
        yield 'not eq bang' => ['!=', NotEqualToken::class, '!='];
        yield 'not eq angle' => ['<>', NotEqualToken::class, '<>'];
        yield 'lt' => ['<', LessThanToken::class, '<'];
        yield 'le' => ['<=', LessEqualToken::class, '<='];
        yield 'gt' => ['>', GreaterThanToken::class, '>'];
        yield 'ge' => ['>=', GreaterEqualToken::class, '>='];
        yield 'concat' => ['||', ConcatToken::class, '||'];
        yield 'bit or' => ['|', BitOrToken::class, '|'];
        yield 'bit and' => ['&', BitAndToken::class, '&'];
        yield 'lshift' => ['<<', LeftShiftToken::class, '<<'];
        yield 'rshift' => ['>>', RightShiftToken::class, '>>'];
        yield 'bit not' => ['~', BitNotToken::class, '~'];
        yield 'ptr' => ['->', PointerToken::class, '->'];
        yield 'ptr double' => ['->>', PointerToken::class, '->>'];
        yield 'minus' => ['-', MinusToken::class, '-'];
        yield 'lp' => ['(', LeftParenToken::class, '('];
        yield 'rp' => [')', RightParenToken::class, ')'];
        yield 'comma' => [',', CommaToken::class, ','];
        yield 'dot' => ['.', DotToken::class, '.'];
        yield 'semicolon' => [';', SemicolonToken::class, ';'];
        yield 'star' => ['*', StarToken::class, '*'];
        yield 'plus' => ['+', PlusToken::class, '+'];
        yield 'slash' => ['/', SlashToken::class, '/'];
        yield 'percent' => ['%', PercentToken::class, '%'];
    }

    #[DataProvider('operators')]
    public function testOperators(
        string $sql,
        string $class,
        string $text,
    ): void {
        $tokens = iterator_to_array(new Lexer($sql)->tokens(), false);
        self::assertCount(1, $tokens);
        self::assertSame($class, $tokens[0]::class);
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
        $tokens = iterator_to_array(new Lexer($sql)->tokens(), false);
        self::assertCount(1, $tokens);
        self::assertSame(VariableToken::class, $tokens[0]::class);
        self::assertSame($text, $tokens[0]->text);
    }

    public function testStringEscapedQuote(): void
    {
        $tokens = iterator_to_array(
            new Lexer("SELECT 'it''s'")->tokens(),
            false,
        );
        self::assertSame(StringToken::class, $tokens[1]::class);
        self::assertSame("'it''s'", $tokens[1]->text);
    }

    public function testStringBackslashOrdinary(): void
    {
        $tokens = iterator_to_array(
            new Lexer("SELECT 'a\\nb'")->tokens(),
            false,
        );
        self::assertSame(StringToken::class, $tokens[1]::class);
        self::assertSame("'a\\nb'", $tokens[1]->text);
    }

    public function testDblquoted(): void
    {
        $tokens = iterator_to_array(new Lexer('SELECT "a b"')->tokens(), false);
        self::assertSame(DoubleQuotedToken::class, $tokens[1]::class);
        self::assertSame('"a b"', $tokens[1]->text);
    }

    public function testDblquotedEscaped(): void
    {
        $tokens = iterator_to_array(
            new Lexer('SELECT "a""b"')->tokens(),
            false,
        );
        self::assertSame(DoubleQuotedToken::class, $tokens[1]::class);
        self::assertSame('"a""b"', $tokens[1]->text);
    }

    public function testBracketed(): void
    {
        $tokens = iterator_to_array(new Lexer('SELECT [tab]')->tokens(), false);
        self::assertSame(BracketToken::class, $tokens[1]::class);
        self::assertSame('[tab]', $tokens[1]->text);
    }

    public function testBackquoted(): void
    {
        $tokens = iterator_to_array(new Lexer('SELECT `c`')->tokens(), false);
        self::assertSame(BackquotedToken::class, $tokens[1]::class);
        self::assertSame('`c`', $tokens[1]->text);
    }

    public function testBlobs(): void
    {
        foreach (["X'FF01'", "x'ff01'"] as $sql) {
            $tokens = iterator_to_array(new Lexer($sql)->tokens(), false);
            self::assertCount(1, $tokens);
            self::assertSame(BlobToken::class, $tokens[0]::class);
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
    }

    #[DataProvider('errors')]
    public function testErrors(string $sql): void
    {
        $this->expectException(ParseError::class);
        iterator_to_array(new Lexer($sql)->tokens(), false);
    }

    public function testOffsets(): void
    {
        $tokens = iterator_to_array(new Lexer(' SELECT 1')->tokens(), false);
        self::assertSame(1, $tokens[0]?->start);
        self::assertSame(7, $tokens[0]?->end);
        self::assertSame(8, $tokens[1]?->start);
        self::assertSame(9, $tokens[1]?->end);
    }

    public function testDotNotFollowedByDigitIsDotToken(): void
    {
        $tokens = iterator_to_array(new Lexer('SELECT 1.x')->tokens(), false);
        self::assertSame(IntegerToken::class, $tokens[1]::class);
        self::assertSame(DotToken::class, $tokens[2]::class);
        self::assertSame(IdentifierToken::class, $tokens[3]::class);
    }

    public function testDotDotNumberSequence(): void
    {
        $tokens = iterator_to_array(new Lexer('SELECT 1.2.3')->tokens(), false);
        self::assertCount(3, $tokens);
        self::assertSame(RealToken::class, $tokens[1]::class);
        self::assertSame('1.2', $tokens[1]->text);
        self::assertSame(RealToken::class, $tokens[2]::class);
        self::assertSame('.3', $tokens[2]->text);
    }

    public function testKeywordMixedCase(): void
    {
        $tokens = iterator_to_array(new Lexer('SeLeCt 1')->tokens(), false);
        self::assertSame(SelectToken::class, $tokens[0]::class);
        self::assertSame('SeLeCt', $tokens[0]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string}>
     */
    public static function keywords(): iterable
    {
        yield 'ABORT' => [
            'abort',
            \Bleksak\SqliteParser\Lexer\Token\AbortToken::class,
        ];
        yield 'ACTION' => [
            'action',
            \Bleksak\SqliteParser\Lexer\Token\ActionToken::class,
        ];
        yield 'ADD' => [
            'add',
            \Bleksak\SqliteParser\Lexer\Token\AddToken::class,
        ];
        yield 'AFTER' => [
            'after',
            \Bleksak\SqliteParser\Lexer\Token\AfterToken::class,
        ];
        yield 'ALL' => [
            'all',
            \Bleksak\SqliteParser\Lexer\Token\AllToken::class,
        ];
        yield 'ALTER' => [
            'alter',
            \Bleksak\SqliteParser\Lexer\Token\AlterToken::class,
        ];
        yield 'ALWAYS' => [
            'always',
            \Bleksak\SqliteParser\Lexer\Token\AlwaysToken::class,
        ];
        yield 'ANALYZE' => [
            'analyze',
            \Bleksak\SqliteParser\Lexer\Token\AnalyzeToken::class,
        ];
        yield 'AND' => [
            'and',
            \Bleksak\SqliteParser\Lexer\Token\AndToken::class,
        ];
        yield 'AS' => ['as', \Bleksak\SqliteParser\Lexer\Token\AsToken::class];
        yield 'ASC' => [
            'asc',
            \Bleksak\SqliteParser\Lexer\Token\AscToken::class,
        ];
        yield 'ATTACH' => [
            'attach',
            \Bleksak\SqliteParser\Lexer\Token\AttachToken::class,
        ];
        yield 'AUTOINCREMENT' => [
            'autoincrement',
            \Bleksak\SqliteParser\Lexer\Token\AutoincrementToken::class,
        ];
        yield 'BEFORE' => [
            'before',
            \Bleksak\SqliteParser\Lexer\Token\BeforeToken::class,
        ];
        yield 'BEGIN' => [
            'begin',
            \Bleksak\SqliteParser\Lexer\Token\BeginToken::class,
        ];
        yield 'BETWEEN' => [
            'between',
            \Bleksak\SqliteParser\Lexer\Token\BetweenToken::class,
        ];
        yield 'BY' => ['by', \Bleksak\SqliteParser\Lexer\Token\ByToken::class];
        yield 'CASCADE' => [
            'cascade',
            \Bleksak\SqliteParser\Lexer\Token\CascadeToken::class,
        ];
        yield 'CASE' => [
            'case',
            \Bleksak\SqliteParser\Lexer\Token\CaseToken::class,
        ];
        yield 'CAST' => [
            'cast',
            \Bleksak\SqliteParser\Lexer\Token\CastToken::class,
        ];
        yield 'CHECK' => [
            'check',
            \Bleksak\SqliteParser\Lexer\Token\CheckToken::class,
        ];
        yield 'COLLATE' => [
            'collate',
            \Bleksak\SqliteParser\Lexer\Token\CollateToken::class,
        ];
        yield 'COLUMN' => [
            'column',
            \Bleksak\SqliteParser\Lexer\Token\ColumnToken::class,
        ];
        yield 'COMMIT' => [
            'commit',
            \Bleksak\SqliteParser\Lexer\Token\CommitToken::class,
        ];
        yield 'CONFLICT' => [
            'conflict',
            \Bleksak\SqliteParser\Lexer\Token\ConflictToken::class,
        ];
        yield 'CONSTRAINT' => [
            'constraint',
            \Bleksak\SqliteParser\Lexer\Token\ConstraintToken::class,
        ];
        yield 'CREATE' => [
            'create',
            \Bleksak\SqliteParser\Lexer\Token\CreateToken::class,
        ];
        yield 'CROSS' => [
            'cross',
            \Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken::class,
        ];
        yield 'CURRENT' => [
            'current',
            \Bleksak\SqliteParser\Lexer\Token\CurrentToken::class,
        ];
        yield 'CURRENT_DATE' => [
            'current_date',
            \Bleksak\SqliteParser\Lexer\Token\CurrentTimeKeywordToken::class,
        ];
        yield 'CURRENT_TIME' => [
            'current_time',
            \Bleksak\SqliteParser\Lexer\Token\CurrentTimeKeywordToken::class,
        ];
        yield 'CURRENT_TIMESTAMP' => [
            'current_timestamp',
            \Bleksak\SqliteParser\Lexer\Token\CurrentTimeKeywordToken::class,
        ];
        yield 'DATABASE' => [
            'database',
            \Bleksak\SqliteParser\Lexer\Token\DatabaseToken::class,
        ];
        yield 'DEFAULT' => [
            'default',
            \Bleksak\SqliteParser\Lexer\Token\DefaultToken::class,
        ];
        yield 'DEFERRED' => [
            'deferred',
            \Bleksak\SqliteParser\Lexer\Token\DeferredToken::class,
        ];
        yield 'DEFERRABLE' => [
            'deferrable',
            \Bleksak\SqliteParser\Lexer\Token\DeferrableToken::class,
        ];
        yield 'DELETE' => [
            'delete',
            \Bleksak\SqliteParser\Lexer\Token\DeleteToken::class,
        ];
        yield 'DESC' => [
            'desc',
            \Bleksak\SqliteParser\Lexer\Token\DescToken::class,
        ];
        yield 'DETACH' => [
            'detach',
            \Bleksak\SqliteParser\Lexer\Token\DetachToken::class,
        ];
        yield 'DISTINCT' => [
            'distinct',
            \Bleksak\SqliteParser\Lexer\Token\DistinctToken::class,
        ];
        yield 'DO' => ['do', \Bleksak\SqliteParser\Lexer\Token\DoToken::class];
        yield 'DROP' => [
            'drop',
            \Bleksak\SqliteParser\Lexer\Token\DropToken::class,
        ];
        yield 'EACH' => [
            'each',
            \Bleksak\SqliteParser\Lexer\Token\EachToken::class,
        ];
        yield 'ELSE' => [
            'else',
            \Bleksak\SqliteParser\Lexer\Token\ElseToken::class,
        ];
        yield 'END' => [
            'end',
            \Bleksak\SqliteParser\Lexer\Token\EndToken::class,
        ];
        yield 'ESCAPE' => [
            'escape',
            \Bleksak\SqliteParser\Lexer\Token\EscapeToken::class,
        ];
        yield 'EXCEPT' => [
            'except',
            \Bleksak\SqliteParser\Lexer\Token\ExceptToken::class,
        ];
        yield 'EXCLUDE' => [
            'exclude',
            \Bleksak\SqliteParser\Lexer\Token\ExcludeToken::class,
        ];
        yield 'EXCLUSIVE' => [
            'exclusive',
            \Bleksak\SqliteParser\Lexer\Token\ExclusiveToken::class,
        ];
        yield 'EXISTS' => [
            'exists',
            \Bleksak\SqliteParser\Lexer\Token\ExistsToken::class,
        ];
        yield 'EXPLAIN' => [
            'explain',
            \Bleksak\SqliteParser\Lexer\Token\ExplainToken::class,
        ];
        yield 'FAIL' => [
            'fail',
            \Bleksak\SqliteParser\Lexer\Token\FailToken::class,
        ];
        yield 'FIRST' => [
            'first',
            \Bleksak\SqliteParser\Lexer\Token\FirstToken::class,
        ];
        yield 'FOLLOWING' => [
            'following',
            \Bleksak\SqliteParser\Lexer\Token\FollowingToken::class,
        ];
        yield 'FOR' => [
            'for',
            \Bleksak\SqliteParser\Lexer\Token\ForToken::class,
        ];
        yield 'FOREIGN' => [
            'foreign',
            \Bleksak\SqliteParser\Lexer\Token\ForeignToken::class,
        ];
        yield 'FROM' => [
            'from',
            \Bleksak\SqliteParser\Lexer\Token\FromToken::class,
        ];
        yield 'FULL' => [
            'full',
            \Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken::class,
        ];
        yield 'GENERATED' => [
            'generated',
            \Bleksak\SqliteParser\Lexer\Token\GeneratedToken::class,
        ];
        yield 'GLOB' => [
            'glob',
            \Bleksak\SqliteParser\Lexer\Token\LikeKeywordToken::class,
        ];
        yield 'GROUP' => [
            'group',
            \Bleksak\SqliteParser\Lexer\Token\GroupToken::class,
        ];
        yield 'GROUPS' => [
            'groups',
            \Bleksak\SqliteParser\Lexer\Token\GroupsToken::class,
        ];
        yield 'HAVING' => [
            'having',
            \Bleksak\SqliteParser\Lexer\Token\HavingToken::class,
        ];
        yield 'IF' => ['if', \Bleksak\SqliteParser\Lexer\Token\IfToken::class];
        yield 'IGNORE' => [
            'ignore',
            \Bleksak\SqliteParser\Lexer\Token\IgnoreToken::class,
        ];
        yield 'IMMEDIATE' => [
            'immediate',
            \Bleksak\SqliteParser\Lexer\Token\ImmediateToken::class,
        ];
        yield 'IN' => ['in', \Bleksak\SqliteParser\Lexer\Token\InToken::class];
        yield 'INDEX' => [
            'index',
            \Bleksak\SqliteParser\Lexer\Token\IndexToken::class,
        ];
        yield 'INDEXED' => [
            'indexed',
            \Bleksak\SqliteParser\Lexer\Token\IndexedToken::class,
        ];
        yield 'INITIALLY' => [
            'initially',
            \Bleksak\SqliteParser\Lexer\Token\InitiallyToken::class,
        ];
        yield 'INNER' => [
            'inner',
            \Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken::class,
        ];
        yield 'INSERT' => [
            'insert',
            \Bleksak\SqliteParser\Lexer\Token\InsertToken::class,
        ];
        yield 'INSTEAD' => [
            'instead',
            \Bleksak\SqliteParser\Lexer\Token\InsteadToken::class,
        ];
        yield 'INTERSECT' => [
            'intersect',
            \Bleksak\SqliteParser\Lexer\Token\IntersectToken::class,
        ];
        yield 'INTO' => [
            'into',
            \Bleksak\SqliteParser\Lexer\Token\IntoToken::class,
        ];
        yield 'IS' => ['is', \Bleksak\SqliteParser\Lexer\Token\IsToken::class];
        yield 'ISNULL' => [
            'isnull',
            \Bleksak\SqliteParser\Lexer\Token\IsnullToken::class,
        ];
        yield 'JOIN' => [
            'join',
            \Bleksak\SqliteParser\Lexer\Token\JoinToken::class,
        ];
        yield 'KEY' => [
            'key',
            \Bleksak\SqliteParser\Lexer\Token\KeyToken::class,
        ];
        yield 'LAST' => [
            'last',
            \Bleksak\SqliteParser\Lexer\Token\LastToken::class,
        ];
        yield 'LEFT' => [
            'left',
            \Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken::class,
        ];
        yield 'LIKE' => [
            'like',
            \Bleksak\SqliteParser\Lexer\Token\LikeKeywordToken::class,
        ];
        yield 'LIMIT' => [
            'limit',
            \Bleksak\SqliteParser\Lexer\Token\LimitToken::class,
        ];
        yield 'MATCH' => [
            'match',
            \Bleksak\SqliteParser\Lexer\Token\MatchToken::class,
        ];
        yield 'MATERIALIZED' => [
            'materialized',
            \Bleksak\SqliteParser\Lexer\Token\MaterializedToken::class,
        ];
        yield 'NATURAL' => [
            'natural',
            \Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken::class,
        ];
        yield 'NO' => ['no', \Bleksak\SqliteParser\Lexer\Token\NoToken::class];
        yield 'NOT' => [
            'not',
            \Bleksak\SqliteParser\Lexer\Token\NotToken::class,
        ];
        yield 'NOTHING' => [
            'nothing',
            \Bleksak\SqliteParser\Lexer\Token\NothingToken::class,
        ];
        yield 'NOTNULL' => [
            'notnull',
            \Bleksak\SqliteParser\Lexer\Token\NotnullToken::class,
        ];
        yield 'NULL' => [
            'null',
            \Bleksak\SqliteParser\Lexer\Token\NullToken::class,
        ];
        yield 'NULLS' => [
            'nulls',
            \Bleksak\SqliteParser\Lexer\Token\NullsToken::class,
        ];
        yield 'OF' => ['of', \Bleksak\SqliteParser\Lexer\Token\OfToken::class];
        yield 'OFFSET' => [
            'offset',
            \Bleksak\SqliteParser\Lexer\Token\OffsetToken::class,
        ];
        yield 'ON' => ['on', \Bleksak\SqliteParser\Lexer\Token\OnToken::class];
        yield 'OR' => ['or', \Bleksak\SqliteParser\Lexer\Token\OrToken::class];
        yield 'ORDER' => [
            'order',
            \Bleksak\SqliteParser\Lexer\Token\OrderToken::class,
        ];
        yield 'OTHERS' => [
            'others',
            \Bleksak\SqliteParser\Lexer\Token\OthersToken::class,
        ];
        yield 'OUTER' => [
            'outer',
            \Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken::class,
        ];
        yield 'PARTITION' => [
            'partition',
            \Bleksak\SqliteParser\Lexer\Token\PartitionToken::class,
        ];
        yield 'PLAN' => [
            'plan',
            \Bleksak\SqliteParser\Lexer\Token\PlanToken::class,
        ];
        yield 'PRAGMA' => [
            'pragma',
            \Bleksak\SqliteParser\Lexer\Token\PragmaToken::class,
        ];
        yield 'PRECEDING' => [
            'preceding',
            \Bleksak\SqliteParser\Lexer\Token\PrecedingToken::class,
        ];
        yield 'PRIMARY' => [
            'primary',
            \Bleksak\SqliteParser\Lexer\Token\PrimaryToken::class,
        ];
        yield 'QUERY' => [
            'query',
            \Bleksak\SqliteParser\Lexer\Token\QueryToken::class,
        ];
        yield 'RAISE' => [
            'raise',
            \Bleksak\SqliteParser\Lexer\Token\RaiseToken::class,
        ];
        yield 'RANGE' => [
            'range',
            \Bleksak\SqliteParser\Lexer\Token\RangeToken::class,
        ];
        yield 'RECURSIVE' => [
            'recursive',
            \Bleksak\SqliteParser\Lexer\Token\RecursiveToken::class,
        ];
        yield 'REFERENCES' => [
            'references',
            \Bleksak\SqliteParser\Lexer\Token\ReferencesToken::class,
        ];
        yield 'REGEXP' => [
            'regexp',
            \Bleksak\SqliteParser\Lexer\Token\LikeKeywordToken::class,
        ];
        yield 'REINDEX' => [
            'reindex',
            \Bleksak\SqliteParser\Lexer\Token\ReindexToken::class,
        ];
        yield 'RELEASE' => [
            'release',
            \Bleksak\SqliteParser\Lexer\Token\ReleaseToken::class,
        ];
        yield 'RENAME' => [
            'rename',
            \Bleksak\SqliteParser\Lexer\Token\RenameToken::class,
        ];
        yield 'REPLACE' => [
            'replace',
            \Bleksak\SqliteParser\Lexer\Token\ReplaceToken::class,
        ];
        yield 'RESTRICT' => [
            'restrict',
            \Bleksak\SqliteParser\Lexer\Token\RestrictToken::class,
        ];
        yield 'RETURNING' => [
            'returning',
            \Bleksak\SqliteParser\Lexer\Token\ReturningToken::class,
        ];
        yield 'RIGHT' => [
            'right',
            \Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken::class,
        ];
        yield 'ROLLBACK' => [
            'rollback',
            \Bleksak\SqliteParser\Lexer\Token\RollbackToken::class,
        ];
        yield 'ROW' => [
            'row',
            \Bleksak\SqliteParser\Lexer\Token\RowToken::class,
        ];
        yield 'ROWS' => [
            'rows',
            \Bleksak\SqliteParser\Lexer\Token\RowsToken::class,
        ];
        yield 'SAVEPOINT' => [
            'savepoint',
            \Bleksak\SqliteParser\Lexer\Token\SavepointToken::class,
        ];
        yield 'SELECT' => [
            'select',
            \Bleksak\SqliteParser\Lexer\Token\SelectToken::class,
        ];
        yield 'SET' => [
            'set',
            \Bleksak\SqliteParser\Lexer\Token\SetToken::class,
        ];
        yield 'TABLE' => [
            'table',
            \Bleksak\SqliteParser\Lexer\Token\TableToken::class,
        ];
        yield 'TEMP' => [
            'temp',
            \Bleksak\SqliteParser\Lexer\Token\TempToken::class,
        ];
        yield 'TEMPORARY' => [
            'temporary',
            \Bleksak\SqliteParser\Lexer\Token\TempToken::class,
        ];
        yield 'THEN' => [
            'then',
            \Bleksak\SqliteParser\Lexer\Token\ThenToken::class,
        ];
        yield 'TIES' => [
            'ties',
            \Bleksak\SqliteParser\Lexer\Token\TiesToken::class,
        ];
        yield 'TO' => ['to', \Bleksak\SqliteParser\Lexer\Token\ToToken::class];
        yield 'TRANSACTION' => [
            'transaction',
            \Bleksak\SqliteParser\Lexer\Token\TransactionToken::class,
        ];
        yield 'TRIGGER' => [
            'trigger',
            \Bleksak\SqliteParser\Lexer\Token\TriggerToken::class,
        ];
        yield 'UNBOUNDED' => [
            'unbounded',
            \Bleksak\SqliteParser\Lexer\Token\UnboundedToken::class,
        ];
        yield 'UNION' => [
            'union',
            \Bleksak\SqliteParser\Lexer\Token\UnionToken::class,
        ];
        yield 'UNIQUE' => [
            'unique',
            \Bleksak\SqliteParser\Lexer\Token\UniqueToken::class,
        ];
        yield 'UPDATE' => [
            'update',
            \Bleksak\SqliteParser\Lexer\Token\UpdateToken::class,
        ];
        yield 'USING' => [
            'using',
            \Bleksak\SqliteParser\Lexer\Token\UsingToken::class,
        ];
        yield 'VACUUM' => [
            'vacuum',
            \Bleksak\SqliteParser\Lexer\Token\VacuumToken::class,
        ];
        yield 'VALUES' => [
            'values',
            \Bleksak\SqliteParser\Lexer\Token\ValuesToken::class,
        ];
        yield 'VIEW' => [
            'view',
            \Bleksak\SqliteParser\Lexer\Token\ViewToken::class,
        ];
        yield 'VIRTUAL' => [
            'virtual',
            \Bleksak\SqliteParser\Lexer\Token\VirtualToken::class,
        ];
        yield 'WHEN' => [
            'when',
            \Bleksak\SqliteParser\Lexer\Token\WhenToken::class,
        ];
        yield 'WHERE' => [
            'where',
            \Bleksak\SqliteParser\Lexer\Token\WhereToken::class,
        ];
        yield 'WITH' => [
            'with',
            \Bleksak\SqliteParser\Lexer\Token\WithToken::class,
        ];
        yield 'WITHIN' => [
            'within',
            \Bleksak\SqliteParser\Lexer\Token\WithinToken::class,
        ];
        yield 'WITHOUT' => [
            'without',
            \Bleksak\SqliteParser\Lexer\Token\WithoutToken::class,
        ];
    }

    #[DataProvider('keywords')]
    public function testKeyword(string $word, string $class): void
    {
        $tokens = iterator_to_array(new Lexer($word)->tokens(), false);
        self::assertCount(1, $tokens);
        self::assertSame($class, $tokens[0]::class);
        self::assertSame($word, $tokens[0]->text);
    }

    /**
     * @return iterable<string, array{0: string, 1: int, 2: class-string, 3: string}>
     */
    public static function contextSensitive(): iterable
    {
        yield 'over after rp and lp' => [
            'SELECT count(*) OVER (PARTITION BY x) FROM t',
            5,
            \Bleksak\SqliteParser\Lexer\Token\OverToken::class,
            'OVER',
        ];
        yield 'over after rp and ident' => [
            'SELECT sum(x) over y FROM t',
            5,
            \Bleksak\SqliteParser\Lexer\Token\OverToken::class,
            'over',
        ];
        yield 'over skips comment between' => [
            'SELECT count(*)/*c*/OVER (x) FROM t',
            5,
            \Bleksak\SqliteParser\Lexer\Token\OverToken::class,
            'OVER',
        ];
        yield 'over without rp before is id' => [
            'SELECT over x FROM t',
            1,
            IdentifierToken::class,
            'over',
        ];
        yield 'over then true keyword is id' => [
            'SELECT sum(x) over FROM t',
            5,
            IdentifierToken::class,
            'over',
        ];
        yield 'filter after rp and lp' => [
            'SELECT sum(x) FILTER (WHERE c > 0) FROM t',
            5,
            \Bleksak\SqliteParser\Lexer\Token\FilterToken::class,
            'FILTER',
        ];
        yield 'filter then ident is id' => [
            'SELECT sum(x) filter y FROM t',
            5,
            IdentifierToken::class,
            'filter',
        ];
        yield 'window ident as' => [
            'SELECT x FROM t WINDOW w AS (ORDER BY x)',
            4,
            \Bleksak\SqliteParser\Lexer\Token\WindowToken::class,
            'WINDOW',
        ];
        yield 'window lowercase' => [
            'select x from t window w as (order by x)',
            4,
            \Bleksak\SqliteParser\Lexer\Token\WindowToken::class,
            'window',
        ];
        yield 'window then true keyword is id' => [
            'SELECT window FROM t',
            1,
            IdentifierToken::class,
            'window',
        ];
        yield 'window without as is id' => [
            'SELECT x FROM t WINDOW w ORDER BY x',
            4,
            IdentifierToken::class,
            'WINDOW',
        ];
    }

    #[DataProvider('contextSensitive')]
    public function testContextSensitive(
        string $sql,
        int $i,
        string $class,
        string $text,
    ): void {
        $tokens = iterator_to_array(new Lexer($sql)->tokens(), false);
        self::assertSame($class, $tokens[$i]::class);
        self::assertSame($text, $tokens[$i]?->text);
    }
}
