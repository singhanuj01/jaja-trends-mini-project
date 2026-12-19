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

                        <h4>Customer: {{ customerName }}</h4>
                    </div>
                    <table class="db-table stripe">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th">
                                    Transaction Type
                                </th>
                                <th class="db-table-head-th">
                                    {{ $t("label.date") }}
                                </th>
                                <th class="db-table-head-th">
                                    {{ $t("label.order_id") }} / Transaction ID

                                </th>
                                <th class="db-table-head-th">
                                    Subtotal
                                </th>
                                <th class="db-table-head-th">
                                    IGST
                                </th>
                                <th class="db-table-head-th">
                                    CGST
                                </th>
                                <th class="db-table-head-th">
                                    SGST
                                </th>
                                <!-- <th class="db-table-head-th">
                                    Outlet
                                </th> -->
                                <th class="db-table-head-th">
                                    Total
                                </th>

                                <th class="db-table-head-th">
                                    Balance
                                </th>


                            </tr>
                        </thead>
                        <tbody class="db-table-body" v-if="orders && orders.length">
                            <tr class="db-table-body-tr" v-for="order in orders" :key="order.id">

                                <td class="db-table-body-td">
                                    {{ order.payment_type }}
                                </td>
                                <td class="db-table-body-td">
                                    {{ formatDate(order.created_at) }}
                                </td>
                                <td class="db-table-body-td">
                                    {{
                                        order.order_id && order.payment_id
                                            ? order.order_id + ' / ' + order.payment_id
                                            : order.order_id || order.payment_id || '-'
                                    }}
                                </td>
                                <td class="db-table-body-td">
                                    {{ order.amount }}
                                </td>
                                <td class="db-table-body-td">
                                    {{ order.outlet !== 'Bihar' ? Number(order.tax).toFixed(2) : '-' }}
                                </td>

                                <td class="db-table-body-td">
                                    {{ order.outlet === 'Bihar' ? (Number(order.tax) / 2).toFixed(2) : '-' }}
                                </td>

                                <td class="db-table-body-td">
                                    {{ order.outlet === 'Bihar' ? (Number(order.tax) / 2).toFixed(2) : '-' }}
                                </td>

                                <!-- <td class="db-table-body-td">
                                    {{ order.outlet }}
                                </td> -->
                                <td class="db-table-body-td">
                                    {{ Number(order.amount) + Number(order.tax) }}
                                </td>
                                <td class="db-table-body-td">
                                    {{ formatBalance(order.running_balance) }}
                                </td>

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
import alertService from "../../../services/alertService";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import appService from "../../../services/appService";
import orderStatusEnum from "../../../enums/modules/orderStatusEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import TableLimitComponent from "../components/TableLimitComponent";
import SmIconDeleteComponent from "../components/buttons/SmIconDeleteComponent";
import SmIconViewComponent from "../components/buttons/SmIconViewComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import ExcelComponent from "../components/buttons/export/ExcelComponent";
import DatePickerComponent from "../components/DatePickerComponent";
import statusEnum from "../../../enums/modules/statusEnum";
import PosOrderPaymentModal from "./PosOrderPaymentModal.vue";

export default {
    name: "PosOrderShowLedgerComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        LoadingComponent,
        SmIconDeleteComponent,
        SmIconViewComponent,
        FilterComponent,
        ExportComponent,
        PrintComponent,
        ExcelComponent,
        DatePickerComponent,

    },

    data() {
        return {
            loading: { isActive: false },
            printLoading: true,
            printObj: {
                id: "print",
                popTitle: "Ledger Report",
            },
        };
    },

    computed: {
        orders() {
            const list = this.$store.getters["posOrder/ledgerlists"];

            if (!list || !list.length) return [];

            const sorted = [...list].sort(
                (a, b) => new Date(a.created_at) - new Date(b.created_at)
            );

            let runningBalance = 0;

            return sorted.map(order => {

                const subtotal = Number(order.amount) || 0;
                const tax = Number(order.tax) || 0;
                const total = subtotal + tax;

                if (order.type === "Debit") {
                    // Payment
                    runningBalance -= subtotal;
                }
                else if (order.type === "Credit") {
                    // Return (CN)
                    runningBalance -= total;
                }
                else {
                    // Bill
                    runningBalance += total;
                }

                return {
                    ...order,
                    running_balance: runningBalance
                };
            });
        },
        customerName() {
            const orders = this.$store.getters["posOrder/ledgerlists"];
            return orders && orders.length ? orders[0].customer : '';
        },



    },



    mounted() {

        const id = this.$route.params.id;

        this.$store.dispatch("posOrder/ledgerlists", {
            user_id: id
        });

    },


    methods: {
        getLedgerList() {
            this.loading.isActive = true;

            this.$store.dispatch("posOrder/ledgerlists")
                .finally(() => {
                    this.loading.isActive = false;
                });
        },
        formatBalance(value) {
            const amount = Math.abs(value).toFixed(2);

            if (value < 0) {
                return "+" + amount;   // negative ko + bana diya
            }

            return amount;
        },
        formatDate(date) {
            const options = {
                timeZone: "Asia/Kolkata",
                day: "2-digit",
                month: "2-digit",
                year: "numeric",
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: true
            };

            let formatted = new Date(date).toLocaleString("en-IN", options);

            // AM / PM ko uppercase karo
            return formatted.replace("am", "AM").replace("pm", "PM");
        },


    }
};


</script>
<style scoped>
@media print {
    .hidden-print {
        display: none !important;
    }
}
</style>
