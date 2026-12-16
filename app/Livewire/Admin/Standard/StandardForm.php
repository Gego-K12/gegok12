<?php

namespace App\Livewire\Admin\Standard;

use App\Models\Standard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class StandardForm
 *
 * Livewire component for creating and updating a standard.
 */
class StandardForm extends Component
{
    use LivewireAlert;

    /**
     * The ID of the standard being edited, null when creating.
     *
     * @var int|null
     */
    #[Locked]
    public $standard_id;

    /**
     * The name of the standard.
     *
     * @var string
     */
    public $name;

    /**
     * The display order of the standard.
     *
     * @var int
     */
    public $order;

    /**
     * The active status of the standard.
     *
     * @var bool|int
     */
    public $status = 1;

    /**
     * Populate the form when editing an existing standard.
     *
     * @param  int|null  $id
     * @return void
     */
    public function mount($id = null)
    {
        if ($id) {

            $standard = Standard::where('id', $id)
                ->where('school_id', auth()->user()->school_id)
                ->firstOrFail();

            $this->standard_id = $standard->id;

            $this->name = $standard->name;

            $this->order = $standard->order;

            $this->status = $standard->status;
        }
    }

    /**
     * Render the standard form view.
     *
     * @return View
     */
    public function render()
    {
        return view('livewire.admin.standard.standard-form');
    }

    /**
     * Create a new standard or update the existing one being edited.
     *
     * @return RedirectResponse
     */
    public function save()
    {
        $this->validate([
            'name' => 'required|unique:standards,slug,'.$this->standard_id,

            'order' => 'required|numeric|min:1',

            'status' => 'required|boolean',
        ]);

        $attributes = [
            'school_id' => auth()->user()->school_id,
            'name' => $this->name,
            'slug' => Str::slug($this->name),
            'order' => $this->order,
            'status' => $this->status,
        ];

        if ($this->standard_id) {
            Standard::where('id', $this->standard_id)
                ->where('school_id', auth()->user()->school_id)
                ->firstOrFail()
                ->update($attributes);
        } else {
            Standard::create($attributes);
        }

        $this->alert('success', 'Standard updated successfully');

        return redirect()->route('admin.standards');
    }

    /**
     * Reset the form fields back to their defaults.
     *
     * @return void
     */
    public function resetForm()
    {
        $this->reset([

            'name',

            'order',

            'status',

        ]);

        $this->status = 1;
    }
}
