export async function fetchListings(params) {
  const query = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== null && value !== undefined && value !== '') query.set(key, String(value))
  }
  const res = await fetch(`/api/listings?${query}`)
  if (!res.ok) throw new Error(`Listings request failed: ${res.status}`)
  return res.json()
}

export async function createViewingRequest(payload, headers = {}) {
  const res = await fetch('/api/viewing-requests', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', ...headers },
    body: JSON.stringify(payload),
  })
  if (!res.ok) throw new Error(`Viewing request failed: ${res.status}`)
  return res.json()
}
