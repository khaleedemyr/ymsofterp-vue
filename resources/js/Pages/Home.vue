<script setup>
import { ref, computed, onMounted, watch, nextTick, onBeforeUnmount, Teleport } from 'vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import AnalogClock from '@/Components/AnalogClock.vue';
import CalendarWidget from '@/Components/CalendarWidget.vue';
import NotesWidget from '@/Components/NotesWidget.vue';
import BirthdayWidget from '@/Components/BirthdayWidget.vue';
import WeatherIcon from '@/Components/WeatherIcon.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import AnnouncementList from '@/Components/AnnouncementList.vue';
import FoodPaymentApprovalCard from '@/Components/FoodPaymentApprovalCard.vue';
import NonFoodPaymentApprovalCard from '@/Components/NonFoodPaymentApprovalCard.vue';
import PRFoodApprovalCard from '@/Components/PRFoodApprovalCard.vue';
import POFoodApprovalCard from '@/Components/POFoodApprovalCard.vue';
import ROKhususApprovalCard from '@/Components/ROKhususApprovalCard.vue';
import EmployeeResignationApprovalCard from '@/Components/EmployeeResignationApprovalCard.vue';
import CctvAccessRequestApprovalCard from '@/Components/CctvAccessRequestApprovalCard.vue';
import SopDevelopmentCompletionApprovalCard from '@/Components/SopDevelopmentCompletionApprovalCard.vue';
import OvertimeSubmissionApprovalCard from '@/Components/OvertimeSubmissionApprovalCard.vue';
import AssetModuleApprovalModal from '@/Components/AssetModuleApprovalModal.vue';
import JustAcademyHomeSchedulesCard from '@/Components/JustAcademy/JustAcademyHomeSchedulesCard.vue';
import RegionalVisitTargetCard from '@/Components/RegionalVisitTargetCard.vue';
import CvccRegionalCapaCard from '@/Components/CvccRegionalCapaCard.vue';
import CapaVerificationCard from '@/Components/CapaVerificationCard.vue';
import Qa2CapApprovalModal from '@/Components/Qa2CapApprovalModal.vue';
import PurchaseRequisitionCommentSection from '@/Components/PurchaseRequisitionCommentSection.vue';
import VueEasyLightbox from 'vue-easy-lightbox';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import Swal from 'sweetalert2';
import { parseRupiahInput, formatKasbonAmountForInput } from '@/utils/parseRupiahInput.js';

const page = usePage();
const user = page.props.auth?.user || {};

/** 309 = HR Generalist, 153 = GM HR — boleh approve HRD (izin/cuti + koreksi absensi) */
const HR_APPROVER_JABATAN_IDS = [309, 153];
const SUPERADMIN_ROLE_ID = '5af56935b011a';
function isSuperadminUser() {
    return user.id_role === SUPERADMIN_ROLE_ID;
}
function canAccessHrdApprovals() {
    const jabatanId = Number(user.id_jabatan);
    return isSuperadminUser()
        || HR_APPROVER_JABATAN_IDS.includes(jabatanId)
        || user.can_access_hrd_approvals === true;
}

const { t, locale } = useI18n();

const greeting = ref('');
const time = ref(new Date());
const weather = ref({ temp: '', desc: '', icon: '', city: '', code: '' });
const isNight = ref(false);
const quote = ref({ text: '', author: '' });
const loadingQuote = ref(true);

// Approval notifications
const pendingApprovals = ref([]);
const loadingApprovals = ref(false);
const showApprovalModal = ref(false);
const selectedApproval = ref(null);

// Purchase Requisition approvals
const pendingPrApprovals = ref([]);
const loadingPrApprovals = ref(false);
const showPrApprovalModal = ref(false);
const selectedPrApproval = ref(null);
const prApprovalBudgetInfo = ref(null);
const prModeSpecificData = ref(null);
/** PR kasbon — approver isi bebas (angka); pengaju tetap pakai pilihan di halaman Create/Edit PR */
const prApprovalKasbonAmountInput = ref('');
const prApprovalKasbonTerminInput = ref('');
/** Nilai saat modal dibuka — patch ke server hanya jika approver mengubah */
const prApprovalKasbonAmountOriginal = ref(null);
const prApprovalKasbonTerminOriginal = ref(null);
const selectedPrApprovals = ref(new Set()); // For multi-select
const isSelectingPrApprovals = ref(false); // Toggle select mode
const showLightbox = ref(false);
const lightboxImage = ref(null);
const lightboxType = ref('pr'); // 'pr' or 'po'

// WFH Request approvals
const pendingWfhApprovals = ref([]);
const loadingWfhApprovals = ref(false);
const showWfhApprovalModal = ref(false);
const selectedWfhApproval = ref(null);
const selectedWfhApprovals = ref(new Set());
const pendingMarcommApprovals = ref([]);
const loadingMarcommApprovals = ref(false);
const showMarcommApprovalModal = ref(false);
const selectedMarcommApproval = ref(null);
const showAllMarcommModal = ref(false);
const pendingContentPlanApprovals = ref([]);
const pendingSalesLeadReoApprovals = ref([]);
const loadingSalesLeadReoApprovals = ref(false);
const selectedSalesLeadReoApproval = ref(null);
const showSalesLeadReoApprovalModal = ref(false);
const showAllSalesLeadReoModal = ref(false);
const loadingContentPlanApprovals = ref(false);
const showContentPlanApprovalModal = ref(false);
const selectedContentPlanApproval = ref(null);
const showAllContentPlanModal = ref(false);
const isSelectingWfhApprovals = ref(false);
const showAllWfhModal = ref(false);

// Purchase Order Ops approvals
const pendingPoOpsApprovals = ref([]);
const loadingPoOpsApprovals = ref(false);
const showPoOpsApprovalModal = ref(false);
const selectedPoOpsApproval = ref(null);
const selectedPoOpsApprovals = ref(new Set()); // For multi-select
const isSelectingPoOpsApprovals = ref(false); // Toggle select mode

// Category Cost Outlet approvals
const pendingCategoryCostApprovals = ref([]);
const loadingCategoryCostApprovals = ref(false);
const showCategoryCostApprovalModal = ref(false);
const selectedCategoryCostApproval = ref(null);
const categoryCostApprovalRejectionReason = ref('');
const selectedCategoryCostApprovals = ref(new Set()); // For multi-select
const isSelectingCategoryCostApprovals = ref(false); // Toggle select mode

// All Category Cost Modal
const showAllCategoryCostModal = ref(false);
const allCategoryCostApprovals = ref([]);
const loadingAllCategoryCost = ref(false);
const categoryCostSearchQuery = ref('');
const categoryCostTypeFilter = ref('');
const categoryCostDateFilter = ref('');
const categoryCostSortBy = ref('newest');

// Outlet Stock Adjustment approvals
const pendingStockAdjustmentApprovals = ref([]);
const selectedStockAdjustmentApprovals = ref(new Set()); // For multi-select
const isSelectingStockAdjustmentApprovals = ref(false); // Toggle select mode

// Contra Bon approvals
const pendingContraBonApprovals = ref([]);
const loadingContraBonApprovals = ref(false);
const showContraBonApprovalModal = ref(false);
const selectedContraBonApproval = ref(null);
const selectedContraBonApprovals = ref(new Set()); // For multi-select
const isSelectingContraBonApprovals = ref(false); // Toggle select mode

// All Contra Bon Modal
const showAllContraBonModal = ref(false);
const allContraBonApprovals = ref([]);
const loadingAllContraBon = ref(false);
const contraBonSearchQuery = ref('');
const contraBonStatusFilter = ref(''); // '', 'draft', 'approved', 'rejected'
const contraBonDateFilter = ref(''); // '', 'today', 'week', 'month'
const contraBonSourceTypeFilter = ref(''); // '', 'purchase_order', 'retail_food', 'warehouse_retail_food'
const contraBonApprovalLevelFilter = ref(''); // '', 'finance_manager', 'gm_finance'
const contraBonSortBy = ref('newest'); // 'newest', 'oldest', 'number', 'amount'
const contraBonCurrentPage = ref(1);
const contraBonPerPage = ref(10);
// Multi-select for All Contra Bon Modal
const isSelectingAllContraBon = ref(false);
const selectedAllContraBonApprovals = ref(new Set());
const loadingStockAdjustmentApprovals = ref(false);
const showStockAdjustmentApprovalModal = ref(false);
const selectedStockAdjustmentApproval = ref(null);

// Warehouse Stock Adjustment approvals
const pendingWarehouseStockAdjustmentApprovals = ref([]);
const selectedWarehouseStockAdjustmentApprovals = ref(new Set());
const isSelectingWarehouseStockAdjustmentApprovals = ref(false);
const loadingWarehouseStockAdjustmentApprovals = ref(false);
const showWarehouseStockAdjustmentApprovalModal = ref(false);
const selectedWarehouseStockAdjustmentApproval = ref(null);
const showAllWarehouseStockAdjustmentModal = ref(false);
// Filters for All Warehouse Stock Adjustment Modal
const warehouseStockAdjustmentSearchQuery = ref('');
const warehouseStockAdjustmentTypeFilter = ref('');
const warehouseStockAdjustmentDateFilter = ref('');
const warehouseStockAdjustmentSortBy = ref('newest');

const poOpsApprovalBudgetInfo = ref(null);
// PO Ops - All list modal
const showAllPoOpsModal = ref(false);
const allPendingPoOps = ref([]);
const loadingAllPoOps = ref(false);
// PO Ops filters
const poOpsSearchQuery = ref('');
const poOpsStatusFilter = ref(''); // '', 'submitted', 'pending', 'awaiting', 'waiting'
const poOpsDateFilter = ref(''); // '', 'today', 'week', 'month'
const poOpsSortBy = ref('newest'); // 'newest', 'oldest', 'number', 'amount'
// Multi-select for All PO Ops Modal
const isSelectingAllPoOps = ref(false);
const selectedAllPoOpsApprovals = ref(new Set());

// All PR Modal
const showAllPrModal = ref(false);
const allPrApprovals = ref([]);
const loadingAllPr = ref(false);
// PR filters
const prSearchQuery = ref('');
const prStatusFilter = ref(''); // '', 'SUBMITTED', 'APPROVED', etc.
const prDateFilter = ref(''); // '', 'today', 'week', 'month'
const prSortBy = ref('newest'); // 'newest', 'oldest', 'number', 'amount'
const prModeFilter = ref(''); // '', 'pr_ops', 'purchase_payment', 'pr_assets', 'travel_application', 'kasbon'
// Multi-select for All PR Modal
const isSelectingAllPr = ref(false);
const selectedAllPrApprovals = ref(new Set());

// Outlet Stock Opname approvals
const pendingStockOpnameApprovals = ref([]);
const loadingStockOpnameApprovals = ref(false);
const selectedStockOpnameApprovals = ref(new Set()); // For multi-select
const isSelectingStockOpnameApprovals = ref(false); // Toggle select mode

// Outlet Transfer approvals
const pendingOutletTransferApprovals = ref([]);
const loadingOutletTransferApprovals = ref(false);

// Warehouse Stock Opname approvals
const pendingWarehouseStockOpnameApprovals = ref([]);
const loadingWarehouseStockOpnameApprovals = ref(false);
const selectedWarehouseStockOpnameApprovals = ref(new Set()); // For multi-select
const isSelectingWarehouseStockOpnameApprovals = ref(false); // Toggle select mode

// Lost & Breakage approvals
const pendingLostBreakageApprovals = ref([]);
const loadingLostBreakageApprovals = ref(false);
const showLostBreakageApprovalModal = ref(false);
const selectedLostBreakageApproval = ref(null);

// NPD Plan & Report approvals
const pendingNpdPlanReportApprovals = ref([]);
const loadingNpdPlanReportApprovals = ref(false);

// Employee Onboarding approvals
const pendingEmployeeOnboardingApprovals = ref([]);
const loadingEmployeeOnboardingApprovals = ref(false);
const processingEoApprovalId = ref(null);

// QA2 CAP approvals
const pendingQa2CapApprovals = ref([]);
const loadingQa2CapApprovals = ref(false);
const showQa2CapApprovalModal = ref(false);
const selectedQa2CapAuditId = ref(null);

// POS void item (kasir — hapus item tersimpan)
const pendingPosVoidItemApprovals = ref([]);

// Asset Inventory Transfer approvals
const pendingAssetTransferApprovals = ref([]);
const loadingAssetTransferApprovals = ref(false);

// Asset Stock Adjustment approvals
const pendingAssetAdjustmentApprovals = ref([]);
const loadingAssetAdjustmentApprovals = ref(false);

// Asset Service Order approvals
const pendingAssetServiceApprovals = ref([]);
const loadingAssetServiceApprovals = ref(false);

// Asset Disposal approvals
const pendingAssetDisposalApprovals = ref([]);
const loadingAssetDisposalApprovals = ref(false);

// Asset Owner Transfer approvals
const pendingAssetOwnerTransferApprovals = ref([]);
const loadingAssetOwnerTransferApprovals = ref(false);

// Asset module approval modal (transfer, adjustment, service, disposal, owner_transfer)
const showAssetModuleApprovalModal = ref(false);
const assetModuleApprovalType = ref('transfer');
const selectedAssetModuleApproval = ref(null);

// Filtered and paginated Contra Bon approvals
const filteredContraBonApprovals = computed(() => {
    let result = [...allContraBonApprovals.value];
    
    // Search by number, supplier, creator
    if (contraBonSearchQuery.value) {
        const q = contraBonSearchQuery.value.toLowerCase();
        result = result.filter(cb => {
            const number = (cb.number || '').toLowerCase();
            const supplier = (cb.supplier?.name || '').toLowerCase();
            const creator = (cb.creator?.nama_lengkap || '').toLowerCase();
            return number.includes(q) || supplier.includes(q) || creator.includes(q);
        });
    }
    
    // Status filter
    if (contraBonStatusFilter.value) {
        result = result.filter(cb => (cb.status || 'draft').toString().toLowerCase() === contraBonStatusFilter.value);
    }
    
    // Date filter
    if (contraBonDateFilter.value) {
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        result = result.filter(cb => {
            const d = new Date(cb.date);
            switch (contraBonDateFilter.value) {
                case 'today':
                    return d >= today;
                case 'week':
                    return d >= new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
                case 'month':
                    return d >= new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);
                default:
                    return true;
            }
        });
    }
    
    // Source type filter
    if (contraBonSourceTypeFilter.value) {
        result = result.filter(cb => (cb.source_type || '').toString().toLowerCase() === contraBonSourceTypeFilter.value);
    }
    
    // Approval level filter
    if (contraBonApprovalLevelFilter.value) {
        result = result.filter(cb => (cb.approval_level || '').toString().toLowerCase() === contraBonApprovalLevelFilter.value);
    }
    
    // Sort
    result.sort((a, b) => {
        switch (contraBonSortBy.value) {
            case 'oldest':
                return new Date(a.date || a.created_at) - new Date(b.date || b.created_at);
            case 'number':
                return (a.number || '').localeCompare(b.number || '');
            case 'amount':
                return (b.total_amount || 0) - (a.total_amount || 0);
            case 'newest':
            default:
                return new Date(b.date || b.created_at) - new Date(a.date || a.created_at);
        }
    });
    
    return result;
});

const contraBonTotalPagesComputed = computed(() => {
    return Math.ceil(filteredContraBonApprovals.value.length / contraBonPerPage.value);
});

const paginatedContraBonApprovals = computed(() => {
    const start = (contraBonCurrentPage.value - 1) * contraBonPerPage.value;
    const end = start + contraBonPerPage.value;
    return filteredContraBonApprovals.value.slice(start, end);
});

const filteredAllPendingPoOps = computed(() => {
    let result = [...allPendingPoOps.value];
    // Search by number, supplier, PR number/title, creator
    if (poOpsSearchQuery.value) {
        const q = poOpsSearchQuery.value.toLowerCase();
        result = result.filter(po => {
            const number = (po.number || '').toLowerCase();
            const supplier = (po.supplier?.name || '').toLowerCase();
            const prNumber = (po.purchase_requisition?.pr_number || '').toLowerCase();
            const prTitle = (po.purchase_requisition?.title || '').toLowerCase();
            const creator = (po.creator?.nama_lengkap || '').toLowerCase();
            return number.includes(q) || supplier.includes(q) || prNumber.includes(q) || prTitle.includes(q) || creator.includes(q);
        });
    }
    // Status filter
    if (poOpsStatusFilter.value) {
        result = result.filter(po => (po.status || '').toString().toLowerCase() === poOpsStatusFilter.value);
    }
    // Date filter (based on po.date)
    if (poOpsDateFilter.value) {
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        result = result.filter(po => {
            const d = new Date(po.date);
            switch (poOpsDateFilter.value) {
                case 'today':
                    return d >= today;
                case 'week':
                    return d >= new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
                case 'month':
                    return d >= new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);
                default:
                    return true;
            }
        });
    }
    // Sort
    result.sort((a, b) => {
        switch (poOpsSortBy.value) {
            case 'oldest':
                return new Date(a.date) - new Date(b.date);
            case 'number':
                return (a.number || '').localeCompare(b.number || '');
            case 'amount':
                return (b.grand_total || 0) - (a.grand_total || 0);
            case 'newest':
            default:
                return new Date(b.date) - new Date(a.date);
        }
    });
    return result;
});

function isPoOpsVisibleToCurrentUser(po) {
    // Superadmin (id_role = '5af56935b011a') can see all pending approvals
    const isSuperadmin = user.id_role === '5af56935b011a';
    if (isSuperadmin) {
        const status = (po.status || '').toString().toLowerCase();
        // Superadmin can see all pending/submitted/waiting approvals, but not completed ones
        return !['approved', 'rejected', 'cancelled', 'received'].includes(status);
    }
    
    const status = (po.status || '').toString().toLowerCase();
    if (['approved', 'rejected', 'cancelled', 'received'].includes(status)) return false;
    const flows = Array.isArray(po.approval_flows) ? po.approval_flows : [];
    // Hide any PO that already has a rejection in its flow
    if (flows.some(f => (f.status || '').toString().toUpperCase() === 'REJECTED')) return false;
    // If approval flow exists, show only when this user has a PENDING step
    if (flows.length > 0) {
        return flows.some(f => f.approver_id === user.id && (f.status || '').toString().toUpperCase() === 'PENDING');
    }
    // Fallback: no flow data, rely on status submitted/pending/etc.
    return ['submitted', 'pending', 'awaiting', 'waiting'].includes(status);
}

// Personal Movement approvals (from API, not notifications)
const showAllMovementApprovalsModal = ref(false);
const movementSearchQuery = ref('');
const pendingMovementApprovals = ref([]);
const loadingMovementApprovals = ref(false);
const showMovementDetailModal = ref(false);
const selectedMovement = ref(null);
const loadingMovementDetail = ref(false);
const movementGajiPokokInput = ref('');
const movementTunjanganInput = ref('');

function getMovementCurrentLevel(mv) {
    if (!mv) return null;
    
    // Check if using new approval flow system
    if (mv.approval_flows && Array.isArray(mv.approval_flows) && mv.approval_flows.length > 0) {
        // Find pending flow for current user
        const pendingFlow = mv.approval_flows.find(flow => 
            flow.approver_id === user.id && 
            flow.status === 'PENDING'
        );
        
        if (pendingFlow) {
            // Check if previous flows are approved
            const previousFlows = mv.approval_flows.filter(flow => 
                flow.approval_level < pendingFlow.approval_level
            );
            const allPreviousApproved = previousFlows.every(flow => flow.status === 'APPROVED');
            
            if (allPreviousApproved) {
                return pendingFlow.approval_level; // Return approval level number
            }
        }
        return null;
    }
    
    // Legacy: Check old approval system
    const isHodPending = mv.hod_approver_id === user.id && !mv.hod_approval;
    const isGmPending = mv.gm_approver_id === user.id && !mv.gm_approval && (mv.hod_approval || '').toLowerCase() === 'approved';
    const isGmHrPending = mv.gm_hr_approver_id === user.id && !mv.gm_hr_approval && (mv.gm_approval || '').toLowerCase() === 'approved';
    const isBodPending = mv.bod_approver_id === user.id && !mv.bod_approval && (mv.gm_hr_approval || '').toLowerCase() === 'approved';
    if (isHodPending) return 'hod';
    if (isGmPending) return 'gm';
    if (isGmHrPending) return 'gm_hr';
    if (isBodPending) return 'bod';
    return null;
}

const canApproveSelectedMovement = computed(() => !!getMovementCurrentLevel(selectedMovement.value));

const sortedMovementApprovalFlows = computed(() => {
    const flows = selectedMovement.value?.approval_flows;
    if (!Array.isArray(flows) || flows.length === 0) return [];
    return [...flows].sort((a, b) => Number(a.approval_level ?? 0) - Number(b.approval_level ?? 0));
});

function formatMovementSalaryInput(value) {
    const n = parseRupiahInput(value);
    if (!Number.isFinite(n) || n < 0) return '0';
    return new Intl.NumberFormat('id-ID').format(n);
}

function initMovementSalaryInputs(mv) {
    const gaji = mv?.gaji_pokok_to ?? mv?.payroll_gaji_pokok ?? 0;
    const tunjangan = mv?.tunjangan_to ?? mv?.payroll_tunjangan ?? 0;
    movementGajiPokokInput.value = formatMovementSalaryInput(gaji);
    movementTunjanganInput.value = formatMovementSalaryInput(tunjangan);
}

function getMovementSalaryPayload() {
    const gaji = parseRupiahInput(movementGajiPokokInput.value);
    const tunjangan = parseRupiahInput(movementTunjanganInput.value);
    return {
        gaji_pokok: Number.isFinite(gaji) && gaji >= 0 ? gaji : 0,
        tunjangan: Number.isFinite(tunjangan) && tunjangan >= 0 ? tunjangan : 0,
    };
}

const movementSalaryTotalDisplay = computed(() => {
    const gaji = parseRupiahInput(movementGajiPokokInput.value);
    const tunjangan = parseRupiahInput(movementTunjanganInput.value);
    const total = (Number.isFinite(gaji) ? gaji : 0) + (Number.isFinite(tunjangan) ? tunjangan : 0);
    return new Intl.NumberFormat('id-ID').format(total);
});

async function approveSelectedMovement() {
    const mv = selectedMovement.value;
    const level = getMovementCurrentLevel(mv);
    if (!mv || !level) return;
    try {
        const result = await Swal.fire({
            title: 'Setujui Personal Movement?',
            text: 'Tindakan ini akan meneruskan ke approver berikutnya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Setujui',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#10B981',
            cancelButtonColor: '#6B7280'
        });
        if (!result.isConfirmed) return;
        
        // Use new approval flow system if available
        if (mv.approval_flows && Array.isArray(mv.approval_flows) && mv.approval_flows.length > 0) {
            // Find the pending flow for current user
            const pendingFlow = mv.approval_flows.find(flow => 
                flow.approver_id === user.id && 
                flow.status === 'PENDING'
            );
            
            if (pendingFlow) {
                const resp = await axios.post(`/employee-movements/${mv.id}/approve`, {
                    approval_flow_id: pendingFlow.id,
                    status: 'approved',
                    notes: '',
                    ...getMovementSalaryPayload(),
                });
                if (resp.data?.success) {
                    await Swal.fire('Berhasil', 'Persetujuan berhasil diproses', 'success');
                    showMovementDetailModal.value = false;
                    await loadPendingMovementApprovals();
                } else {
                    await Swal.fire('Gagal', resp.data?.message || 'Gagal memproses persetujuan', 'error');
                }
                return;
            }
        }
        
        // Legacy: Use old approval system
        const resp = await axios.post(`/employee-movements/${mv.id}/approve`, {
            approval_level: level,
            status: 'approved',
            notes: '',
            ...getMovementSalaryPayload(),
        });
        if (resp.data?.success) {
            await Swal.fire('Berhasil', 'Persetujuan berhasil diproses', 'success');
            showMovementDetailModal.value = false;
            await loadPendingMovementApprovals();
        } else {
            await Swal.fire('Gagal', resp.data?.message || 'Gagal memproses persetujuan', 'error');
        }
    } catch (e) {
        console.error(e);
        await Swal.fire('Error', e.response?.data?.message || 'Gagal memproses persetujuan', 'error');
    }
}

async function rejectSelectedMovement() {
    const mv = selectedMovement.value;
    const level = getMovementCurrentLevel(mv);
    if (!mv || !level) return;
    const { value: notes } = await Swal.fire({
        title: 'Tolak Personal Movement',
        text: 'Berikan alasan penolakan:',
        input: 'textarea',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputValidator: (value) => { if (!value) return 'Alasan harus diisi'; },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280'
    });
    if (!notes) return;
    try {
        // Use new approval flow system if available
        if (mv.approval_flows && Array.isArray(mv.approval_flows) && mv.approval_flows.length > 0) {
            // Find the pending flow for current user
            const pendingFlow = mv.approval_flows.find(flow => 
                flow.approver_id === user.id && 
                flow.status === 'PENDING'
            );
            
            if (pendingFlow) {
                const resp = await axios.post(`/employee-movements/${mv.id}/approve`, {
                    approval_flow_id: pendingFlow.id,
                    status: 'rejected',
                    notes
                });
                if (resp.data?.success) {
                    await Swal.fire('Berhasil', 'Penolakan berhasil diproses', 'success');
                    showMovementDetailModal.value = false;
                    await loadPendingMovementApprovals();
                } else {
                    await Swal.fire('Gagal', resp.data?.message || 'Gagal memproses penolakan', 'error');
                }
                return;
            }
        }
        
        // Legacy: Use old approval system
        const resp = await axios.post(`/employee-movements/${mv.id}/approve`, {
            approval_level: level,
            status: 'rejected',
            notes
        });
        if (resp.data?.success) {
            await Swal.fire('Berhasil', 'Penolakan berhasil diproses', 'success');
            showMovementDetailModal.value = false;
            await loadPendingMovementApprovals();
        } else {
            await Swal.fire('Gagal', resp.data?.message || 'Gagal memproses penolakan', 'error');
        }
    } catch (e) {
        console.error(e);
        await Swal.fire('Error', e.response?.data?.message || 'Gagal memproses penolakan', 'error');
    }
}

function formatMovementLabelRaw(value) {
    if (value === null || value === undefined) return '';
    let text = String(value).trim();
    // If it's digits-only (likely an ID), hide it
    if (/^\d+$/.test(text)) return '';
    // Remove any trailing id codes: " - 27", " — 27", "– 27", "-> 27", "→ 27"
    text = text
        .replace(/\s[-–—]\s*\d+$/g, '')
        .replace(/\s->\s*\d+$/g, '')
        .replace(/\s→\s*\d+$/g, '')
        .trim();
    // Also remove inline patterns like "Name — 27" if present anywhere
    text = text.replace(/\s[–—-]\s*\d+(?=\s|$)/g, '').trim();
    return text;
}

function displayMovement(value) {
    const cleaned = formatMovementLabelRaw(value);
    return cleaned || '-';
}

function movementCreatedByName(mv) {
    return mv?.created_by_name || mv?.creator?.nama_lengkap || '-';
}

function movementCreatedByDivision(mv) {
    return mv?.created_by_division_name || mv?.creator?.divisi?.nama_divisi || '';
}
const filteredMovementApprovals = computed(() => {
    let list = [...pendingMovementApprovals.value];
    if (movementSearchQuery.value) {
        const q = movementSearchQuery.value.toLowerCase();
        list = list.filter(mv => {
            const name = (mv.employee_name || '').toLowerCase();
            const type = (mv.employment_type || '').toLowerCase();
            return name.includes(q) || type.includes(q) || (mv.id + '').includes(q);
        });
    }
    return list;
});
async function loadPendingMovementApprovals() {
    loadingMovementApprovals.value = true;
    try {
        const response = await axios.get('/employee-movements/pending-approvals?limit=100');
        if (response.data?.success) {
            pendingMovementApprovals.value = response.data.data || [];
        }
    } catch (e) {
        console.error('Error loading pending personal movement approvals:', e);
    } finally {
        loadingMovementApprovals.value = false;
    }
}
function openAllMovementApprovalsModal() {
    showAllMovementApprovalsModal.value = true;
}
async function openMovementApproval(movement) {
    if (!movement?.id) return;
    if (showAllMovementApprovalsModal.value) {
        showAllMovementApprovalsModal.value = false;
        await nextTick();
        await new Promise(resolve => setTimeout(resolve, 100));
    }
    loadingMovementDetail.value = true;
    try {
        const resp = await axios.get(`/employee-movements/${movement.id}/debug`);
        if (resp.data?.success) {
            selectedMovement.value = resp.data.data;
            initMovementSalaryInputs(resp.data.data);
            showMovementDetailModal.value = true;
        }
    } catch (e) {
        console.error('Error loading movement detail:', e);
    } finally {
        loadingMovementDetail.value = false;
    }
}

// General notifications
const leaveNotifications = ref([]);
const loadingNotifications = ref(false);

// HRD approvals
const pendingHrdApprovals = ref([]);
const loadingHrdApprovals = ref(false);

/** Ringkasan antrian izin/cuti company-wide (khusus HRD) */
const leaveApprovalSummary = ref(null);
const loadingLeaveApprovalSummary = ref(false);

const showPendingSupervisorModal = ref(false);
const loadingPendingSupervisorQueue = ref(false);
const pendingSupervisorQueue = ref([]);
const pendingSupervisorQueuePeriod = ref(null);
const pendingSupervisorSearch = ref('');

// Correction approvals
const pendingCorrectionApprovals = ref([]);
const loadingCorrectionApprovals = ref(false);

// All approvals modal
const showAllApprovalsModal = ref(false);
const allApprovals = ref([]);
const loadingAllApprovals = ref(false);

// Filter and search for approvals
const approvalSearchQuery = ref('');
const approvalTypeFilter = ref('');
const approvalDateFilter = ref('');
const approvalSortBy = ref('newest');

/** Bulk approve/reject: izin/cuti (supervisor + HRD) + koreksi absen — kartu & modal */
const bulkSelectedDashboardKeys = ref(new Set());
const bulkSelectedModalKeys = ref(new Set());
const bulkUnifiedActionLoading = ref(false);

// Training invitations
// const trainingInvitations = ref([]);
// const loadingTrainingInvitations = ref(false);

// Available trainings
// const availableTrainings = ref([]);
// const loadingAvailableTrainings = ref(false);
// const showAvailableTrainingsModal = ref(false);

// Active sanctions
const activeSanctions = ref([]);
const loadingSanctions = ref(false);

// Coaching approvals
const pendingCoachingApprovals = ref([]);
const loadingCoachingApprovals = ref(false);
const showAllCoachingApprovalsModal = ref(false);
const coachingSearchQuery = ref('');

// Just Academy training plan schedules
const justAcademySchedules = ref({ participant: [], trainer: [] });
const loadingJustAcademySchedules = ref(false);

// Training detail modal
// const showTrainingDetailModal = ref(false);
// const selectedTrainingDetail = ref(null);
// const refreshingTrainingDetail = ref(false);

// Training check-in QR scanner
// const showTrainingCheckInModal = ref(false);
const showCamera = ref(false);
// const qrCodeInput = ref('');
// const isProcessingCheckIn = ref(false);
// const checkInStatusMessage = ref('');
let html5QrCode = null;
// const cameras = ref([]);
// const selectedCameraId = ref('');

// Training check-out QR scanner
// const showTrainingCheckOutModal = ref(false);
const showCheckOutCamera = ref(false);
// const qrCodeCheckOutInput = ref('');
// const isProcessingCheckOut = ref(false);
// const checkOutStatusMessage = ref('');
let html5QrCodeCheckOut = null;
const checkOutCameras = ref([]);
const selectedCheckOutCameraId = ref('');

// Training review modal
// const showTrainingReviewModal = ref(false);
// const isSubmittingReview = ref(false);
// const reviewForm = ref({
//     trainer_id: null,
//     // Trainer ratings
//     trainer_mastery: 5,
//     trainer_language: 5,
//     trainer_intonation: 5,
//     trainer_presentation: 5,
//     trainer_qna: 5,
//     // Training material ratings
//     material_benefit: 5,
//     material_clarity: 5,
//     material_display: 5,
//     material_suggestions: '',
//     material_needs: ''
// });

// Training history modal
// const showTrainingHistoryModal = ref(false);
// const trainingHistory = ref([]);
// const loadingTrainingHistory = ref(false);

// Computed property for development mode
const isDevelopment = computed(() => {
    return import.meta.env.DEV;
});

// Computed property to check if all session items are completed
// const allSessionItemsCompleted = computed(() => {
//     if (!selectedTrainingDetail.value || !selectedTrainingDetail.value.sessions) {
//         return false;
//     }
//     
//     // Check if all sessions have all their items completed
//     return selectedTrainingDetail.value.sessions.every(session => {
//         if (!session.items || session.items.length === 0) {
//             return true; // No items means completed
//         }
//         
//         // Check if all items in this session are completed
//         return session.items.every(item => {
//             return item.is_completed && item.completion_status;
//         });
//     });
// });


// Announcements modal
const showAnnouncementsModal = ref(false);
const announcements = ref([]);
const loadingAnnouncements = ref(false);
const announcementsPagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0
});
const announcementsFilters = ref({
    search: '',
    target: '',
    date_from: '',
    date_to: ''
});

// Computed properties for user information
const userOutlet = computed(() => user.outlet?.nama_outlet || 'N/A');
const userDivisi = computed(() => user.divisi?.nama_divisi || 'N/A');
const userLevel = computed(() => user.jabatan?.level?.nama_level || 'N/A');
const userJabatan = computed(() => user.jabatan?.nama_jabatan || 'N/A');

// Check if user is a trainer
const isTrainer = computed(() => {
    const jabatan = userJabatan.value.toLowerCase();
    return jabatan.includes('trainer') || jabatan.includes('instruktur') || jabatan.includes('pengajar');
});
/**
 * Cuti tahap atasan di antrian approval (termasuk HRD yang ditunjuk sebagai atasan).
 * Superadmin: tampilkan agar bisa approve level atasan maupun HRD.
 */
const queueSupervisorLeaveApprovals = computed(() => pendingApprovals.value);

const totalNotificationsCount = computed(() => {
    const approvalCount = queueSupervisorLeaveApprovals.value.length;
    const hrdApprovalCount = pendingHrdApprovals.value.length;
    const correctionApprovalCount = pendingCorrectionApprovals.value.length;
    const leaveNotificationCount = leaveNotifications.value.filter(n => !n.is_read && (n.type === 'leave_approved' || n.type === 'leave_rejected' || n.type === 'leave_approval_request' || n.type === 'leave_hrd_approval_request') && isNotificationForCurrentUser(n)).length;
    const total = approvalCount + hrdApprovalCount + correctionApprovalCount + leaveNotificationCount;
    
    // Only return count if there are actual unread notifications
    return total > 0 ? total : 0;
});

/** Antrian yang bisa diproses akun ini (bukan company-wide) */
const myActionableApprovalCount = computed(() =>
    queueSupervisorLeaveApprovals.value.length + pendingHrdApprovals.value.length + pendingCorrectionApprovals.value.length
);

const prApprovalCount = computed(() => {
    const count = pendingPrApprovals.value.length;
    return count > 0 ? count : 0;
});

const marcommApprovalCount = computed(() => pendingMarcommApprovals.value.length);
const contentPlanApprovalCount = computed(() => pendingContentPlanApprovals.value.length);
const salesLeadReoApprovalCount = computed(() => pendingSalesLeadReoApprovals.value.length);

const wfhApprovalCount = computed(() => {
    const count = pendingWfhApprovals.value.length;
    return count > 0 ? count : 0;
});

const poOpsApprovalCount = computed(() => {
    const count = pendingPoOpsApprovals.value.length;
    return count > 0 ? count : 0;
});

const stockOpnameApprovalCount = computed(() => {
    const count = pendingStockOpnameApprovals.value.length;
    return count > 0 ? count : 0;
});

const outletTransferApprovalCount = computed(() => {
    const count = pendingOutletTransferApprovals.value.length;
    return count > 0 ? count : 0;
});

const warehouseStockOpnameApprovalCount = computed(() => {
    const count = pendingWarehouseStockOpnameApprovals.value.length;
    return count > 0 ? count : 0;
});

const stockAdjustmentApprovalCount = computed(() => {
    const count = pendingStockAdjustmentApprovals.value.length;
    return count > 0 ? count : 0;
});

const warehouseStockAdjustmentApprovalCount = computed(() => {
    const count = pendingWarehouseStockAdjustmentApprovals.value.length;
    return count > 0 ? count : 0;
});

const contraBonApprovalCount = computed(() => {
    const count = pendingContraBonApprovals.value.length;
    return count > 0 ? count : 0;
});

// const availableTrainingsStats = computed(() => {
//     const total = availableTrainings.value.length;
//     const completed = availableTrainings.value.filter(t => t.is_completed).length;
//     const invited = availableTrainings.value.filter(t => t.participation_status === 'invited').length;
//     const available = availableTrainings.value.filter(t => t.participation_status === 'available').length;
//     
//     return {
//         total,
//         completed,
//         invited,
//         available,
//         completionRate: total > 0 ? Math.round((completed / total) * 100) : 0
//     };
// });

// Computed property for filtered approvals
const filteredApprovals = computed(() => {
    let filtered = [...allApprovals.value];
    
    // Search filter
    if (approvalSearchQuery.value) {
        const query = approvalSearchQuery.value.toLowerCase();
        filtered = filtered.filter(approval => {
            const name = (approval.employee_name || approval.user?.nama_lengkap || '').toLowerCase();
            const leaveType = (approval.leave_type?.name || '').toLowerCase();
            const reason = (approval.reason || '').toLowerCase();
            const outlet = (approval.nama_outlet || '').toLowerCase();
            
            return name.includes(query) || 
                   leaveType.includes(query) || 
                   reason.includes(query) || 
                   outlet.includes(query);
        });
    }
    
    // Type filter
    if (approvalTypeFilter.value) {
        filtered = filtered.filter(approval => approval.type === approvalTypeFilter.value);
    }
    
    // Date filter
    if (approvalDateFilter.value) {
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        
        filtered = filtered.filter(approval => {
            const approvalDate = new Date(approval.created_at || approval.tanggal);
            
            switch (approvalDateFilter.value) {
                case 'today':
                    return approvalDate >= today;
                case 'week':
                    const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
                    return approvalDate >= weekAgo;
                case 'month':
                    const monthAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);
                    return approvalDate >= monthAgo;
                default:
                    return true;
            }
        });
    }
    
    // Sort
    filtered.sort((a, b) => {
        switch (approvalSortBy.value) {
            case 'oldest':
                return new Date(a.created_at || a.tanggal) - new Date(b.created_at || b.tanggal);
            case 'name':
                const nameA = (a.employee_name || a.user?.nama_lengkap || '').toLowerCase();
                const nameB = (b.employee_name || b.user?.nama_lengkap || '').toLowerCase();
                return nameA.localeCompare(nameB);
            case 'date':
                return new Date(a.date_from || a.tanggal) - new Date(b.date_from || b.tanggal);
            case 'newest':
            default:
                return new Date(b.created_at || b.tanggal) - new Date(a.created_at || a.tanggal);
        }
    });
    
    return filtered;
});

function unifiedApprovalStoreKey(type, id) {
    return `${type}:${id}`;
}

function parseUnifiedApprovalStoreKey(key) {
    const idx = key.indexOf(':');
    if (idx === -1) return { type: '', id: '' };
    return { type: key.slice(0, idx), id: key.slice(idx + 1) };
}

const dashboardBulkRows = computed(() => {
    const rows = [];
    queueSupervisorLeaveApprovals.value.slice(0, 2).forEach((a) => {
        rows.push({ type: 'leave', id: a.id });
    });
    pendingHrdApprovals.value.slice(0, 2).forEach((a) => {
        rows.push({ type: 'hrd_leave', id: a.id });
    });
    pendingCorrectionApprovals.value.slice(0, 2).forEach((a) => {
        rows.push({ type: 'correction', id: a.id });
    });
    return rows;
});

const modalFilteredApprovalKeys = computed(() =>
    filteredApprovals.value.map((a) => unifiedApprovalStoreKey(a.type, a.id))
);

const isDashboardBulkSelectAllChecked = computed(() => {
    const rows = dashboardBulkRows.value;
    if (!rows.length) return false;
    const s = bulkSelectedDashboardKeys.value;
    return rows.every((r) => s.has(unifiedApprovalStoreKey(r.type, r.id)));
});

const selectedDashboardBulkCount = computed(() => bulkSelectedDashboardKeys.value.size);
const selectedModalBulkCount = computed(() => bulkSelectedModalKeys.value.size);

const isModalBulkSelectAllFilteredChecked = computed(() => {
    const keys = modalFilteredApprovalKeys.value;
    if (!keys.length) return false;
    const s = bulkSelectedModalKeys.value;
    return keys.every((k) => s.has(k));
});

const dashboardLeaveNotifPendingList = computed(() =>
    leaveNotifications.value.filter(
        (n) =>
            (n.type === 'leave_approved' || n.type === 'leave_rejected' || n.type === 'leave_approval_request' || n.type === 'leave_hrd_approval_request') &&
            !n.is_read &&
            isNotificationForCurrentUser(n)
    )
);

const dashboardTotalRowsCount = computed(
    () =>
        queueSupervisorLeaveApprovals.value.length +
        pendingHrdApprovals.value.length +
        pendingCorrectionApprovals.value.length +
        dashboardLeaveNotifPendingList.value.length
);

const dashboardVisibleRowsCount = computed(
    () =>
        Math.min(2, queueSupervisorLeaveApprovals.value.length) +
        Math.min(2, pendingHrdApprovals.value.length) +
        Math.min(2, pendingCorrectionApprovals.value.length) +
        Math.min(2, dashboardLeaveNotifPendingList.value.length)
);

const dashboardOverflowMoreCount = computed(() => Math.max(0, dashboardTotalRowsCount.value - dashboardVisibleRowsCount.value));

function updateGreeting() {
    const hour = time.value.getHours();
    if (hour >= 5 && hour < 12) greeting.value = t('greeting.pagi');
    else if (hour >= 12 && hour < 16) greeting.value = t('greeting.siang');
    else if (hour >= 16 && hour < 19) greeting.value = t('greeting.sore');
    else greeting.value = t('greeting.malam');
    isNight.value = (hour >= 19 || hour < 5);
}

function updateTime() {
    time.value = new Date();
    updateGreeting();
}

async function fetchQuote() {
    loadingQuote.value = true;
    try {
        const today = new Date();
        const startOfYear = new Date(today.getFullYear(), 0, 0);
        const diff = today - startOfYear;
        const dayOfYear = Math.floor(diff / (1000 * 60 * 60 * 24));
        
        const response = await fetch(`/api/quotes/${dayOfYear}`);
        const data = await response.json();
        
        if (data.quote && data.author) {
            quote.value = {
                text: data.quote,
                author: data.author
            };
        } else {
            quote.value = { text: t('home.default_quote'), author: t('home.default_author') };
        }
    } catch (e) {
        quote.value = { text: t('home.default_quote'), author: t('home.default_author') };
    }
    loadingQuote.value = false;
}

function getInitials(name) {
    if (!name) return '';
    return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0,2);
}

async function fetchWeather() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(async (pos) => {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;
            const API_KEY = 'b1b15e88fa797225412429c1c50c122a1';
            const url = `https://api.openweathermap.org/data/2.5/weather?lat=${lat}&lon=${lon}&appid=${API_KEY}&units=metric&lang=${locale.value}`;
            const res = await fetch(url);
            const data = await res.json();
            weather.value = {
                temp: Math.round(data.main.temp) + '°C',
                desc: data.weather[0].description,
                icon: `https://openweathermap.org/img/wn/${data.weather[0].icon}@2x.png`,
                city: data.name,
                code: data.weather[0].id,
            };
        });
    }
}

// Approval functions
async function loadPendingApprovals() {
    loadingApprovals.value = true;
    try {
        const response = await axios.get('/api/approval/pending');
        if (response.data.success) {
            const approvals = response.data.approvals || [];
            // Superadmin (id_role = '5af56935b011a') can see all pending approvals
            const isSuperadmin = user.id_role === '5af56935b011a';
            if (isSuperadmin) {
                // Superadmin sees all approvals that are not completed
                pendingApprovals.value = approvals.filter(a => {
                    const status = (a.status || a.approval_status || '').toString().toLowerCase();
                    return !['approved', 'rejected', 'completed', 'cancelled'].includes(status);
                });
            } else {
                pendingApprovals.value = approvals.filter(a => {
                    const status = (a.status || a.approval_status || '').toString().toLowerCase();
                    if (!status) return true;
                    return status === 'pending' || status === 'awaiting' || status === 'waiting';
                });
            }
        }
    } catch (error) {
        console.error('Error loading pending approvals:', error);
    } finally {
        loadingApprovals.value = false;
    }
}

// OPTIMASI: Load all pending approvals dalam 1 API call (mengurangi dari 15+ menjadi 1)
// Function ini menggunakan endpoint baru yang sudah dioptimasi dengan caching
async function loadAllPendingApprovalsOptimized() {
    // Set semua loading states ke true
    loadingPrApprovals.value = true;
    loadingPoOpsApprovals.value = true;
    loadingContraBonApprovals.value = true;
    loadingCategoryCostApprovals.value = true;
    loadingStockAdjustmentApprovals.value = true;
    loadingWarehouseStockAdjustmentApprovals.value = true;
    loadingStockOpnameApprovals.value = true;
    loadingOutletTransferApprovals.value = true;
    loadingWarehouseStockOpnameApprovals.value = true;
    loadingLostBreakageApprovals.value = true;
    loadingNpdPlanReportApprovals.value = true;
    loadingEmployeeOnboardingApprovals.value = true;
    loadingQa2CapApprovals.value = true;
    loadingApprovals.value = true;
    loadingMovementApprovals.value = true;
    loadingCoachingApprovals.value = true;
    loadingCorrectionApprovals.value = true;
    loadingWfhApprovals.value = true;
    loadingMarcommApprovals.value = true;
    loadingContentPlanApprovals.value = true;
    loadingSalesLeadReoApprovals.value = true;
    
    try {
        const response = await axios.get('/api/pending-approvals/all', {
            params: { limit: 30 }
        });
        
        if (response.data.success) {
            const data = response.data.data;
            
            // Assign ke variabel yang sudah ada
            pendingPrApprovals.value = data.purchase_requisitions || [];
            pendingWfhApprovals.value = data.wfh_requests || [];
            pendingMarcommApprovals.value = data.marcomm_trackers || [];
            pendingContentPlanApprovals.value = data.content_plans || [];
            pendingSalesLeadReoApprovals.value = data.sales_lead_reos || [];
            pendingPoOpsApprovals.value = (data.purchase_order_ops || []).filter(po => isPoOpsVisibleToCurrentUser(po));
            pendingContraBonApprovals.value = [];
            pendingCategoryCostApprovals.value = data.outlet_internal_use_waste || [];
            pendingStockAdjustmentApprovals.value = data.outlet_food_inventory_adjustment || [];
            pendingWarehouseStockAdjustmentApprovals.value = data.food_inventory_adjustment || [];
            pendingStockOpnameApprovals.value = data.stock_opnames || [];
            pendingOutletTransferApprovals.value = data.outlet_transfer || [];
            pendingWarehouseStockOpnameApprovals.value = data.warehouse_stock_opnames || [];
            pendingApprovals.value = data.approval || [];
            pendingMovementApprovals.value = data.employee_movements || [];
            pendingCoachingApprovals.value = data.coaching || [];
            pendingCorrectionApprovals.value = data.schedule_attendance_correction || [];
            pendingLostBreakageApprovals.value = data.lost_breakage || [];
            pendingNpdPlanReportApprovals.value = data.npd_plan_reports || [];
            pendingEmployeeOnboardingApprovals.value = data.employee_onboardings || [];
            pendingQa2CapApprovals.value = data.qa2_cap || [];
            pendingPosVoidItemApprovals.value = data.pos_void_items || [];
            pendingAssetTransferApprovals.value = data.asset_inventory_transfer || [];
            pendingAssetAdjustmentApprovals.value = data.asset_stock_adjustment || [];
            pendingAssetServiceApprovals.value = data.asset_service_order || [];
            pendingAssetDisposalApprovals.value = data.asset_disposal || [];
            pendingAssetOwnerTransferApprovals.value = data.asset_owner_transfer || [];
            
            // Set loading states to false
            loadingPrApprovals.value = false;
            loadingWfhApprovals.value = false;
            loadingMarcommApprovals.value = false;
            loadingContentPlanApprovals.value = false;
            loadingSalesLeadReoApprovals.value = false;
            loadingPoOpsApprovals.value = false;
            loadingContraBonApprovals.value = false;
            loadingCategoryCostApprovals.value = false;
            loadingStockAdjustmentApprovals.value = false;
            loadingWarehouseStockAdjustmentApprovals.value = false;
            loadingStockOpnameApprovals.value = false;
            loadingOutletTransferApprovals.value = false;
            loadingWarehouseStockOpnameApprovals.value = false;
            loadingApprovals.value = false;
            loadingMovementApprovals.value = false;
            loadingCoachingApprovals.value = false;
            loadingCorrectionApprovals.value = false;
            loadingLostBreakageApprovals.value = false;
            loadingNpdPlanReportApprovals.value = false;
            loadingEmployeeOnboardingApprovals.value = false;
            loadingQa2CapApprovals.value = false;
            loadingAssetTransferApprovals.value = false;
            loadingAssetAdjustmentApprovals.value = false;
            loadingAssetServiceApprovals.value = false;
            
            console.log('✅ Loaded all pending approvals from optimized endpoint (cached:', response.data.cached, ')');
            return true;
        } else {
            // Set loading states to false jika response tidak success
            loadingPrApprovals.value = false;
            loadingWfhApprovals.value = false;
            loadingMarcommApprovals.value = false;
            loadingContentPlanApprovals.value = false;
            loadingSalesLeadReoApprovals.value = false;
            loadingPoOpsApprovals.value = false;
            loadingContraBonApprovals.value = false;
            loadingCategoryCostApprovals.value = false;
            loadingStockAdjustmentApprovals.value = false;
            loadingWarehouseStockAdjustmentApprovals.value = false;
            loadingStockOpnameApprovals.value = false;
            loadingOutletTransferApprovals.value = false;
            loadingWarehouseStockOpnameApprovals.value = false;
            loadingApprovals.value = false;
            loadingMovementApprovals.value = false;
            loadingCoachingApprovals.value = false;
            loadingCorrectionApprovals.value = false;
            loadingLostBreakageApprovals.value = false;
            loadingNpdPlanReportApprovals.value = false;
            loadingEmployeeOnboardingApprovals.value = false;
            loadingQa2CapApprovals.value = false;
            loadingMarcommApprovals.value = false;
            return false;
        }
    } catch (error) {
        console.warn('⚠️ Optimized endpoint failed, falling back to individual endpoints:', error);
        // Set loading states to false untuk fallback
        loadingPrApprovals.value = false;
        loadingWfhApprovals.value = false;
        loadingMarcommApprovals.value = false;
        loadingContentPlanApprovals.value = false;
        loadingSalesLeadReoApprovals.value = false;
        loadingPoOpsApprovals.value = false;
        loadingContraBonApprovals.value = false;
        loadingCategoryCostApprovals.value = false;
        loadingStockAdjustmentApprovals.value = false;
        loadingStockOpnameApprovals.value = false;
        loadingOutletTransferApprovals.value = false;
        loadingWarehouseStockOpnameApprovals.value = false;
        loadingApprovals.value = false;
        loadingMovementApprovals.value = false;
        loadingCoachingApprovals.value = false;
        loadingCorrectionApprovals.value = false;
        loadingLostBreakageApprovals.value = false;
        loadingNpdPlanReportApprovals.value = false;
        loadingEmployeeOnboardingApprovals.value = false;
        loadingQa2CapApprovals.value = false;
        return false;
    }
}

// Load Purchase Requisition approvals (fallback - digunakan jika endpoint baru error)
async function loadPendingPrApprovals() {
    loadingPrApprovals.value = true;
    try {
        const response = await axios.get('/api/purchase-requisitions/pending-approvals');
        if (response.data.success) {
            pendingPrApprovals.value = response.data.purchase_requisitions;
        }
    } catch (error) {
        console.error('Error loading pending PR approvals:', error);
    } finally {
        loadingPrApprovals.value = false;
    }
}

async function loadPendingWfhApprovals() {
    loadingWfhApprovals.value = true;
    try {
        const response = await axios.get('/api/wfh-requests/pending-approvals');
        if (response.data.success) {
            pendingWfhApprovals.value = response.data.requests || [];
        }
    } catch (error) {
        console.error('Error loading pending WFH approvals:', error);
    } finally {
        loadingWfhApprovals.value = false;
    }
}

// Load Category Cost Outlet approvals
async function loadPendingCategoryCostApprovals() {
    loadingCategoryCostApprovals.value = true;
    try {
        const response = await axios.get('/outlet-internal-use-waste/approvals/pending');
        if (response.data.success) {
            pendingCategoryCostApprovals.value = response.data.headers;
        }
    } catch (error) {
        console.error('Error loading pending Category Cost approvals:', error);
    } finally {
        loadingCategoryCostApprovals.value = false;
    }
}

// Load all Category Cost approvals for modal
async function loadAllCategoryCostApprovals() {
    loadingAllCategoryCost.value = true;
    try {
        const response = await axios.get('/outlet-internal-use-waste/approvals/pending');
        if (response.data.success) {
            allCategoryCostApprovals.value = response.data.headers || [];
        }
    } catch (error) {
        console.error('Error loading all Category Cost approvals:', error);
        allCategoryCostApprovals.value = [];
    } finally {
        loadingAllCategoryCost.value = false;
    }
}

// Open all Category Cost modal
async function openAllCategoryCostModal() {
    showAllCategoryCostModal.value = true;
    if (allCategoryCostApprovals.value.length === 0) {
        await loadAllCategoryCostApprovals();
    }
}

// Computed for filtered Category Cost approvals
const filteredCategoryCostApprovals = computed(() => {
    let filtered = [...allCategoryCostApprovals.value];
    
    // Search filter
    if (categoryCostSearchQuery.value) {
        const query = categoryCostSearchQuery.value.toLowerCase();
        filtered = filtered.filter(header => 
            (header.number || '').toLowerCase().includes(query) ||
            (header.outlet_name || '').toLowerCase().includes(query) ||
            (header.creator_name || '').toLowerCase().includes(query) ||
            (header.warehouse_outlet_name || '').toLowerCase().includes(query) ||
            (typeLabelCategoryCost(header.type) || '').toLowerCase().includes(query)
        );
    }
    
    // Type filter
    if (categoryCostTypeFilter.value) {
        filtered = filtered.filter(header => header.type === categoryCostTypeFilter.value);
    }
    
    // Date filter
    if (categoryCostDateFilter.value) {
        const now = new Date();
        if (categoryCostDateFilter.value === 'today') {
            filtered = filtered.filter(header => {
                const headerDate = new Date(header.date);
                return headerDate.toDateString() === now.toDateString();
            });
        } else if (categoryCostDateFilter.value === 'week') {
            const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
            filtered = filtered.filter(header => new Date(header.date) >= weekAgo);
        } else if (categoryCostDateFilter.value === 'month') {
            const monthAgo = new Date(now.getTime() - 30 * 24 * 60 * 60 * 1000);
            filtered = filtered.filter(header => new Date(header.date) >= monthAgo);
        }
    }
    
    // Sort
    if (categoryCostSortBy.value === 'newest') {
        filtered.sort((a, b) => new Date(b.created_at || b.date) - new Date(a.created_at || a.date));
    } else if (categoryCostSortBy.value === 'oldest') {
        filtered.sort((a, b) => new Date(a.created_at || a.date) - new Date(b.created_at || b.date));
    } else if (categoryCostSortBy.value === 'number') {
        filtered.sort((a, b) => (a.number || '').localeCompare(b.number || ''));
    }
    
    return filtered;
});

// Clear Category Cost filters
function clearCategoryCostFilters() {
    categoryCostSearchQuery.value = '';
    categoryCostTypeFilter.value = '';
    categoryCostDateFilter.value = '';
    categoryCostSortBy.value = 'newest';
}

// Load Purchase Order Ops approvals
async function loadPendingPoOpsApprovals() {
    loadingPoOpsApprovals.value = true;
    try {
        const response = await axios.get('/po-ops/pending-approvals');
        if (response.data.success) {
            const approvals = response.data.data || [];
            pendingPoOpsApprovals.value = approvals.filter(po => isPoOpsVisibleToCurrentUser(po));
        }
    } catch (error) {
        console.error('Error loading pending PO Ops approvals:', error);
    } finally {
        loadingPoOpsApprovals.value = false;
    }
}

// Load Outlet Stock Adjustment approvals
async function loadPendingStockAdjustmentApprovals() {
    loadingStockAdjustmentApprovals.value = true;
    try {
        const response = await axios.get('/api/outlet-food-inventory-adjustment/pending-approvals');
        if (response.data.success) {
            pendingStockAdjustmentApprovals.value = response.data.adjustments || [];
        }
    } catch (error) {
        console.error('Error loading pending Stock Adjustment approvals:', error);
    } finally {
        loadingStockAdjustmentApprovals.value = false;
    }
}

// Load Warehouse Stock Adjustment approvals
async function loadPendingWarehouseStockAdjustmentApprovals() {
    loadingWarehouseStockAdjustmentApprovals.value = true;
    try {
        const response = await axios.get('/api/food-inventory-adjustment/pending-approvals');
        if (response.data.success) {
            pendingWarehouseStockAdjustmentApprovals.value = response.data.adjustments || [];
        }
    } catch (error) {
        console.error('Error loading pending Warehouse Stock Adjustment approvals:', error);
    } finally {
        loadingWarehouseStockAdjustmentApprovals.value = false;
    }
}

// Load Outlet Stock Opname approvals
async function loadPendingStockOpnameApprovals() {
    loadingStockOpnameApprovals.value = true;
    try {
        const response = await axios.get('/api/stock-opnames/pending-approvals');
        if (response.data.success) {
            pendingStockOpnameApprovals.value = response.data.stock_opnames || [];
        }
    } catch (error) {
        console.error('Error loading pending Stock Opname approvals:', error);
    } finally {
        loadingStockOpnameApprovals.value = false;
    }
}

// Load Outlet Transfer approvals
async function loadPendingOutletTransferApprovals() {
    loadingOutletTransferApprovals.value = true;
    try {
        const response = await axios.get('/api/outlet-transfer/pending-approvals');
        if (response.data.success) {
            pendingOutletTransferApprovals.value = response.data.outlet_transfers || [];
        }
    } catch (error) {
        console.error('Error loading pending Outlet Transfer approvals:', error);
    } finally {
        loadingOutletTransferApprovals.value = false;
    }
}

// Load Warehouse Stock Opname approvals
async function loadPendingWarehouseStockOpnameApprovals() {
    loadingWarehouseStockOpnameApprovals.value = true;
    try {
        const response = await axios.get('/api/warehouse-stock-opnames/pending-approvals');
        if (response.data.success) {
            pendingWarehouseStockOpnameApprovals.value = response.data.warehouse_stock_opnames || [];
        }
    } catch (error) {
        console.error('Error loading pending Warehouse Stock Opname approvals:', error);
    } finally {
        loadingWarehouseStockOpnameApprovals.value = false;
    }
}

// Load Contra Bon approvals
async function loadPendingContraBonApprovals() {
    loadingContraBonApprovals.value = true;
    try {
        const response = await axios.get('/api/contra-bon/pending-approvals');
        if (response.data.success) {
            pendingContraBonApprovals.value = response.data.contra_bons || [];
        }
    } catch (error) {
        console.error('Error loading pending Contra Bon approvals:', error);
    } finally {
        loadingContraBonApprovals.value = false;
    }
}

// Load all Contra Bon approvals for modal
async function loadAllContraBonApprovals() {
    loadingAllContraBon.value = true;
    try {
        const response = await axios.get('/api/contra-bon/pending-approvals?limit=100');
        if (response.data.success) {
            allContraBonApprovals.value = response.data.contra_bons || [];
            contraBonCurrentPage.value = 1; // Reset to first page
        }
    } catch (error) {
        console.error('Error loading all Contra Bon approvals:', error);
    } finally {
        loadingAllContraBon.value = false;
    }
}

function openAllContraBonModal() {
    showAllContraBonModal.value = true;
    loadAllContraBonApprovals();
    // Reset selection when opening modal
    isSelectingAllContraBon.value = false;
    selectedAllContraBonApprovals.value.clear();
}

// Multi-select functions for All Contra Bon Modal
function toggleAllContraBonSelection(cbId) {
    if (selectedAllContraBonApprovals.value.has(cbId)) {
        selectedAllContraBonApprovals.value.delete(cbId);
    } else {
        selectedAllContraBonApprovals.value.add(cbId);
    }
}

function selectAllAllContraBonApprovals() {
    paginatedContraBonApprovals.value.forEach(cb => {
        selectedAllContraBonApprovals.value.add(cb.id);
    });
}

async function approveMultipleAllContraBon() {
    if (selectedAllContraBonApprovals.value.size === 0) {
        Swal.fire('Warning', 'Pilih minimal satu Contra Bon untuk di-approve', 'warning');
        return;
    }
    
    const result = await Swal.fire({
        title: 'Approve Multiple Contra Bons?',
        text: `Apakah Anda yakin ingin approve ${selectedAllContraBonApprovals.value.size} Contra Bon?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Approve',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#3b82f6',
    });
    
    if (!result.isConfirmed) return;
    
    try {
        Swal.fire({
            title: 'Processing...',
            text: 'Sedang memproses approval...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        const cbIds = Array.from(selectedAllContraBonApprovals.value);
        const promises = cbIds.map(cbId => 
            axios.post(`/contra-bons/${cbId}/approve`, {
                approved: true,
                note: ''
            }).catch(err => ({ error: err, cbId }))
        );
        
        const results = await Promise.all(promises);
        const success = results.filter(r => !r.error).length;
        const failed = results.filter(r => r.error).length;
        
        selectedAllContraBonApprovals.value.clear();
        isSelectingAllContraBon.value = false;
        loadAllContraBonApprovals();
        
        if (failed === 0) {
            Swal.fire('Success', `${success} Contra Bon berhasil disetujui`, 'success');
        } else {
            Swal.fire('Partial Success', `${success} berhasil, ${failed} gagal`, 'warning');
        }
    } catch (error) {
        console.error('Error approving multiple Contra Bons:', error);
        Swal.fire('Error', 'Gagal menyetujui Contra Bon', 'error');
    }
}

function changeContraBonPage(page) {
    contraBonCurrentPage.value = page;
}

function changeContraBonPerPage(perPage) {
    contraBonPerPage.value = perPage;
    contraBonCurrentPage.value = 1; // Reset to first page
}

function getContraBonPageRange() {
    const current = contraBonCurrentPage.value;
    const total = contraBonTotalPagesComputed.value;
    const range = [];
    
    if (total <= 7) {
        for (let i = 1; i <= total; i++) {
            range.push(i);
        }
    } else {
        let start = Math.max(1, current - 2);
        let end = Math.min(total, current + 2);
        
        if (current <= 3) {
            start = 1;
            end = 5;
        } else if (current >= total - 2) {
            start = total - 4;
            end = total;
        }
        
        for (let i = start; i <= end; i++) {
            range.push(i);
        }
    }
    
    return range;
}

// Watch filters to reset page to 1
watch([contraBonSearchQuery, contraBonStatusFilter, contraBonDateFilter, contraBonSourceTypeFilter, contraBonApprovalLevelFilter, contraBonSortBy], () => {
    contraBonCurrentPage.value = 1;
});

async function loadAllPendingPoOps() {
    loadingAllPoOps.value = true;
    try {
        const response = await axios.get('/po-ops/pending-approvals?limit=100');
        if (response.data.success) {
            const approvals = response.data.data || [];
            allPendingPoOps.value = approvals.filter(po => isPoOpsVisibleToCurrentUser(po));
        }
    } catch (error) {
        console.error('Error loading all pending PO Ops approvals:', error);
    } finally {
        loadingAllPoOps.value = false;
    }
}

function openAllPoOpsModal() {
    showAllPoOpsModal.value = true;
    // Reset selection when opening modal
    isSelectingAllPoOps.value = false;
    selectedAllPoOpsApprovals.value.clear();
    loadAllPendingPoOps();
}

// Multi-select functions for All PO Ops Modal
function toggleAllPoOpsSelection(poId) {
    if (selectedAllPoOpsApprovals.value.has(poId)) {
        selectedAllPoOpsApprovals.value.delete(poId);
    } else {
        selectedAllPoOpsApprovals.value.add(poId);
    }
}

function selectAllAllPoOpsApprovals() {
    filteredAllPendingPoOps.value.forEach(po => {
        selectedAllPoOpsApprovals.value.add(po.id);
    });
}

async function approveMultipleAllPoOps() {
    if (selectedAllPoOpsApprovals.value.size === 0) {
        Swal.fire('Warning', 'Pilih minimal satu Purchase Order Ops untuk di-approve', 'warning');
        return;
    }
    
    const result = await Swal.fire({
        title: 'Approve Multiple PO Ops?',
        text: `Apakah Anda yakin ingin approve ${selectedAllPoOpsApprovals.value.size} Purchase Order Ops?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Approve',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#f97316',
    });
    
    if (!result.isConfirmed) return;
    
    try {
        Swal.fire({
            title: 'Processing...',
            text: 'Sedang memproses approval...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        const poIds = Array.from(selectedAllPoOpsApprovals.value);
        const promises = poIds.map(poId => 
            axios.post(`/po-ops/${poId}/approve`, {
                approved: true,
                comments: ''
            }).catch(err => ({ error: err, poId }))
        );
        
        const results = await Promise.all(promises);
        const success = results.filter(r => !r.error).length;
        const failed = results.filter(r => r.error).length;
        
        selectedAllPoOpsApprovals.value.clear();
        isSelectingAllPoOps.value = false;
        loadAllPendingPoOps();
        
        if (failed === 0) {
            Swal.fire('Success', `${success} Purchase Order Ops berhasil disetujui`, 'success');
        } else {
            Swal.fire('Partial Success', `${success} berhasil, ${failed} gagal`, 'warning');
        }
    } catch (error) {
        console.error('Error approving multiple PO Ops:', error);
        Swal.fire('Error', 'Gagal menyetujui Purchase Order Ops', 'error');
    }
}

// Load all PR approvals
async function loadAllPrApprovals() {
    loadingAllPr.value = true;
    try {
        const response = await axios.get('/api/purchase-requisitions/pending-approvals?limit=100');
        if (response.data.success) {
            allPrApprovals.value = response.data.purchase_requisitions || [];
        }
    } catch (error) {
        console.error('Error loading all PR approvals:', error);
    } finally {
        loadingAllPr.value = false;
    }
}

function openAllPrModal() {
    showAllPrModal.value = true;
    loadAllPrApprovals();
    // Reset selection when opening modal
    isSelectingAllPr.value = false;
    selectedAllPrApprovals.value.clear();
}

// Multi-select functions for All PR Modal
function toggleAllPrSelection(prId) {
    if (selectedAllPrApprovals.value.has(prId)) {
        selectedAllPrApprovals.value.delete(prId);
    } else {
        selectedAllPrApprovals.value.add(prId);
    }
}

function selectAllAllPrApprovals() {
    filteredAllPrApprovals.value.forEach(pr => {
        selectedAllPrApprovals.value.add(pr.id);
    });
}

async function approveMultipleAllPr() {
    if (selectedAllPrApprovals.value.size === 0) {
        Swal.fire('Warning', 'Pilih minimal satu Purchase Requisition untuk di-approve', 'warning');
        return;
    }
    
    const result = await Swal.fire({
        title: 'Approve Multiple PRs?',
        text: `Apakah Anda yakin ingin approve ${selectedAllPrApprovals.value.size} Purchase Requisition?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Approve',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10b981',
    });
    
    if (!result.isConfirmed) return;
    
    try {
        Swal.fire({
            title: 'Processing...',
            text: 'Sedang memproses approval...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        const prIds = Array.from(selectedAllPrApprovals.value);
        const promises = prIds.map(prId => 
            axios.post(`/purchase-requisitions/${prId}/approve`).catch(err => ({ error: err, prId }))
        );
        
        const results = await Promise.all(promises);
        const success = results.filter(r => !r.error).length;
        const failed = results.filter(r => r.error).length;
        
        // Collect error messages
        const errorMessages = results
            .filter(r => r.error)
            .map(r => {
                const error = r.error;
                if (error.response?.data?.message) {
                    return `PR ${r.prId}: ${error.response.data.message}`;
                } else if (error.response?.data?.errors?.budget_exceeded) {
                    const budgetError = error.response.data.errors.budget_exceeded;
                    return `PR ${r.prId}: ${Array.isArray(budgetError) ? budgetError[0] : budgetError}`;
                }
                return `PR ${r.prId}: Gagal menyetujui`;
            });
        
        selectedAllPrApprovals.value.clear();
        isSelectingAllPr.value = false;
        loadAllPrApprovals();
        
        if (failed === 0) {
            Swal.fire('Success', `${success} Purchase Requisition berhasil disetujui`, 'success');
        } else {
            const errorText = errorMessages.length > 0 
                ? errorMessages.join('\n') 
                : `${failed} PR gagal disetujui`;
            Swal.fire({
                icon: 'warning',
                title: 'Partial Success',
                html: `${success} berhasil, ${failed} gagal<br><br><small style="text-align: left; display: block;">${errorText}</small>`,
                confirmButtonColor: '#3085d6',
            });
        }
    } catch (error) {
        console.error('Error approving multiple PRs:', error);
        let errorMessage = 'Gagal menyetujui Purchase Requisition';
        if (error.response?.data?.message) {
            errorMessage = error.response.data.message;
        }
        Swal.fire('Error', errorMessage, 'error');
    }
}

// Filtered all PR approvals
const filteredAllPrApprovals = computed(() => {
    let result = [...allPrApprovals.value];
    
    // Search
    if (prSearchQuery.value) {
        const q = prSearchQuery.value.toLowerCase();
        result = result.filter(pr => {
            const number = (pr.pr_number || '').toLowerCase();
            const title = (pr.title || '').toLowerCase();
            const division = (pr.division?.nama_divisi || '').toLowerCase();
            const outlet = (pr.outlet?.nama_outlet || '').toLowerCase();
            const creator = (pr.creator?.nama_lengkap || pr.created_by_name || '').toLowerCase();
            return number.includes(q) || title.includes(q) || division.includes(q) || outlet.includes(q) || creator.includes(q);
        });
    }
    
    // Status filter
    if (prStatusFilter.value) {
        result = result.filter(pr => (pr.status || '').toString().toUpperCase() === prStatusFilter.value.toUpperCase());
    }
    
    // Mode filter
    if (prModeFilter.value) {
        result = result.filter(pr => (pr.mode || '') === prModeFilter.value);
    }
    
    // Date filter
    if (prDateFilter.value) {
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        result = result.filter(pr => {
            const d = new Date(pr.created_at);
            switch (prDateFilter.value) {
                case 'today':
                    return d >= today;
                case 'week':
                    return d >= new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
                case 'month':
                    return d >= new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);
                default:
                    return true;
            }
        });
    }
    
    // Sort
    result.sort((a, b) => {
        switch (prSortBy.value) {
            case 'oldest':
                return new Date(a.created_at) - new Date(b.created_at);
            case 'number':
                return (a.pr_number || '').localeCompare(b.pr_number || '');
            case 'amount':
                return (b.amount || 0) - (a.amount || 0);
            case 'newest':
            default:
                return new Date(b.created_at) - new Date(a.created_at);
        }
    });
    
    return result;
});

// Load active sanctions
async function loadActiveSanctions() {
    loadingSanctions.value = true;
    try {
        const response = await axios.get('/api/coaching/user-sanctions');
        if (response.data.success) {
            activeSanctions.value = response.data.active_sanctions;
        }
    } catch (error) {
        console.error('Error loading active sanctions:', error);
    } finally {
        loadingSanctions.value = false;
    }
}

// Load coaching approvals
async function loadCoachingApprovals() {
    loadingCoachingApprovals.value = true;
    try {
        const response = await axios.get('/api/coaching/pending-approvals');
        if (response.data.success) {
            pendingCoachingApprovals.value = response.data.pending_approvals;
        }
    } catch (error) {
        console.error('Error loading coaching approvals:', error);
    } finally {
        loadingCoachingApprovals.value = false;
    }
}

// Buka modal seluruh approval coaching dan ambil data lengkap,
// karena daftar awal Home hanya memuat maksimal 30 approval per jenis.
function openAllCoachingApprovalsModal() {
    coachingSearchQuery.value = '';
    showAllCoachingApprovalsModal.value = true;
    loadCoachingApprovals();
}

// Saring approval coaching berdasarkan karyawan, supervisor, approver, pelanggaran, dan sanksi.
const filteredCoachingApprovals = computed(() => {
    const query = coachingSearchQuery.value.trim().toLowerCase();
    if (!query) return pendingCoachingApprovals.value;

    return pendingCoachingApprovals.value.filter(approval => {
        const values = [
            approval.employee_name,
            approval.supervisor_name,
            approval.approver_name,
            approval.violation_details,
            ...coachingDisciplinaryActions(approval).map(action => action.name),
        ];
        return values.some(value => String(value ?? '').toLowerCase().includes(query));
    });
});

function normalizeJustAcademyHomeSchedules(raw) {
    if (!raw) return { participant: [], trainer: [] };
    if (Array.isArray(raw)) {
        const participant = [];
        const trainer = [];
        for (const item of raw) {
            const roles = item.roles || [item.role || 'participant'];
            if (roles.includes('trainer')) trainer.push(item);
            if (roles.includes('participant') || !roles.includes('trainer')) participant.push(item);
        }
        return { participant, trainer };
    }
    return {
        participant: raw.participant || [],
        trainer: raw.trainer || [],
    };
}

async function loadJustAcademySchedules() {
    loadingJustAcademySchedules.value = true;
    try {
        const response = await axios.get('/api/just-academy/home-schedules');
        if (response.data.success) {
            justAcademySchedules.value = normalizeJustAcademyHomeSchedules(response.data.data);
        }
    } catch (error) {
        console.error('Error loading Just Academy schedules:', error);
    } finally {
        loadingJustAcademySchedules.value = false;
    }
}

// Approve coaching
async function approveCoaching(coachingId, approverId) {
    try {
        const response = await axios.post(`/coaching/${coachingId}/approve`, {
            approver_id: approverId,
            comments: ''
        });
        
        if (response.data.message) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: response.data.message,
                timer: 2000,
                showConfirmButton: false
            });
            
            // Reload approvals
            loadCoachingApprovals();
        }
    } catch (error) {
        console.error('Error approving coaching:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Gagal menyetujui coaching'
        });
    }
}

// Reject coaching
async function rejectCoaching(coachingId, approverId) {
    const { value: comments } = await Swal.fire({
        title: 'Tolak Coaching',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Masukkan alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!'
            }
        }
    });

    if (comments) {
        try {
            const response = await axios.post(`/coaching/${coachingId}/reject`, {
                approver_id: approverId,
                comments: comments
            });
            
            if (response.data.message) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.data.message,
                    timer: 2000,
                    showConfirmButton: false
                });
                
                // Reload approvals
                loadCoachingApprovals();
            }
        } catch (error) {
            console.error('Error rejecting coaching:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gagal menolak coaching'
            });
        }
    }
}

async function approveNpdPlanReport(reportId) {
    try {
        const response = await axios.post(`/npd-plan-report/${reportId}/approve`, {
            action: 'approve',
            comments: '',
        });
        if (response.data.success) {
            Swal.fire({ icon: 'success', title: 'Berhasil', text: response.data.message, timer: 2000, showConfirmButton: false });
            loadAllPendingApprovalsOptimized();
        }
    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Error', text: error.response?.data?.message || 'Gagal approve report' });
    }
}

async function rejectNpdPlanReport(reportId) {
    const { value: comments } = await Swal.fire({
        title: 'Not Approved — NPD Report',
        input: 'textarea',
        inputLabel: 'Alasan',
        inputPlaceholder: 'Masukkan alasan...',
        showCancelButton: true,
        confirmButtonText: 'Not Approved',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        inputValidator: (value) => (!value ? 'Alasan wajib diisi!' : undefined),
    });

    if (!comments) return;

    try {
        const response = await axios.post(`/npd-plan-report/${reportId}/approve`, {
            action: 'reject',
            comments,
        });
        if (response.data.success) {
            Swal.fire({ icon: 'success', title: 'Berhasil', text: response.data.message, timer: 2000, showConfirmButton: false });
            loadAllPendingApprovalsOptimized();
        }
    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Error', text: error.response?.data?.message || 'Gagal memproses approval' });
    }
}

async function requiresRevisionNpdPlanReport(reportId) {
    const { value: comments } = await Swal.fire({
        title: 'Requires Revision — NPD Report',
        input: 'textarea',
        inputLabel: 'Catatan Revisi',
        inputPlaceholder: 'Masukkan catatan revisi...',
        showCancelButton: true,
        confirmButtonText: 'Requires Revision',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#f59e0b',
        inputValidator: (value) => (!value ? 'Catatan revisi wajib diisi!' : undefined),
    });

    if (!comments) return;

    try {
        const response = await axios.post(`/npd-plan-report/${reportId}/approve`, {
            action: 'requires_revision',
            comments,
        });
        if (response.data.success) {
            Swal.fire({ icon: 'success', title: 'Berhasil', text: response.data.message, timer: 2000, showConfirmButton: false });
            loadAllPendingApprovalsOptimized();
        }
    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Error', text: error.response?.data?.message || 'Gagal memproses revisi' });
    }
}

function openNpdPlanReportDetail(reportId) {
    router.visit(`/npd-plan-report/${reportId}`);
}

async function approveEmployeeOnboarding(approval) {
    if (processingEoApprovalId.value === approval.submission_id) return;
    processingEoApprovalId.value = approval.submission_id;
    try {
        const response = await axios.post(route('employee-onboarding.approve', approval.id), {
            week_number: approval.week_number,
            action: 'approve',
            comments: '',
        });
        if (response.data.success) {
            pendingEmployeeOnboardingApprovals.value = pendingEmployeeOnboardingApprovals.value.filter(
                (row) => row.submission_id !== approval.submission_id,
            );
            try {
                await axios.post(route('pending-approvals.clear-cache'));
            } catch (_) {
                // ignore cache clear failure
            }
            Swal.fire({ icon: 'success', title: 'Berhasil', text: response.data.message, timer: 2000, showConfirmButton: false });
            await loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: response.data.message || 'Gagal approve onboarding' });
        }
    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Error', text: error.response?.data?.message || 'Gagal approve onboarding' });
    } finally {
        processingEoApprovalId.value = null;
    }
}

async function rejectEmployeeOnboarding(approval) {
    if (processingEoApprovalId.value === approval.submission_id) return;
    const { value: comments } = await Swal.fire({
        title: 'Tolak — Employee Onboarding',
        input: 'textarea',
        inputLabel: 'Alasan',
        inputPlaceholder: 'Masukkan alasan...',
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        inputValidator: (value) => (!value ? 'Alasan wajib diisi!' : undefined),
    });

    if (!comments) return;

    processingEoApprovalId.value = approval.submission_id;
    try {
        const response = await axios.post(route('employee-onboarding.approve', approval.id), {
            week_number: approval.week_number,
            action: 'reject',
            comments,
        });
        if (response.data.success) {
            pendingEmployeeOnboardingApprovals.value = pendingEmployeeOnboardingApprovals.value.filter(
                (row) => row.submission_id !== approval.submission_id,
            );
            try {
                await axios.post(route('pending-approvals.clear-cache'));
            } catch (_) {}
            Swal.fire({ icon: 'success', title: 'Berhasil', text: response.data.message, timer: 2000, showConfirmButton: false });
            await loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: response.data.message || 'Gagal memproses approval' });
        }
    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Error', text: error.response?.data?.message || 'Gagal memproses approval' });
    } finally {
        processingEoApprovalId.value = null;
    }
}

async function requiresRevisionEmployeeOnboarding(approval) {
    if (processingEoApprovalId.value === approval.submission_id) return;
    const { value: comments } = await Swal.fire({
        title: 'Requires Revision — Employee Onboarding',
        input: 'textarea',
        inputLabel: 'Catatan Revisi',
        inputPlaceholder: 'Masukkan catatan revisi...',
        showCancelButton: true,
        confirmButtonText: 'Requires Revision',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#f59e0b',
        inputValidator: (value) => (!value ? 'Catatan revisi wajib diisi!' : undefined),
    });

    if (!comments) return;

    processingEoApprovalId.value = approval.submission_id;
    try {
        const response = await axios.post(route('employee-onboarding.approve', approval.id), {
            week_number: approval.week_number,
            action: 'requires_revision',
            comments,
        });
        if (response.data.success) {
            pendingEmployeeOnboardingApprovals.value = pendingEmployeeOnboardingApprovals.value.filter(
                (row) => row.submission_id !== approval.submission_id,
            );
            try {
                await axios.post(route('pending-approvals.clear-cache'));
            } catch (_) {}
            Swal.fire({ icon: 'success', title: 'Berhasil', text: response.data.message, timer: 2000, showConfirmButton: false });
            await loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: response.data.message || 'Gagal memproses revisi' });
        }
    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Error', text: error.response?.data?.message || 'Gagal memproses revisi' });
    } finally {
        processingEoApprovalId.value = null;
    }
}

function openEmployeeOnboardingDetail(approval) {
    router.visit(`/employee-onboarding/${approval.id}`);
}

// Show PR approval details
async function showPrApprovalDetails(prId) {
    try {
        // Close "All PR" modal if open
        if (showAllPrModal.value) {
            showAllPrModal.value = false;
        }
        
        const response = await axios.get(`/api/purchase-requisitions/${prId}/approval-details`);
        if (response.data.success) {
            selectedPrApproval.value = response.data.purchase_requisition;
            prApprovalBudgetInfo.value = response.data.budget_info || null;
            prModeSpecificData.value = response.data.mode_specific_data || null;
            if (response.data.purchase_requisition?.mode === 'kasbon' && response.data.mode_specific_data) {
                const m = response.data.mode_specific_data;
                const amtStr = formatKasbonAmountForInput(m.kasbon_amount);
                const termNum = parseInt(String(m.kasbon_termin ?? '1').replace(/[^\d]/g, ''), 10);
                const term = Number.isFinite(termNum) && termNum >= 1 ? termNum : 1;
                prApprovalKasbonAmountInput.value = amtStr;
                prApprovalKasbonTerminInput.value = String(term);
                prApprovalKasbonAmountOriginal.value = amtStr ? parseRupiahInput(amtStr) : null;
                prApprovalKasbonTerminOriginal.value = term;
            } else {
                prApprovalKasbonAmountOriginal.value = null;
                prApprovalKasbonTerminOriginal.value = null;
            }
            
            // Debug logging
            console.log('Budget Info:', prApprovalBudgetInfo.value);
            console.log('PR Mode:', selectedPrApproval.value?.mode);
            console.log('Category ID:', selectedPrApproval.value?.category_id);
            
            showPrApprovalModal.value = true;
        }
    } catch (error) {
        console.error('Error loading PR approval details:', error);
        Swal.fire('Error', 'Gagal memuat detail Purchase Requisition', 'error');
    }
}

// Get mode label
function getPrModeLabel(mode) {
    const labels = {
        'pr_ops': 'Purchase Requisition',
        'purchase_payment': 'Payment Application',
        'pr_assets': 'PR Assets',
        'travel_application': 'Travel Application',
        'kasbon': 'Kasbon'
    };
    return labels[mode] || mode;
}

// Get mode badge class
function getPrModeBadgeClass(mode) {
    const classes = {
        'pr_ops': 'bg-blue-100 text-blue-800',
        'purchase_payment': 'bg-green-100 text-green-800',
        'pr_assets': 'bg-teal-100 text-teal-800',
        'travel_application': 'bg-purple-100 text-purple-800',
        'kasbon': 'bg-orange-100 text-orange-800'
    };
    return classes[mode] || 'bg-gray-100 text-gray-800';
}

// Group items by outlet and category for pr_ops, purchase_payment, and pr_assets modes
function getGroupedItems(items) {
    if (!items || items.length === 0) return {};
    
    const grouped = {};
    items.forEach(item => {
        // For legacy data without outlet_id, use main PR outlet or 'General'
        const outletId = item.outlet_id || 'no-outlet';
        const outletName = item.outlet?.nama_outlet || (selectedPrApproval.value?.outlet?.nama_outlet || 'General');
        // For legacy data without category_id, use main PR category or 'General'
        const categoryId = item.category_id || 'no-category';
        const category = item.category || selectedPrApproval.value?.category;
        let categoryName = 'General';
        if (category) {
            categoryName = category.division ? `[${category.division}] ${category.name}` : category.name;
        } else if (selectedPrApproval.value?.category) {
            const cat = selectedPrApproval.value.category;
            categoryName = cat.division ? `[${cat.division}] ${cat.name}` : cat.name;
        }
        
        if (!grouped[outletId]) {
            grouped[outletId] = {
                outlet_id: outletId,
                outlet_name: outletName,
                categories: {}
            };
        }
        
        if (!grouped[outletId].categories[categoryId]) {
            grouped[outletId].categories[categoryId] = {
                category_id: categoryId,
                category_name: categoryName,
                items: []
            };
        }
        
        grouped[outletId].categories[categoryId].items.push(item);
    });
    
    return grouped;
}

// Group attachments by outlet
function getGroupedAttachments(attachments) {
    if (!attachments || attachments.length === 0) return {};
    
    const grouped = {};
    attachments.forEach(attachment => {
        // For legacy data without outlet_id, use main PR outlet or 'General'
        const outletId = attachment.outlet_id || 'no-outlet';
        const outletName = attachment.outlet?.nama_outlet || (selectedPrApproval.value?.outlet?.nama_outlet || 'General');
        
        if (!grouped[outletId]) {
            grouped[outletId] = {
                outlet_id: outletId,
                outlet_name: outletName,
                attachments: []
            };
        }
        
        grouped[outletId].attachments.push(attachment);
    });
    
    return grouped;
}

// Toggle PR approval selection
function togglePrApprovalSelection(prId) {
    if (selectedPrApprovals.value.has(prId)) {
        selectedPrApprovals.value.delete(prId);
    } else {
        selectedPrApprovals.value.add(prId);
    }
}

// Select all PR approvals
function selectAllPrApprovals() {
    pendingPrApprovals.value.forEach(pr => {
        selectedPrApprovals.value.add(pr.id);
    });
}

// Approve multiple PRs
async function approveMultiplePr() {
    if (selectedPrApprovals.value.size === 0) {
        Swal.fire('Warning', 'Pilih minimal satu Purchase Requisition untuk di-approve', 'warning');
        return;
    }
    
    const result = await Swal.fire({
        title: 'Approve Multiple PRs?',
        text: `Apakah Anda yakin ingin approve ${selectedPrApprovals.value.size} Purchase Requisition?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Approve',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10b981',
    });
    
    if (!result.isConfirmed) return;
    
    try {
        Swal.fire({
            title: 'Processing...',
            text: 'Sedang memproses approval...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        const prIds = Array.from(selectedPrApprovals.value);
        const promises = prIds.map(prId => 
            axios.post(`/purchase-requisitions/${prId}/approve`).catch(err => ({ error: err, prId }))
        );
        
        const results = await Promise.all(promises);
        const success = results.filter(r => !r.error).length;
        const failed = results.filter(r => r.error).length;
        
        // Collect error messages
        const errorMessages = results
            .filter(r => r.error)
            .map(r => {
                const error = r.error;
                if (error.response?.data?.message) {
                    return `PR ${r.prId}: ${error.response.data.message}`;
                } else if (error.response?.data?.errors?.budget_exceeded) {
                    const budgetError = error.response.data.errors.budget_exceeded;
                    return `PR ${r.prId}: ${Array.isArray(budgetError) ? budgetError[0] : budgetError}`;
                }
                return `PR ${r.prId}: Gagal menyetujui`;
            });
        
        selectedPrApprovals.value.clear();
        isSelectingPrApprovals.value = false;
        loadPendingPrApprovals();
        
        if (failed === 0) {
            Swal.fire('Success', `${success} Purchase Requisition berhasil disetujui`, 'success');
        } else {
            const errorText = errorMessages.length > 0 
                ? errorMessages.join('\n') 
                : `${failed} PR gagal disetujui`;
            Swal.fire({
                icon: 'warning',
                title: 'Partial Success',
                html: `${success} berhasil, ${failed} gagal<br><br><small style="text-align: left; display: block;">${errorText}</small>`,
                confirmButtonColor: '#3085d6',
            });
        }
    } catch (error) {
        console.error('Error approving multiple PRs:', error);
        let errorMessage = 'Gagal menyetujui Purchase Requisition';
        if (error.response?.data?.message) {
            errorMessage = error.response.data.message;
        }
        Swal.fire('Error', errorMessage, 'error');
    }
}

// Approve PR
async function approvePr(prId) {
    try {
        const payload = {};
        if (selectedPrApproval.value?.mode === 'kasbon') {
            const amt = parseRupiahInput(prApprovalKasbonAmountInput.value);
            const term = parseInt(String(prApprovalKasbonTerminInput.value ?? '').replace(/[^\d]/g, ''), 10);
            if (!Number.isFinite(amt) || amt < 1) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Nilai kasbon tidak valid',
                    text: 'Masukkan nominal kasbon (angka, minimal Rp 1).',
                    confirmButtonColor: '#F59E0B',
                });
                return;
            }
            if (amt > 999999999999) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Nilai kasbon terlalu besar',
                    text: 'Nominal melebihi batas yang diizinkan.',
                    confirmButtonColor: '#F59E0B',
                });
                return;
            }
            if (!Number.isFinite(term) || term < 1) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Termin tidak valid',
                    text: 'Masukkan jumlah termin potong gaji (minimal 1).',
                    confirmButtonColor: '#F59E0B',
                });
                return;
            }
            if (term > 255) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Termin tidak valid',
                    text: 'Termin maksimal 255 (batas sistem).',
                    confirmButtonColor: '#F59E0B',
                });
                return;
            }
            const origAmt = prApprovalKasbonAmountOriginal.value;
            const origTerm = prApprovalKasbonTerminOriginal.value;
            const amountChanged = origAmt == null || amt !== origAmt;
            const terminChanged = origTerm == null || term !== origTerm;
            if (amountChanged || terminChanged) {
                payload.kasbon_amount = amt;
                payload.kasbon_termin = term;
            }
        }
        const response = await axios.post(`/purchase-requisitions/${prId}/approve`, payload);
        if (response.status === 200) {
            Swal.fire('Success', 'Purchase Requisition berhasil disetujui', 'success');
            showPrApprovalModal.value = false;
            loadPendingPrApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error approving PR:', error);
        let errorMessage = 'Gagal menyetujui Purchase Requisition';
        
        // Extract specific error message from response
        if (error.response?.data?.message) {
            errorMessage = error.response.data.message;
        } else if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            if (errors.budget_exceeded) {
                errorMessage = Array.isArray(errors.budget_exceeded) 
                    ? errors.budget_exceeded[0] 
                    : errors.budget_exceeded;
            } else {
                errorMessage = Object.values(errors).flat().join(', ');
            }
        }
        
        Swal.fire({
            icon: 'error',
            title: 'Gagal Menyetujui PR',
            text: errorMessage,
            confirmButtonColor: '#3085d6',
        });
    }
}

// Reject PR
async function rejectPr(prId, reason) {
    try {
        const response = await axios.post(`/purchase-requisitions/${prId}/reject`, {
            rejection_reason: reason
        });
        if (response.status === 200) {
            Swal.fire('Success', 'Purchase Requisition berhasil ditolak', 'success');
            showPrApprovalModal.value = false;
            loadPendingPrApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error rejecting PR:', error);
        Swal.fire('Error', 'Gagal menolak Purchase Requisition', 'error');
    }
}

// Outlet Stock Adjustment approval functions
async function showStockAdjustmentApprovalDetails(adjustmentId) {
    try {
        const response = await axios.get(`/api/outlet-food-inventory-adjustment/${adjustmentId}/approval-details`);
        if (response.data.success) {
            selectedStockAdjustmentApproval.value = response.data;
            showStockAdjustmentApprovalModal.value = true;
        }
    } catch (error) {
        console.error('Error loading Stock Adjustment approval details:', error);
        Swal.fire('Error', 'Gagal memuat detail Outlet Stock Adjustment', 'error');
    }
}

async function approveStockAdjustment(adjustmentId) {
    try {
        const result = await Swal.fire({
            title: 'Setujui Outlet Stock Adjustment?',
            text: 'Tindakan ini akan meneruskan ke approver berikutnya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Setujui',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#10B981',
            cancelButtonColor: '#6B7280'
        });
        
        if (!result.isConfirmed) return;
        
        const response = await axios.post(`/outlet-food-inventory-adjustment/${adjustmentId}/approve`, {
            note: ''
        });
        
        if (response.status === 200 || response.data?.success) {
            Swal.fire('Success', 'Outlet Stock Adjustment berhasil disetujui', 'success');
            showStockAdjustmentApprovalModal.value = false;
            loadPendingStockAdjustmentApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error approving Stock Adjustment:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui Outlet Stock Adjustment', 'error');
    }
}

async function rejectStockAdjustment(adjustmentId, reason) {
    try {
        const response = await axios.post(`/outlet-food-inventory-adjustment/${adjustmentId}/reject`, {
            rejection_reason: reason
        });
        
        if (response.status === 200 || response.data?.success) {
            Swal.fire('Success', 'Outlet Stock Adjustment berhasil ditolak', 'success');
            showStockAdjustmentApprovalModal.value = false;
            loadPendingStockAdjustmentApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error rejecting Stock Adjustment:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menolak Outlet Stock Adjustment', 'error');
    }
}

function showRejectStockAdjustmentModal(adjustmentId) {
    Swal.fire({
        title: 'Tolak Outlet Stock Adjustment?',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Masukkan alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            rejectStockAdjustment(adjustmentId, result.value);
        }
    });
}

// Warehouse Stock Adjustment approval functions
async function showWarehouseStockAdjustmentApprovalDetails(adjustmentId) {
    try {
        const response = await axios.get(`/api/food-inventory-adjustment/${adjustmentId}/approval-details`);
        if (response.data.success) {
            selectedWarehouseStockAdjustmentApproval.value = response.data;
            showWarehouseStockAdjustmentApprovalModal.value = true;
        }
    } catch (error) {
        console.error('Error loading Warehouse Stock Adjustment approval details:', error);
        Swal.fire('Error', 'Gagal memuat detail Warehouse Stock Adjustment', 'error');
    }
}

async function approveWarehouseStockAdjustment(adjustmentId) {
    try {
        const result = await Swal.fire({
            title: 'Setujui Warehouse Stock Adjustment?',
            text: 'Tindakan ini akan meneruskan ke approver berikutnya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Setujui',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#10B981',
            cancelButtonColor: '#6B7280'
        });
        
        if (!result.isConfirmed) return;
        
        const response = await axios.post(`/api/food-inventory-adjustment/${adjustmentId}/approve`, {
            note: ''
        });
        
        if (response.status === 200 || response.data?.success) {
            Swal.fire('Success', 'Warehouse Stock Adjustment berhasil disetujui', 'success');
            showWarehouseStockAdjustmentApprovalModal.value = false;
            loadPendingWarehouseStockAdjustmentApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error approving Warehouse Stock Adjustment:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui Warehouse Stock Adjustment', 'error');
    }
}

async function rejectWarehouseStockAdjustment(adjustmentId, reason) {
    try {
        const response = await axios.post(`/api/food-inventory-adjustment/${adjustmentId}/reject`, {
            rejection_reason: reason
        });
        
        if (response.status === 200 || response.data?.success) {
            Swal.fire('Success', 'Warehouse Stock Adjustment berhasil ditolak', 'success');
            showWarehouseStockAdjustmentApprovalModal.value = false;
            loadPendingWarehouseStockAdjustmentApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error rejecting Warehouse Stock Adjustment:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menolak Warehouse Stock Adjustment', 'error');
    }
}

function showRejectWarehouseStockAdjustmentModal(adjustmentId) {
    Swal.fire({
        title: 'Tolak Warehouse Stock Adjustment?',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Masukkan alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            rejectWarehouseStockAdjustment(adjustmentId, result.value);
        }
    });
}

// Open all Warehouse Stock Adjustment modal
function openAllWarehouseStockAdjustmentModal() {
    showAllWarehouseStockAdjustmentModal.value = true;
}

// Computed for filtered Warehouse Stock Adjustment approvals
const filteredWarehouseStockAdjustmentApprovals = computed(() => {
    let filtered = [...pendingWarehouseStockAdjustmentApprovals.value];
    
    // Search filter
    if (warehouseStockAdjustmentSearchQuery.value) {
        const query = warehouseStockAdjustmentSearchQuery.value.toLowerCase();
        filtered = filtered.filter(adj => 
            (adj.number || '').toLowerCase().includes(query) ||
            (adj.warehouse?.name || '').toLowerCase().includes(query) ||
            (adj.creator?.nama_lengkap || '').toLowerCase().includes(query) ||
            (adj.type === 'in' ? 'stock in' : 'stock out').toLowerCase().includes(query)
        );
    }
    
    // Type filter
    if (warehouseStockAdjustmentTypeFilter.value) {
        filtered = filtered.filter(adj => adj.type === warehouseStockAdjustmentTypeFilter.value);
    }
    
    // Date filter
    if (warehouseStockAdjustmentDateFilter.value) {
        const now = new Date();
        if (warehouseStockAdjustmentDateFilter.value === 'today') {
            filtered = filtered.filter(adj => {
                const adjDate = new Date(adj.date);
                return adjDate.toDateString() === now.toDateString();
            });
        } else if (warehouseStockAdjustmentDateFilter.value === 'week') {
            const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
            filtered = filtered.filter(adj => new Date(adj.date) >= weekAgo);
        } else if (warehouseStockAdjustmentDateFilter.value === 'month') {
            const monthAgo = new Date(now.getTime() - 30 * 24 * 60 * 60 * 1000);
            filtered = filtered.filter(adj => new Date(adj.date) >= monthAgo);
        }
    }
    
    // Sort
    if (warehouseStockAdjustmentSortBy.value === 'newest') {
        filtered.sort((a, b) => new Date(b.date || b.created_at) - new Date(a.date || a.created_at));
    } else if (warehouseStockAdjustmentSortBy.value === 'oldest') {
        filtered.sort((a, b) => new Date(a.date || a.created_at) - new Date(b.date || b.created_at));
    } else if (warehouseStockAdjustmentSortBy.value === 'number') {
        filtered.sort((a, b) => (a.number || '').localeCompare(b.number || ''));
    }
    
    return filtered;
});

// Clear Warehouse Stock Adjustment filters
function clearWarehouseStockAdjustmentFilters() {
    warehouseStockAdjustmentSearchQuery.value = '';
    warehouseStockAdjustmentTypeFilter.value = '';
    warehouseStockAdjustmentDateFilter.value = '';
    warehouseStockAdjustmentSortBy.value = 'newest';
}

// Category Cost Outlet approval functions
async function showCategoryCostApprovalDetails(headerId) {
    try {
        const response = await axios.get(`/api/outlet-internal-use-waste/${headerId}/approval-details`);
        if (response.data.success) {
            selectedCategoryCostApproval.value = response.data;
            showCategoryCostApprovalModal.value = true;
        }
    } catch (error) {
        console.error('Error loading Category Cost approval details:', error);
        Swal.fire('Error', 'Gagal memuat detail Category Cost Outlet', 'error');
    }
}

async function approveCategoryCost(headerId) {
    try {
        const response = await axios.post(`/outlet-internal-use-waste/${headerId}/approve`);
        if (response.data.success) {
            Swal.fire('Success', response.data.message, 'success');
            showCategoryCostApprovalModal.value = false;
            loadPendingCategoryCostApprovals(); // Reload the list
        } else {
            Swal.fire('Error', response.data.message || 'Gagal menyetujui Category Cost Outlet', 'error');
        }
    } catch (error) {
        console.error('Error approving Category Cost:', error);
        const errorMessage = error.response?.data?.message || 'Gagal menyetujui Category Cost Outlet';
        
        // Format error message with line breaks as HTML
        const formattedMessage = errorMessage.replace(/\n/g, '<br>');
        
        Swal.fire({
            icon: 'error',
            title: 'Stock Tidak Mencukupi',
            html: formattedMessage,
            confirmButtonText: 'OK',
            customClass: {
                popup: 'text-left',
                htmlContainer: 'text-left'
            }
        });
    }
}

async function rejectCategoryCost(headerId, reason) {
    try {
        const response = await axios.post(`/outlet-internal-use-waste/${headerId}/reject`, {
            rejection_reason: reason
        });
        if (response.data.success) {
            Swal.fire('Success', 'Category Cost Outlet berhasil ditolak', 'success');
            showCategoryCostApprovalModal.value = false;
            loadPendingCategoryCostApprovals(); // Reload the list
        } else {
            Swal.fire('Error', response.data.message || 'Gagal menolak Category Cost Outlet', 'error');
        }
    } catch (error) {
        console.error('Error rejecting Category Cost:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menolak Category Cost Outlet', 'error');
    }
}

function showRejectCategoryCostModal(headerId) {
    Swal.fire({
        title: 'Tolak Category Cost Outlet',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Masukkan alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) {
                return 'Anda harus mengisi alasan penolakan!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            rejectCategoryCost(headerId, result.value);
        }
    });
}

function typeLabelCategoryCost(type) {
    if (type === 'internal_use') return 'Internal Use';
    if (type === 'spoil') return 'Spoil';
    if (type === 'waste') return 'Waste';
    if (type === 'usage') return 'Usage';
    if (type === 'stock_cut') return 'Usage';
    if (type === 'r_and_d') return 'R & D';
    if (type === 'marketing') return 'Marketing';
    if (type === 'non_commodity') return 'Non Commodity';
    if (type === 'guest_supplies') return 'Guest Supplies';
    if (type === 'wrong_maker') return 'Wrong Maker';
    if (type === 'training') return 'Training';
    return type;
}

// Lost & Breakage approval functions
async function loadPendingLostBreakageApprovals() {
    loadingLostBreakageApprovals.value = true;
    try {
        const response = await axios.get('/lost-breakage-approvals/pending');
        if (response.data.success) {
            pendingLostBreakageApprovals.value = response.data.headers;
        }
    } catch (error) {
        console.error('Error loading pending Lost & Breakage approvals:', error);
    } finally {
        loadingLostBreakageApprovals.value = false;
    }
}

async function loadPendingQa2CapApprovals() {
    loadingQa2CapApprovals.value = true;
    try {
        const response = await axios.get('/qa2-audits/cap-approvals/pending');
        if (response.data.success) {
            pendingQa2CapApprovals.value = response.data.audits || [];
        }
    } catch (error) {
        console.error('Error loading pending QA2 CAP approvals:', error);
    } finally {
        loadingQa2CapApprovals.value = false;
    }
}

function showQa2CapApprovalDetails(auditId) {
    selectedQa2CapAuditId.value = auditId;
    showQa2CapApprovalModal.value = true;
}

function onQa2CapApprovalProcessed() {
    loadAllPendingApprovalsOptimized();
}

async function loadPendingAssetTransferApprovals() {
    loadingAssetTransferApprovals.value = true;
    try {
        const response = await axios.get('/asset-transfer-approvals/pending');
        if (response.data.success) {
            pendingAssetTransferApprovals.value = response.data.headers;
        }
    } catch (error) {
        console.error('Error loading pending Asset Transfer approvals:', error);
    } finally {
        loadingAssetTransferApprovals.value = false;
    }
}

async function loadPendingAssetAdjustmentApprovals() {
    loadingAssetAdjustmentApprovals.value = true;
    try {
        const response = await axios.get('/asset-adjustment-approvals/pending');
        if (response.data.success) {
            pendingAssetAdjustmentApprovals.value = response.data.headers;
        }
    } catch (error) {
        console.error('Error loading pending Asset Adjustment approvals:', error);
    } finally {
        loadingAssetAdjustmentApprovals.value = false;
    }
}

async function loadPendingAssetServiceApprovals() {
    loadingAssetServiceApprovals.value = true;
    try {
        const response = await axios.get('/asset-service-approvals/pending');
        if (response.data.success) {
            pendingAssetServiceApprovals.value = response.data.headers;
        }
    } catch (error) {
        console.error('Error loading pending Asset Service approvals:', error);
    } finally {
        loadingAssetServiceApprovals.value = false;
    }
}

const ASSET_APPROVAL_DETAIL_URLS = {
    transfer: (id) => `/api/asset-transfer/${id}/approval-details`,
    adjustment: (id) => `/api/asset-adjustment/${id}/approval-details`,
    service: (id) => `/api/asset-service/${id}/approval-details`,
    disposal: (id) => `/api/asset-disposal/${id}/approval-details`,
    owner_transfer: (id) => `/api/asset-owner-transfer/${id}/approval-details`,
};

async function showAssetModuleApprovalDetails(type, id) {
    const url = ASSET_APPROVAL_DETAIL_URLS[type];
    if (!url) return;
    try {
        const response = await axios.get(url(id));
        if (response.data.success) {
            assetModuleApprovalType.value = type;
            selectedAssetModuleApproval.value = response.data;
            showAssetModuleApprovalModal.value = true;
        }
    } catch (error) {
        console.error(`Error loading asset ${type} approval details:`, error);
        Swal.fire('Error', 'Gagal memuat detail approval', 'error');
    }
}

function showAssetTransferApprovalDetails(id) {
    showAssetModuleApprovalDetails('transfer', id);
}

function showAssetAdjustmentApprovalDetails(id) {
    showAssetModuleApprovalDetails('adjustment', id);
}

function showAssetServiceApprovalDetails(id) {
    showAssetModuleApprovalDetails('service', id);
}

function showAssetOwnerTransferApprovalDetails(id) {
    showAssetModuleApprovalDetails('owner_transfer', id);
}

function onAssetModuleApprovalDone(type) {
    if (type === 'transfer') loadPendingAssetTransferApprovals();
    else if (type === 'adjustment') loadPendingAssetAdjustmentApprovals();
    else if (type === 'service') loadPendingAssetServiceApprovals();
    else if (type === 'disposal') loadPendingAssetDisposalApprovals();
    else if (type === 'owner_transfer') loadPendingAssetOwnerTransferApprovals();
    loadAllPendingApprovalsOptimized();
}

async function loadPendingAssetDisposalApprovals() {
    loadingAssetDisposalApprovals.value = true;
    try {
        const response = await axios.get('/asset-disposal-approvals/pending');
        if (response.data.success) {
            pendingAssetDisposalApprovals.value = response.data.headers;
        }
    } catch (error) {
        console.error('Error loading pending Asset Disposal approvals:', error);
    } finally {
        loadingAssetDisposalApprovals.value = false;
    }
}

async function loadPendingAssetOwnerTransferApprovals() {
    loadingAssetOwnerTransferApprovals.value = true;
    try {
        const response = await axios.get('/asset-owner-transfer-approvals/pending');
        if (response.data.success) {
            pendingAssetOwnerTransferApprovals.value = response.data.headers;
        }
    } catch (error) {
        console.error('Error loading pending Asset Owner Transfer approvals:', error);
    } finally {
        loadingAssetOwnerTransferApprovals.value = false;
    }
}

function showAssetDisposalApprovalDetails(id) {
    showAssetModuleApprovalDetails('disposal', id);
}

async function showLostBreakageApprovalDetails(headerId) {
    try {
        const response = await axios.get(`/api/lost-breakage/${headerId}/approval-details`);
        if (response.data.success) {
            selectedLostBreakageApproval.value = response.data;
            showLostBreakageApprovalModal.value = true;
        }
    } catch (error) {
        console.error('Error loading Lost & Breakage approval details:', error);
        Swal.fire('Error', 'Gagal memuat detail Lost & Breakage', 'error');
    }
}

async function approveLostBreakage(headerId) {
    try {
        const response = await axios.post(`/lost-breakage/${headerId}/approve`);
        if (response.data.success) {
            Swal.fire('Success', response.data.message, 'success');
            showLostBreakageApprovalModal.value = false;
            loadPendingLostBreakageApprovals();
        } else {
            Swal.fire('Error', response.data.message || 'Gagal menyetujui Lost & Breakage', 'error');
        }
    } catch (error) {
        console.error('Error approving Lost & Breakage:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui Lost & Breakage', 'error');
    }
}

async function rejectLostBreakage(headerId, reason) {
    try {
        const response = await axios.post(`/lost-breakage/${headerId}/reject`, {
            rejection_reason: reason
        });
        if (response.data.success) {
            Swal.fire('Success', 'Lost & Breakage berhasil ditolak', 'success');
            showLostBreakageApprovalModal.value = false;
            loadPendingLostBreakageApprovals();
        } else {
            Swal.fire('Error', response.data.message || 'Gagal menolak Lost & Breakage', 'error');
        }
    } catch (error) {
        console.error('Error rejecting Lost & Breakage:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menolak Lost & Breakage', 'error');
    }
}

async function approvePosVoidItemRequest(id) {
    try {
        const response = await axios.post(`/pos-void-item-requests/${id}/approve`);
        if (response.data.success) {
            Swal.fire('Berhasil', response.data.message || 'Void item disetujui.', 'success');
            loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire('Error', response.data.message || 'Gagal menyetujui', 'error');
        }
    } catch (error) {
        console.error('Error approving POS void item:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui', 'error');
    }
}

async function rejectPosVoidItemRequest(id) {
    try {
        const result = await Swal.fire({
            title: 'Tolak void item POS',
            input: 'textarea',
            inputPlaceholder: 'Alasan penolakan (opsional)',
            showCancelButton: true,
            confirmButtonText: 'Tolak',
            cancelButtonText: 'Batal',
        });
        if (!result.isConfirmed) return;
        const reason = result.value || '';
        const response = await axios.post(`/pos-void-item-requests/${id}/reject`, {
            rejection_reason: reason,
        });
        if (response.data.success) {
            Swal.fire('Berhasil', response.data.message || 'Permintaan ditolak.', 'success');
            loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire('Error', response.data.message || 'Gagal menolak', 'error');
        }
    } catch (error) {
        console.error('Error rejecting POS void item:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menolak', 'error');
    }
}

function showRejectLostBreakageModal(headerId) {
    Swal.fire({
        title: 'Tolak Lost & Breakage',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: { 'aria-label': 'Masukkan alasan penolakan' },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) return 'Anda harus mengisi alasan penolakan!';
        }
    }).then((result) => {
        if (result.isConfirmed) {
            rejectLostBreakage(headerId, result.value);
        }
    });
}

// File operations for attachments
function isImageFile(fileName) {
    const imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
    const extension = fileName.split('.').pop().toLowerCase();
    return imageExtensions.includes(extension);
}

function getFileIcon(fileName) {
    const extension = fileName.split('.').pop().toLowerCase();
    
    const iconMap = {
        'pdf': 'fa-file-pdf text-red-500',
        'doc': 'fa-file-word text-blue-500',
        'docx': 'fa-file-word text-blue-500',
        'xls': 'fa-file-excel text-green-500',
        'xlsx': 'fa-file-excel text-green-500',
        'ppt': 'fa-file-powerpoint text-orange-500',
        'pptx': 'fa-file-powerpoint text-orange-500',
        'jpg': 'fa-file-image text-purple-500',
        'jpeg': 'fa-file-image text-purple-500',
        'png': 'fa-file-image text-purple-500',
        'gif': 'fa-file-image text-purple-500',
        'webp': 'fa-file-image text-purple-500',
        'bmp': 'fa-file-image text-purple-500',
        'txt': 'fa-file-alt text-gray-500',
        'zip': 'fa-file-archive text-yellow-500',
        'rar': 'fa-file-archive text-yellow-500',
    };
    
    return iconMap[extension] || 'fa-file text-gray-500';
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function downloadFile(attachment) {
    // Create download link for PR attachments
    const link = document.createElement('a');
    link.href = `/purchase-requisitions/attachments/${attachment.id}/download`;
    link.download = attachment.file_name;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function downloadPoFile(attachment) {
    // Create download link for PO attachments
    const link = document.createElement('a');
    link.href = `/po-ops/attachments/${attachment.id}/download`;
    link.download = attachment.file_name;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function openLightbox(attachment, type = 'pr') {
    lightboxImage.value = attachment;
    lightboxType.value = type;
    showLightbox.value = true;
}

function closeLightbox() {
    showLightbox.value = false;
    lightboxImage.value = null;
}

function handleFileDownload(event, fileName) {
    // Let the browser handle the download naturally
    // The href will trigger the download
}

function handleImageError(event) {
    // If image fails to load, show a placeholder
    event.target.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="100" height="100"%3E%3Crect fill="%23ddd" width="100" height="100"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="12" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EImage%3C/text%3E%3C/svg%3E';
}

// Show reject PR modal
function showRejectPrModal(prId) {
    Swal.fire({
        title: 'Tolak Purchase Requisition',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Masukkan alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!'
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            rejectPr(prId, result.value);
        }
    });
}

// Get status color for PO Ops
function getStatusColor(status) {
    const colors = {
        'draft': 'bg-gray-100 text-gray-800',
        'submitted': 'bg-yellow-100 text-yellow-800',
        'approved': 'bg-green-100 text-green-800',
        'rejected': 'bg-red-100 text-red-800',
        'received': 'bg-blue-100 text-blue-800',
        'cancelled': 'bg-gray-100 text-gray-800',
    };
    return colors[status] || 'bg-gray-100 text-gray-800';
}

// Show Contra Bon approval details
async function showContraBonApprovalDetails(cbId) {
    try {
        // Close "All Contra Bon" modal if open
        if (showAllContraBonModal.value) {
            showAllContraBonModal.value = false;
        }
        
        // Load full details from API endpoint
        const response = await axios.get(`/api/contra-bon/${cbId}`);
        if (response.data && response.data.success && response.data.contra_bon) {
            selectedContraBonApproval.value = response.data.contra_bon;
            showContraBonApprovalModal.value = true;
        } else {
            Swal.fire('Error', response.data?.message || 'Gagal memuat detail Contra Bon', 'error');
        }
    } catch (error) {
        console.error('Error loading Contra Bon approval details:', error);
        const errorMessage = error.response?.data?.message || error.message || 'Gagal memuat detail Contra Bon';
        Swal.fire('Error', errorMessage, 'error');
    }
}

// Toggle Contra Bon approval selection
function toggleContraBonApprovalSelection(cbId) {
    if (selectedContraBonApprovals.value.has(cbId)) {
        selectedContraBonApprovals.value.delete(cbId);
    } else {
        selectedContraBonApprovals.value.add(cbId);
    }
}

// Select all Contra Bon approvals
function selectAllContraBonApprovals() {
    pendingContraBonApprovals.value.forEach(cb => {
        selectedContraBonApprovals.value.add(cb.id);
    });
}

// Approve multiple Contra Bons
async function approveMultipleContraBon() {
    if (selectedContraBonApprovals.value.size === 0) {
        Swal.fire('Warning', 'Pilih minimal satu Contra Bon untuk di-approve', 'warning');
        return;
    }
    
    const result = await Swal.fire({
        title: 'Approve Multiple Contra Bons?',
        text: `Apakah Anda yakin ingin approve ${selectedContraBonApprovals.value.size} Contra Bon?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Approve',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#3b82f6',
    });
    
    if (!result.isConfirmed) return;
    
    try {
        Swal.fire({
            title: 'Processing...',
            text: 'Sedang memproses approval...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        const cbIds = Array.from(selectedContraBonApprovals.value);
        const promises = cbIds.map(cbId => 
            axios.post(`/contra-bons/${cbId}/approve`, {
                approved: true,
                note: ''
            }).catch(err => ({ error: err, cbId }))
        );
        
        const results = await Promise.all(promises);
        const success = results.filter(r => !r.error).length;
        const failed = results.filter(r => r.error).length;
        
        selectedContraBonApprovals.value.clear();
        isSelectingContraBonApprovals.value = false;
        loadPendingContraBonApprovals();
        
        if (failed === 0) {
            Swal.fire('Success', `${success} Contra Bon berhasil disetujui`, 'success');
        } else {
            Swal.fire('Partial Success', `${success} berhasil, ${failed} gagal`, 'warning');
        }
    } catch (error) {
        console.error('Error approving multiple Contra Bons:', error);
        Swal.fire('Error', 'Gagal menyetujui Contra Bon', 'error');
    }
}

// Approve Contra Bon
async function approveContraBon(cbId) {
    try {
        const response = await axios.post(`/contra-bons/${cbId}/approve`, {
            approved: true,
            note: ''
        });
        if (response.data.success) {
            Swal.fire('Success', 'Contra Bon berhasil disetujui', 'success');
            showContraBonApprovalModal.value = false;
            loadPendingContraBonApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error approving Contra Bon:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui Contra Bon', 'error');
    }
}

// Reject Contra Bon
async function rejectContraBon(cbId, reason) {
    try {
        const response = await axios.post(`/contra-bons/${cbId}/approve`, {
            approved: false,
            note: reason
        });
        if (response.data.success) {
            Swal.fire('Success', 'Contra Bon berhasil ditolak', 'success');
            showContraBonApprovalModal.value = false;
            loadPendingContraBonApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error rejecting Contra Bon:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menolak Contra Bon', 'error');
    }
}

// Show reject Contra Bon modal
function showRejectContraBonModal(cbId) {
    Swal.fire({
        title: 'Tolak Contra Bon',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Masukkan alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#ef4444',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            rejectContraBon(cbId, result.value);
        }
    });
}

async function showPoOpsApprovalDetails(poId) {
    try {
        // Close "All" modal first if it's open
        if (showAllPoOpsModal.value) {
            showAllPoOpsModal.value = false;
            // Wait for DOM update to ensure "All" modal is closed before showing detail modal
            await nextTick();
            await new Promise(resolve => setTimeout(resolve, 100));
        }
        
        const response = await axios.get(`/po-ops/${poId}`);
        if (response.data) {
            selectedPoOpsApproval.value = response.data.po;
            
            // Load budget info if PO has source PR
            if (response.data.po.source_type === 'purchase_requisition_ops' && response.data.po.source_id) {
                try {
                    const budgetResponse = await axios.get(`/api/purchase-requisitions/${response.data.po.source_id}/approval-details`);
                    if (budgetResponse.data.success && budgetResponse.data.budget_info) {
                        poOpsApprovalBudgetInfo.value = budgetResponse.data.budget_info;
                    }
                } catch (budgetError) {
                }
            }
            
            showPoOpsApprovalModal.value = true;
        }
    } catch (error) {
        console.error('Error loading PO Ops approval details:', error);
        Swal.fire('Error', 'Gagal memuat detail Purchase Order Ops', 'error');
    }
}

// Toggle PO Ops approval selection
function togglePoOpsApprovalSelection(poId) {
    if (selectedPoOpsApprovals.value.has(poId)) {
        selectedPoOpsApprovals.value.delete(poId);
    } else {
        selectedPoOpsApprovals.value.add(poId);
    }
}

// Select all PO Ops approvals
function selectAllPoOpsApprovals() {
    pendingPoOpsApprovals.value.forEach(po => {
        selectedPoOpsApprovals.value.add(po.id);
    });
}

// Approve multiple PO Ops
async function approveMultiplePoOps() {
    if (selectedPoOpsApprovals.value.size === 0) {
        Swal.fire('Warning', 'Pilih minimal satu Purchase Order Ops untuk di-approve', 'warning');
        return;
    }
    
    const result = await Swal.fire({
        title: 'Approve Multiple PO Ops?',
        text: `Apakah Anda yakin ingin approve ${selectedPoOpsApprovals.value.size} Purchase Order Ops?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Approve',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#f97316',
    });
    
    if (!result.isConfirmed) return;
    
    try {
        Swal.fire({
            title: 'Processing...',
            text: 'Sedang memproses approval...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        const poIds = Array.from(selectedPoOpsApprovals.value);
        const promises = poIds.map(poId => 
            axios.post(`/po-ops/${poId}/approve`, {
                approved: true,
                comments: ''
            }).catch(err => ({ error: err, poId }))
        );
        
        const results = await Promise.all(promises);
        const success = results.filter(r => !r.error).length;
        const failed = results.filter(r => r.error).length;
        
        selectedPoOpsApprovals.value.clear();
        isSelectingPoOpsApprovals.value = false;
        loadPendingPoOpsApprovals();
        
        if (failed === 0) {
            Swal.fire('Success', `${success} Purchase Order Ops berhasil disetujui`, 'success');
        } else {
            Swal.fire('Partial Success', `${success} berhasil, ${failed} gagal`, 'warning');
        }
    } catch (error) {
        console.error('Error approving multiple PO Ops:', error);
        Swal.fire('Error', 'Gagal menyetujui Purchase Order Ops', 'error');
    }
}

// Approve PO Ops
async function approvePoOps(poId) {
    try {
        const response = await axios.post(`/po-ops/${poId}/approve`, {
            approved: true,
            comments: ''
        });
        if (response.data.success) {
            Swal.fire('Success', 'Purchase Order Ops berhasil disetujui', 'success');
            showPoOpsApprovalModal.value = false;
            loadPendingPoOpsApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error approving PO Ops:', error);
        Swal.fire('Error', 'Gagal menyetujui Purchase Order Ops', 'error');
    }
}

// Reject PO Ops
async function rejectPoOps(poId, reason) {
    try {
        const response = await axios.post(`/po-ops/${poId}/approve`, {
            approved: false,
            comments: reason
        });
        if (response.data.success) {
            Swal.fire('Success', 'Purchase Order Ops berhasil ditolak', 'success');
            showPoOpsApprovalModal.value = false;
            loadPendingPoOpsApprovals(); // Reload the list
        }
    } catch (error) {
        console.error('Error rejecting PO Ops:', error);
        Swal.fire('Error', 'Gagal menolak Purchase Order Ops', 'error');
    }
}

// Show reject PO Ops modal
function showRejectPoOpsModal(poId) {
    Swal.fire({
        title: 'Tolak Purchase Order Ops',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Masukkan alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!'
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            rejectPoOps(poId, result.value);
        }
    });
}

// Helper functions for modal
function getMonthName(monthNumber) {
    const months = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ]
    return months[monthNumber - 1] || 'Unknown'
}

// Ambil tindakan disipliner dari kartu approval coaching, termasuk data cache lama.
function coachingDisciplinaryActions(approval) {
    let actions = approval?.disciplinary_actions ?? approval?.coaching?.disciplinary_actions ?? [];
    try {
        for (let i = 0; i < 3 && typeof actions === 'string'; i++) {
            actions = JSON.parse(actions);
        }
    } catch (e) {
        return [];
    }
    return Array.isArray(actions) ? actions.filter(action => action && action.name) : [];
}

// Helper functions for sanctions
function formatSanctionDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

function isSanctionActive(sanction) {
    if (!sanction || !sanction.effective_date || !sanction.end_date) {
        return false;
    }
    
    const currentDate = new Date().toISOString().split('T')[0];
    const isActive = sanction.effective_date <= currentDate && sanction.end_date >= currentDate;
    return isActive;
}

function getBudgetProgressColor(usedAmount, totalBudget) {
    const percentage = (usedAmount / totalBudget) * 100
    if (percentage >= 100) return 'bg-red-500'
    if (percentage >= 80) return 'bg-yellow-500'
    if (percentage >= 60) return 'bg-orange-500'
    return 'bg-green-500'
}

// Helper functions for PR budget calculations
function getPrTotalBudget() {
    if (!prApprovalBudgetInfo.value) return 0
    return prApprovalBudgetInfo.value.budget_type === 'PER_OUTLET' 
        ? prApprovalBudgetInfo.value.outlet_budget 
        : prApprovalBudgetInfo.value.category_budget
}

function getPrUsedAmount() {
    if (!prApprovalBudgetInfo.value) return 0
    return prApprovalBudgetInfo.value.budget_type === 'PER_OUTLET' 
        ? prApprovalBudgetInfo.value.outlet_used_amount 
        : prApprovalBudgetInfo.value.category_used_amount
}

function getPrRemainingAmount() {
    if (!prApprovalBudgetInfo.value) return 0
    return prApprovalBudgetInfo.value.budget_type === 'PER_OUTLET' 
        ? prApprovalBudgetInfo.value.outlet_remaining_amount 
        : prApprovalBudgetInfo.value.category_remaining_amount
}

function getPrRealRemainingAmount() {
    if (!prApprovalBudgetInfo.value) return 0
    return prApprovalBudgetInfo.value.real_remaining_budget || 0
}

function getPrUsagePercentage() {
    const used = getPrUsedAmount()
    const total = getPrTotalBudget()
    if (total === 0) return 0
    return (used / total) * 100
}

// Helper functions for PO Ops budget calculations
// Get category display for PO Ops approval (similar to Show.vue getCategoryDisplay)
function getPoOpsCategoryDisplay(po) {
  if (!po) return null;
  
  const pr = po.source_pr || po.purchase_requisition;
  if (!pr) return null;
  
  // Try to get category from PR items first (new structure for PR Ops mode)
  if (pr.items && pr.items.length > 0) {
    const itemWithCategory = pr.items.find(item => item.category_id && item.category);
    if (itemWithCategory && itemWithCategory.category) {
      const category = itemWithCategory.category;
      // division is a string field, not a relationship
      const divisionName = category.division || '';
      const categoryName = category.name || '';
      const display = divisionName && categoryName 
        ? `[${divisionName}] ${categoryName}` 
        : categoryName || divisionName || null;
      return display;
    }
  }
  
  // Fallback to PR level category (old structure for other modes)
  if (pr.category) {
    const category = pr.category;
    // division is a string field, not a relationship
    const divisionName = category.division || '';
    const categoryName = category.name || '';
    const display = divisionName && categoryName 
      ? `[${divisionName}] ${categoryName}` 
      : categoryName || divisionName || null;
    return display;
  }
  
  return null;
}

// Get Purchase Requisition ID for comment section
function getPurchaseRequisitionIdForComment() {
  if (!selectedPoOpsApproval.value) {
    return null;
  }
  
  const po = selectedPoOpsApproval.value;
  
  // Debug: log PO structure
  console.log('getPurchaseRequisitionIdForComment - PO data:', {
    source_type: po.source_type,
    source_id: po.source_id,
    has_source_pr: !!po.source_pr,
    source_pr_id: po.source_pr?.id,
    has_purchase_requisition: !!po.purchase_requisition,
    purchase_requisition_id: po.purchase_requisition?.id
  });
  
  // Priority 1: Check if PO has source_pr (nested object with id)
  if (po.source_pr && typeof po.source_pr === 'object') {
    if (po.source_pr.id) {
      console.log('Found PR ID from source_pr.id:', po.source_pr.id);
      return po.source_pr.id;
    }
  }
  
  // Priority 2: Check if PO has purchase_requisition (nested object with id)
  if (po.purchase_requisition && typeof po.purchase_requisition === 'object') {
    if (po.purchase_requisition.id) {
      console.log('Found PR ID from purchase_requisition.id:', po.purchase_requisition.id);
      return po.purchase_requisition.id;
    }
  }
  
  // Priority 3: Check if PO has source_id and source_type is purchase_requisition_ops
  if (po.source_id && po.source_type === 'purchase_requisition_ops') {
    console.log('Found PR ID from source_id:', po.source_id);
    return po.source_id;
  }
  
  console.log('No PR ID found');
  return null;
}

// Comment event handlers
function handleCommentAdded() {
  // Optionally reload data or show notification
  console.log('Comment added');
}

function handleCommentUpdated() {
  // Optionally reload data or show notification
  console.log('Comment updated');
}

function handleCommentDeleted() {
  // Optionally reload data or show notification
  console.log('Comment deleted');
}

function getPoOpsTotalBudget() {
    if (!poOpsApprovalBudgetInfo.value) return 0
    return poOpsApprovalBudgetInfo.value.budget_type === 'PER_OUTLET' 
        ? poOpsApprovalBudgetInfo.value.outlet_budget 
        : poOpsApprovalBudgetInfo.value.category_budget
}

function getPoOpsUsedAmount() {
    if (!poOpsApprovalBudgetInfo.value) return 0
    return poOpsApprovalBudgetInfo.value.budget_type === 'PER_OUTLET' 
        ? poOpsApprovalBudgetInfo.value.outlet_used_amount 
        : poOpsApprovalBudgetInfo.value.category_used_amount
}

function getPoOpsRemainingAmount() {
    if (!poOpsApprovalBudgetInfo.value) return 0
    return poOpsApprovalBudgetInfo.value.budget_type === 'PER_OUTLET' 
        ? poOpsApprovalBudgetInfo.value.outlet_remaining_amount 
        : poOpsApprovalBudgetInfo.value.category_remaining_amount
}

function getPoOpsUsagePercentage() {
    const used = getPoOpsUsedAmount()
    const total = getPoOpsTotalBudget()
    if (total === 0) return 0
    return (used / total) * 100
}

function getApprovalFlowClass(status) {
    switch (status) {
        case 'APPROVED':
            return 'bg-green-50 border-green-200 dark:bg-green-900/20 dark:border-green-700'
        case 'REJECTED':
            return 'bg-red-50 border-red-200 dark:bg-red-900/20 dark:border-red-700'
        case 'PENDING':
            return 'bg-yellow-50 border-yellow-200 dark:bg-yellow-900/20 dark:border-yellow-700'
        default:
            return 'bg-gray-50 border-gray-200 dark:bg-gray-700 dark:border-gray-600'
    }
}

function getApprovalStatusTextClass(status) {
    switch (status) {
        case 'APPROVED':
            return 'text-green-600 dark:text-green-400'
        case 'REJECTED':
            return 'text-red-600 dark:text-red-400'
        case 'PENDING':
            return 'text-yellow-600 dark:text-yellow-400'
        default:
            return 'text-gray-600 dark:text-gray-400'
    }
}

// Notification functions
async function loadLeaveNotifications() {
    loadingNotifications.value = true;
    try {
        const response = await axios.get('/api/approval/notifications');
        if (response.data.success) {
            leaveNotifications.value = response.data.notifications;
        }
    } catch (error) {
        console.error('Error loading leave notifications:', error);
    } finally {
        loadingNotifications.value = false;
    }
}

// HRD approval functions
async function loadLeaveApprovalSummary() {
    if (!canAccessHrdApprovals()) return;
    loadingLeaveApprovalSummary.value = true;
    try {
        const response = await axios.get('/api/approval/leave-summary');
        if (response.data.success) {
            leaveApprovalSummary.value = response.data.summary;
        }
    } catch (error) {
        console.error('Error loading leave approval summary:', error);
    } finally {
        loadingLeaveApprovalSummary.value = false;
    }
}

function formatLeaveSummaryDateTime(value) {
    if (!value) return '—';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return '—';
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatLeaveSummaryDate(value) {
    if (!value) return '—';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return '—';
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

const filteredPendingSupervisorQueue = computed(() => {
    const q = (pendingSupervisorSearch.value || '').trim().toLowerCase();
    if (!q) return pendingSupervisorQueue.value;
    return pendingSupervisorQueue.value.filter((item) => {
        const hay = [
            item.user_name,
            item.approver_name,
            item.leave_type_name,
            item.outlet_name,
            item.reason,
        ].map((v) => String(v || '').toLowerCase()).join(' ');
        return hay.includes(q);
    });
});

async function openPendingSupervisorModal() {
    if (!canAccessHrdApprovals()) return;
    showPendingSupervisorModal.value = true;
    pendingSupervisorSearch.value = '';
    loadingPendingSupervisorQueue.value = true;
    try {
        const response = await axios.get('/api/approval/pending-supervisor-queue');
        if (response.data.success) {
            pendingSupervisorQueue.value = response.data.items || [];
            pendingSupervisorQueuePeriod.value = response.data.period || null;
        }
    } catch (error) {
        console.error('Error loading pending supervisor queue:', error);
        pendingSupervisorQueue.value = [];
        await Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: 'Tidak bisa memuat daftar pending atasan.',
            confirmButtonColor: '#EF4444',
        });
    } finally {
        loadingPendingSupervisorQueue.value = false;
    }
}

function closePendingSupervisorModal() {
    showPendingSupervisorModal.value = false;
}

async function loadPendingHrdApprovals() {
    if (!canAccessHrdApprovals()) return;

    loadingHrdApprovals.value = true;
    try {
        const response = await axios.get('/api/approval/pending-hrd?limit=100');
        if (response.data.success) {
            const approvals = response.data.approvals || [];
            // API pending-hrd sudah filter hrd_status=pending. Jangan filter pakai
            // `status` (itu tahap atasan, nilainya 'approved' saat masuk HRD).
            pendingHrdApprovals.value = approvals.filter((a) => {
                const hrdStatus = (a.hrd_status || '').toString().toLowerCase();
                if (!hrdStatus) return true;
                return hrdStatus === 'pending';
            });
        }
    } catch (error) {
        console.error('Error loading pending HRD approvals:', error);
    } finally {
        loadingHrdApprovals.value = false;
    }
}

// Correction approval functions
async function loadPendingCorrectionApprovals() {
    loadingCorrectionApprovals.value = true;
    try {
        const response = await axios.get('/api/schedule-attendance-correction/pending-approvals');
        if (response.data.success) {
            pendingCorrectionApprovals.value = response.data.approvals;
        }
    } catch (error) {
        console.error('Error loading pending correction approvals:', error);
    } finally {
        loadingCorrectionApprovals.value = false;
    }
}

// All approvals modal functions
async function loadAllApprovals() {
    loadingAllApprovals.value = true;
    try {
        // Superadmin (id_role = '5af56935b011a') can see all approvals
        const isSuperadmin = user.id_role === '5af56935b011a';
        
        // Load all types of approvals - use the same data that's already loaded
        // This ensures consistency with the count displayed
        const allApprovalsData = [];
        
        // Cuti tahap atasan (termasuk jika HRD ditunjuk sebagai atasan)
        const leaveSeen = new Set();
        queueSupervisorLeaveApprovals.value.forEach(approval => {
            const key = String(approval.id);
            if (leaveSeen.has(key)) return;
            leaveSeen.add(key);
            allApprovalsData.push({
                ...approval,
                type: 'leave',
                typeLabel: 'Izin/Cuti'
            });
        });

        // Add HRD approvals (from pendingHrdApprovals)
        const hrdSeen = new Set();
        pendingHrdApprovals.value.forEach(approval => {
            const key = String(approval.id);
            if (hrdSeen.has(key)) return;
            hrdSeen.add(key);
            allApprovalsData.push({
                ...approval,
                type: 'hrd_leave',
                typeLabel: 'Izin/Cuti HRD'
            });
        });

        // Add correction approvals (from pendingCorrectionApprovals)
        const correctionSeen = new Set();
        pendingCorrectionApprovals.value.forEach(approval => {
            const key = String(approval.id);
            if (correctionSeen.has(key)) return;
            correctionSeen.add(key);
            allApprovalsData.push({
                ...approval,
                correction_type: approval.type,
                type: 'correction',
                typeLabel: (approval.type === 'schedule' ? 'Working schedule correction' : approval.type === 'manual_attendance' ? 'No fingerprint in/out correction' : 'Working time correction')
                    + (approval.approval_stage_label ? ' · ' + approval.approval_stage_label : '')
            });
        });

        // Sort by created date
        allApprovalsData.sort((a, b) => new Date(b.created_at || b.tanggal) - new Date(a.created_at || a.tanggal));
        
        allApprovals.value = allApprovalsData;
        
        console.log('All approvals loaded:', {
            leave: queueSupervisorLeaveApprovals.value.length,
            hrd: pendingHrdApprovals.value.length,
            correction: pendingCorrectionApprovals.value.length,
            total: allApprovalsData.length
        });
    } catch (error) {
        console.error('Error loading all approvals:', error);
    } finally {
        loadingAllApprovals.value = false;
    }
}

async function showAllApprovals() {
    bulkSelectedModalKeys.value = new Set();
    showAllApprovalsModal.value = true;
    await reloadUnifiedApprovalSources();
}

// Handle approval actions from modal
async function handleApprovalAction(approval) {
    if (approval.type === 'leave') {
        await showApprovalDetails(approval.id);
    } else if (approval.type === 'hrd_leave') {
        await showApprovalDetails(approval.id);
    } else if (approval.type === 'correction') {
        // For correction approvals, directly approve
        await approveCorrection(approval.id);
        // Reload all approvals after action
        await loadAllApprovals();
    }
}

async function handleRejectionAction(approval) {
    if (approval.type === 'leave') {
        await rejectRequest(approval.id);
    } else if (approval.type === 'hrd_leave') {
        await hrdRejectRequest(approval.id);
    } else if (approval.type === 'correction') {
        await rejectCorrection(approval.id);
    }
    
    // Reload all approvals after action
    await loadAllApprovals();
}

// Training invitation functions
// async function loadTrainingInvitations() {
//     loadingTrainingInvitations.value = true;
//     try {
//         const response = await axios.get('/lms/training-notifications');
//         if (response.data.success) {
//             trainingInvitations.value = response.data.notifications;
//         }
//     } catch (error) {
//         console.error('Error loading training invitations:', error);
//     } finally {
//         loadingTrainingInvitations.value = false;
//     }
// }

// Available trainings functions
// async function loadAvailableTrainings() {
//     loadingAvailableTrainings.value = true;
//     try {
//         const response = await axios.get('/lms/available-trainings');
//         if (response.data.success) {
//             availableTrainings.value = response.data.courses;
//         } else {
//             console.error('API returned success: false', response.data);
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Error!',
//                 text: response.data.message || 'Gagal memuat training yang tersedia'
//             });
//         }
//     } catch (error) {
//         console.error('Error loading available trainings:', error);
//         console.error('Error response:', error.response?.data);
//         Swal.fire({
//             icon: 'error',
//             title: 'Error!',
//             text: error.response?.data?.message || 'Gagal memuat training yang tersedia'
//         });
//     } finally {
//         loadingAvailableTrainings.value = false;
//     }
// }

// function openAvailableTrainingsModal() {
//     showAvailableTrainingsModal.value = true;
//     if (availableTrainings.value.length === 0) {
//         loadAvailableTrainings();
//     }
// }

// function closeAvailableTrainingsModal() {
//     showAvailableTrainingsModal.value = false;
// }

// function getTrainingStatusBadge(training) {
//     if (training.is_completed) {
//         return {
//             text: 'Selesai',
//             class: 'bg-green-100 text-green-800 border-green-200',
//             icon: 'fa-check-circle'
//         };
//     } else if (training.participation_status === 'invited') {
//         const hasCheckedIn = training.current_invitations.some(inv => inv.is_checked_in);
//         const hasCheckedOut = training.current_invitations.some(inv => inv.is_checked_out);
//         
//         if (hasCheckedOut) {
//             return {
//                 text: 'Selesai',
//                 class: 'bg-green-100 text-green-800 border-green-200',
//                 icon: 'fa-check-circle'
//             };
//         } else if (hasCheckedIn) {
//             return {
//                 text: 'Sedang Berlangsung',
//                 class: 'bg-blue-100 text-blue-800 border-blue-200',
//                 icon: 'fa-play-circle'
//             };
//         } else {
//             return {
//                 text: 'Diundang',
//                 class: 'bg-yellow-100 text-yellow-800 border-yellow-200',
//                 icon: 'fa-clock'
//             };
//         }
//     } else {
//         return {
//             text: 'Tersedia',
//             class: 'bg-gray-100 text-gray-800 border-gray-200',
//             icon: 'fa-book'
//         };
//     }
// }

// function getTargetDisplayText(training) {
//     const targets = [];
//     
//     if (training.target_info.type === 'all') {
//         targets.push('Semua Karyawan');
//     } else {
//         if (training.target_info.divisions.length > 0) {
//             targets.push(`Divisi: ${training.target_info.divisions.join(', ')}`);
//         }
//         if (training.target_info.jabatans.length > 0) {
//             targets.push(`Jabatan: ${training.target_info.jabatans.join(', ')}`);
//         }
//         if (training.target_info.outlets.length > 0) {
//             targets.push(`Outlet: ${training.target_info.outlets.join(', ')}`);
//         }
//     }
//     
//     return targets.length > 0 ? targets.join(' • ') : 'Tidak ada target spesifik';
// }

// Training history functions
// async function loadTrainingHistory() {
//     loadingTrainingHistory.value = true;
//     try {
//         const response = await axios.get('/lms/training-history');
//         if (response.data.success) {
//             trainingHistory.value = response.data.completed_trainings;
//         }
//     } catch (error) {
//         console.error('Error loading training history:', error);
//         Swal.fire({
//             icon: 'error',
//             title: 'Error!',
//             text: 'Gagal memuat riwayat training'
//         });
//     } finally {
//         loadingTrainingHistory.value = false;
//     }
// }

// function openTrainingHistoryModal() {
//     showTrainingHistoryModal.value = true;
//     loadTrainingHistory();
// }

// function closeTrainingHistoryModal() {
//     showTrainingHistoryModal.value = false;
//     trainingHistory.value = [];
// }

// Certificate functions
const showCertificateModal = ref(false);
const selectedCertificate = ref(null);

function previewCertificate(certificate) {
    selectedCertificate.value = certificate;
    showCertificateModal.value = true;
}

function downloadCertificate(certificate) {
    // Download certificate PDF
    const downloadUrl = route('lms.certificates.download', certificate.id);
    window.open(downloadUrl, '_blank');
}

function closeCertificateModal() {
    showCertificateModal.value = false;
    selectedCertificate.value = null;
}

// function handleTrainingInvitationClick(invitation) {
//     // Set selected training detail and show modal
//     selectedTrainingDetail.value = invitation;
//     showTrainingDetailModal.value = true;
// }


// function closeTrainingDetailModal() {
//     showTrainingDetailModal.value = false;
//     selectedTrainingDetail.value = null;
// }

// Function to refresh training detail data
// async function refreshTrainingDetail() {
//     if (!selectedTrainingDetail.value) return;
//     
//     refreshingTrainingDetail.value = true;
//     
//     try {
//         // Reload training invitations to get fresh data
//         await loadTrainingInvitations();
//         
//         // Find the updated invitation data
//         const updatedInvitation = trainingInvitations.value.find(
//             inv => inv.schedule_id === selectedTrainingDetail.value.schedule_id
//         );
//         
//         if (updatedInvitation) {
//             // Update selected training detail with fresh data
//             selectedTrainingDetail.value = updatedInvitation;
//             
//             // Show success message
//             Swal.fire({
//                 icon: 'success',
//                 title: 'Data Diperbarui!',
//                 text: 'Data training berhasil diperbarui',
//                 timer: 2000,
//                 showConfirmButton: false
//             });
//         }
//     } catch (error) {
//         console.error('Error refreshing training detail:', error);
//         Swal.fire({
//             icon: 'error',
//             title: 'Error!',
//             text: 'Gagal memperbarui data training'
//         });
//     } finally {
//         refreshingTrainingDetail.value = false;
//     }
// }

// Handle session item click
// function handleSessionItemClick(item, session) {
//     if (!item.can_access) {
//         return; // Don't do anything if item is not accessible
//     }
//
//
//     // Handle different item types
//     switch (item.item_type) {
//         case 'quiz':
//             handleQuizItemClick(item, session);
//             break;
//         case 'material':
//             handleMaterialItemClick(item, session);
//             break;
//         case 'activity':
//             handleActivityItemClick(item, session);
//             break;
//         case 'questionnaire':
//             handleQuestionnaireItemClick(item, session);
//             break;
//         default:
//     }
// }

// Handle quiz item click
// async function handleQuizItemClick(item, session) {
//     try {
//         
//         // Check if quiz is already completed
//         if (item.is_completed && item.completion_status) {
//             Swal.fire({
//                 icon: 'info',
//                 title: 'Quiz Sudah Selesai',
//                 html: `
//                     <div class="text-left">
//                         <p><strong>Score:</strong> ${item.completion_status.score}%</p>
//                         <p><strong>Status:</strong> ${item.completion_status.is_passed ? 'Lulus' : 'Tidak Lulus'}</p>
//                         <p><strong>Selesai:</strong> ${new Date(item.completion_status.completed_at).toLocaleString('id-ID')}</p>
//                         <p><strong>Attempt:</strong> ${item.completion_status.attempt_number}</p>
//                     </div>
//                 `,
//                 confirmButtonText: 'OK'
//             });
//             return;
//         }
//         
//         
//         // Check if quiz data is available
//         if (!item.quiz) {
//             console.error('Quiz data not available for item:', item);
//             
//             // Try to start quiz attempt anyway using item_id
//         }
//
//         // Start quiz attempt - use correct quiz ID
//         const quizId = item.quiz ? item.quiz.id : (item.quiz_id || item.item_id);
//         
//         const response = await axios.post('/api/quiz/start-attempt', {
//             quiz_id: quizId,
//             schedule_id: selectedTrainingDetail.value?.schedule_id
//         });
//
//         if (response.data.attempt) {
//             
//             // Open quiz in new tab or redirect
//             const quizUrl = `/lms/quiz/${quizId}/attempt/${response.data.attempt.id}`;
//             window.open(quizUrl, '_blank');
//         }
//     } catch (error) {
//         console.error('Error starting quiz attempt:', error);
//         
//         if (error.response?.data?.error) {
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Error!',
//                 text: error.response.data.error
//             });
//         } else {
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Error!',
//                 text: 'Terjadi kesalahan saat memulai quiz'
//             });
//         }
//     }
// }

// Handle material item click
// async function handleMaterialItemClick(item, session) {
//     
//     if (!item.material || !item.material.files || item.material.files.length === 0) {
//         Swal.fire({
//             icon: 'warning',
//             title: 'Material Tidak Tersedia',
//             text: 'File material belum tersedia atau belum diupload'
//         });
//         return;
//     }
//     
//     // Get primary file or first file
//     const primaryFile = item.material.primary_file || item.material.files[0];
//     
//     if (!primaryFile) {
//         Swal.fire({
//             icon: 'warning',
//             title: 'File Tidak Tersedia',
//             text: 'File material tidak ditemukan'
//         });
//         return;
//     }
//     
//     
//     // Mark material as completed when user clicks on it
//     await markMaterialAsCompleted(item, session);
//     
//     // Handle different file types
//     switch (primaryFile.file_type) {
//         case 'pdf':
//             openPdfViewer(primaryFile, item.material);
//             break;
//         case 'video':
//             openVideoPlayer(primaryFile, item.material);
//             break;
//         case 'image':
//             openImageViewer(primaryFile, item.material);
//             break;
//         case 'document':
//         case 'docx':
//         case 'doc':
//         case 'xlsx':
//         case 'xls':
//         case 'pptx':
//         case 'ppt':
//             openDocumentViewer(primaryFile, item.material);
//             break;
//         case 'link':
//             openLink(primaryFile, item.material);
//             break;
//         default:
//             // Fallback: open in new tab
//             window.open(primaryFile.file_url, '_blank');
//             break;
//     }
// }

// Mark material as completed
// async function markMaterialAsCompleted(item, session) {
//     try {
//
//         const response = await axios.post('/api/training/material/complete', {
//             material_id: item.material.id,
//             schedule_id: selectedTrainingDetail.value?.schedule_id,
//             session_id: session.id,
//             session_item_id: item.id,
//             completion_data: {
//                 file_type: item.material.primary_file?.file_type || 'unknown',
//                 file_name: item.material.primary_file?.file_name || 'unknown',
//                 accessed_at: new Date().toISOString()
//             }
//         });
//
//         if (response.data.success) {
//             
//             // Update the item's completion status in the UI
//             item.is_completed = true;
//             item.completion_status = {
//                 completed_at: response.data.data.completed_at,
//                 time_spent_seconds: response.data.data.time_spent_seconds
//             };
//             
//             // Force reactivity update using nextTick
//             await nextTick();
//             
//             // Force reactivity update
//             
//             // Show success message
//             Swal.fire({
//                 icon: 'success',
//                 title: 'Material Selesai!',
//                 text: 'Material berhasil ditandai sebagai selesai',
//                 timer: 2000,
//                 showConfirmButton: false
//             });
//         } else {
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Gagal',
//                 text: response.data.message || 'Gagal menandai material sebagai selesai',
//                 timer: 3000,
//                 showConfirmButton: false
//             });
//         }
//     } catch (error) {
//         console.error('Error marking material as completed:', error);
//         
//         // Show error message to user
//         if (error.response && error.response.data && error.response.data.message) {
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Gagal Menandai Material',
//                 text: error.response.data.message,
//                 timer: 3000,
//                 showConfirmButton: false
//             });
//         } else {
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Error',
//                 text: 'Terjadi kesalahan saat menandai material sebagai selesai',
//                 timer: 3000,
//                 showConfirmButton: false
//             });
//         }
//     }
// }

// PDF Viewer
function openPdfViewer(file, material) {
    
    // Show options for PDF viewing
    Swal.fire({
        title: material.title,
        html: `
            <div class="text-center">
                <div class="mb-6">
                    <i class="fas fa-file-pdf text-8xl text-red-500 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-800 mb-2">${file.file_name}</h3>
                    <div class="text-sm text-gray-600 space-y-1">
                        <p><strong>Size:</strong> ${file.file_size_formatted}</p>
                        <p><strong>Type:</strong> ${file.file_mime_type}</p>
                    </div>
                </div>
                <div class="space-y-3">
                    <p class="text-gray-600">Pilih cara untuk membuka PDF:</p>
                    <div class="flex flex-col space-y-2">
                        <button id="view-pdf" class="w-full bg-blue-500 text-white px-4 py-3 rounded-lg hover:bg-blue-600 transition-colors">
                            <i class="fas fa-eye mr-2"></i>Lihat PDF di Browser
                        </button>
                        <button id="download-pdf" class="w-full bg-green-500 text-white px-4 py-3 rounded-lg hover:bg-green-600 transition-colors">
                            <i class="fas fa-download mr-2"></i>Download PDF
                        </button>
                    </div>
                </div>
            </div>
        `,
        width: '500px',
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: 'Batal',
        cancelButtonColor: '#6B7280',
        didOpen: () => {
            // Add event listeners for buttons
            document.getElementById('view-pdf').addEventListener('click', () => {
                Swal.close();
                // Use viewer_url for proper PDF viewing with headers
                const pdfUrl = file.viewer_url || file.file_url;
                window.open(pdfUrl, '_blank');
            });
            
            document.getElementById('download-pdf').addEventListener('click', () => {
                Swal.close();
                // Create download link
                const link = document.createElement('a');
                link.href = file.file_url;
                link.download = file.file_name;
                link.target = '_blank';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });
        }
    });
}

// Video Player
function openVideoPlayer(file, material) {
    
    // Create modal for video player
    Swal.fire({
        title: material.title,
        html: `
            <div class="w-full">
                <video 
                    controls 
                    class="w-full rounded-lg"
                    style="max-height: 500px;"
                >
                    <source src="${file.viewer_url || file.file_url}" type="${file.file_mime_type}">
                    Browser Anda tidak mendukung video player.
                </video>
            </div>
            <div class="mt-4 text-sm text-gray-600">
                <p><strong>File:</strong> ${file.file_name}</p>
                <p><strong>Size:</strong> ${file.file_size_formatted}</p>
                <p><strong>Type:</strong> ${file.file_mime_type}</p>
            </div>
        `,
        width: '90%',
        showConfirmButton: true,
        confirmButtonText: 'Tutup',
        showCancelButton: true,
        cancelButtonText: 'Buka di Tab Baru',
        cancelButtonColor: '#3B82F6',
        confirmButtonColor: '#6B7280'
    }).then((result) => {
        if (result.dismiss === Swal.DismissReason.cancel) {
            window.open(file.file_url, '_blank');
        }
    });
}

// Image Viewer
function openImageViewer(file, material) {
    
    // Use existing lightbox functionality with viewer_url
    const imageUrl = file.viewer_url || file.file_url;
    openImageModal(imageUrl, [imageUrl]);
}

// Document Viewer
function openDocumentViewer(file, material) {
    
    // For documents, show info and provide download option
    Swal.fire({
        title: material.title,
        html: `
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-file-alt text-6xl text-blue-500"></i>
                </div>
                <div class="text-sm text-gray-600 space-y-2">
                    <p><strong>File:</strong> ${file.file_name}</p>
                    <p><strong>Size:</strong> ${file.file_size_formatted}</p>
                    <p><strong>Type:</strong> ${file.file_mime_type}</p>
                </div>
                <div class="mt-4">
                    <p class="text-gray-500">File dokumen akan dibuka di tab baru</p>
                </div>
            </div>
        `,
        showConfirmButton: true,
        confirmButtonText: 'Buka File',
        showCancelButton: true,
        cancelButtonText: 'Batal',
        confirmButtonColor: '#3B82F6',
        cancelButtonColor: '#6B7280'
    }).then((result) => {
        if (result.isConfirmed) {
            // Use viewer_url for proper routing through controller
            const url = file.viewer_url || file.file_url;
            window.open(url, '_blank');
        }
    });
}

// Link Handler
function openLink(file, material) {
    
    // For links, show confirmation before opening
    Swal.fire({
        title: 'Buka Link',
        html: `
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-external-link-alt text-6xl text-green-500"></i>
                </div>
                <div class="text-sm text-gray-600 space-y-2">
                    <p><strong>Material:</strong> ${material.title}</p>
                    <p><strong>Link:</strong> ${file.file_name}</p>
                </div>
                <div class="mt-4">
                    <p class="text-gray-500">Link akan dibuka di tab baru</p>
                </div>
            </div>
        `,
        showConfirmButton: true,
        confirmButtonText: 'Buka Link',
        showCancelButton: true,
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10B981',
        cancelButtonColor: '#6B7280'
    }).then((result) => {
        if (result.isConfirmed) {
            window.open(file.file_url, '_blank');
        }
    });
}

// Handle activity item click
// function handleActivityItemClick(item, session) {
//     // TODO: Implement activity handling
//     Swal.fire({
//         icon: 'info',
//         title: 'Activity',
//         text: 'Fitur activity akan segera tersedia'
//     });
// }

// Handle questionnaire item click
// function handleQuestionnaireItemClick(item, session) {
//     // TODO: Implement questionnaire handling
//     Swal.fire({
//         icon: 'info',
//         title: 'Questionnaire',
//         text: 'Fitur questionnaire akan segera tersedia'
//     });
// }

// Training Check-in Functions
// function openTrainingCheckInModal() {
//     showTrainingCheckInModal.value = true;
//     qrCodeInput.value = '';
//     checkInStatusMessage.value = '';
// }

// function closeTrainingCheckInModal() {
//     showTrainingCheckInModal.value = false;
//     showCamera.value = false;
//     qrCodeInput.value = '';
//     checkInStatusMessage.value = '';
//     isProcessingCheckIn.value = false; // Reset processing state
//     if (html5QrCode) {
//         html5QrCode.stop().then(() => html5QrCode.clear()).catch(() => {});
//     }
// }

// Function to open first session item after successful check-in
// function openFirstSessionItem() {
//     if (!selectedTrainingDetail.value || !selectedTrainingDetail.value.sessions) {
//         return;
//     }
//
//     // Find the first session with items
//     const firstSession = selectedTrainingDetail.value.sessions.find(session => 
//         session.items && session.items.length > 0
//     );
//
//     if (!firstSession) {
//         return;
//     }
//
//     // Find the first accessible item in the first session
//     const firstItem = firstSession.items.find(item => item.can_access);
//
//     if (!firstItem) {
//         return;
//     }
//
//
//     // Make sure training detail modal is open
//     if (!showTrainingDetailModal.value) {
//         showTrainingDetailModal.value = true;
//     }
//
//     // Wait a bit for modal to be ready, then trigger the first item
//     setTimeout(() => {
//         handleSessionItemClick(firstItem, firstSession);
//     }, 500);
// }

// Training Check-out Functions
// function openTrainingCheckOutModal() {
//     showTrainingCheckOutModal.value = true;
//     qrCodeCheckOutInput.value = '';
//     checkOutStatusMessage.value = '';
// }

// function closeTrainingCheckOutModal() {
//     showTrainingCheckOutModal.value = false;
//     showCheckOutCamera.value = false;
//     qrCodeCheckOutInput.value = '';
//     checkOutStatusMessage.value = '';
//     if (html5QrCodeCheckOut) {
//         html5QrCodeCheckOut.stop().then(() => html5QrCodeCheckOut.clear()).catch(() => {});
//     }
// }

// Training Review Functions
// function openTrainingReviewModal() {
//     showTrainingReviewModal.value = true;
//     
//     // Get trainer ID from selected training detail
//     let trainerId = null;
//     if (selectedTrainingDetail.value && selectedTrainingDetail.value.trainers && selectedTrainingDetail.value.trainers.length > 0) {
//         // Get the first internal trainer
//         const internalTrainer = selectedTrainingDetail.value.trainers.find(trainer => trainer.trainer_type === 'internal');
//         if (internalTrainer && internalTrainer.trainer_id) {
//             trainerId = internalTrainer.trainer_id;
//         }
//     }
//     
//     // Reset form
//     reviewForm.value = {
//         trainer_id: trainerId,
//         // Trainer ratings
//         trainer_mastery: 5,
//         trainer_language: 5,
//         trainer_intonation: 5,
//         trainer_presentation: 5,
//         trainer_qna: 5,
//         // Training material ratings
//         material_benefit: 5,
//         material_clarity: 5,
//         material_display: 5,
//         material_suggestions: '',
//         material_needs: ''
//     };
// }

// function closeTrainingReviewModal() {
//     showTrainingReviewModal.value = false;
//     isSubmittingReview.value = false;
// }

// async function submitTrainingReview() {
//     if (!selectedTrainingDetail.value) {
//         Swal.fire({
//             icon: 'error',
//             title: 'Error!',
//             text: 'Training detail tidak ditemukan'
//         });
//         return;
//     }
//
//     isSubmittingReview.value = true;
//
//     try {
//         await router.post(route('lms.training.review'), {
//             training_schedule_id: selectedTrainingDetail.value.schedule_id,
//             trainer_id: reviewForm.value.trainer_id,
//             // Trainer ratings
//             trainer_mastery: reviewForm.value.trainer_mastery,
//             trainer_language: reviewForm.value.trainer_language,
//             trainer_intonation: reviewForm.value.trainer_intonation,
//             trainer_presentation: reviewForm.value.trainer_presentation,
//             trainer_qna: reviewForm.value.trainer_qna,
//             // Training material ratings
//             material_benefit: reviewForm.value.material_benefit,
//             material_clarity: reviewForm.value.material_clarity,
//             material_display: reviewForm.value.material_display,
//             material_suggestions: reviewForm.value.material_suggestions,
//             material_needs: reviewForm.value.material_needs,
//         }, {
//             preserveState: true,
//             preserveScroll: true,
//             onSuccess: (page) => {
//                 if (page.props.flash?.success) {
//                     Swal.fire({
//                         icon: 'success',
//                         title: 'Terima Kasih!',
//                         html: `
//                             <div class="text-center">
//                                 <div class="mb-4">
//                                     <i class="fa-solid fa-heart text-red-500 text-4xl mb-3"></i>
//                                 </div>
//                                 <h3 class="text-lg font-semibold text-gray-800 mb-2">Review Berhasil Disimpan!</h3>
//                                 <p class="text-gray-600 mb-3">Terima kasih telah mengikuti training dan memberikan review yang berharga.</p>
//                                 <p class="text-sm text-gray-500">Feedback Anda sangat membantu kami untuk meningkatkan kualitas training di masa depan.</p>
//                             </div>
//                         `,
//                         showConfirmButton: true,
//                         confirmButtonText: 'Sama-sama!',
//                         confirmButtonColor: '#F59E0B',
//                         timer: 5000,
//                         timerProgressBar: true,
//                         allowOutsideClick: false,
//                         allowEscapeKey: false
//                     }).then(() => {
//                         closeTrainingReviewModal();
//                     });
//                 } else {
//                     // Fallback jika tidak ada flash success
//                     Swal.fire({
//                         icon: 'success',
//                         title: 'Terima Kasih!',
//                         html: `
//                             <div class="text-center">
//                                 <div class="mb-4">
//                                     <i class="fa-solid fa-heart text-red-500 text-4xl mb-3"></i>
//                                 </div>
//                                 <h3 class="text-lg font-semibold text-gray-800 mb-2">Review Berhasil Disimpan!</h3>
//                                 <p class="text-gray-600 mb-3">Terima kasih telah mengikuti training dan memberikan review yang berharga.</p>
//                                 <p class="text-sm text-gray-500">Feedback Anda sangat membantu kami untuk meningkatkan kualitas training di masa depan.</p>
//                             </div>
//                         `,
//                         showConfirmButton: true,
//                         confirmButtonText: 'Sama-sama!',
//                         confirmButtonColor: '#F59E0B',
//                         timer: 5000,
//                         timerProgressBar: true,
//                         allowOutsideClick: false,
//                         allowEscapeKey: false
//                     }).then(() => {
//                         closeTrainingReviewModal();
//                     });
//                 }
//             },
//             onError: (errors) => {
//                 const errorMessage = Object.values(errors)[0] || 'Terjadi kesalahan saat menyimpan review';
//                 Swal.fire({
//                     icon: 'error',
//                     title: 'Review Gagal!',
//                     text: errorMessage
//                 });
//             },
//             onFinish: () => {
//                 isSubmittingReview.value = false;
//             }
//         });
//     } catch (error) {
//         console.error('Review submission error:', error);
//         Swal.fire({
//             icon: 'error',
//             title: 'Error!',
//             text: 'Terjadi kesalahan saat menyimpan review'
//         });
//         isSubmittingReview.value = false;
//     }
// }

// QR Scanner Functions
// watch(showCamera, async (val) => {
//     if (val) {
//         await nextTick();
//         if (!window.Html5Qrcode) {
//             const script = document.createElement('script');
//             script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
//             script.onload = setupCameras;
//             document.body.appendChild(script);
//         } else {
//             setupCameras();
//         }
//     }
// });

// Check-out QR Scanner Functions
// watch(showCheckOutCamera, async (val) => {
//     if (val) {
//         await nextTick();
//         if (!window.Html5Qrcode) {
//             const script = document.createElement('script');
//             script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
//             script.onload = setupCheckOutCameras;
//             document.body.appendChild(script);
//         } else {
//             setupCheckOutCameras();
//         }
//     }
// });

// async function setupCameras() {
//     if (!window.Html5Qrcode) return;
//     try {
//         const devices = await window.Html5Qrcode.getCameras();
//         cameras.value = devices;
//         // Default ke kamera belakang jika ada
//         const backCam = devices.find(cam => cam.label.toLowerCase().includes('back') || cam.label.toLowerCase().includes('belakang'));
//         selectedCameraId.value = backCam?.id || devices[0]?.id || '';
//         startCamera();
//     } catch (err) {
//         checkInStatusMessage.value = 'Tidak dapat mengakses kamera';
//     }
// }

// function startCamera() {
//     if (!window.Html5Qrcode || !selectedCameraId.value) return;
//     if (html5QrCode) {
//         html5QrCode.stop().then(() => html5QrCode.clear());
//     }
//     html5QrCode = new window.Html5Qrcode('training-qr-reader');
//     html5QrCode.start(
//         selectedCameraId.value,
//         { fps: 10, qrbox: 250 },
//         (decodedText) => {
//             qrCodeInput.value = decodedText;
//             showCamera.value = false;
//             html5QrCode.stop().then(() => html5QrCode.clear());
//             processTrainingCheckIn();
//         },
//         (errorMessage) => {}
//     );
// }

// function switchCamera() {
//     startCamera();
// }

// Check-out Camera Functions
// async function setupCheckOutCameras() {
//     if (!window.Html5Qrcode) return;
//     try {
//         const devices = await window.Html5Qrcode.getCameras();
//         checkOutCameras.value = devices;
//         // Default ke kamera belakang jika ada
//         const backCam = devices.find(cam => cam.label.toLowerCase().includes('back') || cam.label.toLowerCase().includes('belakang'));
//         selectedCheckOutCameraId.value = backCam?.id || devices[0]?.id || '';
//         startCheckOutCamera();
//     } catch (err) {
//         checkOutStatusMessage.value = 'Tidak dapat mengakses kamera';
//     }
// }

// function startCheckOutCamera() {
//     if (!window.Html5Qrcode || !selectedCheckOutCameraId.value) return;
//     if (html5QrCodeCheckOut) {
//         html5QrCodeCheckOut.stop().then(() => html5QrCodeCheckOut.clear());
//     }
//     html5QrCodeCheckOut = new window.Html5Qrcode('training-checkout-qr-reader');
//     html5QrCodeCheckOut.start(
//         selectedCheckOutCameraId.value,
//         { fps: 10, qrbox: 250 },
//         (decodedText) => {
//             qrCodeCheckOutInput.value = decodedText;
//             showCheckOutCamera.value = false;
//             html5QrCodeCheckOut.stop().then(() => html5QrCodeCheckOut.clear());
//             processTrainingCheckOut();
//         },
//         (errorMessage) => {}
//     );
// }

function switchCheckOutCamera() {
    // startCheckOutCamera();
}

function closeCamera() {
    showCamera.value = false;
    // if (html5QrCode) {
    //     html5QrCode.stop().then(() => html5QrCode.clear()).catch(() => {});
    // }
}

// Check-in Process
// async function processTrainingCheckIn() {
//     if (!qrCodeInput.value.trim()) {
//         checkInStatusMessage.value = 'QR Code tidak boleh kosong';
//         return;
//     }
//
//     isProcessingCheckIn.value = true;
//     checkInStatusMessage.value = 'Memproses check-in...';
//
//     try {
//
//         await router.post(route('lms.check-in'), {
//             qr_code: qrCodeInput.value.trim()
//         }, {
//             preserveState: true,
//             preserveScroll: true,
//             onSuccess: (page) => {
//                 
//                 // Always close modal on success (regardless of data)
//                 closeTrainingCheckInModal();
//                 
//                 if (page.props.flash?.success) {
//                     checkInStatusMessage.value = page.props.flash.success;
//                     
//                     // Show success SweetAlert
//                     Swal.fire({
//                         icon: 'success',
//                         title: 'Check-in Berhasil!',
//                         text: page.props.flash.success,
//                         timer: 3000,
//                         showConfirmButton: false
//                     });
//
//                     // Update selected training detail with check-in response data
//                     if (selectedTrainingDetail.value && page.props.flash?.training_sessions) {
//                         selectedTrainingDetail.value.sessions = page.props.flash.training_sessions;
//                     }
//
//                     // Also refresh training invitations data to update session accessibility
//                     loadTrainingInvitations().then(() => {
//                         // Update selected training detail with fresh data
//                         if (selectedTrainingDetail.value) {
//                             const updatedInvitation = trainingInvitations.value.find(
//                                 inv => inv.schedule_id === selectedTrainingDetail.value.schedule_id
//                             );
//                             if (updatedInvitation) {
//                                 // Merge the fresh data with check-in response data
//                                 selectedTrainingDetail.value = {
//                                     ...updatedInvitation,
//                                     sessions: selectedTrainingDetail.value.sessions || updatedInvitation.sessions
//                                 };
//                             }
//                         }
//                     });
//
//                     // Open first session item after success
//                     setTimeout(() => {
//                         openFirstSessionItem();
//                     }, 1000);
//                 } else {
//                     // Even if no success message, show generic success
//                     Swal.fire({
//                         icon: 'success',
//                         title: 'Check-in Berhasil!',
//                         text: 'Anda berhasil check-in ke training',
//                         timer: 3000,
//                         showConfirmButton: false
//                     });
//                     
//                     // Still try to refresh data
//                     loadTrainingInvitations().then(() => {
//                         if (selectedTrainingDetail.value) {
//                             const updatedInvitation = trainingInvitations.value.find(
//                                 inv => inv.schedule_id === selectedTrainingDetail.value.schedule_id
//                             );
//                             if (updatedInvitation) {
//                                 selectedTrainingDetail.value = updatedInvitation;
//                             }
//                         }
//                     });
//                 }
//             },
//             onError: (errors) => {
//                 const errorMessage = Object.values(errors)[0] || 'Terjadi kesalahan saat check-in'
//                 checkInStatusMessage.value = errorMessage;
//                 
//                 Swal.fire({
//                     icon: 'error',
//                     title: 'Check-in Gagal!',
//                     text: errorMessage
//                 });
//             },
//             onFinish: () => {
//                 // Don't reset processing state here as it's handled in closeTrainingCheckInModal
//                 // isProcessingCheckIn.value = false;
//             }
//         });
//
//     } catch (error) {
//         console.error('Check-in error:', error);
//         checkInStatusMessage.value = 'Terjadi kesalahan saat memproses check-in';
//         isProcessingCheckIn.value = false;
//         
//         Swal.fire({
//             icon: 'error',
//             title: 'Error!',
//             text: 'Terjadi kesalahan saat memproses check-in'
//         });
//     }
// }

// Check-out Process
// async function processTrainingCheckOut() {
//     if (!qrCodeCheckOutInput.value.trim()) {
//         checkOutStatusMessage.value = 'QR Code tidak boleh kosong';
//         return;
//     }
//
//     isProcessingCheckOut.value = true;
//     checkOutStatusMessage.value = 'Memproses check-out...';
//
//     try {
//
//         await router.post(route('lms.check-out'), {
//             qr_code: qrCodeCheckOutInput.value.trim()
//         }, {
//             preserveState: true,
//             preserveScroll: true,
//             onSuccess: (page) => {
//                 if (page.props.flash?.success) {
//                     checkOutStatusMessage.value = page.props.flash.success;
//                     
//                     // Check if user can give feedback after checkout
//                     const canGiveFeedback = selectedTrainingDetail.value?.can_give_feedback;
//                     
//                     if (canGiveFeedback) {
//                         Swal.fire({
//                             icon: 'success',
//                             title: 'Check-out Berhasil!',
//                             text: page.props.flash.success,
//                             showConfirmButton: true,
//                             confirmButtonText: 'Berikan Review',
//                             showCancelButton: true,
//                             cancelButtonText: 'Nanti Saja',
//                             confirmButtonColor: '#F59E0B',
//                             cancelButtonColor: '#6B7280'
//                         }).then((result) => {
//                             if (result.isConfirmed) {
//                                 // Open review modal
//                                 openTrainingReviewModal();
//                             }
//                         });
//                     } else {
//                         Swal.fire({
//                             icon: 'success',
//                             title: 'Check-out Berhasil!',
//                             text: page.props.flash.success,
//                             showConfirmButton: true,
//                             confirmButtonText: 'OK',
//                             confirmButtonColor: '#F59E0B'
//                         });
//                     }
//
//                     // Refresh training invitations data to update status
//                     loadTrainingInvitations().then(() => {
//                         // Update selected training detail with fresh data
//                         if (selectedTrainingDetail.value) {
//                             const updatedInvitation = trainingInvitations.value.find(
//                                 inv => inv.schedule_id === selectedTrainingDetail.value.schedule_id
//                             );
//                             if (updatedInvitation) {
//                                 selectedTrainingDetail.value = {
//                                     ...updatedInvitation,
//                                     sessions: selectedTrainingDetail.value.sessions || updatedInvitation.sessions
//                                 };
//                             }
//                         }
//                     });
//
//                     // Close modal after success
//                     setTimeout(() => {
//                         closeTrainingCheckOutModal();
//                     }, 2000);
//                 } else {
//                     checkOutStatusMessage.value = 'Check-out berhasil tapi tidak ada data training';
//                 }
//             },
//             onError: (errors) => {
//                 const errorMessage = Object.values(errors)[0] || 'Terjadi kesalahan saat check-out'
//                 checkOutStatusMessage.value = errorMessage;
//                 
//                 Swal.fire({
//                     icon: 'error',
//                     title: 'Check-out Gagal!',
//                     text: errorMessage
//                 });
//             },
//             onFinish: () => {
//                 isProcessingCheckOut.value = false;
//             }
//         });
//     } catch (error) {
//         console.error('Check-out error:', error);
//         checkOutStatusMessage.value = 'Terjadi kesalahan saat check-out';
//         isProcessingCheckOut.value = false;
//         
//         Swal.fire({
//             icon: 'error',
//             title: 'Error!',
//             text: 'Terjadi kesalahan saat memproses check-out'
//         });
//     }
// }

// Cleanup on unmount
onBeforeUnmount(() => {
    if (html5QrCode) {
        try {
            html5QrCode.stop().then(() => html5QrCode.clear()).catch(() => {});
        } catch (e) {
            // Ignore errors if scanner not initialized
        }
    }
    if (html5QrCodeCheckOut) {
        try {
            html5QrCodeCheckOut.stop().then(() => html5QrCodeCheckOut.clear()).catch(() => {});
        } catch (e) {
            // Ignore errors if scanner not initialized
        }
    }
});


async function showApprovalDetails(approvalId) {
    try {
        const response = await axios.get(`/api/approval/${approvalId}`);
        if (response.data.success) {
            selectedApproval.value = response.data.approval;
            showApprovalModal.value = true;
        }
    } catch (error) {
        console.error('Error loading approval details:', error);
        await Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Gagal memuat detail approval',
            confirmButtonText: 'OK',
            confirmButtonColor: '#EF4444'
        });
    }
}

async function handleNotificationClick(notification) {
    // Jika notifikasi adalah permohonan izin yang perlu approval
    if (notification.type === 'leave_approval_request' || notification.type === 'leave_hrd_approval_request') {
        // Cari approval request yang sesuai
        const approvalId = await findApprovalIdFromNotification(notification);
        if (approvalId) {
            await showApprovalDetails(approvalId);
        }
    } else if (notification.type === 'leave_approved' || notification.type === 'leave_rejected') {
        // Mark notification as read
        try {
            await axios.post(`/api/approval/notifications/${notification.id}/mark-read`);
            // Update local state
            const index = leaveNotifications.value.findIndex(n => n.id === notification.id);
            if (index !== -1) {
                leaveNotifications.value[index].is_read = true;
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
        
        // Show notification details
        await Swal.fire({
            icon: notification.type === 'leave_approved' ? 'success' : 'error',
            title: notification.type === 'leave_approved' ? 'Izin Disetujui' : 'Izin Ditolak',
            text: notification.message,
            confirmButtonText: 'OK',
            confirmButtonColor: notification.type === 'leave_approved' ? '#10B981' : '#EF4444'
        });
    }
}

async function findApprovalIdFromNotification(notification) {
    try {
        // Jika notifikasi memiliki approval_id, gunakan itu
        if (notification.approval_id) {
            return notification.approval_id;
        }
        
        // Fallback: cari dari pending sesuai tipe notifikasi
        if (notification.type === 'leave_hrd_approval_request') {
            const response = await axios.get('/api/approval/pending-hrd');
            if (response.data.success && response.data.approvals.length > 0) {
                return response.data.approvals[0].id;
            }
        } else {
            const response = await axios.get('/api/approval/pending');
            if (response.data.success && response.data.approvals.length > 0) {
                return response.data.approvals[0].id;
            }
        }
    } catch (error) {
        console.error('Error finding approval ID:', error);
    }
    return null;
}

async function showAllPendingApprovals() {
    try {
        // Ambil semua pending approvals
        let allApprovals = [];
        
        if (canAccessHrdApprovals()) {
            // Jika user adalah HRD, ambil pending HRD approvals
            const response = await axios.get('/api/approval/pending-hrd?limit=100');
            if (response.data.success) {
                allApprovals = response.data.approvals;
            }
        } else {
            // Jika user adalah atasan, ambil pending approvals
            const response = await axios.get('/api/approval/pending?limit=30');
            if (response.data.success) {
                allApprovals = response.data.approvals;
            }
        }
        
        if (allApprovals.length > 0) {
            // Tampilkan approval pertama
            await showApprovalDetails(allApprovals[0].id);
        } else {
            await Swal.fire({
                icon: 'info',
                title: 'Tidak Ada Approval',
                text: 'Tidak ada permohonan yang perlu disetujui saat ini.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#3B82F6'
            });
        }
    } catch (error) {
        console.error('Error loading pending approvals:', error);
        await Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Gagal memuat data approval',
            confirmButtonText: 'OK',
            confirmButtonColor: '#EF4444'
        });
    }
}

function bumpSwalAboveModals() {
    const el = document.querySelector('.swal2-container');
    if (el) el.style.zIndex = '20000';
}

async function approveRequest(approvalId) {
    const result = await Swal.fire({
        title: 'Setujui Permohonan?',
        text: 'Apakah Anda yakin ingin menyetujui permohonan izin/cuti ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10B981',
        cancelButtonColor: '#6B7280',
        didOpen: bumpSwalAboveModals,
    });

    if (result.isConfirmed) {
        try {
            const response = await axios.post(`/api/approval/${approvalId}/approve`);
            if (response.data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.data.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#10B981',
                    didOpen: bumpSwalAboveModals,
                });
                showApprovalModal.value = false;
                await reloadUnifiedApprovalSources();
            }
        } catch (error) {
            console.error('Error approving request:', error);
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.response?.data?.message || 'Gagal menyetujui permohonan',
                confirmButtonText: 'OK',
                confirmButtonColor: '#EF4444',
                didOpen: bumpSwalAboveModals,
            });
        }
    }
}

async function rejectRequest(approvalId) {
    const { value: notes } = await Swal.fire({
        title: 'Tolak Permohonan',
        text: 'Berikan alasan penolakan:',
        input: 'textarea',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!';
            }
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        didOpen: bumpSwalAboveModals,
    });

    if (notes) {
        try {
            const response = await axios.post(`/api/approval/${approvalId}/reject`, {
                notes: notes
            });
            if (response.data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.data.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#10B981',
                    didOpen: bumpSwalAboveModals,
                });
                showApprovalModal.value = false;
                await reloadUnifiedApprovalSources();
            }
        } catch (error) {
            console.error('Error rejecting request:', error);
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.response?.data?.message || 'Gagal menolak permohonan',
                confirmButtonText: 'OK',
                confirmButtonColor: '#EF4444',
                didOpen: bumpSwalAboveModals,
            });
        }
    }
}

async function hrdApproveRequest(approvalId) {
    const result = await Swal.fire({
        title: 'Setujui Permohonan HRD?',
        text: 'Apakah Anda yakin ingin menyetujui permohonan izin/cuti ini sebagai HRD?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10B981',
        cancelButtonColor: '#6B7280',
        didOpen: bumpSwalAboveModals,
    });

    if (result.isConfirmed) {
        try {
            const response = await axios.post(`/api/approval/${approvalId}/hrd-approve`);
            if (response.data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.data.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#10B981',
                    didOpen: bumpSwalAboveModals,
                });
                showApprovalModal.value = false;
                await loadPendingHrdApprovals();
                await loadLeaveApprovalSummary();
                await loadAllApprovals();
                await loadLeaveNotifications();
            }
        } catch (error) {
            console.error('Error HRD approving request:', error);
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.response?.data?.message || 'Gagal menyetujui permohonan',
                confirmButtonText: 'OK',
                confirmButtonColor: '#EF4444',
                didOpen: bumpSwalAboveModals,
            });
        }
    }
}

async function hrdRejectRequest(approvalId) {
    const { value: notes } = await Swal.fire({
        title: 'Tolak Permohonan HRD',
        text: 'Berikan alasan penolakan:',
        input: 'textarea',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!';
            }
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        didOpen: bumpSwalAboveModals,
    });

    if (notes) {
        try {
            const response = await axios.post(`/api/approval/${approvalId}/hrd-reject`, {
                notes: notes
            });
            if (response.data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.data.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#10B981',
                    didOpen: bumpSwalAboveModals,
                });
                showApprovalModal.value = false;
                await loadPendingHrdApprovals();
                await loadLeaveApprovalSummary();
                await loadAllApprovals();
                await loadLeaveNotifications();
            }
        } catch (error) {
            console.error('Error HRD rejecting request:', error);
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.response?.data?.message || 'Gagal menolak permohonan',
                confirmButtonText: 'OK',
                confirmButtonColor: '#EF4444',
                didOpen: bumpSwalAboveModals,
            });
        }
    }
}

// Correction approval functions
async function approveCorrection(approvalId) {
    const result = await Swal.fire({
        title: 'Setujui Koreksi?',
        text: 'Apakah Anda yakin ingin menyetujui koreksi ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10B981',
        cancelButtonColor: '#6B7280'
    });

    if (result.isConfirmed) {
        try {
            const response = await axios.post(`/api/schedule-attendance-correction/approve/${approvalId}`);
            if (response.data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.data.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#10B981'
                });
                await reloadUnifiedApprovalSources();
            }
        } catch (error) {
            console.error('Error approving correction:', error);
            const message = error.response?.data?.message || 'Gagal menyetujui koreksi';
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                confirmButtonText: 'OK',
                confirmButtonColor: '#EF4444'
            });
        }
    }
}

async function rejectCorrection(approvalId) {
    const { value: rejectionReason } = await Swal.fire({
        title: 'Tolak Koreksi',
        text: 'Berikan alasan penolakan:',
        input: 'textarea',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan penolakan harus diisi!';
            }
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280'
    });

    if (rejectionReason) {
        try {
            const response = await axios.post(`/api/schedule-attendance-correction/reject/${approvalId}`, {
                rejection_reason: rejectionReason
            });
            if (response.data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.data.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#10B981'
                });
                await reloadUnifiedApprovalSources();
            }
        } catch (error) {
            console.error('Error rejecting correction:', error);
            const message = error.response?.data?.message || 'Gagal menolak koreksi';
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                confirmButtonText: 'OK',
                confirmButtonColor: '#EF4444'
            });
        }
    }
}

function toggleBulkDashboardKey(key, checked) {
    const next = new Set(bulkSelectedDashboardKeys.value);
    if (checked) {
        next.add(key);
    } else {
        next.delete(key);
    }
    bulkSelectedDashboardKeys.value = next;
}

function toggleSelectAllDashboardBulk(checked) {
    const next = new Set(bulkSelectedDashboardKeys.value);
    dashboardBulkRows.value.forEach((r) => {
        const k = unifiedApprovalStoreKey(r.type, r.id);
        if (checked) {
            next.add(k);
        } else {
            next.delete(k);
        }
    });
    bulkSelectedDashboardKeys.value = next;
}

function toggleBulkModalKey(key, checked) {
    const next = new Set(bulkSelectedModalKeys.value);
    if (checked) {
        next.add(key);
    } else {
        next.delete(key);
    }
    bulkSelectedModalKeys.value = next;
}

function toggleSelectAllModalBulkFiltered(checked) {
    const next = new Set(bulkSelectedModalKeys.value);
    modalFilteredApprovalKeys.value.forEach((k) => {
        if (checked) {
            next.add(k);
        } else {
            next.delete(k);
        }
    });
    bulkSelectedModalKeys.value = next;
}

function clearBulkDashboardSelection() {
    bulkSelectedDashboardKeys.value = new Set();
}

function clearBulkModalSelection() {
    bulkSelectedModalKeys.value = new Set();
}

function resolveBulkUnifiedItems(keysSet) {
    const items = [];
    keysSet.forEach((key) => {
        const { type, id } = parseUnifiedApprovalStoreKey(key);
        if (!type || id === '') {
            return;
        }
        if (type === 'leave') {
            const raw = pendingApprovals.value.find((x) => String(x.id) === String(id));
            if (raw) {
                items.push({ type, id: raw.id, raw });
            }
            return;
        }
        if (type === 'hrd_leave') {
            const raw = pendingHrdApprovals.value.find((x) => String(x.id) === String(id));
            if (raw) {
                items.push({ type, id: raw.id, raw });
            }
            return;
        }
        if (type === 'correction') {
            const raw = pendingCorrectionApprovals.value.find((x) => String(x.id) === String(id));
            if (raw) {
                items.push({ type, id: raw.id, raw });
            }
        }
    });
    return items;
}

async function reloadUnifiedApprovalSources() {
    const reloadTasks = [
        loadAllPendingApprovalsOptimized(),
        loadPendingApprovals(),
        loadPendingHrdApprovals(),
        loadPendingCorrectionApprovals(),
        loadLeaveNotifications(),
        loadLeaveApprovalSummary(),
    ];
    await Promise.all(reloadTasks);
    if (showAllApprovalsModal.value) {
        await loadAllApprovals();
    }
}

async function dispatchUnifiedApprove(item) {
    let response;
    if (item.type === 'leave') {
        response = await axios.post(`/api/approval/${item.id}/approve`);
    } else if (item.type === 'hrd_leave') {
        response = await axios.post(`/api/approval/${item.id}/hrd-approve`);
    } else if (item.type === 'correction') {
        response = await axios.post(`/api/schedule-attendance-correction/approve/${item.id}`);
    } else {
        throw new Error('Tipe tidak dikenal');
    }
    if (!response?.data?.success) {
        throw new Error(response?.data?.message || 'Gagal menyetujui');
    }
}

async function dispatchUnifiedReject(item, notes) {
    let response;
    if (item.type === 'leave') {
        response = await axios.post(`/api/approval/${item.id}/reject`, { notes });
    } else if (item.type === 'hrd_leave') {
        response = await axios.post(`/api/approval/${item.id}/hrd-reject`, { notes });
    } else if (item.type === 'correction') {
        response = await axios.post(`/api/schedule-attendance-correction/reject/${item.id}`, {
            rejection_reason: notes,
        });
    } else {
        throw new Error('Tipe tidak dikenal');
    }
    if (!response?.data?.success) {
        throw new Error(response?.data?.message || 'Gagal menolak');
    }
}

async function bulkApproveUnified(keysSet, clearSelection) {
    const keys = Array.from(keysSet);
    const items = resolveBulkUnifiedItems(new Set(keys));
    if (!items.length) {
        await Swal.fire({
            icon: 'info',
            title: 'Tidak ada item',
            text: 'Pilih minimal satu approval di daftar.',
        });
        return;
    }
    const confirm = await Swal.fire({
        title: 'Setujui yang dipilih?',
        text: `Menyetujui ${items.length} permohonan/koreksi.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, setujui semua',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10B981',
        cancelButtonColor: '#6B7280',
    });
    if (!confirm.isConfirmed) {
        return;
    }

    bulkUnifiedActionLoading.value = true;
    let ok = 0;
    const errors = [];
    for (const item of items) {
        try {
            await dispatchUnifiedApprove(item);
            ok++;
        } catch (e) {
            const msg = e.response?.data?.message || e.message || 'Error';
            errors.push(`${item.type} #${item.id}: ${msg}`);
        }
    }
    await reloadUnifiedApprovalSources();
    if (clearSelection === 'dashboard') {
        bulkSelectedDashboardKeys.value = new Set();
    }
    if (clearSelection === 'modal') {
        bulkSelectedModalKeys.value = new Set();
    }
    bulkUnifiedActionLoading.value = false;

    const fail = items.length - ok;
    const errHtml =
        errors.length > 0
            ? `<ul class="text-left text-sm mt-2 max-h-40 overflow-y-auto">${errors
                  .slice(0, 12)
                  .map((x) => `<li class="text-red-600">${x}</li>`)
                  .join('')}${errors.length > 12 ? '<li>…</li>' : ''}</ul>`
            : '';
    await Swal.fire({
        icon: fail ? (ok ? 'warning' : 'error') : 'success',
        title: fail ? (ok ? 'Sebagian berhasil' : 'Gagal') : 'Berhasil',
        html: `<p>Berhasil: <strong>${ok}</strong> / ${items.length}</p>${errHtml}`,
    });
}

async function bulkRejectUnified(keysSet, clearSelection) {
    const keys = Array.from(keysSet);
    const items = resolveBulkUnifiedItems(new Set(keys));
    if (!items.length) {
        await Swal.fire({
            icon: 'info',
            title: 'Tidak ada item',
            text: 'Pilih minimal satu approval di daftar.',
        });
        return;
    }
    const { value: notes } = await Swal.fire({
        title: 'Tolak yang dipilih',
        text: `Alasan penolakan untuk ${items.length} item (sama untuk semua):`,
        input: 'textarea',
        inputPlaceholder: 'Masukkan alasan penolakan…',
        inputValidator: (value) => {
            if (!value) {
                return 'Alasan harus diisi';
            }
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak semua',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
    });
    if (!notes) {
        return;
    }

    bulkUnifiedActionLoading.value = true;
    let ok = 0;
    const errors = [];
    for (const item of items) {
        try {
            await dispatchUnifiedReject(item, notes);
            ok++;
        } catch (e) {
            const msg = e.response?.data?.message || e.message || 'Error';
            errors.push(`${item.type} #${item.id}: ${msg}`);
        }
    }
    await reloadUnifiedApprovalSources();
    if (clearSelection === 'dashboard') {
        bulkSelectedDashboardKeys.value = new Set();
    }
    if (clearSelection === 'modal') {
        bulkSelectedModalKeys.value = new Set();
    }
    bulkUnifiedActionLoading.value = false;

    const fail = items.length - ok;
    const errHtml =
        errors.length > 0
            ? `<ul class="text-left text-sm mt-2 max-h-40 overflow-y-auto">${errors
                  .slice(0, 12)
                  .map((x) => `<li class="text-red-600">${x}</li>`)
                  .join('')}${errors.length > 12 ? '<li>…</li>' : ''}</ul>`
            : '';
    await Swal.fire({
        icon: fail ? (ok ? 'warning' : 'error') : 'success',
        title: fail ? (ok ? 'Sebagian berhasil' : 'Gagal') : 'Berhasil',
        html: `<p>Ditolak: <strong>${ok}</strong> / ${items.length}</p>${errHtml}`,
    });
}

function bulkApproveFromDashboard() {
    return bulkApproveUnified(bulkSelectedDashboardKeys.value, 'dashboard');
}

function bulkRejectFromDashboard() {
    return bulkRejectUnified(bulkSelectedDashboardKeys.value, 'dashboard');
}

function bulkApproveFromModal() {
    return bulkApproveUnified(bulkSelectedModalKeys.value, 'modal');
}

function bulkRejectFromModal() {
    return bulkRejectUnified(bulkSelectedModalKeys.value, 'modal');
}

function closeAllApprovalsModal() {
    showAllApprovalsModal.value = false;
    bulkSelectedModalKeys.value = new Set();
}

// Format correction value for display
function formatCorrectionValue(approval) {
    const corrType = approval.correction_type || approval.type;
    return formatAnyCorrectionValue(approval.old_value, approval.new_value, corrType);
}

// Format correction time for detailed display
function formatCorrectionInoutMode(mode) {
    const value = parseInt(mode, 10);
    if (value === 1) return 'Masuk';
    if (value === 2) return 'Keluar';
    if (value === 4) return 'Kembali';
    return `Mode ${mode}`;
}

function getFormattedCorrectionTime(jsonValue) {
    try {
        const data = JSON.parse(jsonValue);
        const dateTime = new Date(data.scan_date);
        const date = dateTime.toLocaleDateString('id-ID');
        const time = dateTime.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        const mode = formatCorrectionInoutMode(data.inoutmode);
        
        return `${date} ${time} (${mode})`;
    } catch (error) {
        return jsonValue;
    }
}

// Enhanced function to format any correction value
function formatAnyCorrectionValue(oldValue, newValue, type = 'attendance') {
    if (type === 'schedule') {
        return `Dari: ${oldValue} → Ke: ${newValue}`;
    }
    
    if (type === 'manual_attendance') {
        // For manual attendance, only newValue exists
        try {
            const newData = JSON.parse(newValue);
            if (newData.scan_date) {
                const time = new Date(newData.scan_date).toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
                const mode = formatCorrectionInoutMode(newData.inoutmode);
                return `Input ${mode}: ${time}`;
            }
        } catch (error) {
            return 'Input Absen Manual';
        }
    }
    
    // Try to parse as JSON for attendance
    try {
        const oldData = JSON.parse(oldValue);
        const newData = JSON.parse(newValue);
        
        if (oldData.scan_date && newData.scan_date) {
            const oldTime = new Date(oldData.scan_date).toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            const newTime = new Date(newData.scan_date).toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            
            const oldMode = formatCorrectionInoutMode(oldData.inoutmode);
            const newMode = formatCorrectionInoutMode(newData.inoutmode);

            if (oldMode !== newMode && oldTime === newTime) {
                return `Mode: ${oldMode} → ${newMode} (${oldTime})`;
            }

            if (oldMode !== newMode) {
                return `${oldMode} ${oldTime} → ${newMode} ${newTime}`;
            }

            return `Waktu ${oldMode}: ${oldTime} → ${newTime}`;
        }
    } catch (error) {
        // If JSON parsing fails, try to extract time from string
        const timeRegex = /(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/;
        const oldMatch = oldValue && oldValue.match ? oldValue.match(timeRegex) : null;
        const newMatch = newValue && newValue.match ? newValue.match(timeRegex) : null;
        
        if (oldMatch && newMatch) {
            const oldTime = new Date(oldMatch[1]).toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            const newTime = new Date(newMatch[1]).toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            
            return `Waktu: ${oldTime} → ${newTime}`;
        }
    }
    
    // Final fallback - show a clean message
    return `Koreksi Attendance`;
}

// Lightbox state
const lightboxVisible = ref(false);
const lightboxImages = ref([]);
const lightboxIndex = ref(0);

function isImageFileForLightbox(filePath) {
    if (!filePath) return false;
    const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.bmp', '.webp'];
    const extension = filePath.toLowerCase().substring(filePath.lastIndexOf('.'));
    return imageExtensions.includes(extension);
}

// Add image handling function like in RevenueReportModal.vue
const getImageUrl = (imagePath) => {
    if (!imagePath) return null;
    try {
        return `/storage/${imagePath}`;
    } catch (error) {
        console.error('Error processing image:', error);
        return null;
    }
}

function openImageModal(imageUrl, allImagePaths = []) {
    
    if (!allImagePaths || allImagePaths.length === 0) {
        lightboxImages.value = [imageUrl];
        lightboxIndex.value = 0;
    } else {
        // Convert all image paths to full URLs
        lightboxImages.value = allImagePaths.map(path => getImageUrl(path)).filter(url => url);
        
        // Find current image index
        lightboxIndex.value = allImagePaths.findIndex(path => 
            imageUrl.includes(path.split('/').pop())
        );
        
        if (lightboxIndex.value === -1) {
            lightboxIndex.value = 0;
        }
    }
    
    lightboxVisible.value = true;
    
}


// Announcement functions
async function loadAnnouncements(page = 1) {
    loadingAnnouncements.value = true;
    try {
        const params = new URLSearchParams({
            page: page,
            per_page: announcementsPagination.value.per_page,
            search: announcementsFilters.value.search,
            target: announcementsFilters.value.target,
            date_from: announcementsFilters.value.date_from,
            date_to: announcementsFilters.value.date_to
        });
        
        const response = await axios.get(`/api/user-announcements?${params}`);
        if (response.data.success) {
            announcements.value = response.data.announcements.data || [];
            announcementsPagination.value = {
                current_page: response.data.announcements.current_page,
                last_page: response.data.announcements.last_page,
                per_page: response.data.announcements.per_page,
                total: response.data.announcements.total
            };
        }
    } catch (error) {
        console.error('Error loading announcements:', error);
        await Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Gagal memuat pengumuman',
            confirmButtonText: 'OK',
            confirmButtonColor: '#EF4444'
        });
    } finally {
        loadingAnnouncements.value = false;
    }
}

async function showAllAnnouncements() {
    showAnnouncementsModal.value = true;
    announcementsFilters.value = {
        search: '',
        target: '',
        date_from: '',
        date_to: ''
    };
    await loadAnnouncements(1);
}

function closeAnnouncementsModal() {
    showAnnouncementsModal.value = false;
    announcements.value = [];
    announcementsPagination.value = {
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0
    };
    // Reset filters
    announcementsFilters.value = {
        search: '',
        target: '',
        date_from: '',
        date_to: ''
    };
}

async function applyFilters() {
    await loadAnnouncements(1);
}

function clearFilters() {
    announcementsFilters.value = {
        search: '',
        target: '',
        date_from: '',
        date_to: ''
    };
    loadAnnouncements(1);
}

function clearApprovalFilters() {
    approvalSearchQuery.value = '';
    approvalTypeFilter.value = '';
    approvalDateFilter.value = '';
    approvalSortBy.value = 'newest';
    bulkSelectedModalKeys.value = new Set();
}

// Check if notification is for current user (not for approver)
function isNotificationForCurrentUser(notification) {
    // Notifications like leave_approved and leave_rejected are sent to the user who submitted the request
    // They should NOT appear in the approver's dashboard (both supervisor and HRD)
    if (notification.type === 'leave_approved' || notification.type === 'leave_rejected') {
        return false; // These notifications are for the requester, not the approver
    }
    
    // HRD users can also be personal atasan — show both atasan + HRD stage notifications
    if (canAccessHrdApprovals()) {
        return notification.type === 'leave_approval_request'
            || notification.type === 'leave_hrd_approval_request';
    }

    // Supervisor non-HRD: only atasan-stage notifications
    if (notification.type === 'leave_hrd_approval_request') {
        return false;
    }
    
    return true; // Other notifications can be shown
}

async function changePage(page) {
    await loadAnnouncements(page);
}

function getTargetNames(targets) {
    if (!targets || targets.length === 0) return 'Semua';
    
    const names = targets.map(target => target.target_name).filter(Boolean);
    if (names.length === 0) return 'Semua';
    
    if (names.length <= 2) {
        return names.join(', ');
    } else {
        return `${names.slice(0, 2).join(', ')} dan ${names.length - 2} lainnya`;
    }
}

function viewAnnouncement(id) {
    window.open(`/announcement/${id}`, '_blank');
}

// Upload Avatar Function (web session route — jangan pakai /api/* tanpa sanctum)
function uploadAvatar() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/jpeg,image/png,image/jpg,image/gif,image/webp';
    input.onchange = async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        if (file.size > 4 * 1024 * 1024) {
            Swal.fire('Error!', 'Ukuran file maksimal 4MB.', 'error');
            return;
        }

        const formData = new FormData();
        formData.append('avatar', file);

        try {
            const { data } = await axios.post('/profile/avatar', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (data?.success || data?.avatar_path || data?.avatar_url) {
                user.avatar = data.avatar_path || user.avatar;
                await Swal.fire('Berhasil!', 'Avatar berhasil diupload.', 'success');
                router.reload({ only: ['auth'] });
            } else {
                Swal.fire('Error!', data?.message || 'Gagal mengupload avatar.', 'error');
            }
        } catch (error) {
            console.error('Error uploading avatar:', error);
            const msg =
                error?.response?.data?.message ||
                error?.response?.data?.errors?.avatar?.[0] ||
                'Terjadi kesalahan saat mengupload avatar.';
            Swal.fire('Error!', msg, 'error');
        }
    };
    input.click();
}

// Upload Banner Function
function uploadBanner() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/jpeg,image/png,image/jpg,image/gif,image/webp';
    input.onchange = async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        if (file.size > 5 * 1024 * 1024) {
            Swal.fire('Error!', 'Ukuran file maksimal 5MB.', 'error');
            return;
        }

        const formData = new FormData();
        formData.append('banner', file);

        try {
            const { data } = await axios.post('/profile/banner', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (data?.success || data?.banner_path || data?.banner_url) {
                user.banner = data.banner_path || user.banner;
                await Swal.fire('Berhasil!', 'Banner berhasil diupload.', 'success');
                router.reload({ only: ['auth'] });
            } else {
                Swal.fire('Error!', data?.message || 'Gagal mengupload banner.', 'error');
            }
        } catch (error) {
            console.error('Error uploading banner:', error);
            const msg =
                error?.response?.data?.message ||
                error?.response?.data?.errors?.banner?.[0] ||
                'Terjadi kesalahan saat mengupload banner.';
            Swal.fire('Error!', msg, 'error');
        }
    };
    input.click();
}

function handleBannerError(event) {
    // Hide the image and show gradient instead
    event.target.style.display = 'none';
    event.target.parentElement.innerHTML = '<div class="w-full h-full bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500"></div>';
}

// Food Payment approval handlers
function handleFoodPaymentApproved(fpId) {
    // Component already handles reload, just log if needed
    console.log('Food Payment approved:', fpId);
}

function handleFoodPaymentRejected(fpId) {
    // Component already handles reload, just log if needed
    console.log('Food Payment rejected:', fpId);
}

// Non Food Payment approval handlers
function handleNonFoodPaymentApproved(nfpId) {
    // Component already handles reload, just log if needed
    console.log('Non Food Payment approved:', nfpId);
}

function handleNonFoodPaymentRejected(nfpId) {
    // Component already handles reload, just log if needed
    console.log('Non Food Payment rejected:', nfpId);
}

// PR Food approval handlers
function handlePRFoodApproved(prId) {
    // Component already handles reload, just log if needed
    console.log('PR Food approved:', prId);
}

function handlePRFoodRejected(prId) {
    // Component already handles reload, just log if needed
    console.log('PR Food rejected:', prId);
}

// PO Food approval handlers
function handlePOFoodApproved(poId) {
    // Component already handles reload, just log if needed
    console.log('PO Food approved:', poId);
}

function handlePOFoodRejected(poId) {
    // Component already handles reload, just log if needed
    console.log('PO Food rejected:', poId);
}

// RO Khusus approval handlers
function handleROKhususApproved(roId) {
    // Component already handles reload, just log if needed
    console.log('RO Khusus approved:', roId);
}

function handleROKhususRejected(roId) {
    // Component already handles reload, just log if needed
    console.log('RO Khusus rejected:', roId);
}

function handleEmployeeResignationApproved(resignationId) {
    // Component already handles reload, just log if needed
    console.log('Employee Resignation approved:', resignationId);
}

function handleEmployeeResignationRejected(resignationId) {
    // Component already handles reload, just log if needed
    console.log('Employee Resignation rejected:', resignationId);
}

// CCTV Access Request approval handlers
function handleCctvAccessRequestApproved(requestId) {
    // Component already handles reload, just log if needed
    console.log('CCTV Access Request approved:', requestId);
}

function handleCctvAccessRequestRejected(requestId) {
    // Component already handles reload, just log if needed
    console.log('CCTV Access Request rejected:', requestId);
}

function handleSopDevelopmentApproved(itemId) {
    console.log('SOP Development approved:', itemId);
}

function handleSopDevelopmentRejected(itemId) {
    console.log('SOP Development rejected:', itemId);
}

function handleOvertimeSubmissionApproved(submissionId) {
    console.log('Overtime Submission approved:', submissionId);
}

function handleOvertimeSubmissionRejected(submissionId) {
    console.log('Overtime Submission rejected:', submissionId);
}

async function showWfhApprovalDetails(wfhId) {
    try {
        if (showAllWfhModal.value) {
            showAllWfhModal.value = false;
        }
        const response = await axios.get(`/api/wfh-requests/${wfhId}/approval-details`);
        if (response.data.success) {
            selectedWfhApproval.value = response.data.request;
            showWfhApprovalModal.value = true;
        } else {
            Swal.fire('Error', response.data.message || 'Gagal memuat detail WFH', 'error');
        }
    } catch (error) {
        console.error('Error loading WFH approval details:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal memuat detail WFH', 'error');
    }
}

function toggleWfhApprovalSelection(wfhId) {
    if (selectedWfhApprovals.value.has(wfhId)) {
        selectedWfhApprovals.value.delete(wfhId);
    } else {
        selectedWfhApprovals.value.add(wfhId);
    }
}

function selectAllWfhApprovals() {
    pendingWfhApprovals.value.forEach((item) => {
        selectedWfhApprovals.value.add(item.id);
    });
}

async function approveMultipleWfh() {
    if (selectedWfhApprovals.value.size === 0) {
        Swal.fire('Warning', 'Pilih minimal satu pengajuan WFH untuk di-approve', 'warning');
        return;
    }

    const result = await Swal.fire({
        title: 'Approve Multiple WFH?',
        text: `Apakah Anda yakin ingin approve ${selectedWfhApprovals.value.size} pengajuan WFH?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Approve',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#14b8a6',
    });

    if (!result.isConfirmed) return;

    try {
        Swal.fire({
            title: 'Processing...',
            text: 'Sedang memproses approval...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
        });

        const ids = Array.from(selectedWfhApprovals.value);
        const results = await Promise.all(
            ids.map((id) => axios.post(`/api/wfh-requests/${id}/approve`, { comments: '' }).catch((err) => ({ error: err, id })))
        );
        const success = results.filter((r) => !r.error).length;
        const failed = results.filter((r) => r.error).length;

        selectedWfhApprovals.value.clear();
        isSelectingWfhApprovals.value = false;
        await loadPendingWfhApprovals();

        if (failed === 0) {
            Swal.fire('Success', `${success} pengajuan WFH berhasil disetujui`, 'success');
        } else {
            Swal.fire('Partial Success', `${success} berhasil, ${failed} gagal`, 'warning');
        }
    } catch (error) {
        console.error('Error approving multiple WFH:', error);
        Swal.fire('Error', 'Gagal menyetujui WFH', 'error');
    }
}

async function approveWfh(wfhId) {
    try {
        const response = await axios.post(`/api/wfh-requests/${wfhId}/approve`, { comments: '' });
        if (response.data?.success) {
            Swal.fire('Success', response.data.message || 'Pengajuan WFH berhasil disetujui', 'success');
            showWfhApprovalModal.value = false;
            await loadPendingWfhApprovals();
        } else {
            Swal.fire('Error', response.data?.message || 'Gagal menyetujui WFH', 'error');
        }
    } catch (error) {
        console.error('Error approving WFH:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui WFH', 'error');
    }
}

function showRejectWfhModal(wfhId) {
    Swal.fire({
        title: 'Tolak Pengajuan WFH',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) return 'Alasan penolakan harus diisi!';
        },
    }).then(async (result) => {
        if (!result.isConfirmed) return;
        try {
            const response = await axios.post(`/api/wfh-requests/${wfhId}/reject`, {
                rejection_reason: result.value,
            });
            if (response.data?.success) {
                Swal.fire('Success', response.data.message || 'Pengajuan WFH berhasil ditolak', 'success');
                showWfhApprovalModal.value = false;
                await loadPendingWfhApprovals();
            } else {
                Swal.fire('Error', response.data?.message || 'Gagal menolak WFH', 'error');
            }
        } catch (error) {
            console.error('Error rejecting WFH:', error);
            Swal.fire('Error', error.response?.data?.message || 'Gagal menolak WFH', 'error');
        }
    });
}

function openAllWfhModal() {
    showAllWfhModal.value = true;
}

function formatWfhTime(value) {
    if (!value) return '-';
    return String(value).substring(0, 5);
}

async function showMarcommApprovalDetails(trackerId) {
    try {
        if (showAllMarcommModal.value) {
            showAllMarcommModal.value = false;
        }
        const response = await axios.get(`/api/marcomm-trackers/${trackerId}/approval-details`);
        if (response.data.success) {
            selectedMarcommApproval.value = response.data.tracker;
            showMarcommApprovalModal.value = true;
        } else {
            Swal.fire('Error', response.data.message || 'Gagal memuat detail Marcomm Tracker', 'error');
        }
    } catch (error) {
        console.error('Error loading Marcomm approval details:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal memuat detail Marcomm Tracker', 'error');
    }
}

async function approveMarcomm(trackerId) {
    try {
        const response = await axios.post(`/api/marcomm-trackers/${trackerId}/approve`, { notes: '' });
        if (response.data?.success) {
            Swal.fire('Success', response.data.message || 'Marcomm Tracker berhasil disetujui', 'success');
            showMarcommApprovalModal.value = false;
            await loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire('Error', response.data?.message || 'Gagal menyetujui Marcomm Tracker', 'error');
        }
    } catch (error) {
        console.error('Error approving Marcomm Tracker:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui Marcomm Tracker', 'error');
    }
}

function showRejectMarcommModal(trackerId) {
    Swal.fire({
        title: 'Tolak Marcomm Tracker',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) return 'Alasan penolakan harus diisi!';
        },
    }).then(async (result) => {
        if (!result.isConfirmed) return;
        try {
            const response = await axios.post(`/api/marcomm-trackers/${trackerId}/reject`, {
                rejection_reason: result.value,
            });
            if (response.data?.success) {
                Swal.fire('Success', response.data.message || 'Marcomm Tracker berhasil ditolak', 'success');
                showMarcommApprovalModal.value = false;
                await loadAllPendingApprovalsOptimized();
            } else {
                Swal.fire('Error', response.data?.message || 'Gagal menolak Marcomm Tracker', 'error');
            }
        } catch (error) {
            console.error('Error rejecting Marcomm Tracker:', error);
            Swal.fire('Error', error.response?.data?.message || 'Gagal menolak Marcomm Tracker', 'error');
        }
    });
}

function openAllMarcommModal() {
    showAllMarcommModal.value = true;
}

async function showContentPlanApprovalDetails(planId) {
    try {
        if (showAllContentPlanModal.value) {
            showAllContentPlanModal.value = false;
        }
        const response = await axios.get(`/api/content-plans/${planId}/approval-details`);
        if (response.data.success) {
            selectedContentPlanApproval.value = response.data.plan;
            showContentPlanApprovalModal.value = true;
        } else {
            Swal.fire('Error', response.data.message || 'Gagal memuat detail Tasking Plan', 'error');
        }
    } catch (error) {
        console.error('Error loading Tasking Plan approval details:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal memuat detail Tasking Plan', 'error');
    }
}

async function approveContentPlan(planId) {
    try {
        const response = await axios.post(`/api/content-plans/${planId}/approve`, { notes: '' });
        if (response.data?.success) {
            Swal.fire('Success', response.data.message || 'Tasking Plan berhasil disetujui', 'success');
            showContentPlanApprovalModal.value = false;
            await loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire('Error', response.data?.message || 'Gagal menyetujui Tasking Plan', 'error');
        }
    } catch (error) {
        console.error('Error approving Tasking Plan:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal menyetujui Tasking Plan', 'error');
    }
}

function showRejectContentPlanModal(planId) {
    Swal.fire({
        title: 'Tolak Tasking Plan',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        inputValidator: (value) => {
            if (!value) return 'Alasan penolakan harus diisi!';
        },
    }).then(async (result) => {
        if (!result.isConfirmed) return;
        try {
            const response = await axios.post(`/api/content-plans/${planId}/reject`, {
                rejection_reason: result.value,
            });
            if (response.data?.success) {
                Swal.fire('Success', response.data.message || 'Tasking Plan berhasil ditolak', 'success');
                showContentPlanApprovalModal.value = false;
                await loadAllPendingApprovalsOptimized();
            } else {
                Swal.fire('Error', response.data?.message || 'Gagal menolak Tasking Plan', 'error');
            }
        } catch (error) {
            console.error('Error rejecting Tasking Plan:', error);
            Swal.fire('Error', error.response?.data?.message || 'Gagal menolak Tasking Plan', 'error');
        }
    });
}

function openAllContentPlanModal() {
    showAllContentPlanModal.value = true;
}

function formatReoMoney(value) {
    if (value === null || value === undefined || value === '') return '-';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value));
}

async function showSalesLeadReoApprovalDetails(reoId) {
    try {
        if (showAllSalesLeadReoModal.value) {
            showAllSalesLeadReoModal.value = false;
        }
        const response = await axios.get(`/api/sales-lead-reos/${reoId}/approval-details`);
        if (response.data.success) {
            selectedSalesLeadReoApproval.value = response.data.reo;
            showSalesLeadReoApprovalModal.value = true;
        } else {
            Swal.fire('Error', response.data.message || 'Gagal memuat detail REO', 'error');
        }
    } catch (error) {
        console.error('Error loading REO approval details:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal memuat detail REO', 'error');
    }
}

async function approveSalesLeadReo(reoId) {
    try {
        const response = await axios.post(`/sales-lead-reos/${reoId}/approve`, { notes: '' });
        if (response.data?.success) {
            Swal.fire('Success', response.data.message || 'REO berhasil di-approve', 'success');
            showSalesLeadReoApprovalModal.value = false;
            await loadAllPendingApprovalsOptimized();
        } else {
            Swal.fire('Error', response.data?.message || 'Gagal approve REO', 'error');
        }
    } catch (error) {
        console.error('Error approving REO:', error);
        Swal.fire('Error', error.response?.data?.message || 'Gagal approve REO. Pastikan e-signature sudah disimpan.', 'error');
    }
}

function showRejectSalesLeadReoModal(reoId) {
    Swal.fire({
        title: 'Tolak REO',
        input: 'textarea',
        inputLabel: 'Alasan Penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
    }).then(async (result) => {
        if (!result.isConfirmed) return;
        try {
            const response = await axios.post(`/sales-lead-reos/${reoId}/reject`, {
                notes: result.value || '',
            });
            if (response.data?.success) {
                Swal.fire('Success', response.data.message || 'REO ditolak', 'success');
                showSalesLeadReoApprovalModal.value = false;
                await loadAllPendingApprovalsOptimized();
            } else {
                Swal.fire('Error', response.data?.message || 'Gagal menolak REO', 'error');
            }
        } catch (error) {
            console.error('Error rejecting REO:', error);
            Swal.fire('Error', error.response?.data?.message || 'Gagal menolak REO', 'error');
        }
    });
}

function openAllSalesLeadReoModal() {
    showAllSalesLeadReoModal.value = true;
}

onMounted(async () => {
    updateGreeting();
    setInterval(updateTime, 1000);
    fetchQuote();
    fetchWeather();
    
    // OPTIMASI: Coba load semua pending approvals dalam 1 API call
    // Jika berhasil, skip individual calls. Jika error, fallback ke individual calls.
    const optimizedLoaded = await loadAllPendingApprovalsOptimized();
    
    if (!optimizedLoaded) {
        // Fallback ke individual endpoints jika endpoint baru error
        console.log('⚠️ Using individual endpoints (fallback)');
        loadPendingApprovals();
        loadPendingPrApprovals();
        loadPendingWfhApprovals();
        loadPendingPoOpsApprovals();
        loadPendingCategoryCostApprovals();
        loadPendingStockAdjustmentApprovals();
        loadPendingWarehouseStockAdjustmentApprovals();
        loadPendingStockOpnameApprovals();
        loadPendingOutletTransferApprovals();
        loadPendingWarehouseStockOpnameApprovals();
        loadPendingMovementApprovals();
        loadCoachingApprovals();
        loadPendingCorrectionApprovals();
        loadPendingLostBreakageApprovals();
        loadPendingQa2CapApprovals();
        loadPendingAssetTransferApprovals();
        loadPendingAssetAdjustmentApprovals();
        loadPendingAssetServiceApprovals();
        loadPendingAssetDisposalApprovals();
        loadPendingAssetOwnerTransferApprovals();
    }
    
    // Load yang tidak termasuk di optimized endpoint
    loadLeaveNotifications();
    loadPendingHrdApprovals();
    loadLeaveApprovalSummary();
    // Optimized endpoint memotong banyak tipe ke 30 item — koreksi HRD harus full (periode queue).
    // HRD/superadmin: pastikan antrian cuti tahap atasan (personal) ikut ter-load penuh.
    if (canAccessHrdApprovals()) {
        loadPendingApprovals();
        loadPendingCorrectionApprovals();
    }
    loadJustAcademySchedules();
    // loadTrainingInvitations();
    // loadAvailableTrainings();
    loadActiveSanctions();
});

watch(locale, () => {
    updateGreeting();
    fetchWeather();
});
</script>

<template>
    <AppLayout>
        <Head title="Home" />
        <div :class="[
            'min-h-screen w-full transition-all duration-700 relative overflow-x-hidden',
            isNight ? 'bg-gradient-to-br from-slate-900 via-blue-900 to-indigo-900' : 'bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50'
        ]">
            <!-- Animasi bintang jika malam -->
            <div v-if="isNight" class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
                <div v-for="n in 50" :key="n" :style="{
                    left: Math.random()*100+'vw',
                    top: Math.random()*100+'vh',
                    width: '2px',
                    height: '2px',
                    background: 'white',
                    position: 'absolute',
                    borderRadius: '50%',
                    opacity: Math.random()
                }"></div>
            </div>
            
            <!-- Main Content Grid -->
            <div class="relative z-10 w-full min-h-screen flex flex-col overflow-x-hidden">
                <!-- Top Section: Welcome Card -->
                <div class="flex-shrink-0 mb-4 px-4 md:px-6 max-w-full">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border transition-all duration-500 animate-fade-in hover:shadow-3xl overflow-hidden"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        
                        <!-- Banner Section (Optional) -->
                        <div class="relative h-56 sm:h-64 md:h-72 lg:h-80 overflow-hidden">
                            <!-- Custom Banner or Default Gradient -->
                            <div v-if="user.banner" class="w-full h-full">
                                <img :src="user.banner ? `/storage/${user.banner}` : '/images/banner-default.jpg'" 
                                     alt="Banner" 
                                     class="w-full h-full object-cover"
                                     @error="handleBannerError" />
                            </div>
                            <div v-else 
                                 class="w-full h-full bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500">
                            </div>
                            
                            <!-- Banner Upload Button (Optional) -->
                            <button @click="uploadBanner" class="absolute top-3 right-3 bg-black/20 hover:bg-black/30 text-white p-2 rounded-full transition-all">
                                <i class="fa-solid fa-camera text-sm"></i>
                            </button>
                        </div>

                        <!-- Profile Header (Professional layout) -->
                        <div class="px-6 pb-6 w-full">
                            <div class="flex flex-col md:flex-row md:items-start md:gap-6">
                                <!-- Left: Avatar + Greeting -->
                                <div class="flex flex-col items-center text-center md:items-start md:text-left md:w-80 lg:w-96 flex-shrink-0">
                                    <div class="relative -mt-16 sm:-mt-20 md:-mt-24 mb-4">
                                        <!-- Avatar -->
                                        <div v-if="user.avatar" class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-2xl cursor-pointer hover:shadow-3xl transition-all hover:scale-105" @click="openImageModal(`/storage/${user.avatar}`)">
                                            <img :src="user.avatar ? `/storage/${user.avatar}` : '/images/avatar-default.png'" alt="Avatar" class="w-full h-full object-cover" />
                                        </div>
                                        <div v-else class="w-32 h-32 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-4xl font-bold border-4 border-white shadow-2xl">
                                            {{ getInitials(user.nama_lengkap) }}
                                        </div>
                                        
                                        <!-- Avatar Upload Button -->
                                        <button @click="uploadAvatar" class="absolute -bottom-2 right-2 bg-indigo-500 hover:bg-indigo-600 text-white p-2 rounded-full shadow-lg transition-all">
                                            <i class="fa-solid fa-camera text-sm"></i>
                                        </button>
                                    </div>

                                    <div class="w-full">
                                        <div class="text-xl sm:text-2xl md:text-3xl font-extrabold" :class="isNight ? 'text-white' : 'text-slate-800'">{{ greeting }},</div>
                                        <div class="text-base sm:text-lg md:text-xl font-bold" :class="isNight ? 'text-indigo-200' : 'text-indigo-700'">{{ user.nama_lengkap }}</div>

                                        <!-- Optional: quick badges for role -->
                                        <div class="mt-3 flex flex-wrap gap-2 justify-center md:justify-start">
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold border"
                                                :class="isNight ? 'bg-slate-700/60 text-slate-100 border-slate-600' : 'bg-slate-50 text-slate-700 border-slate-200'">
                                                {{ userJabatan }}
                                            </span>
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold border"
                                                :class="isNight ? 'bg-indigo-900/40 text-indigo-100 border-indigo-700/60' : 'bg-indigo-50 text-indigo-700 border-indigo-200'">
                                                {{ userLevel }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right: Info cards (full width) -->
                                <div class="w-full">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full">
                                        <!-- Outlet -->
                                        <div class="w-full p-4 rounded-xl border flex items-start gap-3"
                                            :class="isNight ? 'bg-slate-700/40 border-slate-600/60' : 'bg-white border-slate-200'">
                                            <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                                                :class="isNight ? 'bg-blue-900/30 text-blue-200' : 'bg-blue-50 text-blue-700'">
                                                <i class="fa-solid fa-store text-sm"></i>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-xs font-semibold tracking-wide uppercase" :class="isNight ? 'text-blue-200/80' : 'text-slate-500'">Outlet</div>
                                                <div class="text-sm font-semibold break-words" :class="isNight ? 'text-white' : 'text-slate-800'">{{ userOutlet }}</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Divisi -->
                                        <div class="w-full p-4 rounded-xl border flex items-start gap-3"
                                            :class="isNight ? 'bg-slate-700/40 border-slate-600/60' : 'bg-white border-slate-200'">
                                            <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                                                :class="isNight ? 'bg-green-900/30 text-green-200' : 'bg-green-50 text-green-700'">
                                                <i class="fa-solid fa-building text-sm"></i>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-xs font-semibold tracking-wide uppercase" :class="isNight ? 'text-green-200/80' : 'text-slate-500'">Divisi</div>
                                                <div class="text-sm font-semibold break-words" :class="isNight ? 'text-white' : 'text-slate-800'">{{ userDivisi }}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Quote (placed on right to avoid empty space) -->
                                    <div class="mt-3 p-4 rounded-xl border shadow-sm"
                                        :class="isNight ? 'bg-slate-700/40 text-white border-slate-600/60' : 'bg-white text-slate-800 border-slate-200'">
                                        <div class="flex items-center gap-2 mb-2">
                                            <i class="fa-solid fa-quote-left text-xs" :class="isNight ? 'text-indigo-200' : 'text-indigo-600'"></i>
                                            <span class="text-xs font-semibold tracking-wide uppercase" :class="isNight ? 'text-indigo-200/80' : 'text-slate-500'">
                                                {{ t('home.quote_of_the_day') }}
                                            </span>
                                        </div>
                                        <div v-if="loadingQuote" class="italic text-sm" :class="isNight ? 'text-slate-300' : 'text-slate-500'">
                                            {{ t('home.loading_quote') }}
                                        </div>
                                        <template v-else>
                                            <div class="italic text-sm md:text-base" :class="isNight ? 'text-slate-200' : 'text-slate-700'">
                                                "{{ quote.text }}"
                                            </div>
                                            <div class="mt-2 text-right font-semibold text-xs" :class="isNight ? 'text-indigo-200' : 'text-indigo-600'">
                                                - {{ quote.author }}
                                            </div>
                                        </template>
                                    </div>

                                    <!-- CVCC CAPA untuk regional yang di-tag -->
                                    <CvccRegionalCapaCard :is-night="isNight" compact />

                                    <!-- Training Plan — selalu terlihat di area profil -->
                                    <div class="mt-3">
                                        <JustAcademyHomeSchedulesCard
                                            :schedules="justAcademySchedules"
                                            :loading="loadingJustAcademySchedules"
                                            :is-night="isNight"
                                            compact
                                        />
                                    </div>

                                    <!-- Target kunjungan outlet (Regional Management) -->
                                    <RegionalVisitTargetCard :is-night="isNight" compact />
                                </div>
                            </div>
                            
                            <!-- Active Sanctions Badge -->
                            <div v-if="activeSanctions.length > 0" class="mt-4 p-4 rounded-xl border shadow-lg animate-fade-in"
                                :class="[
                                    isNight ? 'bg-red-900/80 text-white border-red-600' : 'bg-gradient-to-r from-red-50 to-orange-50 text-red-800 border-red-200'
                                ]">
                                <div class="flex items-center gap-2 mb-3">
                                    <i class="fa-solid fa-gavel text-lg" :class="isNight ? 'text-red-300' : 'text-red-600'"></i>
                                    <span class="font-semibold text-sm" :class="isNight ? 'text-red-300' : 'text-red-600'">Sanksi Aktif</span>
                                </div>
                                <div v-for="sanction in activeSanctions" :key="sanction.id" class="mb-3 last:mb-0">
                                    <div v-for="(action, index) in sanction.sanctions" :key="index" 
                                         class="p-3 rounded-lg border mb-2" 
                                         :class="isNight ? 'bg-red-800/50 border-red-700' : 'bg-white/80 border-red-200'"
                                         v-show="action && isSanctionActive(action)">
                                        <!-- Sanction Details -->
                                        <div class="space-y-2">
                                            <!-- Sanction Name -->
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-red-800'">
                                                    {{ action.name }}
                                                </div>
                                                <div class="text-xs px-2 py-1 rounded-full" 
                                                     :class="isNight ? 'bg-red-700 text-red-200' : 'bg-red-100 text-red-700'">
                                                    Aktif
                                                </div>
                                            </div>
                                            
                                            <!-- Violation Date -->
                                            <div class="text-xs" :class="isNight ? 'text-red-300' : 'text-red-600'">
                                                <span class="font-medium">Tanggal Pelanggaran:</span> {{ formatSanctionDate(sanction.violation_date) }}
                                            </div>
                                            
                                            <!-- Violation Location -->
                                            <div class="text-xs" :class="isNight ? 'text-red-300' : 'text-red-600'">
                                                <span class="font-medium">Tempat Terjadi Pelanggaran:</span> {{ sanction.location }}
                                            </div>
                                            
                                            <!-- Violation Details -->
                                            <div class="text-xs" :class="isNight ? 'text-red-300' : 'text-red-600'">
                                                <span class="font-medium">Detail Pelanggaran:</span> {{ sanction.violation_details }}
                                            </div>
                                            
                                            <!-- Effective Date -->
                                            <div class="text-xs" :class="isNight ? 'text-red-300' : 'text-red-600'">
                                                <span class="font-medium">Tanggal Berlaku:</span> {{ formatSanctionDate(action.effective_date) }}
                                            </div>
                                            
                                            <!-- End Date -->
                                            <div class="text-xs" :class="isNight ? 'text-red-300' : 'text-red-600'">
                                                <span class="font-medium">Tanggal Berakhir:</span> {{ formatSanctionDate(action.end_date) }}
                                            </div>
                                            
                                            <!-- Remarks -->
                                            <div v-if="action.remarks" class="text-xs" :class="isNight ? 'text-red-300' : 'text-red-600'">
                                                <span class="font-medium">Keterangan:</span> {{ action.remarks }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>


                <!-- Notifications Section - HRD selalu lihat ringkasan; kartu list jika ada notifikasi -->
                <div v-if="totalNotificationsCount > 0 || (canAccessHrdApprovals() && (leaveApprovalSummary || loadingLeaveApprovalSummary))" class="flex-shrink-0 mb-4 px-4 md:px-6 max-w-full">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-red-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    Notifikasi Izin/Cuti
                                </h3>
                            </div>
                            <div v-if="totalNotificationsCount > 0" class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ totalNotificationsCount }}
                            </div>
                        </div>

                        <!-- Ringkasan antrian company-wide (HRD / GM HR / superadmin) -->
                        <div v-if="canAccessHrdApprovals()" class="mb-3 space-y-2">
                            <div class="text-[11px] font-medium" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                Periode absen
                                <span class="font-semibold" :class="isNight ? 'text-slate-200' : 'text-slate-700'">
                                    {{ leaveApprovalSummary?.period?.label || '…' }}
                                </span>
                                <span v-if="leaveApprovalSummary?.period?.include_previous" class="opacity-70">
                                    (berjalan + periode sebelumnya)
                                </span>
                                <span v-else class="opacity-70">(26 bln lalu – 25 bln ini)</span>
                            </div>

                            <!-- Total per jenis -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div class="rounded-xl p-3 border"
                                    :class="isNight ? 'bg-indigo-950/40 border-indigo-700/40' : 'bg-indigo-50 border-indigo-100'">
                                    <div class="text-[11px] font-semibold uppercase tracking-wide"
                                        :class="isNight ? 'text-indigo-300' : 'text-indigo-700'">Izin / Cuti</div>
                                    <div class="mt-1 flex items-end justify-between gap-2">
                                        <div class="text-2xl font-bold leading-none" :class="isNight ? 'text-white' : 'text-slate-900'">
                                            {{ leaveApprovalSummary?.pending_leave_count ?? (loadingLeaveApprovalSummary ? '…' : 0) }}
                                        </div>
                                        <div class="text-[11px] text-right" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <div>{{ leaveApprovalSummary?.pending_supervisor_count ?? 0 }} atasan · {{ leaveApprovalSummary?.pending_hrd_count ?? 0 }} HRD</div>
                                            <div class="font-medium mt-0.5">{{ formatLeaveSummaryDateTime(leaveApprovalSummary?.pending_leave_oldest_at) }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="rounded-xl p-3 border"
                                    :class="isNight ? 'bg-orange-950/40 border-orange-700/40' : 'bg-orange-50 border-orange-100'">
                                    <div class="text-[11px] font-semibold uppercase tracking-wide"
                                        :class="isNight ? 'text-orange-300' : 'text-orange-700'">Koreksi Absensi</div>
                                    <div class="mt-1 flex items-end justify-between gap-2">
                                        <div class="text-2xl font-bold leading-none" :class="isNight ? 'text-white' : 'text-slate-900'">
                                            {{ leaveApprovalSummary?.pending_correction_count ?? (loadingLeaveApprovalSummary ? '…' : 0) }}
                                        </div>
                                        <div class="text-[11px] text-right" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <div>Paling lama</div>
                                            <div class="font-medium">{{ formatLeaveSummaryDateTime(leaveApprovalSummary?.pending_correction_oldest_at) }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="rounded-xl p-3 border"
                                    :class="isNight ? 'bg-slate-700/50 border-slate-500/40' : 'bg-slate-50 border-slate-200'">
                                    <div class="text-[11px] font-semibold uppercase tracking-wide"
                                        :class="isNight ? 'text-slate-300' : 'text-slate-600'">Total Semua</div>
                                    <div class="mt-1 flex items-end justify-between gap-2">
                                        <div class="text-2xl font-bold leading-none" :class="isNight ? 'text-white' : 'text-slate-900'">
                                            {{ leaveApprovalSummary?.pending_total_count ?? (loadingLeaveApprovalSummary ? '…' : 0) }}
                                        </div>
                                        <div class="text-[11px] text-right" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            izin/cuti + koreksi
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Detail tahap izin/cuti -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <button type="button"
                                    class="rounded-xl p-3 border text-left transition-all hover:scale-[1.01] hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-400"
                                    :class="isNight ? 'bg-blue-950/40 border-blue-700/40' : 'bg-blue-50 border-blue-100'"
                                    @click="openPendingSupervisorModal">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="text-[11px] font-semibold uppercase tracking-wide"
                                            :class="isNight ? 'text-blue-300' : 'text-blue-700'">Belum approve atasan</div>
                                        <div class="text-[10px] font-medium" :class="isNight ? 'text-blue-300/80' : 'text-blue-600'">
                                            Klik untuk detail <i class="fa-solid fa-chevron-right ml-0.5"></i>
                                        </div>
                                    </div>
                                    <div class="mt-1 flex items-end justify-between gap-2">
                                        <div class="text-2xl font-bold leading-none" :class="isNight ? 'text-white' : 'text-slate-900'">
                                            {{ leaveApprovalSummary?.pending_supervisor_count ?? (loadingLeaveApprovalSummary ? '…' : 0) }}
                                        </div>
                                        <div class="text-[11px] text-right" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <div>Paling lama</div>
                                            <div class="font-medium">{{ formatLeaveSummaryDateTime(leaveApprovalSummary?.pending_supervisor_oldest_at) }}</div>
                                        </div>
                                    </div>
                                </button>
                                <div class="rounded-xl p-3 border"
                                    :class="isNight ? 'bg-purple-950/40 border-purple-700/40' : 'bg-purple-50 border-purple-100'">
                                    <div class="text-[11px] font-semibold uppercase tracking-wide"
                                        :class="isNight ? 'text-purple-300' : 'text-purple-700'">Belum approve HRD</div>
                                    <div class="mt-1 flex items-end justify-between gap-2">
                                        <div class="text-2xl font-bold leading-none" :class="isNight ? 'text-white' : 'text-slate-900'">
                                            {{ leaveApprovalSummary?.pending_hrd_count ?? (loadingLeaveApprovalSummary ? '…' : 0) }}
                                        </div>
                                        <div class="text-[11px] text-right" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <div>Paling lama</div>
                                            <div class="font-medium">{{ formatLeaveSummaryDateTime(leaveApprovalSummary?.pending_hrd_oldest_at) }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-xl px-3 py-2 border text-xs flex flex-wrap items-center justify-between gap-2"
                                :class="isNight ? 'bg-emerald-950/30 border-emerald-700/40 text-emerald-200' : 'bg-emerald-50 border-emerald-100 text-emerald-800'">
                                <span class="font-medium">HRD terakhir approve (izin/cuti)</span>
                                <span class="font-semibold">{{ formatLeaveSummaryDateTime(leaveApprovalSummary?.last_hrd_approved_at) }}</span>
                            </div>
                        </div>

                        <div v-if="dashboardBulkRows.length && !(loadingApprovals || loadingNotifications || loadingHrdApprovals || loadingCorrectionApprovals)"
                            class="flex flex-wrap items-center justify-between gap-2 mb-3 px-0.5">
                            <label class="inline-flex items-center gap-2 text-xs sm:text-sm cursor-pointer select-none"
                                :class="isNight ? 'text-slate-200' : 'text-slate-700'">
                                <input type="checkbox" class="rounded border-gray-400"
                                    :checked="isDashboardBulkSelectAllChecked"
                                    :disabled="bulkUnifiedActionLoading"
                                    @change="toggleSelectAllDashboardBulk($event.target.checked)" />
                                Pilih semua di kartu
                            </label>
                            <div v-if="selectedDashboardBulkCount > 0" class="flex flex-wrap gap-2 items-center justify-end">
                                <button type="button" :disabled="bulkUnifiedActionLoading" @click="bulkApproveFromDashboard"
                                    class="text-xs px-2 py-1 rounded bg-green-600 text-white hover:bg-green-700 disabled:opacity-50">
                                    Setujui ({{ selectedDashboardBulkCount }})
                                </button>
                                <button type="button" :disabled="bulkUnifiedActionLoading" @click="bulkRejectFromDashboard"
                                    class="text-xs px-2 py-1 rounded bg-red-600 text-white hover:bg-red-700 disabled:opacity-50">
                                    Tolak ({{ selectedDashboardBulkCount }})
                                </button>
                                <button type="button" :disabled="bulkUnifiedActionLoading" @click="clearBulkDashboardSelection"
                                    class="text-xs px-2 py-1 rounded border"
                                    :class="isNight ? 'text-slate-200 border-slate-500 hover:bg-slate-700' : 'text-slate-600 border-gray-300 hover:bg-gray-50'">
                                    Batal pilih
                                </button>
                            </div>
                        </div>
                        
                        <div v-if="totalNotificationsCount > 0 && (loadingApprovals || loadingNotifications || loadingHrdApprovals || loadingCorrectionApprovals)" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else-if="totalNotificationsCount > 0" class="space-y-2">
                            <!-- Approval Requests (Supervisor) — hidden for HRD; use card "Belum approve atasan" -->
                            <div v-for="approval in queueSupervisorLeaveApprovals.slice(0, 2)" :key="'approval-' + approval.id"
                                class="p-3 rounded-lg transition-all duration-200 hover:scale-[1.02]"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-blue-50 hover:bg-blue-100'">
                                <div class="flex gap-2 items-start">
                                    <input type="checkbox" class="mt-1 rounded border-gray-400 flex-shrink-0"
                                        :checked="bulkSelectedDashboardKeys.has(unifiedApprovalStoreKey('leave', approval.id))"
                                        :disabled="bulkUnifiedActionLoading"
                                        @click.stop
                                        @change="toggleBulkDashboardKey(unifiedApprovalStoreKey('leave', approval.id), $event.target.checked)" />
                                    <div class="flex-1 min-w-0 cursor-pointer" @click="showApprovalDetails(approval.id)">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex-1">
                                                <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                    {{ approval.user.nama_lengkap }}
                                                </div>
                                                <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                    {{ approval.leave_type.name }} • {{ approval.duration_text }}
                                                </div>
                                                <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                    {{ new Date(approval.date_from).toLocaleDateString('id-ID') }} - {{ new Date(approval.date_to).toLocaleDateString('id-ID') }}
                                                </div>
                                            </div>
                                            <div class="text-xs text-blue-500 font-medium flex-shrink-0">
                                                <i class="fa fa-user-check mr-1"></i>{{ approval.approver_name || 'Approval' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- HRD Approval Requests -->
                            <div v-for="approval in pendingHrdApprovals.slice(0, 2)" :key="'hrd-approval-' + approval.id"
                                class="p-3 rounded-lg transition-all duration-200 hover:scale-[1.02]"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-purple-50 hover:bg-purple-100'">
                                <div class="flex gap-2 items-start">
                                    <input type="checkbox" class="mt-1 rounded border-gray-400 flex-shrink-0"
                                        :checked="bulkSelectedDashboardKeys.has(unifiedApprovalStoreKey('hrd_leave', approval.id))"
                                        :disabled="bulkUnifiedActionLoading"
                                        @click.stop
                                        @change="toggleBulkDashboardKey(unifiedApprovalStoreKey('hrd_leave', approval.id), $event.target.checked)" />
                                    <div class="flex-1 min-w-0 cursor-pointer" @click="showApprovalDetails(approval.id)">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex-1">
                                                <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                    {{ approval.user.nama_lengkap }}
                                                </div>
                                                <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                    {{ approval.leave_type.name }} • {{ approval.duration_text }} • HRD Approval
                                                </div>
                                                <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                    {{ new Date(approval.date_from).toLocaleDateString('id-ID') }} - {{ new Date(approval.date_to).toLocaleDateString('id-ID') }}
                                                </div>
                                            </div>
                                            <div class="text-xs text-purple-500 font-medium flex-shrink-0">
                                                <i class="fa fa-user-check mr-1"></i>{{ approval.approver_name || 'HRD' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Correction Approval Requests -->
                            <div v-for="approval in pendingCorrectionApprovals.slice(0, 2)" :key="'correction-approval-' + approval.id"
                                class="p-3 rounded-lg transition-all duration-200"
                                :class="isNight ? 'bg-slate-700/50' : 'bg-orange-50'">
                                <div class="flex gap-2 items-start mb-2">
                                    <input type="checkbox" class="mt-1 rounded border-gray-400 flex-shrink-0"
                                        :checked="bulkSelectedDashboardKeys.has(unifiedApprovalStoreKey('correction', approval.id))"
                                        :disabled="bulkUnifiedActionLoading"
                                        @click.stop
                                        @change="toggleBulkDashboardKey(unifiedApprovalStoreKey('correction', approval.id), $event.target.checked)" />
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2 mb-2">
                                            <div class="flex-1">
                                                <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                    {{ approval.employee_name }}
                                                </div>
                                                <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                    {{ approval.type === 'schedule' ? 'Working schedule correction' : approval.type === 'attendance' ? 'Working time correction' : 'No fingerprint in/out correction' }} • {{ approval.nama_outlet }}
                                                </div>
                                                <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                    {{ new Date(approval.tanggal).toLocaleDateString('id-ID') }} • {{ formatCorrectionValue(approval) }}
                                                </div>
                                                <div v-if="approval.reason" class="mt-2 p-2 bg-blue-50 rounded text-xs border-l-4 border-blue-400">
                                                    <div class="font-medium mb-1 text-blue-700">Alasan Koreksi:</div>
                                                    <div class="text-xs text-blue-600">{{ approval.reason }}</div>
                                                </div>
                                            </div>
                                            <div class="text-xs text-orange-500 font-medium flex-shrink-0">
                                                <div><i class="fa fa-user-check mr-1"></i>{{ approval.approver_name || 'HRD' }}</div>
                                                <div class="mt-1 text-[10px] uppercase tracking-wide" :class="approval.approval_stage === 'supervisor' ? 'text-blue-500' : 'text-purple-500'">
                                                    {{ approval.approval_stage_label || (approval.approval_stage === 'supervisor' ? 'Menunggu Atasan' : 'Menunggu HRD') }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="button" @click.stop="approveCorrection(approval.id)"
                                                :disabled="bulkUnifiedActionLoading"
                                                class="flex-1 text-xs bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600 transition-colors disabled:opacity-50">
                                                <i class="fa-solid fa-check mr-1"></i>Setujui
                                            </button>
                                            <button type="button" @click.stop="rejectCorrection(approval.id)"
                                                :disabled="bulkUnifiedActionLoading"
                                                class="flex-1 text-xs bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600 transition-colors disabled:opacity-50">
                                                <i class="fa-solid fa-times mr-1"></i>Tolak
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <!-- Leave Notifications -->
                            <div v-for="notification in dashboardLeaveNotifPendingList.slice(0, 2)" :key="'notification-' + notification.id"
                                @click="handleNotificationClick(notification)"
                                class="p-3 rounded-lg transition-all duration-200"
                                :class="[
                                    isNight ? 'bg-slate-700/50' : 'bg-green-50',
                                    notification.type === 'leave_approved' ? (isNight ? 'border-l-4 border-green-500' : 'border-l-4 border-green-500') :
                                    notification.type === 'leave_rejected' ? (isNight ? 'border-l-4 border-red-500' : 'border-l-4 border-red-500') :
                                    notification.type === 'leave_hrd_approval_request' ? (isNight ? 'border-l-4 border-purple-500' : 'border-l-4 border-purple-500') :
                                    (isNight ? 'border-l-4 border-yellow-500' : 'border-l-4 border-yellow-500')
                                ]">
                                <div class="flex items-start gap-2">
                                    <div class="flex-shrink-0 mt-1">
                                        <div v-if="notification.type === 'leave_approved'" class="w-2 h-2 rounded-full bg-green-500"></div>
                                        <div v-else-if="notification.type === 'leave_rejected'" class="w-2 h-2 rounded-full bg-red-500"></div>
                                        <div v-else-if="notification.type === 'leave_hrd_approval_request'" class="w-2 h-2 rounded-full bg-purple-500"></div>
                                        <div v-else class="w-2 h-2 rounded-full bg-yellow-500"></div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="text-xs font-medium" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ notification.type === 'leave_approved' ? 'Izin Disetujui' : 
                                               notification.type === 'leave_rejected' ? 'Izin Ditolak' : 
                                               notification.type === 'leave_hrd_approval_request' ? 'Butuh Persetujuan HRD' : 
                                               'Notifikasi Izin' }}
                                        </div>
                                        <div class="text-xs mt-1" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ notification.message }}
                                        </div>
                                        <div class="text-xs mt-1" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ new Date(notification.created_at).toLocaleString('id-ID') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="dashboardOverflowMoreCount > 0" class="text-center pt-2">
                                <button type="button" @click="showAllApprovals" class="text-sm text-blue-500 hover:text-blue-700 font-medium">
                                    Lihat {{ dashboardOverflowMoreCount }} lainnya…
                                </button>
                            </div>
                            
                            <!-- Tombol untuk melihat semua approval yang pending di akun ini -->
                            <div v-if="myActionableApprovalCount > 0" class="text-center pt-2">
                                <button @click="showAllApprovals" class="text-sm bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition-colors">
                                    <i class="fa-solid fa-list-check mr-1"></i>
                                    Lihat Antrian Saya ({{ myActionableApprovalCount }})
                                </button>
                                <div class="text-[11px] mt-1" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                    {{ queueSupervisorLeaveApprovals.length }} atasan · {{ pendingHrdApprovals.length }} HRD · {{ pendingCorrectionApprovals.length }} koreksi
                                </div>
                                <div v-if="canAccessHrdApprovals() && leaveApprovalSummary && pendingCorrectionApprovals.length !== (leaveApprovalSummary.pending_correction_count || 0)"
                                    class="text-[11px] mt-0.5" :class="isNight ? 'text-amber-300' : 'text-amber-700'">
                                    Ringkasan perusahaan: {{ leaveApprovalSummary.pending_correction_count }} koreksi (sedang memuat daftar penuh…)
                                </div>
                            </div>
                            
                        </div>
                    </div>
                </div>

                <!-- Personal Movement Approval Section -->
                <div v-if="pendingMovementApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-person-walking-arrow-right mr-2 text-emerald-500"></i>
                                    Personal Movement Approval
                                </h3>
                            </div>
                            <div class="bg-emerald-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ pendingMovementApprovals.length }}
                            </div>
                        </div>

                        <div v-if="loadingMovementApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-emerald-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div v-for="mv in pendingMovementApprovals.slice(0, 3)" :key="'pm-approval-' + mv.id"
                                 @click="openMovementApproval(mv)"
                                 class="p-3 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                                 :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-emerald-50 hover:bg-emerald-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1 min-w-0">
                                        <div class="font-semibold text-sm truncate" :class="isNight ? 'text-white' : 'text-slate-800'">Personal Movement</div>
                                        <div class="text-xs truncate" :class="isNight ? 'text-slate-300' : 'text-slate-600'">{{ mv.employee_name }} — {{ (mv.employment_type || '').replaceAll('_', ' ') }}</div>
                                        <div v-if="movementCreatedByName(mv) !== '-'" class="text-[11px] truncate mt-0.5" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            Dibuat oleh: {{ movementCreatedByName(mv) }}
                                            <span v-if="movementCreatedByDivision(mv)"> ({{ movementCreatedByDivision(mv) }})</span>
                                        </div>
                                    </div>
                                    <div class="text-xs text-emerald-600 font-medium whitespace-nowrap ml-2">
                                        <i class="fa fa-user-check mr-1"></i>{{ mv.approver_name || 'Approval' }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="pendingMovementApprovals.length > 3" class="text-center pt-2">
                                <button @click="showAllMovementApprovalsModal = true" class="text-sm text-emerald-600 hover:text-emerald-700 font-medium">
                                    Lihat {{ pendingMovementApprovals.length - 3 }} Personal Movement lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Coaching Approval Section -->
                <div v-if="pendingCoachingApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-clipboard-check text-lg" :class="isNight ? 'text-blue-400' : 'text-blue-600'"></i>
                                <h3 class="text-lg font-semibold" :class="isNight ? 'text-white' : 'text-slate-800'">Coaching Menunggu Persetujuan</h3>
                            </div>
                            <div class="text-sm px-2 py-1 rounded-full" 
                                 :class="isNight ? 'bg-blue-700 text-blue-200' : 'bg-blue-100 text-blue-800'">
                                {{ pendingCoachingApprovals.length }} item
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <div v-for="approval in pendingCoachingApprovals.slice(0, 3)" :key="approval.id" 
                                 class="p-3 rounded-lg border transition-all duration-200"
                                 :class="isNight ? 'bg-slate-700/50 border-slate-600' : 'bg-blue-50 border-blue-200'">
                                <div class="flex items-start gap-3">
                                    <div class="flex-shrink-0 mt-1">
                                        <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="font-medium text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                {{ approval.employee_name }}
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <div class="text-xs px-2 py-1 rounded-full" 
                                                     :class="isNight ? 'bg-blue-700 text-blue-200' : 'bg-blue-100 text-blue-800'">
                                                    Level {{ approval.approval_level }}
                                                </div>
                                                <div class="text-xs text-blue-500 font-medium">
                                                    <i class="fa fa-user-check mr-1"></i>{{ approval.approver_name || 'Approval' }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-xs space-y-1 mb-3" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <div class="flex justify-between">
                                                <span>Tanggal Pelanggaran:</span>
                                                <span>{{ formatSanctionDate(approval.violation_date) }}</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span>Supervisor:</span>
                                                <span>{{ approval.supervisor_name }}</span>
                                            </div>
                                        </div>
                                        <!-- Tampilkan sanksi agar approver mengetahui tindakan yang akan disetujui. -->
                                        <div class="text-xs mb-3 p-2 rounded border"
                                             :class="isNight ? 'bg-orange-900/30 border-orange-700 text-orange-100' : 'bg-orange-50 border-orange-200 text-orange-800'">
                                            <span class="font-semibold">Tindakan Disipliner:</span>
                                            <template v-if="coachingDisciplinaryActions(approval).length > 0">
                                                <div v-for="(action, index) in coachingDisciplinaryActions(approval)" :key="index" class="mt-1">
                                                    <span class="font-semibold">{{ action.name }}</span>
                                                    <span v-if="action.effective_date || action.end_date" class="ml-1">
                                                        ({{ formatSanctionDate(action.effective_date) }} s/d {{ formatSanctionDate(action.end_date) }})
                                                    </span>
                                                    <div v-if="action.remarks" class="mt-1">Keterangan: {{ action.remarks }}</div>
                                                </div>
                                            </template>
                                            <span v-else class="ml-1">Tidak ada</span>
                                        </div>
                                        <div class="text-xs mb-3" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <span class="font-medium">Detail:</span>
                                            <div class="mt-1">{{ approval.violation_details }}</div>
                                        </div>
                                        <div class="flex gap-2">
                                            <button @click="approveCoaching(approval.coaching_id, approval.id)"
                                                    class="px-3 py-1 text-xs rounded-full bg-green-500 hover:bg-green-600 text-white transition-colors">
                                                <i class="fa-solid fa-check mr-1"></i>Setujui
                                            </button>
                                            <button @click="rejectCoaching(approval.coaching_id, approval.id)"
                                                    class="px-3 py-1 text-xs rounded-full bg-red-500 hover:bg-red-600 text-white transition-colors">
                                                <i class="fa-solid fa-times mr-1"></i>Tolak
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="pendingCoachingApprovals.length > 3" class="text-center pt-2">
                                <button type="button" @click="openAllCoachingApprovalsModal" class="text-sm text-blue-500 hover:text-blue-700 font-medium">
                                    Lihat {{ pendingCoachingApprovals.length - 3 }} coaching lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal seluruh approval coaching tetap terbuka setelah memproses sebagian item. -->
                <Teleport to="body">
                    <div v-if="showAllCoachingApprovalsModal"
                         class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[60]"
                         role="dialog" aria-modal="true" aria-label="Semua Coaching Menunggu Persetujuan"
                         @click.self="showAllCoachingApprovalsModal = false"
                         @keydown.esc="showAllCoachingApprovalsModal = false">
                        <div class="rounded-lg p-4 sm:p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto"
                             :class="isNight ? 'bg-slate-800 text-white' : 'bg-white text-slate-800'">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-medium">
                                    <i class="fa-solid fa-clipboard-check mr-2 text-blue-500"></i>
                                    Semua Coaching Menunggu Persetujuan
                                </h3>
                                <button type="button" aria-label="Tutup" @click="showAllCoachingApprovalsModal = false"
                                        class="text-gray-400 hover:text-gray-600">
                                    <i class="fa-solid fa-times text-xl"></i>
                                </button>
                            </div>

                            <div class="mb-4 p-4 rounded-lg" :class="isNight ? 'bg-slate-700' : 'bg-gray-50'">
                                <label for="coaching-approval-search" class="block text-xs font-medium mb-1">Cari</label>
                                <input id="coaching-approval-search" v-model="coachingSearchQuery" type="text"
                                       placeholder="Nama karyawan, supervisor, pelanggaran, atau tindakan disipliner"
                                       class="w-full px-3 py-2 border rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                       :class="isNight ? 'bg-slate-600 border-slate-500 text-white' : 'bg-white border-gray-300 text-gray-900'" />
                            </div>

                            <div v-if="loadingCoachingApprovals" class="text-sm mb-3" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                Memuat data coaching...
                            </div>

                            <div v-if="filteredCoachingApprovals.length === 0" class="text-center py-10">
                                <p :class="isNight ? 'text-slate-300' : 'text-gray-600'">
                                    {{ pendingCoachingApprovals.length === 0 ? 'Tidak ada Coaching pending' : 'Tidak ada Coaching yang sesuai dengan pencarian' }}
                                </p>
                            </div>
                            <div v-else class="space-y-3">
                                <div class="text-sm mb-1" :class="isNight ? 'text-slate-300' : 'text-gray-600'">
                                    Menampilkan {{ filteredCoachingApprovals.length }} dari {{ pendingCoachingApprovals.length }} Coaching
                                </div>
                                <div v-for="approval in filteredCoachingApprovals" :key="'all-coaching-' + approval.id"
                                     class="p-3 rounded-lg border"
                                     :class="isNight ? 'bg-slate-700/50 border-slate-600' : 'bg-blue-50 border-blue-200'">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <div class="font-medium text-sm">{{ approval.employee_name }}</div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs px-2 py-1 rounded-full"
                                                  :class="isNight ? 'bg-blue-700 text-blue-200' : 'bg-blue-100 text-blue-800'">
                                                Level {{ approval.approval_level }}
                                            </span>
                                            <span class="text-xs text-blue-500 font-medium">
                                                <i class="fa fa-user-check mr-1"></i>{{ approval.approver_name || 'Approval' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-xs space-y-1 mb-3" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                        <div class="flex justify-between gap-2">
                                            <span>Tanggal Pelanggaran:</span>
                                            <span>{{ formatSanctionDate(approval.violation_date) }}</span>
                                        </div>
                                        <div class="flex justify-between gap-2">
                                            <span>Supervisor:</span>
                                            <span>{{ approval.supervisor_name }}</span>
                                        </div>
                                    </div>
                                    <div class="text-xs mb-3 p-2 rounded border"
                                         :class="isNight ? 'bg-orange-900/30 border-orange-700 text-orange-100' : 'bg-orange-50 border-orange-200 text-orange-800'">
                                        <span class="font-semibold">Tindakan Disipliner:</span>
                                        <template v-if="coachingDisciplinaryActions(approval).length > 0">
                                            <div v-for="(action, index) in coachingDisciplinaryActions(approval)" :key="index" class="mt-1">
                                                <span class="font-semibold">{{ action.name }}</span>
                                                <span v-if="action.effective_date || action.end_date" class="ml-1">
                                                    ({{ formatSanctionDate(action.effective_date) }} s/d {{ formatSanctionDate(action.end_date) }})
                                                </span>
                                                <div v-if="action.remarks" class="mt-1">Keterangan: {{ action.remarks }}</div>
                                            </div>
                                        </template>
                                        <span v-else class="ml-1">Tidak ada</span>
                                    </div>
                                    <div class="text-xs mb-3 whitespace-pre-line break-words" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                        <span class="font-medium">Detail:</span>
                                        <div class="mt-1">{{ approval.violation_details }}</div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" @click="approveCoaching(approval.coaching_id, approval.id)"
                                                class="px-3 py-1 text-xs rounded-full bg-green-500 hover:bg-green-600 text-white transition-colors">
                                            <i class="fa-solid fa-check mr-1"></i>Setujui
                                        </button>
                                        <button type="button" @click="rejectCoaching(approval.coaching_id, approval.id)"
                                                class="px-3 py-1 text-xs rounded-full bg-red-500 hover:bg-red-600 text-white transition-colors">
                                            <i class="fa-solid fa-times mr-1"></i>Tolak
                                        </button>
                                        <a :href="`/coaching/${approval.coaching_id}`" target="_blank" rel="noopener"
                                           class="ml-auto text-xs text-blue-500 hover:text-blue-700 font-medium">
                                            Lihat Detail
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end mt-6 pt-4 border-t" :class="isNight ? 'border-slate-600' : 'border-gray-200'">
                                <button type="button" @click="showAllCoachingApprovalsModal = false"
                                        class="px-4 py-2 border rounded-md transition-colors"
                                        :class="isNight ? 'text-slate-300 border-slate-600 hover:bg-slate-700' : 'text-gray-600 border-gray-300 hover:bg-gray-50'">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                </Teleport>

                <!-- Purchase Requisition Approval Section -->
                <div v-if="prApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-green-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-shopping-cart mr-2 text-green-500"></i>
                                    Purchase Requisition Approval
                                </h3>
                            </div>
                            <div class="flex items-center gap-2">
                                <button 
                                    v-if="!isSelectingPrApprovals"
                                    @click.stop="isSelectingPrApprovals = true"
                                    class="text-xs bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600 transition"
                                >
                                    <i class="fa fa-check-square mr-1"></i>Multi Approve
                                </button>
                                <button 
                                    v-else
                                    @click.stop="isSelectingPrApprovals = false; selectedPrApprovals.clear()"
                                    class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600 transition"
                                >
                                    <i class="fa fa-times mr-1"></i>Cancel
                                </button>
                                <div class="bg-green-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                    {{ prApprovalCount }}
                                </div>
                            </div>
                        </div>
                        
                        <!-- Multi-approve actions -->
                        <div v-if="isSelectingPrApprovals && selectedPrApprovals.size > 0" class="mb-3 p-2 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-between">
                            <span class="text-sm font-medium text-green-800 dark:text-green-200">
                                {{ selectedPrApprovals.size }} item dipilih
                            </span>
                            <div class="flex gap-2">
                                <button 
                                    @click="selectAllPrApprovals"
                                    class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                                >
                                    <i class="fa fa-check-double mr-1"></i>Select All
                                </button>
                                <button 
                                    @click="approveMultiplePr"
                                    class="text-xs bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700 transition"
                                >
                                    <i class="fa fa-check mr-1"></i>Approve Selected
                                </button>
                            </div>
                        </div>
                        
                        <div v-if="loadingPrApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-green-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <!-- Purchase Requisition Approvals -->
                            <div v-for="pr in pendingPrApprovals.slice(0, 3)" :key="'pr-approval-' + pr.id"
                                @click="isSelectingPrApprovals ? togglePrApprovalSelection(pr.id) : showPrApprovalDetails(pr.id)"
                                class="p-3 rounded-lg transition-all duration-200"
                                :class="[
                                    isSelectingPrApprovals ? 'cursor-default' : 'cursor-pointer hover:scale-105',
                                    isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-green-50 hover:bg-green-100',
                                    selectedPrApprovals.has(pr.id) ? 'ring-2 ring-green-500' : ''
                                ]">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 flex-1">
                                        <input 
                                            v-if="isSelectingPrApprovals"
                                            type="checkbox"
                                            :checked="selectedPrApprovals.has(pr.id)"
                                            @click.stop="togglePrApprovalSelection(pr.id)"
                                            class="w-4 h-4 text-green-600 rounded focus:ring-green-500"
                                        />
                                        <div class="flex-1">
                                            <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                {{ pr.pr_number }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                {{ pr.title }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                {{ pr.division?.nama_divisi }} • Rp {{ new Intl.NumberFormat('id-ID').format(pr.amount) }}
                                            </div>
                                            <div v-if="pr.outlet?.nama_outlet" class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                <i class="fa fa-map-marker-alt mr-1 text-blue-500"></i>{{ pr.outlet.nama_outlet }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <!-- Comment Icon with Badge -->
                                        <button
                                            @click.stop="showPrApprovalDetails(pr.id)"
                                            class="relative text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors"
                                            title="Comments"
                                        >
                                            <i class="fas fa-comment text-sm"></i>
                                            <span v-if="pr.unread_comments_count > 0" class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold rounded-full h-4 w-4 flex items-center justify-center min-w-[1rem]">
                                                {{ pr.unread_comments_count > 99 ? '99+' : pr.unread_comments_count }}
                                            </span>
                                        </button>
                                    <div class="text-xs text-green-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ pr.approver_name || 'PR Approval' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Show more button if there are more than 3 PRs -->
                            <div v-if="pendingPrApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllPrModal" class="text-sm text-green-500 hover:text-green-700 font-medium">
                                    Lihat {{ pendingPrApprovals.length - 3 }} PR lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- WFH Request Approval Section -->
                <div v-if="wfhApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-teal-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa-solid fa-house-laptop mr-2 text-teal-500"></i>
                                    WFH Approval
                                </h3>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    v-if="!isSelectingWfhApprovals"
                                    @click.stop="isSelectingWfhApprovals = true"
                                    class="text-xs bg-teal-500 text-white px-2 py-1 rounded hover:bg-teal-600 transition"
                                >
                                    <i class="fa fa-check-square mr-1"></i>Multi Approve
                                </button>
                                <button
                                    v-else
                                    @click.stop="isSelectingWfhApprovals = false; selectedWfhApprovals.clear()"
                                    class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600 transition"
                                >
                                    <i class="fa fa-times mr-1"></i>Cancel
                                </button>
                                <div class="bg-teal-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                    {{ wfhApprovalCount }}
                                </div>
                            </div>
                        </div>

                        <div v-if="isSelectingWfhApprovals && selectedWfhApprovals.size > 0" class="mb-3 p-2 bg-teal-100 dark:bg-teal-900/30 rounded-lg flex items-center justify-between">
                            <span class="text-sm font-medium text-teal-800 dark:text-teal-200">
                                {{ selectedWfhApprovals.size }} item dipilih
                            </span>
                            <div class="flex gap-2">
                                <button
                                    @click="selectAllWfhApprovals"
                                    class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                                >
                                    <i class="fa fa-check-double mr-1"></i>Select All
                                </button>
                                <button
                                    @click="approveMultipleWfh"
                                    class="text-xs bg-teal-600 text-white px-2 py-1 rounded hover:bg-teal-700 transition"
                                >
                                    <i class="fa fa-check mr-1"></i>Approve Selected
                                </button>
                            </div>
                        </div>

                        <div v-if="loadingWfhApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-teal-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="wfh in pendingWfhApprovals.slice(0, 3)"
                                :key="'wfh-approval-' + wfh.id"
                                @click="isSelectingWfhApprovals ? toggleWfhApprovalSelection(wfh.id) : showWfhApprovalDetails(wfh.id)"
                                class="p-3 rounded-lg transition-all duration-200"
                                :class="[
                                    isSelectingWfhApprovals ? 'cursor-default' : 'cursor-pointer hover:scale-105',
                                    isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-teal-50 hover:bg-teal-100',
                                    selectedWfhApprovals.has(wfh.id) ? 'ring-2 ring-teal-500' : ''
                                ]"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 flex-1">
                                        <input
                                            v-if="isSelectingWfhApprovals"
                                            type="checkbox"
                                            :checked="selectedWfhApprovals.has(wfh.id)"
                                            @click.stop="toggleWfhApprovalSelection(wfh.id)"
                                            class="w-4 h-4 text-teal-600 rounded focus:ring-teal-500"
                                        />
                                        <div class="flex-1">
                                            <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                {{ wfh.number }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                {{ wfh.user?.nama_lengkap || wfh.creator?.nama_lengkap || '-' }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                <i class="fa fa-calendar mr-1 text-teal-500"></i>
                                                {{ formatDate(wfh.wfh_date) }}
                                                · {{ wfh.shift_name || '-' }}
                                                ({{ formatWfhTime(wfh.time_start) }} – {{ formatWfhTime(wfh.time_end) }})
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-xs text-teal-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ wfh.approver_name || 'WFH Approval' }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="pendingWfhApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllWfhModal" class="text-sm text-teal-500 hover:text-teal-700 font-medium">
                                    Lihat {{ pendingWfhApprovals.length - 3 }} WFH lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Restaurant Event Order (REO) Approval Section -->
                <div v-if="salesLeadReoApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa-solid fa-file-signature mr-2 text-amber-500"></i>
                                    Restaurant Event Order Approval
                                </h3>
                            </div>
                            <div class="bg-amber-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ salesLeadReoApprovalCount }}
                            </div>
                        </div>

                        <div v-if="loadingSalesLeadReoApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-amber-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="reo in pendingSalesLeadReoApprovals.slice(0, 3)"
                                :key="'sales-lead-reo-approval-' + reo.id"
                                @click="showSalesLeadReoApprovalDetails(reo.id)"
                                class="p-3 rounded-lg transition-all duration-200 cursor-pointer hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-amber-50 hover:bg-amber-100'"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex-1 min-w-0">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ reo.number }}
                                        </div>
                                        <div class="text-xs truncate" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ reo.company_name }} · {{ reo.sales_lead?.type_of_event || '-' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1 text-amber-500"></i>{{ reo.sales_person_name || reo.sales_person?.nama_lengkap || '-' }}
                                            · <i class="fa fa-map-marker-alt mr-1 text-amber-500"></i>{{ reo.sales_lead?.outlet?.nama_outlet || reo.venue_setup || '-' }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-amber-600 font-medium whitespace-nowrap">
                                        <i class="fa fa-user-check mr-1"></i>{{ reo.approver_name || `Level ${reo.approval_level || 1}` }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="pendingSalesLeadReoApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllSalesLeadReoModal" class="text-sm text-amber-600 hover:text-amber-800 font-medium">
                                    Lihat {{ pendingSalesLeadReoApprovals.length - 3 }} REO lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tasking Plan Approval Section -->
                <div v-if="contentPlanApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-violet-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa-solid fa-calendar-days mr-2 text-violet-500"></i>
                                    Tasking Plan Approval
                                </h3>
                            </div>
                            <div class="bg-violet-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ contentPlanApprovalCount }}
                            </div>
                        </div>

                        <div v-if="loadingContentPlanApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-violet-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="cp in pendingContentPlanApprovals.slice(0, 3)"
                                :key="'content-plan-approval-' + cp.id"
                                @click="showContentPlanApprovalDetails(cp.id)"
                                class="p-3 rounded-lg transition-all duration-200 cursor-pointer hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-violet-50 hover:bg-violet-100'"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex-1 min-w-0">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ cp.number }}
                                        </div>
                                        <div class="text-xs truncate" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ cp.brand?.brand || '-' }} · {{ cp.platform || '-' }} · {{ cp.pillar || '-' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1 text-violet-500"></i>{{ cp.pic?.nama_lengkap || '-' }}
                                            · <i class="fa fa-calendar mr-1 text-violet-500"></i>{{ formatDate(cp.deadline_content || cp.date_post) }}
                                            · {{ cp.priority_label || cp.priority || '-' }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-violet-500 font-medium whitespace-nowrap">
                                        <i class="fa fa-user-check mr-1"></i>{{ cp.approver_name || `Level ${cp.approval_level || 1}` }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="pendingContentPlanApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllContentPlanModal" class="text-sm text-violet-500 hover:text-violet-700 font-medium">
                                    Lihat {{ pendingContentPlanApprovals.length - 3 }} plan lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Marcomm Tracker Approval Section -->
                <div v-if="marcommApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-pink-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa-solid fa-bullhorn mr-2 text-pink-500"></i>
                                    Marcomm Tracker Approval
                                </h3>
                            </div>
                            <div class="bg-pink-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ marcommApprovalCount }}
                            </div>
                        </div>

                        <div v-if="loadingMarcommApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-pink-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="mt in pendingMarcommApprovals.slice(0, 3)"
                                :key="'marcomm-approval-' + mt.id"
                                @click="showMarcommApprovalDetails(mt.id)"
                                class="p-3 rounded-lg transition-all duration-200 cursor-pointer hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-pink-50 hover:bg-pink-100'"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ mt.number }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ mt.job_category }} · {{ mt.pic?.nama_lengkap || '-' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-calendar mr-1 text-pink-500"></i>
                                            Due {{ formatDate(mt.due_date) }}
                                            · {{ mt.job_status_label || mt.job_status }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-pink-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ mt.approver_name || 'Marcomm Approval' }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="pendingMarcommApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllMarcommModal" class="text-sm text-pink-500 hover:text-pink-700 font-medium">
                                    Lihat {{ pendingMarcommApprovals.length - 3 }} tracker lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Purchase Order Ops Approval Section -->
                <div v-if="poOpsApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-orange-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-file-invoice mr-2 text-orange-500"></i>
                                    Purchase Order Ops Approval
                                </h3>
                            </div>
                            <div class="flex items-center gap-2">
                                <button 
                                    v-if="!isSelectingPoOpsApprovals"
                                    @click.stop="isSelectingPoOpsApprovals = true"
                                    class="text-xs bg-orange-500 text-white px-2 py-1 rounded hover:bg-orange-600 transition"
                                >
                                    <i class="fa fa-check-square mr-1"></i>Multi Approve
                                </button>
                                <button 
                                    v-else
                                    @click.stop="isSelectingPoOpsApprovals = false; selectedPoOpsApprovals.clear()"
                                    class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600 transition"
                                >
                                    <i class="fa fa-times mr-1"></i>Cancel
                                </button>
                                <div class="bg-orange-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                    {{ poOpsApprovalCount }}
                                </div>
                            </div>
                        </div>
                        
                        <!-- Multi-approve actions -->
                        <div v-if="isSelectingPoOpsApprovals && selectedPoOpsApprovals.size > 0" class="mb-3 p-2 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-between">
                            <span class="text-sm font-medium text-orange-800 dark:text-orange-200">
                                {{ selectedPoOpsApprovals.size }} item dipilih
                            </span>
                            <div class="flex gap-2">
                                <button 
                                    @click="selectAllPoOpsApprovals"
                                    class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                                >
                                    <i class="fa fa-check-double mr-1"></i>Select All
                                </button>
                                <button 
                                    @click="approveMultiplePoOps"
                                    class="text-xs bg-orange-600 text-white px-2 py-1 rounded hover:bg-orange-700 transition"
                                >
                                    <i class="fa fa-check mr-1"></i>Approve Selected
                                </button>
                            </div>
                        </div>
                        
                        <div v-if="loadingPoOpsApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-orange-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <!-- Purchase Order Ops Approvals -->
                            <div v-for="po in pendingPoOpsApprovals.slice(0, 3)" :key="'po-ops-approval-' + po.id"
                                @click="isSelectingPoOpsApprovals ? togglePoOpsApprovalSelection(po.id) : showPoOpsApprovalDetails(po.id)"
                                class="p-3 rounded-lg transition-all duration-200"
                                :class="[
                                    isSelectingPoOpsApprovals ? 'cursor-default' : 'cursor-pointer hover:scale-105',
                                    isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-orange-50 hover:bg-orange-100',
                                    selectedPoOpsApprovals.has(po.id) ? 'ring-2 ring-orange-500' : ''
                                ]">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 flex-1">
                                        <input 
                                            v-if="isSelectingPoOpsApprovals"
                                            type="checkbox"
                                            :checked="selectedPoOpsApprovals.has(po.id)"
                                            @click.stop="togglePoOpsApprovalSelection(po.id)"
                                            class="w-4 h-4 text-orange-600 rounded focus:ring-orange-500"
                                        />
                                        <div class="flex-1">
                                            <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                {{ po.number }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                {{ po.supplier?.name || 'Unknown Supplier' }}
                                            </div>
                                            <div v-if="po.purchase_requisition" class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                <i class="fa fa-shopping-cart mr-1 text-green-600"></i>
                                                PR: {{ po.purchase_requisition.pr_number }}
                                            </div>
                                            <div v-if="po.purchase_requisition?.title" class="text-[11px] truncate" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                {{ po.purchase_requisition.title }}
                                            </div>
                                            <div v-if="po.purchase_requisition?.outlet || po.purchase_requisition?.division" class="text-[11px]" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                <i class="fa fa-store mr-1 text-blue-500"></i>
                                                {{ po.purchase_requisition?.outlet?.nama_outlet || po.purchase_requisition?.division?.nama_divisi || '-' }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                Rp {{ new Intl.NumberFormat('id-ID').format(po.grand_total) }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                <i class="fa fa-user mr-1 text-blue-500"></i>{{ po.creator?.nama_lengkap }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-xs text-orange-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ po.approver_name || 'PO Ops' }}
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Show more button if there are more than 3 PO Ops -->
                            <div v-if="pendingPoOpsApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllPoOpsModal" class="text-sm text-orange-500 hover:text-orange-700 font-medium">
                                    Lihat {{ pendingPoOpsApprovals.length - 3 }} PO Ops lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Outlet Transfer Approval Section -->
                <div v-if="outletTransferApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-right-left mr-2 text-emerald-500"></i>
                                    Outlet Transfer Approval
                                </h3>
                            </div>
                            <div class="bg-emerald-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ outletTransferApprovalCount }}
                            </div>
                        </div>
                        
                        <div v-if="loadingOutletTransferApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-emerald-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <div v-for="transfer in pendingOutletTransferApprovals.slice(0, 3)" :key="'ot-approval-' + transfer.id"
                                @click="router.visit(route('outlet-transfer.show', transfer.id))"
                                class="p-3 rounded-lg transition-all duration-200 cursor-pointer hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-emerald-50 hover:bg-emerald-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ transfer.transfer_number }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <i class="fa fa-store mr-1 text-emerald-500"></i>
                                            {{ transfer.warehouse_outlet_from?.outlet?.nama_outlet || '-' }}
                                            →
                                            {{ transfer.warehouse_outlet_to?.outlet?.nama_outlet || transfer.outlet?.nama_outlet || '-' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <i class="fa fa-warehouse mr-1 text-purple-500"></i>
                                            {{ transfer.warehouse_outlet_from?.name || '-' }}
                                            →
                                            {{ transfer.warehouse_outlet_to?.name || '-' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-calendar mr-1"></i>
                                            {{ new Date(transfer.transfer_date).toLocaleDateString('id-ID') }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1"></i>{{ transfer.creator?.nama_lengkap }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-emerald-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>
                                        <span v-if="transfer.approval_level">Level {{ transfer.approval_level }}: </span>
                                        {{ transfer.approver_name || 'Outlet Transfer Approval' }}
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="pendingOutletTransferApprovals.length > 3" class="text-center pt-2">
                                <button @click="router.visit(route('outlet-transfer.index'))" class="text-sm text-emerald-500 hover:text-emerald-700 font-medium">
                                    Lihat {{ pendingOutletTransferApprovals.length - 3 }} Outlet Transfer lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Outlet Stock Opname Approval Section -->
                <div v-if="stockOpnameApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-blue-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-clipboard-check mr-2 text-blue-500"></i>
                                    Outlet Stock Opname Approval
                                </h3>
                            </div>
                            <div class="bg-blue-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ stockOpnameApprovalCount }}
                            </div>
                        </div>
                        
                        <div v-if="loadingStockOpnameApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <div v-for="opname in pendingStockOpnameApprovals.slice(0, 3)" :key="'so-approval-' + opname.id"
                                @click="router.visit(route('stock-opnames.show', opname.id))"
                                class="p-3 rounded-lg transition-all duration-200 cursor-pointer hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-blue-50 hover:bg-blue-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ opname.opname_number }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <i class="fa fa-store mr-1 text-blue-500"></i>
                                            {{ opname.outlet?.nama_outlet || '-' }}
                                        </div>
                                        <div v-if="opname.warehouse_outlet" class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <i class="fa fa-warehouse mr-1 text-purple-500"></i>
                                            {{ opname.warehouse_outlet.name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-calendar mr-1"></i>
                                            {{ new Date(opname.opname_date).toLocaleDateString('id-ID') }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1"></i>{{ opname.creator?.nama_lengkap }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-blue-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>
                                        <span v-if="opname.approval_level">Level {{ opname.approval_level }}: </span>
                                        {{ opname.approver_name || 'Stock Opname Approval' }}
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="pendingStockOpnameApprovals.length > 3" class="text-center pt-2">
                                <button @click="router.visit(route('stock-opnames.index'))" class="text-sm text-blue-500 hover:text-blue-700 font-medium">
                                    Lihat {{ pendingStockOpnameApprovals.length - 3 }} Stock Opname lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Warehouse Stock Opname Approval Section -->
                <div v-if="warehouseStockOpnameApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-purple-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-clipboard-check mr-2 text-purple-500"></i>
                                    Warehouse Stock Opname Approval
                                </h3>
                            </div>
                            <div class="bg-purple-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ warehouseStockOpnameApprovalCount }}
                            </div>
                        </div>
                        
                        <div v-if="loadingWarehouseStockOpnameApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-purple-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <div v-for="opname in pendingWarehouseStockOpnameApprovals.slice(0, 3)" :key="'wso-approval-' + opname.id"
                                @click="router.visit(route('warehouse-stock-opnames.show', opname.id))"
                                class="p-3 rounded-lg transition-all duration-200 cursor-pointer hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-purple-50 hover:bg-purple-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ opname.opname_number }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <i class="fa fa-warehouse mr-1 text-purple-500"></i>
                                            {{ opname.warehouse?.name || '-' }}
                                        </div>
                                        <div v-if="opname.warehouse_division" class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            <i class="fa fa-layer-group mr-1 text-indigo-500"></i>
                                            {{ opname.warehouse_division.name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-calendar mr-1"></i>
                                            {{ new Date(opname.opname_date).toLocaleDateString('id-ID') }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1"></i>{{ opname.creator?.nama_lengkap }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-purple-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>
                                        <span v-if="opname.approval_level">Level {{ opname.approval_level }}: </span>
                                        {{ opname.approver_name || 'Warehouse Stock Opname Approval' }}
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="pendingWarehouseStockOpnameApprovals.length > 3" class="text-center pt-2">
                                <button @click="router.visit(route('warehouse-stock-opnames.index'))" class="text-sm text-purple-500 hover:text-purple-700 font-medium">
                                    Lihat {{ pendingWarehouseStockOpnameApprovals.length - 3 }} Warehouse Stock Opname lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CAPA verifikasi (Customer Voice — verifikator bagian G) -->
                <CapaVerificationCard :is-night="isNight" />

                <!-- Food Payment Approval Section -->
                <FoodPaymentApprovalCard :is-night="isNight" @approved="handleFoodPaymentApproved" @rejected="handleFoodPaymentRejected" />

                <!-- Non Food Payment Approval Section -->
                <NonFoodPaymentApprovalCard :is-night="isNight" @approved="handleNonFoodPaymentApproved" @rejected="handleNonFoodPaymentRejected" />

                <!-- PR Foods Approval Section -->
                <PRFoodApprovalCard :is-night="isNight" @approved="handlePRFoodApproved" @rejected="handlePRFoodRejected" />

                <!-- PO Foods Approval Section -->
                <POFoodApprovalCard :is-night="isNight" @approved="handlePOFoodApproved" @rejected="handlePOFoodRejected" />

                <!-- RO Khusus Approval Section -->
                <ROKhususApprovalCard :is-night="isNight" @approved="handleROKhususApproved" @rejected="handleROKhususRejected" />

                <!-- Employee Resignation Approval Section -->
                <EmployeeResignationApprovalCard :is-night="isNight" @approved="handleEmployeeResignationApproved" @rejected="handleEmployeeResignationRejected" />

                <!-- CCTV Access Request Approval Section -->
                <CctvAccessRequestApprovalCard :is-night="isNight" @approved="handleCctvAccessRequestApproved" @rejected="handleCctvAccessRequestRejected" />

                <!-- SOP Development Completion Approval Section -->
                <SopDevelopmentCompletionApprovalCard
                    :is-night="isNight"
                    @approved="handleSopDevelopmentApproved"
                    @rejected="handleSopDevelopmentRejected"
                />

                <!-- Overtime Submission Approval Section -->
                <OvertimeSubmissionApprovalCard
                    :is-night="isNight"
                    @approved="handleOvertimeSubmissionApproved"
                    @rejected="handleOvertimeSubmissionRejected"
                />

                <!-- Contra Bon Approval Section (disabled — dokumen langsung approved) -->
                <div v-if="false" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-blue-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-file-invoice-dollar mr-2 text-blue-500"></i>
                                    Contra Bon Approval
                                </h3>
                            </div>
                            <div class="flex items-center gap-2">
                                <button 
                                    v-if="!isSelectingContraBonApprovals"
                                    @click.stop="isSelectingContraBonApprovals = true"
                                    class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                                >
                                    <i class="fa fa-check-square mr-1"></i>Multi Approve
                                </button>
                                <button 
                                    v-else
                                    @click.stop="isSelectingContraBonApprovals = false; selectedContraBonApprovals.clear()"
                                    class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600 transition"
                                >
                                    <i class="fa fa-times mr-1"></i>Cancel
                                </button>
                                <div class="bg-blue-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                    {{ contraBonApprovalCount }}
                                </div>
                            </div>
                        </div>
                        
                        <!-- Multi-approve actions -->
                        <div v-if="isSelectingContraBonApprovals && selectedContraBonApprovals.size > 0" class="mb-3 p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-between">
                            <span class="text-sm font-medium text-blue-800 dark:text-blue-200">
                                {{ selectedContraBonApprovals.size }} item dipilih
                            </span>
                            <div class="flex gap-2">
                                <button 
                                    @click="selectAllContraBonApprovals"
                                    class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                                >
                                    <i class="fa fa-check-double mr-1"></i>Select All
                                </button>
                                <button 
                                    @click="approveMultipleContraBon"
                                    class="text-xs bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700 transition"
                                >
                                    <i class="fa fa-check mr-1"></i>Approve Selected
                                </button>
                            </div>
                        </div>
                        
                        <div v-if="loadingContraBonApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <!-- Contra Bon Approvals -->
                            <div v-for="cb in pendingContraBonApprovals.slice(0, 3)" :key="'contra-bon-approval-' + cb.id"
                                @click="isSelectingContraBonApprovals ? toggleContraBonApprovalSelection(cb.id) : showContraBonApprovalDetails(cb.id)"
                                class="p-3 rounded-lg transition-all duration-200"
                                :class="[
                                    isSelectingContraBonApprovals ? 'cursor-default' : 'cursor-pointer hover:scale-105',
                                    isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-blue-50 hover:bg-blue-100',
                                    selectedContraBonApprovals.has(cb.id) ? 'ring-2 ring-blue-500' : ''
                                ]">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 flex-1">
                                        <input 
                                            v-if="isSelectingContraBonApprovals"
                                            type="checkbox"
                                            :checked="selectedContraBonApprovals.has(cb.id)"
                                            @click.stop="toggleContraBonApprovalSelection(cb.id)"
                                            class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500"
                                        />
                                        <div class="flex-1">
                                            <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                                {{ cb.number }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                                {{ cb.supplier?.name || 'Unknown Supplier' }}
                                            </div>
                                            <div class="text-xs flex flex-wrap gap-1 mt-1" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                <i class="fa fa-tag mr-1 text-blue-600"></i>
                                                <span 
                                                  v-if="cb.source_types && cb.source_types.length > 0"
                                                  v-for="sourceType in cb.source_types" 
                                                  :key="sourceType"
                                                  :class="{
                                                    'bg-blue-100 text-blue-700 border border-blue-300': sourceType === 'PR Foods',
                                                    'bg-green-100 text-green-700 border border-green-300': sourceType === 'RO Supplier',
                                                    'bg-purple-100 text-purple-700 border border-purple-300': sourceType === 'Retail Food',
                                                    'bg-orange-100 text-orange-700 border border-orange-300': sourceType === 'Warehouse Retail Food',
                                                    'bg-gray-100 text-gray-700 border border-gray-300': sourceType === 'Unknown',
                                                  }" 
                                                  class="px-1.5 py-0.5 rounded-full text-xs font-semibold">
                                                  {{ sourceType === 'PR Foods' ? 'PRF' : sourceType === 'Retail Food' ? 'RF' : sourceType === 'Warehouse Retail Food' ? 'RWF' : sourceType }}
                                                </span>
                                                <span v-else class="px-1.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                                  {{ cb.source_type_display || 'N/A' }}
                                                </span>
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                Rp {{ new Intl.NumberFormat('id-ID').format(cb.total_amount) }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                <i class="fa fa-user mr-1 text-blue-500"></i>{{ cb.creator?.nama_lengkap }}
                                            </div>
                                            <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                                {{ formatDate(cb.date) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-xs text-blue-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ cb.approver_name || cb.approval_level_display }}
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Show more button if there are more than 3 Contra Bons -->
                            <div v-if="pendingContraBonApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllContraBonModal" class="text-sm text-blue-500 hover:text-blue-700 font-medium">
                                    Lihat {{ pendingContraBonApprovals.length - 3 }} Contra Bon lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Category Cost Outlet Approval Section -->
                <div v-if="pendingCategoryCostApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-purple-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-recycle mr-2 text-purple-500"></i>
                                    Category Cost Outlet Approval
                                </h3>
                            </div>
                            <div class="bg-purple-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ pendingCategoryCostApprovals.length }}
                            </div>
                        </div>
                        
                        <div v-if="loadingCategoryCostApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-purple-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <!-- Category Cost Outlet Approvals -->
                            <div v-for="header in pendingCategoryCostApprovals.slice(0, 3)" :key="'category-cost-approval-' + header.id"
                                @click="showCategoryCostApprovalDetails(header.id)"
                                class="p-3 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-purple-50 hover:bg-purple-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ header.number || 'N/A' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ typeLabelCategoryCost(header.type) }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-map-marker-alt mr-1 text-blue-500"></i>{{ header.outlet_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1 text-blue-500"></i>{{ header.creator_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ formatDate(header.date) }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-purple-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ header.approver_name || 'Approval' }}
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Show more button if there are more than 3 -->
                            <div v-if="pendingCategoryCostApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllCategoryCostModal" class="text-sm text-purple-500 hover:text-purple-700 font-medium">
                                    Lihat {{ pendingCategoryCostApprovals.length - 3 }} lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lost & Breakage Approval Section -->
                <div v-if="pendingLostBreakageApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-rose-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-exclamation-triangle mr-2 text-rose-500"></i>
                                    Lost & Breakage Approval
                                </h3>
                            </div>
                            <div class="bg-rose-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ pendingLostBreakageApprovals.length }}
                            </div>
                        </div>
                        
                        <div v-if="loadingLostBreakageApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-rose-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <div v-for="header in pendingLostBreakageApprovals.slice(0, 3)" :key="'lb-approval-' + header.id"
                                @click="showLostBreakageApprovalDetails(header.id)"
                                class="p-3 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-rose-50 hover:bg-rose-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ header.number || 'N/A' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-map-marker-alt mr-1 text-blue-500"></i>{{ header.outlet_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1 text-blue-500"></i>{{ header.creator_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ formatDate(header.date) }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-rose-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ header.approver_name || 'Approval' }}
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="pendingLostBreakageApprovals.length > 3" class="text-center pt-2">
                                <button class="text-sm text-rose-500 hover:text-rose-700 font-medium">
                                    Lihat {{ pendingLostBreakageApprovals.length - 3 }} lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NPD Plan & Report Approval Section -->
                <div v-if="pendingNpdPlanReportApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa-solid fa-lightbulb mr-2 text-amber-500"></i>
                                    NPD Plan & Report Approval
                                </h3>
                            </div>
                            <div class="bg-amber-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ pendingNpdPlanReportApprovals.length }}
                            </div>
                        </div>

                        <div v-if="loadingNpdPlanReportApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-amber-500"></div>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="report in pendingNpdPlanReportApprovals.slice(0, 3)"
                                :key="'npd-approval-' + report.id"
                                class="p-3 rounded-lg border transition-all duration-200"
                                :class="isNight ? 'bg-slate-700/50 border-slate-600' : 'bg-amber-50 border-amber-200'"
                            >
                                <div class="flex items-start gap-3">
                                    <div class="flex-1 min-w-0">
                                        <button
                                            type="button"
                                            class="font-semibold text-sm text-left hover:underline"
                                            :class="isNight ? 'text-white' : 'text-slate-800'"
                                            @click="openNpdPlanReportDetail(report.id)"
                                        >
                                            {{ report.number }}
                                        </button>
                                        <div class="text-xs mt-1" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ report.outlet_name }} · {{ report.items_count }} produk
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ report.creator_name || '-' }}
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <button
                                            type="button"
                                            @click="approveNpdPlanReport(report.id)"
                                            class="px-3 py-1 text-xs rounded-full bg-green-500 hover:bg-green-600 text-white"
                                        >
                                            Setujui
                                        </button>
                                        <button
                                            type="button"
                                            @click="requiresRevisionNpdPlanReport(report.id)"
                                            class="px-3 py-1 text-xs rounded-full bg-amber-500 hover:bg-amber-600 text-white"
                                        >
                                            Revisi
                                        </button>
                                        <button
                                            type="button"
                                            @click="rejectNpdPlanReport(report.id)"
                                            class="px-3 py-1 text-xs rounded-full bg-red-500 hover:bg-red-600 text-white"
                                        >
                                            Tolak
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Employee Onboarding Approval Section -->
                <div v-if="pendingEmployeeOnboardingApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-indigo-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa-solid fa-user-check mr-2 text-indigo-500"></i>
                                    Employee Onboarding Approval
                                </h3>
                            </div>
                            <div class="bg-indigo-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ pendingEmployeeOnboardingApprovals.length }}
                            </div>
                        </div>

                        <div v-if="loadingEmployeeOnboardingApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-indigo-500"></div>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="approval in pendingEmployeeOnboardingApprovals.slice(0, 3)"
                                :key="'eo-approval-' + approval.submission_id"
                                class="p-3 rounded-lg border transition-all duration-200"
                                :class="isNight ? 'bg-slate-700/50 border-slate-600' : 'bg-indigo-50 border-indigo-200'"
                            >
                                <div class="flex items-start gap-3">
                                    <div class="flex-1 min-w-0">
                                        <button
                                            type="button"
                                            class="font-semibold text-sm text-left hover:underline"
                                            :class="isNight ? 'text-white' : 'text-slate-800'"
                                            @click="openEmployeeOnboardingDetail(approval)"
                                        >
                                            {{ approval.number }}
                                        </button>
                                        <div class="text-xs mt-1" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            Minggu {{ approval.week_number }} · {{ approval.employee_name || '-' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ approval.template_name || '-' }}<span v-if="approval.outlet_name"> · {{ approval.outlet_name }}</span>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <button
                                            type="button"
                                            :disabled="processingEoApprovalId === approval.submission_id"
                                            @click="approveEmployeeOnboarding(approval)"
                                            class="px-3 py-1 text-xs rounded-full bg-green-500 hover:bg-green-600 text-white disabled:opacity-50"
                                        >
                                            {{ processingEoApprovalId === approval.submission_id ? '...' : 'Setujui' }}
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="processingEoApprovalId === approval.submission_id"
                                            @click="requiresRevisionEmployeeOnboarding(approval)"
                                            class="px-3 py-1 text-xs rounded-full bg-amber-500 hover:bg-amber-600 text-white disabled:opacity-50"
                                        >
                                            Revisi
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="processingEoApprovalId === approval.submission_id"
                                            @click="rejectEmployeeOnboarding(approval)"
                                            class="px-3 py-1 text-xs rounded-full bg-red-500 hover:bg-red-600 text-white disabled:opacity-50"
                                        >
                                            Tolak
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div v-if="pendingEmployeeOnboardingApprovals.length > 3" class="text-center pt-2">
                                <button class="text-sm text-indigo-500 hover:text-indigo-700 font-medium">
                                    Lihat {{ pendingEmployeeOnboardingApprovals.length - 3 }} lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- QA2 CAP Approval Section -->
                <div v-if="pendingQa2CapApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-indigo-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-clipboard-check mr-2 text-indigo-500"></i>
                                    QA2 CAP Approval
                                </h3>
                            </div>
                            <div class="bg-indigo-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ pendingQa2CapApprovals.length }}
                            </div>
                        </div>

                        <div v-if="loadingQa2CapApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-indigo-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="audit in pendingQa2CapApprovals.slice(0, 3)"
                                :key="'qa2-cap-approval-' + audit.id"
                                @click="showQa2CapApprovalDetails(audit.id)"
                                class="p-3 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-indigo-50 hover:bg-indigo-100'"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ audit.audit_number || 'N/A' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-map-marker-alt mr-1 text-blue-500"></i>{{ audit.outlet_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1 text-blue-500"></i>{{ audit.submitter_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ audit.nc_count || 0 }} parameter NC
                                        </div>
                                    </div>
                                    <div class="text-xs text-indigo-500 font-medium text-right">
                                        <i class="fa fa-user-check mr-1"></i>{{ audit.approver_name || 'Approval' }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="pendingQa2CapApprovals.length > 3" class="text-center pt-2">
                                <button class="text-sm text-indigo-500 hover:text-indigo-700 font-medium">
                                    Lihat {{ pendingQa2CapApprovals.length - 3 }} lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- POS Void Item (hapus item tersimpan di kasir) -->
                <div v-if="pendingPosVoidItemApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-indigo-600/50' : 'bg-white/90 border-indigo-200/80'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-indigo-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-cash-register mr-2 text-indigo-500"></i>
                                    POS — Void Item
                                </h3>
                            </div>
                            <div class="bg-indigo-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ pendingPosVoidItemApprovals.length }}
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div v-for="row in pendingPosVoidItemApprovals.slice(0, 5)" :key="'pv-' + row.id"
                                class="p-3 rounded-lg transition-all duration-200"
                                :class="isNight ? 'bg-slate-700/50' : 'bg-indigo-50'">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div class="text-left flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ row.order_nomor || row.number }} · {{ row.item_name || 'Item' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ row.outlet_name }}<span v-if="row.outlet_code && row.outlet_code !== row.outlet_name"> · {{ row.outlet_code }}</span> · {{ row.creator_name }}
                                        </div>
                                        <div class="text-xs line-clamp-2" :class="isNight ? 'text-slate-400' : 'text-slate-600'">
                                            {{ row.reason }}
                                        </div>
                                    </div>
                                    <div class="flex gap-2 shrink-0 justify-end">
                                        <button type="button"
                                            @click="approvePosVoidItemRequest(row.id)"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700">
                                            Setujui
                                        </button>
                                        <button type="button"
                                            @click="rejectPosVoidItemRequest(row.id)"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 text-white hover:bg-rose-700">
                                            Tolak
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Asset Owner Transfer Approval Section -->
                <div v-if="pendingAssetOwnerTransferApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md bg-white/80 dark:bg-gray-800/80 rounded-2xl shadow-2xl border border-violet-200/50 dark:border-violet-700/50 p-4 hover:shadow-violet-200/20 dark:hover:shadow-violet-800/20 transition-all duration-300">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="relative">
                                    <div class="w-2.5 h-2.5 bg-violet-500 rounded-full animate-pulse"></div>
                                    <div class="absolute inset-0 w-2.5 h-2.5 bg-violet-400 rounded-full animate-ping opacity-75"></div>
                                </div>
                                <h3 class="text-sm font-bold text-violet-700 dark:text-violet-300">Asset Owner Transfer Approval</h3>
                            </div>
                            <div class="bg-violet-500 text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
                                {{ pendingAssetOwnerTransferApprovals.length }}
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div v-for="header in pendingAssetOwnerTransferApprovals.slice(0, 3)" :key="header.id"
                                @click="showAssetOwnerTransferApprovalDetails(header.id)"
                                class="bg-gradient-to-r from-violet-50 to-transparent dark:from-violet-900/20 rounded-xl p-3 cursor-pointer hover:from-violet-100 dark:hover:from-violet-900/40 transition-all duration-200 border border-violet-100 dark:border-violet-800/50">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-violet-700 dark:text-violet-300">{{ header.number || header.transfer_number || 'N/A' }}</span>
                                    <span class="text-[10px] text-gray-400">{{ formatDate(header.date) }}</span>
                                </div>
                                <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">{{ header.owner_from_name }} → {{ header.owner_to_name }}</div>
                                <div class="text-[10px] text-gray-400 mt-0.5">{{ header.creator_name }}</div>
                            </div>
                        </div>
                        <div v-if="pendingAssetOwnerTransferApprovals.length > 3" class="text-center mt-2">
                            <span class="text-[10px] text-violet-500 cursor-pointer hover:underline" @click="showAssetOwnerTransferApprovalDetails(pendingAssetOwnerTransferApprovals[0]?.id)">
                                Lihat {{ pendingAssetOwnerTransferApprovals.length - 3 }} lainnya...
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Asset Inventory Transfer Approval Section -->
                <div v-if="pendingAssetTransferApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md bg-white/80 dark:bg-gray-800/80 rounded-2xl shadow-2xl border border-cyan-200/50 dark:border-cyan-700/50 p-4 hover:shadow-cyan-200/20 dark:hover:shadow-cyan-800/20 transition-all duration-300">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="relative">
                                    <div class="w-2.5 h-2.5 bg-cyan-500 rounded-full animate-pulse"></div>
                                    <div class="absolute inset-0 w-2.5 h-2.5 bg-cyan-400 rounded-full animate-ping opacity-75"></div>
                                </div>
                                <h3 class="text-sm font-bold text-cyan-700 dark:text-cyan-300">Asset Transfer Approval</h3>
                            </div>
                            <div class="bg-cyan-500 text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
                                {{ pendingAssetTransferApprovals.length }}
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div v-for="header in pendingAssetTransferApprovals.slice(0, 3)" :key="header.id"
                                @click="showAssetTransferApprovalDetails(header.id)"
                                class="bg-gradient-to-r from-cyan-50 to-transparent dark:from-cyan-900/20 rounded-xl p-3 cursor-pointer hover:from-cyan-100 dark:hover:from-cyan-900/40 transition-all duration-200 border border-cyan-100 dark:border-cyan-800/50">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-cyan-700 dark:text-cyan-300">{{ header.number || 'N/A' }}</span>
                                    <span class="text-[10px] text-gray-400">{{ formatDate(header.date) }}</span>
                                </div>
                                <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">{{ header.from_warehouse }} → {{ header.to_warehouse }}</div>
                                <div class="text-[10px] text-gray-400 mt-0.5">{{ header.creator_name }}</div>
                            </div>
                        </div>
                        <div v-if="pendingAssetTransferApprovals.length > 3" class="text-center mt-2">
                            <span class="text-[10px] text-cyan-500 cursor-pointer hover:underline" @click="showAssetTransferApprovalDetails(pendingAssetTransferApprovals[0]?.id)">
                                Lihat {{ pendingAssetTransferApprovals.length - 3 }} lainnya...
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Asset Stock Adjustment Approval Section -->
                <div v-if="pendingAssetAdjustmentApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md bg-white/80 dark:bg-gray-800/80 rounded-2xl shadow-2xl border border-amber-200/50 dark:border-amber-700/50 p-4 hover:shadow-amber-200/20 dark:hover:shadow-amber-800/20 transition-all duration-300">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="relative">
                                    <div class="w-2.5 h-2.5 bg-amber-500 rounded-full animate-pulse"></div>
                                    <div class="absolute inset-0 w-2.5 h-2.5 bg-amber-400 rounded-full animate-ping opacity-75"></div>
                                </div>
                                <h3 class="text-sm font-bold text-amber-700 dark:text-amber-300">Asset Adjustment Approval</h3>
                            </div>
                            <div class="bg-amber-500 text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
                                {{ pendingAssetAdjustmentApprovals.length }}
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div v-for="header in pendingAssetAdjustmentApprovals.slice(0, 3)" :key="header.id"
                                @click="showAssetAdjustmentApprovalDetails(header.id)"
                                class="bg-gradient-to-r from-amber-50 to-transparent dark:from-amber-900/20 rounded-xl p-3 cursor-pointer hover:from-amber-100 dark:hover:from-amber-900/40 transition-all duration-200 border border-amber-100 dark:border-amber-800/50">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-amber-700 dark:text-amber-300">{{ header.number || 'N/A' }}</span>
                                    <span class="text-[10px] px-1.5 py-0.5 rounded-full font-medium" :class="header.type === 'in' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">{{ header.type === 'in' ? 'Stock In' : 'Stock Out' }}</span>
                                </div>
                                <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">{{ header.outlet_name }} • {{ header.warehouse_name }}</div>
                                <div class="flex items-center justify-between mt-0.5">
                                    <span class="text-[10px] text-gray-400">{{ header.creator_name }}</span>
                                    <span class="text-[10px] text-gray-400">{{ formatDate(header.date) }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-if="pendingAssetAdjustmentApprovals.length > 3" class="text-center mt-2">
                            <span class="text-[10px] text-amber-500 cursor-pointer hover:underline" @click="showAssetAdjustmentApprovalDetails(pendingAssetAdjustmentApprovals[0]?.id)">
                                Lihat {{ pendingAssetAdjustmentApprovals.length - 3 }} lainnya...
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Asset Service Order Approval Section -->
                <div v-if="pendingAssetServiceApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md bg-white/80 dark:bg-gray-800/80 rounded-2xl shadow-2xl border border-purple-200/50 dark:border-purple-700/50 p-4 hover:shadow-purple-200/20 dark:hover:shadow-purple-800/20 transition-all duration-300">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="relative">
                                    <div class="w-2.5 h-2.5 bg-purple-500 rounded-full animate-pulse"></div>
                                    <div class="absolute inset-0 w-2.5 h-2.5 bg-purple-400 rounded-full animate-ping opacity-75"></div>
                                </div>
                                <h3 class="text-sm font-bold text-purple-700 dark:text-purple-300">Asset Service Approval</h3>
                            </div>
                            <div class="bg-purple-500 text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
                                {{ pendingAssetServiceApprovals.length }}
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div v-for="header in pendingAssetServiceApprovals.slice(0, 3)" :key="header.id"
                                @click="showAssetServiceApprovalDetails(header.id)"
                                class="bg-gradient-to-r from-purple-50 to-transparent dark:from-purple-900/20 rounded-xl p-3 cursor-pointer hover:from-purple-100 dark:hover:from-purple-900/40 transition-all duration-200 border border-purple-100 dark:border-purple-800/50">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-purple-700 dark:text-purple-300">{{ header.number || 'N/A' }}</span>
                                    <span class="text-[10px] text-gray-400">{{ formatDate(header.date) }}</span>
                                </div>
                                <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">{{ header.supplier_name }} • {{ header.outlet_name }}</div>
                                <div class="text-[10px] text-gray-400 mt-0.5">{{ header.creator_name }}</div>
                            </div>
                        </div>
                        <div v-if="pendingAssetServiceApprovals.length > 3" class="text-center mt-2">
                            <span class="text-[10px] text-purple-500 cursor-pointer hover:underline" @click="showAssetServiceApprovalDetails(pendingAssetServiceApprovals[0]?.id)">
                                Lihat {{ pendingAssetServiceApprovals.length - 3 }} lainnya...
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Asset Disposal Approval Section -->
                <div v-if="pendingAssetDisposalApprovals.length > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md bg-white/80 dark:bg-gray-800/80 rounded-2xl shadow-2xl border border-rose-200/50 dark:border-rose-700/50 p-4 hover:shadow-rose-200/20 dark:hover:shadow-rose-800/20 transition-all duration-300">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="relative">
                                    <div class="w-2.5 h-2.5 bg-rose-500 rounded-full animate-pulse"></div>
                                    <div class="absolute inset-0 w-2.5 h-2.5 bg-rose-400 rounded-full animate-ping opacity-75"></div>
                                </div>
                                <h3 class="text-sm font-bold text-rose-700 dark:text-rose-300">Asset Disposal Approval</h3>
                            </div>
                            <div class="bg-rose-500 text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
                                {{ pendingAssetDisposalApprovals.length }}
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div v-for="header in pendingAssetDisposalApprovals.slice(0, 3)" :key="header.id"
                                @click="showAssetDisposalApprovalDetails(header.id)"
                                class="bg-gradient-to-r from-rose-50 to-transparent dark:from-rose-900/20 rounded-xl p-3 cursor-pointer hover:from-rose-100 dark:hover:from-rose-900/40 transition-all duration-200 border border-rose-100 dark:border-rose-800/50">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-rose-700 dark:text-rose-300">{{ header.number || 'N/A' }}</span>
                                    <span class="text-[10px] text-gray-400">{{ formatDate(header.date) }}</span>
                                </div>
                                <div class="text-[11px] text-gray-600 dark:text-gray-400 mt-1">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold" :class="header.type === 'sold' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700'">{{ header.type === 'sold' ? 'Dijual' : 'Dibuang' }}</span>
                                    • {{ header.outlet_name }}
                                </div>
                                <div class="text-[10px] text-gray-400 mt-0.5">{{ header.creator_name }}</div>
                            </div>
                        </div>
                        <div v-if="pendingAssetDisposalApprovals.length > 3" class="text-center mt-2">
                            <span class="text-[10px] text-rose-500 cursor-pointer hover:underline" @click="showAssetDisposalApprovalDetails(pendingAssetDisposalApprovals[0]?.id)">
                                Lihat {{ pendingAssetDisposalApprovals.length - 3 }} lainnya...
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Outlet Stock Adjustment Approval Section -->
                <div v-if="stockAdjustmentApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-teal-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-adjust mr-2 text-teal-500"></i>
                                    Outlet Stock Adjustment Approval
                                </h3>
                            </div>
                            <div class="bg-teal-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ stockAdjustmentApprovalCount }}
                            </div>
                        </div>
                        
                        <div v-if="loadingStockAdjustmentApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-teal-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <!-- Outlet Stock Adjustment Approvals -->
                            <div v-for="adj in pendingStockAdjustmentApprovals.slice(0, 3)" :key="'stock-adj-approval-' + adj.id"
                                @click="showStockAdjustmentApprovalDetails(adj.id)"
                                class="p-3 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-teal-50 hover:bg-teal-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ adj.number }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ adj.type === 'in' ? 'Stock In' : 'Stock Out' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-map-marker-alt mr-1 text-blue-500"></i>{{ adj.nama_outlet }}
                                        </div>
                                        <div v-if="adj.warehouse_outlet_name" class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-warehouse mr-1 text-blue-500"></i>{{ adj.warehouse_outlet_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1 text-blue-500"></i>{{ adj.creator_name }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ formatDate(adj.date) }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-teal-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ adj.approver_name || 'Approval' }}
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Show more button if there are more than 3 -->
                            <div v-if="pendingStockAdjustmentApprovals.length > 3" class="text-center pt-2">
                                <button class="text-sm text-teal-500 hover:text-teal-700 font-medium">
                                    Lihat {{ pendingStockAdjustmentApprovals.length - 3 }} lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Warehouse Stock Adjustment Approval Section -->
                <div v-if="warehouseStockAdjustmentApprovalCount > 0" class="flex-shrink-0 mb-4">
                    <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                        :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-indigo-500 animate-pulse"></div>
                                <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                                    <i class="fa fa-warehouse mr-2 text-indigo-500"></i>
                                    Warehouse Stock Adjustment Approval
                                </h3>
                            </div>
                            <div class="bg-indigo-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                                {{ warehouseStockAdjustmentApprovalCount }}
                            </div>
                        </div>
                        
                        <div v-if="loadingWarehouseStockAdjustmentApprovals" class="text-center py-4">
                            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-indigo-500"></div>
                            <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat data...</p>
                        </div>
                        
                        <div v-else class="space-y-2">
                            <!-- Warehouse Stock Adjustment Approvals -->
                            <div v-for="adj in pendingWarehouseStockAdjustmentApprovals.slice(0, 3)" :key="'warehouse-adj-approval-' + adj.id"
                                @click="showWarehouseStockAdjustmentApprovalDetails(adj.id)"
                                class="p-3 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                                :class="isNight ? 'bg-slate-700/50 hover:bg-slate-600/50' : 'bg-indigo-50 hover:bg-indigo-100'">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ adj.number }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ adj.type === 'in' ? 'Stock In' : 'Stock Out' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-warehouse mr-1 text-blue-500"></i>{{ adj.warehouse?.name || 'N/A' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            <i class="fa fa-user mr-1 text-blue-500"></i>{{ adj.creator?.nama_lengkap || 'N/A' }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                            {{ formatDate(adj.date) }}
                                        </div>
                                    </div>
                                    <div class="text-xs text-indigo-500 font-medium">
                                        <i class="fa fa-user-check mr-1"></i>{{ adj.approver_name || 'Approval' }}
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Show more button if there are more than 3 -->
                            <div v-if="pendingWarehouseStockAdjustmentApprovals.length > 3" class="text-center pt-2">
                                <button @click="openAllWarehouseStockAdjustmentModal" class="text-sm text-indigo-500 hover:text-indigo-700 font-medium">
                                    Lihat {{ pendingWarehouseStockAdjustmentApprovals.length - 3 }} lainnya...
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Section: Clock, Weather, Calendar, Notes, Birthday, and Announcements -->
                <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-4 mb-6 items-start px-4 md:px-6">
                    <!-- Left: Clock and Weather -->
                    <div class="sm:col-span-2 lg:col-span-1 xl:col-span-1 flex flex-col gap-4">
                        <!-- Clock Card -->
                        <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 hover:shadow-3xl flex-shrink-0"
                            :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                            <div class="flex justify-center">
                                <AnalogClock :date="time" class="scale-100 md:scale-110 animate-slide-in" />
                            </div>
                        </div>
                        
                        <!-- Weather Card -->
                        <div v-if="weather.city && weather.code" class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl flex-shrink-0"
                            :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                            <div class="flex flex-col items-center gap-2">
                                <div class="flex items-center gap-2">
                                    <WeatherIcon :code="weather.code" />
                                </div>
                                <div class="text-base sm:text-lg font-semibold" :class="isNight ? 'text-white' : 'text-slate-800'">{{ weather.city }}</div>
                                <div class="text-xs sm:text-sm" :class="isNight ? 'text-slate-300' : 'text-slate-600'">{{ weather.temp }} - {{ weather.desc }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Calendar Widget -->
                    <div class="sm:col-span-1 lg:col-span-1 xl:col-span-1 flex">
                        <div class="transition-all duration-500 hover:shadow-3xl w-full">
                            <CalendarWidget :is-night="isNight" />
                        </div>
                    </div>

                    <!-- Notes Widget -->
                    <div class="sm:col-span-1 lg:col-span-1 xl:col-span-1 flex">
                        <div class="w-full">
                            <NotesWidget :is-night="isNight" />
                        </div>
                    </div>

                    <!-- Birthday Widget -->
                    <div class="sm:col-span-1 lg:col-span-1 xl:col-span-1 flex">
                        <div class="w-full">
                            <BirthdayWidget :is-night="isNight" />
                        </div>
                    </div>

                    <!-- Right: Announcements -->
                    <div class="sm:col-span-2 lg:col-span-2 xl:col-span-2 flex">
                        <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 w-full overflow-y-auto transition-all duration-500 hover:shadow-3xl"
                            :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                            <AnnouncementList :is-night="isNight" @show-all="showAllAnnouncements" />
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Approval Detail Modal — Teleport ke body agar di atas modal antrian -->
        <Teleport to="body">
        <div v-if="showApprovalModal && selectedApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[10000]" @click="showApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg w-full max-w-lg mx-4 max-h-[90vh] overflow-hidden" @click.stop>
                <!-- Modal Header -->
                <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        Detail Permohonan Izin/Cuti
                    </h3>
                    <button @click="showApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 overflow-y-auto max-h-[calc(90vh-140px)]">
                    <div class="space-y-4">
                        <!-- Employee Info -->
                        <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded-lg">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Karyawan</div>
                            <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ selectedApproval.user.nama_lengkap }}</div>
                            <div class="text-sm text-gray-600 dark:text-gray-400">{{ selectedApproval.user.jabatan?.nama_jabatan || 'N/A' }}</div>
                        </div>

                        <!-- Leave Details -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Jenis Izin/Cuti</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ selectedApproval.leave_type.name }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Durasi</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ selectedApproval.duration_text }}</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal Mulai</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ new Date(selectedApproval.date_from).toLocaleDateString('id-ID') }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal Selesai</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ new Date(selectedApproval.date_to).toLocaleDateString('id-ID') }}</div>
                            </div>
                        </div>

                        <!-- Reason -->
                        <div>
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Alasan</div>
                            <div class="text-sm text-gray-900 dark:text-white bg-gray-50 dark:bg-gray-700 p-2 rounded">{{ selectedApproval.reason }}</div>
                        </div>

                        <!-- Documents -->
                        <div v-if="(selectedApproval.document_paths && selectedApproval.document_paths.length > 0) || selectedApproval.document_path">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Dokumen Pendukung</div>
                            
                            <!-- Multiple Images Grid -->
                            <div v-if="selectedApproval.document_paths && selectedApproval.document_paths.length > 0" class="grid grid-cols-2 gap-3">
                                <div 
                                    v-for="(docPath, index) in selectedApproval.document_paths" 
                                    :key="index"
                                    class="relative group"
                                >
                                    <!-- Check if it's an image -->
                                    <div v-if="isImageFileForLightbox(docPath)" class="relative cursor-pointer" @click="openImageModal(`/storage/${docPath}`, selectedApproval.document_paths)">
                                        <img 
                                            :src="`/storage/${docPath}`" 
                                            :alt="`Document ${index + 1}`"
                                            class="w-full h-32 object-cover rounded-lg border border-gray-300 dark:border-gray-600 hover:opacity-90 transition-opacity"
                                        >
                                        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all rounded-lg flex items-center justify-center pointer-events-none">
                                            <i class="fa-solid fa-search-plus text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                        </div>
                                    </div>
                                    
                                    <!-- Non-image files -->
                                    <div v-else class="w-full h-32 bg-gray-100 dark:bg-gray-700 rounded-lg border border-gray-300 dark:border-gray-600 flex items-center justify-center">
                                        <a :href="`/storage/${docPath}`" target="_blank" 
                                           class="text-center text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                            <i class="fa-solid fa-file-pdf text-2xl mb-2"></i>
                                            <div class="text-xs">Lihat Dokumen</div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Legacy single document support -->
                            <div v-else-if="selectedApproval.document_path" class="mt-2">
                                <a :href="`/storage/${selectedApproval.document_path}`" target="_blank" 
                                   class="text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                    <i class="fa-solid fa-file-pdf mr-1"></i> Lihat Dokumen
                                </a>
                            </div>
                        </div>

                        <!-- Approval Information -->
                        <div v-if="selectedApproval.status === 'approved' || selectedApproval.hrd_status === 'approved'">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Informasi Approval</div>
                            <div class="bg-green-50 dark:bg-green-900/20 p-3 rounded-lg space-y-2">
                                <!-- Supervisor Approval -->
                                <div v-if="selectedApproval.status === 'approved'">
                                    <div class="text-xs text-green-700 dark:text-green-300">
                                        <i class="fa-solid fa-check-circle mr-1"></i>
                                        Disetujui oleh Atasan: <strong>{{ selectedApproval.approver?.nama_lengkap }}</strong>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ selectedApproval.approved_at ? new Date(selectedApproval.approved_at).toLocaleString('id-ID') : '' }}
                                    </div>
                                    <div v-if="selectedApproval.approval_notes" class="text-xs text-gray-600 dark:text-gray-400">
                                        Catatan: {{ selectedApproval.approval_notes }}
                                    </div>
                                </div>
                                
                                <!-- HRD Approval -->
                                <div v-if="selectedApproval.hrd_status === 'approved'">
                                    <div class="text-xs text-green-700 dark:text-green-300">
                                        <i class="fa-solid fa-check-circle mr-1"></i>
                                        Disetujui oleh HRD: <strong>{{ selectedApproval.hrd_approver?.nama_lengkap }}</strong>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ selectedApproval.hrd_approved_at ? new Date(selectedApproval.hrd_approved_at).toLocaleString('id-ID') : '' }}
                                    </div>
                                    <div v-if="selectedApproval.hrd_approval_notes" class="text-xs text-gray-600 dark:text-gray-400">
                                        Catatan: {{ selectedApproval.hrd_approval_notes }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Rejection Information -->
                        <div v-if="selectedApproval.status === 'rejected' || selectedApproval.hrd_status === 'rejected'">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Informasi Penolakan</div>
                            <div class="bg-red-50 dark:bg-red-900/20 p-3 rounded-lg space-y-2">
                                <!-- Supervisor Rejection -->
                                <div v-if="selectedApproval.status === 'rejected'">
                                    <div class="text-xs text-red-700 dark:text-red-300">
                                        <i class="fa-solid fa-times-circle mr-1"></i>
                                        Ditolak oleh Atasan: <strong>{{ selectedApproval.approver?.nama_lengkap }}</strong>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ selectedApproval.rejected_at ? new Date(selectedApproval.rejected_at).toLocaleString('id-ID') : '' }}
                                    </div>
                                    <div v-if="selectedApproval.approval_notes" class="text-xs text-gray-600 dark:text-gray-400">
                                        Alasan: {{ selectedApproval.approval_notes }}
                                    </div>
                                </div>
                                
                                <!-- HRD Rejection -->
                                <div v-if="selectedApproval.hrd_status === 'rejected'">
                                    <div class="text-xs text-red-700 dark:text-red-300">
                                        <i class="fa-solid fa-times-circle mr-1"></i>
                                        Ditolak oleh HRD: <strong>{{ selectedApproval.hrd_approver?.nama_lengkap }}</strong>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ selectedApproval.hrd_rejected_at ? new Date(selectedApproval.hrd_rejected_at).toLocaleString('id-ID') : '' }}
                                    </div>
                                    <div v-if="selectedApproval.hrd_approval_notes" class="text-xs text-gray-600 dark:text-gray-400">
                                        Alasan: {{ selectedApproval.hrd_approval_notes }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 border-t border-gray-200 dark:border-gray-600">
                    <div class="flex justify-end gap-3">
                        <!-- HRD Actions -->
                        <template v-if="canAccessHrdApprovals() && selectedApproval.status === 'approved' && selectedApproval.hrd_status === 'pending'">
                            <button @click="hrdRejectRequest(selectedApproval.id)" 
                                    class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition-colors">
                                Tolak HRD
                            </button>
                            <button @click="hrdApproveRequest(selectedApproval.id)" 
                                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 transition-colors">
                                Setujui HRD
                            </button>
                        </template>
                        <!-- Supervisor Actions -->
                        <template v-else-if="selectedApproval.status === 'pending'">
                            <button @click="rejectRequest(selectedApproval.id)" 
                                    class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition-colors">
                                Tolak
                            </button>
                            <button @click="approveRequest(selectedApproval.id)" 
                                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 transition-colors">
                                Setujui
                            </button>
                        </template>
                        <!-- Close Button -->
                        <button @click="showApprovalModal = false" 
                                class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
        </Teleport>

        <!-- Purchase Requisition Approval Detail Modal -->
        <div v-if="showPrApprovalModal && selectedPrApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showPrApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center space-x-3">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                            <i class="fa fa-shopping-cart mr-2 text-green-500"></i>
                            Detail Purchase Requisition
                        </h3>
                        <span v-if="selectedPrApproval.mode" 
                              :class="['inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium', getPrModeBadgeClass(selectedPrApproval.mode)]">
                            {{ getPrModeLabel(selectedPrApproval.mode) }}
                        </span>
                        <span v-else 
                              class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                            Legacy Data
                        </span>
                    </div>
                    <button @click="showPrApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6">
                    <!-- Basic Information -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">PR Number</div>
                                <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ selectedPrApproval.pr_number }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Status</div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    {{ selectedPrApproval.status }}
                                </span>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Title</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedPrApproval.title }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Division</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedPrApproval.division?.nama_divisi }}</div>
                            </div>
                            <!-- Category and Outlet: Show for legacy data (no mode) or non-multi-outlet modes -->
                            <div v-if="!selectedPrApproval.mode || !['pr_ops', 'purchase_payment', 'pr_assets', 'travel_application'].includes(selectedPrApproval.mode)">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Category</div>
                                <div class="text-gray-900 dark:text-white">
                                    <span v-if="selectedPrApproval.category">
                                        <span v-if="selectedPrApproval.category.division">[{{ selectedPrApproval.category.division }}] </span>
                                        {{ selectedPrApproval.category.name }}
                                    </span>
                                    <span v-else>-</span>
                                </div>
                            </div>
                            <div v-if="!selectedPrApproval.mode || !['pr_ops', 'purchase_payment', 'pr_assets', 'travel_application'].includes(selectedPrApproval.mode)">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Outlet</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedPrApproval.outlet?.nama_outlet || '-' }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Amount</div>
                                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(selectedPrApproval.amount) }}
                                </div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal Dibuat</div>
                                <div class="text-gray-900 dark:text-white">
                                    <i class="fa fa-calendar mr-1 text-gray-400"></i>
                                    {{ formatDate(selectedPrApproval.created_at) }}
                                </div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Created By</div>
                                <div class="text-gray-900 dark:text-white">
                                    <i class="fa fa-user mr-1 text-gray-400"></i>
                                    {{ selectedPrApproval.creator?.nama_lengkap || selectedPrApproval.created_by_name || '-' }}
                                </div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Description</div>
                            <div class="text-gray-900 dark:text-white mt-1">{{ selectedPrApproval.description }}</div>
                        </div>
                    </div>

                    <!-- Budget Information (hidden for kasbon, shown for legacy data) -->
                    <div v-if="prApprovalBudgetInfo && selectedPrApproval && selectedPrApproval.mode !== 'kasbon'" class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-chart-pie mr-2 text-blue-500"></i>
                            {{ prApprovalBudgetInfo.budget_type === 'PER_OUTLET' ? 'Informasi Budget Outlet' : 'Informasi Budget Category' }} - {{ getMonthName(prApprovalBudgetInfo.current_month) }} {{ prApprovalBudgetInfo.current_year }}
                            <span class="ml-2 text-sm font-normal text-gray-600 dark:text-gray-400">
                                ({{ prApprovalBudgetInfo.budget_type === 'PER_OUTLET' ? 'Per Outlet' : 'Global' }})
                            </span>
                        </h4>
                        
                        <!-- Outlet Budget Usage Info (for all budget types if outlet exists) -->
                        <div v-if="prApprovalBudgetInfo.outlet_info && prApprovalBudgetInfo.outlet_used_amount !== undefined" class="mb-4 p-4 bg-blue-100 dark:bg-blue-800/30 border border-blue-200 dark:border-blue-700 rounded-lg">
                            <div class="flex items-center justify-between mb-3">
                                <p class="text-sm font-semibold text-blue-600 dark:text-blue-400">
                                    <i class="fa fa-store mr-2"></i>
                                    <strong>Outlet:</strong> {{ prApprovalBudgetInfo.outlet_info.name }}
                                </p>
                            </div>
                            <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-purple-300 dark:border-purple-600">
                                <div class="text-xs font-medium text-purple-600 dark:text-purple-400 mb-1">
                                    <i class="fa fa-chart-bar mr-1"></i>
                                    Budget Terpakai oleh Outlet Ini
                                </div>
                                <div class="text-lg font-bold text-purple-800 dark:text-purple-200">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.outlet_used_amount || 0) }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Total penggunaan budget kategori ini oleh outlet {{ prApprovalBudgetInfo.outlet_info.name }} di bulan {{ getMonthName(prApprovalBudgetInfo.current_month) }} {{ prApprovalBudgetInfo.current_year }}
                                </div>
                            </div>
                        </div>
                        
                        <!-- Main Budget Summary -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border-2 border-blue-300 dark:border-blue-600">
                                <div class="text-sm font-medium text-blue-600 dark:text-blue-400 mb-1">
                                    <i class="fa fa-wallet mr-1"></i>
                                    {{ prApprovalBudgetInfo.budget_type === 'PER_OUTLET' ? 'Outlet Budget' : 'Total Budget' }}
                                </div>
                                <div class="text-xl font-bold text-blue-800 dark:text-blue-200">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(getPrTotalBudget()) }}
                                </div>
                                <div v-if="prApprovalBudgetInfo.budget_type === 'PER_OUTLET'" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Global: Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.category_budget) }}
                                </div>
                            </div>
                            <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border-2" :class="getPrRealRemainingAmount() < 0 ? 'border-red-300 dark:border-red-600' : 'border-green-300 dark:border-green-600'">
                                <div class="text-sm font-medium mb-1" :class="getPrRealRemainingAmount() < 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'">
                                    <i class="fa fa-coins mr-1"></i>
                                    Sisa Budget Real
                                </div>
                                <div class="text-xl font-bold" :class="getPrRealRemainingAmount() < 0 ? 'text-red-800 dark:text-red-200' : 'text-green-800 dark:text-green-200'">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(getPrRealRemainingAmount()) }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    (Budget - Approved - Unapproved)
                                    <br v-if="prApprovalBudgetInfo.retail_non_food_approved || prApprovalBudgetInfo.retail_non_food_pending" />
                                    <span v-if="prApprovalBudgetInfo.retail_non_food_approved || prApprovalBudgetInfo.retail_non_food_pending" class="text-xs">
                                        Termasuk Purchase Requisition & Retail Non Food
                                    </span>
                                </div>
                            </div>
                            <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border-2 border-orange-300 dark:border-orange-600">
                                <div class="text-sm font-medium text-orange-600 dark:text-orange-400 mb-1">
                                    <i class="fa fa-chart-line mr-1"></i>
                                    Budget Usage
                                </div>
                                <div class="text-xl font-bold text-orange-800 dark:text-orange-200">
                                    {{ Math.round(getPrUsagePercentage()) }}%
                                </div>
                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mt-2">
                                    <div class="h-2 rounded-full transition-all duration-300"
                                         :class="getBudgetProgressColor(getPrUsedAmount(), getPrTotalBudget())"
                                         :style="{ width: Math.min(getPrUsagePercentage(), 100) + '%' }">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Detailed Budget Breakdown -->
                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                            <h5 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                                <i class="fa fa-list-ul mr-2"></i>
                                Breakdown Budget
                            </h5>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <!-- Approved Amount -->
                                <div class="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-check-circle text-green-600 dark:text-green-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Sudah Di-Approved</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-green-800 dark:text-green-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.approved_amount || 0) }}
                                        </div>
                                        <div v-if="prApprovalBudgetInfo.retail_non_food_approved" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            (Termasuk Retail Non Food)
                                        </div>
                                    </div>
                                </div>

                                <!-- Unapproved Amount -->
                                <div class="flex items-center justify-between p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-clock text-yellow-600 dark:text-yellow-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Belum Di-Approved</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-yellow-800 dark:text-yellow-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.unapproved_amount || 0) }}
                                        </div>
                                        <div v-if="prApprovalBudgetInfo.retail_non_food_pending" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            (Termasuk Retail Non Food)
                                        </div>
                                    </div>
                                </div>

                                <!-- Retail Non Food Approved -->
                                <div v-if="prApprovalBudgetInfo.retail_non_food_approved" class="flex items-center justify-between p-3 bg-teal-50 dark:bg-teal-900/20 rounded-lg border border-teal-200 dark:border-teal-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-store text-teal-600 dark:text-teal-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Retail Non Food (Approved)</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-teal-800 dark:text-teal-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.retail_non_food_approved || 0) }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Retail Non Food Pending -->
                                <div v-if="prApprovalBudgetInfo.retail_non_food_pending" class="flex items-center justify-between p-3 bg-amber-50 dark:bg-amber-900/20 rounded-lg border border-amber-200 dark:border-amber-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-store text-amber-600 dark:text-amber-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Retail Non Food (Pending)</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-amber-800 dark:text-amber-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.retail_non_food_pending || 0) }}
                                        </div>
                                    </div>
                                </div>

                                <!-- PO Created Amount -->
                                <div class="flex items-center justify-between p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-shopping-cart text-blue-600 dark:text-blue-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Sudah Dibuat PO</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-blue-800 dark:text-blue-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.po_created_amount || 0) }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Paid Amount -->
                                <div class="flex items-center justify-between p-3 bg-emerald-50 dark:bg-emerald-900/20 rounded-lg border border-emerald-200 dark:border-emerald-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-check-double text-emerald-600 dark:text-emerald-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Sudah Di-Bayar</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-emerald-800 dark:text-emerald-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.paid_amount || 0) }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Unpaid Amount -->
                                <div class="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg border border-orange-200 dark:border-orange-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-exclamation-circle text-orange-600 dark:text-orange-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Belum Di-Bayar</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-orange-800 dark:text-orange-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(prApprovalBudgetInfo.unpaid_amount || 0) }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            (PO sudah dibuat)
                                        </div>
                                    </div>
                                </div>

                                <!-- Used This Month (Total) -->
                                <div class="flex items-center justify-between p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg border border-purple-200 dark:border-purple-700">
                                    <div class="flex items-center">
                                        <i class="fa fa-chart-bar text-purple-600 dark:text-purple-400 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total Terpakai Bulan Ini</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-bold text-purple-800 dark:text-purple-200">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(getPrUsedAmount()) }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Budget Breakdown Detail -->
                        <div v-if="prApprovalBudgetInfo.breakdown" class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-600">
                            <h5 class="text-sm font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                <i class="fa fa-list-ul text-blue-500"></i>Budget Breakdown Detail
                            </h5>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-blue-100 dark:border-blue-800 shadow-sm">
                                    <p class="text-blue-600 dark:text-blue-400 font-medium text-sm mb-1">PR</p>
                                    <p class="text-lg font-bold text-blue-800 dark:text-blue-200">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(prApprovalBudgetInfo.breakdown.pr_total || 0) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total PR items<br>yang sudah dibuat</p>
                                </div>
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-blue-100 dark:border-blue-800 shadow-sm">
                                    <p class="text-blue-600 dark:text-blue-400 font-medium text-sm mb-1">PO</p>
                                    <p class="text-lg font-bold text-blue-800 dark:text-blue-200">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(prApprovalBudgetInfo.breakdown.po_total || 0) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total PO items<br>yang sudah dibuat</p>
                                </div>
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-purple-100 dark:border-purple-800 shadow-sm">
                                    <p class="text-purple-600 dark:text-purple-400 font-medium text-sm mb-1">Retail Non Food</p>
                                    <p class="text-lg font-bold text-purple-600 dark:text-purple-300">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(prApprovalBudgetInfo.breakdown.retail_non_food || 0) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Status: Approved</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Warning Messages -->
                        <div v-if="getPrRealRemainingAmount() < 0" class="mt-4 p-3 bg-red-100 dark:bg-red-900/20 border border-red-300 dark:border-red-700 rounded text-red-800 dark:text-red-400 text-sm">
                            <i class="fa fa-exclamation-triangle mr-2"></i>
                            <strong>Budget Exceeded!</strong> 
                            <span v-if="prApprovalBudgetInfo.budget_type === 'PER_OUTLET'">
                                This outlet has exceeded its monthly budget limit.
                            </span>
                            <span v-else>
                                This category has exceeded its monthly budget limit.
                            </span>
                        </div>
                        <div v-else-if="getPrRealRemainingAmount() < (getPrTotalBudget() * 0.1)" class="mt-4 p-3 bg-yellow-100 dark:bg-yellow-900/20 border border-yellow-300 dark:border-yellow-700 rounded text-yellow-800 dark:text-yellow-400 text-sm">
                            <i class="fa fa-exclamation-circle mr-2"></i>
                            <strong>Budget Warning!</strong> Only Rp {{ new Intl.NumberFormat('id-ID').format(getPrRealRemainingAmount()) }} remaining.
                        </div>
                    </div>

                    <!-- Travel Application Specific Fields -->
                    <div v-if="selectedPrApproval.mode === 'travel_application'" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-plane mr-2 text-purple-500"></i>
                            Informasi Perjalanan Dinas
                        </h4>
                        <div class="space-y-4">
                            <div v-if="prModeSpecificData && prModeSpecificData.travel_outlets && prModeSpecificData.travel_outlets.length > 0">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Outlet Tujuan Perjalanan Dinas</div>
                                <div class="flex flex-wrap gap-2">
                                    <span v-for="outlet in prModeSpecificData.travel_outlets" :key="outlet.id"
                                          class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-purple-100 dark:bg-purple-900 text-purple-800 dark:text-purple-200">
                                        <i class="fa fa-store mr-2"></i>
                                        {{ outlet.name }}
                                    </span>
                                </div>
                            </div>
                            <div v-if="prModeSpecificData && prModeSpecificData.travel_agenda">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fa fa-calendar-check mr-2 text-purple-500"></i>
                                    Agenda Kerja
                                </div>
                                <div class="text-gray-900 dark:text-white bg-white dark:bg-gray-800 p-4 rounded-lg border-2 border-purple-200 dark:border-purple-700 whitespace-pre-wrap leading-relaxed">
                                    {{ prModeSpecificData.travel_agenda }}
                                </div>
                            </div>
                            <div v-else-if="selectedPrApproval.description && !prModeSpecificData">
                                <!-- Fallback: use description as agenda for old data -->
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fa fa-calendar-check mr-2 text-purple-500"></i>
                                    Agenda Kerja
                                </div>
                                <div class="text-gray-900 dark:text-white bg-white dark:bg-gray-800 p-4 rounded-lg border-2 border-purple-200 dark:border-purple-700 whitespace-pre-wrap leading-relaxed">
                                    {{ selectedPrApproval.description }}
                                </div>
                            </div>
                            <div v-if="prModeSpecificData && prModeSpecificData.travel_notes">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <i class="fa fa-sticky-note mr-2 text-purple-500"></i>
                                    Notes
                                </div>
                                <div class="text-gray-900 dark:text-white bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-600 whitespace-pre-wrap">{{ prModeSpecificData.travel_notes }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Kasbon Specific Fields -->
                    <div v-if="selectedPrApproval.mode === 'kasbon' && prModeSpecificData" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-money-bill-wave mr-2 text-orange-500"></i>
                            Informasi Kasbon
                        </h4>
                        <p class="text-xs text-gray-600 dark:text-gray-400 mb-4">
                            Sebagai approver Anda dapat mengubah nilai kasbon dan termin sebelum menyetujui. Perubahan hanya disimpan jika Anda mengedit field di bawah; approve tanpa mengubah tidak mengubah nominal pengaju.
                        </p>
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Nilai Kasbon (Rp)</label>
                                <input
                                    v-model="prApprovalKasbonAmountInput"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    placeholder="contoh: 2750000 atau 2.750.000"
                                    class="w-full max-w-md rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                                />
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Angka saja (contoh: 2750000). Hindari format dengan ,00 di akhir.</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Termin potong gaji</label>
                                <input
                                    v-model="prApprovalKasbonTerminInput"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    placeholder="contoh: 4"
                                    class="w-full max-w-xs rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                                />
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Jumlah kali potong gaji (1–255).</p>
                            </div>
                            <div v-if="prModeSpecificData.kasbon_reason">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reason / Alasan Kasbon</div>
                                <div class="text-gray-900 dark:text-white bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-600 whitespace-pre-wrap">{{ prModeSpecificData.kasbon_reason }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Items - Grouped by Outlet and Category for pr_ops, purchase_payment, and pr_assets -->
                    <!-- Also handle old data: if mode is null/undefined, check if items have outlet_id/category_id to determine display -->
                    <div v-if="selectedPrApproval.items && selectedPrApproval.items.length > 0 && (['pr_ops', 'purchase_payment', 'pr_assets'].includes(selectedPrApproval.mode) || (!selectedPrApproval.mode && selectedPrApproval.items.some(item => item.outlet_id || item.category_id)))" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="space-y-6">
                            <div v-for="(outletGroup, outletId) in getGroupedItems(selectedPrApproval.items)" :key="outletId" class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-600">
                                <h5 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center">
                                    <i class="fa fa-store mr-2 text-blue-500"></i>
                                    Outlet: {{ outletGroup.outlet_name }}
                                </h5>
                                <div class="space-y-4">
                                    <div v-for="(categoryGroup, categoryId) in outletGroup.categories" :key="categoryId" class="ml-4 border-l-2 border-gray-300 dark:border-gray-600 pl-4">
                                        <h6 class="text-xs font-semibold text-gray-700 dark:text-gray-400 mb-2">
                                            <i class="fa fa-tag mr-1"></i>
                                            Category: {{ categoryGroup.category_name }}
                                        </h6>
                                        <div class="overflow-x-auto">
                                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                                <thead class="bg-gray-100 dark:bg-gray-600">
                                                    <tr>
                                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Item Name</th>
                                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit</th>
                                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit Price</th>
                                                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                                                    <tr v-for="item in categoryGroup.items" :key="item.id">
                                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">
                                                            {{ item.item_name }}
                                                            <div v-if="item.item_type === 'allowance' && item.allowance_recipient_name" class="text-xs text-gray-500 mt-1">
                                                                <i class="fa fa-user mr-1"></i>
                                                                Penerima: {{ item.allowance_recipient_name }}
                                                                <span v-if="item.allowance_account_number"> | No. Rek: {{ item.allowance_account_number }}</span>
                                                            </div>
                                                            <div v-if="item.item_type === 'others' && item.others_notes" class="text-xs text-gray-500 mt-1">
                                                                <i class="fa fa-sticky-note mr-1"></i>
                                                                Notes: {{ item.others_notes }}
                                                            </div>
                                                        </td>
                                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.qty }}</td>
                                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit }}</td>
                                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">Rp {{ new Intl.NumberFormat('id-ID').format(item.unit_price) }}</td>
                                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white text-right">Rp {{ new Intl.NumberFormat('id-ID').format(item.subtotal) }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items - Simple table for other modes (travel_application) or old data without mode -->
                    <div v-if="selectedPrApproval.items && selectedPrApproval.items.length > 0 && !['pr_ops', 'purchase_payment', 'pr_assets', 'kasbon'].includes(selectedPrApproval.mode) && (!selectedPrApproval.mode || !selectedPrApproval.items.some(item => item.outlet_id || item.category_id))" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Item Name</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit Price</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr v-for="item in selectedPrApproval.items" :key="item.id">
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">
                                            {{ item.item_name }}
                                            <div v-if="item.item_type === 'allowance' && item.allowance_recipient_name" class="text-xs text-gray-500 mt-1">
                                                <i class="fa fa-user mr-1"></i>
                                                Penerima: {{ item.allowance_recipient_name }}
                                                <span v-if="item.allowance_account_number"> | No. Rek: {{ item.allowance_account_number }}</span>
                                            </div>
                                            <div v-if="item.item_type === 'others' && item.others_notes" class="text-xs text-gray-500 mt-1">
                                                <i class="fa fa-sticky-note mr-1"></i>
                                                Notes: {{ item.others_notes }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.qty }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">Rp {{ new Intl.NumberFormat('id-ID').format(item.unit_price) }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white text-right">Rp {{ new Intl.NumberFormat('id-ID').format(item.subtotal) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Attachments - Grouped by Outlet for pr_ops, purchase_payment, and pr_assets -->
                    <!-- Also handle old data: if mode is null/undefined, check if attachments have outlet_id to determine display -->
                    <div v-if="selectedPrApproval.attachments && selectedPrApproval.attachments.length > 0 && (['pr_ops', 'purchase_payment', 'pr_assets'].includes(selectedPrApproval.mode) || (!selectedPrApproval.mode && selectedPrApproval.attachments.some(att => att.outlet_id)))" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3 flex items-center">
                            <i class="fa fa-paperclip mr-2 text-blue-500"></i>
                            Attachments
                            <span class="ml-2 bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                {{ selectedPrApproval.attachments.length }}
                            </span>
                        </h4>
                        
                        <div class="space-y-4">
                            <div v-for="(outletGroup, outletId) in getGroupedAttachments(selectedPrApproval.attachments)" :key="outletId" class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-600">
                                <h5 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center">
                                    <i class="fa fa-store mr-2 text-blue-500"></i>
                                    Outlet: {{ outletGroup.outlet_name }}
                                    <span class="ml-2 bg-gray-100 text-gray-800 text-xs font-medium px-2 py-0.5 rounded-full">
                                        {{ outletGroup.attachments.length }}
                                    </span>
                                </h5>
                                <div class="flex flex-wrap gap-3">
                                    <!-- Image attachments with thumbnail -->
                                    <div v-for="attachment in outletGroup.attachments" 
                                         :key="attachment.id"
                                         class="relative">
                                        <div v-if="isImageFile(attachment.file_name)" 
                                             @click="openLightbox(attachment)"
                                             class="cursor-pointer group">
                                            <img :src="`/purchase-requisitions/attachments/${attachment.id}/download`" 
                                                 :alt="attachment.file_name"
                                                 class="w-24 h-24 object-cover rounded border-2 border-blue-200 dark:border-blue-700 hover:border-blue-400 dark:hover:border-blue-500 transition-all hover:scale-105 shadow-md"
                                                 @error="handleImageError($event)" />
                                            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 rounded transition-all flex items-center justify-center">
                                                <i class="fa fa-search-plus text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                            </div>
                                            <div class="text-xs text-gray-600 dark:text-gray-400 mt-1 truncate w-24" :title="attachment.file_name">
                                                {{ attachment.file_name }}
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-500 mt-0.5">
                                                {{ formatFileSize(attachment.file_size) }}
                                            </div>
                                        </div>
                                        <!-- PDF/DOC attachments - direct download -->
                                        <a v-else
                                           :href="`/purchase-requisitions/attachments/${attachment.id}/download`" 
                                           @click="handleFileDownload($event, attachment.file_name)"
                                           class="inline-flex flex-col items-center px-3 py-2 bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 rounded text-sm hover:bg-blue-200 dark:hover:bg-blue-800 transition min-w-[120px]">
                                            <i :class="getFileIcon(attachment.file_name) + ' text-2xl mb-1'"></i>
                                            <span class="text-xs text-center break-words">{{ attachment.file_name }}</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ formatFileSize(attachment.file_size) }}</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Attachments - Simple list for other modes or old data without outlet_id -->
                    <div v-if="selectedPrApproval.attachments && selectedPrApproval.attachments.length > 0 && !['pr_ops', 'purchase_payment', 'pr_assets'].includes(selectedPrApproval.mode) && (!selectedPrApproval.mode || !selectedPrApproval.attachments.some(att => att.outlet_id))" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3 flex items-center">
                            <i class="fa fa-paperclip mr-2 text-blue-500"></i>
                            Attachments
                            <span class="ml-2 bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                {{ selectedPrApproval.attachments.length }}
                            </span>
                        </h4>
                        
                        <div class="flex flex-wrap gap-3">
                            <!-- Image attachments with thumbnail -->
                            <div v-for="attachment in selectedPrApproval.attachments" 
                                 :key="attachment.id"
                                 class="relative">
                                <div v-if="isImageFile(attachment.file_name)" 
                                     @click="openLightbox(attachment)"
                                     class="cursor-pointer group">
                                    <img :src="`/purchase-requisitions/attachments/${attachment.id}/download`" 
                                         :alt="attachment.file_name"
                                         class="w-24 h-24 object-cover rounded border-2 border-blue-200 dark:border-blue-700 hover:border-blue-400 dark:hover:border-blue-500 transition-all hover:scale-105 shadow-md"
                                         @error="handleImageError($event)" />
                                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 rounded transition-all flex items-center justify-center">
                                        <i class="fa fa-search-plus text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400 mt-1 truncate w-24" :title="attachment.file_name">
                                        {{ attachment.file_name }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-500 mt-0.5">
                                        {{ formatFileSize(attachment.file_size) }}
                                    </div>
                                </div>
                                <!-- PDF/DOC attachments - direct download -->
                                <a v-else
                                   :href="`/purchase-requisitions/attachments/${attachment.id}/download`" 
                                   @click="handleFileDownload($event, attachment.file_name)"
                                   class="inline-flex flex-col items-center px-3 py-2 bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 rounded text-sm hover:bg-blue-200 dark:hover:bg-blue-800 transition min-w-[120px]">
                                    <i :class="getFileIcon(attachment.file_name) + ' text-2xl mb-1'"></i>
                                    <span class="text-xs text-center break-words">{{ attachment.file_name }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ formatFileSize(attachment.file_size) }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Flow -->
                    <div v-if="selectedPrApproval.approval_flows && selectedPrApproval.approval_flows.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3 flex items-center">
                            <i class="fa fa-users mr-2 text-blue-500"></i>
                            Approval Flow
                            <span class="ml-2 bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                {{ selectedPrApproval.approval_flows.length }} Approver{{ selectedPrApproval.approval_flows.length > 1 ? 's' : '' }}
                            </span>
                        </h4>
                        <div class="space-y-3">
                            <div v-for="flow in selectedPrApproval.approval_flows.sort((a, b) => (a.approval_level || 0) - (b.approval_level || 0))" :key="flow.id"
                                 class="flex items-center justify-between p-4 bg-white dark:bg-gray-800 border-2 rounded-lg shadow-sm"
                                 :class="getApprovalFlowClass(flow.status)">
                                <div class="flex items-center space-x-4 flex-1">
                                    <div class="flex-shrink-0">
                                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full text-sm font-bold"
                                              :class="flow.status === 'APPROVED' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 
                                                      flow.status === 'REJECTED' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 
                                                      'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200'">
                                            {{ flow.approval_level || '?' }}
                                        </span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-1">
                                            <div class="font-semibold text-gray-900 dark:text-white text-base">
                                                {{ flow.approver?.nama_lengkap || flow.approver?.name || 'Unknown Approver' }}
                                            </div>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                                  :class="getApprovalStatusTextClass(flow.status)">
                                                {{ flow.status }}
                                            </span>
                                        </div>
                                        <div v-if="flow.approver?.email" class="text-sm text-gray-600 dark:text-gray-400 mb-1">
                                            <i class="fa fa-envelope mr-1"></i>{{ flow.approver.email }}
                                        </div>
                                        <div v-if="flow.approver?.jabatan?.nama_jabatan" class="text-xs text-blue-600 dark:text-blue-400 font-medium mb-2">
                                            <i class="fa fa-briefcase mr-1"></i>{{ flow.approver.jabatan.nama_jabatan }}
                                        </div>
                                        <div v-if="flow.comments" class="mt-2 p-2 bg-gray-50 dark:bg-gray-700 rounded text-xs text-gray-700 dark:text-gray-300">
                                            <i class="fa fa-comment mr-1"></i><strong>Comments:</strong> {{ flow.comments }}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex-shrink-0 text-right ml-4">
                                    <div v-if="flow.approved_at" class="text-sm font-medium text-green-600 dark:text-green-400 mb-1">
                                        <i class="fa fa-check-circle mr-1"></i>Approved
                                    </div>
                                    <div v-if="flow.approved_at" class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ new Date(flow.approved_at).toLocaleDateString('id-ID', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' }) }}
                                    </div>
                                    <div v-if="flow.approved_at" class="text-xs text-gray-500 dark:text-gray-500">
                                        {{ new Date(flow.approved_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-sm font-medium text-red-600 dark:text-red-400 mb-1">
                                        <i class="fa fa-times-circle mr-1"></i>Rejected
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ new Date(flow.rejected_at).toLocaleDateString('id-ID', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' }) }}
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-xs text-gray-500 dark:text-gray-500">
                                        {{ new Date(flow.rejected_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}
                                    </div>
                                    <div v-if="flow.status === 'PENDING'" class="text-xs text-yellow-600 dark:text-yellow-400 mt-2">
                                        <i class="fa fa-clock mr-1"></i>Menunggu Approval
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Comments Section -->
                    <div class="mt-4">
                        <PurchaseRequisitionCommentSection
                            v-if="selectedPrApproval && selectedPrApproval.id"
                            :key="`comment-section-pr-${selectedPrApproval.id}`"
                            :purchase-requisition-id="selectedPrApproval.id"
                            :current-user-id="user.id"
                            :unread-count="0"
                            @comment-added="handleCommentAdded"
                            @comment-updated="handleCommentUpdated"
                            @comment-deleted="handleCommentDeleted"
                        />
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showPrApprovalModal = false" 
                            class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                    <button @click="approvePr(selectedPrApproval.id)" 
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button @click="showRejectPrModal(selectedPrApproval.id)" 
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- WFH Approval Detail Modal -->
        <div v-if="showWfhApprovalModal && selectedWfhApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showWfhApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa-solid fa-house-laptop mr-2 text-teal-500"></i>
                        Detail Pengajuan WFH
                    </h3>
                    <button @click="showWfhApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6">
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Nomor</div>
                                <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ selectedWfhApproval.number }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Status</div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    {{ selectedWfhApproval.status }}
                                </span>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Karyawan</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedWfhApproval.user?.nama_lengkap || '-' }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Jabatan</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedWfhApproval.user?.jabatan?.nama_jabatan || '-' }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal WFH</div>
                                <div class="text-gray-900 dark:text-white">{{ formatDate(selectedWfhApproval.wfh_date) }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Shift</div>
                                <div class="text-gray-900 dark:text-white">
                                    {{ selectedWfhApproval.shift_name || '-' }}
                                    ({{ formatWfhTime(selectedWfhApproval.time_start) }} – {{ formatWfhTime(selectedWfhApproval.time_end) }})
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Alasan</div>
                                <div class="text-gray-900 dark:text-white mt-1 whitespace-pre-wrap">{{ selectedWfhApproval.reason }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">List yang dikerjakan</h4>
                        <ol class="list-decimal list-inside space-y-1 text-sm text-gray-800 dark:text-gray-200">
                            <li v-for="task in selectedWfhApproval.tasks || []" :key="task.id">{{ task.description }}</li>
                        </ol>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Approval Flow</h4>
                        <div class="space-y-2">
                            <div
                                v-for="flow in (selectedWfhApproval.approval_flows || []).slice().sort((a, b) => a.approval_level - b.approval_level)"
                                :key="flow.id"
                                class="flex items-center justify-between p-3 rounded-lg"
                                :class="flow.status === 'APPROVED' ? 'bg-green-100' : flow.status === 'REJECTED' ? 'bg-red-100' : 'bg-gray-100'"
                            >
                                <div>
                                    <div class="text-xs font-semibold text-teal-600">Level {{ flow.approval_level }}</div>
                                    <div class="font-medium text-gray-900">{{ flow.approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <span
                                    class="px-2 py-1 rounded text-xs font-medium text-white"
                                    :class="flow.status === 'APPROVED' ? 'bg-green-500' : flow.status === 'REJECTED' ? 'bg-red-500' : 'bg-amber-500'"
                                >
                                    {{ flow.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button
                        @click="showWfhApprovalModal = false"
                        class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        Tutup
                    </button>
                    <button
                        v-if="selectedWfhApproval.can_approve"
                        @click="approveWfh(selectedWfhApproval.id)"
                        class="px-4 py-2 bg-teal-600 text-white rounded-md hover:bg-teal-700 transition-colors"
                    >
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button
                        v-if="selectedWfhApproval.can_approve"
                        @click="showRejectWfhModal(selectedWfhApproval.id)"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors"
                    >
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- All WFH Modal -->
        <div v-if="showAllWfhModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showAllWfhModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Semua WFH Pending</h3>
                    <button @click="showAllWfhModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>
                <div class="space-y-2">
                    <div
                        v-for="wfh in pendingWfhApprovals"
                        :key="'all-wfh-' + wfh.id"
                        @click="showWfhApprovalDetails(wfh.id)"
                        class="p-3 rounded-lg cursor-pointer border hover:border-teal-400 bg-gray-50 hover:bg-teal-50"
                    >
                        <div class="font-semibold text-sm">{{ wfh.number }}</div>
                        <div class="text-xs text-gray-500">
                            {{ wfh.user?.nama_lengkap || '-' }} · {{ formatDate(wfh.wfh_date) }} · {{ wfh.approver_name || `Level ${wfh.approval_level || 1}` }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Marcomm Tracker Approval Detail Modal -->
        <div v-if="showMarcommApprovalModal && selectedMarcommApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showMarcommApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa-solid fa-bullhorn mr-2 text-pink-500"></i>
                        Detail Marcomm Tracker
                    </h3>
                    <button @click="showMarcommApprovalModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="bg-pink-50 dark:bg-pink-900/20 p-4 rounded-lg grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <div>
                            <div class="text-xs text-gray-500">Nomor</div>
                            <div class="font-semibold">{{ selectedMarcommApproval.number }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Job Category</div>
                            <div class="font-semibold">{{ selectedMarcommApproval.job_category }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">PIC</div>
                            <div class="font-semibold">{{ selectedMarcommApproval.pic?.nama_lengkap || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Due Date</div>
                            <div class="font-semibold">{{ formatDate(selectedMarcommApproval.due_date) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Job Status</div>
                            <div class="font-semibold">{{ selectedMarcommApproval.job_status_label || selectedMarcommApproval.job_status }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Creator</div>
                            <div class="font-semibold">{{ selectedMarcommApproval.creator?.nama_lengkap || '-' }}</div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-2">Task</h4>
                        <div class="text-sm prose prose-sm max-w-none" v-html="selectedMarcommApproval.task || '-'"></div>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Approval Flow</h4>
                        <div class="space-y-2">
                            <div
                                v-for="flow in (selectedMarcommApproval.approval_flows || []).slice().sort((a, b) => a.approval_level - b.approval_level)"
                                :key="flow.id"
                                class="flex items-center justify-between p-3 rounded-lg"
                                :class="flow.status === 'APPROVED' ? 'bg-green-100' : flow.status === 'REJECTED' ? 'bg-red-100' : 'bg-gray-100'"
                            >
                                <div>
                                    <div class="text-xs font-semibold text-pink-600">Level {{ flow.approval_level }}</div>
                                    <div class="font-medium text-gray-900">{{ flow.approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <span
                                    class="px-2 py-1 rounded text-xs font-medium text-white"
                                    :class="flow.status === 'APPROVED' ? 'bg-green-500' : flow.status === 'REJECTED' ? 'bg-red-500' : 'bg-amber-500'"
                                >
                                    {{ flow.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button
                        @click="showMarcommApprovalModal = false"
                        class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        Tutup
                    </button>
                    <button
                        v-if="selectedMarcommApproval.can_approve"
                        @click="approveMarcomm(selectedMarcommApproval.id)"
                        class="px-4 py-2 bg-pink-600 text-white rounded-md hover:bg-pink-700 transition-colors"
                    >
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button
                        v-if="selectedMarcommApproval.can_approve"
                        @click="showRejectMarcommModal(selectedMarcommApproval.id)"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors"
                    >
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- All Marcomm Tracker Modal -->
        <div v-if="showAllMarcommModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showAllMarcommModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Semua Marcomm Tracker Pending</h3>
                    <button @click="showAllMarcommModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>
                <div class="space-y-2">
                    <div
                        v-for="mt in pendingMarcommApprovals"
                        :key="'all-marcomm-' + mt.id"
                        @click="showMarcommApprovalDetails(mt.id)"
                        class="p-3 rounded-lg cursor-pointer border hover:border-pink-400 bg-gray-50 hover:bg-pink-50"
                    >
                        <div class="font-semibold text-sm">{{ mt.number }}</div>
                        <div class="text-xs text-gray-500">
                            {{ mt.job_category }} · {{ mt.pic?.nama_lengkap || '-' }} · {{ mt.approver_name || `Level ${mt.approval_level || 1}` }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Restaurant Event Order Approval Detail Modal -->
        <div v-if="showSalesLeadReoApprovalModal && selectedSalesLeadReoApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showSalesLeadReoApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-5xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa-solid fa-file-signature mr-2 text-amber-500"></i>
                        Detail Restaurant Event Order
                    </h3>
                    <button @click="showSalesLeadReoApprovalModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <div>
                            <div class="text-xs text-gray-500">REO No</div>
                            <div class="font-semibold">{{ selectedSalesLeadReoApproval.number }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Sales Lead</div>
                            <div class="font-semibold">{{ selectedSalesLeadReoApproval.sales_lead?.number || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Company</div>
                            <div class="font-semibold">{{ selectedSalesLeadReoApproval.company_name }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Type of Event</div>
                            <div class="font-semibold">{{ selectedSalesLeadReoApproval.sales_lead?.type_of_event || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Sales Person</div>
                            <div class="font-semibold">{{ selectedSalesLeadReoApproval.sales_person_name || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Venue / Set Up</div>
                            <div class="font-semibold">{{ selectedSalesLeadReoApproval.venue_setup || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">PAX</div>
                            <div class="font-semibold">{{ selectedSalesLeadReoApproval.pax ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Total Amount</div>
                            <div class="font-semibold">{{ formatReoMoney(selectedSalesLeadReoApproval.total_amount) }}</div>
                        </div>
                        <div class="md:col-span-2" v-if="selectedSalesLeadReoApproval.sign_board">
                            <div class="text-xs text-gray-500">Sign Board</div>
                            <div class="font-semibold whitespace-pre-wrap">{{ selectedSalesLeadReoApproval.sign_board }}</div>
                        </div>
                    </div>

                    <div class="border rounded-lg overflow-hidden">
                        <div class="px-4 py-2 bg-gray-50 dark:bg-gray-700 text-sm font-semibold text-gray-900 dark:text-white">Revenue Breakdown</div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs">
                                <thead class="bg-gray-50 dark:bg-gray-700/80">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Date</th>
                                        <th class="px-3 py-2 text-left">Arrangement</th>
                                        <th class="px-3 py-2 text-center">Qty</th>
                                        <th class="px-3 py-2 text-center">Days</th>
                                        <th class="px-3 py-2 text-right">Rate ++</th>
                                        <th class="px-3 py-2 text-right">Rate Nett</th>
                                        <th class="px-3 py-2 text-right">Total Amount ++</th>
                                        <th class="px-3 py-2 text-right">Total Amount Nett</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, i) in (selectedSalesLeadReoApproval.revenue_items || [])"
                                        :key="'reo-rev-' + i"
                                        class="border-t"
                                    >
                                        <td class="px-3 py-2">{{ row.date || (row.date_arrangement || '').split(' ')[0] || '-' }}</td>
                                        <td class="px-3 py-2">{{ row.arrangement || row.date_arrangement || '-' }}</td>
                                        <td class="px-3 py-2 text-center">{{ row.qty ?? '-' }}</td>
                                        <td class="px-3 py-2 text-center">{{ row.days ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right">{{ formatReoMoney(row.rate) }}</td>
                                        <td class="px-3 py-2 text-right">{{ formatReoMoney(row.rate_nett) }}</td>
                                        <td class="px-3 py-2 text-right">{{ formatReoMoney(row.total_amount ?? row.breakdown) }}</td>
                                        <td class="px-3 py-2 text-right">{{ formatReoMoney(row.total_amount_nett ?? row.breakdown_nett) }}</td>
                                    </tr>
                                    <tr v-if="!(selectedSalesLeadReoApproval.revenue_items || []).length">
                                        <td colspan="8" class="px-3 py-3 text-center text-gray-400">Tidak ada revenue item</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="px-4 py-3 text-xs grid grid-cols-2 md:grid-cols-4 gap-2 border-t bg-gray-50 dark:bg-gray-700/50">
                            <div>Fee {{ selectedSalesLeadReoApproval.catering_fee_percent }}%: <b>{{ formatReoMoney(selectedSalesLeadReoApproval.catering_fee_amount) }}</b></div>
                            <div>Restaurant Rev: <b>{{ formatReoMoney(selectedSalesLeadReoApproval.total_restaurant_revenue) }}</b></div>
                            <div>Transaction: <b>{{ formatReoMoney(selectedSalesLeadReoApproval.total_transaction) }}</b></div>
                            <div>Total Amount: <b>{{ formatReoMoney(selectedSalesLeadReoApproval.total_amount) }}</b></div>
                        </div>
                    </div>

                    <div class="border rounded-lg overflow-hidden">
                        <div class="px-4 py-2 bg-gray-50 dark:bg-gray-700 text-sm font-semibold text-gray-900 dark:text-white">
                            Event Detail
                            <span class="font-normal text-gray-500 ml-2">Date of Event: {{ selectedSalesLeadReoApproval.date_of_event || '-' }}</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs">
                                <thead class="bg-gray-50 dark:bg-gray-700/80">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Time</th>
                                        <th class="px-3 py-2 text-left">Meals</th>
                                        <th class="px-3 py-2 text-left">Venue</th>
                                        <th class="px-3 py-2 text-center">Pax</th>
                                        <th class="px-3 py-2 text-left">Set Up</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, i) in (selectedSalesLeadReoApproval.time_of_event || [])"
                                        :key="'reo-evt-' + i"
                                        class="border-t"
                                    >
                                        <td class="px-3 py-2">{{ row.time || '-' }}</td>
                                        <td class="px-3 py-2">{{ row.meals || '-' }}</td>
                                        <td class="px-3 py-2">{{ row.venue || row.venue_setup || '-' }}</td>
                                        <td class="px-3 py-2 text-center">{{ row.pax ?? '-' }}</td>
                                        <td class="px-3 py-2">{{ row.set_up || '-' }}</td>
                                    </tr>
                                    <tr v-if="!(selectedSalesLeadReoApproval.time_of_event || []).length">
                                        <td colspan="5" class="px-3 py-3 text-center text-gray-400">Tidak ada event detail</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <div class="border rounded-lg p-3">
                            <div class="text-xs font-semibold text-gray-500 mb-1">Kitchen</div>
                            <div class="whitespace-pre-wrap text-gray-900 dark:text-gray-100">{{ selectedSalesLeadReoApproval.kitchen_maintenance || '-' }}</div>
                        </div>
                        <div class="border rounded-lg p-3">
                            <div class="text-xs font-semibold text-gray-500 mb-1">Maintenance</div>
                            <div class="whitespace-pre-wrap text-gray-900 dark:text-gray-100">{{ selectedSalesLeadReoApproval.maintenance || '-' }}</div>
                        </div>
                        <div class="border rounded-lg p-3">
                            <div class="text-xs font-semibold text-gray-500 mb-1">Billing Instruction / Accounting</div>
                            <div class="whitespace-pre-wrap text-gray-900 dark:text-gray-100">{{ selectedSalesLeadReoApproval.billing_instruction || '-' }}</div>
                        </div>
                        <div class="border rounded-lg p-3">
                            <div class="text-xs font-semibold text-gray-500 mb-1">Marcom</div>
                            <div class="whitespace-pre-wrap text-gray-900 dark:text-gray-100">{{ selectedSalesLeadReoApproval.marcom || '-' }}</div>
                        </div>
                    </div>

                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-white mb-2">Approval Flow</h4>
                        <div class="space-y-2">
                            <div
                                v-for="flow in (selectedSalesLeadReoApproval.approvals || [])"
                                :key="'reo-flow-' + flow.id"
                                class="flex items-center justify-between p-3 rounded-lg border bg-gray-50"
                            >
                                <div>
                                    <div class="text-xs font-semibold text-amber-600">Level {{ flow.approval_level }}</div>
                                    <div class="font-medium text-gray-900">{{ flow.approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <span
                                    class="px-2 py-1 rounded text-xs font-medium text-white"
                                    :class="flow.status === 'APPROVED' ? 'bg-green-500' : flow.status === 'REJECTED' ? 'bg-red-500' : 'bg-amber-500'"
                                >
                                    {{ flow.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <a
                        :href="`/sales-lead-reos/${selectedSalesLeadReoApproval.id}`"
                        class="px-4 py-2 text-amber-700 border border-amber-300 rounded-md hover:bg-amber-50 transition-colors"
                    >
                        Buka Detail
                    </a>
                    <button
                        @click="showSalesLeadReoApprovalModal = false"
                        class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        Tutup
                    </button>
                    <button
                        v-if="selectedSalesLeadReoApproval.can_approve"
                        @click="approveSalesLeadReo(selectedSalesLeadReoApproval.id)"
                        class="px-4 py-2 bg-amber-500 text-white rounded-md hover:bg-amber-600 transition-colors"
                    >
                        <i class="fa fa-signature mr-2"></i>Approve (E-Signature)
                    </button>
                    <button
                        v-if="selectedSalesLeadReoApproval.can_approve"
                        @click="showRejectSalesLeadReoModal(selectedSalesLeadReoApproval.id)"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors"
                    >
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- All Sales Lead REO Modal -->
        <div v-if="showAllSalesLeadReoModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showAllSalesLeadReoModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Semua REO Pending</h3>
                    <button @click="showAllSalesLeadReoModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>
                <div class="space-y-2">
                    <div
                        v-for="reo in pendingSalesLeadReoApprovals"
                        :key="'all-reo-' + reo.id"
                        @click="showSalesLeadReoApprovalDetails(reo.id)"
                        class="p-3 rounded-lg cursor-pointer border hover:border-amber-400 bg-gray-50 hover:bg-amber-50"
                    >
                        <div class="font-semibold text-sm">{{ reo.number }}</div>
                        <div class="text-xs text-gray-500">
                            {{ reo.company_name }} · {{ reo.approver_name || `Level ${reo.approval_level || 1}` }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tasking Plan Approval Detail Modal -->
        <div v-if="showContentPlanApprovalModal && selectedContentPlanApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showContentPlanApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa-solid fa-calendar-days mr-2 text-violet-500"></i>
                        Detail Tasking Plan
                    </h3>
                    <button @click="showContentPlanApprovalModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="bg-violet-50 dark:bg-violet-900/20 p-4 rounded-lg grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <div>
                            <div class="text-xs text-gray-500">Nomor TP</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.number }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Created By</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.creator?.nama_lengkap || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">PIC</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.pic?.nama_lengkap || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Brand</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.brand?.brand || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Platform</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.platform || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Prioritas</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.priority_label || selectedContentPlanApproval.priority || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Deadline Content</div>
                            <div class="font-semibold">{{ formatDate(selectedContentPlanApproval.deadline_content) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Date Post</div>
                            <div class="font-semibold">{{ formatDate(selectedContentPlanApproval.date_post) }} · {{ selectedContentPlanApproval.day_name || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Pillar / Format</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.pillar || '-' }} · {{ selectedContentPlanApproval.format || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Status Approval</div>
                            <div class="font-semibold">{{ selectedContentPlanApproval.workflow_status_label || selectedContentPlanApproval.workflow_status || '-' }}</div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-2">Caption</h4>
                        <div class="text-sm whitespace-pre-wrap">{{ selectedContentPlanApproval.caption || '-' }}</div>
                    </div>

                    <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-lg space-y-3">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white">Flow 2 · PIC</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                            <div>
                                <div class="text-xs text-gray-500">Submit Date</div>
                                <div class="font-semibold">{{ formatDate(selectedContentPlanApproval.pic_submit_date) }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Task</div>
                                <div class="font-semibold whitespace-pre-wrap">{{ selectedContentPlanApproval.task || '-' }}</div>
                            </div>
                        </div>
                        <div class="text-sm">
                            <div class="text-xs text-gray-500 mb-1">Final Output (Revisi 1)</div>
                            <ul v-if="(selectedContentPlanApproval.final_output_links || []).length" class="space-y-1">
                                <li v-for="(link, i) in selectedContentPlanApproval.final_output_links" :key="'home-fo-'+i">
                                    <a :href="link" target="_blank" rel="noopener" class="text-violet-600 hover:underline break-all">{{ link }}</a>
                                </li>
                            </ul>
                            <div v-else class="text-gray-400">-</div>
                        </div>
                        <div class="text-sm">
                            <div class="text-xs text-gray-500 mb-1">Actual Post Link (Revisi Akhir)</div>
                            <ul v-if="(selectedContentPlanApproval.actual_post_links || []).length" class="space-y-1">
                                <li v-for="(link, i) in selectedContentPlanApproval.actual_post_links" :key="'home-ap-'+i">
                                    <a :href="link" target="_blank" rel="noopener" class="text-violet-600 hover:underline break-all">{{ link }}</a>
                                </li>
                            </ul>
                            <div v-else class="text-gray-400">-</div>
                        </div>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Approval Flow</h4>
                        <div class="space-y-2">
                            <div
                                v-for="flow in (selectedContentPlanApproval.approval_flows || []).slice().sort((a, b) => a.approval_level - b.approval_level)"
                                :key="flow.id"
                                class="flex items-center justify-between p-3 rounded-lg"
                                :class="flow.status === 'APPROVED' ? 'bg-green-100' : flow.status === 'REJECTED' ? 'bg-red-100' : 'bg-gray-100'"
                            >
                                <div>
                                    <div class="text-xs font-semibold text-violet-600">Level {{ flow.approval_level }}</div>
                                    <div class="font-medium text-gray-900">{{ flow.approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <span
                                    class="px-2 py-1 rounded text-xs font-medium text-white"
                                    :class="flow.status === 'APPROVED' ? 'bg-green-500' : flow.status === 'REJECTED' ? 'bg-red-500' : 'bg-amber-500'"
                                >
                                    {{ flow.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button
                        @click="showContentPlanApprovalModal = false"
                        class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        Tutup
                    </button>
                    <button
                        v-if="selectedContentPlanApproval.can_approve"
                        @click="approveContentPlan(selectedContentPlanApproval.id)"
                        class="px-4 py-2 bg-violet-600 text-white rounded-md hover:bg-violet-700 transition-colors"
                    >
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button
                        v-if="selectedContentPlanApproval.can_approve"
                        @click="showRejectContentPlanModal(selectedContentPlanApproval.id)"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors"
                    >
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- All Tasking Plan Modal -->
        <div v-if="showAllContentPlanModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showAllContentPlanModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Semua Tasking Plan Pending</h3>
                    <button @click="showAllContentPlanModal = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>
                <div class="space-y-2">
                    <div
                        v-for="cp in pendingContentPlanApprovals"
                        :key="'all-content-plan-' + cp.id"
                        @click="showContentPlanApprovalDetails(cp.id)"
                        class="p-3 rounded-lg cursor-pointer border hover:border-violet-400 bg-gray-50 hover:bg-violet-50"
                    >
                        <div class="font-semibold text-sm">{{ cp.number }}</div>
                        <div class="text-xs text-gray-500">
                            {{ cp.brand?.brand || '-' }} · {{ cp.platform || '-' }} · {{ cp.pic?.nama_lengkap || '-' }} · {{ cp.approver_name || `Level ${cp.approval_level || 1}` }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Cost Outlet Approval Detail Modal -->
        <div v-if="showCategoryCostApprovalModal && selectedCategoryCostApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showCategoryCostApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-recycle mr-2 text-purple-500"></i>
                        Detail Category Cost Outlet
                    </h3>
                    <button @click="showCategoryCostApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6" v-if="selectedCategoryCostApproval.header">
                    <!-- Basic Information -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Number</div>
                                <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ selectedCategoryCostApproval.header.number || 'N/A' }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tipe</div>
                                <div class="text-gray-900 dark:text-white">{{ typeLabelCategoryCost(selectedCategoryCostApproval.header.type) }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal</div>
                                <div class="text-gray-900 dark:text-white">{{ formatDate(selectedCategoryCostApproval.header.date) }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Outlet</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedCategoryCostApproval.header.outlet_name }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Warehouse Outlet</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedCategoryCostApproval.header.warehouse_outlet_name }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Dibuat Oleh</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedCategoryCostApproval.header.creator_name }}</div>
                            </div>
                        </div>
                        <div v-if="selectedCategoryCostApproval.header.notes" class="mt-4">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Catatan</div>
                            <div class="text-gray-900 dark:text-white mt-1">{{ selectedCategoryCostApproval.header.notes }}</div>
                        </div>
                    </div>

                    <!-- Items -->
                    <div v-if="selectedCategoryCostApproval.details && selectedCategoryCostApproval.details.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Item Name</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Note</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr v-for="item in selectedCategoryCostApproval.details" :key="item.id">
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.item_name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.qty }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit_name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.note || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approval Flow -->
                    <div v-if="selectedCategoryCostApproval.approval_flows && selectedCategoryCostApproval.approval_flows.length > 0" class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-users mr-2 text-blue-500"></i>
                            Approval Flow
                        </h4>
                        <div class="space-y-3">
                            <div v-for="flow in selectedCategoryCostApproval.approval_flows" :key="flow.id"
                                class="flex items-center justify-between p-3 bg-white dark:bg-gray-800 rounded-lg border"
                                :class="{
                                    'border-green-500': flow.status === 'APPROVED',
                                    'border-red-500': flow.status === 'REJECTED',
                                    'border-yellow-500': flow.status === 'PENDING'
                                }">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        Level {{ flow.approval_level }}
                                    </span>
                                    <div>
                                        <div class="font-medium text-gray-900 dark:text-white">{{ flow.approver_name }}</div>
                                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ flow.approver_email }}</div>
                                        <div v-if="flow.approver_jabatan" class="text-xs text-blue-600 font-medium">{{ flow.approver_jabatan }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium" :class="{
                                        'text-green-600': flow.status === 'APPROVED',
                                        'text-red-600': flow.status === 'REJECTED',
                                        'text-yellow-600': flow.status === 'PENDING'
                                    }">
                                        {{ flow.status }}
                                    </div>
                                    <div v-if="flow.approved_at" class="text-xs text-gray-500">
                                        Approved: {{ new Date(flow.approved_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-xs text-gray-500">
                                        Rejected: {{ new Date(flow.rejected_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="flow.comments" class="text-xs text-gray-500 mt-1">
                                        {{ flow.comments }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showCategoryCostApprovalModal = false" 
                            class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                    <button @click="approveCategoryCost(selectedCategoryCostApproval.header.id)" 
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button @click="showRejectCategoryCostModal(selectedCategoryCostApproval.header.id)"
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <AssetModuleApprovalModal
            v-model:show="showAssetModuleApprovalModal"
            :module="assetModuleApprovalType"
            :data="selectedAssetModuleApproval"
            @done="onAssetModuleApprovalDone"
        />

        <!-- Lost & Breakage Approval Detail Modal -->
        <div v-if="showLostBreakageApprovalModal && selectedLostBreakageApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showLostBreakageApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-exclamation-triangle mr-2 text-rose-500"></i>
                        Detail Lost & Breakage
                    </h3>
                    <button @click="showLostBreakageApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6" v-if="selectedLostBreakageApproval.header">
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Number</div>
                                <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ selectedLostBreakageApproval.header.number || 'N/A' }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal</div>
                                <div class="text-gray-900 dark:text-white">{{ formatDate(selectedLostBreakageApproval.header.date) }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Outlet</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedLostBreakageApproval.header.outlet_name }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Dibuat Oleh</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedLostBreakageApproval.header.creator_name }}</div>
                            </div>
                        </div>
                        <div v-if="selectedLostBreakageApproval.header.notes" class="mt-4">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Catatan</div>
                            <div class="text-gray-900 dark:text-white mt-1">{{ selectedLostBreakageApproval.header.notes }}</div>
                        </div>
                    </div>

                    <div v-if="selectedLostBreakageApproval.details && selectedLostBreakageApproval.details.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Item</th>
                                        <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Tipe</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Keterangan</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Foto</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr v-for="item in selectedLostBreakageApproval.details" :key="item.id">
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.item_name }}</td>
                                        <td class="px-4 py-2 text-center">
                                            <span :class="item.type === 'breakage' ? 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200' : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-200'" class="px-2 py-0.5 rounded-full text-xs font-semibold capitalize">{{ item.type || 'lost' }}</span>
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.qty }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit_name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.note || '-' }}</td>
                                        <td class="px-4 py-2 text-sm">
                                            <a v-if="item.photo" :href="'/storage/' + item.photo" target="_blank" class="text-blue-500 hover:underline">
                                                <i class="fa fa-image mr-1"></i>Lihat
                                            </a>
                                            <span v-else class="text-gray-400">-</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div v-if="selectedLostBreakageApproval.approval_flows && selectedLostBreakageApproval.approval_flows.length > 0" class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-users mr-2 text-blue-500"></i>
                            Approval Flow
                        </h4>
                        <div class="space-y-3">
                            <div v-for="flow in selectedLostBreakageApproval.approval_flows" :key="flow.id"
                                class="flex items-center justify-between p-3 bg-white dark:bg-gray-800 rounded-lg border"
                                :class="{
                                    'border-green-500': flow.status === 'APPROVED',
                                    'border-red-500': flow.status === 'REJECTED',
                                    'border-yellow-500': flow.status === 'PENDING'
                                }">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        Level {{ flow.approval_level }}
                                    </span>
                                    <div>
                                        <div class="font-medium text-gray-900 dark:text-white">{{ flow.approver_name }}</div>
                                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ flow.approver_email }}</div>
                                        <div v-if="flow.approver_jabatan" class="text-xs text-blue-600 font-medium">{{ flow.approver_jabatan }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium" :class="{
                                        'text-green-600': flow.status === 'APPROVED',
                                        'text-red-600': flow.status === 'REJECTED',
                                        'text-yellow-600': flow.status === 'PENDING'
                                    }">
                                        {{ flow.status }}
                                    </div>
                                    <div v-if="flow.approved_at" class="text-xs text-gray-500">
                                        {{ new Date(flow.approved_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-xs text-gray-500">
                                        {{ new Date(flow.rejected_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="flow.comments" class="text-xs text-gray-500 mt-1">
                                        {{ flow.comments }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showLostBreakageApprovalModal = false" 
                            class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                    <button @click="approveLostBreakage(selectedLostBreakageApproval.header.id)" 
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button @click="showRejectLostBreakageModal(selectedLostBreakageApproval.header.id)"
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- All Category Cost Outlet Approval Modal -->
        <div v-if="showAllCategoryCostModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[50]" @click="showAllCategoryCostModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-5xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-recycle mr-2 text-purple-500"></i>
                        Semua Category Cost Outlet Pending
                    </h3>
                    <button @click="showAllCategoryCostModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Filters -->
                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Cari</label>
                            <input v-model="categoryCostSearchQuery" type="text" placeholder="No CIU, Outlet, atau Pembuat"
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-purple-500 focus:border-purple-500 dark:bg-gray-600 dark:text-gray-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tipe</label>
                            <select v-model="categoryCostTypeFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-purple-500 focus:border-purple-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="use">Use</option>
                                <option value="waste">Waste</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal</label>
                            <select v-model="categoryCostDateFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-purple-500 focus:border-purple-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="today">Hari ini</option>
                                <option value="week">7 hari terakhir</option>
                                <option value="month">30 hari terakhir</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Urutkan</label>
                            <select v-model="categoryCostSortBy"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-purple-500 focus:border-purple-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="newest">Terbaru</option>
                                <option value="oldest">Terlama</option>
                                <option value="number">Nomor CIU</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button @click="clearCategoryCostFilters" 
                                class="text-xs text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-300 dark:border-gray-600 rounded-md px-3 py-1 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <i class="fa-solid fa-times mr-1"></i>Reset Filter
                        </button>
                    </div>
                </div>

                <div v-if="loadingAllCategoryCost" class="text-center py-6">
                    <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-purple-500"></div>
                    <p class="text-sm mt-2 text-gray-600 dark:text-gray-300">Memuat data...</p>
                </div>

                <div v-else>
                    <div v-if="filteredCategoryCostApprovals.length === 0" class="text-center py-10">
                        <i class="fa-solid fa-check-circle text-4xl text-green-500 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-300">Tidak ada Category Cost Outlet pending</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">
                            Menampilkan {{ filteredCategoryCostApprovals.length }} dari {{ allCategoryCostApprovals.length }} Category Cost Outlet
                        </div>
                        <div v-for="header in filteredCategoryCostApprovals" :key="'all-category-cost-' + header.id"
                             class="p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 transition-colors cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600"
                             @click="showCategoryCostApprovalDetails(header.id); showAllCategoryCostModal = false">
                            <div class="flex items-center justify-between">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-900 dark:text-white truncate">{{ header.number || 'N/A' }}</span>
                                        <span class="text-xs px-2 py-0.5 rounded-full" :class="{
                                            'bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-200': header.type === 'use',
                                            'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200': header.type === 'waste'
                                        }">
                                            {{ typeLabelCategoryCost(header.type) }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-300 truncate mt-1">
                                        <i class="fa fa-map-marker-alt mr-1 text-blue-500"></i>{{ header.outlet_name || 'N/A' }}
                                    </div>
                                    <div v-if="header.warehouse_outlet_name" class="text-xs text-gray-600 dark:text-gray-300 truncate">
                                        <i class="fa fa-warehouse mr-1 text-blue-500"></i>{{ header.warehouse_outlet_name }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-1">
                                        <i class="fa fa-user mr-1 text-blue-500"></i>{{ header.creator_name || 'Unknown' }}
                                    </div>
                                    <div v-if="header.approver_name" class="text-[11px] text-purple-600 dark:text-purple-400 truncate mt-1">
                                        <i class="fa fa-user-check mr-1"></i>{{ header.approver_name }}
                                    </div>
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 pl-3 whitespace-nowrap">
                                    {{ formatDate(header.date) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showAllCategoryCostModal = false" class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Outlet Stock Adjustment Approval Detail Modal -->
        <div v-if="showStockAdjustmentApprovalModal && selectedStockAdjustmentApproval && selectedStockAdjustmentApproval.adjustment" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showStockAdjustmentApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-adjust mr-2 text-teal-500"></i>
                        Detail Outlet Stock Adjustment
                    </h3>
                    <button @click="showStockAdjustmentApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6" v-if="selectedStockAdjustmentApproval.adjustment">
                    <!-- Basic Information -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Number</div>
                                <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ selectedStockAdjustmentApproval.adjustment.number }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal</div>
                                <div class="text-gray-900 dark:text-white">{{ formatDate(selectedStockAdjustmentApproval.adjustment.date) }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tipe</div>
                                <div class="text-gray-900 dark:text-white">
                                    <span :class="selectedStockAdjustmentApproval.adjustment.type === 'in' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'" class="px-2 py-1 rounded-full text-xs font-medium">
                                        {{ selectedStockAdjustmentApproval.adjustment.type === 'in' ? 'Stock In' : 'Stock Out' }}
                                    </span>
                                </div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Status</div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    {{ selectedStockAdjustmentApproval.adjustment.status }}
                                </span>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Outlet</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedStockAdjustmentApproval.adjustment.nama_outlet }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Warehouse Outlet</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedStockAdjustmentApproval.adjustment.warehouse_outlet_name }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Dibuat Oleh</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedStockAdjustmentApproval.adjustment.creator_name }}</div>
                            </div>
                        </div>
                        <div v-if="selectedStockAdjustmentApproval.adjustment.reason" class="mt-4">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Alasan / Catatan</div>
                            <div class="text-gray-900 dark:text-white mt-1">{{ selectedStockAdjustmentApproval.adjustment.reason }}</div>
                        </div>
                    </div>

                    <!-- Items -->
                    <div v-if="selectedStockAdjustmentApproval.items && selectedStockAdjustmentApproval.items.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Item Name</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Note</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr v-for="item in selectedStockAdjustmentApproval.items" :key="item.id">
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.item_name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.qty }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.note || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approval Flow -->
                    <div v-if="selectedStockAdjustmentApproval.approval_flows && selectedStockAdjustmentApproval.approval_flows.length > 0" class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-users mr-2 text-blue-500"></i>
                            Approval Flow
                        </h4>
                        <div class="space-y-3">
                            <div v-for="flow in selectedStockAdjustmentApproval.approval_flows" :key="flow.id"
                                class="flex items-center justify-between p-3 bg-white dark:bg-gray-800 rounded-lg border"
                                :class="{
                                    'border-green-500': flow.status === 'APPROVED',
                                    'border-red-500': flow.status === 'REJECTED',
                                    'border-yellow-500': flow.status === 'PENDING'
                                }">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        Level {{ flow.approval_level }}
                                    </span>
                                    <div>
                                        <div class="font-medium text-gray-900 dark:text-white">{{ flow.nama_lengkap }}</div>
                                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ flow.email }}</div>
                                        <div v-if="flow.nama_jabatan" class="text-xs text-blue-600 font-medium">{{ flow.nama_jabatan }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium" :class="{
                                        'text-green-600': flow.status === 'APPROVED',
                                        'text-red-600': flow.status === 'REJECTED',
                                        'text-yellow-600': flow.status === 'PENDING'
                                    }">
                                        {{ flow.status }}
                                    </div>
                                    <div v-if="flow.approved_at" class="text-xs text-gray-500">
                                        Approved: {{ new Date(flow.approved_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-xs text-gray-500">
                                        Rejected: {{ new Date(flow.rejected_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="flow.comments" class="text-xs text-gray-500 mt-1">
                                        {{ flow.comments }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showStockAdjustmentApprovalModal = false" 
                            class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                    <button @click="approveStockAdjustment(selectedStockAdjustmentApproval.adjustment.id)" 
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button @click="showRejectStockAdjustmentModal(selectedStockAdjustmentApproval.adjustment.id)" 
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- Warehouse Stock Adjustment Approval Detail Modal -->
        <div v-if="showWarehouseStockAdjustmentApprovalModal && selectedWarehouseStockAdjustmentApproval && selectedWarehouseStockAdjustmentApproval.adjustment" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showWarehouseStockAdjustmentApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-warehouse mr-2 text-indigo-500"></i>
                        Detail Warehouse Stock Adjustment
                    </h3>
                    <button @click="showWarehouseStockAdjustmentApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6" v-if="selectedWarehouseStockAdjustmentApproval.adjustment">
                    <!-- Basic Information -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Number</div>
                                <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ selectedWarehouseStockAdjustmentApproval.adjustment.number }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal</div>
                                <div class="text-gray-900 dark:text-white">{{ formatDate(selectedWarehouseStockAdjustmentApproval.adjustment.date) }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Tipe</div>
                                <div class="text-gray-900 dark:text-white">
                                    <span :class="selectedWarehouseStockAdjustmentApproval.adjustment.type === 'in' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'" class="px-2 py-1 rounded-full text-xs font-medium">
                                        {{ selectedWarehouseStockAdjustmentApproval.adjustment.type === 'in' ? 'Stock In' : 'Stock Out' }}
                                    </span>
                                </div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Status</div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    {{ selectedWarehouseStockAdjustmentApproval.adjustment.status }}
                                </span>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Warehouse</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedWarehouseStockAdjustmentApproval.adjustment.warehouse?.name || 'N/A' }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Dibuat Oleh</div>
                                <div class="text-gray-900 dark:text-white">{{ selectedWarehouseStockAdjustmentApproval.adjustment.creator?.nama_lengkap || 'N/A' }}</div>
                            </div>
                        </div>
                        <div v-if="selectedWarehouseStockAdjustmentApproval.adjustment.reason" class="mt-4">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">Alasan / Catatan</div>
                            <div class="text-gray-900 dark:text-white mt-1">{{ selectedWarehouseStockAdjustmentApproval.adjustment.reason }}</div>
                        </div>
                    </div>

                    <!-- Items -->
                    <div v-if="selectedWarehouseStockAdjustmentApproval.items && selectedWarehouseStockAdjustmentApproval.items.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Item Name</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Qty</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Unit</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Note</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr v-for="item in selectedWarehouseStockAdjustmentApproval.items" :key="item.id">
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.item?.name || 'N/A' }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.qty }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit || '-' }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ item.note || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approval History -->
                    <div v-if="selectedWarehouseStockAdjustmentApproval.approvers && selectedWarehouseStockAdjustmentApproval.approvers.length > 0" class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-users mr-2 text-blue-500"></i>
                            Riwayat Approval
                        </h4>
                        <div class="space-y-3">
                            <div v-for="approver in selectedWarehouseStockAdjustmentApproval.approvers" :key="approver.level"
                                class="flex items-center justify-between p-3 bg-white dark:bg-gray-800 rounded-lg border border-green-500">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        Level {{ approver.level }}
                                    </span>
                                    <div>
                                        <div class="text-xs text-blue-600 font-medium mb-1">{{ approver.role }}</div>
                                        <div class="font-medium text-gray-900 dark:text-white">{{ approver.approver?.nama_lengkap || 'N/A' }}</div>
                                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ approver.approver?.email || 'N/A' }}</div>
                                        <div v-if="approver.approver?.nama_jabatan" class="text-xs text-gray-500">{{ approver.approver.nama_jabatan }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium text-green-600">
                                        APPROVED
                                    </div>
                                    <div v-if="approver.approved_at" class="text-xs text-gray-500">
                                        {{ new Date(approver.approved_at).toLocaleString('id-ID') }}
                                    </div>
                                    <div v-if="approver.note" class="text-xs text-gray-600 mt-1 italic max-w-xs">
                                        "{{ approver.note }}"
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showWarehouseStockAdjustmentApprovalModal = false" 
                            class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                    <button @click="approveWarehouseStockAdjustment(selectedWarehouseStockAdjustmentApproval.adjustment.id)" 
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button @click="showRejectWarehouseStockAdjustmentModal(selectedWarehouseStockAdjustmentApproval.adjustment.id)" 
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- All Warehouse Stock Adjustment Approval Modal -->
        <div v-if="showAllWarehouseStockAdjustmentModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showAllWarehouseStockAdjustmentModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-6xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                        <i class="fa fa-warehouse mr-2 text-indigo-500"></i>
                        Semua Warehouse Stock Adjustment Approval
                    </h3>
                    <button @click="showAllWarehouseStockAdjustmentModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Filters -->
                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Cari</label>
                            <input v-model="warehouseStockAdjustmentSearchQuery" type="text" placeholder="No, Warehouse, atau Pembuat"
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-600 dark:text-gray-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tipe</label>
                            <select v-model="warehouseStockAdjustmentTypeFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="in">Stock In</option>
                                <option value="out">Stock Out</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal</label>
                            <select v-model="warehouseStockAdjustmentDateFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="today">Hari ini</option>
                                <option value="week">7 hari terakhir</option>
                                <option value="month">30 hari terakhir</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Urutkan</label>
                            <select v-model="warehouseStockAdjustmentSortBy"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="newest">Terbaru</option>
                                <option value="oldest">Terlama</option>
                                <option value="number">Nomor</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button @click="clearWarehouseStockAdjustmentFilters" 
                                class="text-xs text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-300 dark:border-gray-600 rounded-md px-3 py-1 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <i class="fa-solid fa-times mr-1"></i>Reset Filter
                        </button>
                    </div>
                </div>

                <div v-if="loadingWarehouseStockAdjustmentApprovals" class="text-center py-8">
                    <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-500"></div>
                    <p class="text-sm mt-2 text-gray-600 dark:text-gray-400">Memuat data...</p>
                </div>

                <div v-else>
                    <div v-if="filteredWarehouseStockAdjustmentApprovals.length === 0" class="text-center py-12 text-gray-500 dark:text-gray-400">
                        <i class="fa fa-inbox text-4xl mb-3"></i>
                        <p class="text-lg font-medium">Tidak ada approval ditemukan</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                            Menampilkan {{ filteredWarehouseStockAdjustmentApprovals.length }} dari {{ pendingWarehouseStockAdjustmentApprovals.length }} Warehouse Stock Adjustment
                        </div>
                        <div v-for="adj in filteredWarehouseStockAdjustmentApprovals" :key="'all-warehouse-adj-' + adj.id"
                            @click="showWarehouseStockAdjustmentApprovalDetails(adj.id); showAllWarehouseStockAdjustmentModal = false"
                            class="p-4 rounded-lg cursor-pointer transition-all duration-200 hover:scale-[1.02] bg-gray-50 dark:bg-gray-700 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 border border-gray-200 dark:border-gray-600">
                            <div class="flex items-center justify-between">
                                <div class="flex-1">
                                    <div class="font-bold text-lg text-gray-900 dark:text-white mb-1">
                                        {{ adj.number }}
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-sm">
                                        <div class="text-gray-600 dark:text-gray-400">
                                            <i class="fa fa-tag mr-1 text-indigo-500"></i>
                                            <span :class="adj.type === 'in' ? 'text-green-600 font-medium' : 'text-red-600 font-medium'">
                                                {{ adj.type === 'in' ? 'Stock In' : 'Stock Out' }}
                                            </span>
                                        </div>
                                        <div class="text-gray-600 dark:text-gray-400">
                                            <i class="fa fa-warehouse mr-1 text-blue-500"></i>{{ adj.warehouse?.name || 'N/A' }}
                                        </div>
                                        <div class="text-gray-600 dark:text-gray-400">
                                            <i class="fa fa-user mr-1 text-green-500"></i>{{ adj.creator?.nama_lengkap || 'N/A' }}
                                        </div>
                                        <div class="text-gray-600 dark:text-gray-400">
                                            <i class="fa fa-calendar mr-1 text-purple-500"></i>{{ formatDate(adj.date) }}
                                        </div>
                                    </div>
                                </div>
                                <div class="ml-4 text-right">
                                    <div class="text-sm text-indigo-600 dark:text-indigo-400 font-medium mb-1">
                                        <i class="fa fa-user-check mr-1"></i>{{ adj.approver_name || 'Approval' }}
                                    </div>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                        {{ adj.status }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lightbox Modal for Images - Using Teleport to body to ensure it's above all modals -->
        <Teleport to="body">
            <div v-if="showLightbox" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-75" @click="closeLightbox" style="z-index: 99999 !important;">
                <div class="relative max-w-4xl max-h-full p-4" @click.stop style="z-index: 99999;">
                    <button
                        @click="closeLightbox"
                        class="absolute top-2 right-2 p-2 text-white bg-black bg-opacity-50 rounded-full hover:bg-opacity-75 transition-colors"
                        style="z-index: 100000;"
                    >
                        <i class="fa fa-times text-xl"></i>
                    </button>
                    <img
                        v-if="lightboxImage"
                        :src="lightboxType === 'po' ? `/po-ops/attachments/${lightboxImage.id}/download` : `/purchase-requisitions/attachments/${lightboxImage.id}/download`"
                        :alt="lightboxImage.file_name"
                        class="max-w-full max-h-full object-contain rounded-lg"
                    />
                    <div class="absolute bottom-4 left-4 right-4 text-center" style="z-index: 100000;">
                        <p class="text-white bg-black bg-opacity-50 px-3 py-1 rounded-lg text-sm">
                            {{ lightboxImage?.file_name }}
                        </p>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Purchase Order Ops Approval Detail Modal -->
        <Teleport to="body">
            <div v-if="showPoOpsApprovalModal && selectedPoOpsApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[10000]" @click="showPoOpsApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-file-invoice mr-2 text-orange-500"></i>
                        Detail Purchase Order Ops
                    </h3>
                    <button @click="showPoOpsApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6">
                    <!-- Basic Information -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">PO Number</label>
                                <p class="text-gray-900 dark:text-white font-semibold">{{ selectedPoOpsApproval.number }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Date</label>
                                <p class="text-gray-900 dark:text-white">{{ new Date(selectedPoOpsApproval.date).toLocaleDateString('id-ID') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Supplier</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedPoOpsApproval.supplier?.name || 'Unknown' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Status</label>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                      :class="getStatusColor(selectedPoOpsApproval.status)">
                                    {{ selectedPoOpsApproval.status.toUpperCase() }}
                                </span>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Subtotal</label>
                                <p class="text-gray-900 dark:text-white font-semibold">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(selectedPoOpsApproval.subtotal || 0) }}</p>
                            </div>
                            <div v-if="selectedPoOpsApproval.discount_total_percent > 0 || selectedPoOpsApproval.discount_total_amount > 0">
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Diskon Total</label>
                                <p class="text-gray-900 dark:text-white font-semibold text-red-600">
                                    <span v-if="selectedPoOpsApproval.discount_total_percent > 0">{{ selectedPoOpsApproval.discount_total_percent }}%</span>
                                    <span v-if="selectedPoOpsApproval.discount_total_percent > 0 && selectedPoOpsApproval.discount_total_amount > 0"> / </span>
                                    <span v-if="selectedPoOpsApproval.discount_total_amount > 0">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(selectedPoOpsApproval.discount_total_amount || 0) }}</span>
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Grand Total</label>
                                <p class="text-gray-900 dark:text-white font-semibold text-lg">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(selectedPoOpsApproval.grand_total) }}
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Created By</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedPoOpsApproval.creator?.nama_lengkap || 'Unknown' }}</p>
                            </div>
                        </div>
                        <div v-if="selectedPoOpsApproval.notes" class="mt-4">
                            <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Notes</label>
                            <p class="text-gray-900 dark:text-white">{{ selectedPoOpsApproval.notes }}</p>
                        </div>
                    </div>

                    <!-- Purchase Requisition Ops Information -->
                    <div v-if="selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition" class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-shopping-cart mr-2 text-green-500"></i>
                            Informasi Purchase Requisition Ops
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">PR Number</label>
                                <p class="text-gray-900 dark:text-white font-semibold">{{ (selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.pr_number }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Title</label>
                                <p class="text-gray-900 dark:text-white">{{ (selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.title || '-' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Tanggal PR</label>
                                <p class="text-gray-900 dark:text-white">{{ ((selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.date ? new Date((selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition).date).toLocaleDateString('id-ID') : ((selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.created_at ? new Date((selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition).created_at).toLocaleDateString('id-ID') : '-')) }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Category</label>
                                <p class="text-gray-900 dark:text-white">
                                    <span v-if="getPoOpsCategoryDisplay(selectedPoOpsApproval)">
                                        {{ getPoOpsCategoryDisplay(selectedPoOpsApproval) }}
                                    </span>
                                    <span v-else>-</span>
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Outlet</label>
                                <p class="text-gray-900 dark:text-white">{{ (selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.outlet?.nama_outlet || '-' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Pembuat PR</label>
                                <p class="text-gray-900 dark:text-white">{{ (selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.creator?.nama_lengkap || '-' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Division</label>
                                <p class="text-gray-900 dark:text-white">{{ (selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.division?.nama_divisi || '-' }}</p>
                            </div>
                        </div>
                        <div v-if="(selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.description" class="mt-4">
                            <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Description</label>
                            <p class="text-gray-900 dark:text-white mt-1">{{ (selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.description }}</p>
                        </div>
                    </div>

                    <!-- Budget Information -->
                    <div v-if="poOpsApprovalBudgetInfo" class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-chart-pie mr-2 text-blue-500"></i>
                            {{ poOpsApprovalBudgetInfo.budget_type === 'PER_OUTLET' ? 'Informasi Budget Outlet' : 'Informasi Budget Category' }} - {{ getMonthName(poOpsApprovalBudgetInfo.current_month) }} {{ poOpsApprovalBudgetInfo.current_year }}
                            <span class="ml-2 text-sm font-normal text-gray-600 dark:text-gray-400">
                                ({{ poOpsApprovalBudgetInfo.budget_type === 'PER_OUTLET' ? 'Per Outlet' : 'Global' }})
                            </span>
                        </h4>
                        
                        <!-- Outlet Info for PER_OUTLET -->
                        <div v-if="poOpsApprovalBudgetInfo.budget_type === 'PER_OUTLET' && poOpsApprovalBudgetInfo.outlet_info" class="mb-4 p-3 bg-blue-100 dark:bg-blue-800/30 border border-blue-200 dark:border-blue-700 rounded-lg">
                            <p class="text-sm text-blue-600 dark:text-blue-400">
                                <i class="fa fa-store mr-2"></i>
                                <strong>Outlet:</strong> {{ poOpsApprovalBudgetInfo.outlet_info.name }}
                            </p>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-white dark:bg-gray-800 p-3 rounded-lg">
                                <div class="text-sm font-medium text-blue-600">
                                    {{ poOpsApprovalBudgetInfo.budget_type === 'PER_OUTLET' ? 'Outlet Budget' : 'Total Budget' }}
                                </div>
                                <div class="text-lg font-bold text-blue-800">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(getPoOpsTotalBudget()) }}
                                </div>
                                <div v-if="poOpsApprovalBudgetInfo.budget_type === 'PER_OUTLET'" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Global: Rp {{ new Intl.NumberFormat('id-ID').format(poOpsApprovalBudgetInfo.category_budget) }}
                                </div>
                            </div>
                            <div class="bg-white dark:bg-gray-800 p-3 rounded-lg">
                                <div class="text-sm font-medium text-orange-600">Used This Month</div>
                                <div class="text-lg font-bold text-orange-800">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(getPoOpsUsedAmount()) }}
                                </div>
                            </div>
                            <div class="bg-white dark:bg-gray-800 p-3 rounded-lg">
                                <div class="text-sm font-medium text-green-600">Remaining Budget</div>
                                <div class="text-lg font-bold text-green-800">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(getPoOpsRemainingAmount()) }}
                                </div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400 mb-2">
                                <span>Budget Usage</span>
                                <span>{{ Math.round(getPoOpsUsagePercentage()) }}%</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                                <div class="h-3 rounded-full transition-all duration-300"
                                     :class="getBudgetProgressColor(getPoOpsUsedAmount(), getPoOpsTotalBudget())"
                                     :style="{ width: Math.min(getPoOpsUsagePercentage(), 100) + '%' }">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Budget Breakdown Detail -->
                        <div v-if="poOpsApprovalBudgetInfo.breakdown" class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-600">
                            <h5 class="text-sm font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                <i class="fa fa-list-ul text-blue-500"></i>Budget Breakdown Detail
                            </h5>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-blue-100 dark:border-blue-800 shadow-sm">
                                    <p class="text-blue-600 dark:text-blue-400 font-medium text-sm mb-1">PR</p>
                                    <p class="text-lg font-bold text-blue-800 dark:text-blue-200">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(poOpsApprovalBudgetInfo.breakdown.pr_total || 0) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total PR items<br>yang sudah dibuat</p>
                                </div>
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-blue-100 dark:border-blue-800 shadow-sm">
                                    <p class="text-blue-600 dark:text-blue-400 font-medium text-sm mb-1">PO</p>
                                    <p class="text-lg font-bold text-blue-800 dark:text-blue-200">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(poOpsApprovalBudgetInfo.breakdown.po_total || 0) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total PO items<br>yang sudah dibuat</p>
                                </div>
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-purple-100 dark:border-purple-800 shadow-sm">
                                    <p class="text-purple-600 dark:text-purple-400 font-medium text-sm mb-1">Retail Non Food</p>
                                    <p class="text-lg font-bold text-purple-600 dark:text-purple-300">{{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(poOpsApprovalBudgetInfo.breakdown.retail_non_food || 0) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Status: Approved</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Item</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Qty</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Unit</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Price</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Diskon</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-700 divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr v-for="item in selectedPoOpsApproval.items" :key="item.id">
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.item_name }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.quantity }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">Rp {{ new Intl.NumberFormat('id-ID').format(item.price) }}</td>
                                        <td class="px-3 py-2 text-sm text-xs">
                                            <div v-if="item.discount_percent > 0 || item.discount_amount > 0" class="text-red-600">
                                                <div v-if="item.discount_percent > 0">{{ item.discount_percent }}%</div>
                                                <div v-if="item.discount_amount > 0">Rp {{ new Intl.NumberFormat('id-ID').format(item.discount_amount || 0) }}</div>
                                            </div>
                                            <span v-else class="text-gray-400">-</span>
                                        </td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white font-semibold">Rp {{ new Intl.NumberFormat('id-ID').format(item.total) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Purchase Requisition Attachments -->
                    <div v-if="(selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition) && ((selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.attachments?.length > 0)" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3 flex items-center">
                            <i class="fa fa-paperclip mr-2 text-blue-500"></i>
                            Purchase Requisition Attachments
                            <span class="ml-2 bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                {{ ((selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.attachments || []).length }}
                            </span>
                        </h4>
                        
                        <div class="flex flex-wrap gap-3">
                            <!-- Image attachments with thumbnail -->
                            <div v-for="attachment in ((selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition)?.attachments || [])" 
                                 :key="attachment.id"
                                 class="relative">
                                <div v-if="isImageFile(attachment.file_name)" 
                                     @click="openLightbox(attachment)"
                                     class="cursor-pointer group">
                                    <img :src="`/purchase-requisitions/attachments/${attachment.id}/download`" 
                                         :alt="attachment.file_name"
                                         class="w-24 h-24 object-cover rounded border-2 border-blue-200 dark:border-blue-700 hover:border-blue-400 dark:hover:border-blue-500 transition-all hover:scale-105 shadow-md"
                                         @error="handleImageError($event)" />
                                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 rounded transition-all flex items-center justify-center">
                                        <i class="fa fa-search-plus text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400 mt-1 truncate w-24" :title="attachment.file_name">
                                        {{ attachment.file_name }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-500 mt-0.5">
                                        {{ formatFileSize(attachment.file_size) }}
                                    </div>
                                </div>
                                <!-- PDF/DOC attachments - direct download -->
                                <a v-else
                                   :href="`/purchase-requisitions/attachments/${attachment.id}/download`" 
                                   @click="handleFileDownload($event, attachment.file_name)"
                                   class="inline-flex flex-col items-center px-3 py-2 bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 rounded text-sm hover:bg-blue-200 dark:hover:bg-blue-800 transition min-w-[120px]">
                                    <i :class="getFileIcon(attachment.file_name) + ' text-2xl mb-1'"></i>
                                    <span class="text-xs text-center break-words">{{ attachment.file_name }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ formatFileSize(attachment.file_size) }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Purchase Order Ops Attachments -->
                    <div v-if="selectedPoOpsApproval.attachments && selectedPoOpsApproval.attachments.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3 flex items-center">
                            <i class="fa fa-paperclip mr-2 text-orange-500"></i>
                            Purchase Order Attachments
                            <span class="ml-2 bg-orange-100 text-orange-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                {{ selectedPoOpsApproval.attachments.length }}
                            </span>
                        </h4>
                        
                        <div class="flex flex-wrap gap-3">
                            <!-- Image attachments with thumbnail -->
                            <div v-for="attachment in selectedPoOpsApproval.attachments" 
                                 :key="attachment.id"
                                 class="relative">
                                <div v-if="isImageFile(attachment.file_name)" 
                                     @click="openLightbox(attachment, 'po')"
                                     class="cursor-pointer group">
                                    <img :src="`/po-ops/attachments/${attachment.id}/download`" 
                                         :alt="attachment.file_name"
                                         class="w-24 h-24 object-cover rounded border-2 border-orange-200 dark:border-orange-700 hover:border-orange-400 dark:hover:border-orange-500 transition-all hover:scale-105 shadow-md"
                                         @error="handleImageError($event)" />
                                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 rounded transition-all flex items-center justify-center">
                                        <i class="fa fa-search-plus text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400 mt-1 truncate w-24" :title="attachment.file_name">
                                        {{ attachment.file_name }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-500 mt-0.5">
                                        {{ formatFileSize(attachment.file_size) }}
                                    </div>
                                </div>
                                <!-- PDF/DOC attachments - direct download -->
                                <a v-else
                                   :href="`/po-ops/attachments/${attachment.id}/download`" 
                                   @click="handleFileDownload($event, attachment.file_name)"
                                   class="inline-flex flex-col items-center px-3 py-2 bg-orange-100 dark:bg-orange-900 text-orange-700 dark:text-orange-300 rounded text-sm hover:bg-orange-200 dark:hover:bg-orange-800 transition min-w-[120px]">
                                    <i :class="getFileIcon(attachment.file_name) + ' text-2xl mb-1'"></i>
                                    <span class="text-xs text-center break-words">{{ attachment.file_name }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ formatFileSize(attachment.file_size) }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Flow -->
                    <div v-if="selectedPoOpsApproval.approval_flows && selectedPoOpsApproval.approval_flows.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Approval Flow</h4>
                        <div class="space-y-3">
                            <div v-for="flow in selectedPoOpsApproval.approval_flows" :key="flow.id" 
                                 class="flex items-center justify-between p-3 bg-white dark:bg-gray-600 rounded-lg border border-gray-200 dark:border-gray-500">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        Level {{ flow.approval_level }}
                                    </span>
                                    <div>
                                        <div class="font-medium text-gray-900 dark:text-white">{{ flow.approver?.nama_lengkap || flow.approver?.name }}</div>
                                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ flow.approver?.email }}</div>
                                        <div v-if="flow.approver?.jabatan?.nama_jabatan" class="text-xs text-blue-600 font-medium">{{ flow.approver.jabatan.nama_jabatan }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium" :class="getApprovalStatusTextClass(flow.status)">
                                        {{ flow.status }}
                                    </div>
                                    <div v-if="flow.approved_at" class="text-xs text-gray-500">
                                        Approved: {{ new Date(flow.approved_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-xs text-gray-500">
                                        Rejected: {{ new Date(flow.rejected_at).toLocaleDateString('id-ID') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Comments Section - Always show if PO has Purchase Requisition source -->
                    <div v-if="selectedPoOpsApproval.source_type === 'purchase_requisition_ops' || selectedPoOpsApproval.source_pr || selectedPoOpsApproval.purchase_requisition" class="mt-4">
                        <PurchaseRequisitionCommentSection
                            v-if="getPurchaseRequisitionIdForComment()"
                            :key="`comment-section-${selectedPoOpsApproval.id}-${getPurchaseRequisitionIdForComment()}`"
                            :purchase-requisition-id="getPurchaseRequisitionIdForComment()"
                            :current-user-id="user.id"
                            :unread-count="0"
                            @comment-added="handleCommentAdded"
                            @comment-updated="handleCommentUpdated"
                            @comment-deleted="handleCommentDeleted"
                        />
                        <div v-else class="bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg border border-yellow-200 dark:border-yellow-700">
                            <p class="text-sm text-yellow-800 dark:text-yellow-200">
                                <i class="fas fa-info-circle mr-2"></i>
                                Purchase Requisition ID tidak ditemukan. 
                                <span class="text-xs block mt-1">Debug: source_type={{ selectedPoOpsApproval.source_type }}, source_id={{ selectedPoOpsApproval.source_id }}, has_source_pr={{ !!selectedPoOpsApproval.source_pr }}, has_purchase_requisition={{ !!selectedPoOpsApproval.purchase_requisition }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showPoOpsApprovalModal = false" 
                            class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                    <button @click="approvePoOps(selectedPoOpsApproval.id)" 
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button @click="showRejectPoOpsModal(selectedPoOpsApproval.id)" 
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>
        </Teleport>

        <!-- Contra Bon Approval Modal -->
        <div v-if="showContraBonApprovalModal && selectedContraBonApproval" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[60]" @click="showContraBonApprovalModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-file-invoice-dollar mr-2 text-blue-500"></i>
                        Detail Contra Bon Approval
                    </h3>
                    <button @click="showContraBonApprovalModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="space-y-6">
                    <!-- Basic Information -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Informasi Dasar</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Contra Bon Number</label>
                                <p class="text-gray-900 dark:text-white font-semibold">{{ selectedContraBonApproval.number }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Date</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedContraBonApproval.date ? new Date(selectedContraBonApproval.date).toLocaleDateString('id-ID') : '-' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Supplier</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedContraBonApproval.supplier?.name || 'Unknown' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Status</label>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                      :class="getStatusColor(selectedContraBonApproval.status || 'draft')">
                                    {{ (selectedContraBonApproval.status || 'draft').toUpperCase() }}
                                </span>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Amount</label>
                                <p class="text-gray-900 dark:text-white font-semibold text-lg">
                                    Rp {{ new Intl.NumberFormat('id-ID').format(selectedContraBonApproval.total_amount || 0) }}
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Created By</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedContraBonApproval.creator?.nama_lengkap || 'Unknown' }}</p>
                            </div>
                            <div v-if="selectedContraBonApproval.source_types && selectedContraBonApproval.source_types.length > 0">
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Source Type</label>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    <span 
                                      v-for="sourceType in selectedContraBonApproval.source_types" 
                                      :key="sourceType"
                                      :class="{
                                        'bg-blue-100 text-blue-700 border border-blue-300 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-700': sourceType === 'PR Foods',
                                        'bg-green-100 text-green-700 border border-green-300 dark:bg-green-900/30 dark:text-green-300 dark:border-green-700': sourceType === 'RO Supplier',
                                        'bg-purple-100 text-purple-700 border border-purple-300 dark:bg-purple-900/30 dark:text-purple-300 dark:border-purple-700': sourceType === 'Retail Food',
                                        'bg-orange-100 text-orange-700 border border-orange-300 dark:bg-orange-900/30 dark:text-orange-300 dark:border-orange-700': sourceType === 'Warehouse Retail Food',
                                        'bg-gray-100 text-gray-700 border border-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600': sourceType === 'Unknown',
                                      }" 
                                      class="px-2 py-1 rounded-full text-xs font-semibold">
                                      {{ sourceType === 'PR Foods' ? 'PRF' : sourceType === 'Retail Food' ? 'RF' : sourceType === 'Warehouse Retail Food' ? 'RWF' : sourceType }}
                                    </span>
                                </div>
                            </div>
                            <div v-else-if="selectedContraBonApproval.source_type_display">
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Source Type</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedContraBonApproval.source_type_display }}</p>
                            </div>
                            <!-- Discount Info -->
                            <div v-if="selectedContraBonApproval.po_discount_info && (selectedContraBonApproval.po_discount_info.discount_total_percent > 0 || selectedContraBonApproval.po_discount_info.discount_total_amount > 0)" class="md:col-span-2">
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Informasi Diskon PO</label>
                                <div class="mt-1 p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-800">
                                    <div v-if="selectedContraBonApproval.po_discount_info.discount_total_percent > 0" class="text-sm">
                                        Diskon Total: <span class="font-semibold text-red-600">{{ selectedContraBonApproval.po_discount_info.discount_total_percent }}%</span>
                                    </div>
                                    <div v-if="selectedContraBonApproval.po_discount_info.discount_total_amount > 0" class="text-sm">
                                        Diskon Total: <span class="font-semibold text-red-600">Rp {{ new Intl.NumberFormat('id-ID').format(selectedContraBonApproval.po_discount_info.discount_total_amount || 0) }}</span>
                                    </div>
                                    <div class="text-sm mt-1">
                                        Subtotal PO: <span class="font-semibold">Rp {{ new Intl.NumberFormat('id-ID').format(selectedContraBonApproval.po_discount_info.subtotal || 0) }}</span>
                                    </div>
                                    <div class="text-sm">
                                        Grand Total PO: <span class="font-semibold text-green-600">Rp {{ new Intl.NumberFormat('id-ID').format(selectedContraBonApproval.po_discount_info.grand_total || 0) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items -->
                    <div v-if="selectedContraBonApproval.items && selectedContraBonApproval.items.length > 0" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Items</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Item</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Qty</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Unit</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Price</th>
                                        <th v-if="selectedContraBonApproval.source_type === 'purchase_order'" class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Diskon</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-700 divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr v-for="item in selectedContraBonApproval.items" :key="item.id">
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.item?.name || item.item_name || 'N/A' }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.quantity }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ item.unit?.name || item.unit_name || '-' }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">Rp {{ new Intl.NumberFormat('id-ID').format(item.price || 0) }}</td>
                                        <td v-if="selectedContraBonApproval.source_type === 'purchase_order'" class="px-3 py-2 text-sm text-xs">
                                            <div v-if="item.discount_percent > 0 || item.discount_amount > 0" class="text-red-600">
                                                <div v-if="item.discount_percent > 0">{{ item.discount_percent }}%</div>
                                                <div v-if="item.discount_amount > 0">Rp {{ new Intl.NumberFormat('id-ID').format(item.discount_amount || 0) }}</div>
                                            </div>
                                            <span v-else class="text-gray-400">-</span>
                                        </td>
                                        <td class="px-3 py-2 text-sm text-gray-900 dark:text-white font-semibold">
                                            Rp {{ new Intl.NumberFormat('id-ID').format(item.total || 0) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Image if exists -->
                    <div v-if="selectedContraBonApproval.image" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Gambar Contra Bon</h4>
                        <img :src="`/storage/${selectedContraBonApproval.image}`" 
                             alt="Contra Bon Image" 
                             class="max-w-full h-auto rounded-lg border border-gray-300 dark:border-gray-600">
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showContraBonApprovalModal = false" 
                            class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                    <button @click="approveContraBon(selectedContraBonApproval.id)" 
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button @click="showRejectContraBonModal(selectedContraBonApproval.id)" 
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- All Contra Bon Modal -->
        <div v-if="showAllContraBonModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[50]" @click="showAllContraBonModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-5xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-list mr-2 text-blue-500"></i>
                        Semua Contra Bon Pending
                    </h3>
                    <div class="flex items-center gap-2">
                        <button 
                            v-if="!isSelectingAllContraBon"
                            @click.stop="isSelectingAllContraBon = true"
                            class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                        >
                            <i class="fa fa-check-square mr-1"></i>Multi Approve
                        </button>
                        <button 
                            v-else
                            @click.stop="isSelectingAllContraBon = false; selectedAllContraBonApprovals.clear()"
                            class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600 transition"
                        >
                            <i class="fa fa-times mr-1"></i>Cancel
                        </button>
                        <button @click="showAllContraBonModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <i class="fa-solid fa-times text-xl"></i>
                        </button>
                    </div>
                </div>

                <!-- Multi-approve actions -->
                <div v-if="isSelectingAllContraBon && selectedAllContraBonApprovals.size > 0" class="mb-4 p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-between">
                    <span class="text-sm font-medium text-blue-800 dark:text-blue-200">
                        {{ selectedAllContraBonApprovals.size }} item dipilih
                    </span>
                    <div class="flex gap-2">
                        <button 
                            @click="selectAllAllContraBonApprovals"
                            class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                        >
                            <i class="fa fa-check-double mr-1"></i>Select All
                        </button>
                        <button 
                            @click="approveMultipleAllContraBon"
                            class="text-xs bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700 transition"
                        >
                            <i class="fa fa-check mr-1"></i>Approve Selected
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Cari</label>
                            <input v-model="contraBonSearchQuery" type="text" placeholder="No CB, Supplier, atau Pembuat"
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                            <select v-model="contraBonStatusFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="draft">Draft</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal</label>
                            <select v-model="contraBonDateFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="today">Hari ini</option>
                                <option value="week">7 hari terakhir</option>
                                <option value="month">30 hari terakhir</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Source Type</label>
                            <select v-model="contraBonSourceTypeFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="purchase_order">PR Foods</option>
                                <option value="retail_food">Retail Food</option>
                                <option value="warehouse_retail_food">Warehouse Retail Food</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Approval Level</label>
                            <select v-model="contraBonApprovalLevelFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="finance_manager">Finance Manager</option>
                                <option value="gm_finance">GM Finance</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Urutkan</label>
                            <select v-model="contraBonSortBy"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="newest">Terbaru</option>
                                <option value="oldest">Terlama</option>
                                <option value="number">Nomor CB</option>
                                <option value="amount">Nominal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Per Halaman</label>
                            <select v-model="contraBonPerPage" @change="changeContraBonPerPage(contraBonPerPage)"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100">
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                                <option :value="100">100</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div v-if="loadingAllContraBon" class="text-center py-6">
                    <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-500"></div>
                    <p class="text-sm mt-2 text-gray-600 dark:text-gray-300">Memuat data...</p>
                </div>

                <div v-else>
                    <div v-if="filteredContraBonApprovals.length === 0" class="text-center py-10">
                        <i class="fa-solid fa-check-circle text-4xl text-green-500 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-300">Tidak ada Contra Bon pending</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">
                            Menampilkan {{ (contraBonCurrentPage - 1) * contraBonPerPage + 1 }} - {{ Math.min(contraBonCurrentPage * contraBonPerPage, filteredContraBonApprovals.length) }} dari {{ filteredContraBonApprovals.length }} Contra Bon
                        </div>
                        <div v-for="cb in paginatedContraBonApprovals" :key="'all-contra-bon-' + cb.id"
                             class="p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 transition-colors"
                             :class="[
                                 isSelectingAllContraBon ? 'cursor-default' : 'cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600',
                                 selectedAllContraBonApprovals.has(cb.id) ? 'ring-2 ring-blue-500' : ''
                             ]"
                             @click="isSelectingAllContraBon ? toggleAllContraBonSelection(cb.id) : showContraBonApprovalDetails(cb.id)">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 flex-1 min-w-0">
                                    <input 
                                        v-if="isSelectingAllContraBon"
                                        type="checkbox"
                                        :checked="selectedAllContraBonApprovals.has(cb.id)"
                                        @click.stop="toggleAllContraBonSelection(cb.id)"
                                        class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500"
                                    />
                                    <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-900 dark:text-white truncate">{{ cb.number }}</span>
                                        <span class="text-xs px-2 py-0.5 rounded-full" :class="getStatusColor(cb.status || 'draft')">{{ (cb.status || 'draft').toString().toUpperCase() }}</span>
                                        <span v-if="cb.approval_level_display" class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                            {{ cb.approval_level_display }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-300 truncate">
                                        {{ cb.supplier?.name || 'Unknown Supplier' }} • Rp {{ new Intl.NumberFormat('id-ID').format(cb.total_amount || 0) }}
                                    </div>
                                    <div class="text-[11px] flex flex-wrap gap-1 items-center mt-1">
                                        <i class="fa fa-tag mr-1 text-blue-600"></i>
                                        <span 
                                          v-if="cb.source_types && cb.source_types.length > 0"
                                          v-for="sourceType in cb.source_types" 
                                          :key="sourceType"
                                          :class="{
                                            'bg-blue-100 text-blue-700 border border-blue-300 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-700': sourceType === 'PR Foods',
                                            'bg-green-100 text-green-700 border border-green-300 dark:bg-green-900/30 dark:text-green-300 dark:border-green-700': sourceType === 'RO Supplier',
                                            'bg-purple-100 text-purple-700 border border-purple-300 dark:bg-purple-900/30 dark:text-purple-300 dark:border-purple-700': sourceType === 'Retail Food',
                                            'bg-orange-100 text-orange-700 border border-orange-300 dark:bg-orange-900/30 dark:text-orange-300 dark:border-orange-700': sourceType === 'Warehouse Retail Food',
                                            'bg-gray-100 text-gray-700 border border-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600': sourceType === 'Unknown',
                                          }" 
                                          class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold">
                                          {{ sourceType === 'PR Foods' ? 'PRF' : sourceType === 'Retail Food' ? 'RF' : sourceType === 'Warehouse Retail Food' ? 'RWF' : sourceType }}
                                        </span>
                                        <span v-else class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700">
                                          {{ cb.source_type_display || 'N/A' }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                                        <i class="fa fa-user mr-1 text-blue-500"></i>
                                        {{ cb.creator?.nama_lengkap || 'Unknown' }}
                                    </div>
                                    </div>
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 pl-3 whitespace-nowrap">
                                    {{ cb.date ? new Date(cb.date).toLocaleDateString('id-ID') : '-' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="contraBonTotalPagesComputed > 1" class="flex items-center justify-between mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                        <div class="text-sm text-gray-600 dark:text-gray-400">
                            Halaman {{ contraBonCurrentPage }} dari {{ contraBonTotalPagesComputed }}
                        </div>
                        <div class="flex items-center gap-2">
                            <button @click="changeContraBonPage(contraBonCurrentPage - 1)" 
                                    :disabled="contraBonCurrentPage === 1"
                                    class="px-3 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fa fa-chevron-left"></i> Sebelumnya
                            </button>
                            <div class="flex gap-1">
                                <template v-if="contraBonTotalPagesComputed <= 7">
                                    <button v-for="page in contraBonTotalPagesComputed" 
                                            :key="page"
                                            @click="changeContraBonPage(page)"
                                            :class="[
                                                'px-3 py-1 text-sm rounded-md',
                                                contraBonCurrentPage === page 
                                                    ? 'bg-blue-600 text-white' 
                                                    : 'border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'
                                            ]">
                                        {{ page }}
                                    </button>
                                </template>
                                <template v-else>
                                    <button v-if="contraBonCurrentPage > 3" @click="changeContraBonPage(1)"
                                            class="px-3 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700">
                                        1
                                    </button>
                                    <span v-if="contraBonCurrentPage > 4" class="px-2 text-gray-500">...</span>
                                    <button v-for="page in getContraBonPageRange()" 
                                            :key="page"
                                            @click="changeContraBonPage(page)"
                                            :class="[
                                                'px-3 py-1 text-sm rounded-md',
                                                contraBonCurrentPage === page 
                                                    ? 'bg-blue-600 text-white' 
                                                    : 'border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'
                                            ]">
                                        {{ page }}
                                    </button>
                                    <span v-if="contraBonCurrentPage < contraBonTotalPagesComputed - 3" class="px-2 text-gray-500">...</span>
                                    <button v-if="contraBonCurrentPage < contraBonTotalPagesComputed - 2" @click="changeContraBonPage(contraBonTotalPagesComputed)"
                                            class="px-3 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700">
                                        {{ contraBonTotalPagesComputed }}
                                    </button>
                                </template>
                            </div>
                            <button @click="changeContraBonPage(contraBonCurrentPage + 1)" 
                                    :disabled="contraBonCurrentPage === contraBonTotalPagesComputed"
                                    class="px-3 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                Selanjutnya <i class="fa fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showAllContraBonModal = false" class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- All Pending Purchase Order Ops Modal -->
        <Teleport to="body">
            <div v-if="showAllPoOpsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[9998]" @click="showAllPoOpsModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-5xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-list mr-2 text-orange-500"></i>
                        Semua Purchase Order Ops Pending
                    </h3>
                    <div class="flex items-center gap-2">
                        <button 
                            v-if="!isSelectingAllPoOps"
                            @click.stop="isSelectingAllPoOps = true"
                            class="text-xs bg-orange-500 text-white px-2 py-1 rounded hover:bg-orange-600 transition"
                        >
                            <i class="fa fa-check-square mr-1"></i>Multi Approve
                        </button>
                        <button 
                            v-else
                            @click.stop="isSelectingAllPoOps = false; selectedAllPoOpsApprovals.clear()"
                            class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600 transition"
                        >
                            <i class="fa fa-times mr-1"></i>Cancel
                        </button>
                        <button @click="showAllPoOpsModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <i class="fa-solid fa-times text-xl"></i>
                        </button>
                    </div>
                </div>

                <!-- Multi-approve actions -->
                <div v-if="isSelectingAllPoOps && selectedAllPoOpsApprovals.size > 0" class="mb-4 p-2 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-between">
                    <span class="text-sm font-medium text-orange-800 dark:text-orange-200">
                        {{ selectedAllPoOpsApprovals.size }} item dipilih
                    </span>
                    <div class="flex gap-2">
                        <button 
                            @click="selectAllAllPoOpsApprovals"
                            class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                        >
                            <i class="fa fa-check-double mr-1"></i>Select All
                        </button>
                        <button 
                            @click="approveMultipleAllPoOps"
                            class="text-xs bg-orange-600 text-white px-2 py-1 rounded hover:bg-orange-700 transition"
                        >
                            <i class="fa fa-check mr-1"></i>Approve Selected
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Cari</label>
                            <input v-model="poOpsSearchQuery" type="text" placeholder="No PO, Supplier, PR, atau Pembuat"
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-600 dark:text-gray-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                            <select v-model="poOpsStatusFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="submitted">Submitted</option>
                                <option value="pending">Pending</option>
                                <option value="awaiting">Awaiting</option>
                                <option value="waiting">Waiting</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal</label>
                            <select v-model="poOpsDateFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="today">Hari ini</option>
                                <option value="week">7 hari terakhir</option>
                                <option value="month">30 hari terakhir</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Urutkan</label>
                            <select v-model="poOpsSortBy"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="newest">Terbaru</option>
                                <option value="oldest">Terlama</option>
                                <option value="number">Nomor PO</option>
                                <option value="amount">Nominal</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div v-if="loadingAllPoOps" class="text-center py-6">
                    <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-orange-500"></div>
                    <p class="text-sm mt-2 text-gray-600 dark:text-gray-300">Memuat data...</p>
                </div>

                <div v-else>
                    <div v-if="filteredAllPendingPoOps.length === 0" class="text-center py-10">
                        <i class="fa-solid fa-check-circle text-4xl text-green-500 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-300">Tidak ada PO Ops pending</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Menampilkan {{ filteredAllPendingPoOps.length }} dari {{ allPendingPoOps.length }} PO Ops</div>
                        <div v-for="po in filteredAllPendingPoOps" :key="'all-po-ops-' + po.id"
                             class="p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 transition-colors"
                             :class="[
                                 isSelectingAllPoOps ? 'cursor-default' : 'cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600',
                                 selectedAllPoOpsApprovals.has(po.id) ? 'ring-2 ring-orange-500' : ''
                             ]"
                             @click="isSelectingAllPoOps ? toggleAllPoOpsSelection(po.id) : showPoOpsApprovalDetails(po.id)">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 flex-1 min-w-0">
                                    <input 
                                        v-if="isSelectingAllPoOps"
                                        type="checkbox"
                                        :checked="selectedAllPoOpsApprovals.has(po.id)"
                                        @click.stop="toggleAllPoOpsSelection(po.id)"
                                        class="w-4 h-4 text-orange-600 rounded focus:ring-orange-500"
                                    />
                                    <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-900 dark:text-white truncate">{{ po.number }}</span>
                                        <span class="text-xs px-2 py-0.5 rounded-full" :class="getStatusColor(po.status)">{{ (po.status || '').toString().toUpperCase() }}</span>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-300 truncate">
                                        {{ po.supplier?.name || 'Unknown Supplier' }} • Rp {{ new Intl.NumberFormat('id-ID').format(po.grand_total) }}
                                    </div>
                                    <div v-if="po.purchase_requisition" class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                                        <i class="fa fa-shopping-cart mr-1 text-green-600"></i>
                                        PR {{ po.purchase_requisition.pr_number }} — {{ po.purchase_requisition.title }}
                                    </div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <div class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        {{ new Date(po.date).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="po.approver_name" class="text-xs text-orange-500 dark:text-orange-400 font-medium whitespace-nowrap">
                                        <i class="fa fa-user-check mr-1"></i>{{ po.approver_name }}
                                    </div>
                                    <div v-else class="text-xs text-orange-500 dark:text-orange-400 font-medium whitespace-nowrap">
                                        <i class="fa fa-file-invoice mr-1"></i>PO Ops
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showAllPoOpsModal = false" class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
        </Teleport>

        <!-- All PR Modal -->
        <div v-if="showAllPrModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="showAllPrModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-5xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-list mr-2 text-green-500"></i>
                        Semua Purchase Requisition Pending
                    </h3>
                    <div class="flex items-center gap-2">
                        <button 
                            v-if="!isSelectingAllPr"
                            @click.stop="isSelectingAllPr = true"
                            class="text-xs bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600 transition"
                        >
                            <i class="fa fa-check-square mr-1"></i>Multi Approve
                        </button>
                        <button 
                            v-else
                            @click.stop="isSelectingAllPr = false; selectedAllPrApprovals.clear()"
                            class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600 transition"
                        >
                            <i class="fa fa-times mr-1"></i>Cancel
                        </button>
                        <button @click="showAllPrModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <i class="fa-solid fa-times text-xl"></i>
                        </button>
                    </div>
                </div>

                <!-- Multi-approve actions -->
                <div v-if="isSelectingAllPr && selectedAllPrApprovals.size > 0" class="mb-4 p-2 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-between">
                    <span class="text-sm font-medium text-green-800 dark:text-green-200">
                        {{ selectedAllPrApprovals.size }} item dipilih
                    </span>
                    <div class="flex gap-2">
                        <button 
                            @click="selectAllAllPrApprovals"
                            class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition"
                        >
                            <i class="fa fa-check-double mr-1"></i>Select All
                        </button>
                        <button 
                            @click="approveMultipleAllPr"
                            class="text-xs bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700 transition"
                        >
                            <i class="fa fa-check mr-1"></i>Approve Selected
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Cari</label>
                            <input v-model="prSearchQuery" type="text" placeholder="No PR, Judul, Divisi, Outlet, atau Pembuat"
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 dark:bg-gray-600 dark:text-gray-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                            <select v-model="prStatusFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="SUBMITTED">Submitted</option>
                                <option value="APPROVED">Approved</option>
                                <option value="REJECTED">Rejected</option>
                                <option value="PROCESSED">Processed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Mode</label>
                            <select v-model="prModeFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="pr_ops">PR Ops</option>
                                <option value="purchase_payment">Purchase Payment</option>
                                <option value="pr_assets">PR Assets</option>
                                <option value="travel_application">Travel Application</option>
                                <option value="kasbon">Kasbon</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal</label>
                            <select v-model="prDateFilter"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="">Semua</option>
                                <option value="today">Hari ini</option>
                                <option value="week">7 hari terakhir</option>
                                <option value="month">30 hari terakhir</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Urutkan</label>
                            <select v-model="prSortBy"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 dark:bg-gray-600 dark:text-gray-100">
                                <option value="newest">Terbaru</option>
                                <option value="oldest">Terlama</option>
                                <option value="number">Nomor PR</option>
                                <option value="amount">Nominal</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div v-if="loadingAllPr" class="text-center py-6">
                    <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-green-500"></div>
                    <p class="text-sm mt-2 text-gray-600 dark:text-gray-300">Memuat data...</p>
                </div>

                <div v-else>
                    <div v-if="filteredAllPrApprovals.length === 0" class="text-center py-10">
                        <i class="fa-solid fa-check-circle text-4xl text-green-500 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-300">Tidak ada Purchase Requisition pending</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Menampilkan {{ filteredAllPrApprovals.length }} dari {{ allPrApprovals.length }} Purchase Requisition</div>
                        <div v-for="pr in filteredAllPrApprovals" :key="'all-pr-' + pr.id"
                             class="p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 transition-colors"
                             :class="[
                                 isSelectingAllPr ? 'cursor-default' : 'cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600',
                                 selectedAllPrApprovals.has(pr.id) ? 'ring-2 ring-green-500' : ''
                             ]"
                             @click="isSelectingAllPr ? toggleAllPrSelection(pr.id) : showPrApprovalDetails(pr.id)">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 flex-1 min-w-0">
                                    <input 
                                        v-if="isSelectingAllPr"
                                        type="checkbox"
                                        :checked="selectedAllPrApprovals.has(pr.id)"
                                        @click.stop="toggleAllPrSelection(pr.id)"
                                        class="w-4 h-4 text-green-600 rounded focus:ring-green-500"
                                    />
                                    <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-900 dark:text-white truncate">{{ pr.pr_number }}</span>
                                        <span v-if="pr.mode" 
                                              :class="['text-xs px-2 py-0.5 rounded-full', getPrModeBadgeClass(pr.mode)]">
                                            {{ getPrModeLabel(pr.mode) }}
                                        </span>
                                        <span class="text-xs px-2 py-0.5 rounded-full" 
                                              :class="pr.status === 'SUBMITTED' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' : 
                                                      pr.status === 'APPROVED' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 
                                                      pr.status === 'REJECTED' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 
                                                      'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200'">
                                            {{ (pr.status || '').toString().toUpperCase() }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-300 truncate mt-1">
                                        {{ pr.title }}
                                    </div>
                                    <!-- Outlet dan Nilai PR - Lebih Menonjol -->
                                    <div class="flex items-center gap-3 mt-2">
                                        <!-- Get outlet from first item if available -->
                                        <div v-if="pr.items && pr.items.length > 0 && pr.items[0].outlet" class="flex items-center gap-1 bg-blue-100 dark:bg-blue-900/30 px-2 py-1 rounded">
                                            <i class="fa fa-store text-xs text-blue-600 dark:text-blue-400"></i>
                                            <span class="text-xs font-medium text-blue-700 dark:text-blue-300">{{ pr.items[0].outlet.nama_outlet }}</span>
                                            <span v-if="pr.items.filter((item, idx, self) => self.findIndex(i => i.outlet_id === item.outlet_id) === idx).length > 1" class="text-[10px] text-blue-600 dark:text-blue-400">+{{ pr.items.filter((item, idx, self) => self.findIndex(i => i.outlet_id === item.outlet_id) === idx).length - 1 }}</span>
                                        </div>
                                        <div v-else-if="pr.outlet?.nama_outlet" class="flex items-center gap-1 bg-blue-100 dark:bg-blue-900/30 px-2 py-1 rounded">
                                            <i class="fa fa-store text-xs text-blue-600 dark:text-blue-400"></i>
                                            <span class="text-xs font-medium text-blue-700 dark:text-blue-300">{{ pr.outlet.nama_outlet }}</span>
                                        </div>
                                        <div class="flex items-center gap-1 bg-green-100 dark:bg-green-900/30 px-2 py-1 rounded">
                                            <i class="fa fa-money-bill-wave text-xs text-green-600 dark:text-green-400"></i>
                                            <span class="text-sm font-semibold text-green-700 dark:text-green-300">Rp {{ new Intl.NumberFormat('id-ID').format(pr.amount || 0) }}</span>
                                        </div>
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 truncate mt-1">
                                        {{ pr.division?.nama_divisi || '-' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-1">
                                        <i class="fa fa-user mr-1 text-green-600"></i>
                                        {{ pr.creator?.nama_lengkap || pr.created_by_name || '-' }}
                                    </div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <div class="flex items-center gap-2">
                                        <!-- Comment Icon with Badge -->
                                        <button
                                            @click.stop="showPrApprovalDetails(pr.id)"
                                            class="relative text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors"
                                            title="Comments"
                                        >
                                            <i class="fas fa-comment text-sm"></i>
                                            <span v-if="pr.unread_comments_count > 0" class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold rounded-full h-4 w-4 flex items-center justify-center min-w-[1rem]">
                                                {{ pr.unread_comments_count > 99 ? '99+' : pr.unread_comments_count }}
                                            </span>
                                        </button>
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        {{ new Date(pr.created_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div v-if="pr.approver_name" class="text-xs text-green-500 dark:text-green-400 font-medium whitespace-nowrap">
                                        <i class="fa fa-user-check mr-1"></i>{{ pr.approver_name }}
                                    </div>
                                    <div v-else class="text-xs text-green-500 dark:text-green-400 font-medium whitespace-nowrap">
                                        <i class="fa fa-shopping-cart mr-1"></i>PR Approval
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showAllPrModal = false" class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Personal Movement Detail Modal -->
        <div v-if="showMovementDetailModal && selectedMovement" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[70]" @click="showMovementDetailModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-3xl mx-4 max-h-[85vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-person-walking-arrow-right mr-2 text-emerald-500"></i>
                        Detail Personal Movement
                    </h3>
                    <button @click="showMovementDetailModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div v-if="loadingMovementDetail" class="text-center py-6">
                    <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-emerald-500"></div>
                    <p class="text-sm mt-2 text-gray-600 dark:text-gray-300">Memuat detail...</p>
                </div>

                <div v-else class="space-y-6">
                    <!-- Basic Info -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Karyawan</label>
                                <p class="text-gray-900 dark:text-white font-semibold">{{ selectedMovement.employee_nama_lengkap || selectedMovement.employee?.nama_lengkap || selectedMovement.employee_name }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Diajukan Oleh</label>
                                <p class="text-gray-900 dark:text-white font-semibold">
                                    {{ selectedMovement.created_by_name || selectedMovement.creator?.nama_lengkap || '-' }}
                                    <span v-if="selectedMovement.created_by_division_name || selectedMovement.creator?.divisi?.nama_divisi" class="text-sm font-normal text-gray-600 dark:text-gray-300">
                                        ({{ selectedMovement.created_by_division_name || selectedMovement.creator?.divisi?.nama_divisi }})
                                    </span>
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Jenis Movement</label>
                                <p class="text-gray-900 dark:text-white">{{ (selectedMovement.employment_type || '').replaceAll('_', ' ') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Status</label>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                      :class="selectedMovement.status === 'approved' ? 'bg-green-100 text-green-800' : selectedMovement.status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'">
                                    {{ (selectedMovement.status || '').toUpperCase() }}
                                </span>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Dibuat</label>
                                <p class="text-gray-900 dark:text-white">{{ new Date(selectedMovement.created_at).toLocaleString('id-ID') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Jabatan Saat Ini</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedMovement.employee?.jabatan?.nama_jabatan || selectedMovement.employee_jabatan || '-' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Divisi Saat Ini</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedMovement.employee?.divisi?.nama_divisi || selectedMovement.employee_divisi || '-' }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="text-sm font-medium text-gray-600 dark:text-gray-400">Outlet/Unit Saat Ini</label>
                                <p class="text-gray-900 dark:text-white">{{ selectedMovement.employee?.outlet?.nama_outlet || selectedMovement.employee_outlet || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Flow -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Approval Flow</h4>
                        <div v-if="sortedMovementApprovalFlows.length > 0" class="space-y-2">
                            <div 
                                v-for="(flow, index) in sortedMovementApprovalFlows"
                                :key="flow.id"
                                class="flex items-center justify-between p-3 rounded border"
                                :class="[
                                    flow.status === 'APPROVED' ? 'bg-green-50 dark:bg-green-900/20 border-green-300 dark:border-green-700' :
                                    flow.status === 'REJECTED' ? 'bg-red-50 dark:bg-red-900/20 border-red-300 dark:border-red-700' :
                                    'bg-white dark:bg-gray-600 border-gray-200 dark:border-gray-500'
                                ]"
                            >
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        Level {{ flow.approval_level }}
                                    </span>
                                    <div>
                                        <div class="font-medium text-sm text-gray-900 dark:text-white">
                                            {{ flow.approver?.nama_lengkap || flow.approver?.name || 'Unknown' }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-300">
                                            {{ flow.approver?.email || '-' }}
                                        </div>
                                        <div v-if="flow.approver?.jabatan?.nama_jabatan" class="text-xs text-blue-600 dark:text-blue-400 font-medium">
                                            {{ flow.approver.jabatan.nama_jabatan }}
                                        </div>
                                        <div v-if="flow.approver?.divisi?.nama_divisi" class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                                            Bagian: {{ flow.approver.divisi.nama_divisi }}
                                        </div>
                                        <div v-if="flow.comments" class="text-xs text-gray-600 dark:text-gray-400 mt-1 italic">
                                            "{{ flow.comments }}"
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium px-2 py-1 rounded-full"
                                         :class="[
                                             flow.status === 'APPROVED' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' :
                                             flow.status === 'REJECTED' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' :
                                             'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200'
                                         ]">
                                        {{ flow.status }}
                                    </div>
                                    <div v-if="flow.approved_at" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        <i class="fa fa-check-circle mr-1 text-green-500"></i>
                                        {{ new Date(flow.approved_at).toLocaleString('id-ID') }}
                                    </div>
                                    <div v-if="flow.rejected_at" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        <i class="fa fa-times-circle mr-1 text-red-500"></i>
                                        {{ new Date(flow.rejected_at).toLocaleString('id-ID') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Legacy Approval Flow (for backward compatibility) -->
                        <div v-else class="space-y-2">
                            <div class="flex items-center justify-between p-3 bg-white dark:bg-gray-600 rounded border border-gray-200 dark:border-gray-500">
                                <div>
                                    <div class="font-medium text-sm text-gray-900 dark:text-white">HOD</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-300">{{ selectedMovement.hod_approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm" :class="(selectedMovement.hod_approval || 'PENDING').toUpperCase() === 'APPROVED' ? 'text-green-600' : (selectedMovement.hod_approval || 'PENDING').toUpperCase() === 'REJECTED' ? 'text-red-600' : 'text-yellow-600'">
                                        {{ (selectedMovement.hod_approval || 'PENDING').toUpperCase() }}
                                    </div>
                                    <div v-if="selectedMovement.hod_approval_date" class="text-xs text-gray-500">{{ new Date(selectedMovement.hod_approval_date).toLocaleString('id-ID') }}</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-white dark:bg-gray-600 rounded border border-gray-200 dark:border-gray-500">
                                <div>
                                    <div class="font-medium text-sm text-gray-900 dark:text-white">GM</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-300">{{ selectedMovement.gm_approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm" :class="(selectedMovement.gm_approval || 'PENDING').toUpperCase() === 'APPROVED' ? 'text-green-600' : (selectedMovement.gm_approval || 'PENDING').toUpperCase() === 'REJECTED' ? 'text-red-600' : 'text-yellow-600'">
                                        {{ (selectedMovement.gm_approval || 'PENDING').toUpperCase() }}
                                    </div>
                                    <div v-if="selectedMovement.gm_approval_date" class="text-xs text-gray-500">{{ new Date(selectedMovement.gm_approval_date).toLocaleString('id-ID') }}</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-white dark:bg-gray-600 rounded border border-gray-200 dark:border-gray-500">
                                <div>
                                    <div class="font-medium text-sm text-gray-900 dark:text-white">GM HR</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-300">{{ selectedMovement.gm_hr_approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm" :class="(selectedMovement.gm_hr_approval || 'PENDING').toUpperCase() === 'APPROVED' ? 'text-green-600' : (selectedMovement.gm_hr_approval || 'PENDING').toUpperCase() === 'REJECTED' ? 'text-red-600' : 'text-yellow-600'">
                                        {{ (selectedMovement.gm_hr_approval || 'PENDING').toUpperCase() }}
                                    </div>
                                    <div v-if="selectedMovement.gm_hr_approval_date" class="text-xs text-gray-500">{{ new Date(selectedMovement.gm_hr_approval_date).toLocaleString('id-ID') }}</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-white dark:bg-gray-600 rounded border border-gray-200 dark:border-gray-500">
                                <div>
                                    <div class="font-medium text-sm text-gray-900 dark:text-white">BOD</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-300">{{ selectedMovement.bod_approver?.nama_lengkap || '-' }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm" :class="(selectedMovement.bod_approval || 'PENDING').toUpperCase() === 'APPROVED' ? 'text-green-600' : (selectedMovement.bod_approval || 'PENDING').toUpperCase() === 'REJECTED' ? 'text-red-600' : 'text-yellow-600'">
                                        {{ (selectedMovement.bod_approval || 'PENDING').toUpperCase() }}
                                    </div>
                                    <div v-if="selectedMovement.bod_approval_date" class="text-xs text-gray-500">{{ new Date(selectedMovement.bod_approval_date).toLocaleString('id-ID') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Changes Summary -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">Perubahan</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div v-if="selectedMovement.position_change">
                                <div class="text-xs text-gray-500 dark:text-gray-300 mb-1">Jabatan</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ displayMovement(selectedMovement.position_from) }} ➝ <span class="font-semibold">{{ displayMovement(selectedMovement.position_to) }}</span></div>
                            </div>
                            <div v-if="selectedMovement.level_change">
                                <div class="text-xs text-gray-500 dark:text-gray-300 mb-1">Level</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ displayMovement(selectedMovement.level_from) }} ➝ <span class="font-semibold">{{ displayMovement(selectedMovement.level_to) }}</span></div>
                            </div>
                            <div v-if="selectedMovement.department_change">
                                <div class="text-xs text-gray-500 dark:text-gray-300 mb-1">Departemen</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ displayMovement(selectedMovement.department_from) }} ➝ <span class="font-semibold">{{ displayMovement(selectedMovement.department_to) }}</span></div>
                            </div>
                            <div v-if="selectedMovement.division_change">
                                <div class="text-xs text-gray-500 dark:text-gray-300 mb-1">Divisi</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ displayMovement(selectedMovement.division_from) }} ➝ <span class="font-semibold">{{ displayMovement(selectedMovement.division_to) }}</span></div>
                            </div>
                            <div v-if="selectedMovement.unit_property_change">
                                <div class="text-xs text-gray-500 dark:text-gray-300 mb-1">Outlet/Unit</div>
                                <div class="text-sm text-gray-900 dark:text-white">{{ displayMovement(selectedMovement.unit_property_from) }} ➝ <span class="font-semibold">{{ displayMovement(selectedMovement.unit_property_to) }}</span></div>
                            </div>
                        </div>
                        <div v-if="selectedMovement.employment_effective_date" class="mt-4 text-xs text-gray-600 dark:text-gray-300">
                            <span class="font-medium">Efektif:</span> {{ new Date(selectedMovement.employment_effective_date).toLocaleDateString('id-ID') }}
                        </div>
                    </div>

                    <!-- Gaji dari Master Payroll -->
                    <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-lg border border-emerald-200 dark:border-emerald-800">
                        <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                            <i class="fa fa-money-bill-wave mr-2 text-emerald-600"></i>
                            Gaji (Master Payroll)
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <div class="text-xs text-gray-500 dark:text-gray-300 mb-1">Gaji Pokok saat ini</div>
                                <div class="text-sm font-semibold text-gray-900 dark:text-white">Rp {{ new Intl.NumberFormat('id-ID').format(selectedMovement.payroll_gaji_pokok || 0) }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500 dark:text-gray-300 mb-1">Tunjangan saat ini</div>
                                <div class="text-sm font-semibold text-gray-900 dark:text-white">Rp {{ new Intl.NumberFormat('id-ID').format(selectedMovement.payroll_tunjangan || 0) }}</div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-medium text-gray-600 dark:text-gray-300 mb-1 block">Gaji Pokok diajukan</label>
                                <input
                                    v-model="movementGajiPokokInput"
                                    type="text"
                                    inputmode="numeric"
                                    :disabled="!canApproveSelectedMovement"
                                    class="w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white px-3 py-2 text-sm disabled:bg-gray-100 dark:disabled:bg-gray-700"
                                    @blur="movementGajiPokokInput = formatMovementSalaryInput(movementGajiPokokInput)"
                                />
                            </div>
                            <div>
                                <label class="text-xs font-medium text-gray-600 dark:text-gray-300 mb-1 block">Tunjangan diajukan</label>
                                <input
                                    v-model="movementTunjanganInput"
                                    type="text"
                                    inputmode="numeric"
                                    :disabled="!canApproveSelectedMovement"
                                    class="w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white px-3 py-2 text-sm disabled:bg-gray-100 dark:disabled:bg-gray-700"
                                    @blur="movementTunjanganInput = formatMovementSalaryInput(movementTunjanganInput)"
                                />
                            </div>
                        </div>
                        <div class="mt-3 text-sm text-gray-700 dark:text-gray-200">
                            Total: <span class="font-semibold">Rp {{ movementSalaryTotalDisplay }}</span>
                        </div>
                        <p v-if="canApproveSelectedMovement" class="mt-2 text-xs text-emerald-700 dark:text-emerald-300">
                            Jika diubah lalu di-approve sampai selesai, nilai ini langsung tersimpan ke Master Payroll.
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                        <button @click="showMovementDetailModal = false" class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Tutup
                        </button>
                        <template v-if="canApproveSelectedMovement">
                            <button @click="rejectSelectedMovement" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors">
                                <i class="fa fa-times mr-2"></i>Tolak
                            </button>
                            <button @click="approveSelectedMovement" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                                <i class="fa fa-check mr-2"></i>Approve
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- All Pending Personal Movement Approvals Modal -->
        <div v-if="showAllMovementApprovalsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[50]" @click="showAllMovementApprovalsModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        <i class="fa fa-list-check mr-2 text-emerald-500"></i>
                        Semua Personal Movement Pending
                    </h3>
                    <button @click="showAllMovementApprovalsModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Cari</label>
                            <input v-model="movementSearchQuery" type="text" placeholder="Nama karyawan, judul, dll"
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 dark:bg-gray-600 dark:text-gray-100" />
                        </div>
                    </div>
                </div>

                <div v-if="filteredMovementApprovals.length === 0" class="text-center py-10">
                    <i class="fa-solid fa-check-circle text-4xl text-green-500 mb-2"></i>
                    <p class="text-gray-600 dark:text-gray-300">Tidak ada Personal Movement pending</p>
                </div>
                <div v-else class="space-y-3">
                    <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Menampilkan {{ filteredMovementApprovals.length }} dari {{ pendingMovementApprovals.length }} Personal Movement</div>
                    <div v-for="mv in filteredMovementApprovals" :key="'all-pm-' + mv.id"
                         class="p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors cursor-pointer"
                         @click="openMovementApproval(mv)">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold text-gray-900 dark:text-white truncate">Personal Movement</div>
                                <div class="text-xs text-gray-600 dark:text-gray-300 truncate">{{ mv.employee_name }} — {{ (mv.employment_type || '').replaceAll('_', ' ') }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                                    Dibuat oleh: {{ movementCreatedByName(mv) }}
                                    <span v-if="movementCreatedByDivision(mv)"> ({{ movementCreatedByDivision(mv) }})</span>
                                </div>
                                <div v-if="mv.approver_name" class="text-xs text-emerald-600 dark:text-emerald-400 truncate mt-0.5">
                                    Approver: {{ mv.approver_name }}
                                    <span v-if="mv.approver_division_name"> ({{ mv.approver_division_name }})</span>
                                </div>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 pl-3 whitespace-nowrap">
                                {{ new Date(mv.created_at).toLocaleDateString('id-ID') }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-600">
                    <button @click="showAllMovementApprovalsModal = false" class="px-4 py-2 text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Announcements Modal -->
        <div v-if="showAnnouncementsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeAnnouncementsModal">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-6xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                                Semua Pengumuman
                            </h3>
                            <button @click="closeAnnouncementsModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                <i class="fa-solid fa-times text-xl"></i>
                            </button>
                        </div>

                        <!-- Filters -->
                        <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <!-- Search -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cari</label>
                                    <input 
                                        v-model="announcementsFilters.search"
                                        type="text" 
                                        placeholder="Cari pengumuman..."
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100"
                                    />
                                </div>

                                <!-- Target -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Target</label>
                                    <select 
                                        v-model="announcementsFilters.target"
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100"
                                    >
                                        <option value="">Semua Target</option>
                                        <option value="all">Semua Karyawan</option>
                                        <option value="outlet">Outlet Tertentu</option>
                                        <option value="division">Divisi Tertentu</option>
                                        <option value="level">Level Tertentu</option>
                                    </select>
                                </div>

                                <!-- Date From -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Dari Tanggal</label>
                                    <input 
                                        v-model="announcementsFilters.date_from"
                                        type="date" 
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100"
                                    />
                                </div>

                                <!-- Date To -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sampai Tanggal</label>
                                    <input 
                                        v-model="announcementsFilters.date_to"
                                        type="date" 
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-600 dark:text-gray-100"
                                    />
                                </div>
                            </div>

                            <!-- Filter Actions -->
                            <div class="flex justify-end gap-2 mt-4">
                                <button 
                                    @click="clearFilters"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-600 hover:bg-gray-200 dark:hover:bg-gray-500 rounded-md transition-colors"
                                >
                                    Reset Filter
                                </button>
                                <button 
                                    @click="applyFilters"
                                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md transition-colors"
                                >
                                    Terapkan Filter
                                </button>
                            </div>
                        </div>

                        <!-- Loading State -->
                        <div v-if="loadingAnnouncements" class="text-center py-8">
                            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
                            <p class="text-sm mt-2 text-gray-600 dark:text-gray-400">Memuat pengumuman...</p>
                        </div>

                        <!-- Empty State -->
                        <div v-else-if="announcements.length === 0" class="text-center py-8">
                            <div class="mb-4 text-gray-400 dark:text-gray-500">
                                <i class="fas fa-bullhorn text-4xl"></i>
                            </div>
                            <p class="text-gray-600 dark:text-gray-400">Tidak ada pengumuman yang ditemukan</p>
                        </div>

                        <!-- Announcements List -->
                        <div v-else class="space-y-4 max-h-96 overflow-y-auto">
                            <div 
                                v-for="announcement in announcements" 
                                :key="announcement.id"
                                class="border border-gray-200 dark:border-gray-600 rounded-lg p-4 hover:shadow-md transition-shadow cursor-pointer"
                                @click="viewAnnouncement(announcement.id)"
                            >
                                <!-- Header -->
                                <div class="flex items-start justify-between mb-2">
                                    <div class="flex-1 mr-4">
                                        <h4 class="font-semibold text-gray-900 dark:text-white">
                                            {{ announcement.title }}
                                        </h4>
                                        <div class="flex items-center gap-2 mt-1">
                                            <!-- Avatar User Pembuat -->
                                            <div v-if="announcement.creator_avatar" class="w-5 h-5 rounded-full overflow-hidden cursor-pointer hover:scale-110 transition-transform" @click="openImageModal(`/storage/${announcement.creator_avatar}`)">
                                                <img 
                                                    :src="`/storage/${announcement.creator_avatar}`" 
                                                    :alt="announcement.creator_name"
                                                    class="w-full h-full object-cover"
                                                />
                                            </div>
                                            <div 
                                                v-else 
                                                class="w-5 h-5 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold"
                                            >
                                                {{ getInitials(announcement.creator_name) }}
                                            </div>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ announcement.creator_name || 'Unknown' }}
                                            </span>
                                        </div>
                                    </div>
                                    <span class="text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        {{ announcement.created_at_formatted }}
                                    </span>
                                </div>

                                <!-- Content -->
                                <p v-if="announcement.content" class="text-sm text-gray-600 dark:text-gray-300 mb-3 line-clamp-3">
                                    {{ announcement.content }}
                                </p>

                                <!-- Image -->
                                <div v-if="announcement.image_path" class="mb-3">
                                    <img 
                                        :src="`/storage/${announcement.image_path}`" 
                                        :alt="announcement.title"
                                        class="w-full h-32 object-cover rounded-lg"
                                    />
                                </div>

                                <!-- Files -->
                                <div v-if="announcement.files && announcement.files.length > 0" class="flex items-center gap-2 mb-3">
                                    <i class="fas fa-paperclip text-gray-400"></i>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ announcement.files.length }} file terlampir
                                    </span>
                                </div>

                                <!-- Target Info -->
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-users text-gray-400"></i>
                                        <span class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ getTargetNames(announcement.targets) }}
                                        </span>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div v-if="announcementsPagination.last_page > 1" class="mt-6 flex items-center justify-between">
                            <div class="text-sm text-gray-700 dark:text-gray-300">
                                Menampilkan {{ (announcementsPagination.current_page - 1) * announcementsPagination.per_page + 1 }} 
                                sampai {{ Math.min(announcementsPagination.current_page * announcementsPagination.per_page, announcementsPagination.total) }} 
                                dari {{ announcementsPagination.total }} pengumuman
                            </div>
                            
                            <div class="flex items-center gap-2">
                                <!-- Previous Button -->
                                <button 
                                    @click="changePage(announcementsPagination.current_page - 1)"
                                    :disabled="announcementsPagination.current_page <= 1"
                                    class="px-3 py-2 text-sm font-medium text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    Sebelumnya
                                </button>

                                <!-- Page Numbers -->
                                <div class="flex items-center gap-1">
                                    <button 
                                        v-for="page in Math.min(5, announcementsPagination.last_page)" 
                                        :key="page"
                                        @click="changePage(page)"
                                        :class="[
                                            'px-3 py-2 text-sm font-medium rounded-md',
                                            page === announcementsPagination.current_page 
                                                ? 'bg-blue-600 text-white' 
                                                : 'text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600'
                                        ]"
                                    >
                                        {{ page }}
                                    </button>
                                </div>

                                <!-- Next Button -->
                                <button 
                                    @click="changePage(announcementsPagination.current_page + 1)"
                                    :disabled="announcementsPagination.current_page >= announcementsPagination.last_page"
                                    class="px-3 py-2 text-sm font-medium text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    Selanjutnya
                                </button>
                            </div>
                        </div>
            </div>
        </div>

        <!-- Training Detail Modal -->
        <!-- <div v-if="showTrainingDetailModal && selectedTrainingDetail" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeTrainingDetailModal"> -->
        <div v-if="false" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-800">Detail Training</h3>
                    <div class="flex items-center space-x-2">
                        <button @click="refreshTrainingDetail" :disabled="refreshingTrainingDetail" class="text-slate-500 hover:text-slate-700 disabled:opacity-50 disabled:cursor-not-allowed" title="Refresh Data">
                            <svg v-if="!refreshingTrainingDetail" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            <svg v-else class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                        </button>
                        <button @click="closeTrainingDetailModal" class="text-slate-500 hover:text-slate-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="space-y-4">
                    <!-- Training Info -->
                    <div class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <h4 class="text-lg font-semibold text-slate-800 mb-3">{{ selectedTrainingDetail.course_title }}</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-sm font-medium text-slate-700 mb-1">Tanggal</div>
                                <div class="text-sm text-slate-900">{{ new Date(selectedTrainingDetail.scheduled_date).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-slate-700 mb-1">Waktu</div>
                                <div class="text-sm text-slate-900">{{ selectedTrainingDetail.start_time }} - {{ selectedTrainingDetail.end_time }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-slate-700 mb-1">Lokasi</div>
                                <div class="text-sm text-slate-900">{{ selectedTrainingDetail.outlet_name }}</div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-slate-700 mb-1">Role</div>
                                <div class="text-sm text-slate-900">{{ selectedTrainingDetail.role }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Trainers Info -->
                    <div v-if="selectedTrainingDetail.trainers && selectedTrainingDetail.trainers.length > 0" class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                        <h5 class="text-md font-semibold text-slate-800 mb-2">Trainer</h5>
                        <div class="space-y-2">
                            <div v-for="trainer in selectedTrainingDetail.trainers" :key="trainer.id" class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white text-sm font-semibold">
                                    {{ trainer.trainer_name ? trainer.trainer_name.charAt(0).toUpperCase() : 'T' }}
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-slate-800">{{ trainer.trainer_name }}</div>
                                    <div class="text-xs text-slate-600">{{ trainer.trainer_type === 'internal' ? 'Internal' : 'External' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sessions -->
                    <div v-if="selectedTrainingDetail.sessions && selectedTrainingDetail.sessions.length > 0">
                        <h5 class="text-md font-semibold text-slate-800 mb-3">Sesi Training</h5>
                        <div class="space-y-4">
                            <div v-for="(session, sessionIndex) in selectedTrainingDetail.sessions" :key="session.id" 
                                 class="border border-slate-200 rounded-lg p-4 bg-slate-50">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-indigo-500 rounded-full flex items-center justify-center text-white text-sm font-semibold">
                                            {{ sessionIndex + 1 }}
                                        </div>
                                        <div>
                                            <h6 class="text-sm font-semibold text-slate-800">{{ session.session_title }}</h6>
                                            <div class="text-xs text-slate-600">
                                                {{ session.estimated_duration_minutes }} menit
                                                <span v-if="session.is_required" class="ml-2 px-2 py-1 bg-red-100 text-red-800 text-xs rounded-full">Wajib</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span v-if="session.can_access" class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                            <i class="fa-solid fa-check mr-1"></i>Dapat Diakses
                                        </span>
                                        <span v-else class="px-2 py-1 bg-gray-100 text-gray-800 text-xs rounded-full">
                                            <i class="fa-solid fa-lock mr-1"></i>Terkunci
                                        </span>
                                    </div>
                                </div>
                                
                                <p v-if="session.session_description" class="text-sm text-slate-600 mb-3">{{ session.session_description }}</p>

                                <!-- Session Items -->
                                <div v-if="session.items && session.items.length > 0" class="ml-6 space-y-2">
                                    <!-- For trainers: only show materials, no interaction required -->
                                    <div v-if="isTrainer" class="space-y-2">
                                        <div v-for="(item, itemIndex) in session.items.filter(item => item.item_type === 'material')" :key="item.id" 
                                             class="flex items-center justify-between p-2 bg-white rounded border border-slate-200"
                                             :class="{
                                                 'cursor-pointer hover:bg-slate-50': item.can_access,
                                                 'cursor-not-allowed opacity-60': !item.can_access
                                             }"
                                             @click="item.can_access ? handleMaterialItemClick(item, session) : null">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-xs font-semibold bg-blue-500">
                                                    <i class="fa-solid fa-file text-xs"></i>
                                                </div>
                                                <div>
                                                    <div class="text-sm font-medium text-slate-800">{{ item.title }}</div>
                                                    <div class="text-xs text-slate-600">
                                                        Material • {{ item.estimated_duration_minutes }} menit
                                                        <span v-if="item.is_required" class="ml-2 text-red-600">*</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <!-- Material completed status for trainer -->
                                                <span v-if="item.is_completed && item.completion_status" 
                                                      class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                    <i class="fa-solid fa-check-circle mr-1"></i>
                                                    Selesai
                                                </span>
                                                <!-- Material accessible but not completed -->
                                                <span v-else-if="item.can_access" class="text-xs text-blue-600 font-medium">
                                                    <i class="fa-solid fa-eye mr-1"></i>
                                                    Lihat Materi
                                                </span>
                                                <!-- Material locked -->
                                                <span v-else class="text-xs text-gray-500 font-medium">
                                                    <i class="fa-solid fa-lock mr-1"></i>
                                                    Terkunci
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <!-- Trainer notice -->
                                        <div v-if="session.items.filter(item => item.item_type === 'material').length > 0" 
                                             class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                            <div class="flex items-center gap-2">
                                                <i class="fa-solid fa-info-circle text-blue-500"></i>
                                                <span class="text-sm text-blue-700 font-medium">Sebagai Trainer</span>
                                            </div>
                                            <p class="text-xs text-blue-600 mt-1">
                                                Anda dapat melihat materi training di atas. Tidak perlu mengikuti sesi item lainnya.
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <!-- For regular participants: show all items with full interaction -->
                                    <div v-else>
                                        <div v-for="(item, itemIndex) in session.items" :key="item.id" 
                                             class="flex items-center justify-between p-2 bg-white rounded border border-slate-200"
                                             :class="{
                                                 'cursor-pointer hover:bg-slate-50': item.can_access,
                                                 'cursor-not-allowed opacity-60': !item.can_access
                                             }"
                                             @click="handleSessionItemClick(item, session)">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-xs font-semibold"
                                                 :class="{
                                                     'bg-green-500': item.can_access,
                                                     'bg-gray-400': !item.can_access
                                                 }">
                                                {{ itemIndex + 1 }}
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-slate-800">{{ item.title }}</div>
                                                <div class="text-xs text-slate-600">
                                                    {{ item.item_type }} • {{ item.estimated_duration_minutes }} menit
                                                    <span v-if="item.is_required" class="ml-2 text-red-600">*</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <!-- Quiz completed status -->
                                            <span v-if="item.item_type === 'quiz' && item.is_completed && item.completion_status" 
                                                  class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">
                                                <i class="fa-solid fa-trophy mr-1"></i>
                                                Selesai ({{ item.completion_status.score }}%)
                                            </span>
                                            <!-- Material completed status -->
                                            <span v-else-if="item.item_type === 'material' && item.is_completed && item.completion_status" 
                                                  class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                <i class="fa-solid fa-check-circle mr-1"></i>
                                                Selesai
                                            </span>
                                            <!-- Quiz accessible but not completed -->
                                            <span v-else-if="item.item_type === 'quiz' && item.can_access && !item.is_completed" 
                                                  class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                <i class="fa-solid fa-play mr-1"></i>Mulai Quiz
                                            </span>
                                            <!-- Material accessible but not completed -->
                                            <span v-else-if="item.item_type === 'material' && item.can_access && !item.is_completed" 
                                                  class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">
                                                <i class="fa-solid fa-file mr-1"></i>Buka Material
                                            </span>
                                            <!-- Other items accessible -->
                                            <span v-else-if="item.can_access" class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                <i class="fa-solid fa-check mr-1"></i>Dapat Diakses
                                            </span>
                                            <!-- Items locked -->
                                            <span v-else class="px-2 py-1 bg-gray-100 text-gray-800 text-xs rounded-full">
                                                <i class="fa-solid fa-lock mr-1"></i>Terkunci
                                            </span>
                                        </div>
                                    </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Sessions -->
                    <div v-else class="text-center py-8 text-slate-500">
                        <i class="fa-solid fa-book-open text-4xl mb-2"></i>
                        <p>Belum ada sesi training yang tersedia</p>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="flex justify-between gap-3 mt-6 pt-4 border-t border-slate-200">
                    <div class="flex gap-2">
                        <!-- Check-in Button (show if not checked in) -->
                        <button v-if="!selectedTrainingDetail.check_in_time" 
                                @click="openTrainingCheckInModal" 
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                            <i class="fa-solid fa-qrcode mr-2"></i>
                            Check-in QR Code
                        </button>
                        
                        <!-- Check-out Button (show if checked in but not checked out AND review already given) -->
                        <button v-if="selectedTrainingDetail.check_in_time && !selectedTrainingDetail.check_out_time && !selectedTrainingDetail.can_give_feedback" 
                                @click="openTrainingCheckOutModal" 
                                class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700 transition-colors">
                            <i class="fa-solid fa-sign-out-alt mr-2"></i>
                            Check-out QR Code
                        </button>
                        
                        <!-- Review Button (show if all items completed and can give feedback) -->
                        <button v-if="allSessionItemsCompleted && selectedTrainingDetail.can_give_feedback" 
                                @click="openTrainingReviewModal" 
                                class="px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700 transition-colors">
                            <i class="fa-solid fa-star mr-2"></i>
                            Berikan Review
                        </button>
                        
                        <!-- Review Button (show if checked out and can give feedback) - fallback -->
                        <button v-else-if="selectedTrainingDetail.check_out_time && selectedTrainingDetail.can_give_feedback" 
                                @click="openTrainingReviewModal" 
                                class="px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700 transition-colors">
                            <i class="fa-solid fa-star mr-2"></i>
                            Berikan Review
                        </button>
                        
                        <!-- Message: Review required before check-out -->
                        <div v-if="selectedTrainingDetail.check_in_time && !selectedTrainingDetail.check_out_time && selectedTrainingDetail.can_give_feedback" 
                             class="px-4 py-2 bg-yellow-100 text-yellow-800 rounded-md border border-yellow-200 flex items-center">
                            <i class="fa-solid fa-exclamation-triangle mr-2"></i>
                            Berikan review terlebih dahulu sebelum check-out
                        </div>
                        
                        <!-- Review Already Given (show if checked out but already reviewed) -->
                        <div v-if="selectedTrainingDetail.check_out_time && !selectedTrainingDetail.can_give_feedback" 
                             class="px-4 py-2 bg-green-100 text-green-800 rounded-md border border-green-200 flex items-center">
                            <i class="fa-solid fa-check-circle mr-2"></i>
                            Review Sudah Diberikan
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button @click="closeTrainingDetailModal" 
                                class="px-4 py-2 text-slate-600 border border-slate-300 rounded-md hover:bg-slate-50 transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Training Check-in QR Code Modal -->
        <!-- <div v-if="showTrainingCheckInModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeTrainingCheckInModal"> -->
        <div v-if="false" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-800">Check-in Training</h3>
                    <button @click="closeTrainingCheckInModal" class="text-slate-500 hover:text-slate-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <!-- Training Info -->
                    <div v-if="selectedTrainingDetail" class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <h4 class="text-md font-semibold text-slate-800 mb-2">{{ selectedTrainingDetail.course_title }}</h4>
                        <div class="text-sm text-slate-600 space-y-1">
                            <div>{{ new Date(selectedTrainingDetail.scheduled_date).toLocaleDateString('id-ID') }}</div>
                            <div>{{ selectedTrainingDetail.start_time }} - {{ selectedTrainingDetail.end_time }}</div>
                            <div>{{ selectedTrainingDetail.outlet_name }}</div>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs font-medium">Status Training:</span>
                                <span class="px-2 py-1 text-xs rounded-full" :class="{
                                    'bg-green-100 text-green-800': selectedTrainingDetail.training_status === 'ongoing',
                                    'bg-yellow-100 text-yellow-800': selectedTrainingDetail.training_status === 'scheduled',
                                    'bg-red-100 text-red-800': selectedTrainingDetail.training_status === 'completed',
                                    'bg-gray-100 text-gray-800': !selectedTrainingDetail.training_status
                                }">
                                    {{ selectedTrainingDetail.training_status || 'Unknown' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- QR Code Input -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">QR Code Training</label>
                        <div class="flex gap-2">
                            <input 
                                v-model="qrCodeInput" 
                                type="text" 
                                placeholder="Scan atau masukkan QR Code training..."
                                class="flex-1 px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                @keyup.enter="processTrainingCheckIn"
                            />
                            <button 
                                @click="showCamera = true" 
                                class="bg-green-500 text-white px-3 py-2 rounded-md hover:bg-green-600 transition-colors"
                                :disabled="isProcessingCheckIn"
                            >
                                <i class="fa-solid fa-camera"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Status Message -->
                    <div v-if="checkInStatusMessage" class="p-3 rounded-lg" :class="{
                        'bg-green-50 text-green-800 border border-green-200': checkInStatusMessage.includes('Berhasil') || checkInStatusMessage.includes('berhasil'),
                        'bg-red-50 text-red-800 border border-red-200': checkInStatusMessage.includes('Error') || checkInStatusMessage.includes('Gagal') || checkInStatusMessage.includes('gagal'),
                        'bg-blue-50 text-blue-800 border border-blue-200': !checkInStatusMessage.includes('Berhasil') && !checkInStatusMessage.includes('Error') && !checkInStatusMessage.includes('Gagal')
                    }">
                        <div class="flex items-center gap-2">
                            <i v-if="checkInStatusMessage.includes('Berhasil') || checkInStatusMessage.includes('berhasil')" class="fa-solid fa-check-circle"></i>
                            <i v-else-if="checkInStatusMessage.includes('Error') || checkInStatusMessage.includes('Gagal') || checkInStatusMessage.includes('gagal')" class="fa-solid fa-exclamation-circle"></i>
                            <i v-else class="fa-solid fa-info-circle"></i>
                            <span class="text-sm font-medium">{{ checkInStatusMessage }}</span>
                        </div>
                    </div>

                    <!-- Warning Message for Non-Ongoing Training -->
                    <div v-if="selectedTrainingDetail && selectedTrainingDetail.training_status !== 'ongoing'" class="p-3 rounded-lg bg-yellow-50 text-yellow-800 border border-yellow-200">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-exclamation-triangle"></i>
                            <span class="text-sm font-medium">
                                Check-in hanya bisa dilakukan saat training berstatus "ongoing". 
                                Status saat ini: {{ selectedTrainingDetail.training_status || 'Unknown' }}
                            </span>
                        </div>
                    </div>

                    <!-- Instructions -->
                    <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                        <h5 class="font-semibold text-blue-800 mb-2">Cara Check-in:</h5>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li>• Scan QR Code training dengan kamera</li>
                            <li>• Atau masukkan QR Code secara manual</li>
                            <li>• Pastikan Anda sudah terdaftar sebagai peserta training</li>
                            <li>• Check-in hanya bisa dilakukan saat training berstatus "ongoing"</li>
                        </ul>
                    </div>

                    <!-- Debug Info (only in development) -->
                    <div v-if="isDevelopment" class="bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <h6 class="font-semibold text-gray-800 mb-2">Debug Info:</h6>
                        <div class="text-xs text-gray-600 space-y-1">
                            <div>User ID: {{ user.id }}</div>
                            <div>User Name: {{ user.nama_lengkap }}</div>
                            <div>Training ID: {{ selectedTrainingDetail?.schedule_id }}</div>
                            <div>QR Code: {{ qrCodeInput.substring(0, 50) }}...</div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-3">
                        <button 
                            @click="processTrainingCheckIn" 
                            :disabled="!qrCodeInput.trim() || isProcessingCheckIn || selectedTrainingDetail?.training_status !== 'ongoing'"
                            class="flex-1 px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <i v-if="isProcessingCheckIn" class="fa-solid fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fa-solid fa-check mr-2"></i>
                            {{ isProcessingCheckIn ? 'Memproses...' : 'Check-in' }}
                        </button>
                        <button 
                            @click="closeTrainingCheckInModal" 
                            class="px-4 py-2 text-slate-600 border border-slate-300 rounded-md hover:bg-slate-50 transition-colors"
                        >
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- QR Scanner Camera Modal -->
        <div v-if="showCamera" class="fixed inset-0 z-[60] flex items-center justify-center bg-black bg-opacity-40">
            <div class="bg-white rounded-xl shadow-lg p-6 relative w-full max-w-md">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-lg font-semibold text-slate-800">Scan QR Code</h4>
                    <button @click="closeCamera" class="text-slate-500 hover:text-slate-700">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>
                
                <div v-if="cameras.length > 1" class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Pilih Kamera</label>
                    <select v-model="selectedCameraId" @change="switchCamera" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option v-for="cam in cameras" :key="cam.id" :value="cam.id">{{ cam.label }}</option>
                    </select>
                </div>
                
                <div id="training-qr-reader" style="width: 100%"></div>
                
                <div class="mt-4 text-center">
                    <button @click="closeCamera" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors">
                        Tutup Kamera
                    </button>
                </div>
            </div>
        </div>

        <!-- Training Check-out QR Code Modal -->
        <!-- <div v-if="showTrainingCheckOutModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeTrainingCheckOutModal"> -->
        <div v-if="false" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-800">Check-out Training</h3>
                    <button @click="closeTrainingCheckOutModal" class="text-slate-500 hover:text-slate-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <!-- Training Info -->
                    <div v-if="selectedTrainingDetail" class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <h4 class="text-md font-semibold text-slate-800 mb-2">{{ selectedTrainingDetail.course_title }}</h4>
                        <div class="text-sm text-slate-600 space-y-1">
                            <div>{{ new Date(selectedTrainingDetail.scheduled_date).toLocaleDateString('id-ID') }}</div>
                            <div>{{ selectedTrainingDetail.start_time }} - {{ selectedTrainingDetail.end_time }}</div>
                            <div>{{ selectedTrainingDetail.outlet_name }}</div>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs font-medium">Status Training:</span>
                                <span class="px-2 py-1 text-xs rounded-full" :class="{
                                    'bg-green-100 text-green-800': selectedTrainingDetail.training_status === 'ongoing',
                                    'bg-yellow-100 text-yellow-800': selectedTrainingDetail.training_status === 'scheduled',
                                    'bg-red-100 text-red-800': selectedTrainingDetail.training_status === 'completed',
                                    'bg-gray-100 text-gray-800': !selectedTrainingDetail.training_status
                                }">
                                    {{ selectedTrainingDetail.training_status || 'Unknown' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- QR Code Input -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">QR Code Training</label>
                        <div class="flex gap-2">
                            <input 
                                v-model="qrCodeCheckOutInput" 
                                type="text" 
                                placeholder="Scan atau masukkan QR Code training..."
                                class="flex-1 px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                                @keyup.enter="processTrainingCheckOut"
                            />
                            <button 
                                @click="showCheckOutCamera = true" 
                                class="bg-orange-500 text-white px-3 py-2 rounded-md hover:bg-orange-600 transition-colors"
                                :disabled="isProcessingCheckOut"
                            >
                                <i class="fa-solid fa-camera"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Status Message -->
                    <div v-if="checkOutStatusMessage" class="p-3 rounded-lg" :class="{
                        'bg-green-50 text-green-800 border border-green-200': checkOutStatusMessage.includes('Berhasil') || checkOutStatusMessage.includes('berhasil'),
                        'bg-red-50 text-red-800 border border-red-200': checkOutStatusMessage.includes('Error') || checkOutStatusMessage.includes('Gagal') || checkOutStatusMessage.includes('gagal'),
                        'bg-blue-50 text-blue-800 border border-blue-200': !checkOutStatusMessage.includes('Berhasil') && !checkOutStatusMessage.includes('Error') && !checkOutStatusMessage.includes('Gagal')
                    }">
                        <div class="flex items-center gap-2">
                            <i v-if="checkOutStatusMessage.includes('Berhasil') || checkOutStatusMessage.includes('berhasil')" class="fa-solid fa-check-circle"></i>
                            <i v-else-if="checkOutStatusMessage.includes('Error') || checkOutStatusMessage.includes('Gagal') || checkOutStatusMessage.includes('gagal')" class="fa-solid fa-exclamation-circle"></i>
                            <i v-else class="fa-solid fa-info-circle"></i>
                            <span class="text-sm font-medium">{{ checkOutStatusMessage }}</span>
                        </div>
                    </div>

                    <!-- Instructions -->
                    <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                        <h5 class="font-semibold text-orange-800 mb-2">Cara Check-out:</h5>
                        <ul class="text-sm text-orange-700 space-y-1">
                            <li>• Scan QR Code training dengan kamera</li>
                            <li>• Atau masukkan QR Code secara manual</li>
                            <li>• Pastikan Anda sudah check-in sebelumnya</li>
                            <li>• Check-out menandai selesainya kehadiran training</li>
                        </ul>
                    </div>

                    <!-- Debug Info (only in development) -->
                    <div v-if="isDevelopment" class="bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <h6 class="font-semibold text-gray-800 mb-2">Debug Info:</h6>
                        <div class="text-xs text-gray-600 space-y-1">
                            <div>User ID: {{ user.id }}</div>
                            <div>User Name: {{ user.nama_lengkap }}</div>
                            <div>Training ID: {{ selectedTrainingDetail?.schedule_id }}</div>
                            <div>QR Code: {{ qrCodeCheckOutInput.substring(0, 50) }}...</div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-3">
                        <button 
                            @click="processTrainingCheckOut" 
                            :disabled="!qrCodeCheckOutInput.trim() || isProcessingCheckOut"
                            class="flex-1 px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <i v-if="isProcessingCheckOut" class="fa-solid fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fa-solid fa-sign-out-alt mr-2"></i>
                            {{ isProcessingCheckOut ? 'Memproses...' : 'Check-out' }}
                        </button>
                        <button 
                            @click="closeTrainingCheckOutModal" 
                            class="px-4 py-2 text-slate-600 border border-slate-300 rounded-md hover:bg-slate-50 transition-colors"
                        >
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Check-out QR Scanner Camera Modal -->
        <div v-if="showCheckOutCamera" class="fixed inset-0 z-[60] flex items-center justify-center bg-black bg-opacity-40">
            <div class="bg-white rounded-xl shadow-lg p-6 relative w-full max-w-md">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-lg font-semibold text-slate-800">Scan QR Code Check-out</h4>
                    <button @click="showCheckOutCamera = false" class="text-slate-500 hover:text-slate-700">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>
                
                <div v-if="checkOutCameras.length > 1" class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Pilih Kamera</label>
                    <select v-model="selectedCheckOutCameraId" @change="switchCheckOutCamera" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <option v-for="cam in checkOutCameras" :key="cam.id" :value="cam.id">{{ cam.label }}</option>
                    </select>
                </div>
                
                <div id="training-checkout-qr-reader" style="width: 100%"></div>
                
                <div class="mt-4 text-center">
                    <button @click="showCheckOutCamera = false" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors">
                        Tutup Kamera
                    </button>
                </div>
            </div>
        </div>

        <!-- Training Review Modal -->
        <!-- <div v-if="showTrainingReviewModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeTrainingReviewModal"> -->
        <div v-if="false" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-semibold text-slate-800">Review Training</h3>
                    <button @click="closeTrainingReviewModal" class="text-slate-500 hover:text-slate-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="space-y-6">
                    <!-- Training Info -->
                    <div v-if="selectedTrainingDetail" class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <h4 class="text-lg font-semibold text-slate-800 mb-2">{{ selectedTrainingDetail.course_title }}</h4>
                        <div class="text-sm text-slate-600 space-y-1">
                            <div>{{ new Date(selectedTrainingDetail.scheduled_date).toLocaleDateString('id-ID') }}</div>
                            <div>{{ selectedTrainingDetail.start_time }} - {{ selectedTrainingDetail.end_time }}</div>
                            <div>{{ selectedTrainingDetail.outlet_name }}</div>
                            <div v-if="selectedTrainingDetail.trainers && selectedTrainingDetail.trainers.length > 0" class="mt-2">
                                <span class="font-medium">Trainer:</span>
                                <span v-for="(trainer, index) in selectedTrainingDetail.trainers" :key="trainer.id">
                                    {{ trainer.trainer_name }}{{ index < selectedTrainingDetail.trainers.length - 1 ? ', ' : '' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Trainer Section -->
                    <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                        <h4 class="text-lg font-semibold text-blue-800 mb-4 flex items-center">
                            <i class="fa-solid fa-chalkboard-teacher mr-2"></i>
                            Penilaian Trainer
                        </h4>
                        
                        <!-- Penguasaan Terhadap Materi -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Penguasaan Terhadap Materi *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.trainer_mastery = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-blue-400 border-blue-400 text-white': rating <= reviewForm.trainer_mastery,
                                                'bg-white border-slate-300 text-slate-400 hover:border-blue-300': rating > reviewForm.trainer_mastery
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                        <!-- Penggunaan bahasa yang mudah dipahami -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Penggunaan bahasa yang mudah dipahami *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.trainer_language = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-blue-400 border-blue-400 text-white': rating <= reviewForm.trainer_language,
                                                'bg-white border-slate-300 text-slate-400 hover:border-blue-300': rating > reviewForm.trainer_language
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                        <!-- Intonasi dan nada suara -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Intonasi dan nada suara *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.trainer_intonation = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-blue-400 border-blue-400 text-white': rating <= reviewForm.trainer_intonation,
                                                'bg-white border-slate-300 text-slate-400 hover:border-blue-300': rating > reviewForm.trainer_intonation
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                        <!-- Gaya penyampaian yang menarik -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Gaya penyampaian yang menarik *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.trainer_presentation = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-blue-400 border-blue-400 text-white': rating <= reviewForm.trainer_presentation,
                                                'bg-white border-slate-300 text-slate-400 hover:border-blue-300': rating > reviewForm.trainer_presentation
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                        <!-- Kesempatan Tanya Jawab & Diskusi -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Kesempatan Tanya Jawab & Diskusi *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.trainer_qna = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-blue-400 border-blue-400 text-white': rating <= reviewForm.trainer_qna,
                                                'bg-white border-slate-300 text-slate-400 hover:border-blue-300': rating > reviewForm.trainer_qna
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                    </div>

                    <!-- Training Material Section -->
                    <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                        <h4 class="text-lg font-semibold text-green-800 mb-4 flex items-center">
                            <i class="fa-solid fa-book mr-2"></i>
                            Penilaian Materi Training
                        </h4>
                        
                        <!-- Manfaat training bagi pekerjaan / kehidupan -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Manfaat training bagi pekerjaan / kehidupan *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.material_benefit = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-green-400 border-green-400 text-white': rating <= reviewForm.material_benefit,
                                                'bg-white border-slate-300 text-slate-400 hover:border-green-300': rating > reviewForm.material_benefit
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                        <!-- Kejelasan & kelengkapan materi -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Kejelasan & kelengkapan materi *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.material_clarity = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-green-400 border-green-400 text-white': rating <= reviewForm.material_clarity,
                                                'bg-white border-slate-300 text-slate-400 hover:border-green-300': rating > reviewForm.material_clarity
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                        <!-- Tampilan materi pelatihan -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Tampilan materi pelatihan *</label>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-600">Buruk</span>
                                <div class="flex space-x-1">
                                    <button v-for="rating in 5" :key="rating" 
                                            @click="reviewForm.material_display = rating"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center transition-colors"
                                            :class="{
                                                'bg-green-400 border-green-400 text-white': rating <= reviewForm.material_display,
                                                'bg-white border-slate-300 text-slate-400 hover:border-green-300': rating > reviewForm.material_display
                                            }">
                                        <i class="fa-solid fa-star text-xs"></i>
                                    </button>
                                </div>
                                <span class="text-sm text-slate-600">Sangat Baik</span>
                            </div>
                        </div>

                        <!-- Saran dan perbaikan untuk kualitas Pemateri dan Materi -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-slate-700 mb-2">Saran dan perbaikan untuk kualitas Pemateri dan Materi</label>
                            <textarea v-model="reviewForm.material_suggestions" 
                                      rows="3" 
                                      placeholder="Bagikan saran untuk perbaikan trainer dan materi..."
                                      class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"></textarea>
                        </div>

                        <!-- Materi yang dibutuhkan untuk menunjang pekerjaan/pribadi -->
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Materi yang dibutuhkan untuk menunjang pekerjaan/pribadi</label>
                            <textarea v-model="reviewForm.material_needs" 
                                      rows="3" 
                                      placeholder="Jelaskan materi apa yang Anda butuhkan untuk menunjang pekerjaan atau kehidupan pribadi..."
                                      class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"></textarea>
                        </div>
                    </div>


                    <!-- Action Buttons -->
                    <div class="flex gap-3 pt-4 border-t border-slate-200">
                        <button @click="submitTrainingReview" 
                                :disabled="isSubmittingReview"
                                class="flex-1 px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            <i v-if="isSubmittingReview" class="fa-solid fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fa-solid fa-paper-plane mr-2"></i>
                            {{ isSubmittingReview ? 'Mengirim...' : 'Kirim Review' }}
                        </button>
                        <button @click="closeTrainingReviewModal" 
                                class="px-4 py-2 text-slate-600 border border-slate-300 rounded-md hover:bg-slate-50 transition-colors">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Training History Modal -->
        <!-- <div v-if="showTrainingHistoryModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeTrainingHistoryModal"> -->
        <div v-if="false" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-semibold text-slate-800">Training History</h3>
                    <button @click="closeTrainingHistoryModal" class="text-slate-500 hover:text-slate-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <!-- Loading State -->
                    <div v-if="loadingTrainingHistory" class="text-center py-8">
                        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-500"></div>
                        <p class="text-sm mt-2 text-gray-600">Memuat riwayat training...</p>
                    </div>

                    <!-- Empty State -->
                    <div v-else-if="trainingHistory.length === 0" class="text-center py-8">
                        <div class="mb-4 text-gray-400">
                            <i class="fa-solid fa-graduation-cap text-6xl"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-600 mb-2">Belum Ada Training History</h4>
                        <p class="text-gray-500">Anda belum menyelesaikan training apapun. Selesaikan training dan berikan review untuk melihat riwayat di sini.</p>
                    </div>

                    <!-- Training History List -->
                    <div v-else class="space-y-4">
                        <div v-for="training in trainingHistory" :key="training.schedule_id" 
                             class="border border-slate-200 rounded-lg p-4 bg-slate-50 hover:bg-slate-100 transition-colors">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center text-white text-sm font-semibold">
                                            <i class="fa-solid fa-check"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-lg font-semibold text-slate-800">{{ training.course_title }}</h4>
                                            <div class="text-sm text-slate-600">
                                                {{ new Date(training.scheduled_date).toLocaleDateString('id-ID') }} • 
                                                {{ training.start_time }} - {{ training.end_time }}
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="ml-13 space-y-2">
                                        <div class="text-sm text-slate-600">
                                            <i class="fa-solid fa-map-marker-alt mr-2"></i>
                                            {{ training.nama_outlet }}
                                        </div>
                                        
                                        <div class="text-sm text-slate-600">
                                            <i class="fa-solid fa-chalkboard-teacher mr-2"></i>
                                            Trainer: {{ training.trainer_name }}
                                        </div>
                                        
                                        <div v-if="training.type" class="text-sm text-slate-600">
                                            <i class="fa-solid fa-tag mr-2"></i>
                                            Tipe: {{ training.type }}
                                        </div>
                                        
                                        <div v-if="training.specification" class="text-sm text-slate-600">
                                            <i class="fa-solid fa-cog mr-2"></i>
                                            Spesifikasi: {{ training.specification }}
                                        </div>
                                        
                                        <div v-if="training.course_type" class="text-sm text-slate-600">
                                            <i class="fa-solid fa-graduation-cap mr-2"></i>
                                            Jenis: {{ training.course_type }}
                                        </div>
                                        
                                        <div class="text-sm text-slate-600">
                                            <i class="fa-solid fa-sign-in-alt mr-2"></i>
                                            Check-in: {{ new Date(training.check_in_time).toLocaleString('id-ID') }}
                                        </div>
                                        
                                        <div class="text-sm text-slate-600">
                                            <i class="fa-solid fa-sign-out-alt mr-2"></i>
                                            Check-out: {{ new Date(training.check_out_time).toLocaleString('id-ID') }}
                                        </div>
                                        
                                        <div class="text-sm text-slate-600">
                                            <i class="fa-solid fa-star mr-2"></i>
                                            Review: {{ new Date(training.review_date).toLocaleString('id-ID') }}
                                        </div>
                                        
                                        <!-- Certificate Section -->
                                        <div v-if="training.certificate" class="text-sm text-slate-600">
                                            <i class="fa-solid fa-certificate mr-2 text-yellow-500"></i>
                                            Sertifikat: {{ training.certificate.certificate_number }}
                                            <div class="flex items-center gap-2 mt-1">
                                                <button @click="previewCertificate(training.certificate)" 
                                                        class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 transition-colors">
                                                    <i class="fa-solid fa-eye mr-1"></i>
                                                    Preview
                                                </button>
                                                <button @click="downloadCertificate(training.certificate)" 
                                                        class="text-xs bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600 transition-colors">
                                                    <i class="fa-solid fa-download mr-1"></i>
                                                    Download
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Training Materials Section -->
                                    <div v-if="training.sessions && training.sessions.length > 0" class="mt-4 ml-13">
                                        <div class="flex items-center gap-2 mb-3">
                                            <i class="fa-solid fa-book text-blue-500"></i>
                                            <h5 class="text-sm font-semibold text-slate-700">Materi Training</h5>
                                        </div>
                                        
                                        <div class="space-y-3">
                                            <div v-for="session in training.sessions" :key="session.id" 
                                                 class="bg-white rounded-lg border border-slate-200 p-3">
                                                <div class="flex items-center gap-2 mb-2">
                                                    <div class="w-6 h-6 bg-blue-500 rounded-full flex items-center justify-center text-white text-xs font-semibold">
                                                        {{ session.session_number }}
                                                    </div>
                                                    <h6 class="text-sm font-medium text-slate-800">{{ session.session_title }}</h6>
                                                </div>
                                                
                                                <!-- Session Items -->
                                                <div v-if="session.items && session.items.length > 0" class="ml-8 space-y-2">
                                                    <!-- For trainers: only show materials -->
                                                    <div v-if="isTrainer">
                                                        <div v-for="item in session.items.filter(item => item.item_type === 'material')" :key="item.id" 
                                                             class="flex items-center justify-between p-2 bg-slate-50 rounded border border-slate-100"
                                                             :class="{
                                                                 'cursor-pointer hover:bg-slate-100': item.can_access,
                                                                 'cursor-not-allowed opacity-60': !item.can_access
                                                             }"
                                                             @click="item.can_access ? handleMaterialItemClick(item, session) : null">
                                                            <div class="flex items-center space-x-3">
                                                                <div class="w-5 h-5 rounded-full flex items-center justify-center text-white text-xs font-semibold bg-blue-500">
                                                                    <i class="fa-solid fa-file text-xs"></i>
                                                                </div>
                                                                <div>
                                                                    <div class="text-sm font-medium text-slate-800">{{ item.title }}</div>
                                                                    <div class="text-xs text-slate-600">
                                                                        Material • {{ item.estimated_duration_minutes }} menit
                                                                        <span v-if="item.is_required" class="ml-2 text-red-600">*</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="flex items-center space-x-2">
                                                                <!-- Material completed status for trainer -->
                                                                <span v-if="item.is_completed && item.completion_status" 
                                                                      class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                                    <i class="fa-solid fa-check-circle mr-1"></i>
                                                                    Selesai
                                                                </span>
                                                                <!-- Material accessible but not completed -->
                                                                <span v-else-if="item.can_access" class="text-xs text-green-600 font-medium">
                                                                    <i class="fa-solid fa-eye mr-1"></i>
                                                                    Lihat Materi
                                                                </span>
                                                                <!-- Material locked -->
                                                                <span v-else class="text-xs text-gray-500 font-medium">
                                                                    <i class="fa-solid fa-lock mr-1"></i>
                                                                    Terkunci
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- For regular participants: show all items -->
                                                    <div v-else>
                                                        <div v-for="item in session.items" :key="item.id" 
                                                             class="flex items-center justify-between p-2 bg-slate-50 rounded border border-slate-100"
                                                             :class="{
                                                                 'cursor-pointer hover:bg-slate-100': item.can_access && item.item_type === 'material',
                                                                 'cursor-not-allowed opacity-60': !item.can_access
                                                             }"
                                                             @click="item.can_access && item.item_type === 'material' ? handleMaterialItemClick(item, session) : null">
                                                        <div class="flex items-center space-x-3">
                                                            <div class="w-5 h-5 rounded-full flex items-center justify-center text-white text-xs font-semibold"
                                                                 :class="{
                                                                     'bg-green-500': item.can_access && item.item_type === 'material',
                                                                     'bg-blue-500': item.item_type === 'quiz',
                                                                     'bg-purple-500': item.item_type === 'questionnaire',
                                                                     'bg-gray-400': !item.can_access
                                                                 }">
                                                                <i v-if="item.item_type === 'material'" class="fa-solid fa-file text-xs"></i>
                                                                <i v-else-if="item.item_type === 'quiz'" class="fa-solid fa-question text-xs"></i>
                                                                <i v-else-if="item.item_type === 'questionnaire'" class="fa-solid fa-clipboard-list text-xs"></i>
                                                                <i v-else class="fa-solid fa-circle text-xs"></i>
                                                            </div>
                                                            <div>
                                                                <div class="text-sm font-medium text-slate-800">{{ item.title }}</div>
                                                                <div class="text-xs text-slate-600">
                                                                    {{ item.item_type }} • {{ item.estimated_duration_minutes }} menit
                                                                    <span v-if="item.is_required" class="ml-2 text-red-600">*</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        
                                                        <div v-if="item.can_access && item.item_type === 'material'" class="flex items-center space-x-2">
                                                            <!-- Material completed status -->
                                                            <span v-if="item.is_completed && item.completion_status" 
                                                                  class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                                <i class="fa-solid fa-check-circle mr-1"></i>
                                                                Selesai
                                                            </span>
                                                            <!-- Material not completed -->
                                                            <span v-else class="text-xs text-green-600 font-medium">
                                                                <i class="fa-solid fa-download mr-1"></i>
                                                                Buka Materi
                                                            </span>
                                                        </div>
                                                    </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex flex-col items-end space-y-2">
                                    <!-- Training Rating -->
                                    <div class="flex items-center space-x-1">
                                        <span class="text-sm text-slate-600">Training:</span>
                                        <div class="flex space-x-1">
                                            <i v-for="star in 5" :key="star" 
                                               class="fa-solid fa-star text-sm"
                                               :class="star <= training.training_rating ? 'text-yellow-400' : 'text-gray-300'">
                                            </i>
                                        </div>
                                        <span class="text-sm font-medium text-slate-700">{{ training.training_rating }}/5</span>
                                    </div>
                                    
                                    <!-- Overall Satisfaction -->
                                    <div class="flex items-center space-x-1">
                                        <span class="text-sm text-slate-600">Kepuasan:</span>
                                        <div class="flex space-x-1">
                                            <i v-for="heart in 5" :key="heart" 
                                               class="fa-solid fa-heart text-sm"
                                               :class="heart <= training.overall_satisfaction ? 'text-red-400' : 'text-gray-300'">
                                            </i>
                                        </div>
                                        <span class="text-sm font-medium text-slate-700">{{ training.overall_satisfaction }}/5</span>
                                    </div>
                                    
                                    <!-- Status Badge -->
                                    <span class="px-3 py-1 bg-green-100 text-green-800 text-xs rounded-full font-medium">
                                        <i class="fa-solid fa-check-circle mr-1"></i>
                                        Selesai & Review
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-200">
                    <button @click="closeTrainingHistoryModal" 
                            class="px-4 py-2 text-slate-600 border border-slate-300 rounded-md hover:bg-slate-50 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Available Trainings Modal -->
        <!-- <div v-if="showAvailableTrainingsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeAvailableTrainingsModal"> -->
        <div v-if="false" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-6 w-full max-w-6xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-medium text-gray-900 dark:text-white">
                        Training Tersedia untuk Anda
                    </h3>
                    <button @click="closeAvailableTrainingsModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </div>

                <!-- User Info -->
                <div class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                            <h4 class="text-sm font-medium text-blue-800 dark:text-blue-200 mb-2">Profil Anda</h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                                <div>
                                    <span class="text-blue-600 dark:text-blue-300">Divisi:</span>
                                    <span class="ml-2 text-gray-700 dark:text-gray-300">{{ userDivisi }}</span>
                                </div>
                                <div>
                                    <span class="text-blue-600 dark:text-blue-300">Jabatan:</span>
                                    <span class="ml-2 text-gray-700 dark:text-gray-300">{{ userJabatan }}</span>
                                </div>
                                <div>
                                    <span class="text-blue-600 dark:text-blue-300">Outlet:</span>
                                    <span class="ml-2 text-gray-700 dark:text-gray-300">{{ userOutlet }}</span>
                                </div>
                            </div>
                </div>

                <!-- Stats Summary -->
                        <div class="mb-6 grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="text-center p-4 bg-emerald-50 dark:bg-emerald-900/20 rounded-lg">
                                <div class="text-2xl font-bold text-emerald-600">{{ availableTrainingsStats.total }}</div>
                                <div class="text-sm text-emerald-600">Total Training</div>
                            </div>
                            <div class="text-center p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                <div class="text-2xl font-bold text-green-600">{{ availableTrainingsStats.completed }}</div>
                                <div class="text-sm text-green-600">Selesai</div>
                            </div>
                            <div class="text-center p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                                <div class="text-2xl font-bold text-yellow-600">{{ availableTrainingsStats.invited }}</div>
                                <div class="text-sm text-yellow-600">Diundang</div>
                            </div>
                            <div class="text-center p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                <div class="text-2xl font-bold text-gray-600">{{ availableTrainingsStats.available }}</div>
                                <div class="text-sm text-gray-600">Tersedia</div>
                            </div>
                        </div>

                        <!-- Loading State -->
                        <div v-if="loadingAvailableTrainings" class="text-center py-8">
                            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-emerald-500"></div>
                            <p class="text-sm mt-2 text-gray-600 dark:text-gray-400">Memuat training tersedia...</p>
                        </div>

                        <!-- Empty State -->
                        <div v-else-if="availableTrainings.length === 0" class="text-center py-8">
                            <div class="mb-4 text-gray-400 dark:text-gray-500">
                                <i class="fas fa-graduation-cap text-6xl"></i>
                            </div>
                            <h4 class="text-lg font-semibold text-gray-600 dark:text-gray-400 mb-2">Tidak Ada Training Tersedia</h4>
                            <p class="text-gray-500 dark:text-gray-400">Tidak ada training yang sesuai dengan divisi, jabatan, atau outlet Anda saat ini.</p>
                        </div>

                        <!-- Training List -->
                        <div v-else class="space-y-4 max-h-96 overflow-y-auto">
                            <div v-for="training in availableTrainings" :key="training.id" 
                                 class="border border-gray-200 dark:border-gray-600 rounded-lg p-4 hover:shadow-md transition-shadow"
                                 :class="training.is_completed ? 'opacity-75' : ''">
                                
                                <!-- Banner -->
                                <div class="w-full h-36 rounded-lg overflow-hidden bg-gray-100 shadow-lg mb-4">
                                    <img v-if="training.thumbnail_url" 
                                         :src="training.thumbnail_url" 
                                         :alt="training.title"
                                         class="w-full h-full object-contain bg-gray-50"
                                         @error="$event.target.style.display='none'">
                                    <div v-else class="w-full h-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center">
                                        <i class="fas fa-graduation-cap text-white text-4xl"></i>
                                    </div>
                                </div>
                                
                                <!-- Training Information Below Banner -->
                                <div class="mb-4">
                                    <!-- Title and Status -->
                                    <div class="flex items-start justify-between mb-2">
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-bold text-gray-900 dark:text-white text-lg mb-1">
                                                {{ training.title }}
                                            </h4>
                                            <p v-if="training.short_description" class="text-sm text-gray-600 dark:text-gray-300">
                                                {{ training.short_description }}
                                            </p>
                                        </div>
                                        <span :class="getTrainingStatusBadge(training).class" 
                                              class="px-3 py-1 text-xs rounded-full border flex-shrink-0">
                                            <i :class="getTrainingStatusBadge(training).icon" class="mr-1"></i>
                                            {{ getTrainingStatusBadge(training).text }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Training Details -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
                                    <div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Durasi:</span>
                                        <span class="ml-2 text-sm text-gray-900 dark:text-white">{{ training.duration_formatted }}</span>
                                    </div>
                                    <div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Kategori:</span>
                                        <span class="ml-2 text-sm text-gray-900 dark:text-white">{{ training.category?.name || 'Umum' }}</span>
                                    </div>
                                    <div v-if="training.difficulty_level">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Tingkat Kesulitan:</span>
                                        <span class="ml-2 text-sm text-gray-900 dark:text-white">{{ training.difficulty_level }}</span>
                                    </div>
                                    <div v-if="training.type">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Tipe:</span>
                                        <span class="ml-2 text-sm text-gray-900 dark:text-white">{{ training.type }}</span>
                                    </div>
                                    <div v-if="training.specification">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Spesifikasi:</span>
                                        <span class="ml-2 text-sm text-gray-900 dark:text-white">{{ training.specification }}</span>
                                    </div>
                                    <div v-if="training.course_type">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Jenis Kursus:</span>
                                        <span class="ml-2 text-sm text-gray-900 dark:text-white">{{ training.course_type }}</span>
                                    </div>
                                </div>


                                <!-- Current Invitations -->
                                <div v-if="training.current_invitations && training.current_invitations.length > 0" class="mb-3">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Jadwal Training:</span>
                                    <div class="mt-1 space-y-1">
                                        <div v-for="invitation in training.current_invitations" :key="invitation.scheduled_date" 
                                             class="text-sm text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 p-2 rounded">
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    {{ new Date(invitation.scheduled_date).toLocaleDateString('id-ID') }} • 
                                                    {{ invitation.start_time }} - {{ invitation.end_time }}
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span v-if="invitation.is_checked_out" class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                        Selesai
                                                    </span>
                                                    <span v-else-if="invitation.is_checked_in" class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">
                                                        Sedang Berlangsung
                                                    </span>
                                                    <span v-else class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs rounded-full">
                                                        Diundang
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex justify-end gap-2">
                                    <button v-if="training.participation_status === 'available'" 
                                            class="px-3 py-1 bg-emerald-500 text-white text-sm rounded hover:bg-emerald-600 transition-colors">
                                        <i class="fa-solid fa-info-circle mr-1"></i>
                                        Info Detail
                                    </button>
                                    <button v-else-if="training.participation_status === 'invited'" 
                                            class="px-3 py-1 bg-blue-500 text-white text-sm rounded hover:bg-blue-600 transition-colors">
                                        <i class="fa-solid fa-calendar mr-1"></i>
                                        Lihat Jadwal
                                    </button>
                                    <button v-else 
                                            class="px-3 py-1 bg-green-500 text-white text-sm rounded hover:bg-green-600 transition-colors">
                                        <i class="fa-solid fa-check mr-1"></i>
                                        Sudah Selesai
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- Modal Actions -->
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-200">
                    <button @click="closeAvailableTrainingsModal" 
                            class="px-4 py-2 text-slate-600 border border-slate-300 rounded-md hover:bg-slate-50 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>

    <!-- Lightbox for Document Images -->
    <VueEasyLightbox
        :visible="lightboxVisible"
        :imgs="lightboxImages"
        :index="lightboxIndex"
        @hide="lightboxVisible = false"
    />

    <!-- Certificate Preview Modal -->
    <div v-if="showCertificateModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="closeCertificateModal">
        <div class="bg-white rounded-lg p-6 w-full max-w-5xl mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-slate-800">
                    <i class="fas fa-certificate mr-2 text-yellow-500"></i>
                    Preview Sertifikat
                </h3>
                <button @click="closeCertificateModal" class="text-slate-500 hover:text-slate-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Certificate Preview -->
            <div class="max-w-4xl mx-auto">
                <div class="relative bg-white border-2 border-gray-300 shadow-lg overflow-hidden" 
                     style="aspect-ratio: 4/3; width: 100%;">
                    <!-- Background Image -->
                    <img v-if="selectedCertificate?.template?.background_image" 
                         :src="`/storage/${selectedCertificate.template.background_image}`"
                         alt="Certificate Background"
                         class="absolute inset-0 w-full h-full object-cover object-center">
                    
                    <!-- Certificate Content - Hardcoded Styling -->
                    <div class="relative z-10 h-full flex flex-col justify-center items-center p-8">
                        <!-- Title -->
                        <div class="text-center mb-8">
                            <h1 class="text-4xl font-bold text-gray-800 mb-2">
                                SERTIFIKAT
                            </h1>
                            <div class="w-24 h-1 bg-blue-600 mx-auto"></div>
                        </div>

                        <!-- Certificate Text -->
                        <div class="text-center space-y-6">
                            <!-- Participant Name -->
                            <div class="text-3xl font-bold text-gray-900">
                                {{ selectedCertificate?.user?.nama_lengkap || 'John Doe' }}
                            </div>

                            <!-- Course Title -->
                            <div class="text-xl text-gray-700">
                                {{ selectedCertificate?.course?.title || 'Sample Training Course' }}
                            </div>

                            <!-- Completion Date -->
                            <div class="text-lg text-gray-600">
                                {{ selectedCertificate?.issued_at ? new Date(selectedCertificate.issued_at).toLocaleDateString('id-ID', { 
                                    day: 'numeric', 
                                    month: 'long', 
                                    year: 'numeric' 
                                }) : '18 September 2025' }}
                            </div>

                            <!-- Training Location -->
                            <div class="text-base text-gray-600">
                                {{ selectedCertificate?.training_location || 'Lokasi Training' }}
                            </div>
                        </div>

                        <!-- Bottom Section -->
                        <div class="absolute bottom-8 left-0 right-0 flex justify-between items-end px-8">
                            <!-- Certificate Number -->
                            <div class="text-sm text-gray-500">
                                {{ selectedCertificate?.certificate_number || 'CERT-SAMPLE-001' }}
                            </div>

                            <!-- Instructor Name -->
                            <div class="text-base text-gray-700">
                                {{ selectedCertificate?.instructor_name || 'Jane Smith' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end gap-3 mt-6">
                <button @click="downloadCertificate(selectedCertificate)" 
                        class="inline-flex items-center px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                    <i class="fas fa-download mr-2"></i>
                    Download PDF
                </button>
                <button @click="closeCertificateModal" 
                        class="inline-flex items-center px-4 py-2 bg-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Training Cards - Moved to Bottom -->
    <!-- <div class="px-4 md:px-6 space-y-4 mb-6"> -->
    <div v-if="false" class="px-4 md:px-6 space-y-4 mb-6">
        <!-- Training Section (Invitations + History) -->
        <!-- <div class="flex-shrink-0 mb-4"> -->
        <div v-if="false" class="flex-shrink-0 mb-4">
            <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-3 h-3 rounded-full bg-indigo-500 animate-pulse"></div>
                        <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                            Training
                        </h3>
                    </div>
                    <div v-if="trainingInvitations.length > 0" class="bg-indigo-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                        {{ trainingInvitations.length }}
                    </div>
                </div>
                
                <div v-if="loadingTrainingInvitations" class="text-center py-4">
                    <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-indigo-500"></div>
                    <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat training...</p>
                </div>
                
                <div v-else class="space-y-2">
                    <!-- Training Invitations -->
                    <div v-if="trainingInvitations.length > 0">
                        <div v-for="invitation in trainingInvitations.slice(0, 3)" :key="'training-' + invitation.id"
                        @click="handleTrainingInvitationClick(invitation)"
                        class="p-3 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                        :class="{
                            // Checked-out training (orange theme)
                            'bg-orange-50 hover:bg-orange-100 border border-orange-200': invitation.check_out_time && !isNight,
                            'bg-orange-800/50 hover:bg-orange-700/50 border border-orange-600/50': invitation.check_out_time && isNight,
                            // Checked-in training (green theme)
                            'bg-green-50 hover:bg-green-100 border border-green-200': invitation.is_checked_in && !invitation.check_out_time && !isNight,
                            'bg-green-800/50 hover:bg-green-700/50 border border-green-600/50': invitation.is_checked_in && !invitation.check_out_time && isNight,
                            // Invited training (blue theme)
                            'bg-indigo-50 hover:bg-indigo-100 border border-indigo-200': !invitation.is_checked_in && !isNight,
                            'bg-slate-700/50 hover:bg-slate-600/50 border border-slate-600/50': !invitation.is_checked_in && isNight
                        }">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <div class="font-semibold text-sm" :class="isNight ? 'text-white' : 'text-slate-800'">
                                        {{ invitation.course_title }}
                                    </div>
                                    <!-- Check-in/Check-out Status Badge -->
                                    <span v-if="invitation.check_out_time" 
                                          class="px-2 py-1 text-xs rounded-full bg-orange-100 text-orange-800 border border-orange-200">
                                        <i class="fa-solid fa-sign-out-alt mr-1"></i>Checked-out
                                    </span>
                                    <span v-else-if="invitation.is_checked_in" 
                                          class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 border border-green-200">
                                        <i class="fa-solid fa-check mr-1"></i>Checked-in
                                    </span>
                                    <span v-else 
                                          class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 border border-blue-200">
                                        <i class="fa-solid fa-clock mr-1"></i>Invited
                                    </span>
                                </div>
                                <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                    {{ invitation.role }} • {{ invitation.outlet_name }}
                                </div>
                                <div class="text-xs" :class="isNight ? 'text-slate-400' : 'text-slate-500'">
                                    {{ new Date(invitation.scheduled_date).toLocaleDateString('id-ID') }} • {{ invitation.start_time }} - {{ invitation.end_time }}
                                </div>
                                <!-- Check-in/Check-out Time -->
                                <div v-if="invitation.check_in_time" 
                                     class="text-xs font-medium mt-1 space-y-1">
                                    <div class="text-green-600">
                                        <i class="fa-solid fa-sign-in-alt mr-1"></i>
                                        Check-in: {{ new Date(invitation.check_in_time).toLocaleString('id-ID') }}
                                    </div>
                                    <div v-if="invitation.check_out_time" class="text-orange-600">
                                        <i class="fa-solid fa-sign-out-alt mr-1"></i>
                                        Check-out: {{ new Date(invitation.check_out_time).toLocaleString('id-ID') }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-xs font-medium" 
                                 :class="{
                                     'text-orange-500': invitation.check_out_time,
                                     'text-green-500': invitation.is_checked_in && !invitation.check_out_time,
                                     'text-indigo-500': !invitation.is_checked_in
                                 }">
                                Klik untuk detail
                            </div>
                        </div>
                    </div>
                    </div>
                    
                    <!-- Empty State jika tidak ada training invitations -->
                    <div v-else class="text-center py-8">
                        <div class="mb-4 text-gray-400">
                            <i class="fa-solid fa-graduation-cap text-4xl"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-600 mb-2">Belum Ada Training</h4>
                        <p class="text-gray-500">Anda belum mendapat undangan training apapun.</p>
                    </div>
                    
                    <!-- Tombol untuk training history -->
                    <div class="text-center pt-2">
                        <button @click="openTrainingHistoryModal" class="text-sm bg-gray-500 text-white px-3 py-1 rounded hover:bg-gray-600 transition-colors">
                            <i class="fa-solid fa-history mr-1"></i>
                            Training History
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Available Trainings Section -->
        <!-- <div class="flex-shrink-0 mb-4"> -->
        <div v-if="false" class="flex-shrink-0 mb-4">
            <div class="backdrop-blur-md rounded-2xl shadow-2xl border p-4 transition-all duration-500 animate-fade-in hover:shadow-3xl"
                :class="isNight ? 'bg-slate-800/90 border-slate-600/50' : 'bg-white/90 border-white/20'">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></div>
                        <h3 class="text-lg font-bold" :class="isNight ? 'text-white' : 'text-slate-800'">
                            Training Tersedia
                        </h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="bg-emerald-500 text-white text-xs font-bold px-2 py-1 rounded-full">
                            {{ availableTrainingsStats.total }}
                        </div>
                        <button @click="openAvailableTrainingsModal" class="text-sm text-emerald-500 hover:text-emerald-700 font-medium">
                            Lihat Semua
                        </button>
                    </div>
                </div>
                
                <div v-if="loadingAvailableTrainings" class="text-center py-4">
                    <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-emerald-500"></div>
                    <p class="text-sm mt-2" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Memuat training tersedia...</p>
                </div>
                
                <div v-else class="space-y-3">
                    <!-- Training Stats -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
                        <div class="text-center p-3 rounded-lg" :class="isNight ? 'bg-slate-700/50' : 'bg-emerald-50'">
                            <div class="text-lg font-bold text-emerald-600">{{ availableTrainingsStats.total }}</div>
                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Total</div>
                        </div>
                        <div class="text-center p-3 rounded-lg" :class="isNight ? 'bg-slate-700/50' : 'bg-green-50'">
                            <div class="text-lg font-bold text-green-600">{{ availableTrainingsStats.completed }}</div>
                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Selesai</div>
                        </div>
                        <div class="text-center p-3 rounded-lg" :class="isNight ? 'bg-slate-700/50' : 'bg-yellow-50'">
                            <div class="text-lg font-bold text-yellow-600">{{ availableTrainingsStats.invited }}</div>
                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Diundang</div>
                        </div>
                        <div class="text-center p-3 rounded-lg" :class="isNight ? 'bg-slate-700/50' : 'bg-gray-50'">
                            <div class="text-lg font-bold text-gray-600">{{ availableTrainingsStats.available }}</div>
                            <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Tersedia</div>
                        </div>
                    </div>
                    
                    <!-- Progress Bar -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm font-medium" :class="isNight ? 'text-slate-300' : 'text-slate-600'">Progress Training</span>
                            <span class="text-sm font-medium text-emerald-600">{{ availableTrainingsStats.completionRate }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2" :class="isNight ? 'bg-slate-600' : 'bg-gray-200'">
                            <div class="bg-emerald-500 h-2 rounded-full transition-all duration-300" 
                                 :style="{ width: availableTrainingsStats.completionRate + '%' }"></div>
                        </div>
                    </div>
                    
                    <!-- Sample Available Trainings -->
                    <div v-if="availableTrainings.length > 0" class="space-y-2">
                        <div v-for="training in availableTrainings.slice(0, 3)" :key="'available-' + training.id"
                             class="p-3 rounded-lg border transition-all duration-200 max-w-sm mx-auto"
                             :class="[
                                 isNight ? 'bg-slate-700/50 border-slate-600/50' : 'bg-slate-50 border-slate-200',
                                 training.is_completed ? 'opacity-75' : ''
                             ]">
                            <!-- Banner -->
                            <div class="w-full h-36 rounded-lg overflow-hidden bg-gray-100 shadow-md">
                                <img v-if="training.thumbnail_url" 
                                     :src="training.thumbnail_url" 
                                     :alt="training.title"
                                     class="w-full h-full object-contain bg-gray-50"
                                     @error="$event.target.style.display='none'">
                                <div v-else class="w-full h-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center">
                                    <i class="fas fa-graduation-cap text-white text-4xl"></i>
                                </div>
                            </div>
                            
                            <!-- Training Information Below Banner -->
                            <div class="mt-3 space-y-2">
                                <!-- Title and Status -->
                                <div class="flex items-center justify-between">
                                    <div class="flex-1 min-w-0">
                                        <div class="font-semibold text-sm truncate" :class="isNight ? 'text-white' : 'text-slate-800'">
                                            {{ training.title }}
                                        </div>
                                        <div class="text-xs" :class="isNight ? 'text-slate-300' : 'text-slate-600'">
                                            {{ training.duration_formatted }} • {{ training.category?.name || 'Umum' }}
                                        </div>
                                    </div>
                                    <span :class="getTrainingStatusBadge(training).class" 
                                          class="px-2 py-1 text-xs rounded-full border flex-shrink-0">
                                        <i :class="getTrainingStatusBadge(training).icon" class="mr-1"></i>
                                        {{ getTrainingStatusBadge(training).text }}
                                    </span>
                                </div>
                                
                                <!-- Training Details -->
                                <div class="flex flex-wrap gap-2">
                                    <span v-if="training.difficulty_level" class="inline-flex items-center px-2 py-1 bg-gray-100 rounded-full text-xs">
                                        <i class="fas fa-signal mr-1"></i>{{ training.difficulty_level }}
                                    </span>
                                    <span v-if="training.type" class="inline-flex items-center px-2 py-1 bg-gray-100 rounded-full text-xs">
                                        <i class="fas fa-tag mr-1"></i>{{ training.type }}
                                    </span>
                                    <span v-if="training.specification" class="inline-flex items-center px-2 py-1 bg-gray-100 rounded-full text-xs">
                                        <i class="fas fa-cog mr-1"></i>{{ training.specification }}
                                    </span>
                                    <span v-if="training.course_type" class="inline-flex items-center px-2 py-1 bg-gray-100 rounded-full text-xs">
                                        <i class="fas fa-graduation-cap mr-1"></i>{{ training.course_type }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Show more button -->
                        <div v-if="availableTrainings.length > 3" class="text-center pt-2">
                            <button class="text-sm text-emerald-500 hover:text-emerald-700 font-medium">
                                Lihat {{ availableTrainings.length - 3 }} training lainnya...
                            </button>
                        </div>
                    </div>
                    
                    <!-- Empty State -->
                    <div v-else class="text-center py-8">
                        <div class="mb-4 text-gray-400">
                            <i class="fa-solid fa-graduation-cap text-4xl"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-600 mb-2">Tidak Ada Training Tersedia</h4>
                        <p class="text-gray-500">Tidak ada training yang sesuai dengan divisi, jabatan, atau outlet Anda saat ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="px-4 md:px-6 py-4 text-center">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Crafted with ❤️ by IT Department-Justus Group © 2025
        </p>
    </div>

    <!-- Pending Supervisor Queue Modal (HRD follow-up) -->
    <div v-if="showPendingSupervisorModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[60] p-4" @click.self="closePendingSupervisorModal">
        <div class="bg-white dark:bg-gray-800 rounded-2xl w-full max-w-5xl max-h-[90vh] overflow-hidden shadow-2xl" @click.stop>
            <div class="flex items-start justify-between gap-3 p-5 border-b border-gray-200 dark:border-gray-700">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        <i class="fa-solid fa-user-clock mr-2 text-blue-500"></i>
                        Belum Approve Atasan
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Periode: {{ pendingSupervisorQueuePeriod?.label || leaveApprovalSummary?.period?.label || '—' }}
                    </p>
                </div>
                <button type="button" @click="closePendingSupervisorModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 p-1">
                    <i class="fa-solid fa-times text-xl"></i>
                </button>
            </div>

            <div class="p-5 border-b border-gray-100 dark:border-gray-700">
                <div class="relative">
                    <input
                        v-model="pendingSupervisorSearch"
                        type="text"
                        placeholder="Cari pemohon, approver, outlet, jenis izin..."
                        class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm"
                    >
                    <i class="fa-solid fa-search absolute left-3 top-2.5 text-gray-400"></i>
                </div>
                <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    Menampilkan {{ filteredPendingSupervisorQueue.length }} dari {{ pendingSupervisorQueue.length }} permohonan
                </div>
            </div>

            <div class="overflow-y-auto max-h-[calc(90vh-190px)]">
                <div v-if="loadingPendingSupervisorQueue" class="py-12 text-center text-gray-500">
                    <div class="inline-block animate-spin rounded-full h-7 w-7 border-b-2 border-blue-500 mb-2"></div>
                    <div class="text-sm">Memuat data...</div>
                </div>
                <div v-else-if="filteredPendingSupervisorQueue.length === 0" class="py-12 text-center text-gray-500 text-sm">
                    Tidak ada data pending atasan.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-gray-900/50 sticky top-0">
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                <th class="px-4 py-3 font-semibold">Pemohon</th>
                                <th class="px-4 py-3 font-semibold">Jenis / Tanggal</th>
                                <th class="px-4 py-3 font-semibold">Approver (ingat ke)</th>
                                <th class="px-4 py-3 font-semibold">Diajukan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="item in filteredPendingSupervisorQueue" :key="'sup-q-' + item.id"
                                class="hover:bg-blue-50/60 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 align-top">
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ item.user_name }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ item.outlet_name || '—' }}</div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="font-medium text-gray-800 dark:text-gray-100">{{ item.leave_type_name }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ formatLeaveSummaryDate(item.date_from) }} – {{ formatLeaveSummaryDate(item.date_to) }}
                                        <span v-if="item.duration_text"> · {{ item.duration_text }}</span>
                                    </div>
                                    <div v-if="item.reason" class="text-xs text-gray-400 mt-1 line-clamp-2">{{ item.reason }}</div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-amber-50 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200 font-semibold">
                                        <i class="fa-solid fa-bell text-[10px]"></i>
                                        {{ item.approver_name || '—' }}
                                    </div>
                                    <div v-if="item.approval_level" class="text-[11px] text-gray-500 mt-1">Level {{ item.approval_level }}</div>
                                </td>
                                <td class="px-4 py-3 align-top text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ formatLeaveSummaryDateTime(item.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- All Approvals Modal -->
    <Teleport to="body">
    <div v-if="showAllApprovalsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[9998]" @click.self="closeAllApprovalsModal">
        <div class="bg-white dark:bg-gray-800 rounded-lg w-full max-w-4xl mx-4 max-h-[90vh] overflow-hidden" @click.stop>
            <!-- Modal Header -->
            <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                    <i class="fa-solid fa-list-check mr-2 text-blue-500"></i>
                    Semua Approval Pending
                </h3>
                <button type="button" @click="closeAllApprovalsModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i class="fa-solid fa-times text-xl"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto max-h-[calc(90vh-140px)]">
                
                <!-- Search and Filter Section -->
                <div class="mb-6 space-y-4">
                    <!-- Search Input -->
                    <div class="relative">
                        <input 
                            v-model="approvalSearchQuery" 
                            type="text" 
                            placeholder="Cari berdasarkan nama, jenis izin, atau alasan..."
                            class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                        >
                        <i class="fa-solid fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                    
                    <!-- Filter Options -->
                    <div class="flex flex-wrap gap-4">
                        <!-- Type Filter -->
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tipe:</label>
                            <select v-model="approvalTypeFilter" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-md text-sm dark:bg-gray-700 dark:text-white">
                                <option value="">Semua</option>
                                <option value="leave">Izin/Cuti</option>
                                <option value="hrd_leave">Izin/Cuti HRD</option>
                                <option value="correction">Koreksi</option>
                            </select>
                        </div>
                        
                        <!-- Date Filter -->
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal:</label>
                            <select v-model="approvalDateFilter" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-md text-sm dark:bg-gray-700 dark:text-white">
                                <option value="">Semua</option>
                                <option value="today">Hari ini</option>
                                <option value="week">Minggu ini</option>
                                <option value="month">Bulan ini</option>
                            </select>
                        </div>
                        
                        <!-- Sort Options -->
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Urutkan:</label>
                            <select v-model="approvalSortBy" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-md text-sm dark:bg-gray-700 dark:text-white">
                                <option value="newest">Terbaru</option>
                                <option value="oldest">Terlama</option>
                                <option value="name">Nama A-Z</option>
                                <option value="date">Tanggal Izin</option>
                            </select>
                        </div>
                        
                        <!-- Clear Filters -->
                        <button @click="clearApprovalFilters" 
                                class="px-3 py-1 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700">
                            <i class="fa-solid fa-times mr-1"></i>Reset
                        </button>
                    </div>
                </div>

                <!-- Bulk (semua yang tampil setelah filter) -->
                <div v-if="!loadingAllApprovals && filteredApprovals.length > 0"
                    class="mb-6 flex flex-wrap items-center justify-between gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-600">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                        <input type="checkbox" class="rounded border-gray-400 dark:border-gray-500"
                            :checked="isModalBulkSelectAllFilteredChecked"
                            :disabled="bulkUnifiedActionLoading"
                            @change="toggleSelectAllModalBulkFiltered($event.target.checked)" />
                        Pilih semua yang tampil ({{ filteredApprovals.length }})
                    </label>
                    <div v-if="selectedModalBulkCount > 0" class="flex flex-wrap gap-2 items-center justify-end">
                        <button type="button" :disabled="bulkUnifiedActionLoading" @click="bulkApproveFromModal"
                            class="text-xs sm:text-sm px-3 py-1.5 rounded-md bg-green-600 text-white hover:bg-green-700 disabled:opacity-50">
                            <i class="fa-solid fa-check mr-1"></i>Setujui ({{ selectedModalBulkCount }})
                        </button>
                        <button type="button" :disabled="bulkUnifiedActionLoading" @click="bulkRejectFromModal"
                            class="text-xs sm:text-sm px-3 py-1.5 rounded-md bg-red-600 text-white hover:bg-red-700 disabled:opacity-50">
                            <i class="fa-solid fa-times mr-1"></i>Tolak ({{ selectedModalBulkCount }})
                        </button>
                        <button type="button" :disabled="bulkUnifiedActionLoading" @click="clearBulkModalSelection"
                            class="text-xs sm:text-sm px-3 py-1.5 rounded-md border border-gray-300 dark:border-gray-500 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600">
                            Batal pilih
                        </button>
                    </div>
                </div>
                
                <!-- Loading State -->
                <div v-if="loadingAllApprovals" class="text-center py-8">
                    <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
                    <p class="text-sm mt-2 text-gray-600 dark:text-gray-400">Memuat data...</p>
                </div>

                <!-- Empty State -->
                <div v-else-if="allApprovals.length === 0" class="text-center py-8">
                    <i class="fa-solid fa-check-circle text-4xl text-green-500 mb-4"></i>
                    <p class="text-gray-600 dark:text-gray-400">Tidak ada approval pending</p>
                </div>

                <!-- Approvals List -->
                <div v-else-if="filteredApprovals.length > 0" class="space-y-4">
                    <div class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                        Menampilkan {{ filteredApprovals.length }} dari {{ allApprovals.length }} approval
                    </div>
                    <div v-for="approval in filteredApprovals" :key="`all-approval-${approval.type}-${approval.id}`" 
                         class="border border-gray-200 dark:border-gray-600 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        
                        <!-- Approval Header -->
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <input type="checkbox" class="rounded border-gray-400 dark:border-gray-500 flex-shrink-0 mt-1"
                                    :checked="bulkSelectedModalKeys.has(unifiedApprovalStoreKey(approval.type, approval.id))"
                                    :disabled="bulkUnifiedActionLoading"
                                    @click.stop
                                    @change="toggleBulkModalKey(unifiedApprovalStoreKey(approval.type, approval.id), $event.target.checked)" />
                                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-full flex items-center justify-center flex-shrink-0">
                                    <i v-if="approval.type === 'leave'" class="fa-solid fa-calendar-times text-blue-600 dark:text-blue-400"></i>
                                    <i v-else-if="approval.type === 'hrd_leave'" class="fa-solid fa-user-check text-blue-600 dark:text-blue-400"></i>
                                    <i v-else-if="approval.type === 'correction'" class="fa-solid fa-edit text-blue-600 dark:text-blue-400"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-semibold text-gray-900 dark:text-white">
                                        {{ approval.employee_name || approval.user?.nama_lengkap }}
                                    </div>
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ approval.typeLabel }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    {{ new Date(approval.created_at || approval.tanggal).toLocaleDateString('id-ID') }}
                                </div>
                                <div class="text-xs text-gray-400 dark:text-gray-500">
                                    {{ new Date(approval.created_at || approval.tanggal).toLocaleTimeString('id-ID') }}
                                </div>
                            </div>
                        </div>

                        <!-- Approval Details -->
                        <div class="mb-3">
                            <!-- Leave Details -->
                            <div v-if="approval.type === 'leave' || approval.type === 'hrd_leave'">
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    <span class="font-medium">{{ approval.leave_type?.name }}</span> • 
                                    {{ approval.duration_text }} • 
                                    <span v-if="approval.type === 'hrd_leave'" class="text-purple-600 dark:text-purple-400">HRD Approval</span>
                                    <span v-else class="text-blue-600 dark:text-blue-400">Supervisor Approval</span>
                                </div>
                                <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                    {{ new Date(approval.date_from).toLocaleDateString('id-ID') }} - {{ new Date(approval.date_to).toLocaleDateString('id-ID') }}
                                </div>
                            </div>

                            <!-- Correction Details -->
                            <div v-else-if="approval.type === 'correction'">
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    {{ approval.nama_outlet }} • {{ new Date(approval.tanggal).toLocaleDateString('id-ID') }}
                                </div>
                                <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                    {{ formatCorrectionValue(approval) }}
                                </div>
                                
                                <!-- Detailed Correction Info -->
                                <div v-if="(approval.correction_type || approval.type) === 'attendance'" class="mt-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                    <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Detail Koreksi:</div>
                                    <div class="space-y-2">
                                        <div class="flex justify-between items-center">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">Dari:</span>
                                            <span class="text-sm font-medium text-red-600 dark:text-red-400">
                                                {{ getFormattedCorrectionTime(approval.old_value) }}
                                            </span>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">Ke:</span>
                                            <span class="text-sm font-medium text-green-600 dark:text-green-400">
                                                {{ getFormattedCorrectionTime(approval.new_value) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Reason Display -->
                                <div v-if="approval.reason" class="mt-2 p-2 bg-blue-50 rounded text-xs border-l-4 border-blue-400">
                                    <div class="font-medium mb-1 text-blue-700">Alasan Koreksi:</div>
                                    <div class="text-xs text-blue-600">{{ approval.reason }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex gap-2">
                            <button type="button" :disabled="bulkUnifiedActionLoading" @click="handleApprovalAction(approval)" 
                                    class="flex-1 bg-green-500 text-white px-3 py-2 rounded-md hover:bg-green-600 transition-colors text-sm disabled:opacity-50">
                                <i class="fa-solid fa-check mr-1"></i>Setujui
                            </button>
                            <button type="button" :disabled="bulkUnifiedActionLoading" @click="handleRejectionAction(approval)" 
                                    class="flex-1 bg-red-500 text-white px-3 py-2 rounded-md hover:bg-red-600 transition-colors text-sm disabled:opacity-50">
                                <i class="fa-solid fa-times mr-1"></i>Tolak
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- No Results State -->
                <div v-else class="text-center py-8">
                    <i class="fa-solid fa-search text-4xl text-gray-400 mb-4"></i>
                    <p class="text-gray-600 dark:text-gray-400">Tidak ada approval yang sesuai dengan filter</p>
                    <button @click="clearApprovalFilters" 
                            class="mt-2 px-4 py-2 text-sm text-blue-600 hover:text-blue-800 border border-blue-300 rounded-md hover:bg-blue-50">
                        <i class="fa-solid fa-times mr-1"></i>Reset Filter
                    </button>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 border-t border-gray-200 dark:border-gray-600">
                <div class="flex justify-between items-center">
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        <span v-if="filteredApprovals.length === allApprovals.length">
                            Total: {{ allApprovals.length }} approval pending
                        </span>
                        <span v-else>
                            Menampilkan {{ filteredApprovals.length }} dari {{ allApprovals.length }} approval
                        </span>
                    </div>
                    <button type="button" @click="closeAllApprovalsModal" 
                            class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    </Teleport>

    <Qa2CapApprovalModal
        :show="showQa2CapApprovalModal"
        :audit-id="selectedQa2CapAuditId"
        @close="showQa2CapApprovalModal = false"
        @processed="onQa2CapApprovalProcessed"
    />
    </AppLayout>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 1s ease;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-slide-in {
    animation: slideIn 1s cubic-bezier(.4,2,.6,1) 0.2s both;
}
@keyframes slideIn {
    from { opacity: 0; transform: translateY(-40px) scale(0.8); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

/* Enhanced shadow effects */
.hover\:shadow-3xl:hover {
    box-shadow: 0 35px 60px -12px rgba(0, 0, 0, 0.25);
}

/* Glass morphism effect */
.backdrop-blur-md {
    backdrop-filter: blur(12px);
}

/* Gradient text effect */
.gradient-text {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Subtle glow effect */
.glow-effect {
    box-shadow: 0 0 20px rgba(99, 102, 241, 0.1);
}

/* Smooth transitions */
* {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Line clamp utilities */
.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>