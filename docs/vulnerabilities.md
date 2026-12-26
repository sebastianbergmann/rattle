# Detecting vulnerabilities

An input does not have to make your code fail to be a finding. rattle also detects inputs that control a dangerous sink. A detection does not mean that your code merely reached the sink: it means that the input made your code use a sentinel there, which only the input can have brought. The input is the proof of the vulnerability.

| Finding | The input made your code … |
|---|---|
| `PathTraversal` | operate on a file whose path leads to `/rattle-sentinel`, such as `templates/../../../../../../rattle-sentinel`: open, read, write, check, delete, or rename it, or create, open, or remove a directory |
| `CodeInjection` | include a file whose path leads to `/rattle-sentinel`, or create an object of the class `SebastianBergmann\Rattle\Sentinel` in code that it evaluates with `eval()` |
| `UnsafeDeserialization` | create an object of the class `SebastianBergmann\Rattle\Sentinel` with `unserialize()` |
| `CommandInjection` | run the command `rattle-sentinel`, for instance because a shell interpreted a command line such as `convert $(rattle-sentinel) thumbnail.png` |

The classes of the findings are in the namespace `SebastianBergmann\Rattle`. The detectors need no configuration and are always on:

* They work at runtime, in your code as well as in the code that it uses from `vendor/`. The stream wrapper for `file://` of the worker processes sees every operation on files. The command `rattle-sentinel` is in a directory that is appended to the `PATH` of every worker process, and signals the worker when it runs. The class `SebastianBergmann\Rattle\Sentinel` reports when an object of it is created or unserialized.
* Nothing is done to the sentinels: an operation on `/rattle-sentinel` is stopped before it is performed, and `rattle-sentinel` does nothing but signal the worker.
* The sentinels are added to the strings of inputs like the tokens of the dictionary, as one in 64 tokens, however many tokens the dictionary has, so that they take little from fuzzing code that does not reach a sink.
* A detection throws an error into your code at the sink, and is a finding even when your code catches it.
* A detection is reported at the innermost frame in your source directories: the line of your code that passed the data of the input on to the sink, whether the sink is called there or in the code that it uses. When no frame is in your source directories, it is reported at the innermost frame that is not rattle's own code.

The detectors run in rattle's worker processes, so `rattle run` and `rattle regress` reproduce their findings. Without rattle, your code does not necessarily fail on the input of such a finding.
