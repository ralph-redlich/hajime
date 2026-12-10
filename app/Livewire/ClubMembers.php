<?php

namespace App\Livewire;

use App\Models\Club;
use App\Models\Member;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ClubMembers extends Component
{
    use WithPagination;

    #[Locked]
    public $club_id;
    public $searchQuery = '';
    public $active = 1;
    public $sortby = 'last_name';

    public function mount($club_id)
    {
        $this->club_id = $club_id;
        $this->searchQuery = '';
    }

    public function updatingSearchquery()
    {
        $this->resetPage();
    }

    public function render()
    {
        $search = $this->searchQuery;

        $members = Member::where('club_id', $this->club_id)
            ->when($this->active, fn ($query) => $query->where('active', $this->active))
            ->when($search != '', function ($query) use ($search) {
                // Grouped so the ORs can never escape the club_id scope.
                $query->where(function ($query) use ($search) {
                    $query->where('first_name', 'like', '%' . $search . '%')
                        ->orWhere('last_name', 'like', '%' . $search . '%')
                        ->orWhere('number', 'like', '%' . $search . '%')
                        ->orWhere('eircode', 'like', '%' . $search . '%');
                });
            })
            ->orderBy($this->sortby, 'asc')
            ->paginate(15);

        return view('livewire.club-members', compact('members'));
    }
}
