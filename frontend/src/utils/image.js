/**
 * Resize and compress a browser image File to JPEG so multi-photo uploads
 * stay safely within PHP's default upload_max_filesize (2M) and post_max_size (8M).
 */
export async function compressImageFile(file, options = {}) {
  const {
    maxDimension = 1600,
    maxBytes = 750 * 1024,
    initialQuality = 0.82,
  } = options

  if (!file || !file.type || !file.type.startsWith('image/')) {
    return file
  }

  let objectUrl = ''
  try {
    objectUrl = URL.createObjectURL(file)
    const img = await new Promise((resolve, reject) => {
      const el = new Image()
      el.onload = () => resolve(el)
      el.onerror = () => reject(new Error('Could not decode image'))
      el.src = objectUrl
    })

    const srcWidth = img.naturalWidth || img.width || 0
    const srcHeight = img.naturalHeight || img.height || 0
    if (!srcWidth || !srcHeight) {
      return file
    }

    const scale = Math.min(1, maxDimension / Math.max(srcWidth, srcHeight))
    const width = Math.max(1, Math.round(srcWidth * scale))
    const height = Math.max(1, Math.round(srcHeight * scale))

    const canvas = document.createElement('canvas')
    canvas.width = width
    canvas.height = height
    const ctx = canvas.getContext('2d')
    if (!ctx) {
      return file
    }

    // Fill white background so transparent PNGs convert cleanly to JPEG
    ctx.fillStyle = '#ffffff'
    ctx.fillRect(0, 0, width, height)
    ctx.drawImage(img, 0, 0, width, height)

    const qualities = [initialQuality, 0.68, 0.55].filter((q, idx, arr) => idx === 0 || q < arr[idx - 1])
    let bestBlob = null

    for (const q of qualities) {
      const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', q))
      if (!blob) continue
      bestBlob = blob
      if (blob.size <= maxBytes) break
    }

    if (!bestBlob) {
      return file
    }

    if (file.size <= maxBytes && bestBlob.size >= file.size) {
      return file
    }

    const baseName = (file.name || 'photo').replace(/\.[^.]+$/, '')
    return new File([bestBlob], `${baseName}.jpg`, {
      type: 'image/jpeg',
      lastModified: Date.now(),
    })
  } catch {
    return file
  } finally {
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl)
    }
  }
}
