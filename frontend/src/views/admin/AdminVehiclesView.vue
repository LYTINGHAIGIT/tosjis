<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Plus, Search, Pencil, Trash2, Upload } from 'lucide-vue-next'
import { useAdminStore } from '@/stores/admin'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { compressImageFile } from '@/utils/image'

const admin = useAdminStore()
const toast = useToastStore()

const search = ref('')
const statusFilter = ref('')
const modalOpen = ref(false)
const saving = ref(false)
const editingId = ref(null)
const imageFile = ref(null)
const imagePreview = ref('')

const form = reactive({
  CategoryID: '',
  CurrentLocationID: '',
  VIN: '',
  LicensePlate: '',
  Make: '',
  Model: '',
  ManufactureYear: 2024,
  CurrentMileage: 0,
  FuelType: 'Petrol',
  Transmission: 'Automatic',
  Status: 'Available',
  Condition: 'Good',
  DailyRate: 50,
  DepositAmount: 200,
  ImageUrl: '',
  Description: '',
})

const filteredVehicles = computed(() => {
  return admin.vehicles.filter((v) => {
    const matchesStatus = !statusFilter.value || v.Status === statusFilter.value
    const term = search.value.trim().toLowerCase()
    const matchesSearch =
      !term ||
      `${v.Make} ${v.Model} ${v.LicensePlate} ${v.VIN}`.toLowerCase().includes(term)
    return matchesStatus && matchesSearch
  })
})

function openCreate() {
  editingId.value = null
  imageFile.value = null
  imagePreview.value = ''
  Object.assign(form, {
    CategoryID: admin.categories[0]?.CategoryID || '',
    CurrentLocationID: admin.locations[0]?.LocationID || '',
    VIN: '',
    LicensePlate: '',
    Make: '',
    Model: '',
    ManufactureYear: 2024,
    CurrentMileage: 0,
    FuelType: 'Petrol',
    Transmission: 'Automatic',
    Status: 'Available',
    Condition: 'Good',
    DailyRate: 50,
    DepositAmount: 200,
    ImageUrl: '',
    Description: '',
  })
  modalOpen.value = true
}

function openEdit(v) {
  editingId.value = v.VehicleID
  imageFile.value = null
  imagePreview.value = v.ImageUrl || ''
  Object.assign(form, {
    CategoryID: v.CategoryID,
    CurrentLocationID: v.CurrentLocationID,
    VIN: v.VIN,
    LicensePlate: v.LicensePlate,
    Make: v.Make,
    Model: v.Model,
    ManufactureYear: v.ManufactureYear,
    CurrentMileage: v.CurrentMileage,
    FuelType: v.FuelType,
    Transmission: v.Transmission,
    Status: v.Status,
    Condition: v.Condition,
    DailyRate: Number(v.DailyRate ?? 0),
    DepositAmount: Number(v.DepositAmount ?? 0),
    ImageUrl: v.ImageUrl || '',
    Description: v.Description || '',
  })
  modalOpen.value = true
}

async function onFileChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  const compressed = await compressImageFile(file, { maxDimension: 1600, maxBytes: 900 * 1024 })
  if (imagePreview.value && imagePreview.value.startsWith('blob:')) {
    URL.revokeObjectURL(imagePreview.value)
  }
  imageFile.value = compressed
  imagePreview.value = URL.createObjectURL(compressed)
  event.target.value = ''
}

async function handleSave() {
  saving.value = true
  try {
    const fd = new FormData()
    Object.entries(form).forEach(([key, val]) => {
      if (val !== null && val !== undefined) {
        fd.append(key, String(val))
      }
    })
    if (imageFile.value) {
      fd.append('image', imageFile.value)
    }

    if (editingId.value) {
      await admin.updateVehicle(editingId.value, fd)
      toast.show('Vehicle updated.')
    } else {
      await admin.createVehicle(fd)
      toast.show('Vehicle added to fleet.')
    }
    modalOpen.value = false
  } catch (err) {
    toast.error(err, 'Could not save vehicle.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(v) {
  if (!window.confirm(`Delete ${v.Make} ${v.Model} (${v.LicensePlate})?`)) return
  try {
    await admin.deleteVehicle(v.VehicleID)
    toast.show('Vehicle removed.', 'info')
  } catch (err) {
    toast.error(err, 'Cannot delete vehicle.')
  }
}

onMounted(async () => {
  await Promise.all([
    admin.fetchVehicles(),
    admin.fetchCategories(),
    admin.fetchLocations(),
  ])
})
</script>

<template>
  <div class="space-y-5">
    <!-- Toolbar -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-wrap items-center gap-2.5">
        <div class="relative">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
          <input
            v-model="search"
            type="text"
            placeholder="Search make, plate, VIN..."
            class="w-64 rounded-md border border-stone-300 bg-white py-2 pl-9 pr-3 text-sm focus:border-[#C2511A] focus:outline-none"
          />
        </div>

        <select
          v-model="statusFilter"
          class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none"
        >
          <option value="">All Statuses</option>
          <option value="Available">Available</option>
          <option value="Rented">Rented</option>
          <option value="Maintenance">Maintenance</option>
          <option value="Retired">Retired</option>
        </select>
      </div>

      <button
        type="button"
        @click="openCreate"
        class="inline-flex items-center gap-1.5 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
      >
        <Plus class="h-4 w-4" />
        Add Vehicle
      </button>
    </div>

    <!-- Table -->
    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
          <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-5 py-3">Vehicle</th>
              <th class="px-5 py-3">Plate / VIN</th>
              <th class="px-5 py-3">Category &amp; Rate</th>
              <th class="px-5 py-3">Branch</th>
              <th class="px-5 py-3">Mileage</th>
              <th class="px-5 py-3">Condition</th>
              <th class="px-5 py-3">Status</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200 bg-white">
            <tr v-for="v in filteredVehicles" :key="v.VehicleID" class="hover:bg-stone-50/70">
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-3">
                  <div class="h-11 w-16 shrink-0 overflow-hidden rounded border border-stone-200 bg-stone-100">
                    <img v-if="v.ImageUrl" :src="v.ImageUrl" :alt="v.Model" class="h-full w-full object-cover" />
                  </div>
                  <div>
                    <div class="font-semibold text-stone-950">{{ v.Make }} {{ v.Model }}</div>
                    <div class="text-xs text-stone-500">{{ v.ManufactureYear }} · {{ v.FuelType }} · {{ v.Transmission }}</div>
                  </div>
                </div>
              </td>
              <td class="px-5 py-3.5">
                <div class="font-mono text-xs font-semibold text-stone-900">{{ v.LicensePlate }}</div>
                <div class="font-mono text-[11px] text-stone-400">{{ v.VIN }}</div>
              </td>
              <td class="px-5 py-3.5 text-xs">
                <div class="font-medium text-stone-800">{{ v.category?.CategoryName }}</div>
                <div class="font-mono text-stone-500">
                  ${{ Number(v.DailyRate || 0).toFixed(2) }}/day · Dep ${{ Number(v.DepositAmount || 0).toFixed(0) }}
                </div>
              </td>
              <td class="px-5 py-3.5 text-xs text-stone-700">{{ v.current_location?.BranchName }}</td>
              <td class="px-5 py-3.5 font-mono text-xs text-stone-700">{{ Number(v.CurrentMileage).toLocaleString() }} km</td>
              <td class="px-5 py-3.5"><StatusBadge :value="v.Condition" /></td>
              <td class="px-5 py-3.5"><StatusBadge :value="v.Status" /></td>
              <td class="px-5 py-3.5 text-right whitespace-nowrap">
                <button
                  type="button"
                  @click="openEdit(v)"
                  class="rounded p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900 transition"
                  title="Edit vehicle"
                >
                  <Pencil class="h-4 w-4" />
                </button>
                <button
                  type="button"
                  @click="handleDelete(v)"
                  class="ml-1 rounded p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-700 transition"
                  title="Delete vehicle"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <ModalDialog
      :open="modalOpen"
      :title="editingId ? 'Edit Vehicle' : 'Add Vehicle to Fleet'"
      subtitle="Upload a vehicle photo from your computer or provide an external image URL."
      @close="modalOpen = false"
    >
      <form id="vehicle-form" @submit.prevent="handleSave" class="space-y-4">
        <!-- Photo upload & preview -->
        <div class="flex flex-col sm:flex-row items-start gap-4 rounded-lg border border-stone-200 bg-stone-50 p-3.5">
          <div class="h-24 w-36 shrink-0 overflow-hidden rounded-md border border-stone-200 bg-white flex items-center justify-center">
            <img v-if="imagePreview || form.ImageUrl" :src="imagePreview || form.ImageUrl" alt="Preview" class="h-full w-full object-cover" />
            <span v-else class="text-[11px] font-mono text-stone-400">No Photo</span>
          </div>
          <div class="flex-1 space-y-2 w-full">
            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-stone-800 hover:bg-stone-100">
              <Upload class="h-3.5 w-3.5" />
              Choose Image File
              <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFileChange" />
            </label>
            <input
              v-model="form.ImageUrl"
              type="text"
              placeholder="Or paste image URL (https://...)"
              class="w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 text-xs focus:border-[#C2511A] focus:outline-none"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
          <div>
            <label class="block text-xs font-semibold text-stone-700">Category</label>
            <select v-model="form.CategoryID" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option v-for="c in admin.categories" :key="c.CategoryID" :value="c.CategoryID">
                {{ c.CategoryName }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Current Branch</label>
            <select v-model="form.CurrentLocationID" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option v-for="l in admin.locations" :key="l.LocationID" :value="l.LocationID">
                {{ l.BranchName }} ({{ l.City }})
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">Daily Rate ($ / day)</label>
            <input v-model.number="form.DailyRate" type="number" step="0.01" min="0" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Security Deposit ($)</label>
            <input v-model.number="form.DepositAmount" type="number" step="0.01" min="0" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">Make</label>
            <input v-model="form.Make" required placeholder="Toyota" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Model</label>
            <input v-model="form.Model" required placeholder="Camry" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">License Plate</label>
            <input v-model="form.LicensePlate" required placeholder="2AB-4589" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">VIN (max 17 chars)</label>
            <input v-model="form.VIN" required maxlength="17" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">Year (1990+)</label>
            <input v-model.number="form.ManufactureYear" type="number" min="1990" max="2035" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Current Mileage (km)</label>
            <input v-model.number="form.CurrentMileage" type="number" min="0" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">Fuel Type</label>
            <select v-model="form.FuelType" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Petrol">Petrol</option>
              <option value="Hybrid">Hybrid</option>
              <option value="Diesel">Diesel</option>
              <option value="Electric">Electric</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Transmission</label>
            <select v-model="form.Transmission" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Automatic">Automatic</option>
              <option value="Manual">Manual</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">Status</label>
            <select v-model="form.Status" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Available">Available</option>
              <option value="Rented">Rented</option>
              <option value="Maintenance">Maintenance</option>
              <option value="Retired">Retired</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Condition</label>
            <select v-model="form.Condition" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Excellent">Excellent</option>
              <option value="Good">Good</option>
              <option value="Fair">Fair</option>
              <option value="Bad">Bad</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-stone-700">Description</label>
          <textarea v-model="form.Description" rows="2" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
      </form>

      <template #footer>
        <button type="button" @click="modalOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">
          Cancel
        </button>
        <button
          type="submit"
          form="vehicle-form"
          :disabled="saving"
          class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] disabled:opacity-60"
        >
          {{ saving ? 'Saving...' : editingId ? 'Save Changes' : 'Create Vehicle' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>
