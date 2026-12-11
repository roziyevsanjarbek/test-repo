<?php

namespace Tests\Feature\Internal;

use App\Models\Conversation;
use App\Support\Chat\ChatOwnership;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Which project keeps each kind of conversation after the split (internal-api.md §3.2). */
class ChatOwnershipTest extends TestCase
{
    use DatabaseTransactions;

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'api');
    }

    /** @param  list<array{0: string, 1: int}>  $participants */
    private function conversation(string $type, array $creator, array $participants): Conversation
    {
        $conversation = Conversation::query()->create([
            'type' => $type,
            'creator_type' => $creator[0],
            'creator_id' => $creator[1],
            'status' => 'open',
        ]);
        foreach ($participants as [$participantType, $id]) {
            $conversation->participants()->create(['participant_type' => $participantType, 'participant_id' => $id, 'joined_at' => now()]);
        }

        return $conversation;
    }

    public function test_each_kind_of_conversation_has_its_owner(): void
    {
        $driverSupport = $this->conversation('support', ['driver', 900001], [['driver', 900001], ['admin', 900002]]);
        $unclaimedDriverSupport = $this->conversation('support', ['driver', 900003], [['driver', 900003]]);
        $driverCarrier = $this->conversation('private', ['driver', 900001], [['driver', 900001], ['carrier', 900004]]);
        $carrierSupport = $this->conversation('support', ['carrier', 900004], [['carrier', 900004]]);
        $carrierLeftGroup = $this->conversation('group', ['carrier', 900004], [['driver', 900001]]);
        $driverDriver = $this->conversation('private', ['driver', 900001], [['driver', 900001], ['driver', 900005]]);

        $expected = [
            [$driverSupport, ChatOwnership::IZIDRIVER],
            [$unclaimedDriverSupport, ChatOwnership::IZIDRIVER],
            [$driverCarrier, ChatOwnership::IZICARRIER],
            [$carrierSupport, ChatOwnership::IZICARRIER],
            [$carrierLeftGroup, ChatOwnership::IZICARRIER],
            [$driverDriver, ChatOwnership::IZIDRIVER],
        ];

        foreach ($expected as [$conversation, $owner]) {
            $this->assertSame($owner, $conversation->owner(), "conversation {$conversation->type} #{$conversation->id}");
            $this->assertSame($owner, $conversation->load('participants')->owner());
        }

        $ids = collect($expected)->map(fn ($row) => $row[0]->id);
        $owned = fn (string $owner) => Conversation::query()->whereIn('id', $ids)->ownedBy($owner)->orderBy('id')->pluck('id')->all();

        $this->assertSame([$driverSupport->id, $unclaimedDriverSupport->id, $driverDriver->id], $owned(ChatOwnership::IZIDRIVER));
        $this->assertSame([$driverCarrier->id, $carrierSupport->id, $carrierLeftGroup->id], $owned(ChatOwnership::IZICARRIER));
    }

    public function test_a_new_conversation_goes_where_its_participants_say(): void
    {
        $this->assertSame(ChatOwnership::IZICARRIER, ChatOwnership::forParticipants(['driver', 'carrier']));
        $this->assertSame(ChatOwnership::IZIDRIVER, ChatOwnership::forParticipants(['driver', 'admin']));
        $this->assertSame(ChatOwnership::IZIDRIVER, ChatOwnership::forParticipants(['driver', 'driver']));
    }
}
