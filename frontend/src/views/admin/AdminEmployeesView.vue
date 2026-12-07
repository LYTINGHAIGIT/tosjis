<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Plus, Pencil, Trash2, KeyRound, Eye, EyeOff, Copy, Check, X } from 'lucide-vue-next'
import { useAdminStore } from '@/stores/admin'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'
import { localDateString } from '@/utils/date'

const admin = useAdminStore()
const auth = useAuthStore()
const toast = useToastStore()

const modalOpen = ref(false)
const saving = ref(false)
const editingId = ref(null)
const hasExistingLogin = ref(false)
const showPassword = ref(false)
const issuedCredentials = ref(null)
const copied = ref(false)

const form = reactive({
  LocationID: '',
  FirstName: '',
  LastName: '',
  Email: '',
  Role: 'Rental Agent',
  HireDate: localDateString(0),
  AccountRole: 'none',
  Password: '',
})

function generatePassword() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'
  let token = 'TosJis#'
  for (let i = 0; i < 6; i++) {
    token += chars.charAt(Math.floor(Math.random() * chars.length))
  }
  form.Password = token
  showPassword.value = true
}

function openCreate() {
  editingId.value = null
  hasExistingLogin.value = false
  showPassword.value = true
  Object.assign(form, {
    LocationID: admin.locations[0]?.LocationID || '',
    FirstName: '',
    LastName: '',
    Email: '',
    Role: 'Rental Agent',
    HireDate: localDateString(0),
    AccountRole: 'staff',
    Password: '',
  })
  generatePassword()
  modalOpen.value = true
}

function openEdit(e) {
  editingId.value = e.EmployeeID
  hasExistingLogin.value = Boolean(e.user)
  showPassword.value = false
  Object.assign(form, {
    LocationID: e.LocationID,
    FirstName: e.FirstName,
    LastName: e.LastName,
    Email: e.Email,
    Role: e.Role,
    HireDate: e.HireDate,
    AccountRole: e.user?.role || 'none',
    Password: '',
  })
  modalOpen.value = true
}

async function copyCredentials() {
  if (!issuedCredentials.value) return
  const text = `TosJis Console Login\nName: ${issuedCredentials.value.name}\nEmail: ${issuedCredentials.value.email}\nRole: ${issuedCredentials.value.role}\nTemporary Password: ${issuedCredentials.value.password}`
  try {
    await navigator.clipboard.writeText(text)
    copied.value = true
    toast.show('Login credentials copied to clipboard.')
    setTimeout(() => {
      copied.value = false
    }, 2200)
  } catch {
    toast.show('Copy manually from the banner above.', 'info')
  }
}

async function handleSave() {
  saving.value = true
  try {
    const payload = {
      LocationID: Number(form.LocationID),
      FirstName: form.FirstName,
      LastName: form.LastName,
      Email: form.Email,
      Role: form.Role,
      HireDate: form.HireDate,
      AccountRole: form.AccountRole,
    }

    if (form.AccountRole !== 'none' && form.Password.trim()) {
      payload.Password = form.Password.trim()
    }

    if (editingId.value) {
      await admin.updateEmployee(editingId.value, payload)
      toast.show('Staff profile updated.')
    } else {
      await admin.createEmployee(payload)
      toast.show('Staff member added.')
    }

    if (payload.Password) {
      copied.value = false
      issuedCredentials.value = {
        name: `${form.FirstName} ${form.LastName}`,
        email: form.Email,
        role: form.AccountRole.toUpperCase(),
        password: payload.Password,
      }
    }

    modalOpen.value = false
  } catch (err) {
    toast.error(err, 'Could not save employee.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(e) {
  if (!window.confirm(`Delete employee ${e.FirstName} ${e.LastName}?`)) return
  try {
    await admin.deleteEmployee(e.EmployeeID)
    toast.show('Employee removed.', 'info')
  } catch (err) {
    toast.error(err, 'Cannot delete employee.')
  }
}

onMounted(async () => {
  await Promise.all([admin.fetchEmployees(), admin.fetchLocations()])
})
</script>

<template>
  <div class="space-y-5">
    <!-- Temporary Credentials Banner -->
    <div
      v-if="issuedCredentials"
      class="flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 sm:flex-row sm:items-center sm:justify-between"
    >
      <div class="space-y-1 text-xs text-emerald-950">
        <p class="font-semibold">
          Login ready for {{ issuedCredentials.name }}
          <span class="ml-1 rounded bg-emerald-200/70 px-1.5 py-0.5 font-mono text-[10px]">{{ issuedCredentials.role }}</span>
        </p>
        <p class="font-mono text-[11px] text-emerald-900">
          Email: <span class="font-semibold">{{ issuedCredentials.email }}</span>
          <span class="mx-2 text-emerald-400">|</span>
          Password: <span class="font-semibold">{{ issuedCredentials.password }}</span>
        </p>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button
          type="button"
          @click="copyCredentials"
          class="inline-flex items-center gap-1.5 rounded-md bg-emerald-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-900 transition"
        >
          <Check v-if="copied" class="h-3.5 w-3.5" />
          <Copy v-else class="h-3.5 w-3.5" />
          {{ copied ? 'Copied' : 'Copy Login' }}
        </button>
        <button
          type="button"
          @click="issuedCredentials = null"
          class="rounded-md p-1.5 text-emerald-700 hover:bg-emerald-100"
          aria-label="Dismiss credentials banner"
        >
          <X class="h-4 w-4" />
        </button>
      </div>
    </div>

    <div class="flex justify-end">
      <button
        v-if="auth.isAdmin"
        type="button"
        @click="openCreate"
        class="inline-flex items-center gap-1.5 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
      >
        <Plus class="h-4 w-4" />
        Add Staff Member
      </button>
      <span v-else class="font-mono text-xs text-stone-500">Read-only (Admin required to edit)</span>
    </div>

    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
          <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-5 py-3">ID</th>
              <th class="px-5 py-3">Name</th>
              <th class="px-5 py-3">Email</th>
              <th class="px-5 py-3">Title</th>
              <th class="px-5 py-3">Login Access</th>
              <th class="px-5 py-3">Assigned Branch</th>
              <th class="px-5 py-3">Hire Date</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200 bg-white">
            <tr v-for="e in admin.employees" :key="e.EmployeeID" class="hover:bg-stone-50/70">
              <td class="px-5 py-3.5 font-mono text-xs text-stone-500">#{{ e.EmployeeID }}</td>
              <td class="px-5 py-3.5 font-semibold text-stone-950">{{ e.FirstName }} {{ e.LastName }}</td>
              <td class="px-5 py-3.5 text-xs text-stone-700">{{ e.Email }}</td>
              <td class="px-5 py-3.5">
                <span class="rounded bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-800">{{ e.Role }}</span>
              </td>
              <td class="px-5 py-3.5">
                <span
                  v-if="e.user?.role === 'admin'"
                  class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-amber-800"
                >
                  ADMIN
                </span>
                <span
                  v-else-if="e.user?.role === 'staff'"
                  class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-sky-800"
                >
                  STAFF
                </span>
                <span v-else class="font-mono text-[11px] text-stone-400">No login</span>
              </td>
              <td class="px-5 py-3.5 text-xs text-stone-700">{{ e.location?.BranchName }}</td>
              <td class="px-5 py-3.5 font-mono text-xs text-stone-500">{{ e.HireDate }}</td>
              <td class="px-5 py-3.5 text-right whitespace-nowrap">
                <template v-if="auth.isAdmin">
                  <button type="button" @click="openEdit(e)" class="rounded p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900">
                    <Pencil class="h-4 w-4" />
                  </button>
                  <button
                    type="button"
                    @click="handleDelete(e)"
                    :disabled="e.user?.id === auth.user?.id || e.EmployeeID === auth.user?.employee_id"
                    :title="e.user?.id === auth.user?.id || e.EmployeeID === auth.user?.employee_id ? 'Cannot delete your own signed-in account' : 'Delete staff member'"
                    class="ml-1 rounded p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-700 disabled:pointer-events-none disabled:opacity-30"
                  >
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

    <ModalDialog
      :open="modalOpen"
      :title="editingId ? 'Edit Staff Member' : 'Add Staff Member'"
      subtitle="Manage employee profile and optional Operations Console login access."
      max-width="max-w-lg"
      @close="modalOpen = false"
    >
      <form id="employee-form" @submit.prevent="handleSave" class="space-y-4">
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
          <div>
            <label class="block text-xs font-semibold text-stone-700">First Name</label>
            <input v-model="form.FirstName" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Last Name</label>
            <input v-model="form.LastName" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
          </div>
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-stone-700">Work Email</label>
            <input v-model="form.Email" type="email" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Assigned Branch</label>
            <select v-model="form.LocationID" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option v-for="l in admin.locations" :key="l.LocationID" :value="l.LocationID">{{ l.BranchName }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Job Role</label>
            <input v-model="form.Role" required placeholder="Rental Agent" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Hire Date</label>
            <input v-model="form.HireDate" type="date" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs" />
          </div>
        </div>

        <!-- Console Login Account Section -->
        <div class="rounded-lg border border-stone-200 bg-stone-50 p-4 space-y-3">
          <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-stone-800">
            <KeyRound class="h-3.5 w-3.5 text-[#C2511A]" />
            Console Login Access
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">Access Role</label>
            <select
              v-model="form.AccountRole"
              class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm"
            >
              <option value="none">No login (Directory record only)</option>
              <option value="staff">Staff (Fleet, Rentals &amp; Customers)</option>
              <option value="admin">Admin (Full System Access)</option>
            </select>
          </div>

          <div v-if="form.AccountRole !== 'none'">
            <div class="flex items-center justify-between">
              <label class="block text-xs font-semibold text-stone-700">
                {{ hasExistingLogin ? 'Reset Password (leave blank to keep current)' : 'Temporary Password (min 6 chars)' }}
              </label>
              <button
                type="button"
                @click="generatePassword"
                class="text-[11px] font-semibold text-[#C2511A] hover:underline"
              >
                Generate
              </button>
            </div>
            <div class="relative mt-1">
              <input
                v-model="form.Password"
                :type="showPassword ? 'text' : 'password'"
                :required="!hasExistingLogin"
                minlength="6"
                placeholder="Enter or generate password..."
                class="w-full rounded-md border border-stone-300 bg-white py-2 pl-3 pr-9 font-mono text-sm"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
              >
                <EyeOff v-if="showPassword" class="h-4 w-4" />
                <Eye v-else class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>
      </form>
      <template #footer>
        <button type="button" @click="modalOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="employee-form" :disabled="saving" class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] disabled:opacity-60">
          {{ saving ? 'Saving...' : 'Save Staff' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>
