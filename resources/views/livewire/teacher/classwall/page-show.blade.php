@php
    $pageEntityName = \App\Livewire\Teacher\Classwall\PostCreate::PAGE_ENTITY_NAME;
@endphp

<div>
    <div class="bg-white shadow border border-gray-200 rounded-lg px-5 py-3 mb-4">
        <div class="flex flex-wrap items-center justify-between mb-2">
            <h1 class="admin-h1">{{ $page->page_name }}</h1>
        </div>

        <div class="py-2">
            <img class="w-20 h-20 object-cover rounded" src="{{ $page->CoverImagePath }}">
        </div>

        <p class="text-sm text-gray-700 py-2">{!! \Purify::clean($page->description) !!}</p>

        <ul class="text-xs my-2">
            <li class="flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center">
                    <div class="mr-6 flex items-center gap-1.5">
                        @if (! $liked)
                            <a href="#" wire:click.prevent="like(1)" title="Like">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
                            </a>
                        @else
                            <a href="#" wire:click.prevent="like(0)" title="Liked">
                                <svg class="w-4 h-4 fill-current text-indigo-600" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
                            </a>
                        @endif
                        @if ($likeCount > 0)
                            <span class="font-semibold text-gray-600">{{ $likeCount }}</span>
                        @endif
                    </div>

                    <div class="mr-6 flex items-center gap-1.5">
                        @if (! $disliked)
                            <a href="#" wire:click.prevent="dislike(1)" title="Dislike">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zM17 2h3a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-3"></path></svg>
                            </a>
                        @else
                            <a href="#" wire:click.prevent="dislike(0)" title="Disliked">
                                <svg class="w-4 h-4 fill-current text-red-500" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zM17 2h3a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-3"></path></svg>
                            </a>
                        @endif
                        @if ($unlikeCount > 0)
                            <span class="font-semibold text-gray-600">{{ $unlikeCount }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if (! $following)
                        <a href="#" wire:click.prevent="toggleFollow(1)" title="Follow" class="inline-flex items-center px-4 py-1 rounded text-white bg-red-600 hover:bg-red-700">Follow</a>
                    @else
                        <a href="#" wire:click.prevent="toggleFollow(0)" title="Following" class="inline-flex items-center px-4 py-1 rounded text-white bg-green-600 hover:bg-green-700">Following</a>
                    @endif

                    <a href="{{ url('/teacher/classwall/post/add?entity_name='.$pageEntityName.'&entity_id='.$page->id) }}" title="Create Post" class="inline-flex items-center gap-1.5 px-4 py-1 rounded text-white bg-green-600 hover:bg-green-700">
                        <span class="text-sm font-semibold">Create Post</span>
                        <svg class="w-3 h-3 fill-current text-white" viewBox="0 0 409.6 409.6" xmlns="http://www.w3.org/2000/svg"><path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067 C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067 s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"></path></svg>
                    </a>
                </div>
            </li>
        </ul>
    </div>

    <div>
        <ul class="flex text-sm border-b border-gray-200 mb-2">
            <li class="px-2 mx-1 py-2 border-b-2 border-indigo-600 font-medium text-gray-800">Home</li>
        </ul>

        @livewire('teacher.classwall.post-list', ['entityId' => $page->id, 'entityName' => $pageEntityName], key('page-'.$page->id.'-post-list'))
    </div>
</div>
