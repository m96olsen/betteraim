<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Testtävling på testkontot: Christoffer (test/test) arrangerar en mil-snabb med 30 banor.
 * Markörer: Christoffer bana 1–15, Markus (test2/test2, deltagare på bana 16) bana 16–30.
 * Skapas en gång (känns igen på namnet).
 */
class TestCompetitionSeeder extends Seeder
{
    private const NAME = 'Klubbmästerskap mil-snabb (test)';

    private const PEOPLE = [
        ['Anna Lindqvist', 'C', 'Dam'], ['Erik Johansson', 'C', '1'], ['Lars Pettersson', 'C', 'VÄ'],
        ['Maria Svensson', 'B', 'Dam'], ['Johan Karlsson', 'A', '2'], ['Peter Nilsson', 'C', '2'],
        ['Karin Andersson', 'C', 'Dam'], ['Mikael Larsson', 'R', '3'], ['Anders Olsson', 'B', 'VÄ'],
        ['Sofia Persson', 'C', '3'], ['Henrik Gustafsson', 'C', '1'], ['Jonas Eriksson', 'A', '1'],
        ['Magnus Jonsson', 'B', '2'], ['Emma Berg', 'C', 'Dam'], ['Fredrik Holm', 'R', 'VY'],
        ['Markus Ek', 'C', '2'], ['Ulf Sandberg', 'A', 'VÄ'], ['Daniel Forsberg', 'C', '3'],
        ['Linda Nyström', 'B', 'Dam'], ['Stefan Lund', 'C', 'VY'], ['Patrik Björk', 'A', '3'],
        ['Thomas Åberg', 'R', '2'], ['Camilla Strand', 'C', 'Dam'], ['Niklas Engström', 'C', '1'],
        ['Roger Hedlund', 'B', 'VY'], ['Ola Sjöberg', 'A', '2'], ['Malin Wallin', 'C', 'Dam'],
        ['Björn Lindberg', 'R', 'VÄ'], ['Kristoffer Dahl', 'C', '2'], ['Göran Falk', 'B', 'VÄ'],
    ];

    public function run(): void
    {
        $organizer = User::where('email', 'test')->first();
        if (! $organizer || Competition::where('name', self::NAME)->where('organizer_id', $organizer->id)->exists()) {
            return;
        }

        $markus = User::firstOrNew(['email' => 'test2']);
        if (! $markus->exists) {
            $markus->forceFill(['name' => 'Markus Ek', 'password' => 'test2', 'email_verified_at' => now(), 'club' => 'GPSSK'])->save();
        }

        $c = Competition::create([
            'organizer_id' => $organizer->id,
            'name' => self::NAME,
            'discipline_id' => 'mil_snabb',
            'date' => now()->addDays(7)->toDateString(),
            'location' => 'GPSSK',
            'lanes' => 30,
            'use_classes' => true,
            'join_code' => Competition::newJoinCode(),
        ]);

        foreach (self::PEOPLE as $i => [$name, $group, $class]) {
            $c->entries()->create([
                'name' => $name, 'club' => $i % 5 === 3 ? 'Hisingens PK' : 'GPSSK',
                'weapon_group' => $group, 'class' => $class, 'lane' => $i + 1,
                'user_id' => $name === 'Markus Ek' ? $markus->id : null,
            ]);
        }

        $c->markers()->create(['user_id' => $organizer->id, 'lanes' => range(1, 15)]);
        $c->markers()->create(['user_id' => $markus->id, 'lanes' => range(16, 30)]);
    }
}
