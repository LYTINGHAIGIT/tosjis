<script setup>
import { reactive, ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'

const props = defineProps({
  open: { type: Boolean, required: true },
})

const emit = defineEmits(['close'])

const auth = useAuthStore()
const toast = useToastStore()

const saving = ref(false)
const form = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      form.current_password = ''
      form.password = ''
      form.password_confirmation = ''
    }
  }
)

async function handleSubmit() {
  saving.value = true
  try {
    await auth.changePassword(form)
    toast.show('Password updated.')
    emit('close')
  } catch (err) {
    toast.error(err, 'Could not update password.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <ModalDialog
    :open="open"
    title="Change Password"
    subtitle="Update the password for your signed-in account."
    max-width="max-w-md"
    @close="emit('close')"
  >
    <form id="change-password-form" @submit.prevent="handleSubmit" class="space-y-4">
      <div>
        <label class="block text-xs font-semibold text-stone-700">Current Password</label>
        <input
          v-model="form.current_password"
          type="password"
          required
          autocomplete="current-password"
          class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none"
        />
      </div>
      <div>
        <label class="block text-xs font-semibold text-stone-700">New Password (min 6 characters)</label>
        <input
          v-model="form.password"
          type="password"
          required
          minlength="6"
          autocomplete="new-password"
          class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none"
        />
      </div>
      <div>
        <label class="block text-xs font-semibold text-stone-700">Confirm New Password</label>
        <input
          v-model="form.password_confirmation"
          type="password"
          required
          minlength="6"
          autocomplete="new-password"
          class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none"
        />
      </div>
    </form>

    <template #footer>
      <button
        type="button"
        @click="emit('close')"
        class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700"
      >
        Cancel
      </button>
      <button
        type="submit"
        form="change-password-form"
        :disabled="saving"
        class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] disabled:opacity-60"
      >
        {{ saving ? 'Updating...' : 'Update Password' }}
      </button>
    </template>
  </ModalDialog>
</template>
