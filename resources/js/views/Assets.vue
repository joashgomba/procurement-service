<template>
  <div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0">Fixed Assets</h4>
      <button class="btn btn-primary" @click="newAsset">
        <i class="ti ti-plus me-1"></i>New Asset
      </button>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="alert alert-info mb-0">
          Fixed Assets module scaffolded. Add asset register, depreciation schedules, and capitalization rules next.
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
function newAsset() {
  alert('TODO: implement asset creation form')
}
</script>