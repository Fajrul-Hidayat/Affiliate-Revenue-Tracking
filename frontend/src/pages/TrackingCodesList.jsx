import React, { useState, useEffect } from 'react';
import apiClient from '../api/axios';
import Pagination from '../components/Pagination';
import toast from 'react-hot-toast';

const TrackingCodesList = () => {
    const [codes, setCodes] = useState([]);
    const [accounts, setAccounts] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0, per_page: 15 });

    const [isCreateOpen, setIsCreateOpen] = useState(false);
    const [createForm, setCreateForm] = useState({ affiliate_account_id: '', code: '', description: '', is_active: true });
    const [isCreating, setIsCreating] = useState(false);

    const [editCode, setEditCode] = useState(null);
    const [editForm, setEditForm] = useState({ description: '', is_active: true });
    const [isUpdating, setIsUpdating] = useState(false);

    const [deleteCode, setDeleteCode] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const fetchData = async (page = 1) => {
        try {
            setIsLoading(true);
            const [codesRes, accountsRes] = await Promise.all([
                apiClient.get(`/tracking-codes?page=${page}&per_page=15`),
                apiClient.get('/affiliate-accounts')
            ]);
            if (codesRes.data.success) {
                const d = codesRes.data.data;
                setCodes(d.data || d);
                if (d.current_page) setPagination({ current_page: d.current_page, last_page: d.last_page, total: d.total, per_page: d.per_page });
            }
            if (accountsRes.data.success) setAccounts(accountsRes.data.data.data || accountsRes.data.data);
        } catch (err) {
            toast.error('Failed to fetch data.');
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => { fetchData(); }, []);

    const handleCreate = async (e) => {
        e.preventDefault();
        if (!createForm.affiliate_account_id) { toast.error('Please select an account.'); return; }
        setIsCreating(true);
        try {
            const response = await apiClient.post('/tracking-codes', createForm);
            if (response.data.success) {
                setIsCreateOpen(false);
                setCreateForm({ affiliate_account_id: '', code: '', description: '', is_active: true });
                toast.success('Tracking code created!');
                fetchData();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to create tracking code.');
        } finally {
            setIsCreating(false);
        }
    };

    const openEdit = (code) => {
        setEditCode(code);
        setEditForm({ description: code.description || '', is_active: !!code.is_active });
    };

    const handleUpdate = async (e) => {
        e.preventDefault();
        setIsUpdating(true);
        try {
            const response = await apiClient.put(`/tracking-codes/${editCode.id}`, editForm);
            if (response.data.success) {
                setEditCode(null);
                toast.success('Tracking code updated!');
                fetchData();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to update tracking code.');
        } finally {
            setIsUpdating(false);
        }
    };

    const handleDelete = async () => {
        setIsDeleting(true);
        try {
            await apiClient.delete(`/tracking-codes/${deleteCode.id}`);
            setDeleteCode(null);
            toast.success(`Code "${deleteCode.code}" deleted.`);
            fetchData();
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to delete tracking code.');
        } finally {
            setIsDeleting(false);
        }
    };

    const getAccountName = (id) => accounts.find(a => a.id === id)?.account_name || `Account #${id}`;

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex justify-between items-center">
                <div>
                    <h2 className="text-2xl font-bold text-gray-800">Tracking Codes</h2>
                    <p className="text-sm text-gray-500 mt-1">Manage unique identifiers for attribution tracking.</p>
                </div>
                <button
                    onClick={() => setIsCreateOpen(true)}
                    className="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 transition"
                >
                    + New Code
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
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                    <th className="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {codes.map((code) => (
                                    <tr key={code.id} className="hover:bg-gray-50">
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className="text-sm font-bold text-indigo-600 font-mono bg-indigo-50 px-2 py-1 rounded">
                                                {code.code}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {getAccountName(code.affiliate_account_id)}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {code.description || '—'}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-center">
                                            <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${code.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`}>
                                                {code.is_active ? 'Active' : 'Inactive'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-right font-medium space-x-2">
                                            <button onClick={() => openEdit(code)} className="text-indigo-600 hover:text-indigo-900">Edit</button>
                                            <button onClick={() => setDeleteCode(code)} className="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                ))}
                                {codes.length === 0 && (
                                    <tr>
                                        <td colSpan="5" className="px-6 py-8 text-center text-gray-500">
                                            No tracking codes found. Create one to get started.
                                        </td>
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
                    onPageChange={(p) => fetchData(p)}
                />
            </div>

            {/* Create Modal */}
            {isCreateOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setIsCreateOpen(false)}></div>
                    <div className="relative z-10 bg-white rounded-lg text-left shadow-xl w-full max-w-lg">
                        <form onSubmit={handleCreate}>
                            <div className="px-6 pt-5 pb-4">
                                <h3 className="text-lg font-medium text-gray-900 mb-4">Create New Tracking Code</h3>
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Assign to Account</label>
                                        <select required value={createForm.affiliate_account_id}
                                            onChange={(e) => setCreateForm({ ...createForm, affiliate_account_id: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                                            <option value="">-- Select Account --</option>
                                            {accounts.map(acc => (
                                                <option key={acc.id} value={acc.id}>{acc.account_name}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Code String</label>
                                        <input type="text" required value={createForm.code}
                                            onChange={(e) => setCreateForm({ ...createForm, code: e.target.value })}
                                            placeholder="e.g. zyanis_campaign"
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm font-mono focus:ring-indigo-500 focus:border-indigo-500" />
                                        <p className="mt-1 text-xs text-gray-500">Must be unique across the system.</p>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Description</label>
                                        <input type="text" value={createForm.description}
                                            onChange={(e) => setCreateForm({ ...createForm, description: e.target.value })}
                                            placeholder="e.g. Main campaign"
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 px-6 py-3 flex flex-row-reverse gap-2">
                                <button type="submit" disabled={isCreating}
                                    className="inline-flex justify-center rounded-md px-4 py-2 bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                                    {isCreating ? 'Saving...' : 'Save Code'}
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
            {editCode && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setEditCode(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg text-left shadow-xl w-full max-w-lg">
                        <form onSubmit={handleUpdate}>
                            <div className="px-6 pt-5 pb-4">
                                <h3 className="text-lg font-medium text-gray-900 mb-1">Edit Code</h3>
                                <p className="text-sm text-gray-500 mb-4 font-mono bg-indigo-50 inline-block px-2 py-0.5 rounded">{editCode.code}</p>
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Description</label>
                                        <input type="text" value={editForm.description}
                                            onChange={(e) => setEditForm({ ...editForm, description: e.target.value })}
                                            className="mt-1 block w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <input type="checkbox" id="tc_active" checked={editForm.is_active}
                                            onChange={(e) => setEditForm({ ...editForm, is_active: e.target.checked })}
                                            className="h-4 w-4 text-indigo-600 border-gray-300 rounded" />
                                        <label htmlFor="tc_active" className="text-sm font-medium text-gray-700">Code Active</label>
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 px-6 py-3 flex flex-row-reverse gap-2">
                                <button type="submit" disabled={isUpdating}
                                    className="inline-flex justify-center rounded-md px-4 py-2 bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                                    {isUpdating ? 'Saving...' : 'Update Code'}
                                </button>
                                <button type="button" onClick={() => setEditCode(null)}
                                    className="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Confirmation */}
            {deleteCode && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setDeleteCode(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                        <h3 className="text-lg font-medium text-gray-900 mb-2">Delete Tracking Code</h3>
                        <p className="text-sm text-gray-500 mb-4">
                            Delete code <strong className="font-mono">{deleteCode.code}</strong>? This cannot be undone.
                        </p>
                        <div className="flex justify-end gap-2">
                            <button onClick={() => setDeleteCode(null)}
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

export default TrackingCodesList;
