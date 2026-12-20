{{-- Full price list as plain HTML for crawlers and visitors without JavaScript. --}}
<p>{{ $calculator['settings']['vat_note'] }} {{ $calculator['settings']['valid_text'] }}</p>
@foreach ($calculator['categories'] as $category)
    <section>
        <h2>{{ $category['number'] }} {{ $category['title'] }}</h2>
        @if ($category['description'])
            <p>{{ $category['description'] }}</p>
        @endif
        <table>
            <thead><tr><th>Darbs</th><th>Mērv.</th><th>Mat.</th><th>Cena, EUR</th></tr></thead>
            <tbody>
                @foreach ($category['sections'] as $section)
                    @if ($section['title'])
                        <tr><th colspan="4">{{ $section['code'] }} {{ $section['title'] }}</th></tr>
                    @endif
                    @foreach ($section['items'] as $item)
                        <tr>
                            <td>{{ $item['code'] }} {{ $item['title'] }}</td>
                            <td>{{ $item['unit'] }}</td>
                            <td>{{ $item['materials'] ?? '—' }}</td>
                            <td>
                                @if (in_array($item['price_type'], ['fixed', 'from'], true) && $item['price'] !== null)
                                    {{ $item['price_type'] === 'from' ? 'no ' : '' }}{{ number_format($item['price'], 2, ',', ' ') }}
                                @else
                                    {{ $item['price_note'] ?: 'pēc tāmes' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </section>
@endforeach
<p>{{ $calculator['settings']['disclaimer'] }}</p>
