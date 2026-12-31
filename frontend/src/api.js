let csrf = ''
export function apiUrl(route, params = {}) {
  const url = new URL(import.meta.env.DEV ? '/api' : './index.php', window.location.href)
  url.searchParams.set('r', route)
  for (const [key, value] of Object.entries(params)) url.searchParams.set(key, value)
  return url.href
}
export async function api(route, { method = 'GET', body, params, signal } = {}) {
  const response = await fetch(apiUrl(route, params), {
    method, credentials: 'same-origin', signal,
    headers: { Accept: 'application/json', ...(method === 'POST' && { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }) },
    ...(body !== undefined && { body: JSON.stringify(body) }),
  })
  const data = await response.json().catch(() => ({ error: 'Respuesta inválida del servidor. Revisa la configuración PHP.' }))
  if (!response.ok) {
    const error = new Error(data.error || 'Error del servidor')
    error.status = response.status; throw error
  }
  if (data.csrf) csrf = data.csrf
  return data
}
export const operationKey = () => window.crypto?.randomUUID?.() ?? Array.from(window.crypto.getRandomValues(new Uint8Array(20)), n => n.toString(16).padStart(2, '0')).join('')
