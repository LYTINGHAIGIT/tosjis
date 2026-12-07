export function localDateString(offsetDays = 0) {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  const year = d.getFullYear()
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export function parseServerDateTime(raw) {
  if (!raw) return null
  const str = String(raw).trim().replace(' ', 'T')
  const normalized = /(?:Z|[+-]\d{2}:\d{2})$/i.test(str) ? str : `${str}+07:00`
  const dt = new Date(normalized)
  return Number.isNaN(dt.getTime()) ? null : dt
}
