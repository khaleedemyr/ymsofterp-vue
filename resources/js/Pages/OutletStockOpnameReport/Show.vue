<template>
  <AppLayout>
    <div class="w-full py-8 px-2 md:px-6">
      <div class="flex items-center justify-between mb-6 gap-3 flex-wrap">
        <div>
          <Link
            :href="route('outlet-stock-opname-report.index')"
            class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800 mb-2"
          >
            <i class="fa-solid fa-arrow-left"></i> Kembali ke list
          </Link>
          <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-clipboard-check text-blue-500"></i>
            {{ stockOpname.opname_number }}
          </h1>
        </div>
        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="exportExcel"
            :disabled="exporting || !items.length"
            class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg shadow hover:bg-green-700 transition disabled:opacity-50"
          >
            <i class="fa-solid fa-file-excel"></i>
            {{ exporting === 'excel' ? 'Menyiapkan...' : 'Export Excel' }}
          </button>
          <button
            type="button"
            @click="exportPdf"
            :disabled="exporting || !items.length"
            class="inline-flex items-center gap-2 bg-red-600 text-white px-4 py-2 rounded-lg shadow hover:bg-red-700 transition disabled:opacity-50"
          >
            <i class="fa-solid fa-file-pdf"></i>
            {{ exporting === 'pdf' ? 'Menyiapkan...' : 'Export PDF' }}
          </button>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow p-5 mb-4 border">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
          <div>
            <div class="text-xs text-gray-500">Tanggal</div>
            <div class="font-semibold">{{ formatDate(stockOpname.opname_date) }}</div>
          </div>
          <div>
            <div class="text-xs text-gray-500">Outlet</div>
            <div class="font-semibold">{{ stockOpname.outlet }}</div>
          </div>
          <div>
            <div class="text-xs text-gray-500">Warehouse</div>
            <div class="font-semibold">{{ stockOpname.warehouse_outlet }}</div>
          </div>
          <div>
            <div class="text-xs text-gray-500">Status</div>
            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold" :class="getStatusClass(stockOpname.status)">
              {{ stockOpname.status }}
            </span>
          </div>
          <div>
            <div class="text-xs text-gray-500">Created By</div>
            <div class="font-semibold">{{ stockOpname.created_by }}</div>
          </div>
          <div>
            <div class="text-xs text-gray-500">Created At</div>
            <div class="font-semibold">{{ stockOpname.created_at || '-' }}</div>
          </div>
          <div class="md:col-span-2" v-if="stockOpname.notes">
            <div class="text-xs text-gray-500">Notes</div>
            <div class="font-medium text-gray-700">{{ stockOpname.notes }}</div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
        <div class="bg-white rounded-xl shadow p-4 border">
          <div class="text-xs text-gray-500">Items tampil</div>
          <div class="text-lg font-bold">{{ stockOpname.items_count }}</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4 border">
          <div class="text-xs text-gray-500">Ada selisih</div>
          <div class="text-lg font-bold text-amber-600">{{ stockOpname.diff_items_count }}</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4 border">
          <div class="text-xs text-gray-500">Nilai Fisik</div>
          <div class="text-lg font-bold text-blue-700">{{ formatCurrency(stockOpname.total_value_physical) }}</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4 border">
          <div class="text-xs text-gray-500">Nilai Selisih</div>
          <div class="text-lg font-bold" :class="getValueClass(stockOpname.total_value_diff)">
            {{ formatCurrencyWithSign(stockOpname.total_value_diff) }}
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow p-4 mb-4 border">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
          <div class="md:col-span-2">
            <label class="block text-xs text-gray-500 mb-1">Cari item</label>
            <input
              v-model="filters.search"
              type="text"
              placeholder="Nama item / kode / category / reason..."
              class="w-full border border-gray-300 rounded-md px-3 py-2"
              @keyup.enter="applyFilters"
            />
          </div>
          <div>
            <label class="block text-xs text-gray-500 mb-1">Category</label>
            <select v-model="filters.category" class="w-full border border-gray-300 rounded-md px-3 py-2">
              <option value="">Semua Category</option>
              <option v-for="c in stockOpname.categories || []" :key="c" :value="c">{{ c }}</option>
            </select>
          </div>
          <div class="flex flex-wrap gap-3 items-center">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
              <input type="checkbox" v-model="filters.only_diff" class="rounded border-gray-300" />
              Hanya selisih
            </label>
            <button
              @click="applyFilters"
              :disabled="loading"
              class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 font-semibold disabled:opacity-50"
            >
              <i v-if="loading" class="fa fa-spinner fa-spin mr-1"></i>
              Filter
            </button>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-lg overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-3 py-3 text-left text-xs font-bold text-gray-600 uppercase">Nama Item</th>
              <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase">Qty Fisik</th>
              <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase">Qty System</th>
              <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase">Selisih</th>
              <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase">Harga</th>
              <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase">Nilai Qty Fisik</th>
              <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase">Nilai Qty System</th>
              <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase">Nilai Selisih</th>
              <th class="px-3 py-3 text-left text-xs font-bold text-gray-600 uppercase">Reason</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-if="!items.length">
              <td colspan="9" class="px-4 py-8 text-center text-gray-500">Tidak ada item sesuai filter.</td>
            </tr>
            <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50 align-top">
              <td class="px-3 py-3">
                <div class="font-medium text-gray-900">{{ item.item_name }}</div>
                <div class="text-xs text-gray-400">{{ item.item_code }} · {{ item.category_name }}</div>
              </td>
              <td class="px-3 py-3 text-right whitespace-nowrap">
                <div>S: {{ formatNumber(item.qty_physical_small) }} <span class="text-xs text-gray-400">{{ item.small_unit_name }}</span></div>
                <div>M: {{ formatNumber(item.qty_physical_medium) }} <span class="text-xs text-gray-400">{{ item.medium_unit_name }}</span></div>
                <div>L: {{ formatNumber(item.qty_physical_large) }} <span class="text-xs text-gray-400">{{ item.large_unit_name }}</span></div>
              </td>
              <td class="px-3 py-3 text-right whitespace-nowrap">
                <div>S: {{ formatNumber(item.qty_system_small) }} <span class="text-xs text-gray-400">{{ item.small_unit_name }}</span></div>
                <div>M: {{ formatNumber(item.qty_system_medium) }} <span class="text-xs text-gray-400">{{ item.medium_unit_name }}</span></div>
                <div>L: {{ formatNumber(item.qty_system_large) }} <span class="text-xs text-gray-400">{{ item.large_unit_name }}</span></div>
              </td>
              <td class="px-3 py-3 text-right whitespace-nowrap font-semibold">
                <div :class="getValueClass(item.qty_diff_small)">S: {{ formatNumberWithSign(item.qty_diff_small) }}</div>
                <div :class="getValueClass(item.qty_diff_medium)">M: {{ formatNumberWithSign(item.qty_diff_medium) }}</div>
                <div :class="getValueClass(item.qty_diff_large)">L: {{ formatNumberWithSign(item.qty_diff_large) }}</div>
              </td>
              <td class="px-3 py-3 text-right whitespace-nowrap">
                <div class="font-medium">{{ formatCurrency(item.mac_before) }}</div>
                <div class="text-xs text-gray-400">/ {{ item.small_unit_name || 'unit' }}</div>
              </td>
              <td class="px-3 py-3 text-right whitespace-nowrap">{{ formatCurrency(item.value_physical) }}</td>
              <td class="px-3 py-3 text-right whitespace-nowrap">{{ formatCurrency(item.value_system) }}</td>
              <td class="px-3 py-3 text-right whitespace-nowrap font-semibold" :class="getValueClass(item.value_diff)">
                {{ formatCurrencyWithSign(item.value_diff) }}
              </td>
              <td class="px-3 py-3 text-gray-700 max-w-xs whitespace-pre-line">{{ item.reason || '-' }}</td>
            </tr>
          </tbody>
          <tfoot v-if="items.length" class="bg-gray-50 font-semibold">
            <tr>
              <td class="px-3 py-3" colspan="5">Total (filter aktif)</td>
              <td class="px-3 py-3 text-right">{{ formatCurrency(stockOpname.total_value_physical) }}</td>
              <td class="px-3 py-3 text-right">{{ formatCurrency(stockOpname.total_value_system) }}</td>
              <td class="px-3 py-3 text-right" :class="getValueClass(stockOpname.total_value_diff)">
                {{ formatCurrencyWithSign(stockOpname.total_value_diff) }}
              </td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  stockOpname: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
});

const loading = ref(false);
const exporting = ref(null);
const filters = ref({
  search: props.filters?.search || '',
  category: props.filters?.category || '',
  only_diff: !!props.filters?.only_diff,
});

const items = computed(() => (Array.isArray(props.stockOpname?.items) ? props.stockOpname.items : []));

watch(() => props.filters, (v) => {
  filters.value = {
    search: v?.search || '',
    category: v?.category || '',
    only_diff: !!v?.only_diff,
  };
});

function queryParams() {
  return {
    search: filters.value.search || undefined,
    category: filters.value.category || undefined,
    only_diff: filters.value.only_diff ? 1 : 0,
  };
}

function applyFilters() {
  loading.value = true;
  router.get(route('outlet-stock-opname-report.show', props.stockOpname.id), queryParams(), {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => { loading.value = false; },
  });
}

function buildExportQuery() {
  const params = new URLSearchParams();
  Object.entries(queryParams()).forEach(([key, value]) => {
    if (value === undefined || value === null || value === '') return;
    params.set(key, String(value));
  });
  return params.toString();
}

function exportExcel() {
  exporting.value = 'excel';
  const q = buildExportQuery();
  window.open(`${route('outlet-stock-opname-report.export-excel', props.stockOpname.id)}${q ? `?${q}` : ''}`, '_blank');
  window.setTimeout(() => { exporting.value = null; }, 2000);
}

function exportPdf() {
  exporting.value = 'pdf';
  const q = buildExportQuery();
  window.open(`${route('outlet-stock-opname-report.export-pdf', props.stockOpname.id)}${q ? `?${q}` : ''}`, '_blank');
  window.setTimeout(() => { exporting.value = null; }, 2000);
}

function formatNumber(value) {
  return Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatCurrency(value) {
  return 'Rp ' + Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatNumberWithSign(value) {
  const num = Number(value || 0);
  const formatted = formatNumber(num);
  return num > 0 ? `+${formatted}` : formatted;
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
