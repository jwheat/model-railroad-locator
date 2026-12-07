<?php

namespace Tests\Feature;

use App\LayoutVisibility;
use App\Livewire\Comments;
use App\Livewire\ReactionBar;
use App\Models\Comment;
use App\Models\Layout;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CommunityInteractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_member_can_leave_a_comment(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'post',
                'commentableId' => $post->id,
            ])
            ->set('body', 'Great progress on the yard throat.')
            ->call('addComment')
            ->assertHasNoErrors()
            ->assertDispatched('comment-added')
            ->assertSet('body', '');

        $this->assertDatabaseHas('comments', [
            'commentable_type' => Post::class,
            'commentable_id' => $post->id,
            'user_id' => $user->id,
            'body' => 'Great progress on the yard throat.',
        ]);
    }

    public function test_comment_body_is_required(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'post',
                'commentableId' => $post->id,
            ])
            ->call('addComment')
            ->assertHasErrors(['body' => 'required']);
    }

    public function test_comment_form_uses_the_markdown_editor(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'post',
                'commentableId' => $post->id,
            ])
            ->assertSeeHtml('data-markdown-editor-input')
            ->assertSeeHtml('data-markdown-reset-event="comment-added"');
    }

    public function test_comment_and_reply_bodies_render_as_safe_markdown(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();
        $comment = Comment::factory()->create([
            'commentable_type' => Post::class,
            'commentable_id' => $post->id,
            'user_id' => $user->id,
            'body' => "**Great** yard throat\nsecond line <script>alert('x')</script>",
        ]);

        Comment::factory()->create([
            'commentable_type' => Post::class,
            'commentable_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => $comment->id,
            'body' => '_Thanks_ for sharing',
        ]);

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'post',
                'commentableId' => $post->id,
            ])
            ->assertSeeHtml('<strong>Great</strong>')
            ->assertSeeHtml('<em>Thanks</em>')
            ->assertSeeHtml('<br>')
            ->assertDontSeeHtml('<script>');
    }

    public function test_member_can_delete_their_own_comment(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();
        $comment = Comment::factory()->create([
            'commentable_type' => Post::class,
            'commentable_id' => $post->id,
            'user_id' => $user->id,
        ]);

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'post',
                'commentableId' => $post->id,
            ])
            ->call('deleteComment', $comment->id);

        $this->assertSoftDeleted($comment);
    }

    public function test_replies_cannot_target_a_comment_on_another_story(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();
        $otherPost = Post::factory()->create();
        $foreignComment = Comment::factory()->create([
            'commentable_type' => Post::class,
            'commentable_id' => $otherPost->id,
        ]);

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'post',
                'commentableId' => $post->id,
            ])
            ->set('body', 'This should not attach to another story.')
            ->set('replyTo', $foreignComment->id)
            ->call('addComment')
            ->assertHasErrors('replyTo');

        $this->assertDatabaseCount('comments', 1);
    }

    public function test_comments_are_rejected_when_a_story_disables_them(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['allow_comments' => false]);

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'post',
                'commentableId' => $post->id,
            ])
            ->set('body', 'Comments are closed.')
            ->call('addComment')
            ->assertForbidden();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_members_cannot_comment_on_a_private_layout_they_cannot_view(): void
    {
        $user = User::factory()->create();
        $layout = Layout::factory()->create([
            'visibility' => LayoutVisibility::Private,
        ]);

        Livewire::actingAs($user)
            ->test(Comments::class, [
                'commentableType' => 'layout',
                'commentableId' => $layout->id,
            ])
            ->set('body', 'Trying to comment on a private layout.')
            ->call('addComment')
            ->assertForbidden();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_members_cannot_react_to_a_private_layout_they_cannot_view(): void
    {
        $user = User::factory()->create();
        $layout = Layout::factory()->create([
            'visibility' => LayoutVisibility::Private,
        ]);

        Livewire::actingAs($user)
            ->test(ReactionBar::class, [
                'reactionableType' => 'layout',
                'reactionableId' => $layout->id,
            ])
            ->call('toggle', 'like')
            ->assertForbidden();

        $this->assertDatabaseCount('reactions', 0);
    }

    public function test_reaction_toggles_on_and_off(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        Livewire::actingAs($user)
            ->test(ReactionBar::class, [
                'reactionableType' => 'post',
                'reactionableId' => $post->id,
            ])
            ->call('toggle', 'like');

        $this->assertDatabaseHas('reactions', [
            'reactionable_type' => Post::class,
            'reactionable_id' => $post->id,
            'user_id' => $user->id,
            'type' => 'like',
        ]);

        Livewire::actingAs($user)
            ->test(ReactionBar::class, [
                'reactionableType' => 'post',
                'reactionableId' => $post->id,
            ])
            ->call('toggle', 'like');

        $this->assertDatabaseMissing('reactions', [
            'reactionable_type' => Post::class,
            'reactionable_id' => $post->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_a_member_can_only_hold_one_reaction_per_item(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        Livewire::actingAs($user)
            ->test(ReactionBar::class, [
                'reactionableType' => 'post',
                'reactionableId' => $post->id,
            ])
            ->call('toggle', 'like')
            ->call('toggle', 'love');

        $this->assertDatabaseCount('reactions', 1);
        $this->assertDatabaseHas('reactions', [
            'user_id' => $user->id,
            'type' => 'love',
        ]);
    }
}
