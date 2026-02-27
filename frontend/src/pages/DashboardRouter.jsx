import { useAuthStore } from '../store/authStore';
import AdminDashboard from './dashboards/AdminDashboard';
import ManagerDashboard from './dashboards/ManagerDashboard';
import AffiliateReferrerDashboard from './dashboards/AffiliateReferrerDashboard';

const DashboardRouter = () => {
    const user = useAuthStore((state) => state.user);

    if (!user) return null;

    switch (user.role) {
        case 'admin':
            return <AdminDashboard />;
        case 'manager':
            return <ManagerDashboard />;
        case 'referrer':
            return <AffiliateReferrerDashboard dashboardType="referrer" />;
        case 'affiliate':
            return <AffiliateReferrerDashboard dashboardType="affiliate" />;
        default:
            return <div>Access Denied. Unknown role.</div>;
    }
};

export default DashboardRouter;
