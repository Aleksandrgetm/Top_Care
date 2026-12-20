@extends('admin.layouts.app', ['title' => 'Calculator | Top Care Group Admin', 'activeNav' => 'calculator'])

@php
    $input = 'mt-2 w-full rounded-2xl border border-[#06402B]/12 bg-white px-4 py-3 text-sm text-[#12261f] outline-none focus:border-[#06402B]/40';
    $label = 'block text-xs font-semibold uppercase tracking-[0.18em] text-[#60716a]';
    $card = 'rounded-[1.8rem] border border-white/70 bg-white p-5 shadow-[0_20px_55px_rgba(6,64,43,0.05)] sm:p-7';
    $btn = 'inline-flex items-center justify-center rounded-full bg-[#06402B] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0b5c3f]';
@endphp

@section('content')
    <header class="rounded-[2rem] border border-white/70 bg-[linear-gradient(135deg,#ffffff_0%,#f7faf7_100%)] p-6 shadow-[0_24px_70px_rgba(6,64,43,0.06)] sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-[#60716a]">Calculator</p>
        <h1 class="mt-4 text-3xl font-semibold leading-tight text-[#12261f] sm:text-4xl">Price calculator</h1>
        <p class="mt-4 max-w-[760px] text-sm leading-7 text-[#5c6d66] sm:text-base">
            Prices, categories and texts of the public page
            <a href="/kalkulators" target="_blank" class="font-semibold text-[#06402B] underline">/kalkulators</a>.
            Changes are live as soon as you save.
        </p>
    </header>

    @if ($errors->any())
        <div class="mt-6 rounded-[1.4rem] border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="mt-8 {{ $card }}">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold">Categories</h2>
                <p class="mt-1 text-sm text-[#5c6d66]">Open a category to edit its sections, items and prices.</p>
            </div>
            <form method="POST" action="{{ route('admin.calculator.categories.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <label class="w-24"><span class="{{ $label }}">No.</span><input name="number" class="{{ $input }}" placeholder="14"></label>
                <label class="w-72"><span class="{{ $label }}">New category</span><input name="title" required class="{{ $input }}" placeholder="Title"></label>
                <button class="{{ $btn }}">Add category</button>
            </form>
        </div>

        <div class="mt-6 overflow-x-auto">
            <table class="min-w-full divide-y divide-[#06402B]/8 text-left text-sm">
                <thead>
                    <tr class="text-xs font-semibold uppercase tracking-[0.18em] text-[#60716a]">
                        <th class="px-3 py-3">No.</th>
                        <th class="px-3 py-3">Category</th>
                        <th class="px-3 py-3">Sections</th>
                        <th class="px-3 py-3">Items</th>
                        <th class="px-3 py-3">Visible</th>
                        <th class="px-3 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#06402B]/8 text-[#244338]">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-3 py-3 font-semibold">{{ $category->number }}</td>
                            <td class="px-3 py-3 font-semibold text-[#12261f]">{{ $category->title }}</td>
                            <td class="px-3 py-3">{{ $category->sections_count }}</td>
                            <td class="px-3 py-3">{{ $category->items_count }}</td>
                            <td class="px-3 py-3">{!! $category->is_active ? '<span class="text-[#0b5c3f]">Yes</span>' : '<span class="text-red-700">Hidden</span>' !!}</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('admin.calculator.categories.edit', $category) }}" class="inline-flex rounded-full bg-[#06402B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b5c3f]">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-[#5c6d66]">No categories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-8 {{ $card }}">
        <h2 class="text-xl font-semibold">Change prices by a percentage</h2>
        <p class="mt-1 text-sm text-[#5c6d66]">
            For a new price year. Only items with a number ("Price" and "From") change. Example: 5 = +5 %, -10 = −10 %.
        </p>
        <form method="POST" action="{{ route('admin.calculator.prices.adjust') }}" class="mt-5 grid gap-4 sm:grid-cols-4 sm:items-end"
              onsubmit="return confirm('Change prices by ' + this.percent.value + ' %? This updates many items at once.')">
            @csrf
            <label><span class="{{ $label }}">Percent</span><input name="percent" type="number" step="0.1" required class="{{ $input }}" placeholder="5"></label>
            <label><span class="{{ $label }}">Round to</span>
                <select name="round_to" class="{{ $input }}">
                    <option value="0.5">0,50 €</option>
                    <option value="1">1,00 €</option>
                    <option value="0.1">0,10 €</option>
                    <option value="0">0,01 € (no rounding)</option>
                </select>
            </label>
            <label><span class="{{ $label }}">Scope</span>
                <select name="category_id" class="{{ $input }}">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->number }} {{ $category->title }}</option>
                    @endforeach
                </select>
            </label>
            <button class="{{ $btn }}">Apply</button>
        </form>
    </section>

    <section class="mt-8 {{ $card }}">
        <h2 class="text-xl font-semibold">Page texts and price list PDF</h2>
        <form method="POST" action="{{ route('admin.calculator.settings.update') }}" enctype="multipart/form-data" class="mt-5 grid gap-5">
            @csrf
            @method('PUT')
            <label><span class="{{ $label }}">Title</span><input name="title" required value="{{ old('title', $settings['title']) }}" class="{{ $input }}"></label>
            <label><span class="{{ $label }}">Intro</span><textarea name="intro" rows="3" class="{{ $input }}">{{ old('intro', $settings['intro']) }}</textarea></label>
            <label><span class="{{ $label }}">Note under the total</span><textarea name="disclaimer" rows="3" class="{{ $input }}">{{ old('disclaimer', $settings['disclaimer']) }}</textarea></label>
            <div class="grid gap-5 sm:grid-cols-3">
                <label><span class="{{ $label }}">VAT note</span><input name="vat_note" value="{{ old('vat_note', $settings['vat_note']) }}" class="{{ $input }}"></label>
                <label><span class="{{ $label }}">VAT rate, %</span><input name="vat_rate" type="number" step="0.01" min="0" max="100" required value="{{ old('vat_rate', $settings['vat_rate']) }}" class="{{ $input }}"></label>
                <label><span class="{{ $label }}">Validity text</span><input name="valid_text" value="{{ old('valid_text', $settings['valid_text']) }}" class="{{ $input }}"></label>
            </div>
            <div class="rounded-2xl bg-[#f7faf7] p-4">
                <span class="{{ $label }}">Price list PDF (download button on the page)</span>
                @if ($settings['pricelist_pdf'])
                    <p class="mt-2 text-sm">Current: <a href="/media/{{ $settings['pricelist_pdf'] }}" target="_blank" class="font-semibold text-[#06402B] underline">{{ basename($settings['pricelist_pdf']) }}</a></p>
                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_pdf" value="1"> Remove the PDF</label>
                @else
                    <p class="mt-2 text-sm text-[#5c6d66]">No PDF uploaded: the download button is hidden.</p>
                @endif
                <input type="file" name="pricelist_pdf" accept="application/pdf" class="mt-3 block text-sm">
                <p class="mt-1 text-xs text-[#5c6d66]">PDF up to 20 MB.</p>
            </div>
            <div><button class="{{ $btn }}">Save texts</button></div>
        </form>
    </section>
@endsection
