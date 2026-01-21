<script setup>
  import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
  import { Head, useForm } from '@inertiajs/vue3'
  import { ref, watch } from 'vue'
  
  const props = defineProps({
    groups: Array,
  })
  
  const form = useForm({
    service_group_id: '',
    new_group_name: '',
  
    item_name: '',
    description: '',
  
    pricing_type: 'piece', // piece | kg
  
    price: 0,          // FINAL price per piece
    price_per_kg: 0,   // helper
    weight_g: 0,       // helper
  })
  
  const showNewGroup = ref(false)
  
  function toggleNewGroup() {
    showNewGroup.value = !showNewGroup.value
    form.service_group_id = ''
    form.new_group_name = ''
  }
  
  // calculate price automatically if kg
  watch(
    () => [form.pricing_type, form.price_per_kg, form.weight_g],
    () => {
      if (form.pricing_type === 'kg') {
        if (form.price_per_kg > 0 && form.weight_g > 0) {
          form.price = (Number(form.price_per_kg) * Number(form.weight_g)) / 1000
        } else {
          form.price = 0
        }
      }
    }
  )
  
  watch(
    () => form.pricing_type,
    (type) => {
      if (type === 'piece') {
        form.price_per_kg = 0
        form.weight_g = 0
      }
    }
  )
  
  function save() {
    // ensure price and pricing_type are always sent
    form.post(route('services.store'))
  }
  </script>
  
  <template>
    <AuthenticatedLayout>
      <Head title="Create Service" />
  
      <template #header>
        <h2 class="text-xl font-semibold">Create Service</h2>
      </template>
  
      <div class="max-w-3xl mx-auto py-8">
        <div class="bg-white p-6 rounded shadow space-y-6">
  
          <!-- CATEGORY -->
          <div>
            <label class="label">Category</label>
  
            <div v-if="!showNewGroup">
              <select v-model="form.service_group_id" class="input w-full">
                <option value="">— Select —</option>
                <option v-for="g in groups" :key="g.id" :value="g.id">
                  {{ g.name }}
                </option>
              </select>
  
              <button class="link" @click="toggleNewGroup">
                + Create new category
              </button>
            </div>
  
            <div v-else>
              <input
                v-model="form.new_group_name"
                placeholder="New category name"
                class="input w-full"
              />
  
              <button class="link" @click="toggleNewGroup">
                ← Back to list
              </button>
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
            <textarea v-model="form.description" class="input w-full" />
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
              <input type="number" v-model="form.weight_g" class="input w-full" />
            </div>
  
            <div>
              <label class="label">Final price (€)</label>
              <input type="number" :value="form.price.toFixed(2)" disabled class="input w-full bg-gray-100" />
            </div>
          </div>
  
          <!-- hidden fields to ensure submission -->
          <input type="hidden" v-model="form.price" />
          <input type="hidden" v-model="form.pricing_type" />
  
          <!-- ACTIONS -->
          <div class="flex justify-end">
            <button
              @click="save"
              :disabled="form.processing"
              class="px-4 py-2 bg-gray-800 text-white rounded"
            >
              Save service
            </button>
          </div>
  
        </div>
      </div>
    </AuthenticatedLayout>
  </template>
  
  <style scoped>
  .label { font-weight: 600; margin-bottom: 4px; display: block; }
  .input { border: 1px solid #ccc; padding: 6px; border-radius: 6px; }
  .link { font-size: 14px; color: #2563eb; margin-top: 4px; cursor: pointer; }
  </style>
  