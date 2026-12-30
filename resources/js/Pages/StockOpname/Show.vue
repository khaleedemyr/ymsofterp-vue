<template>
  <AppLayout>
    <div class="w-full py-8 px-4">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
          <i class="fa-solid fa-clipboard-check text-blue-500"></i> Detail Stock Opname
        </h1>
        <Link
          :href="route('stock-opnames.index')"
          class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
        >
          <i class="fas fa-arrow-left mr-2"></i> Kembali
        </Link>
      </div>

      <div
        v-if="stockOpname.status === 'REJECTED'"
        class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
      >
        Dokumen ini ditolak. Qty fisik masih tersimpan. Klik <strong>Edit</strong> untuk memperbaiki, lalu <strong>Kirim Approval Ulang</strong>. Tidak perlu membuat stock opname baru.
      </div>
      <div
        v-else-if="stockOpname.status === 'SUBMITTED'"
        class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
      >
        Dokumen ini sudah submitted dan masih bisa diedit. Jika diedit, approval yang sedang berjalan ditarik dan status kembali ke draft. Setelah dikoreksi, kirim approval lagi.
      </div>

      <!-- Header Info -->
      <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Informasi Stock Opname</h3>
            <div class="space-y-2">
              <div>
                <span class="text-sm font-medium text-gray-600">Opname Number:</span>
                <span class="ml-2 text-sm font-bold text-gray-900">{{ stockOpname.opname_number }}</span>
              </div>
              <div>
                <span class="text-sm font-medium text-gray-600">Outlet:</span>
                <span class="ml-2 text-sm text-gray-900">{{ stockOpname.outlet?.nama_outlet || '-' }}</span>
              </div>
              <div>
                <span class="text-sm font-medium text-gray-600">Warehouse Outlet:</span>
                <span class="ml-2 text-sm text-gray-900">{{ stockOpname.warehouse_outlet?.name || '-' }}</span>
              </div>
              <div>
                <span class="text-sm font-medium text-gray-600">Tanggal Opname:</span>
                <span class="ml-2 text-sm text-gray-900">{{ formatDate(stockOpname.opname_date) }}</span>
              </div>
              <div>
                <span class="text-sm font-medium text-gray-600">Status:</span>
                <span :class="getStatusClass(stockOpname.status)" class="ml-2 px-2 py-1 rounded-full text-xs font-semibold">
                  {{ stockOpname.status }}
                </span>
              </div>
              <div>
                <span class="text-sm font-medium text-gray-600">Created By:</span>
                <span class="ml-2 text-sm text-gray-900">{{ stockOpname.creator?.nama_lengkap || '-' }}</span>
              </div>
              <div v-if="stockOpname.notes">
                <span class="text-sm font-medium text-gray-600">Catatan:</span>
                <p class="ml-2 text-sm text-gray-900 mt-1">{{ stockOpname.notes }}</p>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex flex-col gap-3">
            <div v-if="stockOpname.status === 'DRAFT' || stockOpname.status === 'REJECTED'" class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
              <h4 class="font-semibold text-yellow-800 mb-2">Aksi Tersedia</h4>
              <p v-if="stockOpname.status === 'REJECTED'" class="text-sm text-yellow-800 mb-3">
                Dokumen ditolak. Qty fisik masih tersimpan, jadi bisa diedit lalu dikirim approval ulang tanpa input dari awal.
              </p>
              <div class="flex flex-col gap-2">
                <Link
                  :href="route('stock-opnames.edit', stockOpname.id)"
                  class="w-full px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 font-semibold text-center"
                >
                  <i class="fa-solid fa-edit mr-2"></i> Edit
                </Link>
                <button
                  @click="submitForApprovalDirect"
                  :disabled="!stockOpname.approvers || stockOpname.approvers.length === 0"
                  class="w-full px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 font-semibold disabled:opacity-50 disabled:cursor-not-allowed"
                  :title="(!stockOpname.approvers || stockOpname.approvers.length === 0) ? 'Tambahkan approvers di form edit terlebih dahulu' : 'Submit untuk Approval'"
                >
                  {{ stockOpname.status === 'REJECTED' ? 'Kirim Approval Ulang' : 'Submit untuk Approval' }}
                </button>
                <button
                  @click="showSubmitModal = true"
                  class="w-full px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 font-semibold"
                >
                  <i class="fa-solid fa-user-plus mr-2"></i> Submit dengan Approvers Baru
                </button>
                <button
                  v-if="stockOpname.status === 'DRAFT'"
                  @click="deleteStockOpname"
                  class="w-full px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 font-semibold"
                >
                  <i class="fa-solid fa-trash mr-2"></i> Delete
                </button>
              </div>
            </div>

            <div v-if="stockOpname.status === 'SUBMITTED'" class="bg-amber-50 border border-amber-200 rounded-lg p-4">
              <h4 class="font-semibold text-amber-800 mb-2">Masih bisa dikoreksi</h4>
              <p class="text-sm text-amber-800 mb-3">
                Edit akan menarik approval yang sedang berjalan dan mengembalikan dokumen ke draft. Setelah dikoreksi, kirim approval lagi.
              </p>
              <button
                type="button"
                @click="editSubmittedStockOpname"
                class="w-full px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 font-semibold"
              >
                <i class="fa-solid fa-edit mr-2"></i> Edit
              </button>
            </div>

            <div v-if="canApprove && stockOpname.status === 'SUBMITTED'" class="bg-green-50 border border-green-200 rounded-lg p-4">
              <h4 class="font-semibold text-green-800 mb-2">Approval</h4>
              <div class="flex gap-2">
                <button
                  @click="showApproveModal = true"
                  class="flex-1 px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 font-semibold"
                >
                  Approve
                </button>
                <button
                  @click="showRejectModal = true"
                  class="flex-1 px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 font-semibold"
                >
                  Reject
                </button>
              </div>
            </div>

            <div v-if="canShowProcessButton" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
              <h4 class="font-semibold text-blue-800 mb-2">Process Stock Opname</h4>
              <button
                @click="processStockOpname"
                :disabled="processing"
                class="w-full px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 font-semibold disabled:opacity-50"
              >
                <i v-if="processing" class="fa fa-spinner fa-spin mr-2"></i>
                Process & Update Inventory
              </button>
            </div>
            <div v-else-if="stockOpname.status === 'APPROVED'" class="bg-gray-50 border border-gray-200 rounded-lg p-4">
              <h4 class="font-semibold text-gray-700 mb-2">Process Stock Opname</h4>
              <p class="text-sm text-gray-600">
                Tombol <strong>Process & Update Inventory</strong> hanya tersedia untuk stock opname dengan <strong>tanggal opname akhir bulan atau tanggal 1</strong> 
              </p>
            </div>

            <div v-if="stockOpname.status === 'COMPLETED' && canDelete" class="bg-rose-50 border border-rose-200 rounded-lg p-4">
              <h4 class="font-semibold text-rose-800 mb-2">Void & Rollback Inventory</h4>
              <p class="text-sm text-rose-700 mb-3">
                Membatalkan process: stok, kartu, cost history, dan adjustment dikembalikan.
                Ditolak otomatis jika sudah ada mutasi setelah kartu opname.
              </p>
              <button
                @click="voidStockOpname"
                class="w-full px-4 py-2 bg-rose-600 text-white rounded-lg hover:bg-rose-700 font-semibold"
              >
                <i class="fa-solid fa-rotate-left mr-2"></i>
                Void & Rollback Inventory
              </button>
            </div>

            <div v-if="stockOpname.status === 'VOIDED'" class="bg-slate-50 border border-slate-200 rounded-lg p-4">
              <h4 class="font-semibold text-slate-800 mb-2">Sudah di-VOID</h4>
              <p class="text-sm text-slate-600" v-if="stockOpname.void_reason">
                Alasan: {{ stockOpname.void_reason }}
              </p>
              <p class="text-xs text-slate-500 mt-1" v-if="stockOpname.voided_at">
                Voided at: {{ formatDateTime(stockOpname.voided_at) }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Approval Flow -->
      <div v-if="stockOpname.approval_flows && stockOpname.approval_flows.length > 0" class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Approval Flow</h3>
        <div class="space-y-3">
          <div
            v-for="flow in stockOpname.approval_flows"
            :key="flow.id"
            class="flex items-center gap-4 p-3 rounded-lg border"
            :class="getFlowClass(flow)"
          >
            <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center font-bold"
                 :class="getFlowNumberClass(flow)">
              {{ flow.approval_level }}
            </div>
            <div class="flex-1">
              <div class="font-semibold">{{ flow.approver?.nama_lengkap || '-' }}</div>
              <div class="text-sm text-gray-600">{{ flow.approver?.jabatan?.nama_jabatan || '-' }}</div>
            </div>
            <div class="flex-shrink-0">
              <span :class="getFlowStatusClass(flow.status)" class="px-3 py-1 rounded-full text-xs font-semibold">
                {{ flow.status }}
              </span>
            </div>
            <div v-if="flow.comments" class="flex-shrink-0 text-sm text-gray-600">
              <i class="fa fa-comment mr-1"></i>
              {{ flow.comments }}
            </div>
            <div v-if="flow.approved_at" class="flex-shrink-0 text-xs text-gray-500">
              {{ formatDateTime(flow.approved_at) }}
            </div>
            <div v-if="flow.rejected_at" class="flex-shrink-0 text-xs text-gray-500">
              {{ formatDateTime(flow.rejected_at) }}
            </div>
          </div>
        </div>
      </div>

      <!-- Items Table -->
      <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="flex flex-col gap-2 border-b p-6 sm:flex-row sm:items-center sm:justify-between">
          <h3 class="text-lg font-semibold text-gray-800 mb-0">Items ({{ stockOpname.items?.length || 0 }})</h3>
          <div class="rounded-lg bg-gray-100 px-4 py-2 text-right">
            <div class="text-xs font-semibold uppercase text-gray-500">Grand Total Input</div>
            <div class="text-lg font-bold text-gray-900 tabular-nums">{{ formatNumber(grandTotal) }}</div>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Item</th>
                <th v-if="showDifferences" class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Qty System</th>
                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Qty Physical</th>
                <th v-if="showDifferences" class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Selisih</th>
                <th v-if="showDifferences" class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Last Cost</th>
                <th v-if="showDifferences" class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Value Adjustment</th>
                <th v-if="showDifferences" class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Alasan</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr
                v-for="item in stockOpname.items"
                :key="item.id"
                :class="{ 'bg-yellow-50': showDifferences && hasDifference(item) }"
              >
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                  {{ item.inventory_item?.item?.name || '-' }}
                </td>
                <td v-if="showDifferences" class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">
                  <div>S: {{ formatNumber(item.qty_system_small) }}</div>
                  <div>M: {{ formatNumber(item.qty_system_medium) }}</div>
                  <div>L: {{ formatNumber(item.qty_system_large) }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">
                  <div>
                    S: {{ formatPhysicalQty(item.qty_physical_small) }}
                    <span v-if="getUnitName(item, 'small')" class="text-xs text-gray-500">{{ getUnitName(item, 'small') }}</span>
                  </div>
                  <div>
                    M: {{ formatPhysicalQty(item.qty_physical_medium) }}
                    <span v-if="getUnitName(item, 'medium')" class="text-xs text-gray-500">{{ getUnitName(item, 'medium') }}</span>
                  </div>
                  <div>
                    L: {{ formatPhysicalQty(item.qty_physical_large) }}
                    <span v-if="getUnitName(item, 'large')" class="text-xs text-gray-500">{{ getUnitName(item, 'large') }}</span>
                  </div>
                </td>
                <td v-if="showDifferences" class="px-6 py-4 whitespace-nowrap text-sm text-right">
                  <span :class="getDifferenceClass(item)" class="px-2 py-1 rounded font-semibold">
                    <div>S: {{ formatNumber(item.qty_diff_small) }}</div>
                    <div>M: {{ formatNumber(item.qty_diff_medium) }}</div>
                    <div>L: {{ formatNumber(item.qty_diff_large) }}</div>
                  </span>
                </td>
                <td v-if="showDifferences" class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">
                  {{ formatCurrency(item.mac_before) }}
                </td>
                <td v-if="showDifferences" class="px-6 py-4 whitespace-nowrap text-sm text-right">
                  <span :class="item.value_adjustment >= 0 ? 'text-green-600' : 'text-red-600'" class="font-semibold">
                    {{ formatCurrency(item.value_adjustment) }}
                  </span>
                </td>
                <td v-if="showDifferences" class="px-6 py-4 text-sm text-gray-700">
                  {{ item.reason || '-' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Submit Modal -->
      <div v-if="showSubmitModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6">
          <h3 class="text-lg font-bold text-gray-800 mb-4">Submit untuk Approval</h3>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Approvers (berurutan dari terendah ke tertinggi)</label>
            <select
              v-model="selectedApprovers"
              multiple
              size="5"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option v-for="user in users" :key="user.id" :value="user.id">
                {{ user.nama_lengkap }} - {{ user.jabatan?.nama_jabatan || '-' }}
              </option>
            </select>
            <p class="mt-2 text-xs text-gray-500">Pilih approvers secara berurutan. Yang dipilih pertama = approver terendah, yang dipilih terakhir = approver tertinggi.</p>
          </div>
          <div class="flex justify-end gap-3">
            <button @click="showSubmitModal = false" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
              Batal
            </button>
            <button @click="submitForApproval" :disabled="submitting || selectedApprovers.length === 0" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 disabled:opacity-50">
              <i v-if="submitting" class="fa fa-spinner fa-spin mr-2"></i>
              Submit
            </button>
          </div>
        </div>
      </div>

      <!-- Approve Modal -->
      <div v-if="showApproveModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6">
          <h3 class="text-lg font-bold text-gray-800 mb-4">Approve Stock Opname</h3>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Comments (optional)</label>
            <textarea
              v-model="approvalComments"
              rows="3"
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="Tambahkan komentar..."
            ></textarea>
          </div>
          <div class="flex justify-end gap-3">
            <button @click="showApproveModal = false" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
              Batal
            </button>
            <button @click="approveStockOpname('approve')" :disabled="approving" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 disabled:opacity-50">
              <i v-if="approving" class="fa fa-spinner fa-spin mr-2"></i>
              Approve
            </button>
          </div>
        </div>
      </div>

      <!-- Reject Modal -->
      <div v-if="showRejectModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6">
          <h3 class="text-lg font-bold text-gray-800 mb-4">Reject Stock Opname</h3>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Alasan Reject *</label>
            <textarea
              v-model="rejectComments"
              rows="3"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500"
              placeholder="Masukkan alasan reject..."
            ></textarea>
          </div>
          <div class="flex justify-end gap-3">
            <button @click="showRejectModal = false" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
              Batal
            </button>
            <button @click="approveStockOpname('reject')" :disabled="approving || !rejectComments" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 disabled:opacity-50">
              <i v-if="approving" class="fa fa-spinner fa-spin mr-2"></i>
              Reject
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import axios from 'axios';
import Swal from 'sweetalert2';

const props = defineProps({
  stockOpname: Object,
  canApprove: Boolean,
  canDelete: Boolean,
  pendingFlow: Object,
  users: Array,
  user_outlet_id: [String, Number],
});

const showSubmitModal = ref(false);
const showApproveModal = ref(false);
const showRejectModal = ref(false);
const selectedApprovers = ref([]);
const approvalComments = ref('');
const rejectComments = ref('');
const submitting = ref(false);
const approving = ref(false);
const processing = ref(false);

const showDifferences = computed(() => props.stockOpname?.status === 'APPROVED');

// Grand total hanya menjumlah item yang qty fisiknya sudah diisi, supaya salah input kelihatan.
const grandTotal = computed(() => {
  const items = props.stockOpname?.items || [];
  return items.reduce((total, item) => {
    if (item.qty_physical_small === null || item.qty_physical_small === undefined || item.qty_physical_small === '') {
      return total;
    }
    return total + (Number(item.qty_physical_small) || 0) * (Number(item.mac_before) || 0);
  }, 0);
});

// Process & Update Inventory hanya untuk opname akhir bulan atau tgl 1 (biasanya ~23:00 akhir bulan s/d ~05:00 tgl 1)
function isOpnameDateEligibleForProcess(opnameDate) {
  if (!opnameDate) return false;
  const d = new Date(opnameDate);
  if (isNaN(d.getTime())) return false;
  const day = d.getDate();
  const lastDay = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
  return day === 1 || day === lastDay;
}
const canShowProcessButton = computed(() =>
  props.stockOpname?.status === 'APPROVED' && isOpnameDateEligibleForProcess(props.stockOpname?.opname_date)
);

function getUnitName(item, size) {
  const master = item?.inventory_item?.item;
  if (!master) return '';
  if (size === 'small') return master.small_unit?.name || '';
  if (size === 'medium') return master.medium_unit?.name || '';
  if (size === 'large') return master.large_unit?.name || '';
  return '';
}

function formatDate(date) {
  if (!date) return '-';
  return new Date(date).toLocaleDateString('id-ID');
}

function formatDateTime(date) {
  if (!date) return '-';
  return new Date(date).toLocaleString('id-ID');
}

function formatNumber(val) {
  if (val == null) return '0';
  return Number(val).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Qty fisik yang belum diisi ditampilkan strip, bukan 0, supaya tidak terlihat seperti input hilang.
function formatPhysicalQty(val) {
  if (val === null || val === undefined || val === '') return '-';
  return formatNumber(val);
}

function formatCurrency(val) {
  if (val == null) return 'Rp 0';
  return 'Rp ' + Number(val).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function getStatusClass(status) {
  const classes = {
    DRAFT: 'bg-gray-200 text-gray-800',
    SUBMITTED: 'bg-yellow-200 text-yellow-800',
    APPROVED: 'bg-green-200 text-green-800',
    REJECTED: 'bg-red-200 text-red-800',
    COMPLETED: 'bg-blue-200 text-blue-800',
    VOIDED: 'bg-slate-300 text-slate-800',
  };
  return classes[status] || 'bg-gray-200 text-gray-800';
}

function getFlowClass(flow) {
  if (flow.status === 'APPROVED') return 'bg-green-50 border-green-200';
  if (flow.status === 'REJECTED') return 'bg-red-50 border-red-200';
  if (flow.status === 'PENDING') return 'bg-yellow-50 border-yellow-200';
  return 'bg-gray-50 border-gray-200';
}

function getFlowNumberClass(flow) {
  if (flow.status === 'APPROVED') return 'bg-green-500 text-white';
  if (flow.status === 'REJECTED') return 'bg-red-500 text-white';
  if (flow.status === 'PENDING') return 'bg-yellow-500 text-white';
  return 'bg-gray-500 text-white';
}

function getFlowStatusClass(status) {
  if (status === 'APPROVED') return 'bg-green-200 text-green-800';
  if (status === 'REJECTED') return 'bg-red-200 text-red-800';
  return 'bg-yellow-200 text-yellow-800';
}

function hasDifference(item) {
  // Gram yang sama tidak dianggap selisih, meskipun pack berbeda karena pembulatan konversi.
  if (item.qty_physical_small !== null && item.qty_physical_small !== undefined && item.qty_physical_small !== '') {
    return Math.abs(Number(item.qty_diff_small) || 0) >= 0.005;
  }
  return item.qty_diff_small !== 0 || item.qty_diff_medium !== 0 || item.qty_diff_large !== 0;
}

function getDifferenceClass(item) {
  if (item.qty_diff_small > 0 || item.qty_diff_medium > 0 || item.qty_diff_large > 0) return 'text-green-600';
  if (item.qty_diff_small < 0 || item.qty_diff_medium < 0 || item.qty_diff_large < 0) return 'text-red-600';
  return 'text-gray-600';
}

async function submitForApproval() {
  // Use approvers from modal if available, otherwise use empty array
  const approvers = selectedApprovers.value.length > 0 
    ? selectedApprovers.value 
    : (props.stockOpname.approvers || []).map(a => a.id || a);

  if (approvers.length === 0) {
    alert('Pilih minimal 1 approver.');
    return;
  }

  submitting.value = true;
  try {
    await axios.post(route('stock-opnames.submit-approval', props.stockOpname.id), {
      approvers: approvers,
    });

    showSubmitModal.value = false;
    router.reload();
  } catch (error) {
    console.error('Error submitting:', error);
    alert('Gagal submit untuk approval. Silakan coba lagi.');
  } finally {
    submitting.value = false;
  }
}

async function approveStockOpname(action) {
  if (action === 'reject' && !rejectComments.value) {
    alert('Alasan reject wajib diisi.');
    return;
  }

  approving.value = true;
  try {
    await axios.post(route('stock-opnames.approve', props.stockOpname.id), {
      action: action,
      comments: action === 'approve' ? approvalComments.value : rejectComments.value,
    });

    showApproveModal.value = false;
    showRejectModal.value = false;
    approvalComments.value = '';
    rejectComments.value = '';
    router.reload();
  } catch (error) {
    console.error('Error approving:', error);
    alert('Gagal proses approval. Silakan coba lagi.');
  } finally {
    approving.value = false;
  }
}

async function processStockOpname() {
  if (!confirm('Yakin ingin process stock opname ini? Inventory akan di-update.')) {
    return;
  }

  processing.value = true;
  try {
    await axios.post(route('stock-opnames.process', props.stockOpname.id));
    router.reload();
  } catch (error) {
    console.error('Error processing:', error);
    alert(error.response?.data?.message || 'Gagal process stock opname. Silakan coba lagi.');
  } finally {
    processing.value = false;
  }
}

async function voidStockOpname() {
  const result = await Swal.fire({
    title: 'Void & Rollback Inventory?',
    html: `
      <p class="text-sm text-left text-gray-600 mb-3">
        Stok, kartu, cost history, dan adjustment akan dikembalikan.
        Void <strong>ditolak</strong> jika sudah ada mutasi setelah process.
      </p>
      <label class="block text-left text-sm font-semibold text-gray-700 mb-1">Alasan void (wajib)</label>
      <textarea id="swal-void-reason" class="swal2-textarea" placeholder="Minimal 5 karakter..." style="width:100%;min-height:90px;"></textarea>
    `,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e11d48',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Ya, Void!',
    cancelButtonText: 'Batal',
    reverseButtons: true,
    focusConfirm: false,
    showLoaderOnConfirm: true,
    preConfirm: async () => {
      const reason = (document.getElementById('swal-void-reason')?.value || '').trim();
      if (reason.length < 5) {
        Swal.showValidationMessage('Alasan void minimal 5 karakter');
        return false;
      }
      try {
        const response = await axios.post(route('stock-opnames.void', props.stockOpname.id), {
          reason,
        });
        return response.data;
      } catch (error) {
        const message =
          error.response?.data?.message ||
          error.response?.data?.error ||
          error.message ||
          'Gagal void stock opname';
        Swal.showValidationMessage(message);
        return false;
      }
    },
    allowOutsideClick: () => !Swal.isLoading(),
  });

  if (result.isConfirmed && result.value) {
    await Swal.fire({
      title: 'Berhasil!',
      text: result.value.message || 'Stock opname berhasil di-void dan inventory di-rollback.',
      icon: 'success',
      confirmButtonColor: '#3085d6',
      timer: 2500,
      showConfirmButton: true,
    });
    router.reload();
  }
}

// Submitted ditarik ke draft dulu supaya approver tidak menyetujui data yang sedang diubah.
function editSubmittedStockOpname() {
  if (!confirm('Stock opname sudah submitted. Edit akan menarik approval dan mengembalikan ke draft. Lanjutkan?')) {
    return;
  }
  router.visit(route('stock-opnames.edit', props.stockOpname.id));
}

async function submitForApprovalDirect() {
  // Submit using approvers from form (if available in stockOpname object)
  const approvers = props.stockOpname.approvers 
    ? props.stockOpname.approvers.map(a => a.id || a)
    : [];

  if (approvers.length === 0) {
    alert('Tidak ada approvers. Silakan edit stock opname dan tambahkan approvers terlebih dahulu, atau gunakan tombol "Submit dengan Approvers Baru".');
    return;
  }

  if (!confirm('Yakin ingin submit stock opname untuk approval?')) {
    return;
  }

  submitting.value = true;
  try {
    await axios.post(route('stock-opnames.submit-approval', props.stockOpname.id), {
      approvers: approvers,
    });

    router.reload();
  } catch (error) {
    console.error('Error submitting:', error);
    alert('Gagal submit untuk approval. Silakan coba lagi.');
  } finally {
    submitting.value = false;
  }
}

async function deleteStockOpname() {
  if (!confirm('Yakin ingin menghapus stock opname ini?')) {
    return;
  }

  try {
    await axios.delete(route('stock-opnames.destroy', props.stockOpname.id));
    router.visit(route('stock-opnames.index'));
  } catch (error) {
    console.error('Error deleting:', error);
    alert('Gagal menghapus stock opname. Silakan coba lagi.');
  }
}
</script>

