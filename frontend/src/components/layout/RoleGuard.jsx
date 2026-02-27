import { Navigate, Outlet } from 'react-router-dom';
import { useAuthStore } from '../../store/authStore';

const RoleGuard = ({ allowedRoles }) => {
    const user = useAuthStore((state) => state.user);

    if (!user || (!allowedRoles.includes(user.role) && !allowedRoles.includes('all'))) {
        // Role not authorized, redirect to home/dashboard which will handle their default view
        return <Navigate to="/" replace />;
    }

    return <Outlet />;
};

export default RoleGuard;
