<?php

namespace Tests\Feature\Planning;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Commentaire libre d'une opération (spécification 002, section 16 : LG1 à
 * LG4), côté serveur : CO-1, CO-3 à CO-6.
 */
class OperationCommentTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * Lundi 4 janvier 2027, matin.
     */
    private const MONDAY = 19726;

    private Operation $operation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->accountWithRole(Role::User));
        $this->operation = Operation::factory()
            ->for(ManufacturingOrder::factory()->create(['number' => 'OF-12']))
            ->for(OperationType::factory()->create(['name' => 'Usinage']))
            ->between(self::MONDAY, self::MONDAY + 2)
            ->create();
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function save(array $body, int $version = 1): TestResponse
    {
        return $this->putJson(route('planning.operations.update', $this->operation), [
            'start' => self::MONDAY, 'end' => self::MONDAY + 2, 'version' => $version, ...$body,
        ]);
    }

    /**
     * CO-1 : enregistré, relu avec la fenêtre, puis retiré.
     */
    public function test_co1_comment_is_saved_read_back_and_removed(): void
    {
        $this->getJson(route('planning.window'))->assertOk();
        $this->save(['comment' => "  Nécessite 4 personnes\r\net le pont  "])
            ->assertOk()
            ->assertJsonPath('operation.comment', "Nécessite 4 personnes\net le pont")
            ->assertJsonPath('operation.version', 2);

        $this->getJson(route('planning.window', ['start' => self::MONDAY]))
            ->assertOk()
            ->assertJsonPath('operations.0.comment', "Nécessite 4 personnes\net le pont");

        $this->save(['comment' => " \n "], 2)
            ->assertOk()
            ->assertJsonPath('operation.comment', null)
            ->assertJsonPath('operation.version', 3);
        $this->assertNull($this->operation->fresh()->comment);
    }

    /**
     * CO-1 : champ absent (étirement, déplacement), commentaire inchangé ;
     * une opération créée n'en a pas.
     */
    public function test_co1_comment_is_optional_and_kept_when_absent(): void
    {
        $this->operation->update(['comment' => '4 personnes']);

        $this->save(['end' => self::MONDAY + 4])->assertOk()->assertJsonPath('operation.comment', '4 personnes');

        $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->operation->manufacturing_order_id,
            'operation_type_id' => $this->operation->operation_type_id,
            'start' => self::MONDAY,
        ])->assertCreated()->assertJsonPath('operation.comment', null);
    }

    /**
     * CO-3 : 500 caractères, et non 500 octets ; un saut de ligne Windows
     * compte pour un seul.
     */
    public function test_co3_accepts_up_to_500_characters(): void
    {
        $longest = str_repeat('é', 498)."\n👷";

        $this->save(['comment' => str_replace("\n", "\r\n", $longest)])->assertOk();
        $this->assertSame($longest, $this->operation->fresh()->comment);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidComments(): array
    {
        return [
            '501 caractères' => [str_repeat('a', 501)],
            'caractère de contrôle' => ["a\x07b"],
            'tableau' => [['a']],
            'nombre' => [12],
        ];
    }

    #[DataProvider('invalidComments')]
    public function test_co3_refuses_invalid_comments(mixed $comment): void
    {
        $this->save(['comment' => $comment, 'end' => self::MONDAY + 4])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('comment');

        $this->assertSame(1, $this->operation->fresh()->version);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * CO-4 : texte brut en base, balises échappées dans la réponse envoyée.
     */
    public function test_co4_markup_is_stored_as_text_and_escaped_in_responses(): void
    {
        $markup = '<script>alert("x")</script> & \'suite\'';
        $response = $this->save(['comment' => $markup])->assertOk()->assertJsonPath('operation.comment', $markup);

        $this->assertSame($markup, $this->operation->fresh()->comment);

        $responses = [
            $response,
            $this->getJson(route('planning.window', ['start' => self::MONDAY]))->assertOk()->assertJsonPath('operations.0.comment', $markup),
            $this->save(['comment' => 'Autre'])->assertConflict()->assertJsonPath('operation.comment', $markup),
        ];

        foreach ($responses as $escaped) {
            $this->assertStringNotContainsString('<', $escaped->getContent());
            $this->assertStringContainsString('\u003Cscript\u003E', $escaped->getContent());
        }
    }

    /**
     * CO-5 : le journal dit que le commentaire a changé, jamais son texte,
     * à l'ajout, à la modification, au retrait et à la suppression.
     */
    public function test_co5_journal_never_holds_the_comment_text(): void
    {
        $this->save(['comment' => 'Demander à Durand'])->assertOk();
        $this->save(['comment' => 'Demander à Martin'], 2)->assertOk();
        $this->save(['comment' => ''], 3)->assertOk();
        $this->save(['comment' => 'Voir Durand'], 4)->assertOk();
        $this->deleteJson(route('planning.operations.destroy', $this->operation), ['version' => 5])->assertOk();

        $entries = AuditLog::query()->orderBy('id')->get();
        $this->assertCount(5, $entries);

        foreach ($entries->take(4) as $entry) {
            $this->assertSame(AuditEvent::OperationUpdated, $entry->event);
            $this->assertEquals([
                'id' => $this->operation->id, 'manufacturing_order_number' => 'OF-12', 'operation_type' => 'Usinage',
                'period' => 'du lun. 4 janv. 2027 matin au lun. 4 janv. 2027 après-midi', 'comment' => 'changed',
            ], $entry->metadata);
        }

        $this->assertStringNotContainsString('Durand', $entries->toJson());
        $this->assertStringNotContainsString('Martin', $entries->toJson());

        $this->actingAsConfirmed($this->accountWithRole(Role::Admin))
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee('Commentaire : modifié')
            ->assertDontSee('Durand');
    }

    /**
     * CO-5 : même commentaire, ni nouvelle version ni entrée ; période seule
     * modifiée, commentaire non signalé.
     */
    public function test_co5_unchanged_comment_is_not_journaled(): void
    {
        $this->operation->update(['comment' => '4 personnes']);

        $this->save(['comment' => '4 personnes'])->assertOk()->assertJsonPath('operation.version', 1);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->save(['comment' => '4 personnes', 'end' => self::MONDAY + 4])->assertOk();
        $this->assertArrayNotHasKey('comment', AuditLog::query()->sole()->metadata);
    }

    /**
     * CO-6 : commentaire modifié entre-temps, refus avec les valeurs
     * actuelles.
     */
    public function test_co6_stale_comment_is_refused_with_the_current_one(): void
    {
        $this->save(['comment' => 'Premier'])->assertOk();

        $this->save(['comment' => 'Second'])
            ->assertConflict()
            ->assertJsonPath('code', 'stale')
            ->assertJsonPath('operation.comment', 'Premier');
        $this->assertSame('Premier', $this->operation->fresh()->comment);
    }
}
