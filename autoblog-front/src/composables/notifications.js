import { ref } from 'vue'

const notifications = ref([])
let nextId = 1

function addNotification(message, type = 'info', duration = 3000) {
    const id = nextId++

    notifications.value.push({
        id,
        message,
        type
    })

    setTimeout(() => {
        removeNotification(id)
    }, duration)
}

function removeNotification(id) {
    notifications.value = notifications.value.filter((item) => item.id !== id)
}

function notifySuccess(message, duration = 3000) {
    addNotification(message, 'success', duration)
}

function notifyError(message, duration = 3500) {
    addNotification(message, 'error', duration)
}

function notifyInfo(message, duration = 3000) {
    addNotification(message, 'info', duration)
}

export function useNotifications() {
    return {
        notifications,
        addNotification,
        removeNotification,
        notifySuccess,
        notifyError,
        notifyInfo
    }
}