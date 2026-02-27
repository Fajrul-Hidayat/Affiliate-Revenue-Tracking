import { Outlet, Navigate, NavLink } from 'react-router-dom';
import { useAuthStore } from '../../store/authStore';

const Layout = () => {
    const { user, logout } = useAuthStore();

    if (!user) {
        return <Navigate to="/login" replace />;
    }

    const handleLogout = () => {
        logout();
    };

    return (
        <div className="flex h-screen bg-gray-100">
            {/* Sidebar */}
            <aside className="w-64 bg-indigo-900 text-white flex flex-col">
                <div className="p-4 border-b border-indigo-800 text-center font-bold text-xl tracking-wider">
                    Website
                </div>

                <div className="p-4 text-sm text-indigo-300 border-b border-indigo-800">
                    <p className="font-semibold text-white">{user.name}</p>
                    <p className="capitalize text-xs mt-1">{user.role}</p>
                </div>

                <nav className="flex-1 overflow-y-auto py-4">
                    <ul className="space-y-1">
                        <li>
                            <NavLink
                                to="/"
                                className={({ isActive }) =>
                                    `block px-4 py-2 hover:bg-indigo-800 ${isActive ? 'bg-indigo-800 border-l-4 border-white' : ''}`
                                }
                            >
                                Dashboard
                            </NavLink>
                        </li>

                        {/* Admin & Manager Routes */}
                        {['admin', 'manager'].includes(user.role) && (
                            <>
                                <li>
                                    <NavLink
                                        to="/accounts"
                                        className={({ isActive }) =>
                                            `block px-4 py-2 hover:bg-indigo-800 ${isActive ? 'bg-indigo-800 border-l-4 border-white' : ''}`
                                        }
                                    >
                                        Accounts
                                    </NavLink>
                                </li>
                                <li>
                                    <NavLink
                                        to="/tracking-codes"
                                        className={({ isActive }) =>
                                            `block px-4 py-2 hover:bg-indigo-800 ${isActive ? 'bg-indigo-800 border-l-4 border-white' : ''}`
                                        }
                                    >
                                        Tracking Codes
                                    </NavLink>
                                </li>
                            </>
                        )}

                        {/* Admin Only Routes */}
                        {user.role === 'admin' && (
                            <>
                                <li>
                                    <NavLink
                                        to="/commission-rules"
                                        className={({ isActive }) =>
                                            `block px-4 py-2 hover:bg-indigo-800 ${isActive ? 'bg-indigo-800 border-l-4 border-white' : ''}`
                                        }
                                    >
                                        Commission Rules
                                    </NavLink>
                                </li>
                                <li>
                                    <NavLink
                                        to="/users"
                                        className={({ isActive }) =>
                                            `block px-4 py-2 hover:bg-indigo-800 ${isActive ? 'bg-indigo-800 border-l-4 border-white' : ''}`
                                        }
                                    >
                                        Users
                                    </NavLink>
                                </li>
                                <li>
                                    <NavLink
                                        to="/reports"
                                        className={({ isActive }) =>
                                            `block px-4 py-2 hover:bg-indigo-800 ${isActive ? 'bg-indigo-800 border-l-4 border-white' : ''}`
                                        }
                                    >
                                        Reports
                                    </NavLink>
                                </li>
                            </>
                        )}
                    </ul>
                </nav>

                <div className="p-4 border-t border-indigo-800">
                    <button
                        onClick={handleLogout}
                        className="w-full text-left px-4 py-2 text-indigo-300 hover:text-white hover:bg-indigo-800 rounded transition-colors"
                    >
                        Logout
                    </button>
                </div>
            </aside>

            {/* Main Content */}
            <main className="flex-1 flex flex-col overflow-hidden">
                <header className="bg-white shadow-sm h-16 flex items-center px-6">
                    <h1 className="text-xl font-semibold text-gray-800">
                        {/* Optionally dynamically title based on route */}
                        Affiliate Revenue Tracking
                    </h1>
                </header>
                <div className="flex-1 overflow-auto p-6">
                    <Outlet />
                </div>
            </main>
        </div>
    );
};

export default Layout;
