<?php

namespace App\Http\Livewire;

use Livewire\Component;

class DashboardDateFilter extends Component
{
    public ?string $range = 'this_month';
    public ?string $startDate = null;
    public ?string $endDate = null;

    public function apply()
    {
        $this->emit('dateFilterUpdated', [
            'range' => $this->range,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
        ]);
    }

    public function resetFilter()
    {
        $this->range = 'this_month';
        $this->startDate = null;
        $this->endDate = null;
        $this->apply();
    }

    public function render()
    {
        return view('livewire.dashboard-date-filter');
    }
}
