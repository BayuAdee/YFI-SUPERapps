// Semua data lewat API Laravel (app/, routes/api.php). Vite meneruskan /api ke Laravel.
// Token di sessionStorage: hilang saat tab/browser ditutup. Server menolak token yang 60 menit tidak dipakai.
const KEY = 'token'
const store = sessionStorage

export async function api(path, { body, method = body ? 'POST' : 'GET' } = {}) {
  const res = await fetch(`/api${path}`, {
    method,
    body: body && JSON.stringify(body),
    headers: { Accept: 'application/json', Authorization: `Bearer ${store.getItem(KEY)}`, ...(body && { 'Content-Type': 'application/json' }) },
  })
  if (res.status === 401 && store.getItem(KEY)) {
    // Sesi habis (idle 60 menit): kembali ke halaman login.
    store.removeItem(KEY)
    location.reload()
  }
  if (res.status === 204) return null
  const data = await res.json().catch(() => ({}))
  if (!res.ok) throw new Error(data.message || `Server error (${res.status})`)
  return data
}

export const hasToken = () => !!store.getItem(KEY)

export async function login(nik, password) {
  const { token } = await api('/login', { body: { nik, password } })
  store.setItem(KEY, token)
}

export function logout() {
  api('/logout', { method: 'POST' }).catch(() => {}).finally(() => {
    store.removeItem(KEY)
    location.reload()
  })
}
