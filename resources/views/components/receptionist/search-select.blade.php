@props(['name', 'label', 'placeholder', 'options', 'selected' => null, 'required' => true, 'emptyLabel' => null])

<div {{ $attributes }} x-modelable="selectedId" x-data="{
    options: @js($options), selectedId: String(@js($selected) ?? ''), query: '', open: false,
    init() { this.query = this.options.find((option) => String(option.id) === this.selectedId)?.label ?? ''; },
    get results() { const query = this.query.toLowerCase(); return this.options.filter((option) => option.label.toLowerCase().includes(query)).slice(0, 8); },
    search() { this.selectedId = ''; this.open = true; },
    select(option) { this.selectedId = option.id; this.query = option.label; this.close(); },
    close() { this.$root.querySelector('input[type=search]').focus(); this.open = false; },
    clear() { this.selectedId = ''; this.query = ''; this.open = false; },
    move(step) {
        const choices = [...this.$root.querySelectorAll('[role=option]')];
        const next = choices.indexOf(document.activeElement) + step;
        next < 0 ? this.$root.querySelector('input[type=search]').focus() : choices[Math.min(next, choices.length - 1)]?.focus();
    },
    setOptions(options) {
        this.options = options;
        const selected = this.options.find(option => String(option.id) === String(this.selectedId));
        if (selected) { this.query = selected.label; }
        else if (this.selectedId) { this.clear(); }
    },
}">
    <label class="clinic-label" for="{{ $name }}_search">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" :value="selectedId">
    <div class="relative" @click.outside="open = false" @focusout="if (! $el.contains($event.relatedTarget)) open = false">
        <input class="clinic-input pr-10" id="{{ $name }}_search" type="search" role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-controls="{{ $name }}_options" aria-expanded="false" :aria-expanded="open.toString()" x-model="query" @input="search()" @focus="open = true" @click="open = true" @keydown.escape="open = false" @keydown.down.prevent="open = true; $nextTick(() => move(1))" autocomplete="off" placeholder="{{ $placeholder }}" @if ($required) required @endif>
        @if ($emptyLabel)<button x-cloak x-show="selectedId" type="button" class="absolute right-0 top-0 flex h-11 w-11 items-center justify-center rounded-xl text-sm font-bold text-slate-500 hover:text-slate-700" @click="clear()" aria-label="Hapus pilihan {{ strtolower($label) }}">×</button>@endif
        <div x-ref="results" x-cloak x-show="open" @keydown.escape.stop="close()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" class="absolute z-20 mt-2 w-full max-h-64 overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-white shadow-lg">
            <div id="{{ $name }}_options" role="listbox" aria-label="{{ $label }}">
                <template x-for="option in results" :key="option.id"><button type="button" role="option" tabindex="-1" :aria-selected="(String(option.id) === String(selectedId)).toString()" class="block w-full whitespace-normal [overflow-wrap:anywhere] px-4 py-3 text-left text-sm text-slate-700 hover:bg-clinic-50 focus:bg-clinic-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-clinic-500 aria-selected:font-bold" @click="select(option)" x-text="option.label"></button></template>
            </div>
            <p x-show="!results.length" role="status" class="px-4 py-3 text-sm text-slate-500">{{ $label }} tidak ditemukan.</p>
        </div>
    </div>
</div>
