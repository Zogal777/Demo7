<script setup>
  import { computed, ref } from 'vue'
  import { Head, Link, useForm } from '@inertiajs/vue3'
  import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
  
  const props = defineProps({
    invoices: { type: Array, default: () => [] },
    preselect_invoice_id: { type: Number, default: null },
  })
  
  const q = ref('')
  
  const filtered = computed(() => {
    const s = q.value.trim().toLowerCase()
    if (!s) return props.invoices
    return props.invoices.filter(i =>
      `${i.invoice_number} ${i.company_name} ${i.client_name}`.toLowerCase().includes(s)
    )
  })
  
  const form = useForm({
    invoice_id: props.preselect_invoice_id ?? '',
    toText: '',
    ccText: '',
    subject: '',
    message: '',
  })
  
  function parseEmails(text) {
    return String(text || '')
      .split(/[,\n;]+/g)
      .map(s => s.trim())
      .filter(Boolean)
  }
  
  function submit() {
    form.transform(data => ({
      invoice_id: data.invoice_id,
      to: parseEmails(data.toText),
      cc: data.ccText ? parseEmails(data.ccText) : [],
      subject: data.subject || null,
      message: data.message || null,
    })).post(route('invoices.send.store'), { preserveScroll: true })
  }
  </script>
  
  <template>
    <AuthenticatedLayout>
      <Head title="Send Invoice" />
  
      <template #header>
        <h2 class="text-xl font-semibold text-gray-800">Send Invoice</h2>
      </template>
  
      <!-- Фон заднего слоя -->
      <div class="flex justify-center py-8 bg-gray-100 min-h-screen">
        <!-- Основная форма + список -->
        <div class="w-full max-w-6xl bg-white p-6 shadow-xl rounded-lg relative z-10">
  
          <!-- Заголовок и кнопка назад -->
          <div class="flex items-center justify-between mb-2"> <!-- уменьшенный подбородок -->
            <div class="text-lg font-semibold">Send invoice by email</div>
            <Link
              :href="route('invoices.index')"
              class="px-3 py-1.5 bg-gray-100 rounded hover:bg-gray-200 text-sm"
            >
              Back
            </Link>
          </div>
  
          <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch min-h-[560px] h-[calc(100vh-260px)] max-h-[760px]">
  
            <!-- LEFT: форма -->
            <div class="lg:col-span-2 border rounded p-4 h-full flex flex-col min-h-0 bg-white shadow">
              <div class="flex flex-col gap-2 h-full min-h-0">
  
                <!-- Invoice -->
                <div>
                  <label class="block text-sm text-gray-600 mb-1">Invoice</label>
                  <select v-model="form.invoice_id" class="w-full border rounded px-3 py-1 text-sm">
                    <option value="">— select invoice —</option>
                    <option v-for="i in filtered" :key="i.id" :value="i.id">
                      {{ i.invoice_number }} | {{ i.company_name }} → {{ i.client_name }}
                    </option>
                  </select>
                  <div v-if="form.errors.invoice_id" class="text-sm text-red-600 mt-1">
                    {{ form.errors.invoice_id }}
                  </div>
                </div>
  
                <!-- To -->
                <div>
                  <label class="block text-sm text-gray-600 mb-1">To (emails)</label>
                  <textarea
                    v-model="form.toText"
                    rows="1"
                    class="w-full border rounded px-3 py-1 text-sm resize-none"
                    placeholder="client@email.com, second@email.com"
                  />
                </div>
  
                <!-- CC -->
                <div>
                  <label class="block text-sm text-gray-600 mb-1">CC (optional)</label>
                  <textarea
                    v-model="form.ccText"
                    rows="1"
                    class="w-full border rounded px-3 py-1 text-sm resize-none"
                  />
                </div>
  
                <!-- Subject -->
                <div>
                  <label class="block text-sm text-gray-600 mb-1">Subject</label>
                  <input
                    v-model="form.subject"
                    class="w-full border rounded px-3 py-1 text-sm"
                    placeholder="Invoice 2025-0003"
                  />
                </div>
  
                <!-- Message -->
                <div class="flex-1 flex flex-col min-h-0">
                  <label class="block text-sm text-gray-600 mb-1">Message</label>
                  <textarea
                    v-model="form.message"
                    class="w-full border rounded px-3 py-1 text-sm flex-1 resize-none"
                    placeholder="Please find the invoice attached."
                  />
                </div>
  
                <!-- Send -->
                <div class="pt-2 flex items-center gap-3">
                  <button
                    type="button"
                    @click="submit"
                    :disabled="form.processing"
                    class="px-5 py-2 bg-gray-800 text-white rounded hover:bg-gray-700 disabled:opacity-60"
                  >
                    Send
                  </button>
                  <span v-if="form.processing" class="text-sm text-gray-500">Sending…</span>
                </div>
  
              </div>
            </div>
  
            <!-- RIGHT: список счетов -->
            <div class="border rounded p-4 h-full flex flex-col min-h-0 bg-white shadow">
              <div class="font-semibold mb-2">Invoices</div>
  
              <input
                v-model="q"
                class="w-full border rounded px-3 py-1 text-sm mb-3"
                placeholder="Search by number, company or client…"
              />
  
              <div class="flex-1 overflow-auto border rounded min-h-0">
                <div
                  v-for="i in filtered"
                  :key="i.id"
                  class="px-3 py-2 border-b text-sm cursor-pointer hover:bg-gray-50"
                  @click="form.invoice_id = i.id"
                >
                  <div class="font-medium leading-snug">
                    {{ i.invoice_number }} | {{ i.company_name }} → {{ i.client_name }}
                  </div>
                  <div class="text-gray-500 text-xs mt-1">
                    {{ i.invoice_date }} • {{ Number(i.total_sum).toFixed(2) }} €
                  </div>
                </div>
  
                <div v-if="!filtered.length" class="px-3 py-4 text-sm text-gray-400 text-center">
                  No invoices found
                </div>
              </div>
            </div>
  
          </div>
        </div>
      </div>
    </AuthenticatedLayout>
  </template>
  