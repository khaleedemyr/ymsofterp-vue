<template>
  <AppLayout>
    <div class="w-full py-8 px-0">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
          <i class="fa-solid fa-credit-card"></i> Non Food Payments
        </h1>
        <div class="flex gap-2 items-center">
          <button @click="goToCreatePage" class="bg-gradient-to-r from-green-500 to-green-700 text-white px-4 py-2 rounded-xl shadow-lg hover:shadow-2xl transition-all font-semibold">
            + Buat Payment
          </button>
        </div>
      </div>

      <div v-if="selectedIds.length > 0" class="flex flex-wrap gap-2 mb-4 items-center bg-blue-50 border border-blue-200 rounded-xl px-4 py-3">
        <span class="text-sm font-semibold text-blue-800 mr-2">{{ selectedIds.length }} dipilih</span>
        <button
          @click="exportBulkPdf"
          class="bg-red-600 text-white px-4 py-2 rounded-xl shadow hover:bg-red-700 transition font-semibold text-sm"
        >
          <i class="fa-solid fa-file-pdf mr-1"></i> Print PDF
        </button>
        <button
          @click="exportBulkExcel"
          class="bg-green-600 text-white px-4 py-2 rounded-xl shadow hover:bg-green-700 transition font-semibold text-sm"
        >
          <i class="fa-solid fa-file-excel mr-1"></i> Export Excel
        </button>
        <button
          @click="clearSelection"
          class="bg-gray-200 text-gray-700 px-3 py-2 rounded-xl hover:bg-gray-300 transition text-sm"
        >
          Clear
        </button>
      </div>
      
      <div class="flex flex-wrap gap-3 mb-4 items-center">
        <!-- Search Box -->
        <div class="flex-1 min-w-64">
          <input 
            type="text" 
            v-model="filters.search" 
            placeholder="Cari payment number, supplier, creator, PO/PR number..." 
            class="w-full px-4 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition"
          />
        </div>
        
        <!-- Filters -->
        <select v-model="filters.supplier" class="px-4 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition">
          <option value="">Semua Supplier</option>
          <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">{{ supplier.name }}</option>
        </select>
        <select v-model="filters.status" class="px-4 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition">
          <option value="">Semua Status</option>
          <option value="pending">Pending</option>
          <option value="pending_finance_manager">Pending GM Finance</option>
          <option value="approved">Approved</option>
          <option value="paid">Paid</option>
          <option value="rejected">Rejected</option>
          <option value="cancelled">Cancelled</option>
        </select>
        <select v-model="filters.payment_method" class="px-4 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition">
          <option value="">Semua Payment Method</option>
          <option value="cash">Cash</option>
          <option value="transfer">Transfer</option>
          <option value="check">Check</option>
        </select>
        <input type="date" v-model="filters.date_from" class="px-2 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition" placeholder="Dari Tanggal" title="Dari Tanggal" />
        <input type="date" v-model="filters.date_to" class="px-2 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition" placeholder="Sampai Tanggal" title="Sampai Tanggal" />
        
        <!-- Load Data Button - Selalu visible -->
        <button 
          @click="loadData" 
          :disabled="isLoading"
          class="bg-gradient-to-r from-blue-500 to-blue-700 text-white px-6 py-2 rounded-xl shadow-lg hover:shadow-2xl transition-all font-semibold flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <i v-if="!isLoading" class="fa fa-download"></i>
          <img v-else src="/images/logo-icon.png" alt="Loading" class="w-4 h-4 animate-spin-fast" />
          {{ isLoading ? 'Loading...' : 'Load Data' }}
        </button>
        
        <!-- Per Page Selector -->
        <select v-model="filters.per_page" class="px-4 py-2 rounded-xl border border-blue-200 shadow focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition">
          <option value="10">10 per halaman</option>
          <option value="25">25 per halaman</option>
          <option value="50">50 per halaman</option>
          <option value="100">100 per halaman</option>
        </select>
      </div>
      
      <!-- Show loading spinner -->
      <div v-if="isLoading" class="bg-white border border-gray-200 rounded-2xl p-12 text-center">
        <div class="flex flex-col items-center justify-center">
          <img 
            src="/images/logo-icon.png" 
            alt="Loading" 
            class="w-16 h-16 animate-spin mb-4"
          />
          <p class="text-gray-700 text-lg font-semibold">Memuat Data...</p>
          <p class="text-gray-500 text-sm mt-2">Mohon tunggu sebentar</p>
        </div>
      </div>
      
      <!-- Show message jika data belum di-load -->
      <div v-else-if="!isDataLoaded" class="bg-blue-50 border border-blue-200 rounded-2xl p-8 text-center">
        <i class="fa fa-info-circle text-blue-500 text-4xl mb-4"></i>
        <p class="text-gray-700 text-lg font-semibold mb-2">Data Belum Dimuat</p>
        <p class="text-gray-600 mb-4">Klik tombol "Load Data" untuk memuat data Non Food Payment</p>
        <button 
          @click="loadData" 
          class="bg-gradient-to-r from-blue-500 to-blue-700 text-white px-6 py-2 rounded-xl shadow-lg hover:shadow-2xl transition-all font-semibold"
        >
          <i class="fa fa-download mr-2"></i> Load Data
        </button>
      </div>
      
      <!-- Table hanya muncul jika data sudah di-load -->
      <div v-else class="bg-white rounded-2xl shadow-2xl overflow-x-auto transition-all">
        <table class="w-full min-w-full divide-y divide-gray-200">
          <thead class="bg-gradient-to-r from-blue-100 to-blue-200">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider rounded-tl-2xl w-10">
                <input
                  type="checkbox"
                  :checked="isAllSelected"
                  @change="toggleSelectAll"
                  class="rounded border-blue-300 text-blue-600 focus:ring-blue-500"
                />
              </th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">No. Payment</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Tanggal Payment</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Supplier</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">COA</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">No. PO/PR</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Outlet</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Kategori</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Creator</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Amount</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Payment Method</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-bold text-blue-700 uppercase tracking-wider rounded-tr-2xl">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!payments.data || !payments.data.length">
              <td colspan="13" class="text-center py-10 text-gray-400">Belum ada data Non Food Payment.</td>
            </tr>
            <template v-for="payment in payments.data" :key="payment.id">
              <tr v-for="(outlet, index) in (payment.outlet_breakdown || [])" :key="`${payment.id}-${outlet?.outlet_id || index}`" 
                  class="hover:bg-blue-50 transition shadow-sm"
                  :class="{ 'border-t-2 border-blue-200': index > 0 }">
                <!-- Checkbox (only show on first row) -->
                <td v-if="index === 0" class="px-4 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <input
                    type="checkbox"
                    :value="payment.id"
                    :checked="selectedIds.includes(payment.id)"
                    @change="toggleSelect(payment.id)"
                    class="rounded border-blue-300 text-blue-600 focus:ring-blue-500"
                  />
                </td>
                <!-- Payment Number (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3 font-mono font-semibold text-blue-700" :rowspan="(payment.outlet_breakdown || []).length">
                  {{ payment.payment_number }}
                </td>
                <!-- Payment Date (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <span class="text-blue-600 font-medium">{{ formatDate(payment.payment_date) }}</span>
                  <div class="text-xs text-gray-500">Payment Date</div>
                </td>
                <!-- Supplier (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  {{ payment.supplier_name || '-' }}
                </td>
                <!-- COA (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <div class="text-sm font-medium text-gray-900">{{ payment.coa_code ? (payment.coa_code + ' - ' + (payment.coa_name || '')) : '-' }}</div>
                </td>
                <!-- PO/PR Number (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <div v-if="payment.payment_type === 'PO'">
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                      <i class="fa fa-file-invoice mr-1"></i> {{ payment.po_number || '-' }}
                    </span>
                  </div>
                  <div v-else-if="payment.payment_type === 'PR'">
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                      <i class="fa fa-clipboard-list mr-1"></i> {{ payment.pr_number || '-' }}
                    </span>
                  </div>
                  <div v-else>
                    <span class="text-gray-400">-</span>
                  </div>
                </td>
                <!-- Outlet -->
                <td class="px-6 py-3">
                  <div class="font-medium text-gray-900">{{ outlet.outlet_name || '-' }}</div>
                  <div v-if="outlet.pr_number" class="text-xs text-gray-500">PR: {{ outlet.pr_number }}</div>
                </td>
                <!-- Category -->
                <td class="px-6 py-3">
                  <div v-if="outlet.category_name" class="space-y-1">
                    <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">{{ outlet.category_name }}</span>
                    <div v-if="outlet.category_division" class="text-xs text-gray-600">{{ outlet.category_division }}</div>
                    <div v-if="outlet.category_subcategory" class="text-xs text-gray-600">{{ outlet.category_subcategory }}</div>
                  </div>
                  <div v-else class="text-gray-400">-</div>
                </td>
                <!-- Creator (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                    <i class="fa fa-user mr-1"></i> {{ payment.creator_name || '-' }}
                  </span>
                </td>
                <!-- Amount -->
                <td class="px-6 py-3 text-right">
                  <div class="font-semibold text-gray-900">{{ formatCurrency(outlet.outlet_total) }}</div>
                  <div v-if="(payment.outlet_breakdown || []).length > 1" class="text-xs text-gray-500">
                    dari {{ formatCurrency(payment.amount) }}
                  </div>
                </td>
                <!-- Payment Method (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <span :class="getPaymentMethodClass(payment.payment_method)" class="px-2 py-1 rounded-full text-xs font-semibold shadow">
                    {{ getPaymentMethodText(payment.payment_method) }}
                  </span>
                </td>
                <!-- Status (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <span :class="getStatusClass(payment.status, payment)" class="px-2 py-1 rounded-full text-xs font-semibold shadow">
                    {{ getStatusText(payment.status, payment) }}
                  </span>
                </td>
                <!-- Actions (only show on first row) -->
                <td v-if="index === 0" class="px-6 py-3" :rowspan="(payment.outlet_breakdown || []).length">
                  <div class="flex gap-2">
                    <button @click="viewPayment(payment)" class="inline-flex items-center btn btn-xs bg-blue-100 text-blue-800 hover:bg-blue-200 rounded px-2 py-1 font-semibold transition">
                      <i class="fa fa-eye mr-1"></i> Detail
                    </button>
                    <button v-if="payment.status === 'pending'" @click="editPayment(payment)" class="inline-flex items-center btn btn-xs bg-yellow-100 text-yellow-800 hover:bg-yellow-200 rounded px-2 py-1 font-semibold transition">
                      <i class="fa fa-pencil-alt mr-1"></i> Edit
                    </button>
                    <button v-if="payment.status === 'pending'" @click="deletePayment(payment)" class="inline-flex items-center btn btn-xs bg-red-100 text-red-700 hover:bg-red-200 rounded px-2 py-1 font-semibold transition">
                      <i class="fa fa-trash mr-1"></i> Hapus
                    </button>
                    <button v-if="payment.status === 'pending'" @click="approvePayment(payment)" class="inline-flex items-center btn btn-xs bg-green-100 text-green-800 hover:bg-green-200 rounded px-2 py-1 font-semibold transition">
                      <i class="fa fa-check mr-1"></i> Approve
                    </button>
                    <button v-if="payment.status === 'approved'" @click="markAsPaid(payment)" class="inline-flex items-center btn btn-xs bg-blue-100 text-blue-800 hover:bg-blue-200 rounded px-2 py-1 font-semibold transition">
                      <i class="fa fa-money-bill-wave mr-1"></i> Paid
                    </button>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      
      <!-- Pagination (hanya muncul jika data sudah di-load) -->
      <div v-if="isDataLoaded" class="flex justify-between items-center mt-4">
        <div class="text-sm text-gray-600">
          Menampilkan {{ payments.from || 0 }} - {{ payments.to || 0 }} dari {{ payments.total || 0 }} data
        </div>
        <div class="flex gap-2">
          <button
            v-for="link in payments.links"
            :key="link.label"
            :disabled="!link.url"
            @click="goToPage(link.url)"
            v-html="link.label"
            class="px-3 py-1 rounded-lg border text-sm font-semibold"
            :class="[
              link.active ? 'bg-blue-600 text-white shadow-lg' : 'bg-white text-blue-700 hover:bg-blue-50',
              !link.url ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'
            ]"
          />
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useLoading } from '@/Composables/useLoading';

const FILTER_STORAGE_KEY = 'nonFoodPaymentFilters';

const props = defineProps({
  payments: Object,
  suppliers: Array,
  filters: Object,
  dataLoaded: {
    type: Boolean,
    default: false
  }
});

// Set default date_from dan date_to ke today
const today = new Date().toISOString().split('T')[0];

const filters = ref({
  supplier: props.filters?.supplier || '',
  status: props.filters?.status || '',
  payment_method: props.filters?.payment_method || '',
  date_from: props.filters?.date_from || today,
  date_to: props.filters?.date_to || today,
  search: props.filters?.search || '',
  per_page: props.filters?.per_page || '10'
});

// Track apakah data sudah di-load
const isDataLoaded = ref(props.dataLoaded || false);

// Auto-load saat masuk menu: tampilkan spinner dulu
const isLoading = ref(!props.dataLoaded);

// Global loading untuk spinner overlay
const { showLoading, hideLoading } = useLoading();

const selectedIds = ref([]);
const skipFilterWatchSave = ref(false);

function saveFilterState() {
  try {
    sessionStorage.setItem(FILTER_STORAGE_KEY, JSON.stringify({ ...filters.value }));
  } catch (error) {
    console.error('Failed to save non food payment filters', error);
  }
}

function restoreFilterState() {
  try {
    const raw = sessionStorage.getItem(FILTER_STORAGE_KEY);
    if (!raw) return false;
    const saved = JSON.parse(raw);
    skipFilterWatchSave.value = true;
    filters.value.supplier = saved.supplier || '';
    filters.value.status = saved.status || '';
    filters.value.payment_method = saved.payment_method || '';
    filters.value.date_from = saved.date_from || today;
    filters.value.date_to = saved.date_to || today;
    filters.value.search = saved.search || '';
    filters.value.per_page = saved.per_page || '10';
    skipFilterWatchSave.value = false;
    return true;
  } catch (error) {
    console.error('Failed to restore non food payment filters', error);
    skipFilterWatchSave.value = false;
    return false;
  }
}

function hasPropsFilters() {
  const f = props.filters || {};
  return Boolean(
    f.search || f.status || f.payment_method || f.supplier || f.date_from || f.date_to || props.dataLoaded
  );
}

const pageIds = computed(() => (props.payments?.data || []).map((p) => p.id));
const isAllSelected = computed(() => pageIds.value.length > 0 && pageIds.value.every((id) => selectedIds.value.includes(id)));

function toggleSelect(id) {
  const idx = selectedIds.value.indexOf(id);
  if (idx === -1) {
    selectedIds.value.push(id);
  } else {
    selectedIds.value.splice(idx, 1);
  }
}

function toggleSelectAll(event) {
  if (event.target.checked) {
    const merged = new Set([...selectedIds.value, ...pageIds.value]);
    selectedIds.value = Array.from(merged);
  } else {
    selectedIds.value = selectedIds.value.filter((id) => !pageIds.value.includes(id));
  }
}

function clearSelection() {
  selectedIds.value = [];
}

function exportBulkPdf() {
  if (!selectedIds.value.length) return;
  const ids = selectedIds.value.join(',');
  window.open(`/non-food-payments/export-bulk-pdf?ids=${ids}`, '_blank');
}

function exportBulkExcel() {
  if (!selectedIds.value.length) return;
  const ids = selectedIds.value.join(',');
  window.location.href = `/non-food-payments/export-bulk-excel?ids=${ids}`;
}

watch(
  () => props.filters,
  (newFilters) => {
    if (!newFilters) return;
    if (!props.dataLoaded && !hasPropsFilters()) return;
    skipFilterWatchSave.value = true;
    filters.value.supplier = newFilters.supplier || '';
    filters.value.status = newFilters.status || '';
    filters.value.payment_method = newFilters.payment_method || '';
    filters.value.date_from = newFilters.date_from || today;
    filters.value.date_to = newFilters.date_to || today;
    filters.value.search = newFilters.search || '';
    filters.value.per_page = newFilters.per_page || '10';
    skipFilterWatchSave.value = false;
  },
  { immediate: true }
);

// Watch perubahan props.dataLoaded
watch(() => props.dataLoaded, (newVal) => {
  isDataLoaded.value = newVal;
  if (newVal) isLoading.value = false;
}, { immediate: true });

// Update isDataLoaded saat payments ada data
watch(() => props.payments?.data?.length, (newVal) => {
  if (newVal && newVal > 0) {
    isDataLoaded.value = true;
    isLoading.value = false;
  }
}, { immediate: true });

watch(
  filters,
  () => {
    if (skipFilterWatchSave.value) return;
    saveFilterState();
  },
  { deep: true }
);

function formatDate(date) {
  if (!date) return '-';
  const d = new Date(date);
  return d.toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
}

function formatCurrency(value) {
  if (value == null) return '-';
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value);
}

function getStatusClass(status, payment = null) {
  // If status is pending but Finance Manager already approved, show as orange (Pending GM Finance)
  if (status === 'pending' && payment && payment.approved_finance_manager_by) {
    return 'bg-orange-100 text-orange-800';
  }
  
  return {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    paid: 'bg-blue-100 text-blue-800',
    rejected: 'bg-red-100 text-red-800',
    cancelled: 'bg-gray-100 text-gray-800'
  }[status] || 'bg-gray-100 text-gray-800';
}

function getStatusText(status, payment = null) {
  // If status is pending but Finance Manager already approved, show as "Pending GM Finance"
  if (status === 'pending' && payment && payment.approved_finance_manager_by) {
    return 'Pending GM Finance';
  }
  if (status === 'paid' && payment && payment.is_settled_negotiation) {
    return 'Paid (Lunas Negosiasi)';
  }
  
  return {
    pending: 'Pending',
    approved: 'Approved',
    paid: 'Paid',
    rejected: 'Rejected',
    cancelled: 'Cancelled'
  }[status] || status;
}

function getPaymentMethodClass(method) {
  return {
    cash: 'bg-green-100 text-green-800',
    transfer: 'bg-blue-100 text-blue-800',
    check: 'bg-purple-100 text-purple-800'
  }[method] || 'bg-gray-100 text-gray-800';
}

function getPaymentMethodText(method) {
  return {
    cash: 'Cash',
    transfer: 'Transfer',
    check: 'Check'
  }[method] || method;
}

function goToPage(url) {
  if (!url) return;
  saveFilterState();
  isLoading.value = true;
  showLoading('Memuat Data Non Food Payment...', 'Mohon tunggu sebentar');
  router.visit(url, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onFinish: () => {
      isLoading.value = false;
      hideLoading();
    }
  });
}

function loadData() {
  saveFilterState();
  isLoading.value = true;
  showLoading('Memuat Data Non Food Payment...', 'Mohon tunggu sebentar');
  
  router.get('/non-food-payments', { ...filters.value, load_data: true }, { 
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onFinish: () => {
      isLoading.value = false;
      hideLoading();
    },
    onError: () => {
      isLoading.value = false;
      hideLoading();
    }
  });
}

function goToCreatePage() {
  saveFilterState();
  router.get('/non-food-payments/create');
}

function viewPayment(payment) {
  if (payment && payment.id) {
    saveFilterState();
    router.get(`/non-food-payments/${payment.id}`);
  }
}

function editPayment(payment) {
  if (payment && payment.id) {
    saveFilterState();
    router.get(`/non-food-payments/${payment.id}/edit`);
  }
}

onMounted(() => {
  if (props.dataLoaded) {
    saveFilterState();
    return;
  }
  restoreFilterState();
  loadData();
});

function deletePayment(payment) {
  if (payment && payment.id) {
    import('sweetalert2').then(({ default: Swal }) => {
      Swal.fire({
        title: 'Hapus Payment?',
        text: 'Data yang dihapus tidak dapat dikembalikan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) {
          showLoading('Menghapus Payment...', 'Mohon tunggu sebentar');
          router.delete(`/non-food-payments/${payment.id}`, {
            onSuccess: () => {
              hideLoading();
              Swal.fire('Berhasil', 'Payment berhasil dihapus!', 'success');
            },
            onError: () => {
              hideLoading();
              Swal.fire('Gagal', 'Gagal menghapus Payment', 'error');
            },
            onFinish: () => {
              hideLoading();
            }
          });
        }
      });
    });
  }
}

function approvePayment(payment) {
  if (payment && payment.id) {
    import('sweetalert2').then(({ default: Swal }) => {
      Swal.fire({
        title: 'Approve Payment?',
        text: 'Apakah Anda yakin ingin menyetujui payment ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Approve!',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) {
          showLoading('Menyetujui Payment...', 'Mohon tunggu sebentar');
          router.post(`/non-food-payments/${payment.id}/approve`, {}, {
            onSuccess: () => {
              hideLoading();
              Swal.fire('Berhasil', 'Payment berhasil disetujui!', 'success');
            },
            onError: () => {
              hideLoading();
              Swal.fire('Gagal', 'Gagal menyetujui Payment', 'error');
            },
            onFinish: () => {
              hideLoading();
            }
          });
        }
      });
    });
  }
}

function markAsPaid(payment) {
  if (payment && payment.id) {
    import('sweetalert2').then(({ default: Swal }) => {
      Swal.fire({
        title: 'Tandai sebagai Dibayar?',
        html: `
          <p>Apakah Anda yakin payment ini sudah dibayar?</p>
          <div style="margin-top: 12px; text-align: left;">
            <label style="display:flex;align-items:center;gap:8px;">
              <input id="settle-negotiation-checkbox" type="checkbox" />
              <span>Set lunas (hasil negosiasi)</span>
            </label>
            <p style="margin-top:6px;color:#6b7280;font-size:12px;">
              Jika dicentang, payment ini dianggap final walau nominal bayar lebih kecil.
            </p>
          </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Tandai!',
        cancelButtonText: 'Batal',
        preConfirm: () => ({
          force_settled_negotiation: !!document.getElementById('settle-negotiation-checkbox')?.checked
        })
      }).then((result) => {
        if (result.isConfirmed) {
          showLoading('Menandai Payment sebagai Dibayar...', 'Mohon tunggu sebentar');
          router.post(`/non-food-payments/${payment.id}/mark-as-paid`, {
            force_settled_negotiation: result.value?.force_settled_negotiation || false
          }, {
            onSuccess: () => {
              hideLoading();
              Swal.fire('Berhasil', 'Payment berhasil ditandai sebagai dibayar!', 'success');
            },
            onError: () => {
              hideLoading();
              Swal.fire('Gagal', 'Gagal menandai Payment sebagai dibayar', 'error');
            },
            onFinish: () => {
              hideLoading();
            }
          });
        }
      });
    });
  }
}
</script>

<style scoped>
@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.animate-spin {
  animation: spin 2s linear infinite;
}

.animate-spin-fast {
  animation: spin 1s linear infinite;
}
</style>
