<?php

declare(strict_types=1);

use App\Paginator;

test('paginator computes page metadata', function (): void {
    $p = Paginator::create(2, 10, 25);

    assertSame(2, $p->page);
    assertSame(10, $p->perPage);
    assertSame(25, $p->total);
    assertSame(3, $p->totalPages);
    assertSame(10, $p->offset());
    assertTrue($p->hasPrev());
    assertTrue($p->hasNext());
});

test('paginator handles first last and empty results', function (): void {
    $first = Paginator::create(1, 10, 12);
    assertSame(1, $first->page);
    assertSame(2, $first->totalPages);
    assertFalse($first->hasPrev());
    assertTrue($first->hasNext());

    $last = Paginator::create(5, 10, 12);
    assertSame(2, $last->page);
    assertTrue($last->hasPrev());
    assertFalse($last->hasNext());
    assertSame(10, $last->offset());

    $empty = Paginator::create(3, 10, 0);
    assertSame(1, $empty->page);
    assertSame(0, $empty->totalPages);
    assertFalse($empty->hasPrev());
    assertFalse($empty->hasNext());

    $zero = Paginator::create(0, 10, 5);
    assertSame(1, $zero->page);
    assertSame(1, $zero->totalPages);
});
