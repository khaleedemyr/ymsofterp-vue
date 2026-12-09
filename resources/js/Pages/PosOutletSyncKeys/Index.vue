<template>
  <AppLayout title="POS Sync API Keys">
    <div class="w-full py-8 px-4 md:px-6">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
          <div class="text-sm text-gray-500 mb-1">
            <a href="/outlets" class="text-blue-600 hover:underline">Outlets</a>
            <span class="mx-1">/</span>
            <span>POS Sync API Keys</span>
          </div>
          <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-key text-amber-500"></i> POS Sync API Keys
          </h1>
          <p class="text-sm text-gray-600 mt-1 max-w-3xl">
            Satu key per outlet. Outlet yang belum diaktifkan tetap bisa sync tanpa key.
            Setelah generate, paste ke POS <code class="bg-gray-100 px-1 rounded">setup.json</code>
            field <code class="bg-gray-100 px-1 rounded">posSyncApiKey</code>, baru aktifkan.
          </p>
        </div>
        <a
          href="/outlets"
          class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2"
        >
          <i class="fa-solid fa-arrow-left"></i> Kembali ke Outlets
        </a>
      </div>

      <div
        v-if="plainKeyBanner"
        class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4"
      >
        <div class="font-semibold text-amber-900 mb-1">
          Key baru untuk {{ plainKeyBanner.kode }} — salin sekarang (hanya sekali)
        </div>
        <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
          <input
            :value="plainKeyBanner.key"
            readonly
            class="flex-1 font-mono text-sm px-3 py-2 border border-amber-200 rounded-lg bg-white"
          />
          <button
            type="button"
            class="px-4 py-2 bg-amber-600 text-white rounded-lg font-semibold hover:bg-amber-700"
            @click="copyKey(plainKeyBanner.key)"
          >
            Copy
          </button>
          <button
            type="button"
            class="px-4 py-2 border border-amber-300 rounded-lg text-amber-900 hover:bg-amber-100"
            @click="plainKeyBanner = null"
          >
            Tutup
          </button>
        </div>
      </div>

      <div v-if="flashSuccess" class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm">
        {{ flashSuccess }}
      </div>
      <div v-if="flashError" class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
        {{ flashError }}
      </div>

      <div class="bg-white rounded-xl shadow p-4 mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">Cari outlet</label>
        <input
          v-model="search"
          type="text"
          placeholder="Nama / kode outlet..."
          class="w-full md:w-96 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
          @keyup.enter="applySearch"
        />
        <button
          type="button"
          class="mt-3 px-4 py-2 bg-gray-800 text-white rounded-lg text-sm font-semibold hover:bg-gray-900"
          @click="applySearch"
        >
          Cari
        </button>
      </div>

      <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-900 text-white">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase">Outlet</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase">Kode</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase">Status Key</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase">Hint</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase">Generated</th>
                <th class="px-4 py-3 text-left text-xs font-bold uppercase">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="row in rows" :key="row.id_outlet" class="hover:bg-gray-50">
                <td class="px-4 py-3 text-sm">
                  <div class="font-medium text-gray-900">{{ row.nama_outlet }}</div>
                  <div class="text-xs text-gray-500">{{ row.lokasi || '-' }}</div>
                </td>
                <td class="px-4 py-3 text-sm font-mono">{{ row.kode_outlet }}</td>
                <td class="px-4 py-3 text-sm">
                  <span
                    v-if="row.enabled"
                    class="inline-flex px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800"
                  >Aktif (wajib key)</span>
                  <span
                    v-else-if="row.has_key"
                    class="inline-flex px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800"
                  >Key ada, belum aktif</span>
                  <span
                    v-else
                    class="inline-flex px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600"
                  >Tanpa key</span>
                </td>
                <td class="px-4 py-3 text-sm font-mono text-gray-600">
                  {{ row.key_hint ? `****${row.key_hint}` : '-' }}
                </td>
                <td class="px-4 py-3 text-sm text-gray-600">
                  {{ formatDate(row.generated_at) }}
                </td>
                <td class="px-4 py-3 text-sm">
                  <div class="flex flex-wrap gap-2">
                    <button
                      type="button"
                      class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 disabled:opacity-50"
                      :disabled="busyKode === row.kode_outlet"
                      @click="generateKey(row)"
                    >
                      {{ row.has_key ? 'Rotate' : 'Generate' }}
                    </button>
                    <button
                      v-if="row.has_key"
                      type="button"
                      class="px-3 py-1.5 rounded-lg text-xs font-semibold border"
                      :class="row.enabled
                        ? 'border-red-300 text-red-700 hover:bg-red-50'
                        : 'border-green-300 text-green-700 hover:bg-green-50'"
                      :disabled="busyKode === row.kode_outlet"
                      @click="toggleEnabled(row, !row.enabled)"
                    >
                      {{ row.enabled ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="!rows.length">
                <td colspan="6" class="px-4 py-8 text-center text-gray-500 text-sm">
                  Tidak ada outlet.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  flash_plain_key: { type: String, default: null },
  flash_plain_kode: { type: String, default: null },
});

const page = usePage();
const search = ref(props.filters?.search || '');
const busyKode = ref('');
const plainKeyBanner = ref(
  props.flash_plain_key && props.flash_plain_kode
    ? { key: props.flash_plain_key, kode: props.flash_plain_kode }
    : null
);

const flashSuccess = ref(page.props.flash?.success || null);
const flashError = ref(
  page.props.errors?.enabled ||
    page.props.errors?.kode_outlet ||
    null
);

watch(
  () => [props.flash_plain_key, props.flash_plain_kode],
  ([key, kode]) => {
    if (key && kode) {
      plainKeyBanner.value = { key, kode };
    }
  }
);

function applySearch() {
  router.get(
    '/outlets/pos-sync-keys',
    { search: search.value || undefined },
    { preserveState: true, replace: true }
  );
}

function formatDate(iso) {
  if (!iso) return '-';
  try {
    return new Date(iso).toLocaleString('id-ID');
  } catch (e) {
    return iso;
  }
}

async function copyKey(key) {
  try {
    await navigator.clipboard.writeText(key);
    flashSuccess.value = 'Key tersalin ke clipboard';
  } catch (e) {
    flashError.value = 'Gagal copy — salin manual dari kotak';
  }
}

function generateKey(row) {
  if (
    row.has_key &&
    !confirm(
      `Rotate key untuk ${row.kode_outlet}? Key lama langsung invalid. Update setup.json POS sebelum/aktifkan kembali.`
    )
  ) {
    return;
  }
  busyKode.value = row.kode_outlet;
  router.post(
    '/outlets/pos-sync-keys/generate',
    { kode_outlet: row.kode_outlet },
    {
      preserveScroll: true,
      onFinish: () => {
        busyKode.value = '';
      },
    }
  );
}

function toggleEnabled(row, enabled) {
  if (
    enabled &&
    !confirm(
      `Aktifkan key untuk ${row.kode_outlet}? POS outlet ini WAJIB sudah punya posSyncApiKey yang benar.`
    )
  ) {
    return;
  }
  busyKode.value = row.kode_outlet;
  router.post(
    '/outlets/pos-sync-keys/toggle',
    { kode_outlet: row.kode_outlet, enabled },
    {
      preserveScroll: true,
      onFinish: () => {
        busyKode.value = '';
      },
    }
  );
}
</script>
