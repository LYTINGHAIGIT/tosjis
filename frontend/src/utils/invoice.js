import { formatRentalRef } from './rental'

function esc(val) {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

function money(val) {
  return `$${Number(val || 0).toFixed(2)}`
}

function diffDaysIso(startIso, endIso) {
  if (!startIso || !endIso) return 1
  const [sy, sm, sd] = String(startIso).slice(0, 10).split('-').map(Number)
  const [ey, em, ed] = String(endIso).slice(0, 10).split('-').map(Number)
  if (!sy || !sm || !sd || !ey || !em || !ed) return 1
  const utcStart = Date.UTC(sy, sm - 1, sd)
  const utcEnd = Date.UTC(ey, em - 1, ed)
  return Math.max(1, Math.round((utcEnd - utcStart) / 86400000))
}

export function buildInvoiceData(rental) {
  if (!rental) return null

  const status = rental?.RentalStatus || 'Reserved'
  let documentTitle = 'Rental Booking Invoice & Receipt'
  let khmerTitle = 'វិក្កយបត្រកក់រថយន្ត'
  if (status === 'Active') {
    documentTitle = 'Rental Agreement & Check-Out Invoice'
    khmerTitle = 'វិក្កយបត្រជួល និងប្រគល់រថយន្ត'
  } else if (status === 'Completed') {
    documentTitle = 'Final Rental & Return Settlement Invoice'
    khmerTitle = 'វិក្កយបត្រទូទាត់បញ្ចប់ការជួល'
  } else if (status === 'Cancelled' || status === 'NoShow') {
    documentTitle = 'Cancelled / No-Show Rental Statement'
    khmerTitle = 'របាយការណ៍លុបចោលការជួល'
  }

  const days = diffDaysIso(rental.PickupDate, rental.ExpectedReturnDate)
  const baseAmount = Number(rental?.TotalAmount || 0)
  const dailyRate = Number(rental?.vehicle?.DailyRate || (days > 0 ? baseAmount / days : 0) || 0)

  const rawEmail = String(rental?.customer?.Email || '')
  const customerEmail = !rawEmail || rawEmail.endsWith('@tosjis.local') ? 'Walk-In (No Email)' : rawEmail

  const payments = (rental?.payments || []).map((p) => ({
    id: p.PaymentID,
    date: p.PaymentDate ? String(p.PaymentDate).slice(0, 16).replace('T', ' ') : '—',
    type: p.TransactionType || 'RentalFee',
    method: p.PaymentMethod || 'Cash',
    amount: Number(p.Amount || 0),
    isRefund: p.TransactionType === 'Refund',
  }))

  let rentalFeePaid = 0
  let extraFees = 0
  let depositCollected = 0
  let refundsIssued = 0

  payments.forEach((p) => {
    if (p.type === 'RentalFee') rentalFeePaid += p.amount
    else if (p.type === 'LateFee' || p.type === 'DamageFee') extraFees += p.amount
    else if (p.type === 'Deposit') depositCollected += p.amount
    else if (p.type === 'Refund') refundsIssued += p.amount
  })

  const isOpen = status === 'Reserved' || status === 'Active'
  const depositHeld = isOpen ? Math.max(0, depositCollected - refundsIssued) : 0
  const totalCharges = baseAmount + extraFees
  const earnedPaid = rentalFeePaid + extraFees
  const balanceDue =
    status === 'Cancelled' || status === 'NoShow' ? 0 : Math.max(0, totalCharges - earnedPaid)
  const netCollected = earnedPaid + depositCollected - refundsIssued

  return {
    rentalNumber: formatRentalRef(rental),
    rentalId: rental.RentalID,
    status,
    documentTitle,
    khmerTitle,
    issuedAt: rental?.BookedAt
      ? String(rental.BookedAt).slice(0, 16).replace('T', ' ')
      : new Date().toISOString().slice(0, 16).replace('T', ' '),
    days,
    baseAmount,
    dailyRate,
    customer: {
      fullName:
        `${rental?.customer?.FirstName || ''} ${rental?.customer?.LastName || ''}`.trim() ||
        'Walk-In Customer',
      phone: rental?.customer?.Phone || '—',
      email: customerEmail,
      licenseNumber: rental?.customer?.DriverLicenseNumber || '—',
      licenseExpiry: rental?.customer?.LicenseExpiryDate || '—',
      address:
        [rental?.customer?.Address, rental?.customer?.City, rental?.customer?.Country]
          .filter(Boolean)
          .join(', ') || '—',
      idDocumentType: rental?.IdDocumentType || 'Verify at Check-Out',
    },
    vehicle: {
      title: `${rental?.vehicle?.Make || ''} ${rental?.vehicle?.Model || ''}`.trim() || 'Vehicle',
      year: rental?.vehicle?.ManufactureYear || '',
      category: rental?.vehicle?.category?.CategoryName || 'Standard',
      plate: rental?.vehicle?.LicensePlate || '—',
      vin: rental?.vehicle?.VIN || '—',
      specs: [rental?.vehicle?.FuelType, rental?.vehicle?.Transmission].filter(Boolean).join(' · ') || '—',
      mileage: `${rental?.StartMileage ?? '—'} km → ${rental?.EndMileage != null ? `${rental.EndMileage} km` : 'Out on road'}`,
      fuel: `${rental?.FuelLevelOut || 'Full'} → ${rental?.FuelLevelIn || '—'}`,
    },
    branch: {
      name: rental?.pickup_location?.BranchName || 'Main Branch',
      address: [rental?.pickup_location?.Address, rental?.pickup_location?.City]
        .filter(Boolean)
        .join(', '),
      phone: rental?.pickup_location?.Phone || '+855 23 890 101',
      pickupDate: rental?.PickupDate || '—',
      expectedReturnDate: rental?.ExpectedReturnDate || '—',
      actualReturnDate: rental?.ActualReturnDate || null,
      pickupStaff: rental?.pickup_employee
        ? `${rental.pickup_employee.FirstName} ${rental.pickup_employee.LastName}`
        : null,
      returnStaff: rental?.return_employee
        ? `${rental.return_employee.FirstName} ${rental.return_employee.LastName}`
        : null,
    },
    payments,
    rentalFeePaid,
    extraFees,
    depositCollected,
    refundsIssued,
    standardDeposit: Number(rental?.vehicle?.DepositAmount || 0),
    isOpen,
    depositHeld,
    totalCharges,
    earnedPaid,
    balanceDue,
    netCollected,
  }
}

export function buildPrintableInvoiceHtml(rental) {
  const inv = buildInvoiceData(rental)
  if (!inv) return ''

  const origin = typeof window !== 'undefined' ? window.location.origin : ''
  const logoSrc = `${origin}/tosjis-logo.svg?v=2`

  const chargeRows = [
    `<tr>
      <td>Base Rental (${inv.days} day${inv.days === 1 ? '' : 's'} &times; ${money(inv.dailyRate)}/day)</td>
      <td class="mono">${esc(inv.branch.pickupDate)} &rarr; ${esc(inv.branch.expectedReturnDate)}</td>
      <td class="mono right">${money(inv.baseAmount)}</td>
    </tr>`,
  ]

  inv.payments
    .filter((p) => p.type === 'LateFee' || p.type === 'DamageFee')
    .forEach((p) => {
      chargeRows.push(`<tr>
        <td>${esc(p.type)}</td>
        <td class="mono">${esc(p.date)} &middot; ${esc(p.method)}</td>
        <td class="mono right">${money(p.amount)}</td>
      </tr>`)
    })

  if (inv.depositHeld > 0 || inv.depositCollected > 0 || inv.standardDeposit > 0) {
    const depAmount = inv.depositCollected > 0 ? inv.depositCollected : inv.standardDeposit
    const depNote =
      inv.depositHeld > 0
        ? 'Refundable security deposit currently held in escrow'
        : inv.refundsIssued > 0
          ? 'Refundable security deposit (settled/refunded)'
          : 'Refundable security deposit required at check-out'
    chargeRows.push(`<tr>
      <td>Security Deposit <span class="muted">(${esc(depNote)})</span></td>
      <td class="mono">${inv.depositCollected > 0 ? 'Recorded' : 'Pay at Check-Out'}</td>
      <td class="mono right">${money(depAmount)}</td>
    </tr>`)
  }

  const paymentRows = inv.payments.length
    ? inv.payments
        .map(
          (p) => `<tr>
            <td class="mono">#${esc(p.id)}</td>
            <td class="mono">${esc(p.date)}</td>
            <td>${esc(p.type)}</td>
            <td>${esc(p.method)}</td>
            <td class="mono right ${p.isRefund ? 'refund' : ''}">${p.isRefund ? '-' : ''}${money(p.amount)}</td>
          </tr>`
        )
        .join('')
    : `<tr><td colspan="5" class="empty">No payments recorded yet.</td></tr>`

  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>${esc(inv.rentalNumber)} — TosJis Invoice</title>
  <style>
    @page { size: A4; margin: 12mm; }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Khmer OS Battambang", sans-serif;
      color: #121316;
      background: #ffffff;
      font-size: 12px;
      line-height: 1.45;
    }
    .sheet { max-width: 780px; margin: 0 auto; }
    .header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 2px solid #121316;
      padding-bottom: 14px;
      margin-bottom: 16px;
    }
    .brand { display: flex; align-items: center; gap: 12px; }
    .brand img { height: 38px; width: auto; }
    .brand-meta { font-size: 11px; color: #57534e; margin-top: 4px; }
    .doc-box { text-align: right; }
    .doc-tag {
      display: inline-block;
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      padding: 3px 8px;
      border: 1px solid #c2511a;
      color: #c2511a;
      border-radius: 4px;
    }
    .ref {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 18px;
      font-weight: 700;
      margin: 6px 0 2px;
      color: #121316;
    }
    .sub { font-size: 11px; color: #57534e; }
    .grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 16px;
    }
    .panel {
      border: 1px solid #d6d3d1;
      border-radius: 6px;
      padding: 10px 12px;
      background: #fafaf9;
    }
    .panel-title {
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      color: #78716c;
      margin-bottom: 6px;
      border-bottom: 1px solid #e7e5e4;
      padding-bottom: 4px;
    }
    .row-kv { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 3px; font-size: 11.5px; }
    .row-kv .k { color: #57534e; flex-shrink: 0; }
    .row-kv .v { font-weight: 600; text-align: right; color: #121316; }
    h3 {
      font-size: 10.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.12em;
      color: #44403c;
      margin: 14px 0 6px;
    }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th, td { border: 1px solid #e7e5e4; padding: 7px 9px; font-size: 11.5px; text-align: left; }
    th {
      background: #f5f5f4;
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: #57534e;
    }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    .right { text-align: right; }
    .muted { color: #78716c; font-size: 11px; }
    .refund { color: #be123c; }
    .empty { text-align: center; color: #78716c; font-style: italic; }
    .summary-wrap { display: flex; justify-content: flex-end; margin-top: 8px; margin-bottom: 14px; }
    .summary {
      width: 320px;
      border: 1px solid #d6d3d1;
      border-radius: 6px;
      padding: 10px 12px;
      background: #fafaf9;
    }
    .sum-line { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 12px; }
    .sum-line.total {
      border-top: 1px solid #d6d3d1;
      padding-top: 6px;
      margin-top: 6px;
      font-weight: 700;
      font-size: 13px;
    }
    .sum-line.due { color: #c2511a; font-weight: 700; }
    .policy {
      border: 1px solid #e7e5e4;
      border-radius: 6px;
      padding: 9px 12px;
      font-size: 10.5px;
      color: #57534e;
      margin-bottom: 22px;
    }
    .policy ul { margin: 4px 0 0 16px; padding: 0; }
    .signatures {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 28px;
      margin-top: 26px;
    }
    .sig-box { border-top: 1px solid #78716c; padding-top: 6px; font-size: 11px; color: #44403c; }
    .sig-role { font-size: 10px; color: #78716c; margin-top: 2px; }
  </style>
</head>
<body>
  <div class="sheet">
    <div class="header">
      <div>
        <div class="brand">
          <img src="${esc(logoSrc)}" alt="TosJis — តោះជិះ" onerror="this.style.display='none'" />
          <div>
            <div style="font-size:16px;font-weight:800;letter-spacing:-0.01em;">TosJis &mdash; &#x178F;&#x17C4;&#x17C7;&#x1787;&#x17B7;&#x17C7;</div>
            <div class="brand-meta">${esc(inv.branch.name)}${inv.branch.address ? ' &middot; ' + esc(inv.branch.address) : ''}</div>
            <div class="brand-meta mono">${esc(inv.branch.phone)}</div>
          </div>
        </div>
      </div>
      <div class="doc-box">
        <span class="doc-tag">${esc(inv.status)}</span>
        <div class="ref">${esc(inv.rentalNumber)}</div>
        <div class="sub">${esc(inv.documentTitle)}</div>
        <div class="sub">${esc(inv.khmerTitle)}</div>
        <div class="sub mono">Issued: ${esc(inv.issuedAt)} &middot; #${esc(inv.rentalId)}</div>
      </div>
    </div>

    <div class="grid">
      <div class="panel">
        <div class="panel-title">Customer &amp; Driver Verification</div>
        <div class="row-kv"><span class="k">Name</span><span class="v">${esc(inv.customer.fullName)}</span></div>
        <div class="row-kv"><span class="k">Phone</span><span class="v mono">${esc(inv.customer.phone)}</span></div>
        <div class="row-kv"><span class="k">Email</span><span class="v">${esc(inv.customer.email)}</span></div>
        <div class="row-kv"><span class="k">Driver License</span><span class="v mono">${esc(inv.customer.licenseNumber)} (Exp: ${esc(inv.customer.licenseExpiry)})</span></div>
        <div class="row-kv"><span class="k">ID Verified</span><span class="v">${esc(inv.customer.idDocumentType)}</span></div>
        <div class="row-kv"><span class="k">Address</span><span class="v">${esc(inv.customer.address)}</span></div>
      </div>

      <div class="panel">
        <div class="panel-title">Vehicle &amp; Rental Schedule</div>
        <div class="row-kv"><span class="k">Vehicle</span><span class="v">${esc(inv.vehicle.title)} ${inv.vehicle.year ? '(' + esc(inv.vehicle.year) + ')' : ''}</span></div>
        <div class="row-kv"><span class="k">Plate / Category</span><span class="v mono">${esc(inv.vehicle.plate)} &middot; ${esc(inv.vehicle.category)}</span></div>
        <div class="row-kv"><span class="k">VIN</span><span class="v mono">${esc(inv.vehicle.vin)}</span></div>
        <div class="row-kv"><span class="k">Pickup &rarr; Return</span><span class="v mono">${esc(inv.branch.pickupDate)} &rarr; ${esc(inv.branch.expectedReturnDate)} (${inv.days}d)</span></div>
        ${inv.branch.actualReturnDate ? `<div class="row-kv"><span class="k">Actual Return</span><span class="v mono">${esc(inv.branch.actualReturnDate)}</span></div>` : ''}
        <div class="row-kv"><span class="k">Odometer &amp; Fuel</span><span class="v mono">${esc(inv.vehicle.mileage)} &middot; ${esc(inv.vehicle.fuel)}</span></div>
      </div>
    </div>

    <h3>Itemized Charges &amp; Deposit</h3>
    <table>
      <thead>
        <tr>
          <th>Description</th>
          <th>Period / Notes</th>
          <th class="right">Amount</th>
        </tr>
      </thead>
      <tbody>
        ${chargeRows.join('')}
      </tbody>
    </table>

    <h3>Payment Ledger Transactions</h3>
    <table>
      <thead>
        <tr>
          <th>Pay ID</th>
          <th>Date</th>
          <th>Type</th>
          <th>Method</th>
          <th class="right">Amount</th>
        </tr>
      </thead>
      <tbody>
        ${paymentRows}
      </tbody>
    </table>

    <div class="summary-wrap">
      <div class="summary">
        <div class="sum-line"><span>Rental &amp; Extra Charges</span><span class="mono">${money(inv.totalCharges)}</span></div>
        <div class="sum-line"><span>Rental &amp; Fees Paid</span><span class="mono">${money(inv.earnedPaid)}</span></div>
        <div class="sum-line"><span>Security Deposit Held</span><span class="mono">${money(inv.depositHeld)}</span></div>
        <div class="sum-line"><span>Refunds Issued</span><span class="mono refund">-${money(inv.refundsIssued)}</span></div>
        <div class="sum-line total"><span>Net Collected</span><span class="mono">${money(inv.netCollected)}</span></div>
        <div class="sum-line due"><span>Rental Balance Due</span><span class="mono">${money(inv.balanceDue)}</span></div>
      </div>
    </div>

    <div class="policy">
      <strong>Rental Policy Summary (TosJis Cambodia):</strong>
      <ul>
        <li>24-hour day cycle: vehicles are returned the next morning before the next pickup cycle to avoid late charges.</li>
        <li>Same-branch return required (${esc(inv.branch.name)}). Refunds on online cancellations apply within 15 minutes only; 0% after 15 min or No-Show.</li>
        <li>Security deposit is held solely for vehicle protection and refunded upon undamaged, on-time return.</li>
      </ul>
    </div>

    <div class="signatures">
      <div class="sig-box">
        <div>Customer Signature &mdash; ${esc(inv.customer.fullName)}</div>
        <div class="sig-role">Date / Time: __________________________</div>
      </div>
      <div class="sig-box">
        <div>Authorized Staff &mdash; ${esc(inv.branch.returnStaff || inv.branch.pickupStaff || 'TosJis Branch Counter')}</div>
        <div class="sig-role">${esc(inv.branch.name)}</div>
      </div>
    </div>
  </div>
</body>
</html>`
}

export function printRentalInvoice(rental) {
  const html = buildPrintableInvoiceHtml(rental)
  if (!html || typeof document === 'undefined') return

  const iframe = document.createElement('iframe')
  iframe.style.position = 'fixed'
  iframe.style.right = '0'
  iframe.style.bottom = '0'
  iframe.style.width = '0'
  iframe.style.height = '0'
  iframe.style.border = '0'
  iframe.setAttribute('aria-hidden', 'true')
  document.body.appendChild(iframe)

  let printed = false
  const cleanup = () => {
    setTimeout(() => {
      if (iframe.parentNode) iframe.parentNode.removeChild(iframe)
    }, 1500)
  }

  const triggerPrint = () => {
    if (printed) return
    printed = true
    try {
      const win = iframe.contentWindow
      if (!win) {
        cleanup()
        return
      }
      win.onafterprint = cleanup
      win.focus()
      win.print()
      cleanup()
    } catch {
      cleanup()
    }
  }

  iframe.onload = triggerPrint
  const doc = iframe.contentDocument || iframe.contentWindow?.document
  if (doc) {
    doc.open()
    doc.write(html)
    doc.close()
    setTimeout(triggerPrint, 250)
  } else {
    cleanup()
  }
}
