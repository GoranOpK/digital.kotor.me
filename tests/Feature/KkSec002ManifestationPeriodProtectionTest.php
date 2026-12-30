<?php

namespace Tests\Feature;

use App\Models\CulturalActivityRecord;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalMedia;
use App\Services\CulturalManifestationDomain\ModeratorManifestationPeriodGuard;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesCulturalMediaFixtures;
use Tests\Support\CreatesManifestationLinkFixtures;
use Tests\TestCase;

/**
 * KK-SEC-002 — zaštita perioda Manifestacije sa tuđim Događajima u nacrtu ili na odobrenju.
 */
class KkSec002ManifestationPeriodProtectionTest extends TestCase
{
    use CreatesCulturalMediaFixtures;
    use CreatesManifestationLinkFixtures;
    use RefreshDatabase;

    private const DRAFT = CulturalManifestation::STATUS_DRAFT;

    private const HIDDEN_DAY = 40;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Storage::fake('public');
        $this->setUpLinkFixtures();
        $this->actingAs($this->modA)
            ->post(route('cultural-moderator-context.update'), ['organizer_id' => $this->orgA->id])
            ->assertRedirect();
    }

    public static function editableStatuses(): array
    {
        return [
            'nacrt' => [self::DRAFT],
            'vraćena' => [CulturalManifestation::STATUS_RETURNED_FOR_REVISION],
        ];
    }

    public static function periods(): array
    {
        return ['ručni' => [[5, 15]], 'automatski' => [null]];
    }

    public static function lockingStatuses(): array
    {
        return [
            'nacrt' => [CulturalEventEntry::STATUS_DRAFT],
            'na odobrenju' => [CulturalEventEntry::STATUS_PENDING_APPROVAL],
        ];
    }

    public static function nonLockingStatuses(): array
    {
        return [
            'objavljen' => [CulturalEventEntry::STATUS_PUBLISHED],
            'otkazan' => [CulturalEventEntry::STATUS_CANCELLED],
            'arhiviran' => [CulturalEventEntry::STATUS_ARCHIVED],
            'odbijen' => [CulturalEventEntry::STATUS_REJECTED],
        ];
    }

    #[DataProvider('editableStatuses')]
    public function test_repeated_probing_gets_identical_rejections(string $status): void
    {
        $target = $this->protectedManifestation([5, 15], $status);
        $before = $this->snapshot();
        $outcomes = [];

        // Prije, na i poslije skrivenog termina; samo početak, samo kraj i oba datuma.
        foreach ([[4, 15], [5, 39], [5, 40], [5, 41], [5, 90], [39, 41], [40, 40], [41, 50]] as $probe) {
            $response = $this->assertRejected($target, $this->period($probe));
            $outcomes[] = json_encode([$response->status(), $response->headers->get('Location'), session('errors')->toArray()]);

            $page = $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk();
            $this->assertNoLeak($page->getContent());
            $page->assertSee('value="'.$this->day(5).'"', false);
        }
        $this->assertCount(1, array_unique($outcomes));

        $json = [];
        foreach ([[5, 39], [5, 41]] as $probe) {
            $response = $this->actingAs($this->modA)
                ->putJson(route('cultural-moderator-manifestations.update', $target), $this->period($probe));
            $this->assertNoLeak($response->getContent());
            $json[] = [$response->status(), $response->headers->get('Location'), session('errors')->toArray()];
        }
        $this->assertSame($json[0], $json[1]);

        $this->assertSame($before, $this->snapshot());
    }

    public function test_rejection_does_not_depend_on_hidden_dates(): void
    {
        $inside = $this->protectedManifestation([5, 60]);
        $outside = $this->protectedManifestation([5, 15]);

        $this->assertRejected($inside, $this->period([5, 70]));
        $this->assertRejected($outside, $this->period([5, 70]));
    }

    public function test_switching_between_manual_and_automatic_is_rejected(): void
    {
        $manual = $this->protectedManifestation([5, 15]);
        $automatic = $this->protectedManifestation(null);
        $before = $this->snapshot();

        $this->assertRejected($manual, ['period_start' => '', 'period_end' => '']);
        $this->assertRejected($manual, ['period_start' => null, 'period_end' => null]);
        $this->assertRejected($manual, ['period_start' => '']);
        $this->assertRejected($automatic, $this->period([5, 15]));

        $this->assertSame($before, $this->snapshot());
    }

    public function test_rejection_writes_nothing_else(): void
    {
        $target = $this->protectedManifestation([5, 15]);
        $this->update($target, ['cover_file' => $this->uploadJpeg()])->assertSessionHasNoErrors();
        $this->assertNotNull($target->fresh()->cover_media_id);
        $before = $this->snapshot();

        $changes = $this->period([5, 50]) + [
            'naziv' => 'Promijenjeno',
            'opis' => 'Novi opis',
            'web_stranica' => 'https://example.com/novo',
        ];
        $this->assertRejected($target, $changes);
        $this->assertRejected($target, $changes + ['cover_file' => $this->uploadJpeg()]);
        $this->assertRejected($target, $changes + ['remove_cover' => 1]);

        $this->assertSame($before, $this->snapshot());
    }

    public function test_status_matrix_covers_every_model_status(): void
    {
        $covered = [...array_merge(...array_values(self::lockingStatuses())), ...array_merge(...array_values(self::nonLockingStatuses()))];
        $this->assertEqualsCanonicalizing(CulturalEventEntry::STATUSES, $covered);
    }

    #[DataProvider('lockingStatuses')]
    public function test_foreign_draft_and_pending_events_protect_period(string $status): void
    {
        foreach ([$this->orgB, null] as $owner) {
            foreach ([true, false] as $withOccurrence) {
                $target = $this->manifestation('Cilj', $this->orgA, self::DRAFT, [], [5, 15]);
                $event = $this->event('Tajni dogadjaj', $owner, CulturalEventEntry::STATUS_DRAFT, self::HIDDEN_DAY);
                if (! $withOccurrence) {
                    $event->occurrences()->delete();
                }
                // Događaj bez organizatora redovno ne ide na odobrenje; status se postavlja direktno.
                $event->forceFill(['status' => $status, 'manifestation_id' => $target->id])->save();

                $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk()
                    ->assertSee(ModeratorManifestationPeriodGuard::MESSAGE);
                $this->assertRejected($target, $this->period([5, 50]));
                $this->assertPeriod($target, [5, 15]);
            }
        }
    }

    #[DataProvider('nonLockingStatuses')]
    public function test_other_foreign_statuses_do_not_protect_period(string $status): void
    {
        $target = $this->manifestation('Cilj', $this->orgA, self::DRAFT, [], [5, 15]);
        foreach ([$this->orgB, null] as $owner) {
            $this->attach($this->event('Tajni dogadjaj', $owner, $status, self::HIDDEN_DAY), $target);
        }
        $hidden = ! in_array($status, CulturalEventEntry::PUBLICLY_VISIBLE_STATUSES, true);

        $page = $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk()
            ->assertSee('name="period_start"', false)
            ->assertDontSee(ModeratorManifestationPeriodGuard::MESSAGE);
        if ($hidden) {
            $this->assertNoLeak($page->getContent());
            $page->assertSee('Ostali povezani događaji kojima upravlja urednik: 2');
        }

        $this->update($target, $this->period([5, 50]))->assertSessionHasNoErrors();
        $this->assertPeriod($target, [5, 50]);
        $this->update($target, ['period_start' => '', 'period_end' => ''])->assertSessionHasNoErrors();
        $this->assertPeriod($target, null);
        $this->assertSame(2, $target->events()->count());
    }

    #[DataProvider('periods')]
    public function test_other_changes_succeed_with_unchanged_period(?array $period): void
    {
        $target = $this->protectedManifestation($period);
        $events = json_encode(DB::table('cultural_event_entries')->orderBy('id')->get());
        $activityBefore = CulturalActivityRecord::query()->count();
        $same = $period ? $this->period($period) : ['period_start' => '', 'period_end' => ''];

        $this->update($target, $same + [
            'naziv' => 'Novi naziv',
            'opis' => 'Novi opis',
            'web_stranica' => 'https://example.com/novo',
            'cover_file' => $this->uploadJpeg(),
        ])->assertRedirect($this->editUrl($target))->assertSessionHasNoErrors();

        $this->update($target, ['opis' => 'Bez polja perioda'])->assertSessionHasNoErrors();

        $fresh = $target->fresh();
        $this->assertSame('Novi naziv', $fresh->naziv);
        $this->assertSame('Bez polja perioda', $fresh->opis);
        $this->assertSame('https://example.com/novo', $fresh->web_stranica);
        $this->assertNotNull($fresh->cover_media_id);
        $this->assertSame($this->modA->id, $fresh->last_modified_by);
        $this->assertPeriod($target, $period);
        $this->assertSame($events, json_encode(DB::table('cultural_event_entries')->orderBy('id')->get()));

        $this->assertSame($activityBefore + 2, CulturalActivityRecord::query()->count());
        foreach (['mf.cover.change', 'mf.webinfo.change'] as $type) {
            $this->assertSame(1, CulturalActivityRecord::query()->where('event_type', $type)->where('target_id', $target->id)->count());
        }
    }

    #[DataProvider('periods')]
    public function test_interface_disables_protected_period(?array $period): void
    {
        $target = $this->protectedManifestation($period);

        $page = $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk()
            ->assertSee(ModeratorManifestationPeriodGuard::MESSAGE)
            ->assertDontSee('name="period_start"', false)
            ->assertDontSee('name="period_end"', false)
            ->assertSee('name="naziv"', false);
        $this->assertSame(2, preg_match_all('/id="period_(start|end)"[^>]*\sdisabled/', $page->getContent()));
        $this->assertNoLeak($page->getContent());

        $this->actingAs($this->editor)->get(route('cultural-manifestations.edit', $target))->assertOk()
            ->assertSee('name="period_start"', false)
            ->assertDontSee(ModeratorManifestationPeriodGuard::MESSAGE);
    }

    public function test_editor_keeps_period_changes_under_existing_rules(): void
    {
        $target = $this->protectedManifestation([5, 15]);
        $edit = fn (CulturalManifestation $m, array $data) => $this->actingAs($this->editor)
            ->put(route('cultural-manifestations.update', $m), $data);

        $edit($target, $this->period([5, 50]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertPeriod($target, [5, 50]);
        $edit($target, ['period_start' => '', 'period_end' => ''])->assertSessionHasNoErrors();
        $this->assertPeriod($target, null);
        $edit($target, $this->period([5, 15]))->assertSessionHasNoErrors();
        $this->assertPeriod($target, [5, 15]);
        $edit($target, $this->period([20, 10]))->assertSessionHasErrors('period_start');

        $published = $this->manifestation('Objavljena', $this->orgA, CulturalManifestation::STATUS_PUBLISHED, [
            $this->event('Javni', $this->orgA, CulturalEventEntry::STATUS_PUBLISHED),
            $this->event('Tajni', $this->orgB, CulturalEventEntry::STATUS_DRAFT, 12),
        ], [5, 15]);
        $edit($published, $this->period([5, 11]))->assertSessionHasErrors('domain');
        $this->assertPeriod($published, [5, 15]);
        $edit($published, $this->period([5, 20]))->assertSessionHasNoErrors();
        $this->assertPeriod($published, [5, 20]);
    }

    public function test_dual_role_account_is_limited_on_moderator_route(): void
    {
        $this->grant($this->editor, $this->orgA);
        $target = $this->protectedManifestation([5, 15]);
        $this->actingAs($this->editor)
            ->post(route('cultural-moderator-context.update'), ['organizer_id' => $this->orgA->id]);

        $this->actingAs($this->editor)
            ->put(route('cultural-moderator-manifestations.update', $target), $this->period([5, 50]))
            ->assertSessionHasErrors(['domain' => ModeratorManifestationPeriodGuard::MESSAGE]);
        $this->assertPeriod($target, [5, 15]);
    }

    public function test_moderator_changes_period_without_foreign_non_public_links(): void
    {
        $target = $this->manifestation('Cilj', $this->orgA, self::DRAFT, [
            $this->event('Moj nacrt', $this->orgA, CulturalEventEntry::STATUS_DRAFT, 30),
            $this->event('Moj na odobrenju', $this->orgA, CulturalEventEntry::STATUS_PENDING_APPROVAL, 30),
            $this->event('Tuđi javni', $this->orgB, CulturalEventEntry::STATUS_PUBLISHED),
            $this->event('Platformski javni', null, CulturalEventEntry::STATUS_PUBLISHED),
        ]);
        $this->attach($this->event('Tuđi otkazani', $this->orgB, CulturalEventEntry::STATUS_CANCELLED), $target);
        $this->event('Nepovezani tuđi', $this->orgB);

        $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk()
            ->assertSee('name="period_start"', false)
            ->assertDontSee(ModeratorManifestationPeriodGuard::MESSAGE);

        $this->update($target, $this->period([5, 15]))->assertSessionHasNoErrors();
        $this->assertPeriod($target, [5, 15]);
        $this->update($target, $this->period([5, 35]))->assertSessionHasNoErrors();
        $this->assertPeriod($target, [5, 35]);
        $this->update($target, ['period_start' => '', 'period_end' => ''])->assertSessionHasNoErrors();
        $this->assertPeriod($target, null);

        $hidden = $this->event('Tajni', $this->orgB);
        $this->writer->linkEvent($target->fresh(), $hidden->id, $this->editor);
        $this->assertRejected($target, $this->period([5, 15]));
        $this->writer->unlinkEvent($target->fresh(), $hidden->id, $this->editor);
        $this->update($target, $this->period([5, 15]))->assertSessionHasNoErrors();
        $this->assertPeriod($target, [5, 15]);
    }

    private function protectedManifestation(?array $period, string $status = self::DRAFT): CulturalManifestation
    {
        return $this->manifestation('Cilj', $this->orgA, $status, [
            $this->event('Moj', $this->orgA, CulturalEventEntry::STATUS_PUBLISHED),
            $this->event('Tajni dogadjaj', $this->orgB, CulturalEventEntry::STATUS_DRAFT, self::HIDDEN_DAY),
        ], $period, $this->modA);
    }

    private function period(array $offsets): array
    {
        return ['period_start' => $this->day($offsets[0]), 'period_end' => $this->day($offsets[1])];
    }

    private function editUrl(CulturalManifestation $target): string
    {
        return route('cultural-moderator-manifestations.edit', $target);
    }

    private function update(CulturalManifestation $target, array $data): TestResponse
    {
        return $this->actingAs($this->modA)->from($this->editUrl($target))
            ->put(route('cultural-moderator-manifestations.update', $target), $data);
    }

    private function assertRejected(CulturalManifestation $target, array $data): TestResponse
    {
        return $this->update($target, $data)
            ->assertRedirect($this->editUrl($target))
            ->assertSessionHasErrors(['domain' => ModeratorManifestationPeriodGuard::MESSAGE]);
    }

    private function assertPeriod(CulturalManifestation $target, ?array $period): void
    {
        $fresh = $target->fresh();
        $this->assertSame(
            $period ? array_values($this->period($period)) : [null, null],
            [$fresh->period_start?->toDateString(), $fresh->period_end?->toDateString()]
        );
    }

    private function assertNoLeak(string $content): void
    {
        foreach (['Tajni dogadjaj', 'Beta Organizator', $this->day(self::HIDDEN_DAY), now()->addDays(self::HIDDEN_DAY)->format('d.m.Y')] as $secret) {
            $this->assertStringNotContainsString($secret, $content);
        }
    }

    private function snapshot(): array
    {
        $state = [];
        foreach (['cultural_event_entries', 'cultural_manifestations', 'cultural_occurrences', 'cultural_activity_records', (new CulturalMedia)->getTable()] as $table) {
            $state[$table] = json_encode(DB::table($table)->orderBy('id')->get());
        }
        $state['files'] = Storage::disk('public')->allFiles();

        return $state;
    }
}
