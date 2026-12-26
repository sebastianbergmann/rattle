[![CI Status](https://github.com/sebastianbergmann/rattle/workflows/CI/badge.svg)](https://github.com/sebastianbergmann/rattle/actions)
[![codecov](https://codecov.io/gh/sebastianbergmann/rattle/branch/main/graph/badge.svg)](https://codecov.io/gh/sebastianbergmann/rattle)

# rattle

Coverage-guided fuzzer for PHP code that is built on choice sequences.

**Why "rattle"?** When you want to know whether something is put together properly, you pick it up and shake it, and listen for what rattles. rattle does the same to PHP code: it shakes inputs at it, guided by coverage, until something comes loose, such as an uncaught exception, a warning, a timeout, or a fatal error. Then it minimizes the input to the smallest one that still makes the same thing rattle.

rattle runs your code with one input after another for minutes or days. It instruments your code to learn which inputs reach code that no input reached before, keeps these inputs in a corpus, and mutates them to reach further. When an input makes your code fail, rattle checks that it fails in the same way again, minimizes it, and stores it as a finding that you can run again, and that your CI can replay to check that the defect stays fixed.

The inputs of rattle are choice sequences of [`sebastian/choice-sequence`](https://github.com/sebastianbergmann/choice-sequence), the same as for PHPUnit's property-based testing. Inputs are represented, compared, and stored in the same way by both tools, and the shrinker that minimizes a finding of rattle is the one that shrinks a counterexample of PHPUnit.

## Installation

You can add rattle as a development-time dependency to your project using [Composer](https://getcomposer.org/):

```
composer require --dev sebastian/rattle
```

rattle uses [`nikic/php-parser`](https://github.com/nikic/PHP-Parser) to instrument your code. When you install rattle with Composer, the version of `nikic/php-parser` that your project uses must be compatible with the one that rattle requires.

The PHAR of rattle does not have this constraint: the dependencies that it bundles are prefixed with [PHP-Scoper](https://github.com/humbug/php-scoper), so they cannot conflict with the dependencies of your project. Only rattle's own namespace, `SebastianBergmann\Rattle`, is not prefixed, so your fuzz targets work with the PHAR as they do with Composer. The PHAR is not published yet. You can build it from a clone of this repository with `ant phar-snapshot`, which writes it to `build/artifacts/rattle-snapshot.phar`, together with a Software Bill of Materials (SBOM) for its download in CycloneDX format, `build/artifacts/rattle-snapshot.phar.cdx.xml`.

The PHAR prints the packages that it bundles with `--manifest`, a Software Bill of Materials (SBOM) in CycloneDX format with `--sbom`, and the `composer.lock` file that it was built with with `--composer-lock`.

## Getting started

A fuzz target is a PHP file that returns a target: a name and a closure that is run with one input after another. This one fuzzes a parser that rejects invalid input with a `ParseException`:

### `fuzz/csv-parser.php`
```php
<?php declare(strict_types=1);
use SebastianBergmann\Rattle\Target;

return Target::bytes(
    'csv-parser',
    static function (string $bytes): void {
        (new Parser)->parse($bytes);
    },
    4096,
)->expect(ParseException::class);
```

Fuzz the target until you press Ctrl+C, or for as long as `--max-time` allows:

```
rattle fuzz --max-time 10m fuzz/csv-parser.php
```

Findings are stored in `fuzz/findings/`. Commit this directory to your repository, and replay the findings in CI to check that the defects stay fixed:

```
rattle regress fuzz/csv-parser.php
```

rattle also fuzzes the properties (`#[Property]`) of a PHPUnit test suite:

```
rattle fuzz --phpunit
```

## Documentation

### Using rattle

* [Fuzz targets](docs/fuzz-targets.md): how to write a fuzz target, and how to fuzz many of them together
* [Properties of a PHPUnit test suite](docs/phpunit-properties.md): how to fuzz the properties that you already have
* [Commands](docs/commands.md): what `rattle fuzz`, `run`, `minimize`, `regress`, and `status` do, and which code is instrumented
* [Findings](docs/findings.md): what counts as a finding, how findings become regression tests, and how to report them in SARIF
* [Continuous fuzzing](docs/continuous-fuzzing.md): how to fuzz regularly in CI, and how to look at the status of all targets
* [Differences between versions of PHP](docs/php-versions.md): how to find inputs for which your code behaves differently on another version of PHP

### How rattle works

* [Background](docs/background.md): fuzz testing, and how it relates to property-based testing and mutation testing
* [How coverage is measured](docs/coverage.md): which code is instrumented, and which inputs enter the corpus
* [The dictionary](docs/dictionary.md): how rattle gets past comparisons with magic headers and keywords
* [Detecting vulnerabilities](docs/vulnerabilities.md): path traversal, code injection, unsafe deserialization, and command injection

### Reference

* [Directory layout](docs/directory-layout.md): what rattle stores in the cache directory and in the findings directory
* [Logging the coverage of a run](docs/coverage-log.md): the format of the file that `--log-coverage` writes
* [Backward compatibility](docs/backward-compatibility.md): what does not change within a major version
* [Limitations](docs/limitations.md): what rattle does not do, or does not do well

### Examples

* [Bugs that rattle found](docs/bugs-found.md): defects in `symfony/yaml`, HTML Purifier, and PHP-Parser, with the fuzz targets that found them
