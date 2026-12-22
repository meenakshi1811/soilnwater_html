<?php

namespace App\Services;

use App\Events\Discussion\TopicCreated;
use App\Models\DiscussionTopic;
use App\Models\EduDonation;
use App\Models\EduListingChat;
use App\Models\InstituteMaterial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Edu Exchange "Platform Chat" over the Community Chat widget: a member interested in a listing
 * chats with its lister in a private two-person chat group (only the two of them can see it), with
 * one conversation inside, opened straight away in the widget. A chat is deleted, with all its
 * messages and files, EduListingChat::CHAT_DAYS days after it starts.
 */
class EduListingChatService
{
    public function __construct(private readonly DiscussionReadService $readService) {}

    /**
     * The buyer's chat about the listing: the one already open, or a new one. Returns the
     * conversation (topic) to open in the widget.
     */
    public function open(EduDonation|InstituteMaterial $listing, User $buyer): DiscussionTopic
    {
        // (a member's listing, or a school's / book seller's item)
        $column = $listing instanceof EduDonation ? 'edu_donation_id' : 'institute_material_id';

        // (now and then, so expired chats go even where the daily task is not set up)
        if (random_int(1, 20) === 1) {
            $this->purgeExpired(25);
        }

        $existing = EduListingChat::query()
            ->where($column, $listing->id)
            ->where('buyer_id', $buyer->id)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
        if ($existing && ($topic = $existing->topic()->first()) && $existing->groupTopic()->exists()) {
            return $topic;
        }

        $lister = $listing->chatLister();
        abort_unless($lister, 404);
        $expiresAt = now()->addDays(EduListingChat::CHAT_DAYS);
        $buyerName = $buyer->full_name ?: $buyer->name ?: 'A member';

        [$group, $topic] = DB::transaction(function () use ($listing, $column, $buyer, $lister, $expiresAt): array {
            // The private group: the buyer and the lister only (added directly: the lister chose
            // Platform Chat, so no invitation to accept)
            $group = DiscussionTopic::query()->create([
                'user_id' => $buyer->id,
                'title' => Str::limit('Edu Exchange: '.$listing->title, 195, '…'),
                'is_group' => true,
                'body' => 'Private chat about the Edu Exchange listing "'.$listing->title.'". '
                    .'Deleted automatically on '.$expiresAt->format('d M Y').'.',
            ]);
            $group->syncGroupMembers($buyer, [$lister->id]);

            // The conversation, starting with the buyer's first message
            $topic = DiscussionTopic::query()->create([
                'user_id' => $buyer->id,
                'title' => Str::limit($listing->title, 195, '…'),
                'is_group' => false,
                'parent_topic_id' => $group->id,
                'body' => 'Hi! I am interested in your listing "'.$listing->title.'" ('.$listing->publicUrl().').',
            ]);

            EduListingChat::query()->create([
                $column => $listing->id,
                'buyer_id' => $buyer->id,
                'lister_id' => $lister->id,
                'group_topic_id' => $group->id,
                'topic_id' => $topic->id,
                'expires_at' => $expiresAt,
            ]);

            return [$group, $topic];
        });

        $this->readService->markAsRead($buyer, $group);
        $this->readService->markAsRead($buyer, $topic);

        try {
            $group->load(['user', 'members'])->loadCount(['members', 'children']);
            TopicCreated::dispatch($group);
        } catch (\Throwable $e) {
            // (live updates are a nicety: the chat works without them)
            Log::warning('Edu Exchange chat: broadcast failed', ['topic_id' => $group->id, 'error' => $e->getMessage()]);
        }

        PortalNotificationService::notifyUser(
            $lister,
            'New chat about your listing',
            $buyerName.' wants to chat about "'.$listing->title.'". Open Community Chat to reply.',
            route('discussions.messenger', $topic),
            'engagement'
        );

        return $topic;
    }

    /** Deletes chats past their 30 days (messages, files, the group): how many went */
    public function purgeExpired(int $limit = 500): int
    {
        $deleted = 0;

        EduListingChat::query()
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->each(function (EduListingChat $chat) use (&$deleted): void {
                try {
                    $this->deleteCompletely($chat);
                    $deleted++;
                } catch (\Throwable $e) {
                    Log::error('Edu Exchange chat: could not delete an expired chat', ['chat_id' => $chat->id, 'error' => $e->getMessage()]);
                }
            });

        return $deleted;
    }

    /** Deletes a chat for good: its private group, every conversation in it, and the chat */
    public function deleteCompletely(EduListingChat $chat): void
    {
        $group = DiscussionTopic::withTrashed()->find($chat->group_topic_id);
        if ($group && ! $group->trashed()) {
            $group->deleteGroupCompletely();
        }
        DiscussionTopic::withTrashed()->whereKey($chat->topic_id)->forceDelete();
        if ($group) {
            DiscussionTopic::withTrashed()->where('parent_topic_id', $group->id)->forceDelete();
            $group->forceDelete();
        }
        $chat->delete();
    }
}
