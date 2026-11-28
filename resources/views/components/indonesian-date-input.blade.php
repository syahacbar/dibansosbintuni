@props(['name', 'value' => null, 'max' => null])

<div class="relative mt-1" x-data="{
    value: @js($value ?? ''),
    openCalendar() {
        if (typeof this.$refs.calendar.showPicker === 'function') {
            this.$refs.calendar.showPicker();
        } else {
            this.$refs.calendar.focus();
            this.$refs.calendar.click();
        }
    }
}">
    <input id="{{ $name }}" name="{{ $name }}" type="text" inputmode="numeric"
        value="{{ $value }}" x-model="value" @click="openCalendar()" @keydown.alt.arrow-down.prevent="openCalendar()"
        placeholder="dd-mm-yyyy" maxlength="10" pattern="[0-9]{2}-[0-9]{2}-[0-9]{4}"
        title="Gunakan format dd-mm-yyyy, contoh 25-08-2002" autocomplete="off"
        class="w-full rounded-md border-slate-300 pr-12 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
    <input x-ref="calendar" type="date" tabindex="-1" aria-label="Kalender {{ str_replace('_', ' ', $name) }}"
        :value="/^\d{2}-\d{2}-\d{4}$/.test(value) ? value.split('-').reverse().join('-') : ''"
        @change="value = $event.target.value ? $event.target.value.split('-').reverse().join('-') : ''"
        @if ($max) max="{{ $max }}" @endif
        class="pointer-events-none absolute bottom-0 left-0 h-px w-px opacity-0">
    <button type="button" @click="openCalendar()" aria-label="Pilih {{ str_replace('_', ' ', $name) }}"
        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-slate-500 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" />
        </svg>
    </button>
</div>
