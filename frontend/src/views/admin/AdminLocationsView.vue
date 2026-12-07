<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'
import { useAdminStore } from '@/stores/admin'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'

const admin = useAdminStore()
const auth = useAuthStore()
const toast = useToastStore()

const modalOpen = ref(false)
const saving = ref(false)
const editingId = ref(null)

const form = reactive({
  BranchName: '',
  Address: '',
  City: '',
  Phone: '',
})

function openCreate() {
  editingId.value = null
  Object.assign(form, { BranchName: '', Address: '', City: '', Phone: '' })
  modalOpen.value = true
}

function openEdit(l) {
  editingId.value = l.LocationID
  Object.assign(form, {
    BranchName: l.BranchName,
    Address: l.Address,
    City: l.City,
    Phone: l.Phone,
  })
  modalOpen.value = true
}

async function handleSave() {
  saving.value = true
  try {
    if (editingId.value) {
      await admin.updateLocation(editingId.value, form)
      toast.show('Branch updated.')
    } else {
      await admin.createLocation(form)
      toast.show('Branch added.')
    }
    modalOpen.value = false
  } catch (err) {
    toast.error(err, 'Could not save branch.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(l) {
  if (!window.confirm(`Delete branch "${l.BranchName}"?`)) return
  try {
    await admin.deleteLocation(l.LocationID)
    toast.show('Branch deleted.', 'info')
  } catch (err) {
    toast.error(err, 'Cannot delete branch.')
  }
}

onMounted(() => admin.fetchLocations())
</script>

<template>
  <div class="space-y-5">
    <div class="flex justify-end">
      <button
        v-if="auth.isAdmin"
        type="button"
        @click="openCreate"
        class="inline-flex items-center gap-1.5 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
      >
        <Plus class="h-4 w-4" />
        Add Branch
      </button>
      <span v-else class="font-mono text-xs text-stone-500">Read-only (Admin required to edit)</span>
    </div>

    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
          <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-5 py-3">Branch</th>
              <th class="px-5 py-3">City</th>
              <th class="px-5 py-3">Address</th>
              <th class="px-5 py-3">Phone</th>
              <th class="px-5 py-3">Vehicles / Staff</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200 bg-white">
            <tr v-for="l in admin.locations" :key="l.LocationID" class="hover:bg-stone-50/70">
              <td class="px-5 py-3.5 font-semibold text-stone-950">{{ l.BranchName }}</td>
              <td class="px-5 py-3.5 text-xs font-medium text-stone-700">{{ l.City }}</td>
              <td class="px-5 py-3.5 text-xs text-stone-600">{{ l.Address }}</td>
              <td class="px-5 py-3.5 font-mono text-xs text-stone-700">{{ l.Phone }}</td>
              <td class="px-5 py-3.5 font-mono text-xs text-stone-600">
                {{ l.vehicles_count ?? 0 }} cars · {{ l.employees_count ?? 0 }} staff
              </td>
              <td class="px-5 py-3.5 text-right whitespace-nowrap">
                <template v-if="auth.isAdmin">
                  <button type="button" @click="openEdit(l)" class="rounded p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900">
                    <Pencil class="h-4 w-4" />
                  </button>
                  <button type="button" @click="handleDelete(l)" class="ml-1 rounded p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-700">
                    <Trash2 class="h-4 w-4" />
                  </button>
                </template>
                <span v-else class="font-mono text-[11px] text-stone-400">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog :open="modalOpen" :title="editingId ? 'Edit Branch' : 'Add Branch Location'" max-width="max-w-lg" @close="modalOpen = false">
      <form id="location-form" @submit.prevent="handleSave" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-stone-700">Branch Name</label>
          <input v-model="form.BranchName" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-stone-700">City</label>
            <input v-model="form.City" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Phone</label>
            <input v-model="form.Phone" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Address</label>
          <input v-model="form.Address" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
      </form>
      <template #footer>
        <button type="button" @click="modalOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="location-form" :disabled="saving" class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white">
          {{ saving ? 'Saving...' : 'Save Branch' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>
