import { ref } from 'vue'

const notifications = ref([])

function addNotification(type, message) {
    const id = Date.now() + Math.random()

    notifications.value.push({
        id,
        type,
        message
    })

    setTimeout(() => {
        removeNotification(id)
    }, 4000)
}

function removeNotification(id) {
    notifications.value = notifications.value.filter((item) => item.id !== id)
}

function notifySuccess(message) {
    addNotification('success', message)
}

function notifyError(message) {
    addNotification('error', message)
}

function notifyInfo(message) {
    addNotification('info', message)
}

export function useNotifications() {
    return {
        notifications,
        notifySuccess,
        notifyError,
        notifyInfo,
        removeNotification
    }
}