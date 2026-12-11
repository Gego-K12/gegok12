<?php

namespace App\Livewire\Admin\Groups;

use App\Models\Group;
use App\Models\GroupMember;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class GroupMembers extends Component
{
    use WithPagination;

    #[Locked]
    public $group_id;

    public function mount($id)
    {
        // groups has no school_id: class groups are scoped via their class.
        $group = Group::where('id', $id)
            ->where(function ($query) {
                $query->whereNull('standardLink_id')
                    ->orWhereHas('standardlink', fn ($q) => $q->where('school_id', Auth::user()->school_id));
            })
            ->firstOrFail();

        $this->group_id = $group->id;
    }

    public function render()
    {
        $groups = GroupMember::where('group_id', $this->group_id)->paginate(10);

        return view('livewire.admin.groups.group-members', [
            'groups' => $groups,
        ]);
    }
}
