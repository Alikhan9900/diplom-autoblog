import { computed, ref } from 'vue'

const STORAGE_KEY = 'comparison_cars'

const comparedCars = ref(loadComparedCars())

function loadComparedCars() {
    try {
        const saved = localStorage.getItem(STORAGE_KEY)

        if (!saved) {
            return []
        }

        return JSON.parse(saved)
    } catch {
        return []
    }
}

function saveComparedCars() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(comparedCars.value))
}

function isInComparison(carId) {
    return comparedCars.value.some((car) => car.id === carId)
}

function addToComparison(car) {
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
    return {
        comparedCars,
        comparisonCount,
        isInComparison,
        addToComparison,
        removeFromComparison,
        clearComparison
    }
}