# Continuous fuzzing

A run of `rattle fuzz` continues where the runs before it with the same cache directory stopped. Next to the corpus of every target, the corpus of every property of a PHPUnit test suite as well, rattle keeps what it learned about the target in `statistics.json`:

* how many new features the target found recently, relative to how often its inputs were executed, so that the next run chooses the targets that are fuzzed together with the weights that the runs before it arrived at, instead of with the same weight for every target
* the number of its features at the end of the last run
* totals over all runs: runs, executions, time, findings, and when it last found a new feature
* the number of its features over its executions and over time: a point at the start and at the end of every run and whenever it found new features, thinned out to at most 1,000 points

A run starts by replaying the corpora of all targets, which reaches the features that they had again. Only features beyond the number that a target had at the end of the last run count as new, so a target whose code changed, or a property whose test changed, and that reaches more features than before is chosen more often again. The time of a target is its share of the time of a run, in proportion to its executions.

This needs no configuration. To fuzz continuously in CI, run `rattle fuzz --max-time <duration> fuzz/`, or `rattle fuzz --phpunit --max-time <duration>`, regularly, for instance every night, and keep the cache directory from one run to the next, with the cache of your CI system, for instance. At the end of every run, rattle writes the status of all targets that were fuzzed with the cache directory to `status.json` in it. A target that is no longer fuzzed, a property that is no longer in the test suite, for instance, is shown until you remove its directory from the cache directory.

```
rattle status [--cache-directory <dir>] [--json | --html <file>]
```

shows the status without loading the targets or running a test suite: as a table, in JSON with `--json`, which is what `status.json` has, or with `--html <file>` as a dashboard in one HTML file that needs nothing else, with a chart of the features of every target over its executions, which you can keep as an artifact of CI. It shows the fuzz targets and the properties of PHPUnit test suites that were fuzzed with the cache directory alike, a fuzz target by its name and a property by its test ID, which in JSON is the `property` of a target, too. In JSON, times are seconds since the Unix epoch, and the points of a series are the time, the number of executions, and the number of features.
