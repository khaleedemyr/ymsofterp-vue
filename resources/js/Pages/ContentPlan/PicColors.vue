<template>
  <AppLayout>
    <div class="w-full max-w-3xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6">
        <div>
          <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-palette text-violet-600"></i>
            Warna PIC
          </h1>
          <p class="text-sm text-gray-500 mt-1">
            Warna ini dipakai sebagai background row saat Tasking Plan ditandai Done oleh PIC.
          </p>
        </div>
        <Link
          :href="route('content-plans.index')"
          class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50"
        >
          <i class="fa-solid fa-arrow-left"></i>
          Kembali
        </Link>
      </div>

      <form @submit.prevent="save" class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="divide-y">
          <div
            v-for="pic in form.colors"
            :key="pic.user_id"
            class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 py-3"
          >
            <div class="flex-1 min-w-0">
              <div class="font-medium text-gray-800 truncate">{{ pic.name }}</div>
              <div class="text-xs text-gray-500 truncate">{{ pic.email || '-' }}</div>
            </div>
            <div class="flex items-center gap-3">
              <div
                class="w-10 h-10 rounded-lg border border-gray-200 shadow-inner"
                :style="{ backgroundColor: pic.color || '#FFFFFF' }"
                title="Preview"
              />
              <input
                v-model="pic.color"
                type="color"
                class="w-12 h-10 p-0 border border-gray-200 rounded cursor-pointer bg-white"
              />
              <input
                v-model="pic.color"
                type="text"
                maxlength="7"
                placeholder="#RRGGBB"
                class="w-28 rounded-lg border-gray-300 text-sm font-mono uppercase"
                @blur="normalizeColor(pic)"
              />
              <button
                type="button"
                class="text-xs text-gray-500 hover:text-red-600"
                @click="pic.color = ''"
              >
                Clear
              </button>
            </div>
          </div>
          <div v-if="!form.colors.length" class="px-4 py-8 text-center text-gray-500">
            Belum ada user PIC (division 7 / 17).
          </div>
        </div>

        <div class="flex justify-end gap-2 px-4 py-4 bg-gray-50 border-t">
          <Link
            :href="route('content-plans.index')"
            class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50"
          >
            Batal
          </Link>
          <button
            type="submit"
            :disabled="saving"
            class="px-4 py-2 rounded-lg bg-violet-600 text-white hover:bg-violet-700 disabled:opacity-50"
          >
            {{ saving ? 'Menyimpan...' : 'Simpan Warna' }}
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import Swal from 'sweetalert2';

const props = defineProps({
  picUsers: { type: Array, default: () => [] },
  picColors: { type: Object, default: () => ({}) },
});

const saving = ref(false);

const form = reactive({
  colors: props.picUsers.map((u) => ({
    user_id: u.id,
    name: u.nama_lengkap,
    email: u.email,
    color: props.picColors?.[String(u.id)] || props.picColors?.[u.id] || '',
  })),
});

const normalizeColor = (pic) => {
  let c = String(pic.color || '').trim().toUpperCase();
  if (!c) {
    pic.color = '';
    return;
  }
  if (!c.startsWith('#')) c = `#${c}`;
  if (!/^#[0-9A-F]{6}$/.test(c)) {
    Swal.fire('Format warna salah', 'Gunakan #RRGGBB', 'warning');
    pic.color = props.picColors?.[String(pic.user_id)] || '';
    return;
  }
  pic.color = c;
};

const save = () => {
  form.colors.forEach(normalizeColor);
  saving.value = true;
  router.post(
    route('content-plans.pic-colors.save'),
    {
      colors: form.colors.map((c) => ({
        user_id: c.user_id,
        color: c.color || null,
      })),
    },
    {
      onFinish: () => {
        saving.value = false;
      },
    }
  );
};
</script>
