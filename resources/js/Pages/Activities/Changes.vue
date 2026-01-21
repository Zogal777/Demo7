<script setup>
  import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
  import { Head, Link } from '@inertiajs/vue3'
  
  defineProps({ activity: Object })
  
  function showVal(v) {
    if (v === null || v === undefined || v === '') return '—'
    if (typeof v === 'object') return JSON.stringify(v)
    return String(v)
  }
  
  function itemTotal(it) {
    const qty = Number(it.quantity ?? 0)
    const price = Number(it.price ?? 0)
    const pvn = Number(it.pvn ?? 0)
    const sum = qty * price
    return (sum + sum * (pvn / 100)).toFixed(2) + ' €'
  }
  </script>
  
  <template>
    <AuthenticatedLayout>
      <Head title="Activity Changes" />
  
      <template #header>
        <h2 class="text-xl font-semibold text-gray-800">
          Changes Details
        </h2>
      </template>
  
      <div class="flex-1 flex justify-center pt-12">
        <div class="w-full max-w-4xl bg-white p-6 shadow rounded">
  
          <!-- HEADER -->
          <div class="flex justify-between items-center mb-6">
            <div>
              <h3 class="text-lg font-semibold">
                {{ activity.entity }} #{{ activity.entity_id }}
              </h3>
              <p class="text-sm text-gray-500">
                Updated by {{ activity.user_name }} · {{ activity.created_at }}
              </p>
            </div>
  
            <Link
              :href="route('activities.index')"
              class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300 text-sm"
            >
              ← Back
            </Link>
          </div>
  
          <!-- ================= FIELDS ================= -->
          <div class="border rounded overflow-hidden mb-6">
            <div class="bg-gray-100 px-4 py-2 font-semibold">
              {{ activity.entity }}
            </div>
  
            <table class="w-full text-sm border-collapse">
              <tbody>
                <!-- ✅ FIX: template v-for + tr v-if -->
                <template v-for="(change, field) in activity.fields" :key="field">
                  <!-- скрываем items/contacts/total как строки -->
                  <tr v-if="!['items', 'contacts', 'total'].includes(field)">
                    <td class="border px-3 py-2 font-medium w-1/4">
                      {{ activity.labels?.[field] ?? field }}
                    </td>
  
                    <td
                      class="border px-3 py-2"
                      :class="change.changed ? 'text-red-600' : 'text-gray-500'"
                    >
                      {{ showVal(change.before) }}
                    </td>
  
                    <td
                      class="border px-3 py-2"
                      :class="change.changed ? 'text-green-600' : 'text-gray-500'"
                    >
                      {{ showVal(change.after) }}
                    </td>
                  </tr>
                </template>
  
                <tr
                  v-if="Object.keys(activity.fields ?? {}).filter(f => !['items','contacts','total'].includes(f)).length === 0"
                >
                  <td colspan="3" class="border px-3 py-3 text-gray-400 text-center">
                    No field changes
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
  
          <!-- ================= INVOICE ITEMS ================= -->
          <div v-if="activity.items" class="border rounded overflow-hidden mb-6">
            <div class="bg-gray-100 px-4 py-2 font-semibold">
              Invoice items
            </div>
  
            <table class="w-full text-sm border-collapse">
              <tbody>
                <tr v-for="(it, idx) in activity.items.removed" :key="'ir'+idx">
                  <td class="border px-3 py-2 w-32 text-red-700 font-medium">❌ Removed</td>
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-red-50">
                      <div><b>Item:</b> {{ it.item }}</div>
                      <div><b>Description:</b> {{ it.description }}</div>
                      <div><b>Qty:</b> {{ it.quantity }}</div>
                      <div><b>Price (€):</b> {{ it.price }}</div>
                      <div><b>VAT %:</b> {{ it.pvn }}</div>
                      <div><b>Total (€):</b> {{ itemTotal(it) }}</div>
                    </div>
                  </td>
                </tr>
  
                <tr v-for="(it, idx) in activity.items.added" :key="'ia'+idx">
                  <td class="border px-3 py-2 w-32 text-green-700 font-medium">➕ Added</td>
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-green-50">
                      <div><b>Item:</b> {{ it.item }}</div>
                      <div><b>Description:</b> {{ it.description }}</div>
                      <div><b>Qty:</b> {{ it.quantity }}</div>
                      <div><b>Price (€):</b> {{ it.price }}</div>
                      <div><b>VAT %:</b> {{ it.pvn }}</div>
                      <div><b>Total (€):</b> {{ itemTotal(it) }}</div>
                    </div>
                  </td>
                </tr>
  
                <tr v-for="(it, idx) in activity.items.updated" :key="'iu'+idx">
                  <td class="border px-3 py-2 w-32 text-yellow-700 font-medium">✏️ Updated</td>
  
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-red-50">
                      <div><b>Item:</b> {{ it.before.item }}</div>
                      <div><b>Description:</b> {{ it.before.description }}</div>
                      <div><b>Qty:</b> {{ it.before.quantity }}</div>
                      <div><b>Price (€):</b> {{ it.before.price }}</div>
                      <div><b>VAT %:</b> {{ it.before.pvn }}</div>
                      <div><b>Total (€):</b> {{ itemTotal(it.before) }}</div>
                    </div>
                  </td>
  
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-green-50">
                      <div><b>Item:</b> {{ it.after.item }}</div>
                      <div><b>Description:</b> {{ it.after.description }}</div>
                      <div><b>Qty:</b> {{ it.after.quantity }}</div>
                      <div><b>Price (€):</b> {{ it.after.price }}</div>
                      <div><b>VAT %:</b> {{ it.after.pvn }}</div>
                      <div><b>Total (€):</b> {{ itemTotal(it.after) }}</div>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
  
          <!-- ================= CONTACT PERSONS ================= -->
          <div v-if="activity.contacts" class="border rounded overflow-hidden mb-6">
            <div class="bg-gray-100 px-4 py-2 font-semibold">
              Contact persons
            </div>
  
            <table class="w-full text-sm border-collapse">
              <tbody>
                <tr v-for="(c, idx) in activity.contacts.removed" :key="'cr'+idx">
                  <td class="border px-3 py-2 w-32 text-red-700 font-medium">❌ Removed</td>
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-red-50">
                      <div><b>Type:</b> {{ c.type }}</div>
                      <div><b>Value:</b> {{ c.value }}</div>
                      <div><b>Comment:</b> {{ c.comment }}</div>
                    </div>
                  </td>
                </tr>
  
                <tr v-for="(c, idx) in activity.contacts.added" :key="'ca'+idx">
                  <td class="border px-3 py-2 w-32 text-green-700 font-medium">➕ Added</td>
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-green-50">
                      <div><b>Type:</b> {{ c.type }}</div>
                      <div><b>Value:</b> {{ c.value }}</div>
                      <div><b>Comment:</b> {{ c.comment }}</div>
                    </div>
                  </td>
                </tr>
  
                <tr v-for="(c, idx) in activity.contacts.updated" :key="'cu'+idx">
                  <td class="border px-3 py-2 w-32 text-yellow-700 font-medium">✏️ Updated</td>
  
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-red-50">
                      <div><b>Type:</b> {{ c.before.type }}</div>
                      <div><b>Value:</b> {{ c.before.value }}</div>
                      <div><b>Comment:</b> {{ c.before.comment }}</div>
                    </div>
                  </td>
  
                  <td class="border px-3 py-2">
                    <div class="border rounded p-3 bg-green-50">
                      <div><b>Type:</b> {{ c.after.type }}</div>
                      <div><b>Value:</b> {{ c.after.value }}</div>
                      <div><b>Comment:</b> {{ c.after.comment }}</div>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
  
          <!-- ================= TOTAL ================= -->
          <div v-if="activity.total" class="border rounded overflow-hidden">
            <div class="bg-gray-100 px-4 py-2 font-semibold">
              Total
            </div>
  
            <table class="w-full text-sm border-collapse">
              <tbody>
                <tr>
                  <td class="border px-3 py-2 w-1/4 font-medium">Before</td>
                  <td class="border px-3 py-2">
                    <div>Total without PVN: {{ showVal(activity.total.before?.total_without_pvn) }} €</div>
                    <div>PVN: {{ showVal(activity.total.before?.total_pvn) }} €</div>
                    <div class="font-semibold">Total: {{ showVal(activity.total.before?.total_sum) }} €</div>
                  </td>
                </tr>
  
                <tr>
                  <td class="border px-3 py-2 font-medium">After</td>
                  <td class="border px-3 py-2">
                    <div>Total without PVN: {{ showVal(activity.total.after?.total_without_pvn) }} €</div>
                    <div>PVN: {{ showVal(activity.total.after?.total_pvn) }} €</div>
                    <div class="font-semibold">Total: {{ showVal(activity.total.after?.total_sum) }} €</div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
  
        </div>
      </div>
    </AuthenticatedLayout>
  </template>
  