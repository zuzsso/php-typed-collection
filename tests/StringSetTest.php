<?php

declare(strict_types=1);

namespace TypedCollection\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use TypedCollection\StringSet;

class StringSetTest extends CustomTestCase
{
    public function testDoesNotThrowExceptionIfRepeatedElements(): void
    {
        $sut = new StringSet();

        $sut->addStringIdempotent("a");
        $sut->addStringIdempotent("a");

        $this->assertEquals(1, $sut->count());
    }

    public function testCaseSensitivity(): void
    {
        $sut = new StringSet();

        $sut->addStringIdempotent("a");
        $sut->addStringIdempotent("A");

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
        $sut = new StringSet();
        $anotherSet = new StringSet();

        foreach ($set1 as $s) {
            $sut->addStringIdempotent($s);
        }

        foreach ($set2 as $s) {
            $anotherSet->addStringIdempotent($s);
        }

        // Compares the first set with the second set
        $actual = $sut->sameAs($anotherSet);
        $this->assertEquals($expected, $actual);

        // Compares the second set with the first set
        $actual = $anotherSet->sameAs($sut);
        $this->assertEquals($expected, $actual);
    }

    public function testEqualityIsReflexive(): void
    {
        $sut = new StringSet();

        foreach (['a', 'b', 'c'] as $s) {
            $sut->addStringIdempotent($s);
        }

        self::assertTrue($sut->sameAs($sut));
    }

    public function testEqualityIsTransitive(): void
    {
        $a = new StringSet();
        $b = new StringSet();
        $c = new StringSet();

        foreach (['a', 'b', 'c'] as $s) {
            $a->addStringIdempotent($s);
        }

        foreach (['b', 'c', 'a'] as $s) {
            $b->addStringIdempotent($s);
        }

        foreach (['c', 'a', 'b'] as $s) {
            $c->addStringIdempotent($s);
        }

        self::assertTrue($a->sameAs($b));
        self::assertTrue($b->sameAs($c));
        self::assertTrue($a->sameAs($c));
    }
}
