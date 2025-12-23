import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

export function makeEcho() {
    const token = localStorage.getItem('token')

    window.Pusher = Pusher

    return new Echo({
        broadcaster: 'pusher',
        key: import.meta.env.VITE_PUSHER_KEY,
        cluster: import.meta.env.VITE_PUSHER_CLUSTER,
        forceTLS: true,

        authEndpoint: `${import.meta.env.VITE_API_BASE}/broadcasting/auth`,
        auth: {
            headers: {
                Authorization: token ? `Bearer ${token}` : '',
            },
        },
    })
}
