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
import { ref, watch, onMounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Swal from 'sweetalert2';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  flash_plain_key: { type: String, default: null },
  flash_plain_kode: { type: String, default: null },
  flash_action: { type: String, default: null },
});

const page = usePage();
const search = ref(props.filters?.search || '');
const busyKode = ref('');

function setupJsonLine(key) {
  return `"posSyncApiKey": "${key}"`;
}

async function copySetupLine(key) {
  const text = setupJsonLine(key);
  try {
    await navigator.clipboard.writeText(text);
    return true;
  } catch (e) {
    return false;
  }
}

async function showKeyCopySwal({ title, kode, key, footerNote }) {
  const line = setupJsonLine(key);
  const result = await Swal.fire({
    icon: 'success',
    title,
    html: `
      <p class="text-sm text-gray-600 mb-3 text-left">Outlet <b>${kode}</b>. Salin baris ini ke <code>setup.json</code> POS:</p>
      <pre class="text-left text-xs bg-gray-100 border border-gray-200 rounded-lg p-3 overflow-x-auto select-all">${line.replace(/</g, '&lt;')}</pre>
      ${footerNote ? `<p class="text-xs text-amber-700 mt-3 text-left">${footerNote}</p>` : ''}
    `,
    showCancelButton: true,
    confirmButtonText: 'Copy',
    cancelButtonText: 'Tutup',
    confirmButtonColor: '#d97706',
    width: 560,
  });

  if (result.isConfirmed) {
    const ok = await copySetupLine(key);
    await Swal.fire({
      icon: ok ? 'success' : 'warning',
      title: ok ? 'Tersalin' : 'Gagal copy',
      text: ok
        ? 'Sudah di clipboard. Paste ke setup.json POS.'
        : 'Copy gagal — salin manual dari kotak sebelumnya.',
      timer: ok ? 1800 : undefined,
      showConfirmButton: !ok,
    });
  }
}

function showFlashErrors() {
  const err =
    page.props.errors?.enabled ||
    page.props.errors?.kode_outlet ||
    null;
  if (err) {
    Swal.fire({ icon: 'error', title: 'Gagal', text: String(err) });
  }
}

async function handleFlashKey() {
  if (!props.flash_plain_key || !props.flash_plain_kode) {
    const success = page.props.flash?.success;
    if (success && props.flash_action !== 'generated' && props.flash_action !== 'activated') {
      await Swal.fire({ icon: 'success', title: 'Berhasil', text: String(success), timer: 2000, showConfirmButton: false });
    }
    return;
  }

  if (props.flash_action === 'activated') {
    await showKeyCopySwal({
      title: 'Key diaktifkan',
      kode: props.flash_plain_kode,
      key: props.flash_plain_key,
      footerNote: 'Paste ke setup.json POS, lalu restart POS.',
    });
    return;
  }

  await showKeyCopySwal({
    title: 'API key digenerate',
    kode: props.flash_plain_kode,
    key: props.flash_plain_key,
    footerNote: 'Key plaintext hanya ditampilkan sekali. Setelah copy, klik Aktifkan.',
  });
}

onMounted(() => {
  showFlashErrors();
  handleFlashKey();
});

watch(
  () => [props.flash_plain_key, props.flash_plain_kode, props.flash_action],
  () => {
    handleFlashKey();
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

async function generateKey(row) {
  if (row.has_key) {
    const confirm = await Swal.fire({
      icon: 'warning',
      title: 'Rotate key?',
      html: `Key lama untuk <b>${row.kode_outlet}</b> langsung invalid.<br>Update <code>setup.json</code> POS dengan key baru.`,
      showCancelButton: true,
      confirmButtonText: 'Ya, Rotate',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#d97706',
    });
    if (!confirm.isConfirmed) return;
  } else {
    const confirm = await Swal.fire({
      icon: 'question',
      title: 'Generate key?',
      html: `Buat API key baru untuk <b>${row.kode_outlet}</b>?`,
      showCancelButton: true,
      confirmButtonText: 'Generate',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#d97706',
    });
    if (!confirm.isConfirmed) return;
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

async function toggleEnabled(row, enabled) {
  if (enabled) {
    const confirm = await Swal.fire({
      icon: 'warning',
      title: 'Aktifkan key?',
      html: `Aktifkan key untuk <b>${row.kode_outlet}</b>?<br>POS outlet ini <b>wajib</b> sudah punya <code>posSyncApiKey</code> yang benar.`,
      showCancelButton: true,
      confirmButtonText: 'Aktifkan',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#16a34a',
    });
    if (!confirm.isConfirmed) return;
  } else {
    const confirm = await Swal.fire({
      icon: 'question',
      title: 'Nonaktifkan key?',
      html: `Outlet <b>${row.kode_outlet}</b> akan bisa sync lagi tanpa API key.`,
      showCancelButton: true,
      confirmButtonText: 'Nonaktifkan',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#dc2626',
    });
    if (!confirm.isConfirmed) return;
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
