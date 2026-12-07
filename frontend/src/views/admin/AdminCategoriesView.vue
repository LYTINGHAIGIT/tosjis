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
  CategoryName: '',
})

function openCreate() {
  editingId.value = null
  Object.assign(form, { CategoryName: '' })
  modalOpen.value = true
}

function openEdit(c) {
  editingId.value = c.CategoryID
  Object.assign(form, {
    CategoryName: c.CategoryName,
  })
  modalOpen.value = true
}

async function handleSave() {
  saving.value = true
  try {
    if (editingId.value) {
      await admin.updateCategory(editingId.value, form)
      toast.show('Category updated.')
    } else {
      await admin.createCategory(form)
      toast.show('Category added.')
    }
    modalOpen.value = false
  } catch (err) {
    toast.error(err, 'Could not save category.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(c) {
  if (!window.confirm(`Delete category "${c.CategoryName}"?`)) return
  try {
    await admin.deleteCategory(c.CategoryID)
    toast.show('Category deleted.', 'info')
  } catch (err) {
    toast.error(err, 'Cannot delete category.')
  }
}

onMounted(() => admin.fetchCategories())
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
        Add Category
      </button>
      <span v-else class="font-mono text-xs text-stone-500">Read-only (Admin required to edit)</span>
    </div>

    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
      <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
        <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
          <tr>
            <th class="px-5 py-3">ID</th>
            <th class="px-5 py-3">Category Name</th>
            <th class="px-5 py-3">Vehicles</th>
            <th class="px-5 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-stone-200 bg-white">
          <tr v-for="c in admin.categories" :key="c.CategoryID" class="hover:bg-stone-50/70">
            <td class="px-5 py-3.5 font-mono text-xs text-stone-500">#{{ c.CategoryID }}</td>
            <td class="px-5 py-3.5 font-semibold text-stone-950">{{ c.CategoryName }}</td>
            <td class="px-5 py-3.5 font-mono text-xs text-stone-600">{{ c.vehicles_count ?? 0 }}</td>
            <td class="px-5 py-3.5 text-right whitespace-nowrap">
              <template v-if="auth.isAdmin">
                <button type="button" @click="openEdit(c)" class="rounded p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900">
                  <Pencil class="h-4 w-4" />
                </button>
                <button type="button" @click="handleDelete(c)" class="ml-1 rounded p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-700">
                  <Trash2 class="h-4 w-4" />
                </button>
              </template>
              <span v-else class="font-mono text-[11px] text-stone-400">—</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <ModalDialog :open="modalOpen" :title="editingId ? 'Edit Category' : 'New Vehicle Category'" max-width="max-w-md" @close="modalOpen = false">
      <form id="category-form" @submit.prevent="handleSave" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-stone-700">Category Name</label>
          <input v-model="form.CategoryName" required placeholder="e.g. SUV, Sedan, Pickup" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
        <p class="rounded-md border border-stone-200 bg-stone-50 px-3 py-2 text-xs text-stone-600">
          Categories classify vehicles in your garage. Rental daily rates and security deposits are set per vehicle in <strong>Fleet Inventory</strong>.
        </p>
      </form>
      <template #footer>
        <button type="button" @click="modalOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="category-form" :disabled="saving" class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white">
          {{ saving ? 'Saving...' : 'Save Category' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>
