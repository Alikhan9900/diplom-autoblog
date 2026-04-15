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

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/',
            name: 'home',
            component: HomeView
        },
        {
            path: '/login',
            name: 'login',
            component: LoginView
        },
        {
            path: '/register',
            name: 'register',
            component: RegisterView
        },
        {
            path: '/posts/:id',
            name: 'post',
            component: PostView
        },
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
        }
    ]
})

router.beforeEach(async (to, from, next) => {
    const token = localStorage.getItem('token')

    if (to.meta.requiresAuth && !token) {
        next('/login')
        return
    }

    if ((to.path === '/login' || to.path === '/register') && token) {
        next('/')
        return
    }

    if (to.meta.requiresAdmin) {
        try {
            const response = await fetch('http://127.0.0.1:8000/api/me', {
                headers: {
                    Authorization: `Bearer ${token}`
                }
            })

            if (!response.ok) {
                next('/')
                return
            }

            const user = await response.json()

            if (!user.roles.includes('ROLE_ADMIN')) {
                next('/')
                return
            }
        } catch (error) {
            next('/')
            return
        }
    }

    next()
})

export default router