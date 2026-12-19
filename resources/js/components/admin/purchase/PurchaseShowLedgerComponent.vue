<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="dropdown-group float-end mb-4">
                <ExportComponent />
                <div class="dropdown-list db-card-filter-dropdown-list">
                    <PrintComponent :props="printObj" />
                </div>
            </div>

            <div class="db-table-responsive">
                <div id="print">
                    <div class="text-center mb-3">
                        <h4>Supplier: {{ supplierName }}</h4>
                    </div>
                    <table class="db-table stripe">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th">Transaction Type</th>
                                <th class="db-table-head-th">{{ $t("label.date") }}</th>
                                <th class="db-table-head-th">{{ $t("label.supplier") }}</th>
                                <th class="db-table-head-th">{{ $t("label.product") }}</th>
                                <th class="db-table-head-th">Variation</th>
                                <th class="db-table-head-th">Qty</th>
                                <th class="db-table-head-th">Subtotal</th>
                                <th class="db-table-head-th">IGST</th>
                                <th class="db-table-head-th">CGST</th>
                                <th class="db-table-head-th">SGST</th>
                                <th class="db-table-head-th">Total</th>
                                <th class="db-table-head-th">DN No</th>
                                <th class="db-table-head-th">CN No</th>
                                <th class="db-table-head-th">Reference No</th>
                                <th class="db-table-head-th">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="db-table-body" v-if="rows.length">
                            <tr class="db-table-body-tr" v-for="row in rows" :key="row.type + '-' + row.id + '-' + row.date">
                                <td class="db-table-body-td">{{ row.transaction_type }}</td>
                                <td class="db-table-body-td">{{ formatDate(row.date) }}</td>
                                <td class="db-table-body-td">{{ row.supplier }}</td>
                                <td class="db-table-body-td">{{ row.product || '-' }}</td>
                                <td class="db-table-body-td">{{ row.variation || '-' }}</td>
                                <td class="db-table-body-td">{{ row.qty || '-' }}</td>
                                <td class="db-table-body-td">{{ row.type === 'Payment' ? '-' : formatAmount(row.subtotal) }}</td>
                                <td class="db-table-body-td">{{ row.type !== 'Payment' && !isLocalTax(row) ? formatAmount(row.tax) : '-' }}</td>
                                <td class="db-table-body-td">{{ row.type !== 'Payment' && isLocalTax(row) ? formatAmount(Number(row.tax || 0) / 2) : '-' }}</td>
                                <td class="db-table-body-td">{{ row.type !== 'Payment' && isLocalTax(row) ? formatAmount(Number(row.tax || 0) / 2) : '-' }}</td>
                                <td class="db-table-body-td">{{ formatAmount(row.amount) }}</td>
                                <td class="db-table-body-td">{{ row.dn_no || '-' }}</td>
                                <td class="db-table-body-td">{{ row.cn_no || '-' }}</td>
                                <td class="db-table-body-td">{{ row.reference_no || '-' }}</td>
                                <td class="db-table-body-td">{{ formatAmount(row.running_balance) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";

export default {
    name: "PurchaseShowLedgerComponent",
    components: {
        LoadingComponent,
        ExportComponent,
        PrintComponent,
    },
    data() {
        return {
            loading: { isActive: false },
            printObj: { id: "print", popTitle: "Purchase Ledger Report" },
        };
    },
    computed: {
        rows() {
            const list = this.$store.getters["purchase/supplierLedger"] || [];
            let runningBalance = 0;

            return [...list].sort((a, b) => new Date(a.date) - new Date(b.date)).map((row) => {
                if (row.type === "Purchase") {
                    runningBalance += Number(row.amount || 0);
                } else {
                    runningBalance -= Number(row.amount || 0);
                }

                return { ...row, running_balance: runningBalance };
            });
        },
        supplierName() {
            return this.rows.length ? this.rows[0].supplier : "";
        },
    },
    mounted() {
        this.loading.isActive = true;
        this.$store.dispatch("purchase/supplierLedger", {
            supplier_id: this.$route.params.id,
        }).finally(() => {
            this.loading.isActive = false;
        });
    },
    methods: {
        formatAmount(value) {
            return Number(value || 0).toFixed(2);
        },
        isLocalTax(row) {
            return String(row.supplier_state || "").toLowerCase() === "bihar";
        },
        formatDate(date) {
            if (!date) return "-";
            return new Date(date).toLocaleString("en-IN", {
                timeZone: "Asia/Kolkata",
                day: "2-digit",
                month: "2-digit",
                year: "numeric",
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: true,
            });
        },
    },
};
</script>
