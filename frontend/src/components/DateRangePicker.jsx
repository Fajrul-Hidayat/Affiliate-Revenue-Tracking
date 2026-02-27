import React, { useState } from 'react';

/**
 * DateRangePicker — quick presets + custom date inputs.
 * Props:
 *   startDate   {string}   current start (Y-m-d)
 *   endDate     {string}   current end   (Y-m-d)
 *   onChange    {fn}       called with { start, end }
 */
const presets = [
    {
        label: 'This Week',
        getRange: () => {
            const now = new Date();
            const day = now.getDay();
            const diff = (day === 0 ? -6 : 1 - day);
            const mon = new Date(now); mon.setDate(now.getDate() + diff);
            const sun = new Date(mon); sun.setDate(mon.getDate() + 6);
            return { start: fmt(mon), end: fmt(sun) };
        },
    },
    {
        label: 'This Month',
        getRange: () => {
            const now = new Date();
            const first = new Date(now.getFullYear(), now.getMonth(), 1);
            const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            return { start: fmt(first), end: fmt(last) };
        },
    },
    {
        label: 'Last Month',
        getRange: () => {
            const now = new Date();
            const first = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            const last = new Date(now.getFullYear(), now.getMonth(), 0);
            return { start: fmt(first), end: fmt(last) };
        },
    },
    {
        label: 'Last 3 Months',
        getRange: () => {
            const now = new Date();
            const from = new Date(now.getFullYear(), now.getMonth() - 2, 1);
            const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            return { start: fmt(from), end: fmt(last) };
        },
    },
];

const fmt = (date) => date.toISOString().slice(0, 10);

const DateRangePicker = ({ startDate, endDate, onChange }) => {
    const [showCustom, setShowCustom] = useState(false);
    const [customStart, setCustomStart] = useState(startDate);
    const [customEnd, setCustomEnd] = useState(endDate);

    const applyPreset = (preset) => {
        setShowCustom(false);
        const range = preset.getRange();
        onChange(range);
    };

    const applyCustom = () => {
        if (customStart && customEnd && customStart <= customEnd) {
            onChange({ start: customStart, end: customEnd });
            setShowCustom(false);
        }
    };

    const activePreset = presets.find(p => {
        const r = p.getRange();
        return r.start === startDate && r.end === endDate;
    });

    return (
        <div className="flex flex-wrap items-center gap-2">
            {presets.map((preset) => (
                <button
                    key={preset.label}
                    onClick={() => applyPreset(preset)}
                    className={`px-3 py-1.5 text-xs font-medium rounded-full border transition-colors ${activePreset?.label === preset.label
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : 'bg-white text-gray-600 border-gray-300 hover:border-indigo-400 hover:text-indigo-600'
                        }`}
                >
                    {preset.label}
                </button>
            ))}
            <button
                onClick={() => setShowCustom(v => !v)}
                className={`px-3 py-1.5 text-xs font-medium rounded-full border transition-colors ${showCustom || (!activePreset && startDate)
                        ? 'bg-indigo-600 text-white border-indigo-600'
                        : 'bg-white text-gray-600 border-gray-300 hover:border-indigo-400 hover:text-indigo-600'
                    }`}
            >
                Custom
            </button>
            {showCustom && (
                <div className="flex items-center gap-2 ml-2">
                    <input
                        type="date"
                        value={customStart}
                        onChange={e => setCustomStart(e.target.value)}
                        className="border border-gray-300 rounded-md px-2 py-1 text-xs focus:ring-indigo-500 focus:border-indigo-500"
                    />
                    <span className="text-gray-400 text-xs">→</span>
                    <input
                        type="date"
                        value={customEnd}
                        min={customStart}
                        onChange={e => setCustomEnd(e.target.value)}
                        className="border border-gray-300 rounded-md px-2 py-1 text-xs focus:ring-indigo-500 focus:border-indigo-500"
                    />
                    <button
                        onClick={applyCustom}
                        className="px-3 py-1 text-xs font-medium bg-indigo-600 text-white rounded-md hover:bg-indigo-700"
                    >
                        Apply
                    </button>
                </div>
            )}
        </div>
    );
};

export default DateRangePicker;
