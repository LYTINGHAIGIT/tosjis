<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { Plus, KeyRound, CornerDownLeft, Trash2, Upload, UserX, Eye, ExternalLink, Search, Copy, Check, Printer, UserPlus } from 'lucide-vue-next'
import { useAdminStore } from '@/stores/admin'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'
import RentalInvoiceModal from '@/components/RentalInvoiceModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { localDateString } from '@/utils/date'
import { compressImageFile } from '@/utils/image'
import { formatRentalRef } from '@/utils/rental'

const admin = useAdminStore()
const auth = useAuthStore()
const toast = useToastStore()

const activeTab = ref('')
const searchQuery = ref('')
const copiedId = ref(null)
const saving = ref(false)
const compressing = ref(false)
const createOpen = ref(false)
const checkoutOpen = ref(false)
const returnOpen = ref(false)
const evidenceOpen = ref(false)
const invoiceOpen = ref(false)
const activeRental = ref(null)
const invoiceRental = ref(null)

const customerMode = ref('existing')
const customerSearch = ref('')
const savingInlineCustomer = ref(false)
const printAfterSave = ref(true)

const today = localDateString(0)
const threeDays = localDateString(3)
const maxCustomerDob = (() => {
  const d = new Date()
  d.setFullYear(d.getFullYear() - 18)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
})()
const minCustomerLicenseExpiry = localDateString(1)

const newCustomerForm = reactive({
  FirstName: '',
  LastName: '',
  Phone: '',
  Email: '',
  DateOfBirth: '',
  DriverLicenseNumber: '',
  LicenseExpiryDate: '',
  Address: '',
  City: 'Phnom Penh',
  Country: 'Cambodia',
})

const createForm = reactive({
  CustomerID: '',
  VehicleID: '',
  PickupLocationID: '',
  DropoffLocationID: '',
  PickupEmployeeID: '',
  PickupDate: today,
  ExpectedReturnDate: threeDays,
  RentalStatus: 'Active',
  StartMileage: 0,
  FuelLevelOut: 'Full',
  IdDocumentType: 'National ID',
  CollectDepositNow: true,
  DepositAmount: 0,
  CollectRentalFeeNow: true,
  RentalFeeAmount: 0,
  PaymentMethod: 'Cash',
})

const createEvidenceFiles = reactive({
  mileage_image: null,
  fuel_image: null,
  id_image: null,
})

const createEvidencePreviews = reactive({
  mileage_image: '',
  fuel_image: '',
  id_image: '',
})

const createCarImages = ref([])

const selectedCreateVehicle = computed(() =>
  admin.vehicles.find((v) => v.VehicleID === Number(createForm.VehicleID)) || null
)

const createDays = computed(() => {
  if (!createForm.PickupDate || !createForm.ExpectedReturnDate) return 1
  const diff = Math.round((new Date(createForm.ExpectedReturnDate) - new Date(createForm.PickupDate)) / (1000 * 60 * 60 * 24))
  return Math.max(1, diff)
})

const createEstimatedTotal = computed(() => {
  const rate = Number(selectedCreateVehicle.value?.DailyRate || 0)
  return (createDays.value * rate).toFixed(2)
})

watch(
  () => createForm.VehicleID,
  (vehicleId) => {
    const car = admin.vehicles.find((v) => v.VehicleID === Number(vehicleId))
    if (car) {
      createForm.PickupLocationID = car.CurrentLocationID
      createForm.DropoffLocationID = car.CurrentLocationID
      createForm.StartMileage = Number(car.CurrentMileage || 0)
      createForm.DepositAmount = Number(car.DepositAmount || 0)
      createForm.RentalFeeAmount = Number(createEstimatedTotal.value || 0)
    }
  }
)

watch(
  () => createEstimatedTotal.value,
  (total) => {
    createForm.RentalFeeAmount = Number(total || 0)
  }
)

function addDaysIso(baseIso, days) {
  const [y, m, d] = String(baseIso || today).split('-').map(Number)
  const dt = new Date(Date.UTC(y, m - 1, d + days))
  return dt.toISOString().slice(0, 10)
}

const minCreateReturnDate = computed(() => addDaysIso(createForm.PickupDate || today, 1))

watch(
  () => createForm.PickupDate,
  (newPickup) => {
    if (newPickup) {
      const nextMin = addDaysIso(newPickup, 1)
      if (createForm.ExpectedReturnDate < nextMin) {
        createForm.ExpectedReturnDate = nextMin
      }
    }
  }
)

watch(
  () => createForm.PickupLocationID,
  (locId) => {
    createForm.DropoffLocationID = locId
  }
)

const checkoutForm = reactive({
  PickupEmployeeID: '',
  StartMileage: 0,
  FuelLevelOut: 'Full',
  IdDocumentType: 'National ID',
  CollectDepositNow: true,
  DepositAmount: 0,
  CollectRentalFeeNow: false,
  RentalFeeAmount: 0,
  PaymentMethod: 'Cash',
})

const evidenceFiles = reactive({
  mileage_image: null,
  fuel_image: null,
  id_image: null,
})

const evidencePreviews = reactive({
  mileage_image: '',
  fuel_image: '',
  id_image: '',
})

const carImages = ref([])

const returnForm = reactive({
  ReturnEmployeeID: '',
  ActualReturnDate: today,
  EndMileage: 0,
  FuelLevelIn: 'Full',
  Condition: 'Good',
  TotalAmount: 0,
  FinalPaymentAmount: '',
  RefundAmount: '',
  ExtraFeeAmount: '',
  ExtraFeeType: 'DamageFee',
  PaymentMethod: 'Cash',
})

const tabs = [
  { label: 'All', value: '' },
  { label: 'Reserved', value: 'Reserved' },
  { label: 'Active', value: 'Active' },
  { label: 'Completed', value: 'Completed' },
  { label: 'Cancelled', value: 'Cancelled' },
  { label: 'NoShow', value: 'NoShow' },
]

const filteredRentals = computed(() => {
  let list = admin.rentals
  if (activeTab.value) {
    list = list.filter((r) => r.RentalStatus === activeTab.value)
  }
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return list
  return list.filter((r) => {
    const hay = [
      formatRentalRef(r),
      `#${r.RentalID}`,
      r.customer?.FirstName,
      r.customer?.LastName,
      r.customer?.Phone,
      r.customer?.Email,
      r.vehicle?.Make,
      r.vehicle?.Model,
      r.vehicle?.LicensePlate,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()
    return hay.includes(q)
  })
})

async function copyRef(rental) {
  const refCode = formatRentalRef(rental)
  try {
    await navigator.clipboard?.writeText(refCode)
    copiedId.value = rental.RentalID
    setTimeout(() => {
      if (copiedId.value === rental.RentalID) copiedId.value = null
    }, 1800)
  } catch {
    toast.show(`Rental number: ${refCode}`, 'info')
  }
}

function paidSum(rental) {
  return (rental.payments || []).reduce((acc, p) => {
    return p.TransactionType === 'Refund' ? acc - Number(p.Amount) : acc + Number(p.Amount)
  }, 0)
}

function paymentBreakdown(rental) {
  let rentalFeePaid = 0
  let deposits = 0
  let refunds = 0
  ;(rental?.payments || []).forEach((p) => {
    const amt = Number(p.Amount || 0)
    if (p.TransactionType === 'RentalFee') rentalFeePaid += amt
    else if (p.TransactionType === 'Deposit') deposits += amt
    else if (p.TransactionType === 'Refund') refunds += amt
  })
  return {
    rentalFeePaid,
    depositHeld: Math.max(0, deposits - refunds),
  }
}

function getCarImages(rental) {
  if (Array.isArray(rental?.CheckoutCarImages) && rental.CheckoutCarImages.length) {
    return rental.CheckoutCarImages
  }
  return rental?.CheckoutCarImage ? [rental.CheckoutCarImage] : []
}

function hasEvidence(rental) {
  return Boolean(
    getCarImages(rental).length > 0 ||
    rental.CheckoutMileageImage ||
    rental.CheckoutFuelImage ||
    rental.CheckoutIdImage
  )
}

async function appendCarImages(targetRef, event) {
  const input = event.target
  const files = Array.from(input.files || [])
  input.value = ''
  if (!files.length) return
  const remaining = Math.max(0, 8 - targetRef.value.length)
  if (files.length > remaining) {
    toast.show('Maximum 8 exterior photos allowed per check-out.', 'info')
  }
  const selected = files.slice(0, remaining)
  compressing.value = true
  try {
    for (const file of selected) {
      const compressed = await compressImageFile(file, {
        maxDimension: 1400,
        maxBytes: 550 * 1024,
      })
      targetRef.value.push({
        file: compressed,
        url: URL.createObjectURL(compressed),
      })
    }
  } finally {
    compressing.value = false
  }
}

function removeCarImageFrom(targetRef, index) {
  const item = targetRef.value[index]
  if (item?.url) URL.revokeObjectURL(item.url)
  targetRef.value.splice(index, 1)
}

async function setEvidenceFile(filesObj, previewsObj, key, event) {
  const input = event.target
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  compressing.value = true
  try {
    const compressed = await compressImageFile(file, {
      maxDimension: 1400,
      maxBytes: 600 * 1024,
    })
    if (previewsObj[key]) URL.revokeObjectURL(previewsObj[key])
    filesObj[key] = compressed
    previewsObj[key] = URL.createObjectURL(compressed)
  } finally {
    compressing.value = false
  }
}

function resetEvidenceState(carListRef, filesObj, previewsObj) {
  carListRef.value.forEach((item) => item.url && URL.revokeObjectURL(item.url))
  carListRef.value = []
  Object.keys(filesObj).forEach((k) => {
    filesObj[k] = null
  })
  Object.keys(previewsObj).forEach((k) => {
    if (previewsObj[k]) URL.revokeObjectURL(previewsObj[k])
    previewsObj[k] = ''
  })
}

const filteredWalkInCustomers = computed(() => {
  const q = customerSearch.value.trim().toLowerCase()
  if (!q) return admin.customers
  return admin.customers.filter((c) =>
    `${c.FirstName} ${c.LastName} ${c.Phone} ${c.DriverLicenseNumber} ${c.Email || ''}`
      .toLowerCase()
      .includes(q)
  )
})

const selectedWalkInCustomer = computed(
  () => admin.customers.find((c) => Number(c.CustomerID) === Number(createForm.CustomerID)) || null
)

const canCreateRental = computed(
  () => admin.vehicles.length > 0 && (customerMode.value === 'new' || Boolean(createForm.CustomerID))
)

function resetNewCustomerForm() {
  Object.assign(newCustomerForm, {
    FirstName: '',
    LastName: '',
    Phone: '',
    Email: '',
    DateOfBirth: '',
    DriverLicenseNumber: '',
    LicenseExpiryDate: '',
    Address: '',
    City: 'Phnom Penh',
    Country: 'Cambodia',
  })
}

function startNewCustomerFromSearch() {
  resetNewCustomerForm()
  const q = customerSearch.value.trim()
  if (q) {
    if (/^[+\d\s()-]+$/.test(q)) {
      newCustomerForm.Phone = q
    } else {
      newCustomerForm.FirstName = q
    }
  }
  customerMode.value = 'new'
}

async function saveInlineCustomer() {
  if (
    !newCustomerForm.FirstName.trim() ||
    !newCustomerForm.LastName.trim() ||
    !newCustomerForm.Phone.trim() ||
    !newCustomerForm.DateOfBirth ||
    !newCustomerForm.DriverLicenseNumber.trim() ||
    !newCustomerForm.LicenseExpiryDate
  ) {
    toast.show('Please fill in Name, Phone, Date of Birth (18+), Driver License, and Expiry Date.', 'error')
    return null
  }
  savingInlineCustomer.value = true
  try {
    const createdCust = await admin.createCustomer({ ...newCustomerForm })
    createForm.CustomerID = createdCust.CustomerID
    customerMode.value = 'existing'
    customerSearch.value = ''
    resetNewCustomerForm()
    toast.show(`Customer ${createdCust.FirstName} ${createdCust.LastName} added & selected.`)
    return createdCust
  } catch (err) {
    toast.error(err, 'Could not add walk-in customer.')
    return null
  } finally {
    savingInlineCustomer.value = false
  }
}

function openInvoice(rental) {
  invoiceRental.value = rental
  invoiceOpen.value = true
}

function openCreateModal() {
  const firstCar = admin.vehicles.find((v) => v.Status === 'Available') || admin.vehicles[0]
  const branchId = firstCar?.CurrentLocationID || admin.locations[0]?.LocationID || ''
  customerSearch.value = ''
  resetNewCustomerForm()
  customerMode.value = admin.customers.length > 0 ? 'existing' : 'new'
  Object.assign(createForm, {
    CustomerID: admin.customers[0]?.CustomerID || '',
    VehicleID: firstCar?.VehicleID || '',
    PickupLocationID: branchId,
    DropoffLocationID: branchId,
    PickupEmployeeID: auth.user?.employee_id || admin.employees[0]?.EmployeeID || '',
    PickupDate: today,
    ExpectedReturnDate: threeDays,
    RentalStatus: 'Active',
    StartMileage: Number(firstCar?.CurrentMileage || 0),
    FuelLevelOut: 'Full',
    IdDocumentType: 'National ID',
    CollectDepositNow: true,
    DepositAmount: Number(firstCar?.DepositAmount || 0),
    CollectRentalFeeNow: true,
    PaymentMethod: 'Cash',
  })
  createForm.RentalFeeAmount = Number(createEstimatedTotal.value || 0)
  resetEvidenceState(createCarImages, createEvidenceFiles, createEvidencePreviews)
  createOpen.value = true
}

async function handleCreate() {
  if (admin.vehicles.length === 0 || !createForm.VehicleID) {
    toast.show('Please add and select a vehicle first.', 'error')
    return
  }

  saving.value = true
  try {
    if (customerMode.value === 'new') {
      const createdCust = await saveInlineCustomer()
      if (!createdCust) {
        return
      }
    }

    if (!createForm.CustomerID) {
      toast.show('Please select or add a customer first.', 'error')
      return
    }

    const fd = new FormData()
    fd.append('CustomerID', String(Number(createForm.CustomerID)))
    fd.append('VehicleID', String(Number(createForm.VehicleID)))
    fd.append('PickupLocationID', String(Number(createForm.PickupLocationID)))
    fd.append('DropoffLocationID', String(Number(createForm.PickupLocationID)))
    if (createForm.PickupEmployeeID) {
      fd.append('PickupEmployeeID', String(Number(createForm.PickupEmployeeID)))
    }
    fd.append('PickupDate', createForm.PickupDate)
    fd.append('ExpectedReturnDate', createForm.ExpectedReturnDate)
    fd.append('RentalStatus', createForm.RentalStatus)

    fd.append('CollectRentalFeeNow', createForm.CollectRentalFeeNow ? '1' : '0')
    if (createForm.CollectRentalFeeNow) {
      fd.append('RentalFeeAmount', String(Number(createForm.RentalFeeAmount || 0)))
    }

    if (createForm.RentalStatus === 'Active') {
      fd.append('StartMileage', String(createForm.StartMileage))
      fd.append('FuelLevelOut', createForm.FuelLevelOut)
      fd.append('IdDocumentType', createForm.IdDocumentType)
      fd.append('CollectDepositNow', createForm.CollectDepositNow ? '1' : '0')
      if (createForm.CollectDepositNow) {
        fd.append('DepositAmount', String(Number(createForm.DepositAmount || 0)))
      }
      if (createForm.CollectRentalFeeNow || createForm.CollectDepositNow) {
        fd.append('PaymentMethod', createForm.PaymentMethod)
      }
      createCarImages.value.forEach((item) => {
        if (item.file) fd.append('car_images[]', item.file)
      })
      Object.entries(createEvidenceFiles).forEach(([key, file]) => {
        if (file) fd.append(key, file)
      })
    } else if (createForm.RentalStatus === 'Reserved' && createForm.CollectRentalFeeNow) {
      fd.append('PaymentMethod', createForm.PaymentMethod)
    }

    const created = await admin.createRental(fd)
    if (createForm.RentalStatus === 'Active') {
      await admin.fetchVehicles()
    }
    const refCode = formatRentalRef(created)
    toast.show(
      createForm.RentalStatus === 'Active'
        ? `Walk-in rental ${refCode} created & vehicle checked out.`
        : `Walk-in reservation ${refCode} created.`
    )
    createOpen.value = false
    if (printAfterSave.value && created) {
      openInvoice(created)
    }
  } catch (err) {
    toast.error(err, 'Could not create rental.')
  } finally {
    saving.value = false
  }
}

function onEvidenceFileChange(key, event) {
  setEvidenceFile(evidenceFiles, evidencePreviews, key, event)
}

function onCarImagesChange(event) {
  appendCarImages(carImages, event)
}

function removeCarImage(index) {
  removeCarImageFrom(carImages, index)
}

function openCheckout(rental) {
  activeRental.value = rental
  const { rentalFeePaid } = paymentBreakdown(rental)
  const unpaidRental = Math.max(0, Number(rental.TotalAmount || 0) - rentalFeePaid)
  Object.assign(checkoutForm, {
    PickupEmployeeID: auth.user?.employee_id || admin.employees[0]?.EmployeeID || '',
    StartMileage: rental.StartMileage ?? rental.vehicle?.CurrentMileage ?? 0,
    FuelLevelOut: rental.FuelLevelOut || 'Full',
    IdDocumentType: 'National ID',
    CollectDepositNow: true,
    DepositAmount: Number(rental.vehicle?.DepositAmount || 0),
    CollectRentalFeeNow: unpaidRental > 0,
    RentalFeeAmount: Number(unpaidRental.toFixed(2)),
    PaymentMethod: 'Cash',
  })
  resetEvidenceState(carImages, evidenceFiles, evidencePreviews)
  checkoutOpen.value = true
}

async function handleCheckout() {
  saving.value = true
  try {
    const fd = new FormData()
    if (checkoutForm.PickupEmployeeID) {
      fd.append('PickupEmployeeID', String(checkoutForm.PickupEmployeeID))
    }
    fd.append('StartMileage', String(checkoutForm.StartMileage))
    fd.append('FuelLevelOut', checkoutForm.FuelLevelOut)
    fd.append('IdDocumentType', checkoutForm.IdDocumentType)
    fd.append('CollectDepositNow', checkoutForm.CollectDepositNow ? '1' : '0')
    if (checkoutForm.CollectDepositNow) {
      fd.append('DepositAmount', String(Number(checkoutForm.DepositAmount || 0)))
    }
    fd.append('CollectRentalFeeNow', checkoutForm.CollectRentalFeeNow ? '1' : '0')
    if (checkoutForm.CollectRentalFeeNow) {
      fd.append('RentalFeeAmount', String(Number(checkoutForm.RentalFeeAmount || 0)))
    }
    if (checkoutForm.CollectDepositNow || checkoutForm.CollectRentalFeeNow) {
      fd.append('PaymentMethod', checkoutForm.PaymentMethod)
    }

    carImages.value.forEach((item) => {
      if (item.file) fd.append('car_images[]', item.file)
    })

    Object.entries(evidenceFiles).forEach(([key, file]) => {
      if (file) fd.append(key, file)
    })

    const updated = await admin.checkoutRental(activeRental.value.RentalID, fd)
    await admin.fetchVehicles()
    toast.show(`Rental ${formatRentalRef(updated)} checked out with evidence.`)
    checkoutOpen.value = false
    if (printAfterSave.value && updated) {
      openInvoice(updated)
    }
  } catch (err) {
    toast.error(err, 'Checkout failed.')
  } finally {
    saving.value = false
  }
}

function openEvidence(rental) {
  activeRental.value = rental
  evidenceOpen.value = true
}

async function handleNoShow(rental) {
  const refCode = formatRentalRef(rental)
  if (!window.confirm(`Mark Rental ${refCode} (${rental.customer?.FirstName} ${rental.customer?.LastName}) as No-Show?\n\n100% of rental fee paid will NOT be refunded per policy.`)) {
    return
  }
  try {
    await admin.markNoShow(rental.RentalID)
    toast.show(`Rental ${refCode} marked as No-Show.`, 'info')
  } catch (err) {
    toast.error(err, 'Could not mark as No-Show.')
  }
}

function openReturn(rental) {
  activeRental.value = rental
  const { rentalFeePaid, depositHeld } = paymentBreakdown(rental)
  const remaining = Math.max(0, Number(rental.TotalAmount || 0) - rentalFeePaid)
  const minReturnDate = rental.PickupDate && today < rental.PickupDate ? rental.PickupDate : today
  Object.assign(returnForm, {
    ReturnEmployeeID: auth.user?.employee_id || admin.employees[0]?.EmployeeID || '',
    ActualReturnDate: minReturnDate,
    EndMileage: rental.StartMileage ?? rental.vehicle?.CurrentMileage ?? 0,
    FuelLevelIn: 'Full',
    Condition: rental.vehicle?.Condition || 'Good',
    TotalAmount: Number(rental.TotalAmount || 0),
    FinalPaymentAmount: remaining > 0 ? remaining.toFixed(2) : '',
    RefundAmount: depositHeld > 0 ? depositHeld.toFixed(2) : '',
    ExtraFeeAmount: '',
    ExtraFeeType: 'DamageFee',
    PaymentMethod: 'Cash',
  })
  returnOpen.value = true
}

async function handleReturn() {
  saving.value = true
  try {
    const payload = {
      ReturnEmployeeID: returnForm.ReturnEmployeeID ? Number(returnForm.ReturnEmployeeID) : null,
      ActualReturnDate: returnForm.ActualReturnDate,
      EndMileage: Number(returnForm.EndMileage),
      FuelLevelIn: returnForm.FuelLevelIn,
      Condition: returnForm.Condition,
      TotalAmount: Number(returnForm.TotalAmount),
      PaymentMethod: returnForm.PaymentMethod,
    }
    if (returnForm.FinalPaymentAmount && Number(returnForm.FinalPaymentAmount) > 0) {
      payload.FinalPaymentAmount = Number(returnForm.FinalPaymentAmount)
    }
    if (returnForm.RefundAmount && Number(returnForm.RefundAmount) > 0) {
      payload.RefundAmount = Number(returnForm.RefundAmount)
    }
    if (returnForm.ExtraFeeAmount && Number(returnForm.ExtraFeeAmount) > 0) {
      payload.ExtraFeeAmount = Number(returnForm.ExtraFeeAmount)
      payload.ExtraFeeType = returnForm.ExtraFeeType
    }
    const updated = await admin.returnRental(activeRental.value.RentalID, payload)
    await admin.fetchVehicles()
    toast.show(`Rental ${formatRentalRef(updated)} completed and vehicle returned.`)
    returnOpen.value = false
    if (printAfterSave.value && updated) {
      openInvoice(updated)
    }
  } catch (err) {
    toast.error(err, 'Return failed.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(rental) {
  const refCode = formatRentalRef(rental)
  if (!window.confirm(`Delete rental ${refCode} and its linked payment records?`)) return
  try {
    await admin.deleteRental(rental.RentalID)
    await admin.fetchVehicles()
    toast.show(`Rental ${refCode} deleted.`, 'info')
  } catch (err) {
    toast.error(err, 'Cannot delete rental.')
  }
}

onMounted(async () => {
  await Promise.all([
    admin.fetchRentals(),
    admin.fetchCustomers(),
    admin.fetchVehicles(),
    admin.fetchLocations(),
    admin.fetchEmployees(),
  ])
})
</script>

<template>
  <div class="space-y-5">
    <!-- Filter Tabs & Action -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-wrap gap-1.5 rounded-lg border border-stone-200 bg-white p-1">
        <button
          v-for="tab in tabs"
          :key="tab.value"
          type="button"
          @click="activeTab = tab.value"
          class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
          :class="
            activeTab === tab.value
              ? 'bg-[#121316] text-white'
              : 'text-stone-600 hover:bg-stone-100'
          "
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <div class="relative">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search TJ-2026-0001, customer, plate..."
            class="w-64 rounded-md border border-stone-300 bg-white py-2 pl-9 pr-3 text-sm focus:border-[#C2511A] focus:outline-none"
          />
        </div>

        <button
          type="button"
          @click="openCreateModal"
          class="inline-flex items-center gap-1.5 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
        >
          <Plus class="h-4 w-4" />
          New Walk-In Rental
        </button>
      </div>
    </div>

    <!-- Rentals Table -->
    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
          <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-4 py-3">Rental No.</th>
              <th class="px-4 py-3">Customer</th>
              <th class="px-4 py-3">Vehicle</th>
              <th class="px-4 py-3">Branch &amp; Dates</th>
              <th class="px-4 py-3">Mileage</th>
              <th class="px-4 py-3">Billed / Paid</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Dispatch Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200 bg-white">
            <tr v-for="r in filteredRentals" :key="r.RentalID" class="hover:bg-stone-50/70">
              <td class="px-4 py-3.5 whitespace-nowrap">
                <button
                  type="button"
                  @click="copyRef(r)"
                  class="inline-flex items-center gap-1.5 font-mono text-xs font-semibold text-stone-950 hover:text-[#C2511A] transition"
                  title="Copy rental number"
                >
                  <span>{{ formatRentalRef(r) }}</span>
                  <Check v-if="copiedId === r.RentalID" class="h-3 w-3 text-emerald-600" />
                  <Copy v-else class="h-3 w-3 text-stone-400" />
                </button>
                <div class="font-mono text-[10px] text-stone-400">#{{ r.RentalID }}</div>
              </td>
              <td class="px-4 py-3.5">
                <div class="font-medium text-stone-900">{{ r.customer?.FirstName }} {{ r.customer?.LastName }}</div>
                <div class="font-mono text-[11px] text-stone-400">{{ r.customer?.Phone }}</div>
              </td>
              <td class="px-4 py-3.5">
                <div class="font-medium text-stone-900">{{ r.vehicle?.Make }} {{ r.vehicle?.Model }}</div>
                <div class="font-mono text-[11px] text-stone-500">{{ r.vehicle?.LicensePlate }}</div>
              </td>
              <td class="px-4 py-3.5 text-xs text-stone-600">
                <div>{{ r.pickup_location?.BranchName }}</div>
                <div class="font-mono text-[11px] text-stone-400">{{ r.PickupDate }} to {{ r.ExpectedReturnDate }}</div>
              </td>
              <td class="px-4 py-3.5 font-mono text-xs text-stone-600">
                {{ r.StartMileage ?? '—' }} → {{ r.EndMileage ?? '—' }}
              </td>
              <td class="px-4 py-3.5 font-mono text-xs">
                <div class="font-semibold text-stone-950">${{ Number(r.TotalAmount || 0).toFixed(2) }}</div>
                <div class="text-emerald-700">Paid ${{ paidSum(r).toFixed(2) }}</div>
                <div v-if="paymentBreakdown(r).depositHeld > 0" class="text-[11px] text-amber-700">
                  Dep held ${{ paymentBreakdown(r).depositHeld.toFixed(2) }}
                </div>
              </td>
              <td class="px-4 py-3.5">
                <StatusBadge :value="r.RentalStatus" />
                <div v-if="r.IdDocumentType" class="mt-1 font-mono text-[10px] text-stone-500">
                  ID: {{ r.IdDocumentType }}
                </div>
              </td>
              <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                <button
                  type="button"
                  @click="openInvoice(r)"
                  class="inline-flex items-center gap-1 rounded border border-stone-300 bg-white px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100 transition"
                  title="Preview &amp; print rental invoice"
                >
                  <Printer class="h-3 w-3" />
                  Invoice
                </button>
                <button
                  v-if="hasEvidence(r)"
                  type="button"
                  @click="openEvidence(r)"
                  class="inline-flex items-center gap-1 rounded border border-stone-300 bg-white px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100 transition"
                  title="View handover photos"
                >
                  <Eye class="h-3 w-3" />
                  Evidence
                </button>
                <button
                  v-if="r.RentalStatus === 'Reserved'"
                  type="button"
                  @click="openCheckout(r)"
                  class="inline-flex items-center gap-1 rounded bg-[#121316] px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#C2511A] transition"
                >
                  <KeyRound class="h-3 w-3" />
                  Check Out
                </button>
                <button
                  v-if="r.RentalStatus === 'Reserved'"
                  type="button"
                  @click="handleNoShow(r)"
                  class="inline-flex items-center gap-1 rounded border border-rose-200 bg-rose-50 px-2 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                  title="Mark customer as No-Show (0% refund)"
                >
                  <UserX class="h-3 w-3" />
                  No-Show
                </button>
                <button
                  v-if="r.RentalStatus === 'Active'"
                  type="button"
                  @click="openReturn(r)"
                  class="inline-flex items-center gap-1 rounded bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-800 transition"
                >
                  <CornerDownLeft class="h-3 w-3" />
                  Return
                </button>
                <button
                  type="button"
                  @click="handleDelete(r)"
                  class="rounded p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-700 transition align-middle"
                  title="Delete rental"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- New Walk-In Rental & Check-Out Modal -->
    <ModalDialog
      :open="createOpen"
      title="Walk-In Rental &amp; Check-Out"
      subtitle="Register a walk-in booking and optionally dispatch with handover evidence in one step."
      :max-width="createForm.RentalStatus === 'Active' ? 'max-w-2xl' : 'max-w-xl'"
      @close="createOpen = false"
    >
      <form id="create-rental-form" @submit.prevent="handleCreate" class="space-y-4">
        <div
          v-if="admin.vehicles.length === 0"
          class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-900"
        >
          Add at least one vehicle in Fleet Inventory before creating a walk-in rental.
        </div>

        <!-- Customer: Search Existing OR Add New Walk-In -->
        <div class="rounded-lg border border-stone-200 bg-stone-50 p-3.5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-stone-800">Customer</span>
            <div class="inline-flex rounded-md border border-stone-300 bg-white p-0.5 text-[11px] font-semibold">
              <button
                type="button"
                @click="customerMode = 'existing'"
                class="rounded px-2.5 py-1 transition"
                :class="customerMode === 'existing' ? 'bg-[#121316] text-white' : 'text-stone-600 hover:bg-stone-100'"
              >
                Search Existing ({{ admin.customers.length }})
              </button>
              <button
                type="button"
                @click="customerMode = 'new'"
                class="inline-flex items-center gap-1 rounded px-2.5 py-1 transition"
                :class="customerMode === 'new' ? 'bg-[#C2511A] text-white' : 'text-stone-600 hover:bg-stone-100'"
              >
                <UserPlus class="h-3 w-3" />
                New Customer
              </button>
            </div>
          </div>

          <!-- Search Existing Customer -->
          <div v-if="customerMode === 'existing'" class="space-y-2">
            <div class="relative">
              <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-stone-400" />
              <input
                v-model="customerSearch"
                type="text"
                placeholder="Search customer by name, phone, license, or email..."
                class="w-full rounded-md border border-stone-300 bg-white py-2 pl-8 pr-3 text-xs focus:border-[#C2511A] focus:outline-none"
              />
            </div>

            <div class="max-h-36 overflow-y-auto divide-y divide-stone-100 rounded-md border border-stone-200 bg-white">
              <button
                v-for="c in filteredWalkInCustomers"
                :key="c.CustomerID"
                type="button"
                @click="createForm.CustomerID = c.CustomerID"
                class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-xs transition"
                :class="Number(createForm.CustomerID) === Number(c.CustomerID) ? 'bg-[#C2511A]/10 text-stone-950' : 'hover:bg-stone-50 text-stone-800'"
              >
                <div class="min-w-0">
                  <p class="font-semibold truncate">{{ c.FirstName }} {{ c.LastName }}</p>
                  <p class="font-mono text-[11px] text-stone-500 truncate">{{ c.Phone }} · {{ c.DriverLicenseNumber }}</p>
                </div>
                <div class="shrink-0 text-right">
                  <span
                    v-if="c.LicenseExpiryDate && createForm.ExpectedReturnDate && c.LicenseExpiryDate < createForm.ExpectedReturnDate"
                    class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-rose-700"
                  >
                    Lic exp {{ c.LicenseExpiryDate }}
                  </span>
                  <span
                    v-else-if="Number(createForm.CustomerID) === Number(c.CustomerID)"
                    class="inline-flex items-center gap-1 rounded bg-[#C2511A] px-2 py-0.5 font-mono text-[10px] font-semibold text-white"
                  >
                    <Check class="h-3 w-3" /> Selected
                  </span>
                </div>
              </button>

              <div v-if="filteredWalkInCustomers.length === 0" class="px-3 py-4 text-center text-xs text-stone-500 space-y-2">
                <p>No existing customer matches "{{ customerSearch }}".</p>
                <button
                  type="button"
                  @click="startNewCustomerFromSearch"
                  class="inline-flex items-center gap-1 rounded-md bg-[#C2511A] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#A64212]"
                >
                  <UserPlus class="h-3.5 w-3.5" />
                  Add as New Walk-In Customer
                </button>
              </div>
            </div>

            <div
              v-if="selectedWalkInCustomer"
              class="flex flex-wrap items-center justify-between gap-2 rounded border border-stone-200 bg-white px-3 py-1.5 text-[11px] text-stone-700"
            >
              <span>
                Selected: <strong class="text-stone-950">{{ selectedWalkInCustomer.FirstName }} {{ selectedWalkInCustomer.LastName }}</strong>
                · <span class="font-mono">{{ selectedWalkInCustomer.Phone }}</span>
                · Lic <span class="font-mono">{{ selectedWalkInCustomer.DriverLicenseNumber }}</span>
              </span>
              <span class="font-mono text-stone-500">Exp {{ selectedWalkInCustomer.LicenseExpiryDate }}</span>
            </div>
          </div>

          <!-- Add New Walk-In Customer Inline -->
          <div v-else class="space-y-3 rounded-md border border-stone-200 bg-white p-3">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">First Name *</label>
                <input v-model="newCustomerForm.FirstName" required class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 text-xs" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">Last Name *</label>
                <input v-model="newCustomerForm.LastName" required class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 text-xs" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">Phone *</label>
                <input v-model="newCustomerForm.Phone" required placeholder="012 345 678" class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 font-mono text-xs" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">Email (optional)</label>
                <input v-model="newCustomerForm.Email" type="email" placeholder="Auto-generated if blank" class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 text-xs" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">Date of Birth * (18+)</label>
                <input v-model="newCustomerForm.DateOfBirth" type="date" :max="maxCustomerDob" required class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 font-mono text-xs" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">Driver License No. *</label>
                <input v-model="newCustomerForm.DriverLicenseNumber" required class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 font-mono text-xs" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">License Expiry *</label>
                <input v-model="newCustomerForm.LicenseExpiryDate" type="date" :min="minCustomerLicenseExpiry" required class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 font-mono text-xs" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-stone-700">City</label>
                <input v-model="newCustomerForm.City" placeholder="Phnom Penh" class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 text-xs" />
              </div>
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-semibold text-stone-700">Address (optional)</label>
                <input v-model="newCustomerForm.Address" placeholder="Walk-In Counter" class="mt-1 w-full rounded-md border border-stone-300 px-2.5 py-1.5 text-xs" />
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-stone-100">
              <span class="text-[11px] text-stone-500">Saved automatically on dispatch, or save &amp; select now:</span>
              <button
                type="button"
                @click="saveInlineCustomer"
                :disabled="savingInlineCustomer"
                class="inline-flex items-center gap-1 rounded-md border border-stone-300 bg-stone-50 px-3 py-1.5 text-[11px] font-semibold text-stone-800 hover:bg-stone-100 disabled:opacity-60"
              >
                <UserPlus class="h-3.5 w-3.5 text-[#C2511A]" />
                {{ savingInlineCustomer ? 'Saving Customer...' : 'Save & Select Customer' }}
              </button>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-stone-700">Vehicle</label>
            <select v-model="createForm.VehicleID" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option v-for="v in admin.vehicles" :key="v.VehicleID" :value="v.VehicleID">
                {{ v.Make }} {{ v.Model }} · {{ v.LicensePlate }} ({{ v.Status }})
              </option>
            </select>
          </div>
          <div class="sm:col-span-2 rounded-lg border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs">
            <div class="flex items-center justify-between">
              <span class="font-semibold text-stone-700">Pickup &amp; Return Branch (Matched to Vehicle)</span>
              <span class="font-mono text-[10px] uppercase tracking-wider text-[#C2511A]">Same-Branch Policy</span>
            </div>
            <p class="mt-0.5 font-medium text-stone-950">
              {{ selectedCreateVehicle?.current_location?.BranchName || 'Select a vehicle' }}
              <span v-if="selectedCreateVehicle?.current_location?.City" class="text-stone-500">
                ({{ selectedCreateVehicle.current_location.City }})
              </span>
            </p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Pickup Date</label>
            <input v-model="createForm.PickupDate" type="date" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Expected Return (Next Morning)</label>
            <input v-model="createForm.ExpectedReturnDate" type="date" :min="minCreateReturnDate" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Handover Mode</label>
            <select v-model="createForm.RentalStatus" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Active">Active (Check-Out Now)</option>
              <option value="Reserved">Reserved (Future Pickup)</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Assigned Staff</label>
            <select v-model="createForm.PickupEmployeeID" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option v-for="e in admin.employees" :key="e.EmployeeID" :value="e.EmployeeID">
                {{ e.FirstName }} {{ e.LastName }} ({{ e.Role }})
              </option>
            </select>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs">
          <span class="text-stone-600">
            Estimated Rental ({{ createDays }} day{{ createDays === 1 ? '' : 's' }}):
            <strong class="font-mono text-stone-950">${{ createEstimatedTotal }}</strong>
          </span>
          <span class="font-mono text-stone-500">
            Security Deposit: ${{ Number(selectedCreateVehicle?.DepositAmount || 0).toFixed(2) }}
          </span>
        </div>

        <div
          v-if="createForm.RentalStatus === 'Reserved'"
          class="rounded-lg border border-stone-200 bg-stone-50 p-3.5 space-y-3"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-800">
              <input v-model="createForm.CollectRentalFeeNow" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
              Collect Rental Fee Now
            </label>
            <span class="text-[11px] text-stone-500">Security deposit is collected later at Check-Out</span>
          </div>
          <div v-if="createForm.CollectRentalFeeNow" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label class="block text-[11px] font-semibold text-stone-700">Rental Fee ($)</label>
              <input v-model.number="createForm.RentalFeeAmount" type="number" min="0" step="0.01" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 font-mono text-sm" />
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-stone-700">Payment Method</label>
              <select v-model="createForm.PaymentMethod" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 text-sm">
                <option value="Cash">Cash</option>
                <option value="ABA KHQR">ABA KHQR</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Credit Card">Credit Card</option>
              </select>
            </div>
          </div>
        </div>

        <template v-if="createForm.RentalStatus === 'Active'">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
              <label class="block text-xs font-semibold text-stone-700">Customer ID Type Shown</label>
              <select v-model="createForm.IdDocumentType" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                <option value="National ID">National ID (Locals)</option>
                <option value="Passport">Passport (Foreigners)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Start Mileage (km)</label>
              <input v-model.number="createForm.StartMileage" type="number" min="0" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Fuel Level Out</label>
              <select v-model="createForm.FuelLevelOut" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                <option value="Full">Full</option>
                <option value="3/4">3/4</option>
                <option value="1/2">1/2</option>
                <option value="1/4">1/4</option>
                <option value="Empty">Empty</option>
              </select>
            </div>
          </div>

          <div class="rounded-lg border border-stone-200 bg-stone-50 p-3.5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="text-xs font-bold uppercase tracking-wider text-stone-800">Collect Walk-In Payment Now</span>
              <span class="font-mono text-xs font-semibold text-[#C2511A]">
                Due at counter: ${{ ((createForm.CollectRentalFeeNow ? Number(createForm.RentalFeeAmount || 0) : 0) + (createForm.CollectDepositNow ? Number(createForm.DepositAmount || 0) : 0)).toFixed(2) }}
              </span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div class="rounded-md border border-stone-200 bg-white p-2.5 space-y-2">
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-800">
                  <input v-model="createForm.CollectRentalFeeNow" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
                  Collect Rental Fee ($)
                </label>
                <input
                  v-if="createForm.CollectRentalFeeNow"
                  v-model.number="createForm.RentalFeeAmount"
                  type="number"
                  min="0"
                  step="0.01"
                  class="w-full rounded-md border border-stone-300 px-3 py-1.5 font-mono text-sm"
                />
              </div>

              <div class="rounded-md border border-stone-200 bg-white p-2.5 space-y-2">
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-800">
                  <input v-model="createForm.CollectDepositNow" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
                  Collect Security Deposit ($)
                </label>
                <input
                  v-if="createForm.CollectDepositNow"
                  v-model.number="createForm.DepositAmount"
                  type="number"
                  min="0"
                  step="0.01"
                  class="w-full rounded-md border border-stone-300 px-3 py-1.5 font-mono text-sm"
                />
                <p class="text-[10px] text-stone-500">Refunded back to customer on return</p>
              </div>
            </div>

            <div v-if="createForm.CollectRentalFeeNow || createForm.CollectDepositNow">
              <label class="block text-[11px] font-semibold text-stone-700">Payment Method</label>
              <select v-model="createForm.PaymentMethod" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 text-sm">
                <option value="Cash">Cash</option>
                <option value="ABA KHQR">ABA KHQR</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Credit Card">Credit Card</option>
              </select>
            </div>
          </div>

          <div class="rounded-lg border border-stone-200 bg-stone-50 p-3.5 space-y-3">
            <div>
              <p class="text-xs font-bold uppercase tracking-wider text-stone-800">Handover Evidence Photos</p>
              <p class="text-[11px] text-stone-500">Store photos of vehicle condition, odometer, fuel gauge, and {{ createForm.IdDocumentType }}.</p>
            </div>

            <div class="rounded-md border border-stone-200 bg-white p-3 space-y-2.5">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <span class="text-xs font-semibold text-stone-800">1. Car Exterior Photos</span>
                  <span class="ml-1.5 font-mono text-[11px] text-stone-500">({{ createCarImages.length }}/8)</span>
                </div>
                <label
                  v-if="createCarImages.length < 8"
                  class="inline-flex cursor-pointer items-center gap-1 rounded border border-stone-300 bg-stone-50 px-2.5 py-1 text-[11px] font-medium text-stone-700 hover:bg-stone-100"
                >
                  <Upload class="h-3 w-3" />
                  Add Photos
                  <input
                    type="file"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="(e) => appendCarImages(createCarImages, e)"
                  />
                </label>
              </div>
              <div v-if="createCarImages.length" class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div
                  v-for="(img, idx) in createCarImages"
                  :key="img.url"
                  class="group relative h-20 overflow-hidden rounded border border-stone-200 bg-stone-50"
                >
                  <img :src="img.url" :alt="`Car Exterior ${idx + 1}`" class="h-full w-full object-cover" />
                  <button
                    type="button"
                    title="Remove photo"
                    @click="removeCarImageFrom(createCarImages, idx)"
                    class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-stone-900/80 text-[11px] font-bold text-white hover:bg-rose-700"
                  >
                    ×
                  </button>
                </div>
              </div>
              <div v-else class="flex h-20 w-full items-center justify-center rounded border border-dashed border-stone-200 bg-stone-50">
                <span class="font-mono text-[10px] text-stone-400">Upload multiple exterior angles (front, rear, sides, scratches)</span>
              </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
              <div
                v-for="item in [
                  { key: 'mileage_image', label: '2. Start Mileage (km)' },
                  { key: 'fuel_image', label: '3. Fuel Level' },
                  { key: 'id_image', label: `4. ${createForm.IdDocumentType}` },
                ]"
                :key="item.key"
                class="rounded-md border border-stone-200 bg-white p-3 space-y-2"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-semibold text-stone-800">{{ item.label }}</span>
                  <label class="inline-flex cursor-pointer items-center gap-1 rounded border border-stone-300 bg-stone-50 px-2 py-1 text-[11px] font-medium text-stone-700 hover:bg-stone-100">
                    <Upload class="h-3 w-3" />
                    Upload
                    <input
                      type="file"
                      accept="image/jpeg,image/png,image/webp"
                      class="hidden"
                      @change="(e) => setEvidenceFile(createEvidenceFiles, createEvidencePreviews, item.key, e)"
                    />
                  </label>
                </div>
                <div class="h-24 w-full overflow-hidden rounded border border-stone-100 bg-stone-50 flex items-center justify-center">
                  <img v-if="createEvidencePreviews[item.key]" :src="createEvidencePreviews[item.key]" :alt="item.label" class="h-full w-full object-cover" />
                  <span v-else class="font-mono text-[10px] text-stone-400">No photo selected</span>
                </div>
              </div>
            </div>
          </div>
        </template>
      </form>
      <template #footer>
        <label class="mr-auto inline-flex cursor-pointer items-center gap-2 text-xs text-stone-600">
          <input v-model="printAfterSave" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
          Open invoice to print
        </label>
        <button type="button" @click="createOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="create-rental-form" :disabled="saving || compressing || !canCreateRental" class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
          {{
            compressing
              ? 'Preparing photos...'
              : createForm.RentalStatus === 'Active'
                ? (saving ? 'Dispatching...' : 'Create & Check Out')
                : (saving ? 'Saving...' : 'Create Reservation')
          }}
        </button>
      </template>
    </ModalDialog>

    <!-- Check-Out Modal with 4 Handover Evidence Uploads -->
    <ModalDialog
      :open="checkoutOpen"
      :title="`Check Out — ${formatRentalRef(activeRental)}`"
      :subtitle="`${activeRental?.vehicle?.Make} ${activeRental?.vehicle?.Model} · ${activeRental?.vehicle?.LicensePlate}`"
      max-width="max-w-2xl"
      @close="checkoutOpen = false"
    >
      <form id="checkout-form" @submit.prevent="handleCheckout" class="space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-xs font-semibold text-stone-700">Dispatching Staff</label>
            <select v-model="checkoutForm.PickupEmployeeID" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option v-for="e in admin.employees" :key="e.EmployeeID" :value="e.EmployeeID">
                {{ e.FirstName }} {{ e.LastName }} ({{ e.Role }})
              </option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Customer ID Type Shown</label>
            <select v-model="checkoutForm.IdDocumentType" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="National ID">National ID (Locals)</option>
              <option value="Passport">Passport (Foreigners)</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Start Mileage (km)</label>
            <input v-model.number="checkoutForm.StartMileage" type="number" min="0" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Fuel Level Out</label>
            <select v-model="checkoutForm.FuelLevelOut" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Full">Full</option>
              <option value="3/4">3/4</option>
              <option value="1/2">1/2</option>
              <option value="1/4">1/4</option>
            </select>
          </div>
        </div>

        <div class="rounded-lg border border-stone-200 bg-stone-50 p-3.5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span
              v-if="Math.max(0, Number(activeRental?.TotalAmount || 0) - paymentBreakdown(activeRental).rentalFeePaid) === 0"
              class="inline-flex items-center gap-1.5 rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-800"
            >
              Rental Fee Already Paid (${{ Number(activeRental?.TotalAmount || 0).toFixed(2) }})
            </span>
            <span v-else class="font-semibold text-amber-800">
              Unpaid Rental Fee: ${{ Math.max(0, Number(activeRental?.TotalAmount || 0) - paymentBreakdown(activeRental).rentalFeePaid).toFixed(2) }}
            </span>
            <span class="font-mono text-[11px] text-stone-500">
              Deposit Standard: ${{ Number(activeRental?.vehicle?.DepositAmount || 0).toFixed(2) }}
            </span>
          </div>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-md border border-stone-200 bg-white p-2.5 space-y-2">
              <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-800">
                <input v-model="checkoutForm.CollectDepositNow" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
                Collect Security Deposit at Check-Out ($)
              </label>
              <input
                v-if="checkoutForm.CollectDepositNow"
                v-model.number="checkoutForm.DepositAmount"
                type="number"
                min="0"
                step="0.01"
                class="w-full rounded-md border border-stone-300 px-3 py-1.5 font-mono text-sm"
              />
              <p class="text-[10px] text-stone-500">Refunded back to customer on undamaged return</p>
            </div>

            <div class="rounded-md border border-stone-200 bg-white p-2.5 space-y-2">
              <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-800">
                <input v-model="checkoutForm.CollectRentalFeeNow" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
                Collect Remaining Rental Fee ($)
              </label>
              <input
                v-if="checkoutForm.CollectRentalFeeNow"
                v-model.number="checkoutForm.RentalFeeAmount"
                type="number"
                min="0"
                step="0.01"
                class="w-full rounded-md border border-stone-300 px-3 py-1.5 font-mono text-sm"
              />
            </div>
          </div>

          <div v-if="checkoutForm.CollectDepositNow || checkoutForm.CollectRentalFeeNow">
            <label class="block text-[11px] font-semibold text-stone-700">Payment Method</label>
            <select v-model="checkoutForm.PaymentMethod" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 text-sm">
              <option value="Cash">Cash</option>
              <option value="ABA KHQR">ABA KHQR</option>
              <option value="Bank Transfer">Bank Transfer</option>
              <option value="Credit Card">Credit Card</option>
            </select>
          </div>
        </div>

        <!-- 4 Evidence Photo Uploads -->
        <div class="rounded-lg border border-stone-200 bg-stone-50 p-4 space-y-3">
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-stone-800">Handover Evidence Photos</p>
            <p class="text-[11px] text-stone-500">Store photos of vehicle condition, odometer, fuel gauge, and {{ checkoutForm.IdDocumentType }}.</p>
          </div>

          <div class="rounded-md border border-stone-200 bg-white p-3 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <div>
                <span class="text-xs font-semibold text-stone-800">1. Car Exterior Photos</span>
                <span class="ml-1.5 font-mono text-[11px] text-stone-500">({{ carImages.length }}/8)</span>
              </div>
              <label
                v-if="carImages.length < 8"
                class="inline-flex cursor-pointer items-center gap-1 rounded border border-stone-300 bg-stone-50 px-2.5 py-1 text-[11px] font-medium text-stone-700 hover:bg-stone-100"
              >
                <Upload class="h-3 w-3" />
                Add Photos
                <input
                  type="file"
                  multiple
                  accept="image/jpeg,image/png,image/webp"
                  class="hidden"
                  @change="onCarImagesChange"
                />
              </label>
            </div>
            <div v-if="carImages.length" class="grid grid-cols-2 gap-2 sm:grid-cols-4">
              <div
                v-for="(img, idx) in carImages"
                :key="img.url"
                class="group relative h-20 overflow-hidden rounded border border-stone-200 bg-stone-50"
              >
                <img :src="img.url" :alt="`Car Exterior ${idx + 1}`" class="h-full w-full object-cover" />
                <button
                  type="button"
                  title="Remove photo"
                  @click="removeCarImage(idx)"
                  class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-stone-900/80 text-[11px] font-bold text-white hover:bg-rose-700"
                >
                  ×
                </button>
              </div>
            </div>
            <div v-else class="flex h-20 w-full items-center justify-center rounded border border-dashed border-stone-200 bg-stone-50">
              <span class="font-mono text-[10px] text-stone-400">Upload multiple exterior angles (front, rear, sides, scratches)</span>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div
              v-for="item in [
                { key: 'mileage_image', label: '2. Start Mileage (km)' },
                { key: 'fuel_image', label: '3. Fuel Level' },
                { key: 'id_image', label: `4. ${checkoutForm.IdDocumentType}` },
              ]"
              :key="item.key"
              class="rounded-md border border-stone-200 bg-white p-3 space-y-2"
            >
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-stone-800">{{ item.label }}</span>
                <label class="inline-flex cursor-pointer items-center gap-1 rounded border border-stone-300 bg-stone-50 px-2 py-1 text-[11px] font-medium text-stone-700 hover:bg-stone-100">
                  <Upload class="h-3 w-3" />
                  Upload
                  <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="(e) => onEvidenceFileChange(item.key, e)"
                  />
                </label>
              </div>
              <div class="h-24 w-full overflow-hidden rounded border border-stone-100 bg-stone-50 flex items-center justify-center">
                <img v-if="evidencePreviews[item.key]" :src="evidencePreviews[item.key]" :alt="item.label" class="h-full w-full object-cover" />
                <span v-else class="font-mono text-[10px] text-stone-400">No photo selected</span>
              </div>
            </div>
          </div>
        </div>
      </form>
      <template #footer>
        <label class="mr-auto inline-flex cursor-pointer items-center gap-2 text-xs text-stone-600">
          <input v-model="printAfterSave" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
          Open invoice to print
        </label>
        <button type="button" @click="checkoutOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="checkout-form" :disabled="saving || compressing" class="rounded-md bg-[#121316] px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
          {{ compressing ? 'Preparing photos...' : (saving ? 'Dispatching...' : 'Confirm Check-Out') }}
        </button>
      </template>
    </ModalDialog>

    <!-- View Handover Evidence Modal -->
    <ModalDialog
      :open="evidenceOpen"
      :title="`Handover Evidence — ${formatRentalRef(activeRental)}`"
      :subtitle="`ID Verified: ${activeRental?.IdDocumentType || 'Not recorded'} · Start ${activeRental?.StartMileage ?? '—'} km · Fuel ${activeRental?.FuelLevelOut || '—'}`"
      max-width="max-w-2xl"
      @close="evidenceOpen = false"
    >
      <div class="space-y-4">
        <div class="rounded-lg border border-stone-200 bg-stone-50 p-3 space-y-2.5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-stone-800">
              Car Exterior Photos ({{ getCarImages(activeRental).length }})
            </span>
          </div>
          <div v-if="getCarImages(activeRental).length" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
            <div
              v-for="(url, idx) in getCarImages(activeRental)"
              :key="url + idx"
              class="space-y-1"
            >
              <div class="aspect-[16/10] w-full overflow-hidden rounded border border-stone-200 bg-white">
                <img :src="url" :alt="`Car Exterior ${idx + 1}`" class="h-full w-full object-cover" />
              </div>
              <a
                :href="url"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1 text-[11px] font-medium text-[#C2511A] hover:underline"
              >
                Angle {{ idx + 1 }} <ExternalLink class="h-3 w-3" />
              </a>
            </div>
          </div>
          <div v-else class="flex h-24 items-center justify-center rounded border border-stone-200 bg-white">
            <span class="font-mono text-xs text-stone-400">Not uploaded</span>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
          <div
            v-for="item in [
              { label: 'Start Mileage (km)', url: activeRental?.CheckoutMileageImage },
              { label: 'Fuel Level', url: activeRental?.CheckoutFuelImage },
              { label: activeRental?.IdDocumentType || 'ID / Passport', url: activeRental?.CheckoutIdImage },
            ]"
            :key="item.label"
            class="rounded-lg border border-stone-200 bg-stone-50 p-3 space-y-2"
          >
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-stone-800">{{ item.label }}</span>
              <a
                v-if="item.url"
                :href="item.url"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1 text-[11px] font-medium text-[#C2511A] hover:underline"
              >
                Open <ExternalLink class="h-3 w-3" />
              </a>
            </div>
            <div class="aspect-[16/10] w-full overflow-hidden rounded border border-stone-200 bg-white flex items-center justify-center">
              <img v-if="item.url" :src="item.url" :alt="item.label" class="h-full w-full object-cover" />
              <span v-else class="font-mono text-xs text-stone-400">Not uploaded</span>
            </div>
          </div>
        </div>
      </div>
    </ModalDialog>

    <!-- Return Vehicle Modal -->
    <ModalDialog
      :open="returnOpen"
      :title="`Return Vehicle — ${formatRentalRef(activeRental)}`"
      :subtitle="`${activeRental?.vehicle?.Make} ${activeRental?.vehicle?.Model} · Start ${activeRental?.StartMileage ?? 0} km`"
      max-width="max-w-lg"
      @close="returnOpen = false"
    >
      <form id="return-form" @submit.prevent="handleReturn" class="space-y-4">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-stone-700">Inspecting Staff</label>
            <select v-model="returnForm.ReturnEmployeeID" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option v-for="e in admin.employees" :key="e.EmployeeID" :value="e.EmployeeID">
                {{ e.FirstName }} {{ e.LastName }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Actual Return Date</label>
            <input v-model="returnForm.ActualReturnDate" type="date" :min="activeRental?.PickupDate" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">End Mileage (km)</label>
            <input v-model.number="returnForm.EndMileage" type="number" :min="activeRental?.StartMileage ?? 0" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Fuel Level In</label>
            <select v-model="returnForm.FuelLevelIn" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Full">Full</option>
              <option value="3/4">3/4</option>
              <option value="1/2">1/2</option>
              <option value="1/4">1/4</option>
              <option value="Empty">Empty</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Vehicle Condition</label>
            <select v-model="returnForm.Condition" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
              <option value="Excellent">Excellent</option>
              <option value="Good">Good</option>
              <option value="Fair">Fair</option>
              <option value="Bad">Bad</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-stone-700">Final Total Amount ($)</label>
            <input v-model.number="returnForm.TotalAmount" type="number" step="0.01" min="0" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
          </div>
        </div>

        <div class="rounded-lg border border-stone-200 bg-stone-50 p-3.5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-stone-600">
            <span>Rental Fee Paid: <strong class="font-mono text-stone-900">${{ paymentBreakdown(activeRental).rentalFeePaid.toFixed(2) }}</strong></span>
            <span>Security Deposit Held: <strong class="font-mono text-emerald-800">${{ paymentBreakdown(activeRental).depositHeld.toFixed(2) }}</strong></span>
          </div>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-semibold text-stone-700">Additional RentalFee ($ optional)</label>
              <input v-model="returnForm.FinalPaymentAmount" type="number" step="0.01" min="0" placeholder="0.00" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 font-mono text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Refund Security Deposit ($)</label>
              <input v-model="returnForm.RefundAmount" type="number" step="0.01" min="0" placeholder="0.00" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 font-mono text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Extra Fee ($ optional)</label>
              <input v-model="returnForm.ExtraFeeAmount" type="number" step="0.01" min="0" placeholder="0.00" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-1.5 font-mono text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Extra Fee Type &amp; Method</label>
              <div class="mt-1 grid grid-cols-2 gap-2">
                <select v-model="returnForm.ExtraFeeType" class="w-full rounded-md border border-stone-300 bg-white px-2 py-1.5 text-xs">
                  <option value="DamageFee">DamageFee</option>
                  <option value="LateFee">LateFee</option>
                </select>
                <select v-model="returnForm.PaymentMethod" class="w-full rounded-md border border-stone-300 bg-white px-2 py-1.5 text-xs">
                  <option value="Cash">Cash</option>
                  <option value="Credit Card">Card</option>
                  <option value="Bank Transfer">Bank</option>
                  <option value="ABA KHQR">KHQR</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </form>
      <template #footer>
        <label class="mr-auto inline-flex cursor-pointer items-center gap-2 text-xs text-stone-600">
          <input v-model="printAfterSave" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-[#C2511A] focus:ring-[#C2511A]" />
          Open invoice to print
        </label>
        <button type="button" @click="returnOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="return-form" :disabled="saving" class="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white">
          {{ saving ? 'Completing...' : 'Complete Return' }}
        </button>
      </template>
    </ModalDialog>

    <RentalInvoiceModal :open="invoiceOpen" :rental="invoiceRental" @close="invoiceOpen = false" />
  </div>
</template>
