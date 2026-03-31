<template>
  <div class="table-responsive">
    <table class="table table-sm table-bordered align-middle">
      <thead>
        <tr>
          <th v-for="c in columns" :key="c.key" class="text-nowrap">{{ c.label }}</th>
          <th class="text-nowrap">Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(row, idx) in rows" :key="idx">
          <td v-for="c in columns" :key="c.key">
            <input
              v-if="c.type !== 'textarea'"
              class="form-control form-control-sm"
              :type="c.type ?? 'text'"
              v-model="row[c.key]"
              :placeholder="c.placeholder ?? ''"
            />
            <textarea v-else class="form-control form-control-sm" rows="1" v-model="row[c.key]"></textarea>
          </td>
          <td class="text-nowrap">
            <button class="btn btn-sm btn-outline-danger" @click="remove(idx)">
              <i class="ti ti-trash"></i>
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-between align-items-center">
    <button class="btn btn-sm btn-primary" @click="add">
      <i class="ti ti-plus"></i> Add Row
    </button>
    <div class="text-muted small">{{ rows.length }} rows</div>
  </div>
</template>

<script setup>
const props = defineProps({
  modelValue: { type: Array, required: true },
  columns: { type: Array, required: true },
})

const emit = defineEmits(['update:modelValue'])

const rows = props.modelValue

const add = () => {
  rows.push({})
  emit('update:modelValue', rows)
}

const remove = (idx) => {
  rows.splice(idx, 1)
  emit('update:modelValue', rows)
}
</script>
