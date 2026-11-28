@props(['name', 'value' => null, 'options' => [], 'groups' => [], 'label'])

@php($allOptions = array_merge($options, ...array_values($groups)))
<div data-profile-select data-custom="0" x-data="{ custom: false }"
    @reset-profile-choice="custom = $event.detail.manual; $el.dataset.custom = custom ? '1' : '0'; $refs.select.value = custom ? '__other' : ''; $refs.custom.value = ''">
    <select x-ref="select" id="{{ $name }}" name="{{ $name }}" :disabled="custom" x-show="!custom"
        @change="custom = $event.target.value === '__other'; $root.dataset.custom = custom ? '1' : '0'; $dispatch('profile-choice-changed'); if (custom) $nextTick(() => $refs.custom.focus())"
        class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
        <option value="">Pilih {{ strtolower($label) }}</option>
        @if ($value && ! in_array($value, $allOptions, true))
            <option value="{{ $value }}" selected>{{ $value }}</option>
        @endif
        @foreach ($options as $option)
            <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>
        @endforeach
        @foreach ($groups as $group => $items)
            <optgroup label="{{ $group }}">
                @foreach ($items as $option)
                    <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>
                @endforeach
            </optgroup>
        @endforeach
        <option value="__other">Lainnya (isi sendiri)</option>
    </select>
    <div x-show="custom" style="display: none">
        <input x-ref="custom" id="{{ $name }}_custom" name="{{ $name }}" disabled :disabled="!custom" @input="$dispatch('profile-choice-changed')" aria-label="{{ $label }} lainnya"
            placeholder="Masukkan {{ strtolower($label) }}" maxlength="255"
            class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
        <button type="button" @click="custom = false; $root.dataset.custom = '0'; $refs.select.value = ''; $dispatch('profile-choice-changed')"
            class="mt-1 text-xs text-emerald-700">Kembali ke pilihan</button>
    </div>
</div>
