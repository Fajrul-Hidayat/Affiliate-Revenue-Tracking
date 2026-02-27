import React, { useState, useEffect } from 'react';
import apiClient from '../api/axios';
import Pagination from '../components/Pagination';
import toast from 'react-hot-toast';

const AccountsList = () => {
    const [accounts, setAccounts] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0, per_page: 15 });

    // Create modal
    const [isCreateOpen, setIsCreateOpen] = useState(false);
    const [createForm, setCreateForm] = useState({ account_name: '', notes: '' });
    const [isCreating, setIsCreating] = useState(false);

    // Edit modal
    const [editAccount, setEditAccount] = useState(null);
    const [editForm, setEditForm] = useState({ account_name: '', notes: '' });
    const [isUpdating, setIsUpdating] = useState(false);

    // Delete modal
    const [deleteAccount, setDeleteAccount] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    // Members modal
    const [membersAccount, setMembersAccount] = useState(null);
    const [membersList, setMembersList] = useState([]);
    const [allUsers, setAllUsers] = useState([]);
    const [addMemberForm, setAddMemberForm] = useState({ user_id: '', role: 'affiliate' });
    const [isAddingMember, setIsAddingMember] = useState(false);
    const [removingUserId, setRemovingUserId] = useState(null);

    const fetchAccounts = async (page = 1) => {
        try {
            setIsLoading(true);
            const response = await apiClient.get(`/affiliate-accounts?page=${page}&per_page=15`);
            if (response.data.success) {
                const d = response.data.data;
                setAccounts(d.data || d);
                if (d.current_page) setPagination({ current_page: d.current_page, last_page: d.last_page, total: d.total, per_page: d.per_page });
            }
        } catch (err) {
            toast.error('Failed to fetch accounts.');
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => { fetchAccounts(); }, []);

    // ── Create ────────────────────────────────────────────────────────────────
    const handleCreate = async (e) => {
        e.preventDefault();
        setIsCreating(true);
        try {
            const response = await apiClient.post('/affiliate-accounts', createForm);
            if (response.data.success) {
                setIsCreateOpen(false);
                setCreateForm({ account_name: '', notes: '' });
                toast.success('Account created!');
                fetchAccounts();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to create account.');
        } finally {
            setIsCreating(false);
        }
    };

    // ── Edit ──────────────────────────────────────────────────────────────────
    const openEdit = (account) => {
        setEditAccount(account);
        setEditForm({ account_name: account.account_name, notes: account.notes || '' });
    };
    const handleUpdate = async (e) => {
        e.preventDefault();
        setIsUpdating(true);
        try {
            const response = await apiClient.put(`/affiliate-accounts/${editAccount.id}`, editForm);
            if (response.data.success) {
                setEditAccount(null);
                toast.success('Account updated!');
                fetchAccounts();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to update account.');
        } finally {
            setIsUpdating(false);
        }
    };

    // ── Delete ────────────────────────────────────────────────────────────────
    const handleDelete = async () => {
        setIsDeleting(true);
        try {
            await apiClient.delete(`/affiliate-accounts/${deleteAccount.id}`);
            setDeleteAccount(null);
            toast.success(`Account "${deleteAccount.account_name}" deleted.`);
            fetchAccounts();
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to delete account.');
        } finally {
            setIsDeleting(false);
        }
    };

    // ── Members ───────────────────────────────────────────────────────────────
    const openMembers = async (account) => {
        setMembersAccount(account);
        setMembersList(account.account_user_roles || []);
        setAddMemberForm({ user_id: '', role: 'affiliate' });
        try {
            const res = await apiClient.get('/users');
            if (res.data.success) setAllUsers(res.data.data.data || res.data.data);
        } catch (err) {
            toast.error('Failed to load users.');
        }
    };

    const handleAddMember = async (e) => {
        e.preventDefault();
        if (!addMemberForm.user_id) { toast.error('Please select a user.'); return; }
        setIsAddingMember(true);
        try {
            const response = await apiClient.post(`/affiliate-accounts/${membersAccount.id}/members`, addMemberForm);
            if (response.data.success) {
                // Re-fetch account data to get updated members
                const accountRes = await apiClient.get(`/affiliate-accounts/${membersAccount.id}`);
                if (accountRes.data.success) {
                    setMembersList(accountRes.data.data.members || []);
                    setMembersAccount(accountRes.data.data);
                }
                setAddMemberForm({ user_id: '', role: 'affiliate' });
                toast.success('Member added!');
                fetchAccounts();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to add member.');
        } finally {
            setIsAddingMember(false);
        }
    };

    const handleRemoveMember = async (userId, userName) => {
        setRemovingUserId(userId);
        try {
            await apiClient.delete(`/affiliate-accounts/${membersAccount.id}/members/${userId}`);
            setMembersList(prev => prev.filter(m => m.user_id !== userId));
            toast.success(`${userName} removed from account.`);
            fetchAccounts();
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to remove member.');
        } finally {
            setRemovingUserId(null);
        }
    };

    const roleColor = (role) => {
        const colors = { admin: 'bg-purple-100 text-purple-800', manager: 'bg-blue-100 text-blue-800', affiliate: 'bg-indigo-100 text-indigo-800', referrer: 'bg-green-100 text-green-800' };
        return colors[role] || 'bg-gray-100 text-gray-800';
    };

    // Users not already in this account
    const availableUsers = allUsers.filter(u => !membersList.some(m => m.user_id === u.id));

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex justify-between items-center">
                <div>
                    <h2 className="text-2xl font-bold text-gray-800">Affiliate Accounts</h2>
                    <p className="text-sm text-gray-500 mt-1">Manage affiliate accounts and their members.</p>
                </div>
                <button onClick={() => setIsCreateOpen(true)} className="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 transition">
                    + New Account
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
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account Name</th>
                                    <th className="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Members</th>
                                    <th className="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Tracking Codes</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {accounts.map((account) => (
                                    <tr key={account.id} className="hover:bg-gray-50">
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <div className="text-sm font-medium text-gray-900">{account.account_name}</div>
                                            {account.notes && <div className="text-xs text-gray-400">{account.notes}</div>}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-center">
                                            <button
                                                onClick={() => openMembers(account)}
                                                className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 hover:bg-blue-200 transition"
                                            >
                                                👥 {account.account_user_roles?.length || 0} members
                                            </button>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-500">
                                            {account.tracking_codes_count || 0}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-right font-medium space-x-2">
                                            <button onClick={() => openEdit(account)} className="text-indigo-600 hover:text-indigo-900">Edit</button>
                                            <button onClick={() => setDeleteAccount(account)} className="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                ))}
                                {accounts.length === 0 && (
                                    <tr>
                                        <td colSpan="4" className="px-6 py-8 text-center text-gray-500">No accounts found.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pagination
                    currentPage={pagination.current_page}
                    lastPage={pagination.last_page}
                    total={pagination.total}
                    perPage={pagination.per_page}
                    onPageChange={(p) => fetchAccounts(p)}
                />
            </div>

            {/* Create Modal */}
            {isCreateOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setIsCreateOpen(false)}></div>
                    <div className="relative z-10 bg-white rounded-lg text-left shadow-xl w-full max-w-lg">
                        <form onSubmit={handleCreate}>
                            <div className="px-6 pt-5 pb-4">
                                <h3 className="text-lg font-medium text-gray-900 mb-4">Create New Account</h3>
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Account Name</label>
                                        <input type="text" required value={createForm.account_name}
                                            onChange={(e) => setCreateForm({ ...createForm, account_name: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Notes (optional)</label>
                                        <textarea value={createForm.notes} rows={2}
                                            onChange={(e) => setCreateForm({ ...createForm, notes: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 px-6 py-3 flex flex-row-reverse gap-2">
                                <button type="submit" disabled={isCreating} className="inline-flex justify-center rounded-md px-4 py-2 bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                                    {isCreating ? 'Saving...' : 'Save Account'}
                                </button>
                                <button type="button" onClick={() => setIsCreateOpen(false)} className="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Edit Modal */}
            {editAccount && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setEditAccount(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg text-left shadow-xl w-full max-w-lg">
                        <form onSubmit={handleUpdate}>
                            <div className="px-6 pt-5 pb-4">
                                <h3 className="text-lg font-medium text-gray-900 mb-4">Edit Account</h3>
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Account Name</label>
                                        <input type="text" required value={editForm.account_name}
                                            onChange={(e) => setEditForm({ ...editForm, account_name: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Notes (optional)</label>
                                        <textarea value={editForm.notes} rows={2}
                                            onChange={(e) => setEditForm({ ...editForm, notes: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 px-6 py-3 flex flex-row-reverse gap-2">
                                <button type="submit" disabled={isUpdating} className="inline-flex justify-center rounded-md px-4 py-2 bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                                    {isUpdating ? 'Saving...' : 'Update Account'}
                                </button>
                                <button type="button" onClick={() => setEditAccount(null)} className="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Members Modal */}
            {membersAccount && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setMembersAccount(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg shadow-xl w-full max-w-lg">
                        <div className="px-6 pt-5 pb-4">
                            <div className="flex justify-between items-start mb-4">
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900">Account Members</h3>
                                    <p className="text-sm text-gray-500">{membersAccount.account_name}</p>
                                </div>
                                <button onClick={() => setMembersAccount(null)} className="text-gray-400 hover:text-gray-600">
                                    <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </div>

                            {/* Current members list */}
                            <div className="mb-4">
                                <h4 className="text-sm font-semibold text-gray-700 mb-2">Current Members</h4>
                                {membersList.length === 0 ? (
                                    <p className="text-sm text-gray-400 italic">No members assigned yet.</p>
                                ) : (
                                    <ul className="divide-y divide-gray-100 border rounded-md overflow-hidden">
                                        {membersList.map((member) => (
                                            <li key={member.user_id} className="flex items-center justify-between px-4 py-2 bg-white hover:bg-gray-50">
                                                <div>
                                                    <span className="text-sm font-medium text-gray-900">{member.name || member.user?.name || `User #${member.user_id}`}</span>
                                                    <span className={`ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium capitalize ${roleColor(member.role)}`}>
                                                        {member.role}
                                                    </span>
                                                </div>
                                                <button
                                                    onClick={() => handleRemoveMember(member.user_id, member.name || `User #${member.user_id}`)}
                                                    disabled={removingUserId === member.user_id}
                                                    className="text-red-500 hover:text-red-700 text-xs font-medium disabled:opacity-40"
                                                >
                                                    {removingUserId === member.user_id ? 'Removing...' : 'Remove'}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>

                            {/* Add member form */}
                            <div className="border-t pt-4">
                                <h4 className="text-sm font-semibold text-gray-700 mb-3">Add Member</h4>
                                <form onSubmit={handleAddMember} className="flex gap-2 items-start flex-wrap">
                                    <select
                                        value={addMemberForm.user_id}
                                        onChange={(e) => setAddMemberForm({ ...addMemberForm, user_id: e.target.value })}
                                        className="flex-1 min-w-0 border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500"
                                    >
                                        <option value="">-- Select User --</option>
                                        {availableUsers.map(u => (
                                            <option key={u.id} value={u.id}>{u.name} ({u.role})</option>
                                        ))}
                                    </select>
                                    <select
                                        value={addMemberForm.role}
                                        onChange={(e) => setAddMemberForm({ ...addMemberForm, role: e.target.value })}
                                        className="border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500"
                                    >
                                        <option value="affiliate">Affiliate</option>
                                        <option value="manager">Manager</option>
                                        <option value="referrer">Referrer</option>
                                    </select>
                                    <button type="submit" disabled={isAddingMember}
                                        className="bg-indigo-600 text-white px-3 py-2 rounded-md text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 whitespace-nowrap">
                                        {isAddingMember ? 'Adding...' : '+ Add'}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Delete Confirmation */}
            {deleteAccount && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setDeleteAccount(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                        <h3 className="text-lg font-medium text-gray-900 mb-2">Delete Account</h3>
                        <p className="text-sm text-gray-500 mb-4">
                            Are you sure you want to delete <strong>{deleteAccount.account_name}</strong>? All associated data will be removed.
                        </p>
                        <div className="flex justify-end gap-2">
                            <button onClick={() => setDeleteAccount(null)} className="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">Cancel</button>
                            <button onClick={handleDelete} disabled={isDeleting} className="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 disabled:opacity-50">
                                {isDeleting ? 'Deleting...' : 'Yes, Delete'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
};

export default AccountsList;
