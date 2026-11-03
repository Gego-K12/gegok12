<?php

namespace App\Livewire\Admin\Groups;

use App\Helpers\SiteHelper;
use App\Models\Group;
use App\Models\StandardLink;
use Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class GroupList extends Component
{
    use WithPagination;

    public $search = '';

    public $showModal = false;

    public $group_name = '';

    public $type = '';

    public $standardLink_id = '';

    public $standardLinks = [];

    #[Locked]
    public $group_id = null;

    protected $paginationTheme = 'tailwind';

    protected function rules()
    {
        return [
            'group_name' => 'required|string|max:255',
            'type' => 'nullable|string|in:global,class',

            'standardLink_id' => [
                'required_if:type,class',
                'nullable',
                Rule::exists('standards_link', 'id')->where('school_id', Auth::user()->school_id),
            ],
        ];
    }

    /**
     * The groups table has no school_id column: class groups are scoped via
     * their StandardLink's school; global groups cannot be tenant-scoped yet.
     */
    protected function scopedGroups()
    {
        $schoolId = Auth::user()->school_id;

        return Group::where(function ($query) use ($schoolId) {
            $query->whereNull('standardLink_id')
                ->orWhereHas('standardlink', fn ($q) => $q->where('school_id', $schoolId));
        });
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->reset([
            'group_id',
            'group_name',
            'type',
            'standardLink_id',
            'standardLinks',
        ]);

        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetValidation();

        $this->reset([
            'group_id',
            'group_name',
            'type',
            'standardLink_id',
            'standardLinks',
        ]);
    }

    public function saveGroup()
    {
        $this->validate();

        $attributes = [
            'group_name' => $this->group_name,
            'type' => $this->type,
            'standardLink_id' => $this->type === 'class'
                ? $this->standardLink_id
                : null,
        ];

        if ($this->group_id) {
            $this->scopedGroups()->where('id', $this->group_id)->firstOrFail()->update($attributes);
        } else {
            Group::create($attributes);
        }

        session()->flash(
            'success',
            $this->group_id
                ? 'Group updated successfully.'
                : 'Group added successfully.'
        );

        $this->closeModal();
        $this->resetPage();
    }

    public function edit($id)
    {
        $group = $this->scopedGroups()->where('id', $id)->firstOrFail();

        $this->group_id = $group->id;
        $this->group_name = $group->group_name;
        $this->type = $group->type;
        $this->standardLink_id = $group->standardLink_id;

        if ($group->type == 'class') {
            $school_id = Auth::user()->school_id;
            $academic_year = SiteHelper::getAcademicYear($school_id);

            $this->standardLinks = StandardLink::where([
                ['school_id', $school_id],
                ['academic_year_id', $academic_year->id],
            ])->get();
        }

        $this->showModal = true;
    }

    public function render()
    {
        $groups = $this->scopedGroups()->orderBy('id', 'desc');

        if ($this->search) {
            $groups = $groups->where(function ($query) {
                $query->where('group_name', 'like', '%'.$this->search.'%');
            });
        }

        $groups = $groups->paginate(10);

        return view('livewire.admin.groups.group-list', [
            'groups' => $groups,
        ]);
    }

    public function updatedType($value)
    {
        if ($value == 'class') {
            $school_id = Auth::user()->school_id;
            $academic_year = SiteHelper::getAcademicYear($school_id);

            $this->standardLinks = StandardLink::where([
                ['school_id', $school_id],
                ['academic_year_id', $academic_year->id],
            ])->get();

        } else {
            $this->standardLink_id = '';
            $this->standardLinks = [];
        }
    }
}
