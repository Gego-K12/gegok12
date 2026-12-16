<div class="relative w-full h-64 rounded overflow-hidden bg-gray-100">
    @if (count($attachments) > 0)
        <img src="{{ $attachments[$index]['path'] }}" class="object-cover h-64 w-full">

        @if (count($attachments) > 1)
            <button type="button" wire:click="prev" class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 hover:bg-white flex items-center justify-center shadow">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#2563eb;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </button>
            <button type="button" wire:click="next" class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 hover:bg-white flex items-center justify-center shadow">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#2563eb;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>

            <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex gap-1">
                @foreach ($attachments as $i => $attachment)
                    <span class="w-1.5 h-1.5 rounded-full {{ $i === $index ? 'bg-white' : 'bg-white/50' }}"></span>
                @endforeach
            </div>
        @endif
    @endif
</div>
