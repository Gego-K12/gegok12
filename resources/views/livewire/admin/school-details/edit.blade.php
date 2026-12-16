<div class="bg-white shadow px-4 py-4">
    @if (session('school-details-success'))
        <div class="bg-green-100 text-green-700 px-4 py-2 rounded mb-4">
            {{ session('school-details-success') }}
        </div>
    @endif

    <div class="py-3">
        <div class="flex items-center">
            @if ($schoolLogo)
                <img src="{{ $schoolLogo->temporaryUrl() }}" class="img-responsive w-20 h-20 rounded-full">
            @else
                <img src="{{ $schoolLogoDisplay }}" class="img-responsive w-20 h-20 rounded-full">
            @endif
            <div class="mx-2">
                <label class="tw-label cursor-pointer text-xs text-gray-600"> Change School Logo
                    <input type="file" wire:model="schoolLogo" class="hidden" accept="image/*">
                </label>
                @error('schoolLogo') <p class="text-red-500 text-xs font-semibold">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="py-3">
        <div class="flex items-center">
            @if ($principalSignature)
                <img src="{{ $principalSignature->temporaryUrl() }}" class="img-responsive w-20 h-20 object-contain border rounded">
            @elseif ($principalSignatureDisplay)
                <img src="{{ $principalSignatureDisplay }}" class="img-responsive w-20 h-20 object-contain border rounded">
            @endif
            <div class="mx-2">
                <label class="tw-label cursor-pointer text-xs text-gray-600"> Upload Principal Signature
                    <input type="file" wire:model="principalSignature" class="hidden" accept="image/*">
                </label>
                @error('principalSignature') <p class="text-red-500 text-xs font-semibold">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row">
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">School Name<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="text" wire:model="name" class="tw-form-control w-full" placeholder="Enter School Name">
                </div>
                @error('name') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">School Moto<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="text" wire:model="moto" class="tw-form-control w-full" placeholder="Enter School Moto">
                </div>
                @error('moto') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row">
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Affiliated By<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="text" wire:model="affiliatedBy" class="tw-form-control w-full" placeholder="Affiliated By">
                </div>
                @error('affiliatedBy') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Affiliation No.<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="text" wire:model="affiliationNo" class="tw-form-control w-full" placeholder="Affiliation No">
                </div>
                @error('affiliationNo') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row">
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Date Of Establishment<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="date" wire:model="dateOfEstablishment" class="tw-form-control w-full">
                </div>
                @error('dateOfEstablishment') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Board Of Education<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <select wire:model="board" class="tw-form-control w-full">
                        <option value="" disabled>Select board</option>
                        @foreach (\App\Livewire\Admin\SchoolDetails\Edit::BOARDS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @error('board') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row">
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Landline No<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="text" wire:model="landlineNo" class="tw-form-control w-full" placeholder="Landline No">
                </div>
                @error('landlineNo') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div
        class="flex flex-col lg:flex-row gap-6 my-4"
        x-data="schoolAddressMap()"
        x-init="init(@js($address))"
    >
        <div class="w-full lg:w-1/2">
            <label class="tw-form-label">Address<span class="text-red-500">*</span></label>
            <div class="relative flex items-center">
                <input
                    type="text"
                    x-ref="addressInput"
                    x-model="localAddress"
                    x-on:change="$wire.set('address', localAddress)"
                    placeholder="Enter a location"
                    class="tw-form-control w-full pr-10"
                >
                <button
                    type="button"
                    x-on:click="codeAddress()"
                    class="absolute right-0 inset-y-0 flex items-center justify-center w-10 text-gray-400 hover:text-gray-600"
                    style="background: transparent; border: none; cursor: pointer;"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>
            @error('address') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
        </div>
        <div class="w-full lg:w-1/2">
            <div x-ref="mapCanvas" class="w-full border border-gray-300 rounded" style="height: 250px;"></div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row">
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Country<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <select class="tw-form-control w-full" wire:model.live="countryId">
                        <option value="" disabled>Select Country</option>
                        @foreach ($countrylist as $country)
                            <option value="{{ $country['id'] }}">{{ $country['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                @error('countryId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">State<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <select class="tw-form-control w-full" wire:model.live="stateId">
                        <option value="" disabled>Select State</option>
                        @foreach ($statelist[$countryId] ?? [] as $state)
                            <option value="{{ $state['id'] }}">{{ $state['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                @error('stateId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row">
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">City<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <select class="tw-form-control w-full" wire:model="cityId">
                        <option value="" disabled>Select City</option>
                        @foreach ($citylist[$stateId] ?? [] as $city)
                            <option value="{{ $city['id'] }}">{{ $city['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                @error('cityId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Pincode<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="text" class="tw-form-control w-full" wire:model="pincode" placeholder="Enter Pincode">
                </div>
                @error('pincode') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row">
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">About Us<span class="text-red-500">*</span></label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <textarea wire:model="aboutUs" class="tw-form-control w-full" placeholder="Enter About Us"></textarea>
                </div>
                @error('aboutUs') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full lg:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label class="tw-form-label">Website</label>
                </div>
                <div class="w-full lg:w-3/4 my-2">
                    <input type="text" wire:model="website" class="tw-form-control w-full" placeholder="Enter Website">
                </div>
                @error('website') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div class="py-3">
        <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,schoolLogo,principalSignature" class="btn btn-primary submit-btn">Submit</button>
        <button type="button" wire:click="resetToSaved" class="btn btn-reset reset-btn">Reset</button>
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('schoolAddressMap', () => ({
                    localAddress: '',
                    map: null,
                    marker: null,
                    geocoder: null,
                    autocomplete: null,

                    init(address) {
                        this.localAddress = address || '';
                        this.waitForGoogle().then(() => this.initMap());
                    },

                    waitForGoogle() {
                        return new Promise((resolve) => {
                            const check = () => {
                                if (window.google && window.google.maps) {
                                    resolve();
                                } else {
                                    setTimeout(check, 300);
                                }
                            };
                            check();
                        });
                    },

                    async initMap() {
                        const { Map } = await google.maps.importLibrary('maps');
                        const { AdvancedMarkerElement } = await google.maps.importLibrary('marker');

                        const center = { lat: 9.9252007, lng: 78.1197754 };

                        this.map = new Map(this.$refs.mapCanvas, {
                            zoom: 15,
                            center,
                            mapId: 'DEMO_MAP_ID',
                        });

                        this.marker = new AdvancedMarkerElement({
                            map: this.map,
                            position: center,
                            gmpDraggable: true,
                        });

                        this.geocoder = new google.maps.Geocoder();

                        this.marker.addListener('dragend', (event) => {
                            this.setLocation(event.latLng.lat(), event.latLng.lng());
                        });

                        this.autocomplete = new google.maps.places.Autocomplete(this.$refs.addressInput);

                        this.autocomplete.addListener('place_changed', () => {
                            const place = this.autocomplete.getPlace();
                            if (!place.geometry) return;

                            this.localAddress = place.formatted_address;
                            this.setLocation(place.geometry.location.lat(), place.geometry.location.lng());
                            this.$wire.set('address', this.localAddress);
                        });

                        if (this.localAddress) {
                            this.geocoder.geocode({ address: this.localAddress }, (results, status) => {
                                if (status === 'OK') {
                                    this.setLocation(results[0].geometry.location.lat(), results[0].geometry.location.lng());
                                }
                            });
                        }
                    },

                    setLocation(lat, lng) {
                        this.map.setCenter({ lat, lng });
                        this.marker.position = { lat, lng };
                    },

                    codeAddress() {
                        if (!this.geocoder || !this.localAddress) return;

                        this.geocoder.geocode({ address: this.localAddress }, (results, status) => {
                            if (status === 'OK') {
                                this.localAddress = results[0].formatted_address;
                                this.setLocation(results[0].geometry.location.lat(), results[0].geometry.location.lng());
                                this.$wire.set('address', this.localAddress);
                            }
                        });
                    },
                }));
            });
        </script>
    @endpush
@endonce
