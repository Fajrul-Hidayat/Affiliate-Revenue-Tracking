import { create } from 'zustand';
import { persist } from 'zustand/middleware';

export const useAuthStore = create(
    persist(
        (set) => ({
            token: null,
            user: null,

            login: (token, user) => set({ token, user }),

            logout: () => set({ token: null, user: null }),

            isAuthenticated: () => !!set((state) => state.token),
        }),
        {
            name: 'auth-storage', // unique name
            // Only persist token and user
            partialize: (state) => ({ token: state.token, user: state.user }),
        }
    )
);
