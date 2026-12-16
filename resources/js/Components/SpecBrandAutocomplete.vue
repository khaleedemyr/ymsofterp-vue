<template>
  <div class="relative inline-block">
    <textarea
      v-if="multiline"
      ref="fieldRef"
      :value="modelValue"
      :maxlength="maxlength"
      :placeholder="placeholder"
      :class="inputClass"
      rows="2"
      autocomplete="off"
      @input="onInput"
      @focus="onFocus"
      @blur="onBlur"
      @keydown="onKeydown"
    ></textarea>
    <input
      v-else
      ref="fieldRef"
      type="text"
      :value="modelValue"
      :maxlength="maxlength"
      :placeholder="placeholder"
      :class="inputClass"
      autocomplete="off"
      @input="onInput"
      @focus="onFocus"
      @blur="onBlur"
      @keydown="onKeydown"
    />

    <Teleport to="body">
      <div
        v-if="open && (suggestions.length || showNewHint)"
        class="fixed z-[9999] bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-auto text-sm"
        :style="dropdownStyle"
      >
        <button
          v-for="(s, i) in suggestions"
          :key="s"
          type="button"
          class="block w-full text-left px-3 py-2 whitespace-normal break-words hover:bg-blue-50"
          :class="i === activeIndex ? 'bg-blue-100' : ''"
          @mousedown.prevent="select(s)"
        >
          {{ s }}
        </button>
        <div v-if="showNewHint" class="px-3 py-2 text-xs text-green-700 bg-green-50 border-t">
          <i class="fa-solid fa-plus mr-1"></i>
          Baru: "{{ modelValue }}" akan disimpan ke daftar saat PO disimpan
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import axios from 'axios';

const props = defineProps({
  modelValue: { type: String, default: '' },
  type: { type: String, default: 'specification' }, // specification | brand
  multiline: { type: Boolean, default: false },
  maxlength: { type: Number, default: 255 },
  placeholder: { type: String, default: 'Opsional' },
  inputClass: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const fieldRef = ref(null);
const open = ref(false);
const suggestions = ref([]);
const activeIndex = ref(-1);
const dropdownStyle = ref({});
const loaded = ref(false);
let timer = null;
let requestSeq = 0;

const trimmedValue = computed(() => (props.modelValue || '').trim());
const showNewHint = computed(() => {
  if (!loaded.value || !trimmedValue.value) return false;
  return !suggestions.value.some((s) => s.toLowerCase() === trimmedValue.value.toLowerCase());
});

function positionDropdown() {
  const el = fieldRef.value;
  if (!el) return;
  const r = el.getBoundingClientRect();
  const spaceBelow = window.innerHeight - r.bottom;
  const style = {
    left: `${r.left}px`,
    width: `${Math.max(r.width, 240)}px`,
  };
  if (spaceBelow < 200 && r.top > spaceBelow) {
    style.bottom = `${window.innerHeight - r.top}px`;
  } else {
    style.top = `${r.bottom}px`;
  }
  dropdownStyle.value = style;
}

async function fetchSuggestions() {
  const seq = ++requestSeq;
  try {
    const res = await axios.get('/api/po-foods/spec-suggestions', {
      params: { type: props.type, q: trimmedValue.value },
    });
    if (seq !== requestSeq) return;
    suggestions.value = Array.isArray(res.data?.data) ? res.data.data : [];
    loaded.value = true;
    activeIndex.value = -1;
    positionDropdown();
  } catch (e) {
    suggestions.value = [];
  }
}

function scheduleFetch(delay = 250) {
  clearTimeout(timer);
  timer = setTimeout(fetchSuggestions, delay);
}

function onInput(e) {
  emit('update:modelValue', e.target.value);
  open.value = true;
  positionDropdown();
  scheduleFetch();
}

function onFocus() {
  open.value = true;
  positionDropdown();
  scheduleFetch(0);
  window.addEventListener('scroll', positionDropdown, true);
  window.addEventListener('resize', positionDropdown);
}

function onBlur() {
  open.value = false;
  clearTimeout(timer);
  window.removeEventListener('scroll', positionDropdown, true);
  window.removeEventListener('resize', positionDropdown);
}

function select(value) {
  emit('update:modelValue', value);
  open.value = false;
  activeIndex.value = -1;
}

function onKeydown(e) {
  if (!open.value || !suggestions.value.length) return;
  if (e.key === 'ArrowDown') {
    e.preventDefault();
    activeIndex.value = (activeIndex.value + 1) % suggestions.value.length;
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    activeIndex.value = activeIndex.value <= 0 ? suggestions.value.length - 1 : activeIndex.value - 1;
  } else if (e.key === 'Enter' && activeIndex.value >= 0) {
    e.preventDefault();
    select(suggestions.value[activeIndex.value]);
  } else if (e.key === 'Escape') {
    open.value = false;
  }
}

onBeforeUnmount(() => {
  clearTimeout(timer);
  window.removeEventListener('scroll', positionDropdown, true);
  window.removeEventListener('resize', positionDropdown);
});
</script>
