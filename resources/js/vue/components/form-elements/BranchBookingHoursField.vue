<template>
  <div class="form-group col-md-12">
    <label class="form-label">{{ $t('branch.lbl_branch_booking_hours') }}</label>

    <div v-for="(row, index) in rows" :key="index" class="row g-2 align-items-end mb-2">
      <div class="col-12 col-md-5">
        <label class="form-label small mb-1">{{ $t('branch.singular_title') }}</label>
        <select class="form-select" v-model.number="row.branch_id" @change="emitRows">
          <option :value="0">{{ $t('branch.select_branch_for_hours') }}</option>
          <option v-for="branch in branches" :key="branch.id" :value="branch.id" :disabled="isTaken(branch.id, index)">{{ branch.name }}</option>
        </select>
      </div>
      <div class="col-5 col-md-3">
        <label class="form-label small mb-1">{{ $t('category.lbl_from') }}</label>
        <input type="time" class="form-control" v-model="row.booking_start_time" @change="emitRows" />
      </div>
      <div class="col-5 col-md-3">
        <label class="form-label small mb-1">{{ $t('category.lbl_to') }}</label>
        <input type="time" class="form-control" v-model="row.booking_end_time" @change="emitRows" />
      </div>
      <div class="col-2 col-md-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger" :title="$t('messages.delete')" @click="removeRow(index)">
          <i class="fa-solid fa-trash"></i>
        </button>
      </div>
    </div>

    <button type="button" class="btn btn-sm btn-outline-primary" :disabled="rows.length >= branches.length && branches.length > 0" @click="addRow">
      <i class="fa-solid fa-plus"></i> {{ $t('branch.add_branch_booking_hours') }}
    </button>
    <small class="text-muted d-block mt-1">{{ $t('branch.branch_booking_hours_hint') }}</small>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import { useRequest } from '@/helpers/hooks/useCrudOpration'

const props = defineProps({
  modelValue: { type: Array, default: () => [] }
})
const emit = defineEmits(['update:modelValue'])

const BRANCH_SIMPLE_LIST = () => ({ path: 'branch/simple_list', method: 'GET' })

const { listingRequest } = useRequest()
const branches = ref([])
const rows = ref([])

const normalizeRows = (value) =>
  (Array.isArray(value) ? value : []).map((row) => ({
    branch_id: Number(row?.branch_id) || 0,
    booking_start_time: row?.booking_start_time ? String(row.booking_start_time).slice(0, 5) : '',
    booking_end_time: row?.booking_end_time ? String(row.booking_end_time).slice(0, 5) : ''
  }))

watch(
  () => props.modelValue,
  (value) => {
    // Only resync when the parent replaces the value (open/edit/reset), not on our own emits.
    if (JSON.stringify(normalizeRows(value)) !== JSON.stringify(rows.value)) {
      rows.value = normalizeRows(value)
    }
  },
  { immediate: true, deep: true }
)

const emitRows = () => emit('update:modelValue', rows.value.map((row) => ({ ...row })))

const isTaken = (branchId, index) => rows.value.some((row, i) => i !== index && row.branch_id === branchId)

const addRow = () => {
  rows.value.push({ branch_id: 0, booking_start_time: '', booking_end_time: '' })
  emitRows()
}

const removeRow = (index) => {
  rows.value.splice(index, 1)
  emitRows()
}

onMounted(() => {
  listingRequest({ url: BRANCH_SIMPLE_LIST }).then((res) => {
    branches.value = Array.isArray(res) ? res : []
  })
})
</script>
