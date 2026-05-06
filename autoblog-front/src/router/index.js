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
import api from '../api/axios'
import { useAuth } from '../composables/auth'

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: HomeView },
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
            path: '/admin/categories',
            name: 'admin-categories',
            component: CategoriesAdminView,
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