@use('App\Services\Module1\EquipmentAvailability')
@use('App\Http\Requests\Module1\Equipment\EquipmentRequest')

@php
    $creating = ! $item->exists;
    $value = fn (string $name) => old($name, $item->{$name});
@endphp

@if ($venues->isEmpty())
    <x-ui.notice icon="alert">
        No labs are registered yet. Labs are created in lab venue management (Module 2); equipment can be registered once at least one lab exists.
    </x-ui.notice>
@else
    <form method="POST" action="{{ $creating ? route('m1.equipment.store') : route('m1.equipment.update', $item) }}" class="grid gap-4 lg:gap-6" novalidate>
        @csrf
        @unless ($creating)
            @method('PUT')
        @endunless

        <x-ui.card title="Item">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Equipment name" for="equipment_name" :error="$errors->first('equipment_name')" class="sm:col-span-2">
                    <x-ui.input name="equipment_name" :value="$value('equipment_name')" maxlength="100" placeholder="For example, Arduino Uno R3" required :invalid="$errors->has('equipment_name')" :described-by="$errors->has('equipment_name') ? 'equipment_name-error' : null" />
                </x-ui.field>
                <x-ui.field label="Specifications" for="equipment_specifications" hint="Model, capacity and anything that tells two similar items apart." :error="$errors->first('equipment_specifications')" class="sm:col-span-2">
                    <textarea name="equipment_specifications" id="equipment_specifications" maxlength="5000" class="input" required @if ($errors->has('equipment_specifications')) aria-invalid="true" aria-describedby="equipment_specifications-error" @else aria-describedby="equipment_specifications-hint" @endif>{{ $value('equipment_specifications') }}</textarea>
                </x-ui.field>
                <x-ui.field label="Owner" for="equipment_owner" hint="The faculty, lab or unit that owns the item." :error="$errors->first('equipment_owner')">
                    <x-ui.input name="equipment_owner" :value="$value('equipment_owner') ?? 'Faculty of Computing'" maxlength="100" required :invalid="$errors->has('equipment_owner')" :described-by="$errors->has('equipment_owner') ? 'equipment_owner-error' : 'equipment_owner-hint'" />
                </x-ui.field>
                <x-ui.field label="Lab" for="venue_id" :error="$errors->first('venue_id')">
                    <select name="venue_id" id="venue_id" class="input" required @if ($errors->has('venue_id')) aria-invalid="true" aria-describedby="venue_id-error" @endif>
                        <option value="">Choose a lab</option>
                        @foreach ($venues as $venue)
                            <option value="{{ $venue->venue_id }}" @selected((int) $value('venue_id') === $venue->venue_id)>{{ $venue->venue_name }}{{ $venue->venue_location ? ' · '.$venue->venue_location : '' }}</option>
                        @endforeach
                    </select>
                </x-ui.field>
            </div>
        </x-ui.card>

        <x-ui.card title="Availability">
            <div class="grid gap-4 sm:grid-cols-2">
                @if (! $creating && $item->equipment_availability_status === EquipmentAvailability::ON_LOAN)
                    <x-ui.notice class="sm:col-span-2">This item is on loan. Its availability changes when it is returned.</x-ui.notice>
                @else
                    <x-ui.field label="Availability" for="equipment_availability_status" :error="$errors->first('equipment_availability_status')">
                        <select name="equipment_availability_status" id="equipment_availability_status" class="input">
                            @foreach (EquipmentAvailability::MANAGED_BY_MODULE1 as $status)
                                <option value="{{ $status }}" @selected($value('equipment_availability_status') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </x-ui.field>
                @endif
                @if ($creating)
                    <x-ui.field label="Identical units" for="units" hint="Each unit gets its own record and QR reference." :error="$errors->first('units')">
                        <x-ui.input name="units" type="number" :value="old('units', 1)" min="1" :max="EquipmentRequest::MAX_UNITS" inputmode="numeric" required :invalid="$errors->has('units')" :described-by="$errors->has('units') ? 'units-error' : 'units-hint'" />
                    </x-ui.field>
                @endif
            </div>
        </x-ui.card>

        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" icon="check">{{ $creating ? 'Register' : 'Save changes' }}</x-ui.button>
            <x-ui.button variant="ghost" :href="$creating ? route('m1.equipment.index') : route('m1.equipment.show', $item)">Cancel</x-ui.button>
        </div>
    </form>
@endif
