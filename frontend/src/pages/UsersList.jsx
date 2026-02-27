import React, { useState, useEffect } from 'react';
import apiClient from '../api/axios';
import Pagination from '../components/Pagination';
import toast from 'react-hot-toast';

const UsersList = () => {
    const [users, setUsers] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0, per_page: 15 });

    // Create modal
    const [isCreateOpen, setIsCreateOpen] = useState(false);
    const [createForm, setCreateForm] = useState({ name: '', email: '', password: '', role: 'affiliate', is_active: true });
    const [isCreating, setIsCreating] = useState(false);

    // Edit modal
    const [editUser, setEditUser] = useState(null);
    const [editForm, setEditForm] = useState({ name: '', role: 'affiliate', is_active: true });
    const [isUpdating, setIsUpdating] = useState(false);

    // Delete confirmation
    const [deleteUser, setDeleteUser] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const fetchUsers = async (page = 1) => {
        try {
            setIsLoading(true);
            const response = await apiClient.get(`/users?page=${page}&per_page=15`);
            if (response.data.success) {
                const d = response.data.data;
                setUsers(d.data || d);
                if (d.current_page) {
                    setPagination({ current_page: d.current_page, last_page: d.last_page, total: d.total, per_page: d.per_page });
                }
            }
        } catch (err) {
            toast.error('Failed to fetch users.');
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => { fetchUsers(); }, []);

    // ── Create ────────────────────────────────────────────────────────────────
    const handleCreate = async (e) => {
        e.preventDefault();
        setIsCreating(true);
        try {
            const response = await apiClient.post('/users', createForm);
            if (response.data.success) {
                setIsCreateOpen(false);
                setCreateForm({ name: '', email: '', password: '', role: 'affiliate', is_active: true });
                toast.success('User created successfully!');
                fetchUsers();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to create user.');
        } finally {
            setIsCreating(false);
        }
    };

    // ── Edit ──────────────────────────────────────────────────────────────────
    const openEdit = (user) => {
        setEditUser(user);
        setEditForm({ name: user.name, role: user.role, is_active: user.is_active });
    };

    const handleUpdate = async (e) => {
        e.preventDefault();
        setIsUpdating(true);
        try {
            const response = await apiClient.put(`/users/${editUser.id}`, editForm);
            if (response.data.success) {
                setEditUser(null);
                toast.success('User updated successfully!');
                fetchUsers();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to update user.');
        } finally {
            setIsUpdating(false);
        }
    };

    // ── Delete ────────────────────────────────────────────────────────────────
    const handleDelete = async () => {
        setIsDeleting(true);
        try {
            await apiClient.delete(`/users/${deleteUser.id}`);
            setDeleteUser(null);
            toast.success(`User "${deleteUser.name}" deleted.`);
            fetchUsers();
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to delete user.');
        } finally {
            setIsDeleting(false);
        }
    };

    // ── Toggle Active ─────────────────────────────────────────────────────────
    const toggleActive = async (user) => {
        try {
            await apiClient.put(`/users/${user.id}`, { is_active: !user.is_active });
            toast.success(`User ${user.is_active ? 'deactivated' : 'activated'}.`);
            fetchUsers();
        } catch (err) {
            toast.error('Failed to update user status.');
        }
    };

    const roleColor = (role) => {
        if (role === 'admin') return 'bg-purple-100 text-purple-800';
        if (role === 'manager') return 'bg-blue-100 text-blue-800';
        return 'bg-gray-100 text-gray-800';
    };

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex justify-between items-center">
                <div>
                    <h2 className="text-2xl font-bold text-gray-800">Users &amp; Access Management</h2>
                    <p className="text-sm text-gray-500 mt-1">Manage platform users, roles, and status.</p>
                </div>
                <button
                    onClick={() => setIsCreateOpen(true)}
                    className="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 transition"
                >
                    + New User
                </button>
            </div>

            {/* Table */}
            <div className="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                {isLoading ? (
                    <div className="flex justify-center items-center h-32">
                        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                    <th className="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {users.map((user) => (
                                    <tr key={user.id} className="hover:bg-gray-50">
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <div className="text-sm font-medium text-gray-900">{user.name}</div>
                                            <div className="text-sm text-gray-500">{user.email}</div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full capitalize ${roleColor(user.role)}`}>
                                                {user.role}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            <button
                                                onClick={() => toggleActive(user)}
                                                className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer hover:opacity-75 transition ${user.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`}
                                            >
                                                {user.is_active ? 'Active' : 'Inactive'}
                                            </button>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-right font-medium space-x-2">
                                            <button
                                                onClick={() => openEdit(user)}
                                                className="text-indigo-600 hover:text-indigo-900"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                onClick={() => setDeleteUser(user)}
                                                className="text-red-600 hover:text-red-900"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {users.length === 0 && (
                                    <tr>
                                        <td colSpan="4" className="px-6 py-8 text-center text-gray-500">
                                            No users found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
                {/* Pagination */}
                <Pagination
                    currentPage={pagination.current_page}
                    lastPage={pagination.last_page}
                    total={pagination.total}
                    perPage={pagination.per_page}
                    onPageChange={(p) => fetchUsers(p)}
                />
            </div>

            {/* Create Modal */}
            {isCreateOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setIsCreateOpen(false)}></div>
                    <div className="relative z-10 bg-white rounded-lg text-left shadow-xl w-full max-w-lg">
                        <form onSubmit={handleCreate}>
                            <div className="bg-white px-6 pt-5 pb-4">
                                <h3 className="text-lg font-medium text-gray-900 mb-4">Create New User</h3>
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Full Name</label>
                                        <input type="text" required value={createForm.name}
                                            onChange={(e) => setCreateForm({ ...createForm, name: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Email Address</label>
                                        <input type="email" required value={createForm.email}
                                            onChange={(e) => setCreateForm({ ...createForm, email: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Password</label>
                                        <input type="password" required minLength={8} value={createForm.password}
                                            onChange={(e) => setCreateForm({ ...createForm, password: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">System Role</label>
                                        <select value={createForm.role} onChange={(e) => setCreateForm({ ...createForm, role: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                                            <option value="admin">Administrator</option>
                                            <option value="manager">Manager</option>
                                            <option value="referrer">Referrer</option>
                                            <option value="affiliate">Affiliate</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 px-6 py-3 flex flex-row-reverse gap-2">
                                <button type="submit" disabled={isCreating}
                                    className="inline-flex justify-center rounded-md px-4 py-2 bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                                    {isCreating ? 'Saving...' : 'Save User'}
                                </button>
                                <button type="button" onClick={() => setIsCreateOpen(false)}
                                    className="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Edit Modal */}
            {editUser && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setEditUser(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg text-left shadow-xl w-full max-w-lg">
                        <form onSubmit={handleUpdate}>
                            <div className="bg-white px-6 pt-5 pb-4">
                                <h3 className="text-lg font-medium text-gray-900 mb-4">Edit User — {editUser.name}</h3>
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Full Name</label>
                                        <input type="text" required value={editForm.name}
                                            onChange={(e) => setEditForm({ ...editForm, name: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">System Role</label>
                                        <select value={editForm.role} onChange={(e) => setEditForm({ ...editForm, role: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                                            <option value="admin">Administrator</option>
                                            <option value="manager">Manager</option>
                                            <option value="referrer">Referrer</option>
                                            <option value="affiliate">Affiliate</option>
                                        </select>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <input type="checkbox" id="is_active" checked={editForm.is_active}
                                            onChange={(e) => setEditForm({ ...editForm, is_active: e.target.checked })}
                                            className="h-4 w-4 text-indigo-600 border-gray-300 rounded" />
                                        <label htmlFor="is_active" className="text-sm font-medium text-gray-700">Account Active</label>
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 px-6 py-3 flex flex-row-reverse gap-2">
                                <button type="submit" disabled={isUpdating}
                                    className="inline-flex justify-center rounded-md px-4 py-2 bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                                    {isUpdating ? 'Saving...' : 'Update User'}
                                </button>
                                <button type="button" onClick={() => setEditUser(null)}
                                    className="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Confirmation */}
            {deleteUser && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setDeleteUser(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                        <h3 className="text-lg font-medium text-gray-900 mb-2">Delete User</h3>
                        <p className="text-sm text-gray-500 mb-4">
                            Are you sure you want to delete <strong>{deleteUser.name}</strong>? This action cannot be undone.
                        </p>
                        <div className="flex justify-end gap-2">
                            <button onClick={() => setDeleteUser(null)}
                                className="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                Cancel
                            </button>
                            <button onClick={handleDelete} disabled={isDeleting}
                                className="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 disabled:opacity-50">
                                {isDeleting ? 'Deleting...' : 'Yes, Delete'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
};

export default UsersList;
