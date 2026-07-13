<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;

class UserActivityFeedWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 40;

    protected string $view = 'filament.widgets.user-activity-feed-widget';

    protected int|string|array $columnSpan = [
        'default' => 1,
        'md' => 1,
        'xl' => 1,
    ];

    public ?Model $record = null;

    /**
     * @return array{userId: int|null}
     */
    protected function getViewData(): array
    {
        return [
            'userId' => $this->record instanceof User
                ? $this->record->getKey()
                : filament()->auth()->id(),
        ];
    }
}
