@extends('admin.layouts.app', ['title' => $category->title.' | Calculator | Top Care Group Admin', 'activeNav' => 'calculator'])

@php
    $input = 'w-full rounded-xl border border-[#06402B]/12 bg-white px-3 py-2 text-sm text-[#12261f] outline-none focus:border-[#06402B]/40';
    $label = 'block text-xs font-semibold uppercase tracking-[0.18em] text-[#60716a]';
    $card = 'rounded-[1.8rem] border border-white/70 bg-white p-5 shadow-[0_20px_55px_rgba(6,64,43,0.05)] sm:p-7';
    $btn = 'inline-flex items-center justify-center rounded-full bg-[#06402B] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0b5c3f]';
    $danger = 'inline-flex items-center justify-center rounded-full border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50';
@endphp

@section('content')
    <a href="{{ route('admin.calculator.index') }}" class="text-sm font-semibold text-[#06402B] underline">← All categories</a>

    @if ($errors->any())
        <div class="mt-6 rounded-[1.4rem] border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
            <p class="font-semibold">Nothing was saved. Please fix:</p>
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- One form saves the category, all sections and all items. --}}
    <form id="category-form" method="POST" action="{{ route('admin.calculator.categories.update', $category) }}" class="mt-6">
        @csrf
        @method('PUT')

        <section class="{{ $card }}">
            <div class="grid gap-4 sm:grid-cols-[100px_1fr_120px_auto] sm:items-end">
                <label><span class="{{ $label }}">No.</span><input name="number" value="{{ old('number', $category->number) }}" class="{{ $input }} mt-2"></label>
                <label><span class="{{ $label }}">Category title</span><input name="title" required value="{{ old('title', $category->title) }}" class="{{ $input }} mt-2"></label>
                <label><span class="{{ $label }}">Order</span><input name="sort_order" type="number" min="0" value="{{ old('sort_order', $category->sort_order) }}" class="{{ $input }} mt-2"></label>
                <label class="flex items-center gap-2 pb-2 text-sm font-semibold">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Visible
                </label>
            </div>
            <label class="mt-4 block"><span class="{{ $label }}">Description</span><textarea name="description" rows="2" class="{{ $input }} mt-2">{{ old('description', $category->description) }}</textarea></label>
        </section>

        @foreach ($category->sections as $section)
            <section id="section-{{ $section->id }}" class="mt-6 {{ $card }}">
                <div class="grid gap-3 sm:grid-cols-[110px_1fr_100px_auto_auto] sm:items-end">
                    <label><span class="{{ $label }}">Code</span><input name="sections[{{ $section->id }}][code]" value="{{ old("sections.{$section->id}.code", $section->code) }}" class="{{ $input }} mt-2"></label>
                    <label><span class="{{ $label }}">Section title (empty = no heading)</span><input name="sections[{{ $section->id }}][title]" value="{{ old("sections.{$section->id}.title", $section->title) }}" class="{{ $input }} mt-2 font-semibold"></label>
                    <label><span class="{{ $label }}">Order</span><input name="sections[{{ $section->id }}][sort_order]" type="number" min="0" value="{{ old("sections.{$section->id}.sort_order", $section->sort_order) }}" class="{{ $input }} mt-2"></label>
                    <label class="flex items-center gap-2 pb-2 text-sm font-semibold">
                        <input type="hidden" name="sections[{{ $section->id }}][is_active]" value="0">
                        <input type="checkbox" name="sections[{{ $section->id }}][is_active]" value="1" @checked(old("sections.{$section->id}.is_active", $section->is_active))> Visible
                    </label>
                    <button type="submit" form="delete-section-{{ $section->id }}" class="{{ $danger }} mb-1">Delete section</button>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[980px] table-fixed text-left text-sm">
                        <thead>
                            <tr class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#60716a]">
                                <th class="px-1 py-2 w-[72px]">Code</th>
                                <th class="px-1 py-2">Item</th>
                                <th class="px-1 py-2 w-[76px]">Unit</th>
                                <th class="px-1 py-2 w-[76px]" title="bez = labour only, ar = with materials">Mat.</th>
                                <th class="px-1 py-2 w-[120px]">Type</th>
                                <th class="px-1 py-2 w-[96px]">Price, €</th>
                                <th class="px-1 py-2 w-[120px]">Text</th>
                                <th class="px-1 py-2 w-[64px]">Order</th>
                                <th class="px-1 py-2 w-[48px]">Show</th>
                                <th class="px-1 py-2 w-[40px]"></th>
                            </tr>
                        </thead>
                        <tbody class="align-top">
                            @foreach ($section->items as $item)
                                @php $k = "items.{$item->id}"; $n = "items[{$item->id}]"; @endphp
                                <tr id="item-{{ $item->id }}" class="{{ $item->is_active ? '' : 'opacity-60' }}">
                                    <td class="px-1 py-1"><input name="{{ $n }}[code]" value="{{ old("$k.code", $item->code) }}" class="{{ $input }}"></td>
                                    <td class="px-1 py-1"><input name="{{ $n }}[title]" required value="{{ old("$k.title", $item->title) }}" class="{{ $input }}"></td>
                                    <td class="px-1 py-1"><input name="{{ $n }}[unit]" required value="{{ old("$k.unit", $item->unit) }}" class="{{ $input }}"></td>
                                    <td class="px-1 py-1">
                                        <select name="{{ $n }}[materials]" class="{{ $input }}">
                                            @foreach ($materials as $value => $text)
                                                <option value="{{ $value }}" @selected((string) old("$k.materials", $item->materials ?? '') === (string) $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-1 py-1">
                                        <select name="{{ $n }}[price_type]" class="{{ $input }}">
                                            @foreach ($priceTypes as $value => $text)
                                                <option value="{{ $value }}" @selected(old("$k.price_type", $item->price_type) === $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-1 py-1"><input name="{{ $n }}[price]" type="number" step="0.01" min="0" value="{{ old("$k.price", $item->price) }}" class="{{ $input }}"></td>
                                    <td class="px-1 py-1"><input name="{{ $n }}[price_note]" value="{{ old("$k.price_note", $item->price_note) }}" class="{{ $input }}" placeholder="pēc tāmes"></td>
                                    <td class="px-1 py-1"><input name="{{ $n }}[sort_order]" type="number" min="0" value="{{ old("$k.sort_order", $item->sort_order) }}" class="{{ $input }}"></td>
                                    <td class="px-1 py-1 text-center">
                                        <input type="hidden" name="{{ $n }}[is_active]" value="0">
                                        <input type="checkbox" name="{{ $n }}[is_active]" value="1" class="mt-3" @checked(old("$k.is_active", $item->is_active))>
                                    </td>
                                    <td class="px-1 py-1"><button type="submit" form="delete-item-{{ $item->id }}" class="{{ $danger }} mt-1" title="Delete item">✕</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <details class="mt-4 rounded-2xl bg-[#f7faf7] p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-[#06402B]">+ Add an item to this section</summary>
                    <div class="mt-4 grid gap-3 sm:grid-cols-[80px_1fr_80px_80px_130px_100px_130px_auto] sm:items-end">
                        <input form="add-item-{{ $section->id }}" name="code" placeholder="Code" class="{{ $input }}">
                        <input form="add-item-{{ $section->id }}" name="title" required placeholder="Item title" class="{{ $input }}">
                        <input form="add-item-{{ $section->id }}" name="unit" required placeholder="m²" class="{{ $input }}">
                        <select form="add-item-{{ $section->id }}" name="materials" class="{{ $input }}">
                            @foreach ($materials as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                        </select>
                        <select form="add-item-{{ $section->id }}" name="price_type" class="{{ $input }}">
                            @foreach ($priceTypes as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                        </select>
                        <input form="add-item-{{ $section->id }}" name="price" type="number" step="0.01" min="0" placeholder="Price" class="{{ $input }}">
                        <input form="add-item-{{ $section->id }}" name="price_note" placeholder="pēc tāmes" class="{{ $input }}">
                        <button type="submit" form="add-item-{{ $section->id }}" class="{{ $btn }} py-2">Add</button>
                    </div>
                </details>
            </section>
        @endforeach

        <div class="sticky bottom-4 z-10 mt-6 flex flex-wrap items-center justify-between gap-3 rounded-[1.6rem] bg-[#042c1f] px-5 py-4 text-white shadow-xl">
            <p class="text-sm text-white/75">Saves the category, all sections and all items on this page.</p>
            <button type="submit" class="inline-flex items-center rounded-full bg-[#BFD730] px-6 py-3 text-sm font-semibold text-[#0f241d]">Save all changes</button>
        </div>
    </form>

    <section class="mt-8 {{ $card }}">
        <h2 class="text-lg font-semibold">Add a section</h2>
        <form method="POST" action="{{ route('admin.calculator.sections.store', $category) }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <label class="w-28"><span class="{{ $label }}">Code</span><input name="code" class="{{ $input }} mt-2" placeholder="{{ (int) $category->number }}.9"></label>
            <label class="w-80"><span class="{{ $label }}">Section title</span><input name="title" class="{{ $input }} mt-2"></label>
            <button class="{{ $btn }}">Add section</button>
        </form>

        <form method="POST" action="{{ route('admin.calculator.categories.destroy', $category) }}" class="mt-8 border-t border-[#06402B]/8 pt-6"
              onsubmit="return confirm('Delete the whole category with all its sections and items? This cannot be undone.')">
            @csrf
            @method('DELETE')
            <button class="{{ $danger }} px-4 py-2 text-sm">Delete this category</button>
        </form>
    </section>

    {{-- Forms the buttons above point to (forms cannot be nested). --}}
    @foreach ($category->sections as $section)
        <form id="delete-section-{{ $section->id }}" method="POST" action="{{ route('admin.calculator.sections.destroy', $section) }}" class="hidden"
              onsubmit="return confirm('Delete section with all {{ $section->items->count() }} items?')">@csrf @method('DELETE')</form>
        <form id="add-item-{{ $section->id }}" method="POST" action="{{ route('admin.calculator.items.store', $section) }}" class="hidden">@csrf</form>
        @foreach ($section->items as $item)
            <form id="delete-item-{{ $item->id }}" method="POST" action="{{ route('admin.calculator.items.destroy', $item) }}" class="hidden"
                  onsubmit="return confirm('Delete this item?')">@csrf @method('DELETE')</form>
        @endforeach
    @endforeach
@endsection
