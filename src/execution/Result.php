<?php declare(strict_types=1);
/*
 * This file is part of sebastian/rattle.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace SebastianBergmann\Rattle;

use function array_map;
use function assert;
use function base64_decode;
use function base64_encode;
use function is_array;
use function is_int;
use function is_string;
use SebastianBergmann\ChoiceSequence\ChoiceSequence;
use SebastianBergmann\ChoiceSequence\Span;
use SebastianBergmann\ChoiceSequence\SpanKind;
use SebastianBergmann\Rattle\Instrumentation\BlockMap;

/**
 * What happened when an input was executed: its outcome, how it made the
 * target fail, the choice sequence it consumed, with spans and maxima, the
 * features it produced that the process that executed it had not seen
 * before, and, when asked for, the values that were drawn.
 *
 * A result also has the constant operands of comparisons that the process
 * found in the code that it instrumented and had not reported before, which
 * are tokens for the dictionary. They are base64-encoded for the protocol,
 * because they are often not valid UTF-8. And it has the number of files that
 * the process instrumented since its previous result, so that the supervisor
 * can tell when no file is instrumented at all.
 *
 * When the input required features, the result tells whether it produced
 * them all.
 *
 * The result of a terse input (see Job) has its choice sequence only when it
 * failed, produced features, or produced the features that it required.
 *
 * The result of an input that asked for its coverage identifies the path
 * that the input took through the code that is instrumented, by a hash of
 * the features of the execution in the order in which their edges were first
 * taken, whatever its outcome. It has these features when the process that
 * executed the input had not reported the path before (see CoveredPaths).
 * And it has the blocks of the files that the process instrumented since
 * its previous result of an input that asked for its coverage (see
 * BlockMap), so that the edges of the paths can be located in the code.
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise for sebastian/rattle
 *
 * @internal This class is not covered by the backward compatibility promise for sebastian/rattle
 */
final readonly class Result
{
    /**
     * @var non-negative-int
     */
    private int $id;
    private Outcome $outcome;
    private ?Failure $failure;
    private ?ChoiceSequence $sequence;

    /**
     * @var list<int>
     */
    private array $features;

    /**
     * @var ?list<string>
     */
    private ?array $drawnValues;

    /**
     * @var list<non-empty-string>
     */
    private array $tokens;
    private bool $producedRequiredFeatures;

    /**
     * @var non-negative-int
     */
    private int $instrumentedFiles;

    /**
     * @var ?non-empty-string
     */
    private ?string $path;

    /**
     * @var ?list<int>
     */
    private ?array $pathFeatures;

    /**
     * @var list<BlockMap>
     */
    private array $blockMaps;

    /**
     * The result of an input during which the process of a worker ended
     * without reporting a result. The consumed sequence is not known, so the
     * input as it was sent stands in for it.
     */
    public static function processEnded(Job $job, Failure $failure): self
    {
        return new self($job->id(), Outcome::Failed, $failure, $job->sequence(), [], null);
    }

    /**
     * @param array<mixed> $data
     *
     * @throws ProtocolException
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;

        if (!is_int($id) || $id < 0) {
            throw new ProtocolException('Invalid id of a result');
        }

        $outcome = Outcome::tryFrom(ProtocolData::string($data['outcome'] ?? null));

        if ($outcome === null) {
            throw new ProtocolException('Invalid outcome of a result');
        }

        $failure = null;

        if (isset($data['failure'])) {
            $failure = Failure::fromArray(ProtocolData::array($data['failure']));
        }

        $drawnValues = null;

        if (isset($data['drawnValues'])) {
            $drawnValues = ProtocolData::listOfStrings($data['drawnValues']);
        }

        $tokens = [];

        foreach (ProtocolData::listOfStrings($data['tokens'] ?? []) as $token) {
            $token = base64_decode($token, true);

            if ($token === false || $token === '') {
                throw new ProtocolException('Invalid token');
            }

            $tokens[] = $token;
        }

        $instrumentedFiles = $data['instrumentedFiles'] ?? 0;

        if (!is_int($instrumentedFiles) || $instrumentedFiles < 0) {
            throw new ProtocolException('Invalid number of instrumented files');
        }

        $sequence     = null;
        $path         = null;
        $pathFeatures = null;

        if (isset($data['path'])) {
            $path = ProtocolData::nonEmptyString($data['path']);
        }

        if ($path === null && isset($data['pathFeatures'])) {
            throw new ProtocolException('Invalid path');
        }

        if (isset($data['sequence'])) {
            $sequence = self::sequenceFromArray(ProtocolData::array($data['sequence']));
        }

        if (isset($data['pathFeatures'])) {
            $pathFeatures = ProtocolData::listOfIntegers($data['pathFeatures']);
        }

        return new self(
            $id,
            $outcome,
            $failure,
            $sequence,
            ProtocolData::listOfIntegers($data['features'] ?? null),
            $drawnValues,
            $tokens,
            ($data['producedRequiredFeatures'] ?? false) === true,
            $instrumentedFiles,
            $path,
            $pathFeatures,
            self::blockMapsFromArray($data['blockMaps'] ?? []),
        );
    }

    /**
     * @param non-negative-int       $id
     * @param list<int>              $features
     * @param ?list<string>          $drawnValues
     * @param list<non-empty-string> $tokens
     * @param bool                   $producedRequiredFeatures whether the input produced all the features that it required
     * @param non-negative-int       $instrumentedFiles        the number of files that the process instrumented since its previous result
     * @param ?non-empty-string      $path                     the hash of the path that the input took, when it asked for its coverage
     * @param ?list<int>             $pathFeatures             the features of the path, when the process had not reported it before
     * @param list<BlockMap>         $blockMaps                the blocks of the files that the process instrumented since its previous result of an input that asked for its coverage
     */
    public function __construct(int $id, Outcome $outcome, ?Failure $failure, ?ChoiceSequence $sequence, array $features, ?array $drawnValues, array $tokens = [], bool $producedRequiredFeatures = false, int $instrumentedFiles = 0, ?string $path = null, ?array $pathFeatures = null, array $blockMaps = [])
    {
        assert($path !== null || $pathFeatures === null);

        assert(($failure !== null) === $outcome->isFinding());

        $this->id          = $id;
        $this->outcome     = $outcome;
        $this->failure     = $failure;
        $this->sequence    = $sequence;
        $this->features    = $features;
        $this->drawnValues = $drawnValues;
        $this->tokens      = $tokens;

        $this->producedRequiredFeatures = $producedRequiredFeatures;
        $this->instrumentedFiles        = $instrumentedFiles;
        $this->path                     = $path;
        $this->pathFeatures             = $pathFeatures;
        $this->blockMaps                = $blockMaps;
    }

    /**
     * @return non-negative-int
     */
    public function id(): int
    {
        return $this->id;
    }

    public function outcome(): Outcome
    {
        return $this->outcome;
    }

    /**
     * @phpstan-assert-if-true !null $this->failure()
     */
    public function isFinding(): bool
    {
        return $this->failure !== null;
    }

    public function failure(): ?Failure
    {
        return $this->failure;
    }

    /**
     * The choice sequence that the input consumed, which the result of a
     * terse input only has when it is needed.
     */
    public function sequence(): ChoiceSequence
    {
        assert($this->sequence !== null);

        return $this->sequence;
    }

    public function hasSequence(): bool
    {
        return $this->sequence !== null;
    }

    /**
     * @return list<int>
     */
    public function features(): array
    {
        return $this->features;
    }

    /**
     * @return ?list<string>
     */
    public function drawnValues(): ?array
    {
        return $this->drawnValues;
    }

    /**
     * The constant operands of comparisons that were found in code that was
     * instrumented and were not reported before.
     *
     * @return list<non-empty-string>
     */
    public function tokens(): array
    {
        return $this->tokens;
    }

    /**
     * Whether the input produced all the features that it required.
     */
    public function producedRequiredFeatures(): bool
    {
        return $this->producedRequiredFeatures;
    }

    /**
     * The number of files that the process instrumented since its previous
     * result.
     *
     * @return non-negative-int
     */
    public function instrumentedFiles(): int
    {
        return $this->instrumentedFiles;
    }

    /**
     * The hash of the path that the input took through the code that is
     * instrumented, when it asked for its coverage.
     *
     * @return ?non-empty-string
     */
    public function path(): ?string
    {
        return $this->path;
    }

    /**
     * The features of the path that the input took, in the order in which
     * their edges were first taken, when the process that executed it had not
     * reported the path before.
     *
     * @return ?list<int>
     */
    public function pathFeatures(): ?array
    {
        return $this->pathFeatures;
    }

    /**
     * The blocks of the files that the process instrumented since its
     * previous result of an input that asked for its coverage.
     *
     * @return list<BlockMap>
     */
    public function blockMaps(): array
    {
        return $this->blockMaps;
    }

    public function withFailure(Failure $failure): self
    {
        return new self($this->id, Outcome::Failed, $failure, $this->sequence, $this->features, $this->drawnValues, $this->tokens, $this->producedRequiredFeatures, $this->instrumentedFiles, $this->path, $this->pathFeatures, $this->blockMaps);
    }

    /**
     * @param list<non-empty-string> $tokens
     */
    public function withTokens(array $tokens): self
    {
        return new self($this->id, $this->outcome, $this->failure, $this->sequence, $this->features, $this->drawnValues, $tokens, $this->producedRequiredFeatures, $this->instrumentedFiles, $this->path, $this->pathFeatures, $this->blockMaps);
    }

    /**
     * @param non-negative-int $instrumentedFiles
     */
    public function withInstrumentedFiles(int $instrumentedFiles): self
    {
        return new self($this->id, $this->outcome, $this->failure, $this->sequence, $this->features, $this->drawnValues, $this->tokens, $this->producedRequiredFeatures, $instrumentedFiles, $this->path, $this->pathFeatures, $this->blockMaps);
    }

    /**
     * @param list<BlockMap> $blockMaps
     */
    public function withBlockMaps(array $blockMaps): self
    {
        return new self($this->id, $this->outcome, $this->failure, $this->sequence, $this->features, $this->drawnValues, $this->tokens, $this->producedRequiredFeatures, $this->instrumentedFiles, $this->path, $this->pathFeatures, $blockMaps);
    }

    /**
     * @param non-empty-string $path     the hash of the path that the input took
     * @param ?list<int>       $features the features of the path, when the process had not reported it before
     */
    public function withPath(string $path, ?array $features): self
    {
        return new self($this->id, $this->outcome, $this->failure, $this->sequence, $this->features, $this->drawnValues, $this->tokens, $this->producedRequiredFeatures, $this->instrumentedFiles, $path, $features, $this->blockMaps);
    }

    /**
     * @return array<string, mixed>
     */
    public function asArray(): array
    {
        $data = [
            'id'       => $this->id,
            'outcome'  => $this->outcome->value,
            'features' => $this->features,
        ];

        if ($this->sequence !== null) {
            $spans  = [];
            $maxima = [];

            foreach ($this->sequence->spans() as $span) {
                $spans[] = [$span->start(), $span->end(), $span->label(), $span->parent(), $span->kind()?->value];
            }

            foreach ($this->sequence->choices() as $index => $choice) {
                $maxima[] = $this->sequence->maximumAt($index);
            }

            $data['sequence'] = [
                'choices' => $this->sequence->choices(),
                'spans'   => $spans,
                'maxima'  => $maxima,
            ];
        }

        if ($this->failure !== null) {
            $data['failure'] = $this->failure->asArray();
        }

        if ($this->drawnValues !== null) {
            $data['drawnValues'] = $this->drawnValues;
        }

        if ($this->tokens !== []) {
            $data['tokens'] = array_map(base64_encode(...), $this->tokens);
        }

        if ($this->producedRequiredFeatures) {
            $data['producedRequiredFeatures'] = true;
        }

        if ($this->instrumentedFiles > 0) {
            $data['instrumentedFiles'] = $this->instrumentedFiles;
        }

        if ($this->path !== null) {
            $data['path'] = $this->path;
        }

        if ($this->pathFeatures !== null) {
            $data['pathFeatures'] = $this->pathFeatures;
        }

        if ($this->blockMaps !== []) {
            $data['blockMaps'] = array_map(static fn (BlockMap $map): array => $map->asArray(), $this->blockMaps);
        }

        return $data;
    }

    /**
     * @throws ProtocolException
     *
     * @return list<BlockMap>
     */
    private static function blockMapsFromArray(mixed $data): array
    {
        $maps = [];

        foreach (ProtocolData::array($data) as $map) {
            $map    = ProtocolData::array($map);
            $lines  = $map['lines'] ?? null;
            $blocks = [];

            if (!is_int($lines) || $lines < 0) {
                throw new ProtocolException('Invalid number of lines of an instrumented file');
            }

            foreach (ProtocolData::array($map['blocks'] ?? null) as $block) {
                if (!is_array($block) ||
                    !isset($block[0], $block[1]) ||
                    !is_int($block[0]) || $block[0] < 1 ||
                    !is_int($block[1]) || $block[1] < 1) {
                    throw new ProtocolException('Invalid block of an instrumented file');
                }

                $blocks[] = [$block[0], $block[1]];
            }

            $maps[] = new BlockMap(ProtocolData::nonEmptyString($map['file'] ?? null), $lines, $blocks);
        }

        return $maps;
    }

    /**
     * @throws ProtocolException
     */
    private static function kindOf(mixed $value): ?SpanKind
    {
        if ($value === null) {
            return null;
        }

        $kind = null;

        if (is_string($value)) {
            $kind = SpanKind::tryFrom($value);
        }

        if ($kind === null) {
            throw new ProtocolException('Invalid kind of span');
        }

        return $kind;
    }

    /**
     * @param array<mixed> $data
     *
     * @throws ProtocolException
     */
    private static function sequenceFromArray(array $data): ChoiceSequence
    {
        $choices = ProtocolData::listOfNonNegativeIntegers($data['choices'] ?? null);
        $spans   = [];

        foreach (ProtocolData::array($data['spans'] ?? null) as $span) {
            if (!is_array($span) ||
                !isset($span[0], $span[1], $span[2]) ||
                !is_int($span[0]) || $span[0] < 0 ||
                !is_int($span[1]) || $span[1] <= $span[0] ||
                !is_string($span[2]) || $span[2] === '') {
                throw new ProtocolException('Invalid span');
            }

            $parent = $span[3] ?? null;

            if ($parent !== null && (!is_int($parent) || $parent < 0)) {
                throw new ProtocolException('Invalid span');
            }

            $spans[] = new Span($span[0], $span[1], $span[2], $parent, self::kindOf($span[4] ?? null));
        }

        $maxima = [];

        foreach (ProtocolData::array($data['maxima'] ?? null) as $maximum) {
            if ($maximum === null) {
                // maxima are known for all choices or for none
                $maxima = [];

                break;
            }

            if (!is_int($maximum) || $maximum < 0) {
                throw new ProtocolException('Invalid maximum');
            }

            $maxima[] = $maximum;
        }

        return new ChoiceSequence($choices, $spans, $maxima);
    }
}
