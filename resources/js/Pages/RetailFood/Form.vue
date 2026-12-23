<template>
  <AppLayout>
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 to-white py-12 px-4 md:px-8">
      <div class="w-full max-w-4xl bg-white rounded-3xl shadow-3xl p-10 border border-blue-100 transition-all duration-300 hover:shadow-4xl">
                 <h1 class="text-3xl font-extrabold mb-6 flex items-center gap-3 text-blue-800 drop-shadow-lg">
           <i class="fa-solid fa-store text-blue-500 text-3xl"></i> Input Retail Food
         </h1>

         <!-- Informasi Cara Penggunaan -->
         <div class="mb-8 p-4 bg-blue-50 border border-blue-200 rounded-xl">
           <h3 class="text-lg font-semibold text-blue-800 mb-3 flex items-center gap-2">
             <i class="fa-solid fa-info-circle text-blue-600"></i>
             Cara Penggunaan Retail Food
           </h3>
           <div class="text-sm text-blue-700 space-y-2">
                           <div class="flex items-start gap-2">
                <span class="bg-blue-600 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">1</span>
                <span><strong>Isi Data Transaksi:</strong> Pilih tanggal, outlet, warehouse outlet, metode pembayaran (Cash/Contra Bon), dan supplier. <strong>Nomor RWS boleh diisi jika penerimaan dari gudang.</strong> <strong>Jika metode pembayaran Cash, pilih supplier "CASH SUPPLIER".</strong></span>
              </div>
             <div class="flex items-start gap-2">
               <span class="bg-blue-600 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">2</span>
               <span><strong>Tambah Items:</strong> Cari item dengan mengetik nama item, pilih unit dan isi quantity serta harga. <strong>Jika metode pembayaran Contra Bon, unit medium dan harga akan otomatis terisi.</strong> Klik "+ Tambah Item" untuk menambah item baru.</span>
             </div>
             <div class="flex items-start gap-2">
               <span class="bg-blue-600 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">3</span>
               <span><strong>Upload Bukti:</strong> Upload foto bon/invoice dalam format JPG/PNG (bisa lebih dari 1 file).</span>
             </div>
             <div class="flex items-start gap-2">
               <span class="bg-blue-600 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">4</span>
               <span><strong>Catatan:</strong> Total transaksi <strong>Cash</strong> per outlet per hari maksimal Rp 500.000. Transaksi <strong>Contra Bon</strong> tidak ada batasan. Sistem akan memberikan peringatan jika melebihi batas.</span>
             </div>
             <div class="flex items-start gap-2">
               <span class="bg-blue-600 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">5</span>
               <span><strong>Simpan:</strong> Klik tombol "Simpan" untuk menyimpan transaksi. Data akan otomatis masuk ke inventory outlet.</span>
             </div>
           </div>
         </div>

         <!-- Budget Information Section -->
         <div v-if="form.payment_method === 'cash' && (budgetInfo.length > 0 || budgetLockMessage)" class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
           <h3 class="text-lg font-semibold text-yellow-800 mb-3 flex items-center gap-2">
             <i class="fa-solid fa-chart-pie text-yellow-600"></i>
             Informasi Budget Lock Petty Cash
           </h3>
           <div v-if="budgetLockMessage" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
             {{ budgetLockMessage }}
           </div>
           <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
             <div v-for="budget in budgetInfo" :key="budget.sub_category_id" 
                  class="bg-white p-3 rounded-lg border border-yellow-200 shadow-sm">
               <div class="flex items-center justify-between mb-2">
                 <h4 class="font-semibold text-gray-800">{{ budget.sub_category_name }}</h4>
                 <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full">
                   {{ budget.category_name }}
                 </span>
               </div>
               
               <div class="space-y-1 text-sm">
                 <div class="flex justify-between">
                   <span class="text-gray-600">Budget:</span>
                   <span class="font-semibold text-green-600">{{ formatRupiah(budget.budget_amount) }}</span>
                 </div>
                 <div class="flex justify-between">
                  <span class="text-gray-600">Retail Food (non-contra bon):</span>
                   <span class="text-blue-600">{{ formatRupiah(budget.retail_food_total) }}</span>
                 </div>
                <div v-if="budget.retail_non_food_total !== undefined" class="flex justify-between">
                  <span class="text-gray-600">Retail Non Food (non-contra bon):</span>
                  <span class="text-indigo-600">{{ formatRupiah(budget.retail_non_food_total) }}</span>
                </div>
                 <div class="flex justify-between border-t pt-1">
                   <span class="text-gray-600">Total Bulanan:</span>
                   <span class="font-semibold text-gray-800">{{ formatRupiah(budget.monthly_total) }}</span>
                 </div>
                 <div class="flex justify-between">
                   <span class="text-gray-600">Input Baru:</span>
                   <span class="text-orange-600">{{ formatRupiah(budget.new_items_total) }}</span>
                 </div>
                 <div class="flex justify-between border-t pt-1">
                   <span class="text-gray-600">Total Setelah Input:</span>
                   <span class="font-semibold text-gray-800">{{ formatRupiah(budget.total_after_new_items) }}</span>
                 </div>
                 <div class="flex justify-between">
                   <span class="text-gray-600">Sisa Budget:</span>
                   <span :class="budget.remaining_budget > 0 ? 'text-green-600' : 'text-red-600'" class="font-semibold">
                     {{ formatRupiah(budget.remaining_budget) }}
                   </span>
                 </div>
                 <div class="mt-2">
                   <div class="flex justify-between text-xs mb-1">
                     <span>Penggunaan Budget</span>
                     <span>{{ budget.budget_percentage }}%</span>
                   </div>
                   <div class="w-full bg-gray-200 rounded-full h-2">
                     <div :class="budget.budget_percentage >= 90 ? 'bg-red-500' : budget.budget_percentage >= 70 ? 'bg-yellow-500' : 'bg-green-500'"
                          class="h-2 rounded-full transition-all duration-300"
                          :style="{ width: Math.min(budget.budget_percentage, 100) + '%' }">
                     </div>
                   </div>
                 </div>
               </div>
               <div v-if="budget.monthly_target !== undefined" class="mt-2 text-xs text-slate-600">
                 Target pendapatan bulanan (header): {{ formatRupiah(budget.monthly_target) }}
               </div>
             </div>
           </div>
         </div>

        <form @submit.prevent="submit" class="space-y-7">
                     <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
             <div>
               <label class="block text-xs font-bold text-gray-600 mb-2">Tanggal</label>
               <input type="date" :min="todayDate" v-model="form.transaction_date" class="input input-bordered w-full shadow-inner rounded-xl focus:ring-2 focus:ring-blue-300 transition-all duration-200" required />
             </div>
             <div>
               <label class="block text-xs font-bold text-gray-600 mb-2">Outlet</label>
               <select v-model="form.outlet_id" :disabled="outletDisabled" class="input input-bordered w-full shadow-inner rounded-xl focus:ring-2 focus:ring-blue-300 transition-all duration-200" required>
                 <option value="">Pilih Outlet</option>
                 <option v-for="o in props.outlets" :key="o.id_outlet" :value="o.id_outlet">{{ o.nama_outlet }}</option>
               </select>
             </div>
             <div>
               <label class="block text-xs font-bold text-gray-600 mb-2">Warehouse Outlet</label>
               <select v-model="form.warehouse_outlet_id" class="input input-bordered w-full shadow-inner rounded-xl focus:ring-2 focus:ring-blue-300 transition-all duration-200" required>
                 <option value="">Pilih Warehouse Outlet</option>
                 <option v-for="w in filteredWarehouseOutlets" :key="w.id" :value="w.id">{{ w.name }}</option>
               </select>
             </div>
           </div>

           <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
             <div>
               <label class="block text-xs font-bold text-gray-600 mb-2">Metode Pembayaran</label>
               <select v-model="form.payment_method" class="input input-bordered w-full shadow-inner rounded-xl focus:ring-2 focus:ring-blue-300 transition-all duration-200" required>
                 <option value="">Pilih Metode Pembayaran</option>
                 <option value="cash">Cash</option>
                 <option value="contra_bon">Contra Bon</option>
               </select>
             </div>
             <div>
               <label class="block text-xs font-bold text-gray-600 mb-2">Supplier</label>
               <Multiselect
                 v-model="form.supplier"
                 :options="props.suppliers"
                 :searchable="true"
                 :close-on-select="true"
                 :clear-on-select="false"
                 :preserve-search="true"
                 placeholder="Pilih atau cari supplier..."
                 track-by="id"
                 label="name"
                 :preselect-first="false"
                 class="w-full"
               >
                 <template #option="{ option }">
                   <div class="flex justify-between items-center">
                     <span>{{ option.name }}</span>
                     <span class="text-xs text-gray-500">{{ option.code }}</span>
                   </div>
                 </template>
               </Multiselect>
             </div>
           </div>

           <div>
             <label class="block text-xs font-bold text-gray-600 mb-2">Nomor RWS</label>
             <input
               type="text"
               v-model="form.rws_number"
               @blur="lookupRwsNumbers"
               class="input input-bordered w-full shadow-inner rounded-xl focus:ring-2 focus:ring-blue-300 transition-all duration-200 uppercase"
               placeholder="Opsional, contoh: RWS2612020001"
             />
             <p class="text-xs text-gray-500 mt-1">
               Opsional. Jika satu penerimaan mencakup beberapa RWS, pisahkan dengan koma.
             </p>
             <p v-if="rwsLookupMessage" class="text-xs mt-1" :class="rwsLookupOk ? 'text-green-700' : 'text-red-600'">
               {{ rwsLookupMessage }}
             </p>
           </div>

          <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Items</label>
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Qty</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Unit</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Harga</th>
                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                    <th class="px-3 py-2"></th>
                  </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                  <tr v-for="(item, idx) in form.items" :key="idx">
                    <td class="px-3 py-2 min-w-[200px]">
                      <div class="relative">
                        <input
                          :id="`item-input-${idx}`"
                          type="text"
                          v-model="item.item_name"
                          @input="onItemInput(idx, $event)"
                          @focus="onItemInput(idx, $event)"
                          @blur="onItemBlur(idx)"
                          @keydown.down="onItemKeydown(idx, $event)"
                          @keydown.up="onItemKeydown(idx, $event)"
                          @keydown.enter="onItemKeydown(idx, $event)"
                          @keydown.esc="onItemKeydown(idx, $event)"
                          class="input input-bordered w-full"
                          required
                          autocomplete="off"
                          placeholder="Cari nama item..."
                        />
                        <Teleport to="body">
                          <div v-if="item.showDropdown && item.suggestions && item.suggestions.length > 0"
                            :style="getDropdownStyle(idx)"
                            :id="`autocomplete-dropdown-${idx}`"
                            class="fixed z-[99999] bg-white border border-blue-200 rounded shadow max-w-xs w-[260px] max-h-96 overflow-auto mt-1"
                          >
                            <div v-for="(s, sidx) in item.suggestions" :key="s.id"
                              :id="`autocomplete-item-${idx}-${sidx}`"
                              @mousedown.prevent="selectItem(idx, s)"
                              :class="['px-3 py-2 flex justify-between items-center cursor-pointer', item.highlightedIndex === sidx ? 'bg-blue-100' : 'hover:bg-blue-50']"
                            >
                              <div>
                                <div class="font-medium">{{ s.name }}</div>
                                <div class="text-xs text-gray-500">{{ s.sku }}</div>
                              </div>
                              <div class="text-sm text-gray-600">{{ s.unit_small || s.unit || '' }}</div>
                            </div>
                          </div>
                        </Teleport>
                        <div v-if="item.loading" class="absolute right-2 top-2">
                          <i class="fa fa-spinner fa-spin text-blue-400"></i>
                        </div>
                      </div>
                    </td>
                    <td class="px-3 py-2 min-w-[100px]">
                      <input type="number" min="0.001" step="0.001" v-model.number="item.qty" @input="calculateSubtotal(idx)" class="input input-bordered w-full" required />
                    </td>
                    <td class="px-3 py-2 min-w-[100px]">
                      <div class="relative">
                        <select v-model="item.unit_id" class="input input-bordered w-full" required>
                          <option value="">Pilih Unit</option>
                          <option v-for="u in item.unitOptions" :key="u.id" :value="u.id">
                            {{ u.name }}{{ u.is_medium ? ' (Medium)' : '' }}
                          </option>
                        </select>
                        <div v-if="form.payment_method === 'contra_bon' && item.unitOptions.find(u => String(u.id) === String(item.unit_id))?.is_medium" 
                             class="absolute -top-1 -right-1 bg-blue-500 text-white text-xs px-1 rounded-full">
                          Auto
                        </div>
                      </div>
                    </td>
                    <td class="px-3 py-2 min-w-[150px]">
                      <div class="relative">
                        <input type="number" min="0" step="0.001" v-model.number="item.price" @input="onPriceInput(idx)" class="input input-bordered w-full" :class="priceViolationFor(idx) ? 'border-red-500 ring-1 ring-red-300' : ''" required />
                        <div v-if="form.payment_method === 'contra_bon' && item.price > 0" 
                             class="absolute -top-1 -right-1 bg-green-500 text-white text-xs px-1 rounded-full">
                          Auto
                        </div>
                        <p v-if="priceViolationFor(idx)" class="mt-1 text-xs text-red-600 leading-snug whitespace-pre-line">
                          {{ priceViolationFor(idx).message }}
                        </p>
                      </div>
                    </td>
                    <td class="px-3 py-2 min-w-[150px] text-right">
                      {{ formatRupiah(item.subtotal) }}
                    </td>
                    <td class="px-3 py-2">
                      <button type="button" @click="removeItem(idx)" class="text-red-500 hover:text-red-700" :disabled="form.items.length === 1">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="4" class="px-3 py-2 text-right font-bold">Total:</td>
                    <td class="px-3 py-2 text-right font-bold">{{ formatRupiah(totalAmount) }}</td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <div class="mt-2">
              <button type="button" @click="addItem" class="text-blue-500 hover:text-blue-700">
                <i class="fa fa-plus mr-1"></i> Tambah Item
              </button>
            </div>
          </div>

                     <div>
             <label class="block text-xs font-bold text-gray-600 mb-1">Catatan</label>
             <textarea v-model="form.notes" class="input input-bordered w-full" rows="3"></textarea>
           </div>

          <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Upload Bon/Invoice (jpg/png, bisa lebih dari 1)</label>
            <input type="file" multiple accept="image/jpeg,image/png" @change="onFileChange" />
            <div v-if="filePreviews.length" class="flex flex-wrap gap-2 mt-2">
              <div v-for="(src, idx) in filePreviews" :key="idx" class="w-24 h-24 border rounded overflow-hidden flex items-center justify-center bg-gray-50">
                <img :src="src" class="object-contain w-full h-full" />
              </div>
            </div>
          </div>

                     <div v-if="showLimitAlert" class="mb-4 p-4 rounded-xl bg-yellow-100 border border-yellow-300 text-yellow-800 shadow flex items-center gap-2 animate-pulse">
             <i class="fa fa-triangle-exclamation text-xl"></i>
             <span>Total transaksi <strong>Cash</strong> outlet hari ini sudah melebihi Rp 500.000!</span>
           </div>

          <div class="flex justify-end gap-2">
            <button type="button" @click="goBack" class="btn px-6 py-2 rounded-lg font-bold bg-gradient-to-r from-gray-200 to-gray-400 text-gray-700 shadow-md hover:from-gray-300 hover:to-gray-500 active:scale-95 transition-all">
              Batal
            </button>
            <button type="submit" class="btn px-6 py-2 rounded-lg font-bold bg-gradient-to-r from-blue-500 to-blue-700 text-white shadow-lg hover:from-blue-600 hover:to-blue-800 active:scale-95 transition-all flex items-center gap-2" :disabled="loading">
              <span v-if="loading"><i class="fa fa-spinner fa-spin"></i> Menyimpan...</span>
              <span v-else><i class="fa fa-save"></i> Simpan</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { ref, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import Swal from 'sweetalert2'
import Multiselect from 'vue-multiselect'
import 'vue-multiselect/dist/vue-multiselect.min.css'

const props = defineProps({
  outlets: Array,
  warehouse_outlets: Array,
  suppliers: Array
})

const page = usePage()
const userOutletId = computed(() => page.props.auth?.user?.id_outlet || '')
const todayDate = new Date().toISOString().split('T')[0]

function newItem() {
  return {
    item_id: '',
    item_name: '',
    qty: '',
    unit_id: '',
    price: 0,
    subtotal: 0,
    unitOptions: [],
    suggestions: [],
    showDropdown: false,
    highlightedIndex: -1,
    loading: false
  }
}

const form = ref({
  transaction_date: new Date().toISOString().split('T')[0],
  outlet_id: userOutletId.value == 1 ? '' : userOutletId.value,
  warehouse_outlet_id: '',
  notes: '',
  payment_method: '',
  supplier: null,
  rws_number: '',
  items: [newItem()]
})

const rwsLookupMessage = ref('')
const rwsLookupOk = ref(false)

function parseRwsNumbers(raw) {
  return String(raw || '')
    .toUpperCase()
    .split(/[\s,;]+/)
    .map(v => v.trim())
    .filter(Boolean)
}

async function lookupRwsNumbers() {
  const numbers = parseRwsNumbers(form.value.rws_number)
  rwsLookupMessage.value = ''
  rwsLookupOk.value = false
  if (numbers.length === 0) return
  if (!form.value.outlet_id) {
    rwsLookupMessage.value = 'Pilih outlet dulu sebelum mengecek nomor RWS.'
    return
  }

  const messages = []
  let allOk = true
  for (const number of numbers) {
    try {
      const res = await axios.get('/retail-food/lookup-rws', {
        params: { number, outlet_id: form.value.outlet_id }
      })
      const rws = res.data.rws || {}
      if (!rws.same_outlet) {
        allOk = false
        messages.push(`${number}: milik ${rws.outlet_name || 'outlet lain'}`)
      } else if (rws.already_used) {
        allOk = false
        messages.push(`${number}: sudah dipakai di ${rws.used_by}`)
      } else {
        const amount = Number(rws.total_amount || 0).toLocaleString('id-ID')
        messages.push(`${number}: ${rws.outlet_name || '-'} · Rp ${amount}`)
      }
    } catch (error) {
      allOk = false
      messages.push(error.response?.data?.message || `${number}: tidak ditemukan`)
    }
  }
  rwsLookupOk.value = allOk
  rwsLookupMessage.value = messages.join(' | ')
}

const outletDisabled = computed(() => userOutletId.value != 1)
const loading = ref(false)
const dailyTotal = ref(0)
const budgetInfo = ref([])
const budgetLockMessage = ref('')
const priceViolations = ref([])
const showLimitAlert = computed(() => {
  // Hanya tampilkan alert jika metode pembayaran adalah cash
  if (form.value.payment_method !== 'cash') return false
  return (dailyTotal.value + totalAmount.value) >= 500000
})

function addItem() {
  form.value.items.push(newItem())
}

function removeItem(idx) {
  if (form.value.items.length === 1) return
  form.value.items.splice(idx, 1)
  // Refresh budget info after removing item
  fetchBudgetInfo()
}

function calculateSubtotal(idx) {
  const item = form.value.items[idx]
  item.subtotal = (item.qty || 0) * (item.price || 0)
}

function priceViolationFor(idx) {
  const item = form.value.items[idx]
  if (!item?.item_name) return null
  return priceViolations.value.find(v => v.item_name === item.item_name) || null
}

function onPriceInput(idx) {
  calculateSubtotal(idx)
  fetchPriceGuard()
}

async function fetchPriceGuard() {
  if (!form.value.outlet_id || !form.value.warehouse_outlet_id) {
    priceViolations.value = []
    return
  }

  const items = form.value.items.filter(
    item => item.item_name && item.unit_id && item.price > 0
  )
  if (items.length === 0) {
    priceViolations.value = []
    return
  }

  try {
    const res = await axios.post('/retail-food/validate-item-prices', {
      outlet_id: form.value.outlet_id,
      warehouse_outlet_id: form.value.warehouse_outlet_id,
      items: items.map(item => ({
        item_name: item.item_name,
        unit_id: item.unit_id,
        price: item.price
      }))
    })
    priceViolations.value = res.data.violations || []
  } catch (error) {
    console.error('Error validating item prices:', error)
    priceViolations.value = []
  }
}

const totalAmount = computed(() => {
  return form.value.items.reduce((sum, item) => sum + (item.subtotal || 0), 0)
})

async function fetchItemSuggestions(idx, q) {
  if (!q || q.length < 2) {
    form.value.items[idx].suggestions = []
    form.value.items[idx].highlightedIndex = -1
    return
  }
  form.value.items[idx].loading = true
  try {
    const res = await axios.get('/items/search-for-outlet-transfer', {
      params: {
        q: q,
        outlet_id: form.value.outlet_id,
        region_id: page.props.auth?.user?.region_id
      }
    })
    form.value.items[idx].suggestions = res.data
    form.value.items[idx].showDropdown = true
    form.value.items[idx].highlightedIndex = 0
  } finally {
    form.value.items[idx].loading = false
  }
}

function onItemInput(idx, e) {
  const value = e.target.value
  form.value.items[idx].item_id = ''
  form.value.items[idx].item_name = value
  form.value.items[idx].showDropdown = true
  fetchItemSuggestions(idx, value)
}

async function selectItem(idx, item) {
  console.log('selectItem called', {
    idx,
    item: item.name,
    payment_method: form.value.payment_method,
    outlet_id: form.value.outlet_id,
    region_id: page.props.auth?.user?.region_id
  });

  form.value.items[idx].item_id = item.id
  form.value.items[idx].item_name = item.name
  form.value.items[idx].suggestions = []
  form.value.items[idx].showDropdown = false
  form.value.items[idx].highlightedIndex = -1
  
  // Get units with payment method and outlet info for contra bon
  const res = await axios.get(`/retail-food/get-item-units/${item.id}`, {
    params: {
      payment_method: form.value.payment_method,
      outlet_id: form.value.outlet_id,
      region_id: page.props.auth?.user?.region_id
    }
  })
  
  console.log('API response:', res.data);
  
  form.value.items[idx].unitOptions = res.data.units
  
  // Auto-fill unit and price for contra bon payment method
  if (form.value.payment_method === 'contra_bon' && res.data.default_unit) {
    console.log('Auto-filling for contra bon:', {
      default_unit: res.data.default_unit,
      default_price: res.data.default_price
    });
    
    form.value.items[idx].unit_id = res.data.default_unit.id
    if (res.data.default_price > 0) {
      form.value.items[idx].price = res.data.default_price
    }
    calculateSubtotal(idx)
  } else {
    console.log('Not auto-filling:', {
      payment_method: form.value.payment_method,
      has_default_unit: !!res.data.default_unit
    });
    form.value.items[idx].unit_id = ''
  }
  
  // Fetch budget info for this item
  await fetchBudgetInfo()
}

function onItemBlur(idx) {
  setTimeout(() => {
    form.value.items[idx].showDropdown = false
  }, 200)
}

function onItemKeydown(idx, e) {
  const item = form.value.items[idx]
  if (!item.showDropdown || !item.suggestions.length) return
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    item.highlightedIndex = (item.highlightedIndex + 1) % item.suggestions.length
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    item.highlightedIndex = (item.highlightedIndex - 1 + item.suggestions.length) % item.suggestions.length
  } else if (e.key === 'Enter') {
    e.preventDefault()
    if (item.highlightedIndex >= 0 && item.suggestions[item.highlightedIndex]) {
      selectItem(idx, item.suggestions[item.highlightedIndex])
    }
  } else if (e.key === 'Escape') {
    item.showDropdown = false
  }
}

function getDropdownStyle(idx) {
  const input = document.getElementById(`item-input-${idx}`)
  if (!input) return {}
  const rect = input.getBoundingClientRect()
  return {
    position: 'fixed',
    left: `${rect.left}px`,
    top: `${rect.bottom}px`,
    width: `${rect.width}px`,
    zIndex: 99999
  }
}

async function fetchDailyTotal() {
  if (!form.value.outlet_id || !form.value.transaction_date) {
    dailyTotal.value = 0
    return
  }
  try {
    const res = await axios.get('/retail-food/daily-total', {
      params: {
        outlet_id: form.value.outlet_id,
        transaction_date: form.value.transaction_date,
        payment_method: 'cash' // Hanya ambil total transaksi cash
      }
    })
    dailyTotal.value = res.data.total || 0
  } catch {
    dailyTotal.value = 0
  }
}

async function fetchBudgetInfo() {
  if (!form.value.outlet_id || form.value.payment_method !== 'cash') {
    budgetInfo.value = []
    budgetLockMessage.value = ''
    return
  }
  
  try {
    // Get unique items that have item_name
    const itemsWithNames = form.value.items.filter(item => item.item_name && item.item_name.trim() !== '')
    if (itemsWithNames.length === 0) {
      budgetInfo.value = []
      return
    }
    
    const res = await axios.post('/retail-food/get-budget-info', {
      items: itemsWithNames.map(item => ({
        item_name: item.item_name,
        qty: item.qty || 0,
        price: item.price || 0
      })),
      outlet_id: form.value.outlet_id,
      payment_method: form.value.payment_method
    })
    
    budgetInfo.value = res.data.budget_info || []
    budgetLockMessage.value = res.data.budget_lock_active === false ? (res.data.message || 'Locking budget tidak aktif untuk bulan ini.') : ''
  } catch (error) {
    console.error('Error fetching budget info:', error)
    budgetInfo.value = []
    budgetLockMessage.value = ''
  }
}

watch([
  () => form.value.outlet_id,
  () => form.value.warehouse_outlet_id,
  () => form.value.items.map(i => [i.item_name, i.unit_id, i.qty, i.price])
], fetchPriceGuard, { immediate: true, deep: true })

watch([
  () => form.value.outlet_id,
  () => form.value.transaction_date,
  () => form.value.payment_method,
  () => form.value.items.map(i => [i.qty, i.price])
], fetchDailyTotal, { immediate: true, deep: true })

// Watch untuk fetch budget info ketika outlet atau items berubah
watch([
  () => form.value.outlet_id,
  () => form.value.payment_method,
  () => form.value.items.map(i => [i.item_name, i.qty, i.price])
], fetchBudgetInfo, { immediate: true, deep: true })

// Watch untuk otomatis pilih CASH SUPPLIER jika metode pembayaran cash
watch(() => form.value.payment_method, async (newValue) => {
  if (newValue === 'cash') {
    // Cari supplier dengan nama "CASH SUPPLIER"
    const cashSupplier = props.suppliers.find(s => s.name.toLowerCase().includes('cash supplier'))
    if (cashSupplier) {
      form.value.supplier = cashSupplier
    }
  } else if (newValue === 'contra_bon') {
    // Auto-fill unit medium and price for existing items when switching to contra bon
    for (let idx = 0; idx < form.value.items.length; idx++) {
      const item = form.value.items[idx]
      if (item.item_id && item.item_id !== '') {
        try {
          const res = await axios.get(`/retail-food/get-item-units/${item.item_id}`, {
            params: {
              payment_method: 'contra_bon',
              outlet_id: form.value.outlet_id,
              region_id: page.props.auth?.user?.region_id
            }
          })
          
          if (res.data.default_unit) {
            form.value.items[idx].unit_id = res.data.default_unit.id
            if (res.data.default_price > 0) {
              form.value.items[idx].price = res.data.default_price
            }
            calculateSubtotal(idx)
          }
        } catch (error) {
          console.error('Error updating item for contra bon:', error)
        }
      }
    }
  }
})

const files = ref([])
const filePreviews = ref([])

function onFileChange(e) {
  files.value = Array.from(e.target.files)
  filePreviews.value = files.value.map(file => URL.createObjectURL(file))
}

function resolveUnitName(item) {
  const opts = item?.unitOptions || []
  const found = opts.find(u => String(u.id) === String(item.unit_id))
  return found?.name || ''
}

function getCompletableItems() {
  return (form.value.items || []).filter((item) => {
    const name = String(item.item_name || '').trim()
    const qty = Number(item.qty)
    const price = Number(item.price)
    const unitId = item.unit_id
    return name !== '' && unitId !== '' && unitId != null && Number.isFinite(qty) && qty > 0 && Number.isFinite(price) && price >= 0
  })
}

async function submit() {
  if (loading.value) return

  if (!form.value.outlet_id) {
    await Swal.fire({ icon: 'warning', title: 'Validasi', text: 'Outlet wajib dipilih.', confirmButtonColor: '#F59E0B' })
    return
  }
  if (!form.value.warehouse_outlet_id) {
    await Swal.fire({ icon: 'warning', title: 'Validasi', text: 'Warehouse outlet wajib dipilih.', confirmButtonColor: '#F59E0B' })
    return
  }
  if (!form.value.payment_method) {
    await Swal.fire({ icon: 'warning', title: 'Validasi', text: 'Metode pembayaran wajib dipilih.', confirmButtonColor: '#F59E0B' })
    return
  }
  if (!form.value.supplier?.id) {
    await Swal.fire({ icon: 'warning', title: 'Validasi', text: 'Supplier wajib dipilih.', confirmButtonColor: '#F59E0B' })
    return
  }
  if (parseRwsNumbers(form.value.rws_number).length > 0) {
    await lookupRwsNumbers()
    if (!rwsLookupOk.value) {
      await Swal.fire({ icon: 'warning', title: 'Nomor RWS', text: rwsLookupMessage.value || 'Nomor RWS tidak valid.', confirmButtonColor: '#F59E0B' })
      return
    }
  }

  if (form.value.transaction_date && form.value.transaction_date < todayDate) {
    await Swal.fire({
      icon: 'warning',
      title: 'Tanggal Tidak Valid',
      text: 'Tanggal transaksi tidak boleh backdate. Pilih tanggal hari ini atau setelahnya.',
      confirmButtonText: 'OK',
      confirmButtonColor: '#F59E0B'
    })
    return
  }

  const itemsToSave = getCompletableItems()
  if (itemsToSave.length === 0) {
    await Swal.fire({
      icon: 'warning',
      title: 'Validasi',
      text: 'Minimal 1 item lengkap (nama, qty > 0, unit, harga) harus diisi.',
      confirmButtonColor: '#F59E0B'
    })
    return
  }

  // Cegah unit kosong karena mismatch tipe id (string vs number)
  for (const item of itemsToSave) {
    if (!resolveUnitName(item)) {
      await Swal.fire({
        icon: 'warning',
        title: 'Validasi',
        text: `Unit untuk item "${item.item_name}" tidak valid. Pilih ulang unit.`,
        confirmButtonColor: '#F59E0B'
      })
      return
    }
  }

  await fetchPriceGuard()
  if (priceViolations.value.length > 0) {
    const detail = priceViolations.value.map(v => `• ${v.item_name}:\n${v.message}`).join('\n\n')
    const proceedDespiteGuard = await Swal.fire({
      icon: 'warning',
      title: 'Harga Tidak Wajar',
      html: `<div class="text-left text-sm whitespace-pre-line">${detail.replace(/\n/g, '<br>')}<br><br><span class="text-gray-600">Sementara Anda tetap bisa menyimpan. Pastikan harga dan unit sudah benar.</span></div>`,
      showCancelButton: true,
      confirmButtonText: 'Lanjutkan Simpan',
      cancelButtonText: 'Perbaiki Harga',
      confirmButtonColor: '#2563eb',
      cancelButtonColor: '#6b7280',
      reverseButtons: true,
      width: 640
    })
    if (!proceedDespiteGuard.isConfirmed) return
  }

  const confirm = await Swal.fire({
    title: 'Simpan Data?',
    text: 'Apakah Anda yakin ingin menyimpan transaksi ini?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Ya, Simpan',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#2563eb',
    cancelButtonColor: '#6b7280',
    reverseButtons: true
  })
  if (!confirm.isConfirmed) return
  loading.value = true
  try {
    const formData = new FormData()
    formData.append('outlet_id', form.value.outlet_id)
    formData.append('warehouse_outlet_id', form.value.warehouse_outlet_id)
    formData.append('transaction_date', form.value.transaction_date)
    formData.append('notes', form.value.notes || '')
    formData.append('payment_method', form.value.payment_method)
    formData.append('supplier_id', form.value.supplier.id)
    formData.append('rws_number', parseRwsNumbers(form.value.rws_number).join(', '))
    itemsToSave.forEach((item, idx) => {
      formData.append(`items[${idx}][item_name]`, String(item.item_name).trim())
      formData.append(`items[${idx}][qty]`, String(item.qty))
      formData.append(`items[${idx}][unit_id]`, String(item.unit_id))
      formData.append(`items[${idx}][unit]`, resolveUnitName(item))
      formData.append(`items[${idx}][price]`, String(item.price))
    })
    files.value.forEach((file) => {
      formData.append('invoices[]', file)
    })
    const res = await axios.post('/retail-food', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    if (res.data.message) {
      await Swal.fire({
        icon: 'success',
        title: 'Berhasil',
        text: res.data.message,
        timer: 1500,
        showConfirmButton: false
      })
      router.visit('/retail-food')
    }
  } catch (e) {
    const errors = e.response?.data?.errors
    let msg = e.response?.data?.message || 'Gagal menyimpan transaksi'
    if (errors && typeof errors === 'object') {
      const detail = Object.values(errors).flat().filter(Boolean)
      if (detail.length) {
        msg = 'Validasi gagal:\n• ' + detail.join('\n• ')
      }
    }
    Swal.fire({
      icon: 'error',
      title: e.response?.data?.error_type === 'price_guard' ? 'Harga Tidak Wajar' : 'Gagal',
      html: `<div class="text-left text-sm whitespace-pre-line">${String(msg).replace(/\n/g, '<br>')}</div>`,
      confirmButtonColor: '#DC2626',
      width: 640
    })
  } finally {
    loading.value = false
  }
}

function goBack() {
  router.visit('/retail-food')
}

function formatRupiah(val) {
  if (!val) return 'Rp 0'
  return 'Rp ' + Number(val).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

watch(
  () => userOutletId.value,
  (val) => {
    if (val != 1) {
      form.value.outlet_id = val
    }
  },
  { immediate: true }
)

const filteredWarehouseOutlets = computed(() => {
  if (!form.value.outlet_id) return []
  return props.warehouse_outlets.filter(w => String(w.outlet_id) === String(form.value.outlet_id))
})
</script> 