import React, { useState, useEffect } from 'react';
import apiClient from '../api/axios';
import { formatCurrency } from '../utils/currency';
import toast from 'react-hot-toast';

const CommissionRulesList = () => {
    const [rules, setRules] = useState([]);
    const [accounts, setAccounts] = useState([]);
    const [users, setUsers] = useState([]);
    const [isLoading, setIsLoading] = useState(true);

    const [selectedAccountFilter, setSelectedAccountFilter] = useState('');

    const [isModalOpen, setIsModalOpen] = useState(false);
    const [formData, setFormData] = useState({
        affiliate_account_id: '',
        payee_user_id: '',
        payee_role: 'affiliate',
        type: 'percentage',
        amount: '',
        priority: 1
    });
    const [isSubmitting, setIsSubmitting] = useState(false);

    const [deleteRule, setDeleteRule] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const [remainingPct, setRemainingPct] = useState(null);

    const fetchData = async () => {
        try {
            setIsLoading(true);
            const url = selectedAccountFilter
                ? `/commission-rules?account_id=${selectedAccountFilter}`
                : '/commission-rules';

            const [rulesRes, accountsRes, usersRes] = await Promise.all([
                apiClient.get(url),
                apiClient.get('/affiliate-accounts'),
                apiClient.get('/users')
            ]);

            if (rulesRes.data.success) {
                setRules(rulesRes.data.data);
                if (rulesRes.data.meta?.remaining_percentage !== null) {
                    setRemainingPct(rulesRes.data.meta.remaining_percentage);
                } else {
                    setRemainingPct(null);
                }
            }
            if (accountsRes.data.success) setAccounts(accountsRes.data.data.data || accountsRes.data.data);
            if (usersRes.data.success) setUsers(usersRes.data.data.data || usersRes.data.data);
        } catch (err) {
            toast.error('Failed to fetch data.');
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => { fetchData(); }, [selectedAccountFilter]);

    // Update remaining percentage when account or amount changes
    const getRemainingPercentage = () => {
        if (!formData.affiliate_account_id) return 100;
        const accountRules = rules.filter(
            r => r.affiliate_account_id == formData.affiliate_account_id && r.type === 'percentage'
        );
        const totalAllocated = accountRules.reduce((sum, r) => sum + parseFloat(r.amount), 0);
        return Math.max(0, 100 - totalAllocated);
    };

    let currentAllocated = 0;
    if (formData.affiliate_account_id) {
        const accountRules = rules.filter(
            r => r.affiliate_account_id == formData.affiliate_account_id && r.type === 'percentage'
        );
        currentAllocated = accountRules.reduce((sum, r) => sum + parseFloat(r.amount), 0);
    }
    const newAmount = parseFloat(formData.amount || 0);
    const isOverLimit = formData.type === 'percentage' && (currentAllocated + newAmount > 100);

    const getAccountName = (id) => accounts.find(a => a.id === id)?.account_name || `Account #${id}`;

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!formData.affiliate_account_id || !formData.payee_user_id) {
            toast.error('Please select both Account and Payee.');
            return;
        }
        if (formData.type === 'percentage') {
            const amount = parseFloat(formData.amount);
            const limit = getRemainingPercentage();
            if (amount > limit) {
                toast.error(`Cannot allocate ${amount}%. Only ${limit.toFixed(2)}% remaining for this account.`);
                return;
            }
        }
        setIsSubmitting(true);
        try {
            const response = await apiClient.post('/commission-rules', formData);
            if (response.data.success) {
                setIsModalOpen(false);
                setFormData({ affiliate_account_id: '', payee_user_id: '', payee_role: 'affiliate', type: 'percentage', amount: '', priority: 1 });
                toast.success('Commission Rule saved!');
                fetchData();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to create rule.');
        } finally {
            setIsSubmitting(false);
        }
    };

    const handleDelete = async () => {
        setIsDeleting(true);
        try {
            await apiClient.delete(`/commission-rules/${deleteRule.id}`);
            setDeleteRule(null);
            toast.success('Commission rule deleted.');
            fetchData();
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to delete rule.');
        } finally {
            setIsDeleting(false);
        }
    };

    const roleColor = (role) => {
        const colors = {
            admin: 'bg-purple-100 text-purple-800',
            manager: 'bg-blue-100 text-blue-800',
            affiliate: 'bg-indigo-100 text-indigo-800',
            referrer: 'bg-green-100 text-green-800',
        };
        return colors[role] || 'bg-gray-100 text-gray-800';
    };

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex justify-between items-end">
                <div>
                    <h2 className="text-2xl font-bold text-gray-800">Commission Rules</h2>
                    <p className="text-sm text-gray-500 mt-1">
                        Define how revenue is split between admins, managers, affiliates, and referrers.
                    </p>
                </div>
                <div className="flex items-center space-x-4">
                    <div>
                        <label htmlFor="filter" className="sr-only">Filter by Account</label>
                        <select
                            id="filter"
                            value={selectedAccountFilter}
                            onChange={(e) => setSelectedAccountFilter(e.target.value)}
                            className="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md border"
                        >
                            <option value="">All Accounts</option>
                            {accounts.map(acc => (
                                <option key={acc.id} value={acc.id}>{acc.account_name}</option>
                            ))}
                        </select>
                    </div>
                    <button
                        onClick={() => setIsModalOpen(true)}
                        className="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 transition whitespace-nowrap"
                    >
                        + Add Rule
                    </button>
                </div>
            </div>

            {/* Remaining % badge when filtered */}
            {selectedAccountFilter && remainingPct !== null && (
                <div className={`inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium border ${parseFloat(remainingPct) <= 0 ? 'bg-green-50 text-green-800 border-green-200' : 'bg-yellow-50 text-yellow-800 border-yellow-200'}`}>
                    <span>Remaining for admin(s):</span>
                    <strong>{parseFloat(remainingPct).toFixed(2)}%</strong>
                    {parseFloat(remainingPct) <= 0 && <span className="text-green-600">✓ Fully allocated</span>}
                </div>
            )}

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
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Priority</th>
                                    {!selectedAccountFilter && (
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account</th>
                                    )}
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payee</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {rules.map((rule) => (
                                    <tr key={rule.id} className="hover:bg-gray-50">
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <span className="bg-gray-100 text-gray-800 text-xs font-semibold px-2 py-0.5 rounded border border-gray-200">
                                                {rule.priority}
                                            </span>
                                        </td>
                                        {!selectedAccountFilter && (
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {getAccountName(rule.affiliate_account_id)}
                                            </td>
                                        )}
                                        <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {rule.payee_name}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize ${roleColor(rule.payee_role)}`}>
                                                {rule.payee_role}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 capitalize">
                                            {rule.type}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-right font-semibold text-gray-900">
                                            {rule.type === 'percentage' ? `${parseFloat(rule.amount).toFixed(2)}%` : formatCurrency(rule.amount)}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-right font-medium">
                                            <button
                                                onClick={() => setDeleteRule(rule)}
                                                className="text-red-600 hover:text-red-900"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {rules.length === 0 && (
                                    <tr>
                                        <td colSpan="7" className="px-6 py-8 text-center text-gray-500">
                                            {selectedAccountFilter
                                                ? 'No rules yet for this account. Click "+ Add Rule" to start.'
                                                : 'No commission rules found. Select an account to filter or add a new rule.'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {/* Create Modal */}
            {isModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setIsModalOpen(false)}></div>
                    <div className="relative z-10 bg-white rounded-lg text-left shadow-xl w-full max-w-lg max-h-screen overflow-y-auto">
                        <form onSubmit={handleSubmit}>
                            <div className="px-6 pt-5 pb-4">
                                <h3 className="text-lg leading-6 font-medium text-gray-900 mb-4">
                                    Create Commission Rule
                                </h3>
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Affiliate Account</label>
                                        <select
                                            required
                                            className="w-full pl-3 pr-10 py-2 border-gray-300 rounded-md border text-sm"
                                            value={formData.affiliate_account_id}
                                            onChange={(e) => setFormData({ ...formData, affiliate_account_id: e.target.value })}
                                        >
                                            <option value="">-- Select Account --</option>
                                            {accounts.map(acc => (
                                                <option key={acc.id} value={acc.id}>{acc.account_name}</option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Payee User</label>
                                        <select
                                            required
                                            className="w-full pl-3 pr-10 py-2 border-gray-300 rounded-md border text-sm"
                                            value={formData.payee_user_id}
                                            onChange={(e) => {
                                                const user = users.find(u => u.id == e.target.value);
                                                setFormData({
                                                    ...formData,
                                                    payee_user_id: e.target.value,
                                                    payee_role: user?.role || 'affiliate',
                                                });
                                            }}
                                        >
                                            <option value="">-- Select User --</option>
                                            {users.map(u => (
                                                <option key={u.id} value={u.id}>{u.name} ({u.role})</option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Role in Distribution</label>
                                        <select
                                            className="w-full pl-3 pr-10 py-2 border-gray-300 rounded-md border text-sm"
                                            value={formData.payee_role}
                                            onChange={(e) => setFormData({ ...formData, payee_role: e.target.value })}
                                        >
                                            <option value="admin">Admin</option>
                                            <option value="manager">Manager</option>
                                            <option value="affiliate">Affiliate</option>
                                            <option value="referrer">Referrer</option>
                                        </select>
                                        <p className="mt-1 text-xs text-gray-500">
                                            Admins with explicit rules will receive exactly their defined share. Any remainder goes to admin fallback only if NO admin rules exist.
                                        </p>
                                    </div>

                                    <div className="flex space-x-4">
                                        <div className="w-1/2">
                                            <label className="block text-sm font-medium text-gray-700 mb-1">Rule Type</label>
                                            <select
                                                className="w-full pl-3 pr-10 py-2 border-gray-300 rounded-md border text-sm"
                                                value={formData.type}
                                                onChange={(e) => setFormData({ ...formData, type: e.target.value })}
                                            >
                                                <option value="percentage">Percentage (%)</option>
                                                <option value="fixed">Fixed Amount (€)</option>
                                            </select>
                                        </div>
                                        <div className="w-1/2">
                                            <div className="flex justify-between items-baseline mb-1">
                                                <label className="block text-sm font-medium text-gray-700">Amount</label>
                                                {formData.affiliate_account_id && formData.type === 'percentage' && (
                                                    <span className={`text-xs font-medium ${isOverLimit ? 'text-red-600' : 'text-indigo-600'}`}>
                                                        {getRemainingPercentage().toFixed(2)}% remaining
                                                    </span>
                                                )}
                                            </div>
                                            <input
                                                type="number"
                                                step="0.01"
                                                required
                                                value={formData.amount}
                                                onChange={(e) => setFormData({ ...formData, amount: e.target.value })}
                                                className={`w-full py-2 px-3 border rounded-md text-sm transition-colors ${isOverLimit ? 'border-red-500 ring-1 ring-red-500' : 'border-gray-300 focus:ring-indigo-500 focus:border-indigo-500'}`}
                                                placeholder={formData.type === 'percentage' ? 'e.g. 15.5' : 'e.g. 50.00'}
                                            />
                                        </div>
                                    </div>

                                    {/* Visual Progress Bar */}
                                    {formData.affiliate_account_id && formData.type === 'percentage' && (
                                        <div className="mt-2 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                            <div className="flex justify-between text-xs font-semibold mb-2">
                                                <span className="text-gray-600">Total Allocation</span>
                                                <span className={isOverLimit ? 'text-red-600 font-bold' : 'text-indigo-600'}>
                                                    {(currentAllocated + newAmount).toFixed(2)}% / 100%
                                                </span>
                                            </div>
                                            <div className="w-full bg-gray-200 rounded-full h-3 flex overflow-hidden">
                                                <div className="bg-emerald-500 h-3" style={{ width: `${Math.min(currentAllocated, 100)}%` }} title="Already Allocated" />
                                                <div className={`h-3 transition-all ${isOverLimit ? 'bg-red-500' : 'bg-indigo-400'}`} style={{ width: `${Math.min(newAmount, 100 - Math.min(currentAllocated, 100))}%` }} title="New Allocation" />
                                            </div>
                                            <div className="flex justify-between text-[10px] text-gray-500 mt-2 uppercase tracking-wide">
                                                <span>0%</span>
                                                <span>Admin Remainder: {Math.max(0, 100 - currentAllocated - newAmount).toFixed(2)}%</span>
                                                <span>100%</span>
                                            </div>
                                            {isOverLimit && (
                                                <p className="text-red-600 text-xs mt-2 font-medium">
                                                    ⚠ Allocation exceeds 100%. Please reduce the amount.
                                                </p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            </div>
                            <div className="bg-gray-50 px-6 py-3 flex flex-row-reverse gap-2 border-t border-gray-200">
                                <button
                                    type="submit"
                                    disabled={isSubmitting || isOverLimit}
                                    className="inline-flex justify-center rounded-md px-4 py-2 bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    {isSubmitting ? 'Saving...' : 'Save Rule'}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setIsModalOpen(false)}
                                    className="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50"
                                >
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Confirmation */}
            {deleteRule && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div className="absolute inset-0 bg-gray-500 bg-opacity-75" onClick={() => setDeleteRule(null)}></div>
                    <div className="relative z-10 bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                        <h3 className="text-lg font-medium text-gray-900 mb-2">Delete Commission Rule</h3>
                        <p className="text-sm text-gray-500 mb-4">
                            Delete rule for <strong>{deleteRule.payee_name}</strong> ({deleteRule.payee_role},{' '}
                            {deleteRule.type === 'percentage' ? `${deleteRule.amount}%` : `€${deleteRule.amount}`})? This cannot be undone.
                        </p>
                        <div className="flex justify-end gap-2">
                            <button onClick={() => setDeleteRule(null)}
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

export default CommissionRulesList;
