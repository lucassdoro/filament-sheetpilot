<?php

use Livewire\Livewire;
use LucasDoro\SheetPilot\DefaultRelationshipImport;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Tag;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Team;
use LucasDoro\SheetPilot\Tests\Fixtures\RelationImportPage;
use Maatwebsite\Excel\Facades\Excel;

it('imports through the relation manager into the owner record', function () {
    $team = Team::create(['name' => 'Sales']);

    Livewire::test(RelationImportPage::class, ['team' => $team])
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(2))])
        ->assertNotified('Import complete');

    expect($team->contacts()->count())->toBe(2);
});

it('saves has many rows through the relationship', function () {
    $team = Team::create(['name' => 'Sales']);

    Excel::import(
        new DefaultRelationshipImport(Contact::class, relationship: $team->contacts()),
        spreadsheet(contactRows(2)),
    );

    expect(Contact::pluck('team_id')->unique()->all())->toBe([$team->id]);
});

it('attaches belongs to many rows with their pivot columns', function () {
    $team = Team::create(['name' => 'Sales']);

    Excel::import(
        new DefaultRelationshipImport(Tag::class, relationship: $team->tags()),
        spreadsheet([['name', 'role'], ['vip', 'owner'], ['lead', 'viewer']]),
    );

    expect($team->tags()->pluck('role', 'name')->all())->toBe(['vip' => 'owner', 'lead' => 'viewer']);
});

it('creates plain records without a relationship', function () {
    Excel::import(new DefaultRelationshipImport(Contact::class), spreadsheet(contactRows(2)));

    expect(Contact::whereNull('team_id')->count())->toBe(2);
});
