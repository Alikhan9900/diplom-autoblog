import { computed, ref } from 'vue'
import { useAuth } from './auth'

const comparedCars = ref([])

function getStorageKey() {
    const { user, isAuthenticated } = useAuth()

    if (isAuthenticated.value && user.value?.id) {
        return `comparison_cars_user_${user.value.id}`
    }

    return 'comparison_cars_guest'
}

function loadComparedCars() {
    try {
        const saved = localStorage.getItem(getStorageKey())

        if (!saved) {
            return []
        }

        return JSON.parse(saved)
    } catch {
        return []
    }
}

function saveComparedCars() {
    localStorage.setItem(getStorageKey(), JSON.stringify(comparedCars.value))
}

function refreshComparison() {
    comparedCars.value = loadComparedCars()
}

function isInComparison(carId) {
    return comparedCars.value.some((car) => car.id === carId)
}

function addToComparison(car) {
    refreshComparison()

    if (!car || !car.id) {
        return {
            success: false,
            message: 'Автомобіль не знайдено.'
        }
    }

    if (isInComparison(car.id)) {
        return {
            success: false,
            message: 'Автомобіль вже є в порівнянні.'
        }
    }

    if (comparedCars.value.length >= 3) {
        return {
            success: false,
            message: 'Можна порівнювати максимум 3 автомобілі.'
        }
    }

    comparedCars.value.push(car)
    saveComparedCars()

    return {
        success: true,
        message: 'Автомобіль додано до порівняння.'
    }
}

function removeFromComparison(carId) {
    refreshComparison()

    comparedCars.value = comparedCars.value.filter((car) => car.id !== carId)
    saveComparedCars()

    return {
        success: true,
        message: 'Автомобіль прибрано з порівняння.'
    }
}

function clearComparison() {
    comparedCars.value = []
    saveComparedCars()
}

const comparisonCount = computed(() => comparedCars.value.length)

export function useComparison() {
    refreshComparison()

    return {
        comparedCars,
        comparisonCount,
        isInComparison,
        addToComparison,
        removeFromComparison,
        clearComparison,
        refreshComparison
    }
}