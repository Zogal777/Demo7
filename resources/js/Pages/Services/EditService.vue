<template>
  <AuthenticatedLayout>
    <Head title="Edit Service" />

    <template #header>
      <h2 class="text-xl font-semibold">Edit Service — {{ props.service.item_name }}</h2>
    </template>

    <div class="max-w-3xl mx-auto py-8">
      <div class="bg-white p-6 rounded shadow space-y-6">

        <!-- CATEGORY -->
        <div>
          <label class="label">Category</label>
          <div v-if="!showNewGroup">
            <select v-model="form.service_group_id" class="input w-full">
              <option value="">— Select —</option>
              <option v-for="g in props.groups" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
            <button class="link" @click="toggleNewGroup">+ Create new category</button>
          </div>

          <div v-else>
            <input v-model="form.new_group_name" placeholder="New category name" class="input w-full" />
            <button class="link" @click="toggleNewGroup">← Back to list</button>
          </div>
        </div>

        <!-- NAME -->
        <div>
          <label class="label">Service name</label>
          <input v-model="form.item_name" class="input w-full" />
        </div>

        <!-- DESCRIPTION -->
        <div>
          <label class="label">Description</label>
          <textarea v-model="form.description" class="input w-full"></textarea>
        </div>

        <!-- PRICING TYPE -->
        <div>
          <label class="label">Pricing type</label>
          <div class="flex gap-6 mt-2">
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" value="piece" v-model="form.pricing_type" />
              Price per piece
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" value="kg" v-model="form.pricing_type" />
              Price per kilogram
            </label>
          </div>
        </div>

        <!-- PRICE PER PIECE -->
        <div v-if="form.pricing_type === 'piece'">
          <label class="label">Price per piece (€)</label>
          <input type="number" step="0.01" v-model="form.price" class="input w-full" />
        </div>

        <!-- PRICE PER KG -->
        <div v-if="form.pricing_type === 'kg'" class="grid grid-cols-3 gap-4">
          <div>
            <label class="label">Price per kg (€)</label>
            <input type="number" step="0.01" v-model="form.price_per_kg" class="input w-full" />
          </div>
          <div>
            <label class="label">Weight of 1 unit (g)</label>
            <input type="number" step="1" v-model="form.weight_g" class="input w-full" />
          </div>
          <div>
            <label class="label">Final price (€)</label>
            <input type="number" :value="totalPerPiece.toFixed(2)" disabled class="input w-full bg-gray-100" />
          </div>
        </div>

        <!-- ACTIONS -->
        <div class="flex justify-end gap-3">
          <button @click="confirmServiceDeletion" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-500">
            Delete Service
          </button>

          <button @click="cancelEdit" class="px-4 py-2 bg-gray-800 text-white rounded hover:bg-gray-700">
            Cancel
          </button>

          <button @click="updateService" :disabled="form.processing" class="px-4 py-2 bg-gray-800 text-white rounded hover:bg-gray-700">
            Update Service
          </button>
        </div>

      </div>
    </div>

    <!-- DELETE MODAL -->
    <Modal :show="confirmingServiceDeletion" @close="closeModal">
      <div class="p-6">
        <h2 class="text-lg font-medium text-gray-900">Are you sure?</h2>
        <p class="mt-1 text-sm text-gray-600">
          This service will be permanently deleted. This action cannot be undone.
        </p>
        <div class="mt-6 flex justify-end gap-3">
          <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
          <button @click="deleteService" :disabled="form.processing" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-500">
            Delete
          </button>
        </div>
      </div>
    </Modal>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Modal from '@/Components/Modal.vue'

const props = defineProps({
  service: Object,
  groups: { type: Array, default: () => [] },
})

const form = useForm({
  item_name: props.service.item_name ?? '',
  description: props.service.description ?? '',
  service_group_id: props.service.service_group_id ?? '',
  new_group_name: '',
  pricing_type: props.service.price_per_kg > 0 || props.service.weight_g > 0 ? 'kg' : 'piece',
  price_per_kg: Number(props.service.price_per_kg ?? 0),
  weight_g: Number(props.service.weight_g ?? 0),
  price: Number(props.service.price ?? 0),
})

const showNewGroup = ref(false)
const confirmingServiceDeletion = ref(false)

// toggle new group input
function toggleNewGroup() {
  showNewGroup.value = !showNewGroup.value
  if (showNewGroup.value) form.service_group_id = ''
  else form.new_group_name = ''
}

// compute price per piece for kg
const totalPerPiece = computed(() => {
  if (form.pricing_type === 'kg') {
    return form.price_per_kg && form.weight_g
      ? Math.round(form.price_per_kg * (form.weight_g / 1000) * 100) / 100
      : 0
  }
  return form.price
})

// auto-update price when kg values change
watch([() => form.price_per_kg, () => form.weight_g], () => {
  if (form.pricing_type === 'kg') form.price = totalPerPiece.value
})

// reset kg values if switched to piece
watch(() => form.pricing_type, (val) => {
  if (val === 'piece') {
    form.price_per_kg = 0
    form.weight_g = 0
  }
})

// === Update / Cancel / Delete ===
function updateService() {
  form.price = totalPerPiece.value
  form.patch(route('services.update', props.service.id), { preserveScroll: true })
}

function cancelEdit() {
  form.reset()
}

function confirmServiceDeletion() {
  confirmingServiceDeletion.value = true
}

function closeModal() {
  confirmingServiceDeletion.value = false
  form.clearErrors()
}

function deleteService() {
  form.delete(route('services.destroy', props.service.id), {
    preserveScroll: true,
    onSuccess: closeModal,
    onFinish: () => form.reset(),
  })
}
</script>

<style scoped>
.label { font-weight: 600; margin-bottom: 4px; display: block; }
.input { border: 1px solid #ccc; padding: 6px; border-radius: 6px; }
.link { font-size: 14px; color: #2563eb; margin-top: 4px; cursor: pointer; }
</style>
