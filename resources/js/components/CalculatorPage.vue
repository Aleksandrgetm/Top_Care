<script setup>
import { computed, onMounted, ref, watch } from 'vue';

const data = window.TopCareCalculator ?? { settings: {}, categories: [] };
const settings = data.settings ?? {};
const categories = data.categories ?? [];
const vatRate = Number(settings.vat_rate ?? 21);
const STORAGE_KEY = 'topcare-calculator-v1';

const itemsById = new Map();
categories.forEach((category) => category.sections.forEach((section) => section.items.forEach((item) => {
    itemsById.set(item.id, { ...item, categoryTitle: category.title });
})));

const quantities = ref({});
const activeCategory = ref('all');
const search = ref('');
const onlySelected = ref(false);
const withVat = ref(false);

const form = ref({ name: '', phone: '', email: '', comment: '' });
const errors = ref({});
const sending = ref(false);
const sentMessage = ref('');
const sendError = ref('');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

onMounted(() => {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}');
        Object.entries(saved.quantities ?? {}).forEach(([id, qty]) => {
            if (itemsById.has(Number(id)) && Number(qty) > 0) quantities.value[id] = Number(qty);
        });
        withVat.value = Boolean(saved.withVat);
    } catch {
        // Ignore a broken saved state.
    }
});

watch([quantities, withVat], () => {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ quantities: quantities.value, withVat: withVat.value }));
    } catch {
        // Private mode: the calculator still works, it just isn't remembered.
    }
}, { deep: true });

const money = (value) => new Intl.NumberFormat('lv-LV', { style: 'currency', currency: 'EUR' }).format(value);
const priceNumber = (value) => new Intl.NumberFormat('lv-LV', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
const isPriced = (item) => (item.price_type === 'fixed' || item.price_type === 'from') && item.price !== null;
const qty = (item) => Number(quantities.value[item.id] ?? 0);
const lineCents = (item) => (isPriced(item) ? Math.round(qty(item) * item.price * 100) : 0);

const setQty = (item, raw) => {
    const value = Number(String(raw).replace(/\s/g, '').replace(',', '.'));
    if (!Number.isFinite(value) || value <= 0) {
        delete quantities.value[item.id];
    } else {
        quantities.value[item.id] = Math.min(Math.round(value * 100) / 100, 1000000);
    }
};

const step = (item, delta) => setQty(item, Math.max(0, qty(item) + delta));

const normalize = (text) => (text ?? '').toLocaleLowerCase('lv').normalize('NFD').replace(/[̀-ͯ]/g, '');

const visibleCategories = computed(() => {
    const needle = normalize(search.value.trim());

    return categories
        .filter((category) => activeCategory.value === 'all' || category.id === activeCategory.value || needle)
        .map((category) => ({
            ...category,
            sections: category.sections
                .map((section) => ({
                    ...section,
                    items: section.items.filter((item) => {
                        if (onlySelected.value && !qty(item)) return false;
                        if (!needle) return true;
                        return normalize(`${item.code} ${item.title} ${section.title} ${category.title}`).includes(needle);
                    }),
                }))
                .filter((section) => section.items.length),
        }))
        .filter((category) => category.sections.length);
});

const selected = computed(() => Object.keys(quantities.value)
    .map((id) => itemsById.get(Number(id)))
    .filter(Boolean));

const netCents = computed(() => selected.value.reduce((sum, item) => sum + lineCents(item), 0));
const vatCents = computed(() => Math.round(netCents.value * vatRate / 100));
const hasFrom = computed(() => selected.value.some((item) => item.price_type === 'from'));
const onRequestCount = computed(() => selected.value.filter((item) => !isPriced(item)).length);
const totalCents = computed(() => netCents.value + (withVat.value ? vatCents.value : 0));
const categoryCount = (category) => category.sections.reduce(
    (count, section) => count + section.items.filter((item) => qty(item)).length, 0,
);

const clearAll = () => {
    if (window.confirm('Notīrīt visu aprēķinu?')) quantities.value = {};
};

const requestHeaders = (accept) => ({ 'Content-Type': 'application/json', Accept: accept, 'X-CSRF-TOKEN': csrfToken });
const selectionPayload = () => ({
    with_vat: withVat.value,
    items: selected.value.map((item) => ({ id: item.id, quantity: qty(item) })),
});

const downloading = ref(false);
const downloadError = ref('');

const downloadPdf = async () => {
    downloadError.value = '';
    downloading.value = true;
    try {
        const response = await fetch('/kalkulators/pdf', {
            method: 'POST',
            headers: requestHeaders('application/pdf, application/json'),
            body: JSON.stringify(selectionPayload()),
        });
        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            downloadError.value = response.status === 422 && result.message
                ? result.message
                : 'Neizdevās sagatavot PDF. Lūdzu, pārlādējiet lapu un mēģiniet vēlreiz.';
            return;
        }
        const name = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1] ?? 'top-care-aprekins.pdf';
        const url = URL.createObjectURL(await response.blob());
        const link = document.createElement('a');
        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 10000);
    } catch {
        downloadError.value = 'Neizdevās lejupielādēt PDF. Pārbaudiet interneta savienojumu.';
    } finally {
        downloading.value = false;
        if (downloadError.value) goToSummary();
    }
};

const goToSummary = () => document.getElementById('kalkulatora-kopsavilkums')?.scrollIntoView({ behavior: 'smooth' });

const submit = async () => {
    errors.value = {};
    sendError.value = '';
    sentMessage.value = '';

    if (!selected.value.length) {
        sendError.value = 'Lūdzu, vispirms ievadiet apjomu vismaz vienam darbam.';
        return;
    }

    sending.value = true;
    try {
        const response = await fetch('/kalkulators/pieprasijums', {
            method: 'POST',
            headers: requestHeaders('application/json'),
            body: JSON.stringify({
                ...form.value,
                ...selectionPayload(),
            }),
        });
        const result = await response.json().catch(() => ({}));

        if (response.ok && result.success) {
            sentMessage.value = result.message;
            form.value = { name: '', phone: '', email: '', comment: '' };
            return;
        }
        if (response.status === 422) {
            errors.value = Object.fromEntries(Object.entries(result.errors ?? {}).map(([key, list]) => [key, list[0]]));
            sendError.value = result.message && !result.errors?.name && !result.errors?.phone ? result.message : '';
            return;
        }
        if (response.status === 429) {
            sendError.value = 'Pārāk daudz mēģinājumu. Lūdzu, pagaidiet minūti.';
            return;
        }
        sendError.value = result.message ?? 'Neizdevās nosūtīt. Lūdzu, zvaniet +371 28842265.';
    } catch {
        sendError.value = 'Neizdevās nosūtīt. Pārbaudiet interneta savienojumu.';
    } finally {
        sending.value = false;
    }
};
</script>

<template>
    <div class="bg-[#f7faf7] pb-32">
        <section class="pt-36 pb-10 sm:pt-40">
            <div class="mx-auto max-w-[1320px] px-5 sm:px-8 lg:px-10">
                <nav aria-label="Navigācija" class="text-sm text-[#60716a]">
                    <a href="/" class="hover:underline">Sākums</a> / <span>Kalkulators</span>
                </nav>
                <p class="section-kicker mt-6">CENAS 2027</p>
                <h1 class="section-title mt-4 max-w-[900px]">{{ settings.title }}</h1>
                <p class="mt-6 max-w-[760px] text-base leading-8 text-[#56665f]">{{ settings.intro }}</p>
                <div class="mt-6 flex flex-wrap items-center gap-3 text-sm text-[#56665f]">
                    <span class="rounded-full bg-white px-4 py-2 shadow-sm">{{ settings.vat_note }}</span>
                    <span v-if="settings.valid_text" class="rounded-full bg-white px-4 py-2 shadow-sm">{{ settings.valid_text }}</span>
                    <span class="rounded-full bg-white px-4 py-2 shadow-sm">
                        <b class="text-[#06402B]">bez</b> — tikai darbs · <b class="text-[#7a5d00]">ar</b> — ar materiāliem
                    </span>
                    <a
                        v-if="settings.pricelist_pdf"
                        :href="`/media/${settings.pricelist_pdf}`"
                        target="_blank"
                        rel="noopener"
                        class="rounded-full border border-[#06402B]/20 px-4 py-2 font-semibold text-[#06402B] hover:bg-white"
                    >Lejupielādēt cenrādi (PDF)</a>
                </div>
            </div>
        </section>

        <div class="sticky top-[72px] z-20 border-y border-[#06402B]/8 bg-[#f7faf7]/95 backdrop-blur">
            <div class="mx-auto flex max-w-[1320px] flex-col gap-3 px-5 py-3 sm:px-8 lg:px-10">
                <div class="flex flex-wrap items-center gap-3">
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Meklēt darbu, piem. trapis, bruģis, flīzes…"
                        aria-label="Meklēt darbu"
                        class="min-w-[220px] flex-1 rounded-full border border-[#06402B]/15 bg-white px-5 py-2.5 text-sm outline-none focus:border-[#06402B]/50"
                    >
                    <label class="flex items-center gap-2 text-sm text-[#244338]">
                        <input v-model="onlySelected" type="checkbox"> Tikai izvēlētie
                    </label>
                </div>
                <div class="-mx-1 flex gap-2 overflow-x-auto pb-1">
                    <button
                        type="button"
                        class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="activeCategory === 'all' ? 'bg-[#06402B] text-white' : 'bg-white text-[#244338] hover:bg-[#e6efe9]'"
                        @click="activeCategory = 'all'"
                    >Visi darbi</button>
                    <button
                        v-for="category in categories"
                        :key="category.id"
                        type="button"
                        class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="activeCategory === category.id ? 'bg-[#06402B] text-white' : 'bg-white text-[#244338] hover:bg-[#e6efe9]'"
                        @click="activeCategory = category.id"
                    >
                        {{ category.title }}
                        <span v-if="categoryCount(category)" class="ml-1 rounded-full bg-[#BFD730] px-2 text-xs text-[#0f241d]">{{ categoryCount(category) }}</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="mx-auto max-w-[1320px] px-5 pt-8 sm:px-8 lg:px-10">
            <p v-if="!visibleCategories.length" class="rounded-[1.5rem] bg-white p-8 text-center text-[#56665f]">
                Nekas netika atrasts. Pamēģiniet citu vārdu vai <a href="/kontakti" class="font-semibold text-[#06402B] underline">jautājiet mums</a>.
            </p>

            <section
                v-for="category in visibleCategories"
                :key="category.id"
                class="mb-8 overflow-hidden rounded-[1.8rem] border border-white bg-white shadow-[0_20px_55px_rgba(6,64,43,0.05)]"
            >
                <header class="border-b border-[#06402B]/8 px-5 py-5 sm:px-7">
                    <h2 class="text-xl font-semibold text-[#12261f] sm:text-2xl">
                        <span class="mr-2 text-[#9aac3a]">{{ category.number }}</span>{{ category.title }}
                    </h2>
                    <p v-if="category.description" class="mt-2 text-sm leading-6 text-[#5c6d66]">{{ category.description }}</p>
                </header>

                <div v-for="section in category.sections" :key="section.id">
                    <h3 v-if="section.title" class="bg-[#f2f6f3] px-5 py-2.5 text-sm font-semibold text-[#244338] sm:px-7">
                        {{ section.code }} {{ section.title }}
                    </h3>
                    <div
                        v-for="item in section.items"
                        :key="item.id"
                        class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2 border-b border-[#06402B]/6 px-5 py-3 last:border-b-0 sm:px-7 md:grid-cols-[1fr_120px_150px_130px]"
                        :class="qty(item) ? 'bg-[#f6fbe6]' : ''"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-[#12261f]">
                                <span class="mr-1 text-xs text-[#8a9a93]">{{ item.code }}</span>{{ item.title }}
                            </p>
                            <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-[#60716a]">
                                <span
                                    v-if="item.materials"
                                    class="rounded-full px-2 py-0.5 font-semibold"
                                    :class="item.materials === 'ar' ? 'bg-[#fff4cc] text-[#7a5d00]' : 'bg-[#e6efe9] text-[#06402B]'"
                                    :title="item.materials === 'ar' ? 'Cena ar materiāliem' : 'Cena bez materiāliem (tikai darbs)'"
                                >{{ item.materials }}</span>
                                <span class="md:hidden">
                                    <template v-if="isPriced(item)">{{ item.price_type === 'from' ? 'no ' : '' }}{{ priceNumber(item.price) }} € / {{ item.unit }}</template>
                                    <template v-else>{{ item.price_note || 'pēc tāmes' }}</template>
                                </span>
                            </p>
                        </div>
                        <p class="hidden text-right text-sm text-[#244338] md:block">
                            <template v-if="isPriced(item)">
                                <span v-if="item.price_type === 'from'" class="text-xs text-[#60716a]">no </span>{{ priceNumber(item.price) }} €
                                <span class="block text-xs text-[#8a9a93]">par {{ item.unit }}</span>
                            </template>
                            <span v-else class="text-xs italic text-[#60716a]">{{ item.price_note || 'pēc tāmes' }}</span>
                        </p>
                        <div class="col-span-1 flex items-center justify-end gap-1 md:col-span-1">
                            <button type="button" class="h-9 w-9 rounded-full border border-[#06402B]/15 text-lg leading-none text-[#06402B] hover:bg-[#e6efe9]" :aria-label="`Samazināt: ${item.title}`" @click="step(item, -1)">−</button>
                            <input
                                :value="qty(item) ? String(qty(item)).replace('.', ',') : ''"
                                type="text"
                                inputmode="decimal"
                                placeholder="0"
                                :aria-label="`Apjoms (${item.unit}): ${item.title}`"
                                class="h-9 w-16 rounded-xl border border-[#06402B]/15 bg-white px-2 text-center text-sm outline-none focus:border-[#06402B]/50"
                                @input="setQty(item, $event.target.value)"
                            >
                            <button type="button" class="h-9 w-9 rounded-full border border-[#06402B]/15 text-lg leading-none text-[#06402B] hover:bg-[#e6efe9]" :aria-label="`Palielināt: ${item.title}`" @click="step(item, 1)">+</button>
                            <span class="w-10 text-xs text-[#60716a]">{{ item.unit }}</span>
                        </div>
                        <p class="col-span-2 text-right text-sm font-semibold text-[#12261f] md:col-span-1">
                            <template v-if="qty(item)">
                                <template v-if="isPriced(item)">{{ money(lineCents(item) / 100) }}</template>
                                <span v-else class="text-xs font-normal italic text-[#60716a]">{{ item.price_note || 'pēc tāmes' }}</span>
                            </template>
                            <span v-else class="hidden text-[#c3cec9] md:inline">—</span>
                        </p>
                    </div>
                </div>
            </section>

            <section id="kalkulatora-kopsavilkums" class="mt-12 scroll-mt-56 grid gap-8 lg:grid-cols-[1.1fr_1fr]">
                <div class="rounded-[1.8rem] bg-white p-6 shadow-[0_20px_55px_rgba(6,64,43,0.05)] sm:p-8">
                    <h2 class="text-2xl font-semibold text-[#12261f]">Jūsu aprēķins</h2>
                    <p v-if="!selected.length" class="mt-4 text-sm text-[#5c6d66]">Ievadiet apjomu pie vajadzīgajiem darbiem, un tie parādīsies šeit.</p>
                    <ul v-else class="mt-4 divide-y divide-[#06402B]/8 text-sm">
                        <li v-for="item in selected" :key="item.id" class="flex items-start justify-between gap-4 py-2">
                            <span>
                                {{ item.title }}
                                <span class="block text-xs text-[#60716a]">{{ String(qty(item)).replace('.', ',') }} {{ item.unit }} · {{ item.categoryTitle }}</span>
                            </span>
                            <span class="shrink-0 font-semibold">
                                <template v-if="isPriced(item)">{{ money(lineCents(item) / 100) }}</template>
                                <span v-else class="text-xs font-normal italic text-[#60716a]">{{ item.price_note || 'pēc tāmes' }}</span>
                            </span>
                        </li>
                    </ul>
                    <dl class="mt-6 space-y-2 border-t border-[#06402B]/10 pt-4 text-sm">
                        <div class="flex justify-between"><dt>Kopā bez PVN</dt><dd class="font-semibold">{{ hasFrom ? 'no ' : '' }}{{ money(netCents / 100) }}</dd></div>
                        <div v-if="withVat" class="flex justify-between"><dt>PVN {{ vatRate }}%</dt><dd>{{ money(vatCents / 100) }}</dd></div>
                        <div v-if="withVat" class="flex justify-between text-base"><dt class="font-semibold">Kopā ar PVN</dt><dd class="font-semibold">{{ hasFrom ? 'no ' : '' }}{{ money((netCents + vatCents) / 100) }}</dd></div>
                    </dl>
                    <label class="mt-4 flex items-center gap-2 text-sm"><input v-model="withVat" type="checkbox"> Rādīt summu ar PVN {{ vatRate }}%</label>
                    <p v-if="onRequestCount" class="mt-3 text-xs text-[#7a5d00]">{{ onRequestCount }} darbu cenu noteiksim tāmē pēc apsekošanas.</p>
                    <p class="mt-4 text-xs leading-5 text-[#60716a]">{{ settings.disclaimer }}</p>
                    <button
                        v-if="selected.length"
                        type="button"
                        :disabled="downloading"
                        class="mt-6 w-full rounded-full border border-[#06402B]/25 px-6 py-3.5 text-sm font-semibold text-[#06402B] transition hover:bg-[#f2f6f3] disabled:opacity-60"
                        @click="downloadPdf"
                    >{{ downloading ? 'Sagatavo PDF…' : 'Lejupielādēt aprēķinu (PDF)' }}</button>
                    <p v-if="downloadError" role="alert" class="mt-3 text-sm text-[#a12626]">{{ downloadError }}</p>
                </div>

                <form class="rounded-[1.8rem] bg-[#06402B] p-6 text-white sm:p-8" novalidate @submit.prevent="submit">
                    <h2 class="text-2xl font-semibold text-white">Nosūtīt aprēķinu un saņemt tāmi</h2>
                    <p class="mt-2 text-sm text-white/75">Aprēķins tiks nosūtīts mums. Sazināsimies, precizēsim darbus un vienosimies par bezmaksas apsekošanu.</p>
                    <div class="mt-6 grid gap-4">
                        <label class="text-sm">Vārds *
                            <input v-model="form.name" required autocomplete="name" class="mt-1 w-full rounded-xl bg-white px-4 py-3 text-[#12261f] outline-none">
                            <span v-if="errors.name" class="mt-1 block text-xs text-[#ffd6d6]">{{ errors.name }}</span>
                        </label>
                        <label class="text-sm">Tālrunis *
                            <input v-model="form.phone" required type="tel" autocomplete="tel" class="mt-1 w-full rounded-xl bg-white px-4 py-3 text-[#12261f] outline-none">
                            <span v-if="errors.phone" class="mt-1 block text-xs text-[#ffd6d6]">{{ errors.phone }}</span>
                        </label>
                        <label class="text-sm">E-pasts (saņemsiet kopiju)
                            <input v-model="form.email" type="email" autocomplete="email" class="mt-1 w-full rounded-xl bg-white px-4 py-3 text-[#12261f] outline-none">
                            <span v-if="errors.email" class="mt-1 block text-xs text-[#ffd6d6]">{{ errors.email }}</span>
                        </label>
                        <label class="text-sm">Komentārs (adrese, termiņš, piezīmes)
                            <textarea v-model="form.comment" rows="3" class="mt-1 w-full rounded-xl bg-white px-4 py-3 text-[#12261f] outline-none"></textarea>
                        </label>
                    </div>
                    <p v-if="sendError || errors.items" class="mt-4 rounded-xl bg-white/10 px-4 py-3 text-sm text-[#ffd6d6]">{{ sendError || errors.items }}</p>
                    <p v-if="sentMessage" class="mt-4 rounded-xl bg-[#BFD730] px-4 py-3 text-sm font-semibold text-[#0f241d]">{{ sentMessage }}</p>
                    <button type="submit" :disabled="sending" class="mt-6 w-full rounded-full bg-[#BFD730] px-6 py-3.5 text-sm font-semibold text-[#0f241d] transition hover:brightness-105 disabled:opacity-60">
                        {{ sending ? 'Sūta…' : 'Nosūtīt aprēķinu' }}
                    </button>
                    <p class="mt-3 text-xs text-white/60">Nosūtot piekrītat <a href="/privatuma-politika" class="underline">privātuma politikai</a>.</p>
                </form>
            </section>
        </div>

        <div v-if="selected.length" class="fixed inset-x-0 bottom-0 z-30 border-t border-white/10 bg-[#042c1f] text-white shadow-[0_-12px_30px_rgba(0,0,0,0.18)]">
            <div class="mx-auto flex max-w-[1320px] flex-wrap items-center justify-between gap-3 px-5 py-3 sm:px-8 lg:px-10">
                <div>
                    <p class="text-xs text-white/65">{{ selected.length }} darbi · {{ withVat ? `ar PVN ${vatRate}%` : 'bez PVN' }}</p>
                    <p class="text-xl font-semibold">{{ hasFrom ? 'no ' : '' }}{{ money(totalCents / 100) }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="rounded-full border border-white/20 px-4 py-2.5 text-sm hover:bg-white/10" @click="clearAll">Notīrīt</button>
                    <button type="button" :disabled="downloading" aria-label="Lejupielādēt aprēķinu PDF formātā" class="rounded-full border border-white/20 px-4 py-2.5 text-sm hover:bg-white/10 disabled:opacity-60" @click="downloadPdf">PDF</button>
                    <button type="button" class="rounded-full bg-[#BFD730] px-5 py-2.5 text-sm font-semibold text-[#0f241d]" @click="goToSummary">Nosūtīt aprēķinu</button>
                </div>
            </div>
        </div>
    </div>
</template>
