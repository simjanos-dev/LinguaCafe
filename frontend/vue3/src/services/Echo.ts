import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

export default new Echo({
    broadcaster: 'pusher',
    Pusher: Pusher,
    key: 'wjp2pou6ebgibtwccqsj',
    cluster: 'mt1',
    forceTLS: false,
    wsHost: window.location.hostname,
    wsPort: 6001,
    enabledTransports: ['ws', 'wss'],
})
