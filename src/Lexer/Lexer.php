<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Lexer;

use Bleksak\SqliteToolkit\ParseError;

final class Lexer implements LexerInterface
{
    /**
     * Where a scanner leaves the token it just read. Scanners return the
     * offset they stopped at and put the kind and the text here, so a
     * token crosses from the lexer to the parser without an object.
     *
     * @var Token::KIND_*
     */
    private int $kind = Token::KIND_IDENTIFIER;

    private string $text = '';

    /** @var array<string, Token::KIND_*> */
    private const array WORDS = Token::KEYWORDS
        + [
            'true' => Token::KIND_TRUE,
            'false' => Token::KIND_FALSE,
        ];

    /**
     * Tokens per chunk. Four arrays of this many is about half a
     * megabyte, which stays in cache while the parser reads it; smaller
     * chunks pay the generator more often and the whole input at once
     * costs more in cache misses than it saves in resumes.
     */
    private const int CHUNK_SIZE = 8192;

    /**
     * The keywords under both spellings people write them in, so the
     * usual word is recognised without lowercasing it first. Anything
     * mixed falls through to the lowercased lookup.
     *
     * @return array<string, Token::KIND_*>
     */
    private static function spellings(): array
    {
        $spellings = self::WORDS;

        foreach (self::WORDS as $word => $kind) {
            $spellings[\strtoupper((string) $word)] = $kind;
        }

        return $spellings;
    }

    private const string IDENTIFIER_BYTES =
        '_'
            . 'abcdefghijklmnopqrstuvwxyz'
            . 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'
            . '0123456789';

    private const string DIGIT_BYTES = '0123456789_';
    private const string HEX_DIGITS = '0123456789abcdefABCDEF';
    private const string HEX_BYTES = self::HEX_DIGITS . '_';

    /**
     * Keywords that are only keywords in the right company, checked once
     * per word and so a set rather than a run of comparisons.
     *
     * @var array<Token::KIND_*, true>
     */
    private const array CONTEXT_KEYWORDS = [
        Token::KIND_WINDOW => true,
        Token::KIND_OVER => true,
        Token::KIND_FILTER => true,
    ];

    private const int SCAN_OPERATOR = 0;
    private const int SCAN_WORD = 1;
    private const int SCAN_SIMPLE = 2;
    private const int SCAN_BLOB_OR_WORD = 3;
    private const int SCAN_DIGIT = 4;
    private const int SCAN_QUOTE = 5;
    private const int SCAN_VARIABLE = 6;
    private const int SCAN_BRACKET = 7;
    private const int SCAN_DOT = 8;
    private const int SCAN_MINUS = 9;
    private const int SCAN_SLASH = 10;
    private const int SCAN_SPACE = 11;
    private const string WHITESPACE_BYTES = " \t\n\v\f\r";

    /**
     * Bytes that are a whole token on their own, whatever follows them.
     *
     * @var array<string, Token::KIND_*>
     */
    private const array SIMPLE = [
        '(' => Token::KIND_LEFT_PAREN,
        ')' => Token::KIND_RIGHT_PAREN,
        ',' => Token::KIND_COMMA,
        ';' => Token::KIND_SEMICOLON,
        '*' => Token::KIND_STAR,
        '+' => Token::KIND_PLUS,
        '%' => Token::KIND_PERCENT,
        '&' => Token::KIND_BIT_AND,
        '~' => Token::KIND_BIT_NOT,
    ];

    /**
     * Which scanner each of the 256 leading bytes dispatches to, so the
     * main loop is one table lookup and a jump rather than a chain of
     * character tests.
     *
     * @return array<string, int>
     */
    private static function scanners(): array
    {
        $scanners = \array_fill_keys(
            \array_map(\chr(...), \range(0, 255)),
            self::SCAN_OPERATOR,
        );

        foreach (\str_split(self::IDENTIFIER_BYTES) as $byte) {
            $scanners[$byte] = self::SCAN_WORD;
        }

        foreach (\range(0x80, 0xFF) as $byte) {
            $scanners[\chr($byte)] = self::SCAN_WORD;
        }

        foreach (\str_split('0123456789') as $byte) {
            $scanners[$byte] = self::SCAN_DIGIT;
        }

        foreach (\array_keys(self::SIMPLE) as $byte) {
            $scanners[$byte] = self::SCAN_SIMPLE;
        }

        $scanners['x'] = self::SCAN_BLOB_OR_WORD;
        $scanners['X'] = self::SCAN_BLOB_OR_WORD;

        foreach (\str_split('\'"`') as $byte) {
            $scanners[$byte] = self::SCAN_QUOTE;
        }

        foreach (\str_split('?:@$#') as $byte) {
            $scanners[$byte] = self::SCAN_VARIABLE;
        }

        foreach (\str_split(self::WHITESPACE_BYTES) as $byte) {
            $scanners[$byte] = self::SCAN_SPACE;
        }

        $scanners['['] = self::SCAN_BRACKET;
        $scanners['.'] = self::SCAN_DOT;
        $scanners['-'] = self::SCAN_MINUS;
        $scanners['/'] = self::SCAN_SLASH;

        return $scanners;
    }

    public function __construct(
        private string $sql,
    ) {}

    /** @return \Generator<int, list<Token>, mixed, mixed> */
    #[\Override]
    public function tokenChunks(): \Generator
    {
        foreach ($this->scan() as $chunk) {
            yield $chunk->tokens();
        }
    }

    /** @return \Generator<int, Token, mixed, mixed> */
    #[\Override]
    public function tokens(): \Generator
    {
        foreach ($this->scan() as $chunk) {
            foreach ($chunk->tokens() as $token) {
                yield $token;
            }
        }
    }

    /**
     * The parser's way in: a token is four scalars in four parallel
     * arrays, so reading one costs nothing to allocate.
     *
     * @return \Generator<int, TokenChunk, mixed, mixed>
     */
    #[\Override]
    public function scan(): \Generator
    {
        while (($chunk = $this->nextChunk()) !== null) {
            yield $chunk;
        }
    }

    /** How far along the input the last chunk got. */
    private int $pos = -1;

    /** The kind before it, which a context keyword needs to see. */
    private int $prevKind = Token::KIND_IDENTIFIER;

    /**
     * The next run of tokens, or null once the input is read.
     *
     * Not a generator: the whole scan below is a quarter of a parse, and
     * a generator body is not somewhere the JIT does its best work.
     */
    #[\Override]
    public function nextChunk(): ?TokenChunk
    {
        /** @var array<string, int>|null $scanners */
        static $scanners = null;
        $scanners ??= self::scanners();
        /** @var array<string, Token::KIND_*>|null $spellings */
        static $spellings = null;
        $spellings ??= self::spellings();

        $sql = $this->sql;
        $len = \strlen($sql);
        $pos = $this->pos;
        $prevKind = $this->prevKind;

        if ($pos < 0) {
            $pos = \strncmp($sql, "\xEF\xBB\xBF", 3) === 0 ? 3 : 0;
        }
        /** @var list<Token::KIND_*> $kinds */
        $kinds = [];
        /** @var list<string> $texts */
        $texts = [];
        /** @var list<int> $starts */
        $starts = [];
        /** @var list<int> $ends */
        $ends = [];
        $count = 0;

        while ($pos < $len) {
            $c = $sql[$pos];
            $scan = $scanners[$c];

            if ($scan === self::SCAN_SPACE) {
                // One byte between tokens is the common case; only a run
                // of them is worth a strspn.
                $pos++;

                if ($pos >= $len) {
                    break;
                }

                $c = $sql[$pos];
                $scan = $scanners[$c];

                if ($scan === self::SCAN_SPACE) {
                    $pos += \strspn($sql, self::WHITESPACE_BYTES, $pos);

                    if ($pos >= $len) {
                        break;
                    }

                    $c = $sql[$pos];
                    $scan = $scanners[$c];
                }
            }

            $start = $pos;

            switch ($scan) {
                case self::SCAN_WORD:
                    // Inline, because it is most of the input: find the
                    // end of the word, cut it out, and look it up.
                    $pos += 1 + \strspn($sql, self::IDENTIFIER_BYTES, $pos + 1);

                    if ($pos < $len && $sql[$pos] >= "\x80") {
                        $pos = Token::scanEnd($sql, $pos);
                    }

                    $text = \substr($sql, $start, $pos - $start);
                    $kind =
                        $spellings[$text] ?? $spellings[\strtolower($text)]
                                ?? Token::KIND_IDENTIFIER;

                    $this->kind = (self::CONTEXT_KEYWORDS[$kind] ?? false)
                    && !$this->isContextKeyword(
                        $kind,
                        $prevKind,
                        $sql,
                        $len,
                        $pos,
                    )
                        ? Token::KIND_IDENTIFIER
                        : $kind;
                    $this->text = $text;

                    break;
                case self::SCAN_SIMPLE:
                    $this->kind = self::SIMPLE[$c];
                    $this->text = $c;
                    $pos++;

                    break;
                case self::SCAN_BLOB_OR_WORD:
                    $pos =
                        ($pos + 1) < $len && $sql[$pos + 1] === "'"
                            ? $this->scanBlob($sql, $len, $pos)
                            : $this->scanWord($sql, $len, $pos, $prevKind);

                    break;
                case self::SCAN_DIGIT:
                    $pos = $this->scanNumber($sql, $len, $pos);

                    break;
                case self::SCAN_QUOTE:
                    $pos = $this->scanQuoted($sql, $len, $pos);

                    break;
                case self::SCAN_VARIABLE:
                    $pos = $this->scanVariable($sql, $len, $pos);

                    break;
                case self::SCAN_BRACKET:
                    $pos = $this->scanBracket($sql, $len, $pos);

                    break;
                case self::SCAN_DOT:
                    if (
                        ($pos + 1) < $len
                        && $sql[$pos + 1] >= '0'
                        && $sql[$pos + 1] <= '9'
                    ) {
                        $pos = $this->scanNumber($sql, $len, $pos);

                        break;
                    }

                    $this->kind = Token::KIND_DOT;
                    $this->text = '.';
                    $pos++;

                    break;
                case self::SCAN_MINUS:
                    $next = ($pos + 1) < $len ? $sql[$pos + 1] : '';

                    if ($next === '-') {
                        $pos = $this->skipLineComment($sql, $len, $pos);

                        continue 2;
                    }

                    $pos = $this->scanMinus($sql, $len, $pos, $next);

                    break;
                case self::SCAN_SLASH:
                    if (($pos + 1) < $len && $sql[$pos + 1] === '*') {
                        $pos = $this->skipBlockComment($sql, $len, $pos);

                        continue 2;
                    }

                    $this->kind = Token::KIND_SLASH;
                    $this->text = '/';
                    $pos++;

                    break;
                default:
                    $pos = $this->scanOperator(
                        $sql,
                        $pos,
                        ($pos + 1) < $len ? $sql[$pos + 1] : '',
                    );

                    if ($pos === -1) {
                        throw new ParseError(
                            \sprintf('unrecognized token: %s', $c),
                            $start,
                            $c,
                        );
                    }
            }

            $prevKind = $this->kind;
            $kinds[$count] = $prevKind;
            $texts[$count] = $this->text;
            $starts[$count] = $start;
            $ends[$count] = $pos;

            if (++$count === self::CHUNK_SIZE) {
                $this->pos = $pos;
                $this->prevKind = $prevKind;

                return new TokenChunk($kinds, $texts, $starts, $ends, $count);
            }
        }

        $this->pos = $pos;
        $this->prevKind = $prevKind;

        return $count === 0
            ? null
            : new TokenChunk($kinds, $texts, $starts, $ends, $count);
    }

    private function scanWord(
        string $sql,
        int $len,
        int $pos,
        int $prevKind,
    ): int {
        $end = $pos + 1 + \strspn($sql, self::IDENTIFIER_BYTES, $pos + 1);

        if ($end < $len && $sql[$end] >= "\x80") {
            $end = Token::scanEnd($sql, $end);
        }

        /** @var array<string, Token::KIND_*>|null $spellings */
        static $spellings = null;
        $spellings ??= self::spellings();

        $text = \substr($sql, $pos, $end - $pos);
        $kind =
            $spellings[$text] ?? $spellings[\strtolower($text)]
                    ?? Token::KIND_IDENTIFIER;

        if (self::CONTEXT_KEYWORDS[$kind] ?? false) {
            $kind = $this->isContextKeyword($kind, $prevKind, $sql, $len, $end)
                ? $kind
                : Token::KIND_IDENTIFIER;
        }

        $this->kind = $kind;
        $this->text = $text;

        return $end;
    }

    /** @param Token::KIND_* $kind */
    private function isContextKeyword(
        int $kind,
        int $prevKind,
        string $sql,
        int $len,
        int $pos,
    ): bool {
        if ($kind === Token::KIND_FILTER) {
            return (
                $prevKind === Token::KIND_RIGHT_PAREN
                && $this->peek($sql, $len, $pos)->kind
                === Token::KIND_LEFT_PAREN
            );
        }

        if ($kind === Token::KIND_OVER) {
            $next = $this->peek($sql, $len, $pos)->kind;

            return (
                $prevKind === Token::KIND_RIGHT_PAREN
                && (
                    $next === Token::KIND_LEFT_PAREN
                    || $next === Token::KIND_IDENTIFIER
                )
            );
        }

        if ($kind !== Token::KIND_WINDOW) {
            return false;
        }

        $name = $this->peek($sql, $len, $pos);

        if ($name->kind !== Token::KIND_IDENTIFIER) {
            return false;
        }

        return $this->peek($sql, $len, $name->end)->kind === Token::KIND_AS;
    }

    private function peek(string $sql, int $len, int $pos): Peek
    {
        $pos = $this->skipTrivia($sql, $len, $pos);

        if ($pos >= $len) {
            return new Peek(null, $pos);
        }

        $c = $sql[$pos];

        if ($c === '(') {
            return new Peek(Token::KIND_LEFT_PAREN, $pos);
        }

        if (Token::isIdentStart($c)) {
            $blob =
                ($c === 'X' || $c === 'x')
                && ($pos + 1) < $len
                && $sql[$pos + 1] === "'";

            if (!$blob) {
                $end = Token::scanEnd($sql, $pos + 1);
                $word = \strtolower(\substr($sql, $pos, $end - $pos));

                return new Peek(
                    Token::KEYWORDS[$word] ?? Token::KIND_IDENTIFIER,
                    $end,
                );
            }
        }

        return new Peek(null, $pos);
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

    private function scanNumber(string $sql, int $len, int $start): int
    {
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
            $pos += \strspn($sql, self::HEX_BYTES, $pos);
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
        } else {
            $pos += \strspn($sql, self::DIGIT_BYTES, $pos);

            if ($pos < $len && $sql[$pos] === '.') {
                $sawDot = true;
                $pos++;
                $pos += \strspn($sql, self::DIGIT_BYTES, $pos);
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
            if ($k < $len && (\ctype_digit($sql[$k]) || $sql[$k] === '_')) {
                $sawExp = true;
                $pos = $k + \strspn($sql, self::DIGIT_BYTES, $k);
            } else {
                $text = \substr($sql, $start, $k - $start);
                throw new ParseError(
                    \sprintf('unrecognized token: %s', $text),
                    $start,
                    $text,
                );
            }
        }

        if ($pos < $len && Token::isIdentChar($sql[$pos])) {
            $pos = Token::scanEnd($sql, $pos);
            $text = \substr($sql, $start, $pos - $start);
            throw new ParseError(
                \sprintf('unrecognized token: %s', $text),
                $start,
                $text,
            );
        }

        $text = \substr($sql, $start, $pos - $start);

        if (\str_contains($text, '_')) {
            if (\preg_match('/^_|_$|__|_[._eE+\-]|[._eE+\-]_/', $text) === 1) {
                throw new ParseError('malformed number', $start, $text);
            }

            $text = \str_replace('_', '', $text);
        }

        if ($sawHex) {
            $this->kind = Token::KIND_INTEGER;
            $this->text = (string) \hexdec($text);

            return $pos;
        }

        if (!$sawDot && !$sawExp) {
            $this->kind = Token::KIND_INTEGER;
            $this->text = $text;

            return $pos;
        }

        $this->kind = Token::KIND_REAL;
        $this->text = $text;

        return $pos;
    }

    private function scanVariable(string $sql, int $len, int $start): int
    {
        if ($sql[$start] === '?') {
            $pos = $start + 1;
            while ($pos < $len && \ctype_digit($sql[$pos])) {
                $pos++;
            }

            $text = \substr($sql, $start, $pos - $start);

            $this->kind = Token::KIND_VARIABLE;
            $this->text = $text;

            return $pos;
        }

        $pos = $start + 1;
        if ($pos >= $len || !Token::isIdentChar($sql[$pos])) {
            throw new ParseError(
                \sprintf('unrecognized token: %s', $sql[$start]),
                $start,
                $sql[$start],
            );
        }

        while ($pos < $len) {
            if (Token::isIdentChar($sql[$pos])) {
                $pos++;

                continue;
            }

            if (
                $sql[$pos] === ':'
                && ($pos + 1) < $len
                && $sql[$pos + 1] === ':'
                && ($pos + 2) < $len
                && Token::isIdentChar($sql[$pos + 2])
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

        $text = \substr($sql, $start, $pos - $start);

        $this->kind = Token::KIND_VARIABLE;
        $this->text = $text;

        return $pos;
    }

    private function scanQuoted(string $sql, int $len, int $start): int
    {
        $q = $sql[$start];
        $end = $this->closingQuote($sql, $len, $start, $q);

        $this->kind = match ($q) {
            "'" => Token::KIND_STRING_LITERAL,
            '"' => Token::KIND_DOUBLE_QUOTED,
            default => Token::KIND_BACKQUOTED,
        };
        $this->text = \substr($sql, $start, $end - $start);

        return $end;
    }

    private function closingQuote(
        string $sql,
        int $len,
        int $start,
        string $q,
    ): int {
        $pos = $start + 1;

        while (($pos = \strpos($sql, $q, $pos)) !== false) {
            if (($pos + 1) < $len && $sql[$pos + 1] === $q) {
                $pos += 2;

                continue;
            }

            return $pos + 1;
        }

        throw new ParseError(
            \sprintf('unterminated string starting at offset %d', $start),
            $start,
            $q,
        );
    }

    private function scanBracket(string $sql, int $_len, int $start): int
    {
        $close = \strpos($sql, ']', $start + 1);
        if ($close === false) {
            throw new ParseError(
                'unterminated bracket identifier',
                $start,
                '[',
            );
        }

        $this->kind = Token::KIND_BRACKET;
        $this->text = \substr($sql, $start, $close + 1 - $start);

        return $close + 1;
    }

    private function scanBlob(string $sql, int $len, int $start): int
    {
        $bodyStart = $start + 2;
        $pos = $bodyStart + \strspn($sql, self::HEX_DIGITS, $bodyStart);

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

        $this->kind = Token::KIND_BLOB;
        $this->text = \substr($sql, $start, $pos + 1 - $start);

        return $pos + 1;
    }

    /**
     * The operators the scanner table cannot settle on the leading byte
     * alone. Everything shorter than this is a {@see self::SIMPLE} byte
     * or has its own scanner.
     */
    /**
     * The operators the scanner table cannot settle on the leading byte
     * alone. Returns the offset it stopped at, or -1 for a byte that
     * starts nothing.
     */
    private function scanOperator(string $sql, int $start, string $next): int
    {
        switch ($sql[$start]) {
            case '|':
                return $next === '|'
                    ? $this->took(Token::KIND_CONCAT, '||', $start + 2)
                    : $this->took(Token::KIND_BIT_OR, '|', $start + 1);
            case '=':
                return $next === '='
                    ? $this->took(Token::KIND_EQUAL, '==', $start + 2)
                    : $this->took(Token::KIND_EQUAL, '=', $start + 1);
            case '!':
                return $next === '='
                    ? $this->took(Token::KIND_NOT_EQUAL, '!=', $start + 2)
                    : -1;
            case '<':
                return match ($next) {
                    '<' => $this->took(
                        Token::KIND_LEFT_SHIFT,
                        '<<',
                        $start + 2,
                    ),
                    '=' => $this->took(
                        Token::KIND_LESS_EQUAL,
                        '<=',
                        $start + 2,
                    ),
                    '>' => $this->took(Token::KIND_NOT_EQUAL, '<>', $start + 2),
                    default => $this->took(
                        Token::KIND_LESS_THAN,
                        '<',
                        $start + 1,
                    ),
                };
            case '>':
                return match ($next) {
                    '>' => $this->took(
                        Token::KIND_RIGHT_SHIFT,
                        '>>',
                        $start + 2,
                    ),
                    '=' => $this->took(
                        Token::KIND_GREATER_EQUAL,
                        '>=',
                        $start + 2,
                    ),
                    default => $this->took(
                        Token::KIND_GREATER_THAN,
                        '>',
                        $start + 1,
                    ),
                };
            default:
                return -1;
        }
    }

    private function scanMinus(
        string $sql,
        int $len,
        int $start,
        string $next,
    ): int {
        if ($next !== '>') {
            return $this->took(Token::KIND_MINUS, '-', $start + 1);
        }

        return ($start + 2) < $len && $sql[$start + 2] === '>'
            ? $this->took(Token::KIND_POINTER, '->>', $start + 3)
            : $this->took(Token::KIND_POINTER, '->', $start + 2);
    }

    /** @param Token::KIND_* $kind */
    private function took(int $kind, string $text, int $end): int
    {
        $this->kind = $kind;
        $this->text = $text;

        return $end;
    }

    private function skipLineComment(string $sql, int $len, int $pos): int
    {
        $end = \strpos($sql, "\n", $pos + 2);

        return $end === false ? $len : $end;
    }

    private function skipBlockComment(string $sql, int $len, int $pos): int
    {
        $end = \strpos($sql, '*/', $pos + 2);

        return $end === false ? $len : $end + 2;
    }
}
