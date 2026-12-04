<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40" @click.self="$emit('close')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-8 relative animate-fadeIn overflow-y-auto print-modal" style="max-height: 90vh;" id="revenue-report-modal">
      <button @click="$emit('close')" class="absolute top-4 right-4 text-gray-400 hover:text-red-500 text-2xl font-bold">&times;</button>
      <button @click="exportToExcel" class="absolute top-4 right-16 text-gray-400 hover:text-green-600 text-2xl font-bold" title="Export to Excel">
        <i class="fa-solid fa-file-excel"></i>
      </button>
      <button @click="printModal" class="absolute top-4 right-24 text-gray-400 hover:text-blue-600 text-2xl font-bold" title="Print PDF">
        <i class="fa-solid fa-print"></i>
      </button>
      <div class="text-center mb-4">
        <div class="text-xl font-bold text-gray-800">Revenue Report</div>
        <div class="text-xs text-gray-400 mt-1">{{ tanggal }}</div>
        <div v-if="outletName" class="text-sm text-gray-600 mt-1 font-semibold">Outlet: {{ outletName }}</div>
      </div>
      <div class="border-b border-gray-200 mb-4"></div>
      <div class="mb-6">
        <div class="font-bold text-blue-700 mb-2">Total Sales</div>
        <div class="text-3xl font-extrabold text-blue-800 mb-2">{{ formatCurrency(totalSales) }}</div>
        <div v-if="dpAddedToRevenue > 0 || dpUsedInTodaySales > 0" class="text-sm text-amber-700 mt-1 space-y-0.5">
          <div v-if="dpUsedInTodaySales > 0" class="text-indigo-700">
            Total Sales = sisa bayar (DP dipakai hari ini {{ formatCurrency(dpUsedInTodaySales) }} tidak dihitung ulang).
          </div>
          <div v-if="dpAddedToRevenue > 0">
            + DP diterima hari ini {{ formatCurrency(dpAddedToRevenue) }} = <span class="font-bold text-slate-800">{{ formatCurrency(totalRevenue) }}</span> (Total Revenue)
          </div>
          <div v-else class="font-semibold text-slate-800">
            Total Revenue = {{ formatCurrency(totalRevenue) }}
          </div>
        </div>
        <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
          <div class="font-semibold text-slate-700 mb-2">Bandingkan dengan Grand Total (tabel Sales)</div>
          <div class="flex justify-between gap-3"><span class="text-slate-600">Grand Total order hari ini</span><span class="font-semibold tabular-nums">{{ formatCurrency(ordersGrandTotal) }}</span></div>
          <div class="flex justify-between gap-3"><span class="text-slate-600">Total Sales modal (sisa bayar)</span><span class="font-semibold tabular-nums">{{ formatCurrency(totalSales) }}</span></div>
          <div class="flex justify-between gap-3"><span class="text-slate-600">Selisih Sales vs Grand Total</span><span class="font-semibold tabular-nums">{{ formatCurrency(salesVsGrandDiff) }}</span></div>
          <div v-if="dpUsedInTodaySales > 0" class="text-xs text-indigo-700 mt-1">= DP dipakai hari ini {{ formatCurrency(dpUsedInTodaySales) }}</div>
          <div class="border-t border-slate-200 my-2"></div>
          <div class="flex justify-between gap-3"><span class="text-slate-600">Total Revenue modal</span><span class="font-semibold tabular-nums">{{ formatCurrency(totalRevenue) }}</span></div>
          <div class="flex justify-between gap-3"><span class="text-slate-600">Selisih Revenue vs Grand Total</span><span class="font-semibold tabular-nums" :class="revenueMatchesGrandTotal ? 'text-emerald-700' : 'text-amber-700'">{{ formatCurrency(revenueVsGrandDiff) }}</span></div>
          <div v-if="revenueMatchesGrandTotal" class="mt-1 text-xs font-medium text-emerald-700">
            Cocok: Total Revenue = Grand Total.
          </div>
          <div v-else class="mt-1 text-xs text-amber-700">
            Beda karena DP lintas hari (DP sudah dihitung di hari penerimaan / belum diterima hari ini).
          </div>
        </div>
      </div>
      <div>
        <div class="font-bold text-green-700 mb-2">Breakdown by Payment Method</div>
        <table class="min-w-full text-sm rounded shadow mb-8">
          <thead>
            <tr class="bg-green-100 text-green-900">
              <th class="px-2 py-2 w-8"></th>
              <th class="px-3 py-2">Metode Pembayaran</th>
              <th class="px-3 py-2 text-right">Total</th>
            </tr>
          </thead>
          <tbody>
            <template v-for="(total, paymode) in paymentBreakdown" :key="paymode">
              <tr class="bg-white border-b last:border-b-0">
                <td class="px-2 py-2 text-center">
                  <button @click="toggleExpandPaymode(paymode)" class="focus:outline-none">
                    <i :class="expandedPaymode[paymode] ? 'fa-solid fa-chevron-down' : 'fa-solid fa-chevron-right'"></i>
                  </button>
                </td>
                <td class="px-3 py-2">{{ paymode || '-' }}</td>
                <td class="px-3 py-2 text-right">{{ formatCurrency(total) }}</td>
              </tr>
              <tr v-if="expandedPaymode[paymode]">
                <td></td>
                <td colspan="2" class="bg-blue-50 px-6 py-2">
                  <div class="font-semibold mb-1">Detail {{ paymode }}</div>
                  <table class="min-w-full text-xs mb-2">
                    <thead>
                      <tr class="bg-blue-100 text-blue-900">
                        <th class="px-2 py-1">Payment Type</th>
                        <th class="px-2 py-1 text-right">Total</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(ptotal, ptype) in paymentTypeBreakdown[paymode]" :key="ptype">
                        <td class="px-2 py-1">{{ ptype || '-' }}</td>
                        <td class="px-2 py-1 text-right">{{ formatCurrency(ptotal) }}</td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <!-- DP Reservasi - selalu tampil setelah loading -->
      <div class="mb-8">
        <div class="font-bold text-amber-700 mb-3">DP Reservasi</div>
        <div v-if="loadingDp" class="text-gray-400 italic">Loading DP reservasi...</div>
        <template v-else>
          <!-- 1) DP jadwal hari ini -->
          <div class="mb-4">
            <div class="flex items-center gap-2 mb-1">
              <div class="text-sm font-semibold text-amber-800">DP Reservasi (jadwal hari ini)</div>
            </div>
            <template v-if="(dpSummary.total_dp || 0) > 0">
              <div class="text-lg font-semibold text-amber-800 mb-1">{{ formatCurrency(dpSummary.total_dp) }}</div>
              <table v-if="dpReservationsList.length" class="min-w-full text-sm rounded shadow mb-2">
                <thead>
                  <tr class="bg-amber-100 text-amber-900">
                    <th class="px-3 py-2 text-left">Atas Nama</th>
                    <th class="px-3 py-2 text-left">Jadwal</th>
                    <th class="px-3 py-2 text-right">DP</th>
                    <th class="px-3 py-2 text-left">Jenis Pembayaran</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(row, idx) in dpReservationsList" :key="'dpr-' + idx" class="bg-white border-b last:border-b-0">
                    <td class="px-3 py-2">
                      {{ row.name || '-' }}
                      <div v-if="row.dp_received_at && !isSameReportDate(row.dp_received_at)" class="text-[11px] text-amber-600">
                        DP masuk {{ formatDateIndo(row.dp_received_at) }} (sudah dihitung hari itu)
                      </div>
                      <div v-else-if="row.dp_received_at && isSameReportDate(row.dp_received_at)" class="text-[11px] text-emerald-700">
                        DP masuk hari ini → ikut Total Revenue
                      </div>
                    </td>
                    <td class="px-3 py-2">{{ row.reservation_date ? formatDateIndo(row.reservation_date) : '-' }}</td>
                    <td class="px-3 py-2 text-right">{{ formatCurrency(row.dp) }}</td>
                    <td class="px-3 py-2">{{ row.payment_type_name || '-' }}</td>
                  </tr>
                </tbody>
              </table>
              <table v-else class="min-w-full text-sm rounded shadow">
                <thead>
                  <tr class="bg-amber-100 text-amber-900">
                    <th class="px-3 py-2 text-left">Jenis Pembayaran</th>
                    <th class="px-3 py-2 text-right">Total</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in dpBreakdown" :key="'dp-' + (row.payment_type_name || '')" class="bg-white border-b last:border-b-0">
                    <td class="px-3 py-2">{{ row.payment_type_name || '-' }}</td>
                    <td class="px-3 py-2 text-right">{{ formatCurrency(row.total) }}</td>
                  </tr>
                </tbody>
              </table>
            </template>
            <div v-else class="text-gray-500 text-sm italic">Tidak ada DP untuk reservasi dengan jadwal hari ini.</div>
          </div>
          <!-- 2) DP diterima hari ini untuk reservasi tanggal mendatang -->
          <div class="mb-4">
            <div class="flex items-center gap-2 mb-1">
              <div class="text-sm font-semibold text-emerald-800">DP Diterima Hari Ini (untuk reservasi tanggal mendatang)</div>
            </div>
            <template v-if="dpFutureTotal > 0">
              <div class="text-lg font-semibold text-emerald-800 mb-1">{{ formatCurrency(dpFutureTotal) }}</div>
              <table v-if="dpFutureReservationsList.length" class="min-w-full text-sm rounded shadow mb-2">
                <thead>
                  <tr class="bg-emerald-100 text-emerald-900">
                    <th class="px-3 py-2 text-left">Atas Nama</th>
                    <th class="px-3 py-2 text-left">Jadwal Reservasi</th>
                    <th class="px-3 py-2 text-right">DP</th>
                    <th class="px-3 py-2 text-left">Jenis Pembayaran</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(row, idx) in dpFutureReservationsList" :key="'dpfr-' + idx" class="bg-white border-b last:border-b-0">
                    <td class="px-3 py-2">{{ row.name || '-' }}</td>
                    <td class="px-3 py-2">{{ row.reservation_date ? formatDateIndo(row.reservation_date) : '-' }}</td>
                    <td class="px-3 py-2 text-right">{{ formatCurrency(row.dp) }}</td>
                    <td class="px-3 py-2">{{ row.payment_type_name || '-' }}</td>
                  </tr>
                </tbody>
              </table>
              <table v-else class="min-w-full text-sm rounded shadow">
                <thead>
                  <tr class="bg-emerald-100 text-emerald-900">
                    <th class="px-3 py-2 text-left">Jenis Pembayaran</th>
                    <th class="px-3 py-2 text-right">Total</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in dpFutureBreakdown" :key="'dpf-' + (row.payment_type_name || '')" class="bg-white border-b last:border-b-0">
                    <td class="px-3 py-2">{{ row.payment_type_name || '-' }}</td>
                    <td class="px-3 py-2 text-right">{{ formatCurrency(row.total) }}</td>
                  </tr>
                </tbody>
              </table>
            </template>
            <div v-else class="text-gray-500 text-sm italic">Tidak ada DP diterima hari ini untuk reservasi tanggal mendatang.</div>
          </div>
          <!-- 3) Transaksi hari ini yang menggunakan DP -->
          <div>
            <div class="text-sm font-semibold text-indigo-800 mb-1">Transaksi Hari Ini yang Menggunakan DP</div>
            <template v-if="ordersUsingDp.length > 0">
              <table class="min-w-full text-sm rounded shadow">
                <thead>
                  <tr class="bg-indigo-100 text-indigo-900">
                    <th class="px-3 py-2 text-left">No. Bayar</th>
                    <th class="px-3 py-2 text-left">Reservasi</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    <th class="px-3 py-2 text-right">DP</th>
                    <th class="px-3 py-2 text-left">Tanggal DP</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(row, idx) in ordersUsingDp" :key="'ord-dp-' + idx" class="bg-white border-b last:border-b-0">
                    <td class="px-3 py-2">{{ row.paid_number || '-' }}</td>
                    <td class="px-3 py-2">{{ row.reservation_name || '-' }}</td>
                    <td class="px-3 py-2 text-right">{{ formatCurrency(row.grand_total) }}</td>
                    <td class="px-3 py-2 text-right">{{ formatCurrency(row.dp_amount) }}</td>
                    <td class="px-3 py-2">{{ row.dp_paid_at ? formatDateIndo(row.dp_paid_at) : '-' }}</td>
                  </tr>
                </tbody>
              </table>
            </template>
            <div v-else class="text-gray-500 text-sm italic">Tidak ada transaksi hari ini yang menggunakan DP.</div>
          </div>
        </template>
      </div>
      <!-- Pengeluaran Bahan Baku -->
      <div class="mb-8">
        <div class="font-bold text-red-700 mb-2">Pengeluaran Bahan Baku</div>
        <div v-if="loadingExpenses" class="text-gray-400 italic">Loading...</div>
        <div v-else-if="expenses.retail_food && expenses.retail_food.length">
          <div v-for="trx in expenses.retail_food" :key="'rf-' + trx.id" class="mb-3 border rounded-lg p-3">
            <div class="font-semibold text-gray-800 mb-2">No: {{ trx.retail_number }}</div>
            <div class="mb-2">
              <span class="font-semibold">Items:</span>
              <ul class="list-disc ml-6">
                <li v-for="item in trx.items" :key="item.id">
                  {{ item.item_name }} - {{ item.qty }} x {{ formatCurrency(item.harga_barang) }} = <span class="font-bold">{{ formatCurrency(item.subtotal) }}</span>
                </li>
              </ul>
            </div>
            <div class="flex flex-wrap gap-2 items-center mt-2">
              <span class="font-semibold">Invoice:</span>
              <template v-if="trx.invoices.length">
                <img v-for="(inv, idx) in trx.invoices" :key="idx" :src="getImageUrl(inv)" alt="Invoice" class="w-20 h-20 object-cover rounded shadow cursor-pointer" @click="openLightbox(trx.invoices, idx)" @error="(e) => e.target.style.display='none'" />
              </template>
              <span v-else class="italic text-gray-400">no image available</span>
            </div>
          </div>
        </div>
        <div v-else class="text-gray-400 italic">Tidak ada pengeluaran bahan baku.</div>
      </div>
      <!-- Pengeluaran Non Bahan Baku -->
      <div class="mb-8">
        <div class="font-bold text-purple-700 mb-2">Pengeluaran Non Bahan Baku</div>
        <div v-if="loadingExpenses" class="text-gray-400 italic">Loading...</div>
        <div v-else-if="expenses.retail_non_food && expenses.retail_non_food.length">
          <!-- Group transactions by category for budget info display -->
          <div v-for="(categoryGroup, categoryId) in groupedRnfByCategory" :key="'category-' + categoryId" class="mb-4">
            <!-- Budget Info (show once per category) - Only Division and Category Name -->
            <div v-if="categoryGroup.budget_info" class="mb-3 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
              <div v-if="categoryGroup.budget_info.division_name" class="text-sm text-black dark:text-black font-medium mb-1">
                {{ categoryGroup.budget_info.division_name }}
              </div>
              <div class="font-bold text-black dark:text-black text-base">
                {{ categoryGroup.budget_info.category_name || 'Category ' + categoryId }}
              </div>
            </div>
            
            <!-- Transactions for this category -->
            <div v-for="trx in categoryGroup.transactions" :key="'rnf-' + trx.id" class="mb-3 border rounded-lg p-3">
              <div class="font-semibold text-gray-800 mb-2">No: {{ trx.retail_number }}</div>
              <div class="mb-2">
                <span class="font-semibold">Items:</span>
                <ul class="list-disc ml-6">
                  <li v-for="item in trx.items" :key="item.id">
                    {{ item.item_name }} - {{ item.qty }} {{ item.unit }} x {{ formatCurrency(item.price) }} = <span class="font-bold">{{ formatCurrency(item.subtotal) }}</span>
                  </li>
                </ul>
              </div>
              <div class="flex flex-wrap gap-2 items-center mt-2">
                <span class="font-semibold">Invoice:</span>
                <template v-if="trx.invoices.length">
                  <img v-for="(inv, idx) in trx.invoices" :key="idx" :src="getImageUrl(inv)" alt="Invoice" class="w-20 h-20 object-cover rounded shadow cursor-pointer" @click="openLightbox(trx.invoices, idx)" @error="(e) => e.target.style.display='none'" />
                </template>
                <span v-else class="italic text-gray-400">no image available</span>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="text-gray-400 italic">Tidak ada pengeluaran non bahan baku.</div>
      </div>
      <!-- Nilai Setor Cash -->
      <div class="mt-8 p-4 bg-blue-50 rounded-lg border-2 border-blue-200">
        <div class="font-bold text-blue-800 mb-2">Nilai Setor Cash</div>
        <div class="text-lg">
          <div class="flex justify-between items-center">
            <span>Total Cash:</span>
            <span class="font-semibold">{{ formatCurrency(totalCash) }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span>Total Pengeluaran:</span>
            <span class="font-semibold">{{ formatCurrency(totalExpenses) }}</span>
          </div>
          <div class="border-t border-blue-300 my-2"></div>
          <div class="flex justify-between items-center text-xl font-bold text-blue-900">
            <span>Nilai Setor Cash:</span>
            <span>{{ formatCurrency(nilaiSetorCash) }}</span>
          </div>
        </div>
      </div>
      <!-- Image Preview Modal -->
      <div v-if="imagePreview" class="fixed inset-0 z-60 flex items-center justify-center bg-black bg-opacity-70" @click.self="imagePreview = null">
        <img :src="imagePreview" class="max-w-full max-h-[80vh] rounded shadow-2xl border-4 border-white" />
      </div>
      
      <!-- Lightbox for Invoice Images -->
      <VueEasyLightbox
        :visible="lightboxVisible"
        :imgs="lightboxImages"
        :index="lightboxIndex"
        @hide="lightboxVisible = false"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue';
import VueEasyLightbox from 'vue-easy-lightbox';
import ExcelJS from 'exceljs';
const props = defineProps({
  tanggal: String,
  orders: Array,
  outlets: Array,
  outletFilter: { type: String, default: '' }
});
const dpSummary = ref({
  total_dp: 0,
  breakdown: [],
  dp_reservations: [],
  dp_future_total: 0,
  dp_future_breakdown: [],
  dp_future_reservations: [],
  orders_using_dp: []
});
const loadingDp = ref(false);

function toDateOnly(val) {
  if (!val) return '';
  const s = String(val).trim();
  if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.slice(0, 10);
  const d = new Date(s);
  if (Number.isNaN(d.getTime())) return '';
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function isSameReportDate(val) {
  return toDateOnly(val) === toDateOnly(props.tanggal);
}

const totalDp = computed(() => (Number(dpSummary.value.total_dp) || 0) + (Number(dpSummary.value.dp_future_total) || 0));
const dpBreakdown = computed(() => dpSummary.value.breakdown || []);
const dpReservationsList = computed(() => dpSummary.value.dp_reservations || []);
const dpFutureTotal = computed(() => Number(dpSummary.value.dp_future_total) || 0);
const dpFutureBreakdown = computed(() => dpSummary.value.dp_future_breakdown || []);
const dpFutureReservationsList = computed(() => dpSummary.value.dp_future_reservations || []);
const ordersUsingDp = computed(() => {
  const seen = new Set();
  return (dpSummary.value.orders_using_dp || []).filter((row) => {
    const key = [
      row?.paid_number || '',
      row?.reservation_name || '',
      Number(row?.grand_total) || 0,
      Number(row?.dp_amount) || 0,
      row?.dp_paid_at || '',
    ].join('|');

    if (seen.has(key)) return false;
    seen.add(key);
    return true;
  });
});
const dpUsedByPaidNumber = computed(() => {
  const map = new Map();
  for (const row of ordersUsingDp.value) {
    const pn = row?.paid_number ? String(row.paid_number) : '';
    if (!pn) continue;
    map.set(pn, (map.get(pn) || 0) + (Number(row?.dp_amount) || 0));
  }
  return map;
});
// Cash-basis: Total Sales = grand_total dikurangi DP yang dipakai di transaksi hari ini (hindari dobel lintas hari).
const totalSales = computed(() => {
  const dpMap = dpUsedByPaidNumber.value;
  return (props.orders || []).reduce((sum, o) => {
    let gt = Number(o.grand_total) || 0;
    const pn = o?.paid_number ? String(o.paid_number) : '';
    if (pn && dpMap.has(pn)) {
      gt = Math.max(0, gt - (dpMap.get(pn) || 0));
    }
    return sum + gt;
  }, 0);
});
const dpUsedInTodaySales = computed(() => {
  return ordersUsingDp.value.reduce((sum, row) => sum + (Number(row?.dp_amount) || 0), 0);
});
// Hanya DP yang uangnya masuk hari report: jadwal hari ini + diterima hari ini, dengan dp_received_at = hari ini.
const dpReceivedTodayFromSchedule = computed(() =>
  dpReservationsList.value
    .filter((r) => isSameReportDate(r.dp_received_at))
    .reduce((sum, r) => sum + (Number(r.dp) || 0), 0)
);
const dpAddedToRevenue = computed(() => dpReceivedTodayFromSchedule.value + dpFutureTotal.value);
const totalRevenue = computed(() => totalSales.value + dpAddedToRevenue.value);
const ordersGrandTotal = computed(() =>
  (props.orders || []).reduce((sum, o) => sum + (Number(o.grand_total) || 0), 0)
);
const salesVsGrandDiff = computed(() => ordersGrandTotal.value - totalSales.value);
const revenueVsGrandDiff = computed(() => totalRevenue.value - ordersGrandTotal.value);
const revenueMatchesGrandTotal = computed(() => Math.abs(revenueVsGrandDiff.value) < 1);
const totalCash = computed(() => {
  const entries = Object.entries(paymentBreakdown.value);
  const found = entries.find(([k]) => k && k.toUpperCase() === 'CASH');
  return found ? found[1] : 0;
});
const totalExpenses = computed(() => {
  const retailFoodTotal = (expenses.value.retail_food || []).reduce((sum, rf) => sum + (Number(rf.total_amount) || 0), 0);
  const retailNonFoodTotal = (expenses.value.retail_non_food || []).reduce((sum, rnf) => sum + (Number(rnf.total_amount) || 0), 0);
  return retailFoodTotal + retailNonFoodTotal;
});
const nilaiSetorCash = computed(() => {
  return totalCash.value - totalExpenses.value;
});

function normalizeText(value) {
  return String(value || '').trim().toLowerCase();
}

function getOutletDisplayName(outlet) {
  return outlet?.name || outlet?.nama_outlet || '';
}

function resolveOutletNameByKode(kodeOutlet) {
  if (!kodeOutlet || !props.outlets?.length) return '';
  const found = props.outlets.find((outlet) => {
    const qrCode = outlet?.qr_code ?? outlet?.kode_outlet ?? outlet?.id_outlet ?? outlet?.id;
    return String(qrCode || '') === String(kodeOutlet);
  });
  return found ? getOutletDisplayName(found) : '';
}

// Get outlet name for modal/PDF header (robust fallback)
const outletName = computed(() => {
  if (props.outletFilter) {
    const fromFilter = resolveOutletNameByKode(props.outletFilter);
    if (fromFilter) return fromFilter;
  }

  const firstOrder = (props.orders || [])[0];
  if (!firstOrder) return '';

  const kodeFromOrder = firstOrder?.kode_outlet ?? firstOrder?.kodeOutlet ?? null;
  if (kodeFromOrder) {
    const fromKode = resolveOutletNameByKode(kodeFromOrder);
    if (fromKode) return fromKode;
  }

  const nameFromOrder = firstOrder?.nama_outlet ?? firstOrder?.namaOutlet ?? '';
  if (nameFromOrder) {
    const normalizedOrderName = normalizeText(nameFromOrder);
    const foundByName = (props.outlets || []).find((outlet) => {
      const outletNameValue = getOutletDisplayName(outlet);
      return normalizeText(outletNameValue) === normalizedOrderName;
    });

    if (foundByName) {
      return getOutletDisplayName(foundByName);
    }

    return nameFromOrder;
  }

  return '';
});
const paymentBreakdown = computed(() => {
  const result = {};
  (props.orders || []).forEach(o => {
    if (o.payments && Array.isArray(o.payments)) {
      o.payments.forEach(p => {
        const paymode = p.payment_code || '-';
        // Jangan kurangi change, gunakan amount saja
        const total = (Number(p.amount) || 0);
        result[paymode] = (result[paymode] || 0) + total;
      });
    } else if (o.payment_code) {
      const paymode = o.payment_code || '-';
      // Jangan kurangi change, gunakan amount saja
      const total = (Number(o.amount) || 0);
      result[paymode] = (result[paymode] || 0) + total;
    }
  });
  return result;
});
const expandedPaymode = ref({});
function toggleExpandPaymode(paymode) {
  expandedPaymode.value[paymode] = !expandedPaymode.value[paymode];
}
// Breakdown per payment_type untuk setiap payment_code
const paymentTypeBreakdown = computed(() => {
  const result = {};
  (props.orders || []).forEach(o => {
    if (o.payments && Array.isArray(o.payments)) {
      o.payments.forEach(p => {
        const paymode = p.payment_code || '-';
        let ptype = p.payment_type;
        if (!ptype && o.payment_type) ptype = o.payment_type;
        if (!ptype) ptype = 'Unknown';
        ptype = String(ptype).toUpperCase(); // kapitalisasi
        const total = (Number(p.amount) || 0);
        if (!result[paymode]) result[paymode] = {};
        result[paymode][ptype] = (result[paymode][ptype] || 0) + total;
      });
    } else if (o.payment_code) {
      const paymode = o.payment_code || '-';
      let ptype = o.payment_type;
      if (!ptype) ptype = 'Unknown';
      ptype = String(ptype).toUpperCase(); // kapitalisasi
      const total = (Number(o.amount) || 0);
      if (!result[paymode]) result[paymode] = {};
      result[paymode][ptype] = (result[paymode][ptype] || 0) + total;
    }
  });
  return result;
});
const expenses = ref({ retail_food: [], retail_non_food: [] });
const loadingExpenses = ref(false);
const imagePreview = ref(null);

// Group RNF transactions by category for budget info display
const groupedRnfByCategory = computed(() => {
  if (!expenses.value.retail_non_food || !expenses.value.retail_non_food.length) {
    return {};
  }
  
  const grouped = {};
  expenses.value.retail_non_food.forEach(trx => {
    const categoryId = trx.category_budget_id || 'no-category';
    if (!grouped[categoryId]) {
      grouped[categoryId] = {
        budget_info: trx.budget_info || null,
        transactions: []
      };
    }
    grouped[categoryId].transactions.push(trx);
  });
  
  return grouped;
});

// Lightbox state
const lightboxVisible = ref(false);
const lightboxImages = ref([]);
const lightboxIndex = ref(0);

// Add image handling function like in Index.vue
const getImageUrl = (image) => {
  if (!image || !image.file_path) return null;
  try {
    return `/storage/${image.file_path}`;
  } catch (error) {
    console.error('Error processing image:', error);
    return null;
  }
}

function previewImage(url) {
  imagePreview.value = url;
}

// Lightbox function for invoice images
function openLightbox(invoices, startIndex = 0) {
  if (!invoices || invoices.length === 0) return;
  lightboxImages.value = invoices.map(inv => getImageUrl(inv)).filter(url => url);
  lightboxIndex.value = startIndex;
  lightboxVisible.value = true;
}
async function fetchExpenses() {
  console.log('fetchExpenses called', { orders: props.orders, tanggal: props.tanggal, outlets: props.outlets });
  if (!props.orders || !props.orders.length) return;
  
  // Cari kode_outlet dari salah satu order
  const kodeOutlet = props.orders[0]?.kode_outlet;
  let outletId = null;
  
  if (kodeOutlet && props.outlets) {
    const found = props.outlets.find(o => o.qr_code === kodeOutlet);
    outletId = found ? found.id : null;
  }
  
  // Jika tidak ditemukan di outlets array, coba ambil dari API
  if (!outletId && kodeOutlet) {
    try {
      const res = await fetch(`/api/outlets/report`);
      if (res.ok) {
        const data = await res.json();
        const found = data.outlets?.find(o => o.qr_code === kodeOutlet);
        outletId = found ? found.id : null;
      }
    } catch (e) {
      console.error('Error fetching outlets for outlet ID lookup:', e);
    }
  }
  
  if (!outletId || !props.tanggal) {
    console.log('fetchExpenses: missing outletId or tanggal', { outletId, tanggal: props.tanggal });
    return;
  }
  
  loadingExpenses.value = true;
  try {
    console.log('fetchExpenses: fetching', `/api/outlet-expenses?outlet_id=${encodeURIComponent(outletId)}&date=${encodeURIComponent(props.tanggal)}`);
    const res = await fetch(`/api/outlet-expenses?outlet_id=${encodeURIComponent(outletId)}&date=${encodeURIComponent(props.tanggal)}`);
    if (res.ok) {
      const data = await res.json();
      console.log('fetchExpenses: response', data);
      console.log('fetchExpenses: retail_non_food with budget_info', data.retail_non_food?.map(trx => ({
        id: trx.id,
        retail_number: trx.retail_number,
        category_budget_id: trx.category_budget_id,
        has_budget_info: !!trx.budget_info,
        budget_info: trx.budget_info
      })));
      expenses.value = data;
    } else {
      console.log('fetchExpenses: response not ok', res.status);
      expenses.value = { retail_food: [], retail_non_food: [] };
    }
  } catch (e) {
    console.error('fetchExpenses error', e);
    expenses.value = { retail_food: [], retail_non_food: [] };
  } finally {
    loadingExpenses.value = false;
  }
}
function resolveOutletId(kodeOutlet, outlets) {
  if (!kodeOutlet || !outlets?.length) return null;
  const found = outlets.find(o => (o.qr_code || o.kode_outlet) === kodeOutlet);
  return found ? (found.id ?? found.id_outlet) : null;
}
function getOrderKodeOutlet(order) {
  return order?.kode_outlet ?? order?.kodeOutlet ?? null;
}
async function fetchDpSummary() {
  if (!props.orders?.length || !props.tanggal) return;
  // Outlet dari filter report (prioritas) + semua outlet unik dari orders
  const fromFilter = props.outletFilter ? [props.outletFilter] : [];
  const fromOrders = [...new Set((props.orders || []).map(o => getOrderKodeOutlet(o)).filter(Boolean))];
  let uniqueKodeOutlets = [...new Set([...fromFilter, ...fromOrders])];
  // Fallback: kalau belum ada, pakai outlet dari order pertama (nama_outlet → lookup di outlets)
  if (!uniqueKodeOutlets.length && props.orders?.length && props.outlets?.length) {
    const first = props.orders[0];
    const namaOutlet = first?.nama_outlet ?? first?.namaOutlet;
    const out = namaOutlet ? props.outlets.find(o => (o.nama_outlet || o.name) === namaOutlet) : null;
    if (out) uniqueKodeOutlets = [out.qr_code ?? out.id_outlet ?? out.id];
  }
  if (!uniqueKodeOutlets.length) { loadingDp.value = false; return; }

  let outletsList = props.outlets || [];
  if (!outletsList.length) {
    try {
      const res = await fetch('/api/outlets/report');
      if (res.ok) {
        const data = await res.json();
        outletsList = data.outlets || [];
      }
    } catch (e) {
      console.error('Error fetching outlets for DP summary', e);
    }
  }

  loadingDp.value = true;
  try {
    const merged = {
      total_dp: 0,
      breakdown: {},
      dp_reservations: [],
      dp_future_total: 0,
      dp_future_breakdown: {},
      dp_future_reservations: [],
      orders_using_dp: []
    };
    const toFetch = [];
    for (const kode of uniqueKodeOutlets) {
      const outletId = resolveOutletId(kode, outletsList);
      toFetch.push({ outletId, kodeOutlet: kode });
    }
    for (const { outletId, kodeOutlet } of toFetch) {
      const params = new URLSearchParams({ date: props.tanggal });
      if (outletId) params.set('outlet_id', String(outletId));
      else params.set('kode_outlet', kodeOutlet);
      const res = await fetch(`/api/reservations/dp-summary?${params.toString()}`);
      if (!res.ok) continue;
      const data = await res.json();
      merged.total_dp += Number(data.total_dp ?? 0);
      (data.breakdown || []).forEach(b => {
        const name = b.payment_type_name || 'Lainnya';
        merged.breakdown[name] = (merged.breakdown[name] || 0) + Number(b.total ?? 0);
      });
      merged.dp_reservations.push(...(data.dp_reservations || []));
      merged.dp_future_total += Number(data.dp_future_total ?? 0);
      (data.dp_future_breakdown || []).forEach(b => {
        const name = b.payment_type_name || 'Lainnya';
        merged.dp_future_breakdown[name] = (merged.dp_future_breakdown[name] || 0) + Number(b.total ?? 0);
      });
      merged.dp_future_reservations.push(...(data.dp_future_reservations || []));
      merged.orders_using_dp.push(...(data.orders_using_dp || []));
    }
    // Deduplikasi reservasi (bisa duplikat kalau outlet yang sama dipanggil 2x, mis. outlet_id + kode_outlet)
    const dedupeById = (arr) => {
      const seen = new Set();
      return arr.filter(r => {
        const id = r?.id ?? `${r?.name}-${r?.reservation_date}-${r?.dp}`;
        if (seen.has(id)) return false;
        seen.add(id);
        return true;
      });
    };
    const dedupeOrdersUsingDp = (arr) => {
      const seen = new Set();
      return arr.filter((row) => {
        const key = [
          row?.paid_number || '',
          row?.reservation_name || '',
          Number(row?.grand_total) || 0,
          Number(row?.dp_amount) || 0,
          row?.dp_paid_at || '',
        ].join('|');

        if (seen.has(key)) return false;
        seen.add(key);
        return true;
      });
    };
    const dpReservationsDeduped = dedupeById(merged.dp_reservations);
    const dpFutureReservationsDeduped = dedupeById(merged.dp_future_reservations);
    const ordersUsingDpDeduped = dedupeOrdersUsingDp(merged.orders_using_dp);
    // Total & breakdown dihitung ulang dari list yang sudah dedupe agar tidak dobel
    const totalDpFromList = dpReservationsDeduped.reduce((s, r) => s + (Number(r.dp) || 0), 0);
    const dpFutureTotalFromList = dpFutureReservationsDeduped.reduce((s, r) => s + (Number(r.dp) || 0), 0);
    const breakdownFromList = {};
    dpReservationsDeduped.forEach(r => {
      const n = r.payment_type_name || 'Lainnya';
      breakdownFromList[n] = (breakdownFromList[n] || 0) + (Number(r.dp) || 0);
    });
    const dpFutureBreakdownFromList = {};
    dpFutureReservationsDeduped.forEach(r => {
      const n = r.payment_type_name || 'Lainnya';
      dpFutureBreakdownFromList[n] = (dpFutureBreakdownFromList[n] || 0) + (Number(r.dp) || 0);
    });
    dpSummary.value = {
      total_dp: totalDpFromList,
      breakdown: Object.entries(breakdownFromList).map(([payment_type_name, total]) => ({ payment_type_name, total })),
      dp_reservations: dpReservationsDeduped,
      dp_future_total: dpFutureTotalFromList,
      dp_future_breakdown: Object.entries(dpFutureBreakdownFromList).map(([payment_type_name, total]) => ({ payment_type_name, total })),
      dp_future_reservations: dpFutureReservationsDeduped,
      orders_using_dp: ordersUsingDpDeduped
    };
  } catch (e) {
    console.error('fetchDpSummary error', e);
    dpSummary.value = { total_dp: 0, breakdown: [], dp_reservations: [], dp_future_total: 0, dp_future_breakdown: [], dp_future_reservations: [], orders_using_dp: [] };
  } finally {
    loadingDp.value = false;
  }
}
watch(() => [props.tanggal, props.orders], () => {
  fetchExpenses();
  fetchDpSummary();
}, { immediate: true });
function formatCurrency(val) {
  if (typeof val === 'number') return val.toLocaleString('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
  if (!val) return '-';
  const num = Number(val);
  if (!isNaN(num)) return num.toLocaleString('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
  return val;
}
function formatDateIndo(dateStr) {
  if (!dateStr) return '-';
  const bulan = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];
  const d = new Date(dateStr);
  if (isNaN(d)) return dateStr;
  return `${d.getDate().toString().padStart(2, '0')} ${bulan[d.getMonth()]} ${d.getFullYear()}`;
}
function formatNumberForExcel(val) {
  if (val == null || val === '') return 0;
  const num = Number(val);
  return isNaN(num) ? 0 : num;
}

const headerFill = {
  type: 'pattern',
  pattern: 'solid',
  fgColor: { argb: 'FF2563EB' }
};
const headerFont = { bold: true, color: { argb: 'FFFFFFFF' } };
const sectionFont = { bold: true, size: 12 };

function styleHeaderRow(ws, rowIndex) {
  const row = ws.getRow(rowIndex);
  row.eachCell((cell) => {
    cell.fill = headerFill;
    cell.font = headerFont;
    cell.alignment = { vertical: 'middle' };
  });
}

async function exportToExcel() {
  const wb = new ExcelJS.Workbook();
  const ws = wb.addWorksheet('Revenue Report', { views: [{ showGridLines: true }] });

  let rowNum = 1;

  // Title
  ws.getCell(rowNum, 1).value = 'Revenue Report';
  ws.getCell(rowNum, 1).font = { bold: true, size: 16 };
  rowNum += 1;

  ws.getCell(rowNum, 1).value = 'Tanggal';
  ws.getCell(rowNum, 2).value = props.tanggal || '';
  rowNum += 1;

  if (outletName.value) {
    ws.getCell(rowNum, 1).value = 'Outlet';
    ws.getCell(rowNum, 2).value = outletName.value;
    rowNum += 1;
  }
  rowNum += 1;

  // Section: Ringkasan
  ws.getCell(rowNum, 1).value = 'Ringkasan';
  ws.getCell(rowNum, 1).font = sectionFont;
  rowNum += 1;

  const summaryData = [
    ['Grand Total order hari ini (tabel Sales)', formatNumberForExcel(ordersGrandTotal.value)],
    ['Total Sales (sisa bayar, DP tidak dihitung ulang)', formatNumberForExcel(totalSales.value)],
    ['Selisih Sales vs Grand Total', formatNumberForExcel(salesVsGrandDiff.value)],
    ...(dpUsedInTodaySales.value > 0
      ? [['DP dipakai di transaksi hari ini', formatNumberForExcel(dpUsedInTodaySales.value)]]
      : []),
    ...(dpAddedToRevenue.value > 0
      ? [['DP diterima hari ini (penyesuaian Revenue)', formatNumberForExcel(dpAddedToRevenue.value)]]
      : []),
    ['Total Revenue', formatNumberForExcel(totalRevenue.value)],
    ['Selisih Revenue vs Grand Total', formatNumberForExcel(revenueVsGrandDiff.value)],
    ['Total Cash', formatNumberForExcel(totalCash.value)],
    ['Total Pengeluaran', formatNumberForExcel(totalExpenses.value)],
    ['Nilai Setor Cash', formatNumberForExcel(nilaiSetorCash.value)]
  ];
  summaryData.forEach(([label, value]) => {
    ws.getCell(rowNum, 1).value = label;
    ws.getCell(rowNum, 2).value = value;
    ws.getCell(rowNum, 2).numFmt = '#,##0';
    rowNum += 1;
  });
  rowNum += 1;

  // Section: Breakdown by Payment Method
  ws.getCell(rowNum, 1).value = 'Breakdown by Payment Method';
  ws.getCell(rowNum, 1).font = sectionFont;
  rowNum += 1;

  ws.getRow(rowNum).values = [null, 'Metode Pembayaran', 'Payment Type', 'Total'];
  styleHeaderRow(ws, rowNum);
  rowNum += 1;

  Object.entries(paymentBreakdown.value).forEach(([paymode, total]) => {
    const paymentTypes = paymentTypeBreakdown.value[paymode] || {};
    const typeEntries = Object.entries(paymentTypes);
    if (typeEntries.length === 0) {
      ws.getRow(rowNum).values = [null, paymode || '-', '-', formatNumberForExcel(total)];
      ws.getCell(rowNum, 3).numFmt = '#,##0';
      rowNum += 1;
    } else {
      typeEntries.forEach(([ptype, ptotal], idx) => {
        ws.getRow(rowNum).values = [null, idx === 0 ? (paymode || '-') : '', ptype || '-', formatNumberForExcel(ptotal)];
        ws.getCell(rowNum, 3).numFmt = '#,##0';
        rowNum += 1;
      });
    }
  });
  rowNum += 1;

  if ((dpSummary.value.total_dp || 0) > 0) {
    ws.getCell(rowNum, 1).value = 'DP Reservasi (jadwal hari ini)';
    ws.getCell(rowNum, 1).font = sectionFont;
    rowNum += 1;
    if ((dpReservationsList.value || []).length > 0) {
      ws.getRow(rowNum).values = [null, 'Atas Nama', 'Jadwal', 'DP', 'Jenis Pembayaran'];
      styleHeaderRow(ws, rowNum);
      rowNum += 1;
      (dpReservationsList.value || []).forEach((row) => {
        ws.getRow(rowNum).values = [
          null,
          row.name || '-',
          row.reservation_date ? formatDateIndo(row.reservation_date) : '-',
          formatNumberForExcel(row.dp),
          row.payment_type_name || '-',
        ];
        ws.getCell(rowNum, 4).numFmt = '#,##0';
        rowNum += 1;
      });
      ws.getRow(rowNum).values = [null, 'Total DP', '', formatNumberForExcel(dpSummary.value.total_dp), ''];
      ws.getCell(rowNum, 4).numFmt = '#,##0';
    } else {
      ws.getRow(rowNum).values = [null, 'Jenis Pembayaran', 'Total'];
      styleHeaderRow(ws, rowNum);
      rowNum += 1;
      (dpBreakdown.value || []).forEach(row => {
        ws.getRow(rowNum).values = [null, row.payment_type_name || '-', formatNumberForExcel(row.total)];
        ws.getCell(rowNum, 3).numFmt = '#,##0';
        rowNum += 1;
      });
      ws.getRow(rowNum).values = [null, 'Total', formatNumberForExcel(dpSummary.value.total_dp)];
      ws.getCell(rowNum, 3).numFmt = '#,##0';
    }
    rowNum += 1;
    rowNum += 1;
  }

  if (dpFutureTotal.value > 0) {
    ws.getCell(rowNum, 1).value = 'DP Diterima Hari Ini (untuk reservasi tanggal mendatang)';
    ws.getCell(rowNum, 1).font = sectionFont;
    rowNum += 1;
    if ((dpFutureReservationsList.value || []).length > 0) {
      ws.getRow(rowNum).values = [null, 'Atas Nama', 'Jadwal Reservasi', 'DP', 'Jenis Pembayaran'];
      styleHeaderRow(ws, rowNum);
      rowNum += 1;
      (dpFutureReservationsList.value || []).forEach((row) => {
        ws.getRow(rowNum).values = [
          null,
          row.name || '-',
          row.reservation_date ? formatDateIndo(row.reservation_date) : '-',
          formatNumberForExcel(row.dp),
          row.payment_type_name || '-',
        ];
        ws.getCell(rowNum, 4).numFmt = '#,##0';
        rowNum += 1;
      });
      ws.getRow(rowNum).values = [null, 'Total DP', '', formatNumberForExcel(dpFutureTotal.value), ''];
      ws.getCell(rowNum, 4).numFmt = '#,##0';
    } else {
      ws.getRow(rowNum).values = [null, 'Jenis Pembayaran', 'Total'];
      styleHeaderRow(ws, rowNum);
      rowNum += 1;
      (dpFutureBreakdown.value || []).forEach(row => {
        ws.getRow(rowNum).values = [null, row.payment_type_name || '-', formatNumberForExcel(row.total)];
        ws.getCell(rowNum, 3).numFmt = '#,##0';
        rowNum += 1;
      });
      ws.getRow(rowNum).values = [null, 'Total', formatNumberForExcel(dpFutureTotal.value)];
      ws.getCell(rowNum, 3).numFmt = '#,##0';
    }
    rowNum += 1;
    rowNum += 1;
  }

  if (ordersUsingDp.value && ordersUsingDp.value.length > 0) {
    ws.getCell(rowNum, 1).value = 'Transaksi Hari Ini yang Menggunakan DP';
    ws.getCell(rowNum, 1).font = sectionFont;
    rowNum += 1;
    ws.getRow(rowNum).values = [null, 'No. Bayar', 'Reservasi', 'Total', 'DP', 'Tanggal DP'];
    styleHeaderRow(ws, rowNum);
    rowNum += 1;
    ordersUsingDp.value.forEach(row => {
      ws.getRow(rowNum).values = [null, row.paid_number || '-', row.reservation_name || '-', formatNumberForExcel(row.grand_total), formatNumberForExcel(row.dp_amount), row.dp_paid_at || '-'];
      ws.getCell(rowNum, 4).numFmt = '#,##0';
      ws.getCell(rowNum, 5).numFmt = '#,##0';
      rowNum += 1;
    });
    rowNum += 1;
  }

  // Section: Pengeluaran Bahan Baku
  ws.getCell(rowNum, 1).value = 'Pengeluaran Bahan Baku';
  ws.getCell(rowNum, 1).font = sectionFont;
  rowNum += 1;

  const retailFood = expenses.value.retail_food || [];
  if (retailFood.length === 0) {
    ws.getCell(rowNum, 1).value = 'Tidak ada pengeluaran bahan baku.';
    rowNum += 1;
  } else {
    ws.getRow(rowNum).values = [null, 'No', 'Item', 'Qty', 'Harga', 'Subtotal'];
    styleHeaderRow(ws, rowNum);
    rowNum += 1;
    retailFood.forEach(trx => {
      (trx.items || []).forEach((item, i) => {
        ws.getRow(rowNum).values = [null, i === 0 ? trx.retail_number : '', item.item_name, formatNumberForExcel(item.qty), formatNumberForExcel(item.harga_barang), formatNumberForExcel(item.subtotal)];
        ws.getCell(rowNum, 4).numFmt = '#,##0';
        ws.getCell(rowNum, 5).numFmt = '#,##0';
        ws.getCell(rowNum, 6).numFmt = '#,##0';
        rowNum += 1;
      });
    });
  }
  rowNum += 1;

  // Section: Pengeluaran Non Bahan Baku
  ws.getCell(rowNum, 1).value = 'Pengeluaran Non Bahan Baku';
  ws.getCell(rowNum, 1).font = sectionFont;
  rowNum += 1;

  const retailNonFood = expenses.value.retail_non_food || [];
  if (retailNonFood.length === 0) {
    ws.getCell(rowNum, 1).value = 'Tidak ada pengeluaran non bahan baku.';
    rowNum += 1;
  } else {
    ws.getRow(rowNum).values = [null, 'No', 'Divisi/Kategori', 'Item', 'Qty', 'Unit', 'Harga', 'Subtotal'];
    styleHeaderRow(ws, rowNum);
    rowNum += 1;
    retailNonFood.forEach(trx => {
      const divName = (trx.budget_info && trx.budget_info.division_name) ? trx.budget_info.division_name : '';
      const catName = (trx.budget_info && trx.budget_info.category_name) ? trx.budget_info.category_name : '';
      const catInfo = (divName + ' - ' + catName).trim() || '-';
      (trx.items || []).forEach((item, i) => {
        ws.getRow(rowNum).values = [null, i === 0 ? trx.retail_number : '', i === 0 ? catInfo : '', item.item_name, formatNumberForExcel(item.qty), item.unit || '', formatNumberForExcel(item.price), formatNumberForExcel(item.subtotal)];
        ws.getCell(rowNum, 5).numFmt = '#,##0';
        ws.getCell(rowNum, 7).numFmt = '#,##0';
        ws.getCell(rowNum, 8).numFmt = '#,##0';
        rowNum += 1;
      });
    });
  }

  // Column widths
  ws.getColumn(1).width = 8;
  ws.getColumn(2).width = 22;
  ws.getColumn(3).width = 28;
  ws.getColumn(4).width = 14;
  ws.getColumn(5).width = 14;
  ws.getColumn(6).width = 10;
  ws.getColumn(7).width = 14;
  ws.getColumn(8).width = 14;

  // Filename: Revenue_Report_<outlet>_<date>.xlsx
  const safeDate = (props.tanggal || '').replace(/[/\\?*\[\]:]/g, '-').slice(0, 30) || 'report';
  const safeOutlet = (outletName.value || '')
    .replace(/[/\\?*\[\]:"]/g, '')
    .replace(/\s+/g, '_')
    .slice(0, 40) || '';
  const filename = (safeOutlet ? 'Revenue_Report_' + safeOutlet + '_' + safeDate : 'Revenue_Report_' + safeDate) + '.xlsx';

  const buffer = await wb.xlsx.writeBuffer();
  const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
}

async function printModal() {
  const originalExpanded = { ...expandedPaymode.value };

  try {
    const expandedAll = {};
    Object.keys(paymentBreakdown.value || {}).forEach((paymode) => {
      expandedAll[paymode] = true;
    });
    expandedPaymode.value = expandedAll;
    await nextTick();

    const modalContent = document.getElementById('revenue-report-modal');
    if (!modalContent) {
      alert('Modal tidak ditemukan!');
      return;
    }

    const clonedModal = modalContent.cloneNode(true);
    clonedModal.querySelectorAll('button').forEach((button) => button.remove());
    clonedModal.querySelectorAll('[title="Print PDF"], [title="Export to Excel"]').forEach((node) => node.remove());
    clonedModal.style.maxHeight = 'none';
    clonedModal.style.overflow = 'visible';

    const styles = Array.from(document.querySelectorAll('link[rel="stylesheet"], style'))
      .map((node) => node.outerHTML)
      .join('\n');

    const printWindow = window.open('', '_blank', 'width=1024,height=1400');
    if (!printWindow) {
      alert('Popup print diblokir browser. Izinkan popup lalu coba lagi.');
      return;
    }

    printWindow.document.write(`
      <html>
        <head>
          <title>Revenue Report</title>
          ${styles}
          <style>
            body { margin: 0; padding: 16px; background: #fff; }
            .print-wrapper { max-width: 1100px; margin: 0 auto; }
            .print-wrapper #revenue-report-modal {
              width: 100% !important;
              max-width: none !important;
              border-radius: 0 !important;
              box-shadow: none !important;
              padding: 0 !important;
            }
            @page { size: A4; margin: 10mm; }
          </style>
        </head>
        <body>
          <div class="print-wrapper">${clonedModal.outerHTML}</div>
        </body>
      </html>
    `);

    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => {
      printWindow.print();
      printWindow.close();
    }, 400);
  } finally {
    expandedPaymode.value = originalExpanded;
  }
}
</script>

<style scoped>
/* CSS untuk animasi modal */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(40px); }
  to { opacity: 1; transform: none; }
}
.animate-fadeIn {
  animation: fadeIn 0.25s;
}

/* CSS untuk print */
@media print {
  /* Sembunyikan semua elemen kecuali modal */
  body > *:not(.fixed) {
    display: none !important;
  }
  
  /* Sembunyikan overlay background */
  .fixed.inset-0 {
    display: none !important;
  }
  
  /* Reset styling untuk modal saat print */
  .print-modal {
    position: static !important;
    left: auto !important;
    top: auto !important;
    width: 100% !important;
    height: auto !important;
    max-height: none !important;
    background: #fff !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    z-index: auto !important;
    padding: 20px !important;
    margin: 0 !important;
    overflow: visible !important;
  }
  
  /* Sembunyikan tombol-tombol */
  .print-modal button, 
  .print-modal .fa-times, 
  .print-modal .fa-print,
  .print-modal .fa-solid {
    display: none !important;
  }
  
  /* Pastikan tabel tidak terpotong */
  .print-modal table {
    page-break-inside: avoid !important;
  }
  
  /* Pastikan div tidak terpotong */
  .print-modal div {
    page-break-inside: avoid !important;
  }
  
  /* Reset font size untuk print */
  .print-modal {
    font-size: 12px !important;
  }
  
  .print-modal .text-3xl {
    font-size: 18px !important;
  }
  
  .print-modal .text-xl {
    font-size: 16px !important;
  }
  
  .print-modal .text-lg {
    font-size: 14px !important;
  }
  
  .print-modal .text-sm {
    font-size: 11px !important;
  }
  
  .print-modal .text-xs {
    font-size: 10px !important;
  }
  
  /* Pastikan tidak ada duplikasi */
  .print-modal {
    page-break-after: avoid !important;
    page-break-before: avoid !important;
  }
  
  /* Pastikan hanya satu instance yang di-print */
  body {
    margin: 0 !important;
    padding: 0 !important;
  }
  
  /* Sembunyikan elemen yang tidak perlu */
  .print-modal .fixed.inset-0 {
    display: none !important;
  }
  
  /* Pastikan tidak ada duplikasi halaman */
  @page {
    margin: 0.5in;
  }
}
</style> 