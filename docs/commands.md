# Commands

```
rattle fuzz     [options] <target.php|directory>...
rattle run      [options] <target.php> <input>
rattle minimize [options] <target.php> <input>
rattle regress  [options] <target.php|directory>...
rattle status   [options]
```

With `--phpunit`, these commands work on the properties of a PHPUnit test suite instead of a fuzz target, see [Properties of a PHPUnit test suite](phpunit-properties.md).

`rattle fuzz` fuzzes the target, or several targets together, see [Fuzzing many targets](fuzz-targets.md#fuzzing-many-targets), until a limit is reached (`--max-time`, `--max-executions`, `--stop-on-finding`) or until you press Ctrl+C. The seed of the run is always printed: with `--jobs 1` and `--seed <n>`, a run executes the same inputs in the same order every time. By default, rattle starts as many worker processes as your machine has cores.

`rattle run` runs one input once and shows its outcome, how it failed, the stack trace, and the values it drew. The input is a choice-sequence file, or a raw file with `--raw` for a bytes target.

`rattle minimize` minimizes an input that makes the target fail and writes the minimal input to `<input>.minimized`. It makes at most 500 attempts, or as many as `--max-minimize-attempts <n>` allows, which limits the attempts for every finding of `rattle fuzz` as well. For an input that exceeds the time limit, every attempt takes the full time limit, so it makes at most 50 attempts then.

`rattle regress` replays every input in the corpus and findings directories of the target, or of every target, once. Its exit code is 1 when any of them fails.

`rattle status` shows what the runs found out about the targets that were fuzzed with the cache directory, see [Continuous fuzzing](continuous-fuzzing.md).

With `--php <binary>`, `rattle fuzz`, `rattle run`, and `rattle regress` compare the outcomes of inputs on other versions of PHP, see [Differences between versions of PHP](php-versions.md).

With `--opcache`, the worker processes run with OPcache and its JIT, which makes the code under test faster, instrumented as it is. The JIT compiles the functions of a file when the file is loaded, so that an input uses the same memory whether or not code is compiled while it is executed, and an input that exhausts the memory does so again. Because this makes a worker process take longer to start, a worker process is replaced after 100,000 executions instead of 10,000 with `--opcache`, unless `--worker-executions` says otherwise. Without `--opcache`, they run with the settings of OPcache from `php.ini`. Either way, the file cache of OPcache is turned off in the worker processes, because OPcache keeps instrumented code under the path of the file that it was instrumented from.

Only the code in your source directories is instrumented: the directories given with `--source`, otherwise the `<directory>` and `<file>` entries in `<source><include>` of the PHPUnit configuration file, otherwise `src/`. The configuration file is the one given with `--configuration`, otherwise `phpunit.xml`, `phpunit.dist.xml`, or `phpunit.xml.dist` in the working directory, as for PHPUnit. Code in a `vendor/` directory below a source directory is not instrumented. A source directory can be in a `vendor/` directory itself, though: with `--source vendor/<vendor>/<package>/src`, rattle instruments a library that is installed with Composer. When no file below the source directories was instrumented after the first 1,000 executions, rattle warns that no coverage guides fuzzing.

Run `rattle --help` for all options. The exit code is 0 when there is no new finding, 1 when there is at least one new finding, and 2 when the usage or the configuration is invalid.
