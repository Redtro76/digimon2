<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

class Feeds extends Component
{
    private const PAGE_SIZE = 10;

    #[Locked]
    public ?int $userId = null;

    #[Locked]
    public int $limit = self::PAGE_SIZE;

    public function mount(?int $userId = null): void
    {
        abort_unless(Auth::check(), 403);

        $this->userId = $userId ?? Auth::id();
    }

    public function loadMore(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    public function render(): View
    {
        abort_unless(Auth::check(), 403);

        $activities = Activity::query()
            ->with(['causer', 'subject'])
            ->where('causer_type', (new User)->getMorphClass())
            ->where('causer_id', $this->userId)
            ->latest('created_at')
            ->latest('id')
            ->limit($this->limit + 1)
            ->get();

        return view('livewire.feeds', [
            'activityGroups' => $this->groupActivities($activities->take($this->limit)),
            'hasMoreActivities' => $activities->count() > $this->limit,
        ]);
    }

    /**
     * @param  Collection<int, Activity>  $activities
     * @return Collection<string, array{label: string, activities: Collection<int, Activity>}>
     */
    private function groupActivities(Collection $activities): Collection
    {
        return $activities
            ->groupBy(fn (Activity $activity): string => $activity->created_at->toDateString())
            ->map(function (Collection $activities): array {
                /** @var Activity $firstActivity */
                $firstActivity = $activities->first();
                $date = $firstActivity->created_at;

                return [
                    'label' => match (true) {
                        $date->isToday() => 'Today',
                        $date->isYesterday() => 'Yesterday',
                        default => $date->format('F j, Y'),
                    },
                    'activities' => $activities,
                ];
            });
    }
}
