<?php

use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Models\ArchiveLoan;
use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function archiveQueryUserWith(string ...$permissions): User
{
    $user = User::factory()->create();

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function archiveQueryLetter(User $creator, array $attributes = []): Letter
{
    return Letter::create(array_merge([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip',
        'number' => '001/ARS/2026',
        'date' => '2026-01-05',
        'receipt_date' => '2026-01-06',
        'subject' => 'Surat Arsip',
        'category' => '1',
        'security_classification' => 'B',
        'received_via' => 'physical',
        'agenda' => '12/005/2026',
        'type' => 'in',
        'status' => 'close',
        'created_by' => $creator->id,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function archiveQueryRecord(Letter $letter, array $attributes = []): ArchiveRecord
{
    $record = app(RegisterArchiveRecordAction::class)->handle($letter, null, null);

    if ($attributes !== []) {
        $record->update($attributes);
    }

    return $record->refresh();
}

it('lists only closed incoming records by default and accepts the internal direction filter', function () {
    $viewer = archiveQueryUserWith('arsip.index');
    $registrar = User::factory()->create();

    $incoming = archiveQueryLetter($registrar);
    $location = StorageLocation::create(['name' => 'Ruang Arsip Lantai 2']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-07']);
    archiveQueryRecord($incoming, ['storage_box_id' => $box->id]);

    $outgoing = archiveQueryLetter($registrar, ['type' => 'out']);
    archiveQueryRecord($outgoing);

    $open = archiveQueryLetter($registrar, ['status' => 'open']);
    ArchiveRecord::create(['letter_id' => $open->id]);

    $this->actingAs($viewer)
        ->get(route('arsip.records'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Records', false) // shortcut: Records.vue lands in Task 7
            ->has('archives.data', 1)
            ->where('archives.data.0.letter.letter_id', $incoming->letter_id)
            ->where('archives.data.0.storage_box.code', 'BOX-07')
            ->where('archives.data.0.storage_box.location.name', 'Ruang Arsip Lantai 2')
            ->where('filters.direction', 'in')
        );

    $this->actingAs($viewer)
        ->get(route('arsip.records', ['direction' => 'out']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('archives.data', 1)
            ->where('archives.data.0.letter.letter_id', $outgoing->letter_id)
        );

    $this->actingAs($viewer)
        ->get(route('arsip.records', ['direction' => 'bogus']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('archives.data', 1)
            ->where('archives.data.0.letter.type', 'in')
        );
});

it('narrows the list with allow-listed letter and record filters', function () {
    $viewer = archiveQueryUserWith('arsip.index');
    $registrar = User::factory()->create();

    $match = archiveQueryLetter($registrar, [
        'agenda' => '3/007/2026',
        'category' => '2',
        'security_classification' => 'R',
        'received_via' => 'email',
        'receipt_date' => '2026-05-10',
    ]);
    archiveQueryRecord($match);

    $other = archiveQueryLetter($registrar, [
        'agenda' => '4/005/2025',
        'category' => '1',
        'security_classification' => 'B',
        'received_via' => 'physical',
        'receipt_date' => '2025-04-01',
    ]);
    archiveQueryRecord($other);

    $cases = [
        ['category' => '2'],
        ['classification' => '007'],
        ['security' => 'R'],
        ['received_via' => 'email'],
        ['year' => '2026'],
        ['date_from' => '2026-01-01', 'date_to' => '2026-12-31'],
    ];

    foreach ($cases as $filters) {
        $this->actingAs($viewer)
            ->get(route('arsip.records', $filters))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('archives.data', 1)
                ->where('archives.data.0.letter.letter_id', $match->letter_id)
            );
    }

    $this->actingAs($viewer)
        ->get(route('arsip.records', ['classification' => 'not-a-code', 'sort' => 'sender']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('archives.data', 2));
});

it('derives active, loaned, overdue, and disposed filters from the lifecycle state', function () {
    $viewer = archiveQueryUserWith('arsip.index');
    $registrar = User::factory()->create();

    $active = archiveQueryRecord(archiveQueryLetter($registrar, ['agenda' => '1/005/2026']));

    $loaned = archiveQueryRecord(archiveQueryLetter($registrar, ['agenda' => '2/005/2026']));
    ArchiveLoan::create([
        'archive_record_id' => $loaned->id,
        'borrower_id' => $viewer->id,
        'borrowed_at' => now(),
        'due_at' => now()->addDays(3)->toDateString(),
    ]);

    $overdue = archiveQueryRecord(archiveQueryLetter($registrar, ['agenda' => '3/005/2026']));
    ArchiveLoan::create([
        'archive_record_id' => $overdue->id,
        'borrower_id' => $viewer->id,
        'borrowed_at' => now()->subWeek(),
        'due_at' => now()->subDay()->toDateString(),
    ]);

    $disposed = archiveQueryRecord(archiveQueryLetter($registrar, ['agenda' => '4/005/2026']), [
        'disposed_at' => now(),
        'disposal_note' => 'Musnah sesuai jadwal.',
    ]);
    ArchiveLoan::create([
        'archive_record_id' => $disposed->id,
        'borrower_id' => $viewer->id,
        'borrowed_at' => now(),
        'due_at' => now()->addDay()->toDateString(),
    ]);

    $expectations = [
        'active' => $active,
        'loaned' => $loaned,
        'overdue' => $overdue,
        'disposed' => $disposed,
    ];

    foreach ($expectations as $status => $record) {
        $this->actingAs($viewer)
            ->get(route('arsip.records', ['status' => $status]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('archives.data', 1)
                ->where('archives.data.0.id', $record->id)
                ->where('archives.data.0.lifecycle_status', $status)
            );
    }
});

it('guards list, detail, and export with archive permissions', function () {
    $registrar = User::factory()->create();
    $letter = archiveQueryLetter($registrar);
    archiveQueryRecord($letter);

    $this->actingAs(User::factory()->create())
        ->get(route('arsip.records'))
        ->assertForbidden();

    $indexer = archiveQueryUserWith('arsip.index');

    $this->actingAs($indexer)
        ->get(route('arsip.show', $letter->letter_id))
        ->assertForbidden();

    $this->actingAs($indexer)
        ->get(route('arsip.export'))
        ->assertOk()
        ->assertDownload();

    $this->actingAs($indexer)
        ->get(route('arsip.print'))
        ->assertOk();
});

it('streams filtered CSV rows with the archive columns', function () {
    $viewer = archiveQueryUserWith('arsip.index');
    $registrar = User::factory()->create();
    $letter = archiveQueryLetter($registrar, ['agenda' => '12/005/2026']);
    $location = StorageLocation::create(['name' => 'Ruang Arsip Lantai 2']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-07']);
    archiveQueryRecord($letter, ['storage_box_id' => $box->id]);

    $response = $this->actingAs($viewer)->get(route('arsip.export', ['search' => 'Surat Arsip']));

    $response->assertOk()->assertDownload();

    $content = $response->streamedContent();

    expect($content)->toContain('Agenda,Arah,Kategori')
        ->and($content)->toContain('12/005/2026,in,1,005')
        ->and($content)->toContain('Ruang Arsip Lantai 2')
        ->and($content)->toContain('BOX-07')
        ->and($content)->toContain('active');
});

it('escapes formula-like cells in CSV export', function () {
    $viewer = archiveQueryUserWith('arsip.index');
    $registrar = User::factory()->create();
    $letter = archiveQueryLetter($registrar, [
        'sender' => '=HYPERLINK("http://evil")',
        'subject' => '@SUM(1,1)',
        'number' => '+123',
    ]);
    archiveQueryRecord($letter);

    $content = $this->actingAs($viewer)
        ->get(route('arsip.export'))
        ->streamedContent();

    expect($content)->toContain("'=HYPERLINK")
        ->and($content)->toContain("'@SUM")
        ->and($content)->toContain("'+123");
});

it('renders the printable view and the archive detail contract', function () {
    $archivist = archiveQueryUserWith('arsip.index', 'arsip.show');
    $registrar = User::factory()->create();
    $letter = archiveQueryLetter($registrar);
    archiveQueryRecord($letter);

    $this->actingAs($archivist)
        ->get(route('arsip.print'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Print')
            ->has('archives', 1)
            ->where('total', 1)
            ->where('truncated', false)
        );

    $this->actingAs($archivist)
        ->get(route('arsip.show', $letter->letter_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Show')
            ->where('archive.letter.letter_id', $letter->letter_id)
            ->where('archive.classification_code', '005')
            ->where('archive.classification_name', null)
            ->where('archive.retention_until', null)
            ->where('archive.lifecycle_status', 'active')
            ->has('archive.loans', 0)
        );
});
