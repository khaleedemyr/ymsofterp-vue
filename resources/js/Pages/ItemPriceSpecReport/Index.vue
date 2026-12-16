<template>
  <AppLayout>
    <div class="w-full min-h-screen py-8 px-2 md:px-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
          <i class="fa-solid fa-tags"></i>
          Report Harga Item (Spesifikasi &amp; Merk)
        </h1>
      </div>

      <p class="text-sm text-gray-600 mb-4">
        Harga Terakhir dan Harga Sebelum diambil dari PO Foods (selain Draft/Rejected/Cancelled) untuk kombinasi
        item + satuan + supplier + spesifikasi + merk yang sama.
      </p>

      <!-- Filter & search -->
      <div class="flex flex-wrap gap-3 mb-4 items-end">
        <div class="flex-1 min-w-64">
          <label class="block text-xs text-gray-500 mb-1">Cari</label>
          <input
            v-model="filters.search"
            type="text"
            placeholder="Nama item / spesifikasi / merk / supplier..."
            class="w-full px-4 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition"
            @keyup.enter="loadData"
          />
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">Category</label>
          <select v-model="filters.category_id" class="px-4 py-2 rounded-xl border border-blue-200 shadow min-w-[170px]" @change="filters.sub_category_id = ''">
            <option value="">Semua Category</option>
            <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
          </select>
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">Sub Category</label>
          <select v-model="filters.sub_category_id" class="px-4 py-2 rounded-xl border border-blue-200 shadow min-w-[170px]">
            <option value="">Semua Sub Category</option>
            <option v-for="s in filteredSubCategories" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
          </select>
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">Supplier</label>
          <select v-model="filters.supplier_id" class="px-4 py-2 rounded-xl border border-blue-200 shadow min-w-[180px]">
            <option value="">Semua Supplier</option>
            <option v-for="s in suppliers" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
          </select>
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">PO Dari</label>
          <input type="date" v-model="filters.date_from" class="px-2 py-2 rounded-xl border border-blue-200 shadow" />
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">PO Sampai</label>
          <input type="date" v-model="filters.date_to" class="px-2 py-2 rounded-xl border border-blue-200 shadow" />
        </div>
        <label class="flex items-center gap-2 px-2 py-2 text-sm text-gray-700">
          <input type="checkbox" v-model="filters.only_spec_brand" class="rounded border-gray-300" />
          Hanya yang ada Spesifikasi/Merk
        </label>
        <button
          @click="loadData"
          :disabled="isLoading"
          class="bg-gradient-to-r from-blue-500 to-blue-700 text-white px-6 py-2 rounded-xl shadow-lg hover:shadow-2xl transition-all font-semibold flex items-center gap-2 disabled:opacity-50"
        >
          <i v-if="!isLoading" class="fa fa-download"></i>
          <i v-else class="fa fa-spinner fa-spin"></i>
          {{ isLoading ? 'Memuat...' : 'Load Data' }}
        </button>
        <button
          @click="exportFile('excel')"
          class="bg-gradient-to-r from-green-500 to-green-700 text-white px-6 py-2 rounded-xl shadow-lg hover:shadow-2xl transition-all font-semibold flex items-center gap-2"
        >
          <i class="fa fa-file-excel"></i> Export Excel
        </button>
        <button
          @click="exportFile('pdf')"
          class="bg-gradient-to-r from-red-500 to-red-700 text-white px-6 py-2 rounded-xl shadow-lg hover:shadow-2xl transition-all font-semibold flex items-center gap-2"
        >
          <i class="fa fa-file-pdf"></i> Export PDF
        </button>
      </div>

      <template v-if="isLoading && !isDataLoaded">
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-8 text-center">
          <i class="fa fa-spinner fa-spin text-blue-500 text-3xl mb-3"></i>
          <p class="text-gray-700 font-semibold">Memuat data...</p>
        </div>
      </template>

      <template v-else-if="!isDataLoaded">
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-8 text-center">
          <i class="fa fa-info-circle text-blue-500 text-4xl mb-4"></i>
          <p class="text-gray-700 text-lg font-semibold mb-2">Data Belum Dimuat</p>
          <p class="text-gray-600">Atur filter lalu klik Load Data.</p>
        </div>
      </template>

      <template v-else>
        <div v-if="summary" class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Total baris</div>
            <div class="text-xl font-bold text-gray-800">{{ summary.total_rows }}</div>
          </div>
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Category</div>
            <div class="text-xl font-bold text-blue-700">{{ summary.total_categories }}</div>
          </div>
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Sub Category</div>
            <div class="text-xl font-bold text-indigo-700">{{ summary.total_sub_categories }}</div>
          </div>
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Punya harga sebelum</div>
            <div class="text-xl font-bold text-amber-600">{{ summary.with_previous_price }}</div>
          </div>
        </div>

        <div class="flex gap-2 mb-3">
          <button class="px-3 py-1 rounded-lg border bg-white text-sm font-semibold hover:bg-blue-50" @click="expandAll">
            <i class="fa fa-angles-down mr-1"></i> Expand All
          </button>
          <button class="px-3 py-1 rounded-lg border bg-white text-sm font-semibold hover:bg-blue-50" @click="collapseAll">
            <i class="fa fa-angles-up mr-1"></i> Collapse All
          </button>
        </div>

        <div class="bg-white rounded-xl shadow-lg overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase">Nama Item</th>
                <th class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase">Spesifikasi</th>
                <th class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase">Merk</th>
                <th class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase">Supplier</th>
                <th class="px-3 py-3 text-right text-xs font-bold text-gray-700 uppercase">Harga Sebelum</th>
                <th class="px-3 py-3 text-right text-xs font-bold text-gray-700 uppercase">Harga Terakhir</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!safeGroups.length">
                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada data sesuai filter.</td>
              </tr>

              <template v-for="group in safeGroups" :key="group.name">
                <!-- Category -->
                <tr
                  class="bg-blue-100 cursor-pointer hover:bg-blue-200 border-t"
                  @click="toggleCategory(group.name)"
                >
                  <td colspan="6" class="px-3 py-2 font-bold text-blue-900">
                    <i class="fa-solid mr-2" :class="isCategoryOpen(group.name) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                    {{ group.name }}
                    <span class="ml-2 text-xs font-semibold text-blue-700">({{ group.count }} baris)</span>
                  </td>
                </tr>

                <template v-if="isCategoryOpen(group.name)">
                  <template v-for="sub in group.sub_categories" :key="group.name + '|' + sub.name">
                    <!-- Sub Category -->
                    <tr
                      class="bg-gray-100 cursor-pointer hover:bg-gray-200"
                      @click="toggleSub(group.name, sub.name)"
                    >
                      <td colspan="6" class="px-3 py-2 pl-8 font-semibold text-gray-800">
                        <i class="fa-solid mr-2" :class="isSubOpen(group.name, sub.name) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                        {{ sub.name }}
                        <span class="ml-2 text-xs font-medium text-gray-500">({{ sub.count }} baris)</span>
                      </td>
                    </tr>

                    <template v-if="isSubOpen(group.name, sub.name)">
                      <tr
                        v-for="(item, idx) in sub.items"
                        :key="group.name + sub.name + idx"
                        class="hover:bg-gray-50 border-t border-gray-100 align-top"
                      >
                        <td class="px-3 py-2 pl-14">
                          <div class="font-medium text-gray-800">{{ item.item_name }}</div>
                          <div v-if="item.unit_name" class="text-xs text-gray-400">{{ item.unit_name }}</div>
                        </td>
                        <td class="px-3 py-2 whitespace-pre-line">{{ item.specification || '-' }}</td>
                        <td class="px-3 py-2">{{ item.brand || '-' }}</td>
                        <td class="px-3 py-2">{{ item.supplier_name || '-' }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                          <template v-if="item.previous_price !== null">
                            {{ formatCurrency(item.previous_price) }}
                            <div class="text-xs text-gray-400">{{ formatDate(item.previous_date) }} · {{ item.previous_po_number }}</div>
                          </template>
                          <span v-else class="text-gray-400">-</span>
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                          <span class="font-semibold" :class="priceClass(item)">{{ formatCurrency(item.last_price) }}</span>
                          <div class="text-xs text-gray-400">{{ formatDate(item.last_date) }} · {{ item.last_po_number }}</div>
                        </td>
                      </tr>
                    </template>
                  </template>
                </template>
              </template>
            </tbody>
          </table>
        </div>
      </template>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  groups: { type: Array, default: null },
  summary: Object,
  categories: { type: Array, default: () => [] },
  subCategories: { type: Array, default: () => [] },
  suppliers: { type: Array, default: () => [] },
  filters: Object,
  dataLoaded: { type: Boolean, default: false },
});

const filters = ref({
  search: props.filters?.search || '',
  category_id: props.filters?.category_id ? String(props.filters.category_id) : '',
  sub_category_id: props.filters?.sub_category_id ? String(props.filters.sub_category_id) : '',
  supplier_id: props.filters?.supplier_id ? String(props.filters.supplier_id) : '',
  date_from: props.filters?.date_from || '',
  date_to: props.filters?.date_to || '',
  only_spec_brand: !!props.filters?.only_spec_brand,
});

const isDataLoaded = ref(!!props.dataLoaded);
const isLoading = ref(false);
const openCategories = ref({});
const openSubs = ref({});

watch(
  () => props.dataLoaded,
  (v) => { isDataLoaded.value = !!v; },
  { immediate: true }
);

const safeGroups = computed(() => (Array.isArray(props.groups) ? props.groups : []));

const filteredSubCategories = computed(() => {
  if (!filters.value.category_id) return props.subCategories;
  return props.subCategories.filter((s) => String(s.category_id) === String(filters.value.category_id));
});

const subKey = (cat, sub) => `${cat}|${sub}`;
const isCategoryOpen = (name) => !!openCategories.value[name];
const isSubOpen = (cat, sub) => openSubs.value[subKey(cat, sub)] !== false; // default terbuka saat category dibuka

function toggleCategory(name) {
  openCategories.value = { ...openCategories.value, [name]: !openCategories.value[name] };
}

function toggleSub(cat, sub) {
  const key = subKey(cat, sub);
  openSubs.value = { ...openSubs.value, [key]: !isSubOpen(cat, sub) };
}

function expandAll() {
  const cats = {};
  const subs = {};
  safeGroups.value.forEach((g) => {
    cats[g.name] = true;
    g.sub_categories.forEach((s) => { subs[subKey(g.name, s.name)] = true; });
  });
  openCategories.value = cats;
  openSubs.value = subs;
}

function collapseAll() {
  openCategories.value = {};
  openSubs.value = {};
}

// Jika user sedang mencari/filter spesifik, langsung buka semua hasil.
watch(
  () => props.groups,
  () => {
    openCategories.value = {};
    openSubs.value = {};
    if (filters.value.search || filters.value.category_id || filters.value.sub_category_id) {
      expandAll();
    }
  }
);

function queryParams() {
  return {
    search: filters.value.search || undefined,
    category_id: filters.value.category_id || undefined,
    sub_category_id: filters.value.sub_category_id || undefined,
    supplier_id: filters.value.supplier_id || undefined,
    date_from: filters.value.date_from || undefined,
    date_to: filters.value.date_to || undefined,
    only_spec_brand: filters.value.only_spec_brand ? 1 : 0,
  };
}

function loadData() {
  isLoading.value = true;
  router.get(route('item-price-spec-report.index'), { load_data: 1, ...queryParams() }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onFinish: () => { isLoading.value = false; },
  });
}

function exportFile(type) {
  const params = new URLSearchParams();
  Object.entries(queryParams()).forEach(([key, value]) => {
    if (value === undefined || value === null || value === '') return;
    params.set(key, String(value));
  });
  const name = type === 'pdf' ? 'item-price-spec-report.export-pdf' : 'item-price-spec-report.export-excel';
  window.location.href = `${route(name)}?${params.toString()}`;
}

function formatDate(date) {
  if (!date) return '-';
  return new Date(date).toLocaleDateString('id-ID');
}

function formatCurrency(val) {
  const n = Number(val || 0);
  return n.toLocaleString('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

function priceClass(item) {
  if (item.previous_price === null) return 'text-gray-800';
  const diff = Number(item.last_price) - Number(item.previous_price);
  if (Math.abs(diff) < 0.0001) return 'text-gray-800';
  return diff > 0 ? 'text-red-600' : 'text-green-700';
}
</script>
