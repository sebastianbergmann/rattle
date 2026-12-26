# Fuzz targets

A fuzz target is a PHP file that returns a target: a name and a closure that is run with one input after another. Any throwable that the closure throws is a finding, unless it is an instance of one of the classes that you declare as expected with `expect()`. Any warning, notice, deprecation, or user error that is triggered is a finding as well, unless it is suppressed with `@`.

The name of a target must match `[a-z0-9-]+`. It names the directories of the target's corpus and findings.

## Bytes targets

A bytes target takes one binary string of at most a given length. This is what you need to fuzz a parser:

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

Raw files can be imported as the first inputs of a bytes target with `--seeds`, and a dictionary of tokens that are added to the strings can be used with `--dictionary` (see [The dictionary](dictionary.md)).

## Structured targets

A structured target draws primitive values from an `Input` object:

### `fuzz/csv-round-trip.php`
```php
<?php declare(strict_types=1);
use SebastianBergmann\Rattle\Input;
use SebastianBergmann\Rattle\Target;

return Target::structured(
    'csv-round-trip',
    static function (Input $input): void {
        $separator = $input->pick([',', ';', "\t"]);
        $data      = $input->bytes(1024);

        // throwing any throwable that is not expected is a finding
    },
);
```

`Input` has these methods:

| Method | Draws |
|---|---|
| `bytes(int $maxLength): string` | a binary string of at most `$maxLength` bytes, the empty string is the simplest one |
| `int(int $min, int $max): int` | an integer in the range, the value closest to 0 is the simplest one |
| `bool(): bool` | a boolean, `false` is the simplest one |
| `pick(array $elements): mixed` | one of the elements, the first one is the simplest one |
| `reject(): never` | rejects the input, which is not a finding |

The values are drawn from choices in the same way as PHPUnit's generators draw them. Rich, typed values are what PHPUnit's property-based testing is for.

The target file is loaded after the bootstrap file, by default `vendor/autoload.php`, so it can use the classes of your project.

## Fuzzing many targets

A project often has a fuzz target for each of its parsers, decoders, and validators. `rattle fuzz` fuzzes several targets together when you give it several target files, a directory of target files, or both:

```
rattle fuzz fuzz/csv-parser.php fuzz/image-decoder.php
rattle fuzz fuzz/
```

A directory stands for the PHP files directly in it, in the order of their names, except the bootstrap file. Every one of them must return a target, and no two of them a target with the same name. With one target file, a target is fuzzed on its own, as described above.

The targets are fuzzed together as the properties of a PHPUnit test suite are, see [Properties of a PHPUnit test suite](phpunit-properties.md): the worker processes load the bootstrap file and every target file once and execute the inputs of all targets, and the time goes to the targets that are still finding new features. The status line shows how many targets are still fuzzed, and a table shows how fuzzing went for every target when fuzzing ends. `--max-time` is the time for all targets together, `--max-executions` applies to every target, and so does `--stop-on-finding`: a target that found a defect is no longer fuzzed, while the others go on. `--corpus`, `--seeds`, and `--log-inputs` belong to one target, so they can only be used when one target is fuzzed. The source directories, `--dictionary`, `--php`, `--sarif`, and `--opcache` apply to all targets, and a finding in SARIF names its target.

Every target has a corpus, findings, and a dictionary of its own. The tokens that rattle finds in the comparisons of the code that it instruments while an input of a target is executed are added to the dictionary of that target, and the ones in the code that it instruments while a worker process starts are added to the dictionaries of all targets.

The `README.txt` of a finding shows how to reproduce it with its own target file, which `rattle run` loads on its own, as rattle does when it minimizes the finding. Because the worker processes load every target file, a target file should do nothing but return its target: what a target file changes when it is loaded, an error handler or a setting, for instance, changes how the inputs of the other targets are executed as well.
