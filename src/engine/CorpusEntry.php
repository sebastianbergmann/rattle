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

use function count;
use SebastianBergmann\ChoiceSequence\ChoiceSequence;

/**
 * An input in the corpus: the choice sequence it consumed, with spans and
 * maxima, the features it produced that were new when it was added, and when
 * it was added.
 *
 * The candidate for mutating the input is created the first time it is
 * needed, and a copy of it is used for each mutation.
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise for sebastian/rattle
 *
 * @internal This class is not covered by the backward compatibility promise for sebastian/rattle
 */
final class CorpusEntry
{
    private readonly ChoiceSequence $sequence;

    /**
     * @var list<int>
     */
    private readonly array $newFeatures;

    /**
     * @var non-negative-int
     */
    private readonly int $index;
    private ?Candidate $candidate = null;

    /**
     * @param list<int>        $newFeatures
     * @param non-negative-int $index       the number of entries that were added before
     */
    public function __construct(ChoiceSequence $sequence, array $newFeatures, int $index)
    {
        $this->sequence    = $sequence;
        $this->newFeatures = $newFeatures;
        $this->index       = $index;
    }

    public function sequence(): ChoiceSequence
    {
        return $this->sequence;
    }

    public function candidate(): Candidate
    {
        if ($this->candidate === null) {
            $this->candidate = Candidate::from($this->sequence);
        }

        return clone $this->candidate;
    }

    /**
     * @return list<int>
     */
    public function newFeatures(): array
    {
        return $this->newFeatures;
    }

    /**
     * @return non-negative-int
     */
    public function index(): int
    {
        return $this->index;
    }

    /**
     * @return non-negative-int
     */
    public function length(): int
    {
        return count($this->sequence->choices());
    }
}
