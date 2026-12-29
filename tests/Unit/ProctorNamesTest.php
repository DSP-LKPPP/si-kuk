<?php

declare(strict_types=1);

use App\Support\ProctorNames;

test('a typed proctor name matches only one account', function (string $name, ?string $expected): void {
    $accounts = [1 => 'Osi Contoh', 2 => 'Muhammad Abu Jafar', 3 => 'Fajar Dwi Contoh', 4 => 'Fajar Nur', 5 => 'Dr. Dimas Putra, M.M.', 6 => 'Osi Contoh Lestari', 7 => 'Umi'];

    expect(ProctorNames::match($name, $accounts))->toBe($expected);
})->with([
    'full name before longer names' => ['osi contoh.', '1'],
    'initial' => ['M. Abu Jafar', '2'],
    'nickname' => ['Dimas', '5'],
    'degrees' => ['Dimas Putra, S.H.', '5'],
    'longer than the account' => ['Rr. Fajar Nur Aini', '4'],
    'ambiguous nickname' => ['Fajar', null],
    'part of a word' => ['Dim', null],
    'initials only' => ['M. A.', null],
    'one word account does not absorb others' => ['Umi Orang Lain', null],
    'unknown' => ['Orang Luar', null],
]);
