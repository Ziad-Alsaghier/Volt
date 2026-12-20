<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use App\Models\MemberCall;
use App\Models\MemberFollowup;
use App\Models\MemberNote;
use App\Models\MemberOwnerHistory;
use App\Support\SafeHtml;
use Carbon\CarbonInterface;

/**
 * One chronological feed for the member profile: calls, notes, follow-ups and
 * sales-owner hand-overs. Each source is loaded once with its relations, then merged
 * in memory - no per-row queries, no lazy loading.
 */
class MemberTimelineService
{
    /**
     * @return list<array{type: string, at: ?CarbonInterface, title: string, badge: ?string, body: ?string, actor: ?string, icon: string, color: string, meta: ?string}>
     */
    public function forMember(Member $member, int $limit = 40): array
    {
        $limit = max(1, min($limit, 200));
        $items = [];

        $calls = MemberCall::query()
            ->where('member_id', $member->id)
            ->with(['staff:id,name', 'loggedBy:id,name'])
            ->latest('called_at')
            ->latest('id')
            ->limit($limit)
            ->get();

        foreach ($calls as $call) {
            $items[] = [
                'type' => 'call',
                'at' => $call->called_at,
                'title' => (string) $call->subject,
                'badge' => $call->direction->getLabel().' · '.$call->outcome->getLabel(),
                'body' => SafeHtml::plainExcerpt($call->notes, 160) ?: null,
                'actor' => $call->loggedBy?->name ?? $call->staff?->name,
                'icon' => 'heroicon-o-phone',
                'color' => $this->color($call->outcome->getColor()),
                'meta' => $call->durationLabel(),
            ];
        }

        $notes = MemberNote::query()
            ->where('member_id', $member->id)
            ->with(['author:id,name'])
            ->latest('id')
            ->limit($limit)
            ->get();

        foreach ($notes as $note) {
            $items[] = [
                'type' => 'note',
                'at' => $note->created_at,
                'title' => (string) $note->title,
                'badge' => $note->type->getLabel(),
                'body' => SafeHtml::plainExcerpt($note->content, 160) ?: null,
                'actor' => $note->author?->name,
                'icon' => 'heroicon-o-document-text',
                'color' => 'gray',
                'meta' => $note->is_pinned ? __('notes.fields.pinned_badge') : null,
            ];
        }

        $followups = MemberFollowup::query()
            ->where('member_id', $member->id)
            ->with(['owner:id,name'])
            ->latest('id')
            ->limit($limit)
            ->get();

        foreach ($followups as $followup) {
            $items[] = [
                'type' => 'followup',
                'at' => $followup->due_at ?? $followup->created_at,
                'title' => (string) $followup->subject,
                'badge' => $followup->state->getLabel().' · '.($followup->due_at?->format('Y-m-d') ?? '—'),
                'body' => filled($followup->outcome_note) ? (string) $followup->outcome_note : null,
                'actor' => $followup->owner?->name,
                'icon' => 'heroicon-o-clock',
                'color' => $this->color($followup->state->getColor()),
                'meta' => $followup->isOverdue() ? __('followups.profile.overdue_badge') : null,
            ];
        }

        $ownerChanges = MemberOwnerHistory::query()
            ->where('member_id', $member->id)
            ->with(['fromUser:id,name', 'toUser:id,name', 'changedBy:id,name'])
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();

        foreach ($ownerChanges as $change) {
            $items[] = [
                'type' => 'owner_change',
                'at' => $change->created_at,
                'title' => __('followups.timeline.owner_change'),
                'badge' => null,
                'body' => __('followups.timeline.from_to', [
                    'from' => $change->fromUser?->name ?? __('followups.timeline.unassigned'),
                    'to' => $change->toUser?->name ?? __('followups.timeline.unassigned'),
                ]),
                'actor' => $change->changedBy?->name,
                'icon' => 'heroicon-o-arrows-right-left',
                'color' => 'info',
                'meta' => filled($change->reason) ? (string) $change->reason : null,
            ];
        }

        usort($items, static function (array $a, array $b): int {
            return ($b['at']?->getTimestamp() ?? 0) <=> ($a['at']?->getTimestamp() ?? 0);
        });

        return array_slice($items, 0, $limit);
    }

    private function color(string|array|null $color): string
    {
        if (is_array($color)) {
            return (string) (array_key_first($color) ?? 'gray');
        }

        return $color ?? 'gray';
    }
}
