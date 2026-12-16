<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Telephonedirectory;

use App\Models\TelephoneDirectory;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class TelephoneDirectoryList
 *
 * Livewire port of the admin Telephone Directory list page
 * (`/admin/phonenumbers`). The legacy page merges two unrelated sources
 * into one table -- manually-added `TelephoneDirectory` rows (editable,
 * deletable) and every non-admin User's own mobile number (read-only,
 * `type: 'user'`) -- then hands the combined, unpaginated array to
 * vue-good-table for client-side search/paging. Neither source is
 * paginated server-side in the original, so this filters/paginates the
 * same merged in-memory collection rather than two separate Eloquent
 * paginators (which can't be combined into one page of results).
 */
class TelephoneDirectoryList extends Component
{
    use Common, LivewireAlert, LogActivity, WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $entry = TelephoneDirectory::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($entry, 404);

        $entry->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Telephone Directory']);
        $this->doActivityLog(
            $entry,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_telephonedirectory,
            $message
        );

        $this->alert('success', $message);
    }

    protected function allRows()
    {
        $schoolId = Auth::user()->school_id;

        $directoryRows = TelephoneDirectory::where('school_id', $schoolId)
            ->orderBy('id', 'desc')->get()
            ->map(fn ($entry) => [
                'id' => $entry->id,
                'name' => ucfirst($entry->name),
                'designation' => ucfirst($entry->designation),
                'phone_number' => $entry->phone_number,
                'type' => 'telephone_directory',
            ]);

        $userRows = User::with('usergroup')
            ->where('school_id', $schoolId)
            ->whereNotIn('usergroup_id', [1, 2, 3, 4])
            ->get()
            ->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->FullName,
                'designation' => optional($user->usergroup)->name,
                'phone_number' => $user->mobile_no,
                'type' => 'user',
            ]);

        return $directoryRows->concat($userRows);
    }

    public function render()
    {
        $rows = $this->allRows();

        if ($this->search !== '') {
            $search = strtolower($this->search);
            $rows = $rows->filter(function ($row) use ($search) {
                return str_contains(strtolower((string) $row['name']), $search)
                    || str_contains(strtolower((string) $row['designation']), $search)
                    || str_contains(strtolower((string) $row['phone_number']), $search);
            })->values();
        }

        $perPage = 10;
        $page = $this->getPage();

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        return view('livewire.admin.telephonedirectory.telephonedirectory-list', ['rows' => $paginator]);
    }
}
