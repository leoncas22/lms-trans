<?php

namespace App\Queries\Organization;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Invitation;
use App\Models\Position;
use App\Models\User;
use App\Support\Search;
use App\Support\Tenancy\CompanyContext;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

/** The audit log of the active company. The model is not scoped, so every query starts from entries(). */
final class CompanyAuditEntries
{
    public const FILTERS = ['q', 'event', 'actor', 'from', 'to'];

    public function __construct(private CompanyContext $context) {}

    /**
     * @return Builder<AuditLog>
     */
    public function filtered(string $search, string $event, string $actor, ?DateTimeInterface $from, ?DateTimeInterface $to): Builder
    {
        $pattern = Search::pattern($search);

        return $this->entries()
            ->with(['actor', 'subject' => fn (MorphTo $subject) => $subject->morphWith([CompanyMembership::class => ['user']])])
            ->when($event !== '', fn (Builder $query) => $query->where('event', $event))
            ->when($actor !== '', fn (Builder $query) => $query->whereHas('actor', fn (Builder $user) => $user->where('public_id', $actor)))
            ->when($from !== null, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to !== null, fn (Builder $query) => $query->where('created_at', '<', $to->addDay()))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('actor', fn (Builder $user) => $user->whereLike('name', $pattern))
                ->orWhereHasMorph('subject', [CompanyMembership::class], fn (Builder $member) => $member->where(fn (Builder $member) => $member
                    ->whereLike('display_name', $pattern)->orWhereLike('employee_number', $pattern)
                    ->orWhereHas('user', fn (Builder $user) => $user->whereLike('name', $pattern)->orWhereLike('email', $pattern))))
                ->orWhereHasMorph('subject', [Department::class, Position::class], fn (Builder $record) => $record
                    ->where(fn (Builder $record) => $record->whereLike('name', $pattern)->orWhereLike('code', $pattern)))
                ->orWhereHasMorph('subject', [Invitation::class], fn (Builder $invitation) => $invitation->whereLike('email', $pattern))))
            ->latest('id');
    }

    /**
     * @return array<string, string> the events that occur in this company, by label
     */
    public function events(): array
    {
        return $this->entries()->distinct()->pluck('event')
            ->mapWithKeys(fn (AuditEvent $event) => [$event->value => $event->label()])->sort()->all();
    }

    /**
     * @return array<string, string> everyone who did something in this company
     */
    public function actors(): array
    {
        return User::query()->whereIn('id', $this->entries()->select('actor_id'))->orderBy('name')->pluck('name', 'public_id')->all();
    }

    /**
     * The network address of someone from the platform is not the company's business.
     *
     * @param  Collection<int, AuditLog>  $entries
     * @return list<int> the actors among them who are or were members here
     */
    public function colleaguesAmong(Collection $entries): array
    {
        return CompanyMembership::query()->whereIn('user_id', $entries->pluck('actor_id')->filter()->unique())->pluck('user_id')->all();
    }

    /**
     * @return Builder<AuditLog>
     */
    private function entries(): Builder
    {
        return AuditLog::query()->where('company_id', $this->context->idOrFail());
    }
}
