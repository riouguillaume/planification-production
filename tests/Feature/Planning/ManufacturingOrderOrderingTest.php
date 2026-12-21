<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Exceptions\ManufacturingOrderMissing;
use App\Exceptions\ManufacturingOrderOrderChanged;
use App\Http\Requests\Planning\MoveManufacturingOrderRequest;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Services\Planning\ManufacturingOrderPositions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Ordre manuel des lignes d'OF (spécification 002, lot C, E2 quinquies ;
 * conception, § 2.3 et § 3.3) : C-21, C-22 (côté serveur), C-24, C-25,
 * C-26 (l'ordre ne change pas la version), QC31 (pas de journal).
 */
class ManufacturingOrderOrderingTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
    }

    /**
     * OF créés avec les positions données, dans l'ordre des clés.
     *
     * @param  array<string, int>  $positions  numéro => position
     * @return array<string, ManufacturingOrder>
     */
    private function orders(array $positions): array
    {
        $orders = [];
        foreach ($positions as $number => $position) {
            $orders[$number] = ManufacturingOrder::factory()->create(['number' => $number, 'position' => $position]);
        }

        return $orders;
    }

    private function move(ManufacturingOrder $order, ManufacturingOrder|int $anchor, string $placement, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)->putJson(route('planning.orders.move', $order), [
            'anchor_id' => $anchor instanceof ManufacturingOrder ? $anchor->id : $anchor,
            'placement' => $placement,
        ]);
    }

    /**
     * Numéros dans l'ordre enregistré (position, puis identifiant).
     *
     * @return list<string>
     */
    private function storedNumbers(): array
    {
        return ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all();
    }

    /**
     * @return array<string, int>
     */
    private function storedPositions(): array
    {
        return ManufacturingOrder::query()->inDisplayOrder()->pluck('position', 'number')->all();
    }

    /**
     * Ordre complet attendu dans la réponse : [{id, position}, …].
     *
     * @return list<array{id: int, position: int}>
     */
    private function expectedResponseOrder(): array
    {
        return ManufacturingOrder::query()->inDisplayOrder()->get(['id', 'position'])
            ->map(fn (ManufacturingOrder $order): array => ['id' => $order->id, 'position' => $order->position])
            ->all();
    }

    /**
     * C-21 : déplacer un OF entre deux voisins : un seul OF change de
     * position (milieu entier) ; la réponse porte l'ordre complet ; la
     * version ne change pas (C-26) et rien n'est journalisé (QC31).
     */
    public function test_c21_move_between_two_neighbours_takes_the_middle_position(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048, 'OF-C' => 3072]);

        $response = $this->move($o['OF-C'], $o['OF-A'], 'after')->assertOk();

        $this->assertSame(['OF-A' => 1024, 'OF-C' => 1536, 'OF-B' => 2048], $this->storedPositions());
        $response->assertExactJson(['manufacturing_orders' => $this->expectedResponseOrder()]);
        $this->assertSame([1, 1, 1], ManufacturingOrder::query()->pluck('version')->all());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * C-21 : en tête et en fin de liste, la position est celle de l'ancre
     * moins ou plus un écart ; l'ordre est retrouvé à la lecture de la
     * fenêtre (rechargement de la page).
     */
    public function test_c21_move_to_the_top_and_to_the_bottom_is_kept_after_reload(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048, 'OF-C' => 3072]);

        $this->move($o['OF-C'], $o['OF-A'], 'before')->assertOk();
        $this->assertSame(['OF-C' => 0, 'OF-A' => 1024, 'OF-B' => 2048], $this->storedPositions());

        $this->move($o['OF-A'], $o['OF-B'], 'after')->assertOk();
        $this->assertSame(['OF-C' => 0, 'OF-B' => 2048, 'OF-A' => 3072], $this->storedPositions());

        $ids = collect($this->actingAs($this->user)->getJson(route('planning.window'))->assertOk()
            ->json('manufacturing_orders'))->pluck('number')->all();
        $this->assertSame(['OF-C', 'OF-B', 'OF-A'], $ids);
    }

    /**
     * Écart épuisé (positions consécutives) : tout l'ordre est renuméroté
     * (k × 1 024) dans la même transaction, l'OF déplacé à sa place.
     */
    public function test_move_renumbers_the_whole_order_when_the_gap_is_exhausted(): void
    {
        $o = $this->orders(['OF-A' => 1, 'OF-B' => 2, 'OF-C' => 3, 'OF-D' => 4]);

        $response = $this->move($o['OF-D'], $o['OF-B'], 'before')->assertOk();

        $this->assertSame(['OF-A' => 1024, 'OF-D' => 2048, 'OF-B' => 3072, 'OF-C' => 4096], $this->storedPositions());
        $response->assertExactJson(['manufacturing_orders' => $this->expectedResponseOrder()]);
        $this->assertSame([1, 1, 1, 1], ManufacturingOrder::query()->pluck('version')->all());
    }

    /**
     * Positions égales (départagées par identifiant) : pas d'écart, la
     * renumérotation conserve l'ordre affiché.
     */
    public function test_move_between_equal_positions_renumbers(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 1024, 'OF-C' => 2048]);

        $this->move($o['OF-C'], $o['OF-A'], 'after')->assertOk();

        $this->assertSame(['OF-A' => 1024, 'OF-C' => 2048, 'OF-B' => 3072], $this->storedPositions());
    }

    /**
     * Un OF déjà à la place demandée : rien n'est écrit, la réponse porte
     * l'ordre inchangé.
     */
    public function test_move_to_the_current_place_writes_nothing(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048, 'OF-C' => 3072]);

        $this->move($o['OF-B'], $o['OF-A'], 'after')->assertOk()
            ->assertExactJson(['manufacturing_orders' => $this->expectedResponseOrder()]);
        $this->move($o['OF-B'], $o['OF-C'], 'before')->assertOk();

        $this->assertSame(['OF-A' => 1024, 'OF-B' => 2048, 'OF-C' => 3072], $this->storedPositions());
    }

    /**
     * QC21, C-22 : le client désigne la ligne affichée voisine ; un OF
     * terminé (masqué par le filtre) entre les deux est ignoré, et une ancre
     * terminée est acceptée (le serveur ne connaît pas le filtre).
     */
    public function test_c22_completed_orders_can_be_skipped_or_used_as_anchor(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048, 'OF-C' => 3072]);
        $o['OF-B']->forceFill(['completed_at' => now()])->save();

        // « Monter » OF-C quand OF-B est masqué : ancre OF-A, avant.
        $this->move($o['OF-C'], $o['OF-A'], 'before')->assertOk();
        $this->assertSame(['OF-C', 'OF-A', 'OF-B'], $this->storedNumbers());

        // Ancre terminée.
        $this->move($o['OF-C'], $o['OF-B'], 'after')->assertOk();
        $this->assertSame(['OF-A', 'OF-B', 'OF-C'], $this->storedNumbers());
    }

    /**
     * C-25 : deux utilisateurs partent du même affichage (A, B, C, D) ; le
     * premier monte D en tête, le second, sans actualiser, place A après B :
     * les deux déplacements sont conservés.
     */
    public function test_c25_two_moves_from_the_same_display_are_both_kept(): void
    {
        $second = $this->accountWithRole(Role::User);
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048, 'OF-C' => 3072, 'OF-D' => 4096]);

        $this->move($o['OF-D'], $o['OF-A'], 'before')->assertOk();
        $this->move($o['OF-A'], $o['OF-B'], 'after', $second)->assertOk();

        $this->assertSame(['OF-D', 'OF-B', 'OF-A', 'OF-C'], $this->storedNumbers());
    }

    /**
     * C-25 : si les deux déplacent le même OF, la position du second
     * l'emporte.
     */
    public function test_c25_when_both_move_the_same_order_the_second_wins(): void
    {
        $second = $this->accountWithRole(Role::User);
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048, 'OF-C' => 3072]);

        $this->move($o['OF-B'], $o['OF-A'], 'before')->assertOk();
        $this->move($o['OF-B'], $o['OF-C'], 'after', $second)->assertOk();

        $this->assertSame(['OF-A', 'OF-C', 'OF-B'], $this->storedNumbers());
    }

    /**
     * Ancre supprimée entre-temps (§ 2.3, choix par défaut) : 409
     * « order_changed », rien n'est modifié.
     */
    public function test_move_relative_to_a_deleted_anchor_is_refused_with_409(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048]);
        $deletedId = $o['OF-B']->id;
        $o['OF-B']->delete();

        $this->move($o['OF-A'], $deletedId, 'after')
            ->assertConflict()
            ->assertExactJson(['message' => ManufacturingOrderOrderChanged::MESSAGE, 'code' => 'order_changed']);

        $this->assertSame(['OF-A' => 1024], $this->storedPositions());
    }

    /**
     * C-27 : OF déplacé supprimé entre-temps : 404 « missing », à la liaison
     * de route comme sous verrou.
     */
    public function test_c27_moving_a_deleted_order_answers_404(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048]);

        $this->actingAs($this->user)
            ->putJson(route('planning.orders.move', 999999), ['anchor_id' => $o['OF-A']->id, 'placement' => 'after'])
            ->assertNotFound()
            ->assertExactJson(['message' => ManufacturingOrderMissing::MESSAGE, 'code' => 'missing']);

        $this->expectException(ManufacturingOrderMissing::class);
        DB::transaction(fn () => app(ManufacturingOrderPositions::class)->move(999999, $o['OF-A']->id, 'after'));
    }

    /**
     * Données invalides : 422 au format Laravel, rien n'est modifié ; un OF
     * ne sert pas d'ancre à lui-même.
     */
    public function test_invalid_move_data_is_refused_with_422(): void
    {
        $o = $this->orders(['OF-A' => 1024, 'OF-B' => 2048]);

        $this->move($o['OF-A'], $o['OF-A'], 'after')
            ->assertUnprocessable()
            ->assertJsonPath('errors.anchor_id.0', MoveManufacturingOrderRequest::SELF_ANCHOR_MESSAGE);

        $invalid = [
            [[], ['anchor_id', 'placement']],
            [['anchor_id' => 'abc', 'placement' => 'after'], ['anchor_id']],
            [['anchor_id' => 0, 'placement' => 'after'], ['anchor_id']],
            [['anchor_id' => '99999999999999999999999', 'placement' => 'after'], ['anchor_id']],
            [['anchor_id' => $o['OF-B']->id, 'placement' => 'middle'], ['placement']],
            [['anchor_id' => $o['OF-B']->id, 'placement' => ['before']], ['placement']],
        ];
        foreach ($invalid as [$data, $fields]) {
            $this->actingAs($this->user)->putJson(route('planning.orders.move', $o['OF-A']), $data)
                ->assertUnprocessable()
                ->assertJsonValidationErrors($fields);
        }

        $this->assertSame(['OF-A' => 1024, 'OF-B' => 2048], $this->storedPositions());
    }

    /**
     * C-24, C-20, C-58, QC22 : rétablir le tri remet tous les OF, terminés
     * compris, dans l'ordre naturel des numéros, positions k × 1 024 ; ni
     * version ni journal.
     */
    public function test_c24_reset_restores_natural_order_including_completed_orders(): void
    {
        $o = $this->orders(['OF-0125' => 1024, 'OF-10' => 2048, 'of-3' => 3072, 'OF-2' => 4096, 'OF-4' => 5120]);
        $o['OF-10']->forceFill(['completed_at' => now()])->save();

        $response = $this->actingAs($this->user)->postJson(route('planning.order.reset'))->assertOk();

        $this->assertSame(
            ['OF-2' => 1024, 'of-3' => 2048, 'OF-4' => 3072, 'OF-10' => 4096, 'OF-0125' => 5120],
            $this->storedPositions(),
        );
        $response->assertExactJson(['manufacturing_orders' => $this->expectedResponseOrder()]);
        $this->assertSame([1, 1, 1, 1, 1], ManufacturingOrder::query()->pluck('version')->all());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * Rétablir le tri sans aucun OF : ordre vide.
     */
    public function test_reset_without_orders_returns_an_empty_order(): void
    {
        $this->actingAs($this->user)->postJson(route('planning.order.reset'))
            ->assertOk()
            ->assertExactJson(['manufacturing_orders' => []]);
    }
}
