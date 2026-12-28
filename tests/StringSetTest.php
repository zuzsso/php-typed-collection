<?php

declare(strict_types=1);

namespace TypedCollection\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use TypedCollection\StringSet;

class StringSetTest extends CustomTestCase
{
    public function testDoesNotThrowExceptionIfRepeatedElements(): void
    {
        $sut = $this->createStringSetWith(['a', 'a']);

        $this->assertEquals(1, $sut->count());
    }

    public function testCaseSensitivity(): void
    {
        $sut = $this->createStringSetWith(['a', 'A']);

        $this->assertEquals(2, $sut->count());
    }

    public static function setEqualityDataProvider(): array
    {
        return [
            // Empty sets----------------------------------------
            [[], [], true],
            [[], ['a'], false],
            [['a'], [], false],
            [[], [''], false],
            [[], ['0'], false],
            // Identical sets -----------------------------------
            [['a'], ['a'], true],
            [['a', 'b'], ['a', 'b'], true],
            [['a', 'b', 'c'], ['a', 'b', 'c'], true],
            [['ch_0001', 're_0002'], ['ch_0001', 're_0002'], true],
            // Order independence -------------------------------
            [['a', 'b'], ['b', 'a'], true],
            [['a', 'b', 'c'], ['c', 'b', 'a'], true],
            [['a', 'b', 'c'], ['b', 'c', 'a'], true],
            [['a', 'b', 'c', 'd'], ['c', 'a', 'd', 'b'], true],
            // Different cardinalities --------------------------
            [['a'], ['a', 'b'], false],
            [['a', 'b'], ['a'], false],
            [['a', 'b'], ['a', 'b', 'c'], false],
            [['a', 'b', 'c'], ['a', 'b'], false],
            [['a'], ['b', 'c'], false],
            // Same cardinality but different elements ----------
            [['a'], ['b'], false],
            [['a', 'b', 'c'], ['x', 'b', 'c'], false],
            [['a', 'b', 'c'], ['a', 'x', 'c'], false],
            [['a', 'b', 'c'], ['a', 'b', 'x'], false],
            [['a', 'b', 'c'], ['x', 'y', 'z'], false],
            [['a', 'b', 'c'], ['c', 'b', 'x'], false],
            // Case sensitivity ---------------------------------
            [['a'], ['A'], false],
            [['abc'], ['ABC'], false],
            [['abc'], ['aBc'], false],
            [['abc', 'ABC'], ['ABC', 'abc'], true],
            [['abc', 'ABC'], ['abc', 'Abc'], false],
            [['ch_abc'], ['ch_Abc'], false],
            [['ch_abc', 'ch_ABC'], ['ch_ABC', 'ch_abc'], true],
            // Numeric looking strings --------------------------
            [['1'], ['01'], false],
            [['1'], ['1.0'], false],
            [['1'], ['+1'], false],
            [['0'], ['00'], false],
            [['0'], ['-0'], false],
            [['0'], [''], false],
            [['1000'], ['1e3'], false],
            [['0e123'], ['0e456'], false],
            [['1', '01'], ['01', '1'], true],
            [['0', '00', '000'], ['000', '0', '00'], true],
            [['9223372036854775808'], ['9223372036854775809'], false],
            // Empty Strings and whitespaces --------------------
            [[''], [''], true],
            [[''], [' '], false],
            [[' '], ['  '], false],
            [['abc'], [' abc'], false],
            [['abc'], ['abc '], false],
            [['abc'], ["abc\n"], false],
            [["\t"], [' '], false],
            [["\n"], ["\r\n"], false],
            [['', '0', ' '], [' ', '', '0'], true],
            // Special chars and Unicode ------------------------
            [['á'], ['a'], false],
            [['ñ'], ['Ñ'], false],
            [['€', '£'], ['£', '€'], true],
            [["a\0b"], ['ab'], false],
            [["a\0b"], ["a\0c"], false],
            [["\u{00E9}"], ["e\u{0301}"], false],
            [['a,b', 'c'], ['a', 'b,c'], false],
            // Duplicate input normalization -------------------
            [['a', 'a'], ['a'], true],
            [['a'], ['a', 'a'], true],
            [['a', 'a', 'b'], ['a', 'b', 'b'], true],
            [['a', 'a', 'b'], ['a', 'b', 'c'], false],
            [['a', 'a', 'a'], ['a', 'b', 'c'], false],
        ];
    }

    #[DataProvider('setEqualityDataProvider')]
    public function testSetEquality(array $set1, array $set2, bool $expected): void
    {
        $sut = $this->createStringSetWith($set1);
        $anotherSet = $this->createStringSetWith($set2);

        // Compares the first set with the second set
        $actual = $sut->sameAs($anotherSet);
        $this->assertEquals($expected, $actual);

        // Compares the second set with the first set
        $actual = $anotherSet->sameAs($sut);
        $this->assertEquals($expected, $actual);
    }

    public function testEqualityIsReflexive(): void
    {
        $sut = $this->createStringSetWith(['a', 'b', 'c']);

        self::assertTrue($sut->sameAs($sut));
    }

    public function testEqualityIsTransitive(): void
    {
        $a = $this->createStringSetWith(['a', 'b', 'c']);
        $b = $this->createStringSetWith(['b', 'c', 'a']);
        $c = $this->createStringSetWith(['c', 'a', 'b']);

        self::assertTrue($a->sameAs($b));
        self::assertTrue($b->sameAs($c));
        self::assertTrue($a->sameAs($c));
    }

    public function testSubtractingTheSameInstanceLeavesItIntact(): void
    {
        $a = $this->createStringSetWith(['a', 'b', 'c']);

        $result = $a->difference($a);

        self::assertNotSame($a, $result);
        self::assertMembers([], $result, 'Self-difference must be empty');
        self::assertMembers(['a', 'b', 'c'], $a, 'Original changed');
    }

    public function testRepeatedCallsAndChainedDifferences(): void
    {
        $a = $this->createStringSetWith(['a', 'b', 'c', 'd']);
        $b = $this->createStringSetWith(['b', 'd']);
        $first = $a->difference($b);
        $second = $a->difference($b);
        $again = $first->difference($b);
        $remaining = $first->difference($this->createStringSetWith(['a']));

        self::assertMembers(['a', 'c'], $first, 'Intermediate result changed');
        self::assertMembers(['a', 'c'], $second, 'Repeated call differs');
        self::assertMembers(['a', 'c'], $again, 'Subtracting B twice changed the result');
        self::assertMembers(['c'], $remaining, 'Chained subtraction failed');
    }

    public function testDifferenceUsesAllMembersRegardlessOfIteratorPosition(): void
    {
        $a = $this->createStringSetWith(['a', 'b', 'c']);
        $b = $this->createStringSetWith(['b', 'd']);

        /** @noinspection PhpDeprecationInspection */
        $a->rewind();

        /** @noinspection PhpDeprecationInspection */
        $a->next();

        /** @noinspection PhpDeprecationInspection */
        $b->rewind();

        /** @noinspection PhpDeprecationInspection */
        $b->next();

        self::assertMembers(['a', 'c'], $a->difference($b), 'Skipped earlier members');
    }

    // Each row contains A, B, A minus B and B minus A.
    private static function examples(): iterable
    {
        yield 'both empty' => [
            [],
            [],
            [],
            [],
        ];
        yield 'one empty' => [
            ["a", "b"],
            [],
            ["a", "b"],
            [],
        ];
        yield 'equal singletons' => [
            ["a"],
            ["a"],
            [],
            [],
        ];
        yield 'distinct singletons' => [
            ["a"],
            ["b"],
            ["a"],
            ["b"],
        ];
        yield 'equal in different orders' => [
            ["c", "a", "b"],
            ["a", "b", "c"],
            [],
            [],
        ];
        yield 'proper subset' => [
            ["a", "b", "c"],
            ["b"],
            ["a", "c"],
            [],
        ];
        yield 'disjoint' => [
            ["a", "b"],
            ["c", "d"],
            ["a", "b"],
            ["c", "d"],
        ];
        yield 'partial overlap' => [
            ["a", "b", "c"],
            ["b", "c", "d"],
            ["a"],
            ["d"],
        ];
        yield 'alternating matches' => [
            ["a", "b", "c", "d", "e"],
            ["d", "b", "x"],
            ["a", "c", "e"],
            ["x"],
        ];
        yield 'remove first and last' => [
            ["a", "b", "c", "d"],
            ["d", "a"],
            ["b", "c"],
            [],
        ];
        yield 'case sensitive IDs' => [
            ["ch_001", "CH_001"],
            ["ch_001", "Ch_001"],
            ["CH_001"],
            ["Ch_001"],
        ];
        yield 'prefixes' => [
            ["po_1", "po_10", "po_100"],
            ["po_10"],
            ["po_1", "po_100"],
            [],
        ];
        yield 'empty string and zero' => [
            ["", "0", "a"],
            ["a"],
            ["", "0"],
            [],
        ];
        yield 'remove empty string' => [
            ["", "0"],
            [""],
            ["0"],
            [],
        ];
        yield 'whitespace' => [
            [" a", "a ", "a", " "],
            ["a", "  "],
            [" a", "a ", " "],
            ["  "],
        ];
        yield 'numeric spellings' => [
            ["1", "01", "1.0", "1e0"],
            ["1", "+1"],
            ["01", "1.0", "1e0"],
            ["+1"],
        ];
        yield 'zero spellings' => [
            ["0", "00", "0.0"],
            ["0", "-0"],
            ["00", "0.0"],
            ["-0"],
        ];
        yield 'numeric exponent strings' => [
            ["0e123", "0e456"],
            ["0e456", "0e789"],
            ["0e123"],
            ["0e789"],
        ];
        yield 'unicode' => [
            ["£", "€", "東京"],
            ["€", "😀"],
            ["£", "東京"],
            ["😀"],
        ];
        yield 'embedded separators' => [
            ["a,b", "a", "b"],
            ["a,b", "b,a"],
            ["a", "b"],
            ["b,a"],
        ];
        yield 'embedded null byte' => [
            ["a\x00b", "a"],
            ["a\x00b", "a\x00"],
            ["a"],
            ["a\x00"],
        ];
    }

    public static function differenceCases(): iterable
    {
        foreach (self::examples() as $name => [$a, $b, $ab, $ba]) {
            yield $name . ' (A minus B)' => [$a, $b, $ab];
            if ($a !== $b) {
                yield $name . ' (B minus A)' => [$b, $a, $ba];
            }
        }
    }

    #[DataProvider('differenceCases')]
    public function testDifference(array $left, array $right, array $expected): void
    {
        $a = $this->createStringSetWith($left);
        $b = $this->createStringSetWith($right);

        $result = $a->difference($b);

        self::assertNotSame($a, $result);
        self::assertNotSame($b, $result);
        self::assertMembers($expected, $result, 'Unexpected difference');
        self::assertMembers($left, $a, 'Left operand changed');
        self::assertMembers($right, $b, 'Right operand changed');
    }

    /**
     * @param string[] $values
     */
    private function createStringSetWith(array $values): StringSet
    {
        $result = new StringSet();

        foreach ($values as $value) {
            $result->addStringIdempotent($value);
        }

        return $result;
    }

    private static function assertMembers(array $expected, StringSet $actual, string $message): void
    {
        $values = iterator_to_array($actual, false);
        sort($expected, SORT_STRING);
        sort($values, SORT_STRING);

        self::assertSame($expected, $values, $message);
        self::assertCount(count($expected), $actual, $message);
    }
}
