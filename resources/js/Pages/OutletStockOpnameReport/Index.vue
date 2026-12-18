<template>
  <AppLayout>
    <div class="w-full py-8 px-2 md:px-6">
      <div class="flex items-center justify-between mb-6 gap-3 flex-wrap">
        <h1 class="text-2xl font-bold flex items-center gap-2 text-gray-800">
          <i class="fa-solid fa-clipboard-list text-blue-500"></i>
          Report Stock Opname Outlet
        </h1>
      </div>

      <div class="bg-white rounded-xl shadow-xl p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Outlet</label>
            <select
              v-model="filters.outlet_id"
              @change="onOutletChange"
              class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
              :disabled="!outletSelectable"
              :class="{ 'bg-gray-100 cursor-not-allowed': !outletSelectable }"
            >
              <option value="">Semua Outlet</option>
              <option v-for="outlet in outlets" :key="outlet.id" :value="String(outlet.id)">
                {{ outlet.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Warehouse</label>
            <select
              v-model="filters.warehouse_outlet_id"
              class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
              :disabled="!filters.outlet_id"
            >
              <option value="">Semua Warehouse</option>
              <option v-for="warehouse in warehouseOutlets" :key="warehouse.id" :value="String(warehouse.id)">
                {{ warehouse.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
            <select
              v-model="filters.status"
              class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Semua Status</option>
              <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Dari Tanggal</label>
            <input type="date" v-model="filters.date_from" class="w-full border border-gray-300 rounded-md px-3 py-2" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Sampai Tanggal</label>
            <input type="date" v-model="filters.date_to" class="w-full border border-gray-300 rounded-md px-3 py-2" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Per Halaman</label>
            <select v-model="filters.per_page" class="w-full border border-gray-300 rounded-md px-3 py-2">
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
              <option :value="200">200</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2">Cari</label>
            <input
              type="text"
              v-model="filters.search"
              placeholder="No. opname / notes..."
              class="w-full border border-gray-300 rounded-md px-3 py-2"
              @keyup.enter="loadReport"
            />
          </div>
          <div class="flex flex-wrap gap-3 items-center">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
              <input type="checkbox" v-model="filters.only_diff" class="rounded border-gray-300" />
              Hanya yang ada selisih
            </label>
            <button
              @click="loadReport"
              :disabled="loading"
              class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 transition disabled:opacity-50 font-semibold"
            >
              <i v-if="loading" class="fa-solid fa-spinner fa-spin mr-1"></i>
              <i v-else class="fa-solid fa-search mr-1"></i>
              {{ loading ? 'Loading...' : 'Load Data' }}
            </button>
          </div>
        </div>
      </div>

      <div v-if="loading" class="bg-white rounded-xl shadow-xl p-12 text-center">
        <i class="fa-solid fa-spinner fa-spin text-4xl text-blue-500 mb-4"></i>
        <p class="text-lg font-medium text-gray-700">Memuat data...</p>
      </div>

      <template v-else-if="!dataLoaded">
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-8 text-center">
          <i class="fa fa-info-circle text-blue-500 text-4xl mb-4"></i>
          <p class="text-gray-700 text-lg font-semibold mb-2">Data Belum Dimuat</p>
          <p class="text-gray-600">Atur filter lalu klik Load Data.</p>
        </div>
      </template>

      <template v-else-if="safeOpnames.length">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Total Nilai System</div>
            <div class="text-lg font-bold text-gray-800">{{ formatCurrency(totals.total_value_system) }}</div>
          </div>
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Total Nilai Fisik</div>
            <div class="text-lg font-bold text-blue-700">{{ formatCurrency(totals.total_value_physical) }}</div>
          </div>
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Total Nilai Selisih</div>
            <div class="text-lg font-bold" :class="getValueClass(totals.total_value_diff)">
              {{ formatCurrencyWithSign(totals.total_value_diff) }}
            </div>
          </div>
          <div class="bg-white rounded-xl shadow p-4 border">
            <div class="text-xs text-gray-500">Jumlah Stock Opname</div>
            <div class="text-lg font-bold text-gray-800">{{ pagination.total_items }}</div>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">No. Opname</th>
                <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Tanggal</th>
                <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Outlet</th>
                <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Warehouse</th>
                <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Status</th>
                <th class="px-4 py-3 text-right text-xs font-bold text-gray-600 uppercase">Items</th>
                <th class="px-4 py-3 text-right text-xs font-bold text-gray-600 uppercase">Ada Selisih</th>
                <th class="px-4 py-3 text-right text-xs font-bold text-gray-600 uppercase">Nilai Selisih</th>
                <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Created By</th>
                <th class="px-4 py-3 text-center text-xs font-bold text-gray-600 uppercase">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="opname in safeOpnames" :key="opname.id" class="hover:bg-gray-50">
                <td class="px-4 py-3 font-semibold text-gray-900">{{ opname.opname_number }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ formatDate(opname.opname_date) }}</td>
                <td class="px-4 py-3">{{ opname.outlet }}</td>
                <td class="px-4 py-3">{{ opname.warehouse_outlet }}</td>
                <td class="px-4 py-3">
                  <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold" :class="getStatusClass(opname.status)">
                    {{ opname.status }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right">{{ opname.items_count }}</td>
                <td class="px-4 py-3 text-right">{{ opname.diff_items_count }}</td>
                <td class="px-4 py-3 text-right font-semibold" :class="getValueClass(opname.total_value_diff)">
                  {{ formatCurrencyWithSign(opname.total_value_diff) }}
                </td>
                <td class="px-4 py-3">{{ opname.created_by }}</td>
                <td class="px-4 py-3 text-center">
                  <Link
                    :href="route('outlet-stock-opname-report.show', opname.id)"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700"
                  >
                    <i class="fa-solid fa-eye"></i> View
                  </Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row justify-between items-center gap-4 p-4 bg-white rounded-xl shadow border">
          <div class="text-sm text-gray-700">
            Menampilkan
            <span class="font-semibold">{{ ((pagination.current_page - 1) * pagination.per_page) + 1 }}</span>
            -
            <span class="font-semibold">{{ Math.min(pagination.current_page * pagination.per_page, pagination.total_items) }}</span>
            dari
            <span class="font-semibold">{{ pagination.total_items }}</span>
            stock opname
          </div>
          <div class="flex gap-2">
            <button
              v-if="pagination.current_page > 1"
              @click="goToPage(pagination.current_page - 1)"
              class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300"
            >
              Sebelumnya
            </button>
            <button
              v-if="pagination.current_page < pagination.total_pages"
              @click="goToPage(pagination.current_page + 1)"
              class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300"
            >
              Selanjutnya
            </button>
          </div>
        </div>
      </template>

      <div v-else class="bg-white rounded-xl shadow-xl p-12 text-center">
        <i class="fa-solid fa-inbox text-gray-400 text-6xl mb-4"></i>
        <p class="text-gray-500 text-lg font-medium">Tidak ada data stock opname</p>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  stockOpnames: { type: Array, default: () => [] },
  outlets: { type: Array, default: () => [] },
  warehouseOutlets: { type: Array, default: () => [] },
  statuses: { type: Array, default: () => [] },
  totals: { type: Object, default: () => ({}) },
  pagination: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) },
  dataLoaded: { type: Boolean, default: false },
  user_outlet_id: { type: [Number, String], default: null },
});

const loading = ref(false);
const dataLoaded = ref(!!props.dataLoaded);
const outlets = ref(props.outlets || []);
const warehouseOutlets = ref(props.warehouseOutlets || []);
const statuses = ref(props.statuses || []);
const totals = ref(props.totals || {});
const pagination = ref(props.pagination || {});
const filters = ref({
  outlet_id: props.filters?.outlet_id ? String(props.filters.outlet_id) : '',
  warehouse_outlet_id: props.filters?.warehouse_outlet_id ? String(props.filters.warehouse_outlet_id) : '',
  status: props.filters?.status || '',
  date_from: props.filters?.date_from || '',
  date_to: props.filters?.date_to || '',
  search: props.filters?.search || '',
  only_diff: !!props.filters?.only_diff,
  per_page: props.filters?.per_page || 50,
  page: props.filters?.page || 1,
});

const safeOpnames = computed(() => (Array.isArray(props.stockOpnames) ? props.stockOpnames : []));
const outletSelectable = computed(() => String(props.user_outlet_id) === '1');

watch(() => props.dataLoaded, (v) => { dataLoaded.value = !!v; }, { immediate: true });
watch(() => props.warehouseOutlets, (v) => { warehouseOutlets.value = v || []; });
watch(() => props.totals, (v) => { totals.value = v || {}; });
watch(() => props.pagination, (v) => { pagination.value = v || {}; });

function queryParams(includeLoad = false) {
  const params = {
    outlet_id: filters.value.outlet_id || undefined,
    warehouse_outlet_id: filters.value.warehouse_outlet_id || undefined,
    status: filters.value.status || undefined,
    date_from: filters.value.date_from || undefined,
    date_to: filters.value.date_to || undefined,
    search: filters.value.search || undefined,
    only_diff: filters.value.only_diff ? 1 : 0,
    per_page: filters.value.per_page || 50,
    page: filters.value.page || 1,
  };
  if (includeLoad) params.load = 1;
  return params;
}

function onOutletChange() {
  filters.value.warehouse_outlet_id = '';
  router.get(route('outlet-stock-opname-report.index'), { ...queryParams(false), load: false }, {
    preserveState: true,
    preserveScroll: true,
    only: ['warehouseOutlets', 'filters'],
  });
}

function loadReport() {
  loading.value = true;
  filters.value.page = 1;
  router.get(route('outlet-stock-opname-report.index'), queryParams(true), {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => { loading.value = false; },
  });
}

function goToPage(page) {
  loading.value = true;
  filters.value.page = page;
  router.get(route('outlet-stock-opname-report.index'), queryParams(true), {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => { loading.value = false; },
  });
}

function formatCurrency(value) {
  return 'Rp ' + Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatCurrencyWithSign(value) {
  const num = Number(value || 0);
  const formatted = formatCurrency(num);
  return num > 0 ? `+${formatted}` : formatted;
}

function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleDateString('id-ID');
}

function getValueClass(value) {
  if (Number(value) > 0) return 'text-green-600';
  if (Number(value) < 0) return 'text-red-600';
  return 'text-gray-800';
}

function getStatusClass(status) {
  const classes = {
    DRAFT: 'bg-gray-100 text-gray-700 border border-gray-300',
    SUBMITTED: 'bg-yellow-100 text-yellow-700 border border-yellow-300',
    APPROVED: 'bg-green-100 text-green-700 border border-green-300',
    REJECTED: 'bg-red-100 text-red-700 border border-red-300',
    COMPLETED: 'bg-blue-100 text-blue-700 border border-blue-300',
    VOIDED: 'bg-purple-100 text-purple-700 border border-purple-300',
  };
  return classes[status] || 'bg-gray-100 text-gray-700 border border-gray-300';
}
</script>
