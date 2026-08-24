<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\Expr;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Ast\Statement;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token\AbstractToken;
use Bleksak\SqliteParser\Lexer\Token\AsToken;
use Bleksak\SqliteParser\Lexer\Token\BackquotedToken;
use Bleksak\SqliteParser\Lexer\Token\BracketToken;
use Bleksak\SqliteParser\Lexer\Token\CommaToken;
use Bleksak\SqliteParser\Lexer\Token\DblquotedToken;
use Bleksak\SqliteParser\Lexer\Token\DotToken;
use Bleksak\SqliteParser\Lexer\Token\FromToken;
use Bleksak\SqliteParser\Lexer\Token\IdToken;
use Bleksak\SqliteParser\Lexer\Token\IntegerToken;
use Bleksak\SqliteParser\Lexer\Token\SelectToken;
use Bleksak\SqliteParser\Lexer\Token\SemicolonToken;
use Bleksak\SqliteParser\Lexer\Token\StarToken;

final class Parser
{
    /** @var list<AbstractToken> */
    private array $tokens = [];

    private int $pos = 0;

    /**
     * Parses a single command. The trailing semicolon is optional and is
     * synthesized at EOF.
     *
     * @throws ParseError
     */
    public function parseStatement(string $sql): Statement
    {
        $this->tokens = \iterator_to_array(new Lexer($sql)->tokens(), false);
        $this->pos = 0;

        $statement = $this->parseSelect();

        if ($this->peek() instanceof SemicolonToken) {
            $this->advance();
        }

        $this->expectEof();

        return $statement;
    }

    /**
     * @throws ParseError
     */
    private function parseSelect(): Select
    {
        $keyword = $this->expect(SelectToken::class);

        $items = $this->parseSelectItems();
        $from = $this->parseFrom();
        $last = $from === null
            ? $items[\count($items) - 1]
            : $from[\count($from) - 1];
        $end = $last->end;

        return new Select(
            ctes: null,
            recursive: false,
            body: new SingleSelect(
                distinct: 'none',
                items: $items,
                from: $from,
                where: null,
                groupBy: [],
                having: null,
                window: [],
                orderBy: [],
                limit: null,
                start: $keyword->start,
                end: $end,
            ),
            start: $keyword->start,
            end: $end,
        );
    }

    /**
     * @return list<SelectItem>
     */
    private function parseSelectItems(): array
    {
        $items = [$this->parseSelectItem()];

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            $items[] = $this->parseSelectItem();
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSelectItem(): SelectItem
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token instanceof StarToken) {
            $this->advance();

            return new SelectItem(
                expr: new Star(start: $start, end: $token->end),
                starTable: null,
                alias: null,
                start: $start,
                end: $token->end,
            );
        }

        if ($this->isName($token)) {
            $name = $this->parseName();

            if (
                $this->peek() instanceof DotToken
                && $this->peekAt(1) instanceof StarToken
            ) {
                $this->advance();
                $star = $this->advance();

                return new SelectItem(
                    expr: null,
                    starTable: $name,
                    alias: null,
                    start: $start,
                    end: $star->end,
                );
            }

            $expr = $this->parseDotPath($name);

            return $this->finishSelectItem($expr, $start);
        }

        $expr = $this->parseIntegerLiteral();

        return $this->finishSelectItem($expr, $start);
    }

    /**
     * @throws ParseError
     */
    private function parseDotPath(Name $first): DotPath
    {
        $parts = [$first];

        while (
            $this->peek() instanceof DotToken
            && $this->isName($this->peekAt(1))
        ) {
            if (\count($parts) >= 3) {
                throw $this->error('too many dots in path');
            }

            $this->advance();
            $parts[] = $this->parseName();
        }

        $last = $parts[\count($parts) - 1];

        return new DotPath(
            parts: $parts,
            start: $first->start,
            end: $last->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function finishSelectItem(Expr $expr, int $start): SelectItem
    {
        $alias = null;

        if ($this->peek() instanceof AsToken) {
            $this->advance();
            $alias = $this->parseName();
        } elseif ($this->isName($this->peek())) {
            $alias = $this->parseName();
        }

        return new SelectItem(
            expr: $expr,
            starTable: null,
            alias: $alias,
            start: $start,
            end: ($alias ?? $expr)->end,
        );
    }

    /**
     * @return list<FromTerm>|null
     *
     * @throws ParseError
     */
    private function parseFrom(): ?array
    {
        if (!$this->peek() instanceof FromToken) {
            return null;
        }

        $this->advance();

        return [$this->parseFromTerm()];
    }

    /**
     * @throws ParseError
     */
    private function parseFromTerm(): FromTerm
    {
        $name = $this->parseName();
        $db = null;

        if (
            $this->peek() instanceof DotToken
            && $this->isName($this->peekAt(1))
        ) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        $source = new FromSource(
            name: $name,
            db: $db,
            funcArgs: [],
            select: null,
            parenTerms: null,
            start: ($db ?? $name)->start,
            end: $name->end,
        );

        $alias = null;

        if ($this->peek() instanceof AsToken) {
            $this->advance();
            $alias = $this->parseName();
        } elseif ($this->isName($this->peek())) {
            $alias = $this->parseName();
        }

        return new FromTerm(
            source: $source,
            alias: $alias,
            indexHint: null,
            join: null,
            start: ($db ?? $name)->start,
            end: ($alias ?? $name)->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseIntegerLiteral(): IntegerLiteral
    {
        $token = $this->expect(IntegerToken::class);

        $value = $token->text;

        if (\preg_match('/^0[xX][0-9A-Fa-f]+$/', $value) === 1) {
            $value = (string) \hexdec($value);
        }

        return new IntegerLiteral(
            value: $value,
            start: $token->start,
            end: $token->end,
        );
    }

    private function peekAt(int $offset): ?AbstractToken
    {
        return $this->tokens[$this->pos + $offset] ?? null;
    }

    private function isName(#[\SensitiveParameter] ?AbstractToken $token): bool
    {
        return (
            $token instanceof IdToken
            || $token instanceof DblquotedToken
            || $token instanceof BackquotedToken
            || $token instanceof BracketToken
        );
    }

    /**
     * @throws ParseError
     */
    private function parseName(): Name
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if (!$this->isName($token)) {
            throw $this->error('expected name', $token);
        }

        $this->advance();

        $quoted =
            $token instanceof DblquotedToken
            || $token instanceof BackquotedToken
            || $token instanceof BracketToken;
        $text = $token->text;

        if ($quoted) {
            $text = \substr($text, 1, -1);
        }

        return new Name(
            text: $text,
            quoted: $quoted,
            start: $token->start,
            end: $token->end,
        );
    }

    private function peek(): ?AbstractToken
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function advance(): AbstractToken
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $this->pos++;

        return $token;
    }

    /**
     * @template T of AbstractToken
     *
     * @param class-string<T> $class
     *
     * @throws ParseError
     */
    private function expect(string $class): AbstractToken
    {
        $token = $this->advance();

        if (!$token instanceof $class) {
            throw $this->error(
                \sprintf(
                    'expected %s, got %s',
                    $this->keyword($class),
                    \strtolower(new \ReflectionClass($token)->getShortName()),
                ),
                $token,
            );
        }

        return $token;
    }

    /**
     * @throws ParseError
     */
    private function expectEof(): void
    {
        $token = $this->peek();

        if ($token !== null) {
            throw $this->error('unexpected trailing input', $token);
        }
    }

    /**
     * @param class-string<AbstractToken> $class
     */
    private function keyword(string $class): string
    {
        return \strtolower(new \ReflectionClass($class)->getShortName());
    }

    /**
     * @throws ParseError
     */
    private function error(
        string $what,
        #[\SensitiveParameter]
        ?AbstractToken $token = null,
    ): ParseError {
        $offset = $token?->start;

        if ($offset === null) {
            $last = $this->tokens[\count($this->tokens) - 1] ?? null;
            $offset = $last->end ?? 0;
        }

        return new ParseError($what, $offset, $token?->text);
    }
}
