# Limitations

* When rattle is installed with Composer, `nikic/php-parser` must be compatible with the version that your project uses. The PHAR does not have this constraint.
* Not every construct is instrumented, see [How coverage is measured](coverage.md).
* A detector only detects an input that reaches its sentinel. A path that leaves the directory that your code meant to use, but not the project, such as `templates/../.env`, is not detected, and neither is a command that your code runs with an environment of its own whose `PATH` does not have the directory of `rattle-sentinel`.
* Coverage is collected by instrumented PHP code, which is slower than collecting it in the engine.
* To instrument files while they are included, rattle replaces PHP's stream wrapper for `file://` in its worker processes. Other operations of the code under test on files are passed on to PHP's own wrapper, which makes them slower. As with every stream wrapper that is written in PHP, PHP buffers what is read through it: a file that is changed through one handle may still be read as it was through another handle until that handle seeks.
