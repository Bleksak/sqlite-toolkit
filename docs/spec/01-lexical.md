# Lexical Grammar

Everything the tokenizer must recognize, faithful to SQLite 3.54.0
`src/tokenize.c`. Input is a UTF-8 byte string; offsets in this document and
in the parser are byte offsets.

## Character classes

| Class | Characters |
|---|---|
| whitespace | `SPACE`, `TAB`, `LF`, `VT` (0x0B), `FF`, `CR` |
| BOM | `EF BB BF` (UTF-8 BOM) — treated as whitespace |
| digit | `0`–`9` |
| xdigit | `0`–`9`, `a`–`f`, `A`–`F` |
| ident-alnum | letters `a`–`z`, `A`–`Z`, digit, `_`, and **any byte ≥ 0x80** (all non-ASCII bytes are identifier characters) |
| separator | `_` — allowed *inside* numeric literals (digit separator) |
| illegal | `0x00` (NUL) and any byte that matches no rule below |

Identifier characters: an identifier starts with a letter or `_` or a byte
≥ 0x80, and continues with any ident-alnum. (A digit may not start a bare
identifier.)

## Whitespace and comments

* Whitespace runs are skipped; they separate tokens but never appear in the
  token stream.
* `--` line comment: `--` through the next `LF` (or end of input), not
  including the `LF`.
* `/*` block comment: through the matching `*/`, **not nested**; an
  unterminated block comment runs to end of input (legal; the comment is just
  truncated).
* A `/*` not followed by `*` (i.e. `/` followed by something else) is the
  `SLASH` operator, never a comment.
* A lone `!` not followed by `=` is an **illegal** token.

## Keywords

Keywords are case-insensitive ASCII words. The tokenizer emits a distinct
token type per keyword, **except** that several surface keywords share one
token type (they are indistinguishable to the grammar):

| Token type | Keywords |
|---|---|
| `JOIN_KW` | `CROSS`, `FULL`, `INNER`, `LEFT`, `NATURAL`, `RIGHT`, `OUTER` |
| `LIKE_KW` | `LIKE`, `GLOB`, `REGEXP` |
| `CTIME_KW` | `CURRENT_DATE`, `CURRENT_TIME`, `CURRENT_TIMESTAMP` |
| `TEMP` | `TEMP`, `TEMPORARY` |

All other keywords map 1:1 to their token type. Full keyword table
(148 words):

```text
ABORT  ACTION  ADD  AFTER  ALL  ALTER  ALWAYS  ANALYZE  AND  AS  ASC
ATTACH  AUTOINCREMENT  BEFORE  BEGIN  BETWEEN  BY  CASCADE  CASE  CAST
CHECK  COLLATE  COLUMN  COMMIT  CONFLICT  CONSTRAINT  CREATE  CROSS  CURRENT
CURRENT_DATE  CURRENT_TIME  CURRENT_TIMESTAMP  DATABASE  DEFAULT  DEFERRED
DEFERRABLE  DELETE  DESC  DETACH  DISTINCT  DO  DROP  EACH  ELSE  END
ESCAPE  EXCEPT  EXCLUDE  EXCLUSIVE  EXISTS  EXPLAIN  FAIL  FILTER  FIRST
FOLLOWING  FOR  FOREIGN  FROM  FULL  GENERATED  GLOB  GROUP  GROUPS  HAVING
IF  IGNORE  IMMEDIATE  IN  INDEX  INDEXED  INITIALLY  INNER  INSERT
INSTEAD  INTERSECT  INTO  IS  ISNULL  JOIN  KEY  LAST  LEFT  LIKE  LIMIT
MATCH  MATERIALIZED  NATURAL  NO  NOT  NOTHING  NOTNULL  NULL  NULLS  OF
OFFSET  ON  OR  ORDER  OTHERS  OUTER  OVER  PARTITION  PLAN  PRAGMA
PRECEDING  PRIMARY  QUERY  RAISE  RANGE  RECURSIVE  REFERENCES  REGEXP
REINDEX  RELEASE  RENAME  REPLACE  RESTRICT  RETURNING  RIGHT  ROLLBACK
ROW  ROWS  SAVEPOINT  SELECT  SET  TABLE  TEMP  TEMPORARY  THEN  TIES  TO
TRANSACTION  TRIGGER  UNBOUNDED  UNION  UNIQUE  UPDATE  USING  VACUUM
VALUES  VIEW  VIRTUAL  WHEN  WHERE  WINDOW  WITH  WITHIN  WITHOUT
```

### Keyword fallback (`%fallback ID`)

Of the 148 words, **78 are fallback keywords** — the reference grammar
declares `%fallback ID` for their token types:

```text
ABORT  ACTION  AFTER  ALWAYS  ANALYZE  ASC  ATTACH  BEFORE  BEGIN  BY
CASCADE  CAST  COLUMN  CONFLICT  CURRENT  CURRENT_DATE  CURRENT_TIME
CURRENT_TIMESTAMP  DATABASE  DEFERRED  DESC  DETACH  DO  EACH  END
EXCLUDE  EXCLUSIVE  EXPLAIN  FAIL  FIRST  FOLLOWING  FOR  GENERATED
GLOB  GROUPS  IF  IGNORE  IMMEDIATE  INITIALLY  INSTEAD  KEY  LAST  LIKE
MATCH  MATERIALIZED  NO  NULLS  OF  OFFSET  OTHERS  PARTITION  PLAN
PRAGMA  PRECEDING  QUERY  RAISE  RANGE  RECURSIVE  REGEXP  REINDEX
RELEASE  RENAME  REPLACE  RESTRICT  ROLLBACK  ROW  ROWS  SAVEPOINT  TEMP
TEMPORARY  TIES  TRIGGER  UNBOUNDED  VACUUM  VIEW  VIRTUAL  WITH
WITHOUT
```

The other **70 words are true keywords** (never demoted by the lexer to
a plain ID token): the 60 below, the seven join words, and the three
context-sensitive words `WINDOW` / `OVER` / `FILTER` (see their table
below). Of the 70, **58 are never legal names** (the 60 listed here
minus `INDEXED`, which the `idj` token class accepts as a name, and
`WITHIN`, which the engine accepts as a name — see Identifiers below):

```text
ADD  ALL  ALTER  AND  AS  AUTOINCREMENT  BETWEEN  CASE  CHECK  COLLATE
COMMIT  CONSTRAINT  CREATE  DEFAULT  DEFERRABLE  DELETE  DISTINCT  DROP
ELSE  ESCAPE  EXCEPT  EXISTS  FOREIGN  FROM  GROUP  HAVING  IN  INDEX
INDEXED  INSERT  INTERSECT  INTO  IS  ISNULL  JOIN  LIMIT  NOT  NOTHING
NOTNULL  NULL  ON  OR  ORDER  PRIMARY  REFERENCES  RETURNING  SELECT  SET
TABLE  THEN  TO  TRANSACTION  UNION  UNIQUE  UPDATE  USING  VALUES  WHEN
WHERE  WITHIN
```

* The seven join words `CROSS FULL INNER LEFT NATURAL RIGHT OUTER` are
  true keywords, but the `idj` token class (`ID | INDEXED | JOIN_KW`)
  accepts them, so they **are** legal names: `CREATE TABLE left (a INT)`
  parses (verified).
* The context-sensitive words `WINDOW` / `OVER` / `FILTER` are plain
  identifiers outside their window contexts (the lexer demotes them —
  see the table above); inside those contexts they are keywords with no
  fallback.

**Fallback is word-dependent: a fixed set of keywords may be names.**
Verified against the 3.54 engine with `SELECT w(1) FROM t`,
`SELECT 1 AS w`, and `CREATE TABLE t9 (w INT)` for every keyword:

* In a *name position* (alias / table / column name / pragma name)
every keyword is a legal name **except the 58 never-name keywords
above**: `SELECT 1 AS cast`, `SELECT 1 AS current_date`,
`CREATE TABLE t9 (replace INT)`, `PRAGMA replace = 1` all parse.
The keyword forms of `WINDOW` / `OVER` / `FILTER` are never names
(their demoted identifier forms are).
* In a *bare-column / call-name position* the same set minus the
expression starters `CAST`, `CURRENT_*`, `RAISE`: `SELECT cast FROM t`
is a syntax error (CAST starts the CAST form), `SELECT current_date
FROM t` is the current-date *value*, and `replace('a', 'b', 'c')` is a
function call. `SELECT like FROM t`, `SELECT match FROM t`,
`SELECT current FROM t` parse as **column references**, because those
words cannot start an expression.
* A never-name keyword that is not an operator there is a syntax
error: `SELECT set FROM t`, `SELECT escape FROM t`,
`SELECT 1 AS distinct` fail.
* `TRUE` / `FALSE` are not among the 148 keywords, but the lexer
emits dedicated `True` / `False` token kinds for them (case-
sensitively matched as words, like every keyword). In expression
position they are boolean literals (1 / 0) that beat any column of
the same name; in alias / column-name / table-name positions they
remain legal names.

Implementation consequence (see [08-parser-design.md](08-parser-design.md)):
`Parser::isName()` accepts any identifier (quoted or not), a string
literal, or any keyword token not in the 58 never-name ones; the
`WINDOW` / `OVER` / `FILTER` keyword forms are excluded. For
expression positions `Parser::isExprName()` additionally excludes
`RAISE` (`CAST` / `CURRENT_*` are unreachable — parsed first as their
expression forms).

### Context-sensitive keywords

Three words are only keywords in a specific context; otherwise they are plain
identifiers. The lexer decides using the previous token and one token of
lookahead (exactly as `tokenize.c` does):

| Word | Keyword only when | Otherwise |
|---|---|---|
| `WINDOW` | next token is an identifier (incl. fallback keyword) **and** the one after that is `AS` | `ID` |
| `OVER` | previous token is `)` and next token is `(` or an identifier (incl. fallback keyword) | `ID` |
| `FILTER` | previous token is `)` and next token is `(` | `ID` |

So `SELECT over FROM t` is valid (`over` is a column name), and
`SELECT count(*) OVER (PARTITION BY x)` parses the window clause.

## Identifiers (names)

Five ways to write a name. All five are interchangeable wherever the grammar
accepts a name:

```ebnf
bare-name    ::= ident-alnum {ident-alnum}          ; no leading digit
dquoted      ::= DQUOTE {any-char | DQUOTE DQUOTE} DQUOTE
bquoted      ::= BACKTICK {any-char | BACKTICK BACKTICK} BACKTICK
bracketed    ::= LBRACKET {any-char except RBRACKET} RBRACKET
string-name  ::= string-literal                      ; '...' as in literals
```

* The doubled delimiter (`""`, ``` `` ```) escapes a single copy of that
  character. The bracketed form has **no escape mechanism** — `]` always
  terminates, so a name in `[...]` cannot contain `]`.
* Unterminated `"`, `` ` ``, or `[` tokens are **illegal** (lexer error).
* Quoted names are compared and stored case-sensitively, preserving the
  quoted text; bare and keyword-derived names are stored as written
  (SQLite preserves original case for quoted identifiers).

Grammar-level name rules (used throughout the syntax rules):

```ebnf
nm  ::= idj | string-literal
ids ::= ID | string-literal          ; token class ID|STRING
idj ::= ID | INDEXED | JOIN_KW       ; token class ID|INDEXED|JOIN_KW
```

(`ID` here means an identifier token *or* a fallback keyword demoted to
one — see Keyword fallback above. `INDEXED` is a true keyword that is
nevertheless a legal name: `CREATE TABLE indexed (a INT)` parses,
verified.)

## String literals

```ebnf
string-literal ::= SINGLE-QUOTE {any-char | SINGLE-QUOTE SINGLE-QUOTE} SINGLE-QUOTE
```

* `''` inside a string is an escaped single quote. **Backslash is an ordinary
  character** — `'a\nb'` is five characters.
* Unterminated string → illegal token.
* A string literal may serve as a name (see above) or as a value.

## Blob literals

```ebnf
blob-literal ::= X SINGLE-QUOTE {xdigit} SINGLE-QUOTE
```

* `x` or `X` followed by a quoted **even-length** hex string.
* If the hex string has odd length or is missing the closing quote →
  **illegal** token (the lexer consumes to the closing quote and flags it).
* No digit separators inside blob literals.
* Decoding is not the parser's job; the AST keeps the raw hex text and the
  token is a BLOB.

## Numeric literals

```ebnf
number         ::= digit-part [ "." [digit-part] ] [exponent]
                 | "." digit-part [exponent]
; INTEGER if there is neither a dot nor an exponent, REAL otherwise
digit-part     ::= digit {digit | separator digit}
xdigit-part    ::= xdigit {xdigit | separator xdigit}
hex-integer    ::= 0 [xX] xdigit-part        ; always INTEGER
exponent       ::= [eE] [plus-or-minus] digit {digit | separator digit}
plus-or-minus  ::= plus | minus
```

Details, matching the tokenizer exactly:

* **Leading dot**: `.5` is a real (dot followed by a digit starts a real).
  A dot not followed by a digit is the `DOT` token.
* **Trailing dot**: `1.` is a real (value 1.0). `1.2.3` is two *number*
  tokens (`1.2` and `.3` — the second dot is followed by a digit, so it
  starts another real, not a DOT token) → syntax error (verified). A dot
  not followed by a digit (e.g. `a.b`, `1.x`) is the `DOT` token.
* **Exponent needs a digit**: the exponent is recognized only when `e`/`E`
  is followed by a digit or sign+digit. `1e5` **is** a real (100000.0)
  even without a dot; `1.e5` is a real (100000.0). A bare trailing `e`
  or sign (`1.5e`, `1e-`) makes the whole token **illegal** (verified:
  `SELECT 1.5e` → "unrecognized token: 1.5e").
* **Digit separators**: `_` may appear **between two digits** of the
  mantissa (between two hex digits in hex numbers) — *not* after `.`, not
  at the start/end, not in the exponent, not doubled. Any numeric token
  containing `_` is emitted by the lexer as a `QNUMBER` token; the parser
  then validates that every `_` has digits on both sides and strips the
  separators. `1_0` → 10, `0x1_F` → 31, `1._` / `1_` / `1__0` / `1.5_e`
  / `1_0e_5` are all **rejected with "unrecognized token: …"** at parse
  time (verified).
* **Hex**: `0x` followed by at least one xdigit. A separator is legal
  only *between* xdigits. `0x` alone and `0x1_` (trailing separator) are
  **illegal** tokens (verified).
* **Number followed by identifier characters** (e.g. `1x`, `123abc`) →
  the whole token is **illegal**. This is what makes `SELECT 1x` an error
  instead of `1` times `x`.
* A number can be the complete token in a column-def type position only via
  `typetoken` rules, which use `nm`/`ids` — numbers never appear as type
  names.

| Example | Token | Value |
|---|---|---|
| `42` | INTEGER | 42 |
| `-42` | MINUS INTEGER | −42 (two tokens) |
| `0x1F_2E` | QNUMBER | 7982 |
| `1_000` | QNUMBER | 1000 |
| `3.14` | FLOAT | 3.14 |
| `.5` | FLOAT | 0.5 |
| `1.` | FLOAT | 1.0 |
| `1e5` | FLOAT | 100000.0 |
| `1.e5` | FLOAT | 100000.0 |
| `2.5e-3` | FLOAT | 0.0025 |
| `1_0e_5` | QNUMBER | rejected: separator in exponent |
| `1.2.3` | FLOAT FLOAT | 1.2, .3 — syntax error |
| `0x` | ILLEGAL | whole token |
| `0x1_` | ILLEGAL | trailing separator |
| `1x` | ILLEGAL | number + ident chars |
| `1e` | ILLEGAL | dangling exponent |
| `1.5e` | ILLEGAL | dangling exponent |

The parser, when reducing a numeric token, strips separators, decides
INTEGER vs REAL, and for out-of-range integers keeps the decimal text as a
REAL (or 64-bit integer when it fits) — the AST records the literal text and
a classified kind.

## Variables (bound parameters)

```ebnf
variable ::= QUESTION [digit {digit}]                 ; ? and ?NNN
           | ALPHA-VAR
ALPHA-VAR  ::= VAR-PREFIX ident-alnum {ident-alnum} [COLLATE-MARK] [PAREN-ARG]
VAR-PREFIX ::= COLON | AT | DOLLAR | NUMBER-SIGN      ; : @ $ #
COLLATE-MARK ::= COLON COLON                          ; part of the name
`PAREN-ARG  ::= LP arg-text RP                          ; TCL form, any prefix
```

* `?` is an anonymous variable; an optional **contiguous** digit sequence
  makes it indexed (`?1` … `?999`) — whitespace breaks the sequence, so
  `? 1` is `?` followed by `1` (syntax error). `?` alone → index 1.
* `:name`, `@name`, `$name`, `#name` are named variables. The name is a run
  of identifier characters after the prefix. The whole token (prefix
  included) is the variable's spelling; the binding name excludes the prefix.
* A `::` inside an alpha-variable name is **part of the name**: `@a::b`
  lexes as the single variable token `@a::b` (one binding). Verified.
* TCL variable form: after the variable name, `(` … non-space … `)` may
  follow and is part of the token — for **any** prefix (`:x(1)`, `@x(1)`,
  `$x(1,2)` all lex as one variable, verified). A `$` (or other prefix)
  with no identifier character before `(` (e.g. `$(1)`) is **illegal**.
* `#name`: normally a variable. (Inside nested/trigger parsing SQLite uses
  `#N` for VM registers; the public parser treats `#N` as a variable too —
  we treat `#var` uniformly as a variable.)
* A variable token with no name characters after the prefix (bare `@`, `:`,
  `$`) is **illegal**.
* Variables are the only mechanism for external binding; the parser keeps
  them as `Parameter` AST nodes with their spelling, and assigns 1-based
  positional indices in order of first appearance.

## Operators and punctuation

| Token | Spelling | Notes |
|---|---|---|
| LP / RP | `(` `)` | |
| COMMA | `,` | |
| DOT | `.` | member access; also in `db.table` |
| SEMI | `;` | statement separator |
| STAR | `*` | wildcard or multiply |
| PLUS / MINUS | `+` `-` | also unary |
| SLASH | `/` | |
| REM | `%` | modulo |
| EQ | `=` or `==` | `==` is a synonym of `=` (two-char token) |
| NE | `!=` or `<>` | both spellings accepted |
| LT / LE / GT / GE | `<` `<=` `>` `>=` | |
| CONCAT | `\|\|` | string concatenation |
| BITOR | `\|` | |
| BITAND | `&` | |
| LSHIFT / RSHIFT | `<<` `>>` | |
| BITNOT | `~` | unary only |
| PTR | `->` and `->>` | arrow operators, see expressions |
| DOLLAR… | see variables | |

Longest match wins: `<=` before `<`, `!=` before `!`, `->>` before `->`,
`||` before `|`, `<<`/`>>` before `<`/`>`.

`!` not followed by `=` → illegal token. NUL (0x00) and any other
unrecognized ASCII byte → illegal token. All bytes ≥ 0x80 are identifier
characters, so UTF-8 multi-byte sequences are identifier runs.

## Token stream

The lexer yields tokens in order; whitespace/comments/BOM are skipped. Each
token carries: `kind`, `text` (bytes as written), `start` (byte offset),
`end` (offset after the last byte). The parser appends a synthetic `SEMI` at
end-of-input before terminating the last command (see
[06-utility.md](06-utility.md)), mirroring the reference driver.
