function getEquipmentCategoryIcon(category, fallback = 'build') {
    const iconMap = {
        'Water Sports': 'kayaking',
        'ATV Equipment': 'two_wheeler',
        'High Rope & Adventure': 'paragliding',
        'Camping & Outdoor': 'camping',
        'Safety & Rescue': 'health_and_safety',
        'Facility': 'apartment',
        'Electrical': 'bolt',
        'Safety': 'security',
    };

    return iconMap[category] || fallback;
}

function renderProofLink(containerId, proofPath, proofName, labelPrefix = 'Current proof:') {
    const container = document.getElementById(containerId);
    if (!container) return;

    if (!proofPath) {
        container.innerHTML = '';
        container.classList.add('hidden');
        return;
    }

    const url = '/uploads/' + proofPath;
    const label = escapeHtml(proofName || 'View Attachment');
    container.innerHTML = `<span class="text-slate-500 mr-1">${escapeHtml(labelPrefix)}</span><a href="${escapeHtml(url)}" target="_blank" class="text-primary font-bold hover:underline inline-flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">attach_file</span>${label}</a>`;
    container.classList.remove('hidden');
}

function getCurrentUserRole() {
    const metaRole = document.querySelector('meta[name="user-role"]')?.getAttribute('content');
    if (metaRole !== null && metaRole !== undefined) {
        return metaRole.trim().toLowerCase();
    }

    return '';
}

document.addEventListener('DOMContentLoaded', () => {
    // 1. Login Form Handling
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        localStorage.removeItem('userRole');
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const roleInput = document.querySelector('input[name="role"]:checked');
            const emailInput = document.getElementById('email').value;
            const passwordInput = document.getElementById('password').value;

            if (roleInput && emailInput && passwordInput) {
                const selectedRole = roleInput.value;
                
                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const response = await fetch('/api/login', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            email: emailInput,
                            password: passwordInput,
                            role: selectedRole
                        })
                    });
                    
                    const result = await response.json();
                    if (result.status === 'success') {
                        localStorage.setItem('userRole', selectedRole);
                        window.location.href = result.redirect_url || ('/' + result.redirect);
                    } else {
                        alert(result.message); // Show error from server
                    }
                } catch (error) {
                    console.error("Login failed:", error);
                    alert("A network error occurred. Please try again.");
                }
            }
        });
    }

    // 3. Submit Request Page Handling
    const equipmentDropdown = document.getElementById('equipment_id');
    const submitRequestForm = document.getElementById('submitRequestForm');
    const categoryRadios = document.querySelectorAll('input[name="category"]');
    let submitRequestEquipmentList = [];

    function populateEquipmentDropdownByCategory() {
        if (!equipmentDropdown) return;

        const selectedCategory = document.querySelector('input[name="category"]:checked')?.value || '';
        const normalizedCategory = selectedCategory.trim().toLowerCase();

        const filtered = normalizedCategory
            ? submitRequestEquipmentList.filter(eq => (eq.category || '').trim().toLowerCase() === normalizedCategory)
            : submitRequestEquipmentList;

        if (filtered.length === 0) {
            const label = selectedCategory ? `No equipment found in ${escapeHtml(selectedCategory)}` : 'No equipment available';
            equipmentDropdown.innerHTML = `<option disabled selected value="">${label}</option>`;
            return;
        }

        let optionsHtml = '<option disabled selected value="">Select compromised equipment...</option>';
        filtered.forEach(eq => {
            const sizeText = eq.size ? ` (${escapeHtml(eq.size)})` : '';
            const tagText = eq.serial_number ? ` [Tag: ${escapeHtml(eq.serial_number)}]` : '';
            const areaText = eq.geographical_area ? ` - ${escapeHtml(eq.geographical_area)}` : '';
            optionsHtml += `<option value="${eq.equipment_id}">${escapeHtml(eq.name)}${sizeText}${tagText} (${escapeHtml(eq.category)})${areaText}</option>`;
        });
        equipmentDropdown.innerHTML = optionsHtml;
    }

    if (equipmentDropdown) {
        categoryRadios.forEach(radio => {
            radio.addEventListener('change', populateEquipmentDropdownByCategory);
        });

        // Fetch equipment list
        fetch('/api/equipment')
            .then(res => res.json())
            .then(result => {
                if (result.status === 'success') {
                    submitRequestEquipmentList = result.data || [];

                    const preselectedEqId = new URLSearchParams(window.location.search).get('equipment_id');
                    if (preselectedEqId) {
                        const targetEq = submitRequestEquipmentList.find(eq => String(eq.equipment_id) === String(preselectedEqId));
                        if (targetEq && targetEq.category) {
                            categoryRadios.forEach(radio => {
                                if ((radio.value || '').trim().toLowerCase() === targetEq.category.trim().toLowerCase()) {
                                    radio.checked = true;
                                }
                            });
                        }
                    }

                    populateEquipmentDropdownByCategory();

                    if (preselectedEqId) {
                        equipmentDropdown.value = preselectedEqId;
                    }

                    const preselectedPriority = new URLSearchParams(window.location.search).get('priority');
                    if (preselectedPriority) {
                        document.querySelectorAll('input[name="priority"]').forEach(radio => {
                            if ((radio.value || '').trim().toLowerCase() === preselectedPriority.trim().toLowerCase()) {
                                radio.checked = true;
                            }
                        });
                    }
                }
            })
            .catch(err => console.error("Error fetching equipment:", err));
    }

    if (submitRequestForm) {
        submitRequestForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const eqId = document.getElementById('equipment_id').value;
            const desc = document.getElementById('description').value;
            const priority = document.querySelector('input[name="priority"]:checked')?.value || 'Medium';
            
            if (!eqId || !desc) {
                alert("Please select equipment and provide a description.");
                return;
            }
            
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch('/api/requests', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        equipment_id: eqId,
                        description: desc,
                        priority: priority
                    })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    alert(result.message);
                    window.location.href = '/manage-requests';
                } else {
                    alert(result.message);
                }
            } catch(error) {
                console.error("Error submitting request:", error);
            }
        });
    }

    // Priority Badge Component Helper
    window.getPriorityBadge = function(priority) {
        const p = (priority || 'Medium').toLowerCase();
        if (p === 'critical') {
            return `<span class="px-2.5 py-0.5 bg-rose-100 text-rose-800 border border-rose-200 text-[10px] font-black uppercase tracking-wider rounded-full inline-flex items-center gap-1.5 shadow-xs"><span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>Critical</span>`;
        } else if (p === 'high') {
            return `<span class="px-2.5 py-0.5 bg-red-50 text-red-700 border border-red-200 text-[10px] font-black uppercase tracking-wider rounded-full inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>High</span>`;
        } else if (p === 'low') {
            return `<span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-black uppercase tracking-wider rounded-full inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Low</span>`;
        } else {
            return `<span class="px-2.5 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black uppercase tracking-wider rounded-full inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Medium</span>`;
        }
    };

    // 4. Manage Requests Page Handling
    let currentMreqFilter = 'all';
    let currentMreqSort = 'date_desc';

    window.filterRequestsTable = function(statusVal) {
        currentMreqFilter = statusVal || 'all';
        renderRequestsTable();
    };

    window.sortRequestsTable = function(sortVal) {
        currentMreqSort = sortVal || 'date_desc';
        renderRequestsTable();
    };

    function renderRequestsTable() {
        const requestsTableBody = document.getElementById('requestsTableBody');
        if (!requestsTableBody) return;

        const canMaintain = getCurrentUserRole() === 'technician';
        const colCount = canMaintain ? 7 : 6;

        let rows = (cachedRequests || []).filter(req => {
            if (currentMreqFilter === 'all') return true;
            if (currentMreqFilter === 'Completed') {
                return req.status === 'Completed' || req.status === 'Resolved';
            }
            return req.status === currentMreqFilter;
        });

        if (rows.length === 0) {
            const emptyMsg = (cachedRequests || []).length === 0
                ? 'No active maintenance requests.'
                : 'No maintenance requests match the selected filter.';
            requestsTableBody.innerHTML = `<tr><td colspan="${colCount}" class="px-6 py-5 text-center text-slate-500 font-medium">${emptyMsg}</td></tr>`;
            return;
        }

        const priorityWeights = { 'critical': 4, 'high': 3, 'medium': 2, 'low': 1 };
        const statusWeights = { 'pending': 1, 'in progress': 2, 'waiting for parts': 3, 'completed': 4, 'resolved': 4 };

        rows = [...rows].sort((a, b) => {
            const pA = priorityWeights[(a.priority || 'medium').toLowerCase()] || 0;
            const pB = priorityWeights[(b.priority || 'medium').toLowerCase()] || 0;
            const sA = statusWeights[(a.status || '').toLowerCase()] || 99;
            const sB = statusWeights[(b.status || '').toLowerCase()] || 99;
            const dateA = parseServerDate(a.created_at)?.getTime() || 0;
            const dateB = parseServerDate(b.created_at)?.getTime() || 0;
            const idA = Number(a.request_id) || 0;
            const idB = Number(b.request_id) || 0;

            if (currentMreqSort === 'priority_desc') {
                return pB !== pA ? pB - pA : (dateB !== dateA ? dateB - dateA : idB - idA);
            }
            if (currentMreqSort === 'priority_asc') {
                return pA !== pB ? pA - pB : (dateB !== dateA ? dateB - dateA : idB - idA);
            }
            if (currentMreqSort === 'date_asc') {
                return dateA !== dateB ? dateA - dateB : idA - idB;
            }
            if (currentMreqSort === 'status') {
                return sA !== sB ? sA - sB : (pB !== pA ? pB - pA : dateB - dateA);
            }
            return dateB !== dateA ? dateB - dateA : idB - idA;
        });

        let html = '';
        rows.forEach(req => {
            const parsedDate = parseServerDate(req.created_at);
            const date = parsedDate ? parsedDate.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : 'Recent';
            const time = parsedDate ? parsedDate.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }) : '';
            let statusHtml = '';
            if (req.status === 'Pending') {
                statusHtml = `<span class="px-3 py-1 bg-surface-container-high text-on-surface text-[10px] font-black uppercase tracking-wider rounded-full flex items-center gap-1 w-max"><span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>Pending</span>`;
            } else if (req.status === 'In Progress') {
                statusHtml = `<span class="px-3 py-1 bg-secondary-fixed text-on-secondary-fixed text-[10px] font-black uppercase tracking-wider rounded-full flex items-center gap-1 w-max"><span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>In Progress</span>`;
            } else if (req.status === 'Waiting for Parts') {
                statusHtml = `<span class="px-3 py-1 bg-amber-100 text-amber-900 text-[10px] font-black uppercase tracking-wider rounded-full flex items-center gap-1 w-max"><span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>Waiting for Parts</span>`;
            } else {
                statusHtml = `<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider rounded-full flex items-center gap-1 w-max"><span class="w-1.5 h-1.5 rounded-full bg-primary"></span>Completed</span>`;
            }

            const icon = getEquipmentCategoryIcon(req.equipment_category, 'build');

            html += `
            <tr class="hover:bg-emerald-50/30 transition-colors group">
                <td class="px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-100/50 flex items-center justify-center text-emerald-700">
                            <span class="material-symbols-outlined text-[20px]">${icon}</span>
                        </div>
                        <span class="font-bold text-sm text-emerald-950 font-mono tracking-tight">REQ-${String(req.request_id).padStart(4, '0')}</span>
                    </div>
                </td>
                <td class="px-6 py-5">
                    <div class="flex flex-col">
                        <span class="text-sm font-bold text-slate-800">${escapeHtml(req.equipment_name || 'Equipment')}</span>
                        <span class="text-[11px] font-bold text-slate-400 tracking-wider uppercase mt-0.5"><span class="material-symbols-outlined text-[12px] align-text-bottom mr-0.5">location_on</span>${escapeHtml(req.geographical_area || 'Facility')}</span>
                    </div>
                </td>
                <td class="px-6 py-5">
                    <span class="text-xs font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-md border border-slate-200/60">${escapeHtml(req.equipment_category || 'General')}</span>
                </td>
                <td class="px-6 py-5">
                    ${window.getPriorityBadge(req.priority)}
                </td>
                <td class="px-6 py-5">${statusHtml}</td>
                <td class="px-6 py-5">
                    <div class="flex flex-col text-xs font-bold text-slate-500">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px]">calendar_today</span>
                            ${date}
                        </span>
                        ${time ? `<span class="text-[11px] font-medium text-slate-400 ml-5">${time}</span>` : ''}
                    </div>
                </td>
                ${canMaintain ? `
                <td class="px-6 py-5 text-right">
                    <button onclick="openMaintainModal(${req.request_id})" class="px-3.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-md text-xs font-bold transition-all shadow-sm flex items-center gap-1.5 ml-auto">
                        <span class="material-symbols-outlined text-[15px]">build</span>
                        Maintain
                    </button>
                </td>` : ''}
            </tr>
            `;
        });
        requestsTableBody.innerHTML = html;
    }

    window.loadRequestsTable = function() {
        const requestsTableBody = document.getElementById('requestsTableBody');
        if (!requestsTableBody) return;

        fetch('/api/manage-requests', { cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(result => {
                if(result.status === 'success') {
                    cachedRequests = result.data;
                    
                    // Update stats counters if present on the page
                    const pCount = result.data.filter(r => r.status === 'Pending').length;
                    const ipCount = result.data.filter(r => r.status === 'In Progress').length;
                    const wCount = result.data.filter(r => r.status === 'Waiting for Parts').length;
                    const cCount = result.data.filter(r => r.status === 'Completed' || r.status === 'Resolved').length;

                    const elP = document.getElementById('mreqPendingCount');
                    if (elP) elP.innerText = pCount;
                    const elIP = document.getElementById('mreqInProgressCount');
                    if (elIP) elIP.innerText = ipCount;
                    const elW = document.getElementById('mreqWaitingCount');
                    if (elW) elW.innerText = wCount;
                    const elC = document.getElementById('mreqCompletedCount');
                    if (elC) elC.innerText = cCount;

                    renderRequestsTable();
                }
            })
            .catch(err => console.error("Error fetching requests:", err));
    };

    if (document.getElementById('requestsTableBody')) {
        window.loadRequestsTable();
    }
    
    // 5. Inventory Page Handling
    const inventoryTableBody = document.getElementById('inventoryTableBody');
    let inventoryEquipmentData = [];

    window.clearInventorySearch = function() {
        const input = document.getElementById('inventorySearchInput');
        if (input) {
            input.value = '';
            input.focus();
        }
        window.renderInventoryTable();
    };

    window.renderInventoryTable = function() {
        if (!inventoryTableBody) return;

        const searchEl = document.getElementById('inventorySearchInput');
        const clearBtn = document.getElementById('clearInventorySearchBtn');
        const categoryEl = document.getElementById('invCategoryFilter');
        const statusEl = document.getElementById('invStatusFilter');
        const sortEl = document.getElementById('invSortOrder');
        const countEl = document.getElementById('invCountBadge');

        const query = (searchEl?.value || '').trim().toLowerCase();
        if (clearBtn) clearBtn.classList.toggle('hidden', query.length === 0);

        const categoryFilter = categoryEl ? categoryEl.value : 'all';
        const statusFilter = statusEl ? statusEl.value : 'all';
        const sortOrder = sortEl ? sortEl.value : 'id_desc';

        let rows = inventoryEquipmentData.filter(eq => {
            if (categoryFilter !== 'all' && (eq.category || '') !== categoryFilter) return false;
            if (statusFilter !== 'all' && (eq.status || '') !== statusFilter) return false;
            if (!query) return true;

            const haystack = [
                eq.name,
                eq.category,
                eq.serial_number,
                eq.size,
                eq.geographical_area,
                eq.status,
                `#eq-${eq.equipment_id}`,
                String(eq.equipment_id),
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return haystack.includes(query);
        });

        const conditionBadRank = { 'Poor': 1, 'Under Maintenance': 2, 'Worn': 3, 'Good': 4 };
        const conditionGoodRank = { 'Good': 1, 'Worn': 2, 'Under Maintenance': 3, 'Poor': 4 };

        rows = [...rows].sort((a, b) => {
            switch (sortOrder) {
                case 'id_asc':
                    return (a.equipment_id || 0) - (b.equipment_id || 0);
                case 'name_asc':
                    return (a.name || '').localeCompare(b.name || '') || (a.equipment_id - b.equipment_id);
                case 'name_desc':
                    return (b.name || '').localeCompare(a.name || '') || (b.equipment_id - a.equipment_id);
                case 'category_asc':
                    return (a.category || '').localeCompare(b.category || '') || (a.name || '').localeCompare(b.name || '');
                case 'condition_bad':
                    return (conditionBadRank[a.status] || 99) - (conditionBadRank[b.status] || 99) || (b.equipment_id - a.equipment_id);
                case 'condition_good':
                    return (conditionGoodRank[a.status] || 99) - (conditionGoodRank[b.status] || 99) || (b.equipment_id - a.equipment_id);
                case 'limit_desc':
                    return (Number(b.max_usage_limit) || 0) - (Number(a.max_usage_limit) || 0) || (b.equipment_id - a.equipment_id);
                case 'limit_asc':
                    return (Number(a.max_usage_limit) || 0) - (Number(b.max_usage_limit) || 0) || (a.equipment_id - b.equipment_id);
                case 'id_desc':
                default:
                    return (b.equipment_id || 0) - (a.equipment_id || 0);
            }
        });

        if (countEl) {
            countEl.textContent = rows.length === inventoryEquipmentData.length
                ? `${rows.length} items`
                : `Showing ${rows.length} of ${inventoryEquipmentData.length}`;
        }

        if (rows.length === 0) {
            inventoryTableBody.innerHTML = '<tr><td colspan="6" class="px-6 py-5 text-center text-slate-500">No equipment matches the current filters.</td></tr>';
            return;
        }

        const canManageQr = ['admin', 'staff'].includes(getCurrentUserRole());
        let html = '';
        rows.forEach(eq => {
            let statusBadge = '';
            if (eq.status === 'Good') {
                statusBadge = `<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider rounded-full">Good</span>`;
            } else if (eq.status === 'Poor') {
                statusBadge = `<span class="px-3 py-1 bg-error text-white text-[10px] font-black uppercase tracking-wider rounded-full">Poor</span>`;
            } else if (eq.status === 'Worn') {
                statusBadge = `<span class="px-3 py-1 bg-error-container text-on-error-container text-[10px] font-black uppercase tracking-wider rounded-full">Worn</span>`;
            } else {
                statusBadge = `<span class="px-3 py-1 bg-surface-container-high text-on-surface text-[10px] font-black uppercase tracking-wider rounded-full">${escapeHtml(eq.status)}</span>`;
            }

            const proofs = Array.isArray(eq.proofs) && eq.proofs.length > 0
                ? eq.proofs
                : (eq.proof_path ? [{ file_path: eq.proof_path, file_name: eq.proof_name || 'View Proof' }] : []);
            const proofBadge = proofs.length > 0
                ? `<div class="flex flex-wrap gap-2 mt-1">${proofs.map(p => `<a href="/uploads/${escapeHtml(p.file_path)}" target="_blank" class="text-[11px] font-bold text-primary hover:underline inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[13px]">attach_file</span>${escapeHtml(p.file_name || 'View Proof')}</a>`).join('')}</div>`
                : '';

            const metaParts = [eq.category];
            if (eq.size) metaParts.push('Size: ' + eq.size);
            if ((eq.group_size || 1) > 1) metaParts.push(`Group Set: ${eq.group_size} Pairs`);
            const serialCell = eq.serial_number
                ? `<span class="font-mono text-xs font-bold text-emerald-950 bg-slate-100/80 px-2.5 py-1 rounded border border-slate-200/60">${escapeHtml(eq.serial_number)}</span>`
                : '<span class="text-xs text-slate-400">—</span>';
            const qrButtonHtml = canManageQr
                ? `<button onclick='openQrModal(${JSON.stringify(eq)})' class="px-3 py-1.5 bg-white border border-emerald-700/30 text-emerald-800 text-xs font-bold rounded-md hover:bg-emerald-700 hover:text-white transition-all shadow-sm inline-flex items-center gap-1" title="View / Print QR Code"><span class="material-symbols-outlined text-[14px]">qr_code_2</span>QR</button>`
                : '';

            html += `
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-5 font-bold text-sm text-emerald-950">#EQ-${eq.equipment_id}</td>
                <td class="px-6 py-5">
                    <div class="flex flex-col"><span class="text-sm font-semibold">${escapeHtml(eq.name)}</span><span class="text-xs text-slate-400">${escapeHtml(metaParts.join(' • '))}</span>${proofBadge}</div>
                </td>
                <td class="px-6 py-5">${serialCell}</td>
                <td class="px-6 py-5">${statusBadge}</td>
                <td class="px-6 py-5 text-sm">${eq.max_usage_limit} Uses</td>
                <td class="px-6 py-5 text-right flex justify-end gap-2">
                    ${qrButtonHtml}
                    <button onclick='openEquipmentModal(${JSON.stringify(eq)})' class="px-3 py-1.5 bg-white border border-outline-variant text-primary text-xs font-bold rounded-md hover:bg-primary hover:text-white transition-all shadow-sm">Edit</button>
                    <button onclick='deleteEquipment(${eq.equipment_id})' class="px-3 py-1.5 bg-white border border-error text-error text-xs font-bold rounded-md hover:bg-error hover:text-white transition-all shadow-sm">Delete</button>
                </td>
            </tr>
            `;
        });
        inventoryTableBody.innerHTML = html;
    };

    if (inventoryTableBody) {
        document.getElementById('inventorySearchInput')?.addEventListener('input', () => window.renderInventoryTable());

        fetch('/api/inventory')
            .then(res => res.json())
            .then(result => {
                if (result.status === 'success') {
                    inventoryEquipmentData = result.data || [];

                    const categoryEl = document.getElementById('invCategoryFilter');
                    if (categoryEl) {
                        const categories = [...new Set(inventoryEquipmentData.map(eq => eq.category).filter(Boolean))].sort();
                        categoryEl.innerHTML = '<option value="all">All Categories</option>'
                            + categories.map(cat => `<option value="${escapeHtml(cat)}">${escapeHtml(cat)}</option>`).join('');
                    }

                    window.renderInventoryTable();
                }
            })
            .catch(err => console.error("Error fetching inventory:", err));
    }
});

// Inventory CRUD Functions
let selectedEquipmentFiles = [];

function renderSelectedEquipmentFilesPreview() {
    const previewEl = document.getElementById('eq_selected_files_preview');
    if (!previewEl) return;
    if (selectedEquipmentFiles.length === 0) {
        previewEl.innerHTML = '';
        previewEl.classList.add('hidden');
        return;
    }

    previewEl.innerHTML = `<div class="text-[11px] font-bold text-emerald-800">Files queued to upload (${selectedEquipmentFiles.length}):</div>` +
        selectedEquipmentFiles.map((file, idx) => `
            <div class="flex items-center justify-between gap-2 bg-emerald-50/70 px-2.5 py-1 rounded border border-emerald-200/70">
                <span class="truncate text-emerald-950 font-medium">${escapeHtml(file.name)}</span>
                <button type="button" onclick="removeQueuedEquipmentFile(${idx})" class="text-error font-bold hover:underline shrink-0">Remove</button>
            </div>
        `).join('');
    previewEl.classList.remove('hidden');
}

window.removeQueuedEquipmentFile = function(idx) {
    selectedEquipmentFiles.splice(idx, 1);
    renderSelectedEquipmentFilesPreview();
};

function renderExistingEquipmentProofs(equipmentId, proofs) {
    const container = document.getElementById('eq_existing_proof');
    if (!container) return;
    const list = Array.isArray(proofs) ? proofs : [];
    if (list.length === 0) {
        container.innerHTML = '';
        container.classList.add('hidden');
        return;
    }

    container.innerHTML = `<div class="text-[11px] font-bold text-slate-500">Current uploaded proofs (${list.length}):</div>` +
        list.map(p => `
            <div class="flex items-center justify-between gap-2 bg-slate-50 px-2.5 py-1 rounded border border-slate-200">
                <a href="/uploads/${escapeHtml(p.file_path)}" target="_blank" class="text-primary font-bold hover:underline inline-flex items-center gap-1 truncate">
                    <span class="material-symbols-outlined text-[14px]">attach_file</span>${escapeHtml(p.file_name || 'View Attachment')}
                </a>
                ${p.proof_id ? `<button type="button" onclick="deleteExistingEquipmentProof(${equipmentId}, ${p.proof_id})" class="text-error font-bold hover:underline shrink-0">Delete</button>` : ''}
            </div>
        `).join('');
    container.classList.remove('hidden');
}

window.deleteExistingEquipmentProof = async function(equipmentId, proofId) {
    if (!confirm('Remove this attached file?')) return;
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(`/api/inventory/${equipmentId}/proofs/${proofId}`, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
        });
        const result = await res.json();
        if (result.status === 'success' && result.data) {
            renderExistingEquipmentProofs(equipmentId, result.data.proofs || []);
            const idx = inventoryEquipmentData.findIndex(item => item.equipment_id === equipmentId);
            if (idx !== -1) {
                inventoryEquipmentData[idx] = result.data;
                window.renderInventoryTable();
            }
        } else {
            alert(result.message || 'Unable to delete attachment.');
        }
    } catch (err) {
        console.error(err);
    }
};

window.openEquipmentModal = function(eq = null) {
    if (!eq && !['admin', 'staff'].includes(getCurrentUserRole())) {
        return;
    }

    const modal = document.getElementById('equipmentModal');
    const form = document.getElementById('equipmentForm');
    
    if (modal && form) {
        modal.classList.remove('hidden');
        selectedEquipmentFiles = [];
        renderSelectedEquipmentFilesPreview();
        const proofInput = document.getElementById('eq_proof');
        if (proofInput) proofInput.value = '';

        if (eq) {
            document.getElementById('modalTitle').innerText = 'Edit Equipment';
            document.getElementById('eq_id').value = eq.equipment_id;
            document.getElementById('eq_name').value = eq.name;
            document.getElementById('eq_category').value = eq.category;
            document.getElementById('eq_status').value = eq.status;
            document.getElementById('eq_limit').value = eq.max_usage_limit;
            document.getElementById('eq_area').value = eq.geographical_area || '';
            const serialEl = document.getElementById('eq_serial');
            if (serialEl) serialEl.value = eq.serial_number || '';
            const sizeEl = document.getElementById('eq_size');
            if (sizeEl) sizeEl.value = eq.size || '';
            const proofs = Array.isArray(eq.proofs) && eq.proofs.length > 0
                ? eq.proofs
                : (eq.proof_path ? [{ proof_id: null, file_path: eq.proof_path, file_name: eq.proof_name || 'Attachment' }] : []);
            renderExistingEquipmentProofs(eq.equipment_id, proofs);
        } else {
            document.getElementById('modalTitle').innerText = 'Add New Equipment';
            form.reset();
            document.getElementById('eq_id').value = '';
            renderExistingEquipmentProofs(0, []);
        }
    }
};

window.openQrModal = function(eq) {
    if (!['admin', 'staff'].includes(getCurrentUserRole())) return;

    const modal = document.getElementById('qrModal');
    const preview = document.getElementById('qrCodePreviewContainer');
    if (!modal || !preview || !eq || !eq.qr_token) return;

    const qrUrl = `${window.location.origin}/qr/equipment/${eq.qr_token}`;
    const metaParts = [`#EQ-${eq.equipment_id}`];
    if (eq.serial_number) metaParts.push(`Siri: ${eq.serial_number}`);
    if (eq.size) metaParts.push(`Size: ${eq.size}`);

    document.getElementById('qr_eq_name').innerText = eq.name;
    document.getElementById('qr_eq_meta').innerText = metaParts.join(' • ');
    document.getElementById('qr_eq_url').innerText = qrUrl;
    document.getElementById('qr_open_link').href = `/qr/equipment/${eq.qr_token}`;
    document.getElementById('qr_print_link').href = `/equipment-qr-tags?id=${eq.equipment_id}`;

    if (typeof qrcode === 'function') {
        const qr = qrcode(0, 'M');
        qr.addData(qrUrl);
        qr.make();
        preview.innerHTML = qr.createSvgTag(6, 2);
    } else {
        preview.innerHTML = '<span class="text-xs text-slate-500">QR preview unavailable</span>';
    }

    modal.classList.remove('hidden');
};

window.closeQrModal = function() {
    const modal = document.getElementById('qrModal');
    if (modal) modal.classList.add('hidden');
};

window.closeEquipmentModal = function() {
    const modal = document.getElementById('equipmentModal');
    if (modal) {
        modal.classList.add('hidden');
    }
};

window.deleteEquipment = async function(id) {
    if (confirm('Are you sure you want to delete this equipment?')) {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch('/api/inventory/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken }
            });
            const result = await response.json();
            if (result.status === 'success') {
                window.location.reload();
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error(error);
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const proofInput = document.getElementById('eq_proof');
    if (proofInput) {
        proofInput.addEventListener('change', () => {
            if (proofInput.files && proofInput.files.length > 0) {
                Array.from(proofInput.files).forEach(file => selectedEquipmentFiles.push(file));
                proofInput.value = '';
                renderSelectedEquipmentFilesPreview();
            }
        });
    }

    const equipmentForm = document.getElementById('equipmentForm');
    if (equipmentForm) {
        equipmentForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const id = document.getElementById('eq_id').value;
            const formData = new FormData();
            formData.append('name', document.getElementById('eq_name').value);
            formData.append('category', document.getElementById('eq_category').value);
            formData.append('status', document.getElementById('eq_status').value);
            formData.append('max_usage_limit', document.getElementById('eq_limit').value);
            formData.append('geographical_area', document.getElementById('eq_area').value);
            const serialEl = document.getElementById('eq_serial');
            if (serialEl) formData.append('serial_number', serialEl.value);
            const sizeEl = document.getElementById('eq_size');
            if (sizeEl) formData.append('size', sizeEl.value);

            selectedEquipmentFiles.forEach(file => {
                formData.append('proofs[]', file);
            });
            if (selectedEquipmentFiles.length === 0 && proofInput && proofInput.files && proofInput.files.length > 0) {
                Array.from(proofInput.files).forEach(file => formData.append('proofs[]', file));
            }

            const url = id ? '/api/inventory/' + id : '/api/inventory';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });
                
                const result = await response.json();
                if (result.status === 'success') {
                    window.location.reload();
                } else {
                    alert(result.message || 'Error saving equipment');
                }
            } catch (error) {
                console.error(error);
            }
        });
    }
});
// 6. Equipment Usage Page Handling
const usageTableBody = document.getElementById('usageTableBody');
const usageSearchInput = document.getElementById('usageSearchInput');
const clearUsageSearchBtn = document.getElementById('clearUsageSearchBtn');
let usageEquipmentData = [];
let currentUsageSortDirection = null; // null | 'asc' | 'desc'
let usageSearchQuery = '';

function matchesUsageSearch(eq, query) {
    if (!query) return true;
    const eqCode = `#eq-${eq.equipment_id}`;
    const haystack = [
        eq.name,
        eq.category,
        eq.serial_number,
        eq.size,
        eq.geographical_area,
        eq.status,
        eq.equipment_id,
        eqCode,
    ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();

    return haystack.includes(query);
}

function renderUsageTable() {
    if (!usageTableBody) return;

    if (usageEquipmentData.length === 0) {
        usageTableBody.innerHTML = '<tr><td colspan="6" class="px-6 py-5 text-center text-slate-500">No equipment found.</td></tr>';
        return;
    }

    const normalizedQuery = usageSearchQuery.trim().toLowerCase();
    let rows = usageEquipmentData.filter(eq => matchesUsageSearch(eq, normalizedQuery));

    if (rows.length === 0) {
        usageTableBody.innerHTML = '<tr><td colspan="6" class="px-6 py-5 text-center text-slate-500">No equipment matches your search.</td></tr>';
        return;
    }

    if (currentUsageSortDirection !== null) {
        const direction = currentUsageSortDirection === 'asc' ? 1 : -1;
        rows.sort((a, b) => {
            const diff = (Number(a.usage_count) || 0) - (Number(b.usage_count) || 0);
            if (diff !== 0) return diff * direction;
            const pctA = a.max_usage_limit > 0 ? a.usage_count / a.max_usage_limit : 0;
            const pctB = b.max_usage_limit > 0 ? b.usage_count / b.max_usage_limit : 0;
            return (pctA - pctB) * direction;
        });
    }

    let html = '';
    rows.forEach(eq => {
        const usagePercent = eq.max_usage_limit > 0
            ? Math.min(100, (eq.usage_count / eq.max_usage_limit) * 100)
            : 0;
        let barColor = 'bg-emerald-500';
        let statusBadge = '<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider rounded-full">Safe</span>';
        let actionButton = `<button onclick='openUsageModal(${JSON.stringify(eq)})' class="px-4 py-1.5 bg-white border border-outline-variant text-primary text-xs font-bold rounded-md hover:bg-primary hover:text-white transition-all shadow-sm">+ Log Usage</button>`;

        if (eq.status === 'Poor' || eq.status === 'Under Maintenance') {
            barColor = 'bg-red-500';
            statusBadge = `<span class="px-3 py-1 bg-error text-white text-[10px] font-black uppercase tracking-wider rounded-full">${escapeHtml(eq.status)}</span>`;
            actionButton = `<button onclick="window.location.href='/submit-request'" class="px-4 py-1.5 bg-white border border-error text-error text-xs font-bold rounded-md hover:bg-error hover:text-white transition-all shadow-sm">Request Maint.</button>`;
        } else if (usagePercent >= 80) {
            barColor = 'bg-amber-500';
        }

        const sizeMetaParts = [];
        if (eq.size) sizeMetaParts.push(`Size: ${eq.size}`);
        if ((eq.group_size || 1) > 1) sizeMetaParts.push(`Group Set (${eq.group_size} Pairs per scan)`);
        const sizeMeta = sizeMetaParts.join(' • ');
        const serialCell = eq.serial_number
            ? `<span class="font-mono text-xs font-bold text-emerald-950 bg-slate-100/80 px-2.5 py-1 rounded border border-slate-200/60">${escapeHtml(eq.serial_number)}</span>`
            : '<span class="text-xs text-slate-400">—</span>';

        html += `
        <tr class="hover:bg-slate-50/50 transition-colors">
            <td class="px-6 py-5 font-bold text-sm text-emerald-950">
                <div>${escapeHtml(eq.name)} (#EQ-${eq.equipment_id})</div>
                ${sizeMeta ? `<div class="text-xs font-medium text-slate-400 mt-0.5">${escapeHtml(sizeMeta)}</div>` : ''}
            </td>
            <td class="px-6 py-5">${serialCell}</td>
            <td class="px-6 py-5">
                <div class="w-full bg-surface-container-high rounded-full h-2.5 mt-1">
                    <div class="${barColor} h-2.5 rounded-full" style="width: ${usagePercent}%"></div>
                </div>
                <span class="text-xs text-slate-500 mt-1 block">${eq.usage_count} / ${eq.max_usage_limit}</span>
            </td>
            <td class="px-6 py-5 text-sm">${eq.max_usage_limit} Uses</td>
            <td class="px-6 py-5">${statusBadge}</td>
            <td class="px-6 py-5 text-right">${actionButton}</td>
        </tr>
        `;
    });
    usageTableBody.innerHTML = html;
}

function updateUsageSortIndicator() {
    const header = document.getElementById('sortCurrentUsageHeader');
    const btn = document.getElementById('sortCurrentUsageBtn');
    const icon = document.getElementById('sortCurrentUsageIcon');
    if (!header || !btn || !icon) return;

    const states = {
        asc: { aria: 'ascending', icon: 'arrow_upward', active: true },
        desc: { aria: 'descending', icon: 'arrow_downward', active: true },
        none: { aria: 'none', icon: 'swap_vert', active: false },
    };
    const state = states[currentUsageSortDirection ?? 'none'];

    header.setAttribute('aria-sort', state.aria);
    icon.textContent = state.icon;
    btn.classList.toggle('text-primary', state.active);
    btn.classList.toggle('text-on-surface-variant', !state.active);
    icon.classList.toggle('text-primary', state.active);
    icon.classList.toggle('text-slate-400', !state.active);
}

window.toggleUsageSort = function() {
    if (currentUsageSortDirection === null) {
        currentUsageSortDirection = 'asc';
    } else if (currentUsageSortDirection === 'asc') {
        currentUsageSortDirection = 'desc';
    } else {
        currentUsageSortDirection = null;
    }
    updateUsageSortIndicator();
    renderUsageTable();
};

window.clearUsageSearch = function() {
    usageSearchQuery = '';
    if (usageSearchInput) {
        usageSearchInput.value = '';
        usageSearchInput.focus();
    }
    if (clearUsageSearchBtn) {
        clearUsageSearchBtn.classList.add('hidden');
    }
    renderUsageTable();
};

if (usageSearchInput) {
    usageSearchInput.addEventListener('input', (e) => {
        usageSearchQuery = e.target.value;
        if (clearUsageSearchBtn) {
            clearUsageSearchBtn.classList.toggle('hidden', usageSearchQuery.trim() === '');
        }
        renderUsageTable();
    });
}

window.loadUsageHistory = async function() {
    const historyBody = document.getElementById('usageHistoryTableBody');
    if (!historyBody) return;

    const params = new URLSearchParams();
    const startVal = document.getElementById('usageHistStartDate')?.value;
    const endVal = document.getElementById('usageHistEndDate')?.value;
    const sourceVal = document.getElementById('usageHistSourceFilter')?.value;
    if (startVal) params.set('start_date', startVal);
    if (endVal) params.set('end_date', endVal);
    if (sourceVal && sourceVal !== 'all') params.set('source', sourceVal);

    try {
        const res = await fetch('/api/usage-logs?' + params.toString(), {
            headers: { 'Accept': 'application/json' }
        });
        const result = await res.json();
        if (result.status !== 'success') {
            historyBody.innerHTML = '<tr><td colspan="6" class="px-6 py-5 text-center text-slate-500 text-sm">Unable to load usage history.</td></tr>';
            return;
        }

        const logs = result.data || [];
        if (logs.length === 0) {
            historyBody.innerHTML = '<tr><td colspan="6" class="px-6 py-5 text-center text-slate-500 text-sm">No usage history records found for the selected filter.</td></tr>';
            return;
        }

        historyBody.innerHTML = logs.map(log => {
            const progHtml = log.program_name
                ? `<div class="font-semibold text-emerald-950">${escapeHtml(log.program_name)}</div><div class="text-[11px] text-slate-500">${escapeHtml(log.agency_name || '')}${log.participant_count ? ' • ' + log.participant_count + ' peserta' : ''}</div>`
                : '<span class="text-xs text-slate-400">—</span>';
            const srcBadge = log.source === 'qr_batch'
                ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-900 text-[10px] font-bold">QR Batch</span>'
                : (log.source === 'qr_direct'
                    ? '<span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-900 text-[10px] font-bold">QR Scan</span>'
                    : '<span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">Manual</span>');

            return `
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-6 py-4 text-xs font-mono font-bold text-slate-700">${escapeHtml(log.activity_date || 'N/A')}</td>
                    <td class="px-6 py-4 text-sm font-semibold text-emerald-950">${escapeHtml(log.equipment_name || '#EQ-' + log.equipment_id)}</td>
                    <td class="px-6 py-4 text-xs">${progHtml}</td>
                    <td class="px-6 py-4 text-xs font-bold text-primary">+${log.added_usage} ${log.added_usage === 1 ? 'use' : 'uses'}</td>
                    <td class="px-6 py-4">${srcBadge}</td>
                    <td class="px-6 py-4 text-xs text-slate-700">
                        <div class="font-semibold text-emerald-950">${escapeHtml(log.logged_by_display || log.logged_by_name || 'System')}</div>
                        ${log.logged_by_role ? `<span class="inline-block px-2 py-0.5 mt-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold uppercase">${escapeHtml(log.logged_by_role)}</span>` : ''}
                    </td>
                </tr>
            `;
        }).join('');
    } catch (err) {
        console.error('Error loading usage history:', err);
    }
};

if (usageTableBody) {
    fetch('/api/inventory')
        .then(res => res.json())
        .then(result => {
            if (result.status === 'success') {
                usageEquipmentData = result.data;
                renderUsageTable();
            }
        })
        .catch(err => console.error("Error fetching usage data:", err));
}

if (document.getElementById('usageHistoryTableBody')) {
    window.loadUsageHistory();
}

// Usage Modal Logic
window.openUsageModal = function(eq) {
    const modal = document.getElementById('usageModal');
    if (modal) {
        document.getElementById('usage_eq_id').value = eq.equipment_id;
        document.getElementById('usage_eq_name').innerText = eq.name + ' (#EQ-' + eq.equipment_id + ')';
        document.getElementById('usage_eq_current').innerText = 'Current Usage: ' + eq.usage_count + ' / ' + eq.max_usage_limit;
        document.getElementById('usage_add_amount').value = '';
        const dateEl = document.getElementById('usage_activity_date');
        if (dateEl && !dateEl.value) {
            dateEl.value = new Date().toISOString().slice(0, 10);
        }
        modal.classList.remove('hidden');
    }
};

window.closeUsageModal = function() {
    const modal = document.getElementById('usageModal');
    if (modal) {
        modal.classList.add('hidden');
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const usageForm = document.getElementById('usageForm');
    if (usageForm) {
        usageForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const id = document.getElementById('usage_eq_id').value;
            const added_amount = document.getElementById('usage_add_amount').value;
            const activity_date = document.getElementById('usage_activity_date')?.value || '';
            
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch('/api/inventory/' + id + '/usage', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ added_usage: added_amount, activity_date })
                });
                
                const result = await response.json();
                if (result.status === 'success') {
                    if (result.alert) {
                        alert("USAGE ALERT THRESHOLD EXCEEDED!\n\nThe equipment usage has exceeded its maximum limit. It has been automatically flagged for maintenance and an automated maintenance ticket has been generated.");
                    }
                    window.location.reload();
                } else {
                    alert(result.message || 'Error logging usage');
                }
            } catch (error) {
                console.error(error);
            }
        });
    }
});
// User Management Page Logic
const userTableBody = document.getElementById('userTableBody');
if (userTableBody) {
    fetch('/api/users')
        .then(res => res.json())
        .then(result => {
            if (result.status === 'success') {
                if (result.data.length === 0) {
                    userTableBody.innerHTML = '<tr><td colspan="5" class="px-6 py-5 text-center text-slate-500">No users found.</td></tr>';
                    return;
                }
                
                let html = '';
                result.data.forEach(u => {
                    html += `
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-5 font-bold text-sm text-emerald-950">${u.username}</td>
                        <td class="px-6 py-5 text-sm text-slate-500">${u.username}</td>
                        <td class="px-6 py-5"><span class="px-3 py-1 bg-surface-container-high text-on-surface text-[10px] font-black uppercase tracking-wider rounded-full">${u.role}</span></td>
                        <td class="px-6 py-5"><span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider rounded-full">Active</span></td>
                        <td class="px-6 py-5 text-right"><button onclick="deleteUser(${u.user_id})" class="px-4 py-1.5 bg-white border border-error text-error text-xs font-bold rounded-md hover:bg-error hover:text-white transition-all shadow-sm">Delete</button></td>
                    </tr>
                    `;
                });
                userTableBody.innerHTML = html;
            }
        })
        .catch(err => console.error("Error fetching users:", err));
}

window.openUserModal = function() {
    const modal = document.getElementById('addUserModal');
    if (modal) modal.classList.remove('hidden');
};

window.closeUserModal = function() {
    const modal = document.getElementById('addUserModal');
    if (modal) modal.classList.add('hidden');
};

document.addEventListener('DOMContentLoaded', () => {
    const addUserForm = document.getElementById('addUserForm');
    if (addUserForm) {
        addUserForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const username = document.getElementById('new_username').value;
            const password = document.getElementById('new_password').value;
            const role = document.getElementById('new_role').value;
            
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch('/api/users', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ username, password, role })
                });
                
                const result = await response.json();
                if (result.status === 'success') {
                    alert('User created successfully!');
                    window.location.reload();
                } else {
                    alert(result.message || 'Error creating user');
                }
            } catch (error) {
                console.error(error);
            }
        });
    }
});

window.deleteUser = async function(id) {
    if (!confirm("Are you sure you want to delete this user?")) return;
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const response = await fetch('/api/users/' + id, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            }
        });
        
        const result = await response.json();
        if (result.status === 'success') {
            window.location.reload();
        } else {
            alert(result.message || 'Error deleting user');
        }
    } catch (error) {
        console.error(error);
    }
};

// ==========================================
// 6. Technician Field & Maintenance Workflow
// ==========================================
let currentTechFilter = 'active';

function parseServerDate(dateStr) {
    if (!dateStr) return null;
    const raw = String(dateStr).trim();
    if (!raw) return null;

    if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(\.\d+)?$/.test(raw)) {
        const normalized = raw.replace(' ', 'T').replace(/(\.\d{3})\d+$/, '$1') + 'Z';
        return new Date(normalized);
    }

    return new Date(raw);
}

function getTimeAgo(dateStr) {
    const date = parseServerDate(dateStr);
    if (!date || Number.isNaN(date.getTime())) return 'Recently';
    const now = new Date();
    const diffMs = Math.max(0, now - date);
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMins / 60);
    const diffDays = Math.floor(diffHours / 24);

    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffHours < 24) return `${diffHours}h ago`;
    return `${diffDays}d ago`;
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

let currentTechSort = 'priority_desc';

window.changeTechnicianSort = function(sortVal) {
    currentTechSort = sortVal;
    if (cachedRequests && cachedRequests.length > 0) {
        renderTechnicianQueue(cachedRequests, currentTechFilter);
    }
};

window.loadTechnicianTasks = function(filter = 'active') {
    currentTechFilter = filter;
    const queueContainer = document.getElementById('technicianTaskQueue');
    if (!queueContainer) return;

    // Update active tab buttons style
    document.querySelectorAll('.tech-filter-btn').forEach(btn => {
        if (btn.getAttribute('data-filter') === filter) {
            btn.className = 'tech-filter-btn px-4 py-1.5 rounded-full bg-primary text-white text-xs font-bold shadow-sm transition-all';
        } else {
            btn.className = 'tech-filter-btn px-4 py-1.5 rounded-full bg-white text-xs font-bold text-on-surface-variant hover:bg-slate-100 shadow-sm border border-outline-variant/10 transition-all';
        }
    });

    fetch('/api/manage-requests', { cache: 'no-store', headers: { 'Accept': 'application/json' } })
        .then(res => res.json())
        .then(result => {
            if (result.status === 'success') {
                cachedRequests = result.data;
                renderTechnicianQueue(result.data, filter);
                updateTechnicianStats(result.data);
            }
        })
        .catch(err => {
            console.error('Error fetching technician requests:', err);
            queueContainer.innerHTML = '<div class="p-8 bg-surface-container-lowest rounded-xl text-center text-error font-medium">Failed to load active tasks. Please check your network connection.</div>';
        });
};

function updateTechnicianStats(requests) {
    const pending = requests.filter(r => r.status === 'Pending').length;
    const inProgress = requests.filter(r => r.status === 'In Progress' || r.status === 'Waiting for Parts').length;
    const completed = requests.filter(r => r.status === 'Completed' || r.status === 'Resolved').length;
    const active = pending + inProgress;
    const total = requests.length;
    const efficiency = total > 0 ? Math.round((completed / total) * 100) : 100;

    const elActive = document.getElementById('techActiveCount');
    if (elActive) elActive.innerText = String(active).padStart(2, '0');

    const elPending = document.getElementById('techPendingCount');
    if (elPending) elPending.innerText = pending;

    const elInProgress = document.getElementById('techInProgressCount');
    if (elInProgress) elInProgress.innerText = inProgress;

    const elEfficiency = document.getElementById('techEfficiencyRating');
    if (elEfficiency) elEfficiency.innerText = efficiency + '%';

    const elEfficiencyBar = document.getElementById('techEfficiencyBar');
    if (elEfficiencyBar) elEfficiencyBar.style.width = efficiency + '%';
}

function renderTechnicianQueue(requests, filter) {
    const queueContainer = document.getElementById('technicianTaskQueue');
    if (!queueContainer) return;

    let filtered = requests;
    if (filter === 'active') {
        filtered = requests.filter(r => r.status === 'Pending' || r.status === 'In Progress' || r.status === 'Waiting for Parts');
    } else if (filter === 'pending') {
        filtered = requests.filter(r => r.status === 'Pending');
    } else if (filter === 'in_progress') {
        filtered = requests.filter(r => r.status === 'In Progress');
    } else if (filter === 'waiting_for_parts') {
        filtered = requests.filter(r => r.status === 'Waiting for Parts');
    } else if (filter === 'completed') {
        filtered = requests.filter(r => r.status === 'Completed' || r.status === 'Resolved');
    }

    if (filtered.length === 0) {
        queueContainer.innerHTML = `
            <div class="bg-surface-container-lowest p-12 rounded-xl border border-surface-container-high/50 text-center">
                <span class="material-symbols-outlined text-5xl text-emerald-700/60 mb-3">task_alt</span>
                <h4 class="font-headline font-bold text-lg text-emerald-950">No tasks in this queue</h4>
                <p class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">All equipment in this category is running smoothly. Check other filters or wait for new field dispatches.</p>
            </div>
        `;
        return;
    }

    // Sort according to currentTechSort
    const priorityWeights = { 'critical': 4, 'high': 3, 'medium': 2, 'low': 1 };
    const statusWeights = { 'pending': 1, 'in progress': 2, 'waiting for parts': 3, 'completed': 4, 'resolved': 4 };
    filtered = [...filtered].sort((a, b) => {
        const pA = priorityWeights[(a.priority || 'medium').toLowerCase()] || 0;
        const pB = priorityWeights[(b.priority || 'medium').toLowerCase()] || 0;
        const sA = statusWeights[(a.status || '').toLowerCase()] || 99;
        const sB = statusWeights[(b.status || '').toLowerCase()] || 99;
        const dateA = parseServerDate(a.created_at)?.getTime() || 0;
        const dateB = parseServerDate(b.created_at)?.getTime() || 0;
        const idA = Number(a.request_id) || 0;
        const idB = Number(b.request_id) || 0;

        if (currentTechSort === 'priority_desc') {
            if (pB !== pA) return pB - pA;
            return dateB !== dateA ? dateB - dateA : idB - idA;
        } else if (currentTechSort === 'priority_asc') {
            if (pA !== pB) return pA - pB;
            return dateB !== dateA ? dateB - dateA : idB - idA;
        } else if (currentTechSort === 'date_asc') {
            return dateA !== dateB ? dateA - dateB : idA - idB;
        } else if (currentTechSort === 'status') {
            return sA !== sB ? sA - sB : (pB !== pA ? pB - pA : dateB - dateA);
        } else {
            return dateB !== dateA ? dateB - dateA : idB - idA;
        }
    });

    let html = '';
    filtered.forEach(req => {
        const timeAgo = getTimeAgo(req.created_at);
        let borderClass = 'border-secondary';
        let statusBadge = '';
        let icon = 'build';
        let iconBg = 'bg-secondary-fixed text-on-secondary-fixed';

        if (req.status === 'Pending') {
            borderClass = 'border-error';
            icon = 'warning';
            iconBg = 'bg-error-container text-on-error-container';
            statusBadge = '<span class="px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container text-[10px] font-black uppercase tracking-wider flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-error animate-pulse"></span>Pending Review</span>';
        } else if (req.status === 'In Progress') {
            borderClass = 'border-secondary';
            icon = 'engineering';
            iconBg = 'bg-secondary-fixed text-on-secondary-fixed';
            statusBadge = '<span class="px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-[10px] font-black uppercase tracking-wider flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-secondary animate-ping"></span>In Progress</span>';
        } else if (req.status === 'Waiting for Parts') {
            borderClass = 'border-tertiary';
            icon = 'inventory_2';
            iconBg = 'bg-amber-100 text-amber-900';
            statusBadge = '<span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-black uppercase tracking-wider flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>Waiting for Parts</span>';
        } else {
            borderClass = 'border-emerald-600';
            icon = 'verified';
            iconBg = 'bg-emerald-100 text-emerald-800';
            statusBadge = '<span class="px-2.5 py-0.5 rounded-full bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-primary"></span>Completed</span>';
        }

        if ((req.priority || '').toLowerCase() === 'critical') {
            borderClass = 'border-rose-600 ring-1 ring-rose-200';
        }

        icon = getEquipmentCategoryIcon(req.equipment_category, icon);

        let actionButtons = '';
        if (req.status === 'Pending') {
            actionButtons = `
                <button onclick="quickUpdateStatus(${req.request_id}, 'In Progress', this)" class="aurora-gradient text-white px-5 py-2.5 rounded-md font-bold text-xs shadow-md hover:scale-[1.02] active:scale-[0.98] transition-all whitespace-nowrap flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">play_arrow</span>
                    <span>Start Repair</span>
                </button>
                <button onclick="openMaintainModal(${req.request_id})" class="bg-surface-container text-on-surface-variant hover:bg-surface-container-high px-4 py-2.5 rounded-md font-bold text-xs transition-colors flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-base">edit_note</span>
                    <span>Maintain Ticket</span>
                </button>
            `;
        } else if (req.status === 'In Progress') {
            actionButtons = `
                <button onclick="openMaintainModal(${req.request_id}, 'Completed')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-md font-bold text-xs shadow-md hover:scale-[1.02] active:scale-[0.98] transition-all whitespace-nowrap flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>Complete & Certify</span>
                </button>
                <button onclick="quickUpdateStatus(${req.request_id}, 'Waiting for Parts', this)" class="bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 px-4 py-2.5 rounded-md font-bold text-xs transition-colors flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-sm">inventory_2</span>
                    <span>Waiting for Parts</span>
                </button>
                <button onclick="openMaintainModal(${req.request_id})" class="bg-surface-container text-on-surface-variant hover:bg-surface-container-high px-3 py-2 rounded-md font-bold text-xs transition-colors flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-sm">edit</span>
                    <span>Log Work</span>
                </button>
            `;
        } else if (req.status === 'Waiting for Parts') {
            actionButtons = `
                <button onclick="quickUpdateStatus(${req.request_id}, 'In Progress', this)" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-md font-bold text-xs shadow-md hover:scale-[1.02] active:scale-[0.98] transition-all whitespace-nowrap flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">play_arrow</span>
                    <span>Parts Arrived / Resume</span>
                </button>
                <button onclick="openMaintainModal(${req.request_id})" class="bg-surface-container text-on-surface-variant hover:bg-surface-container-high px-4 py-2.5 rounded-md font-bold text-xs transition-colors flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-base">edit_note</span>
                    <span>Maintain</span>
                </button>
            `;
        } else {
            actionButtons = `
                <div class="px-3 py-1.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-xs font-bold flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-sm">verified</span>
                    <span>Certified Good</span>
                </div>
                <button onclick="openMaintainModal(${req.request_id})" class="bg-surface-container text-on-surface-variant hover:bg-surface-container-high px-3 py-2 rounded-md font-bold text-xs transition-colors flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-sm">visibility</span>
                    <span>View / Edit Record</span>
                </button>
            `;
        }

        let techNotesHtml = '';
        if (req.technician_notes) {
            techNotesHtml = `
                <div class="bg-slate-50 p-3 rounded-lg border border-slate-200/60 mt-3 text-xs">
                    <div class="flex items-center justify-between text-slate-500 font-bold mb-1">
                        <span class="flex items-center gap-1 text-emerald-900"><span class="material-symbols-outlined text-sm">engineering</span> Technician Log:</span>
                        ${req.technician_name ? `<span class="text-[10px] uppercase font-mono">By: ${escapeHtml(req.technician_name)}</span>` : ''}
                    </div>
                    <p class="text-slate-700 italic">${escapeHtml(req.technician_notes)}</p>
                </div>
            `;
        }

        html += `
            <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-l-4 ${borderClass} flex flex-col lg:flex-row lg:items-center justify-between gap-6 group hover:translate-x-1 transition-transform border border-surface-container-high/40">
                <div class="flex items-start gap-5">
                    <div class="w-14 h-14 rounded-xl ${iconBg} flex items-center justify-center shrink-0 shadow-sm">
                        <span class="material-symbols-outlined text-2xl">${icon}</span>
                    </div>
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            ${statusBadge}
                            ${window.getPriorityBadge ? window.getPriorityBadge(req.priority) : ''}
                            <span class="text-xs font-bold text-slate-400 font-mono">#REQ-${String(req.request_id).padStart(4, '0')}</span>
                            <span class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">${escapeHtml(req.equipment_category || 'General')}</span>
                        </div>
                        <h4 class="font-headline text-lg font-bold text-emerald-950">${escapeHtml(req.equipment_name || 'Equipment Asset')}</h4>
                        <div class="flex flex-wrap items-center gap-4 mt-1.5 text-xs text-on-surface-variant font-medium">
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-sm text-slate-400">location_on</span>${escapeHtml(req.geographical_area || 'Facility')}</span>
                            <span class="flex items-center gap-1 text-slate-400"><span class="material-symbols-outlined text-sm">schedule</span>${timeAgo}</span>
                            ${req.submitted_by_name ? `<span class="flex items-center gap-1 text-slate-400"><span class="material-symbols-outlined text-sm">person</span>Reported by: ${escapeHtml(req.submitted_by_name)}</span>` : ''}
                        </div>
                        <p class="text-sm text-slate-600 mt-2.5 max-w-xl leading-relaxed">${escapeHtml(req.description)}</p>
                        ${techNotesHtml}
                    </div>
                </div>
                <div class="flex flex-col gap-2 min-w-[170px] shrink-0 pt-4 lg:pt-0 border-t lg:border-t-0 border-surface-container-high">
                    ${actionButtons}
                </div>
            </div>
        `;
    });

    queueContainer.innerHTML = html;
}

window.openMaintainModal = function(requestId, suggestedStatus = null) {
    if (getCurrentUserRole() !== 'technician') return;

    const modal = document.getElementById('maintainRequestModal');
    if (!modal) return;

    const req = cachedRequests.find(r => r.request_id == requestId);
    if (!req) {
        fetch('/api/manage-requests')
            .then(res => res.json())
            .then(result => {
                if (result.status === 'success') {
                    cachedRequests = result.data;
                    const found = cachedRequests.find(r => r.request_id == requestId);
                    if (found) populateAndShowMaintainModal(found, suggestedStatus);
                }
            });
        return;
    }
    populateAndShowMaintainModal(req, suggestedStatus);
};

function populateAndShowMaintainModal(req, suggestedStatus) {
    const modal = document.getElementById('maintainRequestModal');
    if (!modal) return;

    document.getElementById('maint_request_id').value = req.request_id;
    document.getElementById('maintModalTitle').innerText = `Maintain Request #REQ-${String(req.request_id).padStart(4, '0')}`;
    document.getElementById('maint_eq_name').innerText = req.equipment_name || 'Equipment Asset';
    document.getElementById('maint_eq_category').innerText = req.equipment_category || 'General';
    document.getElementById('maint_eq_location').innerText = req.geographical_area || 'Facility Area';
    document.getElementById('maint_current_status_badge').innerText = req.status;
    document.getElementById('maint_description').innerText = req.description;
    
    const statusSelect = document.getElementById('maint_status');
    if (suggestedStatus) {
        statusSelect.value = suggestedStatus;
    } else {
        statusSelect.value = req.status;
    }

    const prioritySelect = document.getElementById('maint_priority');
    if (prioritySelect) {
        prioritySelect.value = req.priority || 'Medium';
    }

    document.getElementById('maint_notes').value = req.technician_notes || '';

    const maintProofInput = document.getElementById('maint_proof');
    if (maintProofInput) maintProofInput.value = '';
    renderProofLink('maint_existing_proof', req.proof_path, req.proof_name, 'Uploaded report/proof:');

    modal.classList.remove('hidden');
}

window.closeMaintainModal = function() {
    const modal = document.getElementById('maintainRequestModal');
    if (modal) modal.classList.add('hidden');
};

function showTechActionBanner(message, isError = false) {
    const queueContainer = document.getElementById('technicianTaskQueue');
    if (!queueContainer || !queueContainer.parentElement) return;

    let banner = document.getElementById('techActionFeedbackBanner');
    if (!banner) {
        banner = document.createElement('div');
        banner.id = 'techActionFeedbackBanner';
        queueContainer.parentElement.insertBefore(banner, queueContainer);
    }

    banner.className = isError
        ? 'rounded-xl p-3.5 text-xs font-bold bg-error-container text-on-error-container border border-error/30 flex items-center justify-between gap-2 shadow-xs'
        : 'rounded-xl p-3.5 text-xs font-bold bg-primary-fixed text-on-primary-fixed border border-primary/20 flex items-center justify-between gap-2 shadow-xs';
    banner.innerHTML = `<span>${escapeHtml(message)}</span><button type="button" onclick="this.parentElement.classList.add('hidden')" class="opacity-70 hover:opacity-100">&times;</button>`;
    banner.classList.remove('hidden');
}

window.quickUpdateStatus = async function(requestId, newStatus, btnEl = null) {
    const originalHtml = btnEl ? btnEl.innerHTML : null;
    if (btnEl) {
        btnEl.disabled = true;
        btnEl.classList.add('opacity-75', 'cursor-wait');
        btnEl.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">refresh</span><span>Updating...</span>';
    }

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(`/api/requests/${requestId}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ status: newStatus })
        });
        const result = await res.json();
        if (result.status === 'success') {
            const reqCode = 'REQ-' + String(requestId).padStart(4, '0');
            showTechActionBanner(`${reqCode} updated to "${newStatus}".`);
            if (window.loadTechnicianTasks) window.loadTechnicianTasks(currentTechFilter);
            if (window.loadRequestsTable) window.loadRequestsTable();
            if (window.refreshNotificationBadge) window.refreshNotificationBadge();
        } else {
            showTechActionBanner(result.message || 'Error updating status.', true);
            alert(result.message || 'Error updating status');
        }
    } catch (err) {
        console.error('Failed quick update:', err);
        showTechActionBanner('Network or server error while updating status.', true);
        alert('Failed to update ticket status. Please check your connection or login session.');
    } finally {
        if (btnEl && document.body.contains(btnEl) && originalHtml !== null) {
            btnEl.disabled = false;
            btnEl.classList.remove('opacity-75', 'cursor-wait');
            btnEl.innerHTML = originalHtml;
        }
    }
};

let cachedHistory = [];
let currentHistorySort = 'time_desc';

window.sortMaintenanceHistory = function(sortVal) {
    currentHistorySort = sortVal || 'time_desc';
    renderMaintenanceHistory();
};

function renderMaintenanceHistory() {
    const tbody = document.getElementById('historyTableBody');
    if (!tbody) return;

    if (!cachedHistory || cachedHistory.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-8 text-center text-slate-500 font-medium">No completed maintenance records yet. Resolved tickets will be logged here automatically.</td></tr>';
        return;
    }

    const sorted = [...cachedHistory].sort((a, b) => {
        const tA = parseServerDate(a.completed_at || a.created_at)?.getTime() || 0;
        const tB = parseServerDate(b.completed_at || b.created_at)?.getTime() || 0;
        const idA = Number(a.request_id) || 0;
        const idB = Number(b.request_id) || 0;

        if (currentHistorySort === 'time_asc') {
            return tA !== tB ? tA - tB : idA - idB;
        }
        return tB !== tA ? tB - tA : idB - idA;
    });

    let html = '';
    sorted.forEach(item => {
        const completedObj = parseServerDate(item.completed_at);
        const date = completedObj ? completedObj.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : 'Recently';
        const time = completedObj ? completedObj.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }) : '';
        html += `
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-5 font-bold text-sm text-emerald-950 font-mono">#REQ-${String(item.request_id).padStart(4, '0')}</td>
                <td class="px-6 py-5">
                    <div class="flex flex-col">
                        <span class="text-sm font-bold text-slate-800">${escapeHtml(item.equipment_name || 'Equipment')}</span>
                        <span class="text-xs text-slate-400 flex items-center gap-1 mt-0.5"><span class="material-symbols-outlined text-[12px]">location_on</span>${escapeHtml(item.geographical_area || 'Facility')}</span>
                    </div>
                </td>
                <td class="px-6 py-5">
                    <span class="text-xs font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded border border-slate-200">${escapeHtml(item.equipment_category || 'General')}</span>
                </td>
                <td class="px-6 py-5 text-sm text-slate-600 font-medium">
                    <div>${date}</div>
                    ${time ? `<div class="text-[11px] text-slate-400">${time}</div>` : ''}
                </td>
                <td class="px-6 py-5">
                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-800 rounded font-semibold text-xs border border-emerald-200/60 inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">engineering</span>
                        ${escapeHtml(item.technician_username || 'Lead Technician')}
                    </span>
                </td>
                <td class="px-6 py-5 text-right">
                    <button onclick="viewHistoryLog('${escapeHtml(item.equipment_name)}', '${escapeHtml(item.technician_notes || 'Routine maintenance and inspection completed. All operating specifications certified.')}', '${escapeHtml(item.technician_username || 'Lead Technician')}', '${date}', '${escapeHtml(item.equipment_category)}', '${escapeHtml(item.geographical_area)}', '${escapeHtml(item.proof_path || '')}', '${escapeHtml(item.proof_name || '')}')" class="text-emerald-700 hover:text-emerald-900 font-bold text-xs hover:underline inline-flex items-center gap-1 ml-auto">
                        <span class="material-symbols-outlined text-[14px]">article</span> View Certification
                    </button>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
}

window.loadMaintenanceHistory = function() {
    const tbody = document.getElementById('historyTableBody');
    if (!tbody) return;

    fetch('/api/maintenance-history')
        .then(res => res.json())
        .then(result => {
            if (result.status === 'success') {
                cachedHistory = result.data || [];
                renderMaintenanceHistory();
            }
        })
        .catch(err => console.error('Error fetching history:', err));
};

window.viewHistoryLog = function(name, notes, certifier, date, category, location, proofPath = '', proofName = '') {
    const modal = document.getElementById('historyLogModal');
    if (!modal) {
        alert(`Maintenance Certification Log for ${name}:\n\n${notes}`);
        return;
    }
    document.getElementById('histLogEquipment').innerText = name;
    document.getElementById('histLogNotes').innerText = notes;
    document.getElementById('histLogCategory').innerText = category || 'General';
    document.getElementById('histLogLocation').innerText = location || 'Facility Area';
    document.getElementById('histLogCertifier').innerText = `Certified by ${certifier}`;
    document.getElementById('histLogDate').innerText = date;

    const proofContainer = document.getElementById('histLogProofContainer');
    const proofLink = document.getElementById('histLogProofLink');
    const proofNameEl = document.getElementById('histLogProofName');
    if (proofContainer && proofLink && proofNameEl) {
        if (proofPath) {
            proofLink.href = '/uploads/' + proofPath;
            proofNameEl.innerText = proofName || 'View Maintenance Proof';
            proofContainer.classList.remove('hidden');
        } else {
            proofContainer.classList.add('hidden');
        }
    }

    modal.classList.remove('hidden');
};

window.closeHistoryLogModal = function() {
    const modal = document.getElementById('historyLogModal');
    if (modal) modal.classList.add('hidden');
};

// Form submit handler for Maintain Request Modal
document.addEventListener('DOMContentLoaded', () => {
    const maintForm = document.getElementById('maintainForm');
    if (maintForm) {
        maintForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const requestId = document.getElementById('maint_request_id').value;
            const status = document.getElementById('maint_status').value;
            const priority = document.getElementById('maint_priority')?.value || 'Medium';
            const technician_notes = document.getElementById('maint_notes').value;
            const btn = document.getElementById('maintSubmitBtn');

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">refresh</span> Saving...';
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const formData = new FormData();
                formData.append('status', status);
                formData.append('priority', priority);
                formData.append('technician_notes', technician_notes);

                const maintProofInput = document.getElementById('maint_proof');
                if (maintProofInput && maintProofInput.files && maintProofInput.files[0]) {
                    formData.append('proof', maintProofInput.files[0]);
                }

                const response = await fetch(`/api/requests/${requestId}/status`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });

                const result = await response.json();
                if (result.status === 'success') {
                    closeMaintainModal();
                    if (window.loadTechnicianTasks) window.loadTechnicianTasks(currentTechFilter);
                    if (window.loadRequestsTable) window.loadRequestsTable();
                    if (window.loadMaintenanceHistory) window.loadMaintenanceHistory();
                } else {
                    alert(result.message || 'Failed to update maintenance record');
                }
            } catch (err) {
                console.error(err);
                alert('Connection error occurred while saving maintenance record.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<span class="material-symbols-outlined text-sm">save</span> Save Maintenance Record';
                }
            }
        });
    }

    // Auto-init on technician page
    if (document.getElementById('technicianTaskQueue')) {
        window.loadTechnicianTasks('active');
    }

    // Auto-init on history page
    if (document.getElementById('historyTableBody')) {
        window.loadMaintenanceHistory();
    }

    // Auto-init Notification Badge & Notification Center
    if (getCurrentUserRole()) {
        window.refreshNotificationBadge();
        setInterval(() => {
            window.refreshNotificationBadge();
            if (document.getElementById('notificationsContainer')) {
                window.loadNotifications(currentNotiFilter);
            }
        }, 5000);
    }

    if (document.getElementById('notificationsContainer')) {
        window.loadNotifications('all');
    }
});

// ==========================================
// 7. Notification Center & Unread Badge
// ==========================================
let currentNotiFilter = 'all';
let currentNotiSort = 'time_desc';
let cachedNotifications = [];

window.sortNotifications = function(sortVal) {
    currentNotiSort = sortVal || 'time_desc';
    renderNotifications();
};

function renderNotifications() {
    const container = document.getElementById('notificationsContainer');
    if (!container) return;

    if (!cachedNotifications || cachedNotifications.length === 0) {
        container.innerHTML = `
            <div class="bg-surface-container-lowest p-12 rounded-xl border border-surface-container-high text-center">
                <span class="material-symbols-outlined text-5xl text-emerald-700/50 mb-3">notifications_off</span>
                <h4 class="font-headline font-bold text-lg text-emerald-950">${currentNotiFilter === 'unread' ? 'No unread notifications' : 'No notifications yet'}</h4>
                <p class="text-sm text-slate-500 mt-1">${currentNotiFilter === 'unread' ? 'You are all caught up!' : 'Alerts for usage thresholds, new maintenance tickets, and repair updates will appear here.'}</p>
            </div>
        `;
        return;
    }

    const sorted = [...cachedNotifications].sort((a, b) => {
        const tA = parseServerDate(a.created_at)?.getTime() || 0;
        const tB = parseServerDate(b.created_at)?.getTime() || 0;
        const idA = Number(a.notification_id) || 0;
        const idB = Number(b.notification_id) || 0;

        if (currentNotiSort === 'time_asc') {
            return tA !== tB ? tA - tB : idA - idB;
        }
        return tB !== tA ? tB - tA : idB - idA;
    });

    container.innerHTML = sorted.map(item => {
        const severity = (item.severity || 'info').toLowerCase();
        let cardTheme = 'bg-blue-50/70 border-l-4 border-blue-500';
        let iconName = 'notifications';
        let iconColor = 'text-blue-600';

        if (severity === 'critical') {
            cardTheme = 'bg-red-50/80 border-l-4 border-red-500';
            iconName = 'warning';
            iconColor = 'text-red-600';
        } else if (severity === 'warning') {
            cardTheme = 'bg-amber-50/80 border-l-4 border-amber-500';
            iconName = 'assignment_late';
            iconColor = 'text-amber-600';
        } else if (severity === 'success') {
            cardTheme = 'bg-emerald-50/80 border-l-4 border-emerald-600';
            iconName = 'task_alt';
            iconColor = 'text-emerald-700';
        }

        if (item.type === 'broadcast') {
            iconName = 'campaign';
        }

        const isUnread = !item.is_read;
        const timeAgo = getTimeAgo(item.created_at);
        const safeLink = item.link ? escapeHtml(item.link) : '';

        return `
            <div class="p-5 ${cardTheme} ${isUnread ? 'ring-1 ring-primary/15 shadow-sm' : 'opacity-75'} rounded-r-xl flex flex-col sm:flex-row sm:items-start justify-between gap-4 transition-all">
                <div class="flex items-start gap-4">
                    <span class="material-symbols-outlined ${iconColor} mt-0.5 shrink-0">${iconName}</span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            ${isUnread ? '<span class="w-2 h-2 rounded-full bg-error shrink-0" title="Unread"></span>' : ''}
                            <h4 class="font-bold text-slate-900 text-base">${escapeHtml(item.title)}</h4>
                        </div>
                        <p class="text-sm text-slate-700 mt-1 leading-relaxed">${escapeHtml(item.message)}</p>
                        <span class="text-xs text-slate-500 font-semibold mt-2 block">${timeAgo}</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                    ${safeLink ? `<button type="button" onclick="openNotificationLink(${item.notification_id}, '${safeLink}', ${isUnread ? 'true' : 'false'})" class="px-3 py-1.5 bg-white border border-outline-variant/50 text-primary text-xs font-bold rounded-md hover:bg-primary hover:text-white transition-all shadow-xs">View</button>` : ''}
                    ${isUnread ? `<button type="button" onclick="markNotificationRead(${item.notification_id})" class="px-3 py-1.5 bg-white/80 border border-slate-200 text-slate-600 text-xs font-bold rounded-md hover:bg-slate-100 transition-all">Mark Read</button>` : '<span class="text-[11px] font-bold text-slate-400 px-2">Read</span>'}
                </div>
            </div>
        `;
    }).join('');
}

function updateUnreadBadgeUI(count) {
    const num = Number(count) || 0;
    const text = num > 99 ? '99+' : String(num);

    const navBadge = document.getElementById('navNotificationBadge');
    if (navBadge) {
        navBadge.textContent = text;
        navBadge.classList.toggle('hidden', num <= 0);
    }

    const sidebarBadge = document.getElementById('sidebarNotificationBadge');
    if (sidebarBadge) {
        sidebarBadge.textContent = text;
        sidebarBadge.classList.toggle('hidden', num <= 0);
    }

    const pageUnreadBadge = document.getElementById('notiPageUnreadCount');
    if (pageUnreadBadge) {
        pageUnreadBadge.textContent = String(num);
    }
}

window.refreshNotificationBadge = async function() {
    if (!getCurrentUserRole()) return;

    try {
        const res = await fetch('/api/notifications/unread-count', {
            headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) return;
        const result = await res.json();
        if (result.status === 'success') {
            updateUnreadBadgeUI(result.unread_count);
        }
    } catch (err) {
        console.error('Error refreshing notification badge:', err);
    }
};

window.loadNotifications = async function(filter = 'all') {
    currentNotiFilter = filter;
    const container = document.getElementById('notificationsContainer');
    if (!container) return;

    document.querySelectorAll('.noti-filter-btn').forEach(btn => {
        const isSelected = btn.getAttribute('data-noti-filter') === filter;
        if (isSelected) {
            btn.className = 'noti-filter-btn px-4 py-1.5 rounded-md text-xs font-bold bg-primary text-white shadow-sm transition-all inline-flex items-center gap-1.5';
        } else {
            btn.className = 'noti-filter-btn px-4 py-1.5 rounded-md text-xs font-bold text-on-surface-variant hover:text-primary transition-all inline-flex items-center gap-1.5';
        }
    });

    try {
        const res = await fetch('/api/notifications?filter=' + encodeURIComponent(filter), {
            headers: { 'Accept': 'application/json' }
        });
        const result = await res.json();
        if (result.status !== 'success') {
            container.innerHTML = '<div class="bg-surface-container-lowest p-8 rounded-xl border border-error/20 text-center text-error text-sm font-medium">Unable to load notifications.</div>';
            return;
        }

        updateUnreadBadgeUI(result.unread_count);
        cachedNotifications = result.data || [];
        renderNotifications();
    } catch (err) {
        console.error('Error loading notifications:', err);
        container.innerHTML = '<div class="bg-surface-container-lowest p-8 rounded-xl border border-error/20 text-center text-error text-sm font-medium">Error loading notifications.</div>';
    }
};

window.markNotificationRead = async function(id) {
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(`/api/notifications/${id}/read`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
        });
        const result = await res.json();
        if (result.status === 'success') {
            updateUnreadBadgeUI(result.unread_count);
            window.loadNotifications(currentNotiFilter);
        }
    } catch (err) {
        console.error('Error marking notification read:', err);
    }
};

window.openNotificationLink = async function(id, link, isUnread) {
    if (isUnread) {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            await fetch(`/api/notifications/${id}/read`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
        } catch (err) {
            console.error(err);
        }
    }
    window.location.href = link;
};

window.markAllNotificationsRead = async function() {
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/api/notifications/read-all', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
        });
        const result = await res.json();
        if (result.status === 'success') {
            updateUnreadBadgeUI(0);
            window.loadNotifications(currentNotiFilter);
        }
    } catch (err) {
        console.error('Error marking all notifications read:', err);
    }
};
