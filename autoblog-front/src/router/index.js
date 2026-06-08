import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import PostView from '../views/PostView.vue'
import ProfileView from '../views/ProfileView.vue'
import CreatePostView from '../views/CreatePostView.vue'
import MyPostsView from '../views/MyPostsView.vue'
import EditPostView from '../views/EditPostView.vue'
import CategoriesAdminView from '../views/CategoriesAdminView.vue'
import NotFoundView from '../views/NotFoundView.vue'
import CarsView from '../views/CarsView.vue'
import CarDetailsView from '../views/CarDetailsView.vue'
import AdminCarsView from '../views/AdminCarsView.vue'
import AdminCarFormView from '../views/AdminCarFormView.vue'
import AdminCarImagesView from '../views/AdminCarImagesView.vue'
import AdminCarHistoryView from '../views/AdminCarHistoryView.vue'
import MyOrdersView from '../views/MyOrdersView.vue'
import AdminOrdersView from '../views/AdminOrdersView.vue'
import OrderTrackingView from '../views/OrderTrackingView.vue'
import AdminOrderTrackingView from '../views/AdminOrderTrackingView.vue'
import AdminAnalyticsView from '../views/AdminAnalyticsView.vue'
import AdminDashboardView from '../views/AdminDashboardView.vue'
import AdminCarLotsView from '../views/AdminCarLotsView.vue'
import FavoritesView from '../views/FavoritesView.vue'
import ComparisonView from '../views/ComparisonView.vue'
import BlogView from '../views/BlogView.vue'
import NotificationsView from '../views/NotificationsView.vue'
import AdminPostsView from '../views/AdminPostsView.vue'
import SavedSearchesView from '../views/SavedSearchesView.vue'
import AdminCommentsView from '../views/AdminCommentsView.vue'
import api from '../api/axios'
import { useAuth } from '../composables/auth'

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: HomeView },

        { path: '/blog', name: 'blog', component: BlogView },

        { path: '/cars', name: 'cars', component: CarsView },
        { path: '/cars/:id', name: 'car-details', component: CarDetailsView },
        { path: '/comparison', name: 'comparison', component: ComparisonView },

        { path: '/login', name: 'login', component: LoginView },
        { path: '/register', name: 'register', component: RegisterView },

        { path: '/posts/:id', name: 'post', component: PostView },

        {
            path: '/profile',
            name: 'profile',
            component: ProfileView,
            meta: { requiresAuth: true }
        },
        {
            path: '/notifications',
            name: 'notifications',
            component: NotificationsView,
            meta: { requiresAuth: true }
        },
        {
            path: '/saved-searches',
            name: 'saved-searches',
            component: SavedSearchesView,
            meta: { requiresAuth: true }
        },
        {
            path: '/favorites',
            name: 'favorites',
            component: FavoritesView,
            meta: { requiresAuth: true }
        },
        {
            path: '/create-post',
            name: 'create-post',
            component: CreatePostView,
            meta: { requiresAuth: true }
        },
        {
            path: '/my-posts',
            name: 'my-posts',
            component: MyPostsView,
            meta: { requiresAuth: true }
        },
        {
            path: '/posts/:id/edit',
            name: 'edit-post',
            component: EditPostView,
            meta: { requiresAuth: true }
        },
        {
            path: '/admin',
            name: 'admin-dashboard',
            component: AdminDashboardView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/posts',
            name: 'admin-posts',
            component: AdminPostsView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/comments',
            name: 'admin-comments',
            component: AdminCommentsView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/categories',
            name: 'admin-categories',
            component: CategoriesAdminView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/car-lots',
            name: 'admin-car-lots',
            component: AdminCarLotsView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/cars',
            name: 'admin-cars',
            component: AdminCarsView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/cars/create',
            name: 'admin-car-create',
            component: AdminCarFormView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/cars/:id/edit',
            name: 'admin-car-edit',
            component: AdminCarFormView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/cars/:id/images',
            name: 'admin-car-images',
            component: AdminCarImagesView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/cars/:id/history',
            name: 'admin-car-history',
            component: AdminCarHistoryView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/my-orders',
            name: 'my-orders',
            component: MyOrdersView,
            meta: { requiresAuth: true }
        },
        {
            path: '/admin/orders',
            name: 'admin-orders',
            component: AdminOrdersView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/orders/:id/tracking',
            name: 'order-tracking',
            component: OrderTrackingView,
            meta: { requiresAuth: true }
        },
        {
            path: '/admin/orders/:id/tracking',
            name: 'admin-order-tracking',
            component: AdminOrderTrackingView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/admin/analytics',
            name: 'admin-analytics',
            component: AdminAnalyticsView,
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/:pathMatch(.*)*',
            name: 'not-found',
            component: NotFoundView
        }
    ]
})

router.beforeEach(async (to, from, next) => {
    const { isAuthenticated, clearToken, setUser, user } = useAuth()

    if (to.meta.requiresAuth && !isAuthenticated.value) {
        next('/login')
        return
    }

    if ((to.path === '/login' || to.path === '/register') && isAuthenticated.value) {
        next('/')
        return
    }

    if (isAuthenticated.value && !user.value) {
        try {
            const response = await api.get('/me')
            setUser(response.data)
        } catch {
            clearToken()
            next('/login')
            return
        }
    }

    if (to.meta.requiresAdmin && !user.value?.roles?.includes('ROLE_ADMIN')) {
        next('/')
        return
    }

    next()
})

export default router