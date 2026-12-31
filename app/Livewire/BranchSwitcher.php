<?php

namespace App\Livewire;

use App\Services\BranchContext;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class BranchSwitcher extends Component
{
    public string $selectedBranch = '';

    public function mount(): void
    {
        $user = auth()->user();
        $context = app(BranchContext::class);

        $branch = $context->current($user);

        if ($branch === null && !$user->hasRole('super_admin')) {
            $branches = $user->accessibleBranches()
                ->limit(2)
                ->get();

            if ($branches->count() === 1) {
                $branch = $context->select(
                    $user,
                    $branches->first()->id
                );
            }
        }

        $this->selectedBranch = (string) ($branch?->id ?? '');
    }

    public function updatedSelectedBranch(string $value): void
    {
        $context = app(BranchContext::class);
        $user = auth()->user();

        if ($value === '') {
            $context->clear($user);
        } else {
            abort_unless(ctype_digit($value), 403);

            $context->select($user, (int) $value);
        }

        $this->redirect(
            Filament::getPanel('admin')->getUrl()
        );
    }

    public function render(): View
    {
        return view('livewire.branch-switcher', [
            'branches' => auth()->user()
                ->accessibleBranches()
                ->orderBy('name')
                ->get(),
        ]);
    }
}
