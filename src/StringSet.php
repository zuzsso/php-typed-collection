<?php

declare(strict_types=1);

namespace TypedCollection;

use InvalidArgumentException;
use TypedCollection\Exception\ArrayIndexOutOfBoundsException;
use TypedCollection\Exception\KeyAlreadyExistsException;

class StringSet extends AbstractStringAssociativeCollection
{
    /**
     * The term "idempotent" means that an exception won't be thrown if trying to insert a
     * string that already exists. But the string won't be added to the collection either
     *
     * Internally, the string is treated as case-sensitive. If case-insensitivity is needed, it is left to
     * the programmer the leave to transform their strings into a common denominator before
     * inserting them into the set.
     */
    public function addStringIdempotent(string $s): self
    {
        try {
            $this->addStringKeyUntyped($s, $s);
        } catch (KeyAlreadyExistsException) {
            // Idempotent. Carry on.
        }

        return $this;
    }

    public function getByStringKey(string $key): string
    {
        return $this->getByStringKeyUntyped($key);
    }

    public function getByNumericOffset(int $offset): string
    {
        return $this->getByNumericOffsetUntyped($offset);
    }

    public function current(): string
    {
        return $this->currentUntyped();
    }

    public function sameAs(self $other): bool
    {
        if ($this->count() !== $other->count()) {
            return false;
        }

        foreach ($this as $string) {
            try {
                $other->getByStringKey($string);
            } catch (ArrayIndexOutOfBoundsException) {
                return false;
            }
        }

        return true;
    }

    public function contains(string $element): bool
    {
        try {
            $this->getByStringKey($element);
            return true;
        } catch (ArrayIndexOutOfBoundsException) {
            return false;
        }
    }

    public function difference(self $other): self
    {
        $result = new self();

        $diffValues = array_values(
            array_diff(
                iterator_to_array($this, false),
                iterator_to_array($other, false)
            )
        );

        foreach ($diffValues as $diffValue) {
            $result->addStringIdempotent($diffValue);
        }

        return $result;
    }

    private function validateElements(array $elements): void
    {
        foreach ($elements as $key => $element) {
            if (!is_string($element)) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected a string at index "%s", got %s.',
                        $key,
                        get_debug_type($element)
                    )
                );
            }
        }
    }

    /**
     * @throws InvalidArgumentException
     *
     * @param string[]|self $elements
     *
     */
    public function addAll(array | self $elements): void
    {
        if ($elements === $this) {
            return;
        }

        if (is_array($elements)) {
            $this->validateElements($elements);
        }

        foreach ($elements as $element) {
            if (!$this->contains($element)) {
                $this->addStringIdempotent($element);
            }
        }
    }
}
