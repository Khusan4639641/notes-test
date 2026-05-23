<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_notes_routes_require_authentication(): void
    {
        $this->get('/notes')->assertRedirect('/login');
        $this->get('/notes/create')->assertRedirect('/login');
        $this->withSession(['_token' => 'testing-token'])
            ->post('/notes', ['_token' => 'testing-token'])
            ->assertRedirect('/login');
    }

    public function test_user_sees_only_their_notes_with_pinned_notes_first_and_can_search_by_title(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $older = $user->notes()->create(['title' => 'Older memo', 'color' => '#6366f1']);
        $newer = $user->notes()->create(['title' => 'Newest memo', 'color' => '#22c55e']);
        $pinned = $user->notes()->create(['title' => 'Pinned finding', 'color' => '#f97316', 'is_pinned' => true]);
        $otherUser->notes()->create(['title' => 'Private other note', 'color' => '#ec4899']);

        $older->forceFill(['created_at' => now()->subDays(3), 'updated_at' => now()->subDays(3)])->saveQuietly();
        $newer->forceFill(['created_at' => now(), 'updated_at' => now()])->saveQuietly();
        $pinned->forceFill(['created_at' => now()->subWeek(), 'updated_at' => now()->subWeek()])->saveQuietly();

        $this->actingAs($user)
            ->get('/notes')
            ->assertOk()
            ->assertSeeInOrder(['Pinned finding', 'Newest memo', 'Older memo'])
            ->assertDontSee('Private other note');

        $this->actingAs($user)
            ->get('/notes?q=Newest')
            ->assertOk()
            ->assertSee('Newest memo')
            ->assertDontSee('Older memo')
            ->assertDontSee('Pinned finding');
    }

    public function test_user_can_create_update_toggle_status_pin_and_delete_their_note(): void
    {
        $user = User::factory()->create();
        $deadline = now()->addDays(2)->toDateString();
        $updatedDeadline = now()->addDays(5)->toDateString();

        $this->actingAs($user)
            ->withSession(['_token' => 'testing-token'])
            ->post('/notes', [
                '_token' => 'testing-token',
                'title' => 'Project handoff',
                'content' => 'Review the release checklist.',
                'color' => '#06b6d4',
                'deadline_at' => $deadline,
            ])
            ->assertRedirect('/notes')
            ->assertSessionHas('success');

        $note = $user->notes()->sole();

        $this->assertSame($deadline, $note->deadline_at?->toDateString());
        $this->assertFalse($note->is_done);

        $this->actingAs($user)
            ->withSession(['_token' => 'testing-token'])
            ->post(route('notes.update', $note), [
                '_token' => 'testing-token',
                'title' => 'Updated handoff',
                'content' => null,
                'color' => '#ef4444',
                'deadline_at' => $updatedDeadline,
                'is_done' => '1',
            ])
            ->assertRedirect('/notes');

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'title' => 'Updated handoff',
            'color' => '#ef4444',
        ]);
        $note->refresh();
        $this->assertSame($updatedDeadline, $note->deadline_at?->toDateString());
        $this->assertTrue($note->is_done);

        $this->actingAs($user)
            ->withSession(['_token' => 'testing-token'])
            ->withHeader('X-CSRF-TOKEN', 'testing-token')
            ->postJson(route('notes.toggle-pin', $note))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_pinned' => true,
            ]);

        $this->actingAs($user)
            ->withSession(['_token' => 'testing-token'])
            ->withHeader('X-CSRF-TOKEN', 'testing-token')
            ->postJson(route('notes.toggle-done', $note))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_done' => false,
            ]);

        $this->actingAs($user)
            ->withSession(['_token' => 'testing-token'])
            ->withHeader('X-CSRF-TOKEN', 'testing-token')
            ->postJson(route('notes.toggle-done', $note))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_done' => true,
            ]);

        $this->actingAs($user)
            ->withSession(['_token' => 'testing-token'])
            ->post(route('notes.destroy', $note), ['_token' => 'testing-token'])
            ->assertRedirect('/notes');

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_user_cannot_manage_another_users_note(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $note = $owner->notes()->create(['title' => 'Owner only', 'color' => '#6366f1']);

        $this->actingAs($otherUser)->get(route('notes.edit', $note))->assertNotFound();
        $this->actingAs($otherUser)
            ->withSession(['_token' => 'testing-token'])
            ->post(route('notes.update', $note), [
                '_token' => 'testing-token',
                'title' => 'Tampered',
                'color' => '#6366f1',
            ])
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->withSession(['_token' => 'testing-token'])
            ->post(route('notes.destroy', $note), ['_token' => 'testing-token'])
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->withSession(['_token' => 'testing-token'])
            ->withHeader('X-CSRF-TOKEN', 'testing-token')
            ->postJson(route('notes.toggle-pin', $note))
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->withSession(['_token' => 'testing-token'])
            ->withHeader('X-CSRF-TOKEN', 'testing-token')
            ->postJson(route('notes.toggle-done', $note))
            ->assertNotFound();

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'title' => 'Owner only',
            'is_pinned' => false,
            'is_done' => false,
        ]);
    }

    public function test_index_displays_deadline_status_and_overdue_warning(): void
    {
        $user = User::factory()->create();
        $overdue = now()->subDay()->toDateString();

        $user->notes()->create([
            'title' => 'Missed deadline',
            'color' => '#ef4444',
            'deadline_at' => $overdue,
        ]);
        $user->notes()->create([
            'title' => 'Finished work',
            'color' => '#22c55e',
            'is_done' => true,
        ]);

        $this->actingAs($user)
            ->get('/notes')
            ->assertOk()
            ->assertSee("Deadline: {$overdue}")
            ->assertSee('Overdue')
            ->assertSee('In progress')
            ->assertSee('Done');
    }

    public function test_index_paginates_twenty_notes_per_page(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 21) as $number) {
            $user->notes()->create([
                'title' => "Note {$number}",
                'color' => '#6366f1',
            ]);
        }

        $this->actingAs($user)
            ->get('/notes')
            ->assertOk()
            ->assertViewHas('notes', fn ($notes) => $notes->perPage() === 20 && $notes->total() === 21);
    }
}
