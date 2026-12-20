// INC-2: visitors type prices as "120 000", "250.000", "250,000" or "99,5".
// Returns a number, null for an empty field, or NaN when the text is not a price.
export function parsePrice(text) {
  const cleaned = String(text ?? '').replace(/[\s\u00a0\u202f€]/g, '')
  if (cleaned === '') return null
  if (/^\d{1,3}([.,])\d{3}(\1\d{3})*$/.test(cleaned)) return Number(cleaned.replace(/[.,]/g, ''))
  if (/^\d+([.,]\d{1,2})?$/.test(cleaned)) return Number(cleaned.replace(',', '.'))
  return NaN
}
