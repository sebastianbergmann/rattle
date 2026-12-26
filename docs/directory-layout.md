# Directory layout

```
.rattle.cache/                    --cache-directory
├── <target>/
│   ├── corpus/<sha256>           the corpus: inputs that reached code that no input before them reached
│   ├── dictionary.txt            the tokens that were found in comparisons, in the format of --dictionary
│   └── statistics.json           what the runs learned about the target
└── status.json                   the status of the targets that were fuzzed with the cache directory

fuzz/findings/                    --findings-directory
└── <target>/<id>/
    ├── input                     the minimal input
    ├── original                  the input as it was found
    ├── input.bin                 the minimal input as raw bytes (bytes targets only)
    ├── finding.json              how the input failed, the values it drew, how it was minimized, the seed, and versions
    └── README.txt                the command that reproduces the finding
```

Inputs are stored in the format of `sebastian/choice-sequence`: the line `choice-sequence v1` followed by one choice per line. The name of a corpus file is the SHA-256 of its content, and the name of a finding's directory is the SHA-256 of its failure signature.

In `finding.json`, `flaky` tells that the input did not fail in the same way again when it was replayed, so that it was not minimized, and `minimized` that the minimal input failed in the same way when it was replayed once more. Otherwise, `input` is the input as it was found. `minimization` has how the input was minimized: the number of `attempts`, the number of `steps`, which are the attempts that made the input simpler, whether the maximum number of attempts was reached (`budgetExhausted`), and whether minimizing was `interrupted`, by Ctrl+C for instance. It is `null` for an input that is flaky.

When rattle starts, it replays the corpus to continue where it left off, and treats the findings that are stored as known. It replays the stored inputs smallest first and removes the ones that produce no feature that a smaller input does not produce, so that the corpus keeps only the inputs that its features need. An input that is a finding now is kept, and the inputs of a directory that you pass with `--corpus` are never removed.
