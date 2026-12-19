<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Supplier Ledger</h3>
                <div class="db-card-filter">
                    <FilterComponent />
                    <div class="dropdown-group">
                        <ExportComponent />
                        <div class="dropdown-list db-card-filter-dropdown-list">
                            <PrintComponent :props="printObj" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-filter-div">
                <form class="p-4 sm:p-5 mb-5 w-full d-block" @submit.prevent="list">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label class="db-field-title">{{ $t("label.supplier") }}</label>
                            <vue-select v-model="props.search.supplier_id" :options="suppliers" label-by="name"
                                value-by="id" class="db-field-control" placeholder="--" />
                        </div>
                        <div class="col-12">
                            <div class="flex gap-3 mt-4">
                                <button class="db-btn bg-primary text-white">{{ $t("button.search") }}</button>
                                <button type="button" class="db-btn bg-gray-600 text-white" @click="clear">
                                    {{ $t("button.clear") }}
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe" id="print">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">{{ $t("label.supplier") }}</th>
                            <th class="db-table-head-th">Phone</th>
                            <th class="db-table-head-th">GST Number/PAN</th>
                            <th class="db-table-head-th">{{ $t("label.amount") }}</th>
                            <th class="db-table-head-th">Return</th>
                            <th class="db-table-head-th">Total Paid</th>
                            <th class="db-table-head-th">Pending Amount</th>
                            <th class="db-table-head-th">Payment Status</th>
                            <th class="db-table-head-th hidden-print">{{ $t("label.action") }}</th>
                        </tr>
                    </thead>
                    <tbody v-if="items.length" class="db-table-body">
                        <tr v-for="item in items" :key="item.supplier.id" class="db-table-body-tr">
                            <td class="db-table-body-td">{{ textShortener(item.supplier.name, 20) }}</td>
                            <td class="db-table-body-td">{{ item.supplier.phone }}</td>
                            <td class="db-table-body-td">{{ item.supplier.gst_number }}</td>
                            <td class="db-table-body-td">{{ formatAmount(item.total_amount) }}</td>
                            <td class="db-table-body-td">{{ formatAmount(item.total_return) }}</td>
                            <td class="db-table-body-td">{{ formatAmount(item.total_paid) }}</td>
                            <td class="db-table-body-td">{{ formatAmount(item.total_due) }}</td>
                            <td class="db-table-body-td">
                                <span :class="{
                                    'badge danger': item.payment_status === 'Unpaid',
                                    'badge bg-warning text-dark': item.payment_status === 'Partial',
                                    'badge success': item.payment_status === 'Full Paid'
                                }">{{ item.payment_status }}</span>
                            </td>
                            <td class="db-table-body-td hidden-print">
                                <div class="flex justify-start items-center gap-1.5">
                                    <SmIconViewComponent :link="'admin.purchase.showledger'" :id="item.supplier.id" />
                                    <button v-if="Number(item.total_due) > 0" class="db-btn bg-primary text-white py-1 px-3"
                                        @click="openPayment(item)">
                                        Payment
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody v-else>
                        <tr>
                            <td colspan="9" class="text-center">No data found</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <PurchaseSupplierPaymentModal :show="paymentModal" :supplier="selectedSupplier" @close="paymentModal = false"
        @refresh="list" />
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import SmIconViewComponent from "../components/buttons/SmIconViewComponent";
import PurchaseSupplierPaymentModal from "./PurchaseSupplierPaymentModal.vue";
import appService from "../../../services/appService";

export default {
    name: "PurchaseListSupplierComponent",
    components: {
        LoadingComponent,
        FilterComponent,
        ExportComponent,
        PrintComponent,
        SmIconViewComponent,
        PurchaseSupplierPaymentModal,
    },
    data() {
        return {
            loading: { isActive: false },
            paymentModal: false,
            selectedSupplier: null,
            printObj: { id: "print", popTitle: "Supplier Ledger" },
            props: {
                search: {
                    supplier_id: null,
                },
            },
        };
    },
    mounted() {
        this.list();
        this.$store.dispatch("supplier/lists", { vuex: true });
    },
    computed: {
        items() {
            return this.$store.getters["purchase/supplierSummary"];
        },
        suppliers() {
            return this.$store.getters["supplier/lists"];
        },
    },
    methods: {
        list() {
            this.loading.isActive = true;
            this.$store.dispatch("purchase/supplierSummary", this.props.search)
                .finally(() => {
                    this.loading.isActive = false;
                });
        },
        clear() {
            this.props.search.supplier_id = null;
            this.list();
        },
        openPayment(item) {
            this.selectedSupplier = item;
            this.paymentModal = true;
        },
        formatAmount(value) {
            return Number(value || 0).toFixed(2);
        },
        textShortener(text, limit = 30) {
            return appService.textShortener(text, limit);
        },
    },
};
</script>

<style scoped>
@media print {
    .hidden-print {
        display: none !important;
    }
}
</style>
