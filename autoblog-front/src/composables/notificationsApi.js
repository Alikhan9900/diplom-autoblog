import { ref } from 'vue'
import api from '../api/axios'

const notifications = ref([])
const unreadCount = ref(0)

async function fetchNotifications() {
    const response = await api.get('/notifications')

    notifications.value = response.data.items
    unreadCount.value = response.data.unreadCount

    return response.data
}

async function markAsRead(id) {
    const response = await api.patch(`/notifications/${id}/read`)

    const index = notifications.value.findIndex((item) => item.id === id)

    if (index !== -1) {
        notifications.value[index] = response.data.notification
    }

    unreadCount.value = Math.max(0, unreadCount.value - 1)

    return response.data
}

async function markAllAsRead() {
    const response = await api.patch('/notifications/read-all')

    notifications.value = notifications.value.map((item) => ({
        ...item,
        isRead: true
    }))

    unreadCount.value = 0

    return response.data
}

export function useNotificationsApi() {
    return {
        notifications,
        unreadCount,
        fetchNotifications,
        markAsRead,
        markAllAsRead
    }
}