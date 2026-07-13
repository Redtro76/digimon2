<?php

namespace App\Livewire;

use App\Models\ServiceCallAttempt;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class UserCustomerCalledTable extends Component
{
    #[Locked]
    public ?int $userId = null;

    public function mount(?int $userId = null): void
    {
        abort_unless(Auth::check(), 403);

        $this->userId = $userId ?? Auth::id();
    }

    public function render(): View
    {
        abort_unless(Auth::check(), 403);

        return view('livewire.user-customer-called-table', [
            'attempts' => ServiceCallAttempt::query()
                ->with(['service', 'subResultCategory'])
                ->where('mras_user_id', $this->userId)
                ->latest('start_call_date')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
