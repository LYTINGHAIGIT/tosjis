export function formatRentalRef(rental, fallbackId = null) {
  if (rental?.RentalNumber) return rental.RentalNumber
  const id = rental?.RentalID ?? fallbackId
  if (!id) return '—'
  const yearSource = rental?.BookedAt || rental?.PickupDate || ''
  const match = String(yearSource).match(/^(\d{4})/)
  const year = match ? match[1] : new Date().getFullYear()
  return `TJ-${year}-${String(id).padStart(4, '0')}`
}
